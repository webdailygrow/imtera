<?php
/**
 * Wordstat через Yandex Search API (Yandex Cloud).
 * Авторизация — общий API-ключ приложения (сервисный аккаунт), НЕ пользовательский OAuth.
 * Данные кэшируются в таблице wordstat_cache: сервис платный и квотируемый,
 * а частотности Вордстата обновляются примерно раз в месяц — часто дёргать незачем.
 */
require_once __DIR__ . '/db.php';

// База REST-методов Search API
define('WORDSTAT_BASE', 'https://searchapi.api.cloud.yandex.net/v2/wordstat/');

// Включён ли Wordstat (заданы ключ и каталог в конфиге).
function wordstat_enabled() {
    $cfg = app_config();
    return !empty($cfg['WORDSTAT_API_KEY']) && !empty($cfg['WORDSTAT_FOLDER_ID']);
}

// Ленивое создание таблицы кэша. Идемпотентно.
function wordstat_ensure_schema() {
    static $done = false;
    if ($done) return;
    db()->exec(
        'CREATE TABLE IF NOT EXISTS wordstat_cache (
            id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
            cache_key  VARCHAR(191) NOT NULL,
            payload    MEDIUMTEXT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY uq_ws (cache_key)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
    );
    $done = true;
}

// Достаём значение из кэша, если оно свежее $ttl секунд.
function wordstat_cache_get($key, $ttl) {
    wordstat_ensure_schema();
    $st = db()->prepare('SELECT payload, created_at FROM wordstat_cache WHERE cache_key = ?');
    $st->execute(array($key));
    $row = $st->fetch();
    if (!$row) return null;
    if (strtotime($row['created_at']) < time() - $ttl) return null;
    $d = json_decode($row['payload'], true);
    return is_array($d) ? $d : null;
}

// Кладём значение в кэш (перезаписываем по ключу).
function wordstat_cache_put($key, $data) {
    wordstat_ensure_schema();
    $st = db()->prepare(
        'INSERT INTO wordstat_cache (cache_key, payload) VALUES (?, ?)
         ON DUPLICATE KEY UPDATE payload = VALUES(payload), created_at = CURRENT_TIMESTAMP'
    );
    $st->execute(array($key, json_encode($data, JSON_UNESCAPED_UNICODE)));
}

// POST к Search API с авторизацией по API-ключу. folderId добавляется автоматически.
function wordstat_post($method, $body) {
    $cfg = app_config();
    if (!wordstat_enabled()) return array('error' => 'not_configured');
    $body['folderId'] = $cfg['WORDSTAT_FOLDER_ID'];
    $ch = curl_init(WORDSTAT_BASE . $method);
    curl_setopt_array($ch, array(
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => json_encode($body, JSON_UNESCAPED_UNICODE),
        CURLOPT_HTTPHEADER     => array(
            'Content-Type: application/json',
            'Authorization: Api-key ' . $cfg['WORDSTAT_API_KEY'],
        ),
        CURLOPT_TIMEOUT        => 25,
    ));
    $resp = curl_exec($ch);
    $http = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    unset($ch);
    $data = json_decode($resp, true);
    if ($http >= 400) return array('error' => 'http_' . $http, 'body' => $data);
    return is_array($data) ? $data : array('error' => 'bad_response');
}

// Нормализуем count (в ответе строки) в int.
function wordstat_int($v) { return (int)round((float)$v); }

// Топ-запросов по фразе: общая частота + запросы с фразой + похожие («что ещё искали»).
// $regions — массив ID регионов (пусто = любой регион). Кэш на 7 дней.
function wordstat_top($phrase, $regions = array(), $num = 60) {
    $phrase = trim((string)$phrase);
    if ($phrase === '') return array('error' => 'empty_phrase');
    $key = 'top|' . md5($phrase . '|' . implode(',', $regions) . '|' . $num);
    $cached = wordstat_cache_get($key, 7 * 86400);
    if ($cached !== null) { $cached['cached'] = true; return $cached; }

    $body = array('phrase' => $phrase, 'numPhrases' => (int)$num, 'devices' => array('DEVICE_ALL'));
    if ($regions) $body['regions'] = array_map('strval', $regions);
    $r = wordstat_post('topRequests', $body);
    if (isset($r['error'])) return $r;

    $map = function($arr) {
        $out = array();
        foreach (is_array($arr) ? $arr : array() as $x) {
            if (isset($x['phrase'])) $out[] = array('phrase' => $x['phrase'], 'count' => wordstat_int(isset($x['count']) ? $x['count'] : 0));
        }
        return $out;
    };
    $res = array(
        'total'        => wordstat_int(isset($r['totalCount']) ? $r['totalCount'] : 0),
        'results'      => $map(isset($r['results']) ? $r['results'] : array()),
        'associations' => $map(isset($r['associations']) ? $r['associations'] : array()),
    );
    wordstat_cache_put($key, $res);
    return $res;
}

