<?php
/**
 * Интеграция с Flexbe по персональному API-ключу (scope site).
 * Ключ передаётся в заголовке x-api-key, база https://api.flexbe.ru.
 * Ключ хранится per-project в project_integrations (provider 'flexbe', access_token=ключ, ext_id=siteId).
 * Секретный ключ в код/репозиторий НЕ пишем — только в БД из настроек проекта.
 */
require_once __DIR__ . '/db.php';

function flexbe_base() { return 'https://api.flexbe.ru'; }

// Базовый запрос к API Flexbe. Возвращает ['code'=>int,'data'=>array|null,'raw'=>string].
function flexbe_req($key, $method, $path, $body = null) {
    $ch = curl_init(flexbe_base() . $path);
    $headers = array('x-api-key: ' . $key, 'Accept: application/json');
    $opts = array(
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CUSTOMREQUEST  => $method,
        CURLOPT_TIMEOUT        => 20,
        CURLOPT_CONNECTTIMEOUT => 10,
    );
    if ($body !== null) {
        $headers[] = 'Content-Type: application/json';
        $opts[CURLOPT_POSTFIELDS] = json_encode($body, JSON_UNESCAPED_UNICODE);
    }
    $opts[CURLOPT_HTTPHEADER] = $headers;
    curl_setopt_array($ch, $opts);
    $raw = curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    unset($ch);
    return array('code' => $code, 'data' => json_decode($raw, true), 'raw' => (string)$raw);
}

// Проверка ключа: GET /auth/me. Возвращает ['siteId'=>..,'scope'=>..] или ['error'=>..].
function flexbe_me($key) {
    $key = trim((string)$key);
    if ($key === '') return array('error' => 'empty_key');
    $r = flexbe_req($key, 'GET', '/auth/me');
    if ($r['code'] === 200 && isset($r['data']['siteId']) && $r['data']['siteId']) {
        return array('siteId' => (int)$r['data']['siteId'], 'scope' => isset($r['data']['scope']) ? $r['data']['scope'] : '');
    }
    if ($r['code'] === 401 || $r['code'] === 403) return array('error' => 'invalid_key');
    if ($r['code'] === 200) return array('error' => 'need_site_scope'); // ключ уровня аккаунта, без siteId
    return array('error' => 'http_' . $r['code']);
}

// Привести URL к пути Flexbe: с ведущим и завершающим слэшем ('/' для корня).
function flexbe_path($url) {
    $path = parse_url($url, PHP_URL_PATH);
    if (!$path || $path === '') return '/';
    if ($path === '/') return '/';
    return '/' . trim($path, '/') . '/';
}

// Найти страницу Flexbe по URL. Обязательно сверяем uri в ответе — чтобы случайно не записать правку
// в чужую страницу, если фильтр на стороне API сработает не так, как ждём. Возвращает объект или null.
function flexbe_find_page($key, $siteId, $url) {
    $path = flexbe_path($url);
    // Пробуем оба варианта имени параметра фильтра; из ответа берём только точное совпадение uri.
    foreach (array('uriExact', 'uri') as $param) {
        $r = flexbe_req($key, 'GET', '/sites/' . $siteId . '/pages?' . $param . '=' . rawurlencode($path) . '&limit=50');
        if ($r['code'] === 200 && !empty($r['data']['list']) && is_array($r['data']['list'])) {
            foreach ($r['data']['list'] as $pg) {
                if (isset($pg['uri']) && $pg['uri'] === $path) return $pg;
            }
        }
    }
    return null;
}

// Карта всех страниц сайта: uri => ['status'=>..,'noindex'=>bool]. Нужна, чтобы при генерации задач
// пропускать черновики и закрытые от индексации страницы. Возвращает массив или null при ошибке API.
function flexbe_all_pages_map($key, $siteId) {
    $map = array();
    $offset = 0; $limit = 100; $guard = 0;
    while ($guard++ < 60) {
        $r = flexbe_req($key, 'GET', '/sites/' . $siteId . '/pages?limit=' . $limit . '&offset=' . $offset);
        if ($r['code'] !== 200 || empty($r['data']['list']) || !is_array($r['data']['list'])) break;
        foreach ($r['data']['list'] as $pg) {
            if (!isset($pg['uri'])) continue;
            $noindex = isset($pg['meta']['noindex']) ? (bool)$pg['meta']['noindex'] : false;
            $map[$pg['uri']] = array('status' => isset($pg['status']) ? $pg['status'] : '', 'noindex' => $noindex);
        }
        $total = isset($r['data']['pagination']['total']) ? (int)$r['data']['pagination']['total'] : 0;
        $offset += $limit;
        if (count($r['data']['list']) < $limit || ($total && $offset >= $total)) break;
    }
    return $map ? $map : null;
}

// Обновить мета-поля страницы (частично). $patch: ['title'=>..,'description'=>..,'noindex'=>bool].
function flexbe_update_meta($key, $siteId, $pageId, $patch) {
    $r = flexbe_req($key, 'PUT', '/sites/' . $siteId . '/pages/' . $pageId, array('meta' => $patch));
    if ($r['code'] >= 200 && $r['code'] < 300) return array('ok' => true);
    return array('error' => 'update_failed', 'code' => $r['code']);
}

// Сменить статус страницы (published|drafted). Снятие с публикации = drafted.
function flexbe_set_status($key, $siteId, $pageId, $status) {
    $r = flexbe_req($key, 'PUT', '/sites/' . $siteId . '/pages/' . $pageId, array('status' => $status));
    if ($r['code'] >= 200 && $r['code'] < 300) return array('ok' => true);
    return array('error' => 'status_failed', 'code' => $r['code']);
}

// Удалить страницу.
function flexbe_delete_page($key, $siteId, $pageId) {
    $r = flexbe_req($key, 'DELETE', '/sites/' . $siteId . '/pages/' . $pageId);
    if ($r['code'] >= 200 && $r['code'] < 300) return array('ok' => true);
    return array('error' => 'delete_failed', 'code' => $r['code']);
}

// Создать постоянный 301-редирект с одного пути на другой.
function flexbe_create_redirect($key, $siteId, $from, $to) {
    $body = array('type' => 'standard', 'fromPage' => $from, 'toPage' => $to, 'redirectType' => 301);
    $r = flexbe_req($key, 'POST', '/sites/' . $siteId . '/redirects', $body);
    if ($r['code'] >= 200 && $r['code'] < 300) return array('ok' => true);
    return array('error' => 'redirect_failed', 'code' => $r['code']);
}
