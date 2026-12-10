<?php
/**
 * Сводка KPI по SEO для админа агентства (otchetimtera).
 * Только для админа: перебирает ВСЕ проекты с подключённой Метрикой, по каждому считает
 * рост органики (месяц к месяцу и год к году), заявки из органики и число ключей в ТОП-3/10.
 *
 * GET /api/seo_kpi.php?list=1          → перечень проектов [{id,name,domain}]
 * GET /api/seo_kpi.php?project=<id>    → строка KPI по проекту (кэш на сутки, &fresh=1 в обход)
 *
 * «Небрендовый» точно не считается (Метрика прячет фразу), поэтому основной KPI — рост всей
 * органики, а доля бренда выводится справочно по кликам из Яндекс.Вебмастера (≈).
 */
require_once __DIR__ . '/../lib/auth.php';
require_once __DIR__ . '/../lib/projects.php';
require_once __DIR__ . '/../lib/yandex.php';
require_once __DIR__ . '/../lib/positions.php';
require_once __DIR__ . '/../lib/periods.php';

header('Content-Type: application/json; charset=utf-8');

$user = auth_current_user();
if (!$user) { http_response_code(401); echo json_encode(array('ok'=>false,'error'=>'auth required')); exit; }
if (!is_admin_user($user)) { http_response_code(403); echo json_encode(array('ok'=>false,'error'=>'forbidden')); exit; }

