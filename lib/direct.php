<?php
/**
 * Интеграция с Яндекс.Директ (API v5). Режим только чтение: список кампаний + статистика.
 * Токен OAuth со scope direct:api хранится в project_integrations под провайдером yandex_direct.
 * Управление (создание/ставки) добавим отдельным слоем с подтверждением — здесь только выгрузка.
 */
require_once __DIR__ . '/db.php';

// Базовый URL API (боевой или песочница по флагу конфига).
function direct_base() {
    $cfg = app_config();
    return !empty($cfg['DIRECT_SANDBOX'])
        ? 'https://api-sandbox.direct.yandex.com/json/v5/'
        : 'https://api.direct.yandex.com/json/v5/';
}

// Логин клиентского аккаунта для заголовка Client-Login. Нужен, когда токен принадлежит
// представителю (организации/агентству), а работать надо с аккаунтом клиента — например
// аккаунт eLama e-NNNNNNNN под профилем porg-XXXXXX. Без логина заголовок не шлём.
// Вызов с аргументом — установить, без аргумента — прочитать текущий.
function direct_client_login($set = null) {
    static $login = '';
    if ($set !== null) $login = trim((string)$set);
    return $login;
}
// Заголовок Client-Login как массив (0 или 1 элемент) — подмешиваем в каждый запрос к API.
function direct_cl_headers() {
    $l = direct_client_login();
    return $l !== '' ? array('Client-Login: ' . $l) : array();
}

// Универсальный JSON-вызов сервиса Директа. Возвращает ['result'=>..] или ['error'=>..].
function direct_api($service, $method, $params, $token) {
    $body = json_encode(array('method' => $method, 'params' => $params), JSON_UNESCAPED_UNICODE);
    $ch = curl_init(direct_base() . $service);
    curl_setopt_array($ch, array(
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => $body,
        CURLOPT_HTTPHEADER     => array_merge(array(
            'Authorization: Bearer ' . $token,
            'Accept-Language: ru',
            'Content-Type: application/json; charset=utf-8',
        ), direct_cl_headers()),
        CURLOPT_TIMEOUT        => 40,
    ));
    $resp = curl_exec($ch);
    $http = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    unset($ch);
    $d = json_decode($resp, true);
    if ($http >= 400 || !is_array($d)) return array('error' => 'http_' . $http);
    if (isset($d['error'])) {
        // Ошибка API Директа: код + текст (напр. 58 — нет доступа к API). error_detail — конкретика (какое поле/значение)
        $e = $d['error'];
        $msg = isset($e['error_string']) ? $e['error_string'] : '';
        if (!empty($e['error_detail']) && $e['error_detail'] !== $msg) $msg = trim($msg . ' — ' . $e['error_detail']);
        return array('error' => 'api_' . (isset($e['error_code']) ? $e['error_code'] : '?'), 'message' => $msg);
    }
    return array('result' => isset($d['result']) ? $d['result'] : array());
}

// Информация об аккаунте, которому принадлежит токен (логин, валюта).
function direct_client_info($token) {
    $r = direct_api('clients', 'get', array('FieldNames' => array('Login', 'Currency')), $token);
    if (isset($r['error'])) return $r;
    $c = isset($r['result']['Clients'][0]) ? $r['result']['Clients'][0] : null;
    return array('login' => $c ? (isset($c['Login'])?$c['Login']:'') : '', 'currency' => $c ? (isset($c['Currency'])?$c['Currency']:'') : '');
}

// Баланс счёта. В API v5 его нет, поэтому берём из Live v4 (AccountManagement.Get).
// Возврат: array('amount'=>float, 'currency'=>str) либо null при любой ошибке/недоступности.
function direct_account_balance($token, $login, &$dbg = null) {
    if ($login === '') { if (is_array($dbg)) $dbg['skip']='no_login'; return null; }
    // Logins НЕ передаём: с ним требуется подключённый общий счёт (иначе FaultCode 515), а для
    // управляющего аккаунта v4 его всё равно игнорирует и отдаёт счёт самого токена.
    // Для клиентского аккаунта представителя работаем через заголовок Client-Login (как в v5):
    // тогда v4 возвращает счёт именно управляемого аккаунта. Для своего аккаунта заголовка нет.
    $payload = json_encode(array(
        'method' => 'AccountManagement',
        'token'  => $token,
        'locale' => 'ru',
        'param'  => array('Action' => 'Get'),
    ), JSON_UNESCAPED_UNICODE);
    $ch = curl_init('https://api.direct.yandex.ru/live/v4/json/');
    curl_setopt_array($ch, array(
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => $payload,
        CURLOPT_HTTPHEADER     => array_merge(array('Content-Type: application/json; charset=utf-8'), direct_cl_headers()),
        CURLOPT_TIMEOUT        => 12,
    ));
    $resp = curl_exec($ch);
    $http = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err  = curl_error($ch);
    curl_close($ch);
    if (is_array($dbg)) { $dbg['http']=$http; $dbg['curlErr']=$err; $dbg['body']=mb_substr((string)$resp, 0, 500); }
    if ($http !== 200 || !$resp) return null;
    $d = json_decode($resp, true);
    if (!isset($d['data']['Accounts'][0])) return null;
    $accounts = $d['data']['Accounts'];
    $acc = null;
    // Для клиентского аккаунта (представитель) берём именно его счёт по логину:
    // v4 на нераспознанный Logins может вернуть счёт самого токена — чужой баланс не показываем.
    $want = direct_client_login() !== '' ? direct_client_login() : $login;
    if (direct_client_login() !== '') {
        foreach ($accounts as $a) { if (isset($a['Login']) && $a['Login'] === $want) { $acc = $a; break; } }
        if (!$acc) { if (is_array($dbg)) $dbg['skip']='login_mismatch'; return null; }
    } else {
        $acc = $accounts[0];
    }
    if (!isset($acc['Amount'])) return null;
    return array('amount' => (float)$acc['Amount'], 'currency' => isset($acc['Currency']) ? $acc['Currency'] : '');
}

// Список кампаний с базовыми полями. $includeArchived=true — тянем и архивные.
// Явно перечисляем States: с пустым SelectionCriteria API иногда не отдаёт остановленные/ЕПК-кампании.
function direct_campaigns($token, $includeArchived = false) {
    $states = array('ON','OFF','SUSPENDED','ENDED','CONVERTED');
    if ($includeArchived) $states[] = 'ARCHIVED';
    $sel = array('States' => $states);
    $params = array(
        'SelectionCriteria' => $sel,
        'FieldNames' => array('Id', 'Name', 'State', 'Status', 'Type', 'DailyBudget'),
    );
    $r = direct_api('campaigns', 'get', $params, $token);
    if (isset($r['error'])) return $r;
    return array('campaigns' => isset($r['result']['Campaigns']) ? $r['result']['Campaigns'] : array());
}

// Имена/статусы кампаний по списку id (включая архивные) — для строк с «поздними»
// конверсиями: заявка дошла по кампании, которой уже нет в активном списке.
function direct_campaign_names($token, $ids) {
    $ids = array_values(array_unique(array_map('intval', (array)$ids)));
    if (!$ids) return array();
    $params = array(
        'SelectionCriteria' => array('Ids' => $ids),
        'FieldNames' => array('Id', 'Name', 'State', 'Type'),
    );
    $r = direct_api('campaigns', 'get', $params, $token);
    $out = array();
    if (!empty($r['result']['Campaigns'])) {
        foreach ($r['result']['Campaigns'] as $c) {
            $out[(string)$c['Id']] = array(
                'name' => isset($c['Name']) ? $c['Name'] : ('Кампания ' . $c['Id']),
                'state' => isset($c['State']) ? $c['State'] : 'ARCHIVED',
                'type' => isset($c['Type']) ? $c['Type'] : '',
            );
        }
    }
    return $out;
}

// Группы объявлений кампании.
function direct_adgroups($token, $campaign_id) {
    $r = direct_api('adgroups', 'get', array(
        'SelectionCriteria' => array('CampaignIds' => array((int)$campaign_id)),
        'FieldNames' => array('Id', 'Name', 'CampaignId'),
    ), $token);
    if (isset($r['error'])) return $r;
    return array('groups' => isset($r['result']['AdGroups']) ? $r['result']['AdGroups'] : array());
}

