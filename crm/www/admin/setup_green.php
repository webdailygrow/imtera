<?php
// Разовая настройка GREEN-API: регистрирует наш вебхук входящих и показывает статус инстанса.
// Доступ по ключу install_key. Запускать после того, как ключи max_green заполнены в config.php.
// После успешной настройки файл можно удалить.
declare(strict_types=1);
require dirname(__DIR__) . '/_lib.php';
require dirname(__DIR__) . '/_channels.php';

if ((string)($_GET['key'] ?? '') !== (string)cfg()['install_key']) { http_response_code(403); exit('forbidden'); }
header('Content-Type: text/plain; charset=utf-8');

if (!max_configured()) { exit("MAX не настроен: заполните max_green (id_instance, api_token, api_url) в config.php.\n"); }

$token = (string)(cfg()['green_webhook_token'] ?? '');
if ($token === '') { exit("Пустой green_webhook_token в config.php — задайте секрет и повторите.\n"); }

// URL вебхука на этом домене (https). Хост берём из запроса.
$host = $_SERVER['HTTP_HOST'] ?? 'crm.imtera.ru';
$webhookUrl = 'https://' . $host . '/api/green_webhook.php';

echo "Состояние инстанса:\n";
$state = green_call('getStateInstance', []);
echo '  ' . json_encode($state['ok'] ? $state['data'] : $state, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) . "\n\n";

echo "Регистрирую вебхук: $webhookUrl\n";
$set = green_call('setSettings', [
    'webhookUrl'      => $webhookUrl,
    'webhookUrlToken' => $token,
    'incomingWebhook' => 'yes',
    'outgoingWebhook' => 'yes',
    'stateWebhook'    => 'yes',
]);
echo '  ' . json_encode($set['ok'] ? $set['data'] : $set, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) . "\n\n";

echo $set['ok']
    ? "Готово. Если state = authorized и настройки применились — входящие MAX пойдут в CRM.\nПосле проверки удалите setup_green.php.\n"
    : "Не удалось применить настройки. Проверьте ключи max_green и доступность домена снаружи.\n";
