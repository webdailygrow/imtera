<?php
/**
 * Сводка KPI по Яндекс.Директу для админа агентства.
 * По каждому проекту с подключённым Директом: Бюджет (расход), Заявки (конверсии по целям),
 * CPL (цена заявки) и Обновления (сколько специалист реально менял в аккаунте за период —
 * ставки, ключи, объявления, статусы). Помогает отличить "работает" от "просто льёт бюджет".
 *
 * GET  ?list=1                          → проекты в своде [{id,name,domain}]
 * GET  ?candidates=1                    → проекты с Директом, ещё не в своде
 * GET  ?project=<id>&period=30[&fresh=1]→ строка KPI
 * POST {action:add_project|remove_project, project}
 */
require_once __DIR__ . '/../lib/auth.php';
require_once __DIR__ . '/../lib/projects.php';
require_once __DIR__ . '/../lib/direct.php';
require_once __DIR__ . '/../lib/direct_changes.php';
require_once __DIR__ . '/../lib/direct_kpi_calc.php';

header('Content-Type: application/json; charset=utf-8');

$user = auth_current_user();
if (!$user) { http_response_code(401); echo json_encode(array('ok'=>false,'error'=>'auth required')); exit; }
if (!is_admin_user($user)) { http_response_code(403); echo json_encode(array('ok'=>false,'error'=>'forbidden')); exit; }

// Колонка-флаг "проект в своде Директа". Миграция идемпотентна.
function dkpi_ensure_flag() {
    static $done = false; if ($done) return;
    try { db()->exec("ALTER TABLE projects ADD COLUMN direct_kpi TINYINT NOT NULL DEFAULT 0"); } catch (Exception $e) {}
    $done = true;
}

// Фоновый сбор изменений (после ответа), не чаще раза в ~20 часов, либо по кнопке «Обновить».
function dkpi_bg_collect($pid, $token, $fresh) {
    $need = $fresh || (direct_changes_last_run($pid) < time() - 20 * 3600);
    if (!$need) return;
    if (function_exists('fastcgi_finish_request')) { @fastcgi_finish_request(); }
    @ignore_user_abort(true); @set_time_limit(180);
    try { direct_changes_collect($pid, $token); } catch (Exception $e) { error_log('dkpi collect: ' . $e->getMessage()); }
}

try {
    projects_ensure_schema();
    dkpi_ensure_flag();

    // POST: управление списком свода.
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $body = json_decode(file_get_contents('php://input'), true);
        $action = isset($body['action']) ? $body['action'] : '';
        $pidP   = isset($body['project']) ? (int)$body['project'] : 0;
        if ($pidP <= 0) { http_response_code(400); echo json_encode(array('ok'=>false,'error'=>'no project')); exit; }
        if ($action === 'add_project')    { db()->prepare('UPDATE projects SET direct_kpi=1 WHERE id=?')->execute(array($pidP)); echo json_encode(array('ok'=>true)); exit; }
        if ($action === 'remove_project') { db()->prepare('UPDATE projects SET direct_kpi=0 WHERE id=?')->execute(array($pidP)); echo json_encode(array('ok'=>true)); exit; }
        if ($action === 'set_kpi') {
            // Индивидуальные настройки проекта: цель, сумма, тип источника и параметры Бизнеса.
            $target = isset($body['target']) ? max(0, (int)$body['target']) : 0;
            $sum    = isset($body['sum'])    ? max(0, (float)$body['sum']) : 0;
            $source = (isset($body['source']) && $body['source'] === 'business') ? 'business' : 'direct';
            $fixed  = isset($body['fixed_cost']) ? max(0, (float)$body['fixed_cost']) : 0;
            $utm    = isset($body['utm']) ? substr(trim((string)$body['utm']), 0, 128) : '';
            direct_kpi_cfg_set($pidP, $target, $sum, $source, $fixed, $utm);
            echo json_encode(array('ok'=>true, 'target'=>$target, 'sum'=>$sum, 'source'=>$source, 'fixed_cost'=>$fixed, 'utm'=>$utm)); exit;
        }
        http_response_code(400); echo json_encode(array('ok'=>false,'error'=>'bad action')); exit;
    }

    // Список свода: проекты с подключённым Директом и direct_kpi=1.
    if (isset($_GET['list']) || isset($_GET['candidates'])) {
        $want = isset($_GET['candidates']) ? 0 : 1;
        $st = db()->prepare(
            "SELECT p.id, p.name, p.domain
             FROM projects p
             JOIN project_integrations i ON i.project_id = p.id
                  AND i.provider = 'yandex_direct' AND i.access_token IS NOT NULL
             WHERE p.direct_kpi = ?
             ORDER BY p.sort_order, p.id"
        );
        $st->execute(array($want));
        $rows = array();
        foreach ($st->fetchAll() as $r) {
            $cfg = direct_kpi_cfg_get((int)$r['id']); // индивидуальные настройки KPI проекта
            $rows[] = array('id'=>(int)$r['id'],
                'name'=>($r['name'] !== null && $r['name'] !== '') ? $r['name'] : $r['domain'],
                'domain'=>$r['domain'],
                'target'=>$cfg['target'], 'sum'=>$cfg['sum'],
                'source'=>$cfg['source'], 'fixed_cost'=>$cfg['fixed_cost'], 'utm'=>$cfg['utm']);
        }
        echo json_encode(array('ok'=>true, 'projects'=>$rows), JSON_UNESCAPED_UNICODE);
        exit;
    }

    // Детальная история изменений по проекту за период (журнал правок).
    if (isset($_GET['changes'])) {
        $pidC = isset($_GET['project']) ? (int)$_GET['project'] : 0;
        if ($pidC <= 0) { http_response_code(400); echo json_encode(array('ok'=>false,'error'=>'no project')); exit; }
        $pr = isset($_GET['period']) ? $_GET['period'] : '30';
        $cf = isset($_GET['from']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['from']) ? $_GET['from'] : null;
        $ct = isset($_GET['to'])   && preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['to'])   ? $_GET['to']   : null;
        $rr = period_ranges($pr, $cf, $ct);
        echo json_encode(array('ok'=>true, 'items'=>direct_changes_list($pidC, $rr['d1'], $rr['d2'])), JSON_UNESCAPED_UNICODE);
        exit;
    }

    // KPI по проекту.
    $pid = isset($_GET['project']) ? (int)$_GET['project'] : 0;
    if ($pid <= 0) { http_response_code(400); echo json_encode(array('ok'=>false,'error'=>'no project')); exit; }

    $period = isset($_GET['period']) ? $_GET['period'] : '30';
    $qFrom  = isset($_GET['from']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['from']) ? $_GET['from'] : null;
    $qTo    = isset($_GET['to'])   && preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['to'])   ? $_GET['to']   : null;
    $fresh  = !empty($_GET['fresh']);

    // Полный расчёт строки. Кэш держим сутки, чтобы кабинет открывался без ожидания —
    // ночной крон прогревает кэш свежими данными (см. direct_kpi_warm).
    $json = direct_kpi_build($pid, $period, $qFrom, $qTo, $fresh, 26 * 3600);
    echo $json;

    // Фоновый сбор изменений (строит журнал). Client-Login уже выставлен внутри build для этого проекта.
    $d = json_decode($json, true);
    if (is_array($d) && !empty($d['linked']) && empty($d['error'])) {
        $token = project_get_token($pid, 'yandex_direct');
        if ($token) dkpi_bg_collect($pid, $token, $fresh);
    }

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(array('ok'=>false, 'error'=>'Ошибка сервера: ' . $e->getMessage()), JSON_UNESCAPED_UNICODE);
}
