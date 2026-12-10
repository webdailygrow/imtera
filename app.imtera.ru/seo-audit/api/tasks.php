<?php
/**
 * API задач SEO (канбан).
 *  GET  ?project=<id>                               → доска (колонки) + число в архиве
 *  POST {project, action:'generate'}                → пересобрать задачи из последнего обхода
 *  POST {project, action:'move', id, status}        → перенести задачу (status: plan|doing|done|closed)
 *  POST {project, action:'recheck', id}             → перепроверить страницу задачи вручную
 */
require_once __DIR__ . '/../lib/auth.php';
require_once __DIR__ . '/../lib/projects.php';
require_once __DIR__ . '/../lib/tasks.php';

header('Content-Type: application/json; charset=utf-8');
$user = auth_current_user();
if (!$user) { http_response_code(401); echo json_encode(array('ok'=>false,'error'=>'auth required')); exit; }

try {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $body = json_decode(file_get_contents('php://input'), true);
        $pid = isset($body['project']) ? (int)$body['project'] : 0;
        $project = project_get($pid, $user['id']);
        if (!$project) { http_response_code(404); echo json_encode(array('ok'=>false,'error'=>'not found')); exit; }
        $action = isset($body['action']) ? $body['action'] : '';

        if ($action === 'generate') {
            $r = tasks_generate_from_crawl($pid);
            if (isset($r['error'])) { echo json_encode(array('ok'=>false,'error'=>$r['error']), JSON_UNESCAPED_UNICODE); exit; }
            echo json_encode(array('ok'=>true, 'board'=>tasks_board($pid)), JSON_UNESCAPED_UNICODE); exit;
        }
        if ($action === 'move') {
            @set_time_limit(30); // при переносе в «выполнено» грузим одну страницу
            $r = tasks_move($pid, isset($body['id'])?(int)$body['id']:0, isset($body['status'])?$body['status']:'');
            if (isset($r['error'])) { echo json_encode(array('ok'=>false,'error'=>$r['error']), JSON_UNESCAPED_UNICODE); exit; }
            echo json_encode(array('ok'=>true, 'task'=>$r['task'], 'board'=>tasks_board($pid)), JSON_UNESCAPED_UNICODE); exit;
        }
        if ($action === 'fix') {
            @set_time_limit(90); // DeepSeek + загрузка страницы
            $r = tasks_fix($pid, isset($body['id'])?(int)$body['id']:0, app_config());
            if (isset($r['error'])) { echo json_encode(array('ok'=>false,'error'=>$r['error']), JSON_UNESCAPED_UNICODE); exit; }
            echo json_encode(array('ok'=>true, 'suggestion'=>$r['suggestion']), JSON_UNESCAPED_UNICODE); exit;
        }
        if ($action === 'apply') {
            @set_time_limit(60); // запрос к Flexbe + перепроверка страницы
            $r = tasks_apply($pid, isset($body['id'])?(int)$body['id']:0, isset($body['field'])?$body['field']:'', isset($body['value'])?$body['value']:'');
            if (isset($r['error'])) { echo json_encode(array('ok'=>false,'error'=>$r['error']), JSON_UNESCAPED_UNICODE); exit; }
            echo json_encode(array('ok'=>true, 'applied'=>$r['applied'], 'fixed'=>$r['fixed'], 'board'=>tasks_board($pid)), JSON_UNESCAPED_UNICODE); exit;
        }
        if ($action === 'analyze') {
            @set_time_limit(60); // опрос Flexbe по нескольким страницам
            $r = tasks_analyze($pid, isset($body['id'])?(int)$body['id']:0);
            if (isset($r['error'])) { echo json_encode(array('ok'=>false,'error'=>$r['error']), JSON_UNESCAPED_UNICODE); exit; }
            echo json_encode($r, JSON_UNESCAPED_UNICODE); exit;
        }
        if ($action === 'resolve') {
            @set_time_limit(90); // запись в Flexbe + перепроверка
            $r = tasks_resolve($pid, isset($body['id'])?(int)$body['id']:0,
                               isset($body['op'])?$body['op']:'', isset($body['url'])?$body['url']:'', isset($body['value'])?$body['value']:'');
            if (isset($r['error'])) { echo json_encode(array('ok'=>false,'error'=>$r['error']), JSON_UNESCAPED_UNICODE); exit; }
            echo json_encode($r, JSON_UNESCAPED_UNICODE); exit;
        }
        if ($action === 'recheck') {
            @set_time_limit(30);
            $t = tasks_get($pid, isset($body['id'])?(int)$body['id']:0);
            if (!$t) { echo json_encode(array('ok'=>false,'error'=>'not_found')); exit; }
            $fixed = tasks_check_fixed($t);
            if ($fixed) { $r = tasks_move($pid, $t['id'], 'done'); echo json_encode(array('ok'=>true,'fixed'=>1,'board'=>tasks_board($pid)), JSON_UNESCAPED_UNICODE); exit; }
            db()->prepare("UPDATE project_tasks SET recheck='failed' WHERE id=?")->execute(array($t['id']));
            echo json_encode(array('ok'=>true, 'fixed'=>0, 'board'=>tasks_board($pid)), JSON_UNESCAPED_UNICODE); exit;
        }
        http_response_code(400); echo json_encode(array('ok'=>false,'error'=>'bad request')); exit;
    }

    // GET - доска или архив
    $pid = isset($_GET['project']) ? (int)$_GET['project'] : 0;
    $project = project_get($pid, $user['id']);
    if (!$project) { http_response_code(404); echo json_encode(array('ok'=>false,'error'=>'not found')); exit; }
    if (isset($_GET['view']) && $_GET['view'] === 'archive') {
        echo json_encode(array('ok'=>true) + tasks_archived($pid), JSON_UNESCAPED_UNICODE); exit;
    }
    $ints = project_integrations($pid);
    $flexbe = !empty($ints['flexbe']['access_token']);
    echo json_encode(array('ok'=>true, 'board'=>tasks_board($pid), 'flexbe'=>$flexbe), JSON_UNESCAPED_UNICODE);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(array('ok'=>false, 'error'=>'Ошибка сервера: ' . $e->getMessage()), JSON_UNESCAPED_UNICODE);
}
