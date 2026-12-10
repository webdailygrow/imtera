<?php
/**
 * Служебный доступ к цепочке писем после аудита (под ADMIN_TOKEN, заголовок X-Admin-Token).
 *   POST {"action":"stats"}                      — сколько цепочек в каком состоянии
 *   POST {"action":"preview","domain":"site.ru"} — тексты всех писем для домена, без отправки
 *   POST {"action":"test","domain":"site.ru","step":1} — отправить одно письмо в сам ящик отправителя
 *   POST {"action":"run"}                        — отправить очередные письма (то же делает запуск после аудита и cron)
 */
require_once __DIR__ . '/../lib/audit_chain.php';
$cfg = app_config();
header('Content-Type: application/json; charset=utf-8');
function ac_out($a, $code = 200) { http_response_code($code); echo json_encode($a, JSON_UNESCAPED_UNICODE); exit; }

// Токен: из заголовка X-Admin-Token (служебные вызовы) или из ?token= (панельный cron по HTTP/curl).
$secret = isset($cfg['ADMIN_TOKEN']) ? (string) $cfg['ADMIN_TOKEN'] : '';
$token = isset($_SERVER['HTTP_X_ADMIN_TOKEN']) ? (string) $_SERVER['HTTP_X_ADMIN_TOKEN']
       : (isset($_GET['token']) ? (string) $_GET['token'] : '');
if ($secret === '' || !hash_equals($secret, $token)) ac_out(array('ok' => false, 'error' => 'forbidden'), 403);

$body = json_decode(file_get_contents('php://input'), true);
if (!is_array($body)) $body = array();
// Действие: из тела (POST) или из ?action= (GET-вызов кроном: ?action=run&token=...).
$action = isset($body['action']) ? (string) $body['action'] : (isset($_GET['action']) ? (string) $_GET['action'] : 'stats');
$domain = isset($body['domain']) ? preg_replace('/^www\./i', '', mb_strtolower(trim((string) $body['domain'])))
        : (isset($_GET['domain']) ? preg_replace('/^www\./i', '', mb_strtolower(trim((string) $_GET['domain']))) : '');

try {
    chain_schema();
    if ($action === 'stats') {
        $rows = db()->query("SELECT status, step, COUNT(*) c FROM audit_chain GROUP BY status, step ORDER BY status, step")->fetchAll();
        $stops = db()->query("SELECT stop_reason, COUNT(*) c FROM audit_chain WHERE status = 'stopped' GROUP BY stop_reason")->fetchAll();
        $due = (int) db()->query("SELECT COUNT(*) FROM audit_chain WHERE status = 'active' AND next_at <= NOW()")->fetchColumn();
        ac_out(array('ok' => true, 'by_status_step' => $rows, 'stops' => $stops, 'due_now' => $due, 'mail_ready' => chain_mail_cfg() ? true : false));
    }
    if ($action === 'preview' || $action === 'test') {
        $a = chain_audit($domain);
        if (!$a) ac_out(array('ok' => false, 'error' => 'аудит по домену не найден'), 404);
        if ($action === 'preview') {
            $out = array();
            for ($i = 1; $i <= CHAIN_STEPS; $i++) {
                $l = chain_letter($i, $domain, $a);
                $out[] = $l ? array('step' => $i, 'subject' => $l[0], 'body' => $l[1]) : array('step' => $i, 'skip' => true);
            }
            ac_out(array('ok' => true, 'letters' => $out));
        }
        $stepNo = isset($body['step']) ? (int) $body['step'] : 1;
        $l = chain_letter($stepNo, $domain, $a);
        if (!$l) ac_out(array('ok' => false, 'error' => 'для этого шага письма нет'), 400);
        $mc = chain_mail_cfg();
        if (!$mc) ac_out(array('ok' => false, 'error' => 'ящик не настроен'), 400);
        $r = chain_smtp($mc, $mc['from'], '[тест цепочки] ' . $l[0], $l[1]);   // только в свой же ящик
        ac_out(array('ok' => $r[0] === true, 'result' => $r[0] === true ? 'отправлено в ящик отправителя' : $r[1]));
    }
    if ($action === 'run') ac_out(chain_run(5));
    if ($action === 'backfill') ac_out(chain_backfill());
    ac_out(array('ok' => false, 'error' => 'unknown action'), 400);
} catch (Exception $e) {
    ac_out(array('ok' => false, 'error' => $e->getMessage()), 500);
}
