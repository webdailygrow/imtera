<?php
/**
 * Интеграция с Яндексом: OAuth + API Метрики и Вебмастера.
 * Токены хранятся в project_integrations (см. lib/projects.php).
 */
require_once __DIR__ . '/db.php';

// URL авторизации OAuth. state — наша метка (проект + провайдер), чтобы вернуться правильно.
function yandex_auth_url($state) {
    $cfg = app_config();
    $params = array(
        'response_type' => 'code',
        'client_id'     => $cfg['YANDEX_CLIENT_ID'],
        'redirect_uri'  => $cfg['YANDEX_REDIRECT_URI'],
        'state'         => $state,
        'force_confirm' => 'yes',
    );
    return 'https://oauth.yandex.ru/authorize?' . http_build_query($params);
}

// Меняем код авторизации на access/refresh токены.
function yandex_exchange_code($code) {
    $cfg = app_config();
    $post = array(
        'grant_type'    => 'authorization_code',
        'code'          => $code,
        'client_id'     => $cfg['YANDEX_CLIENT_ID'],
        'client_secret' => $cfg['YANDEX_CLIENT_SECRET'],
        'redirect_uri'  => $cfg['YANDEX_REDIRECT_URI'],
    );
    $ch = curl_init('https://oauth.yandex.ru/token');
    curl_setopt_array($ch, array(
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => http_build_query($post),
        CURLOPT_TIMEOUT        => 20,
    ));
    $resp = curl_exec($ch);
    unset($ch);
    $data = json_decode($resp, true);
    return is_array($data) ? $data : array('error' => 'bad_response');
}

// ─── Вход через Яндекс (Yandex ID) ───────────────────────────────────────────
// Отдельный redirect_uri (страница входа), не путать с подключением данных проекта.

// Креды приложения для входа: отдельное приложение Яндекса (login:*), иначе падаем на основное.
function yandex_login_client() {
    $cfg = app_config();
    return array(
        'id'     => !empty($cfg['YANDEX_LOGIN_CLIENT_ID'])     ? $cfg['YANDEX_LOGIN_CLIENT_ID']     : $cfg['YANDEX_CLIENT_ID'],
        'secret' => !empty($cfg['YANDEX_LOGIN_CLIENT_SECRET']) ? $cfg['YANDEX_LOGIN_CLIENT_SECRET'] : $cfg['YANDEX_CLIENT_SECRET'],
    );
}

