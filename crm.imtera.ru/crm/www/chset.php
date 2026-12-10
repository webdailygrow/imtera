<?php
// РАЗОВО: создать channel_settings. Удалить после прогона.
declare(strict_types=1);
require __DIR__ . '/_lib.php';
if ((string)($_GET['key'] ?? '') !== 'chs-7Kd2Wm9Qx3') { http_response_code(403); exit('forbidden'); }
header('Content-Type: text/plain; charset=utf-8');
db()->exec("CREATE TABLE IF NOT EXISTS channel_settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    project_id INT NOT NULL,
    type VARCHAR(16) NOT NULL,
    bot_url VARCHAR(255) NULL,
    bot_token VARCHAR(128) NULL,
    id_instance VARCHAR(64) NULL,
    api_token VARCHAR(128) NULL,
    api_url VARCHAR(255) NULL,
    webhook_token VARCHAR(64) NULL,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_proj_type (project_id, type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
echo "channel_settings: ok\nУДАЛИТЕ chset.php";
