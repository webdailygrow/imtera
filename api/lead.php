<?php
/**
 * POST /api/lead.php  { "url": "https://site.ru", "utm": {...} }
 * Лид-магнит: по введённому адресу парсим сайт (телефон/почта) и создаём лид в Bitrix24.
 * Вызывается с лендинга при нажатии "Проверить". Без привязки к кабинету.
 */
require_once __DIR__ . '/../lib/lead.php';
require_once __DIR__ . '/../lib/security.php';

$cfg = app_config();
header('Content-Type: application/json; charset=utf-8');
// CORS: свой кабинет + лендинги imtera.ru (лид создаётся с лендинга)
$allowedOrigins = array($cfg['APP_URL'], 'https://imtera.ru', 'https://www.imtera.ru', 'https://new.imtera.ru');
$origin = isset($_SERVER['HTTP_ORIGIN']) ? $_SERVER['HTTP_ORIGIN'] : '';
header('Access-Control-Allow-Origin: ' . (in_array($origin, $allowedOrigins, true) ? $origin : $cfg['APP_URL']));

// Лиды создаём ТОЛЬКО с лендинга imtera.ru/seo-audit. На seo-audit-ai.ru (его собственный
// лендинг шлёт со своего origin) создание лида отключено — тот же код гейтит по origin/referer.
$imteraLeadHosts = array('imtera.ru', 'www.imtera.ru', 'new.imtera.ru');
$leadHost = $origin ? parse_url($origin, PHP_URL_HOST) : '';
if (!$leadHost && !empty($_SERVER['HTTP_REFERER'])) {
    $leadHost = parse_url($_SERVER['HTTP_REFERER'], PHP_URL_HOST);
}
$leadAllowed = in_array($leadHost, $imteraLeadHosts, true);
header('Vary: Origin');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(204); exit; }
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); echo json_encode(array('ok'=>false)); exit; }

$body = json_decode(file_get_contents('php://input'), true);
$url = isset($body['url']) ? trim($body['url']) : '';
if ($url === '') { http_response_code(400); echo json_encode(array('ok'=>false,'error'=>'url required')); exit; }

// Антибот: honeypot + токен страницы (без капчи - её одноразовый токен уходит в audit.php).
// Боту отвечаем нейтрально.
if (!sec_request_ok($cfg, is_array($body) ? $body : array(), client_ip(), false)) {
    echo json_encode(array('ok'=>true,'queued'=>true));
    exit;
}

// Чтобы ответ пользователю не ждал Б24 — закрываем соединение и работаем в фоне.
@ignore_user_abort(true);
@set_time_limit(40);

$meta = array('ip' => client_ip());
$utm = isset($body['utm']) && is_array($body['utm']) ? $body['utm'] : array();
$utmParts = array();
foreach (array('utm_source','utm_medium','utm_campaign','utm_content','utm_term') as $k) {
    if (!empty($utm[$k])) { $meta[$k] = substr((string)$utm[$k], 0, 190); $utmParts[] = $k . '=' . $meta[$k]; }
}
$meta['utm'] = implode('&', $utmParts);

// Отдаём ответ сразу, дальше молотим в фоне
echo json_encode(array('ok' => true, 'queued' => true));
if (function_exists('fastcgi_finish_request')) { @fastcgi_finish_request(); }

if ($leadAllowed) {
    try {
        $lr = lead_create_from_url($url, $cfg, $meta);
    } catch (Exception $e) {
        // молча — это фоновая задача лид-магнита
        error_log('lead.php: ' . $e->getMessage());
        $lr = null;
    }
    // Цепочка писем после аудита: новый лид с почтой ставим в очередь (первое письмо уйдёт сразу),
    // заодно отправляем письма других цепочек, которым подошёл срок. Ошибки здесь аудиту не мешают.
    try {
        require_once __DIR__ . '/../lib/audit_chain.php';
        // Лид на проверке не создаём, поэтому в цепочку ставим по наличию почты (без b24-id).
        if (is_array($lr) && !empty($lr['ok']) && !empty($lr['email'])) {
            chain_enqueue($lr['domain'], $lr['email'], null);
        }
        chain_run(3);
    } catch (Throwable $e) {
        error_log('lead.php chain: ' . $e->getMessage());
    }
}
// Если лид не с imtera.ru — ничего не создаём (seo-audit-ai.ru отключён).
