<?php
/**
 * Расчёт строки KPI Директа по проекту: бюджет (расход), заявки (целевые по целям Метрики),
 * CPL, обновления специалиста и остаток счёта на сегодня. Самодостаточен: сам ставит
 * Client-Login и сам кэширует. Используется и API (api/direct_kpi.php), и ночным
 * прогревом кэша (cron), чтобы кабинет открывался без ожидания.
 */
require_once __DIR__ . '/projects.php';
require_once __DIR__ . '/direct.php';
require_once __DIR__ . '/direct_changes.php';
require_once __DIR__ . '/periods.php';
require_once __DIR__ . '/yandex.php';

// Процент роста к базе, null если базы нет.
function direct_kpi_delta($cur, $base) {
    if ($base === null || $base <= 0) return null;
    return round(($cur - $base) / $base * 100, 1);
}

// Ключ кэша строки KPI (версия dkpi4). Цели входят в ключ — разные цели дают разные заявки.
// v4: равное по длине сравнение для выбранного месяца (periods.php) — сбрасываем старый кэш.
function direct_kpi_ckey($period, $qFrom, $qTo, $goals) {
    $g = $goals; sort($g);
    return md5('dkpi4|' . $period . '|' . $qFrom . '|' . $qTo . '|' . implode(',', $g));
}

/**
 * Полный расчёт строки KPI по проекту. Возвращает JSON-строку (как и отдаёт API).
 * $fresh=true — пересчитать и перезаписать кэш (прогрев кроном).
 * $cacheTtl — срок годности кэша при чтении (по умолчанию сутки, чтобы не ждать расчёт).
 */
