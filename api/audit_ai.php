<?php
/**
 * POST /api/audit_ai.php
 *   { "action":"brief",  "id":123 | "domain":"site.ru", "t":..., "hp":"" }
 *   { "action":"unlock", "id":123 | "domain":"site.ru", "email":"a@b.ru", "utm":{...}, "t":..., "hp":"" }
 *
 * brief  — ИИ-вывод по уже сделанному аудиту простыми словами + готовый новый Title.
 * unlock — посетитель оставил почту: отдаём все готовые исправления, заводим заявку в Б24
 *          (с настоящим адресом, который человек ввёл сам) и шлём ссылку на отчёт.
 * Отдельный файл специально: ошибка здесь не ломает сам аудит (audit.php).
 */
require_once __DIR__ . '/../lib/db.php';
require_once __DIR__ . '/../lib/security.php';
require_once __DIR__ . '/../lib/lead.php';
require_once __DIR__ . '/../lib/mailer.php';

$cfg = app_config();
header('Content-Type: application/json; charset=utf-8');
$allowedOrigins = array($cfg['APP_URL'], 'https://imtera.ru', 'https://www.imtera.ru', 'https://new.imtera.ru');
$origin = isset($_SERVER['HTTP_ORIGIN']) ? $_SERVER['HTTP_ORIGIN'] : '';
header('Access-Control-Allow-Origin: ' . (in_array($origin, $allowedOrigins, true) ? $origin : $cfg['APP_URL']));
header('Vary: Origin');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

function aa_out($a, $code = 200) {
    http_response_code($code);
    echo json_encode($a, JSON_UNESCAPED_UNICODE);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(204); exit; }
if ($_SERVER['REQUEST_METHOD'] !== 'POST') aa_out(array('ok' => false, 'error' => 'POST only'), 405);

$body = json_decode(file_get_contents('php://input'), true);
if (!is_array($body)) $body = array();
$action = isset($body['action']) ? (string) $body['action'] : 'brief';

// Антибот: honeypot + подписанный токен страницы (как у остальных запросов лендинга).
if (!sec_request_ok($cfg, $body, client_ip(), false)) {
    aa_out(array('ok' => false, 'error' => 'Не удалось подтвердить запрос. Обновите страницу и попробуйте снова.'), 403);
}