// Объявления кампании (тексты для текстово-графических/ЕПК-объявлений).
function direct_ads($token, $campaign_id) {
    $r = direct_api('ads', 'get', array(
        'SelectionCriteria' => array('CampaignIds' => array((int)$campaign_id)),
        'FieldNames' => array('Id', 'AdGroupId', 'State', 'Status', 'Type'),
        'TextAdFieldNames' => array('Title', 'Title2', 'Text', 'Href'),
    ), $token);
    if (isset($r['error'])) return $r;
    return array('ads' => isset($r['result']['Ads']) ? $r['result']['Ads'] : array());
}

// Отчёт производительности по срезу (группы/объявления) за период. $dim — AdGroupId или AdId.
// Возвращает карту id => [impr, clicks, cost, ctr, cpc].
function direct_perf_report($token, $campaign_id, $dim, $days = 30) {
    $to = date('Y-m-d'); $from = date('Y-m-d', strtotime('-' . ($days - 1) . ' day'));
    $params = array(
        // Фильтр по кампании в Reports API — через Filter (поле CampaignId, оператор IN), не CampaignIds
        'SelectionCriteria' => array('DateFrom' => $from, 'DateTo' => $to,
            'Filter' => array(array('Field' => 'CampaignId', 'Operator' => 'IN', 'Values' => array((string)$campaign_id)))),
        'FieldNames' => array($dim, 'Impressions', 'Clicks', 'Cost'),
        'ReportName' => strtolower($dim) . '_' . substr(md5($campaign_id . microtime()), 0, 12),
        'ReportType' => ($dim === 'AdId') ? 'AD_PERFORMANCE_REPORT' : 'ADGROUP_PERFORMANCE_REPORT',
        'DateRangeType' => 'CUSTOM_DATE', 'Format' => 'TSV', 'IncludeVAT' => 'YES', 'IncludeDiscount' => 'NO',
    );
    $body = json_encode(array('params' => $params), JSON_UNESCAPED_UNICODE);
    $headers = array_merge(array('Authorization: Bearer ' . $token, 'Accept-Language: ru',
        'Content-Type: application/json; charset=utf-8', 'processingMode: auto',
        'returnMoneyInMicros: false', 'skipReportHeader: true', 'skipReportSummary: true'), direct_cl_headers());
    for ($try = 0; $try < 8; $try++) {
        $ch = curl_init(direct_base() . 'reports');
        curl_setopt_array($ch, array(CURLOPT_RETURNTRANSFER=>true, CURLOPT_POST=>true,
            CURLOPT_POSTFIELDS=>$body, CURLOPT_HTTPHEADER=>$headers, CURLOPT_TIMEOUT=>90));
        $resp = curl_exec($ch); $http = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE); unset($ch);
        if ($http === 200) {
            $map = array();
            foreach (direct_parse_tsv($resp) as $row) {
                $id = isset($row[$dim]) ? $row[$dim] : ''; if ($id === '') continue;
                $nz = function($v){ return (isset($v) && $v!=='--' && $v!=='') ? $v : 0; };
                $impr = (int)$nz(isset($row['Impressions'])?$row['Impressions']:0);
                $clicks = (int)$nz(isset($row['Clicks'])?$row['Clicks']:0);
                $cost = (float)$nz(isset($row['Cost'])?$row['Cost']:0);
                $map[$id] = array('impr'=>$impr, 'clicks'=>$clicks, 'cost'=>round($cost,2),
                    'ctr'=>$impr?round($clicks/$impr*100,2):0, 'cpc'=>$clicks?round($cost/$clicks,2):0);
            }
            return array('map' => $map);
        }
        if ($http === 201 || $http === 202) { sleep(3); continue; }
        return array('error' => 'http_' . $http, 'message' => mb_substr((string)$resp, 0, 200));
    }
    return array('error' => 'report_timeout');
}

// Детали кампании: группы с вложенными объявлениями + статистика по каждой (за $days дней).
function direct_campaign_detail($token, $campaign_id, $days = 30) {
    $g = direct_adgroups($token, $campaign_id);
    if (isset($g['error'])) return $g;
    $a = direct_ads($token, $campaign_id);
    $ads = isset($a['ads']) ? $a['ads'] : array();
    // Статистика групп и объявлений (не критична — при ошибке отдаём без цифр)
    $gr = direct_perf_report($token, $campaign_id, 'AdGroupId', $days);
    $ar = direct_perf_report($token, $campaign_id, 'AdId', $days);
    $gmap = isset($gr['map']) ? $gr['map'] : array();
    $amap = isset($ar['map']) ? $ar['map'] : array();
    $statsError = isset($gr['error']) ? $gr['error'] : (isset($ar['error']) ? $ar['error'] : null);
    $statsErrorMsg = isset($gr['message']) ? $gr['message'] : (isset($ar['message']) ? $ar['message'] : '');
    $empty = array('impr'=>0,'clicks'=>0,'cost'=>0,'ctr'=>0,'cpc'=>0);
    // Раскладываем объявления по группам
    $by = array();
    foreach ($ads as $ad) {
        $gid = (string)$ad['AdGroupId'];
        if (!isset($by[$gid])) $by[$gid] = array();
        $t = isset($ad['TextAd']) ? $ad['TextAd'] : array();
        $aid = (string)$ad['Id'];
        $by[$gid][] = array(
            'id' => $ad['Id'], 'status' => isset($ad['Status'])?$ad['Status']:'', 'state' => isset($ad['State'])?$ad['State']:'',
            'title' => isset($t['Title'])?$t['Title']:'', 'title2' => isset($t['Title2'])?$t['Title2']:'',
            'text' => isset($t['Text'])?$t['Text']:'', 'href' => isset($t['Href'])?$t['Href']:'',
            'stats' => isset($amap[$aid]) ? $amap[$aid] : $empty,
        );
    }
    $groups = array();
    foreach ($g['groups'] as $grp) {
        $gid = (string)$grp['Id'];
        $groups[] = array('id' => $grp['Id'], 'name' => $grp['Name'],
            'stats' => isset($gmap[$gid]) ? $gmap[$gid] : $empty,
            'ads' => isset($by[$gid]) ? $by[$gid] : array());
    }
    return array('groups' => $groups, 'statsError' => $statsError, 'statsErrorMsg' => $statsErrorMsg);
}

// Статистика по кампаниям за период через сервис Reports (TSV). Деньги в рублях.
function direct_report($token, $date_from, $date_to, $goals = array()) {
    $report_name = 'campaigns_' . substr(md5($date_from . $date_to . microtime()), 0, 12);
    // Goals — параметр верхнего уровня params: конверсии считаются по выбранным целям («Заявки»)
    $params = array(
        'SelectionCriteria' => array('DateFrom' => $date_from, 'DateTo' => $date_to),
        'FieldNames' => array('CampaignId', 'CampaignName', 'Impressions', 'Clicks', 'Cost', 'Ctr', 'AvgCpc', 'Conversions', 'BounceRate'),
        'ReportName' => $report_name,
        'ReportType' => 'CAMPAIGN_PERFORMANCE_REPORT',
        'DateRangeType' => 'CUSTOM_DATE',
        'Format' => 'TSV',
        'IncludeVAT' => 'YES',
        'IncludeDiscount' => 'NO',
    );
    if (!empty($goals)) $params['Goals'] = array_values(array_map('intval', $goals));
    $body = json_encode(array('params' => $params), JSON_UNESCAPED_UNICODE);
    $headers = array_merge(array(
        'Authorization: Bearer ' . $token,
        'Accept-Language: ru',
        'Content-Type: application/json; charset=utf-8',
        'processingMode: auto',
        'returnMoneyInMicros: false',
        'skipReportHeader: true',
        'skipReportSummary: true',
    ), direct_cl_headers());
    // Отчёт может готовиться асинхронно (201/202) — несколько попыток с паузой.
    for ($try = 0; $try < 4; $try++) {
        $ch = curl_init(direct_base() . 'reports');
        curl_setopt_array($ch, array(
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $body,
            CURLOPT_HTTPHEADER     => $headers,
            CURLOPT_TIMEOUT        => 40,
        ));
        $resp = curl_exec($ch);
        $http = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        unset($ch);
        if ($http === 200) return array('rows' => direct_parse_tsv($resp));
        if ($http === 201 || $http === 202) { sleep(3); continue; } // ещё готовится
        return array('error' => 'http_' . $http, 'message' => mb_substr((string)$resp, 0, 300));
    }
    return array('error' => 'report_timeout');
}

