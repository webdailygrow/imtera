<?php
// Слой каналов: единый контракт для Telegram, MAX (GREEN-API) и будущих мессенджеров.
// Инбокс и API работают только через эти функции и не знают про конкретный мессенджер.
declare(strict_types=1);
require_once __DIR__ . '/_lib.php';

// ---- GREEN-API: низкоуровневый вызов метода (MAX) ----
// URL: {api_url}/waInstance{id}/{method}/{token}. Тело — JSON. Возвращает ['ok'=>bool,'data'=>..,'error'=>..].
function green_call(string $method, array $body): array {
    $c = cfg()['max_green'] ?? [];
    $id = (string)($c['id_instance'] ?? '');
    $token = (string)($c['api_token'] ?? '');
    $base = rtrim((string)($c['api_url'] ?? 'https://api.green-api.com'), '/');
    if ($id === '' || $token === '') return ['ok' => false, 'error' => 'max_not_configured'];
    $url = "$base/waInstance$id/$method/$token";
    if (!function_exists('curl_init')) return ['ok' => false, 'error' => 'no_curl'];
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => json_encode($body, JSON_UNESCAPED_UNICODE),
        CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT        => 30,
    ]);
    $res = curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err = curl_error($ch);
    curl_close($ch);
    if ($res === false) return ['ok' => false, 'error' => $err ?: 'curl_failed'];
    $data = json_decode($res, true);
    if ($code < 200 || $code >= 300) return ['ok' => false, 'error' => 'http_' . $code, 'data' => $data, 'raw' => $res];
    return ['ok' => true, 'data' => is_array($data) ? $data : []];
}

function max_configured(): bool {
    $c = cfg()['max_green'] ?? [];
    return (string)($c['id_instance'] ?? '') !== '' && (string)($c['api_token'] ?? '') !== '';
}

// ---- Определение канала клиента ----
// Пилот: один канал на клиента по полю clients.messenger (telegram|max). По умолчанию telegram, если есть tg_id.
function client_channel(array $cl): string {
    $m = (string)($cl['messenger'] ?? '');
    if ($m === 'max') return 'max';
    if ($m === 'telegram') return 'telegram';
    return !empty($cl['tg_id']) ? 'telegram' : '';
}

// Можно ли писать клиенту первым.
// Telegram: только если он нажал «Старт» (bot_users.started). MAX: ограничения такого нет.
function channel_can_initiate(PDO $pdo, array $cl): bool {
    $ch = client_channel($cl);
    if ($ch === 'max') return true;
    if ($ch === 'telegram' && !empty($cl['tg_id'])) {
        $s = $pdo->prepare("SELECT started FROM bot_users WHERE tg_id=?");
        $s->execute([$cl['tg_id']]);
        return (int)($s->fetchColumn() ?: 0) === 1;
    }
    return false;
}

// ---- Отправка сообщения клиенту через его канал ----
// Возвращает ['ok'=>bool, 'ext_id'=>?string, 'error'=>?string].
function channel_send(PDO $pdo, array $cl, string $text): array {
    $ch = client_channel($cl);
    if ($ch === 'telegram') {
        if (empty($cl['tg_id'])) return ['ok' => false, 'error' => 'no_telegram'];
        $res = tg_api('sendMessage', ['chat_id' => (string)$cl['tg_id'], 'text' => $text]);
        if (!empty($res['ok'])) return ['ok' => true, 'ext_id' => (string)($res['result']['message_id'] ?? '')];
        return ['ok' => false, 'error' => (string)($res['description'] ?? 'tg_failed')];
    }
    if ($ch === 'max') {
        $chatId = (string)($cl['messenger_id'] ?? '');
        if ($chatId === '') return ['ok' => false, 'error' => 'no_max_chat'];
        $res = green_call('sendMessage', ['chatId' => $chatId, 'message' => $text]);
        if (!empty($res['ok'])) return ['ok' => true, 'ext_id' => (string)($res['data']['idMessage'] ?? '')];
        return ['ok' => false, 'error' => (string)($res['error'] ?? 'max_failed')];
    }
    return ['ok' => false, 'error' => 'no_channel'];
}

// ---- Апсерт диалога (conversations) по каналу и внешнему chatId ----
function channel_id_by_type(PDO $pdo, int $projId, string $type): ?int {
    $s = $pdo->prepare("SELECT id FROM channels WHERE project_id=? AND type=? LIMIT 1");
    $s->execute([$projId, $type]);
    $id = $s->fetchColumn();
    if ($id) return (int)$id;
    // авто-заводим канал, если его ещё нет (напр. первый входящий MAX)
    $titles = ['telegram' => 'Telegram', 'max' => 'MAX', 'whatsapp' => 'WhatsApp'];
    $pdo->prepare("INSERT INTO channels (project_id, type, title, status) VALUES (?,?,?, 'active')
                   ON DUPLICATE KEY UPDATE id=LAST_INSERT_ID(id)")
        ->execute([$projId, $type, $titles[$type] ?? ucfirst($type)]);
    return (int)$pdo->lastInsertId();
}

function conversation_upsert(PDO $pdo, int $projId, int $channelId, int $clientId, string $chatId): int {
    $s = $pdo->prepare("SELECT id FROM conversations WHERE channel_id=? AND channel_chat_id=?");
    $s->execute([$channelId, $chatId]);
    $id = $s->fetchColumn();
    if ($id) return (int)$id;
    $pdo->prepare("INSERT INTO conversations (project_id, channel_id, client_id, channel_chat_id) VALUES (?,?,?,?)")
        ->execute([$projId, $channelId, $clientId, $chatId]);
    return (int)$pdo->lastInsertId();
}

// Обновить агрегаты диалога после нового сообщения.
function conversation_touch(PDO $pdo, int $convId, string $direction): void {
    if ($direction === 'in') {
        $pdo->prepare("UPDATE conversations SET last_message_at=NOW(), last_direction='in', unread_count=unread_count+1 WHERE id=?")
            ->execute([$convId]);
    } else {
        $pdo->prepare("UPDATE conversations SET last_message_at=NOW(), last_direction='out' WHERE id=?")
            ->execute([$convId]);
    }
}
