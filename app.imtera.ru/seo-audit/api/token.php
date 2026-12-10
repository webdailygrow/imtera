<?php
/**
 * GET /api/token.php
 * Выдаёт свежий подписанный page-token для внешних лендингов (imtera.ru на статике).
 * Секрет (INSTALL_TOKEN) не раскрывается — отдаём только готовый токен с коротким сроком.
 */
require_once __DIR__ . '/../lib/security.php';
$cfg = app_config();
$allowed = array($cfg['APP_URL'], 'https://imtera.ru', 'https://www.imtera.ru', 'https://new.imtera.ru');
$o = isset($_SERVER['HTTP_ORIGIN']) ? $_SERVER['HTTP_ORIGIN'] : '';
header('Access-Control-Allow-Origin: ' . (in_array($o, $allowed, true) ? $o : $cfg['APP_URL']));
header('Vary: Origin');
header('Cache-Control: no-store');
header('Content-Type: application/json; charset=utf-8');
echo json_encode(array('t' => sec_page_token($cfg)));
