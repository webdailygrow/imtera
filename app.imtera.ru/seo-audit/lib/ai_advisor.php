<?php
/**
 * ИИ-слой проекта: накопительная память + анализ контекста + релевантность Wordstat.
 * Идея: ИИ смотрит на весь проект (визиты, заявки, страницы, запросы, история аудитов),
 * выделяет сильные/слабые стороны, копит «память» проекта и на её основе
 * фильтрует Wordstat (только релевантные запросы) и даёт короткие следующие шаги.
 */
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/projects.php';
require_once __DIR__ . '/yandex.php';
require_once __DIR__ . '/wordstat.php';
require_once __DIR__ . '/../api/seo_engine.php'; // call_deepseek()

// Ленивое создание таблицы памяти проекта. Идемпотентно.
function ai_memory_ensure_schema() {
    static $done = false;
    if ($done) return;
    db()->exec(
        'CREATE TABLE IF NOT EXISTS project_ai_memory (
            project_id INT UNSIGNED NOT NULL,
            data       MEDIUMTEXT NULL,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (project_id),
            CONSTRAINT fk_aimem_project FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
    );
    $done = true;
}

function ai_memory_get($project_id) {
    ai_memory_ensure_schema();
    $st = db()->prepare('SELECT data, updated_at FROM project_ai_memory WHERE project_id = ?');
    $st->execute(array($project_id));
    $row = $st->fetch();
    if (!$row) return null;
    $d = json_decode($row['data'], true);
    if (!is_array($d)) return null;
    $d['updatedAt'] = $row['updated_at'];
    return $d;
}

function ai_memory_set($project_id, $data) {
    ai_memory_ensure_schema();
    $st = db()->prepare(
        'INSERT INTO project_ai_memory (project_id, data) VALUES (?, ?)
         ON DUPLICATE KEY UPDATE data = VALUES(data), updated_at = CURRENT_TIMESTAMP'
    );
    $st->execute(array($project_id, json_encode($data, JSON_UNESCAPED_UNICODE)));
}

// Собираем компактный контекст проекта для ИИ.
function ai_advisor_context($project_id, $project) {
    $ctx = array('domain' => $project['domain']);
    $ints = project_integrations($project_id);
    $d1 = date('Y-m-d', strtotime('-29 day')); $d2 = date('Y-m-d');

    // Метрика: сводка и топ страниц по SEO-трафику + заявки
    if (!empty($ints['yandex_metrika']['ext_id'])) {
        $token = project_get_token($project_id, 'yandex_metrika');
        $counter = $ints['yandex_metrika']['ext_id'];
        $mmeta = !empty($ints['yandex_metrika']['meta']) ? json_decode($ints['yandex_metrika']['meta'], true) : array();
        $goals = (!empty($mmeta['goals']) && is_array($mmeta['goals'])) ? array_map('intval', $mmeta['goals']) : array();
        if ($token) {
            $sum = yandex_metrika_summary($token, $counter, $d1, $d2, null, $goals, 'seo');
            if (!isset($sum['error'])) $ctx['metrika'] = $sum;
            $tp = yandex_metrika_top_pages($token, $counter, $d1, $d2, null, 15, $goals, 'seo');
            if (!isset($tp['error'])) {
                $ctx['pages'] = array();
                foreach ($tp['pages'] as $p) $ctx['pages'][] = array('url'=>$p['url'],'visits'=>$p['visits'],'conv'=>isset($p['conv'])?$p['conv']:null);
            }
        }
    }
    // Вебмастер: топ запросов
    if (!empty($ints['yandex_webmaster']['ext_id'])) {
        $token = project_get_token($project_id, 'yandex_webmaster');
        $wmeta = !empty($ints['yandex_webmaster']['meta']) ? json_decode($ints['yandex_webmaster']['meta'], true) : array();
        if ($token && !empty($wmeta['user_id'])) {
            $q = yandex_webmaster_queries($token, $wmeta['user_id'], $ints['yandex_webmaster']['ext_id'], 25);
            if (!isset($q['error'])) $ctx['queries'] = $q['queries'];
        }
    }
    // История аудитов (последние баллы по страницам)
    $st = db()->prepare('SELECT url, score, err_count, warn_count, ok_count, created_at FROM audits WHERE project_id = ? ORDER BY id DESC LIMIT 12');
    $st->execute(array($project_id));
    $ctx['audits'] = $st->fetchAll();

    // Приоритетные страницы: трафик есть, а заявок нет (считаем детерминированно, если цели выбраны)
    $ctx['priority'] = array();
    if (!empty($ctx['pages'])) {
        $hasConv = false;
        foreach ($ctx['pages'] as $p) if (isset($p['conv']) && $p['conv'] !== null) { $hasConv = true; break; }
        if ($hasConv) {
            $pr = array();
            foreach ($ctx['pages'] as $p) {
                $conv = isset($p['conv']) ? (int)$p['conv'] : 0;
                if ($p['visits'] >= 20 && $conv === 0) $pr[] = array('url'=>$p['url'],'visits'=>$p['visits'],'conv'=>0);
            }
            usort($pr, function($a,$b){ return $b['visits'] - $a['visits']; });
            $ctx['priority'] = array_slice($pr, 0, 6);
        }
    }

    // Кандидаты на расширение из Wordstat (по топ-запросам сайта)
    $ctx['expand'] = ai_expand_candidates($ctx);
    return $ctx;
}

