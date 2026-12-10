<?php
// Long polling для @daily_appbot. Запускается кроном (PHP 7.4 CLI) раз в минуту.
// Причина: на Hostland входящая доставка вебхука Telegram→сервер не работает («Connection timed out»),
// а исходящие вызовы (getUpdates) работают через пинованный IP (_lib.php). Поэтому сервер сам
// забирает апдейты. Крутится ~50с (long poll по 20с), затем выходит; следующий крон продолжает.
// Лежит ВНЕ webroot (htdocs/poll.php), не доступен по HTTP.
declare(strict_types=1);

$base = __DIR__ . '/www';
require $base . '/_lib.php';
require $base . '/api/tg_handler.php';

// один экземпляр за раз
$lock = fopen(__DIR__ . '/tg_poll.lock', 'c');
if (!$lock || !flock($lock, LOCK_EX | LOCK_NB)) { exit(0); }

$offsetFile = __DIR__ . '/tg_offset.txt';
$offset   = (int)@file_get_contents($offsetFile);
$pdo      = db();
$deadline = time() + 45; // укладываемся в минуту (cron каждую минуту), минимум простоя между запусками
$allowed  = json_encode(['message', 'callback_query']);
$triedDelete = false;

while (time() < $deadline) {
    $remain = $deadline - time();
    $pollTimeout = $remain >= 15 ? 15 : max(1, $remain); // long poll, но не выходим за минуту
    $res = tg_api('getUpdates', [
        'offset'  => $offset,
        'timeout' => $pollTimeout,
        'limit'   => 50,
        'allowed_updates' => $allowed,
    ]);
    if (empty($res['ok'])) {
        $desc = (string)($res['description'] ?? '');
        // getUpdates недоступен, пока активен вебхук — снимаем его один раз (мы на long polling)
        if (!$triedDelete && stripos($desc, 'webhook is active') !== false) {
            tg_api('deleteWebhook', ['drop_pending_updates' => 'false']);
            $triedDelete = true;
            continue;
        }
        break; // сетевой сбой/таймаут — выходим, следующий крон повторит
    }
    $updates = $res['result'] ?? [];
    if (!$updates) continue; // long poll истёк без апдейтов
    foreach ($updates as $u) {
        $offset = (int)$u['update_id'] + 1;
        try { tg_process_update($pdo, $u); } catch (Throwable $e) { /* битый апдейт — пропускаем */ }
    }
    file_put_contents($offsetFile, (string)$offset, LOCK_EX);
}
flock($lock, LOCK_UN);
