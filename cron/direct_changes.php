<?php
/**
 * Ночной сбор изменений в аккаунтах Яндекс.Директа (трекинг работы специалиста).
 * По всем проектам с подключённым Директом снимаем снимок объектов и пишем отличия
 * в журнал (direct_changelog). История копится с первого запуска.
 * Расписание Hostland (МСК): напр. ежедневно 05:30 (после сбора статистики).
 * Вызов: curl "https://app.imtera.ru/cron/direct_changes.php?token=<INSTALL_TOKEN>"
 * Либо CLI: php cron/direct_changes.php <token>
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
@set_time_limit(0); @ignore_user_abort(true); // тяжёлый ночной прогон: сбор изменений + прогрев кэша

try {
    // Собираем только по проектам в своде Директа (direct_kpi=1), чтобы не дёргать лишнее.
    // Если колонки ещё нет — берём все проекты с подключённым Директом.
    try { $hasFlag = (bool)db()->query("SHOW COLUMNS FROM projects LIKE 'direct_kpi'")->fetch(); }
    catch (Exception $e) { $hasFlag = false; }
    $sql = 'SELECT DISTINCT p.id FROM projects p
        JOIN project_integrations i ON i.project_id=p.id
        WHERE i.provider="yandex_direct" AND i.access_token IS NOT NULL'
        . ($hasFlag ? ' AND p.direct_kpi=1' : '');
    $ps = db()->query($sql)->fetchAll();

    $projects = 0; $changes = 0; $warmed = 0;
    foreach ($ps as $p) {
        $pid = (int)$p['id'];
        // Client-Login для аккаунтов представителя (eLama и т.п.)
        $ints = project_integrations($pid);
        direct_client_login('');
        if (!empty($ints['yandex_direct']['meta'])) {
            $dm = json_decode($ints['yandex_direct']['meta'], true);
            if (is_array($dm) && !empty($dm['client_login'])) direct_client_login($dm['client_login']);
        }
        $tok = project_get_token($pid, 'yandex_direct');
        if (!$tok) continue;
        $r = direct_changes_collect($pid, $tok);
        if (isset($r['error'])) continue;
        $projects++;
        $changes += (int)$r['added'] + (int)$r['updated'] + (int)$r['removed'];
        // Прогрев кэша KPI за 30 и 90 дней (последние 3 месяца), чтобы кабинет открывался без ожидания.
        $warmed += direct_kpi_warm($pid, array('30', '90'));
    }
    echo "projects: $projects, changes: $changes, warmed: $warmed\n";
} catch (Exception $e) {
    http_response_code(500);
    echo 'error: ' . $e->getMessage() . "\n";
}