// Кандидаты расширения: похожие/вложенные из Wordstat по топ-запросам сайта (без учёта уже имеющихся).
function ai_expand_candidates($ctx) {
    if (!wordstat_enabled()) return array();
    $have = array();
    foreach (isset($ctx['queries']) ? $ctx['queries'] : array() as $q) $have[mb_strtolower(trim($q['query']),'UTF-8')] = true;
    $pool = array();
    $seeds = array_slice(isset($ctx['queries']) ? $ctx['queries'] : array(), 0, 6);
    foreach ($seeds as $s) {
        $t = wordstat_top($s['query'], array(), 30);
        if (isset($t['error'])) continue;
        foreach (array_merge($t['results'], $t['associations']) as $it) {
            $lp = mb_strtolower(trim($it['phrase']),'UTF-8');
            if ($lp==='' || isset($have[$lp])) continue;
            if (!isset($pool[$lp]) || $pool[$lp]['count'] < $it['count']) $pool[$lp] = array('phrase'=>$it['phrase'],'count'=>$it['count']);
        }
    }
    $pool = array_values($pool);
    usort($pool, function($a,$b){ return $b['count'] - $a['count']; });
    return array_slice($pool, 0, 40);
}

// Промпт для ИИ-советника. Передаём прошлую память для накопления и самокоррекции.
function ai_advisor_prompt($ctx, $prev) {
    $j = function($v){ return json_encode($v, JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES); };
    $p  = "Ты SEO-стратег. Анализируешь проект по домену {$ctx['domain']} по реальным данным.\n\n";
    $p .= "ДАННЫЕ ПРОЕКТА (30 дней, SEO-трафик):\n";
    if (isset($ctx['metrika'])) $p .= "Метрика: " . $j($ctx['metrika']) . "\n";
    if (isset($ctx['pages']))   $p .= "Топ страниц (url/визиты/заявки): " . $j($ctx['pages']) . "\n";
    if (isset($ctx['queries'])) $p .= "Запросы Вебмастера (query/показы shows/клики clicks): " . $j($ctx['queries']) . "\n";
    if (isset($ctx['audits']))  $p .= "История аудитов (url/балл/ошибки): " . $j($ctx['audits']) . "\n";
    if (!empty($ctx['priority'])) $p .= "ПРИОРИТЕТ — страницы с трафиком, но БЕЗ заявок (url/визиты): " . $j($ctx['priority']) . "\n";
    if (isset($ctx['expand']))  $p .= "Кандидаты расширения из Wordstat (phrase/частота count): " . $j($ctx['expand']) . "\n";
    if ($prev) {
        $p .= "\nПРОШЛАЯ ПАМЯТЬ ПРОЕКТА (учитывай и уточняй, не теряй верное):\n";
        $p .= $j(array(
            'strengths'=>isset($prev['strengths'])?$prev['strengths']:array(),
            'weaknesses'=>isset($prev['weaknesses'])?$prev['weaknesses']:array(),
            'relevant_keywords'=>isset($prev['relevant_keywords'])?$prev['relevant_keywords']:array(),
            'stop_keywords'=>isset($prev['stop_keywords'])?$prev['stop_keywords']:array(),
        )) . "\n";
    }
    if (!empty($ctx['feedback']) && (!empty($ctx['feedback']['good']) || !empty($ctx['feedback']['bad']) || !empty($ctx['feedback']['excluded']))) {
        $p .= "\nРУЧНАЯ РАЗМЕТКА ПОЛЬЗОВАТЕЛЯ (важнее автоматики — это его решения):\n";
        if (!empty($ctx['feedback']['good']))     $p .= "Отмечены как ХОРОШИЕ (усиливать, предлагать похожее): " . $j($ctx['feedback']['good']) . "\n";
        if (!empty($ctx['feedback']['bad']))      $p .= "Отмечены как ПЛОХИЕ (не рекомендовать, понять почему): " . $j($ctx['feedback']['bad']) . "\n";
        if (!empty($ctx['feedback']['excluded'])) $p .= "ИСКЛЮЧЕНЫ пользователем (НЕ предлагать вообще, считать минус-словами): " . $j($ctx['feedback']['excluded']) . "\n";
    }
    $p .= "\nЗАДАЧА. Пойми тематику и суть бизнеса проекта. Определи сильные и слабые стороны. ";
    $p .= "Учитывай страницы с трафиком без заявок при выработке шагов. ";
    $p .= "Из кандидатов расширения оставь ТОЛЬКО релевантные тематике проекта (мусор и чужие темы отсеки). ";
    $p .= "Строго учитывай ручную разметку: исключённые фразы не предлагай ни в каком виде, отмеченные плохими не рекомендуй, от хороших отталкивайся при подборе похожих. ";
    $p .= "Сформируй списки ключевых слов-маркеров: relevant_keywords (по каким словам запрос считать релевантным проекту) и stop_keywords (слова-маркеры нерелевантных запросов). ";
    $p .= "Дай 3-5 МАКСИМАЛЬНО КОРОТКИХ шагов: каждый — одно предложение до 12 слов, без вложенных перечислений и длинных пояснений.\n\n";
    $p .= "Верни СТРОГО JSON без markdown:\n";
    $p .= '{"summary":"1-2 предложения о проекте","strengths":[".."],"weaknesses":[".."],"advice":["шаг1",".."],"relevant_keywords":[".."],"stop_keywords":[".."],"recommended_queries":[{"phrase":"..","why":"коротко"}]}';
    return $p;
}

