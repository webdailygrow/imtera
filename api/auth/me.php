<?php
/**
 * GET /api/auth/me.php — текущий пользователь по сессии (или null).
 */
require_once __DIR__ . '/../../lib/auth.php';
$cfg = app_config();
header('Access-Control-Allow-Origin: ' . $cfg['APP_URL']);
header('Access-Control-Allow-Credentials: true');
header('Content-Type: application/json; charset=utf-8');

$user = auth_current_user();
echo json_encode(array('ok'=>true, 'user'=>auth_public_user($user)), JSON_UNESCAPED_UNICODE);
