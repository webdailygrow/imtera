<?php
/**
 * POST /api/yandex/source.php { project, source: "all"|"seo"|"direct"|"ad" }
 * Сохраняет выбор типа источника трафика Метрики для проекта.
 */
require_once __DIR__ . '/../../lib/auth.php';
require_once __DIR__ . '/../../lib/projects.php';

header('Content-Type: application/json; charset=utf-8');
$user = auth_current_user();
if (!$user) { http_response_code(401); echo json_encode(array('ok'=>false,'error'=>'auth required')); exit; }

$body = json_decode(file_get_contents('php://input'), true);
$project_id = isset($body['project']) ? (int)$body['project'] : 0;
$source = isset($body['source']) ? (string)$body['source'] : 'seo';
if (!in_array($source, array('all','seo','direct','ad'), true)) $source = 'seo';

$project = project_get($project_id, $user['id']);
if (!$project) { http_response_code(404); echo json_encode(array('ok'=>false,'error'=>'not found')); exit; }

project_integration_meta_merge($project_id, 'yandex_metrika', array('source' => $source));
echo json_encode(array('ok'=>true), JSON_UNESCAPED_UNICODE);