// Вызов DeepSeek в режиме строгого JSON (response_format=json_object) — гарантированно валидный JSON.
function ai_call_deepseek_json($prompt, $api_key) {
    $payload = json_encode(array(
        'model' => 'deepseek-chat',
        'max_tokens' => 3000,
        'temperature' => 0.3,
        'response_format' => array('type' => 'json_object'),
        'messages' => array(
            array('role' => 'system', 'content' => 'Ты SEO-стратег. Отвечай СТРОГО одним JSON-объектом без markdown и пояснений. Только валидный JSON.'),
            array('role' => 'user', 'content' => $prompt),
        ),
    ), JSON_UNESCAPED_UNICODE);
    $ch = curl_init('https://api.deepseek.com/chat/completions');
    curl_setopt_array($ch, array(
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_TIMEOUT => 90,
        CURLOPT_HTTPHEADER => array('Content-Type: application/json', 'Authorization: Bearer ' . $api_key),
        CURLOPT_POSTFIELDS => $payload,
    ));
    $raw = curl_exec($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    unset($ch);
    if ($code !== 200) return null;
    $d = json_decode($raw, true);
    return isset($d['choices'][0]['message']['content']) ? $d['choices'][0]['message']['content'] : '';
}

// Разбор JSON из ответа ИИ (снимаем возможные ```json обёртки).
function ai_parse_json($txt) {
    $txt = trim($txt);
    $txt = preg_replace('/^```(json)?/i', '', $txt);
    $txt = preg_replace('/```$/', '', trim($txt));
    if (preg_match('/\{.*\}/s', $txt, $m)) $txt = $m[0];
    $d = json_decode($txt, true);
    return is_array($d) ? $d : null;
}

// Запуск анализа: собрать контекст → ИИ → слить в память → сохранить.
function ai_advisor_run($project_id, $project, $cfg) {
    if (empty($cfg['DEEPSEEK_API_KEY'])) return array('error' => 'no_ai_key');
    $ctx  = ai_advisor_context($project_id, $project);
    // Ручная разметка пользователя (память проекта) — учитываем как обратную связь
    require_once __DIR__ . '/knowledge.php';
    $ctx['feedback'] = knowledge_for_ai($project_id);
    $prev = ai_memory_get($project_id);
    $prompt = ai_advisor_prompt($ctx, $prev);
    $raw = ai_call_deepseek_json($prompt, $cfg['DEEPSEEK_API_KEY']);
    if ($raw === null || $raw === '') return array('error' => 'ai_failed');
    $res = ai_parse_json($raw);
    if (!$res) return array('error' => 'ai_bad_json', 'raw' => mb_substr($raw, 0, 300));

    // История: короткая запись текущего состояния
    $hist = ($prev && !empty($prev['history']) && is_array($prev['history'])) ? $prev['history'] : array();
    $hist[] = array(
        'date'    => date('Y-m-d H:i'),
        'visits'  => isset($ctx['metrika']['visits']) ? $ctx['metrika']['visits'] : null,
        'conv'    => isset($ctx['metrika']['conversions']) ? $ctx['metrika']['conversions'] : null,
        'summary' => isset($res['summary']) ? mb_substr($res['summary'], 0, 200) : '',
    );
    if (count($hist) > 12) $hist = array_slice($hist, -12);

    $mem = array(
        'summary'             => isset($res['summary']) ? $res['summary'] : '',
        'strengths'           => isset($res['strengths']) ? array_slice($res['strengths'], 0, 8) : array(),
        'weaknesses'          => isset($res['weaknesses']) ? array_slice($res['weaknesses'], 0, 8) : array(),
        'advice'              => isset($res['advice']) ? array_slice($res['advice'], 0, 6) : array(),
        'relevant_keywords'   => isset($res['relevant_keywords']) ? array_slice($res['relevant_keywords'], 0, 60) : array(),
        'stop_keywords'       => isset($res['stop_keywords']) ? array_slice($res['stop_keywords'], 0, 60) : array(),
        'recommended_queries' => isset($res['recommended_queries']) ? array_slice($res['recommended_queries'], 0, 30) : array(),
        'priority_pages'      => isset($ctx['priority']) ? $ctx['priority'] : array(),
        'history'             => $hist,
    );
    ai_memory_set($project_id, $mem);
    $mem['updatedAt'] = date('Y-m-d H:i:s');
    return $mem;
}

// Фильтр релевантности для списка кандидатов Wordstat [{phrase,count}] по памяти проекта.
function ai_relevance_filter($mem, $items) {
    if (!$mem) return array('items' => $items, 'filtered' => false);
    $stop = isset($mem['stop_keywords']) ? $mem['stop_keywords'] : array();
    $rel  = isset($mem['relevant_keywords']) ? $mem['relevant_keywords'] : array();
    if (!$stop && !$rel) return array('items' => $items, 'filtered' => false);
    $norm = function($s){ return mb_strtolower(trim($s), 'UTF-8'); };
    $stopN = array_filter(array_map($norm, $stop));
    $relN  = array_filter(array_map($norm, $rel));
    $kept = array(); $relMatch = array();
    foreach ($items as $it) {
        $p = $norm($it['phrase']);
        // отсекаем по stop-словам
        $bad = false;
        foreach ($stopN as $s) { if ($s !== '' && mb_strpos($p, $s) !== false) { $bad = true; break; } }
        if ($bad) continue;
        $kept[] = $it;
        foreach ($relN as $r) { if ($r !== '' && mb_strpos($p, $r) !== false) { $relMatch[] = $it; break; } }
    }
    // Если релевантных совпадений достаточно — показываем только их; иначе всё, что прошло stop-фильтр
    $out = (count($relMatch) >= 6) ? $relMatch : $kept;
    return array('items' => $out, 'filtered' => true);
}
