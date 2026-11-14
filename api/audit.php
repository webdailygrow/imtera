<?php
/**
 * POST /api/audit.php  { "url": "https://site.ru/page" }
 * Полный SEO-аудит страницы (замена Cloudflare Worker /audit).
 * Учитывает тариф пользователя, лимиты и сохраняет историю.
 */
require_once __DIR__ . '/../lib/auth.php';
require_once __DIR__ . '/../lib/limits.php';
require_once __DIR__ . '/../lib/projects.php';
require_once __DIR__ . '/seo_engine.php';

$cfg = app_config();
// CORS: разрешаем свой домен и сайт imtera.ru (лендинг-лидмагнит на другом поддомене/домене).
// Для анонимного скана кук не нужно (фронт шлёт credentials:'omit'), поэтому без Allow-Credentials для внешних origin.
$allowedOrigins = array(
    $cfg['APP_URL'],
    'https://imtera.ru', 'https://www.imtera.ru', 'https://new.imtera.ru',
);
$origin = isset($_SERVER['HTTP_ORIGIN']) ? $_SERVER['HTTP_ORIGIN'] : '';
if (in_array($origin, $allowedOrigins, true)) {
    header('Access-Control-Allow-Origin: ' . $origin);
    header('Vary: Origin');
    if ($origin === $cfg['APP_URL']) header('Access-Control-Allow-Credentials: true');
} else {
    header('Access-Control-Allow-Origin: ' . $cfg['APP_URL']);
    header('Access-Control-Allow-Credentials: true');
}
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(204); exit; }
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); echo json_encode(array('ok'=>false,'error'=>'POST only')); exit; }

$body = json_decode(file_get_contents('php://input'), true);
if (empty($body['url'])) { http_response_code(400); echo json_encode(array('ok'=>false,'error'=>'url required')); exit; }

$user = auth_current_user(); // может быть null — анонимный бесплатный аудит

// Аудит с лендинга (лид-магнит): не привязываем проект к аккаунту,
// даже если посетитель залогинен в кабинете. Это только лид-магнит.
$isLead = !empty($body['lead']);
if ($isLead) {
    $user = null;
    // Антибот для публичного лендинга: honeypot + подписанный токен страницы.
    // Капчу на скане НЕ требуем: страница аудита статическая и не шлёт cap-токен,
    // а общий SMARTCAPTCHA_SECRET включил бы проверку и ломал бы скан (403).
    // Капча остаётся на форме заявки (contact_lead.php). Скан защищён honeypot+токеном+лимитами.
    require_once __DIR__ . '/../lib/security.php';
    if (!sec_request_ok($cfg, $body, client_ip(), false)) {
        http_response_code(403);
        echo json_encode(array('ok'=>false,'error'=>'Не удалось подтвердить запрос. Обновите страницу и попробуйте снова.'), JSON_UNESCAPED_UNICODE);
        exit;
    }
    // Отсекаем заведомо «не клиентов» (госсектор, ОФД, поисковики, маркетплейсы, инфра, IP):
    // по таким адресам не гоняем аудит и не создаём лид.
    require_once __DIR__ . '/../lib/net_guard.php';
    $uForHost = preg_match('~^https?://~i', $body['url']) ? $body['url'] : 'http://' . ltrim((string)$body['url']);
    $hostChk  = parse_url($uForHost, PHP_URL_HOST);
    if ($hostChk && ng_is_non_client($hostChk)) {
        http_response_code(422);
        echo json_encode(array('ok'=>false,'error'=>'Похоже, это не сайт компании. Введите адрес вашего сайта.'), JSON_UNESCAPED_UNICODE);
        exit;
    }
}

// Проверка лимита тарифа
$gate = can_run_audit($user);
if (!$gate['ok']) {
    http_response_code(429);
    echo json_encode(array('ok'=>false, 'error'=>$gate['error'], 'limit'=>true, 'plan'=>$gate['plan']), JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    $result = audit_page($body['url'], $cfg);
    if (!empty($result['ok'])) {
        $result['auditId'] = save_audit($user, $result);
        // Группируем аудит по проекту-домену (каждый домен — отдельный проект)
        if ($user) {
            $domain = isset($result['domain']) ? $result['domain'] : '';
            project_attach_audit($user['id'], $domain, $result['auditId']);
        }
        $result['plan'] = $gate['plan'];
        $result['aiFixAllowed'] = plan_allows_ai_fix($user);
    }
    echo json_encode($result, JSON_UNESCAPED_UNICODE);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(array('ok'=>false,'error'=>$e->getMessage()), JSON_UNESCAPED_UNICODE);
}