// Кэш в общей таблице analytics_cache (как у project_metrics). Ключ привязан к базовому месяцу.
function kpi_cache_ensure() {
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
function kpi_cache_get($pid, $ckey) {
    kpi_cache_ensure();
    $st = db()->prepare('SELECT payload, updated_at FROM analytics_cache WHERE project_id=? AND ckey=?');
    $st->execute(array($pid, $ckey));
    return $st->fetch();
}
function kpi_cache_put($pid, $ckey, $payload) {
    kpi_cache_ensure();
    $st = db()->prepare('INSERT INTO analytics_cache (project_id, ckey, payload) VALUES (?,?,?)
                         ON DUPLICATE KEY UPDATE payload=VALUES(payload), updated_at=CURRENT_TIMESTAMP');
    $st->execute(array($pid, $ckey, $payload));
}

// Помесячный KPI проекта по SEO: простой план по заявкам и сумма за проект.
// KPI задаётся на конкретный месяц (YYYY-MM) и наследуется вперёд: для месяца без
// своей записи берём ближайший предыдущий месяц. Правка месяца не меняет прошлые —
// запись пишется только для него (и начинает действовать со следующих месяцев).
function seo_kpi_cfg_ensure() {
    static $done = false; if ($done) return;
    try { db()->exec("CREATE TABLE IF NOT EXISTS seo_kpi_cfg (
        project_id INT NOT NULL,
        ym CHAR(7) NOT NULL,
        target_visits INT NOT NULL DEFAULT 0,
        target_leads INT NOT NULL DEFAULT 0,
        target_sum DECIMAL(12,2) NOT NULL DEFAULT 0,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (project_id, ym)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"); } catch (Exception $e) {}
    // Миграция для уже существующей таблицы (идемпотентно): план по визитам.
    try { db()->exec("ALTER TABLE seo_kpi_cfg ADD COLUMN target_visits INT NOT NULL DEFAULT 0"); } catch (Exception $e) {}
    $done = true;
}
// KPI на месяц $ym с наследованием: ближайшая запись с ym <= запрошенного.
function seo_kpi_cfg_get($pid, $ym) {
    seo_kpi_cfg_ensure();
    $st = db()->prepare("SELECT ym, target_visits, target_leads, target_sum FROM seo_kpi_cfg
        WHERE project_id=? AND ym<=? ORDER BY ym DESC LIMIT 1");
    $st->execute(array((int)$pid, $ym));
    $r = $st->fetch();
    return array(
        'visits' => $r ? (int)$r['target_visits'] : 0,
        'target' => $r ? (int)$r['target_leads'] : 0,
        'sum'    => $r ? (float)$r['target_sum'] : 0,
        'from'   => $r ? $r['ym'] : null,   // из какого месяца унаследовано (null = KPI не задан)
    );
}
// Записать KPI на конкретный месяц (прошлые месяцы не трогаем).
function seo_kpi_cfg_set($pid, $ym, $visits, $target, $sum) {
    seo_kpi_cfg_ensure();
    $st = db()->prepare("INSERT INTO seo_kpi_cfg (project_id, ym, target_visits, target_leads, target_sum)
        VALUES (?,?,?,?,?)
        ON DUPLICATE KEY UPDATE target_visits=VALUES(target_visits), target_leads=VALUES(target_leads), target_sum=VALUES(target_sum)");
    $st->execute(array((int)$pid, $ym, (int)$visits, (int)$target, (float)$sum));
}
// Месяц (YYYY-MM), к которому относится период: сам период, если это конкретный
// месяц, иначе текущий календарный месяц.
function seo_kpi_month_of($period) {
    return preg_match('/^\d{4}-\d{2}$/', (string)$period) ? $period : date('Y-m');
}

// «Работа за период»: план/факт по задачам проекта (из аудита) + авто-сигналы работы.
// План = закрытые за период + ещё открытые задачи (объём работ), факт = закрытые за период.
// Проверка по факту: закрытие задачи фиксируется с closed_at; статьи/запросы/съёмы — с датой.
function kpi_work($pid, $d1, $d2) {
    $a = $d1 . ' 00:00:00'; $b = $d2 . ' 23:59:59';
    $one = function($sql, $args) {
        try { $st = db()->prepare($sql); $st->execute($args); return (int)$st->fetchColumn(); }
        catch (Exception $e) { return 0; }
    };
    $closed = $one("SELECT COUNT(*) FROM project_tasks WHERE project_id=? AND status IN ('done','closed') AND closed_at BETWEEN ? AND ?", array($pid,$a,$b));
    $open   = $one("SELECT COUNT(*) FROM project_tasks WHERE project_id=? AND status IN ('plan','doing')", array($pid));
    $articles = $one("SELECT COUNT(*) FROM project_articles WHERE project_id=? AND status='published' AND updated_at BETWEEN ? AND ?", array($pid,$a,$b));
    $queries  = $one("SELECT COUNT(*) FROM tracked_queries WHERE project_id=? AND created_at BETWEEN ? AND ?", array($pid,$a,$b));
    $checks   = $one("SELECT COUNT(DISTINCT DATE(checked_at)) FROM positions WHERE project_id=? AND checked_at BETWEEN ? AND ?", array($pid,$a,$b));
    return array(
        'fact'     => $closed,
        'plan'     => $closed + $open,   // объём: сделано за период + осталось открытым
        'open'     => $open,
        'articles' => $articles,
        'queries'  => $queries,
        'checks'   => $checks,
    );
}

// Процент роста к базе, null если базы нет (деление на ноль).
function kpi_delta($cur, $base) {
    if ($base === null || $base <= 0) return null;
    return round(($cur - $base) / $base * 100, 1);
}

// Бренд-токен из домена или host Вебмастера. Ловит и "imtera.ru", и "https:imtera.ru:443".
function kpi_brand_token($raw) {
    $d = mb_strtolower(trim((string)$raw));
    $d = preg_replace('~^https?:(//)?~', '', $d); // убираем схему в любом виде
    $d = preg_replace('~^www\.~', '', $d);
    $d = preg_replace('~[:/].*$~', '', $d);       // отрезаем порт/путь
    $parts = explode('.', $d);
    return isset($parts[0]) ? $parts[0] : '';
}

try {
    projects_ensure_schema();

    // POST: управление списком проектов в своде (добавить/убрать).
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $body = json_decode(file_get_contents('php://input'), true);
        $action = isset($body['action']) ? $body['action'] : '';
        $pidP   = isset($body['project']) ? (int)$body['project'] : 0;
        if ($pidP <= 0) { http_response_code(400); echo json_encode(array('ok'=>false,'error'=>'no project')); exit; }
        if ($action === 'add_project')    { db()->prepare('UPDATE projects SET seo_kpi=1 WHERE id=?')->execute(array($pidP)); echo json_encode(array('ok'=>true)); exit; }
        if ($action === 'remove_project') { db()->prepare('UPDATE projects SET seo_kpi=0 WHERE id=?')->execute(array($pidP)); echo json_encode(array('ok'=>true)); exit; }
        if ($action === 'set_kpi') {
            // KPI проекта на конкретный месяц: план по заявкам + сумма за проект.
            $ym     = (isset($body['month']) && preg_match('/^\d{4}-\d{2}$/', $body['month'])) ? $body['month'] : date('Y-m');
            $visits = isset($body['visits']) ? max(0, (int)$body['visits']) : 0;
            $target = isset($body['target']) ? max(0, (int)$body['target']) : 0;
            $sum    = isset($body['sum'])    ? max(0, (float)$body['sum']) : 0;
            seo_kpi_cfg_set($pidP, $ym, $visits, $target, $sum);
            echo json_encode(array('ok'=>true, 'month'=>$ym, 'visits'=>$visits, 'target'=>$target, 'sum'=>$sum)); exit;
        }
        http_response_code(400); echo json_encode(array('ok'=>false,'error'=>'bad action')); exit;
    }

    // Перечень проектов в своде (ручной список агентства, seo_kpi=1).
    if (isset($_GET['list'])) {
        $st = db()->query(
            "SELECT p.id, p.name, p.domain
             FROM projects p
             JOIN project_integrations i ON i.project_id = p.id
                  AND i.provider = 'yandex_metrika' AND i.ext_id IS NOT NULL AND i.ext_id <> ''
             WHERE p.seo_kpi = 1
             ORDER BY p.sort_order, p.id"
        );
        $rows = array();
        foreach ($st->fetchAll() as $r) {
            $rows[] = array(
                'id'     => (int)$r['id'],
                'name'   => $r['name'] !== null && $r['name'] !== '' ? $r['name'] : $r['domain'],
                'domain' => $r['domain'],
            );
        }
        echo json_encode(array('ok'=>true, 'projects'=>$rows), JSON_UNESCAPED_UNICODE);
        exit;
    }

    // Кандидаты для добавления: проекты с Метрикой, ещё не в своде.
    if (isset($_GET['candidates'])) {
        $st = db()->query(
            "SELECT p.id, p.name, p.domain
             FROM projects p
             JOIN project_integrations i ON i.project_id = p.id
                  AND i.provider = 'yandex_metrika' AND i.ext_id IS NOT NULL AND i.ext_id <> ''
             WHERE p.seo_kpi = 0
             ORDER BY p.sort_order, p.id"
        );
        $rows = array();
        foreach ($st->fetchAll() as $r) {
            $rows[] = array('id'=>(int)$r['id'], 'name'=>$r['name'] !== null && $r['name'] !== '' ? $r['name'] : $r['domain'], 'domain'=>$r['domain']);
        }
        echo json_encode(array('ok'=>true, 'projects'=>$rows), JSON_UNESCAPED_UNICODE);
        exit;
    }

    $pid = isset($_GET['project']) ? (int)$_GET['project'] : 0;
    if ($pid <= 0) { http_response_code(400); echo json_encode(array('ok'=>false,'error'=>'no project')); exit; }

    // Период из фильтра (по умолчанию последние 30 дней). MoM — предыдущий такой же отрезок,
    // YoY — тот же отрезок год назад.
    $period = isset($_GET['period']) ? $_GET['period'] : '30';
    $from = isset($_GET['from']) ? $_GET['from'] : null;
    $to   = isset($_GET['to'])   ? $_GET['to']   : null;
    $r = period_ranges($period, $from, $to);
    $ym = seo_kpi_month_of($period); // месяц, к которому относится KPI (сам месяц или текущий)
    $baseD1 = $r['d1']; $baseD2 = $r['d2'];
    $prevD1 = $r['p1']; $prevD2 = $r['p2'];
    $yoyD1  = date('Y-m-d', strtotime($baseD1 . ' -1 year'));
    $yoyD2  = date('Y-m-d', strtotime($baseD2 . ' -1 year'));
    $monLabel = date('d.m.Y', strtotime($baseD1)) . '–' . date('d.m.Y', strtotime($baseD2));

    // Кэш по периоду (ключ стабилен в течение суток), чтобы отдать мгновенно, а устаревшее
    // (старше суток) фронт обновит фоном. fresh=1 — пересчёт в обход кэша.
    $ckey = md5('seokpi|v3|' . $period . '|' . $from . '|' . $to);
    if (!isset($_GET['fresh'])) {
        $c = kpi_cache_get($pid, $ckey);
        if ($c) {
            $pl = json_decode($c['payload'], true);
            if (is_array($pl)) {
                // Автообновление помесячно: кэш прошлого месяца считаем устаревшим (обновится 1 числа).
                $pl['cachedAt'] = $c['updated_at'];
                $pl['stale'] = (date('Y-m', strtotime($c['updated_at'])) !== date('Y-m'));
                // KPI отдаём мимо кэша — чтобы правки плана/суммы были видны сразу.
                $pl['ym'] = $ym;
                $pl['kpi'] = seo_kpi_cfg_get($pid, $ym);
                echo json_encode($pl, JSON_UNESCAPED_UNICODE);
            }
            else { echo $c['payload']; }
            exit;
        }
    }

    $ints = project_integrations($pid);
    if (empty($ints['yandex_metrika']['ext_id'])) {
        echo json_encode(array('ok'=>true, 'id'=>$pid, 'linked'=>false), JSON_UNESCAPED_UNICODE); exit;
    }
    $token = project_get_token($pid, 'yandex_metrika');
    if (!$token) { echo json_encode(array('ok'=>true, 'id'=>$pid, 'linked'=>true, 'error'=>'reconnect'), JSON_UNESCAPED_UNICODE); exit; }
    $counter = $ints['yandex_metrika']['ext_id'];
    $mmeta = !empty($ints['yandex_metrika']['meta']) ? json_decode($ints['yandex_metrika']['meta'], true) : array();
    $goals = (!empty($mmeta['goals']) && is_array($mmeta['goals'])) ? array_map('intval', $mmeta['goals']) : array();

    // Органика (source=seo): визиты + заявки по целям — три периода.
    $base = yandex_metrika_summary($token, $counter, $baseD1, $baseD2, null, $goals, 'seo');
    if (isset($base['error'])) {
        $err = $base['error'];
        $re  = (strpos($err,'http_401')!==false || strpos($err,'http_403')!==false);
        echo json_encode(array('ok'=>true,'id'=>$pid,'linked'=>true,'error'=>$re?'reconnect':$err), JSON_UNESCAPED_UNICODE); exit;
    }
    $prev = yandex_metrika_summary($token, $counter, $prevD1, $prevD2, null, $goals, 'seo');
    $yoy  = yandex_metrika_summary($token, $counter, $yoyD1,  $yoyD2,  null, $goals, 'seo');
    $prevV = isset($prev['error']) ? null : (int)$prev['visits'];
    $yoyV  = isset($yoy['error'])  ? null : (int)$yoy['visits'];
    $prevC = isset($prev['error']) ? null : (int)$prev['conversions'];
    $yoyC  = isset($yoy['error'])  ? null : (int)$yoy['conversions'];

    $visits = (int)$base['visits'];
    $conv   = $base['conversions'] !== null ? (int)$base['conversions'] : null;
    $hasGoals = !empty($goals);

    // ТОП-10 из трекера позиций (приоритетное ядро = отслеживаемые запросы) + MoM/YoY по истории.
    $top = array('t10'=>null,'total'=>0,'mom'=>null,'yoy'=>null,'prev'=>null,'yoyAbs'=>null);
    $items = pos_list($pid);
    if ($items) {
        $b = pos_buckets($items);
        $top['total'] = count($items);
        $top['t10']   = $b['cur']['t10'];
        // Динамика ТОП-10: сравниваем с числом в топе на конец прошлого отрезка и год назад
        $t10prev = pos_top_at($pid, $prevD2, 10);
        $t10yoy  = pos_top_at($pid, $yoyD2, 10);
        $top['prev']   = $t10prev;
        $top['yoyAbs'] = $t10yoy;
        $top['mom'] = ($t10prev !== null) ? kpi_delta($top['t10'], $t10prev) : null;
        $top['yoy'] = ($t10yoy  !== null) ? kpi_delta($top['t10'], $t10yoy)  : null;
    }

    $out = array(
        'ok'       => true,
        'id'       => $pid,
        'linked'   => true,
        'month'    => $monLabel,
        'organic'  => array(
            'visits' => $visits,
            'mom'    => kpi_delta($visits, $prevV),
            'yoy'    => kpi_delta($visits, $yoyV),
            'prev'   => $prevV,
            'yoyAbs' => $yoyV,
        ),
        'leads'    => $hasGoals ? array(
            'count'  => $conv,
            'mom'    => kpi_delta($conv, $prevC),
            'yoy'    => kpi_delta($conv, $yoyC),
            'prev'   => $prevC,
            'yoyAbs' => $yoyC,
        ) : null,
        'top'      => $top,
        'work'     => kpi_work($pid, $baseD1, $baseD2),
        'stale'    => false,
    );
    $payload = json_encode($out, JSON_UNESCAPED_UNICODE);
    kpi_cache_put($pid, $ckey, $payload); // кэшируем без KPI (он меняется чаще)
    $out['ym']  = $ym;
    $out['kpi'] = seo_kpi_cfg_get($pid, $ym);
    echo json_encode($out, JSON_UNESCAPED_UNICODE);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(array('ok'=>false, 'error'=>'Ошибка сервера: ' . $e->getMessage()), JSON_UNESCAPED_UNICODE);
}
