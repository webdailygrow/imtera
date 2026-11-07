<?php
/**
 * POST /api/fix.php  { "pageUrl", "itemId", "itemTitle", "itemDesc", "itemVal" }
 * AI-генерация исправления (замена Cloudflare Worker /fix).
 * Доступно только на тарифах с ai_fix (Pro/Agency).
 */
require_once __DIR__ . '/../lib/auth.php';
require_once __DIR__ . '/../lib/limits.php';
require_once __DIR__ . '/seo_engine.php';

$cfg = app_config();
header('Access-Control-Allow-Origin: ' . $cfg['APP_URL']);
header('Access-Control-Allow-Credentials: true');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(204); exit; }
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); echo json_encode(array('ok'=>false,'error'=>'POST only')); exit; }

$body = json_decode(file_get_contents('php://input'), true);
if (empty($body['pageUrl'])) { http_response_code(400); echo json_encode(array('ok'=>false,'error'=>'pageUrl required')); exit; }
if (empty($cfg['DEEPSEEK_API_KEY'])) { http_response_code(500); echo json_encode(array('ok'=>false,'error'=>'DEEPSEEK_API_KEY not set')); exit; }

$user = auth_current_user();
if (!plan_allows_ai_fix($user)) {
    http_response_code(403);
    echo json_encode(array('ok'=>false, 'error'=>'AI-исправления доступны на тарифе Pro и выше', 'upgrade'=>true), JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    echo json_encode(engine_fix($body, $cfg), JSON_UNESCAPED_UNICODE);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(array('ok'=>false,'error'=>$e->getMessage()), JSON_UNESCAPED_UNICODE);
}