// Итоги по аккаунту за период: сумма расхода и конверсий (по целям) — для KPI с M/Y.
// Возвращает ['cost','conv','clicks','impr'] либо ['error'=>..].
function direct_totals($token, $from, $to, $goals = array()) {
    $rep = direct_report($token, $from, $to, $goals);
    if (isset($rep['error'])) return $rep;
    $cell = function ($s, $k) { return (isset($s[$k]) && $s[$k] !== '--' && $s[$k] !== '') ? $s[$k] : 0; };
    $cost = 0; $conv = 0; $clicks = 0; $impr = 0;
    foreach ($rep['rows'] as $r) {
        $cost   += (float)$cell($r, 'Cost');
        $conv   += (int)$cell($r, 'Conversions');
        $clicks += (int)$cell($r, 'Clicks');
        $impr   += (int)$cell($r, 'Impressions');
    }
    return array('cost' => round($cost, 2), 'conv' => $conv, 'clicks' => $clicks, 'impr' => $impr);
}

// Разбор TSV отчёта в массив ассоциативных строк.
function direct_parse_tsv($tsv) {
    $lines = preg_split('/\r?\n/', trim((string)$tsv));
    if (!$lines || count($lines) < 2) return array();
    $head = explode("\t", array_shift($lines));
    $out = array();
    foreach ($lines as $ln) {
        if ($ln === '') continue;
        $cells = explode("\t", $ln);
        $row = array();
        foreach ($head as $i => $col) $row[$col] = isset($cells[$i]) ? $cells[$i] : '';
        $out[] = $row;
    }
    return $out;
}

// ---- Семантика и ставки (для рекомендаций, этап 1 — только чтение) -----------

// Ключевые фразы кампании с текущими ставками. Возвращает [{id, keyword, bid, group_id, state}].
function direct_keywords($token, $campaign_id) {
    $r = direct_api('keywords', 'get', array(
        'SelectionCriteria' => array('CampaignIds' => array((int)$campaign_id)),
        'FieldNames' => array('Id', 'Keyword', 'AdGroupId', 'State', 'Status', 'Bid', 'ContextBid'),
    ), $token);
    if (isset($r['error'])) return $r;
    $out = array();
    foreach ((isset($r['result']['Keywords']) ? $r['result']['Keywords'] : array()) as $k) {
        // Ставки в API приходят в микроединицах валюты — переводим в рубли
        $bid = isset($k['Bid']) ? round($k['Bid'] / 1000000, 2) : null;
        $out[] = array(
            'id' => $k['Id'], 'keyword' => isset($k['Keyword']) ? $k['Keyword'] : '',
            'group_id' => isset($k['AdGroupId']) ? $k['AdGroupId'] : '',
            'state' => isset($k['State']) ? $k['State'] : '', 'bid' => $bid,
        );
    }
    return array('keywords' => $out);
}

// Статистика по ключевым фразам кампании за период (CRITERIA_PERFORMANCE_REPORT).
// Возвращает карту CriterionId => [impressions, clicks, cost, conversions].
function direct_keyword_report($token, $campaign_id, $days = 30, $goals = array()) {
    $to = date('Y-m-d', strtotime('-1 day')); $from = date('Y-m-d', strtotime('-' . $days . ' day'));
    // Goals — на верхнем уровне params, а не в SelectionCriteria
    $params = array(
        'SelectionCriteria' => array('DateFrom' => $from, 'DateTo' => $to,
            'Filter' => array(array('Field' => 'CampaignId', 'Operator' => 'IN', 'Values' => array((string)$campaign_id)))),
        'FieldNames' => array('CriterionId', 'Criterion', 'Impressions', 'Clicks', 'Cost', 'Conversions'),
        'ReportName' => 'kw_' . substr(md5($campaign_id . microtime()), 0, 12),
        'ReportType' => 'CRITERIA_PERFORMANCE_REPORT',
        'DateRangeType' => 'CUSTOM_DATE',
        'Format' => 'TSV', 'IncludeVAT' => 'YES', 'IncludeDiscount' => 'NO',
    );
    if (!empty($goals)) $params['Goals'] = array_values(array_map('intval', $goals));
    $body = json_encode(array('params' => $params), JSON_UNESCAPED_UNICODE);
    $headers = array_merge(array(
        'Authorization: Bearer ' . $token, 'Accept-Language: ru',
        'Content-Type: application/json; charset=utf-8',
        'processingMode: auto', 'returnMoneyInMicros: false',
        'skipReportHeader: true', 'skipReportSummary: true',
    ), direct_cl_headers());
    for ($try = 0; $try < 5; $try++) {
        $ch = curl_init(direct_base() . 'reports');
        curl_setopt_array($ch, array(CURLOPT_RETURNTRANSFER=>true, CURLOPT_POST=>true,
            CURLOPT_POSTFIELDS=>$body, CURLOPT_HTTPHEADER=>$headers, CURLOPT_TIMEOUT=>60));
        $resp = curl_exec($ch); $http = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE); unset($ch);
        if ($http === 200) {
            $map = array();
            foreach (direct_parse_tsv($resp) as $row) {
                $id = isset($row['CriterionId']) ? $row['CriterionId'] : '';
                if ($id === '') continue;
                $nz = function($v){ return (isset($v) && $v !== '--' && $v !== '') ? $v : 0; };
                $map[$id] = array(
                    'impr' => (int)$nz(isset($row['Impressions'])?$row['Impressions']:0),
                    'clicks' => (int)$nz(isset($row['Clicks'])?$row['Clicks']:0),
                    'cost' => (float)$nz(isset($row['Cost'])?$row['Cost']:0),
                    'conv' => (int)$nz(isset($row['Conversions'])?$row['Conversions']:0),
                );
            }
            return array('map' => $map);
        }
        if ($http === 201 || $http === 202) { sleep(4); continue; }
        return array('error' => 'http_' . $http, 'message' => mb_substr((string)$resp, 0, 300));
    }
    return array('error' => 'report_timeout');
}

// Сводка по ключам кампании: фразы + ставки + статистика, отсортированные по расходу.
function direct_keywords_overview($token, $campaign_id, $days = 30, $goals = array()) {
    $kw = direct_keywords($token, $campaign_id);
    if (isset($kw['error'])) return $kw;
    $rep = direct_keyword_report($token, $campaign_id, $days, $goals);
    $map = isset($rep['map']) ? $rep['map'] : array();
    $items = array();
    foreach ($kw['keywords'] as $k) {
        $s = isset($map[$k['id']]) ? $map[$k['id']] : array('impr'=>0,'clicks'=>0,'cost'=>0,'conv'=>0);
        $cpa = $s['conv'] ? round($s['cost'] / $s['conv'], 2) : null;
        $items[] = array_merge($k, array(
            'impressions'=>$s['impr'], 'clicks'=>$s['clicks'], 'cost'=>$s['cost'],
            'conversions'=>$s['conv'], 'cpa'=>$cpa,
        ));
    }
    usort($items, function($a,$b){ return ($b['cost']<=>$a['cost']); });
    return array('keywords'=>$items, 'statsError'=>isset($rep['error'])?$rep['error']:null);
}

