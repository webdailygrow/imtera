<?php
/**
 * Товарная аналитика по заказам Битрикс24 (вкладка «Товары»).
 * GET /api/products.php?project=<id>&period=90 — агрегация продаж по товарам из БД.
 * GET ...&sync=1&days=90 — запустить сбор из Б24 (read-only) и затем отдать агрегат.
 */
require_once __DIR__ . '/../lib/auth.php';
require_once __DIR__ . '/../lib/projects.php';
require_once __DIR__ . '/../lib/periods.php';
require_once __DIR__ . '/../lib/b24_products.php';
require_once __DIR__ . '/../lib/feed_coverage.php';

// Расход Директа по категориям каталога за период (классификация по названию кампании).
// Кэш в системном temp на 6 часов, чтобы не дёргать Reports API на каждый показ вкладки.
function prod_direct_cat_spend($project_id, $d1, $d2) {
    $token = project_get_token($project_id, 'yandex_direct');
    if (!$token) return array('linked' => false, 'spend' => array());
    $cache = sys_get_temp_dir() . '/imtera_dirspend_' . $project_id . '_' . md5($d1 . $d2) . '.json';
    if (is_file($cache) && (time() - filemtime($cache) < 21600)) {
        $j = json_decode(file_get_contents($cache), true);
        if (is_array($j) && isset($j['spend'])) return $j;
    }
    require_once __DIR__ . '/../lib/direct.php';
    $ov = direct_overview($token, null, array(), false, $d1, $d2);
    $spend = array();
    if (isset($ov['items']) && is_array($ov['items'])) {
        foreach ($ov['items'] as $it) {
            $cat = b24p_category(isset($it['name']) ? $it['name'] : '');
            if (!isset($spend[$cat])) $spend[$cat] = 0.0;
            $spend[$cat] += isset($it['cost']) ? (float)$it['cost'] : 0.0;
        }
    }
    $data = array('linked' => true, 'spend' => $spend);
    @file_put_contents($cache, json_encode($data, JSON_UNESCAPED_UNICODE));
    return $data;
}

header('Content-Type: application/json; charset=utf-8');
$user = auth_current_user();
if (!$user) { http_response_code(401); echo json_encode(array('ok'=>false,'error'=>'auth required')); exit; }

try {
    $project_id = isset($_GET['project']) ? (int)$_GET['project'] : 0;
    $project = project_get($project_id, $user['id']);
    if (!$project) { http_response_code(404); echo json_encode(array('ok'=>false,'error'=>'not found')); exit; }

    if (!b24_webhook($project_id)) {
        echo json_encode(array('ok'=>true, 'linked'=>false), JSON_UNESCAPED_UNICODE); exit;
    }

    $period = isset($_GET['period']) ? $_GET['period'] : '30';
    $r = period_ranges($period, isset($_GET['from'])?$_GET['from']:null, isset($_GET['to'])?$_GET['to']:null);

    // Глубина сбора = длина выбранного периода (минимум 30 дней), чтобы 60/90/… подтягивались из Б24.
    $pdays = (int)floor((strtotime($r['d2']) - strtotime($r['d1'])) / 86400) + 1;
    $syncDays = max(30, min(366, $pdays));

    // Сбор из Б24: вручную (кнопка, sync=1), автоматически раз в сутки, либо если выбран период глубже собранного.
    $ls = b24p_last_sync($project_id);
    $depth = b24p_get_depth($project_id);
    $stale = empty($ls['last_sync']) || (strtotime($ls['last_sync']) < (time() - 86400));
    $deeper = $syncDays > $depth;
    $autoSynced = false;
    if (!empty($_GET['sync']) || $stale || $deeper) {
        @set_time_limit(0); @ignore_user_abort(true);
        $days = isset($_GET['days']) ? max(1, min(366, (int)$_GET['days'])) : $syncDays;
        $s = b24p_sync($project_id, $days, 6000);
        if (!empty($_GET['sync']) && isset($s['error'])) { echo json_encode(array('ok'=>false,'error'=>$s['error']), JSON_UNESCAPED_UNICODE); exit; }
        if (!isset($s['error'])) { b24p_set_depth($project_id, max($depth, $days)); if (empty($_GET['sync'])) $autoSynced = true; }
        $ls = b24p_last_sync($project_id);
    }
    // Группировка по категориям каталога + сравнение с прошлым периодом (услуги исключены).
    $agg = b24p_aggregate_cat($project_id, $r['d1'], $r['d2'], $r['p1'], $r['p2']);

    // Статус по фиду (per-товар) и расход Директа (per-категория).
    $fidx = fc_feed_index(fc_feed_url($project_id));
    $dir  = prod_direct_cat_spend($project_id, $r['d1'], $r['d2']);
    $spend = isset($dir['spend']) ? $dir['spend'] : array();
    foreach ($agg['categories'] as &$cat) {
        $cat['directSpend'] = isset($spend[$cat['name']]) ? round($spend[$cat['name']], 2) : 0;
        $cat['directLinked'] = !empty($dir['linked']);
        foreach ($cat['items'] as &$it) {
            $fm = fc_feed_match($fidx, $it['name']);
            $it['inFeed']  = $fm['in'];
            $it['feedCat'] = $fm['cat'];
            $it['feedUrl'] = $fm['url'];
        }
        unset($it);
    }
    unset($cat);

    echo json_encode(array(
        'ok'=>true, 'linked'=>true,
        'period'=>array('from'=>$r['d1'], 'to'=>$r['d2']),
        'categories'=>$agg['categories'], 'totals'=>$agg['totals'],
        'directLinked'=>!empty($dir['linked']),
        'lastSync'=>$ls['last_sync'], 'syncInfo'=>$ls['info'], 'autoSynced'=>$autoSynced,
    ), JSON_UNESCAPED_UNICODE);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(array('ok'=>false, 'error'=>'Ошибка сервера: ' . $e->getMessage()), JSON_UNESCAPED_UNICODE);
}
