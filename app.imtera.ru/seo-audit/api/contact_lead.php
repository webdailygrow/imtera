<?php
/**
 * POST /api/contact_lead.php  { name, phone, comment, site, utm, cap, hp }
 * Заявка с форм основного сайта imtera.ru (модалка + форма в Hero аудита).
 * Антиспам: honeypot + серверная проверка Яндекс SmartCaptcha (секрет в config).
 * Статический сайт не умеет подписывать токен страницы (t), поэтому опираемся
 * на honeypot + капчу. Боту отвечаем нейтрально, чтобы не подсказывать защиту.
 * Все секреты — только в config.php выше вебрута, в коде их нет.
 */
require_once __DIR__ . '/../lib/security.php'; // тянет db.php: app_config, client_ip, sec_captcha_ok

$cfg = app_config();
header('Content-Type: application/json; charset=utf-8');
// CORS — только основной сайт
header('Access-Control-Allow-Origin: https://imtera.ru');
header('Vary: Origin');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(204); exit; }
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); echo json_encode(array('ok'=>false)); exit; }

$body = json_decode(file_get_contents('php://input'), true);
if (!is_array($body)) $body = array();

$name    = isset($body['name'])    ? trim((string)$body['name'])    : '';
$phone   = isset($body['phone'])   ? trim((string)$body['phone'])   : '';
$comment = isset($body['comment']) ? trim((string)$body['comment']) : '';
$site    = isset($body['site'])    ? trim((string)$body['site'])    : '';
$report  = isset($body['report'])  ? trim((string)$body['report'])  : '';
$page    = isset($body['page'])    ? trim((string)$body['page'])    : ''; // URL страницы, с которой оставили заявку
$cap     = isset($body['cap'])     ? (string)$body['cap']           : '';
$hp      = isset($body['hp'])      ? (string)$body['hp']            : '';

// 1) Honeypot: скрытое поле должно быть пустым. Боту — нейтральный ok.
if ($hp !== '') { echo json_encode(array('ok'=>true)); exit; }

// 2) Телефон обязателен (имя может не заполнить)
if ($phone === '') { http_response_code(400); echo json_encode(array('ok'=>false,'error'=>'phone_required')); exit; }

// 3) SmartCaptcha — серверная проверка по секретному ключу (fail-open если сервис недоступен).
//    Если секрет в config пуст — капча выключена (sec_captcha_ok вернёт true).
if (!sec_captcha_ok($cfg, $cap, client_ip())) {
    echo json_encode(array('ok'=>true)); // боту/провалу капчи — нейтрально, лид не шлём
    exit;
}

// 4) UTM в человекочитаемую строку
$utm = isset($body['utm']) && is_array($body['utm']) ? $body['utm'] : array();
$utmParts = array();
foreach (array('utm_source','utm_medium','utm_campaign','utm_content','utm_term') as $k) {
    if (!empty($utm[$k])) $utmParts[] = $k . '=' . substr((string)$utm[$k], 0, 190);
}
$utmStr = implode('&', $utmParts);

// 5) Домен проверенного сайта — из ссылки на отчёт (?u=), иначе из поля site.
//    По нему ищем лид, который мог создаться после кнопки «Проверить» в этой же сессии.
$leadDomain = contact_report_domain($report);
if ($leadDomain === '' && $site !== '') $leadDomain = contact_report_domain($site);

// 6) Анти-дубль: если по этому домену недавно (в этой сессии) уже создан лид
//    после «Проверить» — дописываем в него данные формы, а не плодим второй лид.
$existingId = contact_find_recent_lead($leadDomain, client_ip());

if ($existingId) {
    $res = contact_update_b24($cfg, $existingId, $name, $phone, $comment, $site, $utmStr, $utm, $page);
} else {
    // Нового лида создаём со ссылкой на отчёт (без парсинга сайта — ссылку даёт фронт).
    $res = contact_push_b24($cfg, $name, $phone, $comment, $site, $utmStr, $report, $utm, $page);
}

if (!empty($res['ok'])) {
    echo json_encode(array('ok'=>true, 'id'=>isset($res['id']) ? $res['id'] : null));
} else {
    // Явная ошибка — пусть клиент знает и уйдёт в фолбэк (чтобы заявка не потерялась на период настройки)
    http_response_code(502);
    echo json_encode(array('ok'=>false, 'error'=>isset($res['error']) ? $res['error'] : 'b24_error'));
}

