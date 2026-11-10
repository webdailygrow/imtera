<?php
/**
 * SEO Audit Engine — порт worker.js на PHP для хостинга Hostland.
 *
 * Отличия от исходного Cloudflare Worker:
 *  - fetch() заменён на curl (fetch_page)
 *  - прокси для RU-сайтов УДАЛЁН: Hostland физически в России,
 *    до российских сайтов ходит напрямую, без VPN и геоблока
 *  - вся логика анализа перенесена один в один
 *
 * Публичная точка входа: audit_page($url, $cfg) и engine_fix($body, $cfg).
 * Ключ DeepSeek и настройки приходят в $cfg (см. config.sample.php).
 */

// ─── UA HELPERS ──────────────────────────────────────────────────────────────

function ua_chrome()  { return 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/124.0.0.0 Safari/537.36'; }
function ua_firefox() { return 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:125.0) Gecko/20100101 Firefox/125.0'; }
function ua_yandex()  { return 'Mozilla/5.0 (compatible; YandexBot/3.0; +http://yandex.com/bots)'; }

// ─── FETCH (curl вместо Cloudflare fetch) ────────────────────────────────────
// Возвращает массив: status, body, headers (ассоц., ключи в нижнем регистре),
// final_url, redirected, error.

function fetch_page($page_url, $ua, $timeout_ms) {
    require_once __DIR__ . '/../lib/net_guard.php';
    $page_url = ng_punycode_url($page_url); // IDN-домены (.рф) → punycode, иначе не резолвятся
    // SSRF: до запроса проверяем схему/порт/хост (резолв в приватный IP = отказ)
    if (!ng_url_is_safe($page_url)) {
        return array('status' => 0, 'body' => '', 'headers' => array(),
                     'final_url' => $page_url, 'redirected' => false, 'error' => 'blocked_url');
    }
    $ch = curl_init();
    $headers = array(
        'Accept: text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8',
        'Accept-Language: ru-RU,ru;q=0.9,en-US;q=0.8,en;q=0.7',
        'Cache-Control: no-cache',
        'Pragma: no-cache',
        'Upgrade-Insecure-Requests: 1',
    );
    $resp_headers = array();
    curl_setopt_array($ch, array(
        CURLOPT_URL            => $page_url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_MAXREDIRS      => 6,
        CURLOPT_TIMEOUT_MS     => $timeout_ms,
        CURLOPT_CONNECTTIMEOUT => 12,
        CURLOPT_USERAGENT      => $ua,
        CURLOPT_HTTPHEADER     => $headers,
        CURLOPT_SSL_VERIFYPEER => false, // многие RU shared-хостинги с кривыми цепочками сертификатов
        CURLOPT_SSL_VERIFYHOST => false,
        CURLOPT_PROTOCOLS      => CURLPROTO_HTTP | CURLPROTO_HTTPS, // только http(s)
        CURLOPT_REDIR_PROTOCOLS=> CURLPROTO_HTTP | CURLPROTO_HTTPS, // редиректы тоже только http(s)
        CURLOPT_ENCODING       => '', // поддержка gzip
        // заголовки ответа собираем в массив
        CURLOPT_HEADERFUNCTION => function($curl, $header) use (&$resp_headers) {
            $len = strlen($header);
            $parts = explode(':', $header, 2);
            if (count($parts) === 2) {
                $resp_headers[strtolower(trim($parts[0]))] = trim($parts[1]);
            }
            return $len;
        },
    ));
    $body = curl_exec($ch);
    $err  = curl_error($ch);
    $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $final  = curl_getinfo($ch, CURLINFO_EFFECTIVE_URL);
    $redirs = (int) curl_getinfo($ch, CURLINFO_REDIRECT_COUNT);
    $primaryIp = curl_getinfo($ch, CURLINFO_PRIMARY_IP);
    unset($ch); // curl_close устарел в PHP 8.5 и не нужен

    // SSRF-добор: куда реально подключились (после всех редиректов). Приватный IP - выкидываем тело.
    if ($primaryIp && ng_ip_is_blocked($primaryIp)) {
        return array('status' => 0, 'body' => '', 'headers' => array(),
                     'final_url' => $final, 'redirected' => $redirs > 0, 'error' => 'blocked_ip');
    }

    return array(
        'status'     => $status,
        'body'       => $body === false ? '' : $body,
        'headers'    => $resp_headers,
        'final_url'  => $final,
        'redirected' => $redirs > 0,
        'error'      => $err,
    );
}

// ─── AUDIT ───────────────────────────────────────────────────────────────────

// $withAi  - дёргать ли DeepSeek за инсайтами (при обходе сайта выключаем).
// $fast    - быстрый режим обхода: один UA и короткий таймаут (для многих страниц).
function audit_page($page_url, $cfg, $withAi = true, $fast = false) {
    $page_url = normalize_url($page_url);
    $t0 = microtime(true);
    $html = '';
    $fetch_error = null;
    $status_code = null;
    $resp_headers = array();

    $ua_list = $fast ? array(ua_chrome()) : array(ua_chrome(), ua_firefox(), ua_yandex());
    $fetch_timeout = $fast ? 9000 : 25000;
    foreach ($ua_list as $ua) {
        $r = fetch_page($page_url, $ua, $fetch_timeout);
        $status_code = $r['status'];
        $resp_headers = $r['headers'];

        if ($r['status'] === 403 || $r['status'] === 429) {
            $fetch_error = 'HTTP ' . $r['status'] . ' — сайт заблокировал запрос';
            continue; // пробуем следующий UA
        }
        if ($r['status'] >= 400) {
            $fetch_error = 'HTTP ' . $r['status'] . ' — страница недоступна';
            break;
        }
        if ($r['status'] === 0 && $r['error']) {
            $fetch_error = 'Ошибка сети: ' . $r['error'];
            continue;
        }
        $ct = isset($resp_headers['content-type']) ? $resp_headers['content-type'] : '';
        if ($ct && strpos($ct, 'text/html') === false && strpos($ct, 'text/plain') === false) {
            $fetch_error = 'Неожиданный Content-Type: ' . explode(';', $ct)[0];
            break;
        }
        $html = ensure_utf8($r['body'], $resp_headers);
        if (strlen($html) > 200) { $fetch_error = null; break; }
        $fetch_error = 'Страница вернула пустой HTML';
    }

    $elapsed = number_format(microtime(true) - $t0, 1) . ' сек';
    $domain = parse_url($page_url, PHP_URL_HOST);

    if ($fetch_error || !$html) {
        $hint = 'Проверьте: 1) URL открывается в браузере 2) Сайт не блокирует ботов 3) Сайт отвечает достаточно быстро.';
        if (strpos((string)$fetch_error, '403') !== false) {
            $hint = 'Сайт блокирует автоматические запросы. Попробуйте отключить WAF/AntiBot на время аудита.';
        } elseif (strpos((string)$fetch_error, 'сети') !== false) {
            $hint = 'Сайт не отвечает. Возможные причины: сайт лежит, медленный хостинг или закрыт файрволом.';
        }
        return array('ok' => false, 'error' => $fetch_error ?: 'Не удалось загрузить страницу',
                     'hint' => $hint, 'url' => $page_url, 'domain' => $domain, 'scanTime' => $elapsed);
    }

    $ctx      = extract_page_context($html, $page_url);
    $meta     = analyze_meta($html, $page_url, $ctx);
    $headings = analyze_headings($html);
    $schema   = analyze_schema($html, $ctx);
    $tech     = analyze_tech($html, $resp_headers, $status_code, $page_url);
    $content  = analyze_content($html);
    $ai       = analyze_ai_search($html, $ctx);
    $index    = analyze_indexability($page_url, $ctx['domain'], $html, $resp_headers);

    $all = array_merge($meta['items'], $headings['items'], $schema['items'], $tech['items'],
                       $content['items'], $ai['items'], $index['items']);
    $score = calc_score($all);
    $aggregate = build_aggregate($domain, $page_url, $score, $all, $ctx);

    $ai_insights = null;
    if ($withAi && !empty($cfg['DEEPSEEK_API_KEY'])) {
        try {
            $ai_insights = call_deepseek(build_insights_prompt($aggregate), $cfg['DEEPSEEK_API_KEY'], 900);
        } catch (Exception $e) { /* инсайты не критичны */ }
    }

    return array(
        'ok' => true, 'url' => $page_url, 'domain' => $domain, 'score' => $score,
        'scanTime' => $elapsed, 'statusCode' => $status_code,
        'sections' => array($meta, $headings, $schema, $tech, $content, $ai, $index),
        'aiInsights' => $ai_insights, 'aggregate' => $aggregate,
    );
}

// ─── PAGE CONTEXT ────────────────────────────────────────────────────────────

function extract_page_context($html, $page_url) {
    $stripped = preg_replace('/<script[\s\S]*?<\/script>/i', '', $html);
    $stripped = preg_replace('/<style[\s\S]*?<\/style>/i', '', $stripped);

    $title    = preg_match('/<title[^>]*>([\s\S]*?)<\/title>/i', $html, $m) ? decode_entities(trim(preg_replace('/<[^>]+>/', '', $m[1]))) : '';
    $h1       = preg_match('/<h1[^>]*>([\s\S]*?)<\/h1>/i', $stripped, $m) ? decode_entities(trim(preg_replace('/<[^>]+>/', '', $m[1]))) : '';

    $desc = '';
    if (preg_match('/<meta[^>]+name=["\']description["\'][^>]+content=["\']([^"\']*)["\']/i', $html, $m)) $desc = decode_entities(trim($m[1]));
    elseif (preg_match('/<meta[^>]+content=["\']([^"\']*)["\'][^>]+name=["\']description["\']/i', $html, $m)) $desc = decode_entities(trim($m[1]));

    $og_title = '';
    if (preg_match('/<meta[^>]+property=["\']og:title["\'][^>]+content=["\']([^"\']*)["\']/i', $html, $m)) $og_title = decode_entities(trim($m[1]));
    elseif (preg_match('/<meta[^>]+content=["\']([^"\']*)["\'][^>]+property=["\']og:title["\']/i', $html, $m)) $og_title = decode_entities(trim($m[1]));

    $canonical = preg_match('/<link[^>]+rel=["\']canonical["\'][^>]+href=["\']([^"\']*)["\']/i', $html, $m) ? trim($m[1]) : '';

    $price = ''; $price_num = '';
    if (preg_match('/(\d[\d\s]{3,})\s*(руб|₽|rub)/iu', $stripped, $m)) {
        $price = trim($m[0]);
        $price_num = preg_replace('/[^0-9]/', '', $price);
    }

    $h2s = array();
    if (preg_match_all('/<h2[^>]*>([\s\S]*?)<\/h2>/i', $stripped, $mm)) {
        foreach ($mm[1] as $h) {
            if (count($h2s) >= 8) break;
            $h2s[] = decode_entities(trim(preg_replace('/<[^>]+>/', '', $h)));
        }
    }

    $domain = parse_url($page_url, PHP_URL_HOST);
    $path   = parse_url($page_url, PHP_URL_PATH) ?: '/';
    $segments = array_values(array_filter(explode('/', rtrim($path, '/'))));

    $has_price = $price !== '';
    $is_deep = count($segments) >= 3;
    $is_product = (
        preg_match('/product|tovar|item/i', $path) ||
        ($is_deep && $has_price) ||
        ($is_deep && preg_match('/proekt|model|item|card|detail/i', $path))
    );
    $is_category = (
        preg_match('/catalog|category|categor|proekty$|doma$|bani$|catalog$/i', $path) ||
        (count($segments) === 2 && !$is_product)
    ) && !$is_product;

    // Хлебные крошки из разметки
    $breadcrumb_items = array();
    $bc_source = $stripped;
    if (preg_match('/<nav[\s\S]*?<\/nav>/i', $stripped, $mn)) $bc_source = $mn[0];
    elseif (preg_match('/<ol[^>]*breadcrumb[\s\S]*?<\/ol>/i', $stripped, $mn)) $bc_source = $mn[0];
    else $bc_source = substr($stripped, 0, 3000);
    if (preg_match_all('/<a[^>]+href=["\']([^"\']+)["\'][^>]*>([\s\S]*?)<\/a>/i', $bc_source, $mm, PREG_SET_ORDER)) {
        foreach ($mm as $bc) {
            if (count($breadcrumb_items) >= 6) break;
            $href = $bc[1];
            $text = decode_entities(trim(preg_replace('/<[^>]+>/', '', $bc[2])));
            if ($text && $href && strpos($href, 'http') === 0 && strpos($href, '#') === false && mb_strlen($text) < 60) {
                $breadcrumb_items[] = array('name' => $text, 'item' => $href);
            }
        }
    }

    return array(
        'title' => $title, 'h1' => $h1, 'desc' => $desc, 'ogTitle' => $og_title,
        'canonical' => $canonical, 'price' => $price, 'priceNum' => $price_num, 'h2s' => $h2s,
        'domain' => $domain, 'path' => $path, 'segments' => $segments,
        'isProduct' => (bool)$is_product, 'isCategory' => (bool)$is_category,
        'hasPrice' => $has_price, 'breadcrumbItems' => $breadcrumb_items,
    );
}

// ─── AGGREGATE + AI ПРОМПТЫ ──────────────────────────────────────────────────

function build_aggregate($domain, $page_url, $score, $all, $ctx) {
    $errors = array_values(array_filter($all, function($i){ return $i['status'] === 'err'; }));
    $warnings = array_values(array_filter($all, function($i){ return $i['status'] === 'warn'; }));
    $passed = array_values(array_filter($all, function($i){ return $i['status'] === 'ok'; }));
    $top = array_slice(array_merge($errors, $warnings), 0, 6);
    return array(
        'domain' => $domain, 'pageUrl' => $page_url, 'score' => $score,
        'errCount' => count($errors), 'warnCount' => count($warnings), 'okCount' => count($passed),
        'errors' => array_map(function($i){ return array('id'=>$i['id'],'title'=>$i['title'],'val'=>isset($i['val'])?$i['val']:''); }, $errors),
        'warnings' => array_map(function($i){ return array('id'=>$i['id'],'title'=>$i['title']); }, $warnings),
        'topIssues' => array_map(function($i){ return $i['title']; }, $top),
        'ctx' => $ctx,
    );
}

function build_insights_prompt($agg) {
    $ctx = $agg['ctx'];
    $page_type = $ctx['isProduct'] ? 'страница товара' : ($ctx['isCategory'] ? 'страница категории' : 'страница сайта');
    $err_list = '';
    foreach ($agg['errors'] as $i => $e) {
        $err_list .= ($i+1) . '. [ОШИБКА] ' . $e['title'] . ($e['val'] ? ' — текущее: «' . mb_substr($e['val'],0,80) . '»' : '') . "\n";
    }
    $warn_list = '';
    foreach ($agg['warnings'] as $i => $w) {
        $warn_list .= ($i+1) . '. [ПРЕДУПРЕЖДЕНИЕ] ' . $w['title'] . "\n";
    }
    $title = $ctx['title'];
    return 'Ты — старший SEO-специалист с 10-летним опытом продвижения в Яндекс и Google.' . "\n\n"
        . "ДАННЫЕ СТРАНИЦЫ:\n"
        . '- URL: ' . $agg['pageUrl'] . "\n"
        . '- Тип: ' . $page_type . "\n"
        . '- SEO Score: ' . $agg['score'] . "/100\n"
        . '- Title: «' . ($title ?: 'не найден') . '» (' . ($title ? mb_strlen($title) . ' симв.' : '—') . ")\n"
        . '- H1: «' . ($ctx['h1'] ?: 'отсутствует') . "»\n"
        . '- Description: «' . ($ctx['desc'] ? mb_substr($ctx['desc'],0,100) . '…' : 'отсутствует') . "»\n"
        . '- Цена: ' . ($ctx['price'] ?: 'не найдена') . "\n"
        . '- H2: ' . (count($ctx['h2s']) ? implode(' | ', array_slice($ctx['h2s'],0,4)) : 'отсутствуют') . "\n\n"
        . 'ОШИБОК: ' . $agg['errCount'] . ', ПРЕДУПРЕЖДЕНИЙ: ' . $agg['warnCount'] . "\n"
        . ($err_list ? "ОШИБКИ:\n" . $err_list : '')
        . ($warn_list ? "ПРЕДУПРЕЖДЕНИЯ:\n" . $warn_list : '') . "\n"
        . "Напиши ровно 5 инсайтов — одна строка каждый, начиная с цифры.\n"
        . "Упоминай реальные данные (длину title, названия тегов, цену).\n"
        . 'Без скобок [ОШИБКА], без заголовков, без markdown. Только нумерованный список.';
}

function build_fix_prompt($body, $ctx) {
    $page_type = $ctx['isProduct'] ? 'страницы товара' : ($ctx['isCategory'] ? 'страницы категории' : 'страницы сайта');
    $item_id = isset($body['itemId']) ? $body['itemId'] : '';
    $is_content = preg_match('/textlen|density|content/i', $item_id);
    $is_schema  = preg_match('/schema|breadcrumb|faq|product|ai_eeat|ai_speakable/i', $item_id);
    $is_alt     = preg_match('/img_alt|alt/i', $item_id);
    $is_ai      = preg_match('/ai_/i', $item_id);

    if ($is_content) {
        $out = 'Верни ТОЛЬКО чистый текст для вставки на страницу — без HTML-тегов, без markdown. '
            . 'Готовый текст 400–500 слов, который можно скопировать и вставить в CMS. '
            . 'Если проблема переспам — перепиши текст с пониженной плотностью ключевых слов.';
    } elseif ($is_schema || $is_ai) {
        $tpl = get_rich_schema_template($ctx);
        $out = "Верни ТОЛЬКО готовый JSON-LD в тегах <script type=\"application/ld+json\">...</script>.\n"
            . "Используй как основу шаблон:\n" . $tpl . "\nЗаполни реальными данными страницы. Без пояснений.";
    } elseif ($is_alt) {
        $out = 'Верни ТОЛЬКО список готовых img-тегов с alt-атрибутами. По одному на строку. Без пояснений.';
    } else {
        $out = 'Верни ТОЛЬКО готовый HTML-код для вставки в <head>. Без пояснений, без markdown.';
    }

    return "Ты — опытный SEO-специалист. Создай конкретное исправление для реальной страницы.\n\n"
        . 'КОНТЕКСТ (' . $page_type . "):\n"
        . '- URL: ' . (isset($body['pageUrl']) ? $body['pageUrl'] : '') . "\n"
        . '- Title: «' . ($ctx['title'] ?: '—') . "»\n"
        . '- H1: «' . ($ctx['h1'] ?: '—') . "»\n"
        . '- Description: «' . ($ctx['desc'] ? mb_substr($ctx['desc'],0,150) : '—') . "»\n"
        . '- Цена: ' . ($ctx['price'] ?: 'не найдена') . "\n"
        . '- H2: ' . (!empty($ctx['h2s']) ? implode(' | ', array_slice($ctx['h2s'],0,4)) : '—') . "\n\n"
        . 'ПРОБЛЕМА: ' . (isset($body['itemTitle']) ? $body['itemTitle'] : '') . "\n"
        . 'ОПИСАНИЕ: ' . (isset($body['itemDesc']) ? $body['itemDesc'] : '') . "\n"
        . (!empty($body['itemVal']) ? 'ТЕКУЩЕЕ ЗНАЧЕНИЕ: «' . $body['itemVal'] . "»\n" : '') . "\n"
        . $out . "\n\n"
        . 'Используй реальные данные из контекста. Не используй шаблонные заглушки.';
}

// ─── RICH SCHEMA TEMPLATES ───────────────────────────────────────────────────

function get_rich_schema_template($ctx) {
    $url   = $ctx['canonical'] ?: '';
    $name  = $ctx['h1'] ?: ($ctx['title'] ?: 'Название');
    $desc  = str_replace('"', "'", $ctx['desc'] ?: '');
    $dom   = $ctx['domain'] ?: '';
    $price = $ctx['priceNum'] ?: '0';
    $today = date('Y-m-d');

    // BreadcrumbList из реальных крошек, если нашли
    $bc = '    {"@type":"ListItem","position":1,"name":"Главная","item":"https://' . $dom . '/"}';
    if (!empty($ctx['breadcrumbItems']) && count($ctx['breadcrumbItems']) >= 2) {
        $parts = array();
        foreach ($ctx['breadcrumbItems'] as $i => $b) {
            $parts[] = '    {"@type":"ListItem","position":' . ($i+1) . ',"name":"' . str_replace('"',"'",$b['name']) . '","item":"' . $b['item'] . '"}';
        }
        $bc = implode(",\n", $parts);
    }

    if ($ctx['isProduct'] || ($ctx['hasPrice'] && !$ctx['isCategory'])) {
        return "<script type=\"application/ld+json\">\n[\n{\n"
            . "  \"@context\": \"https://schema.org\",\n  \"@type\": \"Product\",\n"
            . "  \"name\": \"" . $name . "\",\n  \"description\": \"" . $desc . "\",\n  \"url\": \"" . $url . "\",\n"
            . "  \"offers\": {\n    \"@type\": \"Offer\",\n    \"price\": \"" . $price . "\",\n"
            . "    \"priceCurrency\": \"RUB\",\n    \"availability\": \"https://schema.org/InStock\",\n"
            . "    \"url\": \"" . $url . "\",\n    \"seller\": { \"@type\": \"Organization\", \"name\": \"" . $dom . "\" }\n  }\n},\n"
            . "{\n  \"@context\": \"https://schema.org\",\n  \"@type\": \"BreadcrumbList\",\n  \"itemListElement\": [\n"
            . $bc . "\n  ]\n}\n]\n<\/script>";
    }
    if ($ctx['isCategory']) {
        return "<script type=\"application/ld+json\">\n{\n"
            . "  \"@context\": \"https://schema.org\",\n  \"@type\": \"CollectionPage\",\n"
            . "  \"name\": \"" . $name . "\",\n  \"description\": \"" . $desc . "\",\n  \"url\": \"" . $url . "\",\n"
            . "  \"breadcrumb\": {\n    \"@type\": \"BreadcrumbList\",\n    \"itemListElement\": [\n"
            . $bc . "\n    ]\n  }\n}\n<\/script>";
    }
    return "<script type=\"application/ld+json\">\n{\n"
        . "  \"@context\": \"https://schema.org\",\n  \"@type\": \"Article\",\n"
        . "  \"headline\": \"" . $name . "\",\n  \"description\": \"" . $desc . "\",\n  \"url\": \"" . $url . "\",\n"
        . "  \"datePublished\": \"" . $today . "\",\n  \"dateModified\": \"" . $today . "\",\n"
        . "  \"publisher\": {\n    \"@type\": \"Organization\",\n    \"name\": \"" . $dom . "\",\n"
        . "    \"logo\": { \"@type\": \"ImageObject\", \"url\": \"https://" . $dom . "/logo.png\" }\n  }\n}\n<\/script>";
}

// ─── УТИЛИТЫ ─────────────────────────────────────────────────────────────────

function get_meta_property($html, $prop) {
    $p = preg_quote($prop, '/');
    if (preg_match('/<meta[^>]+property=["\']' . $p . '["\'][^>]+content=["\']([^"\']*)["\']/i', $html, $m)) return trim($m[1]);
    if (preg_match('/<meta[^>]+content=["\']([^"\']*)["\'][^>]+property=["\']' . $p . '["\']/i', $html, $m)) return trim($m[1]);
    return '';
}

function normalize_url($url) {
    $raw = trim($url);
    // Схему сохраняем, только если явно указан http:// (иначе по умолчанию https)
    $scheme = preg_match('#^https?://#i', $raw) && stripos($raw, 'http://') === 0 ? 'http' : 'https';
    // Срезаем повторяющиеся/лишние схемы (напр. "https://https://site.ru") и ведущие слеши
    $host = preg_replace('#^(?:\s*https?://)+#i', '', $raw);
    $host = preg_replace('#^\s*//+#', '', $host);
    return $scheme . '://' . $host;
}

// Приводим HTML к UTF-8. curl отдаёт сырые байты, а RU-сайты на старом
// 1С-Битрикс часто в windows-1251 — без конвертации регэкспы с флагом /u падают.
function ensure_utf8($html, $headers) {
    if ($html === '') return $html;
    $charset = '';
    $ct = isset($headers['content-type']) ? $headers['content-type'] : '';
    if (preg_match('/charset=["\']?([\w-]+)/i', $ct, $m)) $charset = strtolower($m[1]);
    if (!$charset && preg_match('/<meta[^>]+charset=["\']?([\w-]+)/i', $html, $m)) $charset = strtolower($m[1]);
    if (!$charset && preg_match('/<meta[^>]+content=["\'][^"\']*charset=([\w-]+)/i', $html, $m)) $charset = strtolower($m[1]);

    // Нормализация названий кодировок
    if (in_array($charset, array('windows-1251','cp1251','win-1251','1251'))) $charset = 'Windows-1251';
    elseif (in_array($charset, array('koi8-r','koi8r'))) $charset = 'KOI8-R';
    elseif ($charset === 'utf-8' || $charset === 'utf8' || $charset === '') $charset = 'UTF-8';

    // Если объявлен UTF-8, но байты не валидны — пробуем угадать (частый кейс битой отдачи)
    if ($charset === 'UTF-8') {
        if (function_exists('mb_check_encoding') && !mb_check_encoding($html, 'UTF-8')) {
            $charset = 'Windows-1251';
        } else {
            return $html;
        }
    }
    if (function_exists('mb_convert_encoding')) {
        $conv = @mb_convert_encoding($html, 'UTF-8', $charset);
        if ($conv !== false && $conv !== '') return $conv;
    }
    return $html;
}

function decode_entities($str) {
    return str_replace(
        array('&amp;','&lt;','&gt;','&quot;','&#39;','&nbsp;'),
        array('&','<','>','"',"'",' '),
        $str
    );
}

function calc_score($items) {
    // Абсолютные штрафы: не размываются числом проверок, оценка строже.
    $w = array('err' => 10, 'warn' => 4, 'info' => 1, 'ok' => 0);
    $ded = 0;
    foreach ($items as $i) { $ded += isset($w[$i['status']]) ? $w[$i['status']] : 0; }
    $score = 100 - $ded;
    return (int) min(100, max(0, $score));
}

function call_deepseek($prompt, $api_key, $max_tokens = 600) {
    $payload = json_encode(array(
        'model' => 'deepseek-chat',
        'max_tokens' => $max_tokens,
        'temperature' => 0.3,
        'messages' => array(
            array('role' => 'system', 'content' => 'Ты старший SEO-специалист с 10-летним опытом. Отвечай конкретно, используй реальные данные. Без воды.'),
            array('role' => 'user', 'content' => $prompt),
        ),
    ), JSON_UNESCAPED_UNICODE);

    $ch = curl_init('https://api.deepseek.com/chat/completions');
    curl_setopt_array($ch, array(
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_TIMEOUT => 60,
        CURLOPT_HTTPHEADER => array('Content-Type: application/json', 'Authorization: Bearer ' . $api_key),
        CURLOPT_POSTFIELDS => $payload,
    ));
    $raw = curl_exec($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    unset($ch); // curl_close устарел в PHP 8.5
    if ($code !== 200) throw new Exception('DeepSeek ' . $code);
    $d = json_decode($raw, true);
    return isset($d['choices'][0]['message']['content']) ? $d['choices'][0]['message']['content'] : '';
}

// Публичная функция исправления (эндпоинт /fix)
function engine_fix($body, $cfg) {
    $page_ctx = array('title'=>'','h1'=>'','desc'=>'','canonical'=>'','price'=>'','priceNum'=>'',
                      'h2s'=>array(),'domain'=>'','isProduct'=>false,'isCategory'=>false,'hasPrice'=>false,
                      'breadcrumbItems'=>array(),'segments'=>array());
    try {
        $r = fetch_page(normalize_url($body['pageUrl']), ua_chrome(), 10000);
        if ($r['body']) $page_ctx = extract_page_context(ensure_utf8($r['body'], $r['headers']), $body['pageUrl']);
    } catch (Exception $e) { /* контекст не критичен */ }

    $is_text = preg_match('/textlen|density|content/i', (isset($body['itemId'])?$body['itemId']:'') . (isset($body['itemTitle'])?$body['itemTitle']:''));
    $max_tok = $is_text ? 1800 : 900;
    $prompt = build_fix_prompt($body, $page_ctx);
    $raw = call_deepseek($prompt, $cfg['DEEPSEEK_API_KEY'], $max_tok);
    $clean = preg_replace('/^```[\w]*\n?/', '', $raw);
    $clean = preg_replace('/\n?```$/', '', $clean);
    return array('result' => trim($clean));
}

// Анализаторы вынесены в отдельный файл для читаемости
require_once __DIR__ . '/seo_analyzers.php';
