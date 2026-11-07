<?php
/**
 * Идемпотентная установка схемы БД.
 * Открыть один раз в браузере с токеном:
 *   https://seo-audit-ai.ru/install_db.php?token=<INSTALL_TOKEN>
 * После успешной установки файл удалить с сервера.
 */
require_once __DIR__ . '/lib/db.php';
header('Content-Type: text/plain; charset=utf-8');

$cfg = app_config();
if (!isset($_GET['token']) || !hash_equals($cfg['INSTALL_TOKEN'], $_GET['token'])) {
    http_response_code(403);
    echo "Доступ запрещён: неверный token.\n";
    exit;
}

$sql = file_get_contents(__DIR__ . '/db/schema.sql');
if ($sql === false) { echo "Не найден db/schema.sql\n"; exit; }

// Разбиваем на отдельные CREATE TABLE (statements разделены ';' в конце строки)
$statements = array_filter(array_map('trim', preg_split('/;\s*\n/', $sql)));

try {
    $pdo = db();
    $done = 0;
    foreach ($statements as $stmt) {
        // пропускаем чистые комментарии
        $clean = preg_replace('/^\s*--.*$/m', '', $stmt);
        if (trim($clean) === '') continue;
        $pdo->exec($stmt);
        $done++;
    }
    echo "OK. Выполнено запросов: $done\n";
    echo "Таблицы:\n";
    foreach ($pdo->query('SHOW TABLES') as $row) {
        echo '  - ' . implode('', array_values($row)) . "\n";
    }
    echo "\nВАЖНО: удалите install_db.php с сервера.\n";
} catch (Exception $e) {
    http_response_code(500);
    echo "Ошибка: " . $e->getMessage() . "\n";
}
