<?php
/**
 * Лид-магнит: парсинг сайта (телефон/почта) и создание лида в Bitrix24.
 * Вызывается при вводе адреса и нажатии "Проверить" на лендинге.
 */
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/../api/seo_engine.php'; // fetch_page, normalize_url

// Таблица анти-дубля: один лид на домен в сутки + лимит по IP.
function lead_ensure_schema() {
    db()->exec(
        "CREATE TABLE IF NOT EXISTS leads_log (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            domain VARCHAR(190) NOT NULL,
            ip VARCHAR(64) NULL,
            b24_id INT UNSIGNED NULL,
            phones VARCHAR(255) NULL,
            emails VARCHAR(255) NULL,
            created_at DATETIME NOT NULL,
            PRIMARY KEY (id),
            KEY k_domain (domain),
            KEY k_ip (ip),
            KEY k_created (created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );
    // Источник аудита: 'seo' (аудит сайта) или 'geo' (аудит карточки на картах).
    // name/url — для GEO-записей: название организации и ссылка на карточку (у сайта берутся из домена).
    // Миграция безопасна при повторном вызове — на существующей колонке ALTER бросает исключение, глушим.
    try { db()->exec("ALTER TABLE leads_log ADD COLUMN source VARCHAR(8) NOT NULL DEFAULT 'seo'"); } catch (Exception $e) {}
    try { db()->exec("ALTER TABLE leads_log ADD COLUMN name VARCHAR(190) NULL"); } catch (Exception $e) {}
    try { db()->exec("ALTER TABLE leads_log ADD COLUMN url VARCHAR(500) NULL"); } catch (Exception $e) {}
}

// Город по IP (ip-api.com, бесплатно, без ключа). Пусто если не определился.
function lead_geo_city($ip) {
    if (!$ip) return '';
    $ch = curl_init();
    curl_setopt_array($ch, array(
        CURLOPT_URL => 'http://ip-api.com/json/' . urlencode($ip) . '?fields=status,city,regionName&lang=ru',
        CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 4, CURLOPT_CONNECTTIMEOUT => 3,
    ));
    $r = curl_exec($ch); unset($ch);
    $j = json_decode($r, true);
    if (isset($j['status']) && $j['status'] === 'success') {
        $city = isset($j['city']) ? trim($j['city']) : '';
        $reg  = isset($j['regionName']) ? trim($j['regionName']) : '';
        if ($city && $reg && $city !== $reg) return $city . ', ' . $reg;
        return $city ?: $reg;
    }
    return '';
}

// Адрес с сайта: из schema.org PostalAddress или по видимому паттерну "г. Город, ул. ...".
function lead_extract_address($html) {
    if (!$html) return '';
    if (preg_match('/"streetAddress"\s*:\s*"([^"]{5,120})"/i', $html, $m)) {
        $addr = trim(html_entity_decode($m[1], ENT_QUOTES, 'UTF-8'));
        if (preg_match('/"addressLocality"\s*:\s*"([^"]{2,60})"/i', $html, $m2)) {
            $city = trim(html_entity_decode($m2[1], ENT_QUOTES, 'UTF-8'));
            if ($city && stripos($addr, $city) === false) $addr = $city . ', ' . $addr;
        }
        return $addr;
    }
    if (preg_match('/itemprop=["\']streetAddress["\'][^>]*>([^<]{5,120})</i', $html, $m)) {
        return trim(html_entity_decode($m[1], ENT_QUOTES, 'UTF-8'));
    }
    $text = html_entity_decode(strip_tags($html), ENT_QUOTES, 'UTF-8');
    if (preg_match('/(г\.?\s?[А-ЯЁ][а-яё\-]+,?\s*(?:ул\.?|улица|пр\.?|проспект|пер\.?|ш\.?|бульвар)\s?[^,<\n]{3,60}(?:,\s*(?:д\.?|дом)?\s?\d{1,4}[^,<\n]{0,10})?)/u', $text, $m)) {
        return trim(preg_replace('/\s+/', ' ', $m[1]));
    }
    return '';
}

// Нормализуем телефон к +7XXXXXXXXXX (РФ). Вернёт '' если не похоже на телефон.
function lead_norm_phone($raw) {
    $d = preg_replace('/\D+/', '', $raw);
    if ($d === '') return '';
    // 8XXXXXXXXXX -> 7XXXXXXXXXX
    if (strlen($d) === 11 && $d[0] === '8') $d = '7' . substr($d, 1);
    if (strlen($d) === 10) $d = '7' . $d; // без кода страны
    if (strlen($d) === 11 && $d[0] === '7') return '+' . $d;
    return ''; // не РФ-формат — пропускаем, чтобы не тащить мусор
}

// Достаём телефоны и почты из HTML.
function lead_extract_contacts($html) {
    $phones = array();
    $emails = array();
    if (!$html) return array('phones' => $phones, 'emails' => $emails);

    // 1) tel: и mailto: ссылки — самые надёжные
    if (preg_match_all('/href\s*=\s*["\']tel:([^"\']+)["\']/i', $html, $m)) {
        foreach ($m[1] as $t) { $p = lead_norm_phone(rawurldecode($t)); if ($p) $phones[$p] = 1; }
    }
    if (preg_match_all('/href\s*=\s*["\']mailto:([^"\'?]+)/i', $html, $m)) {
        foreach ($m[1] as $e) { $e = strtolower(trim(rawurldecode($e))); if (lead_email_ok($e)) $emails[$e] = 1; }
    }

    // 2) По тексту (на случай, если контакты без ссылок)
    $text = html_entity_decode($html, ENT_QUOTES, 'UTF-8');
    if (preg_match_all('/(?:\+7|8)[\s\-\(\)]*\d{3}[\s\-\(\)]*\d{3}[\s\-]*\d{2}[\s\-]*\d{2}/', $text, $m)) {
        foreach ($m[0] as $t) { $p = lead_norm_phone($t); if ($p) $phones[$p] = 1; }
    }
    if (preg_match_all('/[A-Za-z0-9._%+\-]+@[A-Za-z0-9.\-]+\.[A-Za-z]{2,}/', $text, $m)) {
        foreach ($m[0] as $e) { $e = strtolower(trim($e)); if (lead_email_ok($e)) $emails[$e] = 1; }
    }

    return array(
        'phones' => array_slice(array_keys($phones), 0, 3),
        'emails' => array_slice(array_keys($emails), 0, 3),
    );
}

// Отсев технических/мусорных адресов.
function lead_email_ok($e) {
    if (strlen($e) > 120 || strpos($e, '@') === false) return false;
    // Картинки/ассеты, попавшие под маску
    if (preg_match('/\.(png|jpg|jpeg|gif|svg|webp|css|js)$/i', $e)) return false;
    $bad = array('example.com', 'sentry.io', 'wixpress.com', 'domain.com', 'email.com',
                 'yourdomain', 'mail.ru/', '@2x', 'sentry-next', 'u003e');
    foreach ($bad as $b) { if (strpos($e, $b) !== false) return false; }
    return true;
}

// Ищем ссылку на страницу контактов в HTML, возвращаем абсолютный URL или ''.
function lead_find_contacts_link($html, $base) {
    if (!$html) return '';
    if (!preg_match_all('/href\s*=\s*["\']([^"\']+)["\'][^>]*>([^<]{0,60})/i', $html, $m, PREG_SET_ORDER)) return '';
    foreach ($m as $set) {
        $href = $set[1];
        $txt  = isset($set[2]) ? $set[2] : '';
        $hay = strtolower($href . ' ' . $txt);
        if (preg_match('/contact|контакт|kontakt|about|o-nas|о-нас/u', $hay)) {
            // абсолютный URL
            if (preg_match('#^https?://#i', $href)) return $href;
            if (strpos($href, '//') === 0) return 'https:' . $href;
            $p = parse_url($base);
            $origin = $p['scheme'] . '://' . $p['host'] . (isset($p['port']) ? ':' . $p['port'] : '');
            if ($href !== '' && $href[0] === '/') return $origin . $href;
            return rtrim($origin, '/') . '/' . ltrim($href, '/');
        }
    }
    return '';
}

// Собираем контакты по сайту: главная (origin) + при необходимости страница контактов.
function lead_scrape_contacts($url) {
    $url = normalize_url($url);
    $p = parse_url($url);
    if (empty($p['host'])) return array('phones' => array(), 'emails' => array(), 'origin' => '');
    $origin = $p['scheme'] . '://' . $p['host'] . (isset($p['port']) ? ':' . $p['port'] : '');
    $ua = 'Mozilla/5.0 (compatible; ImteraAuditBot/1.0; +https://seo-audit-ai.ru)';

    $r = fetch_page($origin . '/', $ua, 12000);
    $html = isset($r['body']) ? $r['body'] : '';
    $status = isset($r['status']) ? (int)$r['status'] : 0;
    // "Живой" сайт: ответил 2xx/3xx и отдал HTML
    $live = ($status >= 200 && $status < 400 && $html !== '');
    $c = lead_extract_contacts($html);
    $addr = lead_extract_address($html);

    // Если на главной нет ни телефона, ни почты — заглянем на страницу контактов
    if (!$c['phones'] && !$c['emails']) {
        $clink = lead_find_contacts_link($html, $origin . '/');
        if ($clink) {
            $r2 = fetch_page($clink, $ua, 12000);
            $h2 = isset($r2['body']) ? $r2['body'] : '';
            $c2 = lead_extract_contacts($h2);
            if ($c2['phones'] || $c2['emails']) $c = $c2;
            if (!$addr) $addr = lead_extract_address($h2);
        }
    }
    $c['origin'] = $origin;
    $c['live'] = $live;
    $c['address'] = $addr;
    return $c;
}

// Создание лида в Bitrix24 через входящий вебхук (crm.lead.add).
function lead_push_b24($cfg, $domain, $contacts, $meta) {
    $hook = isset($cfg['B24_LEAD_WEBHOOK']) ? $cfg['B24_LEAD_WEBHOOK'] : '';
    if (!$hook || strpos($hook, 'your-portal') !== false) {
        return array('ok' => false, 'error' => 'webhook_not_configured');
    }

    $comment  = "Заявка с лид-магнита SEO/GEO аудита (imtera.ru/seo-audit)\n";
    $comment .= "Проверяемый сайт: " . (isset($contacts['origin']) ? $contacts['origin'] : $domain) . "\n";
    $comment .= "Отчёт по аудиту: https://imtera.ru/seo-audit/?u=" . rawurlencode($domain) . "\n";
    // Контакты — ТОЛЬКО в комментарии, в поля лида телефон/почту не заносим.
    if (!empty($contacts['phones'])) $comment .= "Найденные телефоны: " . implode(', ', $contacts['phones']) . "\n";
    if (!empty($contacts['emails'])) $comment .= "Найденные почты: " . implode(', ', $contacts['emails']) . "\n";
    if (!empty($meta['city'])) $comment .= "Город (по IP): " . $meta['city'] . "\n";
    if (!empty($contacts['address'])) $comment .= "Адрес с сайта: " . $contacts['address'] . "\n";
    if (!empty($meta['utm'])) $comment .= "UTM: " . $meta['utm'] . "\n";

    $fields = array(
        'TITLE'              => 'SEO-аудит: ' . $domain,
        'NAME'               => $domain,
        'COMPANY_TITLE'      => $domain,
        // Этап воронки «Аудит» (в Б24 — STATUS_ID). Можно переопределить в config.
        'STATUS_ID'          => !empty($cfg['B24_AUDIT_STATUS_ID']) ? $cfg['B24_AUDIT_STATUS_ID'] : 'UC_VC74PA',
        'SOURCE_ID'          => 'WEB',
        'SOURCE_DESCRIPTION' => 'Лид-магнит SEO/GEO аудит (imtera.ru/seo-audit)',
        'COMMENTS'           => $comment,
        'ASSIGNED_BY_ID'     => isset($cfg['B24_LEAD_ASSIGNED']) ? $cfg['B24_LEAD_ASSIGNED'] : null,
    );
    // Город и адрес в стандартные поля лида
    if (!empty($meta['city'])) $fields['ADDRESS_CITY'] = $meta['city'];
    if (!empty($contacts['address'])) $fields['ADDRESS'] = $contacts['address'];
    // UTM-метки как отдельные поля лида (если есть)
    foreach (array('utm_source','utm_medium','utm_campaign','utm_content','utm_term') as $k) {
        if (!empty($meta[$k])) $fields[strtoupper($k)] = $meta[$k];
    }
    // Телефоны и почты в стандартные поля лида НЕ заносим — они только в комментарии (COMMENTS).
    $fields = array_filter($fields, function ($v) { return $v !== null; });

    $payload = array('fields' => $fields, 'params' => array('REGISTER_SONET_EVENT' => 'Y'));
    $url = rtrim($hook, '/'); // вебхук уже оканчивается на crm.lead.add.json

    $ch = curl_init();
    curl_setopt_array($ch, array(
        CURLOPT_URL            => $url,
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => http_build_query($payload),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 15,
        CURLOPT_CONNECTTIMEOUT => 10,
    ));
    $resp = curl_exec($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err  = curl_error($ch);
    unset($ch);

    $j = json_decode($resp, true);
    if ($code >= 200 && $code < 300 && isset($j['result'])) {
        return array('ok' => true, 'id' => (int) $j['result']);
    }
    return array('ok' => false, 'error' => $err ?: (isset($j['error_description']) ? $j['error_description'] : 'b24_error'), 'raw' => $resp);
}

// Главная точка: по URL собрать контакты, завести лид (с анти-дублем).
function lead_create_from_url($url, $cfg, $meta) {
    lead_ensure_schema();
    $p = parse_url(normalize_url($url));
    $domain = isset($p['host']) ? preg_replace('/^www\./i', '', strtolower($p['host'])) : '';
    if (!$domain || strpos($domain, '.') === false) return array('ok' => false, 'error' => 'bad_domain');

    // Заведомо «не клиент» (госсектор, ОФД, поисковики, маркетплейсы, инфра, IP) — лид не заводим.
    require_once __DIR__ . '/net_guard.php';
    if (ng_is_non_client($domain)) return array('ok' => false, 'error' => 'non_client');

    $ip = isset($meta['ip']) ? $meta['ip'] : '';

    // Лимит по IP: не больше 20 лидов в час с одного адреса (анти-спам)
    if ($ip) {
        $st = db()->prepare("SELECT COUNT(*) FROM leads_log WHERE ip = ? AND created_at > (NOW() - INTERVAL 1 HOUR)");
        $st->execute(array($ip));
        if ((int) $st->fetchColumn() >= 20) return array('ok' => false, 'error' => 'rate_limited');
    }

    // Анти-дубль с защитой от гонки: обработку одного домена сериализуем именованным локом MySQL.
    // Без него два почти одновременных запроса по одному домену оба проходят проверку «за 24ч»
    // ДО того, как любой успеет записать строку, и оба создают лид в Б24 (так задвоился we-free.ru).
    $lockName = 'lead_' . substr(md5($domain), 0, 24);
    $lk = db()->prepare("SELECT GET_LOCK(?, 5)");
    $lk->execute(array($lockName));
    $gotLock = (string) $lk->fetchColumn();
    // Лок не взяли (другой запрос по этому домену уже в работе либо ошибка) — считаем дублем, не шлём.
    if ($gotLock !== '1') return array('ok' => true, 'dedup' => true);

    // Снять лок при любом выходе из-под него.
    $release = function () use ($lockName) {
        try { $r = db()->prepare("SELECT RELEASE_LOCK(?)"); $r->execute(array($lockName)); } catch (Exception $e) {}
    };

    // Анти-дубль под локом. Блокируем 24ч только УСПЕШНЫЙ лид (b24_id задан).
    // Строки без b24_id (бронь/неудача/недоступный сайт) держат слот лишь 2 минуты —
    // этого хватает против гонки, но законный повтор после транзиентной ошибки
    // (например, сайт был временно недоступен) не блокируется.
    $st = db()->prepare(
        "SELECT id FROM leads_log WHERE domain = ? AND (
            (b24_id IS NOT NULL AND created_at > NOW() - INTERVAL 24 HOUR)
            OR created_at > NOW() - INTERVAL 2 MINUTE
         ) LIMIT 1"
    );
    $st->execute(array($domain));
    if ($st->fetchColumn()) { $release(); return array('ok' => true, 'dedup' => true); }

    // Бронируем слот СРАЗУ (до медленных обхода сайта и запроса в Б24) — это и закрывает окно гонки.
    $st = db()->prepare("INSERT INTO leads_log (domain, ip, b24_id, phones, emails, created_at) VALUES (?,?,NULL,NULL,NULL,NOW())");
    $st->execute(array($domain, $ip ?: null));
    $rowId = (int) db()->lastInsertId();

    // Слот занят — лок можно отпустить, параллельные запросы увидят бронь и отсеются как дубль.
    $release();

    // Город по IP посетителя (вместо самого IP)
    if ($ip && empty($meta['city'])) $meta['city'] = lead_geo_city($ip);

    $contacts = lead_scrape_contacts($url);

    // Лид создаём только для "живого" сайта (ответил и отдал HTML).
    // Мёртвый/несуществующий домен в Б24 не шлём; строка-бронь остаётся как лог (анти-дубль, разбор).
    if (empty($contacts['live'])) {
        return array('ok' => false, 'error' => 'site_not_live');
    }

    // Нет почты на сайте: лид в Б24 не создаём (написать некому). Строка в leads_log остаётся
    // с найденными телефонами: это лог и анти-дубль, в Б24 и в витрину клиентов такой аудит не попадает.
    if (empty($contacts['emails'])) {
        $st = db()->prepare("UPDATE leads_log SET phones = ? WHERE id = ?");
        $st->execute(array($contacts['phones'] ? implode(',', $contacts['phones']) : null, $rowId));
        return array('ok' => false, 'error' => 'no_email', 'phones' => count($contacts['phones']), 'emails' => 0);
    }

    // Лид в Б24 на самой проверке больше НЕ создаём (воронка «Аудит» засорялась авто-лидами).
    // Лид появляется только по реальной заявке с модалки (aa_lead) или по ответу на письмо
    // цепочки (его ловит ИИ-агент в crm_agent.php -> ag_lead). Здесь только лог + контакты для цепочки.
    $st = db()->prepare("UPDATE leads_log SET phones = ?, emails = ? WHERE id = ?");
    $st->execute(array(
        $contacts['phones'] ? implode(',', $contacts['phones']) : null,
        $contacts['emails'] ? implode(',', $contacts['emails']) : null,
        $rowId,
    ));

    return array('ok' => true, 'id' => null,
                 'phones' => count($contacts['phones']), 'emails' => count($contacts['emails']),
                 'domain' => $domain, 'email' => reset($contacts['emails']));
}

// ── GEO-лид: по результату аудита карточки создаём лид на этапе «Аудит» ──
// $res — результат geo_audit_run (source, name, rating, score, total), $url — ссылка на карточку.
function geo_lead_create($url, $cfg, $res, $meta) {
    // GEO-проверка карточки больше НЕ заводит лид в воронку «Аудит» (как и SEO-проверка).
    // Контактов для письма у карты нет, поэтому и цепочки тут нет. Оставлено на случай
    // возврата поведения; сейчас просто выходим.
    return array('ok' => false, 'error' => 'auto_lead_disabled');
    // --- старое поведение ниже (не выполняется) ---
    lead_ensure_schema();
    $source = isset($res['source']) ? $res['source'] : '';
    // Ключ дедупа по карточке (площадка + числовой id из ссылки)
    $id = '';
    if (preg_match('~(\d{6,})~', (string)$url, $m)) $id = $m[1];
    $domain = 'geo:' . $source . ':' . ($id !== '' ? $id : substr(md5((string)$url), 0, 12));
    $ip = isset($meta['ip']) ? $meta['ip'] : '';

    // Лимит по IP (как у SEO): не больше 20 лидов в час
    if ($ip) {
        $st = db()->prepare("SELECT COUNT(*) FROM leads_log WHERE ip = ? AND created_at > (NOW() - INTERVAL 1 HOUR)");
        $st->execute(array($ip));
        if ((int)$st->fetchColumn() >= 20) return array('ok' => false, 'error' => 'rate_limited');
    }
    // Анти-дубль по карточке: успешный лид держит слот 24ч, бронь — 2 минуты
    $st = db()->prepare(
        "SELECT id FROM leads_log WHERE domain = ? AND (
            (b24_id IS NOT NULL AND created_at > NOW() - INTERVAL 24 HOUR)
            OR created_at > NOW() - INTERVAL 2 MINUTE
         ) LIMIT 1"
    );
    $st->execute(array($domain));
    if ($st->fetchColumn()) return array('ok' => true, 'dedup' => true);

    $st = db()->prepare("INSERT INTO leads_log (domain, ip, b24_id, phones, emails, created_at) VALUES (?,?,NULL,NULL,NULL,NOW())");
    $st->execute(array($domain, $ip ?: null));
    $rowId = (int)db()->lastInsertId();

    if ($ip && empty($meta['city'])) $meta['city'] = lead_geo_city($ip);

    $push = geo_push_b24($cfg, $res, $url, $meta);

    $st = db()->prepare("UPDATE leads_log SET b24_id = ? WHERE id = ?");
    $st->execute(array(!empty($push['ok']) && isset($push['id']) ? $push['id'] : null, $rowId));

    return array('ok' => !empty($push['ok']), 'id' => isset($push['id']) ? $push['id'] : null);
}

