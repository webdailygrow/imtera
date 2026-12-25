<?php
// Общие хелперы: конфиг, PDO, CORS, auth, ввод/вывод JSON.
declare(strict_types=1);

function cfg(): array {
    static $c = null;
    if ($c === null) {
        $path = dirname(__DIR__) . '/config.php'; // htdocs/config.php (вне webroot)
        if (!is_file($path)) { http_response_code(500); echo 'config.php not found'; exit; }
        $c = require $path;
    }
    return $c;
}

function db(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $d = cfg()['db'];
        $dsn = "mysql:host={$d['host']};dbname={$d['name']};charset={$d['charset']}";
        $pdo = new PDO($dsn, $d['user'], $d['pass'], [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
        // Hostland can reset the negotiated charset to three-byte UTF-8.
        $pdo->exec("SET NAMES utf8mb4");
    }
    return $pdo;
}

function cors_public(): void {
    $origin = $_SERVER['HTTP_ORIGIN'] ?? '';
    $ok = false;
    $c = cfg();
    if ($origin) {
        if (in_array($origin, $c['cors_origins'], true)) $ok = true;
        foreach ($c['cors_suffixes'] as $suf) {
            $host = parse_url($origin, PHP_URL_HOST) ?? '';
            if ($host && str_ends_with($host, $suf)) $ok = true;
        }
    }
    if ($ok) {
        header("Access-Control-Allow-Origin: $origin");
        header('Vary: Origin');
        header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type');
    }
    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') { http_response_code(204); exit; }
}

function json_out($data, int $code = 200): void {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function fail(string $code, string $msg, int $http = 400, array $extra = []): void {
    json_out(['error' => array_merge(['code' => $code, 'message' => $msg], $extra)], $http);
}

function body_json(): array {
    $raw = file_get_contents('php://input');
    $j = json_decode($raw ?: '[]', true);
    return is_array($j) ? $j : [];
}

function norm_phone(string $p): string {
    $d = preg_replace('/\D+/', '', $p);
    if ($d === '') return '';
    if (strlen($d) === 11 && $d[0] === '8')  $d = '7' . substr($d, 1);
    if (strlen($d) === 10)                   $d = '7' . $d;
    return '+' . $d;
}

// ---- admin session auth ----
function admin_start(): void {
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_name('svcrm');
        session_start();
    }
}
function admin_user(): ?array {
    admin_start();
    if (empty($_SESSION['uid'])) return null;
    return ['id' => (int)$_SESSION['uid'], 'name' => $_SESSION['uname'] ?? '', 'role' => $_SESSION['urole'] ?? 'manager',
            'project_id' => (int)($_SESSION['uproj'] ?? 1)];
}
function admin_require(): array {
    $u = admin_user();
    if (!$u) fail('unauthorized', 'Требуется вход', 401);
    return $u;
}

// Вызов Telegram Bot API (нужен tg_bot_token). Возвращает декодированный ответ ['ok'=>..].
function tg_api(string $method, array $params, ?string $token = null): array {
    $token = $token ?? (cfg()['tg_bot_token'] ?? '');
    if ($token === '') return ['ok' => false, 'description' => 'no_token'];
    $url = "https://api.telegram.org/bot{$token}/{$method}";
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        $proxy = (string)(cfg()['tg_proxy'] ?? '');
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => http_build_query($params),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT => 35, // long polling getUpdates: timeout до ~20с + запас
        ]);
        if ($proxy !== '') {
            // Hostland блокирует api.telegram.org — ходим через прокси, который дотягивается до Telegram.
            // Формат: socks5h://user:pass@host:port (DNS на стороне прокси) или http://host:port.
            curl_setopt($ch, CURLOPT_PROXY, $proxy);
        } else {
            // Без прокси: форсим IPv4 и пинуем IP api.telegram.org (TLS проверяется по имени хоста).
            // Ненадёжно на Hostland (периодическая блокировка Telegram) — задайте tg_proxy в config.
            curl_setopt($ch, CURLOPT_IPRESOLVE, defined('CURL_IPRESOLVE_V4') ? CURL_IPRESOLVE_V4 : 1);
            curl_setopt($ch, CURLOPT_RESOLVE, ['api.telegram.org:443:' . (cfg()['tg_api_ip'] ?? '149.154.167.220')]);
        }
        $res = curl_exec($ch);
        $err = curl_error($ch);
        curl_close($ch);
        if ($res === false) return ['ok' => false, 'description' => $err ?: 'curl_failed'];
    } else {
        $ctx = stream_context_create(['http' => [
            'method' => 'POST',
            'header' => "Content-Type: application/x-www-form-urlencoded\r\n",
            'content' => http_build_query($params),
            'timeout' => 15,
        ]]);
        $res = @file_get_contents($url, false, $ctx);
        if ($res === false) return ['ok' => false, 'description' => 'request_failed'];
    }
    $j = json_decode($res, true);
    return is_array($j) ? $j : ['ok' => false, 'description' => 'bad_response'];
}