// Только частота точной фразы (для обогащения списка запросов Вебмастера).
// Отдельный лёгкий кэш на 7 дней; numPhrases=1, нам нужен только totalCount.
function wordstat_freq($phrase, $regions = array()) {
    $phrase = trim((string)$phrase);
    if ($phrase === '') return null;
    $key = 'freq|' . md5($phrase . '|' . implode(',', $regions));
    $cached = wordstat_cache_get($key, 7 * 86400);
    if ($cached !== null) return isset($cached['total']) ? $cached['total'] : null;

    $body = array('phrase' => $phrase, 'numPhrases' => 1, 'devices' => array('DEVICE_ALL'));
    if ($regions) $body['regions'] = array_map('strval', $regions);
    $r = wordstat_post('topRequests', $body);
    if (isset($r['error'])) return null;
    $total = wordstat_int(isset($r['totalCount']) ? $r['totalCount'] : 0);
    wordstat_cache_put($key, array('total' => $total));
    return $total;
}

// Достаём «суть» страницы для сидовой фразы: <title> без хвоста с названием сайта.
// Возвращает короткую фразу или '' при неудаче.
function wordstat_page_seed($url) {
    $ch = curl_init($url);
    curl_setopt_array($ch, array(
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_TIMEOUT        => 12,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_USERAGENT      => 'Mozilla/5.0 (compatible; SEOAuditAI/1.0)',
    ));
    $html = curl_exec($ch);
    unset($ch);
    if (!$html) return '';
    // Пробуем h1, затем title
    $seed = '';
    if (preg_match('#<h1[^>]*>(.*?)</h1>#is', $html, $m)) $seed = $m[1];
    if ($seed === '' && preg_match('#<title[^>]*>(.*?)</title>#is', $html, $m)) $seed = $m[1];
    if ($seed === '') return '';
    $seed = trim(html_entity_decode(strip_tags($seed), ENT_QUOTES, 'UTF-8'));
    // Отрезаем хвост после разделителей (название сайта и т.п.) — дефис не трогаем
    $parts = preg_split('/\s*[|:•·»«]\s*|\s+[\x{2014}\x{2013}]\s+/u', $seed);
    if (is_array($parts) && $parts[0] !== '') $seed = trim($parts[0]);
    // Ограничиваем длину — слишком длинная фраза даёт нулевой спрос
    $words = preg_split('/\s+/u', $seed);
    if (count($words) > 5) $seed = implode(' ', array_slice($words, 0, 5));
    return $seed;
}

// Динамика частоты по месяцам за последние ~12 месяцев. Кэш на 3 дня.
function wordstat_dynamics($phrase, $regions = array()) {
    $phrase = trim((string)$phrase);
    if ($phrase === '') return array('error' => 'empty_phrase');
    $to   = date('Y-m-01T00:00:00\Z');                       // первое число текущего месяца
    $from = date('Y-m-01T00:00:00\Z', strtotime('-11 months'));
    $key = 'dyn|' . md5($phrase . '|' . implode(',', $regions) . '|' . $from . $to);
    $cached = wordstat_cache_get($key, 3 * 86400);
    if ($cached !== null) return $cached;

    $body = array(
        'phrase'   => $phrase,
        'period'   => 'PERIOD_MONTHLY',
        'fromDate' => $from,
        'toDate'   => $to,
        'devices'  => array('DEVICE_ALL'),
    );
    if ($regions) $body['regions'] = array_map('strval', $regions);
    $r = wordstat_post('dynamics', $body);
    if (isset($r['error'])) return $r;
    $points = array();
    foreach (isset($r['results']) ? $r['results'] : array() as $p) {
        $points[] = array('date' => isset($p['date']) ? substr($p['date'], 0, 7) : '', 'count' => wordstat_int(isset($p['count']) ? $p['count'] : 0));
    }
    $res = array('points' => $points);
    wordstat_cache_put($key, $res);
    return $res;
}