// Поиск сайта организации по странице карточки (best-effort).
// API отзывов Яндекса/2ГИС сайт не отдаёт, поэтому читаем HTML карточки и ищем внешний домен,
// который не относится к самим площадкам, соцсетям, картам и инфраструктуре. Берём самый частый.
// Для Яндекса страница часто рендерится JS — тогда сайт не найдётся, это нормально (вернём '').
function geo_discover_site($url) {
    $ua = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/124.0 Safari/537.36';
    $r = fetch_page($url, $ua, 12000);
    $html = isset($r['body']) ? $r['body'] : '';
    if ($html === '') return '';
    // Площадки, соцсети, карты, CDN и инфраструктура — это не сайт клиента.
    $block = '~(^|\.)(yandex\.[a-z]+|ya\.ru|2gis\.[a-z]+|gis\.[a-z]+|google\.[a-z]+|gstatic\.com|googleapis\.com|googletagmanager\.com|google-analytics\.com|'
           . 'vk\.com|vk\.ru|vk\.company|userapi\.com|t\.me|telegram\.org|telegram\.me|wa\.me|whatsapp\.com|instagram\.com|facebook\.com|fb\.com|'
           . 'youtube\.com|youtu\.be|ok\.ru|dzen\.ru|zen\.yandex\.ru|avito\.ru|zoon\.ru|yell\.ru|flamp\.ru|otello\.ru|tripadvisor\.|booking\.com|'
           . 'gosuslugi\.ru|mos\.ru|w3\.org|schema\.org|jsdelivr\.net|cloudflare\.|cdnjs\.|bootstrapcdn\.|jquery\.com|fonts\.|'
           . 'apple\.com|microsoft\.com|mail\.ru|'
           // анти-бот/инфраструктура/реклама/аналитика — часто единственное, что есть в заглушке карточки
           . 'opera\.com|rambler\.ru|sber\.ru|sberbank\.ru|id\.sber\.ru|sberdevices\.ru|'
           . 'criteo\.|adfox\.|adriver\.|doubleclick\.|mradar\.|weborama\.|mytarget\.|'
           . 'tns-counter\.ru|top100\.rambler\.ru|bootstrap\.com|cdn\.|static\.)$~i';
    if (!preg_match_all('~https?://([a-z0-9.\-]+\.[a-z]{2,})~i', $html, $m)) return '';
    $counts = array();
    foreach ($m[1] as $host) {
        $host = strtolower(preg_replace('/^www\./', '', $host));
        if (strpos($host, '.') === false) continue;
        if (preg_match($block, $host)) continue;
        $counts[$host] = isset($counts[$host]) ? $counts[$host] + 1 : 1;
    }
    if (!$counts) return '';
    arsort($counts);
    return key($counts);
}

