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
header('Access-Control-Allow-Origin: *');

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

try {
    lead_create_from_url($url, $cfg, $meta);
} catch (Exception $e) {
    // молча — это фоновая задача лид-магнита
    error_log('lead.php: ' . $e->getMessage());
}
