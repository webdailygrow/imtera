<?php
header('Content-Type: application/json; charset=utf-8');
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();

require_once __DIR__ . '/includes/push_common.php';
require_once __DIR__ . '/includes/PushSender.php';

const MESSAGES_FILE = __DIR__ . '/messages_store.json';
const CLIENTS_FILE = __DIR__ . '/clients_store.json';
const WIDGET_SETTINGS_FILE = __DIR__ . '/storage/widget_settings.json';

$action = $_POST['action'] ?? $_GET['action'] ?? '';
$rawJson = file_get_contents('php://input');
$jsonBody = json_decode($rawJson ?: '', true);
if (!$action && is_array($jsonBody) && isset($jsonBody['action'])) {
    $action = (string)$jsonBody['action'];
}

function app_config(): array {
    static $cfg = null;
    if ($cfg === null) {
        $cfg = require __DIR__ . '/includes/app_config.php';
    }
    return $cfg;
}
function is_admin(): bool {
    return !empty($_SESSION['tg_chat_admin']);
}
function require_admin(): void {
    if (!is_admin()) {
        echo json_encode(['status' => 'error', 'message' => 'auth_required'], JSON_UNESCAPED_UNICODE);
        exit;
    }
}
function read_json_file(string $path, array $default = []): array {
    if (!file_exists($path)) return $default;
    $data = json_decode((string)file_get_contents($path), true);
    return is_array($data) ? $data : $default;
}
function write_json_file(string $path, array $data): void {
    $dir = dirname($path);
    if (!is_dir($dir)) {
        mkdir($dir, 0775, true);
    }
    file_put_contents($path, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
}
function getMessages(): array { return read_json_file(MESSAGES_FILE, []); }
function saveMessages(array $messages): void { write_json_file(MESSAGES_FILE, $messages); }
function getClients(): array { return read_json_file(CLIENTS_FILE, []); }
function saveClients(array $clients): void { write_json_file(CLIENTS_FILE, $clients); }
function getWidgetSettings(): array {
    $defaults = [
        'themeColor' => '#2563eb', 'headerColor' => '#0f172a', 'accentColor' => '#2563eb', 'textColor' => '#0f172a',
        'buttonTextColor' => '#ffffff', 'position' => 'right', 'offsetX' => 20, 'offsetY' => 20, 'width' => 350,
        'height' => 500, 'borderRadius' => 18, 'title' => 'Чат с менеджером', 'subtitle' => 'Обычно отвечаем быстро',
        'welcomeMessage' => 'Здравствуйте! Чем я могу вам помочь?', 'placeholder' => 'Введите сообщение...', 'sendButtonText' => 'Отправить'
    ];
    return array_merge($defaults, read_json_file(WIDGET_SETTINGS_FILE, []));
}
function saveWidgetSettings(array $data): array {
    $current = getWidgetSettings();
    $allowed = ['themeColor','headerColor','accentColor','textColor','buttonTextColor','position','offsetX','offsetY','width','height','borderRadius','title','subtitle','welcomeMessage','placeholder','sendButtonText'];
    foreach ($allowed as $key) {
        if (array_key_exists($key, $data)) {
            $current[$key] = $data[$key];
        }
    }
    $current['position'] = in_array($current['position'], ['left','right'], true) ? $current['position'] : 'right';
    foreach (['offsetX','offsetY','width','height','borderRadius'] as $numKey) {
        $current[$numKey] = (int)$current[$numKey];
    }
    write_json_file(WIDGET_SETTINGS_FILE, $current);
    return $current;
}
function getClient(string $userId): array {
    $clients = getClients();
    return $clients[$userId] ?? [
        'userId' => $userId,
        'name' => null,
        'phone' => null,
        'email' => null,
        'firstSeen' => time(),
        'lastSeen' => time(),
        'requestedName' => false,
        'requestedPhone' => false,
        'requestedEmail' => false,
    ];
}
function updateClient(string $userId, array $data): array {
    $clients = getClients();
    if (!isset($clients[$userId])) {
        $clients[$userId] = getClient($userId);
    }
    $clients[$userId] = array_merge($clients[$userId], $data);
    $clients[$userId]['lastSeen'] = time();
    saveClients($clients);
    return $clients[$userId];
}
function pushSender(): PushSender { return new PushSender(push_config()); }
function sendManagerPushNotification(string $userId, string $displayName, string $messageText): void {
    try {
        if (push_subscriptions_count() === 0) return;
        $cfg = push_config();
        $sender = pushSender();
        $url = rtrim((string)$cfg['site_url'], '/') . rtrim((string)$cfg['base_path'], '/') . '/manager.html?user=' . rawurlencode($userId);
        $payload = [
            'title' => 'Новое сообщение от клиента',
            'body' => $displayName . ': ' . mb_strimwidth($messageText, 0, 90, '…', 'UTF-8'),
            'url' => $url,
            'userId' => $userId,
        ];
        $result = $sender->sendToAll($payload);
        push_log('Push send result: sent=' . ($result['sent'] ?? 0) . ', failed=' . ($result['failed'] ?? 0) . ', user=' . $userId);
    } catch (Throwable $e) {
        push_log('Push exception: ' . $e->getMessage());
    }
}

if ($action === 'adminLogin') {
    $password = (string)($jsonBody['password'] ?? $_POST['password'] ?? '');
    if ($password !== '' && hash_equals((string)app_config()['admin_password'], $password)) {
        $_SESSION['tg_chat_admin'] = true;
        echo json_encode(['status' => 'ok']);
    } else {
        http_response_code(403);
        echo json_encode(['status' => 'error', 'message' => 'wrong_password'], JSON_UNESCAPED_UNICODE);
    }
    exit;
}
if ($action === 'adminLogout') {
    unset($_SESSION['tg_chat_admin']);
    echo json_encode(['status' => 'ok']);
    exit;
}
if ($action === 'getAdminStatus') {
    echo json_encode(['status' => 'ok', 'isAdmin' => is_admin()]);
    exit;
}
if ($action === 'getPushPublicKey') {
    $cfg = push_config();
    echo json_encode(['status' => 'ok', 'publicKey' => $cfg['vapid_public_key'], 'count' => push_subscriptions_count()]);
    exit;
}
if ($action === 'subscribeManagerPush') {
    $subscription = is_array($jsonBody['subscription'] ?? null) ? $jsonBody['subscription'] : [];
    if (!$subscription || empty($subscription['endpoint']) || empty($subscription['keys']['p256dh']) || empty($subscription['keys']['auth'])) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid subscription']);
        exit;
    }
    upsert_push_subscription($subscription, $_SERVER['HTTP_USER_AGENT'] ?? null);
    echo json_encode(['status' => 'ok', 'count' => push_subscriptions_count()]);
    exit;
}
if ($action === 'unsubscribeManagerPush') {
    $endpoint = (string)($jsonBody['endpoint'] ?? '');
    if ($endpoint !== '') remove_push_subscription_by_endpoint($endpoint);
    echo json_encode(['status' => 'ok', 'count' => push_subscriptions_count()]);
    exit;
}
if ($action === 'getWidgetSettings') {
    echo json_encode(['status' => 'ok', 'settings' => getWidgetSettings()], JSON_UNESCAPED_UNICODE);
    exit;
}
if ($action === 'saveWidgetSettings') {
    require_admin();
    $payload = is_array($jsonBody) ? $jsonBody : $_POST;
    $settings = saveWidgetSettings($payload);
    echo json_encode(['status' => 'ok', 'settings' => $settings], JSON_UNESCAPED_UNICODE);
    exit;
}
if ($action === 'getEmbedCode') {
    $cfg = push_config();
    $src = rtrim((string)$cfg['site_url'], '/') . rtrim((string)$cfg['base_path'], '/') . '/widget.js';
    echo json_encode([
        'status' => 'ok',
        'code' => '<script src="' . $src . '" defer><' . '/script>'
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

if ($action === 'send') {
    $userId = trim((string)($_POST['userId'] ?? ''));
    $messageText = trim((string)($_POST['message'] ?? ''));
    if ($userId === '' || $messageText === '') {
        echo json_encode(['status' => 'error', 'message' => 'Missing data']);
        exit;
    }
    $messages = getMessages();
    if (!isset($messages[$userId])) $messages[$userId] = [];
    $messages[$userId][] = ['sender' => 'user', 'text' => $messageText, 'time' => time()];
    saveMessages($messages);

    $client = getClient($userId);
    if ($client['requestedName'] && !$client['name']) updateClient($userId, ['name' => $messageText, 'requestedName' => false]);
    elseif ($client['requestedPhone'] && !$client['phone']) updateClient($userId, ['phone' => $messageText, 'requestedPhone' => false]);
    elseif ($client['requestedEmail'] && !$client['email']) updateClient($userId, ['email' => $messageText, 'requestedEmail' => false]);

    $client = getClient($userId);
    $displayName = $client['name'] ?: ($client['phone'] ?: ($client['email'] ?: substr($userId, 0, 12) . '...'));
    sendManagerPushNotification($userId, $displayName, $messageText);
    echo json_encode(['status' => 'ok']);
    exit;
}
if ($action === 'getUpdates') {
    $userId = (string)($_GET['userId'] ?? '');
    $lastTimestamp = intval($_GET['last'] ?? 0);
    if ($userId === '') { echo json_encode(['status' => 'error', 'message' => 'User ID missing']); exit; }
    $userMessages = getMessages()[$userId] ?? [];
    $newMessages = array_values(array_filter($userMessages, fn($msg) => ($msg['time'] ?? 0) > $lastTimestamp && ($msg['sender'] ?? '') === 'manager'));
    echo json_encode(['status' => 'ok', 'messages' => $newMessages], JSON_UNESCAPED_UNICODE);
    exit;
}
if ($action === 'getUsers') {
    $messages = getMessages();
    $clients = getClients();
    $users = [];
    foreach ($messages as $userId => $conversation) {
        if (empty($conversation)) continue;
        $lastMsg = end($conversation);
        $client = $clients[$userId] ?? ['name' => null, 'phone' => null, 'email' => null];
        $lastManagerTime = 0; $unread = 0;
        foreach (array_reverse($conversation) as $msg) { if (($msg['sender'] ?? '') === 'manager') { $lastManagerTime = (int)$msg['time']; break; } }
        foreach ($conversation as $msg) { if (($msg['sender'] ?? '') === 'user' && ((int)$msg['time'] > $lastManagerTime || $lastManagerTime === 0)) $unread++; }
        $displayName = $client['name'] ?: ($client['phone'] ?: ($client['email'] ?: $userId));
        $users[] = ['userId'=>$userId,'displayName'=>$displayName,'name'=>$client['name'],'phone'=>$client['phone'],'email'=>$client['email'],'lastMessage'=>$lastMsg['text'] ?? '','lastTime'=>(int)($lastMsg['time'] ?? 0),'unread'=>$unread];
    }
    usort($users, fn($a,$b)=>($b['lastTime']<=>$a['lastTime']));
    echo json_encode(['status' => 'ok', 'users' => $users], JSON_UNESCAPED_UNICODE);
    exit;
}
if ($action === 'getConversation') {
    $userId = (string)($_GET['userId'] ?? '');
    if ($userId === '') { echo json_encode(['status' => 'error', 'message' => 'User ID missing']); exit; }
    echo json_encode(['status' => 'ok', 'userId' => $userId, 'messages' => getMessages()[$userId] ?? []], JSON_UNESCAPED_UNICODE);
    exit;
}
if ($action === 'getClient') {
    $userId = (string)($_GET['userId'] ?? '');
    if ($userId === '') { echo json_encode(['status' => 'error', 'message' => 'User ID missing']); exit; }
    echo json_encode(['status' => 'ok', 'client' => getClient($userId)], JSON_UNESCAPED_UNICODE);
    exit;
}
if ($action === 'updateClientData') {
    $userId = trim((string)($jsonBody['userId'] ?? $_POST['userId'] ?? ''));
    if ($userId === '') { echo json_encode(['status' => 'error', 'message' => 'User ID missing']); exit; }
    $payload = [
        'name' => trim((string)($jsonBody['name'] ?? $_POST['name'] ?? '')) ?: null,
        'phone' => trim((string)($jsonBody['phone'] ?? $_POST['phone'] ?? '')) ?: null,
        'email' => trim((string)($jsonBody['email'] ?? $_POST['email'] ?? '')) ?: null,
        'requestedName' => false,
        'requestedPhone' => false,
        'requestedEmail' => false,
    ];
    $client = updateClient($userId, $payload);
    echo json_encode(['status' => 'ok', 'client' => $client], JSON_UNESCAPED_UNICODE);
    exit;
}
if ($action === 'sendFromManager') {
    $userId = trim((string)($_POST['userId'] ?? ''));
    $messageText = trim((string)($_POST['message'] ?? ''));
    if ($userId === '' || $messageText === '') { echo json_encode(['status' => 'error', 'message' => 'Missing data']); exit; }
    $messages = getMessages();
    if (!isset($messages[$userId])) $messages[$userId] = [];
    $messages[$userId][] = ['sender' => 'manager', 'text' => $messageText, 'time' => time()];
    saveMessages($messages);
    echo json_encode(['status' => 'ok']);
    exit;
}
if ($action === 'requestData') {
    $userId = trim((string)($_POST['userId'] ?? ''));
    $dataType = trim((string)($_POST['dataType'] ?? ''));
    if ($userId === '' || $dataType === '') { echo json_encode(['status' => 'error', 'message' => 'Missing data']); exit; }
    $map = ['name'=>['requestedName'=>true,'message'=>'Пожалуйста, напишите ваше имя'],'phone'=>['requestedPhone'=>true,'message'=>'Пожалуйста, напишите ваш номер телефона'],'email'=>['requestedEmail'=>true,'message'=>'Пожалуйста, напишите ваш email']];
    if (!isset($map[$dataType])) { echo json_encode(['status' => 'error', 'message' => 'Invalid data type']); exit; }
    updateClient($userId, array_diff_key($map[$dataType], ['message'=>true]));
    $messages = getMessages();
    if (!isset($messages[$userId])) $messages[$userId] = [];
    $messages[$userId][] = ['sender' => 'manager', 'text' => $map[$dataType]['message'], 'time' => time()];
    saveMessages($messages);
    echo json_encode(['status' => 'ok']);
    exit;
}

echo json_encode(['status' => 'error', 'message' => 'Unknown action'], JSON_UNESCAPED_UNICODE);
