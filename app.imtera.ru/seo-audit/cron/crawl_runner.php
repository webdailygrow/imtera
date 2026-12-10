<?php
/**
 * Крон автопроверки страниц: сам обходит сайты всех проектов (список берётся из Метрики).
 * Автопроверка включена по умолчанию — обход идёт, если у проекта есть Метрика и валидный домен
 * и её явно не выключили (meta.crawl_enabled === 0). Раз в неделю обход пересобирается заново.
 *
 * Логика тика (ограничен по времени):
 *   1) двигаем уже запущенные обходы порциями (crawl_step), на финише генерим задачи;
 *   2) запускаем новые/устаревшие обходы (crawl_start), не больше лимита за тик.
 *
 * Вызов: curl "https://seo-audit-ai.ru/cron/crawl_runner.php?token=<INSTALL_TOKEN>"
 * Либо CLI: php cron/crawl_runner.php <token>
 * Расписание Hostland (МСК): каждые 5–10 минут.
 */
require_once __DIR__ . '/../lib/db.php';
require_once __DIR__ . '/../lib/projects.php';
require_once __DIR__ . '/../lib/site_crawl.php';
require_once __DIR__ . '/../lib/tasks.php';

$cfg = app_config();
$token = isset($_GET['token']) ? $_GET['token'] : (isset($argv[1]) ? $argv[1] : '');
if (empty($cfg['INSTALL_TOKEN']) || !hash_equals((string)$cfg['INSTALL_TOKEN'], (string)$token)) { http_response_code(403); echo 'forbidden'; exit; }
header('Content-Type: text/plain; charset=utf-8');

// Настройки (скорость/объём)
$BUDGET   = isset($_GET['budget']) ? max(10, min(120, (int)$_GET['budget'])) : 50; // сек на тик
$BATCH    = isset($_GET['batch'])  ? max(4, min(20, (int)$_GET['batch']))   : 8;   // страниц за шаг
$MAX_START= isset($_GET['starts']) ? max(1, min(10, (int)$_GET['starts']))  : 3;   // новых обходов за тик
$REFRESH_DAYS = 7; // как часто пересобирать обход заново
$deadline = time() + $BUDGET;

// Готов ли проект к автопроверке: Метрика привязана, домен валидный, не выключено явно
function cr_ready($pid, &$why) {
    $ints = project_integrations($pid);
    if (empty($ints['yandex_metrika']['ext_id'])) { $why='no_metrika'; return false; }
    $meta = (!empty($ints['yandex_metrika']['meta'])) ? json_decode($ints['yandex_metrika']['meta'], true) : array();
    $enabled = !array_key_exists('crawl_enabled', $meta) ? true : !empty($meta['crawl_enabled']);
    if (!$enabled) { $why='disabled'; return false; }
    return array('counter'=>$ints['yandex_metrika']['ext_id'],
                 'min_pv'=>isset($meta['crawl_min_pv']) ? (int)$meta['crawl_min_pv'] : 2,
                 'fail_at'=>isset($meta['crawl_fail_at']) ? (int)$meta['crawl_fail_at'] : 0);
}
function cr_domain_ok($domain) {
    $h = preg_replace('/^www\./', '', strtolower(trim((string)$domain)));
    return ($h !== '' && strpos($h, '.') !== false);
}

$log = array(); $advanced = 0; $finished = 0; $started = 0; $skipped = 0;

try {
    $projects = db()->query('SELECT id, domain FROM projects ORDER BY id')->fetchAll(PDO::FETCH_ASSOC);

    // ── Пасс 1: двигаем запущенные обходы ──
    $run = db()->query("SELECT id, project_id FROM site_crawls WHERE status='running' ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);
    foreach ($run as $c) {
        if (time() >= $deadline) break;
        $pid = (int)$c['project_id']; $why='';
        if (!cr_ready($pid, $why)) { continue; }
        $r = crawl_step($pid, (int)$c['id'], $BATCH);
        if (isset($r['error'])) { $log[] = "step p$pid err:{$r['error']}"; continue; }
        $advanced++;
        if (!empty($r['finished'])) {
            $finished++;
            tasks_generate_from_crawl($pid); // задачи появляются автоматически
            $log[] = "finished p$pid ({$r['done']}/{$r['total']}) → задачи пересобраны";
        } else {
            $log[] = "advanced p$pid ({$r['done']}/{$r['total']})";
        }
    }

    // ── Пасс 2: запускаем новые/устаревшие обходы ──
    foreach ($projects as $p) {
        if ($started >= $MAX_START || time() >= $deadline) break;
        $pid = (int)$p['id']; $why='';
        $cfg2 = cr_ready($pid, $why);
        if (!$cfg2) { if ($why==='disabled') $skipped++; continue; }
        if (!cr_domain_ok($p['domain'])) { $log[] = "skip p$pid (домен не настроен: ".$p['domain'].")"; $skipped++; continue; }
        // Кулдаун после неудачного старта (битый счётчик/доступ) - не долбим каждый тик
        if (!empty($cfg2['fail_at']) && $cfg2['fail_at'] > time() - 6*3600) { $skipped++; continue; }

        $latest = crawl_latest($pid);
        $needStart = false;
        if (empty($latest['exists'])) {
            $needStart = true;
        } elseif ($latest['status'] === 'running') {
            continue; // уже двигали в пассе 1
        } elseif ($latest['status'] === 'done') {
            $fin = !empty($latest['finished_at']) ? strtotime($latest['finished_at']) : 0;
            if ($fin && $fin < time() - $REFRESH_DAYS*86400) $needStart = true;
        } elseif ($latest['status'] === 'error') {
            $needStart = true;
        }
        if (!$needStart) continue;

        $token2 = project_get_token($pid, 'yandex_metrika');
        if (!$token2) { $log[] = "skip p$pid (токен Метрики, нужен переподключение)"; $skipped++; continue; }
        $r = crawl_start($pid, $p['domain'], $token2, $cfg2['counter'], $cfg2['min_pv'], 1500);
        if (isset($r['error'])) {
            // помечаем кулдаун, чтобы не повторять старт каждый тик
            project_integration_meta_merge($pid, 'yandex_metrika', array('crawl_fail_at'=>time()));
            $log[] = "start p$pid err:{$r['error']} (кулдаун 6ч)"; $skipped++; continue;
        }
        // успешный старт - сбрасываем метку неудачи
        if (!empty($cfg2['fail_at'])) project_integration_meta_merge($pid, 'yandex_metrika', array('crawl_fail_at'=>0));
        $started++;
        $log[] = "started p$pid (всего страниц {$r['total']})";
        // один шаг сразу, если есть бюджет
        if (time() < $deadline) {
            $s = crawl_step($pid, (int)$r['crawl_id'], $BATCH);
            if (!isset($s['error'])) { $advanced++; if (!empty($s['finished'])) { $finished++; tasks_generate_from_crawl($pid); } }
        }
    }

    echo "crawl_runner: advanced=$advanced finished=$finished started=$started skipped=$skipped\n";
    foreach ($log as $l) echo "  $l\n";
} catch (Exception $e) {
    http_response_code(500);
    echo "error: " . $e->getMessage() . "\n";
}