function direct_kpi_build($pid, $period = '30', $qFrom = null, $qTo = null, $fresh = false, $cacheTtl = 86400) {
    $pid = (int)$pid;
    $ints = project_integrations($pid);
    if (empty($ints['yandex_direct'])) {
        return json_encode(array('ok'=>true,'id'=>$pid,'linked'=>false), JSON_UNESCAPED_UNICODE);
    }

    // Client-Login для аккаунтов представителя (eLama и т.п.) — до вызовов API.
    direct_client_login('');
    $clientLogin = '';
    if (!empty($ints['yandex_direct']['meta'])) {
        $dm = json_decode($ints['yandex_direct']['meta'], true);
        if (is_array($dm) && !empty($dm['client_login'])) { $clientLogin = $dm['client_login']; direct_client_login($clientLogin); }
    }
    $token = project_get_token($pid, 'yandex_direct');
    if (!$token) return json_encode(array('ok'=>true,'id'=>$pid,'linked'=>true,'error'=>'reconnect'), JSON_UNESCAPED_UNICODE);

    // Цели проекта («Заявки») — конверсии считаем по ним.
    $goals = array();
    if (!empty($ints['yandex_metrika']['meta'])) {
        $m = json_decode($ints['yandex_metrika']['meta'], true);
        if (!empty($m['goals']) && is_array($m['goals'])) $goals = array_map('intval', $m['goals']);
    }

    // Периоды: текущий (d1..d2), прошлый такой же отрезок (p1..p2, MoM) и год назад (y1..y2, YoY).
    $r = period_ranges($period, $qFrom, $qTo);
    $d1 = $r['d1']; $d2 = $r['d2']; $p1 = $r['p1']; $p2 = $r['p2'];
    $y1 = date('Y-m-d', strtotime($d1 . ' -1 year'));
    $y2 = date('Y-m-d', strtotime($d2 . ' -1 year'));
    $monLabel = date('d.m.Y', strtotime($d1)) . '–' . date('d.m.Y', strtotime($d2));

    $ckey = direct_kpi_ckey($period, $qFrom, $qTo, $goals);
    if (!$fresh) {
        $cached = direct_overview_cache_get($pid, $ckey, $cacheTtl);
        if ($cached !== null) return $cached;
    }

    // Текущий период обязателен; при ошибке отчёта — отдаём ошибку.
    $base = direct_totals($token, $d1, $d2, $goals);
    if (isset($base['error'])) {
        return json_encode(array('ok'=>true,'id'=>$pid,'linked'=>true,'error'=>$base['error'],'message'=>isset($base['message'])?$base['message']:''), JSON_UNESCAPED_UNICODE);
    }
    $prev = direct_totals($token, $p1, $p2, $goals); $prevOk = !isset($prev['error']);
    $yoy  = direct_totals($token, $y1, $y2, $goals); $yoyOk  = !isset($yoy['error']);

    $cost  = (float)$base['cost'];
    $pCost = $prevOk ? (float)$prev['cost'] : null;
    $yCost = $yoyOk  ? (float)$yoy['cost']  : null;
    $hasGoals = !empty($goals);

    // Заявки = целевые конверсии с рекламного трафика из Метрики (как в Статистике → «Переходы по рекламе»).
    // Reports API Директа часто отдаёт 0 (счётчик не привязан), поэтому считаем по целям Метрики, источник 'ad'.
    $conv  = (int)$base['conv'];
    $pConv = $prevOk ? (int)$prev['conv'] : null;
    $yConv = $yoyOk  ? (int)$yoy['conv']  : null;
    $metToken   = project_get_token($pid, 'yandex_metrika');
    $metCounter = !empty($ints['yandex_metrika']['ext_id']) ? $ints['yandex_metrika']['ext_id'] : null;
    if ($hasGoals && $metToken && $metCounter) {
        $lc = yandex_metrika_summary($metToken, $metCounter, $d1, $d2, null, $goals, 'ad');
        if (!isset($lc['error']) && $lc['conversions'] !== null) {
            $conv = (int)$lc['conversions'];
            $lp = yandex_metrika_summary($metToken, $metCounter, $p1, $p2, null, $goals, 'ad');
            $pConv = (!isset($lp['error']) && $lp['conversions'] !== null) ? (int)$lp['conversions'] : null;
            $ly = yandex_metrika_summary($metToken, $metCounter, $y1, $y2, null, $goals, 'ad');
            $yConv = (!isset($ly['error']) && $ly['conversions'] !== null) ? (int)$ly['conversions'] : null;
        }
    }
    $cpl  = $conv ? round($cost / $conv, 2) : null;
    $pCpl = ($pCost !== null && $pConv) ? round($pCost / $pConv, 2) : null;
    $yCpl = ($yCost !== null && $yConv) ? round($yCost / $yConv, 2) : null;

    // Обновления специалиста за текущий период + дни без бюджета (по дневной статистике).
    $chg = direct_changes_summary($pid, $d1, $d2);
    $chg['noBudgetDays'] = direct_stats_no_budget_days($pid, $d1, $d2);

    // Остаток счёта на сегодня. Для аккаунта представителя — по Client-Login, иначе счёт токена.
    $balance = direct_account_balance($token, $clientLogin !== '' ? $clientLogin : 'own');
    $bal = $balance ? array('amount'=>round($balance['amount'], 2), 'currency'=>$balance['currency']) : null;

    $resp = array(
        'ok'=>true, 'id'=>$pid, 'linked'=>true, 'source'=>'direct', 'month'=>$monLabel,
        'balance'=>$bal,
        // Бюджет: значение + MoM + YoY.
        'budget'=>array('value'=>round($cost,2), 'mom'=>direct_kpi_delta($cost,$pCost), 'yoy'=>direct_kpi_delta($cost,$yCost),
            'prev'=>($pCost!==null?round($pCost,2):null), 'yoyAbs'=>($yCost!==null?round($yCost,2):null)),
        // Заявки = целевые конверсии по выбранным целям. Нет целей → null.
        'leads'=>$hasGoals ? array('value'=>$conv, 'mom'=>direct_kpi_delta($conv,$pConv), 'yoy'=>direct_kpi_delta($conv,$yConv),
            'prev'=>$pConv, 'yoyAbs'=>$yConv) : null,
        // CPL: ниже — лучше.
        'cpl'=>array('value'=>$cpl, 'mom'=>($cpl!==null&&$pCpl!==null)?direct_kpi_delta($cpl,$pCpl):null,
            'yoy'=>($cpl!==null&&$yCpl!==null)?direct_kpi_delta($cpl,$yCpl):null, 'prev'=>$pCpl, 'yoyAbs'=>$yCpl),
        'updates'=>$chg,
    );
    $json = json_encode($resp, JSON_UNESCAPED_UNICODE);
    direct_overview_cache_set($pid, $ckey, $json);
    return $json;
}

