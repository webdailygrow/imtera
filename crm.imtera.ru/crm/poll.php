<?php
// Long polling для @daily_appbot. Запускается кроном (PHP 7.4 CLI) раз в минуту.
// Причина: на Hostland входящая доставка вебхука Telegram→сервер не работает («Connection timed out»),
// а исходящие вызовы (getUpdates) работают через пинованный IP (_lib.php). Поэтому сервер сам
// забирает апдейты. Крутится ~50с (long poll по 20с), затем выходит; следующий крон продолжает.
// Лежит ВНЕ webroot (htdocs/poll.php), не доступен по HTTP.
declare(strict_types=1);

$base = __DIR__ . '/www';
require_once $base . '/_lib.php';
require_once $base . '/api/tg_handler.php';

// один экземпляр за раз
$lock = fopen(__DIR__ . '/tg_poll.lock', 'c');
if (!$lock || !flock($lock, LOCK_EX | LOCK_NB)) { exit(0); }

$offsetFile = __DIR__ . '/tg_offset.txt';
$offset   = (int)@file_get_contents($offsetFile);
$pdo      = db();
touch(__DIR__.'/tg_poll.lock');
$deadline = time() + 45; // укладываемся в минуту (cron каждую минуту), минимум простоя между запусками
$allowed  = json_encode(['message', 'callback_query', 'my_chat_member']);


while (time() < $deadline) {
    $remain = $deadline - time();
    $pollTimeout = $remain >= 15 ? 15 : max(1, $remain); // long poll, но не выходим за минуту
    $res = tg_api('getUpdates', [
        'offset'  => $offset,
        'timeout' => $pollTimeout,
        'limit'   => 50,
        'allowed_updates' => $allowed,
    ]);
    if(empty($res['ok']))break; // Never disable an existing webhook.
    $updates = $res['result'] ?? [];
    if (!$updates) continue; // long poll истёк без апдейтов
    foreach ($updates as $u) {
        $offset = (int)$u['update_id'] + 1;
        try { tg_process_update($pdo, $u); } catch (Throwable $e) {
            if($pdo->inTransaction())$pdo->rollBack();
            error_log('Telegram update failed');
        }
    }
    file_put_contents($offsetFile, (string)$offset, LOCK_EX);
}
flock($lock, LOCK_UN);

try {
    require_once __DIR__.'/reminders.php';
    processNotifications($pdo,true);
} catch (Throwable $e) {
    error_log('Notification worker failed in poller');
}
