<?php
/**
 * API аккуратного обхода всех страниц сайта (список страниц берётся из Метрики).
 *  GET  ?project=<id>                         → статус последнего обхода + настройки (вкл/выкл, min_pv)
 *  POST {project, action:'toggle', enabled, min_pv?}  → вкл/выкл функции и порог просмотров
 *  POST {project, action:'start'}             → построить список и запустить обход (вернёт crawl_id, total)
 *  POST {project, action:'step', crawl_id}    → обойти очередную порцию (прогресс)
 */
require_once __DIR__ . '/../lib/auth.php';
require_once __DIR__ . '/../lib/projects.php';
require_once __DIR__ . '/../lib/site_crawl.php';

header('Content-Type: application/json; charset=utf-8');
$user = auth_current_user();
if (!$user) { http_response_code(401); echo json_encode(array('ok'=>false,'error'=>'auth required')); exit; }

// Настройки обхода из meta Метрики (вкл/выкл + порог просмотров)
function crawl_settings($project_id) {
    $ints = project_integrations($project_id);
    $meta = (!empty($ints['yandex_metrika']['meta'])) ? json_decode($ints['yandex_metrika']['meta'], true) : array();
    return array(
        // Автопроверка включена по умолчанию: обход идёт, если явно не выключили (crawl_enabled === 0)
        'enabled' => !array_key_exists('crawl_enabled', $meta) ? true : !empty($meta['crawl_enabled']),
        'min_pv'  => isset($meta['crawl_min_pv']) ? (int)$meta['crawl_min_pv'] : 2,
        'linked'  => !empty($ints['yandex_metrika']['ext_id']),
        'counter' => isset($ints['yandex_metrika']['ext_id']) ? $ints['yandex_metrika']['ext_id'] : null,
    );
}

try {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $body = json_decode(file_get_contents('php://input'), true);
        $pid = isset($body['project']) ? (int)$body['project'] : 0;
        $project = project_get($pid, $user['id']);
        if (!$project) { http_response_code(404); echo json_encode(array('ok'=>false,'error'=>'not found')); exit; }
        $action = isset($body['action']) ? $body['action'] : '';

        if ($action === 'toggle') {
            $enabled = !empty($body['enabled']) ? 1 : 0;
            $patch = array('crawl_enabled' => $enabled);
            if (isset($body['min_pv'])) $patch['crawl_min_pv'] = max(1, min(1000, (int)$body['min_pv']));
            project_integration_meta_merge($pid, 'yandex_metrika', $patch);
            echo json_encode(array('ok'=>true, 'enabled'=>(bool)$enabled), JSON_UNESCAPED_UNICODE); exit;
        }

        $cfg = crawl_settings($pid);
        if (!$cfg['linked']) { echo json_encode(array('ok'=>false,'error'=>'metrika_not_linked')); exit; }

        if ($action === 'start') {
            if (!$cfg['enabled']) { echo json_encode(array('ok'=>false,'error'=>'disabled')); exit; }
            if (empty($project['domain'])) { echo json_encode(array('ok'=>false,'error'=>'no_domain')); exit; }
            $token = project_get_token($pid, 'yandex_metrika');
            if (!$token) { echo json_encode(array('ok'=>false,'error'=>'reconnect')); exit; }
            @set_time_limit(60);
            $r = crawl_start($pid, $project['domain'], $token, $cfg['counter'], $cfg['min_pv'], 1500);
            if (isset($r['error'])) { echo json_encode(array('ok'=>false,'error'=>$r['error']), JSON_UNESCAPED_UNICODE); exit; }
            echo json_encode(array('ok'=>true) + $r, JSON_UNESCAPED_UNICODE); exit;
        }

        if ($action === 'step') {
            @set_time_limit(90); // батч обхода идёт до ~55с
            $cid = isset($body['crawl_id']) ? (int)$body['crawl_id'] : 0;
            $batch = isset($body['batch']) ? max(5, min(40, (int)$body['batch'])) : 20;
            $r = crawl_step($pid, $cid, $batch);
            if (isset($r['error'])) { echo json_encode(array('ok'=>false,'error'=>$r['error']), JSON_UNESCAPED_UNICODE); exit; }
            echo json_encode(array('ok'=>true) + $r, JSON_UNESCAPED_UNICODE); exit;
        }

        http_response_code(400); echo json_encode(array('ok'=>false,'error'=>'bad request')); exit;
    }

    // GET — статус + настройки
    $pid = isset($_GET['project']) ? (int)$_GET['project'] : 0;
    $project = project_get($pid, $user['id']);
    if (!$project) { http_response_code(404); echo json_encode(array('ok'=>false,'error'=>'not found')); exit; }
    $cfg = crawl_settings($pid);
    $latest = crawl_latest($pid);
    echo json_encode(array('ok'=>true, 'enabled'=>$cfg['enabled'], 'min_pv'=>$cfg['min_pv'],
        'linked'=>$cfg['linked'], 'latest'=>$latest), JSON_UNESCAPED_UNICODE);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(array('ok'=>false, 'error'=>'Ошибка сервера: ' . $e->getMessage()), JSON_UNESCAPED_UNICODE);
}
