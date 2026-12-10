<?php
/**
 * Билдер кампаний Директа «с нуля» через ИИ.
 * Этап 1 — БРИФ: собираем и храним вводные (продукт, посадочные, гео, цель-конверсия,
 * бюджет/CPA, УТП, стоп-слова, типы кампаний). Ничего в Директ пока не пишем.
 * Следующие этапы (генерация структуры, черновики, заливка) добавятся сюда же.
 *
 * Все имена/параметры вокруг рекламы держим нейтральными (адблок), эндпоинт — ychannel.php.
 */
require_once __DIR__ . '/db.php';

// Самоинициализация схемы (без отдельных миграций). Один активный бриф и один черновик на проект.
function builder_ensure_schema() {
    static $done = false;
    if ($done) return;
    db()->exec("CREATE TABLE IF NOT EXISTS direct_briefs (
        id INT AUTO_INCREMENT PRIMARY KEY,
        project_id INT NOT NULL,
        data MEDIUMTEXT NOT NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        UNIQUE KEY uniq_project (project_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    // Черновик структуры кампаний (Этап 2): вся структура одним JSON, редактируется на ревью (Этап 3).
    db()->exec("CREATE TABLE IF NOT EXISTS direct_drafts (
        id INT AUTO_INCREMENT PRIMARY KEY,
        project_id INT NOT NULL,
        data MEDIUMTEXT NOT NULL,
        status VARCHAR(16) NOT NULL DEFAULT 'draft',
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        UNIQUE KEY uniq_project (project_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $done = true;
}

// Лимиты Директа на длину текстов (символы). Используем при санитайзе черновика.
function builder_limits() {
    return array('title' => 56, 'title2' => 30, 'text' => 81, 'quick' => 30, 'display' => 20);
}

// Привести бриф с фронта к безопасной, предсказуемой структуре.
function brief_sanitize($in) {
    if (!is_array($in)) $in = array();
    $str = function ($v, $max = 2000) {
        return mb_substr(trim((string)(is_array($v) ? '' : $v)), 0, $max);
    };
    // Цели Метрики (id) — только положительные целые, максимум 10
    $goals = array();
    if (!empty($in['goals']) && is_array($in['goals'])) {
        foreach ($in['goals'] as $g) { $g = (int)$g; if ($g > 0) $goals[] = $g; }
        $goals = array_slice(array_values(array_unique($goals)), 0, 10);
    }
    // Денежные поля: null либо неотрицательное число
    $money = function ($v) {
        if ($v === '' || $v === null) return null;
        $n = (float)$v;
        return $n > 0 ? round($n, 2) : null;
    };
    $lang = $str(isset($in['lang']) ? $in['lang'] : 'ru', 8);
    if ($lang === '') $lang = 'ru';
    // Пер-платформенные цены (у Поиска и РСЯ свой бюджет/CPA). null = брать общие.
    $plat = function ($p) use ($in, $money) {
        $src = isset($in[$p]) && is_array($in[$p]) ? $in[$p] : array();
        return array(
            'daily' => $money(isset($src['daily']) ? $src['daily'] : null),
            'cpa'   => $money(isset($src['cpa']) ? $src['cpa'] : null),
        );
    };
    // UTM-шаблон: чистим до безопасного набора символов query (макросы Директа {..} разрешены)
    $utm = $str(isset($in['utm']) ? $in['utm'] : '', 600);
    $utm = preg_replace('/[^\w\-=&%.:\/{}]+/u', '', $utm);
    // Стратегия (цель кампании) — одно из допустимых значений, дефолт «максимум конверсий с оплатой за конверсии»
    $goalAllowed = array('conv_pay', 'conv_clicks', 'clicks', 'manual');
    $goal = $str(isset($in['goal']) ? $in['goal'] : '', 20);
    if (!in_array($goal, $goalAllowed, true)) $goal = 'conv_pay';
    return array(
        'product' => $str(isset($in['product']) ? $in['product'] : ''),
        'landing' => $str(isset($in['landing']) ? $in['landing'] : '', 3000),
        'geo'     => $str(isset($in['geo']) ? $in['geo'] : '', 500),
        'lang'    => $lang,
        'goals'   => $goals,
        'goal'    => $goal,
        'cpa'     => $money(isset($in['cpa']) ? $in['cpa'] : null),
        'daily'   => $money(isset($in['daily']) ? $in['daily'] : null),
        'cap'     => $money(isset($in['cap']) ? $in['cap'] : null),
        'utp'     => $str(isset($in['utp']) ? $in['utp'] : '', 3000),
        'stop'    => $str(isset($in['stop']) ? $in['stop'] : '', 2000),
        'utm'     => $utm,
        'search'  => $plat('search'),
        'rsya'    => $plat('rsya'),
        'types'   => array(
            'search' => !empty($in['types']['search']),
            'rsya'   => !empty($in['types']['rsya']),
        ),
    );
}

// Итоговый UTM-шаблон для брифа (свой либо дефолтный).
function builder_utm($brief) {
    $u = isset($brief['utm']) ? trim((string)$brief['utm']) : '';
    if ($u === '') { require_once __DIR__ . '/direct.php'; return direct_default_utm(); }
    return $u;
}

// ИИ подбирает UTM-шаблон под проект (с макросами Директа). Возвращает ['utm'=>..]. Всегда валидный (фолбэк — стандарт).
function builder_utm_assist($project, $brief) {
    require_once __DIR__ . '/direct.php';
    $def = direct_default_utm();
    $cfg = app_config();
    if (empty($cfg['DEEPSEEK_API_KEY'])) return array('utm' => $def);
    $product = isset($brief['product']) ? mb_substr($brief['product'], 0, 300) : '';
    $prompt = "Составь шаблон UTM-меток для Яндекс.Директа (для сквозной аналитики). "
        . "Продукт: {$product}. Домен: " . (isset($project['domain']) ? $project['domain'] : '') . ".\n"
        . "Верни СТРОГО JSON: {\"utm\":\"<строка query-параметров>\"}.\n"
        . "Обязательно: utm_source=yandex, utm_medium=cpc. Используй динамические макросы Директа в фигурных скобках: "
        . "utm_campaign={campaign_id}, utm_content={ad_id}, utm_term={keyword}. Можно добавить {gbid}, {device_type}, {region_name} при пользе. "
        . "Только сама строка параметров, без URL, без ? в начале, параметры через &.";
    $resp = builder_call_json($prompt, $cfg['DEEPSEEK_API_KEY'], 300);
    if (isset($resp['error'])) return array('utm' => $def);
    require_once __DIR__ . '/ai_advisor.php';
    $p = ai_parse_json(isset($resp['content']) ? $resp['content'] : '');
    $utm = (is_array($p) && !empty($p['utm'])) ? trim((string)$p['utm']) : '';
    $utm = ltrim($utm, "?&");
    $utm = preg_replace('/[^\w\-=&%.:\/{}]+/u', '', $utm);
    // Валидация: должны быть базовые метки и хоть один макрос
    if ($utm === '' || stripos($utm, 'utm_source') === false || strpos($utm, '{') === false) return array('utm' => $def);
    return array('utm' => mb_substr($utm, 0, 600));
}

// Сохранить (upsert) бриф проекта. Возвращает нормализованный бриф.
function brief_save($project_id, $in) {
    builder_ensure_schema();
    $data = brief_sanitize($in);
    $json = json_encode($data, JSON_UNESCAPED_UNICODE);
    $st = db()->prepare("INSERT INTO direct_briefs (project_id, data) VALUES (?, ?)
        ON DUPLICATE KEY UPDATE data=VALUES(data)");
    $st->execute(array((int)$project_id, $json));
    return $data;
}

// Прочитать бриф проекта. null, если ещё не заполняли.
function brief_get($project_id) {
    builder_ensure_schema();
    $st = db()->prepare("SELECT data, updated_at FROM direct_briefs WHERE project_id=? LIMIT 1");
    $st->execute(array((int)$project_id));
    $row = $st->fetch();
    if (!$row) return null;
    $data = json_decode($row['data'], true);
    if (!is_array($data)) return null;
    $data = brief_sanitize($data); // на случай старого формата
    $data['updated_at'] = $row['updated_at'];
    return $data;
}

// Лёгкая выборка текста посадочной страницы для ИИ-ассиста (title, description, h1, начало текста).
function builder_fetch_page($url) {
    $url = trim((string)$url);
    if ($url === '') return '';
    if (!preg_match('#^https?://#i', $url)) $url = 'https://' . $url;
    $ch = curl_init($url);
    curl_setopt_array($ch, array(
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_TIMEOUT        => 14,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_USERAGENT      => 'Mozilla/5.0 (compatible; SEOAuditAI/1.0)',
    ));
    $html = curl_exec($ch);
    unset($ch);
    if (!$html) return '';
    // Старые сайты на 1С-Битрикс отдают windows-1251 — приводим к UTF-8 при необходимости
    if (!mb_check_encoding($html, 'UTF-8')) {
        $conv = @mb_convert_encoding($html, 'UTF-8', 'windows-1251');
        if ($conv !== false) $html = $conv;
    }
    $parts = array();
    if (preg_match('#<title[^>]*>(.*?)</title>#is', $html, $m)) $parts[] = 'Title: ' . trim(strip_tags($m[1]));
    if (preg_match('#<meta[^>]+name=["\']description["\'][^>]+content=["\'](.*?)["\']#is', $html, $m)) $parts[] = 'Description: ' . trim($m[1]);
    if (preg_match_all('#<h1[^>]*>(.*?)</h1>#is', $html, $m)) {
        foreach (array_slice($m[1], 0, 3) as $h) { $h = trim(strip_tags($h)); if ($h !== '') $parts[] = 'H1: ' . $h; }
    }
    if (preg_match_all('#<h2[^>]*>(.*?)</h2>#is', $html, $m)) {
        $hs = array();
        foreach (array_slice($m[1], 0, 8) as $h) { $h = trim(strip_tags($h)); if ($h !== '') $hs[] = $h; }
        if ($hs) $parts[] = 'H2: ' . implode('; ', $hs);
    }
    // Немного видимого текста из body
    $body = $html;
    $body = preg_replace('#<script[\s\S]*?</script>#i', ' ', $body);
    $body = preg_replace('#<style[\s\S]*?</style>#i', ' ', $body);
    $body = trim(preg_replace('#\s+#u', ' ', strip_tags($body)));
    if ($body !== '') $parts[] = 'Текст: ' . mb_substr($body, 0, 1500);
    return mb_substr(implode("\n", $parts), 0, 2500);
}

// ИИ предлагает черновик брифа по домену/посадочной. Пользователь потом правит и сохраняет.
// Возвращает частичный бриф (product/utp/geo/stop/types) либо ['error'=>..].
function brief_assist($project, $landing = '') {
    $cfg = app_config();
    if (empty($cfg['DEEPSEEK_API_KEY'])) return array('error' => 'no_ai_key');
    require_once __DIR__ . '/../api/seo_engine.php'; // call_deepseek()
    $domain = isset($project['domain']) ? $project['domain'] : '';
    $url = trim((string)$landing);
    if ($url === '' && $domain !== '') $url = 'https://' . $domain . '/';
    $ctx = builder_fetch_page($url);
    $prompt = "Ты медиапланер Яндекс.Директа. По сайту составь черновик брифа для рекламной кампании.\n"
        . "Домен: {$domain}\nПосадочная: {$url}\n"
        . ($ctx !== '' ? ("Содержимое страницы:\n" . $ctx . "\n") : "")
        . "\nВерни СТРОГО JSON (без пояснений) с полями:\n"
        . "{\n"
        . "  \"product\": \"что рекламируем, 1-2 предложения\",\n"
        . "  \"utp\": \"3-5 ключевых преимуществ через перенос строки\",\n"
        . "  \"geo\": \"рекомендуемая гео (регион/город/Россия)\",\n"
        . "  \"stop\": \"чего нельзя обещать/писать, если видно из тематики; иначе пусто\",\n"
        . "  \"types\": {\"search\": true, \"rsya\": false}\n"
        . "}\n"
        . "Для нового аккаунта рекомендуй начать с Поиска (search=true), РСЯ по ситуации. Пиши по-русски, без длинных тире.";
    try { $raw = call_deepseek($prompt, $cfg['DEEPSEEK_API_KEY'], 700); }
    catch (Throwable $e) { return array('error' => 'ai_failed', 'message' => $e->getMessage()); }
    // Достаём JSON из ответа (на случай обрамляющего текста/```)
    $json = $raw;
    if (preg_match('#\{[\s\S]*\}#', $raw, $m)) $json = $m[0];
    $data = json_decode($json, true);
    if (!is_array($data)) return array('error' => 'ai_bad_json', 'message' => mb_substr($raw, 0, 300));
    return array(
        'product' => isset($data['product']) ? (string)$data['product'] : '',
        'utp'     => isset($data['utp']) ? (string)$data['utp'] : '',
        'geo'     => isset($data['geo']) ? (string)$data['geo'] : '',
        'stop'    => isset($data['stop']) ? (string)$data['stop'] : '',
        'types'   => array(
            'search' => !isset($data['types']['search']) || !empty($data['types']['search']),
            'rsya'   => !empty($data['types']['rsya']),
        ),
    );
}

/* ─────────────── Этап 2: генерация структуры кампаний ─────────────── */

// Вызов DeepSeek в режиме строгого JSON с увеличенным лимитом токенов.
// Отдельно от ai_call_deepseek_json (там 3000) — структуре кампании нужно больше места, иначе JSON обрывается.
function builder_call_json($prompt, $api_key, $max_tokens = 8000, $temperature = 0.3) {
    $payload = json_encode(array(
        'model' => 'deepseek-chat',
        'max_tokens' => (int)$max_tokens,
        'temperature' => (float)$temperature,
        'response_format' => array('type' => 'json_object'),
        'messages' => array(
            array('role' => 'system', 'content' => 'Ты медиапланер Яндекс.Директа. Отвечай СТРОГО одним валидным JSON-объектом без markdown и пояснений.'),
            array('role' => 'user', 'content' => $prompt),
        ),
    ), JSON_UNESCAPED_UNICODE);
    $ch = curl_init('https://api.deepseek.com/chat/completions');
    curl_setopt_array($ch, array(
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_TIMEOUT => 120,
        CURLOPT_HTTPHEADER => array('Content-Type: application/json', 'Authorization: Bearer ' . $api_key),
        CURLOPT_POSTFIELDS => $payload,
    ));
    $raw = curl_exec($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    unset($ch);
    if ($code !== 200) return array('error' => 'http_' . $code, 'message' => mb_substr((string)$raw, 0, 200));
    $d = json_decode($raw, true);
    $content = isset($d['choices'][0]['message']['content']) ? $d['choices'][0]['message']['content'] : '';
    $finish = isset($d['choices'][0]['finish_reason']) ? $d['choices'][0]['finish_reason'] : '';
    return array('content' => $content, 'finish' => $finish);
}

// Короткая сид-фраза из строки (первые N слов, чистим пунктуацию).
function builder_short_seed($s, $words = 5) {
    $s = trim(preg_replace('/\s+/u', ' ', (string)$s));
    if ($s === '') return '';
    $parts = preg_split('/\s+/u', $s);
    return mb_strtolower(implode(' ', array_slice($parts, 0, $words)));
}

// Расширяем семантику через Wordstat по сид-фразам. Возвращает список [phrase,freq], отсортированный по спросу.
// Отсекаем стоп-слова бренда и исключённые пользователем фразы (память проекта).
function builder_expand_semantics($brief, $stopWords, $excluded) {
    require_once __DIR__ . '/wordstat.php';
    if (!wordstat_enabled()) return array();
    // Сиды: короткая суть продукта + суть посадочной + первое слово-другое
    $seeds = array();
    $seeds[] = builder_short_seed(isset($brief['product']) ? $brief['product'] : '', 4);
    $landing = trim(strtok((string)(isset($brief['landing']) ? $brief['landing'] : ''), "\n"));
    if ($landing !== '') { $ps = wordstat_page_seed($landing); if ($ps !== '') $seeds[] = mb_strtolower($ps); }
    $seeds = array_values(array_filter(array_unique($seeds)));
    if (empty($seeds)) return array();

    $stopLc = array_map('mb_strtolower', $stopWords);
    $exclLc = array_map('mb_strtolower', $excluded);
    $bad = function ($phrase) use ($stopLc, $exclLc) {
        $p = mb_strtolower($phrase);
        foreach ($stopLc as $w) { if ($w !== '' && mb_strpos($p, $w) !== false) return true; }
        foreach ($exclLc as $w) { if ($w !== '' && $p === $w) return true; }
        return false;
    };
    $collected = array();
    foreach (array_slice($seeds, 0, 3) as $seed) {
        $r = wordstat_top($seed, array(), 60);
        if (isset($r['error'])) continue;
        foreach (array_merge(isset($r['results']) ? $r['results'] : array(), isset($r['associations']) ? $r['associations'] : array()) as $x) {
            $ph = trim((string)$x['phrase']);
            if ($ph === '' || $bad($ph)) continue;
            // слишком длинные/мусорные фразы пропускаем
            $wc = count(preg_split('/\s+/u', $ph));
            if ($wc < 1 || $wc > 7) continue;
            $cur = isset($collected[$ph]) ? $collected[$ph] : 0;
            $collected[$ph] = max($cur, (int)$x['count']);
        }
    }
    arsort($collected);
    $out = array();
    foreach (array_slice($collected, 0, 60, true) as $ph => $fr) $out[] = array('phrase' => $ph, 'freq' => (int)$fr);
    return $out;
}

// Обрезать строку до лимита символов Директа (без обрыва посреди слова, если можно).
function builder_clip($s, $limit) {
    $s = trim(preg_replace('/\s+/u', ' ', (string)$s));
    if (mb_strlen($s) <= $limit) return $s;
    $cut = mb_substr($s, 0, $limit);
    $sp = mb_strrpos($cut, ' ');
    if ($sp !== false && $sp > $limit * 0.6) $cut = mb_substr($cut, 0, $sp);
    return rtrim($cut, " ,.;:-");
}

// Санитайз одного объявления: применяем лимиты Директа, url по умолчанию из посадочной.
function builder_sanitize_ad($a, $defUrl = '') {
    $lim = builder_limits();
    if (!is_array($a)) $a = array();
    $quick = array();
    foreach (array_slice(isset($a['quick']) && is_array($a['quick']) ? $a['quick'] : array(), 0, 4) as $q) {
        $q = builder_clip($q, $lim['quick']); if ($q !== '') $quick[] = $q;
    }
    $url = isset($a['url']) && trim((string)$a['url']) !== '' ? trim((string)$a['url']) : $defUrl;
    $out = array(
        'title'   => builder_clip(isset($a['title']) ? $a['title'] : '', $lim['title']),
        'title2'  => builder_clip(isset($a['title2']) ? $a['title2'] : '', $lim['title2']),
        'text'    => builder_clip(isset($a['text']) ? $a['text'] : '', $lim['text']),
        'quick'   => $quick,
        'display' => builder_clip(isset($a['display']) ? $a['display'] : '', $lim['display']),
        'url'     => mb_substr($url, 0, 500),
    );
    // Direct ID (для синхронизации уже залитого объявления)
    if (!empty($a['direct_id'])) $out['direct_id'] = (int)$a['direct_id'];
    // Изображение для РСЯ: хэш в Директе, превью/источник и промт генерации
    if (!empty($a['image_hash'])) $out['image_hash'] = preg_replace('/[^A-Za-z0-9]/', '', (string)$a['image_hash']);
    // image_url может быть data:URL-миниатюрой (превью для показа и будущего A/B) — храним в черновике (MEDIUMTEXT), лимит щедрый
    if (!empty($a['image_url']))  $out['image_url']  = mb_substr(trim((string)$a['image_url']), 0, 60000);
    if (!empty($a['image_prompt'])) $out['image_prompt'] = mb_substr(trim((string)$a['image_prompt']), 0, 1000);
    // Флаг «картинку надо перезагрузить» (прежняя не принята Директом / удалена из аккаунта)
    if (!empty($a['image_stale'])) $out['image_stale'] = true;
    return $out;
}

// Привести структуру черновика от ИИ к безопасному виду + применить лимиты Директа.
// $freqMap — карта [фраза в нижнем регистре => частота] из Wordstat, чтобы подставить спрос к фразам-строкам.
function draft_sanitize($in, $brief, $freqMap = array()) {
    $lim = builder_limits();
    $str = function ($v, $max = 300) { return mb_substr(trim((string)(is_array($v) ? '' : $v)), 0, $max); };
    $defUrl = trim(strtok((string)(isset($brief['landing']) ? $brief['landing'] : ''), "\n"));
    $out = array('generated_at' => date('c'), 'campaigns' => array());
    $camps = isset($in['campaigns']) && is_array($in['campaigns']) ? $in['campaigns'] : array();
    // Черновики храним у себя — потолок держим щедрым (Поиск + РСЯ по разным продуктам и городам).
    foreach (array_slice($camps, 0, 40) as $c) {
        $type = (isset($c['type']) && $c['type'] === 'rsya') ? 'rsya' : 'search';
        // Бюджет/CPA: если правил ИИ/пользователь на самой кампании — берём их; иначе пер-платформенные из брифа, иначе общие.
        $pp = isset($brief[$type]) && is_array($brief[$type]) ? $brief[$type] : array();
        $campDaily = isset($c['daily']) && $c['daily'] !== '' && $c['daily'] !== null ? (float)$c['daily']
            : (isset($pp['daily']) && $pp['daily'] !== null ? $pp['daily'] : (isset($brief['daily']) ? $brief['daily'] : null));
        $campCpa = isset($c['cpa']) && $c['cpa'] !== '' && $c['cpa'] !== null ? (float)$c['cpa']
            : (isset($pp['cpa']) && $pp['cpa'] !== null ? $pp['cpa'] : (isset($brief['cpa']) ? $brief['cpa'] : null));
        $camp = array(
            'name'       => $str(isset($c['name']) ? $c['name'] : 'Кампания', 100),
            'type'       => $type,
            'strategy'   => $str(isset($c['strategy']) ? $c['strategy'] : '', 120),
            'daily'      => $campDaily,
            'cpa'        => $campCpa,
            'minus_words'=> array(),
            'groups'     => array(),
        );
        // Отметка о заливке в Директ (Этап 4) — сохраняем как есть, чтобы не потерять при пересохранении.
        if (isset($c['deployed']) && is_array($c['deployed']) && !empty($c['deployed']['id'])) {
            $camp['deployed'] = array(
                'id'       => (int)$c['deployed']['id'],
                'at'       => $str(isset($c['deployed']['at']) ? $c['deployed']['at'] : '', 40),
                'groups'   => isset($c['deployed']['groups']) ? (int)$c['deployed']['groups'] : 0,
                'keywords' => isset($c['deployed']['keywords']) ? (int)$c['deployed']['keywords'] : 0,
                'ads'      => isset($c['deployed']['ads']) ? (int)$c['deployed']['ads'] : 0,
            );
        }
        foreach (array_slice(isset($c['minus_words']) && is_array($c['minus_words']) ? $c['minus_words'] : array(), 0, 60) as $mw) {
            $mw = $str($mw, 40); if ($mw !== '') $camp['minus_words'][] = $mw;
        }
        $groups = isset($c['groups']) && is_array($c['groups']) ? $c['groups'] : array();
        foreach (array_slice($groups, 0, 120) as $g) {
            $grp = array('name' => $str(isset($g['name']) ? $g['name'] : 'Группа', 80), 'keywords' => array(), 'ads' => array(), 'minus_words' => array());
            if (!empty($g['direct_id'])) $grp['direct_id'] = (int)$g['direct_id'];
            // Групповые минус-слова
            foreach (array_slice(isset($g['minus_words']) && is_array($g['minus_words']) ? $g['minus_words'] : array(), 0, 40) as $mw) {
                $mw = $str($mw, 40); if ($mw !== '') $grp['minus_words'][] = $mw;
            }
            $kws = isset($g['keywords']) && is_array($g['keywords']) ? $g['keywords'] : array();
            foreach (array_slice($kws, 0, 50) as $k) {
                $did = 0;
                if (is_array($k)) { $ph = $str(isset($k['phrase']) ? $k['phrase'] : '', 200); $fr = isset($k['freq']) ? (int)$k['freq'] : null; $did = !empty($k['direct_id']) ? (int)$k['direct_id'] : 0; }
                else { $ph = $str($k, 200); $fr = null; }
                if ($ph === '') continue;
                // Подставляем частоту из Wordstat, если ИИ отдал фразу без неё
                if ($fr === null && $freqMap) { $lc = mb_strtolower($ph); if (isset($freqMap[$lc])) $fr = (int)$freqMap[$lc]; }
                $kw = array('phrase' => $ph, 'freq' => $fr);
                if ($did) $kw['direct_id'] = $did;
                $grp['keywords'][] = $kw;
            }
            $ads = isset($g['ads']) && is_array($g['ads']) ? $g['ads'] : array();
            foreach (array_slice($ads, 0, 3) as $a) {
                $grp['ads'][] = builder_sanitize_ad($a, $defUrl);
            }
            if ($grp['keywords'] || $grp['ads']) $camp['groups'][] = $grp;
        }
        if ($camp['groups']) $out['campaigns'][] = $camp;
    }
    return $out;
}

// Сгенерировать черновик структуры по брифу: семантика (Wordstat) + кластеризация и объявления (DeepSeek).
// $append=true — новые кампании ДОБАВЛЯЮТСЯ к существующему черновику (не затирают уже собранные/залитые).
function draft_generate($project_id, $project, $brief, $append = false) {
    $cfg = app_config();
    if (empty($cfg['DEEPSEEK_API_KEY'])) return array('error' => 'no_ai_key');
    if (empty($brief) || empty($brief['product'])) return array('error' => 'no_brief', 'message' => 'Сначала заполните и сохраните бриф.');
    require_once __DIR__ . '/knowledge.php';
    require_once __DIR__ . '/ai_advisor.php'; // ai_call_deepseek_json(), ai_parse_json()

    $know = knowledge_for_ai($project_id);
    $stopWords = array_filter(array_map('trim', preg_split('/[\n,;]+/u', (string)(isset($brief['stop']) ? $brief['stop'] : ''))));
    $sem = builder_expand_semantics($brief, $stopWords, isset($know['excluded']) ? $know['excluded'] : array());

    // Карта частот для подстановки спроса к фразам (ИИ отдаёт фразы строками, чтобы не раздувать JSON).
    $freqMap = array();
    foreach ($sem as $s) $freqMap[mb_strtolower($s['phrase'])] = $s['freq'];
    // Список запросов для ИИ (с частотой). Если Wordstat пуст — ИИ придумает семантику сам из брифа.
    $kwLines = array();
    foreach ($sem as $s) $kwLines[] = $s['phrase'] . ' — ' . $s['freq'];
    $lim = builder_limits();
    $types = isset($brief['types']) ? $brief['types'] : array('search' => true, 'rsya' => false);
    $wantSearch = !empty($types['search']); $wantRsya = !empty($types['rsya']);
    $typesStr = $wantSearch && $wantRsya ? 'Поиск и РСЯ' : ($wantRsya ? 'РСЯ' : 'Поиск');
    // Города из брифа (Гео) — для авто-разбивки по городам прямо на генерации
    $briefCities = builder_cities_in_text(isset($brief['geo']) ? $brief['geo'] : '');

    $prompt = "Ты медиапланер Яндекс.Директа. Собери ЧЕРНОВИК структуры рекламной кампании для сайта {$project['domain']}.\n\n"
        . "БРИФ:\n"
        . "Продукт: {$brief['product']}\n"
        . "Посадочные: " . str_replace("\n", ' | ', (string)$brief['landing']) . "\n"
        . "Гео: {$brief['geo']}\n"
        . "УТП и преимущества: " . str_replace("\n", '; ', (string)$brief['utp']) . "\n"
        . ($brief['stop'] !== '' ? ("Нельзя использовать: {$brief['stop']}\n") : '')
        . "Типы кампаний: {$typesStr}\n"
        . ($brief['cpa'] ? "Целевой CPA: {$brief['cpa']}₽\n" : '')
        . ($brief['daily'] ? "Дневной бюджет: {$brief['daily']}₽\n" : '')
        . "\n";
    if ($kwLines) {
        $prompt .= "СЕМАНТИКА из Wordstat (фраза — частота показов в месяц), распредели её по группам-кластерам:\n"
            . implode("\n", array_slice($kwLines, 0, 50)) . "\n\n";
    } else {
        $prompt .= "Wordstat недоступен — подбери релевантную семантику сам из брифа.\n\n";
    }
    if (!empty($know['good'])) $prompt .= "Приоритетные фразы (пользователь одобрил): " . implode(', ', array_slice($know['good'], 0, 30)) . "\n";
    if (!empty($know['bad']))  $prompt .= "Нежелательные фразы (пользователь отметил как плохие): " . implode(', ', array_slice($know['bad'], 0, 30)) . "\n";
    $prompt .= "\nСОБЕРИ СТРУКТУРУ и верни СТРОГО JSON вида:\n"
        . '{"campaigns":[{"name":"...","type":"search|rsya","strategy":"стратегия старта","minus_words":["минус-слово"],'
        . '"groups":[{"name":"кластер","keywords":["фраза1","фраза2"],'
        . '"ads":[{"title":"Заголовок 1","title2":"Заголовок 2","text":"Текст","quick":["Быстрая ссылка"],"display":"путь"}]}]}]}' . "\n\n"
        . "ТРЕБОВАНИЯ (соблюдай, чтобы JSON не разросся и не оборвался):\n"
        . "- keywords — просто массив строк-фраз (без частот). Бери фразы из семантики выше.\n"
        . "- Группируй по смыслу: 1 кластер = 1 группа, 6-12 фраз в группе.\n"
        . "- Ровно 3-5 групп на поисковую кампанию. 2 объявления на группу.\n"
        . "- Лимиты символов строго: Заголовок 1 до {$lim['title']}, Заголовок 2 до {$lim['title2']}, Текст до {$lim['text']}, быстрая ссылка до {$lim['quick']}, путь до {$lim['display']}.\n"
        . "- Тексты продающие, по-русски, без длинных тире, используй УТП. Не используй запрещённые слова.\n"
        . "- Формулировки: пиши «негативные отзывы» или «плохие отзывы», НЕ «фейковые».\n"
        . (empty($briefCities)
            ? "- Если в фразах группы есть города (Москва, Казань, Новосибирск и т.п.), НЕ пиши конкретный город в заголовке — используй подстановку {Город} (напр. «Удаление отзывов в {Город}»). Пользователь потом размножит группу по городам одной кнопкой.\n"
            : (count($briefCities) >= 2
                ? ("- ГЕО ПО ГОРОДАМ: кампания нацелена на города: " . implode(', ', $briefCities) . ". Сделай ОТДЕЛЬНУЮ группу под КАЖДЫЙ город: имя группы «<кластер> — <Город>», в ключах добавь город (в именительном, напр. «удаление отзывов москва»), в объявлениях впиши город в ПРАВИЛЬНОМ падеже (в Москве, из Казани, в Нижнем Новгороде — НЕ «в Москва»). Для каждого смыслового кластера — свой набор городских групп.\n")
                : ("- ГЕО: кампания в городе " . $briefCities[0] . ". Сделай обычные группы по кластерам ПЛЮС отдельную гео-группу «<кластер> — " . $briefCities[0] . "» с городом в ключах (именительный) и в объявлениях в ПРАВИЛЬНОМ падеже (напр. «в " . $briefCities[0] . "» — просклоняй верно).\n")))
        . "- Для нового аккаунта в стратегии рекомендуй старт (напр. «Максимум конверсий с оплатой за конверсии» при целевом CPA, иначе ручное управление с дневным лимитом).\n"
        . "- minus_words — реальные минус-слова (отдельные слова или короткие словосочетания), которые отсекают нецелевой трафик: напр. бесплатно, скачать, вакансии, работа, своими руками, отзывы сотрудников. НЕ пиши идиомы, поговорки, проценты, цифры и рекламные фразы (никаких «бесплатный сыр», «100%»). До 25 штук.\n"
        . "- Если выбраны и Поиск и РСЯ — ОТДЕЛЬНАЯ кампания на каждый тип (type=search и type=rsya), у каждой свои группы и объявления.\n"
        . "- Для РСЯ (type=rsya): фразы более широкие/околоцелевые, тексты образные и цепляющие (в сетях решает картинка и эмоция), меньше узких коммерческих уточнений. Картинку пользователь добавит сам.";

    $resp = builder_call_json($prompt, $cfg['DEEPSEEK_API_KEY'], 8000);
    if (isset($resp['error'])) return array('error' => 'ai_failed', 'message' => isset($resp['message']) ? $resp['message'] : $resp['error']);
    $raw = isset($resp['content']) ? $resp['content'] : '';
    $parsed = ai_parse_json($raw);
    if (!is_array($parsed)) {
        // Чаще всего причина — обрыв ответа по лимиту токенов
        $hint = ($resp['finish'] === 'length') ? 'ответ ИИ оборвался по объёму, попробуйте ещё раз' : mb_substr($raw, 0, 200);
        return array('error' => 'ai_bad_json', 'message' => $hint);
    }
    $draft = draft_sanitize($parsed, $brief, $freqMap);
    if (empty($draft['campaigns'])) return array('error' => 'empty_draft', 'message' => 'ИИ не собрал ни одной группы. Попробуйте уточнить бриф.');
    // Режим «добавить»: сохраняем уже существующие кампании (в т.ч. залитые), новые дописываем в конец.
    if ($append) {
        $prev = draft_get($project_id);
        if ($prev && !empty($prev['campaigns'])) {
            $merged = $prev['campaigns'];
            foreach ($draft['campaigns'] as $nc) $merged[] = $nc;
            $draft['campaigns'] = $merged;
        }
    }
    draft_save($project_id, $draft);
    return array('draft' => $draft, 'semanticsCount' => count($sem));
}

// Сохранить (upsert) черновик проекта. Возвращает нормализованный черновик.
function draft_save($project_id, $draftData, $brief = null) {
    builder_ensure_schema();
    if ($brief === null) $brief = brief_get($project_id);
    if (!is_array($brief)) $brief = array();
    $data = draft_sanitize($draftData, $brief);
    $json = json_encode($data, JSON_UNESCAPED_UNICODE);
    $st = db()->prepare("INSERT INTO direct_drafts (project_id, data) VALUES (?, ?)
        ON DUPLICATE KEY UPDATE data=VALUES(data)");
    $st->execute(array((int)$project_id, $json));
    return $data;
}

// Прочитать черновик проекта. null, если ещё не генерировали.
function draft_get($project_id) {
    builder_ensure_schema();
    $st = db()->prepare("SELECT data, updated_at FROM direct_drafts WHERE project_id=? LIMIT 1");
    $st->execute(array((int)$project_id));
    $row = $st->fetch();
    if (!$row) return null;
    $data = json_decode($row['data'], true);
    if (!is_array($data)) return null;
    $data['updated_at'] = $row['updated_at'];
    return $data;
}

// Справочник городов (канон → основы для ловли склонений). Совпадает с фронтом.
function builder_city_dict() {
    return array(
        'Москва'=>array('москв'),'Санкт-Петербург'=>array('петербург','спб','питер'),'Новосибирск'=>array('новосибирск'),
        'Екатеринбург'=>array('екатеринбург'),'Казань'=>array('казан'),'Нижний Новгород'=>array('нижн','новгород'),
        'Челябинск'=>array('челябинск'),'Красноярск'=>array('красноярск'),'Самара'=>array('самар'),'Уфа'=>array('уф'),
        'Ростов-на-Дону'=>array('ростов'),'Краснодар'=>array('краснодар'),'Омск'=>array('омск'),'Воронеж'=>array('воронеж'),
        'Пермь'=>array('перм'),'Волгоград'=>array('волгоград'),'Саратов'=>array('саратов'),'Тюмень'=>array('тюмен'),
        'Тольятти'=>array('тольятти'),'Ижевск'=>array('ижевск'),'Барнаул'=>array('барнаул'),'Иркутск'=>array('иркутск'),
        'Хабаровск'=>array('хабаровск'),'Владивосток'=>array('владивосток'),'Ярославль'=>array('ярославл'),'Махачкала'=>array('махачкал'),
    );
}
function builder_detect_city($phrase) {
    $p = mb_strtolower((string)$phrase);
    foreach (builder_city_dict() as $canon => $stems) {
        foreach ($stems as $s) { if ($s !== '' && mb_strpos($p, $s) !== false) return $canon; }
    }
    return null;
}

// Найти ВСЕ города из справочника в тексте (напр. в поле «Гео» брифа). Возвращает список канонических названий без повторов.
function builder_cities_in_text($text) {
    $p = mb_strtolower((string)$text);
    $found = array();
    foreach (builder_city_dict() as $canon => $stems) {
        foreach ($stems as $s) { if ($s !== '' && mb_strpos($p, $s) !== false) { $found[$canon] = true; break; } }
    }
    return array_keys($found);
}

// Склонения городов через ИИ (один вызов на все города). Возвращает [canon => ['nom'=>..,'prep'=>..,'gen'=>..]].
// prep — предложный (в Москве), gen — родительный (из Москвы), nom — именительный (Москва). Фолбэк — именительный.
function builder_city_forms($cities, $cfg = null) {
    $out = array();
    $cities = array_values(array_unique(array_filter((array)$cities)));
    foreach ($cities as $c) $out[$c] = array('nom' => $c, 'prep' => $c, 'gen' => $c); // фолбэк по умолчанию
    if (empty($cities)) return $out;
    if ($cfg === null) $cfg = app_config();
    if (empty($cfg['DEEPSEEK_API_KEY'])) return $out;
    $prompt = "Просклоняй русские города. Для каждого дай именительный (nom, «Москва»), предложный (prep, «Москве» — как после «в»), "
        . "родительный (gen, «Москвы» — как после «из»). Верни СТРОГО JSON вида {\"forms\":{\"Москва\":{\"nom\":\"Москва\",\"prep\":\"Москве\",\"gen\":\"Москвы\"}}}. "
        . "Города: " . implode(', ', $cities) . ".";
    $resp = builder_call_json($prompt, $cfg['DEEPSEEK_API_KEY'], 800, 0.1);
    if (isset($resp['error'])) return $out;
    require_once __DIR__ . '/ai_advisor.php';
    $p = ai_parse_json(isset($resp['content']) ? $resp['content'] : '');
    $forms = (is_array($p) && isset($p['forms']) && is_array($p['forms'])) ? $p['forms'] : array();
    foreach ($cities as $c) {
        if (isset($forms[$c]) && is_array($forms[$c])) {
            $f = $forms[$c];
            $out[$c] = array(
                'nom'  => !empty($f['nom'])  ? trim((string)$f['nom'])  : $c,
                'prep' => !empty($f['prep']) ? trim((string)$f['prep']) : $c,
                'gen'  => !empty($f['gen'])  ? trim((string)$f['gen'])  : $c,
            );
        }
    }
    return $out;
}

// Разбить группу по городам с помощью ИИ: города берём из фраз, ИИ пишет объявления шаблоном с {Город},
// сервер подставляет реальный город (в Директ уходит готовый текст, без переменных). Возвращает обновлённый черновик.
function draft_city_ai($project_id, $project, $ci, $gi, $draftIn = null) {
    $cfg = app_config();
    // Работаем на присланном черновике (индексы совпадают с фронтом), иначе читаем из БД.
    $draft = (is_array($draftIn) && !empty($draftIn['campaigns'])) ? $draftIn : draft_get($project_id);
    if (!$draft || empty($draft['campaigns'][$ci]['groups'][$gi])) return array('error' => 'no_group', 'message' => 'Группа не найдена (индекс ' . $ci . '/' . $gi . ')');
    $brief = brief_get($project_id); if (!is_array($brief)) $brief = array();
    $g = $draft['campaigns'][$ci]['groups'][$gi];
    // Группируем фразы по городам
    $buckets = array(); $order = array(); $base = array();
    foreach (isset($g['keywords']) ? $g['keywords'] : array() as $k) {
        $ph = is_array($k) ? (isset($k['phrase']) ? $k['phrase'] : '') : $k;
        $city = builder_detect_city($ph);
        if ($city) { if (!isset($buckets[$city])) { $buckets[$city] = array(); $order[] = $city; } $buckets[$city][] = $k; }
        else $base[] = $k;
    }
    if (empty($order)) return array('error' => 'no_cities', 'message' => 'В запросах группы не нашлось городов из справочника.');

    // ИИ пишет 2 объявления-шаблона с меткой {Город} (её подставим сами)
    $tpl = array();
    if (!empty($cfg['DEEPSEEK_API_KEY'])) {
        $lim = builder_limits();
        $prompt = "Ты копирайтер Яндекс.Директа. Напиши 2 объявления-шаблона для группы «{$g['name']}» сайта " . (isset($project['domain']) ? $project['domain'] : '') . ".\n"
            . (isset($brief['product']) && $brief['product'] !== '' ? ("Продукт: {$brief['product']}\n") : '')
            . (isset($brief['utp']) && $brief['utp'] !== '' ? ("УТП: " . str_replace("\n", '; ', $brief['utp']) . "\n") : '')
            . (isset($brief['stop']) && $brief['stop'] !== '' ? ("Нельзя: {$brief['stop']}\n") : '')
            . "ОБЯЗАТЕЛЬНО используй метки города в заголовке И в тексте, в ПРАВИЛЬНОМ падеже: "
            . "{ГородП} — предложный, после «в»/«во» («Удаление отзывов в {ГородП}»); "
            . "{ГородР} — родительный, после «из»/«для» («Из {ГородР}»); {ГородИ} — именительный («{ГородИ}» как подпись). "
            . "Чаще всего нужен {ГородП}. Метки писать ровно так. Верни СТРОГО JSON: {\"ads\":[{\"title\":\"..\",\"title2\":\"..\",\"text\":\"..\",\"quick\":[\"..\",\"..\"],\"display\":\"путь\"}]}. "
            . "Лимиты С УЧЁТОМ подстановки города (город до 17 симв): Заголовок 1 до " . ($lim['title'] - 12) . ", Заголовок 2 до {$lim['title2']}, Текст до " . ($lim['text'] - 12) . ", быстрая ссылка до {$lim['quick']}, путь до {$lim['display']}. По-русски, без длинных тире.";
        $resp = builder_call_json($prompt, $cfg['DEEPSEEK_API_KEY'], 1200);
        if (!isset($resp['error'])) {
            require_once __DIR__ . '/ai_advisor.php';
            $p = ai_parse_json(isset($resp['content']) ? $resp['content'] : '');
            if (is_array($p) && !empty($p['ads']) && is_array($p['ads'])) $tpl = $p['ads'];
        }
    }
    // Фолбэк: если ИИ не дал шаблон — берём существующие объявления группы как шаблон
    if (empty($tpl)) $tpl = isset($g['ads']) ? $g['ads'] : array();

    // Склонения городов (в Москве / из Москвы) — чтобы подставлять в правильном падеже, а не «в Москва».
    $forms = builder_city_forms($order, $cfg);
    $defUrl = trim(strtok((string)(isset($brief['landing']) ? $brief['landing'] : ''), "\n"));
    $subAd = function ($a, $city) use ($defUrl, $forms) {
        $f = isset($forms[$city]) ? $forms[$city] : array('nom' => $city, 'prep' => $city, 'gen' => $city);
        // Заменяем падежные метки; {Город} (старый вариант) трактуем как предложный (обычно «в {Город}»).
        $rep = function ($s) use ($f) {
            $s = (string)$s;
            $s = str_replace(array('{ГородП}', '{ГородР}', '{ГородИ}', '{Город}'), array($f['prep'], $f['gen'], $f['nom'], $f['prep']), $s);
            $s = str_replace(array('{городп}', '{городр}', '{городи}', '{город}'), array(mb_strtolower($f['prep']), mb_strtolower($f['gen']), mb_strtolower($f['nom']), mb_strtolower($f['prep'])), $s);
            return $s;
        };
        $ad = array(
            'title' => $rep(isset($a['title']) ? $a['title'] : ''),
            'title2'=> $rep(isset($a['title2']) ? $a['title2'] : ''),
            'text'  => $rep(isset($a['text']) ? $a['text'] : ''),
            'quick' => array_map($rep, isset($a['quick']) && is_array($a['quick']) ? $a['quick'] : array()),
            'display'=> isset($a['display']) ? $a['display'] : '',
            'url'   => isset($a['url']) && $a['url'] !== '' ? $a['url'] : $defUrl,
        );
        return builder_sanitize_ad($ad, $defUrl);
    };

    // Базовые фразы (без города) — из них строим доп. ключи для каждого города, чтобы город-группа была не из 1 фразы.
    // Собираем в т.ч. из городских фраз, срезая слова-города (получаем общий «костяк» запроса).
    $allStems = array();
    foreach (builder_city_dict() as $stems) foreach ($stems as $s) if ($s !== '') $allStems[] = $s;
    $stripCity = function ($phrase) use ($allStems) {
        $words = preg_split('/\s+/u', mb_strtolower(trim((string)$phrase)));
        $out = array();
        foreach ($words as $w) {
            $isCity = false;
            // Слово считаем городом, если оно содержит любую основу города (совпадает с логикой определения города).
            foreach ($allStems as $s) { if ($s !== '' && mb_strpos($w, $s) !== false) { $isCity = true; break; } }
            if (!$isCity && $w !== '') $out[] = $w;
        }
        return trim(implode(' ', $out));
    };
    // Хвостовой предлог в конце фразы срезаем — иначе после добавления города выходит «...в москва».
    $trimPrep = function ($s) { return trim(preg_replace('/\s+(в|во|на|по|из|от|для|о|об|с|со|к|ко|у)$/iu', '', trim((string)$s))); };
    $basePhrases = array(); $bpSeen = array();
    $addBase = function ($bp) use (&$basePhrases, &$bpSeen, $trimPrep) {
        $bp = $trimPrep($bp); $lc = mb_strtolower($bp);
        if ($bp !== '' && count(preg_split('/\s+/u', $bp)) >= 2 && !isset($bpSeen[$lc])) { $basePhrases[] = $bp; $bpSeen[$lc] = true; }
    };
    // Костяк запросов берём из ВСЕХ групп кампании (не только текущей), срезая города — чтобы городская группа
    // получила все осмысленные фразы, а не одну. Разумный потолок 40, чтобы не раздувать.
    foreach ($draft['campaigns'][$ci]['groups'] as $gg) {
        foreach (isset($gg['keywords']) ? $gg['keywords'] : array() as $k) {
            $ph = is_array($k) ? (isset($k['phrase']) ? $k['phrase'] : '') : $k;
            $addBase($stripCity($ph));
            if (count($basePhrases) >= 40) break 2;
        }
    }

    // Собираем новые группы: базовая (без города) + по городу
    $newGroups = array();
    if ($base) $newGroups[] = array('name' => $g['name'], 'keywords' => $base, 'ads' => isset($g['ads']) ? $g['ads'] : array(), 'minus_words' => isset($g['minus_words']) ? $g['minus_words'] : array());
    foreach ($order as $city) {
        $ads = array();
        foreach ($tpl as $a) $ads[] = $subAd($a, $city);
        // Ключи города: уже привязанные к городу + базовые фразы с добавленным городом (обогащаем семантику)
        $kws = $buckets[$city]; $seen = array();
        foreach ($kws as $k) { $ph = is_array($k) ? (isset($k['phrase']) ? $k['phrase'] : '') : $k; $seen[mb_strtolower(trim((string)$ph))] = true; }
        $cityLo = mb_strtolower($city);
        foreach ($basePhrases as $bp) {
            $np = $bp . ' ' . $cityLo; $lc = mb_strtolower($np);
            if (!isset($seen[$lc])) { $kws[] = array('phrase' => $np, 'freq' => null); $seen[$lc] = true; }
        }
        $newGroups[] = array('name' => $g['name'] . ' — ' . $city, 'keywords' => $kws, 'ads' => $ads, 'minus_words' => isset($g['minus_words']) ? $g['minus_words'] : array());
    }
    // Заменяем исходную группу набором
    array_splice($draft['campaigns'][$ci]['groups'], $gi, 1, $newGroups);
    $saved = draft_save($project_id, $draft);
    return array('draft' => $saved, 'cities' => count($order));
}

/* ─────────────── Этап 4: заливка черновика в Директ ─────────────── */

// Определить регион группы по её названию (для гео-групп «... — Москва»). null → регион не распознан.
function builder_region_for_group($name) {
    require_once __DIR__ . '/direct.php';
    // сначала пробуем часть после длинного/короткого тире
    $parts = preg_split('/\s[—-]\s/u', (string)$name);
    if (count($parts) > 1) {
        $rid = direct_region_id(end($parts));
        if ($rid) return $rid;
    }
    // затем ищем любой известный город внутри названия
    foreach (array('Москва','Санкт-Петербург','Новосибирск','Екатеринбург','Казань','Нижний Новгород',
        'Челябинск','Красноярск','Самара','Уфа','Ростов-на-Дону','Краснодар','Омск','Воронеж','Пермь',
        'Волгоград','Саратов','Тюмень','Тольятти','Ижевск','Барнаул','Иркутск','Хабаровск','Владивосток',
        'Ярославль','Махачкала') as $city) {
        if (mb_stripos((string)$name, $city) !== false) return direct_region_id($city);
    }
    return null;
}

// Залить ОДНУ кампанию черновика в Директ (на паузе). Возвращает ['report'=>..] или ['error'=>..].
function draft_deploy($project_id, $token, $idx) {
    require_once __DIR__ . '/direct.php';
    $draft = draft_get($project_id);
    if (!$draft || empty($draft['campaigns'][$idx])) return array('error' => 'no_campaign', 'message' => 'Кампания не найдена в черновике');
    $camp = $draft['campaigns'][$idx];
    if (!empty($camp['deployed']['id'])) return array('error' => 'already_deployed', 'message' => 'Кампания уже залита (ID ' . $camp['deployed']['id'] . '). Правки вносите в интерфейсе Директа.');
    if (empty($camp['groups'])) return array('error' => 'empty_campaign', 'message' => 'В кампании нет групп');
    $brief = brief_get($project_id); if (!is_array($brief)) $brief = array();
    $utm = builder_utm($brief);

    // 1) Кампания
    $c = direct_campaign_create($token, $camp);
    if (isset($c['error'])) return array('error' => $c['error'], 'message' => isset($c['message']) ? $c['message'] : '');
    $cid = $c['id'];
    $report = array('campaign_id' => $cid, 'groups' => 0, 'keywords' => 0, 'ads' => 0, 'warnings' => array());

    // 2) Группы → фразы → объявления. Direct-ID пишем обратно в структуру для последующей синхронизации.
    foreach ($camp['groups'] as $gIdx => $g) {
        $rid = builder_region_for_group(isset($g['name']) ? $g['name'] : '');
        $minus = isset($g['minus_words']) ? $g['minus_words'] : array();
        $g2 = direct_adgroup_create($token, $cid, isset($g['name']) ? $g['name'] : 'Группа', $rid ? array($rid) : array(225), $minus);
        if (isset($g2['error'])) { $report['warnings'][] = 'Группа «' . $g['name'] . '»: ' . $g2['error'] . ' ' . (isset($g2['message']) ? $g2['message'] : ''); continue; }
        $agid = $g2['id']; $report['groups']++;
        $draft['campaigns'][$idx]['groups'][$gIdx]['direct_id'] = $agid;
        $phrases = array();
        foreach (isset($g['keywords']) ? $g['keywords'] : array() as $k) { $phrases[] = is_array($k) ? (isset($k['phrase']) ? $k['phrase'] : '') : $k; }
        $kw = direct_keywords_create($token, $agid, $phrases);
        if (isset($kw['error'])) $report['warnings'][] = 'Фразы группы «' . $g['name'] . '»: ' . $kw['error'];
        else {
            $report['keywords'] += $kw['added']; if (!empty($kw['message'])) $report['warnings'][] = 'Часть фраз «' . $g['name'] . '»: ' . $kw['message'];
            // Проставляем direct_id фразам по совпадению нормализованного текста
            $byPhrase = array();
            foreach ($kw['created'] as $cr) $byPhrase[mb_strtolower($cr['phrase'])] = $cr['id'];
            foreach ($draft['campaigns'][$idx]['groups'][$gIdx]['keywords'] as $kIdx => $kk) {
                $norm = mb_strtolower(direct_norm_keyword(is_array($kk) ? $kk['phrase'] : $kk));
                if (isset($byPhrase[$norm])) $draft['campaigns'][$idx]['groups'][$gIdx]['keywords'][$kIdx]['direct_id'] = $byPhrase[$norm];
            }
        }
        foreach (isset($g['ads']) ? $g['ads'] : array() as $aIdx => $a) {
            if (empty($a['title'])) continue;
            $ad = direct_ad_create($token, $agid, $a, $utm);
            if (isset($ad['error'])) $report['warnings'][] = 'Объявление «' . mb_substr($a['title'],0,30) . '»: ' . $ad['error'] . ' ' . (isset($ad['message']) ? $ad['message'] : '');
            else {
                $report['ads']++; $draft['campaigns'][$idx]['groups'][$gIdx]['ads'][$aIdx]['direct_id'] = $ad['id'];
                if (!empty($ad['stripped'])) $report['warnings'][] = 'Объявление «' . mb_substr($a['title'],0,30) . '»: создано без картинки (Директ её не принял) — добавьте вручную.';
                if (!empty($ad['sitelinks_failed'])) $report['warnings'][] = 'Объявление «' . mb_substr($a['title'],0,30) . '»: не удалось прикрепить быстрые ссылки — добавьте вручную.';
            }
        }
    }

    // 3) Отметка «залито» в черновике (+ сохранённые Direct-ID сущностей)
    $draft['campaigns'][$idx]['deployed'] = array('id' => $cid, 'at' => date('c'),
        'groups' => $report['groups'], 'keywords' => $report['keywords'], 'ads' => $report['ads']);
    draft_save($project_id, $draft);
    return array('report' => $report);
}

// ПЕРЕСБОРКА залитой кампании: кампанию (её ID/бюджет/стратегию) СОХРАНЯЕМ, а все группы/фразы/объявления
// удаляем и заливаем заново из черновика. Надёжнее хрупкой сверки по direct_id (после пересборки/разбивки по
// городам идентификаторы разъезжаются). Минус: статистика по группам/объявлениям обнуляется. Для черновиков на
// паузе это приемлемо. Возвращает ['report'=>..] или ['error'=>..].
function draft_redeploy($project_id, $token, $idx) {
    require_once __DIR__ . '/direct.php';
    $draft = draft_get($project_id);
    if (!$draft || empty($draft['campaigns'][$idx])) return array('error' => 'no_campaign');
    $camp = $draft['campaigns'][$idx];
    $cid = !empty($camp['deployed']['id']) ? (int)$camp['deployed']['id'] : 0;
    if (!$cid) return array('error' => 'not_deployed', 'message' => 'Кампания ещё не залита — используйте «Залить в Директ».');
    if (empty($camp['groups'])) return array('error' => 'empty_campaign', 'message' => 'В кампании нет групп');
    $brief = brief_get($project_id); if (!is_array($brief)) $brief = array();
    $utm = builder_utm($brief);
    $report = array('rebuilt' => true, 'updated' => 0, 'groups' => 0, 'keywords' => 0, 'ads' => 0, 'deleted_groups' => 0, 'warnings' => array());
    $slFailed = 0; $slErr = ''; // счётчик объявлений без прикреплённых быстрых ссылок + первая причина
    $isRsya = (isset($camp['type']) && $camp['type'] === 'rsya'); // для РСЯ проверяем картинки
    $imgMissing = 0; $imgStripped = 0; $imgErr = ''; // нет картинки в черновике / Директ отклонил картинку

    // 1) Обновляем саму кампанию (имя, бюджет, минус-слова) — ID и стратегия остаются
    $cu = direct_campaign_update($token, $cid, $camp);
    if (isset($cu['error'])) $report['warnings'][] = 'Кампания: ' . $cu['error'] . ' ' . (isset($cu['message']) ? $cu['message'] : ''); else $report['updated']++;

    // 2) Полностью очищаем кампанию перед пересборкой. ВАЖЕН ПОРЯДОК: сначала объявления и фразы (условия показа),
    //    затем группы — иначе Директ не даёт удалить непустую группу (api_8301).
    // 2а) Объявления
    $liveAds = direct_ads($token, $cid);
    if (!isset($liveAds['error']) && !empty($liveAds['ads'])) {
        $adIds = array();
        foreach ($liveAds['ads'] as $a) if (!empty($a['Id'])) $adIds[] = (int)$a['Id'];
        if ($adIds) { $da = direct_ads_delete($token, $adIds); if (isset($da['error'])) $report['warnings'][] = 'Удаление старых объявлений: ' . $da['error']; }
    }
    // 2б) Фразы (условия показа)
    $liveKw = direct_keywords_list($token, $cid);
    if (!isset($liveKw['error']) && !empty($liveKw['keywords'])) {
        $kwIds = array();
        foreach ($liveKw['keywords'] as $k) if (!empty($k['id'])) $kwIds[] = (int)$k['id'];
        if ($kwIds) { $dk = direct_keywords_delete($token, $kwIds); if (isset($dk['error'])) $report['warnings'][] = 'Удаление старых фраз: ' . $dk['error']; }
    }
    // 2в) Группы (уже пустые)
    $live = direct_adgroups($token, $cid);
    if (!isset($live['error']) && !empty($live['groups'])) {
        $ids = array();
        foreach ($live['groups'] as $g) if (!empty($g['Id'])) $ids[] = (int)$g['Id'];
        if ($ids) {
            $d = direct_adgroups_delete($token, $ids);
            if (!isset($d['error'])) {
                $report['deleted_groups'] += $d['deleted'];
                $left = count($ids) - (int)$d['deleted'];
                if ($left > 0) $report['warnings'][] = 'Не удалось удалить ' . $left . ' старых групп' . (!empty($d['warn']) ? (' (' . $d['warn'] . ')') : '') . ' — возможны дубли в кабинете.';
            } else $report['warnings'][] = 'Удаление старых групп: ' . $d['error'] . ' ' . (isset($d['message']) ? $d['message'] : '');
        }
    }

    // 3) Заливаем группы/фразы/объявления заново из черновика (как при первой заливке), пишем свежие direct_id
    foreach ($draft['campaigns'][$idx]['groups'] as $gIdx => $g) {
        $rid = builder_region_for_group(isset($g['name']) ? $g['name'] : '');
        $minus = isset($g['minus_words']) ? $g['minus_words'] : array();
        $g2 = direct_adgroup_create($token, $cid, isset($g['name']) ? $g['name'] : 'Группа', $rid ? array($rid) : array(225), $minus);
        if (isset($g2['error'])) { $report['warnings'][] = 'Группа «' . $g['name'] . '»: ' . $g2['error'] . ' ' . (isset($g2['message']) ? $g2['message'] : ''); $draft['campaigns'][$idx]['groups'][$gIdx]['direct_id'] = 0; continue; }
        $agid = $g2['id']; $report['groups']++;
        $draft['campaigns'][$idx]['groups'][$gIdx]['direct_id'] = $agid;
        $phrases = array();
        foreach (isset($g['keywords']) ? $g['keywords'] : array() as $k) { $phrases[] = is_array($k) ? (isset($k['phrase']) ? $k['phrase'] : '') : $k; }
        $kw = direct_keywords_create($token, $agid, $phrases);
        if (isset($kw['error'])) $report['warnings'][] = 'Фразы «' . $g['name'] . '»: ' . $kw['error'];
        else {
            $report['keywords'] += $kw['added'];
            $byPhrase = array(); foreach ($kw['created'] as $cr) $byPhrase[mb_strtolower($cr['phrase'])] = $cr['id'];
            foreach ($draft['campaigns'][$idx]['groups'][$gIdx]['keywords'] as $kIdx => $kk) {
                $norm = mb_strtolower(direct_norm_keyword(is_array($kk) ? $kk['phrase'] : $kk));
                if (isset($byPhrase[$norm])) $draft['campaigns'][$idx]['groups'][$gIdx]['keywords'][$kIdx]['direct_id'] = $byPhrase[$norm];
                else unset($draft['campaigns'][$idx]['groups'][$gIdx]['keywords'][$kIdx]['direct_id']);
            }
        }
        foreach (isset($g['ads']) ? $g['ads'] : array() as $aIdx => $a) {
            if (empty($a['title'])) continue;
            // Проверка картинки для РСЯ: в черновике её нет вовсе
            if ($isRsya && empty($a['image_hash'])) $imgMissing++;
            $ad = direct_ad_create($token, $agid, $a, $utm);
            if (isset($ad['error'])) { $report['warnings'][] = 'Объявление «' . mb_substr($a['title'],0,30) . '»: ' . $ad['error'] . ' ' . (isset($ad['message']) ? $ad['message'] : ''); unset($draft['campaigns'][$idx]['groups'][$gIdx]['ads'][$aIdx]['direct_id']); }
            else {
                $report['ads']++; $draft['campaigns'][$idx]['groups'][$gIdx]['ads'][$aIdx]['direct_id'] = $ad['id'];
                if (!empty($ad['sitelinks_failed'])) { $slFailed++; if ($slErr === '' && !empty($ad['sitelinks_err'])) $slErr = $ad['sitelinks_err']; }
                // Картинка была, но Директ её не принял (напр. удалена из аккаунта) — помечаем объявление,
                // чтобы в ЛК подсветить «нужно перезагрузить», и убираем мёртвый хэш.
                if (!empty($ad['stripped'])) {
                    $imgStripped++; if ($imgErr === '' && !empty($ad['image_err'])) $imgErr = $ad['image_err'];
                    $draft['campaigns'][$idx]['groups'][$gIdx]['ads'][$aIdx]['image_stale'] = true;
                    unset($draft['campaigns'][$idx]['groups'][$gIdx]['ads'][$aIdx]['image_hash']);
                }
            }
        }
    }
    // Одна сводная строка про быстрые ссылки (вместо 18 одинаковых), с реальной причиной от Директа
    if ($slFailed > 0) $report['warnings'][] = 'Быстрые ссылки не прикрепились у ' . $slFailed . ' объявлений' . ($slErr !== '' ? (' (' . trim($slErr) . ')') : '') . '.';
    // Картинки РСЯ: где нет вовсе и где Директ отклонил
    if ($imgMissing > 0) $report['warnings'][] = '⚠ Без картинки: ' . $imgMissing . ' РСЯ-объявлений — загрузите изображение (в РСЯ без картинки показ почти не идёт).';
    if ($imgStripped > 0) $report['warnings'][] = '⚠ Картинку не принял Директ у ' . $imgStripped . ' объявлений' . ($imgErr !== '' ? (' (' . $imgErr . ')') : '') . ' — перезагрузите изображение.';

    $draft['campaigns'][$idx]['deployed'] = array('id' => $cid, 'at' => date('c'),
        'groups' => $report['groups'], 'keywords' => $report['keywords'], 'ads' => $report['ads']);
    draft_save($project_id, $draft);
    return array('report' => $report);
}

// ОБРАТНАЯ синхронизация (Директ → наш черновик): загружаем актуальную структуру кампании из кабинета
// (группы, фразы, тексты объявлений с их Direct-ID) и перезаписываем ей группы черновика. Так подтягиваем
// правки, сделанные вручную в Директе. Быстрые ссылки/картинки/минус-слова групп при импорте не тянем
// (нет в лёгкой выборке) — тексты, фразы и структура важнее. Возвращает ['report'=>..] или ['error'=>..].
function draft_import_from_direct($project_id, $token, $idx) {
    require_once __DIR__ . '/direct.php';
    $draft = draft_get($project_id);
    if (!$draft || empty($draft['campaigns'][$idx])) return array('error' => 'no_campaign');
    $cid = !empty($draft['campaigns'][$idx]['deployed']['id']) ? (int)$draft['campaigns'][$idx]['deployed']['id'] : 0;
    if (!$cid) return array('error' => 'not_deployed', 'message' => 'Кампания ещё не залита — загружать нечего.');

    $liveGroups = direct_adgroups($token, $cid);
    if (isset($liveGroups['error'])) return array('error' => $liveGroups['error'], 'message' => isset($liveGroups['message']) ? $liveGroups['message'] : '');
    $liveKw = direct_keywords_list($token, $cid);
    $liveAds = direct_ads($token, $cid);
    $kwByGroup = array();
    foreach (isset($liveKw['keywords']) ? $liveKw['keywords'] : array() as $k) $kwByGroup[(int)$k['adgroup']][] = $k;
    $adsByGroup = array();
    foreach (isset($liveAds['ads']) ? $liveAds['ads'] : array() as $a) { $gid = (int)(isset($a['AdGroupId']) ? $a['AdGroupId'] : 0); $adsByGroup[$gid][] = $a; }

    $groups = array();
    foreach (isset($liveGroups['groups']) ? $liveGroups['groups'] : array() as $g) {
        $gid = (int)$g['Id'];
        $kws = array();
        foreach (isset($kwByGroup[$gid]) ? $kwByGroup[$gid] : array() as $k) $kws[] = array('phrase' => $k['phrase'], 'freq' => null, 'direct_id' => (int)$k['id']);
        $ads = array();
        foreach (isset($adsByGroup[$gid]) ? $adsByGroup[$gid] : array() as $a) {
            $ta = isset($a['TextAd']) && is_array($a['TextAd']) ? $a['TextAd'] : array();
            $ads[] = array(
                'title'  => isset($ta['Title'])  ? $ta['Title']  : '',
                'title2' => isset($ta['Title2']) ? $ta['Title2'] : '',
                'text'   => isset($ta['Text'])   ? $ta['Text']   : '',
                'url'    => isset($ta['Href'])   ? $ta['Href']   : '',
                'quick'  => array(), 'display' => '',
                'direct_id' => (int)$a['Id'],
            );
        }
        $groups[] = array('name' => isset($g['Name']) ? $g['Name'] : 'Группа', 'keywords' => $kws, 'ads' => $ads, 'minus_words' => array(), 'direct_id' => $gid);
    }
    if (empty($groups)) return array('error' => 'empty_live', 'message' => 'В кампании Директа нет групп (возможно, ещё на модерации).');

    $draft['campaigns'][$idx]['groups'] = $groups;
    $draft['campaigns'][$idx]['deployed']['at'] = date('c');
    draft_save($project_id, $draft);
    $kc = 0; $ac = 0; foreach ($groups as $g) { $kc += count($g['keywords']); $ac += count($g['ads']); }
    return array('report' => array('imported' => true, 'groups' => count($groups), 'keywords' => $kc, 'ads' => $ac));
}

// Синхронизировать уже залитую кампанию с Директом (полная сверка по Direct-ID): добавить новое,
// обновить изменённое, удалить убранное. Возвращает ['report'=>..] или ['error'=>..].
// $allowDelete=false (по умолчанию) — БЕЗОПАСНЫЙ режим: только добавляем новое и обновляем существующее,
// живые объявления/фразы/группы в Директе НЕ удаляем (даже если их убрали из черновика). Удаление — отдельным
// явным действием (см. action draft_sync с confirmDelete), чтобы смена бюджета/CPA случайно не снесла рекламу.
function draft_sync($project_id, $token, $idx, $allowDelete = false) {
    require_once __DIR__ . '/direct.php';
    $draft = draft_get($project_id);
    if (!$draft || empty($draft['campaigns'][$idx])) return array('error' => 'no_campaign');
    $camp = $draft['campaigns'][$idx];
    $cid = !empty($camp['deployed']['id']) ? (int)$camp['deployed']['id'] : 0;
    if (!$cid) return array('error' => 'not_deployed', 'message' => 'Кампания ещё не залита — используйте «Залить в Директ».');
    $brief = brief_get($project_id); if (!is_array($brief)) $brief = array();
    $utm = builder_utm($brief);
    $rep = array('updated' => 0, 'added_groups' => 0, 'added_kw' => 0, 'deleted_kw' => 0, 'added_ads' => 0, 'updated_ads' => 0, 'deleted_ads' => 0, 'deleted_groups' => 0, 'warnings' => array());

    // 1) Кампания: имя, бюджет, минус-слова
    $cu = direct_campaign_update($token, $cid, $camp);
    if (isset($cu['error'])) $rep['warnings'][] = 'Кампания: ' . $cu['error'] . ' ' . (isset($cu['message']) ? $cu['message'] : ''); else $rep['updated']++;

    // 2) Текущее состояние в Директе
    $liveKw = direct_keywords_list($token, $cid); $liveKw = isset($liveKw['keywords']) ? $liveKw['keywords'] : array();
    $liveAds = direct_ads($token, $cid); $liveAds = isset($liveAds['ads']) ? $liveAds['ads'] : array();
    // Множества ID, которые есть в черновике — чтобы вычислить удалённые
    $draftGroupIds = array(); $draftKwIds = array(); $draftAdIds = array();

    foreach ($draft['campaigns'][$idx]['groups'] as $gIdx => $g) {
        $agid = !empty($g['direct_id']) ? (int)$g['direct_id'] : 0;
        $rid = builder_region_for_group(isset($g['name']) ? $g['name'] : '');
        $minus = isset($g['minus_words']) ? $g['minus_words'] : array();
        if (!$agid) {
            // Новая группа — создаём
            $g2 = direct_adgroup_create($token, $cid, isset($g['name']) ? $g['name'] : 'Группа', $rid ? array($rid) : array(225), $minus);
            if (isset($g2['error'])) { $rep['warnings'][] = 'Новая группа «' . $g['name'] . '»: ' . $g2['error']; continue; }
            $agid = $g2['id']; $rep['added_groups']++;
            $draft['campaigns'][$idx]['groups'][$gIdx]['direct_id'] = $agid;
        } else {
            direct_adgroup_update($token, $agid, isset($g['name']) ? $g['name'] : null, $rid ? array($rid) : null);
        }
        $draftGroupIds[$agid] = true;

        // Фразы: добавить новые (без direct_id)
        $newPhrases = array();
        foreach ($g['keywords'] as $kIdx => $kk) {
            $did = is_array($kk) && !empty($kk['direct_id']) ? (int)$kk['direct_id'] : 0;
            if ($did) { $draftKwIds[$did] = true; continue; }
            $newPhrases[$kIdx] = is_array($kk) ? $kk['phrase'] : $kk;
        }
        if ($newPhrases) {
            $kw = direct_keywords_create($token, $agid, array_values($newPhrases));
            if (!isset($kw['error'])) {
                $rep['added_kw'] += $kw['added'];
                $byPhrase = array(); foreach ($kw['created'] as $cr) { $byPhrase[mb_strtolower($cr['phrase'])] = $cr['id']; $draftKwIds[$cr['id']] = true; }
                foreach ($newPhrases as $kIdx => $ph) {
                    $norm = mb_strtolower(direct_norm_keyword($ph));
                    if (isset($byPhrase[$norm])) $draft['campaigns'][$idx]['groups'][$gIdx]['keywords'][$kIdx]['direct_id'] = $byPhrase[$norm];
                }
            } else $rep['warnings'][] = 'Фразы «' . $g['name'] . '»: ' . $kw['error'];
        }

        // Объявления: новые → add, с direct_id → update
        foreach ($g['ads'] as $aIdx => $a) {
            if (empty($a['title'])) continue;
            $adid = !empty($a['direct_id']) ? (int)$a['direct_id'] : 0;
            if (!$adid) {
                $ad = direct_ad_create($token, $agid, $a, $utm);
                if (isset($ad['error'])) $rep['warnings'][] = 'Новое объявление: ' . $ad['error'];
                else { $rep['added_ads']++; $draft['campaigns'][$idx]['groups'][$gIdx]['ads'][$aIdx]['direct_id'] = $ad['id']; $draftAdIds[$ad['id']] = true; }
            } else {
                $draftAdIds[$adid] = true;
                $up = direct_ad_update($token, $adid, $a, $utm);
                if (isset($up['error'])) $rep['warnings'][] = 'Объявление ' . $adid . ': ' . $up['error']; else $rep['updated_ads']++;
            }
        }
    }

    // 3) Что есть в Директе, но убрано из черновика — кандидаты на удаление.
    $delKw = array();
    foreach ($liveKw as $lk) { if (empty($draftKwIds[$lk['id']])) $delKw[] = $lk['id']; }
    $delAds = array();
    foreach ($liveAds as $la) { $aid = (int)$la['Id']; if (empty($draftAdIds[$aid])) $delAds[] = $aid; }
    $liveGroupIds = array();
    foreach ($liveKw as $lk) $liveGroupIds[$lk['adgroup']] = true;
    foreach ($liveAds as $la) if (isset($la['AdGroupId'])) $liveGroupIds[(int)$la['AdGroupId']] = true;
    $delGroups = array();
    foreach (array_keys($liveGroupIds) as $lgid) { if (empty($draftGroupIds[$lgid])) $delGroups[] = $lgid; }

    if ($allowDelete) {
        // Явное удаление подтверждено пользователем.
        if ($delKw) { $d = direct_keywords_delete($token, $delKw); if (!isset($d['error'])) $rep['deleted_kw'] += $d['deleted']; }
        if ($delAds) { $d = direct_ads_delete($token, $delAds); if (!isset($d['error'])) $rep['deleted_ads'] += $d['deleted']; }
        if ($delGroups) { $d = direct_adgroups_delete($token, $delGroups); if (!isset($d['error'])) $rep['deleted_groups'] += $d['deleted']; }
    } else {
        // Безопасный режим: ничего не удаляем, только сообщаем сколько объектов в Директе больше нет в черновике.
        $rep['pending_delete'] = array('keywords' => count($delKw), 'ads' => count($delAds), 'groups' => count($delGroups));
    }

    $draft['campaigns'][$idx]['deployed']['at'] = date('c');
    draft_save($project_id, $draft);
    return array('report' => $rep);
}

// ИИ-фильтр релевантности: оставить фразы, относящиеся ($keepRelevant=true) или НЕ относящиеся (false) к продукту.
function builder_ai_relevance($phrases, $product, $keepRelevant = true) {
    $cfg = app_config();
    if (empty($cfg['DEEPSEEK_API_KEY']) || count($phrases) < 4) return $phrases;
    $list = array_slice(array_values($phrases), 0, 60);
    $prompt = "Продукт или услуга: " . mb_substr((string)$product, 0, 400) . ".\n"
        . "Ниже список поисковых фраз. Верни СТРОГО JSON {\"keep\":[\"фраза\", ...]} с фразами, "
        . ($keepRelevant
            ? "РЕЛЕВАНТНЫМИ этому продукту (по ним ищут потенциальные клиенты). Убери всё постороннее: фильмы, музыку, книги, лекарства, худеющих, игры, чужие бренды, общие слова не по теме."
            : "которые НЕ относятся к продукту (нецелевой трафик: фильмы, музыка, лекарства, худеющие, игры, посторонние темы). Это кандидаты в минус-слова. Оставь только явно нерелевантные.")
        . " Фразы бери из списка дословно.\nФразы:\n" . implode("\n", $list);
    $resp = builder_call_json($prompt, $cfg['DEEPSEEK_API_KEY'], 1500);
    if (isset($resp['error'])) return $phrases;
    require_once __DIR__ . '/ai_advisor.php';
    $p = ai_parse_json(isset($resp['content']) ? $resp['content'] : '');
    if (!is_array($p) || empty($p['keep']) || !is_array($p['keep'])) return $phrases;
    $keep = array(); foreach ($p['keep'] as $k) $keep[mb_strtolower(trim((string)$k))] = true;
    $out = array(); foreach ($phrases as $ph) { if (isset($keep[mb_strtolower($ph)])) $out[] = $ph; }
    return $out ? $out : $phrases;
}

// Подбор фраз «из статистики». $mode: 'keyword' (релевантные — в ключи) или 'minus' (нерелевантные — в минус-слова).
// $src — ['wordstat'=>bool,'metrika_token'=>..,'metrika_counter'=>..,'direct_token'=>..]. Возвращает [[phrase,freq,source,good], ...].
function builder_kw_suggest($project_id, $project, $brief, $seed, $existing, $src, $mode = 'keyword') {
    require_once __DIR__ . '/knowledge.php';
    require_once __DIR__ . '/wordstat.php';
    $exist = array(); foreach ((array)$existing as $e) $exist[mb_strtolower(trim((string)$e))] = true;
    $know = knowledge_for_ai($project_id);
    $excl = array(); foreach ($know['excluded'] as $e) $excl[mb_strtolower($e)] = true;
    foreach ($know['bad'] as $e) $excl[mb_strtolower($e)] = true;
    $good = array(); foreach ($know['good'] as $e) $good[mb_strtolower($e)] = true;
    $items = array();
    $add = function ($ph, $freq, $srcName) use (&$items, $exist, $excl, $good) {
        $ph = trim((string)$ph); if ($ph === '') return; $lc = mb_strtolower($ph);
        if (isset($exist[$lc]) || isset($excl[$lc])) return;
        $wc = count(preg_split('/\s+/u', $ph)); if ($wc < 1 || $wc > 7) return;
        if (!isset($items[$lc])) $items[$lc] = array('phrase' => $ph, 'freq' => $freq, 'source' => $srcName, 'good' => isset($good[$lc]));
        elseif ($freq && (!$items[$lc]['freq'] || $freq > $items[$lc]['freq'])) $items[$lc]['freq'] = $freq;
    };
    // Wordstat: для ключей — по сид-фразе; для минусов — по продукту (ИИ потом оставит нерелевантные).
    if (!empty($src['wordstat']) && wordstat_enabled()) {
        $ws = trim((string)$seed);
        if ($ws === '') $ws = builder_short_seed(isset($brief['product']) ? $brief['product'] : '', 4);
        if ($ws !== '') {
            $r = wordstat_top($ws, array(), 40);
            if (!isset($r['error'])) {
                foreach ($r['results'] as $x) $add($x['phrase'], $x['count'], 'wordstat');
                foreach ($r['associations'] as $x) $add($x['phrase'], $x['count'], 'wordstat');
            }
        }
    }
    // Метрика — только для ключей (поисковые запросы посетителей). Для минусов не используем.
    if ($mode === 'keyword' && !empty($src['metrika_token']) && !empty($src['metrika_counter'])) {
        require_once __DIR__ . '/yandex.php';
        $to = date('Y-m-d'); $from = date('Y-m-d', strtotime('-90 day'));
        $mp = yandex_metrika_search_phrases($src['metrika_token'], $src['metrika_counter'], $from, $to, null, 60);
        if (!isset($mp['error'])) foreach ($mp['phrases'] as $p) $add($p['query'], null, 'metrika');
    }
    if (!empty($src['direct_token'])) {
        $camps = direct_campaigns($src['direct_token']);
        if (!isset($camps['error'])) {
            $n = 0;
            foreach ($camps['campaigns'] as $c) {
                if ($n >= 5) break; $n++;
                $kl = direct_keywords_list($src['direct_token'], $c['Id']);
                if (!isset($kl['error'])) foreach ($kl['keywords'] as $k) $add($k['phrase'], null, 'direct');
            }
        }
    }
    // ИИ-фильтр релевантности по продукту (убирает фильмы/лекарства из ключей; для минусов — наоборот)
    $product = isset($brief['product']) && $brief['product'] !== '' ? $brief['product'] : (isset($project['domain']) ? $project['domain'] : '');
    if ($product !== '' && count($items) >= 4) {
        $phrases = array(); foreach ($items as $it) $phrases[] = $it['phrase'];
        $keep = builder_ai_relevance($phrases, $product, $mode === 'keyword');
        $keepSet = array(); foreach ($keep as $k) $keepSet[mb_strtolower($k)] = true;
        foreach (array_keys($items) as $lc) { if (!isset($keepSet[$lc])) unset($items[$lc]); }
    }
    $list = array_values($items);
    usort($list, function ($a, $b) {
        if ($a['good'] != $b['good']) return $a['good'] ? -1 : 1;
        return (int)($b['freq'] ? $b['freq'] : 0) - (int)($a['freq'] ? $a['freq'] : 0);
    });
    return array_slice($list, 0, 40);
}

// Перегенерировать ОДНО объявление под группу (Этап 3). Возвращает объявление или ['error'=>..].
function draft_regen_ad($project, $brief, $groupName, $keywords, $avoid = '') {
    $cfg = app_config();
    if (empty($cfg['DEEPSEEK_API_KEY'])) return array('error' => 'no_ai_key');
    $lim = builder_limits();
    $kw = array();
    foreach (array_slice(is_array($keywords) ? $keywords : array(), 0, 12) as $k) {
        $kw[] = is_array($k) ? (isset($k['phrase']) ? $k['phrase'] : '') : (string)$k;
    }
    $defUrl = trim(strtok((string)(isset($brief['landing']) ? $brief['landing'] : ''), "\n"));
    $prompt = "Ты копирайтер Яндекс.Директа. Напиши ОДНО поисковое объявление для сайта " . (isset($project['domain']) ? $project['domain'] : '') . ".\n"
        . "Группа: {$groupName}\n"
        . "Ключевые фразы группы: " . implode(', ', array_filter($kw)) . "\n"
        . (isset($brief['product']) && $brief['product'] !== '' ? ("Продукт: {$brief['product']}\n") : '')
        . (isset($brief['utp']) && $brief['utp'] !== '' ? ("УТП: " . str_replace("\n", '; ', $brief['utp']) . "\n") : '')
        . (isset($brief['stop']) && $brief['stop'] !== '' ? ("Нельзя использовать: {$brief['stop']}\n") : '')
        . ($avoid !== '' ? ("Сделай ВАРИАНТ, отличный от этого: {$avoid}\n") : '')
        . "\nВерни СТРОГО JSON: {\"title\":\"Заголовок 1\",\"title2\":\"Заголовок 2\",\"text\":\"Текст\",\"quick\":[\"Быстрая ссылка 1\",\"Быстрая ссылка 2\"],\"display\":\"короткий-путь\"}\n"
        . "Лимиты символов строго: Заголовок 1 до {$lim['title']}, Заголовок 2 до {$lim['title2']}, Текст до {$lim['text']}, быстрая ссылка до {$lim['quick']}, путь до {$lim['display']}. "
        . "Текст продающий, по-русски, без длинных тире. display — короткий транслит-путь без слэшей и домена (напр. udalenie-otzyvov).";
    $resp = builder_call_json($prompt, $cfg['DEEPSEEK_API_KEY'], 800);
    if (isset($resp['error'])) return array('error' => 'ai_failed', 'message' => isset($resp['message']) ? $resp['message'] : $resp['error']);
    require_once __DIR__ . '/ai_advisor.php';
    $parsed = ai_parse_json(isset($resp['content']) ? $resp['content'] : '');
    if (!is_array($parsed)) return array('error' => 'ai_bad_json', 'message' => 'ИИ вернул некорректный ответ');
    return array('ad' => builder_sanitize_ad($parsed, $defUrl));
}

// Сгенерировать ОДНУ новую группу (кластер) для кампании по брифу и контексту проекта.
// $existingNames — названия уже существующих групп (чтобы не повторяться). Возвращает ['group'=>..] или ['error'..].
function draft_gen_group($project_id, $project, $brief, $campType, $existingNames = array()) {
    $cfg = app_config();
    if (empty($cfg['DEEPSEEK_API_KEY'])) return array('error' => 'no_ai_key');
    require_once __DIR__ . '/knowledge.php';
    $know = knowledge_for_ai($project_id);
    $lim = builder_limits();
    $isRsya = ($campType === 'rsya');
    $exist = array();
    foreach ((array)$existingNames as $n) { $n = trim((string)$n); if ($n !== '') $exist[] = $n; }
    $prompt = "Ты медиапланер Яндекс.Директа. Добавь ОДНУ новую группу объявлений (кластер) для " . ($isRsya ? 'РСЯ' : 'поисковой') . " кампании сайта " . (isset($project['domain']) ? $project['domain'] : '') . ".\n"
        . (isset($brief['product']) && $brief['product'] !== '' ? ("Продукт: {$brief['product']}\n") : '')
        . (isset($brief['utp']) && $brief['utp'] !== '' ? ("УТП: " . str_replace("\n", '; ', $brief['utp']) . "\n") : '')
        . (isset($brief['geo']) && $brief['geo'] !== '' ? ("Гео: {$brief['geo']}\n") : '')
        . (isset($brief['stop']) && $brief['stop'] !== '' ? ("Нельзя использовать: {$brief['stop']}\n") : '')
        . ($exist ? ("Уже есть группы (НЕ повторяй их тематику): " . implode(', ', array_slice($exist, 0, 20)) . "\n") : '')
        . (!empty($know['good']) ? ("Приоритетные фразы: " . implode(', ', array_slice($know['good'], 0, 20)) . "\n") : '')
        . "\nВерни СТРОГО JSON: {\"name\":\"название кластера\",\"keywords\":[\"фраза1\",\"фраза2\"],\"ads\":[{\"title\":\"..\",\"title2\":\"..\",\"text\":\"..\",\"quick\":[\"..\",\"..\"],\"display\":\"путь\"}]}\n"
        . "Требования: 6-12 фраз одной тематики (новый угол/потребность, отличный от существующих групп), 2 объявления. "
        . ($isRsya ? "Для РСЯ фразы шире, тексты образные. " : "Для Поиска фразы коммерческие, точные. ")
        . "Лимиты символов строго: Заголовок 1 до {$lim['title']}, Заголовок 2 до {$lim['title2']}, Текст до {$lim['text']}, быстрая ссылка до {$lim['quick']}, путь до {$lim['display']}. По-русски, без длинных тире.";
    $resp = builder_call_json($prompt, $cfg['DEEPSEEK_API_KEY'], 1500);
    if (isset($resp['error'])) return array('error' => 'ai_failed', 'message' => isset($resp['message']) ? $resp['message'] : $resp['error']);
    require_once __DIR__ . '/ai_advisor.php';
    $p = ai_parse_json(isset($resp['content']) ? $resp['content'] : '');
    if (!is_array($p)) return array('error' => 'ai_bad_json', 'message' => 'ИИ вернул некорректный ответ');
    $defUrl = trim(strtok((string)(isset($brief['landing']) ? $brief['landing'] : ''), "\n"));
    $kws = array();
    foreach (array_slice(isset($p['keywords']) && is_array($p['keywords']) ? $p['keywords'] : array(), 0, 20) as $k) {
        $ph = trim((string)(is_array($k) ? (isset($k['phrase']) ? $k['phrase'] : '') : $k));
        if ($ph !== '') $kws[] = array('phrase' => $ph, 'freq' => null);
    }
    $ads = array();
    foreach (array_slice(isset($p['ads']) && is_array($p['ads']) ? $p['ads'] : array(), 0, 3) as $a) $ads[] = builder_sanitize_ad($a, $defUrl);
    if (!$ads) $ads[] = builder_sanitize_ad(array(), $defUrl);
    $group = array('name' => mb_substr(trim((string)(isset($p['name']) ? $p['name'] : 'Новая группа')), 0, 80), 'keywords' => $kws, 'ads' => $ads, 'minus_words' => array());
    return array('group' => $group);
}

// Промт для генерации картинки РСЯ (ИИ пишет описание сцены, картинку рисуем отдельно — через ChatGPT).
// Возвращает ['prompt'=>..] или ['error'=>..]. $adTitle/$groupName — контекст объявления.
function builder_img_prompt($project, $brief, $groupName, $adTitle) {
    $cfg = app_config();
    if (empty($cfg['DEEPSEEK_API_KEY'])) return array('error' => 'no_ai_key');
    $product = isset($brief['product']) ? $brief['product'] : '';
    $utp = isset($brief['utp']) ? str_replace("\n", '; ', $brief['utp']) : '';
    // Разнообразие: на каждый промт случайно выбираем стиль/ракурс/палитру/настроение, чтобы картинки не были однотипными.
    $styles = array('фотореалистично, студийный свет', 'чистая современная флэт-иллюстрация', 'мягкий 3D-рендер, лёгкие тени',
        'изометрическая иллюстрация', 'фото с малой глубиной резкости (боке)', 'минимализм, много воздуха',
        'яркая градиентная графика', 'реалистичное фото в интерьере', 'коллаж из предметов сверху (flat lay)');
    $angles = array('крупный план объекта', 'средний план', 'вид сверху', 'динамичный ракурс сбоку', 'предмет по центру композиции', 'объект в правой трети кадра');
    $palettes = array('светлая тёплая палитра', 'холодные сине-бирюзовые тона', 'контрастная яркая палитра', 'пастельные оттенки',
        'монохром с одним акцентным цветом', 'природная зелёно-бежевая гамма');
    $moods = array('доверие и надёжность', 'энергия и скорость', 'спокойствие и забота', 'премиальность', 'современность и технологичность', 'дружелюбие');
    $pick = function ($a) { return $a[array_rand($a)]; };
    $variant = 'Стиль: ' . $pick($styles) . '. Композиция: ' . $pick($angles) . '. Палитра: ' . $pick($palettes) . '. Настроение: ' . $pick($moods) . '.';
    // Если в группе/заголовке есть город — картинка должна КРУПНО показывать узнаваемый символ этого города.
    $city = builder_detect_city($groupName . ' ' . $adTitle);
    $cityLine = $city ? ("ВАЖНО: объявление про город {$city}. На картинке КРУПНО, на первом плане, должен быть узнаваемый жителями символ города "
        . "{$city} (известная достопримечательность, знаковое здание или силуэт города) — так, чтобы местный сразу узнал город. Без надписей с названием города (текст запрещён), узнавание только визуальное.\n") : '';
    $prompt = "Ты арт-директор рекламы. Составь промт для генерации РЕКЛАМНОЙ картинки для сети РСЯ Яндекс.Директа.\n"
        . "Продукт: {$product}\n"
        . ($utp !== '' ? "Преимущества: {$utp}\n" : '')
        . "Группа объявлений: {$groupName}\n"
        . ($adTitle !== '' ? "Заголовок объявления: {$adTitle}\n" : '')
        . $cityLine
        . "\nВ ЭТОТ РАЗ используй именно такой визуальный вариант (не шаблон, разнообразь): {$variant}\n"
        . "Верни СТРОГО JSON: {\"prompt\":\"<промт для генератора картинок на русском>\"}\n"
        . "Обязательные требования к картинке (учти в промте): релевантно продукту, "
        . "БЕЗ какого-либо текста, логотипов и надписей на картинке (в Директе текст на изображении запрещён), "
        . "с чётким фокусом на объекте, соотношение сторон 1:1. Промт 1-3 предложения, конкретный, живой, не повторяй общие фразы.";
    // Температуру повыше — для большего разнообразия формулировок
    $resp = builder_call_json($prompt, $cfg['DEEPSEEK_API_KEY'], 500, 1.1);
    if (isset($resp['error'])) return array('error' => 'ai_failed', 'message' => isset($resp['message']) ? $resp['message'] : $resp['error']);
    require_once __DIR__ . '/ai_advisor.php';
    $p = ai_parse_json(isset($resp['content']) ? $resp['content'] : '');
    $txt = (is_array($p) && !empty($p['prompt'])) ? trim((string)$p['prompt']) : trim((string)(isset($resp['content']) ? $resp['content'] : ''));
    if ($txt === '') return array('error' => 'ai_bad_json', 'message' => 'ИИ не вернул промт');
    return array('prompt' => mb_substr($txt, 0, 1000));
}

// Загрузить картинку в аккаунт Директа. $dataUrl — data:URL (base64) из формы. Возвращает ['hash'=>..,'preview'=>dataUrl] или ['error'=>..].
function builder_img_upload($token, $name, $dataUrl) {
    require_once __DIR__ . '/direct.php';
    $dataUrl = (string)$dataUrl;
    // Принимаем и data:URL, и чистый base64
    if (preg_match('#^data:([\w/+.-]+);base64,(.*)$#is', $dataUrl, $m)) $raw = base64_decode($m[2]);
    else $raw = base64_decode($dataUrl);
    if ($raw === false || $raw === '') return array('error' => 'bad_image', 'message' => 'Не удалось прочитать изображение');
    $up = direct_image_upload($token, $name, $raw);
    if (isset($up['error'])) return $up;
    return array('hash' => $up['hash']);
}
