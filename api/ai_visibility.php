<?php
/**
 * AI-видимость проекта.
 *  GET  /api/ai_visibility.php?project=<id>         → сохранённые результаты + сводка (быстро)
 *  POST /api/ai_visibility.php {project, action:run}  → прогнать проверку по отслеживаемым запросам
 */
require_once __DIR__ . '/../lib/auth.php';
require_once __DIR__ . '/../lib/projects.php';
require_once __DIR__ . '/../lib/ai_visibility.php';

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
        if (empty($cfg['DEEPSEEK_API_KEY'])) { echo json_encode(array('ok'=>false,'error'=>'no_ai_key')); exit; }
        $r = ai_vis_run($project_id, $project, $cfg['DEEPSEEK_API_KEY']);
        if (isset($r['error'])) { echo json_encode(array('ok'=>false,'error'=>$r['error'])); exit; }
        $data = ai_vis_get($project_id);
        echo json_encode(array('ok'=>true, 'checked'=>$r['checked'], 'data'=>$data), JSON_UNESCAPED_UNICODE);
        exit;
    }
    $project_id = isset($_GET['project']) ? (int)$_GET['project'] : 0;
    $project = project_get($project_id, $user['id']);
    if (!$project) { http_response_code(404); echo json_encode(array('ok'=>false,'error'=>'not found')); exit; }
    echo json_encode(array('ok'=>true, 'data'=>ai_vis_get($project_id)), JSON_UNESCAPED_UNICODE);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(array('ok'=>false, 'error'=>'Ошибка сервера: ' . $e->getMessage()), JSON_UNESCAPED_UNICODE);
}