// Проверка подписи Telegram Mini App (initData). Схема иная, чем у Login Widget:
// секрет = HMAC-SHA256(bot_token, key="WebAppData"). Возвращает массив user или null.
function tg_check_initdata(string $initData, string $token): ?array {
    if ($initData === '' || $token === '') return null;
    parse_str($initData, $data); // urldecode по парам
    if (empty($data['hash'])) return null;
    $hash = (string)$data['hash'];
    unset($data['hash']);
    $secret = hash_hmac('sha256', $token, 'WebAppData', true);
    // Telegram Web добавляет поле signature (для Ed25519-валидации) — его нужно исключать из строки
    // проверки HMAC-hash. Проверяем обе схемы (без signature и с ним) на случай разных клиентов.
    $variants = [$data];
    if (isset($data['signature'])) { $d2 = $data; unset($d2['signature']); $variants[] = $d2; }
    foreach ($variants as $dd) {
        $pairs = [];
        foreach ($dd as $k => $v) $pairs[] = "$k=$v";
        sort($pairs);
        $calc = hash_hmac('sha256', implode("\n", $pairs), $secret);
        if (hash_equals($calc, $hash)) {
            if (time() - (int)($data['auth_date'] ?? 0) > 86400) return null;
            $user = json_decode($data['user'] ?? '', true);
            return is_array($user) && !empty($user['id']) ? $user : null;
        }
    }
    return null;
}

// Человекочитаемая дата/время тренировки для сообщений (напр. «Пятница, 27 ноября, 17:30–19:00»).
function ru_when(string $d, string $ts, string $te): string {
    static $WD = ['воскресенье','понедельник','вторник','среда','четверг','пятница','суббота'];
    static $MO = ['января','февраля','марта','апреля','мая','июня','июля','августа','сентября','октября','ноября','декабря'];
    $t = strtotime($d);
    if (!$t) return $ts . '–' . $te;
    $w = $WD[(int)date('w', $t)];
    return mb_convert_case($w, MB_CASE_TITLE, 'UTF-8') . ', ' . (int)date('j', $t) . ' ' . $MO[(int)date('n', $t) - 1] . ', ' . $ts . '–' . $te;
}

// Проверка подписи Telegram Login Widget (нужен tg_bot_token в config).
function tg_check(array $data, string $token): bool {
    if (empty($data['hash']) || $token === '') return false;
    $hash = $data['hash'];
    unset($data['hash']);
    $pairs = [];
    foreach ($data as $k => $v) { if ($v !== null && $v !== '') $pairs[] = "$k=$v"; }
    sort($pairs);
    $check = implode("\n", $pairs);
    $secret = hash('sha256', $token, true);
    $hmac = hash_hmac('sha256', $check, $secret);
    return hash_equals($hmac, (string)$hash) && (time() - (int)($data['auth_date'] ?? 0) < 86400);
}
