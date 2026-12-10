<?php
/**
 * GET /api/auth/yandex/start.php
 * Старт входа в ЛК через Яндекс (Yandex ID). Отдельный redirect_uri от подключения данных.
 */
require_once __DIR__ . '/../../../lib/db.php';
require_once __DIR__ . '/../../../lib/yandex.php';
$cfg = app_config();
$lc  = yandex_login_client();

// CSRF-метка: храним на сервере (в БД), сверим и погасим на callback.
// Кука SameSite не доживала до возврата с oauth.yandex.ru — отсюда срывы входа.
$state = yandex_login_state_issue();

$redirect = rtrim($cfg['APP_URL'], '/') . '/api/auth/yandex/callback.php';
$params = array(
    'response_type' => 'code',
    'client_id'     => $lc['id'],
    'redirect_uri'  => $redirect,
    'state'         => $state,
    'force_confirm' => 'yes',
);
header('Location: https://oauth.yandex.ru/authorize?' . http_build_query($params));
