<?php
/**
 * GET /api/auth/verify.php?token=...
 * Переход по ссылке из письма: проверяет токен, создаёт сессию, ведёт в ЛК.
 */
require_once __DIR__ . '/../../lib/auth.php';
$cfg = app_config();

$token = isset($_GET['token']) ? $_GET['token'] : '';
$ok = auth_verify_magic_token($token);

if ($ok) {
    header('Location: ' . $cfg['APP_URL'] . '/app/');
} else {
    header('Location: ' . $cfg['APP_URL'] . '/?login=expired');
}
exit;
