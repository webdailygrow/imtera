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
    return ['id' => (int)$_SESSION['uid'], 'name' => $_SESSION['uname'] ?? '', 'role' => $_SESSION['urole'] ?? 'manager'];
}
function admin_require(): array {
    $u = admin_user();
    if (!$u) fail('unauthorized', 'Требуется вход', 401);
    return $u;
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
