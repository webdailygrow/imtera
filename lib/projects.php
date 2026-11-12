<?php
/**
 * Проекты: каждый домен пользователя — отдельный проект.
 * К проекту подключаются интеграции (Яндекс Метрика / Вебмастер) для обогащения аналитики.
 * Схема создаётся лениво (CREATE TABLE IF NOT EXISTS) — отдельная миграция не нужна.
 */
require_once __DIR__ . '/db.php';

// Гарантируем наличие таблиц и колонки audits.project_id. Идемпотентно.
function projects_ensure_schema() {
    static $done = false;
    if ($done) return;
    $db = db();
    $db->exec(
        'CREATE TABLE IF NOT EXISTS projects (
            id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
            user_id    INT UNSIGNED NOT NULL,
            domain     VARCHAR(190) NOT NULL,
            name       VARCHAR(190) NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY uq_project (user_id, domain),
            KEY k_project_user (user_id),
            CONSTRAINT fk_project_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
    );
    $db->exec(
        "CREATE TABLE IF NOT EXISTS project_integrations (
            id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
            project_id    INT UNSIGNED NOT NULL,
            provider      ENUM('yandex_metrika','yandex_webmaster','yandex_direct') NOT NULL,
            ext_id        VARCHAR(190) NULL,          -- counter_id (Метрика) / host_id (Вебмастер)
            access_token  TEXT NULL,
            refresh_token TEXT NULL,
            token_expires DATETIME NULL,
            meta          JSON NULL,
            created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY uq_integration (project_id, provider),
            KEY k_int_project (project_id),
            CONSTRAINT fk_int_project FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );
    // Колонка audits.project_id — добавляем, если её ещё нет
    $col = $db->query(
        "SELECT COUNT(*) c FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'audits' AND COLUMN_NAME = 'project_id'"
    )->fetch();
    if ($col && (int)$col['c'] === 0) {
        $db->exec('ALTER TABLE audits ADD COLUMN project_id INT UNSIGNED NULL AFTER user_id, ADD KEY k_audit_project (project_id)');
    }
    // Колонка projects.sort_order — порядок проектов в списке (ручное перетаскивание)
    $so = $db->query(
        "SELECT COUNT(*) c FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'projects' AND COLUMN_NAME = 'sort_order'"
    )->fetch();
    if ($so && (int)$so['c'] === 0) {
        $db->exec('ALTER TABLE projects ADD COLUMN sort_order INT NOT NULL DEFAULT 0 AFTER name, ADD KEY k_project_sort (user_id, sort_order)');
    }
    // Колонка projects.seo_kpi — проект включён в свод KPI SEO (ручной список агентства)
    $sk = $db->query(
        "SELECT COUNT(*) c FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'projects' AND COLUMN_NAME = 'seo_kpi'"
    )->fetch();
    if ($sk && (int)$sk['c'] === 0) {
        $db->exec('ALTER TABLE projects ADD COLUMN seo_kpi TINYINT NOT NULL DEFAULT 0 AFTER sort_order, ADD KEY k_project_seokpi (seo_kpi)');
    }
    // Домен делаем необязательным: название проекта произвольное, адрес берётся из Метрики/Вебмастера
    // (NULL разрешён, в UNIQUE(user_id, domain) несколько NULL не конфликтуют).
    $dnul = $db->query(
        "SELECT IS_NULLABLE n FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'projects' AND COLUMN_NAME = 'domain'"
    )->fetch();
    if ($dnul && $dnul['n'] === 'NO') {
        $db->exec('ALTER TABLE projects MODIFY domain VARCHAR(190) NULL');
    }
    // Миграция ENUM provider: добавляем yandex_direct, если его ещё нет в типе колонки
    $pc = $db->query(
        "SELECT COLUMN_TYPE t FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'project_integrations' AND COLUMN_NAME = 'provider'"
    )->fetch();
    if ($pc && (strpos($pc['t'], 'yandex_direct') === false || strpos($pc['t'], 'flexbe') === false)) {
        $db->exec("ALTER TABLE project_integrations MODIFY provider ENUM('yandex_metrika','yandex_webmaster','yandex_direct','flexbe') NOT NULL");
    }
    $done = true;
}

