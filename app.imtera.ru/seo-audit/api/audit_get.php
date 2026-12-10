<?php
/**
 * GET /api/audit_get.php?domain=site.ru  (или ?id=123)
 * Отдаёт последний сохранённый аудит по домену (или по id) из таблицы audits.
 * Для открытия уже сделанного аудита по ссылке из лида - без повторного обхода.
 */
require_once __DIR__ . '/../lib/db.php';
$cfg = app_config();
header('Content-Type: application/json; charset=utf-8');
// CORS: свой кабинет + лендинги imtera.ru (данные аудита публичны по ссылке из лида)
$allowedOrigins = array($cfg['APP_URL'], 'https://imtera.ru', 'https://www.imtera.ru', 'https://new.imtera.ru');
$origin = isset($_SERVER['HTTP_ORIGIN']) ? $_SERVER['HTTP_ORIGIN'] : '';
header('Access-Control-Allow-Origin: ' . (in_array($origin, $allowedOrigins, true) ? $origin : $cfg['APP_URL']));
header('Vary: Origin');

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$domain = isset($_GET['domain']) ? trim($_GET['domain']) : '';
$domain = preg_replace('/^https?:\/\//i', '', $domain);
$domain = preg_replace('/\/.*$/', '', $domain);
$domain = preg_replace('/^www\./i', '', mb_strtolower($domain));

try {
    if ($id > 0) {
        $st = db()->prepare("SELECT report FROM audits WHERE id = ? LIMIT 1");
        $st->execute(array($id));
    } elseif ($domain !== '' && strpos($domain, '.') !== false) {
        $st = db()->prepare("SELECT report FROM audits WHERE domain = ? OR domain = ? ORDER BY id DESC LIMIT 1");
        $st->execute(array($domain, 'www.' . $domain));
    } else {
        echo json_encode(array('ok' => false)); exit;
    }
    $row = $st->fetch();
    if (!$row || empty($row['report'])) { echo json_encode(array('ok' => false, 'notfound' => true)); exit; }
    echo $row['report']; // уже валидный JSON результата аудита
} catch (Exception $e) {
    echo json_encode(array('ok' => false));
}
