<?php
/**
 * GET /api/yandex/options.php?project=<id>&provider=yandex_metrika|yandex_webmaster
 * Возвращает список счётчиков Метрики или сайтов Вебмастера для привязки к проекту.
 */
require_once __DIR__ . '/../../lib/auth.php';
require_once __DIR__ . '/../../lib/projects.php';
require_once __DIR__ . '/../../lib/yandex.php';

header('Content-Type: application/json; charset=utf-8');
$user = auth_current_user();
if (!$user) { http_response_code(401); echo json_encode(array('ok'=>false,'error'=>'auth required')); exit; }

$project_id = isset($_GET['project']) ? (int)$_GET['project'] : 0;
$provider   = isset($_GET['provider']) ? $_GET['provider'] : '';
$project = project_get($project_id, $user['id']);
if (!$project) { http_response_code(404); echo json_encode(array('ok'=>false,'error'=>'not found')); exit; }

$token = project_get_token($project_id, $provider);
if (!$token) { echo json_encode(array('ok'=>false,'error'=>'not connected')); exit; }

// Любой сбой отдаём как JSON (иначе фронт получит HTML-500 и зависнет на «Загружаю…»)
try {
    if ($provider === 'yandex_metrika') {
        $r = yandex_metrika_counters($token);
        if (isset($r['error'])) { echo json_encode(array('ok'=>false,'error'=>$r['error'])); exit; }
        echo json_encode(array('ok'=>true, 'options'=>$r['counters'], 'suggest'=>$project['domain']), JSON_UNESCAPED_UNICODE);
        exit;
    }
    if ($provider === 'yandex_webmaster') {
        $r = yandex_webmaster_hosts($token);
        if (isset($r['error'])) { echo json_encode(array('ok'=>false,'error'=>$r['error'])); exit; }
        // Сохраняем user_id в meta — понадобится для сводки
        project_integration_set($project_id, 'yandex_webmaster', array('meta'=>json_encode(array('user_id'=>$r['user_id']))));
        $opts = array();
        foreach ($r['hosts'] as $h) $opts[] = array('id'=>$h['host_id'], 'name'=>$h['url'], 'site'=>$h['verified']?'подтверждён':'не подтверждён');
        echo json_encode(array('ok'=>true, 'options'=>$opts, 'suggest'=>$project['domain']), JSON_UNESCAPED_UNICODE);
        exit;
    }
    http_response_code(400); echo json_encode(array('ok'=>false,'error'=>'bad provider'));
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(array('ok'=>false, 'error'=>'server: ' . $e->getMessage()), JSON_UNESCAPED_UNICODE);
}
