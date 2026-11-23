<?php
// Входящий вебхук Telegram для @daily_appbot (один бот на несколько проектов).
// Маршрутизация по проекту: deep-link «/start <slug>» привязывает юзера к проекту (bot_users.active_project_id),
// обычные сообщения падают в активный проект. Бот может писать клиенту только после его /start (started=1).
// Защита: секрет в заголовке X-Telegram-Bot-Api-Secret-Token (задаётся при setWebhook, лежит в config tg_webhook_secret).
declare(strict_types=1);
require dirname(__DIR__) . '/_lib.php';

$secret = cfg()['tg_webhook_secret'] ?? '';
$hdr = $_SERVER['HTTP_X_TELEGRAM_BOT_API_SECRET_TOKEN'] ?? '';
if ($secret === '' || !hash_equals($secret, $hdr)) { http_response_code(403); echo 'forbidden'; exit; }

$u = body_json();
$msg = $u['message'] ?? $u['edited_message'] ?? null;
if (!$msg || empty($msg['from']['id'])) { json_out(['ok' => true]); }

$pdo  = db();
$from = $msg['from'];
$tgId = (int)$from['id'];
$text = (string)($msg['text'] ?? '');
$uname = $from['username'] ?? null;
$fn = $from['first_name'] ?? null;
$ln = $from['last_name'] ?? null;

// апсерт bot_user
$pdo->prepare("INSERT INTO bot_users (tg_id, username, first_name, last_name, started)
               VALUES (?,?,?,?,1)
               ON DUPLICATE KEY UPDATE username=VALUES(username), first_name=VALUES(first_name),
                                       last_name=VALUES(last_name), started=1")
    ->execute([$tgId, $uname, $fn, $ln]);

// /start [slug] — привязка к проекту
if (strpos($text, '/start') === 0) {
    $slug = trim(substr($text, 6));
    $projId = 1;
    if ($slug !== '') {
        $ps = $pdo->prepare("SELECT id FROM projects WHERE slug=?");
        $ps->execute([$slug]); $pid = $ps->fetchColumn();
        if ($pid) $projId = (int)$pid;
    }
    $pdo->prepare("UPDATE bot_users SET active_project_id=? WHERE tg_id=?")->execute([$projId, $tgId]);
    ensure_client($pdo, $projId, $tgId, $fn, $ln);
    tg_api('sendMessage', ['chat_id' => (string)$tgId, 'text' => 'Вы на связи с клубом. Здесь появятся уведомления о записях; можно писать нам прямо сюда.']);
    json_out(['ok' => true]);
}

// обычное сообщение → активный проект юзера
$bs = $pdo->prepare("SELECT active_project_id FROM bot_users WHERE tg_id=?");
$bs->execute([$tgId]);
$projId = (int)($bs->fetchColumn() ?: 1);
$cid = ensure_client($pdo, $projId, $tgId, $fn, $ln);

if ($text !== '') {
    $pdo->prepare("INSERT INTO messages (project_id, client_id, tg_id, direction, kind, text, tg_message_id, status)
                   VALUES (?,?,?, 'in', 'chat', ?, ?, 'received')")
        ->execute([$projId, $cid, $tgId, $text, (int)($msg['message_id'] ?? 0) ?: null]);
}
json_out(['ok' => true]);

// Найти/создать клиента проекта по tg_id
function ensure_client(PDO $pdo, int $projId, int $tgId, ?string $fn, ?string $ln): int {
    $s = $pdo->prepare("SELECT id FROM clients WHERE tg_id=? AND project_id=?");
    $s->execute([$tgId, $projId]); $cid = $s->fetchColumn();
    if ($cid) return (int)$cid;
    $name = trim((string)$fn . ' ' . (string)$ln);
    if ($name === '') $name = 'tg' . $tgId;
    $pdo->prepare("INSERT INTO clients (project_id, name, phone, tg_id, messenger, messenger_id)
                   VALUES (?,?,?,?,?,?)")
        ->execute([$projId, $name, '', $tgId, 'telegram', (string)$tgId]);
    return (int)$pdo->lastInsertId();
}