// Нормализуем домен: без схемы, www и завершающего слэша, в нижнем регистре.
function project_norm_domain($domain) {
    $d = strtolower(trim((string)$domain));
    $d = preg_replace('#^https?://#', '', $d);
    $d = preg_replace('#^www\.#', '', $d);
    $d = preg_replace('#/.*$#', '', $d);
    return $d;
}

// Находим или создаём проект по домену. Возвращает id проекта.
function project_upsert($user_id, $domain, $name = null) {
    projects_ensure_schema();
    $domain = project_norm_domain($domain);
    if (!$domain) return null;
    $db = db();
    $st = $db->prepare('SELECT id FROM projects WHERE user_id = ? AND domain = ?');
    $st->execute(array($user_id, $domain));
    $row = $st->fetch();
    if ($row) return (int)$row['id'];
    $st = $db->prepare('INSERT INTO projects (user_id, domain, name) VALUES (?,?,?)');
    $st->execute(array($user_id, $domain, $name ?: $domain));
    return (int)$db->lastInsertId();
}

// Создать проект с произвольным названием. Адрес (домен) опционален — подтянется из Метрики/Вебмастера.
function project_create($user_id, $name, $domain = null) {
    projects_ensure_schema();
    $name = trim((string)$name);
    if ($name === '') $name = 'Новый проект';
    $domain = project_norm_domain($domain);
    $db = db();
    // Если домен задан и такой проект уже есть — не плодим дубли, возвращаем существующий
    if ($domain !== '') {
        $st = $db->prepare('SELECT id FROM projects WHERE user_id = ? AND domain = ?');
        $st->execute(array($user_id, $domain));
        $r = $st->fetch();
        if ($r) return (int)$r['id'];
    }
    $st = $db->prepare('INSERT INTO projects (user_id, domain, name) VALUES (?,?,?)');
    $st->execute(array($user_id, $domain !== '' ? $domain : null, mb_substr($name, 0, 190)));
    return (int)$db->lastInsertId();
}

// Переименовать проект (произвольное название, не влияет на адрес).
function project_rename($user_id, $id, $name) {
    projects_ensure_schema();
    $name = trim((string)$name);
    if ($name === '') return false;
    $st = db()->prepare('UPDATE projects SET name = ? WHERE id = ? AND user_id = ?');
    $st->execute(array(mb_substr($name, 0, 190), (int)$id, $user_id));
    return true;
}

// Задать/сменить адрес сайта проекта вручную. Пустая строка очищает адрес (NULL).
// Возвращает ['ok'=>true,'domain'=>...] или ['error'=>'domain_taken'].
function project_set_domain($user_id, $id, $domain) {
    projects_ensure_schema();
    $domain = project_norm_domain($domain);
    $val = $domain !== '' ? $domain : null;
    if ($val !== null) {
        $st = db()->prepare('SELECT id FROM projects WHERE user_id = ? AND domain = ? AND id <> ?');
        $st->execute(array($user_id, $val, (int)$id));
        if ($st->fetch()) return array('error' => 'domain_taken');
    }
    $st = db()->prepare('UPDATE projects SET domain = ? WHERE id = ? AND user_id = ?');
    $st->execute(array($val, (int)$id, $user_id));
    return array('ok' => true, 'domain' => $val);
}

// Подтянуть адрес из интеграции, если у проекта он пуст или записан как имя (без точки).
// Не затирает уже корректный домен и не создаёт дубль с другим проектом. Возвращает итоговый домен.
function project_autofill_domain($user_id, $project_id, $addr) {
    projects_ensure_schema();
    $p = db()->prepare('SELECT domain FROM projects WHERE id = ? AND user_id = ?');
    $p->execute(array($project_id, $user_id));
    $row = $p->fetch();
    if (!$row) return null;
    $cur = (string)$row['domain'];
    // Трогаем только если адрес пуст или не похож на домен (имя вместо адреса)
    if ($cur !== '' && strpos($cur, '.') !== false) return $cur;
    $cand = project_norm_domain($addr);
    if ($cand === '' || strpos($cand, '.') === false) return $cur;
    // Не плодим дубль, если такой домен уже у другого проекта этого пользователя
    $chk = db()->prepare('SELECT id FROM projects WHERE user_id = ? AND domain = ? AND id <> ?');
    $chk->execute(array($user_id, $cand, $project_id));
    if ($chk->fetch()) return $cur;
    db()->prepare('UPDATE projects SET domain = ? WHERE id = ?')->execute(array($cand, $project_id));
    return $cand;
}

