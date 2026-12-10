<?php
/**
 * API раздела «ИИ-агент» витрины клиентов (app.imtera.ru/app/crm.php).
 * Доступ: та же подписанная кука, что и у витрины (crm_auth). Без неё 401.
 * Файлы лежат ВЫШЕ docroot (htdocs/), из веба напрямую не достать:
 *   crm_agent_data.json  — адреса клиентов, отметки «отписался» и предложенные черновики (заливает пайплайн с ПК);
 *   crm_agent_state.json — переписка: черновики, отправленные, входящие, статусы, ручные адресаты (пишет этот скрипт);
 *   crm_agent_mail.php   — настройки ящика отправителя (пароль только там).
 * Адрес клиента берётся ТОЛЬКО из crm_agent_data.json по id. Произвольный адрес можно добавить
 * отдельным действием «Написать вручную» (id таких адресатов отрицательные).
 * Письма уходят только по ручной кнопке «Отправить», авторассылки здесь нет.
 * Ответы клиентов разбираются по кнопке «Проверить ответы»: интерес создаёт лид в Битрикс24.
 */
@ini_set('display_errors', '0');
error_reporting(0);
header('Content-Type: application/json; charset=utf-8');
header('X-Robots-Tag: noindex, nofollow');
header('Cache-Control: no-store');

$BASE       = __DIR__ . '/../../';
$USERS_FILE = $BASE . 'crm_users.php';
$DATA_FILE  = $BASE . 'crm_agent_data.json';
$STATE_FILE = $BASE . 'crm_agent_state.json';
$MAIL_FILE  = $BASE . 'crm_agent_mail.php';
$MAIL_FILE_IM = $BASE . 'crm_agent_mail_imtera.php';   // ящик проекта Imtera (письма по аудитам)
$DAY_LIMIT  = 30;   // не больше стольких писем в сутки с ящика