// ---- Кэш детализации кампании (группы/объявления) ----------------------------
// Отчёты Директа готовятся медленно, поэтому кэшируем готовый результат на TTL.
function direct_detail_cache_ensure() {
    static $done = false; if ($done) return;
    db()->exec("CREATE TABLE IF NOT EXISTS direct_detail_cache (
        project_id INT NOT NULL, campaign_id VARCHAR(32) NOT NULL, days INT NOT NULL,
        payload MEDIUMTEXT NOT NULL, updated_at INT NOT NULL,
        PRIMARY KEY (project_id, campaign_id, days)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $done = true;
}
// Группы/объявления меняются редко, поэтому держим кэш неделю.
// Сам кэш обновляется лениво по истечении недели, а кнопка «Обновить» чистит его сразу.
function direct_detail_cache_clear($pid) {
    direct_detail_cache_ensure();
    $st = db()->prepare('DELETE FROM direct_detail_cache WHERE project_id=?');
    $st->execute(array((int)$pid));
}
function direct_detail_cache_get($pid, $cid, $days, $ttl = 604800) {
    direct_detail_cache_ensure();
    $st = db()->prepare('SELECT payload, updated_at FROM direct_detail_cache WHERE project_id=? AND campaign_id=? AND days=?');
    $st->execute(array($pid, (string)$cid, (int)$days));
    $row = $st->fetch();
    if (!$row) return null;
    if (time() - (int)$row['updated_at'] > $ttl) return null; // протух
    $d = json_decode($row['payload'], true);
    return is_array($d) ? $d : null;
}
function direct_detail_cache_set($pid, $cid, $days, $data) {
    direct_detail_cache_ensure();
    $st = db()->prepare('INSERT INTO direct_detail_cache (project_id, campaign_id, days, payload, updated_at)
        VALUES (?,?,?,?,?) ON DUPLICATE KEY UPDATE payload=VALUES(payload), updated_at=VALUES(updated_at)');
    $st->execute(array($pid, (string)$cid, (int)$days, json_encode($data, JSON_UNESCAPED_UNICODE), time()));
}

// ---- Кэш сводки «Реклама» (overview + график) --------------------------------
// Сводка собирается медленно (campaigns.get + отчёты Reports API), поэтому держим
// готовый ответ сутки. Ключ учитывает период/цели/архив. Кнопка «Обновить» чистит кэш.
function direct_overview_cache_ensure() {
    static $done = false; if ($done) return;
    db()->exec("CREATE TABLE IF NOT EXISTS direct_overview_cache (
        project_id INT NOT NULL, ckey VARCHAR(32) NOT NULL,
        payload MEDIUMTEXT NOT NULL, updated_at INT NOT NULL,
        PRIMARY KEY (project_id, ckey)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $done = true;
}
function direct_overview_cache_get($pid, $ckey, $ttl = 86400) {
    direct_overview_cache_ensure();
    $st = db()->prepare('SELECT payload, updated_at FROM direct_overview_cache WHERE project_id=? AND ckey=?');
    $st->execute(array((int)$pid, (string)$ckey));
    $row = $st->fetch();
    if (!$row) return null;
    if (time() - (int)$row['updated_at'] > $ttl) return null; // протух
    return $row['payload']; // отдаём как есть (готовый JSON-ответ)
}
function direct_overview_cache_set($pid, $ckey, $json) {
    direct_overview_cache_ensure();
    $st = db()->prepare('INSERT INTO direct_overview_cache (project_id, ckey, payload, updated_at)
        VALUES (?,?,?,?) ON DUPLICATE KEY UPDATE payload=VALUES(payload), updated_at=VALUES(updated_at)');
    $st->execute(array((int)$pid, (string)$ckey, (string)$json, time()));
}
function direct_overview_cache_clear($pid) {
    direct_overview_cache_ensure();
    $st = db()->prepare('DELETE FROM direct_overview_cache WHERE project_id=?');
    $st->execute(array((int)$pid));
}

// ---- История статистики Директа (ночной сбор) -------------------------------

// Таблица дневных срезов расхода/конверсий по кампаниям. Идемпотентно.
function direct_stats_ensure_schema() {
    static $done = false;
    if ($done) return;
    db()->exec("CREATE TABLE IF NOT EXISTS direct_stats (
        id INT AUTO_INCREMENT PRIMARY KEY,
        project_id INT NOT NULL,
        stat_date DATE NOT NULL,
        campaign_id VARCHAR(32) NOT NULL,
        campaign_name VARCHAR(255) NOT NULL DEFAULT '',
        impressions INT NOT NULL DEFAULT 0,
        clicks INT NOT NULL DEFAULT 0,
        cost DECIMAL(12,2) NOT NULL DEFAULT 0,
        conversions INT NOT NULL DEFAULT 0,
        UNIQUE KEY uq_day_camp (project_id, stat_date, campaign_id),
        KEY idx_proj_date (project_id, stat_date)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $done = true;
}

// Дневной отчёт по кампаниям. Если заданы цели ($goals) — конверсии считаются только по ним
// (тогда они совпадают с «Заявками» в SEO-аналитике). Возвращает строки с полем Date.
function direct_report_daily($token, $date_from, $date_to, $goals = array()) {
    $report_name = 'daily_' . substr(md5($date_from . $date_to . microtime()), 0, 12);
    // Goals — параметр верхнего уровня params, НЕ поле SelectionCriteria (иначе ошибка 8000)
    $params = array(
        'SelectionCriteria' => array('DateFrom' => $date_from, 'DateTo' => $date_to),
        'FieldNames' => array('Date', 'CampaignId', 'CampaignName', 'Impressions', 'Clicks', 'Cost', 'Conversions'),
        'ReportName' => $report_name,
        'ReportType' => 'CAMPAIGN_PERFORMANCE_REPORT',
        'DateRangeType' => 'CUSTOM_DATE',
        'Format' => 'TSV',
        'IncludeVAT' => 'YES',
        'IncludeDiscount' => 'NO',
    );
    if (!empty($goals)) $params['Goals'] = array_values(array_map('intval', $goals));
    $body = json_encode(array('params' => $params), JSON_UNESCAPED_UNICODE);
    $headers = array_merge(array(
        'Authorization: Bearer ' . $token,
        'Accept-Language: ru',
        'Content-Type: application/json; charset=utf-8',
        'processingMode: auto',
        'returnMoneyInMicros: false',
        'skipReportHeader: true',
        'skipReportSummary: true',
    ), direct_cl_headers());
    for ($try = 0; $try < 5; $try++) {
        $ch = curl_init(direct_base() . 'reports');
        curl_setopt_array($ch, array(
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $body,
            CURLOPT_HTTPHEADER     => $headers,
            CURLOPT_TIMEOUT        => 60,
        ));
        $resp = curl_exec($ch);
        $http = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        unset($ch);
        if ($http === 200) return array('rows' => direct_parse_tsv($resp));
        if ($http === 201 || $http === 202) { sleep(4); continue; }
        return array('error' => 'http_' . $http, 'message' => mb_substr((string)$resp, 0, 300));
    }
    return array('error' => 'report_timeout');
}

// Сбор истории за последние $days дней и upsert в direct_stats. Обычно $days=7 —
// небольшой перехлёст, чтобы поправить дни, по которым статистика ещё дособиралась.
function direct_stats_collect($project_id, $token, $goals = array(), $days = 7) {
    direct_stats_ensure_schema();
    $to = date('Y-m-d', strtotime('-1 day')); // до вчера включительно (сегодня ещё неполный)
    $from = date('Y-m-d', strtotime('-' . $days . ' day'));
    $rep = direct_report_daily($token, $from, $to, $goals);
    if (isset($rep['error'])) return $rep;
    $ins = db()->prepare("INSERT INTO direct_stats
        (project_id, stat_date, campaign_id, campaign_name, impressions, clicks, cost, conversions)
        VALUES (?,?,?,?,?,?,?,?)
        ON DUPLICATE KEY UPDATE campaign_name=VALUES(campaign_name), impressions=VALUES(impressions),
        clicks=VALUES(clicks), cost=VALUES(cost), conversions=VALUES(conversions)");
    $rows = 0;
    foreach ($rep['rows'] as $r) {
        $date = isset($r['Date']) ? $r['Date'] : '';
        $cid  = isset($r['CampaignId']) ? $r['CampaignId'] : '';
        if ($date === '' || $cid === '') continue;
        $num = function($v){ return (isset($v) && $v !== '--' && $v !== '') ? $v : 0; };
        $ins->execute(array(
            $project_id, $date, $cid, isset($r['CampaignName']) ? $r['CampaignName'] : '',
            (int)$num(isset($r['Impressions'])?$r['Impressions']:0),
            (int)$num(isset($r['Clicks'])?$r['Clicks']:0),
            (float)$num(isset($r['Cost'])?$r['Cost']:0),
            (int)$num(isset($r['Conversions'])?$r['Conversions']:0),
        ));
        $rows++;
    }
    return array('rows' => $rows, 'from' => $from, 'to' => $to);
}

// Живой дневной ряд за произвольный период (из отчёта Директа, а не из БД) — для графика,
// который должен меняться при смене фильтра дат. Возвращает [{date,cost,clicks,conv}] по возрастанию.
function direct_daily_series($token, $date_from, $date_to, $goals = array()) {
    $rep = direct_report_daily($token, $date_from, $date_to, $goals);
    if (isset($rep['error'])) return array();
    $by = array();
    foreach ($rep['rows'] as $r) {
        $d = isset($r['Date']) ? $r['Date'] : ''; if ($d === '') continue;
        if (!isset($by[$d])) $by[$d] = array('cost'=>0,'impr'=>0,'clicks'=>0,'conv'=>0);
        $nz = function($v){ return (isset($v) && $v!=='--' && $v!=='') ? $v : 0; };
        $by[$d]['cost']   += (float)$nz(isset($r['Cost'])?$r['Cost']:0);
        $by[$d]['impr']   += (int)$nz(isset($r['Impressions'])?$r['Impressions']:0);
        $by[$d]['clicks'] += (int)$nz(isset($r['Clicks'])?$r['Clicks']:0);
        $by[$d]['conv']   += (int)$nz(isset($r['Conversions'])?$r['Conversions']:0);
    }
    ksort($by);
    $out = array();
    foreach ($by as $d => $v) $out[] = array('date'=>$d, 'cost'=>round($v['cost'],2), 'impr'=>$v['impr'], 'clicks'=>$v['clicks'], 'conv'=>$v['conv']);
    return $out;
}

// Ряд дневных итогов (по всем кампаниям) для графика: расход, клики, конверсии по датам.
function direct_stats_series($project_id, $days = 30) {
    direct_stats_ensure_schema();
    $st = db()->prepare("SELECT stat_date,
            SUM(impressions) impr, SUM(clicks) clicks, SUM(cost) cost, SUM(conversions) conv
        FROM direct_stats WHERE project_id=? AND stat_date >= (CURDATE() - INTERVAL ? DAY)
        GROUP BY stat_date ORDER BY stat_date");
    $st->execute(array($project_id, (int)$days));
    $out = array();
    foreach ($st->fetchAll() as $r) {
        $out[] = array(
            'date'  => $r['stat_date'],
            'cost'  => round((float)$r['cost'], 2),
            'impr'  => (int)$r['impr'],
            'clicks'=> (int)$r['clicks'],
            'conv'  => (int)$r['conv'],
        );
    }
    return $out;
}

// Сводка: кампании + статистика за период, объединённые по CampaignId.
function direct_overview($token, $days = 30, $goals = array(), $includeArchived = false, $from = null, $to = null) {
    // Явные from/to (сегодня/вчера/произвольный) имеют приоритет над $days
    if ($from && $to) { $days = (int)floor((strtotime($to) - strtotime($from)) / 86400) + 1; if ($days < 1) $days = 1; }
    else { $to = date('Y-m-d'); $from = date('Y-m-d', strtotime('-' . ($days - 1) . ' day')); }
    $ci = direct_client_info($token);
    $account = isset($ci['login']) ? $ci['login'] : '';
    $camps = direct_campaigns($token, $includeArchived);
    if (isset($camps['error'])) return $camps;
    $rep = direct_report($token, $from, $to, $goals);
    // Прошлый период той же длины (сразу перед текущим) — для сравнения динамики
    $pto = date('Y-m-d', strtotime($from . ' -1 day'));
    $pfrom = date('Y-m-d', strtotime($pto . ' -' . ($days - 1) . ' day'));
    $repPrev = direct_report($token, $pfrom, $pto, $goals);
    // статистика не критична — если отчёт не собрался, отдаём кампании без цифр
    $stats = array(); $statsPrev = array();
    if (!isset($rep['error'])) {
        foreach ($rep['rows'] as $row) {
            $id = isset($row['CampaignId']) ? $row['CampaignId'] : '';
            if ($id === '') continue;
            $stats[$id] = $row;
        }
    }
    if (!isset($repPrev['error'])) {
        foreach ($repPrev['rows'] as $row) {
            $id = isset($row['CampaignId']) ? $row['CampaignId'] : '';
            if ($id === '') continue;
            $statsPrev[$id] = $row;
        }
    }
    // Число из ячейки отчёта («--» и пусто → 0)
    $cell = function($s, $k){ return (isset($s[$k]) && $s[$k]!=='--' && $s[$k]!=='') ? $s[$k] : 0; };
    $items = array();
    $tot = array('impr'=>0,'clicks'=>0,'cost'=>0,'conv'=>0);
    $totPrev = array('impr'=>0,'clicks'=>0,'cost'=>0,'conv'=>0);
    $totBounced = 0.0; $totBouncedPrev = 0.0; // для взвешенных по кликам отказов
    $archived = 0;
    foreach ($camps['campaigns'] as $c) {
        // Архивные прячем, только если их не запросили явно
        if (!$includeArchived && isset($c['State']) && $c['State'] === 'ARCHIVED') { $archived++; continue; }
        $id = (string)$c['Id'];
        $s = isset($stats[$id]) ? $stats[$id] : array();
        $sp = isset($statsPrev[$id]) ? $statsPrev[$id] : array();
        $impr = (int)$cell($s,'Impressions'); $clicks = (int)$cell($s,'Clicks');
        $cost = (float)$cell($s,'Cost'); $conv = (int)$cell($s,'Conversions');
        $pImpr = (int)$cell($sp,'Impressions'); $pClicks = (int)$cell($sp,'Clicks');
        $pCost = (float)$cell($sp,'Cost'); $pConv = (int)$cell($sp,'Conversions');
        $ctr = $impr ? round($clicks / $impr * 100, 2) : 0;
        $cpc = $clicks ? round($cost / $clicks, 2) : 0;
        $cpa = $conv ? round($cost / $conv, 2) : null;
        $br = (float)$cell($s,'BounceRate'); $pbr = (float)$cell($sp,'BounceRate');
        $tot['impr']+=$impr; $tot['clicks']+=$clicks; $tot['cost']+=$cost; $tot['conv']+=$conv;
        $totBounced += $clicks*$br/100; $totBouncedPrev += $pClicks*$pbr/100;
        $totPrev['impr']+=$pImpr; $totPrev['clicks']+=$pClicks; $totPrev['cost']+=$pCost; $totPrev['conv']+=$pConv;
        $items[] = array(
            'id'=>$id, 'name'=>$c['Name'], 'state'=>$c['State'], 'status'=>$c['Status'], 'type'=>$c['Type'],
            'impressions'=>$impr, 'clicks'=>$clicks, 'cost'=>$cost, 'conversions'=>$conv,
            'ctr'=>$ctr, 'cpc'=>$cpc, 'cpa'=>$cpa, 'bounce'=>round($br,1),
            // Прошлый период по кампании (для стрелок динамики в таблице)
            'prev'=>array('impressions'=>$pImpr, 'clicks'=>$pClicks, 'cost'=>round($pCost,2), 'conversions'=>$pConv, 'bounce'=>round($pbr,1)),
        );
    }
    // Кампании «Мастер кампаний»/ЕПК не приходят в campaigns.get, но есть в отчёте Reports API.
    // Добавляем их из отчёта, иначе теряются их расход и конверсии (как было с МК-кампаниями).
    $seen = array(); foreach ($camps['campaigns'] as $c) $seen[(string)$c['Id']] = true;
    $extraIds = array();
    foreach ($stats as $id => $row)     { if ($id !== '' && empty($seen[(string)$id])) $extraIds[(string)$id] = true; }
    foreach ($statsPrev as $id => $row) { if ($id !== '' && empty($seen[(string)$id])) $extraIds[(string)$id] = true; }
    if ($extraIds) {
        $meta = direct_campaign_names($token, array_keys($extraIds)); // имя/статус/тип, если доступны
        foreach (array_keys($extraIds) as $id) {
            $s = isset($stats[$id]) ? $stats[$id] : array();
            $sp = isset($statsPrev[$id]) ? $statsPrev[$id] : array();
            $impr=(int)$cell($s,'Impressions'); $clicks=(int)$cell($s,'Clicks');
            $cost=(float)$cell($s,'Cost'); $conv=(int)$cell($s,'Conversions');
            $pImpr=(int)$cell($sp,'Impressions'); $pClicks=(int)$cell($sp,'Clicks');
            $pCost=(float)$cell($sp,'Cost'); $pConv=(int)$cell($sp,'Conversions');
            $ctr=$impr?round($clicks/$impr*100,2):0; $cpc=$clicks?round($cost/$clicks,2):0; $cpa=$conv?round($cost/$conv,2):null;
            $br=(float)$cell($s,'BounceRate'); $pbr=(float)$cell($sp,'BounceRate');
            $nm = isset($meta[$id]['name']) ? $meta[$id]['name']
                 : ((isset($s['CampaignName']) && $s['CampaignName']!=='') ? $s['CampaignName']
                   : ((isset($sp['CampaignName']) && $sp['CampaignName']!=='') ? $sp['CampaignName'] : ('Кампания '.$id)));
            $tot['impr']+=$impr; $tot['clicks']+=$clicks; $tot['cost']+=$cost; $tot['conv']+=$conv;
            $totBounced += $clicks*$br/100; $totBouncedPrev += $pClicks*$pbr/100;
            $totPrev['impr']+=$pImpr; $totPrev['clicks']+=$pClicks; $totPrev['cost']+=$pCost; $totPrev['conv']+=$pConv;
            $items[] = array(
                'id'=>(string)$id, 'name'=>$nm,
                'state'=>isset($meta[$id]['state']) ? $meta[$id]['state'] : 'ON',
                'status'=>'', 'type'=>isset($meta[$id]['type']) ? $meta[$id]['type'] : 'UNIFIED_CAMPAIGN',
                'impressions'=>$impr, 'clicks'=>$clicks, 'cost'=>$cost, 'conversions'=>$conv,
                'ctr'=>$ctr, 'cpc'=>$cpc, 'cpa'=>$cpa, 'bounce'=>round($br,1),
                'prev'=>array('impressions'=>$pImpr, 'clicks'=>$pClicks, 'cost'=>round($pCost,2), 'conversions'=>$pConv, 'bounce'=>round($pbr,1)),
            );
        }
    }
    $tot['ctr'] = $tot['impr'] ? round($tot['clicks']/$tot['impr']*100,2) : 0;
    $tot['cpc'] = $tot['clicks'] ? round($tot['cost']/$tot['clicks'],2) : 0;
    $tot['cpa'] = $tot['conv'] ? round($tot['cost']/$tot['conv'],2) : null;
    $tot['bounce'] = $tot['clicks'] ? round($totBounced/$tot['clicks']*100,1) : null;         // отказы, взвеш. по кликам
    $totPrev['bounce'] = $totPrev['clicks'] ? round($totBouncedPrev/$totPrev['clicks']*100,1) : null;
    return array(
        'items'=>$items, 'totals'=>$tot, 'totalsPrev'=>$totPrev, 'from'=>$from, 'to'=>$to, 'account'=>$account,
        'archived'=>$archived,
        'statsError'=>isset($rep['error']) ? $rep['error'] : null,
    );
}

/* ─────────────── Запись в Директ (Этап 4): создание кампаний из черновика ───────────────
 * Всё создаётся НА ПАУЗЕ (черновик), автозапуска нет. Деньги = подтверждение на стороне ЛК. */

// ID региона Яндекса по названию города (для гео-групп). 225 = Россия (фолбэк).
function direct_region_id($cityName) {
    static $map = array(
        'москва'=>213,'санкт-петербург'=>2,'новосибирск'=>65,'екатеринбург'=>54,'казань'=>43,
        'нижний новгород'=>47,'челябинск'=>56,'красноярск'=>62,'самара'=>51,'уфа'=>172,
        'ростов-на-дону'=>39,'краснодар'=>35,'омск'=>66,'воронеж'=>193,'пермь'=>50,'волгоград'=>38,
        'саратов'=>194,'тюмень'=>55,'тольятти'=>240,'ижевск'=>44,'барнаул'=>197,'иркутск'=>63,
        'хабаровск'=>76,'владивосток'=>75,'ярославль'=>16,'махачкала'=>28,
    );
    $c = mb_strtolower(trim((string)$cityName));
    return isset($map[$c]) ? $map[$c] : null;
}

// Достать первый Id из ответа add-метода (учитывая возможные предупреждения).
function direct_add_first_id($result, $listKey) {
    if (isset($result['error'])) return $result;
    $list = isset($result['result'][$listKey]) ? $result['result'][$listKey] : array();
    $row = isset($list[0]) ? $list[0] : null;
    if (!$row) return array('error' => 'no_result');
    if (isset($row['Errors'][0])) {
        $e = $row['Errors'][0];
        // Details содержит конкретику (какое поле/значение не так) — добавляем к Message для диагностики
        $msg = isset($e['Message']) ? $e['Message'] : '';
        if (!empty($e['Details'])) $msg = trim($msg . ' — ' . $e['Details']);
        return array('error' => 'api_' . (isset($e['Code']) ? $e['Code'] : '?'), 'message' => $msg);
    }
    return array('id' => isset($row['Id']) ? (int)$row['Id'] : 0);
}

// Создать кампанию (TextCampaign) на паузе. $camp — элемент черновика. Возвращает ['id'=>..] или ['error'..].
function direct_campaign_create($token, $camp) {
    $daily = isset($camp['daily']) && $camp['daily'] > 0 ? (float)$camp['daily'] : 500;
    $weekly = max(300, $daily * 7);
    $wb = array('BiddingStrategyType' => 'WB_MAXIMUM_CLICKS', 'WbMaximumClicks' => array('WeeklySpendLimit' => (int)round($weekly * 1e6)));
    $off = array('BiddingStrategyType' => 'SERVING_OFF');
    // Тип кампании: rsya → показы в сети (Поиск выключен), иначе только Поиск.
    $isRsya = isset($camp['type']) && $camp['type'] === 'rsya';
    $item = array(
        'Name'      => mb_substr(direct_clean_text($camp['name']), 0, 255),
        'StartDate' => date('Y-m-d'),
        'TextCampaign' => array(
            'BiddingStrategy' => array(
                'Search'  => $isRsya ? $off : $wb,
                'Network' => $isRsya ? $wb  : $off,
            ),
        ),
    );
    // Минус-слова на уровне кампании (чистим: только буквы/цифры/пробел/дефис, иначе Директ ругается на символы вроде %)
    if (!empty($camp['minus_words']) && is_array($camp['minus_words'])) {
        $mw = array();
        foreach ($camp['minus_words'] as $w) {
            $w = preg_replace('/\{[^}]*\}/u', ' ', (string)$w);
            $w = preg_replace('/[^\p{L}\p{N}\s\-]/u', ' ', $w);
            $w = trim(preg_replace('/\s{2,}/u', ' ', $w));
            // отбрасываем чисто числовые и пустые
            if ($w !== '' && !preg_match('/^\d+$/', $w)) $mw[] = $w;
        }
        if ($mw) $item['NegativeKeywords'] = array('Items' => array_slice(array_values(array_unique($mw)), 0, 50));
    }
    $r = direct_api('campaigns', 'add', array('Campaigns' => array($item)), $token);
    return direct_add_first_id($r, 'AddResults');
}

// Создать группу объявлений. $regionIds — массив ID регионов (по умолчанию 225 = Россия). $minus — групповые минус-слова.
function direct_adgroup_create($token, $campaign_id, $name, $regionIds = array(225), $minus = array()) {
    $item = array(
        'Name'       => mb_substr(direct_clean_text($name), 0, 255),
        'CampaignId' => (int)$campaign_id,
        'RegionIds'  => !empty($regionIds) ? array_map('intval', $regionIds) : array(225),
    );
    $mw = array();
    foreach ((array)$minus as $w) { $w = direct_norm_keyword($w); if ($w !== '' && !preg_match('/^\d+$/', $w)) $mw[] = $w; }
    if ($mw) $item['NegativeKeywords'] = array('Items' => array_slice(array_values(array_unique($mw)), 0, 50));
    $r = direct_api('adgroups', 'add', array('AdGroups' => array($item)), $token);
    return direct_add_first_id($r, 'AddResults');
}

// Нормализовать фразу под требования Директа (токены, допустимые символы).
function direct_norm_keyword($p) {
    $p = preg_replace('/\{[^}]*\}/u', ' ', (string)$p);
    $p = preg_replace('/[^\p{L}\p{N}\s\+\-!\[\]"]/u', ' ', $p);
    return trim(preg_replace('/\s{2,}/u', ' ', $p));
}

// Добавить ключевые фразы в группу. $phrases — массив строк.
// Возвращает ['added'=>N, 'created'=>[['phrase'=>..,'id'=>..], ...]] или ['error'..].
function direct_keywords_create($token, $adgroup_id, $phrases) {
    $items = array(); $sent = array();
    foreach ($phrases as $p) {
        $p = direct_norm_keyword($p);
        if ($p === '') continue;
        $items[] = array('AdGroupId' => (int)$adgroup_id, 'Keyword' => mb_substr($p, 0, 4096));
        $sent[] = $p;
    }
    if (empty($items)) return array('added' => 0, 'created' => array());
    $r = direct_api('keywords', 'add', array('Keywords' => $items), $token);
    if (isset($r['error'])) return $r;
    $res = isset($r['result']['AddResults']) ? $r['result']['AddResults'] : array();
    $ok = 0; $err = ''; $created = array();
    foreach ($res as $i => $row) {
        if (isset($row['Id'])) { $ok++; $created[] = array('phrase' => isset($sent[$i]) ? $sent[$i] : '', 'id' => (int)$row['Id']); }
        elseif (isset($row['Errors'][0]['Message']) && $err === '') $err = $row['Errors'][0]['Message'];
    }
    return array('added' => $ok, 'message' => $err, 'created' => $created);
}

// Получить фразы кампании: [['id'=>,'phrase'=>,'adgroup'=>], ...]
function direct_keywords_list($token, $campaign_id) {
    $r = direct_api('keywords', 'get', array(
        'SelectionCriteria' => array('CampaignIds' => array((int)$campaign_id)),
        'FieldNames' => array('Id', 'Keyword', 'AdGroupId'),
    ), $token);
    if (isset($r['error'])) return $r;
    $out = array();
    foreach (isset($r['result']['Keywords']) ? $r['result']['Keywords'] : array() as $k) {
        $out[] = array('id' => (int)$k['Id'], 'phrase' => isset($k['Keyword']) ? $k['Keyword'] : '', 'adgroup' => (int)$k['AdGroupId']);
    }
    return array('keywords' => $out);
}

// Удалить фразы по ID.
function direct_keywords_delete($token, $ids) {
    $ids = array_values(array_filter(array_map('intval', (array)$ids)));
    if (empty($ids)) return array('deleted' => 0);
    $r = direct_api('keywords', 'delete', array('SelectionCriteria' => array('Ids' => $ids)), $token);
    if (isset($r['error'])) return $r;
    return array('deleted' => count($ids));
}

// Обновить группу (имя и/или регионы).
function direct_adgroup_update($token, $adgroup_id, $name = null, $regionIds = null) {
    $item = array('Id' => (int)$adgroup_id);
    if ($name !== null) $item['Name'] = mb_substr(direct_clean_text($name), 0, 255);
    if ($regionIds !== null && !empty($regionIds)) $item['RegionIds'] = array_map('intval', $regionIds);
    $r = direct_api('adgroups', 'update', array('AdGroups' => array($item)), $token);
    return direct_add_first_id($r, 'UpdateResults');
}

// Удалить группы по ID. Считаем РЕАЛЬНО удалённые (по DeleteResults), а не число запрошенных —
// иначе при отказе per-item группы «числятся удалёнными», но копятся в кабинете.
function direct_adgroups_delete($token, $ids) {
    $ids = array_values(array_filter(array_map('intval', (array)$ids)));
    if (empty($ids)) return array('deleted' => 0);
    $r = direct_api('adgroups', 'delete', array('SelectionCriteria' => array('Ids' => $ids)), $token);
    if (isset($r['error'])) return $r;
    $results = isset($r['result']['DeleteResults']) ? $r['result']['DeleteResults'] : array();
    if (empty($results)) return array('deleted' => count($ids)); // старое поведение, если структура иная
    $deleted = 0; $errMsg = '';
    foreach ($results as $row) {
        if (isset($row['Errors'][0])) {
            if ($errMsg === '') { $er = $row['Errors'][0];
                $errMsg = 'api_' . (isset($er['Code']) ? $er['Code'] : '?') . ' ' . (isset($er['Message']) ? $er['Message'] : '') . (!empty($er['Details']) ? (' — ' . $er['Details']) : ''); }
        } else $deleted++;
    }
    $out = array('deleted' => $deleted);
    if ($errMsg !== '') $out['warn'] = $errMsg; // не роняем, но сообщаем причину
    return $out;
}

// Обновить кампанию: имя, недельный бюджет (через стратегию), минус-слова.
function direct_campaign_update($token, $campaign_id, $camp) {
    $daily = isset($camp['daily']) && $camp['daily'] > 0 ? (float)$camp['daily'] : 500;
    $weekly = max(300, $daily * 7);
    $wb = array('BiddingStrategyType' => 'WB_MAXIMUM_CLICKS', 'WbMaximumClicks' => array('WeeklySpendLimit' => (int)round($weekly * 1e6)));
    $off = array('BiddingStrategyType' => 'SERVING_OFF');
    $isRsya = isset($camp['type']) && $camp['type'] === 'rsya';
    $item = array(
        'Id' => (int)$campaign_id,
        'Name' => mb_substr(direct_clean_text(isset($camp['name']) ? $camp['name'] : ''), 0, 255),
        'TextCampaign' => array('BiddingStrategy' => array(
            'Search'  => $isRsya ? $off : $wb,
            'Network' => $isRsya ? $wb  : $off,
        )),
    );
    if (isset($camp['minus_words']) && is_array($camp['minus_words'])) {
        $mw = array();
        foreach ($camp['minus_words'] as $w) {
            $w = preg_replace('/[^\p{L}\p{N}\s\-]/u', ' ', preg_replace('/\{[^}]*\}/u', ' ', (string)$w));
            $w = trim(preg_replace('/\s{2,}/u', ' ', $w));
            if ($w !== '' && !preg_match('/^\d+$/', $w)) $mw[] = $w;
        }
        $item['NegativeKeywords'] = array('Items' => array_slice(array_values(array_unique($mw)), 0, 50));
    }
    $r = direct_api('campaigns', 'update', array('Campaigns' => array($item)), $token);
    return direct_add_first_id($r, 'UpdateResults');
}

// Обновить текстовое объявление по ID. $utm — шаблон UTM-меток.
function direct_ad_update($token, $ad_id, $ad, $utm = '') {
    $textAd = array(
        'Title' => mb_substr(direct_clean_text(isset($ad['title']) ? $ad['title'] : ''), 0, 56),
        'Text'  => mb_substr(direct_clean_text(isset($ad['text']) ? $ad['text'] : ''), 0, 81),
    );
    $t2 = direct_clean_text(isset($ad['title2']) ? $ad['title2'] : '');
    if ($t2 !== '') $textAd['Title2'] = mb_substr($t2, 0, 30);
    if (!empty($ad['url'])) $textAd['Href'] = direct_apply_utm((string)$ad['url'], $utm);
    if (!empty($ad['display'])) $textAd['DisplayUrlPath'] = mb_substr(preg_replace('/[^\w\-\/]/u', '', (string)$ad['display']), 0, 20);
    if (!empty($ad['image_hash'])) $textAd['AdImageHash'] = (string)$ad['image_hash'];
    $item = array('Id' => (int)$ad_id, 'TextAd' => $textAd);
    $r = direct_api('ads', 'update', array('Ads' => array($item)), $token);
    return direct_add_first_id($r, 'UpdateResults');
}

// Удалить объявления по ID.
function direct_ads_delete($token, $ids) {
    $ids = array_values(array_filter(array_map('intval', (array)$ids)));
    if (empty($ids)) return array('deleted' => 0);
    $r = direct_api('ads', 'delete', array('SelectionCriteria' => array('Ids' => $ids)), $token);
    if (isset($r['error'])) return $r;
    return array('deleted' => count($ids));
}

// Очистка текста под требования Директа: убираем незакрытые шаблонные токены {..},
// управляющие символы и лишние пробелы, срезаем висящий предлог в конце (после удаления {Город}).
function direct_clean_text($s) {
    $s = (string)$s;
    $s = preg_replace('/\{[^}]*\}/u', ' ', $s);   // токены {Город} и т.п.
    $s = preg_replace('/[\x00-\x1F]+/u', ' ', $s); // управляющие символы
    $s = preg_replace('/\s{2,}/u', ' ', $s);
    $s = trim($s);
    $s = preg_replace('/\s+(в|во|на|по|из|от|для|о|об)$/iu', '', $s); // висящий предлог
    return trim($s);
}

// Шаблон UTM-меток по умолчанию (динамические параметры Директа подставляются самим Директом).
function direct_default_utm() {
    return 'utm_source=yandex&utm_medium=cpc&utm_campaign={campaign_id}&utm_content={ad_id}&utm_term={keyword}';
}

// Добавить UTM-метку к ссылке. $tpl — строка query-параметров (может содержать макросы {campaign_id} и т.п.).
// Уже размеченные ссылки (есть utm_source) не трогаем. Якорь #.. сохраняем в конце.
function direct_apply_utm($url, $tpl) {
    $url = trim((string)$url);
    $tpl = trim((string)$tpl);
    if ($url === '' || $tpl === '') return $url;
    if (stripos($url, 'utm_source') !== false) return $url; // уже размечено
    $tpl = ltrim($tpl, "?&");
    // Отделяем якорь (#..), чтобы метки шли в query, а не после решётки
    $frag = '';
    $hp = strpos($url, '#');
    if ($hp !== false) { $frag = substr($url, $hp); $url = substr($url, 0, $hp); }
    $sep = (strpos($url, '?') === false) ? '?' : '&';
    return $url . $sep . $tpl . $frag;
}

// Загрузить изображение в аккаунт (adimages.add). $data — сырые байты картинки. Возвращает ['hash'=>AdImageHash] или ['error'..].
function direct_image_upload($token, $name, $data) {
    if ($data === '' || $data === null) return array('error' => 'no_data', 'message' => 'Пустое изображение');
    $b64 = base64_encode($data);
    // Лимит Директа ~10 МБ на изображение
    if (strlen($b64) > 14 * 1024 * 1024) return array('error' => 'too_big', 'message' => 'Изображение больше 10 МБ');
    $name = mb_substr(preg_replace('/[\x00-\x1F]+/u', ' ', (string)$name), 0, 255);
    if ($name === '') $name = 'img_' . substr(md5($b64), 0, 8);
    $item = array('Name' => $name, 'ImageData' => $b64);
    $r = direct_api('adimages', 'add', array('AdImages' => array($item)), $token);
    if (isset($r['error'])) return $r;
    $res = isset($r['result']['AddResults'][0]) ? $r['result']['AddResults'][0] : array();
    if (isset($res['AdImageHash'])) return array('hash' => $res['AdImageHash']);
    if (isset($res['Errors'][0]['Message'])) return array('error' => 'api', 'message' => $res['Errors'][0]['Message']);
    return array('error' => 'unknown', 'message' => 'Не удалось загрузить изображение');
}

// Создать набор быстрых ссылок (sitelinks). $links — [['title'=>..,'href'=>..], ...]. Возвращает ['id'=>SetId].
function direct_sitelinks_create($token, $links) {
    $items = array();
    foreach ($links as $l) {
        $t = direct_clean_text(isset($l['title']) ? $l['title'] : '');
        $h = trim((string)(isset($l['href']) ? $l['href'] : ''));
        if ($t === '' || $h === '') continue;
        $items[] = array('Title' => mb_substr($t, 0, 30), 'Href' => $h);
        if (count($items) >= 4) break;
    }
    if (empty($items)) return array('id' => 0);
    // ВАЖНО: параметр называется SitelinksSets (с «s» после Sitelinks), а не SitelinkSets
    $r = direct_api('sitelinks', 'add', array('SitelinksSets' => array(array('Sitelinks' => $items))), $token);
    return direct_add_first_id($r, 'AddResults');
}

// Создать текстовое объявление в группе. $ad — элемент черновика. $utm — шаблон UTM-меток (применяется к ссылкам).
// Возвращает ['id'=>..] или ['error'..].
function direct_ad_create($token, $adgroup_id, $ad, $utm = '') {
    $title = direct_clean_text(isset($ad['title']) ? $ad['title'] : '');
    $textAd = array(
        'Title' => mb_substr($title, 0, 56),
        'Text'  => mb_substr(direct_clean_text(isset($ad['text']) ? $ad['text'] : ''), 0, 81),
        'Mobile'=> 'NO',
    );
    $title2 = direct_clean_text(isset($ad['title2']) ? $ad['title2'] : '');
    if ($title2 !== '') $textAd['Title2'] = mb_substr($title2, 0, 30);
    $url = trim((string)(isset($ad['url']) ? $ad['url'] : ''));
    if ($url !== '') $textAd['Href'] = direct_apply_utm($url, $utm);
    if (!empty($ad['display'])) $textAd['DisplayUrlPath'] = mb_substr(preg_replace('/[^\w\-\/]/u', '', (string)$ad['display']), 0, 20);
    // Изображение для РСЯ (текстово-графическое объявление): прикрепляем загруженный хэш
    if (!empty($ad['image_hash'])) $textAd['AdImageHash'] = (string)$ad['image_hash'];
    // 1) Создаём само объявление БЕЗ быстрых ссылок. Набор ссылок прикрепим вторым проходом (ads.update) —
    //    так уходим от гонки: при создании набора и мгновенной привязке Директ иногда «не находит» набор (api_8800).
    $item = array('AdGroupId' => (int)$adgroup_id, 'TextAd' => $textAd);
    $r = direct_api('ads', 'add', array('Ads' => array($item)), $token);
    $res = direct_add_first_id($r, 'AddResults');
    // Устойчивость к картинке: если не создалось из-за AdImageHash — повтор без картинки (с запоминанием причины).
    if (isset($res['error']) && !empty($textAd['AdImageHash'])) {
        $imgErr = $res['error'] . ' ' . (isset($res['message']) ? $res['message'] : '');
        unset($textAd['AdImageHash']);
        $item2 = array('AdGroupId' => (int)$adgroup_id, 'TextAd' => $textAd);
        $res = direct_add_first_id(direct_api('ads', 'add', array('Ads' => array($item2)), $token), 'AddResults');
        if (!isset($res['error'])) { $res['stripped'] = true; $res['image_err'] = trim($imgErr); }
    }
    if (isset($res['error'])) return $res;
    // 2) Второй проход: набор быстрых ссылок → прикрепляем к уже созданному объявлению через ads.update.
    if (!empty($ad['quick']) && is_array($ad['quick']) && $url !== '' && !empty($res['id'])) {
        // ВАЖНО: в быстрых ссылках UTM-макросы {campaign_id}/{ad_id}/{keyword} НЕ поддерживаются — фигурные скобки
        // делают URL некорректным (api_8000). Поэтому берём чистый URL посадочной (со схемой), без UTM, только якорь.
        $slBase = trim((string)$url);
        if ($slBase !== '' && !preg_match('~^https?://~i', $slBase)) $slBase = 'https://' . $slBase;
        $links = array(); $i = 0;
        foreach ($ad['quick'] as $q) {
            $q = direct_clean_text($q); if ($q === '') continue; $i++;
            $href = $slBase . (strpos($slBase, '#') === false ? '#' : '') . 'sl' . $i; // якорь для уникальности
            $links[] = array('title' => mb_substr($q, 0, 30), 'href' => $href);
        }
        if ($links) {
            $sl = direct_sitelinks_create($token, $links);
            if (!empty($sl['id'])) {
                $up = direct_api('ads', 'update', array('Ads' => array(array('Id' => (int)$res['id'],
                    'TextAd' => array('SitelinkSetId' => (int)$sl['id'])))), $token);
                $upRes = direct_add_first_id($up, 'UpdateResults');
                // Объявление уже существует; если ссылки не прикрепились — помечаем и запоминаем причину.
                if (isset($upRes['error'])) { $res['sitelinks_failed'] = true; $res['sitelinks_err'] = 'привязка: ' . $upRes['error'] . ' ' . (isset($upRes['message']) ? $upRes['message'] : ''); }
            } else { $res['sitelinks_failed'] = true; $res['sitelinks_err'] = 'создание набора: ' . (isset($sl['error']) ? $sl['error'] . ' ' . (isset($sl['message']) ? $sl['message'] : '') : 'не удалось'); }
        }
    }
    return $res;
}
