<?php
/**
 * Память проекта (разметка «хорошо/плохо/исключить» по разделам ЛК).
 *  GET  /api/knowledge.php?project=<id>[&kind=keyword]         → список пометок
 *  POST /api/knowledge.php {project, action:'mark', kind, value, verdict, section, note}
 *  POST /api/knowledge.php {project, action:'unmark', kind, value}
 */
require_once __DIR__ . '/../lib/auth.php';
require_once __DIR__ . '/../lib/projects.php';
require_once __DIR__ . '/../lib/knowledge.php';

header('Content-Type: application/json; charset=utf-8');
$user = auth_current_user();
if (!$user) { http_response_code(401); echo json_encode(array('ok'=>false,'error'=>'auth required')); exit; }

try {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $body = json_decode(file_get_contents('php://input'), true) ?: array();
        $project_id = isset($body['project']) ? (int)$body['project'] : 0;
        $project = project_get($project_id, $user['id']);
        if (!$project) { http_response_code(404); echo json_encode(array('ok'=>false,'error'=>'not found')); exit; }
        $action = isset($body['action']) ? $body['action'] : '';
        $kind = isset($body['kind']) ? preg_replace('/[^a-z_]/', '', (string)$body['kind']) : '';
        $value = isset($body['value']) ? (string)$body['value'] : '';
        if ($kind === '' || $value === '') { echo json_encode(array('ok'=>false,'error'=>'bad params')); exit; }
        if ($action === 'unmark') {
            knowledge_unset($project_id, $kind, $value);
            echo json_encode(array('ok'=>true)); exit;
        }
        // mark
        $verdict = isset($body['verdict']) ? $body['verdict'] : 'good';
        $section = isset($body['section']) ? preg_replace('/[^a-z_]/', '', (string)$body['section']) : '';
        $note = isset($body['note']) ? mb_substr((string)$body['note'], 0, 2000) : null;
        knowledge_set($project_id, $kind, $value, $verdict, $section, $note);
        echo json_encode(array('ok'=>true)); exit;
    }
    // GET — список
    $project_id = isset($_GET['project']) ? (int)$_GET['project'] : 0;
    $project = project_get($project_id, $user['id']);
    if (!$project) { http_response_code(404); echo json_encode(array('ok'=>false,'error'=>'not found')); exit; }
    $kind = isset($_GET['kind']) ? preg_replace('/[^a-z_]/', '', $_GET['kind']) : null;
    echo json_encode(array('ok'=>true, 'items'=>knowledge_list($project_id, $kind)), JSON_UNESCAPED_UNICODE);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(array('ok'=>false, 'error'=>'Ошибка сервера: ' . $e->getMessage()), JSON_UNESCAPED_UNICODE);
}
