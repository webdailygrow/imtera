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

// 5) Лид в Bitrix24 через входящий вебхук из config (без тире в названии)
$res = contact_push_b24($cfg, $name, $phone, $comment, $site, $utmStr);

if (!empty($res['ok'])) {
    echo json_encode(array('ok'=>true, 'id'=>isset($res['id']) ? $res['id'] : null));
} else {
    // Явная ошибка — пусть клиент знает и уйдёт в фолбэк (чтобы заявка не потерялась на период настройки)
    http_response_code(502);
    echo json_encode(array('ok'=>false, 'error'=>isset($res['error']) ? $res['error'] : 'b24_error'));
}

// --- создание лида в Б24 ---
function contact_push_b24($cfg, $name, $phone, $comment, $site, $utmStr) {
    // Вебхук и ответственный — не секреты (вебхук и так открыт в клиентском JS),
    // поэтому значения по умолчанию зашиты тут; config может переопределить.
    $hook = !empty($cfg['B24_LEAD_WEBHOOK'])
        ? $cfg['B24_LEAD_WEBHOOK']
        : 'https://imtera.bitrix24.ru/rest/1/msjhrpsy3n1vjlt2/crm.lead.add.json';
    if (!$hook || strpos($hook, 'your-portal') !== false) {
        return array('ok'=>false, 'error'=>'webhook_not_configured');
    }
    $assigned = !empty($cfg['B24_LEAD_ASSIGNED']) ? $cfg['B24_LEAD_ASSIGNED'] : 621;

    $title = 'imtera.ru - заявка - ' . ($name !== '' ? $name : 'без имени');

    $c  = "Заявка с сайта imtera.ru\n";
    if ($name !== '')    $c .= "Имя: " . $name . "\n";
    if ($site !== '')    $c .= "Сайт: " . $site . "\n";
    if ($comment !== '') $c .= "Задача: " . $comment . "\n";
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