// Привязываем аудит к проекту (создаёт проект при необходимости).
function project_attach_audit($user_id, $domain, $audit_id) {
    if (!$user_id || !$audit_id) return;
    $pid = project_upsert($user_id, $domain);
    if (!$pid) return;
    $st = db()->prepare('UPDATE audits SET project_id = ? WHERE id = ? AND user_id = ?');
    $st->execute(array($pid, $audit_id, $user_id));
}

// Список проектов пользователя с агрегатами и статусом интеграций.
// Без GROUP BY и строковых литералов в SQL — безопасно для MySQL 5.7 (ONLY_FULL_GROUP_BY / ANSI_QUOTES).
function projects_list($user_id) {
    projects_ensure_schema();
    $st = db()->prepare(
        'SELECT p.id, p.domain, p.name, p.created_at,
                (SELECT COUNT(*) FROM audits a WHERE a.project_id = p.id) AS audits_count,
                (SELECT MAX(a.created_at) FROM audits a WHERE a.project_id = p.id) AS last_audit_at,
                (SELECT a2.score FROM audits a2 WHERE a2.project_id = p.id ORDER BY a2.id DESC LIMIT 1) AS last_score,
                (SELECT COUNT(*) FROM project_integrations pi WHERE pi.project_id = p.id AND pi.provider = ?) AS has_metrika,
                (SELECT COUNT(*) FROM project_integrations pi WHERE pi.project_id = p.id AND pi.provider = ?) AS has_webmaster,
                (SELECT COUNT(*) FROM project_integrations pi WHERE pi.project_id = p.id AND pi.provider = ?) AS has_direct
         FROM projects p
         WHERE p.user_id = ?
         ORDER BY p.sort_order ASC, p.id DESC'
    );
    $st->execute(array('yandex_metrika', 'yandex_webmaster', 'yandex_direct', $user_id));
    $rows = $st->fetchAll();

    // Источник балла: полный аудит ('audit') или предварительный по обходу ('crawl').
    // Если полного аудита ещё нет, подставляем среднее по страницам из последнего обхода.
    require_once __DIR__ . '/site_crawl.php';
    foreach ($rows as &$r) {
        if ($r['last_score'] !== null && $r['last_score'] !== '') {
            $r['score_src'] = 'audit';
        } else {
            $cs = crawl_project_score((int)$r['id']);
            $r['last_score'] = $cs; // null, если обхода тоже нет
            $r['score_src'] = ($cs !== null) ? 'crawl' : null;
        }
    }
    unset($r);
    return $rows;
}

// Сохранить ручной порядок проектов пользователя (массив id в нужном порядке).
function projects_reorder($user_id, $ids) {
    projects_ensure_schema();
    if (!is_array($ids) || !$ids) return 0;
    $db = db();
    $st = $db->prepare('UPDATE projects SET sort_order = ? WHERE id = ? AND user_id = ?');
    $n = 0;
    foreach (array_values($ids) as $i => $pid) {
        $st->execute(array((int)$i, (int)$pid, $user_id));
        $n++;
    }
    return $n;
}

// Один проект (с проверкой владельца).
function project_get($id, $user_id) {
    projects_ensure_schema();
    $st = db()->prepare('SELECT * FROM projects WHERE id = ? AND user_id = ?');
    $st->execute(array($id, $user_id));
    return $st->fetch();
}

// Интеграции проекта: массив provider => row.
function project_integrations($project_id) {
    projects_ensure_schema();
    $st = db()->prepare('SELECT * FROM project_integrations WHERE project_id = ?');
    $st->execute(array($project_id));
    $out = array();
    foreach ($st->fetchAll() as $r) $out[$r['provider']] = $r;
    return $out;
}

