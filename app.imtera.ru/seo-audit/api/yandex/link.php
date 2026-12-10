<?php
/**
 * POST /api/yandex/link.php { project, provider, ext_id }
 * Привязывает выбранный счётчик Метрики / сайт Вебмастера к проекту.
 */
require_once __DIR__ . '/../../lib/auth.php';
require_once __DIR__ . '/../../lib/projects.php';

header('Content-Type: application/json; charset=utf-8');
$user = auth_current_user();
if (!$user) { http_response_code(401); echo json_encode(array('ok'=>false,'error'=>'auth required')); exit; }

$body = json_decode(file_get_contents('php://input'), true);
$project_id = isset($body['project']) ? (int)$body['project'] : 0;
$provider   = isset($body['provider']) ? $body['provider'] : '';
$ext_id     = isset($body['ext_id']) ? (string)$body['ext_id'] : '';
if (!in_array($provider, array('yandex_metrika','yandex_webmaster'), true) || $ext_id === '') {
    http_response_code(400); echo json_encode(array('ok'=>false,'error'=>'bad request')); exit;
}
$project = project_get($project_id, $user['id']);
if (!$project) { http_response_code(404); echo json_encode(array('ok'=>false,'error'=>'not found')); exit; }

project_integration_set($project_id, $provider, array('ext_id'=>$ext_id));

// Адрес сайта берём из выбранного объекта (сайт счётчика Метрики / адрес хоста Вебмастера),
// если у проекта адрес ещё не задан или записан как имя. Фронт передаёт его в addr.
$addr = isset($body['addr']) ? (string)$body['addr'] : '';
$domain = null;
if ($addr !== '') $domain = project_autofill_domain($user['id'], $project_id, $addr);

echo json_encode(array('ok'=>true, 'domain'=>$domain), JSON_UNESCAPED_UNICODE);
