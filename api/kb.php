<?php
/**
 * API базы знаний (под ADMIN_TOKEN). Для дашборда админки и наполнения через вопросы-ответы.
 *  GET  ?token=&action=list[&project=&type=]   → записи
 *  GET  ?token=&action=summary                 → сводка по проектам
 *  POST ?token= {action:save, id?, project, type, title, body, price?, meta?, status?}
 *  POST ?token= {action:delete, id}
 */
require_once __DIR__ . '/../lib/kb.php';
require_once __DIR__ . '/../lib/auth.php';

header('Content-Type: application/json; charset=utf-8');
$cfg = app_config();

// Доступ: либо ADMIN_TOKEN (для автономной админки), либо вход в ЛК по сессии (сотрудники).
$secret  = kb_admin_secret($cfg);
$token   = isset($_GET['token']) ? $_GET['token'] : '';
$byToken = $secret !== '' && hash_equals((string)$secret, (string)$token);
$byUser  = auth_current_user() !== null;
if (!$byToken && !$byUser) {
    http_response_code(403); echo json_encode(array('ok'=>false,'error'=>'forbidden')); exit;
}

try {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $body = json_decode(file_get_contents('php://input'), true);
        if (!is_array($body)) $body = $_POST;
        $action = isset($body['action']) ? $body['action'] : '';
        if ($action === 'save') {
            echo json_encode(kb_save($body), JSON_UNESCAPED_UNICODE); exit;
        }
        if ($action === 'share_toggle') {   // включить или выключить доступ по ссылке: статья (id) или раздел (project)
            $sid = isset($body['id']) ? (int)$body['id'] : 0;
            $sp  = isset($body['project']) ? trim((string)$body['project']) : '';
            if ($sid <= 0 && $sp === '') { http_response_code(400); echo json_encode(array('ok'=>false,'error'=>'bad_request')); exit; }
            $kind = $sid > 0 ? 'e' : 's'; $val = $sid > 0 ? $sid : kb_project($sp);
            $url = kb_share_url($cfg, $kind, $val);
            if ($url === '') { echo json_encode(array('ok'=>false,'error'=>'Ссылку создать не удалось'), JSON_UNESCAPED_UNICODE); exit; }
            $on = kb_share_toggle($kind, $val);
            echo json_encode(array('ok'=>true, 'on'=>$on, 'url'=>$on ? $url : ''), JSON_UNESCAPED_UNICODE); exit;
        }
        if ($action === 'delete' && !empty($body['id'])) {
            echo json_encode(kb_delete((int)$body['id']), JSON_UNESCAPED_UNICODE); exit;
        }
        http_response_code(400); echo json_encode(array('ok'=>false,'error'=>'bad_request')); exit;
    }

    $action = isset($_GET['action']) ? $_GET['action'] : 'list';
    if ($action === 'shares') {   // какие ссылки сейчас открыты (для подсветки кнопок)
        $m = kb_share_map();
        echo json_encode(array('ok'=>true, 'entries'=>array_keys($m['e']), 'sections'=>array_keys($m['s'])), JSON_UNESCAPED_UNICODE); exit;
    }
    if ($action === 'summary') {
        echo json_encode(array('ok'=>true, 'summary'=>kb_summary()), JSON_UNESCAPED_UNICODE); exit;
    }
    $project = isset($_GET['project']) ? trim($_GET['project']) : '';
    $type    = isset($_GET['type']) ? trim($_GET['type']) : '';
    $status  = isset($_GET['status']) ? trim($_GET['status']) : 'active';
    echo json_encode(array('ok'=>true, 'entries'=>kb_list($project, $type, $status)), JSON_UNESCAPED_UNICODE);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(array('ok'=>false, 'error'=>'Ошибка сервера: ' . $e->getMessage()), JSON_UNESCAPED_UNICODE);
}
