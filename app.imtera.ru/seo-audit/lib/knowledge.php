<?php
/**
 * Память проекта (самообучение). Единый массив разметок по всем разделам ЛК:
 * пользователь помечает запросы/фразы/советы как «хорошо» / «плохо» либо «исключить»,
 * и это копится в одной таблице на проект. Потом эти данные подмешиваются в ИИ-подбор
 * семантики и генерацию кампаний, чтобы система училась на решениях пользователя.
 *
 * kind — тип сущности: 'keyword' (запрос сайта), 'phrase' (фраза/идея), 'advice' (совет ИИ),
 *        'position' (запрос из позиций), 'minus' (минус-слово) и т.д.
 * verdict — 'good' | 'bad' | 'excluded' (исключить/удалить из работы).
 * section — откуда пометили: 'wordstat' | 'ai' | 'positions' | ...
 */

require_once __DIR__ . '/db.php';

// Самоинициализация схемы (без отдельных миграций)
function knowledge_ensure_schema() {
    static $done = false;
    if ($done) return;
    db()->exec("CREATE TABLE IF NOT EXISTS project_knowledge (
        id INT AUTO_INCREMENT PRIMARY KEY,
        project_id INT NOT NULL,
        kind VARCHAR(24) NOT NULL,
        kval VARCHAR(512) NOT NULL,
        verdict ENUM('good','bad','neutral','excluded') NOT NULL DEFAULT 'good',
        section VARCHAR(24) NOT NULL DEFAULT '',
        note TEXT NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        UNIQUE KEY uniq_pkv (project_id, kind, kval(191)),
        KEY idx_pk (project_id, kind)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    // Идемпотентно расширяем enum (для таблиц, созданных до добавления 'neutral')
    try { db()->exec("ALTER TABLE project_knowledge MODIFY verdict ENUM('good','bad','neutral','excluded') NOT NULL DEFAULT 'good'"); } catch (Throwable $e) {}
    $done = true;
}

// Поставить/обновить пометку (upsert по project_id+kind+kval)
function knowledge_set($project_id, $kind, $value, $verdict, $section = '', $note = null) {
    knowledge_ensure_schema();
    $value = mb_substr(trim((string)$value), 0, 512);
    if ($value === '') return false;
    if (!in_array($verdict, array('good','bad','neutral','excluded'), true)) $verdict = 'good';
    $st = db()->prepare("INSERT INTO project_knowledge (project_id, kind, kval, verdict, section, note)
        VALUES (?,?,?,?,?,?)
        ON DUPLICATE KEY UPDATE verdict=VALUES(verdict), section=VALUES(section), note=VALUES(note)");
    $st->execute(array((int)$project_id, $kind, $value, $verdict, $section, $note));
    return true;
}

// Снять пометку (undo)
function knowledge_unset($project_id, $kind, $value) {
    knowledge_ensure_schema();
    $st = db()->prepare("DELETE FROM project_knowledge WHERE project_id=? AND kind=? AND kval=?");
    $st->execute(array((int)$project_id, $kind, mb_substr(trim((string)$value), 0, 512)));
    return true;
}

// Все пометки проекта (опц. фильтр по kind) как список строк
function knowledge_list($project_id, $kind = null) {
    knowledge_ensure_schema();
    if ($kind) {
        $st = db()->prepare("SELECT kind, kval, verdict, section FROM project_knowledge WHERE project_id=? AND kind=? ORDER BY updated_at DESC");
        $st->execute(array((int)$project_id, $kind));
    } else {
        $st = db()->prepare("SELECT kind, kval, verdict, section FROM project_knowledge WHERE project_id=? ORDER BY updated_at DESC");
        $st->execute(array((int)$project_id));
    }
    return $st->fetchAll();
}

// Свод для подмешивания в ИИ-промты: списки good/bad/excluded по значениям.
// Используется в подборе семантики и генерации кампаний (Этап 2).
function knowledge_for_ai($project_id) {
    $rows = knowledge_list($project_id);
    $out = array('good' => array(), 'bad' => array(), 'excluded' => array());
    foreach ($rows as $r) {
        $v = $r['verdict'];
        if (isset($out[$v])) $out[$v][] = $r['kval'];
    }
    // немного ограничим, чтобы не раздувать промт
    foreach ($out as $k => $v) $out[$k] = array_slice(array_values(array_unique($v)), 0, 120);
    return $out;
}
