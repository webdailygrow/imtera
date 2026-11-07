<?php
/**
 * Ночной сбор статистики Яндекс.Директа. По всем проектам с подключённым Директом
 * собираем дневные срезы расхода/кликов/конверсий за последние дни и складываем в direct_stats.
 * Конверсии считаем по тем же целям, что выбраны в SEO-фильтре «Заявки» (если выбраны).
 * Расписание Hostland (МСК): напр. ежедневно 05:00 (статистика за вчера уже стабильна).
 * Вызов: curl "https://seo-audit-ai.ru/cron/direct_stats.php?token=<INSTALL_TOKEN>"
 * Либо CLI: php cron/direct_stats.php <token>
 */
require_once __DIR__ . '/../lib/db.php';
require_once __DIR__ . '/../lib/projects.php';
require_once __DIR__ . '/../lib/direct.php';

$cfg = app_config();
$token = isset($_GET['token']) ? $_GET['token'] : (isset($argv[1]) ? $argv[1] : '');
if (!$token || $token !== $cfg['INSTALL_TOKEN']) { http_response_code(403); echo 'forbidden'; exit; }
header('Content-Type: text/plain; charset=utf-8');

try {
    // Проекты, у которых есть подключённый Директ с токеном
    $ps = db()->query('SELECT DISTINCT p.id FROM projects p
        JOIN project_integrations i ON i.project_id=p.id
        WHERE i.provider="yandex_direct" AND i.access_token IS NOT NULL')->fetchAll();
    $projects = 0; $rows = 0;
    foreach ($ps as $p) {
        $pid = (int)$p['id'];
        $tok = project_get_token($pid, 'yandex_direct');
        if (!$tok) continue;
        // Цели проекта из meta Метрики — чтобы конверсии Директа совпадали с «Заявками»
        $ints = project_integrations($pid);
        $goals = array();
        if (!empty($ints['yandex_metrika']['meta'])) {
            $m = json_decode($ints['yandex_metrika']['meta'], true);
            if (!empty($m['goals']) && is_array($m['goals'])) $goals = array_map('intval', $m['goals']);
        }
        $r = direct_stats_collect($pid, $tok, $goals, 30);
        if (isset($r['error'])) continue; // напр. нет доступа/отчёт не собрался — пропускаем
        $projects++;
        $rows += (int)$r['rows'];
    }
    echo "projects: $projects, rows: $rows\n";
} catch (Exception $e) {
    http_response_code(500);
    echo 'error: ' . $e->getMessage() . "\n";
}
