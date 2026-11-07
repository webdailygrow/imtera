<?php
/**
 * Крон AI-видимости: раз в неделю проверяем по всем проектам, рекомендует ли ИИ их сайт
 * по отслеживаемым запросам. Дёргать в ночном окне после съёма позиций.
 * Расписание Hostland (МСК): напр. Пн 04:30.
 * Вызов: curl "https://seo-audit-ai.ru/cron/ai_visibility.php?token=<INSTALL_TOKEN>"
 * Либо CLI: php cron/ai_visibility.php <token>
 */
require_once __DIR__ . '/../lib/db.php';
require_once __DIR__ . '/../lib/projects.php';
require_once __DIR__ . '/../lib/ai_visibility.php';

$cfg = app_config();
$token = isset($_GET['token']) ? $_GET['token'] : (isset($argv[1]) ? $argv[1] : '');

if (!$token || $token !== $cfg['INSTALL_TOKEN']) { http_response_code(403); echo 'forbidden'; exit; }
header('Content-Type: text/plain; charset=utf-8');

if (empty($cfg['DEEPSEEK_API_KEY'])) { echo "no_ai_key\n"; exit; }

try {
    $ps = db()->query('SELECT id, domain FROM projects')->fetchAll();
    $projects = 0; $checked = 0;
    foreach ($ps as $p) {
        $r = ai_vis_run((int)$p['id'], $p, $cfg['DEEPSEEK_API_KEY']);
        if (isset($r['error'])) continue; // напр. no_queries — пропускаем
        $projects++;
        $checked += (int)$r['checked'];
    }
    echo "projects: $projects, queries checked: $checked\n";
} catch (Exception $e) {
    http_response_code(500);
    echo 'error: ' . $e->getMessage() . "\n";
}
