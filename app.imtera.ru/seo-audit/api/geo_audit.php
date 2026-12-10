<?php
/**
 * POST /api/geo_audit.php  { url, t, hp, cap }
 * GEO-аудит карточки Яндекс.Карт / 2ГИС для лендинга imtera.ru/geo-audit.
 * Защита: honeypot + подписанный токен страницы (как в SEO-аудите). Капчу на
 * read-only прогон не требуем (needCaptcha=false) — хватает honeypot+токена+лимита.
 */
require_once __DIR__ . '/../lib/security.php';   // app_config, client_ip, sec_request_ok
require_once __DIR__ . '/../lib/geo_audit.php';

$cfg = app_config();

// CORS — только основной сайт
$allowed = array($cfg['APP_URL'], 'https://imtera.ru', 'https://www.imtera.ru', 'https://new.imtera.ru');
$o = isset($_SERVER['HTTP_ORIGIN']) ? $_SERVER['HTTP_ORIGIN'] : '';
header('Access-Control-Allow-Origin: ' . (in_array($o, $allowed, true) ? $o : 'https://imtera.ru'));
header('Vary: Origin');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(204); exit; }
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); echo json_encode(array('ok' => false)); exit; }

$body = json_decode(file_get_contents('php://input'), true);
if (!is_array($body)) $body = array();

// Антибот: honeypot + токен страницы (капча не нужна на read-only).
if (!sec_request_ok($cfg, $body, client_ip(), false)) {
    http_response_code(403);
    echo json_encode(array('ok' => false, 'error' => 'Проверка не пройдена, обновите страницу.'));
    exit;
}

