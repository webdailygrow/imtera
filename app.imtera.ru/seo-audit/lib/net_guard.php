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

// Кириллический/IDN-хост → punycode (xn--...), иначе gethostbynamel/curl его не резолвят.
function ng_idn_host($host) {
    $host = trim((string)$host);
    if ($host !== '' && preg_match('/[^\x00-\x7F]/', $host) && function_exists('idn_to_ascii')) {
        $a = @idn_to_ascii($host, 0, defined('INTL_IDNA_VARIANT_UTS46') ? INTL_IDNA_VARIANT_UTS46 : 0);
        if ($a) return $a;
    }
    return $host;
}

// Пересобрать URL с хостом в punycode (для IDN-доменов вроде бьютибот.рф).
function ng_punycode_url($url) {
    $p = @parse_url(trim((string)$url));
    if (!$p || empty($p['host'])) return $url;
    $ascii = ng_idn_host($p['host']);
    if ($ascii === $p['host']) return $url;
    $scheme = isset($p['scheme']) ? $p['scheme'] . '://' : '';
    $user   = isset($p['user']) ? $p['user'] . (isset($p['pass']) ? ':' . $p['pass'] : '') . '@' : '';
    $port   = isset($p['port']) ? ':' . $p['port'] : '';
    $path   = isset($p['path']) ? $p['path'] : '';
    $query  = isset($p['query']) ? '?' . $p['query'] : '';
    $frag   = isset($p['fragment']) ? '#' . $p['fragment'] : '';
    return $scheme . $user . $ascii . $port . $path . $query . $frag;
}

// Все A/AAAA записи хоста публичные? Пусто/приватное - блок.
function ng_host_is_safe($host) {
    $host = ng_idn_host(trim($host)); // .рф и прочие IDN → punycode перед резолвом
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

// Хост — заведомо «не клиент» лид-магнита? Возвращает код причины или '' (ок).
// Отсекаем госсектор, ОФД/фискальные сервисы, поисковики/почту/соцсети, маркетплейсы,
// облачную инфраструктуру и голые IP — по ним незачем заводить лид и гонять аудит.
function ng_is_non_client($host) {
    $host = strtolower(trim((string)$host));
    $host = preg_replace('/^www\./', '', $host);
    if ($host === '') return '';
    // Голый IP — не представительский сайт компании
    if (filter_var($host, FILTER_VALIDATE_IP)) return 'ip';

    // Точные домены (совпадение по host или поддомену *.d)
    $exact = array(
        // Госсектор
        'nalog.ru','nalog.gov.ru','gosuslugi.ru','mos.ru','pfr.gov.ru','sfr.gov.ru',
        'gibdd.ru','fssp.gov.ru','pravo.gov.ru','rkn.gov.ru','fns.gov.ru',
        // ОФД / фискальные сервисы
        'ofd-ya.ru','platformaofd.ru','first-ofd.ru','ofd.ru','e-ofd.ru','kontur-ofd.ru','taxcom.ru',
        // Поиск / почта / соцсети / видео / мессенджеры
        'yandex.ru','ya.ru','yandex.com','google.com','google.ru','mail.ru','vk.com','ok.ru',
        'dzen.ru','rambler.ru','youtube.com','rutube.ru','t.me','telegram.org','telegram.me','whatsapp.com',
        // Маркетплейсы / агрегаторы / классифайды
        'ozon.ru','wildberries.ru','avito.ru','aliexpress.ru','aliexpress.com','2gis.ru',
        'sbermegamarket.ru','megamarket.ru','market.yandex.ru','drom.ru','cian.ru','hh.ru',
        'zoon.ru','yell.ru','flamp.ru','prodoctorov.ru',
        // Сокращатели ссылок
        'clck.ru','goo.gl','bit.ly','vk.cc',
    );
    foreach ($exact as $d) {
        if ($host === $d || substr($host, -(strlen($d) + 1)) === '.' . $d) return 'known';
    }

    // Суффиксы: облачная инфраструктура/хостинг и госзоны (никогда не сайт компании-клиента)
    $suffixes = array(
        '.cloudfront.net','.amazonaws.com','.azureedge.net','.googleusercontent.com',
        '.appspot.com','.firebaseapp.com','.workers.dev',
        '.gov.ru','.gov.by','.gov.kz','.mil.ru','.edu.ru',
    );
    foreach ($suffixes as $sfx) {
        if (substr($host, -strlen($sfx)) === $sfx) return 'infra';
    }
    return '';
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
