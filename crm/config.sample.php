<?php
// Скопировать в config.php, заполнить и залить в htdocs/config.php (ВНЕ webroot).
return [
    'db' => [
        'host'    => 'localhost',
        'name'    => 'DBNAME',
        'user'    => 'DBUSER',
        'pass'    => 'DBPASS',
        'charset' => 'utf8mb4',
    ],
    // Разрешённые источники для публичного API виджета
    'cors_origins'  => ['https://sunvolley.ru'],
    'cors_suffixes' => ['.myflexbe.ru'], // превью Flexbe
    // Ключ одноразовой установки (install.php)
    'install_key'   => 'CHANGE_ME_RANDOM',
    // Telegram
    'tg_bot'            => 'daily_appbot', // универсальный бот на несколько проектов
    'tg_bot_token'      => '', // ТОЛЬКО сервер; нужен для входа и для бота (отправка/вебхук)
    'tg_webhook_secret' => '', // секрет вебхука: передаётся в setWebhook и проверяется в tg_webhook.php
    // Hostland не имеет IPv6 и блокирует часть IPv4 Telegram — пинуем доступный IP api.telegram.org.
    // Если перестанет работать — подобрать живой из 149.154.167.220/149.154.167.197/… и вписать сюда.
    'tg_api_ip'         => '149.154.167.220',
];
