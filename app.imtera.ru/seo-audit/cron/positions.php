<?php
/**
 * Крон съёма позиций (отложенный режим Search API — льготный ночной тариф).
 * Расписание на Hostland (время МСК; ночное окно скидки 00:00–08:00):
 *   03:00  submit  — отправить задания по всем трекнутым запросам
 *   03:20, 04:00, 05:30, 07:00  poll — собрать готовые результаты
 * Вызов: curl "https://seo-audit-ai.ru/cron/positions.php?token=<INSTALL_TOKEN>&action=submit|poll"
 * Либо CLI: php cron/positions.php <token> <action>
 */
require_once __DIR__ . '/../lib/db.php';
require_once __DIR__ . '/../lib/projects.php';
require_once __DIR__ . '/../lib/positions.php';

$cfg = app_config();
$token  = isset($_GET['token'])  ? $_GET['token']  : (isset($argv[1]) ? $argv[1] : '');
$action = isset($_GET['action']) ? $_GET['action'] : (isset($argv[2]) ? $argv[2] : 'poll');

if (!$token || $token !== $cfg['INSTALL_TOKEN']) { http_response_code(403); echo 'forbidden'; exit; }
header('Content-Type: text/plain; charset=utf-8');

try {
    if ($action === 'submit') {
        $ps = db()->query('SELECT id, domain FROM projects')->fetchAll();
        $total = 0;
        foreach ($ps as $p) $total += pos_submit((int)$p['id'], $p['domain']);
        echo "submitted: $total\n";
    } else {
        $r = pos_poll(null);
        echo "done: {$r['done']}, pending: {$r['pending']}\n";
    }
} catch (Exception $e) {
    http_response_code(500);
    echo 'error: ' . $e->getMessage() . "\n";
}
