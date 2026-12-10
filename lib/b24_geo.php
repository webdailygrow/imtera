<?php
/**
 * Гео-аналитика по заказам Битрикс24 (read-only): регион контрагента сделки.
 * Регион берём из адреса реквизита компании (или контакта, если компании нет),
 * кэшируем по контрагенту, затем агрегируем выигранные сделки по регионам.
 */
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/b24.php';
require_once __DIR__ . '/b24_products.php'; // ради b24p_ensure_schema / b24_sync_state и depth-хелперов

function b24g_ensure_schema() {
    static $done = false; if ($done) return; $done = true;
    db()->exec(
        "CREATE TABLE IF NOT EXISTS b24_deal_region (
            project_id INT NOT NULL,
            deal_id    INT NOT NULL,
            region     VARCHAR(160) NOT NULL DEFAULT '',
            amount     DECIMAL(16,2) NOT NULL DEFAULT 0,
            deal_date  DATE NULL,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (project_id, deal_id),
            KEY k_proj_date (project_id, deal_date)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    );
    db()->exec(
        "CREATE TABLE IF NOT EXISTS b24_entity_region (
            project_id  INT NOT NULL,
            entity_type TINYINT NOT NULL,
            entity_id   INT NOT NULL,
            region      VARCHAR(160) NOT NULL DEFAULT '',
            updated_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (project_id, entity_type, entity_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    );
}

// Нормализация региона: приоритет PROVINCE (область/город фед. значения), иначе CITY.
function b24g_norm_region($prov, $city) {
    $r = trim((string)$prov);
    if ($r === '') $r = trim((string)$city);
    if ($r === '') return '';
    // Убираем маркер города «г»/«город» в начале или конце: «Москва г.» и «г Москва» → «Москва»
    $r = preg_replace('~(^|\s)(г|гор|город)\.?(?=\s|$)~ui', ' ', $r);
    // Единый вид для областей/республик/краёв (с точкой и без)
    $r = preg_replace('~\s*\bобл\.?\b~ui', ' обл', $r);
    $r = preg_replace('~\s*\bобласть\b~ui', ' обл', $r);
    $r = preg_replace('~\s*\bресп\.?\b~ui', ' Респ', $r);
    $r = preg_replace('~\s*\bреспублика\b~ui', ' Респ', $r);
    $r = preg_replace('~\s*\bкрай\b~ui', ' край', $r);
    $r = preg_replace('~\s+~u', ' ', trim($r));
    // Приводим первую букву к верхнему регистру
    if ($r !== '' && function_exists('mb_strtoupper')) $r = mb_strtoupper(mb_substr($r, 0, 1, 'UTF-8'), 'UTF-8') . mb_substr($r, 1, null, 'UTF-8');
    return $r;
}

// Разрешение регионов для списка контрагентов [[type,id], ...] с кэшированием.
function b24g_resolve_entities($project_id, $base, $entities) {
    b24g_ensure_schema();
    // что уже в кэше
    $need = array();
    foreach ($entities as $e) {
        $st = db()->prepare("SELECT region FROM b24_entity_region WHERE project_id=? AND entity_type=? AND entity_id=?");
        $st->execute(array((int)$project_id, (int)$e[0], (int)$e[1]));
        if ($st->fetchColumn() === false) $need[$e[0] . ':' . $e[1]] = $e;
    }
    $need = array_values($need);
    $save = db()->prepare("INSERT INTO b24_entity_region (project_id,entity_type,entity_id,region) VALUES (?,?,?,?)
                           ON DUPLICATE KEY UPDATE region=VALUES(region)");
    foreach (array_chunk($need, 50) as $chunk) {
        // 1) реквизиты контрагентов
        $cmds = array();
        foreach ($chunk as $e) {
            $cmds['e' . $e[0] . '_' . $e[1]] = 'crm.requisite.list?filter[ENTITY_TYPE_ID]=' . (int)$e[0] . '&filter[ENTITY_ID]=' . (int)$e[1] . '&select[]=ID';
        }
        $b = b24_batch($base, $cmds);
        // Если вызов не прошёл (лимит/ошибка) — НЕ кешируем «Не указан», оставляем на следующий сбор.
        if (!isset($b['result']['result']) || !is_array($b['result']['result'])) { usleep(600000); continue; }
        $res = $b['result']['result'];
        $reqOf = array();   // 'type_id' => [reqId,...]
        $allReq = array();  // reqId => 'type_id'
        foreach ($chunk as $e) {
            $k = 'e' . $e[0] . '_' . $e[1];
            $rows = isset($res[$k]) ? $res[$k] : array();
            $reqOf[$e[0] . ':' . $e[1]] = array();
            if (is_array($rows)) foreach ($rows as $rq) {
                $rid = (int)$rq['ID']; if (!$rid) continue;
                $reqOf[$e[0] . ':' . $e[1]][] = $rid;
                $allReq[$rid] = $e[0] . ':' . $e[1];
            }
        }
        // 2) адреса реквизитов
        $regByReq = array();
        foreach (array_chunk(array_keys($allReq), 50) as $rchunk) {
            $acmds = array();
            foreach ($rchunk as $rid) {
                $acmds['a' . $rid] = 'crm.address.list?filter[ENTITY_TYPE_ID]=8&filter[ENTITY_ID]=' . (int)$rid . '&select[]=CITY&select[]=PROVINCE';
            }
            $ab = b24_batch($base, $acmds);
            $ares = isset($ab['result']['result']) ? $ab['result']['result'] : array();
            foreach ($rchunk as $rid) {
                $rows = isset($ares['a' . $rid]) ? $ares['a' . $rid] : array();
                if (is_array($rows)) foreach ($rows as $ad) {
                    $reg = b24g_norm_region(isset($ad['PROVINCE']) ? $ad['PROVINCE'] : '', isset($ad['CITY']) ? $ad['CITY'] : '');
                    if ($reg !== '') { $regByReq[$rid] = $reg; break; }
                }
            }
        }
        // 3) контрагент → первый непустой регион его реквизитов (кешируем ответ — даже пустой, это валидный факт)
        foreach ($chunk as $e) {
            $reg = '';
            foreach ($reqOf[$e[0] . ':' . $e[1]] as $rid) { if (isset($regByReq[$rid])) { $reg = $regByReq[$rid]; break; } }
            $save->execute(array((int)$project_id, (int)$e[0], (int)$e[1], $reg !== '' ? $reg : 'Не указан'));
        }
        usleep(400000); // лёгкий троттлинг против лимита запросов Б24
    }
    // карта регионов для всех запрошенных
    $map = array();
    foreach ($entities as $e) {
        $st = db()->prepare("SELECT region FROM b24_entity_region WHERE project_id=? AND entity_type=? AND entity_id=?");
        $st->execute(array((int)$project_id, (int)$e[0], (int)$e[1]));
        $v = $st->fetchColumn();
        $map[$e[0] . ':' . $e[1]] = ($v !== false && $v !== '') ? $v : 'Не указан';
    }
    return $map;
}

// Сброс кэша регионов контрагентов (на ручном «Обновить регионы», чтобы перечитать адреса заново).
function b24g_clear_entity_cache($project_id) {
    b24g_ensure_schema();
    db()->prepare("DELETE FROM b24_entity_region WHERE project_id=?")->execute(array((int)$project_id));
}

// Сбор сделок-продаж (выигранные + оплаченные/в работе) с регионом контрагента.
function b24g_sync($project_id, $days = 90, $cap = 6000) {
    b24g_ensure_schema();
    $base = b24_webhook($project_id);
    if (!$base) return array('error' => 'no_webhook');

    $raw = b24_fetch_sale_deals($base, $days, $cap);   // id => [date,amount,company,contact]
    $deals = array();
    foreach ($raw as $id => $d) {
        $comp = (int)$d['company']; $cont = (int)$d['contact'];
        $deals[$id] = array(
            'date'   => $d['date'],
            'amount' => (float)$d['amount'],
            'type'   => $comp > 0 ? 4 : ($cont > 0 ? 3 : 0),
            'ent'    => $comp > 0 ? $comp : $cont,
        );
    }
    if (!$deals) {
        db()->prepare("INSERT INTO b24_sync_state (project_id,kind,last_sync,info) VALUES (?,'geo',NOW(),'сделок 0')
                       ON DUPLICATE KEY UPDATE last_sync=NOW(), info=VALUES(info)")->execute(array((int)$project_id));
        return array('deals' => 0);
    }

    // уникальные контрагенты → регионы
    $ents = array();
    foreach ($deals as $d) { if ($d['type'] && $d['ent']) $ents[$d['type'] . ':' . $d['ent']] = array($d['type'], $d['ent']); }
    $regMap = b24g_resolve_entities($project_id, $base, array_values($ents));

    // Строки сделок, которых больше нет в выборке за период, убираем, чтобы агрегат был чистым.
    $db = db();
    $ins = $db->prepare("INSERT INTO b24_deal_region (project_id,deal_id,region,amount,deal_date) VALUES (?,?,?,?,?)
                          ON DUPLICATE KEY UPDATE region=VALUES(region), amount=VALUES(amount), deal_date=VALUES(deal_date)");
    foreach ($deals as $id => $d) {
        $reg = ($d['type'] && $d['ent'] && isset($regMap[$d['type'] . ':' . $d['ent']])) ? $regMap[$d['type'] . ':' . $d['ent']] : 'Не указан';
        $ins->execute(array((int)$project_id, (int)$id, $reg, $d['amount'], $d['date']));
    }
    db()->prepare("INSERT INTO b24_sync_state (project_id,kind,last_sync,info) VALUES (?,'geo',NOW(),?)
                   ON DUPLICATE KEY UPDATE last_sync=NOW(), info=VALUES(info)")
        ->execute(array((int)$project_id, 'сделок ' . count($deals) . ', регионов ' . count(array_unique($regMap))));
    return array('deals' => count($deals), 'regions' => count(array_unique($regMap)));
}

function b24g_last_sync($project_id) {
    b24g_ensure_schema();
    $st = db()->prepare("SELECT last_sync, info FROM b24_sync_state WHERE project_id=? AND kind='geo'");
    $st->execute(array((int)$project_id));
    return $st->fetch(PDO::FETCH_ASSOC) ?: array('last_sync'=>null, 'info'=>null);
}
function b24g_get_depth($project_id) {
    b24g_ensure_schema();
    $st = db()->prepare("SELECT info FROM b24_sync_state WHERE project_id=? AND kind='geo_depth'");
    $st->execute(array((int)$project_id));
    $v = $st->fetchColumn();
    return $v !== false ? (int)$v : 0;
}
function b24g_set_depth($project_id, $days) {
    db()->prepare("INSERT INTO b24_sync_state (project_id,kind,last_sync,info) VALUES (?,'geo_depth',NOW(),?)
                   ON DUPLICATE KEY UPDATE last_sync=NOW(), info=VALUES(info)")
        ->execute(array((int)$project_id, (string)(int)$days));
}

// Агрегация по регионам за период.
function b24g_aggregate($project_id, $d1, $d2) {
    b24g_ensure_schema();
    $st = db()->prepare(
        "SELECT region, COUNT(*) AS deals, SUM(amount) AS amount
           FROM b24_deal_region
          WHERE project_id=? AND deal_date BETWEEN ? AND ?
          GROUP BY region ORDER BY amount DESC"
    );
    $st->execute(array((int)$project_id, $d1, $d2));
    $rows = array(); $tot = array('deals'=>0, 'amount'=>0.0);
    foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
        $row = array('region'=>$r['region'], 'deals'=>(int)$r['deals'], 'amount'=>(float)$r['amount']);
        $rows[] = $row; $tot['deals'] += $row['deals']; $tot['amount'] += $row['amount'];
    }
    return array('rows'=>$rows, 'totals'=>$tot);
}