// GEO-аудит -> воронка. Создаём запись ВСЕГДА, с тем, что есть от карточки (название, ссылка, площадка),
// в колонку «Аудит». Писем по GEO-записям не шлём (цепочку не запускаем). Если удалось определить сайт
// карточки и забрать почту — сохраняем, но это не обязательно (у 2ГИС/Яндекса сайт обычно скрыт за JS/анти-ботом).
function geo_funnel_lead($url, $cfg, $res, $meta) {
    lead_ensure_schema();
    $source = isset($res['source']) ? (string)$res['source'] : '';
    $name   = isset($res['name']) ? (string)$res['name'] : '';
    // Стабильный ключ карточки: площадка + числовой id из ссылки (для анти-дубля).
    $id = '';
    if (preg_match('~/firm/(\d+)~', (string)$url, $m)) $id = $m[1];
    elseif (preg_match('~/org/[^/]*/(\d+)~', (string)$url, $m)) $id = $m[1];
    elseif (preg_match('~(\d{6,})~', (string)$url, $m)) $id = $m[1];
    $key = 'geo:' . ($source !== '' ? $source : 'card') . ':' . ($id !== '' ? $id : substr(md5((string)$url), 0, 12));
    $ip = isset($meta['ip']) ? $meta['ip'] : '';

    // Лимит по IP: не больше 20 GEO-лидов в час (анти-флуд Б24).
    if ($ip) {
        $st = db()->prepare("SELECT COUNT(*) FROM leads_log WHERE ip = ? AND created_at > (NOW() - INTERVAL 1 HOUR)");
        $st->execute(array($ip));
        if ((int)$st->fetchColumn() >= 20) return array('ok' => false, 'error' => 'rate_limited');
    }

    // Анти-дубль: одна запись на карточку в сутки.
    $st = db()->prepare("SELECT id FROM leads_log WHERE domain = ? AND created_at > NOW() - INTERVAL 24 HOUR LIMIT 1");
    $st->execute(array($key));
    if ($st->fetchColumn()) return array('ok' => true, 'dedup' => true);

    // Best-effort: вдруг сайт карточки виден в HTML — тогда заберём почту/телефоны. Обычно пусто.
    $email = null; $phones = null;
    $site = geo_discover_site($url);
    if ($site !== '' && strpos($site, '.') !== false) {
        require_once __DIR__ . '/net_guard.php';
        if (!ng_is_non_client($site)) {
            $contacts = lead_scrape_contacts('http://' . preg_replace('/^www\./i', '', strtolower($site)));
            if (!empty($contacts['emails'])) $email  = implode(',', $contacts['emails']);
            if (!empty($contacts['phones'])) $phones = implode(',', $contacts['phones']);
        }
    }

    // Город по IP для карточки лида.
    if ($ip && empty($meta['city'])) $meta['city'] = lead_geo_city($ip);

    // Создаём лид в Bitrix24 на этапе «Аудит» (по каждому новому GEO-аудиту).
    $push = geo_push_b24($cfg, $res, $url, $meta);
    $b24  = (!empty($push['ok']) && isset($push['id'])) ? (int)$push['id'] : null;

    $st = db()->prepare("INSERT INTO leads_log (domain, source, name, url, ip, b24_id, phones, emails, created_at)
                         VALUES (?, 'geo', ?, ?, ?, ?, ?, ?, NOW())");
    $st->execute(array($key, $name !== '' ? $name : null, (string)$url, $ip ?: null, $b24, $phones, $email));

    return array('ok' => true, 'domain' => $key, 'name' => $name, 'email' => $email, 'b24_id' => $b24);
}

// Создание GEO-лида в Bitrix24 на этапе «Аудит».
function geo_push_b24($cfg, $res, $url, $meta) {
    $hook = !empty($cfg['B24_LEAD_WEBHOOK']) ? $cfg['B24_LEAD_WEBHOOK']
          : 'https://imtera.bitrix24.ru/rest/1/pmnchoqswsrncele/crm.lead.add.json';
    if (!$hook || strpos($hook, 'your-portal') !== false) {
        return array('ok' => false, 'error' => 'webhook_not_configured');
    }
    $status   = !empty($cfg['B24_AUDIT_STATUS_ID']) ? $cfg['B24_AUDIT_STATUS_ID'] : 'UC_VC74PA';
    $assigned = !empty($cfg['B24_LEAD_ASSIGNED']) ? $cfg['B24_LEAD_ASSIGNED'] : null;
    $platform = (isset($res['source']) && $res['source'] === '2gis') ? '2ГИС' : 'Яндекс.Карты';
    $name     = isset($res['name']) && $res['name'] !== '' ? $res['name'] : 'карточка';

    $c  = "Заявка с лид-магнита GEO-аудита (imtera.ru/geo-audit)\n";
    $c .= "Площадка: " . $platform . "\n";
    $c .= "Карточка: " . $name . "\n";
    $c .= "Ссылка на карточку: " . $url . "\n";
    if (isset($res['rating']) && $res['rating'] !== null) $c .= "Рейтинг: " . $res['rating'] . "\n";
    if (isset($res['score'])) $c .= "Балл аудита: " . $res['score'] . "/100\n";
    if (isset($res['total'])) $c .= "Отзывов: " . $res['total'] . "\n";
    $c .= "Отчёт: https://imtera.ru/geo-audit/?u=" . rawurlencode((string)$url) . "\n";
    if (!empty($meta['city'])) $c .= "Город (по IP): " . $meta['city'] . "\n";
    if (!empty($meta['utm']))  $c .= "UTM: " . $meta['utm'] . "\n";

    $fields = array(
        'TITLE'              => 'GEO-аудит: ' . $name,
        'NAME'               => $name,
        'COMPANY_TITLE'      => $name,
        'STATUS_ID'          => $status,
        'SOURCE_ID'          => 'WEB',
        'SOURCE_DESCRIPTION' => 'Лид-магнит GEO-аудит (imtera.ru/geo-audit)',
        'COMMENTS'           => $c,
        'ASSIGNED_BY_ID'     => $assigned,
    );
    if (!empty($meta['city'])) $fields['ADDRESS_CITY'] = $meta['city'];
    // UTM-метки в стандартные поля лида (если пришли с геоаудита): сначала уже
    // разобранные ключи meta['utm_source'], иначе разбираем строку meta['utm'].
    $utm_src = array();
    foreach (array('utm_source','utm_medium','utm_campaign','utm_content','utm_term') as $k) {
        if (!empty($meta[$k])) $utm_src[$k] = $meta[$k];
    }
    if (!$utm_src && !empty($meta['utm'])) { parse_str((string)$meta['utm'], $uu); $utm_src = is_array($uu) ? $uu : array(); }
    foreach (array('utm_source','utm_medium','utm_campaign','utm_content','utm_term') as $k) {
        if (!empty($utm_src[$k])) $fields[strtoupper($k)] = substr((string)$utm_src[$k], 0, 190);
    }
    $fields = array_filter($fields, function ($v) { return $v !== null; });

    $payload = array('fields' => $fields, 'params' => array('REGISTER_SONET_EVENT' => 'Y'));
    $ch = curl_init();
    curl_setopt_array($ch, array(
        CURLOPT_URL            => rtrim($hook, '/'),
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => http_build_query($payload),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 15,
        CURLOPT_CONNECTTIMEOUT => 10,
    ));
    $resp = curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err  = curl_error($ch);
    unset($ch);
    $j = json_decode($resp, true);
    if ($code >= 200 && $code < 300 && isset($j['result'])) {
        return array('ok' => true, 'id' => (int)$j['result']);
    }
    return array('ok' => false, 'error' => $err ?: (isset($j['error_description']) ? $j['error_description'] : 'b24_error'));
}

// Заявка «Исправить» с GEO-аудита: человек сам оставил контакты в модалке.
// В отличие от проверки карточки, это настоящая заявка -> лид на этапе «Аудит» с контактами в полях.
function geo_request_lead($cfg, $p, $meta) {
    $hook = !empty($cfg['B24_LEAD_WEBHOOK']) ? $cfg['B24_LEAD_WEBHOOK']
          : 'https://imtera.bitrix24.ru/rest/1/pmnchoqswsrncele/crm.lead.add.json';
    if (!$hook || strpos($hook, 'your-portal') !== false) return array('ok' => false, 'error' => 'webhook_not_configured');
    $status   = !empty($cfg['B24_AUDIT_STATUS_ID']) ? $cfg['B24_AUDIT_STATUS_ID'] : 'UC_VC74PA';
    $assigned = !empty($cfg['B24_LEAD_ASSIGNED']) ? $cfg['B24_LEAD_ASSIGNED'] : null;
    $name = $p['name'] !== '' ? $p['name'] : ($p['card'] !== '' ? $p['card'] : 'заявка');

    $c  = "ЗАЯВКА с GEO-аудита: посетитель просит исправить карточку.\n";
    $c .= "Имя: " . ($p['name'] !== '' ? $p['name'] : 'не указано') . "\n";
    $c .= "Телефон: " . ($p['phone'] !== '' ? $p['phone'] : 'не указан') . "\n";
    $c .= "Почта: " . ($p['email'] !== '' ? $p['email'] : 'не указана') . "\n";
    if ($p['card'] !== '') $c .= "Карточка: " . $p['card'] . "\n";
    if ($p['url'] !== '')  $c .= "Ссылка на карточку: " . $p['url'] . "\n";
    if (!empty($meta['utm'])) $c .= "UTM: " . $meta['utm'] . "\n";

    $fields = array(
        'TITLE'              => 'GEO-аудит (заявка): ' . $name,
        'NAME'               => $name,
        'STATUS_ID'          => $status,
        'SOURCE_ID'          => 'WEB',
        'SOURCE_DESCRIPTION' => 'Заявка с GEO-аудита (imtera.ru/geo-audit)',
        'COMMENTS'           => $c,
    );
    if ($p['email'] !== '') $fields['EMAIL'] = array(array('VALUE' => $p['email'], 'VALUE_TYPE' => 'WORK'));
    $ph = preg_replace('/\D+/', '', (string) $p['phone']);
    if (strlen($ph) === 10) $ph = '7' . $ph;
    $fields['PHONE'] = (strlen($ph) === 11) ? array(array('VALUE' => '+' . $ph, 'VALUE_TYPE' => 'WORK')) : null;
    if ($assigned) $fields['ASSIGNED_BY_ID'] = $assigned;
    // UTM-метки в стандартные поля лида (если пришли с модалки).
    if (!empty($meta['utm'])) {
        parse_str((string)$meta['utm'], $uu);
        foreach (array('utm_source','utm_medium','utm_campaign','utm_content','utm_term') as $k) {
            if (!empty($uu[$k])) $fields[strtoupper($k)] = substr((string)$uu[$k], 0, 190);
        }
    }
    $fields = array_filter($fields, function ($v) { return $v !== null; });

    $payload = array('fields' => $fields, 'params' => array('REGISTER_SONET_EVENT' => 'Y'));
    $ch = curl_init();
    curl_setopt_array($ch, array(
        CURLOPT_URL => rtrim($hook, '/'), CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => http_build_query($payload),
        CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 15, CURLOPT_CONNECTTIMEOUT => 10,
    ));
    $resp = curl_exec($ch); $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE); unset($ch);
    $j = json_decode((string) $resp, true);
    if ($code >= 200 && $code < 300 && isset($j['result'])) return array('ok' => true, 'id' => (int) $j['result']);
    return array('ok' => false, 'error' => (is_array($j) && isset($j['error_description'])) ? $j['error_description'] : 'b24_error');
}
