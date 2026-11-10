<?php
/**
 * Диагностический хелпер (под защитой INSTALL_TOKEN): визиты по страницам сайта из Метрики.
 * GET /api/pagestats.php?token=<INSTALL_TOKEN>&domain=dailygrow.ru&days=90
 * Возвращает [{url, visits}] за период. Токен Метрики остаётся на сервере.
 * Нужен для разовой чистки (напр. архивных страниц с малым трафиком).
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
$days   = isset($_GET['days']) ? max(1, min(400, (int)$_GET['days'])) : 90;
if ($domain === '') { echo json_encode(array('ok'=>false,'error'=>'no domain')); exit; }

// Проект по домену (без привязки к пользователю — доступ ограничен токеном)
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

$d2 = date('Y-m-d');
$d1 = date('Y-m-d', strtotime('-' . ($days - 1) . ' day'));

// Все страницы с визитами за период (topPages с большим лимитом). Страниц без визитов в ответе нет → 0.
$r = yandex_metrika_top_pages($token, $counter, $d1, $d2, null, 5000);
if (isset($r['error'])) { echo json_encode(array('ok'=>false,'error'=>$r['error'])); exit; }

// Сворачиваем по пути URI (без протокола/домена/query), суммируем визиты
$byPath = array();
foreach ($r['pages'] as $p) {
    $u = $p['url'];
    $path = parse_url($u, PHP_URL_PATH);
    if ($path === null || $path === false || $path === '') $path = '/';
    $path = rtrim($path, '/');
    if ($path === '') $path = '/';
    if (!isset($byPath[$path])) $byPath[$path] = 0;
    $byPath[$path] += (int)$p['visits'];
}
$out = array();
foreach ($byPath as $path => $v) $out[] = array('path'=>$path, 'visits'=>$v);
usort($out, function($a,$b){ return $b['visits'] - $a['visits']; });

echo json_encode(array('ok'=>true, 'project'=>$pid, 'counter'=>$counter, 'from'=>$d1, 'to'=>$d2, 'pages'=>$out), JSON_UNESCAPED_UNICODE);
