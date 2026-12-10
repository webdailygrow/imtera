<?php
/**
 * GET /api/project_metrics.php?project=<id>&period=7|30|90|ytd&mode=cache
 * Лёгкие метрики проекта для таблицы-обзора: визиты, заявки, конверсия + ряд визитов по дням
 * (для спарклайна) и дельты к прошлому периоду. Отдельно от большой analytics.php, чтобы
 * таблица проектов заполнялась быстро и по одному проекту (прогрессивно, как в Метрике).
 * Источник и цели берём из сохранённых настроек проекта (meta Метрики).
 */
require_once __DIR__ . '/../lib/auth.php';
require_once __DIR__ . '/../lib/projects.php';
require_once __DIR__ . '/../lib/yandex.php';
require_once __DIR__ . '/../lib/periods.php';
require_once __DIR__ . '/../lib/positions.php';

header('Content-Type: application/json; charset=utf-8');
$user = auth_current_user();
if (!$user) { http_response_code(401); echo json_encode(array('ok'=>false,'error'=>'auth required')); exit; }

// Мини-кэш в общей таблице analytics_cache (та же, что у analytics.php). Ключ со своим префиксом.
function pm_cache_ensure() {
    static $done = false; if ($done) return;
    db()->exec("CREATE TABLE IF NOT EXISTS analytics_cache (
        project_id INT NOT NULL,
        ckey CHAR(32) NOT NULL,
        payload MEDIUMTEXT NOT NULL,
        updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (project_id, ckey)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $done = true;
}
function pm_cache_get($pid, $ckey) {
    pm_cache_ensure();
    $st = db()->prepare('SELECT payload, updated_at FROM analytics_cache WHERE project_id=? AND ckey=?');
    $st->execute(array($pid, $ckey));
    return $st->fetch();
}
function pm_cache_put($pid, $ckey, $payload) {
    pm_cache_ensure();
    $st = db()->prepare('INSERT INTO analytics_cache (project_id, ckey, payload) VALUES (?,?,?)
                         ON DUPLICATE KEY UPDATE payload=VALUES(payload), updated_at=CURRENT_TIMESTAMP');
    $st->execute(array($pid, $ckey, $payload));
}

// Быстрая проверка доступности сайта (для зелёной/красной точки у названия).
// true = отвечает (код < 500), false = не отвечает/5xx, null = домена нет.
function pm_site_up($domain) {
    if (!$domain) return null;
    foreach (array('https://', 'http://') as $scheme) {
        $ch = curl_init($scheme . $domain . '/');
        curl_setopt_array($ch, array(
            CURLOPT_NOBODY         => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS      => 4,
            CURLOPT_TIMEOUT        => 6,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => 0,
            CURLOPT_USERAGENT      => 'Mozilla/5.0 (compatible; SEOAuditBot/1.0)',
        ));
        curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err  = curl_errno($ch);
        unset($ch);
        if (!$err && $code > 0 && $code < 500) return true;  // ответил (вкл. 3xx/4xx) — сайт жив
    }
    return false;
}

try {
    $project_id = isset($_GET['project']) ? (int)$_GET['project'] : 0;
    $project = project_get($project_id, $user['id']);
    if (!$project) { http_response_code(404); echo json_encode(array('ok'=>false,'error'=>'not found')); exit; }

    $period = isset($_GET['period']) ? $_GET['period'] : '30';
    $r = period_ranges($period, isset($_GET['from'])?$_GET['from']:null, isset($_GET['to'])?$_GET['to']:null);
    $mode = isset($_GET['mode']) ? $_GET['mode'] : '';

    $ints = project_integrations($project_id);
    $hasMetrika = !empty($ints['yandex_metrika']['ext_id']);
    $hasWebmaster = !empty($ints['yandex_webmaster']['ext_id']);

    // Настройки проекта: источник трафика и цели-заявки (как в analytics.php)
    $mmeta = (!empty($ints['yandex_metrika']['meta'])) ? json_decode($ints['yandex_metrika']['meta'], true) : array();
    $goals = (!empty($mmeta['goals']) && is_array($mmeta['goals'])) ? array_map('intval', $mmeta['goals']) : array();
    $source = !empty($mmeta['source']) ? $mmeta['source'] : 'seo';

    $ckey = md5('pm|' . $period . '|' . $source . '|' . implode(',', $goals));

    // Режим «только кэш»: мгновенно отдаём сохранённое, без обращения к Яндексу
    if ($mode === 'cache') {
        $c = pm_cache_get($project_id, $ckey);
        if ($c) {
            $p = json_decode($c['payload'], true);
            if (is_array($p)) { $p['cached'] = true; $p['cached_at'] = $c['updated_at']; echo json_encode($p, JSON_UNESCAPED_UNICODE); exit; }
        }
        echo json_encode(array('ok'=>true, 'cache_miss'=>true, 'metrika'=>$hasMetrika), JSON_UNESCAPED_UNICODE); exit;
    }

    // TTL-кэш: если есть свежие данные (моложе 6 часов) — отдаём их, не дёргая Яндекс.
    // Обновление произойдёт при первом заходе после истечения TTL (несколько раз в сутки). ?fresh=1 — форс.
    $force = isset($_GET['fresh']);
    $ttl = 6 * 3600;
    if (!$force) {
        $c = pm_cache_get($project_id, $ckey);
        if ($c && (time() - strtotime($c['updated_at'])) < $ttl) {
            $p = json_decode($c['payload'], true);
            if (is_array($p)) { $p['cached'] = true; $p['cached_at'] = $c['updated_at']; echo json_encode($p, JSON_UNESCAPED_UNICODE); exit; }
        }
    }

    $out = array('ok'=>true, 'project'=>$project_id, 'metrika'=>$hasMetrika);
    $out['up'] = pm_site_up($project['domain']); // доступность сайта (точка у названия)

    if ($hasMetrika) {
        $token = project_get_token($project_id, 'yandex_metrika');
        if (!$token) {
            $out['status'] = 'reconnect';
        } else {
            $counter = $ints['yandex_metrika']['ext_id'];
            $cur  = yandex_metrika_summary($token, $counter, $r['d1'], $r['d2'], array(), $goals, $source);
            if (isset($cur['error'])) {
                $out['status'] = (strpos($cur['error'],'http_401')!==false || strpos($cur['error'],'http_403')!==false) ? 'reconnect' : 'error';
            } else {
                $prev = yandex_metrika_summary($token, $counter, $r['p1'], $r['p2'], array(), $goals, $source);
                $ser = yandex_metrika_daily_visits($token, $counter, $r['d1'], $r['d2'], null, $source, 'day');
                $points = (isset($ser['series']) && is_array($ser['series'])) ? $ser['series'] : array();
                $svals = array();
                foreach ($points as $pt) $svals[] = isset($pt['visits']) ? (int)$pt['visits'] : 0;
                $out['status']  = 'ok';
                $out['visits']  = isset($cur['visits']) ? (int)$cur['visits'] : 0;
                $out['leads']   = isset($cur['conversions']) ? $cur['conversions'] : null;
                $out['conv']    = isset($cur['convRate']) ? $cur['convRate'] : null;
                $out['prevVisits'] = (!isset($prev['error']) && isset($prev['visits'])) ? (int)$prev['visits'] : null;
                $out['prevLeads']  = (!isset($prev['error']) && isset($prev['conversions'])) ? $prev['conversions'] : null;
                $out['series']  = $svals;
                $out['hasGoals'] = !empty($goals);
            }
        }
    } else {
        $out['status'] = 'off';
    }

    // ── Вебмастер: число страниц в поиске (колонка «В поиске») ──
    $out['inSearch'] = null;
    if ($hasWebmaster) {
        $wtok = project_get_token($project_id, 'yandex_webmaster');
        $wmeta = !empty($ints['yandex_webmaster']['meta']) ? json_decode($ints['yandex_webmaster']['meta'], true) : array();
        if ($wtok && !empty($wmeta['user_id'])) {
            $idx = yandex_webmaster_indexed($wtok, $wmeta['user_id'], $ints['yandex_webmaster']['ext_id']);
            if ($idx !== null) $out['inSearch'] = (int)$idx;
        }
    }

    // ── ТОП-10 (Яндекс): число запросов в топ-10 + динамика за 30 дней ──
    $out['top10'] = null; $out['top10prev'] = null;
    try {
        $hist = pos_history_series($project_id, 90);
        if ($hist) {
            $cut = date('Y-m-d', strtotime('-30 days'));
            $win = array();
            foreach ($hist as $h) if ($h['date'] >= $cut) $win[] = $h;
            if ($win) {
                $out['top10']     = (int)$win[count($win) - 1]['t10']; // последнее значение в окне
                $out['top10prev'] = (int)$win[0]['t10'];               // первое значение в окне (~30 дней назад)
            }
        }
        // Фолбэк: истории в окне нет — берём текущее из последних снятых позиций (без динамики)
        if ($out['top10'] === null) {
            $items = pos_list($project_id);
            if ($items) { $b = pos_buckets($items); $out['top10'] = (int)$b['cur']['t10']; }
        }
    } catch (Throwable $e) {}

    try { pm_cache_put($project_id, $ckey, json_encode($out, JSON_UNESCAPED_UNICODE)); } catch (Throwable $e) {}
    $out['cached'] = false;
    echo json_encode($out, JSON_UNESCAPED_UNICODE);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(array('ok'=>false, 'error'=>'Ошибка сервера: ' . $e->getMessage()), JSON_UNESCAPED_UNICODE);
}