// CSRF-метка входа через Яндекс. Храним на сервере (не в куке): кука SameSite не доживает
// до возврата с oauth.yandex.ru, из-за чего вход срывался. Таблица самовосстанавливающаяся.
function yandex_login_state_table() {
    static $done = false;
    if ($done) return;
    db()->exec("CREATE TABLE IF NOT EXISTS oauth_login_states (
        state_hash CHAR(64) NOT NULL PRIMARY KEY,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        expires_at DATETIME NOT NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $done = true;
}

// Выдаём новый state и сохраняем его хэш на сервере. Возвращает сырой state для redirect.
function yandex_login_state_issue($ttl = 900) {
    yandex_login_state_table();
    $state = bin2hex(random_bytes(16));
    $hash  = hash('sha256', $state);
    $exp   = date('Y-m-d H:i:s', time() + (int)$ttl);
    db()->prepare('INSERT INTO oauth_login_states (state_hash, expires_at) VALUES (?,?)')->execute(array($hash, $exp));
    // Чистим протухшие, чтобы таблица не росла
    db()->exec("DELETE FROM oauth_login_states WHERE expires_at < NOW()");
    return $state;
}

// Проверяем и гасим state (одноразовый). true — метка валидна и не просрочена.
function yandex_login_state_consume($state) {
    if (!$state || !ctype_xdigit($state)) return false;
    yandex_login_state_table();
    $hash = hash('sha256', $state);
    $st = db()->prepare('SELECT 1 FROM oauth_login_states WHERE state_hash = ? AND expires_at > NOW() LIMIT 1');
    $st->execute(array($hash));
    $ok = (bool)$st->fetchColumn();
    db()->prepare('DELETE FROM oauth_login_states WHERE state_hash = ?')->execute(array($hash));
    return $ok;
}

// Обмен кода на токен с произвольным redirect_uri и (опц.) кредами приложения — для входа в ЛК.
function yandex_oauth_token($code, $redirect_uri, $client_id = null, $client_secret = null) {
    $cfg = app_config();
    $post = array(
        'grant_type'    => 'authorization_code',
        'code'          => $code,
        'client_id'     => $client_id     !== null ? $client_id     : $cfg['YANDEX_CLIENT_ID'],
        'client_secret' => $client_secret !== null ? $client_secret : $cfg['YANDEX_CLIENT_SECRET'],
        'redirect_uri'  => $redirect_uri,
    );
    $ch = curl_init('https://oauth.yandex.ru/token');
    curl_setopt_array($ch, array(
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => http_build_query($post),
        CURLOPT_TIMEOUT        => 20,
    ));
    $resp = curl_exec($ch);
    unset($ch);
    $data = json_decode($resp, true);
    return is_array($data) ? $data : array('error' => 'bad_response');
}

// Данные пользователя Яндекса по access-токену: id, login, default_email, имя.
function yandex_login_info($token) {
    $ch = curl_init('https://login.yandex.ru/info?format=json');
    curl_setopt_array($ch, array(
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER     => array('Authorization: OAuth ' . $token),
        CURLOPT_TIMEOUT        => 20,
    ));
    $resp = curl_exec($ch);
    unset($ch);
    $data = json_decode($resp, true);
    return is_array($data) ? $data : array('error' => 'bad_response');
}

// Обновляем access-токен по refresh-токену.
function yandex_refresh_token($refresh_token) {
    $cfg = app_config();
    $post = array(
        'grant_type'    => 'refresh_token',
        'refresh_token' => $refresh_token,
        'client_id'     => $cfg['YANDEX_CLIENT_ID'],
        'client_secret' => $cfg['YANDEX_CLIENT_SECRET'],
    );
    $ch = curl_init('https://oauth.yandex.ru/token');
    curl_setopt_array($ch, array(
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => http_build_query($post),
        CURLOPT_TIMEOUT        => 20,
    ));
    $resp = curl_exec($ch);
    unset($ch);
    $data = json_decode($resp, true);
    return is_array($data) ? $data : array('error' => 'bad_response');
}

// Общий GET к API Яндекса с OAuth-токеном. Возвращает декодированный JSON или array('error'=>..).
function yandex_api_get($url, $token) {
    // Один повтор при временной ошибке Метрики (бывают разовые 400/429/5xx и сетевые сбои)
    $transient = array(400, 429, 500, 502, 503, 504);
    $resp = false; $http = 0; $cerr = '';
    for ($attempt = 0; $attempt < 2; $attempt++) {
        $ch = curl_init($url);
        curl_setopt_array($ch, array(
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER     => array('Authorization: OAuth ' . $token),
            CURLOPT_TIMEOUT        => 20,
            CURLOPT_CONNECTTIMEOUT => 7, // быстрый фейл, если хост недоступен (напр. блок исходящих у хостинга)
        ));
        $resp = curl_exec($ch);
        $http = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $cerr = curl_error($ch);
        unset($ch);
        $isTransient = ($resp === false || $http === 0 || in_array($http, $transient, true));
        if (!$isTransient || $attempt === 1) break;
        usleep(400000); // 0.4 c перед повтором
    }
    // Сетевой сбой (не достучались до хоста) — отдельная причина, не путать с отказом доступа
    if ($resp === false || $http === 0) {
        return array('error' => 'unreachable', 'detail' => $cerr);
    }
    $data = json_decode($resp, true);
    if ($http >= 400) return array('error' => 'http_' . $http, 'body' => $data);
    return is_array($data) ? $data : array('error' => 'bad_response');
}

// POST к API Яндекса (нужен для query-analytics Вебмастера). Один повтор при временном сбое.
function yandex_api_post($url, $token, $body) {
    $transient = array(429, 500, 502, 503, 504);
    $resp = false; $http = 0; $cerr = '';
    for ($attempt = 0; $attempt < 2; $attempt++) {
        $ch = curl_init($url);
        curl_setopt_array($ch, array(
            CURLOPT_RETURNTRANSFER => true, CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($body, JSON_UNESCAPED_UNICODE),
            CURLOPT_HTTPHEADER => array('Content-Type: application/json', 'Authorization: OAuth ' . $token),
            CURLOPT_TIMEOUT => 25, CURLOPT_CONNECTTIMEOUT => 7,
        ));
        $resp = curl_exec($ch);
        $http = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $cerr = curl_error($ch);
        unset($ch);
        $isTransient = ($resp === false || $http === 0 || in_array($http, $transient, true));
        if (!$isTransient || $attempt === 1) break;
        usleep(400000);
    }
    if ($resp === false || $http === 0) return array('error' => 'unreachable', 'detail' => $cerr);
    $d = json_decode($resp, true);
    if ($http >= 400) return array('error' => 'http_' . $http, 'body' => $d);
    return is_array($d) ? $d : array('error' => 'bad_response');
}

// Запросы из «Мониторинга запросов» Вебмастера (query-analytics) — то, что пользователь видит и ведёт
// в кабинете. В отличие от «популярных запросов», этот список есть даже у сайтов с малым трафиком.
// Возвращает [{query, shows, clicks}] (суммы показов/кликов за доступный период).
function yandex_webmaster_monitored_queries($token, $user_id, $host_id, $limit = 100) {
    $url = 'https://api.webmaster.yandex.net/v4/user/' . $user_id . '/hosts/' . rawurlencode($host_id) . '/query-analytics/list';
    $r = yandex_api_post($url, $token, array(
        'offset' => 0,
        'limit'  => max(1, min(500, (int)$limit)),
        'device_type_indicator' => 'ALL',
        'text_indicator' => 'QUERY',
    ));
    if (isset($r['error'])) return array('error' => $r['error']);
    $out = array();
    foreach (isset($r['text_indicator_to_statistics']) ? $r['text_indicator_to_statistics'] : array() as $it) {
        $q = isset($it['text_indicator']['value']) ? $it['text_indicator']['value'] : '';
        if ($q === '') continue;
        $shows = 0; $clicks = 0; $hasShows = false; $hasClicks = false;
        foreach (isset($it['statistics']) ? $it['statistics'] : array() as $s) {
            if (!isset($s['field'])) continue;
            if ($s['field'] === 'IMPRESSIONS') { $shows  += (int)round($s['value']); $hasShows = true; }
            elseif ($s['field'] === 'CLICKS')   { $clicks += (int)round($s['value']); $hasClicks = true; }
        }
        $out[] = array('query' => $q, 'shows' => $hasShows ? $shows : null, 'clicks' => $hasClicks ? $clicks : null);
    }
    return array('queries' => $out);
}

// ─── Метрика ───────────────────────────────────────────────────────────────

// Список счётчиков пользователя.
function yandex_metrika_counters($token) {
    // Пагинация: у аккаунта может быть больше одной страницы счётчиков (per_page лимит),
    // поэтому идём по offset, пока не соберём все (ориентир — поле rows = всего счётчиков).
    $out = array();
    $per = 200; $offset = 1; $total = null; $guard = 0;
    do {
        $r = yandex_api_get('https://api-metrika.yandex.net/management/v1/counters?per_page=' . $per . '&offset=' . $offset, $token);
        if (isset($r['error'])) { if ($out) break; return $r; } // ошибка на первой странице — отдаём её
        $batch = isset($r['counters']) ? $r['counters'] : array();
        foreach ($batch as $c) {
            $out[] = array('id' => $c['id'], 'name' => $c['name'], 'site' => isset($c['site']) ? $c['site'] : '');
        }
        if ($total === null) $total = isset($r['rows']) ? (int)$r['rows'] : count($out);
        $got = count($batch);
        $offset += $got;
        $guard++;
    } while ($got > 0 && count($out) < $total && $guard < 50);
    return array('counters' => $out);
}

// Домены, которые отслеживает счётчик (основной сайт + зеркала).
function yandex_metrika_counter_domains($token, $counter_id) {
    $r = yandex_api_get('https://api-metrika.yandex.net/management/v1/counter/' . $counter_id . '?field=mirrors2', $token);
    $hosts = array();
    if (!isset($r['error']) && isset($r['counter'])) {
        $c = $r['counter'];
        $add = function($h) use (&$hosts) {
            $h = preg_replace('#^https?://#', '', strtolower(trim((string)$h)));
            $h = preg_replace('#^www\.#', '', $h);
            $h = preg_replace('#/.*$#', '', $h);
            if ($h && !in_array($h, $hosts, true)) $hosts[] = $h;
        };
        if (!empty($c['site'])) $add($c['site']);
        foreach (isset($c['mirrors2']) ? $c['mirrors2'] : array() as $m) {
            if (is_array($m) && isset($m['name'])) $add($m['name']); else $add($m);
        }
    }
    return $hosts;
}

// Фильтр Метрики по домену(ам): substring-совпадение по входному URL, несколько — через OR.
// $domains: строка, массив или 'all'/пусто (без фильтра).
function metrika_domain_filter($domains) {
    if (!$domains || $domains === 'all') return null;
    if (!is_array($domains)) $domains = array($domains);
    $parts = array();
    foreach ($domains as $d) {
        $d = trim((string)$d);
        if ($d === '' || $d === 'all') continue;
        $parts[] = "ym:s:startURL=@'" . $d . "'";
    }
    return $parts ? implode(' OR ', $parts) : null;
}

// Фильтр по типу источника трафика. 'seo'→organic, 'direct', 'ad'; 'all'/пусто — без фильтра.
function metrika_source_filter($source) {
    $map = array('seo' => 'organic', 'direct' => 'direct', 'ad' => 'ad');
    if (!$source || $source === 'all' || !isset($map[$source])) return null;
    return "ym:s:trafficSource=='" . $map[$source] . "'";
}

// Комбинированный фильтр Метрики: домен (OR-группа) И источник трафика.
function metrika_filters($domain, $source) {
    $parts = array();
    $df = metrika_domain_filter($domain);
    if ($df) $parts[] = '(' . $df . ')';
    $sf = metrika_source_filter($source);
    if ($sf) $parts[] = $sf;
    return $parts ? implode(' AND ', $parts) : null;
}

// Список целей счётчика («заявки»/конверсии) из Management API.
function yandex_metrika_goals($token, $counter_id) {
    $r = yandex_api_get('https://api-metrika.yandex.net/management/v1/counter/' . $counter_id . '/goals', $token);
    if (isset($r['error'])) return $r;
    $out = array();
    foreach (isset($r['goals']) ? $r['goals'] : array() as $g) {
        $out[] = array('id' => (int)$g['id'], 'name' => isset($g['name']) ? $g['name'] : ('Цель ' . $g['id']));
    }
    return array('goals' => $out);
}

// Метрики достижений выбранных целей: ['ym:s:goal<id>reaches', ...]
function metrika_goal_metrics($goals) {
    $m = array();
    foreach (is_array($goals) ? $goals : array() as $g) { $g = (int)$g; if ($g > 0) $m[] = 'ym:s:goal' . $g . 'reaches'; }
    return $m;
}

// Заявки (сумма достижений выбранных целей) за период с произвольным фильтром Метрики.
// $filter — строка фильтра Reporting API (напр. "ym:s:UTMSource=='yandex_business'"), либо null.
// Возвращает int, либо null при ошибке/отсутствии целей.
function yandex_metrika_goal_leads($token, $counter_id, $date1, $date2, $goals = array(), $filter = null) {
    $gm = metrika_goal_metrics($goals);
    if (!$gm) return null;
    $params = array('ids' => $counter_id, 'metrics' => implode(',', $gm), 'date1' => $date1, 'date2' => $date2);
    if ($filter) $params['filters'] = $filter;
    $r = yandex_api_get('https://api-metrika.yandex.net/stat/v1/data?' . http_build_query($params), $token);
    if (isset($r['error'])) return null;
    $t = isset($r['totals']) && is_array($r['totals']) ? $r['totals'] : array();
    $c = 0; for ($i = 0; $i < count($gm); $i++) if (isset($t[$i])) $c += (int)round($t[$i]);
    return $c;
}

// Сводка по счётчику за период: визиты, пользователи, отказы, глубина + заявки (сумма достижений целей).
function yandex_metrika_summary($token, $counter_id, $date1, $date2, $domain = null, $goals = array(), $source = 'all') {
    $baseMetrics = array('ym:s:visits','ym:s:users','ym:s:bounceRate','ym:s:pageDepth','ym:s:avgVisitDurationSeconds');
    $goalMetrics = metrika_goal_metrics($goals);
    $params = array(
        'ids'     => $counter_id,
        'metrics' => implode(',', array_merge($baseMetrics, $goalMetrics)),
        'date1'   => $date1,
        'date2'   => $date2,
    );
    $flt = metrika_filters($domain, $source);
    if ($flt) $params['filters'] = $flt;
    $r = yandex_api_get('https://api-metrika.yandex.net/stat/v1/data?' . http_build_query($params), $token);
    if (isset($r['error'])) return $r;
    $totals = isset($r['totals']) && is_array($r['totals']) ? $r['totals'] : array();
    $visits = isset($totals[0]) ? (int)round($totals[0]) : 0;
    // Заявки — сумма достижений выбранных целей (метрики идут после базовых пяти)
    $conv = null;
    if ($goalMetrics) {
        $conv = 0;
        for ($i = 5; $i < 5 + count($goalMetrics); $i++) if (isset($totals[$i])) $conv += (int)round($totals[$i]);
    }
    return array(
        'visits'      => $visits,
        'users'       => isset($totals[1]) ? (int)round($totals[1]) : 0,
        'bounceRate'  => isset($totals[2]) ? round($totals[2], 1) : null,
        'pageDepth'   => isset($totals[3]) ? round($totals[3], 2) : null,
        'avgDuration' => isset($totals[4]) ? (int)round($totals[4]) : null,
        'conversions' => $conv,
        'convRate'    => ($conv !== null && $visits > 0) ? round($conv / $visits * 100, 2) : null,
    );
}

// Топ страниц по визитам за период (входные страницы) + заявки по каждой странице.
function yandex_metrika_top_pages($token, $counter_id, $date1, $date2, $domain = null, $limit = 50, $goals = array(), $source = 'all') {
    $goalMetrics = metrika_goal_metrics($goals);
    $params = array(
        'ids'        => $counter_id,
        'metrics'    => implode(',', array_merge(array('ym:s:visits'), $goalMetrics)),
        'dimensions' => 'ym:s:startURL',
        'sort'       => '-ym:s:visits',
        'date1'      => $date1,
        'date2'      => $date2,
        'limit'      => $limit,
    );
    $flt = metrika_filters($domain, $source);
    if ($flt) $params['filters'] = $flt;
    $r = yandex_api_get('https://api-metrika.yandex.net/stat/v1/data?' . http_build_query($params), $token);
    if (isset($r['error'])) return $r;
    $pages = array();
    foreach (isset($r['data']) ? $r['data'] : array() as $row) {
        $u = isset($row['dimensions'][0]['name']) ? $row['dimensions'][0]['name'] : null;
        $mx = isset($row['metrics']) ? $row['metrics'] : array();
        $v = isset($mx[0]) ? (int)round($mx[0]) : 0;
        $conv = null;
        if ($goalMetrics) { $conv = 0; for ($i = 1; $i < 1 + count($goalMetrics); $i++) if (isset($mx[$i])) $conv += (int)round($mx[$i]); }
        if ($u) $pages[] = array('url' => $u, 'visits' => $v, 'conv' => $conv);
    }
    return array('pages' => $pages);
}

// Разбивка трафика по источникам (как «Источники, сводка» в Метрике): два уровня —
// тип источника (ym:s:trafficSource) → подысточник (ym:s:sourceEngine), с визитами и заявками.
function yandex_metrika_traffic($token, $counter_id, $date1, $date2, $goals = array(), $domain = null) {
    $goalMetrics = metrika_goal_metrics($goals);
    // Доход по электронной коммерции — метрика отдаётся даже без ecommerce (тогда просто 0).
    $params = array(
        'ids'        => $counter_id,
        'metrics'    => implode(',', array_merge(array('ym:s:visits'), $goalMetrics, array('ym:s:ecommerceRevenue','ym:s:bounceRate'))),
        'dimensions' => 'ym:s:trafficSource,ym:s:sourceEngine',
        'sort'       => '-ym:s:visits',
        'date1'      => $date1,
        'date2'      => $date2,
        'limit'      => 500,
    );
    $flt = metrika_domain_filter($domain); if ($flt) $params['filters'] = $flt; // учёт выбранного домена
    $r = yandex_api_get('https://api-metrika.yandex.net/stat/v1/data?' . http_build_query($params), $token);
    if (isset($r['error'])) return $r;
    $ng = count($goalMetrics);
    $revIdx = 1 + $ng;    // индекс метрики дохода идёт после визитов и целей
    $brIdx  = 2 + $ng;    // отказы — после дохода
    $groups = array(); $order = array();
    foreach (isset($r['data']) ? $r['data'] : array() as $row) {
        $g   = isset($row['dimensions'][0]['name']) ? $row['dimensions'][0]['name'] : '—';
        $sub = isset($row['dimensions'][1]['name']) ? $row['dimensions'][1]['name'] : null;
        $mx  = isset($row['metrics']) ? $row['metrics'] : array();
        $v   = isset($mx[0]) ? (int)round($mx[0]) : 0;
        $rev = isset($mx[$revIdx]) ? (float)$mx[$revIdx] : 0.0;
        $br  = isset($mx[$brIdx]) ? (float)$mx[$brIdx] : 0.0;   // отказы, % для этой строки
        $bounced = $v * $br / 100;                               // для корректной агрегации по группе
        $conv = null;
        if ($ng) { $conv = 0; for ($i = 1; $i < 1 + $ng; $i++) if (isset($mx[$i])) $conv += (int)round($mx[$i]); }
        if (!isset($groups[$g])) { $groups[$g] = array('name'=>$g, 'visits'=>0, 'conv'=>($ng?0:null), 'revenue'=>0.0, 'bounced'=>0.0, 'children'=>array()); $order[] = $g; }
        $groups[$g]['visits'] += $v;
        if ($ng) $groups[$g]['conv'] += ($conv ?: 0);
        $groups[$g]['revenue'] += $rev;
        $groups[$g]['bounced'] += $bounced;
        $groups[$g]['children'][] = array('name'=>($sub!==null && $sub!==''?$sub:'—'), 'visits'=>$v, 'conv'=>$conv, 'revenue'=>$rev, 'bounce'=>round($br,1));
    }
    $out = array();
    foreach ($order as $g) {
        $gr = $groups[$g];
        $gr['bounce'] = $gr['visits'] > 0 ? round($gr['bounced'] / $gr['visits'] * 100, 1) : null;
        unset($gr['bounced']);
        $out[] = $gr;
    }
    usort($out, function($a,$b){ return $b['visits'] - $a['visits']; });
    foreach ($out as &$grp) { usort($grp['children'], function($a,$b){ return $b['visits'] - $a['visits']; }); }
    unset($grp);
    $totalV = 0; $totalR = 0.0; $totalB = 0.0;
    foreach ($out as $g) { $totalV += $g['visits']; $totalR += $g['revenue']; $totalB += ($g['bounce']!==null ? $g['bounce']*$g['visits']/100 : 0); }
    $totalBounce = $totalV > 0 ? round($totalB / $totalV * 100, 1) : null;
    return array('groups'=>$out, 'totalVisits'=>$totalV, 'totalRevenue'=>$totalR, 'hasRevenue'=>($totalR>0), 'hasGoals'=>(bool)$ng, 'totalBounce'=>$totalBounce);
}

// Конверсии по кампаниям Яндекс.Директа из Метрики (разрез ym:s:directClickOrder).
// Источник истины для конверсий: у самого Директа отчёт часто по нолям (недавняя привязка
// счётчика/атрибуция). Возвращает карту [directCampaignId => сумма достижений выбранных целей].
function yandex_metrika_direct_conversions($token, $counter_id, $date1, $date2, $goals = array(), $dim = 'ym:s:directClickOrder') {
    // $dim: ym:s:directClickOrder — кампания, ym:s:directBannerGroup — группа, ym:s:directBanner — объявление
    $goalMetrics = metrika_goal_metrics($goals);
    $ng = count($goalMetrics);
    // Доход по ecommerce тянем всегда (даже без целей), чтобы показать выручку по кампаниям.
    $metrics = array_merge($goalMetrics, array('ym:s:ecommerceRevenue'));
    $revIdx  = $ng; // индекс метрики дохода — сразу после целей
    $params = array(
        'ids'        => $counter_id,
        'metrics'    => implode(',', $metrics),
        'dimensions' => $dim, // в dimensions[0].id — идентификатор сущности Директа
        'date1'      => $date1,
        'date2'      => $date2,
        'limit'      => 5000,
    );
    $r = yandex_api_get('https://api-metrika.yandex.net/stat/v1/data?' . http_build_query($params), $token);
    if (isset($r['error'])) return array('error' => $r['error']);
    // id Метрики не всегда совпадает с id сущности Директа, поэтому ведём ещё карту по имени (оно совпадает).
    $map = array(); $nmap = array(); $rev = array(); $nrev = array();
    foreach (isset($r['data']) ? $r['data'] : array() as $row) {
        $id = isset($row['dimensions'][0]['id']) ? (string)$row['dimensions'][0]['id'] : '';
        $nm = isset($row['dimensions'][0]['name']) ? (string)$row['dimensions'][0]['name'] : '';
        $mx = isset($row['metrics']) ? $row['metrics'] : array();
        $conv = 0; for ($i = 0; $i < $ng; $i++) if (isset($mx[$i])) $conv += (int)round($mx[$i]);
        $rv = isset($mx[$revIdx]) ? (float)$mx[$revIdx] : 0.0;
        if ($id !== '') { $map[$id] = $conv; $rev[$id] = $rv; }
        if ($nm !== '') { $nmap[$nm] = (isset($nmap[$nm]) ? $nmap[$nm] : 0) + $conv; $nrev[$nm] = (isset($nrev[$nm]) ? $nrev[$nm] : 0) + $rv; }
    }
    return array('map' => $map, 'nmap' => $nmap, 'rev' => $rev, 'nrev' => $nrev);
}

// Суммарный доход электронной коммерции за период (без разрезов) — чтобы понять,
// включён ли ecommerce на счётчике и есть ли вообще выручка. Возвращает float.
function yandex_metrika_ecommerce_total($token, $counter_id, $date1, $date2) {
    $params = array('ids' => $counter_id, 'metrics' => 'ym:s:ecommerceRevenue', 'date1' => $date1, 'date2' => $date2);
    $r = yandex_api_get('https://api-metrika.yandex.net/stat/v1/data?' . http_build_query($params), $token);
    if (isset($r['error'])) return 0.0;
    if (isset($r['totals'][0])) return (float)$r['totals'][0];
    return 0.0;
}

// Дневные конверсии с рекламного трафика из Метрики (разрез по дате) по выбранным целям.
// Возвращает карту [YYYY-MM-DD => сумма достижений целей]. Для графика Директа (там конв. часто 0).
function yandex_metrika_daily_conversions($token, $counter_id, $date1, $date2, $goals = array()) {
    $goalMetrics = metrika_goal_metrics($goals);
    if (!$goalMetrics) return array('map' => array());
    $params = array(
        'ids'        => $counter_id,
        'metrics'    => implode(',', $goalMetrics),
        'dimensions' => 'ym:s:date',
        'date1'      => $date1,
        'date2'      => $date2,
        'limit'      => 100000,
    );
    $flt = metrika_source_filter('ad'); // только рекламный трафик
    if ($flt) $params['filters'] = $flt;
    $r = yandex_api_get('https://api-metrika.yandex.net/stat/v1/data?' . http_build_query($params), $token);
    if (isset($r['error'])) return array('error' => $r['error']);
    $map = array();
    foreach (isset($r['data']) ? $r['data'] : array() as $row) {
        $d = isset($row['dimensions'][0]['name']) ? $row['dimensions'][0]['name'] : '';
        if ($d === '') continue;
        $mx = isset($row['metrics']) ? $row['metrics'] : array();
        $conv = 0; foreach ($mx as $m) $conv += (int)round($m);
        $map[$d] = $conv;
    }
    return array('map' => $map);
}

// Динамика визитов за период с группировкой (hour|day|week). Для графика во вкладке «Статистика».
// Возвращает массив [{date, visits}] в хронологическом порядке.
function yandex_metrika_daily_visits($token, $counter_id, $date1, $date2, $domain = null, $source = 'all', $group = 'day') {
    if (!in_array($group, array('hour','day','week'), true)) $group = 'day';
    $dim = ($group === 'hour') ? 'ym:s:dateTime' : 'ym:s:date';
    $params = array(
        'ids'        => $counter_id,
        'metrics'    => 'ym:s:visits',
        'dimensions' => $dim,
        'sort'       => $dim,
        'group'      => $group,
        'date1'      => $date1,
        'date2'      => $date2,
        'limit'      => 2000,
    );
    $flt = metrika_filters($domain, $source);
    if ($flt) $params['filters'] = $flt;
    $r = yandex_api_get('https://api-metrika.yandex.net/stat/v1/data?' . http_build_query($params), $token);
    if (isset($r['error'])) return $r;
    $out = array();
    foreach (isset($r['data']) ? $r['data'] : array() as $row) {
        $d = isset($row['dimensions'][0]['name']) ? $row['dimensions'][0]['name'] : '';
        $v = isset($row['metrics'][0]) ? (int)round($row['metrics'][0]) : 0;
        if ($d !== '') $out[] = array('date' => $d, 'visits' => $v);
    }
    return array('series' => $out);
}

// Дневная динамика визитов с разбивкой по каналам (ym:s:trafficSource) и группировкой.
// Возвращает {dates:[...], total:[...], sources:{<название канала>:[...]}} выровненные по dates.
function yandex_metrika_daily_sources($token, $counter_id, $date1, $date2, $group = 'day', $domain = null) {
    if (!in_array($group, array('hour','day','week'), true)) $group = 'day';
    $dim = ($group === 'hour') ? 'ym:s:dateTime' : 'ym:s:date';
    $params = array(
        'ids'        => $counter_id,
        'metrics'    => 'ym:s:visits',
        'dimensions' => $dim . ',ym:s:trafficSource',
        'sort'       => $dim,
        'group'      => $group,
        'date1'      => $date1,
        'date2'      => $date2,
        'limit'      => 10000,
    );
    $flt = metrika_domain_filter($domain); if ($flt) $params['filters'] = $flt;
    $r = yandex_api_get('https://api-metrika.yandex.net/stat/v1/data?' . http_build_query($params), $token);
    if (isset($r['error'])) return $r;
    $dates = array(); $dateIdx = array(); $srcNames = array(); $cell = array();
    foreach (isset($r['data']) ? $r['data'] : array() as $row) {
        $d = isset($row['dimensions'][0]['name']) ? $row['dimensions'][0]['name'] : '';
        $s = isset($row['dimensions'][1]['name']) ? $row['dimensions'][1]['name'] : '—';
        $v = isset($row['metrics'][0]) ? (int)round($row['metrics'][0]) : 0;
        if ($d === '') continue;
        if (!isset($dateIdx[$d])) { $dateIdx[$d] = count($dates); $dates[] = $d; }
        if (!in_array($s, $srcNames, true)) $srcNames[] = $s;
        $di = $dateIdx[$d];
        if (!isset($cell[$s])) $cell[$s] = array();
        $cell[$s][$di] = (isset($cell[$s][$di]) ? $cell[$s][$di] : 0) + $v;
    }
    $n = count($dates);
    $total = array_fill(0, $n, 0);
    $sources = array();
    foreach ($srcNames as $s) {
        $arr = array_fill(0, $n, 0);
        foreach ($cell[$s] as $di => $v) { $arr[$di] = $v; $total[$di] += $v; }
        $sources[$s] = $arr;
    }
    return array('dates' => $dates, 'total' => $total, 'sources' => (object)$sources);
}

// Поисковые фразы, по которым приходили на сайт (из Метрики) за период.
function yandex_metrika_search_phrases($token, $counter_id, $date1, $date2, $domain = null, $limit = 30) {
    $params = array(
        'ids'        => $counter_id,
        'metrics'    => 'ym:s:visits',
        'dimensions' => 'ym:s:searchPhrase',
        'sort'       => '-ym:s:visits',
        'date1'      => $date1,
        'date2'      => $date2,
        'limit'      => $limit,
    );
    $flt = metrika_domain_filter($domain);
    if ($flt) $params['filters'] = $flt;
    $r = yandex_api_get('https://api-metrika.yandex.net/stat/v1/data?' . http_build_query($params), $token);
    if (isset($r['error'])) return array('error' => $r['error']);
    $out = array();
    foreach (isset($r['data']) ? $r['data'] : array() as $row) {
        $ph = isset($row['dimensions'][0]['name']) ? trim($row['dimensions'][0]['name']) : '';
        // Пропускаем «не определено» и пустые
        if ($ph === '' || preg_match('#не определен|not set#iu', $ph)) continue;
        $out[] = array('query' => $ph, 'visits' => isset($row['metrics'][0]) ? (int)round($row['metrics'][0]) : 0);
    }
    return array('phrases' => $out);
}

// ─── Вебмастер ─────────────────────────────────────────────────────────────

// user_id в Вебмастере (нужен для остальных запросов).
function yandex_webmaster_user_id($token) {
    $r = yandex_api_get('https://api.webmaster.yandex.net/v4/user/', $token);
    if (isset($r['error'])) return $r;
    return array('user_id' => isset($r['user_id']) ? $r['user_id'] : null);
}

// Список сайтов (хостов) в Вебмастере.
function yandex_webmaster_hosts($token) {
    $u = yandex_webmaster_user_id($token);
    // Пробрасываем реальную причину (напр. http_403 — нет доступа к Вебмастеру в токене)
    if (isset($u['error'])) return array('error' => 'user_' . $u['error']);
    if (empty($u['user_id'])) return array('error' => 'no_user');
    $r = yandex_api_get('https://api.webmaster.yandex.net/v4/user/' . $u['user_id'] . '/hosts/', $token);
    if (isset($r['error'])) return $r;
    $out = array();
    foreach (isset($r['hosts']) ? $r['hosts'] : array() as $h) {
        $out[] = array('host_id' => $h['host_id'], 'url' => isset($h['unicode_host_url']) ? $h['unicode_host_url'] : $h['ascii_host_url'], 'verified' => !empty($h['verified']));
    }
    return array('user_id' => $u['user_id'], 'hosts' => $out);
}

// Сводка по хосту: ИКС.
function yandex_webmaster_summary($token, $user_id, $host_id) {
    $summary = yandex_api_get('https://api.webmaster.yandex.net/v4/user/' . $user_id . '/hosts/' . rawurlencode($host_id) . '/summary/', $token);
    $out = array();
    if (!isset($summary['error'])) {
        $out['sqi'] = isset($summary['sqi']) ? (int)$summary['sqi'] : null; // ИКС
    }
    return $out;
}

// Кол-во страниц в поиске (последнее значение истории).
function yandex_webmaster_indexed($token, $user_id, $host_id) {
    $url = 'https://api.webmaster.yandex.net/v4/user/' . $user_id . '/hosts/' . rawurlencode($host_id) . '/search-urls/in-search/history/';
    $r = yandex_api_get($url, $token);
    if (isset($r['error'])) return null;
    $hist = isset($r['history']) ? $r['history'] : array();
    if (!$hist) return null;
    $last = end($hist);
    return isset($last['value']) ? (int)$last['value'] : null;
}

// Топ поисковых запросов по показам (с кликами) за период.
function yandex_webmaster_queries($token, $user_id, $host_id, $limit = 12, $date_from = null, $date_to = null) {
    $base = 'https://api.webmaster.yandex.net/v4/user/' . $user_id . '/hosts/' . rawurlencode($host_id) . '/search-queries/popular/';
    // query_indicator повторяется дважды — собираем строку вручную
    $qs = 'order_by=TOTAL_SHOWS&query_indicator=TOTAL_SHOWS&query_indicator=TOTAL_CLICKS&limit=' . (int)$limit;
    if ($date_from) $qs .= '&date_from=' . $date_from;
    if ($date_to)   $qs .= '&date_to=' . $date_to;
    $r = yandex_api_get($base . '?' . $qs, $token);
    if (isset($r['error'])) return array('error' => $r['error']);
    $out = array();
    foreach (isset($r['queries']) ? $r['queries'] : array() as $q) {
        $ind = isset($q['indicators']) ? $q['indicators'] : array();
        $out[] = array(
            'query'  => isset($q['query_text']) ? $q['query_text'] : (isset($q['query']['query_text']) ? $q['query']['query_text'] : ''),
            'shows'  => isset($ind['TOTAL_SHOWS'])  ? (int)round($ind['TOTAL_SHOWS'])  : null,
            'clicks' => isset($ind['TOTAL_CLICKS']) ? (int)round($ind['TOTAL_CLICKS']) : null,
        );
    }
    return array('queries' => $out);
}
