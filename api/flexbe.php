<?php
/**
 * API интеграции Flexbe (персональный API-ключ, scope site).
 *  GET  ?project=<id>                         → статус (подключён ли, siteId)
 *  POST {project, action:'connect', key}      → проверить ключ и привязать к проекту
 *  POST {project, action:'disconnect'}        → отвязать
 */
require_once __DIR__ . '/../lib/auth.php';
require_once __DIR__ . '/../lib/projects.php';
require_once __DIR__ . '/../lib/flexbe.php';

header('Content-Type: application/json; charset=utf-8');
$user = auth_current_user();
if (!$user) { http_response_code(401); echo json_encode(array('ok'=>false,'error'=>'auth required')); exit; }

function flexbe_status($project_id) {
    $ints = project_integrations($project_id);
    $row = isset($ints['flexbe']) ? $ints['flexbe'] : null;
    return array('connected' => (bool)($row && !empty($row['access_token'])), 'siteId' => ($row && $row['ext_id']) ? (int)$row['ext_id'] : null);
}

try {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $body = json_decode(file_get_contents('php://input'), true);
        $pid = isset($body['project']) ? (int)$body['project'] : 0;
        $project = project_get($pid, $user['id']);
        if (!$project) { http_response_code(404); echo json_encode(array('ok'=>false,'error'=>'not found')); exit; }
        $action = isset($body['action']) ? $body['action'] : '';

        if ($action === 'connect') {
            $key = isset($body['key']) ? trim((string)$body['key']) : '';
            $me = flexbe_me($key);
            if (isset($me['error'])) { echo json_encode(array('ok'=>false, 'error'=>$me['error']), JSON_UNESCAPED_UNICODE); exit; }
            // Сохраняем ключ (секрет) и siteId per-project
            project_integration_set($pid, 'flexbe', array('access_token' => $key, 'ext_id' => (string)$me['siteId']));
            echo json_encode(array('ok'=>true, 'siteId'=>$me['siteId']), JSON_UNESCAPED_UNICODE); exit;
        }
        if ($action === 'disconnect') {
            project_integration_delete($pid, 'flexbe');
            echo json_encode(array('ok'=>true), JSON_UNESCAPED_UNICODE); exit;
        }
        http_response_code(400); echo json_encode(array('ok'=>false,'error'=>'bad request')); exit;
    }

    $pid = isset($_GET['project']) ? (int)$_GET['project'] : 0;
    $project = project_get($pid, $user['id']);
    if (!$project) { http_response_code(404); echo json_encode(array('ok'=>false,'error'=>'not found')); exit; }
    echo json_encode(array('ok'=>true) + flexbe_status($pid), JSON_UNESCAPED_UNICODE);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(array('ok'=>false, 'error'=>'Ошибка сервера: ' . $e->getMessage()), JSON_UNESCAPED_UNICODE);
}
