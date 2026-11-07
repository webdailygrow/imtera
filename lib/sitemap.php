<?php
/**
 * Обход сайта по sitemap.xml для анонимного аудита на лендинге.
 * Берёт список URL из robots.txt -> Sitemap и /sitemap.xml, фильтрует по хосту,
 * ограничивает число страниц. Плюс анти-абуз лимит обходов на IP в сутки.
 *
 * Зависит от fetch_page() из api/seo_engine.php.
 */

// Сколько страниц максимум проверяем за один обход
if (!defined('SITEMAP_MAX_PAGES')) define('SITEMAP_MAX_PAGES', 10);
// Сколько дочерних карт читаем из sitemapindex
if (!defined('SITEMAP_MAX_CHILDREN')) define('SITEMAP_MAX_CHILDREN', 3);
// Лимит обходов на один IP в сутки
if (!defined('SITEMAP_MAX_SCANS_PER_DAY')) define('SITEMAP_MAX_SCANS_PER_DAY', 5);

// Таблица журнала обходов (для лимита на IP). Схема создаётся при первом вызове.
function sitemap_ensure_schema() {
    static $done = false;
    if ($done) return;
    db()->exec("CREATE TABLE IF NOT EXISTS anon_site_scans (
        id INT AUTO_INCREMENT PRIMARY KEY,
        ip VARCHAR(45) NULL,
        domain VARCHAR(255) NULL,
        pages INT NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        INDEX ip_day (ip, created_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $done = true;
}

// Не превышен ли лимит обходов на IP за последние сутки
function sitemap_rate_ok($ip) {
    sitemap_ensure_schema();
    $st = db()->prepare("SELECT COUNT(*) c FROM anon_site_scans WHERE ip = ? AND created_at >= (NOW() - INTERVAL 1 DAY)");
    $st->execute(array($ip));
    $row = $st->fetch();
    return !$row || (int)$row['c'] < SITEMAP_MAX_SCANS_PER_DAY;
}

// Записать факт обхода
function sitemap_rate_log($ip, $domain, $pages) {
    sitemap_ensure_schema();
    $st = db()->prepare("INSERT INTO anon_site_scans (ip, domain, pages) VALUES (?,?,?)");
    $st->execute(array($ip, $domain, (int)$pages));
}

// Привести ввод к базовому https://host
function sitemap_base_url($input) {
    $input = trim($input);
    if (!preg_match('~^https?://~i', $input)) $input = 'https://' . $input;
    $host = parse_url($input, PHP_URL_HOST);
    if (!$host) return null;
    $scheme = parse_url($input, PHP_URL_SCHEME) ?: 'https';
    return $scheme . '://' . $host;
}

// Вытащить <loc> из XML
function sitemap_locs($xml) {
    $out = array();
    if (preg_match_all('~<loc>\s*(.*?)\s*</loc>~is', $xml, $m)) {
        foreach ($m[1] as $u) {
            $u = html_entity_decode(trim($u), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            if ($u !== '') $out[] = $u;
        }
    }
    return $out;
}

// Загрузить одну карту (вернёт её тело или '')
function sitemap_fetch($url) {
    $r = fetch_page($url, ua_chrome(), 9000);
    if ($r['status'] >= 200 && $r['status'] < 400 && !empty($r['body'])) return $r['body'];
    return '';
}

// Собрать список URL страниц сайта (same-host, с капом).
// Возврат: array('ok'=>bool, 'urls'=>[...], 'domain'=>host) либо array('ok'=>false,'error'=>...)
function sitemap_collect($input) {
    $base = sitemap_base_url($input);
    if (!$base) return array('ok' => false, 'error' => 'bad_url');
    $host = parse_url($base, PHP_URL_HOST);

    // 1. Кандидаты карт: из robots.txt + стандартный /sitemap.xml
    $maps = array();
    $robots = sitemap_fetch($base . '/robots.txt');
    if ($robots && preg_match_all('~^\s*Sitemap:\s*(\S+)~im', $robots, $m)) {
        foreach ($m[1] as $sm) $maps[] = trim($sm);
    }
    $maps[] = $base . '/sitemap.xml';
    $maps = array_values(array_unique($maps));

    // 2. Разбор карт (с поддержкой sitemapindex)
    $page_urls = array();
    $children_read = 0;
    foreach ($maps as $map) {
        if (count($page_urls) >= SITEMAP_MAX_PAGES) break;
        $xml = sitemap_fetch($map);
        if ($xml === '') continue;

        if (stripos($xml, '<sitemapindex') !== false) {
            // Это индекс карт: читаем первые дочерние карты
            foreach (sitemap_locs($xml) as $child) {
                if ($children_read >= SITEMAP_MAX_CHILDREN) break;
                if (count($page_urls) >= SITEMAP_MAX_PAGES) break;
                $children_read++;
                $cxml = sitemap_fetch($child);
                if ($cxml === '') continue;
                foreach (sitemap_locs($cxml) as $u) $page_urls[] = $u;
            }
        } else {
            foreach (sitemap_locs($xml) as $u) $page_urls[] = $u;
        }
    }

    // 3. Фильтр по хосту, дедуп, кап
    $clean = array();
    foreach ($page_urls as $u) {
        $uh = parse_url($u, PHP_URL_HOST);
        if (!$uh || strcasecmp($uh, $host) !== 0) continue; // только свой хост
        if (!isset($clean[$u])) $clean[$u] = true;
        if (count($clean) >= SITEMAP_MAX_PAGES) break;
    }
    $urls = array_keys($clean);

    if (!$urls) return array('ok' => false, 'error' => 'no_sitemap', 'domain' => $host);
    return array('ok' => true, 'urls' => $urls, 'domain' => $host);
}
