<?php
/**
 * Крон товарной аналитики Битрикс24: инкрементальный read-only сбор продаж
 * по проектам, у которых настроен вебхук (htdocs/config.b24.php).
 * Ставить в Hostland cron раз в сутки/час.
 */
require_once __DIR__ . '/../lib/b24_products.php';
@set_time_limit(0); @ignore_user_abort(true);

$f = dirname(dirname(__DIR__)) . '/config.b24.php';
$map = is_file($f) ? include $f : array();
$out = array();
if (is_array($map)) {
    foreach ($map as $pid => $url) {
        // 21 день назад — чтобы захватывать свежие и недавно дозакрытые сделки.
        $out[$pid] = b24p_sync((int)$pid, 21, 4000);
    }
}
header('Content-Type: application/json; charset=utf-8');
echo json_encode(array('ok' => true, 'result' => $out), JSON_UNESCAPED_UNICODE);
