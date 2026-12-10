<?php
/**
 * Гео-аналитика по заказам Битрикс24 (подвкладка «Гео» в разделе «Товары»).
 * GET /api/geo.php?project=<id>&period=30 — продажи по регионам контрагентов.
 * GET ...&sync=1 — ручной сбор из Б24 (read-only).
 */
require_once __DIR__ . '/../lib/auth.php';
require_once __DIR__ . '/../lib/projects.php';
require_once __DIR__ . '/../lib/periods.php';
require_once __DIR__ . '/../lib/b24_geo.php';

header('Content-Type: application/json; charset=utf-8');
$user = auth_current_user();
if (!$user) { http_response_code(401); echo json_encode(array('ok'=>false,'error'=>'auth required')); exit; }

try {
    $project_id = isset($_GET['project']) ? (int)$_GET['project'] : 0;
    $project = project_get($project_id, $user['id']);
    if (!$project) { http_response_code(404); echo json_encode(array('ok'=>false,'error'=>'not found')); exit; }

    if (!b24_webhook($project_id)) { echo json_encode(array('ok'=>true, 'linked'=>false), JSON_UNESCAPED_UNICODE); exit; }

    $period = isset($_GET['period']) ? $_GET['period'] : '30';
    $r = period_ranges($period, isset($_GET['from'])?$_GET['from']:null, isset($_GET['to'])?$_GET['to']:null);
    $pdays = (int)floor((strtotime($r['d2']) - strtotime($r['d1'])) / 86400) + 1;
    $syncDays = max(30, min(366, $pdays));

    $ls = b24g_last_sync($project_id);
    $depth = b24g_get_depth($project_id);
    $stale = empty($ls['last_sync']) || (strtotime($ls['last_sync']) < (time() - 86400));
    $autoSynced = false;
    if (!empty($_GET['sync']) || $stale || $syncDays > $depth) {
        @set_time_limit(0); @ignore_user_abort(true);
        // Ручное обновление — перечитываем регионы с нуля (чистим кэш контрагентов).
        if (!empty($_GET['sync'])) b24g_clear_entity_cache($project_id);
        $days = isset($_GET['days']) ? max(1, min(366, (int)$_GET['days'])) : $syncDays;
        $s = b24g_sync($project_id, $days, 6000);
        if (!empty($_GET['sync']) && isset($s['error'])) { echo json_encode(array('ok'=>false,'error'=>$s['error']), JSON_UNESCAPED_UNICODE); exit; }
        if (!isset($s['error'])) { b24g_set_depth($project_id, max($depth, $days)); if (empty($_GET['sync'])) $autoSynced = true; }
        $ls = b24g_last_sync($project_id);
    }

    $agg = b24g_aggregate($project_id, $r['d1'], $r['d2']);
    echo json_encode(array(
        'ok'=>true, 'linked'=>true,
        'period'=>array('from'=>$r['d1'], 'to'=>$r['d2']),
        'rows'=>$agg['rows'], 'totals'=>$agg['totals'],
        'lastSync'=>$ls['last_sync'], 'syncInfo'=>$ls['info'], 'autoSynced'=>$autoSynced,
    ), JSON_UNESCAPED_UNICODE);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(array('ok'=>false, 'error'=>'Ошибка сервера: ' . $e->getMessage()), JSON_UNESCAPED_UNICODE);
}
