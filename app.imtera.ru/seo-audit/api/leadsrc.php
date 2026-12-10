<?php
/**
 * Диагностический срез (под защитой INSTALL_TOKEN): откуда приходят заявки (цели).
 * GET /api/leadsrc.php?token=<INSTALL_TOKEN>&domain=dailygrow.ru&days=365
 * Разбивает достижения выбранных целей по СТАРТОВОМУ домену визита (ym:s:startDomain),
 * без фильтра по домену. Показывает, сколько регистраций пришло с каждого домена счётчика.
 * Токен Метрики остаётся на сервере.
 */
require_once __DIR__ . '/../lib/db.php';
require_once __DIR__ . '/../lib/projects.php';
require_once __DIR__ . '/../lib/yandex.php';

header('Content-Type: application/json; charset=utf-8');
$cfg = app_config();
$tok = isset($_GET['token']) ? $_GET['token'] : '';
if (empty($cfg['INSTALL_TOKEN']) || !hash_equals((string)$cfg['INSTALL_TOKEN'], (string)$tok)) {
    http_response_code(403); echo json_encode(array('ok'=>false,'error'=>'forbidden')); exit;
}

$domain = isset($_GET['domain']) ? trim($_GET['domain']) : '';
$days   = isset($_GET['days']) ? max(1, min(400, (int)$_GET['days'])) : 365;
if ($domain === '') { echo json_encode(array('ok'=>false,'error'=>'no domain')); exit; }

// Проект по домену (доступ ограничен токеном)
$st = db()->prepare('SELECT id FROM projects WHERE domain = ? ORDER BY id LIMIT 1');
$st->execute(array($domain));
$row = $st->fetch();
if (!$row) { echo json_encode(array('ok'=>false,'error'=>'project not found for domain')); exit; }
$pid = (int)$row['id'];

$ints = project_integrations($pid);
if (empty($ints['yandex_metrika']['ext_id'])) { echo json_encode(array('ok'=>false,'error'=>'metrika not linked')); exit; }
$counter = $ints['yandex_metrika']['ext_id'];
$token = project_get_token($pid, 'yandex_metrika');
if (!$token) { echo json_encode(array('ok'=>false,'error'=>'metrika token invalid (reconnect)')); exit; }

// Выбранные цели («заявки») из meta проекта
$mmeta = !empty($ints['yandex_metrika']['meta']) ? json_decode($ints['yandex_metrika']['meta'], true) : array();
$goalsSel = (!empty($mmeta['goals']) && is_array($mmeta['goals'])) ? array_map('intval', $mmeta['goals']) : array();
$goalMetrics = metrika_goal_metrics($goalsSel);
if (!$goalMetrics) { echo json_encode(array('ok'=>false,'error'=>'no goals selected for project')); exit; }

$d2 = date('Y-m-d');
$d1 = date('Y-m-d', strtotime('-' . ($days - 1) . ' day'));

