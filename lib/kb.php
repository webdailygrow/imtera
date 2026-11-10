<?php
/**
 * База знаний для продающего чат-бота и менеджеров.
 * Храним по проектам: тарифы, кейсы, возражения, FAQ, заметки.
 * Это источник правды для бота (RAG) и для дашборда в админке.
 * Схема самолечащаяся (CREATE TABLE IF NOT EXISTS), как везде в проекте.
 */
require_once __DIR__ . '/db.php';

function kb_ensure_schema() {
    static $done = false;
    if ($done) return;
    db()->exec(
        "CREATE TABLE IF NOT EXISTS kb_entries (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            project VARCHAR(190) NOT NULL DEFAULT 'DailyGrow',
            type ENUM('tariff','case','objection','faq','persona','note') NOT NULL DEFAULT 'note',
            title VARCHAR(255) NOT NULL,
            body MEDIUMTEXT NULL,
            price VARCHAR(190) NULL,
            meta MEDIUMTEXT NULL,
            status ENUM('active','archived') NOT NULL DEFAULT 'active',
            created_at DATETIME NOT NULL,
            updated_at DATETIME NOT NULL,
            PRIMARY KEY (id),
            KEY k_project (project),
            KEY k_type (type),
            KEY k_status (status)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );
    $done = true;
}

// Список записей с фильтрами. $project/$type/$status — опциональны.
function kb_list($project = '', $type = '', $status = 'active') {
    kb_ensure_schema();
    $where = array(); $args = array();
    if ($project !== '') { $where[] = 'project = ?'; $args[] = $project; }
    if ($type !== '')    { $where[] = 'type = ?';    $args[] = $type; }
    if ($status !== '')  { $where[] = 'status = ?';  $args[] = $status; }
    $sql = 'SELECT * FROM kb_entries';
    if ($where) $sql .= ' WHERE ' . implode(' AND ', $where);
    $sql .= ' ORDER BY project ASC, type ASC, updated_at DESC';
    $st = db()->prepare($sql);
    $st->execute($args);
    return $st->fetchAll(PDO::FETCH_ASSOC);
}

// Сводка по проектам: сколько записей каждого типа.
function kb_summary() {
    kb_ensure_schema();
    $rows = db()->query("SELECT project, type, COUNT(*) c FROM kb_entries WHERE status='active' GROUP BY project, type")->fetchAll(PDO::FETCH_ASSOC);
    $out = array();
    foreach ($rows as $r) {
        $p = $r['project'];
        if (!isset($out[$p])) $out[$p] = array('tariff'=>0,'case'=>0,'objection'=>0,'faq'=>0,'persona'=>0,'note'=>0,'total'=>0);
        $out[$p][$r['type']] = (int)$r['c'];
        $out[$p]['total'] += (int)$r['c'];
    }
    return $out;
}

// Создать или обновить запись. $d: id?, project, type, title, body, price?, meta?, status?
function kb_save($d) {
    kb_ensure_schema();
    $allowedTypes = array('tariff','case','objection','faq','persona','note');
    $type = in_array(isset($d['type']) ? $d['type'] : '', $allowedTypes, true) ? $d['type'] : 'note';
    $project = trim((string)(isset($d['project']) ? $d['project'] : 'DailyGrow'));
    if ($project === '') $project = 'DailyGrow';
    $title = trim((string)(isset($d['title']) ? $d['title'] : ''));
    if ($title === '') return array('ok' => false, 'error' => 'no_title');
    $body  = isset($d['body']) ? (string)$d['body'] : '';
    $price = isset($d['price']) && $d['price'] !== '' ? (string)$d['price'] : null;
    $meta  = isset($d['meta']) && $d['meta'] !== '' ? (string)$d['meta'] : null;
    $status= (isset($d['status']) && $d['status'] === 'archived') ? 'archived' : 'active';
    $id    = isset($d['id']) ? (int)$d['id'] : 0;

    if ($id > 0) {
        $st = db()->prepare("UPDATE kb_entries SET project=?, type=?, title=?, body=?, price=?, meta=?, status=?, updated_at=NOW() WHERE id=?");
        $st->execute(array($project, $type, $title, $body, $price, $meta, $status, $id));
        return array('ok' => true, 'id' => $id);
    }
    $st = db()->prepare("INSERT INTO kb_entries (project, type, title, body, price, meta, status, created_at, updated_at) VALUES (?,?,?,?,?,?,?,NOW(),NOW())");
    $st->execute(array($project, $type, $title, $body, $price, $meta, $status));
    return array('ok' => true, 'id' => (int)db()->lastInsertId());
}

function kb_delete($id) {
    kb_ensure_schema();
    $st = db()->prepare("DELETE FROM kb_entries WHERE id=?");
    $st->execute(array((int)$id));
    return array('ok' => true);
}

// Отдельный токен админки/базы знаний (с фолбэком на INSTALL_TOKEN на период перехода).
function kb_admin_secret($cfg) {
    if (!empty($cfg['ADMIN_TOKEN'])) return $cfg['ADMIN_TOKEN'];
    return isset($cfg['INSTALL_TOKEN']) ? $cfg['INSTALL_TOKEN'] : '';
}
