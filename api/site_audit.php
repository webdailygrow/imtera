<?php
/**
 * POST /api/site_audit.php  { "url": "https://site.ru", "maxPages": 30 }
 * Аудит всего сайта по обходу (без Метрики и Вебмастера).
 * Учитывает лимиты тарифа (как обычный аудит) и сохраняет результат в site_audits.
 */
require_once __DIR__ . '/../lib/auth.php';
require_once __DIR__ . '/../lib/limits.php';
require_once __DIR__ . '/../lib/projects.php';
require_once __DIR__ . '/../lib/site_audit.php';

$cfg = app_config();
header('Access-Control-Allow-Origin: ' . $cfg['APP_URL']);
header('Access-Control-Allow-Credentials: true');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(204); exit; }
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); echo json_encode(array('ok'=>false,'error'=>'POST only')); exit; }

$body = json_decode(file_get_contents('php://input'), true);
if (empty($body['url'])) { http_response_code(400); echo json_encode(array('ok'=>false,'error'=>'url required')); exit; }

$user = auth_current_user();

// Лимит тарифа (обход считаем как один аудит)
$gate = can_run_audit($user);
if (!$gate['ok']) {
    http_response_code(429);
    echo json_encode(array('ok'=>false, 'error'=>$gate['error'], 'limit'=>true, 'plan'=>$gate['plan']), JSON_UNESCAPED_UNICODE);
    exit;
}

// Обход затратный по времени - поднимаем лимит выполнения
@set_time_limit(180);
@ini_set('max_execution_time', '180');

try {
    $max = isset($body['maxPages']) ? (int)$body['maxPages'] : 30;
    $res = site_audit_run($body['url'], $cfg, $max);
    if (!empty($res['ok'])) {
        $res['auditId'] = site_audit_save($user, $res);
        // Группируем по проекту-домену, как обычный аудит
        if ($user && !empty($res['domain'])) {
            project_upsert($user['id'], $res['domain']);
        }
        $res['plan'] = $gate['plan'];
    }
    echo json_encode($res, JSON_UNESCAPED_UNICODE);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(array('ok'=>false,'error'=>'Ошибка сервера: ' . $e->getMessage()), JSON_UNESCAPED_UNICODE);
}
