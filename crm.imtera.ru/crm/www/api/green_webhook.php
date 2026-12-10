<?php
// Входящий вебхук GREEN-API (MAX). Принимает уведомления и кладёт переписку в единую модель (clients/conversations/messages).
// Защита: секрет green_webhook_token (мы задаём его в SetSettings как webhookUrlToken).
//   green-api передаёт его в заголовке Authorization: Bearer <token>. Доп. принимаем ?token= на случай иной схемы.
// Опц. allowlist IP green-api: 142.93.105.131, 178.154.210.209.
declare(strict_types=1);
require dirname(__DIR__) . '/_lib.php';
require dirname(__DIR__) . '/_channels.php';

$u = body_json();
$type = (string)($u['typeWebhook'] ?? '');
$idInstance = (string)($u['instanceData']['idInstance'] ?? '');

// Проект и секрет вебхука определяем по idInstance инстанса (у каждого проекта свой MAX).
[$projId, $projToken] = green_project_for_instance(db(), $idInstance);
$cfgToken = (string)(cfg()['green_webhook_token'] ?? '');
$expected = $projToken !== '' ? $projToken : $cfgToken;

$auth = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
$bearer = (stripos($auth, 'Bearer ') === 0) ? substr($auth, 7) : '';
$got = $bearer !== '' ? $bearer : (string)($_GET['token'] ?? '');
if ($expected === '' || !hash_equals($expected, $got)) { http_response_code(403); echo 'forbidden'; exit; }

try {
    if ($type === 'incomingMessageReceived') {
        max_handle_incoming(db(), $u, $projId);
    } elseif ($type === 'outgoingMessageStatus') {
        max_handle_status(db(), $u);
    }
    // прочие типы (stateInstanceChanged и т.п.) просто подтверждаем
} catch (Throwable $e) {
    // не роняем доставку — green-api иначе будет ретраить
}
json_out(['ok' => true]);

// По idInstance найти проект и его webhook_token. Если не найден — пилотный проект 1.
function green_project_for_instance(PDO $pdo, string $idInstance): array {
    if ($idInstance !== '') {
        try {
            $s = $pdo->prepare("SELECT project_id, webhook_token FROM channel_settings WHERE type='max' AND id_instance=? LIMIT 1");
            $s->execute([$idInstance]);
            $row = $s->fetch();
            if ($row) return [(int)$row['project_id'], (string)($row['webhook_token'] ?? '')];
        } catch (Throwable $e) { /* таблицы может не быть — fallback ниже */ }
    }
    return [1, ''];
}

// Входящее сообщение MAX → клиент + диалог + messages(in).
function max_handle_incoming(PDO $pdo, array $u, int $projId): void {
    $sender = $u['senderData'] ?? [];
    $chatId = (string)($sender['chatId'] ?? '');
    if ($chatId === '') return;
    // только личные чаты на пилоте (группы/каналы пропускаем)
    if (($sender['chatType'] ?? 'user') !== 'user') return;

    $name  = trim((string)($sender['senderName'] ?? $sender['senderContactName'] ?? ''));
    $phoneRaw = (string)($sender['senderPhoneNumber'] ?? '');
    $phone = $phoneRaw !== '' && $phoneRaw !== '0' ? norm_phone($phoneRaw) : '';

    $text = max_extract_text($u['messageData'] ?? []);
    $extId = (string)($u['idMessage'] ?? '');

    $cid = max_ensure_client($pdo, $projId, $chatId, $name, $phone);
    $chId = channel_id_by_type($pdo, $projId, 'max');
    $convId = conversation_upsert($pdo, $projId, $chId, $cid, $chatId);

    // текст может быть пустым (картинка/стикер) — пишем заглушку, чтобы диалог не терялся
    $store = $text !== '' ? $text : '[нетекстовое сообщение]';
    $pdo->prepare("INSERT INTO messages (project_id, channel_id, conversation_id, client_id, direction, kind, text, ext_message_id, status)
                   VALUES (?,?,?,?, 'in', 'chat', ?, ?, 'received')")
        ->execute([$projId, $chId, $convId, $cid, $store, $extId ?: null]);
    conversation_touch($pdo, $convId, 'in');
}

// Найти/создать клиента MAX. Дедуп по телефону (если есть), иначе по messenger_id (chatId).
function max_ensure_client(PDO $pdo, int $projId, string $chatId, string $name, string $phone): int {
    // 1) по messenger_id в канале max
    $s = $pdo->prepare("SELECT id FROM clients WHERE project_id=? AND messenger='max' AND messenger_id=?");
    $s->execute([$projId, $chatId]);
    $cid = $s->fetchColumn();
    if ($cid) {
        if ($name !== '') $pdo->prepare("UPDATE clients SET name=COALESCE(NULLIF(name,''),?) WHERE id=?")->execute([$name, (int)$cid]);
        return (int)$cid;
    }
    // 2) по телефону — привязать канал max к существующему клиенту
    if ($phone !== '') {
        $s = $pdo->prepare("SELECT id FROM clients WHERE project_id=? AND phone=?");
        $s->execute([$projId, $phone]);
        $cid = $s->fetchColumn();
        if ($cid) {
            $pdo->prepare("UPDATE clients SET messenger='max', messenger_id=? WHERE id=?")->execute([$chatId, (int)$cid]);
            return (int)$cid;
        }
    }
    // 3) новый клиент
    $nm = $name !== '' ? $name : ('MAX ' . $chatId);
    $pdo->prepare("INSERT INTO clients (project_id, name, phone, messenger, messenger_id) VALUES (?,?,?, 'max', ?)")
        ->execute([$projId, $nm, $phone !== '' ? $phone : null, $chatId]);
    return (int)$pdo->lastInsertId();
}

// Достать текст из messageData для основных типов.
function max_extract_text(array $md): string {
    $t = (string)($md['typeMessage'] ?? '');
    if ($t === 'textMessage')          return (string)($md['textMessageData']['textMessage'] ?? '');
    if ($t === 'extendedTextMessage')  return (string)($md['extendedTextMessageData']['text'] ?? '');
    if ($t === 'quotedMessage')        return (string)($md['extendedTextMessageData']['text'] ?? '');
    return '';
}

// Статус исходящего (sent|delivered|read|failed|noAccount) → обновить messages по ext_message_id.
function max_handle_status(PDO $pdo, array $u): void {
    $extId = (string)($u['idMessage'] ?? '');
    $status = (string)($u['status'] ?? '');
    if ($extId === '' || $status === '') return;
    $map = ['sent' => 'sent', 'delivered' => 'delivered', 'read' => 'read', 'failed' => 'failed', 'noAccount' => 'failed'];
    $st = $map[$status] ?? null;
    if ($st === null) return;
    $pdo->prepare("UPDATE messages SET status=? WHERE ext_message_id=? AND direction='out'")->execute([$st, $extId]);
}
