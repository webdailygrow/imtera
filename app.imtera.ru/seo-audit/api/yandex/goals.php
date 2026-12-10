<?php
/**
 * POST /api/yandex/goals.php { project, goals: [id, id, ...] }
 * Сохраняет выбор целей Метрики («заявок») для проекта — их конверсии показываем в аналитике.
 */
require_once __DIR__ . '/../../lib/auth.php';
require_once __DIR__ . '/../../lib/projects.php';

header('Content-Type: application/json; charset=utf-8');
$user = auth_current_user();
if (!$user) { http_response_code(401); echo json_encode(array('ok'=>false,'error'=>'auth required')); exit; }

$body = json_decode(file_get_contents('php://input'), true);
$project_id = isset($body['project']) ? (int)$body['project'] : 0;
$goals = isset($body['goals']) && is_array($body['goals']) ? array_values(array_map('intval', $body['goals'])) : array();

$project = project_get($project_id, $user['id']);
if (!$project) { http_response_code(404); echo json_encode(array('ok'=>false,'error'=>'not found')); exit; }

project_integration_meta_merge($project_id, 'yandex_metrika', array('goals' => $goals));
echo json_encode(array('ok'=>true), JSON_UNESCAPED_UNICODE);
