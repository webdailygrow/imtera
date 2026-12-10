<?php
/**
 * Покрытие товарного фида Директа продажами Б24 (блок во вкладке «Товары»).
 * GET /api/feed_coverage.php?project=<id>&period=90
 */
require_once __DIR__ . '/../lib/auth.php';
require_once __DIR__ . '/../lib/projects.php';
require_once __DIR__ . '/../lib/periods.php';
require_once __DIR__ . '/../lib/feed_coverage.php';

header('Content-Type: application/json; charset=utf-8');
$user = auth_current_user();
if (!$user) { http_response_code(401); echo json_encode(array('ok'=>false,'error'=>'auth required')); exit; }

try {
    $project_id = isset($_GET['project']) ? (int)$_GET['project'] : 0;
    $project = project_get($project_id, $user['id']);
    if (!$project) { http_response_code(404); echo json_encode(array('ok'=>false,'error'=>'not found')); exit; }

    $period = isset($_GET['period']) ? $_GET['period'] : '90';
    $r = period_ranges($period, isset($_GET['from'])?$_GET['from']:null, isset($_GET['to'])?$_GET['to']:null);
    echo json_encode(fc_coverage($project_id, $r['d1'], $r['d2']), JSON_UNESCAPED_UNICODE);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(array('ok'=>false, 'error'=>'Ошибка сервера: ' . $e->getMessage()), JSON_UNESCAPED_UNICODE);
}
