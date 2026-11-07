<?php
/**
 * ИИ-советник проекта.
 *  GET  /api/ai_advisor.php?project=<id>          → текущая память проекта (быстро, без запроса к ИИ)
 *  POST /api/ai_advisor.php {project, action:run}  → запустить анализ и обновить память
 */
require_once __DIR__ . '/../lib/auth.php';
require_once __DIR__ . '/../lib/projects.php';
require_once __DIR__ . '/../lib/ai_advisor.php';

header('Content-Type: application/json; charset=utf-8');
$cfg = app_config();
$user = auth_current_user();
if (!$user) { http_response_code(401); echo json_encode(array('ok'=>false,'error'=>'auth required')); exit; }

try {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $body = json_decode(file_get_contents('php://input'), true);
        $project_id = isset($body['project']) ? (int)$body['project'] : 0;
        $project = project_get($project_id, $user['id']);
        if (!$project) { http_response_code(404); echo json_encode(array('ok'=>false,'error'=>'not found')); exit; }
        $mem = ai_advisor_run($project_id, $project, $cfg);
        if (isset($mem['error'])) { echo json_encode(array('ok'=>false,'error'=>$mem['error'])); exit; }
        echo json_encode(array('ok'=>true, 'memory'=>$mem), JSON_UNESCAPED_UNICODE);
        exit;
    }
    $project_id = isset($_GET['project']) ? (int)$_GET['project'] : 0;
    $project = project_get($project_id, $user['id']);
    if (!$project) { http_response_code(404); echo json_encode(array('ok'=>false,'error'=>'not found')); exit; }
    $mem = ai_memory_get($project_id);
    echo json_encode(array('ok'=>true, 'memory'=>$mem), JSON_UNESCAPED_UNICODE);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(array('ok'=>false, 'error'=>'Ошибка сервера: ' . $e->getMessage()), JSON_UNESCAPED_UNICODE);
}