// ── Режим «по источникам» для конкретного стартового хоста ──
// GET ...&by=source&host=app.daily-grow.com → откуда приходят визиты, стартовавшие на этом хосте
if (isset($_GET['by']) && $_GET['by'] === 'source') {
    $host = isset($_GET['host']) ? trim($_GET['host']) : '';
    if ($host === '') { echo json_encode(array('ok'=>false,'error'=>'no host')); exit; }
    $sp = array(
        'ids'        => $counter,
        'metrics'    => implode(',', array_merge(array('ym:s:visits'), $goalMetrics)),
        'dimensions' => 'ym:s:lastsignTrafficSource,ym:s:lastsignSourceEngine',
        'filters'    => "ym:s:startURL=@'" . $host . "'",
        'sort'       => '-ym:s:visits',
        'date1'      => $d1, 'date2' => $d2, 'limit' => 1000, 'accuracy' => 'full',
    );
    $su = 'https://api-metrika.yandex.net/stat/v1/data?' . http_build_query($sp);
    $sr = yandex_api_get($su, $token);
    if (isset($sr['error']) && $sr['error'] === 'http_400') { usleep(500000); $sr = yandex_api_get($su, $token); }
    if (isset($sr['error'])) { echo json_encode(array('ok'=>false,'error'=>$sr['error'],'body'=>isset($sr['body'])?$sr['body']:null)); exit; }
    $ng = count($goalMetrics); $rows = array(); $tv = 0; $tc = 0;
    foreach (isset($sr['data']) ? $sr['data'] : array() as $d) {
        $src = isset($d['dimensions'][0]['name']) ? $d['dimensions'][0]['name'] : '(не указан)';
        $eng = isset($d['dimensions'][1]['name']) ? $d['dimensions'][1]['name'] : '';
        $mx = isset($d['metrics']) ? $d['metrics'] : array();
        $visits = isset($mx[0]) ? (int)round($mx[0]) : 0;
        $conv = 0; for ($i = 1; $i < 1 + $ng; $i++) if (isset($mx[$i])) $conv += (int)round($mx[$i]);
        $rows[] = array('source'=>$src, 'engine'=>$eng, 'visits'=>$visits, 'conversions'=>$conv);
        $tv += $visits; $tc += $conv;
    }
    echo json_encode(array('ok'=>true,'host'=>$host,'from'=>$d1,'to'=>$d2,
        'total_visits'=>$tv,'total_conversions'=>$tc,'by_source'=>$rows), JSON_UNESCAPED_UNICODE); exit;
}

// Разбивка по стартовому домену визита: визиты + достижения целей, БЕЗ фильтра по домену
$params = array(
    'ids'        => $counter,
    'metrics'    => implode(',', array_merge(array('ym:s:visits'), $goalMetrics)),
    'dimensions' => 'ym:s:startURL', // startURL даёт полный входной адрес, домен достанем сами
    'sort'       => '-ym:s:visits',
    'date1'      => $d1,
    'date2'      => $d2,
    'limit'      => 5000,
    'accuracy'   => 'full',
);
$url = 'https://api-metrika.yandex.net/stat/v1/data?' . http_build_query($params);
$r = yandex_api_get($url, $token);
// Метрика изредка отдаёт разовый 400 - одна повторная попытка
if (isset($r['error']) && $r['error'] === 'http_400') { usleep(500000); $r = yandex_api_get($url, $token); }
if (isset($r['error'])) { echo json_encode(array('ok'=>false,'error'=>$r['error'])); exit; }

// Суммируем по домену входного URL
$ng = count($goalMetrics);
$byDomain = array(); $totalConv = 0; $totalVisits = 0;
foreach (isset($r['data']) ? $r['data'] : array() as $d) {
    $u = isset($d['dimensions'][0]['name']) ? $d['dimensions'][0]['name'] : '';
    $host = parse_url($u, PHP_URL_HOST);
    if (!$host) $host = '(не определён)'; else $host = preg_replace('/^www\./', '', strtolower($host));
    $mx = isset($d['metrics']) ? $d['metrics'] : array();
    $visits = isset($mx[0]) ? (int)round($mx[0]) : 0;
    $conv = 0; for ($i = 1; $i < 1 + $ng; $i++) if (isset($mx[$i])) $conv += (int)round($mx[$i]);
    if (!isset($byDomain[$host])) $byDomain[$host] = array('domain'=>$host, 'visits'=>0, 'conversions'=>0);
    $byDomain[$host]['visits'] += $visits;
    $byDomain[$host]['conversions'] += $conv;
    $totalVisits += $visits; $totalConv += $conv;
}
$out = array_values($byDomain);
usort($out, function($a,$b){ return $b['conversions'] - $a['conversions']; });

echo json_encode(array(
    'ok'=>true, 'project'=>$pid, 'counter'=>$counter, 'goals'=>$goalsSel,
    'from'=>$d1, 'to'=>$d2,
    'total_visits'=>$totalVisits, 'total_conversions'=>$totalConv,
    'by_domain'=>$out,
), JSON_UNESCAPED_UNICODE);