function ag_out($a, $code = 200) {
    http_response_code($code);
    echo json_encode($a, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

$a = isset($_GET['a']) ? (string)$_GET['a'] : '';

// Проверка окружения (без данных и без входа): жив ли скрипт и что умеет сервер.
if ($a === 'ping') {
    ag_out(array('ok' => true, 'v' => 2, 'imap' => function_exists('imap_open'), 'ssl' => extension_loaded('openssl'),
        'curl' => function_exists('curl_init'), 'data' => is_file($DATA_FILE), 'writable' => is_writable(dirname($STATE_FILE))));
}

// ── вход: та же кука, что выдаёт crm.php ──
$users = is_file($USERS_FILE) ? include $USERS_FILE : array();
$secret = (is_array($users) && isset($users['secret'])) ? (string)$users['secret'] : '';
// Подпись ссылки отслеживания открытия письма.
function ag_open_key($secret, $id, $mid) { return substr(hash_hmac('sha256', 'open|' . $id . '|' . $mid, $secret), 0, 20); }
// Открытие письма: почтовая программа клиента загружает картинку 1x1. Входа не требует, по подписи находит письмо
// и отмечает открытие. Первые 40 секунд после отправки не считаем: в это время письмо проверяют почтовые фильтры.
if ($a === 'o') {
    $oid = isset($_GET['i']) ? (int)$_GET['i'] : 0; $omid = isset($_GET['m']) ? (string)$_GET['m'] : '';
    $ok = $secret !== '' && $oid !== 0 && preg_match('/^m[0-9a-f]{12}$/', $omid)
        && hash_equals(ag_open_key($secret, $oid, $omid), isset($_GET['k']) ? (string)$_GET['k'] : '');
    if ($ok && is_file($STATE_FILE)) {
        ag_state($STATE_FILE, function (&$st) use ($oid, $omid) {
            $k = (string)$oid;
            if (!isset($st['threads'][$k])) return null;
            foreach ($st['threads'][$k]['msgs'] as &$m) {
                if ($m['mid'] !== $omid || $m['state'] !== 'sent' || time() - (int)$m['ts'] < 40) continue;
                if (empty($m['opened_at'])) $m['opened_at'] = time();
                $m['opens'] = (isset($m['opens']) ? (int)$m['opens'] : 0) + 1; $m['open_last'] = time();
            }
            unset($m);
            return null;
        });
    }
    header('Content-Type: image/gif'); header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    echo base64_decode('R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7');
    exit;
}

function ag_login($secret) {
    if ($secret === '' || empty($_COOKIE['crm_auth'])) return null;
    $p = explode('.', $_COOKIE['crm_auth']);
    if (count($p) !== 3) return null;
    $login = rawurldecode($p[0]); $exp = (int)$p[1];
    if ($exp < time()) return null;
    if (!hash_equals(hash_hmac('sha256', $login . '.' . $exp, $secret), $p[2])) return null;
    return $login;
}
$login = ag_login($secret);
if (!$login) ag_out(array('ok' => false, 'error' => 'auth'), 401);

$isPost = ($_SERVER['REQUEST_METHOD'] === 'POST');
$in = array();
if ($isPost) {
    // свой заголовок: чужая страница не сможет отправить такой запрос без CORS-разрешения
    if (empty($_SERVER['HTTP_X_CRM_AGENT'])) ag_out(array('ok' => false, 'error' => 'bad_request'), 400);
    $in = json_decode((string)file_get_contents('php://input'), true);
    if (!is_array($in)) $in = array();
}

// ── данные пайплайна, настройки почты, конфиг приложения ──
$data = array('clients' => array(), 'drafts' => array());
if (is_file($DATA_FILE)) { $d = json_decode((string)file_get_contents($DATA_FILE), true); if (is_array($d)) $data = $d + $data; }
$mail = array('host' => 'mail.hostland.ru', 'port' => 465, 'secure' => 'ssl', 'imap_port' => 993,
    'user' => '', 'pass' => '', 'from' => '', 'from_name' => '', 'bcc_self' => true);
if (is_file($MAIL_FILE)) { $m = include $MAIL_FILE; if (is_array($m)) $mail = $m + $mail; }
$mailOk = ($mail['user'] !== '' && $mail['pass'] !== '' && $mail['from'] !== '');
// второй ящик: проект Imtera. Адресаты с proj = 'im' получают письма с него, остальные с ящика DailyGrow.
$mailIm = array('host' => 'mail.hostland.ru', 'port' => 465, 'secure' => 'ssl', 'imap_port' => 993,
    'user' => '', 'pass' => '', 'from' => '', 'from_name' => '', 'bcc_self' => true);
if (is_file($MAIL_FILE_IM)) { $m = include $MAIL_FILE_IM; if (is_array($m)) $mailIm = $m + $mailIm; }
$mailImOk = ($mailIm['user'] !== '' && $mailIm['pass'] !== '' && $mailIm['from'] !== '');
$BOX = array('dg' => array('cfg' => $mail, 'ok' => $mailOk), 'im' => array('cfg' => $mailIm, 'ok' => $mailImOk));
/** Какой ящик у адресата: 'im' для проекта Imtera, иначе 'dg'. */
function ag_box($c) { return (is_array($c) && isset($c['proj']) && $c['proj'] === 'im') ? 'im' : 'dg'; }
/** Ключ дневного счётчика отправок: у каждого ящика свой лимит. */
function ag_daykey($box) { return date('Y-m-d') . ($box === 'im' ? '|im' : ''); }
// конфиг приложения (ключ ИИ и вебхук Б24): нужен для разбора ответов и создания лидов
$app = array();
foreach (array($BASE . 'config.php', __DIR__ . '/../config.php') as $f) {
    if (is_file($f)) { $c = include $f; if (is_array($c)) { $app = $c; break; } }
}
$b24Hook = isset($app['B24_LEAD_WEBHOOK']) ? (string)$app['B24_LEAD_WEBHOOK'] : '';
if (strpos($b24Hook, 'your-portal') !== false) $b24Hook = '';
$b24Host = $b24Hook !== '' ? (string)parse_url($b24Hook, PHP_URL_HOST) : '';
$b24Assigned = !empty($app['B24_LEAD_ASSIGNED']) ? (int)$app['B24_LEAD_ASSIGNED'] : 621;   // Ирина Старун
$aiKey = isset($app['DEEPSEEK_API_KEY']) ? (string)$app['DEEPSEEK_API_KEY'] : '';
if (strpos($aiKey, 'xxxx') !== false) $aiKey = '';

function ag_mid() { return 'm' . bin2hex(random_bytes(6)); }
function ag_str($v, $max) { $s = is_string($v) ? $v : ''; $s = str_replace("\0", '', $s); return mb_substr($s, 0, $max, 'UTF-8'); }

/** Читает состояние под блокировкой, даёт его изменить и сохраняет. Возвращает array(состояние, результат $fn). */
function ag_state($file, $fn) {
    $fp = fopen($file, 'c+');
    if (!$fp) ag_out(array('ok' => false, 'error' => 'state_unwritable'), 500);
    flock($fp, LOCK_EX);
    $raw = stream_get_contents($fp);
    $st = json_decode($raw, true);
    if (!is_array($st)) $st = array();
    if (!isset($st['threads']) || !is_array($st['threads'])) $st['threads'] = array();
    if (!isset($st['sent_log']) || !is_array($st['sent_log'])) $st['sent_log'] = array();
    if (!isset($st['contacts']) || !is_array($st['contacts'])) $st['contacts'] = array();   // адресаты, добавленные вручную
    $res = $fn($st);
    $json = json_encode($st, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if ($json !== false && $json !== $raw) { ftruncate($fp, 0); rewind($fp); fwrite($fp, $json); fflush($fp); }
    flock($fp, LOCK_UN); fclose($fp);
    return array($st, $res);
}

function &ag_thread(&$st, $id) {
    $k = (string)$id;
    if (!isset($st['threads'][$k])) $st['threads'][$k] = array('status' => 'new', 'msgs' => array());
    return $st['threads'][$k];
}
function ag_find(&$th, $mid) {
    foreach ($th['msgs'] as $i => $m) if ($m['mid'] === $mid) return $i;
    return -1;
}

/** Адресат по id: клиент из выгрузки или контакт, добавленный вручную (id отрицательный). */
function ag_contact($data, $st, $id) {
    $k = (string)$id;
    $def = array('email' => '', 'name' => '', 'phone' => '', 'block' => '');
    if (isset($data['clients'][$k]) && is_array($data['clients'][$k])) return $data['clients'][$k] + $def;
    if (isset($st['contacts'][$k]) && is_array($st['contacts'][$k])) return $st['contacts'][$k] + $def;
    return null;
}

/** Подкладывает предложенные черновики: новым клиентам создаёт, нетронутые обновляет. */
function ag_seed(&$st, $drafts) {
    foreach ($drafts as $d) {
        if (!isset($d['id'])) continue;
        $k = (string)$d['id'];
        if (!isset($st['threads'][$k])) {
            $st['threads'][$k] = array('status' => 'new', 'msgs' => array(array(
                'mid' => ag_mid(), 'dir' => 'out', 'state' => 'draft', 'src' => 'ai', 'edited' => false,
                'manual' => !empty($d['manual']), 'subject' => (string)$d['subject'], 'body' => (string)$d['body'], 'ts' => time())));
            continue;
        }
        $ms = &$st['threads'][$k]['msgs'];
        if (count($ms) === 1 && $ms[0]['state'] === 'draft' && isset($ms[0]['src']) && $ms[0]['src'] === 'ai' && empty($ms[0]['edited'])) {
            $ms[0]['subject'] = (string)$d['subject']; $ms[0]['body'] = (string)$d['body']; $ms[0]['manual'] = !empty($d['manual']);
        }
        unset($ms);
    }
}

function ag_public($st, $mailOk, $mail, $limit, $login) {
    global $b24Host, $b24Hook, $aiKey, $BOX;
    $today = date('Y-m-d');
    $boxes = array();
    foreach ($BOX as $bk => $bx) { $dk = ag_daykey($bk);
        $boxes[$bk] = array('ok' => $bx['ok'], 'from' => $bx['cfg']['from'], 'from_name' => $bx['cfg']['from_name'],
            'day_sent' => isset($st['sent_log'][$dk]) ? (int)$st['sent_log'][$dk] : 0); }
    return array('ok' => true, 'threads' => (object)$st['threads'], 'contacts' => (object)$st['contacts'],
        'b24_host' => $b24Host, 'b24_ok' => ($b24Hook !== ''), 'ai_ok' => ($aiKey !== ''),
        'mail_ok' => $mailOk, 'from' => $mail['from'], 'from_name' => $mail['from_name'],
        'day_sent' => isset($st['sent_log'][$today]) ? (int)$st['sent_log'][$today] : 0,
        'day_limit' => $limit, 'imap' => function_exists('imap_open'), 'login' => $login, 'boxes' => $boxes,
        'learn' => isset($st['learn']) && is_array($st['learn']) ? array_values($st['learn']) : array());
}

/** Отправка одного письма по SMTP с авторизацией. Возвращает true или текст ошибки сервера (без пароля). */
function ag_smtp($cfg, $to, $subject, $body, $msgId, $pixel = '') {
    if (!extension_loaded('openssl')) return 'на сервере нет openssl';
    $secure = $cfg['secure'];
    $ctx = stream_context_create(array('ssl' => array('verify_peer' => true, 'verify_peer_name' => true)));
    $fp = @stream_socket_client(($secure === 'ssl' ? 'ssl://' : 'tcp://') . $cfg['host'] . ':' . (int)$cfg['port'], $en, $es, 20, STREAM_CLIENT_CONNECT, $ctx);
    if (!$fp) return 'нет соединения с почтовым сервером: ' . $es;
    stream_set_timeout($fp, 25);
    $read = function () use ($fp) {
        $d = '';
        while (($l = fgets($fp, 2048)) !== false) { $d .= $l; if (strlen($l) < 4 || $l[3] === ' ') break; }
        return $d;
    };
    $step = function ($cmd, $codes) use ($fp, $read) {
        if ($cmd !== null) fwrite($fp, $cmd . "\r\n");
        $r = $read();
        return in_array(substr($r, 0, 3), $codes, true) ? true : ('ответ сервера: ' . trim(mb_substr($r, 0, 200, 'UTF-8')));
    };
    $host = 'app.imtera.ru';
    $seq = array(array(null, array('220')), array('EHLO ' . $host, array('250')));
    foreach ($seq as $s) { $r = $step($s[0], $s[1]); if ($r !== true) { fclose($fp); return $r; } }
    if ($secure === 'tls') {
        $r = $step('STARTTLS', array('220')); if ($r !== true) { fclose($fp); return $r; }
        if (!@stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) { fclose($fp); return 'не удалось включить шифрование'; }
        $r = $step('EHLO ' . $host, array('250')); if ($r !== true) { fclose($fp); return $r; }
    }
    $r = $step('AUTH LOGIN', array('334')); if ($r !== true) { fclose($fp); return $r; }
    $r = $step(base64_encode($cfg['user']), array('334')); if ($r !== true) { fclose($fp); return $r; }
    $r = $step(base64_encode($cfg['pass']), array('235')); if ($r !== true) { fclose($fp); return 'почтовый сервер не принял логин или пароль'; }
    $r = $step('MAIL FROM:<' . $cfg['from'] . '>', array('250')); if ($r !== true) { fclose($fp); return $r; }
    $rcpt = array($to);
    if (!empty($cfg['bcc_self']) && strtolower($to) !== strtolower($cfg['from'])) $rcpt[] = $cfg['from'];   // копия себе: письмо видно и в самом ящике
    foreach ($rcpt as $x) { $r = $step('RCPT TO:<' . $x . '>', array('250', '251')); if ($r !== true) { fclose($fp); return $r; } }
    $r = $step('DATA', array('354')); if ($r !== true) { fclose($fp); return $r; }
    $enc = function ($s) { return '=?UTF-8?B?' . base64_encode($s) . '?='; };
    $h = array(
        'Date: ' . date('r'),
        'From: ' . $enc($cfg['from_name']) . ' <' . $cfg['from'] . '>',
        'To: <' . $to . '>',
        'Subject: ' . $enc($subject),
        'Message-ID: <' . $msgId . '>',
        'Reply-To: <' . $cfg['from'] . '>',
        'List-Unsubscribe: <mailto:' . $cfg['from'] . '?subject=stop>',
        'MIME-Version: 1.0',
    );
    $body = str_replace(array("\r\n", "\r"), "\n", $body);
    $b64 = function ($t) { return rtrim(chunk_split(base64_encode($t), 76, "\r\n")); };
    if ($pixel === '') {
        $h[] = 'Content-Type: text/plain; charset=UTF-8'; $h[] = 'Content-Transfer-Encoding: base64';
        $raw = implode("\r\n", $h) . "\r\n\r\n" . $b64(str_replace("\n", "\r\n", $body));
    } else {
        // тот же текст в HTML: ссылки кликабельны, в конце невидимая картинка для отметки об открытии
        $html = htmlspecialchars($body, ENT_QUOTES, 'UTF-8');
        $html = preg_replace('~(https?://[^\s<]+[^\s<.,;:!?)])~u', '<a href="$1">$1</a>', $html);
        $html = '<div style="font-family:Arial,sans-serif;font-size:14px;line-height:1.5;color:#222">' . nl2br($html) . '</div>'
            . '<img src="' . htmlspecialchars($pixel, ENT_QUOTES, 'UTF-8') . '" width="1" height="1" alt="" style="display:none">';
        $bnd = 'b' . bin2hex(random_bytes(12));
        $h[] = 'Content-Type: multipart/alternative; boundary="' . $bnd . '"';
        $raw = implode("\r\n", $h) . "\r\n\r\n"
            . '--' . $bnd . "\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n" . $b64(str_replace("\n", "\r\n", $body)) . "\r\n"
            . '--' . $bnd . "\r\nContent-Type: text/html; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n" . $b64($html) . "\r\n"
            . '--' . $bnd . '--';
    }
    fwrite($fp, $raw . "\r\n");
    $r = $step('.', array('250')); if ($r !== true) { fclose($fp); return $r; }
    $step('QUIT', array('221')); fclose($fp);
    return true;
}

/** Достаёт текст письма из IMAP (первая текстовая часть), приводит к UTF-8. */
function ag_imap_text($mb, $num) {
    $s = imap_fetchstructure($mb, $num);
    $part = '1'; $p = $s;
    if (!empty($s->parts)) {
        $p = $s->parts[0];
        if (!empty($p->parts)) { $p = $p->parts[0]; $part = '1.1'; }   // multipart/alternative внутри mixed
    }
    $t = imap_fetchbody($mb, $num, $part, FT_PEEK);
    $enc = isset($p->encoding) ? (int)$p->encoding : 0;
    if ($enc === 3) $t = base64_decode($t); elseif ($enc === 4) $t = quoted_printable_decode($t);
    $cs = 'UTF-8';
    if (!empty($p->parameters)) foreach ($p->parameters as $x) if (strtolower($x->attribute) === 'charset') $cs = $x->value;
    if (strtoupper($cs) !== 'UTF-8') { $c = @mb_convert_encoding($t, 'UTF-8', $cs); if ($c !== false) $t = $c; }
    if (isset($p->subtype) && strtoupper($p->subtype) === 'HTML') $t = html_entity_decode(strip_tags(preg_replace('~<br\s*/?>|</p>~i', "\n", $t)), ENT_QUOTES, 'UTF-8');
    return trim(mb_substr((string)$t, 0, 6000, 'UTF-8'));
}

/** Текст ответа без цитаты исходного письма. */
function ag_reply_text($body) {
    $out = array();
    foreach (preg_split('/\r\n|\r|\n/', (string)$body) as $l) {
        if (preg_match('/^\s*>/', $l)) continue;
        if (preg_match('/(пишет|написал|написала|wrote)\s*:\s*$/ui', $l)) break;
        if (preg_match('/^-{3,}\s*(Исходное|Пересылаемое|Original)/ui', $l)) break;
        $out[] = $l;
    }
    return trim(mb_substr(implode("\n", $out), 0, 1500, 'UTF-8'));
}

/**
 * Оценка ответа клиента: interested / not_interested / unsubscribe / other.
 * В ИИ уходит только текст ответа, без имени и адреса. Нет ключа или сбой: 'other' (решает человек).
 */
function ag_classify($text, $aiKey) {
    $t = ag_reply_text($text);
    if ($t === '') return 'other';
    if (preg_match('/^\W*(стоп|stop|отпис|не пишите|unsubscribe)/ui', $t)) return 'unsubscribe';
    if ($aiKey === '' || !function_exists('curl_init')) return 'other';
    $prompt = 'Ты разбираешь ответ клиента на письмо менеджера сервиса DailyGrow (отзывы, виджеты для сайта). '
        . 'Определи намерение и верни JSON вида {"intent":"..."} с одним из значений: '
        . 'interested (хочет продлить или попробовать, задаёт вопросы по сервису или условиям, просит связаться, отвечает согласием), '
        . 'not_interested (отказ, не актуально, ушёл к другим), unsubscribe (просит больше не писать), '
        . 'other (автоответ, непонятно, не по теме).' . "\n\nОтвет клиента:\n" . $t;
    $payload = json_encode(array('model' => 'deepseek-chat', 'max_tokens' => 50, 'temperature' => 0,
        'response_format' => array('type' => 'json_object'),
        'messages' => array(array('role' => 'user', 'content' => $prompt))), JSON_UNESCAPED_UNICODE);
    $ch = curl_init('https://api.deepseek.com/chat/completions');
    curl_setopt_array($ch, array(CURLOPT_RETURNTRANSFER => true, CURLOPT_POST => true, CURLOPT_POSTFIELDS => $payload,
        CURLOPT_HTTPHEADER => array('Content-Type: application/json', 'Authorization: Bearer ' . $aiKey),
        CURLOPT_TIMEOUT => 25, CURLOPT_CONNECTTIMEOUT => 8));
    $r = curl_exec($ch); unset($ch);
    $j = json_decode((string)$r, true);
    $c = isset($j['choices'][0]['message']['content']) ? json_decode((string)$j['choices'][0]['message']['content'], true) : null;
    $i = (is_array($c) && isset($c['intent'])) ? (string)$c['intent'] : '';
    return in_array($i, array('interested', 'not_interested', 'unsubscribe', 'other'), true) ? $i : 'other';
}

/** Сжимает текст письма для лида: без цитат, подписи и пустых строк, не длиннее $max символов. */
function ag_compact($body, $in, $max) {
    $t = $in ? ag_reply_text($body) : (string)$body;
    $out = array();
    foreach (preg_split('/\r\n|\r|\n/', $t) as $l) {
        $l = trim($l);
        if ($l === '') continue;
        if ($l === '--' || preg_match('/^(с уважением|c уважением|ирина старун, dailygrow|отправлено с|sent from)/ui', $l)) break;   // дальше подпись
        if (preg_match('/^если вы не хотите получать подобные письма/ui', $l)) break;
        $out[] = $l;
    }
    $t = implode("\n", $out);
    if (mb_strlen($t, 'UTF-8') > $max) $t = mb_substr($t, 0, $max, 'UTF-8') . '…';
    return $t;
}

/** Краткое резюме ответа клиента для менеджера (одно-два предложения). В ИИ уходит только текст ответа. Сбой или нет ключа: пусто. */
function ag_summary($text, $aiKey) {
    if ($aiKey === '' || !function_exists('curl_init') || trim($text) === '') return '';
    $prompt = 'Клиент ответил на письмо менеджера сервиса DailyGrow (отзывы, виджеты для сайта, аналитика рекламы). '
        . 'Напиши для менеджера краткое резюме: что хочет клиент и что нужно сделать. Одно-два коротких предложения, без приветствий, без длинных тире.'
        . "\n\nОтвет клиента:\n" . $text;
    $payload = json_encode(array('model' => 'deepseek-chat', 'max_tokens' => 120, 'temperature' => 0.2,
        'messages' => array(array('role' => 'user', 'content' => $prompt))), JSON_UNESCAPED_UNICODE);
    $ch = curl_init('https://api.deepseek.com/chat/completions');
    curl_setopt_array($ch, array(CURLOPT_RETURNTRANSFER => true, CURLOPT_POST => true, CURLOPT_POSTFIELDS => $payload,
        CURLOPT_HTTPHEADER => array('Content-Type: application/json', 'Authorization: Bearer ' . $aiKey),
        CURLOPT_TIMEOUT => 20, CURLOPT_CONNECTTIMEOUT => 8));
    $r = curl_exec($ch); unset($ch);
    $j = json_decode((string)$r, true);
    $t = isset($j['choices'][0]['message']['content']) ? trim((string)$j['choices'][0]['message']['content']) : '';
    return mb_substr($t, 0, 400, 'UTF-8');
}

/** Запрос к DeepSeek: возвращает текст ответа или пустую строку. */
function ag_ai($prompt, $aiKey, $maxTokens, $json = false) {
    if ($aiKey === '' || !function_exists('curl_init')) return '';
    $req = array('model' => 'deepseek-chat', 'max_tokens' => $maxTokens, 'temperature' => 0.3,
        'messages' => array(array('role' => 'user', 'content' => $prompt)));
    if ($json) $req['response_format'] = array('type' => 'json_object');
    $ch = curl_init('https://api.deepseek.com/chat/completions');
    curl_setopt_array($ch, array(CURLOPT_RETURNTRANSFER => true, CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => json_encode($req, JSON_UNESCAPED_UNICODE),
        CURLOPT_HTTPHEADER => array('Content-Type: application/json', 'Authorization: Bearer ' . $aiKey),
        CURLOPT_TIMEOUT => 40, CURLOPT_CONNECTTIMEOUT => 8));
    $r = curl_exec($ch); unset($ch);
    $j = json_decode((string)$r, true);
    return isset($j['choices'][0]['message']['content']) ? trim((string)$j['choices'][0]['message']['content']) : '';
}

/** Урок из одного обмена письмами: короткий вывод, как писать дальше. Копится в state['learn'] и подмешивается в «Улучшить с ИИ». */
function ag_lesson($out, $replyText, $intent, $aiKey) {
    $names = array('interested' => 'клиент заинтересовался', 'not_interested' => 'клиент отказался', 'unsubscribe' => 'клиент попросил больше не писать');
    if (!isset($names[$intent]) || $replyText === '') return '';
    $prompt = "Мы отправили клиенту письмо, он ответил. Итог: " . $names[$intent] . ".\n\n"
        . "Тема письма: " . (string)$out['subject'] . "\nТекст письма:\n" . ag_compact((string)$out['body'], false, 1200) . "\n\nОтвет клиента:\n" . $replyText . "\n\n"
        . "Сформулируй один практический вывод для следующих писем: что в письме сработало или помешало и что изменить. "
        . "Одно предложение до 200 знаков, по-русски, без длинных тире, без общих слов.";
    return mb_substr(ag_ai($prompt, $aiKey, 120), 0, 300, 'UTF-8');
}

/** Название раздела агента для заголовка лида. Адресат, добавленный вручную, идёт как «Возврат». */
function ag_scn_title($c) {
    $m = array('return' => 'Возврат', 'welcome' => 'Welcome', 'elama' => 'Elama', 'reviews' => 'Отзывы', 'imtera' => 'Аудит');
    if (ag_box($c) === 'im') return 'Аудит';
    $k = (is_array($c) && isset($c['scn'])) ? (string)$c['scn'] : 'return';
    return isset($m[$k]) ? $m[$k] : 'Возврат';
}

/**
 * Лид в Битрикс24: название «DailyGrow - раздел - имя», в комментарии краткое резюме и сжатая переписка
 * (без цитат, подписей и пустых строк). Возвращает id лида (int) или текст ошибки.
 */
function ag_lead($hook, $assigned, $id, $c, $th, $aiKey = '') {
    if ($hook === '' || !function_exists('curl_init')) return 'вебхук Битрикс24 не настроен';
    if (!is_array($c) || $c['email'] === '') return 'у адресата нет почты';
    $name = trim((string)$c['name']) !== '' ? trim((string)$c['name']) : (string)$c['email'];
    $scn = ag_scn_title($c);
    $ms = (isset($th['msgs']) && is_array($th['msgs'])) ? $th['msgs'] : array();
    usort($ms, function ($x, $y) { return (isset($x['ts']) ? (int)$x['ts'] : 0) - (isset($y['ts']) ? (int)$y['ts'] : 0); });
    $lastIn = '';
    foreach ($ms as $m) if ($m['dir'] === 'in') $lastIn = ag_compact((string)$m['body'], true, 1500);
    $sum = ag_summary($lastIn, $aiKey);
    $im = (ag_box($c) === 'im'); $brand = $im ? 'Imtera' : 'DailyGrow';
    $cm = 'ИИ-агент ' . $brand . ', раздел «' . $scn . '».'
        . ($id >= 900000000 ? ' Лид аудита в Битрикс24: #' . ((int)$id - 900000000) . '.' : ($id > 0 ? ' ID клиента в DailyGrow: ' . (int)$id . '.' : ' Контакт добавлен вручную.'));
    if ($sum !== '') $cm .= '<br><b>Резюме:</b> ' . htmlspecialchars($sum);
    $cm .= '<br><br><b>Переписка</b>';
    foreach ($ms as $m) {
        $in = ($m['dir'] === 'in');
        if (!$in && $m['state'] !== 'sent') continue;
        $txt = ag_compact((string)$m['body'], $in, $in ? 800 : 300);
        $cm .= '<br><b>' . ($in ? 'Клиент' : 'Мы') . ', ' . date('d.m H:i', (int)$m['ts']) . '</b>'
            . ($in ? '' : ' (' . htmlspecialchars((string)$m['subject']) . ')') . ': '
            . str_replace("\n", ' / ', htmlspecialchars($txt));
    }
    $fields = array('TITLE' => $brand . ' - ' . $scn . ' - ' . $name, 'NAME' => $name, 'SOURCE_ID' => 'EMAIL',
        'SOURCE_DESCRIPTION' => 'ИИ-агент ' . $brand . ' (app.imtera.ru), раздел ' . $scn, 'COMMENTS' => $cm, 'ASSIGNED_BY_ID' => (int)$assigned,
        'EMAIL' => array(array('VALUE' => (string)$c['email'], 'VALUE_TYPE' => 'WORK')));
    $ph = preg_replace('/\D+/', '', (string)$c['phone']);
    if (strlen($ph) === 10) $ph = '7' . $ph;
    if (strlen($ph) === 11) $fields['PHONE'] = array(array('VALUE' => '+' . $ph, 'VALUE_TYPE' => 'WORK'));
    $ch = curl_init();
    curl_setopt_array($ch, array(CURLOPT_URL => rtrim($hook, '/'), CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => http_build_query(array('fields' => $fields, 'params' => array('REGISTER_SONET_EVENT' => 'Y'))),
        CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 15, CURLOPT_CONNECTTIMEOUT => 10));
    $r = curl_exec($ch); $err = curl_error($ch); unset($ch);
    $j = json_decode((string)$r, true);
    if (is_array($j) && isset($j['result']) && (int)$j['result'] > 0) return (int)$j['result'];
    return 'Битрикс24: ' . ($err ? $err : ((is_array($j) && isset($j['error_description'])) ? $j['error_description'] : 'лид не создан'));
}

// ───────────────────────── действия ─────────────────────────
$id  = isset($in['id']) ? (int)$in['id'] : 0;
$mid = isset($in['mid']) ? (string)$in['mid'] : '';
// ручные адресаты нужны до блокировки состояния (проверка «известен ли id», сопоставление ответов)
$stNow = array('contacts' => array());
if (is_file($STATE_FILE)) {
    $x = json_decode((string)file_get_contents($STATE_FILE), true);
    if (is_array($x) && isset($x['contacts']) && is_array($x['contacts'])) $stNow['contacts'] = $x['contacts'];
}
$known = function ($id) use ($data, $stNow) { return $id !== 0 && ag_contact($data, $stNow, $id) !== null; };

if ($a === 'state' && !$isPost) {
    list($st) = ag_state($STATE_FILE, function (&$st) use ($data) { ag_seed($st, $data['drafts']); return null; });
    ag_out(ag_public($st, $mailOk, $mail, $DAY_LIMIT, $login));
}

// Ручные отметки менеджера по домену воронки: архив или удаление.
function kb_status_schema() {
    static $done = false; if ($done) return; $done = true;
    db()->exec("CREATE TABLE IF NOT EXISTS audit_kb_status (domain VARCHAR(190) NOT NULL, status VARCHAR(16) NOT NULL DEFAULT 'active', updated_at DATETIME NOT NULL, PRIMARY KEY(domain)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
}
function kb_status_map() {
    try { kb_status_schema(); $m = array();
        foreach (db()->query("SELECT domain, status FROM audit_kb_status WHERE status <> 'active'")->fetchAll(PDO::FETCH_ASSOC) as $r) $m[(string)$r['domain']] = (string)$r['status'];
        return $m;
    } catch (Exception $e) { return array(); }
}
function kb_status_set($domain, $status) {
    kb_status_schema();
    $st = db()->prepare("INSERT INTO audit_kb_status (domain, status, updated_at) VALUES (?,?,NOW()) ON DUPLICATE KEY UPDATE status = VALUES(status), updated_at = NOW()");
    $st->execute(array($domain, $status));
}

// Канбан воронки аудита: один контакт на домен со стадией (аудит / письмо / ответ / заявка / отказ)
// и перепиской. Вселенная — аудиты с почтой из leads_log; стадии из audit_chain + audit_unlock_log + переписки.
if ($a === 'kanban' && !$isPost) {
    require_once __DIR__ . '/../lib/db.php';
    list($st) = ag_state($STATE_FILE, function (&$st) { return null; });
    $threads = isset($st['threads']) && is_array($st['threads']) ? $st['threads'] : array();
    $CB = 900000000;   // база ключа переписки (= CHAIN_ID_BASE)
    // Фильтр по источнику аудита: '' = все, 'seo' = аудиты сайта, 'geo' = аудиты карточек (домен geo:...)
    $srcFilter = isset($_GET['src']) ? (string)$_GET['src'] : '';
    if (!in_array($srcFilter, array('seo', 'geo'), true)) $srcFilter = '';
    $items = array();
    // Сводка по отправкам для виджетов: письма и домены по исходам.
    $agg = array('sent' => 0, 'bouncedLetters' => 0, 'opened' => 0, 'replies' => 0, 'sentDomains' => 0, 'bounced' => 0);
    try {
        $pdo = db();
        // Миграция: колонки источника/названия/ссылки (на старой базе их может не быть). Безопасно при повторе.
        try { $pdo->exec("ALTER TABLE leads_log ADD COLUMN source VARCHAR(8) NOT NULL DEFAULT 'seo'"); } catch (Exception $e) {}
        try { $pdo->exec("ALTER TABLE leads_log ADD COLUMN name VARCHAR(190) NULL"); } catch (Exception $e) {}
        try { $pdo->exec("ALTER TABLE leads_log ADD COLUMN url VARCHAR(500) NULL"); } catch (Exception $e) {}
        // Вселенная: SEO-аудиты с почтой + ВСЕ GEO-аудиты (карточки показываем даже без почты).
        // is_geo: хотя бы одна запись домена помечена как аудит карточки (source='geo'). name/url — для GEO-карточек.
        $uni = $pdo->query("SELECT domain, MAX(created_at) AS last_at, MIN(created_at) AS first_at,
                 SUBSTRING_INDEX(MAX(emails),',',1) AS email, SUBSTRING_INDEX(MAX(phones),',',1) AS phone,
                 MAX(source = 'geo') AS is_geo, MAX(name) AS gname, MAX(url) AS gurl
                 FROM leads_log WHERE (emails IS NOT NULL AND emails <> '') OR source = 'geo' GROUP BY domain")->fetchAll(PDO::FETCH_ASSOC);
        // Цепочки писем по домену
        $chains = array();
        foreach ($pdo->query("SELECT id, domain, email, b24_id, step, status, stop_reason, start_at, last_sent_at FROM audit_chain")->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $chains[$r['domain']] = $r;
        }
        // Домены, оставившие заявку (unlock)
        $zay = array();
        try { foreach ($pdo->query("SELECT DISTINCT domain FROM audit_unlock_log")->fetchAll(PDO::FETCH_COLUMN) as $d) { $zay[(string)$d] = 1; } } catch (Exception $e) {}
        // Архив/удалённые домены (ручные отметки менеджера)
        $kbStatus = kb_status_map();

        foreach ($uni as $u) {
            $dom = (string)$u['domain'];
            // Источник аудита: метка source='geo' или legacy-домен geo:источник:id — аудит карточки, иначе SEO.
            $srcItem = (!empty($u['is_geo']) || strpos($dom, 'geo:') === 0) ? 'geo' : 'seo';
            if ($srcFilter !== '' && $srcItem !== $srcFilter) continue;
            $ch = isset($chains[$dom]) ? $chains[$dom] : null;
            // Ключ переписки: цепочка пишет по id строки, ручной агент — по b24_id. Собираем сообщения из обоих,
            // чтобы ничего не потерять. Для отправки (key) берём ключ, где зарегистрирован контакт (CB+id строки).
            $th = null; $key = ''; $allMsgs = array();
            if ($ch) {
                $cand = array();
                if (!empty($ch['b24_id'])) $cand[] = (string)($CB + (int)$ch['b24_id']);
                $cand[] = (string)($CB + (int)$ch['id']);
                foreach ($cand as $kk) {
                    if (!isset($threads[$kk])) continue;
                    if ($th === null) $th = $threads[$kk];
                    elseif (empty($th['status']) && !empty($threads[$kk]['status'])) $th = $threads[$kk] + $th;
                    if (isset($threads[$kk]['msgs']) && is_array($threads[$kk]['msgs'])) {
                        foreach ($threads[$kk]['msgs'] as $mm) $allMsgs[] = $mm;
                    }
                }
                $key = (string)($CB + (int)$ch['id']);
                if (!isset($threads[$key])) { foreach ($cand as $kk) { if (isset($threads[$kk])) { $key = $kk; break; } } }
            }
            $thStatus = ($th && isset($th['status'])) ? (string)$th['status'] : '';
            $bounce   = ($th && !empty($th['bounce']));
            $sr       = $ch ? (string)$ch['stop_reason'] : '';
            $refusedSr = in_array($sr, array('отказ', 'не писать', 'адрес в стоп-листе', 'письмо не доставлено', 'адрес не принят'), true);

            // Переписка: показываем всё — и отправленные, и черновики (с датой). Считаем отправленные и ответы отдельно.
            $msgs = array(); $out = 0; $inc = 0; $drafts = 0; $lastTs = 0; $opened = 0;
            if ($allMsgs) {
                usort($allMsgs, function ($x, $y) { return (isset($x['ts']) ? (int)$x['ts'] : 0) - (isset($y['ts']) ? (int)$y['ts'] : 0); });
                foreach ($allMsgs as $m) {
                    $dir = isset($m['dir']) ? $m['dir'] : '';
                    $state = isset($m['state']) ? $m['state'] : '';
                    $isDraft = ($dir === 'out' && $state !== 'sent');
                    $ts = isset($m['ts']) ? (int)$m['ts'] : 0;
                    $wasOpened = !empty($m['opened_at']);
                    $msgs[] = array('dir' => $dir, 'state' => $state, 'draft' => $isDraft,
                        'subject' => isset($m['subject']) ? (string)$m['subject'] : '',
                        'body' => isset($m['body']) ? mb_substr((string)$m['body'], 0, 4000) : '',
                        'ts' => $ts, 'opened' => $wasOpened);
                    if ($dir === 'out' && !$isDraft) { $out++; if ($wasOpened) $opened++; }
                    elseif ($dir === 'in') $inc++;
                    elseif ($isDraft) $drafts++;
                    if ($ts > $lastTs) $lastTs = $ts;
                }
            }

            // Письма цепочки в состояние не писались, но реально уходили: считаем по audit_chain
            // (step при наличии last_sent_at = сколько писем отправлено). Берём максимум из сохранённого и цепочки.
            $chainSent = ($ch && !empty($ch['last_sent_at']) && (int)$ch['step'] > 0) ? (int)$ch['step'] : 0;
            $sentCount = max($out, $chainSent);
            if ($chainSent > 0) { $lst = strtotime((string)$ch['last_sent_at']); if ($lst && $lst > $lastTs) $lastTs = $lst; }

            // Стадия по фактам: заявка > отказ > ответ > письмо реально отправлено > аудит.
            if (isset($zay[$dom]) || $sr === 'оставил заявку')                         $stage = 'zayavka';
            elseif ($thStatus === 'refused' || $thStatus === 'stop' || $bounce || $refusedSr) $stage = 'refused';
            elseif ($thStatus === 'replied' || $sr === 'ответил' || $inc > 0)          $stage = 'reply';
            elseif ($sentCount > 0)                                                     $stage = 'pismo';
            else                                                                        $stage = 'audit';

            // Тип «отказа»: письмо не дошло (отскок), клиент отписался или настоящий отказ.
            // Это разные вещи: отскок — адрес не существует, а не решение клиента.
            $isBounce = $bounce || in_array($sr, array('адрес не принят', 'письмо не доставлено'), true);
            $refKind = '';
            if ($stage === 'refused') {
                if ($isBounce)                                                   $refKind = 'bounce';
                elseif (in_array($sr, array('не писать', 'адрес в стоп-листе'), true)) $refKind = 'stop';
                else                                                              $refKind = 'decline';
            }

            // Сводка по отправкам (только по письмам, которые реально ушли)
            if ($sentCount > 0) {
                $agg['sent'] += $sentCount;
                $agg['opened'] += $opened;
                if ($isBounce) { $agg['bounced']++; $agg['bouncedLetters'] += $sentCount; }
                else { $agg['sentDomains']++; if ($inc > 0) $agg['replies']++; }
            }

            // Ручная отметка менеджера: удалённые не показываем, архивные помечаем
            $kst = isset($kbStatus[$dom]) ? $kbStatus[$dom] : '';
            if ($kst === 'deleted') continue;

            $items[] = array(
                'domain' => $dom, 'email' => (string)$u['email'], 'phone' => (string)$u['phone'], 'name' => $dom,
                'src' => $srcItem,
                // Для GEO-карточки показываем название организации и ссылку на карточку (у сайта — домен).
                'title' => ($srcItem === 'geo' && !empty($u['gname'])) ? (string)$u['gname'] : $dom,
                'link'  => ($srcItem === 'geo' && !empty($u['gurl']))  ? (string)$u['gurl']  : ('https://' . $dom),
                'date' => (string)$u['last_at'], 'stage' => $stage, 'refKind' => $refKind, 'key' => $key,
                'out' => $sentCount, 'in' => $inc, 'drafts' => $drafts, 'opened' => $opened, 'b24' => $ch ? (int)$ch['b24_id'] : 0,
                'archived' => ($kst === 'archived') ? 1 : 0,
                'last_ts' => $lastTs,
            );
        }
    } catch (Exception $e) { ag_out(array('ok' => false, 'error' => 'db')); }

    // Свежие сверху: по дате последней активности (письмо/ответ), иначе по дате аудита.
    usort($items, function ($a, $b) {
        $ax = $a['last_ts'] ?: strtotime($a['date']); $bx = $b['last_ts'] ?: strtotime($b['date']);
        return $bx - $ax;
    });
    $delivered = max(0, $agg['sent'] - $agg['bouncedLetters']);
    $stats = array(
        'sent'      => $agg['sent'],                                   // отправлено писем
        'delivered' => $delivered,                                    // доставлено (отправлено минус отскоки)
        'opened'    => $agg['opened'],                                // прочитано (по пикселю)
        'bounced'   => $agg['bouncedLetters'],                        // не доставлено (адрес не принят)
        'replies'   => $agg['replies'],                              // домены, ответившие хотя бы раз
        'sentDomains' => $agg['sentDomains'],                        // домены, которым доставлено письмо
        'convPct'   => $agg['sentDomains'] ? round($agg['replies'] * 100 / $agg['sentDomains']) : 0,
    );
    ag_out(array('ok' => true, 'items' => $items, 'stats' => $stats, 'ts' => time()));
}

// Таймлайн одного домена: аудит, отправленные письма (с восстановленным текстом), открытия, ответ, заявка, отказ.
if ($a === 'thread' && !$isPost) {
    require_once __DIR__ . '/../lib/db.php';
    require_once __DIR__ . '/../lib/audit_chain.php';
    $dom = isset($_GET['domain']) ? preg_replace('/^www\./i', '', mb_strtolower(trim((string)$_GET['domain']))) : '';
    if ($dom === '') ag_out(array('ok' => false, 'error' => 'no_domain'), 400);
    $CB = 900000000;
    $ev = array();
    try {
        $pdo = db();
        // Аудит: первая и последняя проверка домена
        $st = $pdo->prepare("SELECT MIN(created_at) first_at, MAX(created_at) last_at, SUBSTRING_INDEX(MAX(emails),',',1) email, SUBSTRING_INDEX(MAX(phones),',',1) phone FROM leads_log WHERE domain = ?");
        $st->execute(array($dom));
        $u = $st->fetch(PDO::FETCH_ASSOC) ?: array();
        if (!empty($u['first_at'])) $ev[] = array('type' => 'audit', 'ts' => strtotime($u['first_at']),
            'title' => 'Сделал аудит сайта ' . $dom, 'url' => 'https://imtera.ru/seo-audit/?u=' . rawurlencode($dom), 'urlLabel' => 'imtera.ru/seo-audit/?u=' . $dom);

        $st = $pdo->prepare("SELECT id, b24_id, step, status, stop_reason, start_at, last_sent_at FROM audit_chain WHERE domain = ? ORDER BY id DESC LIMIT 1");
        $st->execute(array($dom));
        $ch = $st->fetch(PDO::FETCH_ASSOC);
        $steps = $ch ? (int)$ch['step'] : 0;

        // Сохранённая переписка: письма цепочки, ручные письма, ответы по IMAP, открытия.
        list($state) = ag_state($STATE_FILE, function (&$s) { return null; });
        $threads = isset($state['threads']) ? $state['threads'] : array();
        $keys = array();
        if ($ch) { if (!empty($ch['b24_id'])) $keys[] = (string)($CB + (int)$ch['b24_id']); $keys[] = (string)($CB + (int)$ch['id']); }
        $storedChain = array();   // какие шаги цепочки уже сохранены (tpl chainN)
        $thBounce = false; $thStatus = ''; $lastSentTs = 0;   // исход переписки из состояния (для события «не дошло»)
        foreach ($keys as $k) {
            if (!empty($threads[$k]['bounce'])) $thBounce = true;
            if (!empty($threads[$k]['status']) && $thStatus === '') $thStatus = (string)$threads[$k]['status'];
            if (!isset($threads[$k]['msgs'])) continue;
            foreach ($threads[$k]['msgs'] as $m) {
                if (($m['dir'] ?? '') === 'out' && ($m['state'] ?? '') === 'sent') { $mt = (int)($m['ts'] ?? 0); if ($mt > $lastSentTs) $lastSentTs = $mt; }
                $dir = $m['dir'] ?? ''; $state2 = $m['state'] ?? ''; $ts = (int)($m['ts'] ?? 0); $src = $m['src'] ?? '';
                if ($dir === 'in') {
                    $ev[] = array('type' => 'reply', 'ts' => $ts, 'title' => 'Ответ от клиента', 'subject' => (string)($m['subject'] ?? ''), 'body' => mb_substr((string)($m['body'] ?? ''), 0, 4000));
                } elseif ($dir === 'out' && $state2 === 'sent') {
                    if ($src === 'chain' && isset($m['tpl'])) $storedChain[$m['tpl']] = true;
                    $ev[] = array('type' => 'sent', 'ts' => $ts, 'title' => $src === 'chain' ? 'Получил письмо от нас' : 'Отправили письмо',
                        'subject' => (string)($m['subject'] ?? ''), 'body' => mb_substr((string)($m['body'] ?? ''), 0, 4000));
                } elseif ($dir === 'out' && $state2 !== 'sent') {
                    $ev[] = array('type' => 'draft', 'ts' => $ts, 'title' => 'Черновик письма', 'subject' => (string)($m['subject'] ?? ''), 'body' => mb_substr((string)($m['body'] ?? ''), 0, 4000), 'mid' => (string)($m['mid'] ?? ''));
                }
                if (!empty($m['opened_at'])) $ev[] = array('type' => 'opened', 'ts' => (int)$m['opened_at'], 'title' => 'Письмо прочитано');
            }
        }
        // Письма цепочки, которых нет в сохранённой переписке — восстанавливаем текст из генератора.
        if ($steps > 0) {
            $a2 = chain_audit($dom);
            $gap = defined('CHAIN_GAP_DAYS') ? CHAIN_GAP_DAYS : 7;
            $start = strtotime((string)$ch['start_at']); $last = strtotime((string)$ch['last_sent_at']);
            for ($i = 1; $i <= $steps; $i++) {
                if (!empty($storedChain['chain' . $i])) continue;
                $letter = $a2 ? chain_letter($i, $dom, $a2) : null;
                $ts = ($i === $steps && $last) ? $last : ($start ? $start + ($i - 1) * $gap * 86400 : $last);
                $ev[] = array('type' => 'sent', 'ts' => $ts, 'title' => 'Получил письмо от нас',
                    'subject' => $letter ? $letter[0] : 'Отчёт по аудиту сайта ' . $dom,
                    'body' => $letter ? $letter[1] : '(текст письма не сохранился)');
            }
        }
        // План будущих писем: ещё не отправленные шаги активной цепочки — с датой и готовым текстом.
        if ($ch && $ch['status'] === 'active') {
            $set2 = chain_settings();
            $gapP = (int)$set2['gap_days'];
            $maxSteps = defined('CHAIN_STEPS') ? CHAIN_STEPS : 5;
            if (!isset($a2)) $a2 = chain_audit($dom);
            $startP = strtotime((string)$ch['start_at']); if (!$startP) $startP = time();
            for ($i = $steps + 1; $i <= $maxSteps; $i++) {
                $sc = isset($set2['steps'][$i]) ? $set2['steps'][$i] : (isset($set2['steps'][(string)$i]) ? $set2['steps'][(string)$i] : null);
                if (is_array($sc) && isset($sc['enabled']) && !$sc['enabled']) continue;
                $letter = $a2 ? chain_letter($i, $dom, $a2) : null;
                if (!$letter) continue;
                $ev[] = array('type' => 'planned', 'ts' => $startP + ($i - 1) * $gapP * 86400,
                    'title' => 'Запланировано письмо ' . $i, 'subject' => $letter[0], 'body' => $letter[1]);
            }
        }

        // Заявка (unlock)
        try {
            $st = $pdo->prepare("SELECT created_at, email FROM audit_unlock_log WHERE domain = ? ORDER BY id ASC");
            $st->execute(array($dom));
            foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $z) $ev[] = array('type' => 'zayavka', 'ts' => strtotime($z['created_at']), 'title' => 'Оставил заявку на сайте', 'body' => 'Почта: ' . $z['email']);
        } catch (Exception $e) {}

        // Отказ / стоп
        if ($ch && $ch['stop_reason']) {
            $sr = (string)$ch['stop_reason'];
            $map = array('ответил' => 'Клиент ответил на письмо', 'отказ' => 'Клиент отказался', 'не писать' => 'Клиент попросил не писать',
                'оставил заявку' => 'Оставил заявку', 'письмо не доставлено' => 'Письмо не доставлено', 'адрес не принят' => 'Адрес почты не принят сервером',
                'адрес в стоп-листе' => 'Адрес в стоп-листе');
            if ($sr !== 'оставил заявку') {
                $ts = $ch['last_sent_at'] ? strtotime($ch['last_sent_at']) : (isset($ev[0]['ts']) ? $ev[0]['ts'] : time());
                $ev[] = array('type' => ($sr === 'ответил' ? 'reply' : 'stop'), 'ts' => $ts + 1, 'title' => isset($map[$sr]) ? $map[$sr] : $sr);
            }
        }
        // Отскок из состояния переписки: письмо не доставлено (адреса из цепочки тут нет).
        // Показываем явно, чтобы не путать с отказом клиента — ответа от клиента в таких случаях нет.
        $hasStopEv = false; foreach ($ev as $e) { if ($e['type'] === 'stop') { $hasStopEv = true; break; } }
        if (!$hasStopEv && ($thBounce || $thStatus === 'stop')) {
            $ev[] = array('type' => 'stop', 'ts' => ($lastSentTs ?: time()) + 1,
                'title' => 'Письмо не доставлено',
                'body' => 'Почтовый сервер получателя не принял письмо — скорее всего, такого адреса не существует. Это не отказ клиента: ответа не было, цепочка остановлена.');
        }
    } catch (Exception $e) { ag_out(array('ok' => false, 'error' => 'db')); }

    usort($ev, function ($x, $y) { return ($x['ts'] ?: 0) - ($y['ts'] ?: 0); });
    ag_out(array('ok' => true, 'domain' => $dom, 'events' => $ev, 'key' => ($ch ? (string)($CB + (int)$ch['id']) : ''), 'b24' => $ch ? (int)$ch['b24_id'] : 0, 'ts' => time()));
}

// Настройки рассылки аудита: пауза, лимит, свои тексты писем с переменными.
if ($a === 'chainsettings' && !$isPost) {
    require_once __DIR__ . '/../lib/audit_chain.php';
    $set = chain_settings();
    $def = chain_default_templates();
    $titles = array(1 => 'Письмо 1: результаты аудита', 2 => 'Письмо 2: с чего начать', 3 => 'Письмо 3: нейросети', 4 => 'Письмо 4: исправим за вас', 5 => 'Письмо 5: последнее');
    $steps = array();
    for ($i = 1; $i <= 5; $i++) {
        $s = isset($set['steps'][$i]) ? $set['steps'][$i] : (isset($set['steps'][(string)$i]) ? $set['steps'][(string)$i] : array());
        $cbody = isset($s['body']) ? (string)$s['body'] : '';
        $csubj = isset($s['subject']) ? (string)$s['subject'] : '';
        // если своего текста нет — показываем текущий скрипт (шаблон по умолчанию) как основу для правки
        $steps[] = array('n' => $i, 'title' => $titles[$i],
            'enabled' => !(isset($s['enabled']) && !$s['enabled']),
            'subject' => $csubj !== '' ? $csubj : $def[$i]['subject'],
            'body' => trim($cbody) !== '' ? $cbody : $def[$i]['body'],
            'custom' => (trim($cbody) !== ''));
    }
    ag_out(array('ok' => true, 'gap_days' => (int)$set['gap_days'], 'day_limit' => (int)$set['day_limit'], 'steps' => $steps,
        'vars' => array('{domain}' => 'адрес сайта', '{score}' => 'оценка аудита (0-100)', '{err}' => 'число критичных ошибок', '{warn}' => 'число предупреждений', '{link}' => 'ссылка на отчёт', '{sign}' => 'подпись Ирины')));
}

if (!$isPost) ag_out(array('ok' => false, 'error' => 'bad_request'), 400);

// Сохранить настройки рассылки.
if ($a === 'chainsettings') {
    require_once __DIR__ . '/../lib/audit_chain.php';
    $gap = isset($in['gap_days']) ? max(1, min(60, (int)$in['gap_days'])) : 7;
    $lim = isset($in['day_limit']) ? max(1, min(500, (int)$in['day_limit'])) : 40;
    $steps = array();
    if (isset($in['steps']) && is_array($in['steps'])) {
        foreach ($in['steps'] as $s) {
            $n = isset($s['n']) ? (int)$s['n'] : 0; if ($n < 1 || $n > 5) continue;
            $steps[$n] = array('enabled' => !empty($s['enabled']),
                'subject' => mb_substr(trim((string)($s['subject'] ?? '')), 0, 300),
                'body' => mb_substr((string)($s['body'] ?? ''), 0, 8000));
        }
    }
    $ok = chain_settings_save(array('gap_days' => $gap, 'day_limit' => $lim, 'steps' => $steps));
    ag_out(array('ok' => $ok, 'saved' => $ok));
}

// Архив или удаление домена воронки (ручная отметка менеджера).
if ($a === 'kbstatus') {
    require_once __DIR__ . '/../lib/db.php';
    $dom = isset($in['domain']) ? preg_replace('/^www\./i', '', mb_strtolower(trim((string)$in['domain']))) : '';
    $status = isset($in['status']) ? (string)$in['status'] : '';
    if ($dom === '' || !in_array($status, array('active', 'archived', 'deleted'), true)) ag_out(array('ok' => false, 'error' => 'bad_request'), 400);
    try { kb_status_set($dom, $status); } catch (Exception $e) { ag_out(array('ok' => false, 'error' => 'db'), 500); }
    ag_out(array('ok' => true, 'domain' => $dom, 'status' => $status));
}

// Написать вручную: добавить произвольного адресата (для теста или разового письма) и открыть ему черновик.
if ($a === 'manual') {
    $em = strtolower(trim(ag_str(isset($in['email']) ? $in['email'] : '', 190)));
    $nm = trim(ag_str(isset($in['name']) ? $in['name'] : '', 120));
    if (!filter_var($em, FILTER_VALIDATE_EMAIL)) ag_out(array('ok' => false, 'error' => 'Некорректный адрес почты'), 400);
    $nid = -1 - (int)(abs(crc32($em)) % 2000000000);
    $mproj = (isset($in['proj']) && $in['proj'] === 'im') ? 'im' : 'dg';
    $body = ag_str(isset($in['body']) ? $in['body'] : '', 20000);
    list($st) = ag_state($STATE_FILE, function (&$st) use ($nid, $em, $nm, $login, $body, $mproj) {
        $st['contacts'][(string)$nid] = array('email' => $em, 'name' => $nm, 'phone' => '', 'block' => '', 'manual' => true, 'proj' => $mproj);
        $th = &ag_thread($st, $nid);
        $has = false;
        foreach ($th['msgs'] as $m) if ($m['dir'] === 'out' && $m['state'] !== 'sent') $has = true;
        if (!$has) $th['msgs'][] = array('mid' => ag_mid(), 'dir' => 'out', 'state' => 'draft', 'src' => 'manual', 'edited' => true,
            'manual' => false, 'subject' => '', 'body' => $body, 'ts' => time(), 'by' => $login);
        return null;
    });
    $res = ag_public($st, $mailOk, $mail, $DAY_LIMIT, $login);
    $res['sel'] = $nid;
    ag_out($res);
}

// Создать лид вручную (кнопка в карточке переписки).
if ($a === 'lead') {
    if (!$known($id)) ag_out(array('ok' => false, 'error' => 'Клиент не найден в списке агента'), 404);
    list($st0) = ag_state($STATE_FILE, function (&$st) { return null; });
    $th0 = isset($st0['threads'][(string)$id]) ? $st0['threads'][(string)$id] : array('msgs' => array());
    if (!empty($th0['lead'])) {
        $res = ag_public($st0, $mailOk, $mail, $DAY_LIMIT, $login);
        $res['ok'] = false; $res['error'] = 'Лид уже создан: #' . (int)$th0['lead'];
        ag_out($res, 400);
    }
    $lr = ag_lead($b24Hook, $b24Assigned, $id, ag_contact($data, $st0, $id), $th0, $aiKey);
    list($st) = ag_state($STATE_FILE, function (&$st) use ($id, $lr) {
        if (is_int($lr)) {
            $th = &ag_thread($st, $id);
            $th['lead'] = $lr; unset($th['lead_err']);
            if ($th['status'] === 'new' || $th['status'] === 'work') $th['status'] = 'replied';
        }
        return null;
    });
    $res = ag_public($st, $mailOk, $mail, $DAY_LIMIT, $login);
    if (!is_int($lr)) { $res['ok'] = false; $res['error'] = $lr; }
    ag_out($res, is_int($lr) ? 200 : 400);
}

if ($a === 'new' || $a === 'save' || $a === 'del' || $a === 'status') {
    if (!$known($id)) ag_out(array('ok' => false, 'error' => 'Клиент не найден в списке агента'), 404);
    list($st, $err) = ag_state($STATE_FILE, function (&$st) use ($a, $id, $mid, $in, $login) {
        $th = &ag_thread($st, $id);
        if ($a === 'new') {
            $th['msgs'][] = array('mid' => ag_mid(), 'dir' => 'out', 'state' => 'draft', 'src' => 'manual', 'edited' => true,
                'manual' => false, 'subject' => ag_str(isset($in['subject']) ? $in['subject'] : '', 300),
                'body' => ag_str(isset($in['body']) ? $in['body'] : '', 20000), 'ts' => time(), 'by' => $login,
                'tpl' => preg_replace('/[^a-z0-9_]/', '', ag_str(isset($in['tpl']) ? $in['tpl'] : '', 20)));
            return null;
        }
        if ($a === 'status') {
            $s = isset($in['status']) ? (string)$in['status'] : '';
            if (!in_array($s, array('new', 'work', 'replied', 'refused', 'stop'), true)) return 'Неизвестный статус';
            $th['status'] = $s; return null;
        }
        $i = ag_find($th, $mid);
        if ($i < 0) return 'Письмо не найдено';
        if ($th['msgs'][$i]['state'] === 'sent' || $th['msgs'][$i]['dir'] !== 'out') return 'Отправленное письмо изменить нельзя';
        if ($a === 'del') { array_splice($th['msgs'], $i, 1); return null; }
        $th['msgs'][$i]['subject'] = ag_str(isset($in['subject']) ? $in['subject'] : '', 300);
        $th['msgs'][$i]['body']    = ag_str(isset($in['body']) ? $in['body'] : '', 20000);
        $th['msgs'][$i]['edited']  = true; $th['msgs'][$i]['ts'] = time(); $th['msgs'][$i]['state'] = 'draft';
        unset($th['msgs'][$i]['err']);
        return null;
    });
    if ($err) ag_out(array('ok' => false, 'error' => $err), 400);
    ag_out(ag_public($st, $mailOk, $mail, $DAY_LIMIT, $login));
}

if ($a === 'send') {
    if (!$known($id)) ag_out(array('ok' => false, 'error' => 'Клиент не найден в списке агента (удалён из базы или вышел из сегмента)'), 404);
    $rc = ag_contact($data, $stNow, $id);
    $bk = ag_box($rc); $mailX = $BOX[$bk]['cfg'];
    if (!$BOX[$bk]['ok']) ag_out(array('ok' => false, 'error' => 'Почта не настроена: впишите пароль ящика в ' . ($bk === 'im' ? 'crm_agent_mail_imtera.php' : 'crm_agent_mail.php') . ' на сервере'), 400);
    if ($rc['block'] === 'unsub') ag_out(array('ok' => false, 'error' => 'Клиент отписался от рассылок, писать нельзя'), 400);
    if ($rc['block'] === 'dead') ag_out(array('ok' => false, 'error' => 'Адрес клиента не существует (по данным рассылок)'), 400);
    $to = trim((string)$rc['email']);
    if (!filter_var($to, FILTER_VALIDATE_EMAIL)) ag_out(array('ok' => false, 'error' => 'У клиента некорректный адрес почты'), 400);
    list($st, $err) = ag_state($STATE_FILE, function (&$st) use ($id, $mid, $in, $login, $mailX, $bk, $to, $DAY_LIMIT, $secret) {
        $today = ag_daykey($bk); $mail = $mailX;
        $th = &ag_thread($st, $id);
        if ($th['status'] === 'stop') return 'Клиент помечен «не писать»';
        $i = ag_find($th, $mid);
        if ($i < 0) return 'Письмо не найдено';
        if ($th['msgs'][$i]['state'] === 'sent') return 'Это письмо уже отправлено';
        $n = isset($st['sent_log'][$today]) ? (int)$st['sent_log'][$today] : 0;
        if ($n >= $DAY_LIMIT) return 'Дневной лимит писем исчерпан (' . $DAY_LIMIT . ')';
        // отправляем то, что сейчас на экране
        if (isset($in['subject'])) $th['msgs'][$i]['subject'] = ag_str($in['subject'], 300);
        if (isset($in['body']))    $th['msgs'][$i]['body']    = ag_str($in['body'], 20000);
        $subj = trim($th['msgs'][$i]['subject']); $body = trim($th['msgs'][$i]['body']);
        if ($subj === '' || $body === '') return 'У письма пустая тема или текст';
        $dom = substr((string)strrchr($mail['from'], '@'), 1);
        $msgId = bin2hex(random_bytes(10)) . '@' . ($dom ? $dom : 'localhost');
        $selfCopy = !empty($mail['bcc_self']) && strtolower($to) !== strtolower($mail['from']);
        $one = $mail; $one['bcc_self'] = false;
        $pixel = 'https://app.imtera.ru/app/crm_agent.php?a=o&i=' . (int)$id . '&m=' . $th['msgs'][$i]['mid'] . '&k=' . ag_open_key($secret, (int)$id, $th['msgs'][$i]['mid']);
        $r = ag_smtp($one, $to, $subj, $body, $msgId, $pixel);
        // копия в свой ящик: без счётчика, чтобы просмотр копии не засчитался как открытие клиентом
        if ($r === true && $selfCopy) ag_smtp($one, $mail['from'], $subj, "Копия письма для " . $to . "\n\n" . $body, 'c' . $msgId);
        if ($r !== true) { $th['msgs'][$i]['state'] = 'failed'; $th['msgs'][$i]['err'] = $r; return 'Не отправлено: ' . $r; }
        $th['msgs'][$i]['state'] = 'sent'; $th['msgs'][$i]['ts'] = time(); $th['msgs'][$i]['by'] = $login;
        $th['msgs'][$i]['to'] = $to; $th['msgs'][$i]['xid'] = $msgId; unset($th['msgs'][$i]['err']);
        if ($th['status'] === 'new') $th['status'] = 'work';
        $st['sent_log'][$today] = $n + 1;
        return null;
    });
    $res = ag_public($st, $mailOk, $mail, $DAY_LIMIT, $login);
    if ($err) { $res['ok'] = false; $res['error'] = $err; }
    ag_out($res, $err ? 400 : 200);
}

// «Улучшить с ИИ»: переписывает середину черновика с учётом накопленных уроков. Обращение и подпись остаются как есть
// и в ИИ не уходят (там имя клиента и наши контакты).
if ($a === 'improve') {
    if (!$known($id)) ag_out(array('ok' => false, 'error' => 'Клиент не найден в списке агента'), 404);
    if ($aiKey === '') ag_out(array('ok' => false, 'error' => 'Ключ ИИ не настроен'), 400);
    $rc = ag_contact($data, $stNow, $id); $bk = ag_box($rc);
    list($st0) = ag_state($STATE_FILE, function (&$st) { return null; });
    $th0 = isset($st0['threads'][(string)$id]) ? $st0['threads'][(string)$id] : array('msgs' => array());
    $i0 = ag_find($th0, $mid);
    if ($i0 < 0 || $th0['msgs'][$i0]['state'] === 'sent') ag_out(array('ok' => false, 'error' => 'Черновик не найден'), 404);
    $subj = ag_str(isset($in['subject']) ? $in['subject'] : $th0['msgs'][$i0]['subject'], 300);
    $body = str_replace(array("\r\n", "\r"), "\n", ag_str(isset($in['body']) ? $in['body'] : $th0['msgs'][$i0]['body'], 20000));
    // обращение: первая строка; подпись: всё начиная со строки «Ирина Старун»
    $head = ''; $tail = ''; $mid2 = $body;
    if (preg_match('/^([^\n]{0,80}здравствуйте\.?)\n+/ui', $mid2, $mm)) { $head = $mm[1]; $mid2 = substr($mid2, strlen($mm[0])); }
    $pos = mb_strpos($mid2, "\nИрина Старун", 0, 'UTF-8');
    if ($pos !== false) { $tail = ltrim(mb_substr($mid2, $pos, null, 'UTF-8'), "\n"); $mid2 = rtrim(mb_substr($mid2, 0, $pos, 'UTF-8')); }
    if (trim($mid2) === '') ag_out(array('ok' => false, 'error' => 'В черновике нет текста для улучшения'), 400);
    $notes = array();
    foreach (array_reverse(isset($st0['learn']) && is_array($st0['learn']) ? $st0['learn'] : array()) as $nt) {
        if ((isset($nt['proj']) ? $nt['proj'] : 'dg') === $bk) $notes[] = '- ' . $nt['note'];
        if (count($notes) >= 15) break;
    }
    $prompt = "Ты редактор писем менеджера " . ($bk === 'im' ? 'агентства интернет-маркетинга (сайты, SEO, реклама, карточки на картах)' : 'сервиса для бизнеса (отзывы на картах, виджеты для сайта, аналитика рекламы)') . ".\n"
        . "Перепиши письмо так, чтобы на него чаще отвечали. Правила:\n"
        . "- пиши просто и по-человечески, как живой менеджер, коротко: до 110 слов;\n"
        . "- не добавляй фактов, цифр, цен, скидок, кейсов и обещаний, которых нет в исходном письме;\n"
        . "- название компании и адрес сайта упоминай не больше одного раза, ссылки не добавляй и не убирай;\n"
        . "- без длинных тире, без восклицательных знаков, без слов «уникальный», «лучший», «спешите»;\n"
        . "- один понятный вопрос или просьба в конце;\n"
        . "- обращения в начале и подписи в конце не пиши, они добавятся отдельно.\n"
        . ($notes ? "\nВыводы из прошлых писем, учти их:\n" . implode("\n", $notes) . "\n" : '')
        . "\nТема: " . $subj . "\nТекст:\n" . $mid2 . "\n\nВерни JSON: {\"subject\":\"...\",\"body\":\"...\"}";
    $out = json_decode(ag_ai($prompt, $aiKey, 700, true), true);
    if (!is_array($out) || empty($out['body'])) ag_out(array('ok' => false, 'error' => 'ИИ не ответил, попробуйте ещё раз'), 502);
    $nb = ($head !== '' ? $head . "\n\n" : '') . trim(str_replace(array('—', '–'), '-', (string)$out['body'])) . ($tail !== '' ? "\n\n" . $tail : '');
    $ns = !empty($out['subject']) ? ag_str(str_replace(array('—', '–'), '-', (string)$out['subject']), 300) : $subj;
    list($st, $err) = ag_state($STATE_FILE, function (&$st) use ($id, $mid, $ns, $nb, $subj, $body, $notes) {
        $th = &ag_thread($st, $id);
        $i = ag_find($th, $mid);
        if ($i < 0 || $th['msgs'][$i]['state'] === 'sent') return 'Черновик не найден';
        if (!isset($th['msgs'][$i]['orig'])) $th['msgs'][$i]['orig'] = array('subject' => $subj, 'body' => $body);   // исходный вариант, чтобы можно было вернуть
        $th['msgs'][$i]['subject'] = $ns; $th['msgs'][$i]['body'] = $nb; $th['msgs'][$i]['ai'] = count($notes); $th['msgs'][$i]['ts'] = time();
        return null;
    });
    $res = ag_public($st, $mailOk, $mail, $DAY_LIMIT, $login);
    if ($err) { $res['ok'] = false; $res['error'] = $err; }
    ag_out($res);
}

// Забрать ответы клиентов из ящика (по кнопке). Письма сопоставляются с адресатом по адресу отправителя.
if ($a === 'sync') {
    if (!function_exists('imap_open')) ag_out(array('ok' => false, 'error' => 'На сервере нет модуля IMAP: ответы пока смотрите в самом ящике'), 400);
    if (!$mailOk && !$mailImOk) ag_out(array('ok' => false, 'error' => 'Почта не настроена'), 400);
    $byMail = array();
    foreach ($data['clients'] as $cid => $c) { $e = strtolower(trim((string)$c['email'])); if ($e !== '') $byMail[$e] = (int)$cid; }
    foreach ($stNow['contacts'] as $cid => $c) { $e = strtolower(trim((string)$c['email'])); if ($e !== '') $byMail[$e] = (int)$cid; }
    $found = array(); $seen = 0; $skipped = array(); $opened = 0; $bounced = array();
    $owns = array(strtolower($mail['from']) => 1, strtolower($mailIm['from']) => 1);
    foreach ($BOX as $bk => $bx) {
    if (!$bx['ok']) continue;
    $mc = $bx['cfg'];
    $mb = @imap_open('{' . $mc['host'] . ':' . (int)$mc['imap_port'] . '/imap/ssl}INBOX', $mc['user'], $mc['pass'], OP_READONLY, 1);
    if (!$mb) continue;
    $opened++;
    $nums = imap_search($mb, 'SINCE "' . date('d-M-Y', time() - 45 * 86400) . '"');
    if (is_array($nums)) foreach (array_slice($nums, -300) as $num) {
        $hd = imap_headerinfo($mb, $num);
        if (!$hd || empty($hd->from[0])) continue;
        $from = strtolower($hd->from[0]->mailbox . '@' . $hd->from[0]->host);
        $seen++;
        if (isset($owns[$from])) continue;
        // служебное письмо почтового сервера о недоставке: ищем в нём адрес нашего получателя
        if (preg_match('/^(mailer-daemon|postmaster)@/', $from)) {
            $bt = strtolower(ag_imap_text($mb, $num));
            if (preg_match_all('/[a-z0-9._%+\-]+@[a-z0-9.\-]+\.[a-z]{2,}/', $bt, $bm)) foreach (array_unique($bm[0]) as $be) {
                if (isset($byMail[$be])) $bounced[$byMail[$be]] = (int)$hd->udate;
            }
            continue;
        }
        if (!isset($byMail[$from])) { $skipped[$from] = 1; continue; }   // письмо не от адресата агента
        $subj = '';
        if (!empty($hd->subject)) foreach (imap_mime_header_decode($hd->subject) as $x) {
            $cs = strtolower($x->charset);
            $subj .= ($cs === 'default' || $cs === 'utf-8') ? $x->text : (string)@mb_convert_encoding($x->text, 'UTF-8', $x->charset);
        }
        $found[] = array('id' => $byMail[$from], 'xid' => !empty($hd->message_id) ? trim($hd->message_id, '<> ') : ('n' . $num . '-' . $hd->udate),
            'subject' => ag_str($subj, 300), 'body' => ag_imap_text($mb, $num), 'ts' => (int)$hd->udate, 'from' => $from);
    }
    imap_close($mb);
    }
    if (!$opened) ag_out(array('ok' => false, 'error' => 'Не удалось открыть ящик'), 400);
    list($st, $new) = ag_state($STATE_FILE, function (&$st) use ($found, $bounced) {
        $n = array();
        foreach ($bounced as $bid => $bts) {   // письмо не доставлено: помечаем и больше не пишем
            $th = &ag_thread($st, $bid);
            if (empty($th['bounce'])) { $th['bounce'] = $bts; $th['status'] = 'stop'; }
            unset($th);
        }
        foreach ($found as $f) {
            $th = &ag_thread($st, $f['id']);
            $dup = false;
            foreach ($th['msgs'] as $m) if (isset($m['xid']) && $m['xid'] === $f['xid']) { $dup = true; break; }
            if (!$dup) {
                $th['msgs'][] = array('mid' => ag_mid(), 'dir' => 'in', 'state' => 'received', 'subject' => $f['subject'],
                    'body' => $f['body'], 'ts' => $f['ts'], 'xid' => $f['xid'], 'from' => $f['from']);
                if ($th['status'] === 'new' || $th['status'] === 'work') $th['status'] = 'replied';
                $n[] = $f;
            }
            unset($th);
        }
        return $n;
    });
    // Разбор новых ответов (вне блокировки: тут сетевые запросы). Отказ и «не писать» меняют статус, интерес создаёт лид.
    $acts = array(); $leads = 0;
    foreach ($new as $f) {
        $k = (string)$f['id'];
        $intent = ag_classify($f['body'], $aiKey);
        $act = isset($acts[$k]) ? $acts[$k] : array('intent' => $intent, 'lead' => 0, 'err' => '');
        $act['intent'] = $intent;
        $th = isset($st['threads'][$k]) ? $st['threads'][$k] : array('msgs' => array());
        if ($intent === 'interested' && empty($th['lead']) && empty($act['lead'])) {
            $lr = ag_lead($b24Hook, $b24Assigned, $f['id'], ag_contact($data, $st, $f['id']), $th, $aiKey);
            if (is_int($lr)) { $act['lead'] = $lr; $leads++; } else { $act['err'] = $lr; }
        }
        // урок для следующих писем: что сработало или нет в этом обмене (в ИИ уходят только тексты писем, без адреса и имени)
        $lastOut = null;
        foreach ((isset($th['msgs']) ? $th['msgs'] : array()) as $m) if ($m['dir'] === 'out' && $m['state'] === 'sent') $lastOut = $m;
        if ($lastOut && $intent !== 'other') {
            $note = ag_lesson($lastOut, ag_compact($f['body'], true, 800), $intent, $aiKey);
            if ($note !== '') $act['notes'][] = array('ts' => time(), 'proj' => ag_box(ag_contact($data, $st, $f['id'])),
                'tpl' => isset($lastOut['tpl']) ? (string)$lastOut['tpl'] : '', 'intent' => $intent, 'note' => $note);
        }
        $acts[$k] = $act;
    }
    if ($acts) {
        list($st) = ag_state($STATE_FILE, function (&$st) use ($acts) {
            foreach ($acts as $k => $x) {
                if (!isset($st['threads'][$k])) continue;
                $st['threads'][$k]['intent'] = $x['intent'];
                if ($x['lead']) $st['threads'][$k]['lead'] = $x['lead'];
                if ($x['err'] !== '') $st['threads'][$k]['lead_err'] = $x['err'];
                if (!empty($x['notes'])) foreach ($x['notes'] as $nt) $st['learn'][] = $nt;
                if ($x['intent'] === 'unsubscribe') $st['threads'][$k]['status'] = 'stop';
                elseif ($x['intent'] === 'not_interested') $st['threads'][$k]['status'] = 'refused';
            }
            if (isset($st['learn']) && count($st['learn']) > 60) $st['learn'] = array_slice($st['learn'], -60);
            return null;
        });
    }
    $res = ag_public($st, $mailOk, $mail, $DAY_LIMIT, $login);
    $res['added'] = count($new); $res['leads'] = $leads;
    // разбор для сообщения в интерфейсе: сколько писем просмотрено, сколько от адресатов, что решил ИИ, ошибки лида
    $errs = array(); $ints = array();
    foreach ($acts as $x) { $ints[] = $x['intent']; if ($x['err'] !== '') $errs[] = $x['err']; }
    $res['diag'] = array('seen' => $seen, 'matched' => count($found), 'intents' => $ints, 'errors' => $errs,
        'skipped' => array_slice(array_keys($skipped), 0, 10), 'ai' => $aiKey !== '', 'b24' => $b24Hook !== '');
    ag_out($res);
}

ag_out(array('ok' => false, 'error' => 'bad_request'), 400);
