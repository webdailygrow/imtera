<?php
/**
 * Анонимный обход сайта по sitemap.xml для лендинга (кнопка «Весь сайт»).
 * Пошагово, чтобы не упираться в таймаут:
 *   POST {action:'start', url}  -> собрать список страниц из sitemap (с лимитом на IP)
 *   POST {action:'page',  url}  -> быстрый аудит одной страницы (без DeepSeek)
 * Лимиты тарифов не применяются: это демо-крючок. Защита - капы в lib/sitemap.php.
 */
require_once __DIR__ . '/../lib/db.php';
require_once __DIR__ . '/seo_engine.php';   // audit_page(), fetch_page(), ua_chrome()
require_once __DIR__ . '/../lib/sitemap.php';
require_once __DIR__ . '/../lib/security.php';

$cfg = app_config();
header('Content-Type: application/json; charset=utf-8');
// CORS: свой кабинет + лендинги imtera.ru
$allowedOrigins = array($cfg['APP_URL'], 'https://imtera.ru', 'https://www.imtera.ru', 'https://new.imtera.ru');
$origin = isset($_SERVER['HTTP_ORIGIN']) ? $_SERVER['HTTP_ORIGIN'] : '';
header('Access-Control-Allow-Origin: ' . (in_array($origin, $allowedOrigins, true) ? $origin : $cfg['APP_URL']));
header('Vary: Origin');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(204); exit; }
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); echo json_encode(array('ok'=>false,'error'=>'POST only')); exit; }
$body = json_decode(file_get_contents('php://input'), true);
if (!is_array($body)) $body = array();
$action = isset($body['action']) ? $body['action'] : '';
$ip = client_ip();

// Антибот: на 'start' полная проверка с капчей (её одноразовый токен тратим здесь),
// на 'page' - honeypot + токен страницы (капча уже погашена на старте).
$needCap = ($action === 'start');
if (!sec_request_ok($cfg, $body, $ip, $needCap)) {
    http_response_code(403);
    echo json_encode(array('ok'=>false,'error'=>'Не удалось подтвердить запрос. Обновите страницу и попробуйте снова.'), JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    if ($action === 'start') {
        if (empty($body['url'])) { echo json_encode(array('ok'=>false,'error'=>'url required')); exit; }
        if (!sitemap_rate_ok($ip)) {
            echo json_encode(array('ok'=>false,'error'=>'Лимит обходов сайта на сегодня исчерпан. Попробуйте завтра или проверьте отдельные страницы.','limit'=>true), JSON_UNESCAPED_UNICODE); exit;
        }
        @set_time_limit(40); // загрузка robots + нескольких карт
        $r = sitemap_collect($body['url']);
        if (empty($r['ok'])) {
            $msg = ($r['error'] === 'no_sitemap')
                ? 'У сайта не нашли sitemap.xml. Проверьте сайт по одной странице.'
                : 'Неверный адрес сайта.';
            echo json_encode(array('ok'=>false,'error'=>$msg,'reason'=>$r['error']), JSON_UNESCAPED_UNICODE); exit;
        }
        sitemap_rate_log($ip, $r['domain'], count($r['urls']));
        echo json_encode(array('ok'=>true,'domain'=>$r['domain'],'total'=>count($r['urls']),'urls'=>$r['urls']), JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'page') {
        if (empty($body['url'])) { echo json_encode(array('ok'=>false,'error'=>'url required')); exit; }
        @set_time_limit(20);
        $res = audit_page($body['url'], $cfg, false, true); // без AI, быстрый режим
        if (empty($res['ok'])) {
            echo json_encode(array('ok'=>false,'url'=>$body['url'],'error'=>isset($res['error'])?$res['error']:'fail'), JSON_UNESCAPED_UNICODE); exit;
        }
        $agg = isset($res['aggregate']) ? $res['aggregate'] : array();
        $top = array();
        if (!empty($agg['topIssues'])) { $top = array_slice($agg['topIssues'], 0, 4); }
        echo json_encode(array(
            'ok'       => true,
            'url'      => $res['url'],
            'score'    => $res['score'],
            'errCount' => isset($agg['errCount']) ? (int)$agg['errCount'] : 0,
            'warnCount'=> isset($agg['warnCount']) ? (int)$agg['warnCount'] : 0,
            'okCount'  => isset($agg['okCount']) ? (int)$agg['okCount'] : 0,
            'status'   => isset($res['statusCode']) ? $res['statusCode'] : null,
            'top'      => $top,
            'sections' => isset($res['sections']) ? $res['sections'] : array(), // для сводки по сайту
        ), JSON_UNESCAPED_UNICODE);
        exit;
    }

    http_response_code(400); echo json_encode(array('ok'=>false,'error'=>'bad action'));
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(array('ok'=>false,'error'=>'Ошибка сервера'), JSON_UNESCAPED_UNICODE);
}
