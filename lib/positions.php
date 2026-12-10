<?php
/**
 * Трекер позиций в Яндексе на Yandex Search API (тот же ключ/folder, что и Wordstat,
 * роль search-api.webSearch.user). Синхронный веб-поиск /v2/web/search → XML в base64.
 * Позиция = место первой ссылки домена в органической выдаче (top-50).
 */
require_once __DIR__ . '/db.php';

// Ленивое создание таблиц. Идемпотентно.
function positions_ensure_schema() {
    static $done = false;
    if ($done) return;
    $db = db();
    $db->exec(
        'CREATE TABLE IF NOT EXISTS tracked_queries (
            id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
            project_id INT UNSIGNED NOT NULL,
            query      VARCHAR(255) NOT NULL,
            region     VARCHAR(16) NOT NULL DEFAULT "225",
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY uq_tq (project_id, query, region),
            KEY k_tq_project (project_id),
            CONSTRAINT fk_tq_project FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
    );
    $db->exec(
        'CREATE TABLE IF NOT EXISTS positions (
            id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
            project_id INT UNSIGNED NOT NULL,
            query      VARCHAR(255) NOT NULL,
            region     VARCHAR(16) NOT NULL DEFAULT "225",
            pos        INT NULL,
            url        VARCHAR(500) NULL,
            checked_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY k_pos (project_id, query, region, id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
    );
    // Настройки трекера позиций проекта (регион съёма и т.п.)
    $db->exec(
        'CREATE TABLE IF NOT EXISTS project_pos_prefs (
            project_id INT UNSIGNED NOT NULL,
            region     VARCHAR(16) NOT NULL DEFAULT "225",
            PRIMARY KEY (project_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
    );
    // Отложенные задания на съём позиций (async): op_id операции Search API
    $db->exec(
        'CREATE TABLE IF NOT EXISTS position_jobs (
            id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
            project_id INT UNSIGNED NOT NULL,
            query      VARCHAR(255) NOT NULL,
            region     VARCHAR(16) NOT NULL DEFAULT "225",
            domain     VARCHAR(190) NOT NULL,
            op_id      VARCHAR(120) NOT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY k_pj (project_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
    );
    $done = true;
}

// Регион съёма позиций проекта (Яндекс-код региона; 225 = Россия по умолчанию).
function pos_get_region($project_id) {
    positions_ensure_schema();
    $st = db()->prepare('SELECT region FROM project_pos_prefs WHERE project_id = ?');
    $st->execute(array($project_id));
    $r = $st->fetchColumn();
    return $r ? (string)$r : '225';
}

// Сохранить регион проекта и перевести отслеживаемые запросы на него (история начнётся заново).
function pos_set_region($project_id, $region) {
    positions_ensure_schema();
    $region = preg_replace('/\D+/', '', (string)$region);
    if ($region === '') $region = '225';
    db()->prepare('INSERT INTO project_pos_prefs (project_id, region) VALUES (?,?) ON DUPLICATE KEY UPDATE region = VALUES(region)')
        ->execute(array($project_id, $region));
    // Переносим отслеживаемые запросы на новый регион (уникальный ключ учитывает регион)
    db()->prepare('UPDATE IGNORE tracked_queries SET region = ? WHERE project_id = ?')->execute(array($region, $project_id));
    return $region;
}

// Тело запроса к веб-поиску (общее для sync/async). top-100, плоская группировка.
function serp_body($query, $region) {
    $cfg = app_config();
    return array(
        'query'     => array('searchType'=>'SEARCH_TYPE_RU','queryText'=>mb_substr($query,0,400),'fixTypoMode'=>'FIX_TYPO_MODE_OFF','page'=>'0'),
        'groupSpec' => array('groupMode'=>'GROUP_MODE_FLAT','groupsOnPage'=>'100'),
        'region'    => (string)$region,
        'l10N'      => 'LOCALIZATION_RU',
        'folderId'  => $cfg['WORDSTAT_FOLDER_ID'],
        'responseFormat' => 'FORMAT_XML',
    );
}

// Нормализация хоста: убрать www и привести кириллический домен (.рф и т.п.) к punycode,
// потому что Яндекс отдаёт хосты в выдаче именно в punycode (xn--...). Без этого
// домен вида массивдом.рф никогда не совпал бы с xn--80aegosenua.xn--p1ai.
function pos_host_norm($h) {
    $h = preg_replace('#^www\.#', '', strtolower(trim((string)$h)));
    if ($h !== '' && preg_match('/[^\x00-\x7F]/', $h) && function_exists('idn_to_ascii')) {
        $a = @idn_to_ascii($h, 0, defined('INTL_IDNA_VARIANT_UTS46') ? INTL_IDNA_VARIANT_UTS46 : 0);
        if ($a) $h = strtolower($a);
    }
    return $h;
}

// Позиция домена в XML-выдаче: место первой ссылки домена (или его поддомена).
function serp_position_from_xml($xml, $domain) {
    if (!preg_match_all('#<url>(.*?)</url>#s', $xml, $m)) return array('pos'=>null,'url'=>null,'total'=>0);
    $urls = $m[1];
    $dn = pos_host_norm($domain);
    foreach ($urls as $i => $u) {
        $host = parse_url(html_entity_decode($u), PHP_URL_HOST);
        if (!$host) continue;
        $host = pos_host_norm($host);
        if ($host === $dn || substr($host, -strlen('.' . $dn)) === '.' . $dn) {
            return array('pos'=>$i+1, 'url'=>html_entity_decode($u), 'total'=>count($urls));
        }
    }
    return array('pos'=>null, 'url'=>null, 'total'=>count($urls));
}

// Отправить отложенный (async) запрос — дешевле синхронного в ~16 раз. Возвращает op_id.
function yandex_serp_submit($query, $region = '225') {
    $cfg = app_config();
    if (empty($cfg['WORDSTAT_API_KEY']) || empty($cfg['WORDSTAT_FOLDER_ID'])) return array('error'=>'not_configured');
    $ch = curl_init('https://searchapi.api.cloud.yandex.net/v2/web/searchAsync');
    curl_setopt_array($ch, array(
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => json_encode(serp_body($query, $region), JSON_UNESCAPED_UNICODE),
        CURLOPT_HTTPHEADER     => array('Content-Type: application/json', 'Authorization: Api-Key ' . $cfg['WORDSTAT_API_KEY']),
        CURLOPT_TIMEOUT        => 30,
    ));
    $resp = curl_exec($ch);
    $http = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    unset($ch);
    $d = json_decode($resp, true);
    if ($http >= 400 || empty($d['id'])) return array('error'=>'http_'.$http);
    return array('id'=>$d['id']);
}

// Опросить операцию. Возвращает done + xml (когда готово).
function yandex_serp_poll_op($op_id) {
    $cfg = app_config();
    $ch = curl_init('https://operation.api.cloud.yandex.net/operations/' . rawurlencode($op_id));
    curl_setopt_array($ch, array(
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER     => array('Authorization: Api-Key ' . $cfg['WORDSTAT_API_KEY']),
        CURLOPT_TIMEOUT        => 30,
    ));
    $resp = curl_exec($ch);
    $http = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    unset($ch);
    $d = json_decode($resp, true);
    if ($http >= 400 || !is_array($d)) return array('error'=>'http_'.$http);
    if (empty($d['done'])) return array('done'=>false);
    if (!empty($d['response']['rawData'])) return array('done'=>true, 'xml'=>base64_decode($d['response']['rawData']));
    return array('done'=>true, 'xml'=>null, 'error'=>'no_data');
}

// Запрос позиции домена по ключевой фразе через Yandex Search API. top-50.
function yandex_serp_position($query, $domain, $region = '225') {
    $cfg = app_config();
    if (empty($cfg['WORDSTAT_API_KEY']) || empty($cfg['WORDSTAT_FOLDER_ID'])) return array('error' => 'not_configured');
    $body = array(
        'query'     => array('searchType'=>'SEARCH_TYPE_RU','queryText'=>mb_substr($query,0,400),'fixTypoMode'=>'FIX_TYPO_MODE_OFF','page'=>'0'),
        'groupSpec' => array('groupMode'=>'GROUP_MODE_FLAT','groupsOnPage'=>'100'),
        'region'    => (string)$region,
        'l10N'      => 'LOCALIZATION_RU',
        'folderId'  => $cfg['WORDSTAT_FOLDER_ID'],
        'responseFormat' => 'FORMAT_XML',
    );
    $ch = curl_init('https://searchapi.api.cloud.yandex.net/v2/web/search');
    curl_setopt_array($ch, array(
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => json_encode($body, JSON_UNESCAPED_UNICODE),
        CURLOPT_HTTPHEADER     => array('Content-Type: application/json', 'Authorization: Api-Key ' . $cfg['WORDSTAT_API_KEY']),
        CURLOPT_TIMEOUT        => 30,
    ));
    $resp = curl_exec($ch);
    $http = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    unset($ch);
    $d = json_decode($resp, true);
    if ($http >= 400 || empty($d['rawData'])) return array('error' => 'http_' . $http);
    return serp_position_from_xml(base64_decode($d['rawData']), $domain);
}

// Отправить отложенные задания на съём позиций (для трекнутых запросов или переданных). Возвращает число.
function pos_submit($project_id, $domain, $queries = null) {
    positions_ensure_schema();
    $region = pos_get_region($project_id);
    if ($queries === null) {
        $queries = array();
        foreach (pos_tracked($project_id) as $r) $queries[] = $r['query'];
    }
    $ins = db()->prepare('INSERT INTO position_jobs (project_id, query, region, domain, op_id) VALUES (?,?,?,?,?)');
    $n = 0;
    foreach ($queries as $q) {
        $q = trim((string)$q);
        if ($q === '') continue;
        $s = yandex_serp_submit($q, $region);
        if (isset($s['error'])) continue;
        $ins->execute(array($project_id, mb_substr($q,0,255), $region, $domain, $s['id']));
        $n++;
    }
    return $n;
}

// Опросить отложенные задания, сохранить готовые позиции. $project_id=null → все проекты (для крона).
function pos_poll($project_id = null) {
    positions_ensure_schema();
    $sql = 'SELECT * FROM position_jobs';
    $args = array();
    if ($project_id !== null) { $sql .= ' WHERE project_id = ?'; $args[] = $project_id; }
    $sql .= ' ORDER BY id LIMIT 300';
    $st = db()->prepare($sql);
    $st->execute($args);
    $rows = $st->fetchAll();
    $insPos = db()->prepare('INSERT INTO positions (project_id, query, region, pos, url) VALUES (?,?,?,?,?)');
    $del = db()->prepare('DELETE FROM position_jobs WHERE id = ?');
    $done = 0; $pending = 0;
    foreach ($rows as $j) {
        $r = yandex_serp_poll_op($j['op_id']);
        if (isset($r['error'])) { $del->execute(array($j['id'])); continue; } // сбойное задание убираем
        if (empty($r['done'])) { $pending++; continue; }
        if (!empty($r['xml'])) {
            $p = serp_position_from_xml($r['xml'], $j['domain']);
            $insPos->execute(array($j['project_id'], $j['query'], $j['region'], $p['pos'], $p['url'] ? mb_substr($p['url'],0,500) : null));
        }
        $del->execute(array($j['id']));
        $done++;
    }
    return array('done'=>$done, 'pending'=>$pending);
}

// Список отслеживаемых запросов проекта.
function pos_tracked($project_id) {
    positions_ensure_schema();
    $st = db()->prepare('SELECT query, region FROM tracked_queries WHERE project_id = ? ORDER BY id');
    $st->execute(array($project_id));
    return $st->fetchAll();
}

// Добавить запросы в отслеживание (дубликаты игнорируются).
function pos_add($project_id, $queries, $region = null) {
    positions_ensure_schema();
    if ($region === null) $region = pos_get_region($project_id); // регион проекта по умолчанию
    $st = db()->prepare('INSERT IGNORE INTO tracked_queries (project_id, query, region) VALUES (?,?,?)');
    $n = 0;
    foreach ($queries as $q) {
        $q = trim((string)$q);
        if ($q === '') continue;
        $st->execute(array($project_id, mb_substr($q, 0, 255), $region));
        $n++;
    }
    return $n;
}

// Удалить запрос из отслеживания (и его историю).
function pos_remove($project_id, $query, $region = '225') {
    positions_ensure_schema();
    db()->prepare('DELETE FROM tracked_queries WHERE project_id = ? AND query = ? AND region = ?')->execute(array($project_id, $query, $region));
    db()->prepare('DELETE FROM positions WHERE project_id = ? AND query = ? AND region = ?')->execute(array($project_id, $query, $region));
}

// Проверить позицию одного запроса сейчас и сохранить в историю.
function pos_check_one($project_id, $domain, $query, $region = '225') {
    positions_ensure_schema();
    $r = yandex_serp_position($query, $domain, $region);
    if (isset($r['error'])) return $r;
    $st = db()->prepare('INSERT INTO positions (project_id, query, region, pos, url) VALUES (?,?,?,?,?)');
    $st->execute(array($project_id, mb_substr($query,0,255), $region, $r['pos'], $r['url'] ? mb_substr($r['url'],0,500) : null));
    return $r;
}

// История и последние значения по всем отслеживаемым запросам.
function pos_list($project_id) {
    positions_ensure_schema();
    $tracked = pos_tracked($project_id);
    $hSt = db()->prepare('SELECT pos, url, checked_at FROM positions WHERE project_id = ? AND query = ? AND region = ? ORDER BY id DESC LIMIT 10');
    $out = array();
    foreach ($tracked as $t) {
        $hSt->execute(array($project_id, $t['query'], $t['region']));
        $hist = $hSt->fetchAll();
        $latest = isset($hist[0]) ? $hist[0] : null;
        $prev   = isset($hist[1]) ? $hist[1] : null;
        $spark = array();
        foreach (array_reverse($hist) as $h) $spark[] = $h['pos'] !== null ? (int)$h['pos'] : null;
        $out[] = array(
            'query'   => $t['query'],
            'region'  => $t['region'],
            'pos'     => $latest ? ($latest['pos'] !== null ? (int)$latest['pos'] : null) : null,
            'prev'    => $prev ? ($prev['pos'] !== null ? (int)$prev['pos'] : null) : null,
            'url'     => $latest ? $latest['url'] : null,
            'checked' => $latest ? $latest['checked_at'] : null,
            'spark'   => $spark,
        );
    }
    return $out;
}

// Матрица позиций: строки — отслеживаемые запросы, столбцы — даты съёмов (последние $limit,
// новые первыми). В ячейке — лучшая (минимальная) позиция за день и дельта к предыдущему съёму
// запроса (>0 — рост, позиция уменьшилась). Формат как в Топвизоре.
function pos_matrix($project_id, $limit = 8, $from = null, $to = null) {
    positions_ensure_schema();
    $region = pos_get_region($project_id);
    $limit = max(1, min(60, (int)$limit));
    // Даты съёмов по дню, новые первыми; при заданном диапазоне ограничиваем датами периода
    $sql = 'SELECT DISTINCT DATE(checked_at) d FROM positions WHERE project_id=? AND region=?';
    $args = array($project_id, $region);
    if ($from) { $sql .= ' AND DATE(checked_at) >= ?'; $args[] = $from; }
    if ($to)   { $sql .= ' AND DATE(checked_at) <= ?'; $args[] = $to; }
    $sql .= ' ORDER BY d DESC LIMIT ' . $limit;
    $dSt = db()->prepare($sql);
    $dSt->execute($args);
    $dates = array();
    foreach ($dSt->fetchAll() as $r) $dates[] = $r['d'];
    $tracked = pos_tracked($project_id);
    // Последний известный URL (страница сайта) по каждому запросу — показываем рядом с запросом.
    $urlMap = array();
    $uSt = db()->prepare('SELECT p.query, p.url FROM positions p
                          JOIN (SELECT query, MAX(id) mid FROM positions
                                WHERE project_id=? AND region=? AND url IS NOT NULL AND url <> ""
                                GROUP BY query) m ON m.mid = p.id');
    $uSt->execute(array($project_id, $region));
    foreach ($uSt->fetchAll() as $r) $urlMap[$r['query']] = $r['url'];
    $posSt = db()->prepare('SELECT DATE(checked_at) d, MIN(pos) pos FROM positions
                            WHERE project_id=? AND region=? AND query=? AND pos IS NOT NULL
                            GROUP BY DATE(checked_at)');
    $rows = array();
    foreach ($tracked as $t) {
        $posSt->execute(array($project_id, $region, $t['query']));
        $byDate = array();
        foreach ($posSt->fetchAll() as $r) $byDate[$r['d']] = (int)$r['pos'];
        $cells = array();
        $cnt = count($dates);
        foreach ($dates as $i => $d) {
            $pos = isset($byDate[$d]) ? $byDate[$d] : null;
            $prev = null;
            for ($j = $i + 1; $j < $cnt; $j++) { if (isset($byDate[$dates[$j]])) { $prev = $byDate[$dates[$j]]; break; } }
            $delta = ($pos !== null && $prev !== null) ? ($prev - $pos) : null;
            $cells[] = array('pos' => $pos, 'delta' => $delta);
        }
        $rows[] = array('query' => $t['query'], 'cells' => $cells,
                        'url' => isset($urlMap[$t['query']]) ? $urlMap[$t['query']] : null);
    }
    // Сортируем по последней известной позиции (лучшие — выше), запросы без позиции — в конец.
    usort($rows, function($a, $b) {
        $pa = null; foreach ($a['cells'] as $c) { if ($c['pos'] !== null) { $pa = $c['pos']; break; } }
        $pb = null; foreach ($b['cells'] as $c) { if ($c['pos'] !== null) { $pb = $c['pos']; break; } }
        if ($pa === null && $pb === null) return 0;
        if ($pa === null) return 1;
        if ($pb === null) return -1;
        return $pa - $pb;
    });
    return array('dates' => $dates, 'rows' => $rows);
}

// Сколько отслеживаемых запросов было в Топ-$limit на дату $date (последний снимок на/до этой
// даты по каждому запросу). Возвращает число или null, если снимков до этой даты ещё нет.
function pos_top_at($project_id, $date, $limit = 10) {
    positions_ensure_schema();
    $region = pos_get_region($project_id);
    $bound = $date . ' 23:59:59';
    $st = db()->prepare(
        'SELECT p.query, p.pos
         FROM positions p
         JOIN (SELECT query, MAX(id) mid FROM positions
               WHERE project_id = ? AND region = ? AND checked_at <= ?
               GROUP BY query) m ON m.mid = p.id'
    );
    $st->execute(array($project_id, $region, $bound));
    $rows = $st->fetchAll();
    if (!$rows) return null;
    $c = 0;
    foreach ($rows as $r) { if ($r['pos'] !== null && (int)$r['pos'] <= $limit) $c++; }
    return $c;
}

// Сводка по бакетам Топ-3/10/50/100: текущие значения и предыдущие (для динамики).
function pos_buckets($items) {
    $c = array('t3'=>0,'t10'=>0,'t50'=>0,'t100'=>0);
    $p = array('t3'=>0,'t10'=>0,'t50'=>0,'t100'=>0);
    foreach ($items as $it) {
        if ($it['pos'] !== null) {
            if ($it['pos']<=3)   $c['t3']++;
            if ($it['pos']<=10)  $c['t10']++;
            if ($it['pos']<=50)  $c['t50']++;
            if ($it['pos']<=100) $c['t100']++;
        }
        if ($it['prev'] !== null) {
            if ($it['prev']<=3)   $p['t3']++;
            if ($it['prev']<=10)  $p['t10']++;
            if ($it['prev']<=50)  $p['t50']++;
            if ($it['prev']<=100) $p['t100']++;
        }
    }
    return array('cur'=>$c, 'prev'=>$p);
}

// Количество запросов в каждом бакете на КОНКРЕТНУЮ дату съёма (учитываем только запросы,
// реально снятые в этот день; лучшая позиция за день). Это то, что просил пользователь —
// виджеты по последнему обновлению, а не по любому снимку за период.
function pos_bucket_counts_on_date($project_id, $region, $date) {
    $st = db()->prepare('SELECT query, MIN(pos) pos FROM positions
                         WHERE project_id=? AND region=? AND DATE(checked_at)=? AND pos IS NOT NULL
                         GROUP BY query');
    $st->execute(array($project_id, $region, $date));
    $c = array('t3'=>0,'t10'=>0,'t50'=>0,'t100'=>0);
    foreach ($st->fetchAll() as $r) {
        $p = (int)$r['pos'];
        if ($p<=3)   $c['t3']++;
        if ($p<=10)  $c['t10']++;
        if ($p<=50)  $c['t50']++;
        if ($p<=100) $c['t100']++;
    }
    return $c;
}

// Сводка по бакетам: текущее значение — по ПОСЛЕДНЕМУ съёму в периоде, сравнение — с предыдущим съёмом.
function pos_buckets_range($project_id, $from, $to) {
    positions_ensure_schema();
    $region = pos_get_region($project_id);
    $st = db()->prepare('SELECT DISTINCT DATE(checked_at) d FROM positions
                         WHERE project_id=? AND region=? AND DATE(checked_at)>=? AND DATE(checked_at)<=?
                         ORDER BY d DESC LIMIT 2');
    $st->execute(array($project_id, $region, $from, $to));
    $dates = array();
    foreach ($st->fetchAll() as $r) $dates[] = $r['d'];
    $empty = array('t3'=>0,'t10'=>0,'t50'=>0,'t100'=>0);
    $cur  = isset($dates[0]) ? pos_bucket_counts_on_date($project_id, $region, $dates[0]) : $empty;
    $prev = isset($dates[1]) ? pos_bucket_counts_on_date($project_id, $region, $dates[1]) : null;
    return array('cur'=>$cur, 'prev'=>$prev,
                 'latest'=>isset($dates[0])?$dates[0]:null, 'prevDate'=>isset($dates[1])?$dates[1]:null);
}

// Ряды динамики по датам съёма: сколько запросов в Топ-3/10/50/100 и средняя позиция.
// Возвращает последние $limit дат (по возрастанию) для графика; при заданном диапазоне — только даты периода.
function pos_history_series($project_id, $limit = 12, $from = null, $to = null) {
    positions_ensure_schema();
    $region = pos_get_region($project_id);
    // На каждую дату и запрос берём лучшую (минимальную) позицию за день.
    $sql = 'SELECT DATE(checked_at) d, query, MIN(pos) pos
         FROM positions WHERE project_id = ? AND region = ? AND pos IS NOT NULL';
    $args = array($project_id, $region);
    if ($from) { $sql .= ' AND DATE(checked_at) >= ?'; $args[] = $from; }
    if ($to)   { $sql .= ' AND DATE(checked_at) <= ?'; $args[] = $to; }
    $sql .= ' GROUP BY d, query ORDER BY d';
    $st = db()->prepare($sql);
    $st->execute($args);
    $byDate = array();
    foreach ($st->fetchAll() as $r) {
        $d = $r['d'];
        if (!isset($byDate[$d])) $byDate[$d] = array('t3'=>0,'t10'=>0,'t50'=>0,'t100'=>0,'sum'=>0,'n'=>0);
        $pos = (int)$r['pos'];
        if ($pos<=3)   $byDate[$d]['t3']++;
        if ($pos<=10)  $byDate[$d]['t10']++;
        if ($pos<=50)  $byDate[$d]['t50']++;
        if ($pos<=100) $byDate[$d]['t100']++;
        $byDate[$d]['sum'] += $pos; $byDate[$d]['n']++;
    }
    $out = array();
    foreach ($byDate as $d => $v) {
        $out[] = array(
            'date' => $d,
            't3'   => $v['t3'], 't10' => $v['t10'], 't50' => $v['t50'], 't100' => $v['t100'],
            'avg'  => $v['n'] ? round($v['sum'] / $v['n'], 1) : null,
        );
    }
    if (count($out) > $limit) $out = array_slice($out, -$limit);
    return $out;
}
