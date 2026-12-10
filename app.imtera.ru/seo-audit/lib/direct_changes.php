<?php
/**
 * Трекинг изменений в аккаунте Яндекс.Директа: понять, реально ли специалист
 * работает с кампаниями (ставки, ключи, объявления, статусы), или просто пополняет
 * бюджет и забивает. Подход: снимаем "подпись" каждого объекта (кампания, ключ,
 * объявление) и сравниваем с прошлым снимком. Отличие = изменение (добавлено / обновлено
 * / удалено) и пишется в журнал. История копится с момента первого сбора.
 *
 * ВАЖНО: при первом сборе по проекту мы только фиксируем текущее состояние и НЕ пишем
 * массово "добавлено" (иначе журнал раздуется). Реальные изменения считаются с этого дня.
 */
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/direct.php';

function direct_changes_ensure_schema() {
    static $done = false;
    if ($done) return;
    // Текущее состояние объектов (подпись) — для диффа на следующем сборе.
    db()->exec("CREATE TABLE IF NOT EXISTS direct_state (
        project_id INT NOT NULL,
        obj_kind VARCHAR(16) NOT NULL,
        obj_id VARCHAR(40) NOT NULL,
        campaign_id VARCHAR(40) NOT NULL DEFAULT '',
        sig VARCHAR(255) NOT NULL,
        present TINYINT NOT NULL DEFAULT 1,
        updated_at INT NOT NULL,
        PRIMARY KEY (project_id, obj_kind, obj_id),
        KEY idx_proj_camp (project_id, campaign_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    // Журнал изменений — по датам, по типам и действиям.
    db()->exec("CREATE TABLE IF NOT EXISTS direct_changelog (
        id INT AUTO_INCREMENT PRIMARY KEY,
        project_id INT NOT NULL,
        change_date DATE NOT NULL,
        obj_kind VARCHAR(16) NOT NULL,
        obj_id VARCHAR(40) NOT NULL,
        campaign_id VARCHAR(40) NOT NULL DEFAULT '',
        action VARCHAR(10) NOT NULL,
        detail VARCHAR(220) NOT NULL DEFAULT '',
        created_at INT NOT NULL,
        KEY idx_proj_date (project_id, change_date),
        KEY idx_proj_kind (project_id, obj_kind)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    // Когда последний раз собирали изменения по проекту.
    db()->exec("CREATE TABLE IF NOT EXISTS direct_collect_log (
        project_id INT NOT NULL PRIMARY KEY,
        last_run INT NOT NULL,
        note VARCHAR(255) NOT NULL DEFAULT ''
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $done = true;
}

// Когда последний раз собирали по проекту (unix ts или 0).
function direct_changes_last_run($project_id) {
    direct_changes_ensure_schema();
    $st = db()->prepare("SELECT last_run FROM direct_collect_log WHERE project_id=?");
    $st->execute(array((int)$project_id));
    return (int)$st->fetchColumn();
}

// Снять текущий снимок и записать отличия в журнал. $token — OAuth Директа, client_login
// (для аккаунтов представителя) должен быть установлен ВЫЗЫВАЮЩИМ через direct_client_login().
function direct_changes_collect($project_id, $token, $maxCampaigns = 80) {
    direct_changes_ensure_schema();
    $project_id = (int)$project_id;

    // 1. Собираем текущие объекты и их подписи.
    $cur = array();            // "kind|id" => [sig, cid, kind, id, detail]
    $fetched = array();        // какие срезы "kind|campaign_id" успешно получены (для корректного удаления)

    $camps = direct_campaigns($token, false);
    if (isset($camps['error'])) return $camps;
    $fetched['campaign|'] = true;
    $active = array();
    foreach ($camps['campaigns'] as $c) {
        $cid = (string)$c['Id'];
        $budget = isset($c['DailyBudget']) ? json_encode($c['DailyBudget']) : '';
        $sig = (isset($c['State']) ? $c['State'] : '') . '|' . (isset($c['Status']) ? $c['Status'] : '') . '|' . $budget;
        $cur['campaign|' . $cid] = array('sig' => $sig, 'cid' => $cid, 'kind' => 'campaign', 'id' => $cid,
            'detail' => isset($c['Name']) ? $c['Name'] : ('Кампания ' . $cid));
        if (!isset($c['State']) || $c['State'] !== 'ARCHIVED') $active[] = $cid;
    }
    $active = array_slice($active, 0, $maxCampaigns);

    foreach ($active as $cid) {
        // Ключевые фразы со ставками.
        $kw = direct_keywords($token, $cid);
        if (!isset($kw['error'])) {
            $fetched['keyword|' . $cid] = true;
            foreach ($kw['keywords'] as $k) {
                $sig = (string)$k['bid'] . '|' . (isset($k['state']) ? $k['state'] : '');
                $cur['keyword|' . $k['id']] = array('sig' => $sig, 'cid' => $cid, 'kind' => 'keyword',
                    'id' => (string)$k['id'], 'detail' => isset($k['keyword']) ? $k['keyword'] : '');
            }
        }
        // Объявления (подпись по тексту + статус).
        $ad = direct_ads($token, $cid);
        if (!isset($ad['error'])) {
            $fetched['ad|' . $cid] = true;
            foreach ($ad['ads'] as $a) {
                $t = isset($a['TextAd']) ? $a['TextAd'] : array();
                $txt = (isset($t['Title']) ? $t['Title'] : '') . '|' . (isset($t['Title2']) ? $t['Title2'] : '') .
                       '|' . (isset($t['Text']) ? $t['Text'] : '') . '|' . (isset($t['Href']) ? $t['Href'] : '');
                $sig = substr(md5($txt), 0, 16) . '|' . (isset($a['State']) ? $a['State'] : '') . '|' . (isset($a['Status']) ? $a['Status'] : '');
                $cur['ad|' . $a['Id']] = array('sig' => $sig, 'cid' => $cid, 'kind' => 'ad',
                    'id' => (string)$a['Id'], 'detail' => isset($t['Title']) ? $t['Title'] : ('Объявление ' . $a['Id']));
            }
        }
    }

    // 2. Загружаем прошлое состояние.
    $st = db()->prepare("SELECT obj_kind, obj_id, campaign_id, sig, present FROM direct_state WHERE project_id=?");
    $st->execute(array($project_id));
    $stored = array();
    foreach ($st->fetchAll() as $r) $stored[$r['obj_kind'] . '|' . $r['obj_id']] = $r;
    $firstRun = empty($stored);

    $today = date('Y-m-d');
    $now = time();
    $logStmt = db()->prepare("INSERT INTO direct_changelog
        (project_id, change_date, obj_kind, obj_id, campaign_id, action, detail, created_at)
        VALUES (?,?,?,?,?,?,?,?)");
    $upStmt = db()->prepare("INSERT INTO direct_state
        (project_id, obj_kind, obj_id, campaign_id, sig, present, updated_at)
        VALUES (?,?,?,?,?,1,?)
        ON DUPLICATE KEY UPDATE campaign_id=VALUES(campaign_id), sig=VALUES(sig), present=1, updated_at=VALUES(updated_at)");
    $touchStmt = db()->prepare("UPDATE direct_state SET present=1, updated_at=? WHERE project_id=? AND obj_kind=? AND obj_id=?");

    $added = 0; $updated = 0; $removed = 0;

    // 3. Новые и изменённые.
    foreach ($cur as $key => $o) {
        if (!isset($stored[$key])) {
            $upStmt->execute(array($project_id, $o['kind'], $o['id'], $o['cid'], $o['sig'], $now));
            if (!$firstRun) {
                $logStmt->execute(array($project_id, $today, $o['kind'], $o['id'], $o['cid'], 'added', mb_substr($o['detail'], 0, 200), $now));
                $added++;
            }
        } else {
            if ($stored[$key]['sig'] !== $o['sig']) {
                $upStmt->execute(array($project_id, $o['kind'], $o['id'], $o['cid'], $o['sig'], $now));
                $logStmt->execute(array($project_id, $today, $o['kind'], $o['id'], $o['cid'], 'updated', mb_substr($o['detail'], 0, 200), $now));
                $updated++;
            } else {
                $touchStmt->execute(array($now, $project_id, $o['kind'], $o['id']));
            }
            unset($stored[$key]);
        }
    }

    // 4. Удалённые — только в пределах успешно полученных срезов (иначе ошибка API ложно
    //    пометит объекты удалёнными). Кампании получаем всегда, ключи/объявления — по срезу.
    foreach ($stored as $key => $r) {
        if ((int)$r['present'] !== 1) continue;
        $scope = $r['obj_kind'] . '|' . ($r['obj_kind'] === 'campaign' ? '' : $r['campaign_id']);
        if (empty($fetched[$scope])) continue; // срез не получали — не трогаем
        db()->prepare("UPDATE direct_state SET present=0, updated_at=? WHERE project_id=? AND obj_kind=? AND obj_id=?")
            ->execute(array($now, $project_id, $r['obj_kind'], $r['obj_id']));
        if (!$firstRun) {
            $logStmt->execute(array($project_id, $today, $r['obj_kind'], $r['obj_id'], $r['campaign_id'], 'removed', '', $now));
            $removed++;
        }
    }

    db()->prepare("INSERT INTO direct_collect_log (project_id, last_run, note) VALUES (?,?,?)
        ON DUPLICATE KEY UPDATE last_run=VALUES(last_run), note=VALUES(note)")
        ->execute(array($project_id, $now, "a{$added} u{$updated} r{$removed}" . ($firstRun ? ' (first)' : '')));

    return array('added' => $added, 'updated' => $updated, 'removed' => $removed,
        'firstRun' => $firstRun, 'objects' => count($cur));
}

// Сводка изменений за период: сколько добавлено/обновлено/удалено, с разбивкой по типам.
function direct_changes_summary($project_id, $from, $to) {
    direct_changes_ensure_schema();
    $st = db()->prepare("SELECT obj_kind, action, COUNT(*) c
        FROM direct_changelog WHERE project_id=? AND change_date BETWEEN ? AND ?
        GROUP BY obj_kind, action");
    $st->execute(array((int)$project_id, $from, $to));
    $byKind = array(); $added = 0; $updated = 0; $removed = 0; $total = 0;
    foreach ($st->fetchAll() as $r) {
        $c = (int)$r['c']; $total += $c;
        if ($r['action'] === 'added') $added += $c;
        elseif ($r['action'] === 'updated') $updated += $c;
        elseif ($r['action'] === 'removed') $removed += $c;
        $k = $r['obj_kind'];
        if (!isset($byKind[$k])) $byKind[$k] = array('added' => 0, 'updated' => 0, 'removed' => 0);
        $byKind[$k][$r['action']] = $c;
    }
    $last = direct_changes_last_run($project_id);
    return array(
        'total' => $total, 'added' => $added, 'updated' => $updated, 'removed' => $removed,
        'byKind' => $byKind,
        'lastRun' => $last ? date('Y-m-d H:i', $last) : null,
        'tracking' => $last > 0,
    );
}

// Детальный журнал изменений (история) за период: дата, тип объекта, действие, что именно.
function direct_changes_list($project_id, $from, $to, $limit = 300) {
    direct_changes_ensure_schema();
    $limit = max(1, min(1000, (int)$limit));
    $st = db()->prepare("SELECT change_date, obj_kind, action, detail, campaign_id
        FROM direct_changelog WHERE project_id=? AND change_date BETWEEN ? AND ?
        ORDER BY change_date DESC, id DESC LIMIT $limit");
    $st->execute(array((int)$project_id, $from, $to));
    $out = array();
    foreach ($st->fetchAll() as $r) {
        $out[] = array(
            'date' => $r['change_date'],
            'kind' => $r['obj_kind'],
            'action' => $r['action'],
            'detail' => $r['detail'],
            'campaign_id' => $r['campaign_id'],
        );
    }
    return $out;
}
