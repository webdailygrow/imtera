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
require_once __DIR__ . '/../lib/direct_changes.php';
require_once __DIR__ . '/../lib/direct_kpi_calc.php';

$cfg = app_config();
$token = isset($_GET['token']) ? $_GET['token'] : (isset($argv[1]) ? $argv[1] : '');
if (!$token || $token !== $cfg['INSTALL_TOKEN']) { http_response_code(403); echo 'forbidden'; exit; }
header('Content-Type: text/plain; charset=utf-8');
@set_time_limit(0); @ignore_user_abort(true); // тяжёлый ночной прогон: сбор статистики + прогрев кэша

try {
    // Проекты, у которых есть подключённый Директ с токеном
    $ps = db()->query('SELECT DISTINCT p.id FROM projects p
        JOIN project_integrations i ON i.project_id=p.id
        WHERE i.provider="yandex_direct" AND i.access_token IS NOT NULL')->fetchAll();
    // Проекты в своде «KPI Директ» — по ним дополнительно собираем изменения (трекинг работы).
    $swod = array();
    try {
        foreach (db()->query("SELECT id FROM projects WHERE direct_kpi=1")->fetchAll() as $s) $swod[(int)$s['id']] = true;
    } catch (Exception $e) { /* колонки ещё нет */ }

    $projects = 0; $rows = 0; $changes = 0; $warmed = 0;
    foreach ($ps as $p) {
        $pid = (int)$p['id'];
        $tok = project_get_token($pid, 'yandex_direct');
        if (!$tok) continue;
        // Client-Login для аккаунтов представителя (eLama и т.п.) — до вызовов API.
        $ints = project_integrations($pid);
        direct_client_login('');
        if (!empty($ints['yandex_direct']['meta'])) {
            $dm = json_decode($ints['yandex_direct']['meta'], true);
            if (is_array($dm) && !empty($dm['client_login'])) direct_client_login($dm['client_login']);
        }
        // Цели проекта из meta Метрики — чтобы конверсии Директа совпадали с «Заявками»
        $goals = array();
        if (!empty($ints['yandex_metrika']['meta'])) {
            $m = json_decode($ints['yandex_metrika']['meta'], true);
            if (!empty($m['goals']) && is_array($m['goals'])) $goals = array_map('intval', $m['goals']);
        }
        $r = direct_stats_collect($pid, $tok, $goals, 30);
        if (isset($r['error'])) continue; // напр. нет доступа/отчёт не собрался — пропускаем
        $projects++;
        $rows += (int)$r['rows'];
        // Трекинг изменений аккаунта + прогрев кэша KPI (только для свода KPI Директ).
        if (!empty($swod[$pid])) {
            $rc = direct_changes_collect($pid, $tok);
            if (!isset($rc['error'])) $changes += (int)$rc['added'] + (int)$rc['updated'] + (int)$rc['removed'];
            // Прогрев кэша за 30 и 90 дней (последние 3 месяца), чтобы кабинет открывался без ожидания.
            $warmed += direct_kpi_warm($pid, array('30', '90'));
        }
    }
    echo "projects: $projects, rows: $rows, changes: $changes, warmed: $warmed\n";
} catch (Exception $e) {
    http_response_code(500);
    echo 'error: ' . $e->getMessage() . "\n";
}
