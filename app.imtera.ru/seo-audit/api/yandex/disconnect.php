<?php
/**
 * POST /api/yandex/disconnect.php { project, provider }
 * Полностью отключает интеграцию (Метрика / Вебмастер / Директ) от проекта:
 * удаляет токены и привязку. Данные аудитов не трогает.
 */
require_once __DIR__ . '/../../lib/auth.php';
require_once __DIR__ . '/../../lib/projects.php';

header('Content-Type: application/json; charset=utf-8');
$user = auth_current_user();
if (!$user) { http_response_code(401); echo json_encode(array('ok'=>false,'error'=>'auth required')); exit; }

$body = json_decode(file_get_contents('php://input'), true);
$project_id = isset($body['project']) ? (int)$body['project'] : 0;
$provider   = isset($body['provider']) ? $body['provider'] : '';
if (!in_array($provider, array('yandex_metrika','yandex_webmaster','yandex_direct'), true)) {
    http_response_code(400); echo json_encode(array('ok'=>false,'error'=>'bad request')); exit;
}
$project = project_get($project_id, $user['id']);
if (!$project) { http_response_code(404); echo json_encode(array('ok'=>false,'error'=>'not found')); exit; }

project_integration_delete($project_id, $provider);
echo json_encode(array('ok'=>true), JSON_UNESCAPED_UNICODE);
