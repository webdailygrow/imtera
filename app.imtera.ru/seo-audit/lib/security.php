<?php
/**
 * Антибот для лендинга: подписанный токен страницы, honeypot, Yandex SmartCaptcha.
 * Токен подписываем серверным секретом INSTALL_TOKEN (клиенту не раскрывается).
 */
require_once __DIR__ . '/db.php';

function sec_secret($cfg) {
    return isset($cfg['INSTALL_TOKEN']) && $cfg['INSTALL_TOKEN'] ? $cfg['INSTALL_TOKEN'] : 'fallback-secret-change';
}

// Токен, который зашиваем в страницу: "ts.подпись". Живёт 30 минут.
function sec_page_token($cfg) {
    $ts = time();
    $sig = hash_hmac('sha256', (string)$ts, sec_secret($cfg));
    return $ts . '.' . $sig;
}

// Проверка токена: подпись верна, возраст от $minAge сек (не мгновенный бот) до 30 минут.
function sec_token_valid($cfg, $token, $minAge = 1, $maxAge = 1800) {
    if (!is_string($token) || strpos($token, '.') === false) return false;
    list($ts, $sig) = explode('.', $token, 2);
    if (!ctype_digit($ts)) return false;
    $calc = hash_hmac('sha256', $ts, sec_secret($cfg));
    if (!hash_equals($calc, (string)$sig)) return false;
    $age = time() - (int)$ts;
    return $age >= $minAge && $age <= $maxAge;
}

// SmartCaptcha: если секрет не задан - капча выключена (пропускаем).
function sec_captcha_ok($cfg, $token, $ip) {
    $secret = isset($cfg['SMARTCAPTCHA_SECRET']) ? $cfg['SMARTCAPTCHA_SECRET'] : '';
    if ($secret === '') return true; // капча отключена
    if (!$token) return false;
    $url = 'https://smartcaptcha.yandexcloud.net/validate';
    $post = http_build_query(array('secret' => $secret, 'token' => $token, 'ip' => $ip));
    $ch = curl_init();
    curl_setopt_array($ch, array(
        CURLOPT_URL => $url, CURLOPT_POST => true, CURLOPT_POSTFIELDS => $post,
        CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 5, CURLOPT_CONNECTTIMEOUT => 4,
    ));
    $resp = curl_exec($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    unset($ch);
    if ($code !== 200) return true; // капча-сервис недоступен - не блокируем пользователя (fail-open)
    $j = json_decode($resp, true);
    return isset($j['status']) && $j['status'] === 'ok';
}

/**
 * Единая проверка запроса с лендинга. Возвращает true если запрос похож на человека.
 * $body - распарсенное тело запроса (JSON).
 */
// $needCaptcha=false для фоновых запросов (lead.php): токен SmartCaptcha одноразовый,
// поэтому проверяем его только на основном запросе (audit.php), иначе второй запрос
// получит "токен уже использован". Фон защищён honeypot + токеном страницы + лимитами.
function sec_request_ok($cfg, $body, $ip, $needCaptcha = true) {
    // 1) Honeypot: скрытое поле должно быть пустым
    if (!empty($body['hp'])) return false;
    // 2) Токен страницы: валидная подпись и возраст
    $token = isset($body['t']) ? $body['t'] : '';
    if (!sec_token_valid($cfg, $token)) return false;
    // 3) SmartCaptcha (если включена и нужна на этом запросе)
    if ($needCaptcha) {
        $cap = isset($body['cap']) ? $body['cap'] : '';
        if (!sec_captcha_ok($cfg, $cap, $ip)) return false;
    }
    return true;
}
