<?php
/**
 * Товарная аналитика по заказам Битрикс24 (read-only сбор).
 * Тянем выигранные сделки с товарными позициями и складываем построчно в БД,
 * чтобы агрегировать продажи по товарам за любой период.
 */
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/b24.php';

// Схема: одна строка = товарная позиция сделки. Ключ (project_id, line_id) — идемпотентный апсерт.
function b24p_ensure_schema() {
    static $done = false; if ($done) return; $done = true;
    db()->exec(
        "CREATE TABLE IF NOT EXISTS b24_deal_products (
            project_id   INT NOT NULL,
            deal_id      INT NOT NULL,
            line_id      BIGINT NOT NULL,
            product_id   INT NOT NULL DEFAULT 0,
            product_name VARCHAR(255) NOT NULL DEFAULT '',
            qty          DECIMAL(14,3) NOT NULL DEFAULT 0,
            price        DECIMAL(14,2) NOT NULL DEFAULT 0,
            amount       DECIMAL(16,2) NOT NULL DEFAULT 0,
            deal_date    DATE NULL,
            updated_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (project_id, line_id),
            KEY k_proj_date (project_id, deal_date),
            KEY k_proj_prod (project_id, product_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    );
    db()->exec(
        "CREATE TABLE IF NOT EXISTS b24_sync_state (
            project_id INT NOT NULL,
            kind       VARCHAR(32) NOT NULL,
            last_sync  DATETIME NULL,
            info       VARCHAR(255) NULL,
            PRIMARY KEY (project_id, kind)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    );
}

function b24p_last_sync($project_id) {
    b24p_ensure_schema();
    $st = db()->prepare("SELECT last_sync, info FROM b24_sync_state WHERE project_id=? AND kind='products'");
    $st->execute(array((int)$project_id));
    $r = $st->fetch(PDO::FETCH_ASSOC);
    return $r ?: array('last_sync'=>null, 'info'=>null);
}

// Глубина уже собранной истории (в днях) — чтобы при выборе большего периода догрузить из Б24.
function b24p_get_depth($project_id) {
    b24p_ensure_schema();
    $st = db()->prepare("SELECT info FROM b24_sync_state WHERE project_id=? AND kind='products_depth'");
    $st->execute(array((int)$project_id));
    $v = $st->fetchColumn();
    return $v !== false ? (int)$v : 0;
}
function b24p_set_depth($project_id, $days) {
    db()->prepare("INSERT INTO b24_sync_state (project_id,kind,last_sync,info) VALUES (?,'products_depth',NOW(),?)
                   ON DUPLICATE KEY UPDATE last_sync=NOW(), info=VALUES(info)")
        ->execute(array((int)$project_id, (string)(int)$days));
}

function b24p_set_sync($project_id, $info) {
    db()->prepare("INSERT INTO b24_sync_state (project_id,kind,last_sync,info) VALUES (?,'products',NOW(),?)
                   ON DUPLICATE KEY UPDATE last_sync=NOW(), info=VALUES(info)")
        ->execute(array((int)$project_id, substr((string)$info,0,255)));
}

/**
 * Сбор выигранных сделок с товарными позициями за последние $days дней.
 * $cap — максимум сделок за один прогон (чтобы не упереться в таймаут).
 * Возвращает ['deals'=>N, 'lines'=>M] либо ['error'=>...].
 */
function b24p_sync($project_id, $days = 90, $cap = 4000) {
    b24p_ensure_schema();
    $base = b24_webhook($project_id);
    if (!$base) return array('error' => 'no_webhook');

    // Выигранные + оплаченные/в работе сделки (единая логика стадий в b24.php).
    $raw = b24_fetch_sale_deals($base, $days, $cap);
    $dealDates = array();
    foreach ($raw as $id => $d) $dealDates[$id] = $d['date'];
    $ids = array_keys($dealDates);
    if (!$ids) { b24p_set_sync($project_id, 'сделок 0'); return array('deals' => 0, 'lines' => 0); }

    $db = db();
    $ins = $db->prepare("INSERT INTO b24_deal_products
            (project_id,deal_id,line_id,product_id,product_name,qty,price,amount,deal_date)
            VALUES (?,?,?,?,?,?,?,?,?)
            ON DUPLICATE KEY UPDATE product_id=VALUES(product_id), product_name=VALUES(product_name),
                qty=VALUES(qty), price=VALUES(price), amount=VALUES(amount), deal_date=VALUES(deal_date)");

    $lines = 0;
    // Товарные позиции берём пакетами по 50 сделок за один batch.
    foreach (array_chunk($ids, 50) as $chunk) {
        $cmds = array();
        foreach ($chunk as $id) $cmds['d' . $id] = 'crm.deal.productrows.get?id=' . $id;
        $b = b24_batch($base, $cmds);
        $res = isset($b['result']['result']) ? $b['result']['result'] : array();
        foreach ($chunk as $id) {
            $rowsP = isset($res['d' . $id]) ? $res['d' . $id] : array();
            if (!is_array($rowsP)) continue;
            // Чистим прежние строки сделки — на случай изменений состава.
            $db->prepare("DELETE FROM b24_deal_products WHERE project_id=? AND deal_id=?")->execute(array((int)$project_id, $id));
            foreach ($rowsP as $p) {
                $lineId = isset($p['ID']) ? (int)$p['ID'] : 0; if (!$lineId) continue;
                $qty   = isset($p['QUANTITY']) ? (float)$p['QUANTITY'] : 0;
                $price = isset($p['PRICE']) ? (float)$p['PRICE'] : 0;
                $ins->execute(array(
                    (int)$project_id, $id, $lineId,
                    isset($p['PRODUCT_ID']) ? (int)$p['PRODUCT_ID'] : 0,
                    isset($p['PRODUCT_NAME']) ? substr((string)$p['PRODUCT_NAME'],0,255) : '',
                    $qty, $price, round($qty * $price, 2),
                    isset($dealDates[$id]) ? $dealDates[$id] : null,
                ));
                $lines++;
            }
        }
    }
    b24p_set_sync($project_id, 'сделок ' . count($ids) . ', позиций ' . $lines);
    return array('deals' => count($ids), 'lines' => $lines);
}

/**
 * Агрегация продаж по товарам за период [$d1..$d2]. Возвращает топ-$limit + итоги.
 */
function b24p_aggregate($project_id, $d1, $d2, $limit = 150) {
    b24p_ensure_schema();
    $st = db()->prepare(
        "SELECT product_id,
                MAX(product_name) AS name,
                SUM(qty)    AS qty,
                SUM(amount) AS amount,
                COUNT(DISTINCT deal_id) AS deals
           FROM b24_deal_products
          WHERE project_id=? AND deal_date BETWEEN ? AND ?
          GROUP BY product_id
          ORDER BY amount DESC
          LIMIT " . (int)$limit
    );
    $st->execute(array((int)$project_id, $d1, $d2));
    $rows = $st->fetchAll(PDO::FETCH_ASSOC);

    $tt = db()->prepare(
        "SELECT COALESCE(SUM(amount),0) AS amount, COALESCE(SUM(qty),0) AS qty,
                COUNT(DISTINCT deal_id) AS deals, COUNT(DISTINCT product_id) AS products
           FROM b24_deal_products WHERE project_id=? AND deal_date BETWEEN ? AND ?"
    );
    $tt->execute(array((int)$project_id, $d1, $d2));
    $tot = $tt->fetch(PDO::FETCH_ASSOC) ?: array('amount'=>0,'qty'=>0,'deals'=>0,'products'=>0);

    foreach ($rows as &$r) { $r['qty']=(float)$r['qty']; $r['amount']=(float)$r['amount']; $r['deals']=(int)$r['deals']; $r['product_id']=(int)$r['product_id']; }
    unset($r);
    return array('rows'=>$rows, 'totals'=>array(
        'amount'=>(float)$tot['amount'], 'qty'=>(float)$tot['qty'],
        'deals'=>(int)$tot['deals'], 'products'=>(int)$tot['products']
    ));
}

// Услуга ли это (резка, доставка, снятие фаски и т.п.) — такие строки в товарную аналитику не идут.
function b24p_is_service($name) {
    $n = function_exists('mb_strtolower') ? mb_strtolower((string)$name, 'UTF-8') : strtolower((string)$name);
    $svc = array('доставк','резка','резк','порезк','нарезк','распил','раскрой','фаск','снятие','гибк',
        'сверлен','сверловк','фрезеров','зачистк','склейк','склеив','упаковк','погрузк','разгрузк',
        'монтаж','вырубк','лазерн','гравиров','пригонк','подрезк','работы','работа','услуг','аренд');
    foreach ($svc as $t) { if (mb_strpos($n, $t) !== false) return true; }
    return false;
}

// Категория товара по названию: пять корзин каталога plast.ru + «Прочее».
function b24p_category($name) {
    $n = function_exists('mb_strtolower') ? mb_strtolower((string)$name, 'UTF-8') : strtolower((string)$name);
    $has = function($arr) use ($n) { foreach ($arr as $t) { if (mb_strpos($n, $t) !== false) return true; } return false; };
    if ($has(array('геотекстиль','геотекс','геомембран','геосетк','геоматериал','геокомпозит','геореш','дорнит','габион','бентонит','дренаж'))) return 'Геотекстиль и геоматериалы';
    if ($has(array('ёмкост','емкост','контейнер','резервуар','канистр','септик','бочк','еврокуб','бак '))) return 'Баки, ёмкости, контейнеры';
    if ($has(array('труба','трубк','профиль','профил','пруток','стержень','стержни','уголок','швеллер','штанга'))) return 'Трубы, профиль, пруток, стержни';
    if ($has(array('лист','оргстекло','поликарбонат','монолитн','сотов','псл','hpl','композит','вспенен','акрил','плёнк','пленк','панель','рулон','пнд','пвх','абс','пэт','полипропилен','капролон','фторопласт','полиэтилен','пластик'))) return 'Листовые пластики';
    if ($has(array('ролик','втулк','шестерн','издели','заготовк','фланец','прокладк','шкив','звёздочк','звездочк'))) return 'Изделия для промышленности';
    return 'Прочее';
}

// Товары периода (без услуг), ключ — product_id, с категорией.
function b24p_period_products($project_id, $d1, $d2) {
    b24p_ensure_schema();
    $st = db()->prepare(
        "SELECT product_id, MAX(product_name) AS name, SUM(qty) AS qty,
                SUM(amount) AS amount, COUNT(DISTINCT deal_id) AS deals
           FROM b24_deal_products
          WHERE project_id=? AND deal_date BETWEEN ? AND ?
          GROUP BY product_id"
    );
    $st->execute(array((int)$project_id, $d1, $d2));
    $out = array();
    foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
        $name = (string)$r['name'];
        if (b24p_is_service($name)) continue;               // услуги исключаем
        $out[(int)$r['product_id']] = array(
            'product_id' => (int)$r['product_id'],
            'name'       => $name,
            'qty'        => (float)$r['qty'],
            'amount'     => (float)$r['amount'],
            'deals'      => (int)$r['deals'],
            'cat'        => b24p_category($name),
        );
    }
    return $out;
}

/**
 * Агрегация с группировкой по категориям и сравнением с прошлым периодом.
 * Возвращает categories[] (с items внутри) и totals, у товаров — prev-значения.
 */
function b24p_aggregate_cat($project_id, $d1, $d2, $pd1 = null, $pd2 = null) {
    $cur  = b24p_period_products($project_id, $d1, $d2);
    $prev = ($pd1 && $pd2) ? b24p_period_products($project_id, $pd1, $pd2) : array();

    $order = array('Листовые пластики', 'Трубы, профиль, пруток, стержни',
        'Геотекстиль и геоматериалы', 'Изделия для промышленности', 'Баки, ёмкости, контейнеры', 'Прочее');
    $init = function($name) {
        return array('name'=>$name, 'amount'=>0.0, 'qty'=>0.0, 'deals'=>0, 'products'=>0,
            'prevAmount'=>0.0, 'prevQty'=>0.0, 'items'=>array());
    };
    $cats = array();
    foreach ($cur as $pid => $r) {
        $c = $r['cat'];
        if (!isset($cats[$c])) $cats[$c] = $init($c);
        $p = isset($prev[$pid]) ? $prev[$pid] : null;
        $r['prevAmount'] = $p ? $p['amount'] : null;
        $r['prevQty']    = $p ? $p['qty']    : null;
        $r['prevDeals']  = $p ? $p['deals']  : null;
        $cats[$c]['items'][] = $r;
        $cats[$c]['amount']  += $r['amount'];
        $cats[$c]['qty']     += $r['qty'];
        $cats[$c]['products']++;
    }
    // Сделки по категории — распределённо (один заказ может попасть в несколько категорий),
    // считаем уникальные сделки на категорию, чтобы сумма не превышала общий итог.
    $dq = db()->prepare("SELECT DISTINCT deal_id, product_id FROM b24_deal_products WHERE project_id=? AND deal_date BETWEEN ? AND ?");
    $dq->execute(array((int)$project_id, $d1, $d2));
    $catDeals = array();
    foreach ($dq->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $pid = (int)$row['product_id'];
        if (!isset($cur[$pid])) continue;               // услуги и чужие периоды пропускаем
        $c = $cur[$pid]['cat'];
        if (!isset($catDeals[$c])) $catDeals[$c] = array();
        $catDeals[$c][(int)$row['deal_id']] = 1;
    }
    foreach ($cats as $cn => &$cc) { $cc['deals'] = isset($catDeals[$cn]) ? count($catDeals[$cn]) : 0; }
    unset($cc);
    foreach ($prev as $r) {                                 // прошлые суммы категорий (для дельты категории)
        $c = $r['cat'];
        if (!isset($cats[$c])) continue;
        $cats[$c]['prevAmount'] += $r['amount'];
        $cats[$c]['prevQty']    += $r['qty'];
    }
    foreach ($cats as &$c) {
        usort($c['items'], function($a, $b) { return $b['amount'] <=> $a['amount']; });
    }
    unset($c);
    $list = array();
    foreach ($order as $name) { if (isset($cats[$name])) { $list[] = $cats[$name]; unset($cats[$name]); } }
    usort($cats, function($a, $b) { return $b['amount'] <=> $a['amount']; });
    foreach ($cats as $c) $list[] = $c;

    $tot = array('amount'=>0.0, 'qty'=>0.0, 'products'=>0, 'deals'=>0, 'prevAmount'=>0.0, 'prevQty'=>0.0);
    foreach ($cur as $r)  { $tot['amount']+=$r['amount']; $tot['qty']+=$r['qty']; $tot['products']++; }
    foreach ($prev as $r) { $tot['prevAmount']+=$r['amount']; $tot['prevQty']+=$r['qty']; }
    $dd = db()->prepare("SELECT COUNT(DISTINCT deal_id) FROM b24_deal_products WHERE project_id=? AND deal_date BETWEEN ? AND ?");
    $dd->execute(array((int)$project_id, $d1, $d2));
    $tot['deals'] = (int)$dd->fetchColumn();

    return array('categories'=>$list, 'totals'=>$tot);
}
