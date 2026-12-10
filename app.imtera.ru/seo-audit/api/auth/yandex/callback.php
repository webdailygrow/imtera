<?php
/**
 * GET /api/auth/yandex/callback.php?code=...&state=...
 * Возврат после согласия Яндекса: получаем профиль и входим в ЛК (создаём аккаунт при открытой регистрации).
 */
require_once __DIR__ . '/../../../lib/auth.php';
require_once __DIR__ . '/../../../lib/yandex.php';
$cfg = app_config();

// Диагностика входа через Яндекс. Пишем причину отказа в лог рядом с приложением.
function ya_fail($reason, $extra = '') {
    @error_log('[yandex-login] ' . $reason . ($extra ? ' | ' . $extra : ''), 3, dirname(__DIR__, 4) . '/yandex_login.log');
    header('Location: /app/?login=yandex_failed&why=' . urlencode($reason));
    exit;
}

// Ловим любое исключение/фатал и пишем его в лог (иначе отдаётся голый 500 без причины).
set_exception_handler(function ($e) {
    @error_log('[yandex-login] EXC ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine(), 3, dirname(__DIR__, 4) . '/yandex_login.log');
    header('Location: /app/?login=yandex_failed&why=exception');
    exit;
});
register_shutdown_function(function () {
    $e = error_get_last();
    if ($e && in_array($e['type'], array(E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR), true)) {
        @error_log('[yandex-login] FATAL ' . $e['message'] . ' @ ' . $e['file'] . ':' . $e['line'], 3, dirname(__DIR__, 4) . '/yandex_login.log');
    }
});

if (isset($_GET['error'])) { ya_fail('provider_error', (string)$_GET['error']); }

$code  = isset($_GET['code']) ? $_GET['code'] : '';
$state = isset($_GET['state']) ? $_GET['state'] : '';

if (!$code)  ya_fail('no_code');
if (!$state) ya_fail('no_state');
// Сверяем и гасим серверную метку (одноразовая, с TTL). Куку больше не используем.
if (!yandex_login_state_consume($state)) ya_fail('state_invalid');

$redirect = rtrim($cfg['APP_URL'], '/') . '/api/auth/yandex/callback.php';
$lc  = yandex_login_client();
$tok = yandex_oauth_token($code, $redirect, $lc['id'], $lc['secret']);
if (empty($tok['access_token'])) {
    ya_fail('token_exchange', isset($tok['error']) ? $tok['error'] . ':' . (isset($tok['error_description']) ? $tok['error_description'] : '') : json_encode($tok));
}

$info = yandex_login_info($tok['access_token']);
$yid  = isset($info['id']) ? (string)$info['id'] : '';
if ($yid === '') ya_fail('no_profile', json_encode($info));

$email = isset($info['default_email']) ? strtolower(trim($info['default_email'])) : null;
if (!$email && !empty($info['emails'][0])) $email = strtolower(trim($info['emails'][0]));
$name  = '';
if (!empty($info['real_name']))        $name = $info['real_name'];
elseif (!empty($info['display_name'])) $name = $info['display_name'];
elseif (!empty($info['login']))        $name = $info['login'];

$meta = array(
    'login' => isset($info['login']) ? $info['login'] : null,
    'email' => $email,
);
$user_id = auth_find_or_create('yandex', $yid, $meta, $email, $name ?: null);
if (!$user_id) { header('Location: /app/?login=closed'); exit; }
@error_log('[yandex-login] OK uid=' . $user_id . ' email=' . $email, 3, dirname(__DIR__, 4) . '/yandex_login.log');

auth_start_session($user_id);
header('Location: /app/');
