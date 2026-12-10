<?php
/**
 * GET /api/yandex/connect.php?project=<id>&provider=yandex_metrika|yandex_webmaster
 * Начинает OAuth Яндекса: проверяет владельца проекта и редиректит на страницу согласия.
 */
require_once __DIR__ . '/../../lib/auth.php';
require_once __DIR__ . '/../../lib/projects.php';
require_once __DIR__ . '/../../lib/yandex.php';

$user = auth_current_user();
if (!$user) { header('Location: /app/?login=required'); exit; }

$project_id = isset($_GET['project']) ? (int)$_GET['project'] : 0;
$provider   = isset($_GET['provider']) ? $_GET['provider'] : '';
if (!in_array($provider, array('yandex_metrika', 'yandex_webmaster', 'yandex_direct'), true)) {
    http_response_code(400); echo 'bad provider'; exit;
}
$project = project_get($project_id, $user['id']);
if (!$project) { http_response_code(404); echo 'project not found'; exit; }

// state кодирует проект и провайдер; на callback дополнительно проверим владельца по сессии.
$state = base64_encode(json_encode(array('p' => $project_id, 'pr' => $provider)));
header('Location: ' . yandex_auth_url($state));
