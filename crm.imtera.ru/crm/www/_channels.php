<?php
// Слой каналов: единый контракт для Telegram, MAX (GREEN-API) и будущих мессенджеров.
// Ключи каналов хранятся по проекту в channel_settings (fallback — config.php).
declare(strict_types=1);
require_once __DIR__ . '/_lib.php';

// Настройки канала проекта (строка channel_settings) или null.
function channel_settings(PDO $pdo, int $proj, string $type): ?array {
    try {
        $s = $pdo->prepare("SELECT * FROM channel_settings WHERE project_id=? AND type=?");
        $s->execute([$proj, $type]);
        $row = $s->fetch();
        return $row ?: null;
    } catch (Throwable $e) { return null; }
}

// Ключи MAX для проекта: из channel_settings, иначе из config.php (max_green).
function max_creds(PDO $pdo, int $proj): array {
    $st = channel_settings($pdo, $proj, 'max');
    if ($st && (string)$st['id_instance'] !== '') {
        return [
            'id'  => (string)$st['id_instance'],
            'tok' => (string)$st['api_token'],
            'url' => (string)($st['api_url'] ?: 'https://api.green-api.com'),
        ];
    }
    $c = cfg()['max_green'] ?? [];
    return [
        'id'  => (string)($c['id_instance'] ?? ''),
        'tok' => (string)($c['api_token'] ?? ''),
        'url' => (string)($c['api_url'] ?? 'https://api.green-api.com'),
    ];
}

function max_configured(PDO $pdo, int $proj): bool {
    $cr = max_creds($pdo, $proj);
    return $cr['id'] !== '' && $cr['tok'] !== '';
}

// Токен Telegram-бота для проекта: из channel_settings, иначе из config.php.
function tg_token_for(PDO $pdo, int $proj): string {
    $st = channel_settings($pdo, $proj, 'telegram');
    if ($st && (string)$st['bot_token'] !== '') return (string)$st['bot_token'];
    return (string)(cfg()['tg_bot_token'] ?? '');
}

// Вызов метода GREEN-API (MAX) для проекта. URL: {api_url}/waInstance{id}/{method}/{token}.
function green_call(PDO $pdo, int $proj, string $method, array $body): array {
    $cr = max_creds($pdo, $proj);
    if ($cr['id'] === '' || $cr['tok'] === '') return ['ok' => false, 'error' => 'max_not_configured'];
    $url = rtrim($cr['url'], '/') . "/waInstance{$cr['id']}/$method/{$cr['tok']}";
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
    if ($code < 200 || $code >= 300) return ['ok' => false, 'error' => 'http_' . $code, 'data' => $data];
    return ['ok' => true, 'data' => is_array($data) ? $data : []];
}

// Канал клиента: max, telegram или '' (по clients.messenger / tg_id).
function client_channel(array $cl): string {
    $m = (string)($cl['messenger'] ?? '');
    if ($m === 'max') return 'max';
    if ($m === 'telegram') return 'telegram';
    return !empty($cl['tg_id']) ? 'telegram' : '';
}

// Можно ли писать клиенту первым. Telegram: только после «Старт». MAX: без ограничения.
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

// Отправка сообщения клиенту через его канал в рамках проекта.
function channel_send(PDO $pdo, array $cl, string $text, int $proj): array {
    $ch = client_channel($cl);
    if ($ch === 'telegram') {
        if (empty($cl['tg_id'])) return ['ok' => false, 'error' => 'no_telegram'];
        $res = tg_api('sendMessage', ['chat_id' => (string)$cl['tg_id'], 'text' => $text], tg_token_for($pdo, $proj));
        if (!empty($res['ok'])) return ['ok' => true, 'ext_id' => (string)($res['result']['message_id'] ?? '')];
        return ['ok' => false, 'error' => (string)($res['description'] ?? 'tg_failed')];
    }
    if ($ch === 'max') {
        $chatId = (string)($cl['messenger_id'] ?? '');
        if ($chatId === '') return ['ok' => false, 'error' => 'no_max_chat'];
        $res = green_call($pdo, $proj, 'sendMessage', ['chatId' => $chatId, 'message' => $text]);
        if (!empty($res['ok'])) return ['ok' => true, 'ext_id' => (string)($res['data']['idMessage'] ?? '')];
        return ['ok' => false, 'error' => (string)($res['error'] ?? 'max_failed')];
    }
    return ['ok' => false, 'error' => 'no_channel'];
}

// Канал проекта (channels) по типу — создаёт при отсутствии.
function channel_id_by_type(PDO $pdo, int $projId, string $type): ?int {
    $s = $pdo->prepare("SELECT id FROM channels WHERE project_id=? AND type=? LIMIT 1");
    $s->execute([$projId, $type]);
    $id = $s->fetchColumn();
    if ($id) return (int)$id;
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

function conversation_touch(PDO $pdo, int $convId, string $direction): void {
    if ($direction === 'in') {
        $pdo->prepare("UPDATE conversations SET last_message_at=NOW(), last_direction='in', unread_count=unread_count+1 WHERE id=?")
            ->execute([$convId]);
    } else {
        $pdo->prepare("UPDATE conversations SET last_message_at=NOW(), last_direction='out' WHERE id=?")
            ->execute([$convId]);
    }
}
