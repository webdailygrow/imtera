<?php
/**
 * Разбивка трафика по источникам (вкладка «Статистика»).
 * GET /api/traffic.php?project=<id>&period=30 (или &from=&to=)
 * Отдаёт дерево: тип источника → подысточник, с визитами и заявками (по целям проекта).
 */
require_once __DIR__ . '/../lib/auth.php';
require_once __DIR__ . '/../lib/projects.php';
require_once __DIR__ . '/../lib/yandex.php';
require_once __DIR__ . '/../lib/periods.php';

header('Content-Type: application/json; charset=utf-8');
$user = auth_current_user();
if (!$user) { http_response_code(401); echo json_encode(array('ok'=>false,'error'=>'auth required')); exit; }

try {
    $project_id = isset($_GET['project']) ? (int)$_GET['project'] : 0;
    $project = project_get($project_id, $user['id']);
    if (!$project) { http_response_code(404); echo json_encode(array('ok'=>false,'error'=>'not found')); exit; }

    $ints = project_integrations($project_id);
    if (empty($ints['yandex_metrika']['ext_id'])) {
        echo json_encode(array('ok'=>true, 'linked'=>false), JSON_UNESCAPED_UNICODE); exit;
    }
    $token = project_get_token($project_id, 'yandex_metrika');
    if (!$token) { echo json_encode(array('ok'=>true, 'linked'=>true, 'error'=>'reconnect'), JSON_UNESCAPED_UNICODE); exit; }
    $counter = $ints['yandex_metrika']['ext_id'];

    $period = isset($_GET['period']) ? $_GET['period'] : '30';
    $r = period_ranges($period, isset($_GET['from'])?$_GET['from']:null, isset($_GET['to'])?$_GET['to']:null);
    // Фильтр по домену (как в аналитике) — чтобы визиты/заявки совпадали с виджетом KPI
    $domainParam = isset($_GET['domain']) ? $_GET['domain'] : 'all';
    $domain = ($domainParam === 'all' || $domainParam === '') ? array() : array_filter(array_map('trim', explode(',', $domainParam)));

    // Цели проекта («Заявки») — из meta
    $mmeta = !empty($ints['yandex_metrika']['meta']) ? json_decode($ints['yandex_metrika']['meta'], true) : array();
    $goals = (!empty($mmeta['goals']) && is_array($mmeta['goals'])) ? array_map('intval', $mmeta['goals']) : array();

    $t = yandex_metrika_traffic($token, $counter, $r['d1'], $r['d2'], $goals, $domain);
    if (isset($t['error'])) {
        $err = $t['error'];
        if (strpos($err,'http_401')!==false || strpos($err,'http_403')!==false) { echo json_encode(array('ok'=>true,'linked'=>true,'error'=>'reconnect'), JSON_UNESCAPED_UNICODE); exit; }
        echo json_encode(array('ok'=>false, 'error'=>$err), JSON_UNESCAPED_UNICODE); exit;
    }
    // Прошлый период — для дельты по каналам (сравнение, а не доля): визиты, заявки, доход
    $tp = yandex_metrika_traffic($token, $counter, $r['p1'], $r['p2'], $goals, $domain);
    $prevMap = array(); $prevConvMap = array(); $prevRevMap = array(); $prevBrMap = array();
    $prevTotal = 0; $prevTotalConv = 0; $prevTotalRev = 0.0;
    if (!isset($tp['error'])) {
        foreach ($tp['groups'] as $pg) {
            $prevMap[$pg['name']]     = $pg['visits'];
            $prevConvMap[$pg['name']] = isset($pg['conv']) ? (int)$pg['conv'] : 0;
            $prevRevMap[$pg['name']]  = isset($pg['revenue']) ? (float)$pg['revenue'] : 0.0;
            $prevBrMap[$pg['name']]   = isset($pg['bounce']) ? $pg['bounce'] : null;
            $prevTotal     += $pg['visits'];
            $prevTotalConv += isset($pg['conv']) ? (int)$pg['conv'] : 0;
            $prevTotalRev  += isset($pg['revenue']) ? (float)$pg['revenue'] : 0.0;
        }
    }
    foreach ($t['groups'] as $i => $g) {
        $t['groups'][$i]['prev']      = isset($prevMap[$g['name']]) ? $prevMap[$g['name']] : 0;
        $t['groups'][$i]['prevConv']  = isset($prevConvMap[$g['name']]) ? $prevConvMap[$g['name']] : 0;
        $t['groups'][$i]['prevRev']   = isset($prevRevMap[$g['name']]) ? $prevRevMap[$g['name']] : 0.0;
        $t['groups'][$i]['prevBounce']= isset($prevBrMap[$g['name']]) ? $prevBrMap[$g['name']] : null;
    }
    $t['prevTotal']        = $prevTotal;
    $t['prevTotalConv']    = $prevTotalConv;
    $t['prevTotalRevenue'] = $prevTotalRev;
    $t['prevTotalBounce']  = (!isset($tp['error']) && isset($tp['totalBounce'])) ? $tp['totalBounce'] : null;
    // Динамика визитов по каналам за период с группировкой
    $grp = isset($_GET['grp']) ? $_GET['grp'] : 'day';
    $ds = yandex_metrika_daily_sources($token, $counter, $r['d1'], $r['d2'], $grp, $domain);
    $daily = isset($ds['error']) ? array('dates'=>array(), 'total'=>array(), 'sources'=>new stdClass()) : $ds;
    echo json_encode(array('ok'=>true, 'linked'=>true, 'period'=>$r, 'traffic'=>$t, 'daily'=>$daily), JSON_UNESCAPED_UNICODE);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(array('ok'=>false, 'error'=>'Ошибка сервера: ' . $e->getMessage()), JSON_UNESCAPED_UNICODE);
}