// --- домен проверенного сайта из ссылки на отчёт (?u=...) или из адреса сайта ---
function contact_report_domain($s) {
    $s = trim((string)$s);
    if ($s === '') return '';
    // Если это ссылка на отчёт — берём значение параметра u
    if (preg_match('~[?&]u=([^&]+)~', $s, $m)) $s = urldecode($m[1]);
    // Добавим схему, чтобы parse_url корректно вытащил host
    if (!preg_match('~^https?://~i', $s)) $s = 'http://' . $s;
    $host = parse_url($s, PHP_URL_HOST);
    if (!$host) return '';
    return preg_replace('/^www\./i', '', strtolower($host));
}

// --- поиск недавнего лида, созданного после кнопки «Проверить» по этому домену ---
// Возвращает b24_id или 0. Приоритет — тот же IP; окно 3 часа (одна сессия визита).
function contact_find_recent_lead($domain, $ip) {
    if ($domain === '') return 0;
    try {
        if (!function_exists('db')) return 0;
        $st = db()->prepare(
            "SELECT b24_id FROM leads_log
             WHERE domain = ? AND b24_id IS NOT NULL
               AND created_at > NOW() - INTERVAL 3 HOUR
             ORDER BY (ip = ?) DESC, created_at DESC
             LIMIT 1"
        );
        $st->execute(array($domain, $ip ?: ''));
        $id = $st->fetchColumn();
        return $id ? (int)$id : 0;
    } catch (Exception $e) {
        return 0; // нет таблицы/БД — просто создадим обычный лид
    }
}

// --- база вебхука (без метода) из полного URL crm.lead.add.json ---
function contact_hook_base($hook) {
    return preg_replace('~crm\.lead\.[a-z]+\.json/?$~i', '', rtrim($hook, '/')) ;
}

// --- Человекочитаемое название страницы-источника по её URL ---
//     Нужно, чтобы по названию лида было видно, с какой страницы пришла заявка.
function contact_page_label($url) {
    $url = trim((string)$url);
    if ($url === '') return '';
    $path = parse_url($url, PHP_URL_HOST) ? parse_url($url, PHP_URL_PATH) : $url;
    $slug = trim((string)$path, '/');
    $map = array(
        ''                          => 'Главная',
        'uslugi'                    => 'Услуги',
        'uslugi/seo-prodvizhenie'   => 'SEO и GEO продвижение',
        'uslugi/yandex-karty-2gis'  => 'Яндекс Карты и 2ГИС',
        'seo-audit'                 => 'SEO аудит',
        'geo-audit'                 => 'GEO аудит',
        'direct-audit'              => 'Аудит Яндекс Директ',
        'audity'                    => 'Аудиты',
        'politika'                  => 'Политика',
    );
    if (isset($map[$slug])) return $map[$slug];
    return $slug !== '' ? $slug : 'Главная'; // незнакомая страница — отдаём её путь
}

// --- UTM в отдельные пользовательские поля лида Б24 (а не в текст комментария) ---
//     ID полей совпадают с фолбэк-вебхуком в main.js.
function contact_utm_fields($utm) {
    $map = array(
        'utm_source'   => 'UF_CRM_1724340450',
        'utm_medium'   => 'UF_CRM_1724340474',
        'utm_campaign' => 'UF_CRM_1724340512',
        'utm_content'  => 'UF_CRM_1724340535',
        'utm_term'     => 'UF_CRM_1724340563',
    );
    $out = array();
    if (!is_array($utm)) return $out;
    foreach ($map as $k => $uf) {
        if (!empty($utm[$k])) $out[$uf] = substr((string)$utm[$k], 0, 190);
    }
    return $out;
}

// --- дописать данные формы в уже существующий лид (crm.lead.get + crm.lead.update) ---
function contact_update_b24($cfg, $leadId, $name, $phone, $comment, $site, $utmStr, $utm = array(), $page = '') {
    $hook = !empty($cfg['B24_LEAD_WEBHOOK'])
        ? $cfg['B24_LEAD_WEBHOOK']
        : 'https://imtera.bitrix24.ru/rest/1/pmnchoqswsrncele/crm.lead.add.json';
    $base = contact_hook_base($hook); // .../rest/1/TOKEN/

    // Текущие комментарии лида, чтобы дописать, а не затереть.
    $cur = contact_b24_call($base . 'crm.lead.get.json', array('id' => $leadId));
    $prevComments = isset($cur['result']['COMMENTS']) ? (string)$cur['result']['COMMENTS'] : '';

    $add  = "\n--- Данные из формы заявки ---\n";
    if ($name !== '')    $add .= "Имя: " . $name . "\n";
    if ($phone !== '')   $add .= "Телефон: " . $phone . "\n";
    if ($site !== '')    $add .= "Сайт: " . $site . "\n";
    if ($comment !== '') $add .= "Задача: " . $comment . "\n";
    if ($page !== '')    $add .= "Источник: " . $page . "\n";
    if ($utmStr !== '')  $add .= "UTM: " . $utmStr . "\n";

    $fields = array(
        'COMMENTS' => $prevComments . $add,
        'PHONE'    => array(array('VALUE' => $phone, 'VALUE_TYPE' => 'WORK')),
    );
    if ($name !== '') $fields['NAME'] = $name;
    // UTM — в отдельные поля, а не в текст комментария
    foreach (contact_utm_fields($utm) as $uf => $v) $fields[$uf] = $v;

    $upd = contact_b24_call($base . 'crm.lead.update.json', array(
        'id'     => $leadId,
        'fields' => $fields,
        'params' => array('REGISTER_SONET_EVENT' => 'Y'),
    ));
    if (isset($upd['result']) && $upd['result']) {
        return array('ok' => true, 'id' => (int)$leadId, 'updated' => true);
    }
    return array('ok' => false, 'error' => isset($upd['error_description']) ? $upd['error_description'] : 'b24_update_error');
}

