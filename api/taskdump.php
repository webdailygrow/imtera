<?php
/**
 * Диагностический дамп задач проекта (под защитой INSTALL_TOKEN).
 * GET /api/taskdump.php?token=<INSTALL_TOKEN>&domain=dailygrow.ru[&status=plan]
 * Отдаёт все задачи канбана с полями для анализа. Без изменений в БД.
 */
require_once __DIR__ . '/../lib/db.php';
require_once __DIR__ . '/../lib/projects.php';

header('Content-Type: application/json; charset=utf-8');
$cfg = app_config();
$tok = isset($_GET['token']) ? $_GET['token'] : '';
if (empty($cfg['INSTALL_TOKEN']) || !hash_equals((string)$cfg['INSTALL_TOKEN'], (string)$tok)) {
    http_response_code(403); echo json_encode(array('ok'=>false,'error'=>'forbidden')); exit;
}
// Листинг проектов с числом задач (для поиска нужного project_id)
if (isset($_GET['list'])) {
    $rows = db()->query("SELECT p.id, p.domain, p.name, COUNT(t.id) tasks
        FROM projects p LEFT JOIN project_tasks t ON t.project_id=p.id
        GROUP BY p.id ORDER BY tasks DESC, p.id")->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode(array('ok'=>true, 'projects'=>$rows), JSON_UNESCAPED_UNICODE); exit;
}

$domain = isset($_GET['domain']) ? trim($_GET['domain']) : '';
$pidReq = isset($_GET['project']) ? (int)$_GET['project'] : 0;
if ($domain === '' && !$pidReq) { echo json_encode(array('ok'=>false,'error'=>'no domain/project')); exit; }

if ($pidReq) {
    $pid = $pidReq;
} else {
    $st = db()->prepare('SELECT id FROM projects WHERE domain = ? ORDER BY id LIMIT 1');
    $st->execute(array($domain));
    $row = $st->fetch();
    if (!$row) { echo json_encode(array('ok'=>false,'error'=>'project not found')); exit; }
    $pid = (int)$row['id'];
}

// Смена домена проекта: ?project=<id>&setdomain=<host>
if (isset($_GET['setdomain']) && $_GET['setdomain'] !== '' && $pid) {
    $dom = strtolower(trim($_GET['setdomain']));
    $dom = preg_replace('#^https?://#', '', $dom);
    $dom = preg_replace('#/.*$#', '', $dom);
    $dom = preg_replace('/^www\./', '', $dom);
    if ($dom === '' || strpos($dom, '.') === false) { echo json_encode(array('ok'=>false,'error'=>'bad domain')); exit; }
    $u = db()->prepare('UPDATE projects SET domain=? WHERE id=?');
    $u->execute(array($dom, $pid));
    echo json_encode(array('ok'=>true, 'project'=>$pid, 'domain'=>$dom), JSON_UNESCAPED_UNICODE); exit;
}

// Архивирование задач по типу (напр. все битые): ?archive=broken
if (isset($_GET['archive']) && $_GET['archive'] !== '') {
    $type = $_GET['archive'];
    $u = db()->prepare("UPDATE project_tasks SET status='archived', closed_at=NOW()
                        WHERE project_id=? AND type=? AND status IN ('plan','doing','done')");
    $u->execute(array($pid, $type));
    echo json_encode(array('ok'=>true, 'archived'=>$u->rowCount(), 'type'=>$type), JSON_UNESCAPED_UNICODE); exit;
}

$where = 'project_id = ?'; $args = array($pid);
if (isset($_GET['status']) && $_GET['status'] !== '') { $where .= ' AND status = ?'; $args[] = $_GET['status']; }
$q = db()->prepare("SELECT id, url, type, title, detail, detail2, priority, status, recheck, created_at
                    FROM project_tasks WHERE $where ORDER BY priority ASC, type ASC, id ASC");
$q->execute($args);
$tasks = $q->fetchAll(PDO::FETCH_ASSOC);

// Сводка по типам и приоритетам
$byType = array(); $byStatus = array();
foreach ($tasks as $t) {
    $byType[$t['type']] = (isset($byType[$t['type']]) ? $byType[$t['type']] : 0) + 1;
    $byStatus[$t['status']] = (isset($byStatus[$t['status']]) ? $byStatus[$t['status']] : 0) + 1;
}
echo json_encode(array('ok'=>true, 'project'=>$pid, 'count'=>count($tasks),
    'by_type'=>$byType, 'by_status'=>$byStatus, 'tasks'=>$tasks), JSON_UNESCAPED_UNICODE);
