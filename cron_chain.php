<?php
/**
 * CLI-крон цепочки писем после аудита. Запускается только из командной строки:
 *   php .../www/cron_chain.php
 * Токен не нужен: скрипт сам читает настройки. По HTTP НЕ работает (отдаёт 403),
 * поэтому в списке заданий панели не светится никакой секрет.
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'cli only';
    exit;
}
require_once __DIR__ . '/lib/audit_chain.php';
try {
    $r = chain_run(5);
    echo date('c') . ' ' . json_encode($r, JSON_UNESCAPED_UNICODE) . "\n";
} catch (Throwable $e) {
    echo date('c') . ' ERROR ' . $e->getMessage() . "\n";
    exit(1);
}