// Хранилище ИИ-выводов: один ряд на аудит, чтобы не платить за повторные запросы.
function aa_schema() {
    db()->exec(
        "CREATE TABLE IF NOT EXISTS audit_ai (
            audit_id INT UNSIGNED NOT NULL,
            data MEDIUMTEXT NOT NULL,
            email VARCHAR(190) NULL,
            created_at DATETIME NOT NULL,
            PRIMARY KEY (audit_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    );
    db()->exec(
        "CREATE TABLE IF NOT EXISTS audit_unlock_log (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            audit_id INT UNSIGNED NOT NULL,
            domain VARCHAR(190) NOT NULL,
            email VARCHAR(190) NOT NULL,
            ip VARCHAR(64) NULL,
            b24_id INT UNSIGNED NULL,
            created_at DATETIME NOT NULL,
            PRIMARY KEY (id),
            KEY k_ip (ip, created_at),
            KEY k_email (email)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    );
    // kind: 'fix' (нажал «Исправить»), 'pdf' (нажал «Скачать отчёт»), иначе — открыл исправления.
    // name/phone — контакты из формы (для блока «Все заявки» в админке). Миграция безопасна при повторе.
    try { db()->exec("ALTER TABLE audit_unlock_log ADD COLUMN kind VARCHAR(16) NULL"); } catch (Exception $e) {}
    try { db()->exec("ALTER TABLE audit_unlock_log ADD COLUMN name VARCHAR(190) NULL"); } catch (Exception $e) {}
    try { db()->exec("ALTER TABLE audit_unlock_log ADD COLUMN phone VARCHAR(40) NULL"); } catch (Exception $e) {}
}

// Найти аудит: по id, иначе последний по домену.
function aa_load($body) {
    $id = isset($body['id']) ? (int) $body['id'] : 0;
    if ($id > 0) {
        $st = db()->prepare("SELECT id, domain, report FROM audits WHERE id = ? LIMIT 1");
        $st->execute(array($id));
    } else {
        $domain = isset($body['domain']) ? trim((string) $body['domain']) : '';
        $domain = preg_replace('/^https?:\/\//i', '', $domain);
        $domain = preg_replace('/\/.*$/', '', $domain);
        $domain = preg_replace('/^www\./i', '', mb_strtolower($domain));
        if ($domain === '' || strpos($domain, '.') === false) return null;
        $st = db()->prepare("SELECT id, domain, report FROM audits WHERE domain = ? OR domain = ? ORDER BY id DESC LIMIT 1");
        $st->execute(array($domain, 'www.' . $domain));
    }
    $row = $st->fetch();
    if (!$row || empty($row['report'])) return null;
    $rep = json_decode($row['report'], true);
    if (!is_array($rep) || empty($rep['ok'])) return null;
    return array('id' => (int) $row['id'], 'domain' => (string) $row['domain'], 'rep' => $rep);
}

// Запрос к DeepSeek со строгим JSON в ответе.
function aa_deepseek($prompt, $key) {
    $payload = json_encode(array(
        'model' => 'deepseek-chat',
        'max_tokens' => 1800,
        'temperature' => 0.4,
        'response_format' => array('type' => 'json_object'),
        'messages' => array(
            array('role' => 'system', 'content' => 'Ты опытный маркетолог и SEO-специалист. Объясняешь владельцу бизнеса простыми словами, без терминов и без воды. Отвечай строго одним JSON-объектом.'),
            array('role' => 'user', 'content' => $prompt),
        ),
    ), JSON_UNESCAPED_UNICODE);
    $ch = curl_init('https://api.deepseek.com/chat/completions');
    curl_setopt_array($ch, array(
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_TIMEOUT => 60,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_HTTPHEADER => array('Content-Type: application/json', 'Authorization: Bearer ' . $key),
        CURLOPT_POSTFIELDS => $payload,
    ));
    $raw = curl_exec($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    unset($ch);
    if ($code !== 200) return null;
    $d = json_decode($raw, true);
    $txt = isset($d['choices'][0]['message']['content']) ? trim($d['choices'][0]['message']['content']) : '';
    if (preg_match('/\{.*\}/s', $txt, $m)) $txt = $m[0];
    $j = json_decode($txt, true);
    return is_array($j) ? $j : null;
}

function aa_s($v, $max) {
    if (is_array($v)) $v = implode(' ', array_map('strval', $v));
    $v = trim(preg_replace('/\s+/u', ' ', (string) $v));
    // длинные тире в текстах не используем
    $v = str_replace(array(' — ', ' – '), ', ', $v);
    $v = str_replace(array('—', '–'), '-', $v);
    return mb_substr($v, 0, $max);
}

// Сформировать ИИ-вывод по отчёту аудита.
function aa_build($rep, $key) {
    $agg = isset($rep['aggregate']) && is_array($rep['aggregate']) ? $rep['aggregate'] : array();
    $ctx = isset($agg['ctx']) && is_array($agg['ctx']) ? $agg['ctx'] : array();
    $g = function ($k) use ($ctx) { return isset($ctx[$k]) && is_string($ctx[$k]) ? $ctx[$k] : ''; };

    $issues = array();
    $secs = isset($rep['sections']) && is_array($rep['sections']) ? $rep['sections'] : array();
    foreach ($secs as $s) {
        $items = isset($s['items']) && is_array($s['items']) ? $s['items'] : array();
        foreach ($items as $it) {
            $stt = isset($it['status']) ? $it['status'] : '';
            if ($stt !== 'err' && $stt !== 'warn') continue;
            $issues[] = ($stt === 'err' ? '[критично] ' : '[средне] ') . (isset($it['title']) ? $it['title'] : '')
                . (!empty($it['val']) && is_string($it['val']) ? ' (сейчас: ' . mb_substr($it['val'], 0, 90) . ')' : '');
        }
    }
    $issues = array_slice($issues, 0, 22);
    $h2s = isset($ctx['h2s']) && is_array($ctx['h2s']) ? implode(' | ', array_slice($ctx['h2s'], 0, 6)) : '';

    $prompt = "Данные страницы сайта после автоматической проверки.\n"
        . 'Адрес: ' . (isset($rep['url']) ? $rep['url'] : '') . "\n"
        . 'Оценка: ' . (isset($rep['score']) ? $rep['score'] : '?') . " из 100\n"
        . 'Title сейчас: «' . ($g('title') !== '' ? $g('title') : 'нет') . "»\n"
        . 'Description сейчас: «' . ($g('desc') !== '' ? mb_substr($g('desc'), 0, 300) : 'нет') . "»\n"
        . 'H1 сейчас: «' . ($g('h1') !== '' ? $g('h1') : 'нет') . "»\n"
        . 'Подзаголовки: ' . ($h2s !== '' ? $h2s : 'нет') . "\n"
        . 'Цена на странице: ' . ($g('price') !== '' ? $g('price') : 'не найдена') . "\n\n"
        . "Найденные проблемы:\n" . ($issues ? implode("\n", $issues) : 'серьёзных проблем нет') . "\n\n"
        . "Верни JSON с полями:\n"
        . "about: одна фраза, чем занимается компания (по title, h1 и подзаголовкам). Если понять нельзя, пустая строка.\n"
        . "summary: 2 предложения владельцу бизнеса: в каком состоянии страница и что это значит для потока клиентов из поиска. Без терминов.\n"
        . "losses: массив ровно из 3 объектов {title, text}. title: что теряет бизнес, до 6 слов. text: одно предложение простыми словами, почему так выходит и к чему ведёт. Опирайся только на найденные проблемы.\n"
        . "first: одно предложение, с чего начать в первую очередь.\n"
        . "fix_title: новый Title для этой страницы, 50-65 символов, с главным запросом и выгодой, на языке страницы.\n"
        . "fix_description: новый Description, 140-160 символов, с выгодой и призывом.\n"
        . "fix_h1: новый заголовок H1, до 70 символов.\n"
        . "fix_faq: массив из 3 объектов {q, a}: вопросы, которые клиенты задают про эту услугу или товар, и короткие ответы на 1-2 предложения. Не выдумывай цены, сроки и гарантии, которых нет в данных.\n"
        . "fix_ai_text: абзац на 50-70 слов о компании или услуге, который нейросети удобно процитировать в ответе. Только факты из данных страницы.\n"
        . "Не используй длинное тире. Не выдумывай факты о компании.";

    $j = aa_deepseek($prompt, $key);
    if (!$j) return null;

    $losses = array();
    if (isset($j['losses']) && is_array($j['losses'])) {
        foreach ($j['losses'] as $l) {
            if (!is_array($l)) continue;
            $t = aa_s(isset($l['title']) ? $l['title'] : '', 80);
            $x = aa_s(isset($l['text']) ? $l['text'] : '', 320);
            if ($t !== '' && $x !== '') $losses[] = array('title' => $t, 'text' => $x);
            if (count($losses) >= 3) break;
        }
    }
    $faq = array();
    if (isset($j['fix_faq']) && is_array($j['fix_faq'])) {
        foreach ($j['fix_faq'] as $f) {
            if (!is_array($f)) continue;
            $q = aa_s(isset($f['q']) ? $f['q'] : '', 160);
            $a = aa_s(isset($f['a']) ? $f['a'] : '', 400);
            if ($q !== '' && $a !== '') $faq[] = array('q' => $q, 'a' => $a);
            if (count($faq) >= 3) break;
        }
    }
    $summary = aa_s(isset($j['summary']) ? $j['summary'] : '', 500);
    if ($summary === '' && !$losses) return null;

    return array(
        'about'   => aa_s(isset($j['about']) ? $j['about'] : '', 200),
        'summary' => $summary,
        'losses'  => $losses,
        'first'   => aa_s(isset($j['first']) ? $j['first'] : '', 300),
        'cur'     => array('title' => mb_substr($g('title'), 0, 200), 'description' => mb_substr($g('desc'), 0, 320), 'h1' => mb_substr($g('h1'), 0, 200)),
        'fixes'   => array(
            'title'       => aa_s(isset($j['fix_title']) ? $j['fix_title'] : '', 120),
            'description' => aa_s(isset($j['fix_description']) ? $j['fix_description'] : '', 260),
            'h1'          => aa_s(isset($j['fix_h1']) ? $j['fix_h1'] : '', 120),
            'faq'         => $faq,
            'ai_text'     => aa_s(isset($j['fix_ai_text']) ? $j['fix_ai_text'] : '', 700),
        ),
    );
}

// Получить ИИ-вывод: из кэша или сгенерировать.
function aa_get($audit, $cfg) {
    $st = db()->prepare("SELECT data FROM audit_ai WHERE audit_id = ? LIMIT 1");
    $st->execute(array($audit['id']));
    $raw = $st->fetchColumn();
    if ($raw) {
        $d = json_decode($raw, true);
        if (is_array($d)) return $d;
    }
    if (empty($cfg['DEEPSEEK_API_KEY'])) return null;
    $d = aa_build($audit['rep'], $cfg['DEEPSEEK_API_KEY']);
    if (!$d) return null;
    $st = db()->prepare("REPLACE INTO audit_ai (audit_id, data, email, created_at) VALUES (?,?,NULL,NOW())");
    $st->execute(array($audit['id'], json_encode($d, JSON_UNESCAPED_UNICODE)));
    return $d;
}

// Что отдаём без почты: вывод целиком, из исправлений только Title; остальное списком названий.
function aa_public($d, $full) {
    $out = array(
        'about' => $d['about'], 'summary' => $d['summary'], 'losses' => $d['losses'], 'first' => $d['first'],
        'cur' => $d['cur'], 'unlocked' => $full,
    );
    if ($full) {
        $out['fixes'] = $d['fixes'];
    } else {
        $out['fixes'] = array('title' => $d['fixes']['title']);
        $locked = array();
        if ($d['fixes']['description'] !== '') $locked[] = 'Новый Description';
        if ($d['fixes']['h1'] !== '') $locked[] = 'Новый заголовок H1';
        if ($d['fixes']['faq']) $locked[] = 'Блок вопросов и ответов (' . count($d['fixes']['faq']) . ')';
        if ($d['fixes']['ai_text'] !== '') $locked[] = 'Абзац для ответов нейросетей';
        $out['locked'] = $locked;
    }
    return $out;
}

// Вызов метода Б24 тем же входящим вебхуком, что создаёт лиды (в конфиге он оканчивается на crm.lead.add.json).
function aa_b24($cfg, $method, $params) {
    $hook = isset($cfg['B24_LEAD_WEBHOOK']) ? $cfg['B24_LEAD_WEBHOOK'] : '';
    if (!$hook || strpos($hook, 'your-portal') !== false) return null;
    $base = preg_replace('~crm\.lead\.add(\.json)?/?$~i', '', rtrim($hook, '/'));
    $ch = curl_init();
    curl_setopt_array($ch, array(
        CURLOPT_URL => rtrim($base, '/') . '/' . $method . '.json',
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => http_build_query($params),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 15,
        CURLOPT_CONNECTTIMEOUT => 10,
    ));
    $resp = curl_exec($ch);
    unset($ch);
    $j = json_decode((string) $resp, true);
    return is_array($j) ? $j : null;
}

// Заявка в Б24: если по этому домену уже есть лид аудита, дописываем в него; иначе создаём новый.
// $p: email, name, phone, kind ('fix' — просит исправить, 'pdf' — просит отчёт, иначе открыл исправления), utm.
function aa_lead($cfg, $audit, $p) {
    $domain = preg_replace('/^www\./i', '', mb_strtolower($audit['domain']));
    $what = $p['kind'] === 'fix' ? 'просит исправить ошибки на сайте'
          : (($p['kind'] === 'pdf' || $p['kind'] === 'download') ? 'запросил отчёт по аудиту (отправить вручную)' : 'открыл готовые исправления');
    $line = "ЗАЯВКА с аудита: посетитель " . $what . ".\n"
          . "Имя: " . ($p['name'] !== '' ? $p['name'] : 'не указано') . "\n"
          . "Телефон: " . ($p['phone'] !== '' ? $p['phone'] : 'не указан') . "\n"
          . "Почта: " . $p['email'] . "\n";
    // Контакты человек оставил сам, поэтому кладём их и в поля лида.
    $contactFields = array('EMAIL' => array(array('VALUE' => $p['email'], 'VALUE_TYPE' => 'WORK')));
    if ($p['phone'] !== '') $contactFields['PHONE'] = array(array('VALUE' => $p['phone'], 'VALUE_TYPE' => 'WORK'));
    if ($p['name'] !== '') $contactFields['NAME'] = $p['name'];

    $existing = 0;
    try {
        lead_ensure_schema();
        $st = db()->prepare("SELECT b24_id FROM leads_log WHERE domain = ? AND b24_id IS NOT NULL AND created_at > NOW() - INTERVAL 30 DAY ORDER BY id DESC LIMIT 1");
        $st->execute(array($domain));
        $existing = (int) $st->fetchColumn();
    } catch (Exception $e) { $existing = 0; }

    if ($existing > 0) {
        $cur = aa_b24($cfg, 'crm.lead.get', array('id' => $existing));
        if ($cur && !empty($cur['result']['ID'])) {
            $old = isset($cur['result']['COMMENTS']) ? (string) $cur['result']['COMMENTS'] : '';
            $upd = aa_b24($cfg, 'crm.lead.update', array('id' => $existing, 'fields' => array(
                'TITLE' => 'SEO-аудит (заявка): ' . $domain,
                'COMMENTS' => nl2br($line) . '<br>' . $old,
            ) + $contactFields));
            if ($upd && !empty($upd['result'])) return $existing;
        }
    }

    $comment = $line
        . "Проверяемый сайт: " . $domain . "\n"
        . "Отчёт по аудиту (откроется и сразу предложит сохранить в PDF): https://imtera.ru/seo-audit/?u=" . rawurlencode($domain) . "&pdf=1\n"
        . ($p['utm'] !== '' ? "UTM: " . $p['utm'] . "\n" : '');
    $fields = array(
        'TITLE' => 'SEO-аудит (заявка): ' . $domain,
        'NAME' => $domain,
        'COMPANY_TITLE' => $domain,
        'STATUS_ID' => !empty($cfg['B24_AUDIT_STATUS_ID']) ? $cfg['B24_AUDIT_STATUS_ID'] : 'UC_VC74PA',
        'SOURCE_ID' => 'WEB',
        'SOURCE_DESCRIPTION' => 'Лид-магнит SEO/GEO аудит (imtera.ru/seo-audit)',
        'COMMENTS' => $comment,
    );
    $fields = $contactFields + $fields;
    // UTM-метки в стандартные поля лида (если пришли) — для источников/аналитики Б24.
    if ($p['utm'] !== '') {
        parse_str($p['utm'], $uu);
        foreach (array('utm_source','utm_medium','utm_campaign','utm_content','utm_term') as $k) {
            if (!empty($uu[$k])) $fields[strtoupper($k)] = substr((string)$uu[$k], 0, 190);
        }
    }
    if (isset($cfg['B24_LEAD_ASSIGNED']) && $cfg['B24_LEAD_ASSIGNED']) $fields['ASSIGNED_BY_ID'] = $cfg['B24_LEAD_ASSIGNED'];
    $add = aa_b24($cfg, 'crm.lead.add', array('fields' => $fields, 'params' => array('REGISTER_SONET_EVENT' => 'Y')));
    return ($add && !empty($add['result'])) ? (int) $add['result'] : 0;
}

// Отчёт для письма: вывод ИИ, готовые исправления и все найденные проблемы с рекомендациями.
function aa_report_html($audit, $d, $name) {
    $e = function ($v) { return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); };
    $rep = $audit['rep'];
    $dom = preg_replace('/^www\./i', '', $audit['domain']);
    $link = 'https://imtera.ru/seo-audit/?u=' . rawurlencode($dom);
    $h2 = 'font-size:17px;margin:26px 0 10px;padding-bottom:6px;border-bottom:1px solid #e3e8f0;color:#141a26';
    $box = 'border:1px solid #e3e8f0;border-radius:10px;padding:12px 14px;margin-bottom:9px';
    $h = '<div style="font-family:Arial,Helvetica,sans-serif;max-width:640px;margin:0 auto;padding:24px;color:#141a26;font-size:14px;line-height:1.6">';
    $h .= '<p>' . ($name !== '' ? $e($name) . ', здравствуйте.' : 'Здравствуйте.') . '</p>';
    $h .= '<p>Вы проверяли сайт ' . $e($dom) . ' в нашем аудите. Ниже отчёт: что нашли и как это исправить.</p>';
    $h .= '<p style="font-size:16px"><b>Оценка страницы: ' . (isset($rep['score']) ? (int) $rep['score'] : 0) . ' из 100</b></p>';
    if ($d) {
        $h .= '<h2 style="' . $h2 . '">Главное</h2>';
        if ($d['summary'] !== '') $h .= '<p>' . $e($d['summary']) . '</p>';
        foreach ($d['losses'] as $i => $l) $h .= '<p style="margin:6px 0"><b>' . ($i + 1) . '. ' . $e($l['title']) . '.</b> ' . $e($l['text']) . '</p>';
        if ($d['first'] !== '') $h .= '<p><b>С чего начать:</b> ' . $e($d['first']) . '</p>';
        $fx = $d['fixes']; $rows = array();
        if ($fx['title'] !== '') $rows[] = array('Title', $fx['title']);
        if ($fx['description'] !== '') $rows[] = array('Description', $fx['description']);
        if ($fx['h1'] !== '') $rows[] = array('Заголовок H1', $fx['h1']);
        foreach ($fx['faq'] as $i => $f) $rows[] = array('Вопрос и ответ ' . ($i + 1), $f['q'] . ' ' . $f['a']);
        if ($fx['ai_text'] !== '') $rows[] = array('Абзац для ответов нейросетей', $fx['ai_text']);
        if ($rows) {
            $h .= '<h2 style="' . $h2 . '">Готовые тексты для страницы</h2>';
            foreach ($rows as $r) $h .= '<div style="' . $box . '"><div style="font-size:11px;font-weight:bold;text-transform:uppercase;color:#6b7690;margin-bottom:4px">' . $e($r[0]) . '</div>' . $e($r[1]) . '</div>';
        }
    }
    $prob = '';
    $n = 0;
    $names = array('err' => array('Критично', '#d94a3d'), 'warn' => array('Средне', '#c47f1e'), 'info' => array('Рекомендация', '#3b74ff'));
    foreach (array('err', 'warn', 'info') as $lvl) {
        $secs = isset($rep['sections']) && is_array($rep['sections']) ? $rep['sections'] : array();
        foreach ($secs as $s) {
            $items = isset($s['items']) && is_array($s['items']) ? $s['items'] : array();
            foreach ($items as $it) {
                if (!isset($it['status']) || $it['status'] !== $lvl) continue;
                $n++;
                $fix = isset($it['fix']) && is_array($it['fix']) ? $it['fix'] : array();
                $rec = !empty($fix['desc']) ? $fix['desc'] : (!empty($fix['title']) ? $fix['title'] : '');
                // Готовый код из рекомендации (разметка Schema.org и т.п.) - раньше нигде не выводился, текст обрывался.
                $code = !empty($fix['code']) && is_string($fix['code']) ? $fix['code'] : '';
                $pre  = 'white-space:pre-wrap;word-break:break-word;background:#f5f7fb;border:1px solid #e3e8f0;border-radius:8px;padding:9px 11px;font-size:11px;line-height:1.5;margin:6px 0 0;font-family:Consolas,monospace';
                $prob .= '<div style="' . $box . '">'
                    . '<div style="font-size:11px;font-weight:bold;text-transform:uppercase;color:' . $names[$lvl][1] . '">' . $n . '. ' . $names[$lvl][0] . ' · ' . $e(isset($s['title']) ? $s['title'] : '') . '</div>'
                    . '<div style="font-size:15px;font-weight:bold;margin:3px 0 5px">' . $e(isset($it['title']) ? $it['title'] : '') . '</div>'
                    . (!empty($it['desc']) && is_string($it['desc']) ? '<div style="color:#44506b;margin-bottom:5px">' . $e($it['desc']) . '</div>' : '')
                    . (!empty($it['impact']) && is_string($it['impact']) ? '<div><b>Влияние:</b> ' . $e($it['impact']) . '</div>' : '')
                    . (is_string($rec) && $rec !== '' ? '<div><b>Что сделать:</b> ' . $e($rec) . '</div>' : '')
                    . ($code !== '' ? '<pre style="' . $pre . '">' . $e($code) . '</pre>' : '')
                    . '</div>';
            }
        }
    }
    if ($prob !== '') $h .= '<h2 style="' . $h2 . '">Найденные проблемы (' . $n . ')</h2>' . $prob;
    $h .= '<p style="margin:24px 0"><a href="' . $e($link) . '" style="background:#3b74ff;color:#fff;text-decoration:none;padding:12px 22px;border-radius:10px;font-weight:bold;display:inline-block">Открыть отчёт на сайте</a></p>';
    $h .= '<p>Если хотите, чтобы мы исправили это за вас, просто ответьте на письмо.</p>';
    $h .= '<p style="color:#5b6577">Ирина Старун, Imtera<br>https://imtera.ru</p></div>';
    return $h;
}

// Отправка HTML-письма с ящика проекта Imtera (настройки лежат выше корня сайта, пароль только там).
// Возвращает true или короткий текст ошибки без пароля.
function aa_smtp($to, $subject, $html) {
    $file = __DIR__ . '/../../crm_agent_mail_imtera.php';
    if (!is_file($file)) return 'нет настроек ящика';
    $m = include $file;
    if (!is_array($m)) return 'нет настроек ящика';
    $cfg = $m + array('host' => 'mail.hostland.ru', 'port' => 465, 'secure' => 'ssl', 'user' => '', 'pass' => '', 'from' => '', 'from_name' => '', 'bcc_self' => true);
    if ($cfg['user'] === '' || $cfg['pass'] === '' || $cfg['from'] === '') return 'ящик не настроен';
    if (!extension_loaded('openssl')) return 'нет openssl';
    $ctx = stream_context_create(array('ssl' => array('verify_peer' => true, 'verify_peer_name' => true)));
    $fp = @stream_socket_client(($cfg['secure'] === 'ssl' ? 'ssl://' : 'tcp://') . $cfg['host'] . ':' . (int) $cfg['port'], $en, $es, 20, STREAM_CLIENT_CONNECT, $ctx);
    if (!$fp) return 'нет соединения с почтовым сервером';
    stream_set_timeout($fp, 25);
    $read = function () use ($fp) {
        $d = '';
        while (($l = fgets($fp, 2048)) !== false) { $d .= $l; if (strlen($l) < 4 || $l[3] === ' ') break; }
        return $d;
    };
    $step = function ($cmd, $codes) use ($fp, $read) {
        if ($cmd !== null) fwrite($fp, $cmd . "\r\n");
        $r = $read();
        return in_array(substr($r, 0, 3), $codes, true) ? true : ('ответ сервера: ' . trim(mb_substr($r, 0, 160, 'UTF-8')));
    };
    $seq = array(array(null, array('220')), array('EHLO app.imtera.ru', array('250')));
    foreach ($seq as $q) { $r = $step($q[0], $q[1]); if ($r !== true) { fclose($fp); return $r; } }
    if ($cfg['secure'] === 'tls') {
        $r = $step('STARTTLS', array('220')); if ($r !== true) { fclose($fp); return $r; }
        if (!@stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) { fclose($fp); return 'не удалось включить шифрование'; }
        $r = $step('EHLO app.imtera.ru', array('250')); if ($r !== true) { fclose($fp); return $r; }
    }
    $r = $step('AUTH LOGIN', array('334')); if ($r !== true) { fclose($fp); return $r; }
    $r = $step(base64_encode($cfg['user']), array('334')); if ($r !== true) { fclose($fp); return $r; }
    $r = $step(base64_encode($cfg['pass']), array('235')); if ($r !== true) { fclose($fp); return 'почтовый сервер не принял логин или пароль'; }
    $r = $step('MAIL FROM:<' . $cfg['from'] . '>', array('250')); if ($r !== true) { fclose($fp); return $r; }
    $rcpt = array($to);
    if (!empty($cfg['bcc_self']) && strtolower($to) !== strtolower($cfg['from'])) $rcpt[] = $cfg['from']; // копия в сам ящик
    foreach ($rcpt as $x) { $r = $step('RCPT TO:<' . $x . '>', array('250', '251')); if ($r !== true) { fclose($fp); return $r; } }
    $r = $step('DATA', array('354')); if ($r !== true) { fclose($fp); return $r; }
    $enc = function ($v) { return '=?UTF-8?B?' . base64_encode($v) . '?='; };
    $b64 = function ($t) { return rtrim(chunk_split(base64_encode($t), 76, "\r\n")); };
    $plain = trim(html_entity_decode(strip_tags(preg_replace('~<(br|/p|/div|/h2)[^>]*>~i', "\n", $html)), ENT_QUOTES, 'UTF-8'));
    $plain = preg_replace("/\n{3,}/", "\n\n", $plain);
    $bnd = 'b' . bin2hex(random_bytes(12));
    $hd = array(
        'Date: ' . date('r'),
        'From: ' . $enc($cfg['from_name']) . ' <' . $cfg['from'] . '>',
        'To: <' . $to . '>',
        'Subject: ' . $enc($subject),
        'Message-ID: <' . bin2hex(random_bytes(12)) . '@imtera.ru>',
        'Reply-To: <' . $cfg['from'] . '>',
        'MIME-Version: 1.0',
        'Content-Type: multipart/alternative; boundary="' . $bnd . '"',
    );
    $raw = implode("\r\n", $hd) . "\r\n\r\n"
        . '--' . $bnd . "\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n" . $b64(str_replace("\n", "\r\n", $plain)) . "\r\n"
        . '--' . $bnd . "\r\nContent-Type: text/html; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n" . $b64($html) . "\r\n"
        . '--' . $bnd . '--';
    fwrite($fp, $raw . "\r\n");
    $r = $step('.', array('250')); if ($r !== true) { fclose($fp); return $r; }
    $step('QUIT', array('221')); fclose($fp);
    return true;
}

try {
    aa_schema();
    $audit = aa_load($body);
    if (!$audit) aa_out(array('ok' => false, 'error' => 'Аудит не найден. Запустите проверку ещё раз.'), 404);

    if ($action === 'brief') {
        // Вывод считается один раз на аудит и берётся из кэша; число самих аудитов ограничено лимитами audit.php.
        $d = aa_get($audit, $cfg);
        if (!$d) aa_out(array('ok' => false, 'error' => 'ai_unavailable'));
        aa_out(array('ok' => true, 'id' => $audit['id'], 'ai' => aa_public($d, false)));
    }

    if ($action === 'unlock') {
        $email = isset($body['email']) ? mb_strtolower(trim((string) $body['email'])) : '';
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || !lead_email_ok($email)) {
            aa_out(array('ok' => false, 'error' => 'Проверьте адрес почты.'), 422);
        }
        $ip = client_ip();
        // Анти-спам: не больше 10 выдач в час с одного адреса.
        $st = db()->prepare("SELECT COUNT(*) FROM audit_unlock_log WHERE ip = ? AND created_at > NOW() - INTERVAL 1 HOUR");
        $st->execute(array((string) $ip));
        if ((int) $st->fetchColumn() >= 10) aa_out(array('ok' => false, 'error' => 'Слишком много запросов. Попробуйте позже.'), 429);

        $d = aa_get($audit, $cfg);

        $p = array(
            'email' => $email,
            'name'  => isset($body['name']) ? aa_s($body['name'], 80) : '',
            'phone' => isset($body['phone']) ? aa_s($body['phone'], 40) : '',
            'kind'  => isset($body['kind']) ? (string) $body['kind'] : '',
            'utm'   => '',
        );
        $utmParts = array();
        $utm = isset($body['utm']) && is_array($body['utm']) ? $body['utm'] : array();
        foreach (array('utm_source', 'utm_medium', 'utm_campaign', 'utm_content', 'utm_term') as $k) {
            if (!empty($utm[$k])) $utmParts[] = $k . '=' . substr((string) $utm[$k], 0, 190);
        }
        $p['utm'] = implode('&', $utmParts);

        // Сколько раз эта почта уже обращалась по этому аудиту: в Б24 пишем каждый раз (там видно, что человек
        // сначала скачал отчёт, а потом попросил исправить), письмо с отчётом шлём не больше трёх раз.
        $st = db()->prepare("SELECT COUNT(*) FROM audit_unlock_log WHERE audit_id = ? AND email = ?");
        $st->execute(array($audit['id'], $email));
        $seen = (int) $st->fetchColumn();

        $b24 = 0;
        try { $b24 = aa_lead($cfg, $audit, $p); } catch (Exception $e) { error_log('audit_ai lead: ' . $e->getMessage()); }
        $st = db()->prepare("INSERT INTO audit_unlock_log (audit_id, domain, email, ip, b24_id, kind, name, phone, created_at) VALUES (?,?,?,?,?,?,?,?,NOW())");
        $st->execute(array($audit['id'], $audit['domain'], $email, $ip ?: null, $b24 ?: null,
            $p['kind'] !== '' ? $p['kind'] : null, $p['name'] !== '' ? $p['name'] : null, $p['phone'] !== '' ? $p['phone'] : null));
        try {
            $st = db()->prepare("UPDATE audit_ai SET email = ? WHERE audit_id = ?");
            $st->execute(array($email, $audit['id']));
        } catch (Exception $e) {}

        // Отчёт письмом с ящика Ирины. Если ящик недоступен, шлём обычной почтой сервера.
        // Для кнопки «Скачать отчёт» (kind=download) письмо клиенту НЕ шлём: отчёт отправит менеджер вручную,
        // в лиде есть ссылка на аудит с автосохранением в PDF.
        $mailed = false;
        if ($seen < 3 && $p['kind'] !== 'download') {
            $dom = preg_replace('/^www\./i', '', $audit['domain']);
            $subj = 'Отчёт по аудиту сайта ' . $dom;
            $html = aa_report_html($audit, $d, $p['name']);
            $res = 'нет';
            try { $res = aa_smtp($email, $subj, $html); } catch (Exception $e) { $res = 'ошибка'; }
            if ($res === true) $mailed = true;
            else {
                error_log('audit_ai mail: ' . $res);
                try { $mailed = (bool) send_mail($email, $subj, $html); } catch (Exception $e) {}
            }
        }

        aa_out(array('ok' => true, 'id' => $audit['id'], 'mailed' => $mailed, 'lead' => $b24 > 0, 'ai' => $d ? aa_public($d, true) : null));
    }

    aa_out(array('ok' => false, 'error' => 'unknown action'), 400);
} catch (Exception $e) {
    error_log('audit_ai: ' . $e->getMessage());
    aa_out(array('ok' => false, 'error' => 'Сервис временно недоступен.'), 500);
}
