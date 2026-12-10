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
            type ENUM('tariff','case','objection','faq','persona','note','feature','howto','insight','anomaly','rule') NOT NULL DEFAULT 'note',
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
    // Разовое расширение: новые типы записей (возможности, инструкции, инсайты, аномалии, правила)
    // и единое имя раздела Imtera вместо «ИМТЕРА». Срабатывает один раз, пока в ENUM нет 'feature'.
    $col = db()->query("SHOW COLUMNS FROM kb_entries LIKE 'type'")->fetch(PDO::FETCH_ASSOC);
    if ($col && strpos((string)$col['Type'], "'feature'") === false) {
        db()->exec("ALTER TABLE kb_entries MODIFY type ENUM(" . kb_types_sql() . ") NOT NULL DEFAULT 'note'");
        db()->exec("UPDATE kb_entries SET project='Imtera' WHERE LOWER(project) IN ('имтера','imtera')");
    }
    $done = true;
}

// Все типы записей. Первые шесть: база для продаж; остальные: рабочие знания команды.
function kb_types() {
    return array('tariff','case','objection','faq','persona','note','feature','howto','insight','anomaly','rule');
}
function kb_types_sql() { return "'" . implode("','", kb_types()) . "'"; }

// Имя раздела: «ИМТЕРА» в любом написании приводим к Imtera, чтобы раздел был один.
function kb_project($p) {
    $p = trim((string)$p);
    if ($p === '') return 'DailyGrow';
    $l = function_exists('mb_strtolower') ? mb_strtolower($p, 'UTF-8') : strtolower($p);
    if ($l === 'имтера' || $l === 'imtera') return 'Imtera';
    if ($l === 'dailygrow') return 'DailyGrow';
    return $p;
}

// Список записей с фильтрами. $project/$type/$status — опциональны.
function kb_list($project = '', $type = '', $status = 'active') {
    kb_ensure_schema();
    $where = array(); $args = array();
    if ($project !== '') { $where[] = 'project = ?'; $args[] = kb_project($project); }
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
        if (!isset($out[$p])) { $out[$p] = array_fill_keys(kb_types(), 0); $out[$p]['total'] = 0; }
        $out[$p][$r['type']] = (int)$r['c'];
        $out[$p]['total'] += (int)$r['c'];
    }
    return $out;
}

// Создать или обновить запись. $d: id?, project, type, title, body, price?, meta?, status?
function kb_save($d) {
    kb_ensure_schema();
    $allowedTypes = kb_types();
    $type = in_array(isset($d['type']) ? $d['type'] : '', $allowedTypes, true) ? $d['type'] : 'note';
    $project = kb_project(isset($d['project']) ? $d['project'] : 'DailyGrow');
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

// Одна запись по id (для публичного просмотра по ссылке).
function kb_get($id) {
    kb_ensure_schema();
    $st = db()->prepare('SELECT * FROM kb_entries WHERE id = ? LIMIT 1');
    $st->execute(array((int)$id));
    $r = $st->fetch(PDO::FETCH_ASSOC);
    return $r ? $r : null;
}

// Подпись ссылки «Поделиться»: $kind = 'e' (одна статья, $val = id) или 's' (раздел, $val = имя раздела).
// Считается от секрета приложения; без секрета делиться нельзя (вернёт пустую строку).
function kb_share_key($cfg, $kind, $val) {
    $secret = (string)kb_admin_secret($cfg);
    if ($secret === '') return '';
    return substr(hash_hmac('sha256', 'kb-share|' . $kind . '|' . $val, $secret), 0, 32);
}
function kb_share_ok($cfg, $kind, $val, $key) {
    $good = kb_share_key($cfg, $kind, $val);
    return $good !== '' && is_string($key) && hash_equals($good, $key);
}
// Включённые ссылки: строка в kb_shares есть = доступ по ссылке открыт. По умолчанию ссылок нет, всё закрыто.
function kb_share_schema() {
    static $done = false;
    if ($done) return;
    db()->exec("CREATE TABLE IF NOT EXISTS kb_shares (
        kind CHAR(1) NOT NULL,
        val VARCHAR(190) NOT NULL,
        created_at DATETIME NOT NULL,
        PRIMARY KEY (kind, val)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $done = true;
}
function kb_share_on($kind, $val) {
    kb_share_schema();
    $st = db()->prepare('SELECT 1 FROM kb_shares WHERE kind = ? AND val = ? LIMIT 1');
    $st->execute(array($kind, (string)$val));
    return (bool)$st->fetchColumn();
}
// Переключатель: был закрыт, откроет; был открыт, закроет. Возвращает новое состояние.
function kb_share_toggle($kind, $val) {
    kb_share_schema();
    if (kb_share_on($kind, $val)) {
        db()->prepare('DELETE FROM kb_shares WHERE kind = ? AND val = ?')->execute(array($kind, (string)$val));
        return false;
    }
    db()->prepare('INSERT INTO kb_shares (kind, val, created_at) VALUES (?, ?, NOW())')->execute(array($kind, (string)$val));
    return true;
}
// Все открытые ссылки: array('e' => array(id => 1), 's' => array(раздел => 1)) для подсветки в кабинете.
function kb_share_map() {
    kb_share_schema();
    $out = array('e' => array(), 's' => array());
    foreach (db()->query('SELECT kind, val FROM kb_shares')->fetchAll(PDO::FETCH_ASSOC) as $r) $out[$r['kind']][$r['val']] = 1;
    return $out;
}
// Готовая ссылка для пересылки.
function kb_share_url($cfg, $kind, $val) {
    $key = kb_share_key($cfg, $kind, $val);
    if ($key === '') return '';
    $host = isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : 'app.imtera.ru';
    return 'https://' . $host . '/app/kb_share.php?' . ($kind === 'e' ? 'e=' . (int)$val : 's=' . rawurlencode($val)) . '&k=' . $key;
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
