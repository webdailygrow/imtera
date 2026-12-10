<?php
// Входящий вебхук Telegram для @daily_appbot. Логика — в tg_handler.php (общая с поллером poll.php).
// На Hostland входящая доставка Telegram→сервер нестабильна, поэтому основной способ — long polling (poll.php).
// Этот эндпоинт оставлен рабочим на случай фронта (Cloudflare), до которого Telegram дотянется.
// Защита: секрет в заголовке X-Telegram-Bot-Api-Secret-Token (config tg_webhook_secret).
declare(strict_types=1);
require dirname(__DIR__) . '/_lib.php';
require __DIR__ . '/tg_handler.php';

$secret = cfg()['tg_webhook_secret'] ?? '';
$hdr = $_SERVER['HTTP_X_TELEGRAM_BOT_API_SECRET_TOKEN'] ?? '';
if ($secret === '' || !hash_equals($secret, $hdr)) { http_response_code(403); echo 'forbidden'; exit; }

$u = body_json();
try { tg_process_update(db(), $u); } catch (Throwable $e) { /* не роняем доставку */ }
json_out(['ok' => true]);
