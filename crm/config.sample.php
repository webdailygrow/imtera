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
    'tg_bot'        => 'crmsunvolleybot',
    'tg_bot_token'  => '', // ТОЛЬКО сервер; заполнить при подключении реального входа
];
