<?php
/**
 * GET /api/yandex/callback.php?code=...&state=...
 * Возврат после согласия Яндекса: меняем код на токены и сохраняем интеграцию проекта.
 * Затем ведём пользователя обратно в ЛК к выбору счётчика/хоста.
 */
require_once __DIR__ . '/../../lib/auth.php';
require_once __DIR__ . '/../../lib/projects.php';
require_once __DIR__ . '/../../lib/yandex.php';

$user = auth_current_user();
if (!$user) { header('Location: /app/?login=required'); exit; }

// Отказ пользователя в согласии
if (isset($_GET['error'])) { header('Location: /app/?yandex=denied'); exit; }

$code  = isset($_GET['code']) ? $_GET['code'] : '';
$state = isset($_GET['state']) ? json_decode(base64_decode($_GET['state']), true) : null;
if (!$code || !is_array($state) || empty($state['p']) || empty($state['pr'])) {
    header('Location: /app/?yandex=badstate'); exit;
}
$project_id = (int)$state['p'];
$provider   = $state['pr'];

// Проверяем, что проект принадлежит текущему пользователю
$project = project_get($project_id, $user['id']);
if (!$project) { header('Location: /app/?yandex=noproject'); exit; }

// Меняем код на токены
$tok = yandex_exchange_code($code);
if (empty($tok['access_token'])) { header('Location: /app/?yandex=tokenfail'); exit; }

$expires = null;
if (!empty($tok['expires_in'])) {
    $expires = date('Y-m-d H:i:s', time() + (int)$tok['expires_in']);
}
project_integration_set($project_id, $provider, array(
    'access_token'  => $tok['access_token'],
    'refresh_token' => isset($tok['refresh_token']) ? $tok['refresh_token'] : null,
    'token_expires' => $expires,
));

// Ведём в ЛК к шагу выбора счётчика/хоста
$conn = $provider === 'yandex_metrika' ? 'metrika' : ($provider === 'yandex_direct' ? 'direct' : 'webmaster');
header('Location: /app/?project=' . $project_id . '&connected=' . $conn);
