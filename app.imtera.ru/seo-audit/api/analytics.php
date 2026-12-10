<?php
/**
 * GET /api/analytics.php?project=<id>&period=7|30|90|ytd|custom&from=YYYY-MM-DD&to=YYYY-MM-DD&domain=all|host
 * Единая аналитика проекта: метрики Метрики за период + сравнение с предыдущим периодом,
 * данные Вебмастера (ИКС, страницы в поиске, топ запросов) и топ страниц.
 */
require_once __DIR__ . '/../lib/auth.php';
require_once __DIR__ . '/../lib/projects.php';
require_once __DIR__ . '/../lib/yandex.php';

header('Content-Type: application/json; charset=utf-8');
$user = auth_current_user();
if (!$user) { http_response_code(401); echo json_encode(array('ok'=>false,'error'=>'auth required')); exit; }

// Диапазоны текущего и предыдущего периода (общая функция — в lib/periods.php)
require_once __DIR__ . '/../lib/periods.php';

// ── Серверный кэш аудитории (мгновенный холодный старт + фоновое обновление) ──
// Схема создаётся лениво. Храним готовый JSON-ответ по ключу фильтров проекта.
function analytics_cache_ensure() {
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
function analytics_cache_get($pid, $ckey) {
    analytics_cache_ensure();
    $st = db()->prepare('SELECT payload, updated_at FROM analytics_cache WHERE project_id=? AND ckey=?');
    $st->execute(array($pid, $ckey));
    return $st->fetch();
}
function analytics_cache_put($pid, $ckey, $payload) {
    analytics_cache_ensure();
    $st = db()->prepare('INSERT INTO analytics_cache (project_id, ckey, payload) VALUES (?,?,?)
                         ON DUPLICATE KEY UPDATE payload=VALUES(payload), updated_at=CURRENT_TIMESTAMP');
    $st->execute(array($pid, $ckey, $payload));
}

try {
    $project_id = isset($_GET['project']) ? (int)$_GET['project'] : 0;
    $project = project_get($project_id, $user['id']);
    if (!$project) { http_response_code(404); echo json_encode(array('ok'=>false,'error'=>'not found')); exit; }

    $period = isset($_GET['period']) ? $_GET['period'] : '30';
    $domainParam = isset($_GET['domain']) ? $_GET['domain'] : 'all';
    // Несколько доменов приходят через запятую; 'all'/пусто — без фильтра
    $domain = ($domainParam === 'all' || $domainParam === '') ? array() : array_filter(array_map('trim', explode(',', $domainParam)));
    $r = period_ranges($period, isset($_GET['from'])?$_GET['from']:null, isset($_GET['to'])?$_GET['to']:null);

    $ints = project_integrations($project_id);
    $out = array('ok'=>true, 'period'=>$r, 'domain'=>$domain);

    // Источник и цели (из meta) — нужны и для ключа кэша, и для расчёта ниже
    $mmeta0 = (!empty($ints['yandex_metrika']['meta'])) ? json_decode($ints['yandex_metrika']['meta'], true) : array();
    $goalsKey = (!empty($mmeta0['goals']) && is_array($mmeta0['goals'])) ? array_map('intval', $mmeta0['goals']) : array();
    $sourceKey = !empty($mmeta0['source']) ? $mmeta0['source'] : 'seo';
    if (isset($_GET['source']) && in_array($_GET['source'], array('all','seo','direct','ad'), true)) $sourceKey = $_GET['source'];

    // Ключ кэша по текущим фильтрам (период + даты + домены + источник + цели)
    $ckey = md5($period . '|' . (isset($_GET['from'])?$_GET['from']:'') . '|' . (isset($_GET['to'])?$_GET['to']:'')
              . '|' . implode(',', $domain) . '|' . $sourceKey . '|' . implode(',', $goalsKey));
    $mode = isset($_GET['mode']) ? $_GET['mode'] : '';

    // Режим «только кэш»: мгновенно отдаём сохранённый ответ, без обращения к Яндексу
    if ($mode === 'cache') {
        $c = analytics_cache_get($project_id, $ckey);
        if ($c) {
            $p = json_decode($c['payload'], true);
            if (is_array($p)) { $p['cached'] = true; $p['cached_at'] = $c['updated_at']; echo json_encode($p, JSON_UNESCAPED_UNICODE); exit; }
        }
        echo json_encode(array('ok'=>true, 'cache_miss'=>true), JSON_UNESCAPED_UNICODE); exit;
    }

    // ── Метрика ──
    $out['metrika'] = array('status'=>'off');
    $out['domains'] = array();
    $out['goalsAvail'] = array();
    $out['goalsSel'] = array();
    if (!empty($ints['yandex_metrika']['ext_id'])) {
        $token = project_get_token($project_id, 'yandex_metrika');
        $counter = $ints['yandex_metrika']['ext_id'];
        // Выбранные цели («заявки») из meta
        $mmeta = !empty($ints['yandex_metrika']['meta']) ? json_decode($ints['yandex_metrika']['meta'], true) : array();
        $goalsSel = (!empty($mmeta['goals']) && is_array($mmeta['goals'])) ? array_map('intval', $mmeta['goals']) : array();
        $out['goalsSel'] = $goalsSel;
        // Источник трафика: query-override → meta → по умолчанию «Поиск (SEO)»
        $source = !empty($mmeta['source']) ? $mmeta['source'] : 'seo';
        if (isset($_GET['source']) && in_array($_GET['source'], array('all','seo','direct','ad'), true)) $source = $_GET['source'];
        $out['sourceSel'] = $source;
        if (!$token) {
            // Привязка есть, но токен недействителен — доступ истёк, нужен реконнект
            $out['metrika'] = array('status'=>'reconnect', 'provider'=>'yandex_metrika');
        }
        if ($token) {
            $gl = yandex_metrika_goals($token, $counter);
            if (!isset($gl['error'])) $out['goalsAvail'] = $gl['goals'];
            $out['domains'] = yandex_metrika_counter_domains($token, $counter);
            // Фолбэк: если зеркала счётчика не отдались — собираем домены из хостов страниц (без фильтра)
            if (empty($out['domains'])) {
                $allp = yandex_metrika_top_pages($token, $counter, $r['d1'], $r['d2'], null, 200);
                $hs = array();
                foreach (isset($allp['pages']) ? $allp['pages'] : array() as $pp) {
                    $host = parse_url($pp['url'], PHP_URL_HOST);
                    if (!$host) continue;
                    $host = preg_replace('#^www\.#', '', strtolower($host));
                    if (!in_array($host, $hs, true)) $hs[] = $host;
                }
                $out['domains'] = $hs;
            }
            $cur  = yandex_metrika_summary($token, $counter, $r['d1'], $r['d2'], $domain, $goalsSel, $source);
            $prev = yandex_metrika_summary($token, $counter, $r['p1'], $r['p2'], $domain, $goalsSel, $source);
            // Тот же отрезок год назад — для сравнения «год к году» в карточках
            $y1 = date('Y-m-d', strtotime($r['d1'] . ' -1 year'));
            $y2 = date('Y-m-d', strtotime($r['d2'] . ' -1 year'));
            $yoy = yandex_metrika_summary($token, $counter, $y1, $y2, $domain, $goalsSel, $source);
            if (isset($cur['error']) && (strpos($cur['error'],'http_401')!==false || strpos($cur['error'],'http_403')!==false)) {
                // Яндекс отклонил токен — доступ истёк, нужен реконнект
                $out['metrika'] = array('status'=>'reconnect', 'provider'=>'yandex_metrika');
            } elseif (isset($cur['error'])) {
                $out['metrika'] = array('status'=>'error', 'error'=>$cur['error']);
            } else {
                $out['metrika'] = array('status'=>'ok', 'current'=>$cur, 'prev'=>(isset($prev['error'])?null:$prev), 'yoy'=>(isset($yoy['error'])?null:$yoy));
            }
            // Топ страниц за период (+ заявки по каждой странице)
            $tp = yandex_metrika_top_pages($token, $counter, $r['d1'], $r['d2'], $domain, 50, $goalsSel, $source);
            $pages = isset($tp['pages']) ? $tp['pages'] : array();
            $home = array(); $rest = array();
            foreach ($pages as $p) {
                if (preg_match('#^https?://[^/]+/?$#i', $p['url'])) $home[] = $p; else $rest[] = $p;
            }
            $pages = array_merge($home, $rest);
            // Баллы аудитов
            $scores = array();
            $st = db()->prepare('SELECT url, score FROM audits WHERE project_id = ? ORDER BY id DESC');
            $st->execute(array($project_id));
            foreach ($st->fetchAll() as $a) { $k = rtrim($a['url'], '/'); if (!array_key_exists($k, $scores)) $scores[$k] = $a['score']; }
            foreach ($pages as &$p) { $k = rtrim($p['url'], '/'); $p['score'] = array_key_exists($k, $scores) ? (int)$scores[$k] : null; }
            unset($p);
            $out['pages'] = $pages;
        }
    }

    // ── Вебмастер ──
    $out['webmaster'] = array('status'=>'off');
    if (!empty($ints['yandex_webmaster']['ext_id'])) {
        $token = project_get_token($project_id, 'yandex_webmaster');
        $meta = !empty($ints['yandex_webmaster']['meta']) ? json_decode($ints['yandex_webmaster']['meta'], true) : array();
        if (!$token) { $out['webmaster'] = array('status'=>'reconnect', 'provider'=>'yandex_webmaster'); }
        if ($token && !empty($meta['user_id'])) {
            $host = $ints['yandex_webmaster']['ext_id'];
            $sum = yandex_webmaster_summary($token, $meta['user_id'], $host);
            if (isset($sum['error'])) {
                $out['webmaster'] = array('status'=>'error');
            } else {
                $q = yandex_webmaster_queries($token, $meta['user_id'], $host, 12, $r['d1'], $r['d2']);
                $out['webmaster'] = array(
                    'status'  => 'ok',
                    'sqi'     => isset($sum['sqi']) ? $sum['sqi'] : null,
                    'indexed' => yandex_webmaster_indexed($token, $meta['user_id'], $host),
                    'queries' => isset($q['queries']) ? $q['queries'] : array(),
                );
            }
        } else {
            $out['webmaster'] = array('status'=>'error');
        }
    }

    // Сохраняем «живой» ответ в серверный кэш (для мгновенного следующего холодного старта)
    $out['cached'] = false;
    $out['cached_at'] = date('Y-m-d H:i:s');
    try { analytics_cache_put($project_id, $ckey, json_encode($out, JSON_UNESCAPED_UNICODE)); } catch (Throwable $e) {}

    echo json_encode($out, JSON_UNESCAPED_UNICODE);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(array('ok'=>false, 'error'=>'Ошибка сервера: ' . $e->getMessage()), JSON_UNESCAPED_UNICODE);
}