// Возвращает действующий access-токен интеграции, обновляя его по refresh при истечении.
function project_get_token($project_id, $provider) {
    require_once __DIR__ . '/yandex.php';
    $ints = project_integrations($project_id);
    if (empty($ints[$provider])) return null;
    $row = $ints[$provider];
    $expired = $row['token_expires'] && strtotime($row['token_expires']) < time() + 60;
    if ($expired && !empty($row['refresh_token'])) {
        $tok = yandex_refresh_token($row['refresh_token']);
        if (!empty($tok['access_token'])) {
            $expires = !empty($tok['expires_in']) ? date('Y-m-d H:i:s', time() + (int)$tok['expires_in']) : null;
            project_integration_set($project_id, $provider, array(
                'access_token'  => $tok['access_token'],
                'refresh_token' => isset($tok['refresh_token']) ? $tok['refresh_token'] : $row['refresh_token'],
                'token_expires' => $expires,
            ));
            return $tok['access_token'];
        }
        // Если Яндекс ответил, что токен отозван/недействителен — нужен реконнект (возвращаем null).
        // Если это временный сбой сети (bad_response) — отдаём старый токен, попробуем обновить позже.
        $err = isset($tok['error']) ? $tok['error'] : '';
        if (in_array($err, array('invalid_grant','invalid_token','unauthorized_client','invalid_client','invalid_request'), true)) {
            return null;
        }
    }
    return $row['access_token'];
}

// Сливаем поля в JSON-meta интеграции, не затирая остальные (домены, цели, user_id и т.п.).
function project_integration_meta_merge($project_id, $provider, $patch) {
    $ints = project_integrations($project_id);
    $meta = array();
    if (!empty($ints[$provider]['meta'])) {
        $d = json_decode($ints[$provider]['meta'], true);
        if (is_array($d)) $meta = $d;
    }
    foreach ($patch as $k => $v) $meta[$k] = $v;
    project_integration_set($project_id, $provider, array('meta' => json_encode($meta, JSON_UNESCAPED_UNICODE)));
    return $meta;
}

// Сохраняем/обновляем интеграцию (токены после OAuth, выбранный счётчик/хост).
// Полностью отвязать интеграцию провайдера от проекта (удалить токены и привязку)
function project_integration_delete($project_id, $provider) {
    projects_ensure_schema();
    $st = db()->prepare('DELETE FROM project_integrations WHERE project_id = ? AND provider = ?');
    $st->execute(array((int)$project_id, $provider));
    return true;
}
function project_integration_set($project_id, $provider, $data) {
    projects_ensure_schema();
    $existing = db()->prepare('SELECT id FROM project_integrations WHERE project_id = ? AND provider = ?');
    $existing->execute(array($project_id, $provider));
    $row = $existing->fetch();
    $fields = array('ext_id','access_token','refresh_token','token_expires','meta');
    if ($row) {
        $set = array(); $vals = array();
        foreach ($fields as $f) { if (array_key_exists($f, $data)) { $set[] = "$f = ?"; $vals[] = $data[$f]; } }
        if (!$set) return (int)$row['id'];
        $vals[] = $row['id'];
        $st = db()->prepare('UPDATE project_integrations SET ' . implode(', ', $set) . ' WHERE id = ?');
        $st->execute($vals);
        return (int)$row['id'];
    }
    $st = db()->prepare('INSERT INTO project_integrations (project_id, provider, ext_id, access_token, refresh_token, token_expires, meta)
                         VALUES (?,?,?,?,?,?,?)');
    $st->execute(array(
        $project_id, $provider,
        isset($data['ext_id']) ? $data['ext_id'] : null,
        isset($data['access_token']) ? $data['access_token'] : null,
        isset($data['refresh_token']) ? $data['refresh_token'] : null,
        isset($data['token_expires']) ? $data['token_expires'] : null,
        isset($data['meta']) ? $data['meta'] : null,
    ));
    return (int)db()->lastInsertId();
}
