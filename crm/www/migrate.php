<?php
// ОДНОРАЗОВАЯ миграция схемы под единый инбокс + саморегистрацию.
// Защита разовым токеном (ниже). После успешного прогона файл УДАЛИТЬ.
// Делает то же, что sql/inbox.sql + sql/register.sql, но PHP- side (на Hostland нет SSH/mysql CLI).
declare(strict_types=1);
require __DIR__ . '/_lib.php';

$TOKEN = 'mig-7h2Qx9Kd4vLp'; // разовый, удаляется вместе с файлом
if ((string)($_GET['key'] ?? '') !== $TOKEN) { http_response_code(403); exit('forbidden'); }
header('Content-Type: text/plain; charset=utf-8');
$pdo = db();
$log = function (string $m) { echo $m . "\n"; };

function col_exists(PDO $pdo, string $t, string $c): bool {
    $s = $pdo->prepare("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND COLUMN_NAME=?");
    $s->execute([$t, $c]); return (int)$s->fetchColumn() > 0;
}
function idx_exists(PDO $pdo, string $t, string $i): bool {
    $s = $pdo->prepare("SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND INDEX_NAME=?");
    $s->execute([$t, $i]); return (int)$s->fetchColumn() > 0;
}

// ---- channels ----
$pdo->exec("CREATE TABLE IF NOT EXISTS channels (
    id INT AUTO_INCREMENT PRIMARY KEY,
    project_id INT NOT NULL DEFAULT 1,
    type VARCHAR(16) NOT NULL,
    title VARCHAR(120) NOT NULL DEFAULT '',
    status ENUM('active','off') NOT NULL DEFAULT 'active',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_proj_type (project_id, type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
$log('channels: ok');

// ---- conversations ----
$pdo->exec("CREATE TABLE IF NOT EXISTS conversations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    project_id INT NOT NULL DEFAULT 1,
    channel_id INT NOT NULL,
    client_id INT NOT NULL,
    channel_chat_id VARCHAR(64) NOT NULL,
    last_message_at DATETIME NULL,
    last_direction ENUM('in','out') NULL,
    unread_count INT NOT NULL DEFAULT 0,
    status ENUM('open','closed') NOT NULL DEFAULT 'open',
    assignee_id INT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_channel_chat (channel_id, channel_chat_id),
    KEY idx_list (project_id, status, last_message_at),
    KEY idx_client (client_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
$log('conversations: ok');

// ---- messages: новые столбцы ----
if (!col_exists($pdo, 'messages', 'channel_id'))      { $pdo->exec("ALTER TABLE messages ADD COLUMN channel_id INT NULL AFTER project_id"); $log('messages.channel_id: added'); }
if (!col_exists($pdo, 'messages', 'conversation_id')) { $pdo->exec("ALTER TABLE messages ADD COLUMN conversation_id INT NULL AFTER channel_id"); $log('messages.conversation_id: added'); }
if (!col_exists($pdo, 'messages', 'ext_message_id'))  { $pdo->exec("ALTER TABLE messages ADD COLUMN ext_message_id VARCHAR(64) NULL AFTER tg_message_id"); $log('messages.ext_message_id: added'); }
if (!idx_exists($pdo, 'messages', 'idx_conv'))        { $pdo->exec("ALTER TABLE messages ADD KEY idx_conv (conversation_id, id)"); $log('messages.idx_conv: added'); }

// ---- users.status ----
if (!col_exists($pdo, 'users', 'status')) {
    $pdo->exec("ALTER TABLE users ADD COLUMN status ENUM('pending','active') NOT NULL DEFAULT 'active' AFTER role");
    $log('users.status: added');
}
$pdo->exec("UPDATE users SET status='active' WHERE status IS NULL OR status=''");

// ---- сид канала telegram для проекта 1 ----
$st = $pdo->prepare("SELECT id FROM channels WHERE project_id=1 AND type='telegram'");
$st->execute(); $tgCh = $st->fetchColumn();
if (!$tgCh) {
    $pdo->prepare("INSERT INTO channels (project_id, type, title, status) VALUES (1,'telegram','Telegram','active')")->execute();
    $tgCh = (int)$pdo->lastInsertId();
    $log('channel telegram: seeded');
}
$tgCh = (int)$tgCh;

// ---- бэкфилл: диалоги из Telegram-клиентов ----
$pdo->prepare("INSERT INTO conversations (project_id, channel_id, client_id, channel_chat_id, created_at)
    SELECT cl.project_id, ?, cl.id, CAST(cl.tg_id AS CHAR), cl.created_at
    FROM clients cl
    WHERE cl.tg_id IS NOT NULL AND cl.tg_id<>0
      AND NOT EXISTS (SELECT 1 FROM conversations c WHERE c.channel_id=? AND c.channel_chat_id=CAST(cl.tg_id AS CHAR))")
    ->execute([$tgCh, $tgCh]);
$log('conversations backfill (telegram): ok');

// ---- привязать messages к каналу/диалогу ----
$pdo->prepare("UPDATE messages m
    JOIN conversations c ON c.channel_id=? AND c.channel_chat_id=CAST(m.tg_id AS CHAR)
    SET m.channel_id=?, m.conversation_id=c.id, m.ext_message_id=COALESCE(m.ext_message_id, CAST(m.tg_message_id AS CHAR))
    WHERE m.tg_id IS NOT NULL AND m.conversation_id IS NULL")
    ->execute([$tgCh, $tgCh]);
$log('messages link: ok');

// ---- пересчёт агрегатов диалогов ----
$pdo->exec("UPDATE conversations c
    JOIN (
        SELECT conversation_id, MAX(created_at) AS last_at,
               SUBSTRING_INDEX(GROUP_CONCAT(direction ORDER BY id DESC), ',', 1) AS last_dir,
               SUM(direction='in' AND read_at IS NULL) AS unread
        FROM messages WHERE conversation_id IS NOT NULL GROUP BY conversation_id
    ) agg ON agg.conversation_id=c.id
    SET c.last_message_at=agg.last_at, c.last_direction=agg.last_dir, c.unread_count=agg.unread");
$log('conversations aggregates: ok');

$cntCh = (int)$pdo->query("SELECT COUNT(*) FROM channels")->fetchColumn();
$cntCo = (int)$pdo->query("SELECT COUNT(*) FROM conversations")->fetchColumn();
$log("\nИтог: каналов=$cntCh, диалогов=$cntCo.");
$log('Готово. УДАЛИТЕ migrate.php с хостинга.');
