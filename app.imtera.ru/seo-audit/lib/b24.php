<?php
/**
 * Клиент Битрикс24 для товарной аналитики. СТРОГО read-only:
 * разрешены только методы чтения (.get/.list/.fields/profile/scope) и batch из них.
 * Вебхуки лежат ВЫШЕ вебрута (htdocs/config.b24.php), в репозитории и коде их нет.
 */

// Вебхук проекта: читаем карту [project_id => base_url] из файла выше вебрута.
function b24_webhook($project_id) {
    $f = dirname(dirname(__DIR__)) . '/config.b24.php'; // htdocs/config.b24.php
    if (!is_file($f)) return '';
    $map = include $f;
    if (!is_array($map)) return '';
    $k = (string)$project_id;
    return isset($map[$k]) ? (rtrim($map[$k], '/') . '/') : '';
}

// Метод только на чтение? Смотрим ПОСЛЕДНИЙ сегмент после точки (действие метода),
// иначе «crm.address.list» ложно блокируется из-за «add» внутри слова «address».
function b24_is_readonly($method) {
    $m = strtolower(trim($method));
    if ($m === 'profile' || $m === 'scope' || $m === 'batch') return true;
    $dot = strrpos($m, '.');
    if ($dot === false) return false;
    $act = substr($m, $dot + 1);
    $write = array('add','update','delete','set','import','register','unregister','move','start','bind','unbind','save','attach','detach','apply','cancel');
    if (in_array($act, $write, true)) return false;
    return in_array($act, array('get','list','fields'), true);
}

// Одиночный вызов. Возвращает декодированный JSON или ['error'=>...].
function b24_get($base, $method, $params = array()) {
    if (!$base) return array('error' => 'no_webhook');
    if (!b24_is_readonly($method)) return array('error' => 'method_not_allowed:' . $method);
    $ch = curl_init();
    curl_setopt_array($ch, array(
        CURLOPT_URL            => $base . $method . '.json',
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => http_build_query($params),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 45,
        CURLOPT_CONNECTTIMEOUT => 12,
    ));
    $resp = curl_exec($ch); $err = curl_error($ch); curl_close($ch);
    if ($resp === false) return array('error' => 'curl: ' . $err);
    $j = json_decode($resp, true);
    return is_array($j) ? $j : array('error' => 'bad_json');
}

// Стадии сделок, которые считаем продажей: выигранные (семантика S) + оплаченные/в работе
// после оплаты (оплачен, заказан, готов к отгрузке, резка, отгружен) по всем воронкам.
function b24_sale_stage_ids($base) {
    static $cache = null; if ($cache !== null) return $cache;
    $r = b24_get($base, 'crm.status.list', array('order' => array('SORT' => 'ASC')));
    $open = array();
    $kws = array('оплач','заказан','готов к отгру','готов к доставк','резк','отгру','доставл','собран','комплект');
    if (isset($r['result'])) foreach ($r['result'] as $s) {
        if (strpos((string)$s['ENTITY_ID'], 'DEAL_STAGE') !== 0) continue;
        $sem  = isset($s['SEMANTICS']) ? $s['SEMANTICS'] : '';
        if ($sem === 'S' || $sem === 'F') continue;              // выигранные берём по семантике, провалы не нужны
        $name = function_exists('mb_strtolower') ? mb_strtolower($s['NAME'], 'UTF-8') : strtolower($s['NAME']);
        foreach ($kws as $kw) { if (mb_strpos($name, $kw) !== false) { $open[] = $s['STATUS_ID']; break; } }
    }
    $cache = $open;
    return $cache;
}

// Постраничный сбор сделок в $acc (id => [date,amount,company,contact]) по фильтру и полю даты.
function b24_page_deals($base, $filter, $dateField, &$acc, $cap) {
    $start = 0; $guard = 0;
    while ($guard++ < 400) {
        $q = array(
            'filter' => $filter,
            'select' => array('ID','CLOSEDATE','DATE_CREATE','OPPORTUNITY','COMPANY_ID','CONTACT_ID'),
            'order'  => array('ID' => 'DESC'),
            'start'  => $start,
        );
        $r = b24_get($base, 'crm.deal.list', $q);
        if (isset($r['error'])) return $r['error'];
        foreach ((isset($r['result']) ? $r['result'] : array()) as $d) {
            $id = (int)$d['ID'];
            if (isset($acc[$id])) continue;                       // не дублируем между проходами
            $dt = !empty($d[$dateField]) ? substr($d[$dateField], 0, 10)
                : (!empty($d['CLOSEDATE']) ? substr($d['CLOSEDATE'],0,10) : (!empty($d['DATE_CREATE']) ? substr($d['DATE_CREATE'],0,10) : null));
            $comp = (int)(isset($d['COMPANY_ID']) ? $d['COMPANY_ID'] : 0);
            $cont = (int)(isset($d['CONTACT_ID']) ? $d['CONTACT_ID'] : 0);
            $acc[$id] = array(
                'date'    => $dt,
                'amount'  => isset($d['OPPORTUNITY']) ? (float)$d['OPPORTUNITY'] : 0,
                'company' => $comp, 'contact' => $cont,
            );
            if (count($acc) >= $cap) return null;
        }
        if (!isset($r['next'])) break;
        $start = (int)$r['next'];
    }
    return null;
}

// Сделки-продажи за $days дней: выигранные (по дате закрытия) + оплаченные/в работе (по дате создания).
function b24_fetch_sale_deals($base, $days, $cap = 6000) {
    $from = date('Y-m-d', strtotime('-' . (int)$days . ' days'));
    $acc = array();
    b24_page_deals($base, array('STAGE_SEMANTIC_ID' => 'S', '>=CLOSEDATE' => $from), 'CLOSEDATE', $acc, $cap);
    $open = b24_sale_stage_ids($base);
    if ($open && count($acc) < $cap) {
        b24_page_deals($base, array('STAGE_ID' => $open, '>=DATE_CREATE' => $from), 'DATE_CREATE', $acc, $cap);
    }
    return $acc;
}

// Пакетный вызов (до 50 команд). $cmds = ['key' => 'method?query', ...] — каждая проверяется на read-only.
function b24_batch($base, $cmds) {
    if (!$base) return array('error' => 'no_webhook');
    $payload = array('halt' => 0, 'cmd' => array());
    foreach ($cmds as $k => $c) {
        $mm = preg_split('/\?/', $c, 2);
        if (!b24_is_readonly($mm[0])) return array('error' => 'method_not_allowed:' . $mm[0]);
        $payload['cmd'][$k] = $c;
    }
    $ch = curl_init();
    curl_setopt_array($ch, array(
        CURLOPT_URL            => $base . 'batch.json',
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => http_build_query($payload),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 60,
        CURLOPT_CONNECTTIMEOUT => 12,
    ));
    $resp = curl_exec($ch); $err = curl_error($ch); curl_close($ch);
    if ($resp === false) return array('error' => 'curl: ' . $err);
    $j = json_decode($resp, true);
    return is_array($j) ? $j : array('error' => 'bad_json');
}