// Заявка «Исправить» с модалки GEO-аудита: человек сам оставил контакты -> настоящий лид.
if (isset($body['action']) && $body['action'] === 'lead') {
    $email = isset($body['email']) ? mb_strtolower(trim((string)$body['email'])) : '';
    $phone = isset($body['phone']) ? trim((string)$body['phone']) : '';
    $name  = isset($body['name'])  ? trim((string)$body['name'])  : '';
    if ($phone === '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        http_response_code(422);
        echo json_encode(array('ok' => false, 'error' => 'Оставьте телефон или почту для связи.'), JSON_UNESCAPED_UNICODE);
        exit;
    }
    // Анти-спам по IP: не больше 10 заявок в час.
    try {
        if (function_exists('db')) {
            $ipc = client_ip();
            db()->exec("CREATE TABLE IF NOT EXISTS geo_lead_log (id INT UNSIGNED NOT NULL AUTO_INCREMENT, ip VARCHAR(64) NULL, created_at DATETIME NOT NULL, PRIMARY KEY(id), KEY k_ip (ip, created_at)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
            // Детали заявки (для блока «Все заявки» в админке). Миграция безопасна при повторе.
            try { db()->exec("ALTER TABLE geo_lead_log ADD COLUMN name VARCHAR(190) NULL"); } catch (Exception $e) {}
            try { db()->exec("ALTER TABLE geo_lead_log ADD COLUMN email VARCHAR(190) NULL"); } catch (Exception $e) {}
            try { db()->exec("ALTER TABLE geo_lead_log ADD COLUMN phone VARCHAR(40) NULL"); } catch (Exception $e) {}
            try { db()->exec("ALTER TABLE geo_lead_log ADD COLUMN card VARCHAR(190) NULL"); } catch (Exception $e) {}
            try { db()->exec("ALTER TABLE geo_lead_log ADD COLUMN url VARCHAR(500) NULL"); } catch (Exception $e) {}
            try { db()->exec("ALTER TABLE geo_lead_log ADD COLUMN b24_id INT UNSIGNED NULL"); } catch (Exception $e) {}
            $st = db()->prepare("SELECT COUNT(*) FROM geo_lead_log WHERE ip = ? AND created_at > NOW() - INTERVAL 1 HOUR");
            $st->execute(array($ipc));
            if ((int)$st->fetchColumn() >= 10) {
                http_response_code(429);
                echo json_encode(array('ok' => false, 'error' => 'Слишком много заявок. Попробуйте позже.'), JSON_UNESCAPED_UNICODE);
                exit;
            }
        }
    } catch (Exception $e) {}
    require_once __DIR__ . '/../lib/lead.php';
    $meta = array('ip' => client_ip(), 'utm' => '');
    $utm = isset($body['utm']) && is_array($body['utm']) ? $body['utm'] : array(); $up = array();
    foreach (array('utm_source','utm_medium','utm_campaign','utm_content','utm_term') as $k) {
        if (!empty($utm[$k])) $up[] = $k . '=' . substr((string)$utm[$k], 0, 190);
    }
    $meta['utm'] = implode('&', $up);
    $p = array(
        'name'  => mb_substr($name, 0, 80),
        'phone' => mb_substr($phone, 0, 40),
        'email' => $email,
        'card'  => isset($body['card']) ? mb_substr(trim((string)$body['card']), 0, 160) : '',
        'url'   => isset($body['url'])  ? trim((string)$body['url']) : '',
    );
    $r = array('ok' => false);
    try {
        $r = geo_request_lead($cfg, $p, $meta);
        if (function_exists('db')) {
            $st = db()->prepare("INSERT INTO geo_lead_log (ip, name, email, phone, card, url, b24_id, created_at) VALUES (?,?,?,?,?,?,?,NOW())");
            $st->execute(array($meta['ip'] ?: null, $p['name'] !== '' ? $p['name'] : null, $p['email'] !== '' ? $p['email'] : null,
                $p['phone'] !== '' ? $p['phone'] : null, $p['card'] !== '' ? $p['card'] : null, $p['url'] !== '' ? $p['url'] : null,
                !empty($r['id']) ? (int)$r['id'] : null));
        }
    } catch (Exception $e) { error_log('geo lead req: ' . $e->getMessage()); }
    echo json_encode(array('ok' => !empty($r['ok']), 'lead' => !empty($r['id'])), JSON_UNESCAPED_UNICODE);
    exit;
}

$url = isset($body['url']) ? trim((string)$body['url']) : '';
if ($url === '') { http_response_code(400); echo json_encode(array('ok' => false, 'error' => 'Укажите ссылку на карточку.')); exit; }

// Лимит по IP: не больше 30 аудитов в час с одного адреса (анти-абуз).
try {
    $ip = client_ip();
    if ($ip && function_exists('db')) {
        db()->exec("CREATE TABLE IF NOT EXISTS geo_audit_log (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT, ip VARCHAR(64) NULL,
            source VARCHAR(16) NULL, created_at DATETIME NOT NULL,
            PRIMARY KEY (id), KEY k_ip (ip), KEY k_created (created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        $st = db()->prepare("SELECT COUNT(*) FROM geo_audit_log WHERE ip = ? AND created_at > (NOW() - INTERVAL 1 HOUR)");
        $st->execute(array($ip));
        if ((int)$st->fetchColumn() >= 30) {
            http_response_code(429);
            echo json_encode(array('ok' => false, 'limit' => true, 'error' => 'Слишком много проверок. Попробуйте через час.'));
            exit;
        }
    }
} catch (Exception $e) { /* нет БД — работаем без лимита */ }

$res = geo_audit_run($url, $cfg);

// Лог прогона (для лимита и статистики), не критично если упадёт.
try {
    if (!empty($res['ok']) && function_exists('db') && isset($ip)) {
        $st = db()->prepare("INSERT INTO geo_audit_log (ip, source, created_at) VALUES (?,?,NOW())");
        $st->execute(array($ip ?: null, isset($res['source']) ? $res['source'] : null));
    }
} catch (Exception $e) {}

if (empty($res['ok'])) http_response_code(422);
echo json_encode($res);

// Лид на этапе «Аудит» (в фоне, чтобы не держать ответ). Только с лендинга imtera.ru.
$leadHosts = array('imtera.ru', 'www.imtera.ru', 'new.imtera.ru');
$leadHost  = $o ? parse_url($o, PHP_URL_HOST) : '';
if (!$leadHost && !empty($_SERVER['HTTP_REFERER'])) $leadHost = parse_url($_SERVER['HTTP_REFERER'], PHP_URL_HOST);
if (!empty($res['ok']) && in_array($leadHost, $leadHosts, true)) {
    @ignore_user_abort(true);
    @set_time_limit(30);
    if (function_exists('fastcgi_finish_request')) { @fastcgi_finish_request(); }
    try {
        require_once __DIR__ . '/../lib/lead.php';
        $meta = array('ip' => isset($ip) ? $ip : client_ip());
        $utm = isset($body['utm']) && is_array($body['utm']) ? $body['utm'] : array();
        $utmParts = array();
        foreach (array('utm_source','utm_medium','utm_campaign','utm_content','utm_term') as $k) {
            if (!empty($utm[$k])) { $meta[$k] = substr((string)$utm[$k], 0, 190); $utmParts[] = $k . '=' . $meta[$k]; }
        }
        $meta['utm'] = implode('&', $utmParts);
        // GEO-аудит -> воронка: если у карточки нашёлся сайт, открываем его и забираем почту.
        geo_funnel_lead($url, $cfg, $res, $meta);
    } catch (Exception $e) { error_log('geo_audit lead: ' . $e->getMessage()); }
}
