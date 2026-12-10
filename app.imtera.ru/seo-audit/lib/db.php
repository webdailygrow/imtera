<?php
/**
 * Подключение к MySQL через PDO. Один коннект на запрос.
 */

// API отдаёт JSON: не пускаем deprecated/warning/notice в тело ответа,
// иначе HTML-предупреждение прилипает перед JSON и ломает JSON.parse на фронте.
// Ошибки при этом продолжают писаться в лог хостинга.
@ini_set('display_errors', '0');
error_reporting(E_ALL & ~E_DEPRECATED & ~E_NOTICE & ~E_WARNING);

function db($cfg = null) {
    static $pdo = null;
    if ($pdo !== null) return $pdo;
    if ($cfg === null) $cfg = app_config();
    // Порт опционален: на части хостингов MySQL 8.0 слушает нестандартный порт (напр. 3308 на Hostland).
    $port = !empty($cfg['DB_PORT']) ? ';port=' . $cfg['DB_PORT'] : '';
    $dsn = 'mysql:host=' . $cfg['DB_HOST'] . $port . ';dbname=' . $cfg['DB_NAME'] . ';charset=utf8mb4';
    $pdo = new PDO($dsn, $cfg['DB_USER'], $cfg['DB_PASS'], array(
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ));
    return $pdo;
}

// Единая загрузка конфига (боевой config.php, иначе образец)
function app_config() {
    static $cfg = null;
    if ($cfg !== null) return $cfg;
    $root  = dirname(__DIR__);               // web-root (www)
    $above = dirname($root) . '/config.php'; // выше web-root (htdocs/config.php) — безопаснее, снаружи не достать
    $inroot= $root . '/config.php';          // старое место (в web-root) — на период переноса
    if (file_exists($above))       $cfg = require $above;
    elseif (file_exists($inroot))  $cfg = require $inroot;
    else                           $cfg = require $root . '/config.sample.php';
    return $cfg;
}

function client_ip() {
    return isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : null;
}
