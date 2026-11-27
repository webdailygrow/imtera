<?php
// Общая обработка входящего апдейта Telegram — используется и поллером (poll.php, long polling),
// и вебхуком (tg_webhook.php). Логика одна: апсерт bot_user, /start [slug] → привязка к проекту,
// обычное сообщение → запись в messages активного проекта. Бот пишет клиенту только после /start.
declare(strict_types=1);

// Найти/создать клиента проекта по tg_id
function ensure_client(PDO $pdo, int $projId, int $tgId, ?string $fn, ?string $ln): int {
    $s = $pdo->prepare("SELECT id FROM clients WHERE tg_id=? AND project_id=?");
    $s->execute([$tgId, $projId]); $cid = $s->fetchColumn();
    if ($cid) return (int)$cid;
    $name = trim((string)$fn . ' ' . (string)$ln);
    if ($name === '') $name = 'tg' . $tgId;
    // пустой телефон → NULL: uniq_phone(project_id, phone) не применяется к NULL,
    // поэтому много Telegram-клиентов без телефона в одном проекте не конфликтуют.
    $pdo->prepare("INSERT INTO clients (project_id, name, phone, tg_id, messenger, messenger_id)
                   VALUES (?,?,?,?,?,?)")
        ->execute([$projId, $name, null, $tgId, 'telegram', (string)$tgId]);
    return (int)$pdo->lastInsertId();
}

// Обработать один апдейт. Возвращает true, если это было сообщение (для статистики поллера).
function tg_process_update(PDO $pdo, array $u): bool {
    $msg = $u['message'] ?? $u['edited_message'] ?? null;
    if (!$msg || empty($msg['from']['id'])) return false;

    $from  = $msg['from'];
    $tgId  = (int)$from['id'];
    $text  = (string)($msg['text'] ?? '');
    $uname = $from['username'] ?? null;
    $fn    = $from['first_name'] ?? null;
    $ln    = $from['last_name'] ?? null;

    // апсерт bot_user (started=1 — юзер написал боту, можно отвечать)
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
        tg_api('sendMessage', ['chat_id' => (string)$tgId,
            'text' => 'Вы на связи с клубом. Нажмите кнопку «Тренировки» внизу, чтобы записаться. Здесь же будут приходить уведомления о записях.']);
        return true;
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
    return true;
}
