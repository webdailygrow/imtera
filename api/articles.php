<?php
/**
 * API контент-модуля (статьи под SEO).
 *  GET  /api/articles.php?project=<id>           → список статей проекта
 *  GET  /api/articles.php?project=<id>&id=<aid>  → одна статья целиком
 *  POST {project, action:'generate', keyword}    → сгенерировать и сохранить черновик
 *  POST {project, action:'update', id, ...поля}  → правка (ревью)
 *  POST {project, action:'delete', id}           → удалить
 */
require_once __DIR__ . '/../lib/auth.php';
require_once __DIR__ . '/../lib/projects.php';
require_once __DIR__ . '/../lib/articles.php';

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
            @set_time_limit(120); // генерация статьи в DeepSeek может идти 30–40 сек
            $cfg = app_config();
            $a = articles_generate($pid, $project, isset($body['keyword']) ? $body['keyword'] : '', $cfg);
            if (isset($a['error'])) { echo json_encode(array('ok'=>false, 'error'=>$a['error']), JSON_UNESCAPED_UNICODE); exit; }
            echo json_encode(array('ok'=>true, 'article'=>$a), JSON_UNESCAPED_UNICODE); exit;
        }
        if ($action === 'regenerate') {
            @set_time_limit(120); // перегенерация в DeepSeek может идти 30–40 сек
            $cfg = app_config();
            $id = isset($body['id']) ? (int)$body['id'] : 0;
            $instr = isset($body['instructions']) ? $body['instructions'] : '';
            $a = articles_regenerate($pid, $project, $id, $instr, $cfg);
            if (isset($a['error'])) { echo json_encode(array('ok'=>false, 'error'=>$a['error']), JSON_UNESCAPED_UNICODE); exit; }
            echo json_encode(array('ok'=>true, 'article'=>$a), JSON_UNESCAPED_UNICODE); exit;
        }
        if ($action === 'update') {
            $id = isset($body['id']) ? (int)$body['id'] : 0;
            $fields = isset($body['fields']) && is_array($body['fields']) ? $body['fields'] : array();
            $a = articles_update($id, $pid, $fields);
            if (!$a) { http_response_code(404); echo json_encode(array('ok'=>false,'error'=>'not found')); exit; }
            echo json_encode(array('ok'=>true, 'article'=>$a), JSON_UNESCAPED_UNICODE); exit;
        }
        if ($action === 'delete') {
            articles_delete(isset($body['id']) ? (int)$body['id'] : 0, $pid);
            echo json_encode(array('ok'=>true), JSON_UNESCAPED_UNICODE); exit;
        }
        http_response_code(400); echo json_encode(array('ok'=>false,'error'=>'bad request')); exit;
    }

    // GET
    $pid = isset($_GET['project']) ? (int)$_GET['project'] : 0;
    $project = project_get($pid, $user['id']);
    if (!$project) { http_response_code(404); echo json_encode(array('ok'=>false,'error'=>'not found')); exit; }

    if (isset($_GET['id'])) {
        $a = articles_get((int)$_GET['id'], $pid);
        if (!$a) { http_response_code(404); echo json_encode(array('ok'=>false,'error'=>'not found')); exit; }
        echo json_encode(array('ok'=>true, 'article'=>$a), JSON_UNESCAPED_UNICODE); exit;
    }
    echo json_encode(array('ok'=>true, 'articles'=>articles_list($pid)), JSON_UNESCAPED_UNICODE);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(array('ok'=>false, 'error'=>'Ошибка сервера: ' . $e->getMessage()), JSON_UNESCAPED_UNICODE);
}
