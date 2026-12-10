<?php
/**
 * POST /api/auth/request.php  { "email": "..." }
 * Отправляет ссылку для входа (magic-link) на почту.
 */
require_once __DIR__ . '/../../lib/auth.php';

$cfg = app_config();
header('Access-Control-Allow-Origin: ' . $cfg['APP_URL']);
header('Access-Control-Allow-Credentials: true');
header('Content-Type: application/json; charset=utf-8');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(204); exit; }
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); echo json_encode(array('ok'=>false,'error'=>'POST only')); exit; }

$body = json_decode(file_get_contents('php://input'), true);
$email = isset($body['email']) ? $body['email'] : '';
$res = auth_request_magic_link($email);
if (!$res['ok']) http_response_code(400);
echo json_encode($res, JSON_UNESCAPED_UNICODE);
