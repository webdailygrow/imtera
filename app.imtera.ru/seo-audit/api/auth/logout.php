<?php
/**
 * POST /api/auth/logout.php — завершает сессию.
 */
require_once __DIR__ . '/../../lib/auth.php';
$cfg = app_config();
header('Access-Control-Allow-Origin: ' . $cfg['APP_URL']);
header('Access-Control-Allow-Credentials: true');
header('Content-Type: application/json; charset=utf-8');

auth_logout();
echo json_encode(array('ok'=>true), JSON_UNESCAPED_UNICODE);
