<?php
/**
 * GET /api/auth/telegram.php?id=...&hash=...&auth_date=...
 * Callback Telegram Login Widget. Проверяет подпись, создаёт сессию, ведёт в ЛК.
 * В виджете указывается data-auth-url на этот файл.
 */
require_once __DIR__ . '/../../lib/auth.php';
$cfg = app_config();

$data = $_GET;
$ok = auth_verify_telegram($data);

if ($ok) {
    header('Location: ' . $cfg['APP_URL'] . '/app/');
} else {
    header('Location: ' . $cfg['APP_URL'] . '/?login=telegram_failed');
}
exit;