// ── Индивидуальные настройки KPI по проекту ──
// target_leads — цель по заявкам, target_sum — сумма за достижение цели.
// source_type — 'direct' (расход и заявки из Директа/Метрики) или 'business' (Яндекс Бизнес:
// расход фиксированный, заявки из Метрики по UTM-метке). fixed_cost/utm_source — для business.
function direct_kpi_cfg_ensure() {
    static $done = false; if ($done) return;
    try { db()->exec("CREATE TABLE IF NOT EXISTS direct_kpi_cfg (
        project_id INT PRIMARY KEY,
        target_leads INT NOT NULL DEFAULT 0,
        target_sum DECIMAL(12,2) NOT NULL DEFAULT 0,
        source_type VARCHAR(16) NOT NULL DEFAULT 'direct',
        fixed_cost DECIMAL(12,2) NOT NULL DEFAULT 0,
        utm_source VARCHAR(128) NOT NULL DEFAULT '',
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"); } catch (Exception $e) {}
    // Миграции для уже существующей таблицы (идемпотентно).
    foreach (array(
        "ALTER TABLE direct_kpi_cfg ADD COLUMN source_type VARCHAR(16) NOT NULL DEFAULT 'direct'",
        "ALTER TABLE direct_kpi_cfg ADD COLUMN fixed_cost DECIMAL(12,2) NOT NULL DEFAULT 0",
        "ALTER TABLE direct_kpi_cfg ADD COLUMN utm_source VARCHAR(128) NOT NULL DEFAULT ''"
    ) as $sql) { try { db()->exec($sql); } catch (Exception $e) {} }
    $done = true;
}
// Настройки одного проекта.
function direct_kpi_cfg_get($pid) {
    direct_kpi_cfg_ensure();
    $st = db()->prepare("SELECT target_leads, target_sum, source_type, fixed_cost, utm_source FROM direct_kpi_cfg WHERE project_id=?");
    $st->execute(array((int)$pid));
    $r = $st->fetch();
    return array(
        'target' => $r ? (int)$r['target_leads'] : 0,
        'sum'    => $r ? (float)$r['target_sum'] : 0,
        'source' => $r ? $r['source_type'] : 'direct',
        'fixed_cost' => $r ? (float)$r['fixed_cost'] : 0,
        'utm'    => $r ? $r['utm_source'] : '',
    );
}
// Сохранить настройки проекта.
function direct_kpi_cfg_set($pid, $target, $sum, $source = 'direct', $fixedCost = 0, $utm = '') {
    direct_kpi_cfg_ensure();
    $source = ($source === 'business') ? 'business' : 'direct';
    $st = db()->prepare("INSERT INTO direct_kpi_cfg (project_id, target_leads, target_sum, source_type, fixed_cost, utm_source)
        VALUES (?,?,?,?,?,?)
        ON DUPLICATE KEY UPDATE target_leads=VALUES(target_leads), target_sum=VALUES(target_sum),
        source_type=VALUES(source_type), fixed_cost=VALUES(fixed_cost), utm_source=VALUES(utm_source)");
    $st->execute(array((int)$pid, (int)$target, (float)$sum, $source, (float)$fixedCost, (string)$utm));
}

// Число дней без бюджета за период: дни (до вчера), когда расход был нулевым, по дневной статистике
// direct_stats. Считаем только в пределах накопленных данных; если данных нет — null.
function direct_stats_no_budget_days($pid, $d1, $d2) {
    try {
        $yst = date('Y-m-d', strtotime('-1 day'));
        $end = ($d2 > $yst) ? $yst : $d2;
        $st = db()->prepare("SELECT MIN(stat_date) mn FROM direct_stats WHERE project_id=?");
        $st->execute(array((int)$pid));
        $mn = $st->fetchColumn();
        if (!$mn) return null;                       // по проекту ещё нет дневной статистики
        $start = ($d1 < $mn) ? $mn : $d1;            // считаем только там, где есть данные
        if ($end < $start) return null;
        $total = (int)floor((strtotime($end) - strtotime($start)) / 86400) + 1;
        $s2 = db()->prepare("SELECT COUNT(DISTINCT stat_date) FROM direct_stats WHERE project_id=? AND stat_date BETWEEN ? AND ? AND cost>0");
        $s2->execute(array((int)$pid, $start, $end));
        $spend = (int)$s2->fetchColumn();
        return max(0, $total - $spend);
    } catch (Exception $e) { return null; }
}

// Расчёт KPI для проекта «Яндекс Бизнес»: расход фиксированный (из настроек), заявки — цели Метрики
// по UTM-метке. Директ не нужен. Структура ответа такая же, как у direct_kpi_build.
function direct_kpi_build_business($pid, $cfg, $period, $qFrom, $qTo, $fresh, $cacheTtl, $ints) {
    $metToken   = project_get_token($pid, 'yandex_metrika');
    $metCounter = !empty($ints['yandex_metrika']['ext_id']) ? $ints['yandex_metrika']['ext_id'] : null;
    $goals = array();
    if (!empty($ints['yandex_metrika']['meta'])) {
        $m = json_decode($ints['yandex_metrika']['meta'], true);
        if (!empty($m['goals']) && is_array($m['goals'])) $goals = array_map('intval', $m['goals']);
    }
    $r = period_ranges($period, $qFrom, $qTo);
    $d1 = $r['d1']; $d2 = $r['d2']; $p1 = $r['p1']; $p2 = $r['p2'];
    $monLabel = date('d.m.Y', strtotime($d1)) . '–' . date('d.m.Y', strtotime($d2));

    $ckey = md5('dkpiBiz|' . $period . '|' . $qFrom . '|' . $qTo . '|' . $cfg['utm'] . '|' . $cfg['fixed_cost'] . '|' . implode(',', $goals));
    if (!$fresh) {
        $cached = direct_overview_cache_get($pid, $ckey, $cacheTtl);
        if ($cached !== null) return $cached;
    }
    if (!$metToken || !$metCounter) {
        return json_encode(array('ok'=>true,'id'=>$pid,'linked'=>true,'source'=>'business','error'=>'no_metrika','message'=>'Подключите Яндекс Метрику'), JSON_UNESCAPED_UNICODE);
    }

    $hasGoals = !empty($goals);
    $utm = trim($cfg['utm']);
    $flt = ($utm !== '') ? "ym:s:UTMSource=='" . addslashes($utm) . "'" : null;
    $conv  = $hasGoals ? (int)yandex_metrika_goal_leads($metToken, $metCounter, $d1, $d2, $goals, $flt) : 0;
    $pConv = $hasGoals ? yandex_metrika_goal_leads($metToken, $metCounter, $p1, $p2, $goals, $flt) : null;
    $pConv = ($pConv === null) ? null : (int)$pConv;

    $cost = (float)$cfg['fixed_cost'];              // фиксированный расход за период
    $cpl  = $conv ? round($cost / $conv, 2) : null;
    $pCpl = ($pConv) ? round($cost / $pConv, 2) : null;

    $resp = array(
        'ok'=>true, 'id'=>$pid, 'linked'=>true, 'source'=>'business', 'month'=>$monLabel, 'balance'=>null,
        // Бюджет фиксированный — без динамики.
        'budget'=>array('value'=>round($cost,2), 'mom'=>null, 'yoy'=>null, 'prev'=>null, 'yoyAbs'=>null),
        'leads'=>$hasGoals ? array('value'=>$conv, 'mom'=>direct_kpi_delta($conv,$pConv), 'yoy'=>null, 'prev'=>$pConv, 'yoyAbs'=>null) : null,
        'cpl'=>array('value'=>$cpl, 'mom'=>($cpl!==null&&$pCpl!==null)?direct_kpi_delta($cpl,$pCpl):null, 'yoy'=>null, 'prev'=>$pCpl, 'yoyAbs'=>null),
        'updates'=>array('total'=>0,'added'=>0,'updated'=>0,'removed'=>0,'byKind'=>array(),'tracking'=>false,'lastRun'=>null,'noBudgetDays'=>null),
        'utm'=>$utm,
    );
    $json = json_encode($resp, JSON_UNESCAPED_UNICODE);
    direct_overview_cache_set($pid, $ckey, $json);
    return $json;
}

// Прогрев кэша KPI по проекту для стандартных периодов (ночной крон). Возвращает число успешных.
function direct_kpi_warm($pid, $periods = array('30', '90')) {
    $n = 0;
    foreach ($periods as $p) {
        $j = direct_kpi_build($pid, $p, null, null, true);
        $d = json_decode($j, true);
        if (is_array($d) && !empty($d['ok']) && empty($d['error'])) $n++;
    }
    return $n;
}
