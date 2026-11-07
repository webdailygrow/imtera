<?php
/**
 * GET /api/report.php?id=NN — отдаёт сохранённый отчёт аудита из истории.
 * Только владельцу (по сессии).
 */
require_once __DIR__ . '/../lib/auth.php';
$cfg = app_config();
header('Access-Control-Allow-Origin: ' . $cfg['APP_URL']);
header('Access-Control-Allow-Credentials: true');
header('Content-Type: application/json; charset=utf-8');

$user = auth_current_user();
if (!$user) { http_response_code(401); echo json_encode(array('ok'=>false,'error'=>'Требуется вход')); exit; }

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
if (!$id) { http_response_code(400); echo json_encode(array('ok'=>false,'error'=>'id required')); exit; }

$st = db()->prepare('SELECT report FROM audits WHERE id = ? AND user_id = ? LIMIT 1');
$st->execute(array($id, $user['id']));
$row = $st->fetch();
if (!$row) { http_response_code(404); echo json_encode(array('ok'=>false,'error'=>'Отчёт не найден')); exit; }

// report уже валидный JSON — отдаём как есть
echo $row['report'];
