<?php
/**
 * Защита от SSRF: не даём серверу ходить по внутренним/приватным адресам.
 * Используется в fetch_page (аудит, парсинг контактов, обход сайта).
 */

// Приватный / служебный / зарезервированный IP (v4 и v6)?
function ng_ip_is_blocked($ip) {
    if (!filter_var($ip, FILTER_VALIDATE_IP)) return true; // не IP - на всякий блок
    // Разом отсекаем приватные и зарезервированные диапазоны
    if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
        return true;
    }
    // Явные опасные адреса, которые фильтр выше не всегда ловит
    if ($ip === '0.0.0.0' || $ip === '::' || $ip === '::1') return true;
    // Облачные метаданные
    if ($ip === '169.254.169.254' || strpos($ip, '169.254.') === 0) return true;
    // IPv6-обёртки над IPv4 (::ffff:10.0.0.1 и т.п.)
    if (stripos($ip, '::ffff:') === 0) {
        $v4 = substr($ip, 7);
        if (filter_var($v4, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) return ng_ip_is_blocked($v4);
    }
    return false;
}

// Все A/AAAA записи хоста публичные? Пусто/приватное - блок.
function ng_host_is_safe($host) {
    $host = trim($host);
    if ($host === '') return false;
    // Если это уже IP - проверяем напрямую
    if (filter_var($host, FILTER_VALIDATE_IP)) return !ng_ip_is_blocked($host);

    $ips = array();
    $a = @gethostbynamel($host);          // IPv4
    if (is_array($a)) $ips = array_merge($ips, $a);
    $aaaa = @dns_get_record($host, DNS_AAAA); // IPv6
    if (is_array($aaaa)) foreach ($aaaa as $r) { if (!empty($r['ipv6'])) $ips[] = $r['ipv6']; }

    if (!$ips) return false; // не резолвится - для аудита бесполезно, заодно безопаснее
    foreach ($ips as $ip) { if (ng_ip_is_blocked($ip)) return false; }
    return true;
}

// Полная проверка URL перед запросом: схема, порт, хост.
function ng_url_is_safe($url) {
    $url = trim($url);
    if (!preg_match('#^https?://#i', $url)) return false;
    $p = @parse_url($url);
    if (!$p || empty($p['host'])) return false;
    $scheme = strtolower(isset($p['scheme']) ? $p['scheme'] : '');
    if ($scheme !== 'http' && $scheme !== 'https') return false;
    if (!empty($p['user']) || !empty($p['pass'])) return false; // user:pass@ не пускаем
    if (!empty($p['port']) && !in_array((int)$p['port'], array(80, 443), true)) return false;
    return ng_host_is_safe($p['host']);
}