// --- вызов метода Б24, возвращает декодированный JSON ---
function contact_b24_call($url, $payload) {
    $ch = curl_init();
    curl_setopt_array($ch, array(
        CURLOPT_URL            => $url,
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => http_build_query($payload),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 15,
        CURLOPT_CONNECTTIMEOUT => 10,
    ));
    $resp = curl_exec($ch);
    unset($ch);
    $j = json_decode($resp, true);
    return is_array($j) ? $j : array();
}

// --- создание лида в Б24 ---
function contact_push_b24($cfg, $name, $phone, $comment, $site, $utmStr, $report = '', $utm = array(), $page = '') {
    // Вебхук и ответственный — не секреты (вебхук и так открыт в клиентском JS),
    // поэтому значения по умолчанию зашиты тут; config может переопределить.
    $hook = !empty($cfg['B24_LEAD_WEBHOOK'])
        ? $cfg['B24_LEAD_WEBHOOK']
        : 'https://imtera.bitrix24.ru/rest/1/pmnchoqswsrncele/crm.lead.add.json';
    if (!$hook || strpos($hook, 'your-portal') !== false) {
        return array('ok'=>false, 'error'=>'webhook_not_configured');
    }
    $assigned = !empty($cfg['B24_LEAD_ASSIGNED']) ? $cfg['B24_LEAD_ASSIGNED'] : 621;

    $pageLabel = contact_page_label($page);
    $title = 'imtera.ru - заявка - ' . ($name !== '' ? $name : 'без имени')
           . ($pageLabel !== '' ? ' · ' . $pageLabel : '');

    $c  = "Заявка с сайта imtera.ru\n";
    if ($name !== '')    $c .= "Имя: " . $name . "\n";
    if ($site !== '')    $c .= "Сайт: " . $site . "\n";
    if ($comment !== '') $c .= "Задача: " . $comment . "\n";
    if ($page !== '')    $c .= "Источник: " . $page . "\n";
    if ($report !== '')  $c .= "Отчёт по аудиту: " . $report . "\n";
    if ($utmStr !== '')  $c .= "UTM: " . $utmStr . "\n";

    $fields = array(
        'TITLE'              => $title,
        'NAME'               => $name !== '' ? $name : null,
        'SOURCE_ID'          => 'WEB',
        'SOURCE_DESCRIPTION' => 'Форма сайта imtera.ru',
        'COMMENTS'           => $c,
        'ASSIGNED_BY_ID'     => $assigned,
        'PHONE'              => array(array('VALUE'=>$phone, 'VALUE_TYPE'=>'WORK')),
    );
    $fields = array_filter($fields, function($v){ return $v !== null; });
    // UTM — в отдельные поля, а не в текст комментария
    foreach (contact_utm_fields($utm) as $uf => $v) $fields[$uf] = $v;

    $payload = array('fields'=>$fields, 'params'=>array('REGISTER_SONET_EVENT'=>'Y'));
    $url = rtrim($hook, '/'); // вебхук уже .../crm.lead.add.json

    $ch = curl_init();
    curl_setopt_array($ch, array(
        CURLOPT_URL            => $url,
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => http_build_query($payload),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 15,
        CURLOPT_CONNECTTIMEOUT => 10,
    ));
    $resp = curl_exec($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err  = curl_error($ch);
    unset($ch);

    $j = json_decode($resp, true);
    if ($code >= 200 && $code < 300 && isset($j['result'])) {
        return array('ok'=>true, 'id'=>(int)$j['result']);
    }
    return array('ok'=>false, 'error'=>$err ?: (isset($j['error_description']) ? $j['error_description'] : 'b24_error'));
}
