<?php
/**
 * POST /api/yandex/domains.php { project, domain: "all"|"host" }
 * Сохраняет выбор домена Метрики для проекта (счётчик может отслеживать несколько сайтов).
 */
require_once __DIR__ . '/../../lib/auth.php';
require_once __DIR__ . '/../../lib/projects.php';

header('Content-Type: application/json; charset=utf-8');
$user = auth_current_user();
if (!$user) { http_response_code(401); echo json_encode(array('ok'=>false,'error'=>'auth required')); exit; }

$body = json_decode(file_get_contents('php://input'), true);
$project_id = isset($body['project']) ? (int)$body['project'] : 0;
$domains = isset($body['domains']) && is_array($body['domains']) ? array_values($body['domains']) : array();

$project = project_get($project_id, $user['id']);
if (!$project) { http_response_code(404); echo json_encode(array('ok'=>false,'error'=>'not found')); exit; }

// Сливаем в meta, не затирая цели (goals) и прочее
project_integration_meta_merge($project_id, 'yandex_metrika', array('domains' => $domains));
echo json_encode(array('ok'=>true), JSON_UNESCAPED_UNICODE);
