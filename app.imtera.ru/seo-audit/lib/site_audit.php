<?php
/**
 * Аудит всего сайта по стартовому URL — без Метрики и Вебмастера.
 *
 * Обходит сайт от главной (BFS, один домен, до $max_pages страниц), сохраняет
 * страницы и считает межстраничные проверки, которые нельзя сделать по одной
 * странице: дубли Title/Description/H1, страницы без мета, короткий контент (МПК),
 * битые внутренние ссылки. Плюс один раз проверяет сайт-уровневые вещи
 * (robots.txt, sitemap.xml, HTTPS, редиректы www // index.php // слеш, 404,
 * favicon, счётчики аналитики, скорость ответа).
 *
 * Основа — агентский чек-лист SEO-аудита (см. docs/). Берём из него всё,
 * что проверяется автоматическим обходом.
 *
 * Публичная точка входа: site_audit_run($start_url, $cfg, $max_pages).
 * Переиспользует функции из seo_engine.php (fetch_page, normalize_url,
 * ensure_utf8, extract_page_context, calc_score, call_deepseek).
 */

require_once __DIR__ . '/../api/seo_engine.php';

// ─── СХЕМА ХРАНЕНИЯ ───────────────────────────────────────────────────────────
// Храним результат целиком в payload, чтобы отчёт можно было открыть повторно.
function site_audit_ensure_schema() {
    db()->exec("CREATE TABLE IF NOT EXISTS site_audits (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NULL,
        domain VARCHAR(190) NULL,
        start_url VARCHAR(500) NOT NULL,
        score TINYINT NULL,
        pages_crawled SMALLINT NULL,
        payload MEDIUMTEXT NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        INDEX (user_id), INDEX (domain), INDEX (created_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
}

function site_audit_save($user, $res) {
    site_audit_ensure_schema();
    $st = db()->prepare('INSERT INTO site_audits (user_id, domain, start_url, score, pages_crawled, payload)
                         VALUES (?,?,?,?,?,?)');
    $st->execute(array(
        $user ? $user['id'] : null,
        isset($res['domain']) ? $res['domain'] : null,
        isset($res['startUrl']) ? $res['startUrl'] : '',
        isset($res['score']) ? $res['score'] : null,
        isset($res['pagesCrawled']) ? $res['pagesCrawled'] : null,
        json_encode($res, JSON_UNESCAPED_UNICODE),
    ));
    return (int) db()->lastInsertId();
}

// ─── ВСПОМОГАТЕЛЬНЫЕ ───────────────────────────────────────────────────────────

// Приводим относительную ссылку к абсолютному URL относительно $base.
function sa_resolve_url($href, $base) {
    $href = trim($href);
    if ($href === '' ) return '';
    // Пропускаем якоря, служебные схемы, скачиваемые файлы
    if (preg_match('/^(#|mailto:|tel:|javascript:|data:|ftp:)/i', $href)) return '';
    // Отбрасываем фрагмент
    $href = preg_replace('/#.*$/', '', $href);
    if ($href === '') return '';

    if (preg_match('#^https?://#i', $href)) return $href;
    if (strpos($href, '//') === 0) {
        $scheme = parse_url($base, PHP_URL_SCHEME) ?: 'https';
        return $scheme . ':' . $href;
    }
    $scheme = parse_url($base, PHP_URL_SCHEME) ?: 'https';
    $host   = parse_url($base, PHP_URL_HOST);
    if (!$host) return '';
    $root = $scheme . '://' . $host;
    if (strpos($href, '/') === 0) return $root . $href;
    // Относительно текущего каталога
    $path = parse_url($base, PHP_URL_PATH) ?: '/';
    $dir  = preg_replace('#/[^/]*$#', '/', $path);
    return $root . $dir . $href;
}

// Это внутренняя HTML-ссылка того же домена (без www-различий), не файл?
function sa_is_internal($url, $host_no_www) {
    $h = parse_url($url, PHP_URL_HOST);
    if (!$h) return false;
    $h = preg_replace('/^www\./', '', strtolower($h));
    if ($h !== $host_no_www) return false;
    $path = parse_url($url, PHP_URL_PATH) ?: '/';
    // Пропускаем ссылки на файлы (картинки, документы, архивы и т.п.)
    if (preg_match('/\.(jpe?g|png|gif|webp|svg|ico|pdf|docx?|xlsx?|pptx?|zip|rar|7z|mp4|mp3|avi|css|js|json|xml|rss)(\?|$)/i', $path)) return false;
    return true;
}

// Нормализуем URL для дедупликации (без завершающего слеша, без фрагмента).
function sa_canon($url) {
    $url = preg_replace('/#.*$/', '', $url);
    $url = preg_replace('#/+$#', '', $url); // срезаем хвостовые слеши
    if (!preg_match('#://[^/]+/#', $url) && !preg_match('#://[^/]+$#', $url)) return $url;
    return $url === '' ? '/' : $url;
}

// Быстрая проверка кода ответа (без тела) — для поиска битых ссылок.
function sa_head($url, $timeout_ms = 7000) {
    $ch = curl_init();
    curl_setopt_array($ch, array(
        CURLOPT_URL => $url,
        CURLOPT_NOBODY => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_MAXREDIRS => 5,
        CURLOPT_TIMEOUT_MS => $timeout_ms,
        CURLOPT_CONNECTTIMEOUT => 8,
        CURLOPT_USERAGENT => ua_chrome(),
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_SSL_VERIFYHOST => false,
    ));
    curl_exec($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    unset($ch);
    return $code;
}

// Лёгкая выжимка сигналов со страницы (поверх extract_page_context добавляем счётчики слов и т.п.).
function sa_page_signals($html, $url) {
    $ctx = extract_page_context($html, $url);

    // Количество H1 на странице
    preg_match_all('/<h1[^>]*>/i', $html, $mh1);
    $h1count = count($mh1[0]);

    // Слова в контенте (как в analyze_content: без script/style/nav/header/footer)
    $txt = preg_replace('/<script[\s\S]*?<\/script>/i', ' ', $html);
    $txt = preg_replace('/<style[\s\S]*?<\/style>/i', ' ', $txt);
    $txt = preg_replace('/<(nav|header|footer)[\s\S]*?<\/\1>/i', ' ', $txt);
    $txt = preg_replace('/<[^>]+>/', ' ', $txt);
    $txt = html_entity_decode($txt, ENT_QUOTES, 'UTF-8');
    $txt = trim(preg_replace('/\s+/u', ' ', $txt));
    $words = $txt === '' ? 0 : count(preg_split('/\s+/u', $txt));

    // Картинки без alt
    preg_match_all('/<img[^>]+>/i', $html, $mi);
    $imgAll = count($mi[0]);
    $imgNoAlt = 0;
    foreach ($mi[0] as $tag) { if (!preg_match('/alt=["\'][^"\']+["\']/i', $tag)) $imgNoAlt++; }

    // noindex (meta robots или x-robots в html не видим; смотрим meta)
    $noindex = (bool) preg_match('/<meta[^>]+name=["\']robots["\'][^>]+content=["\'][^"\']*noindex/i', $html);

    // viewport
    $viewport = (bool) preg_match('/<meta[^>]+name=["\']viewport["\']/i', $html);

    return array(
        'title' => $ctx['title'], 'desc' => $ctx['desc'], 'h1' => $ctx['h1'],
        'h1count' => $h1count, 'canonical' => $ctx['canonical'],
        'words' => $words, 'imgAll' => $imgAll, 'imgNoAlt' => $imgNoAlt,
        'noindex' => $noindex, 'viewport' => $viewport,
    );
}

// Собираем уникальные внутренние ссылки со страницы.
function sa_extract_links($html, $base, $host_no_www) {
    $out = array();
    if (preg_match_all('/<a[^>]+href=["\']([^"\']+)["\']/i', $html, $mm)) {
        foreach ($mm[1] as $href) {
            $abs = sa_resolve_url($href, $base);
            if ($abs === '') continue;
            if (!sa_is_internal($abs, $host_no_www)) continue;
            $out[] = $abs;
        }
    }
    return array_values(array_unique($out));
}

// ─── ДЕТЕКТ ПЛАТФОРМЫ И ЛОГОТИПА ───────────────────────────────────────────────

// Определяем CMS/платформу по коду главной — чтобы давать адресные советы.
function sa_detect_platform($html, $headers) {
    $h = strtolower($html);
    $gen = '';
    if (preg_match('/<meta[^>]+name=["\']generator["\'][^>]+content=["\']([^"\']+)/i', $html, $m)) $gen = strtolower($m[1]);
    $hdr = '';
    foreach ($headers as $k => $v) { if ($k === 'x-powered-by' || $k === 'set-cookie') $hdr .= ' ' . strtolower($v); }

    if (strpos($gen,'joomla')!==false || strpos($h,'/templates/')!==false && strpos($h,'com_')!==false) {
        $vm = (strpos($h,'virtuemart')!==false || strpos($h,'com_virtuemart')!==false);
        return array('key'=>'joomla', 'name'=>$vm ? 'Joomla + VirtueMart' : 'Joomla', 'shop'=>$vm?'virtuemart':'');
    }
    if (strpos($gen,'wordpress')!==false || strpos($h,'wp-content')!==false || strpos($h,'wp-includes')!==false) {
        $woo = (strpos($h,'woocommerce')!==false);
        return array('key'=>'wordpress', 'name'=>$woo ? 'WordPress + WooCommerce' : 'WordPress', 'shop'=>$woo?'woocommerce':'');
    }
    if (strpos($h,'bitrix')!==false || strpos($h,'/bitrix/')!==false) {
        return array('key'=>'bitrix', 'name'=>'1С-Битрикс', 'shop'=>'bitrix');
    }
    if (strpos($h,'tilda')!==false || strpos($h,'tildacdn')!==false) return array('key'=>'tilda','name'=>'Tilda','shop'=>'');
    if (strpos($h,'modx')!==false || strpos($gen,'modx')!==false) return array('key'=>'modx','name'=>'MODX','shop'=>'');
    if (strpos($h,'opencart')!==false || strpos($h,'route=product')!==false) return array('key'=>'opencart','name'=>'OpenCart','shop'=>'opencart');
    if (strpos($h,'cs-cart')!==false) return array('key'=>'cscart','name'=>'CS-Cart','shop'=>'cscart');
    if (strpos($h,'insales')!==false) return array('key'=>'insales','name'=>'InSales','shop'=>'insales');
    return array('key'=>'unknown', 'name'=>'', 'shop'=>'');
}

// Пытаемся найти логотип сайта (для обложки отчёта).
function sa_site_logo($html, $base_root) {
    $cand = '';
    // og:image как запасной вариант
    if (preg_match('/<img[^>]+(?:class|id|alt)=["\'][^"\']*(?:logo|логотип)[^"\']*["\'][^>]*>/i', $html, $m)) {
        if (preg_match('/src=["\']([^"\']+)["\']/i', $m[0], $s)) $cand = $s[1];
    }
    if (!$cand && preg_match('/<img[^>]+src=["\']([^"\']*logo[^"\']*\.(?:png|svg|jpg|webp))["\']/i', $html, $m)) $cand = $m[1];
    if (!$cand) return '';
    if (preg_match('#^https?://#i', $cand)) return $cand;
    if (strpos($cand,'//')===0) return 'https:' . $cand;
    if (strpos($cand,'/')===0) return $base_root . $cand;
    return $base_root . '/' . $cand;
}

// Карта «простыми словами»: что это значит, почему важно, что сделать.
function sa_simple_map() {
    return array(
      'speed'=>array('Когда покупатель или робот открывает страницу, сервер «думает», прежде чем сайт начнёт показываться. Хорошо - до 0,8 секунды.','Медленные сайты поисковики показывают ниже, а люди уходят, не дождавшись загрузки.','Включить кэширование на сервере, сжать тяжёлые картинки и скрипты, при необходимости сменить тариф хостинга. Цель - уложиться в 1 секунду.'),
      'slash'=>array('Одна и та же страница открывается и с косой чертой в конце адреса, и без неё.','Поисковик считает это двумя разными страницами с одинаковым содержимым и может понизить обе.','Настроить автоматическое перенаправление на один вариант адреса (разовая настройка на сервере).'),
      'indexphp'=>array('Главная доступна и по короткому адресу, и по адресу с /index.php.','Это дубль главной страницы для поисковика.','Поставить перенаправление с /index.php на короткий адрес.'),
      'www'=>array('Сайт открывается и с www, и без www.','Поисковик видит два одинаковых сайта и делит между ними «вес».','Склеить зеркала перенаправлением на основной вариант.'),
      'robots'=>array('robots.txt - это инструкция для поисковых роботов, что можно показывать.','Если файла нет или он закрывает сайт, страницы могут не попасть в поиск.','Создать корректный robots.txt и указать в нём карту сайта.'),
      'sitemap'=>array('sitemap.xml - это список всех страниц сайта для поисковика.','Без карты новые страницы индексируются медленнее.','Создать карту сайта и настроить её автообновление.'),
      'favicon'=>array('Favicon - маленькая иконка сайта во вкладке и в выдаче.','Без неё сайт выглядит менее узнаваемым и менее надёжным.','Добавить иконку (SVG или 120x120 пикселей).'),
      'https'=>array('HTTPS - защищённое соединение (замочек в адресной строке).','Без него браузеры пугают посетителей, а поисковики понижают сайт.','Установить SSL-сертификат и перенаправить сайт на https.'),
      'no_title'=>array('Title - это заголовок страницы, синяя ссылка в поиске.','Без него страница выглядит в выдаче непривлекательно и хуже ранжируется.','Задать каждой странице уникальный Title с названием товара, брендом и городом.'),
      'no_desc'=>array('Description - короткий текст-визитка под ссылкой в поиске.','Если его нет, поисковик придумывает текст сам, и ссылка выглядит хуже.','Добавить описание 150-200 знаков с ценой или выгодой.'),
      'no_h1'=>array('H1 - главный заголовок на самой странице.','Без него поисковику сложнее понять, о чём страница.','Добавить один заголовок H1 с темой страницы.'),
      'multi_h1'=>array('H1 - главный заголовок страницы, по нему поисковик понимает её тему. Он должен быть один. Сейчас их несколько (часто логотип, название товара и акции - всё как H1).','Поисковик «путается», о чём именно страница, и хуже её ранжирует.','Оставить один главный заголовок, остальное оформить как подзаголовки. Разовая правка в шаблоне сайта - исправит сразу все страницы.'),
      'dup_title'=>array('На разных страницах стоит один и тот же Title.','Поисковик считает такие страницы одинаковыми и может понижать их.','Сделать заголовки уникальными - по названию раздела/товара.'),
      'dup_desc'=>array('На разных страницах одинаковое описание Description.','Снижает уникальность сниппетов в выдаче.','Сделать описания уникальными.'),
      'dup_h1'=>array('На разных страницах повторяется один и тот же заголовок H1.','Поисковику сложнее отличать страницы друг от друга.','Сделать H1 уникальными по смыслу страницы.'),
      'title_eq_h1'=>array('Title и H1 на страницах совпадают слово в слово.','Упускается возможность охватить больше запросов.','Title сделать более развёрнутым (бренд, город, коммерческие слова), H1 оставить проще.'),
      'thin'=>array('На страницах слишком мало текста (меньше 150 слов).','Поисковик считает их малоценными, и они рискуют выпасть из индекса.','Добавить полезный текст (описание, характеристики, FAQ) или закрыть такие страницы от индексации.'),
      'title_len'=>array('Title неудачной длины: слишком короткий выглядит недоработанным, слишком длинный обрезается в выдаче.','Снижает кликабельность в поиске.','Привести Title к 50-65 знакам с названием товара, брендом и городом.'),
      'broken'=>array('На сайте есть ссылки, ведущие на несуществующие страницы.','Посетитель упирается в ошибку, а поисковик тратит на них бюджет обхода.','Заменить битые ссылки на рабочие адреса или убрать их.'),
      'page404'=>array('Несуществующие адреса должны отдавать специальную страницу «не найдено» с кодом 404.','Иначе в индекс попадают пустые страницы.','Настроить корректный ответ 404 и удобную страницу ошибки.'),
    );
}

// Добавляем в проверки слой «простыми словами» и данные для инфографики.
function sa_enrich(&$items) {
    $map = sa_simple_map();
    foreach ($items as &$it) {
        $id = $it['id'];
        if (isset($map[$id])) {
            $it['simple'] = array('means'=>$map[$id][0], 'why'=>$map[$id][1], 'do'=>$map[$id][2]);
        }
        // viz — подсказка для инфографики
        if ($id === 'speed' && isset($it['metric'])) {
            $it['viz'] = array('type'=>'gauge', 'val'=>(int)$it['metric'], 'target'=>800);
        } elseif ($id === 'broken' && isset($it['num'])) {
            $it['viz'] = array('type'=>'count', 'num'=>(int)$it['num']);
        } elseif (isset($it['num']) && isset($it['den']) && $it['den'] > 0) {
            $it['viz'] = array('type'=>'ratio', 'num'=>(int)$it['num'], 'den'=>(int)$it['den']);
        }
    }
    unset($it);
}

// ─── ОБХОД + АНАЛИЗ ────────────────────────────────────────────────────────────

function site_audit_run($start_url, $cfg, $max_pages = 30) {
    $t0 = microtime(true);
    $start_url = normalize_url($start_url);
    $host = parse_url($start_url, PHP_URL_HOST);
    if (!$host) return array('ok' => false, 'error' => 'Некорректный URL сайта');
    $host_no_www = preg_replace('/^www\./', '', strtolower($host));
    $scheme = parse_url($start_url, PHP_URL_SCHEME) ?: 'https';
    $base_root = $scheme . '://' . $host;

    $max_pages = max(3, min(50, (int)$max_pages));
    $time_budget = 110; // секунд на обход, остаток — на сайт-проверки и DeepSeek

    // Проверяем, что главная вообще открывается
    $home = fetch_page($start_url, ua_chrome(), 20000);
    if ($home['status'] === 403 || $home['status'] === 429) {
        $home = fetch_page($start_url, ua_yandex(), 20000);
    }
    if ($home['status'] <= 0 || $home['status'] >= 400 || !$home['body']) {
        return array('ok' => false, 'domain' => $host_no_www, 'startUrl' => $start_url,
            'error' => 'Главная страница недоступна (код ' . $home['status'] . '). ' . ($home['error'] ?: 'Проверьте, открывается ли сайт.'));
    }

    // ── BFS-обход ──
    $queue = array($start_url);
    $enqueued = array(sa_canon($start_url) => true);
    $pages = array();         // результаты по страницам
    $seen_links = array();    // все встреченные внутренние ссылки (для битых и GET-дублей)
    $referrer = array();      // url -> откуда впервые встретили
    $home_html = '';

    while (!empty($queue) && count($pages) < $max_pages) {
        if (microtime(true) - $t0 > $time_budget) break;
        $url = array_shift($queue);

        if ($url === $start_url && $home['body']) {
            $r = $home; // главную уже скачали
        } else {
            $r = fetch_page($url, ua_chrome(), 9000);
        }
        $ms = 0; // время ответа конкретной страницы приблизим общим — точный замер ниже для скорости не критичен

        $status = $r['status'];
        if ($status <= 0 || $status >= 400 || !$r['body']) {
            // Страница-ссылка оказалась битой
            $pages[] = array('url' => $url, 'status' => $status, 'broken' => true,
                'title' => '', 'titleLen' => 0, 'desc' => '', 'descLen' => 0,
                'h1' => '', 'h1count' => 0, 'words' => 0, 'canonical' => '',
                'noindex' => false, 'viewport' => true, 'imgNoAlt' => 0, 'imgAll' => 0);
            continue;
        }

        $html = ensure_utf8($r['body'], $r['headers']);
        if ($url === $start_url) $home_html = $html;
        $sig = sa_page_signals($html, $url);

        $pages[] = array(
            'url' => $r['final_url'] ?: $url, 'status' => $status, 'broken' => false,
            'title' => $sig['title'], 'titleLen' => mb_strlen($sig['title']),
            'desc' => $sig['desc'], 'descLen' => mb_strlen($sig['desc']),
            'h1' => $sig['h1'], 'h1count' => $sig['h1count'],
            'words' => $sig['words'], 'canonical' => $sig['canonical'],
            'noindex' => $sig['noindex'], 'viewport' => $sig['viewport'],
            'imgNoAlt' => $sig['imgNoAlt'], 'imgAll' => $sig['imgAll'],
        );

        // Новые ссылки в очередь
        foreach (sa_extract_links($html, $url, $host_no_www) as $lnk) {
            $seen_links[$lnk] = true;
            if (!isset($referrer[$lnk])) $referrer[$lnk] = $url;
            $c = sa_canon($lnk);
            // В очередь — только «чистые» URL без GET-параметров (не плодим ловушки фильтров)
            $has_query = strpos($lnk, '?') !== false;
            if (!$has_query && !isset($enqueued[$c]) && count($enqueued) < $max_pages * 2) {
                $enqueued[$c] = true;
                $queue[] = $lnk;
            }
        }
    }

    $crawled = count($pages);
    $good_pages = array_values(array_filter($pages, function($p){ return !$p['broken']; }));

    // ── Битые внутренние ссылки: проверяем выборку необойдённых ссылок ──
    $broken_links = array();
    $crawled_set = array();
    foreach ($pages as $p) $crawled_set[sa_canon($p['url'])] = true;
    // уже обойдённые и оказавшиеся битыми
    foreach ($pages as $p) {
        if ($p['broken']) {
            $broken_links[] = array('url' => $p['url'], 'from' => isset($referrer[$p['url']]) ? $referrer[$p['url']] : '', 'status' => $p['status']);
        }
    }
    $checked = 0;
    foreach (array_keys($seen_links) as $lnk) {
        if (microtime(true) - $t0 > $time_budget + 20) break;
        if ($checked >= 25) break;
        if (isset($crawled_set[sa_canon($lnk)])) continue;
        $code = sa_head($lnk);
        $checked++;
        if ($code >= 400 || $code === 0) {
            $broken_links[] = array('url' => $lnk, 'from' => isset($referrer[$lnk]) ? $referrer[$lnk] : '', 'status' => $code);
        }
    }

    // ── Сайт-уровневые проверки (один раз) ──
    $site = sa_site_checks($base_root, $host_no_www, $home, $home_html, $good_pages, $t0);

    // ── Межстраничные проверки ──
    $cross = sa_cross_checks($good_pages, $broken_links);

    // Слой «простыми словами» + данные для инфографики
    sa_enrich($site);
    sa_enrich($cross);

    $all = array_merge($site, $cross);
    $score = calc_score($all);
    $counts = array('err' => 0, 'warn' => 0, 'ok' => 0);
    foreach ($all as $i) { if (isset($counts[$i['status']])) $counts[$i['status']]++; }

    $platform = sa_detect_platform($home_html, $home['headers']);
    $site_logo = sa_site_logo($home_html, $base_root);

    $res = array(
        'ok' => true, 'mode' => 'site', 'domain' => $host_no_www, 'startUrl' => $start_url,
        'pagesCrawled' => $crawled, 'score' => $score,
        'scanTime' => number_format(microtime(true) - $t0, 1) . ' сек',
        'platform' => $platform, 'siteLogo' => $site_logo,
        'site' => $site, 'cross' => $cross, 'pages' => $pages,
        'brokenLinks' => $broken_links, 'counts' => $counts,
    );

    // ── Сводный отчёт от DeepSeek по структуре агентского шаблона ──
    if (!empty($cfg['DEEPSEEK_API_KEY'])) {
        try {
            $raw = call_deepseek(sa_report_prompt($res), $cfg['DEEPSEEK_API_KEY'], 1600);
            // Чистим длинные тире по гайду
            $res['aiReport'] = str_replace(array("\xE2\x80\x94", "\xE2\x80\x93"), '-', (string)$raw);
        } catch (Exception $e) { /* отчёт не критичен */ }
    }

    return $res;
}

// ─── СБОРКА ПРОВЕРОК ───────────────────────────────────────────────────────────

function sa_item($id, $status, $title, $desc, $extra = array()) {
    return array_merge(array('id' => $id, 'status' => $status, 'title' => $title, 'desc' => $desc), $extra);
}

function sa_site_checks($base_root, $host_no_www, $home, $home_html, $good_pages, $t0) {
    $items = array();
    $scheme = parse_url($base_root, PHP_URL_SCHEME);

    // 1. HTTPS
    if ($scheme === 'https') {
        $items[] = sa_item('https', 'ok', 'HTTPS активен', 'Сайт работает по защищённому протоколу.');
    } else {
        $items[] = sa_item('https', 'err', 'Сайт работает по HTTP', 'HTTPS — фактор ранжирования и доверия. Нужен SSL и 301-редирект на https.',
            array('fix' => array('title' => 'Перейти на HTTPS', 'desc' => 'Установите SSL и редирект в .htaccess.',
                'code' => "RewriteEngine On\nRewriteCond %{HTTPS} off\nRewriteRule ^(.*)$ https://%{HTTP_HOST}%{REQUEST_URI} [L,R=301]")));
    }

    // 2. robots.txt
    $robots = fetch_page($base_root . '/robots.txt', ua_chrome(), 6000);
    if ($robots['status'] === 200) {
        if (preg_match('/Disallow:\s*\/\s*$/m', $robots['body'])) {
            $items[] = sa_item('robots', 'err', 'robots.txt закрывает весь сайт', 'В файле есть "Disallow: /" — сайт закрыт от индексации.',
                array('val' => mb_substr($robots['body'], 0, 180)));
        } else {
            $has_sitemap = (bool) preg_match('/Sitemap:/i', $robots['body']);
            $items[] = sa_item('robots', $has_sitemap ? 'ok' : 'warn', 'robots.txt доступен',
                $has_sitemap ? 'Файл найден, указан Sitemap.' : 'Файл найден, но в нём нет директивы Sitemap - добавьте её.',
                array('val' => $base_root . '/robots.txt'));
        }
    } else {
        $items[] = sa_item('robots', 'warn', 'robots.txt не найден (код ' . $robots['status'] . ')', 'Создайте robots.txt в корне сайта с указанием Sitemap.',
            array('fix' => array('title' => 'Создать robots.txt', 'desc' => 'Базовый файл.', 'code' => "User-agent: *\nDisallow:\n\nSitemap: https://" . $host_no_www . "/sitemap.xml")));
    }

    // 3. sitemap.xml
    $sitemap = fetch_page($base_root . '/sitemap.xml', ua_chrome(), 7000);
    if (in_array($sitemap['status'], array(200, 301, 302))) {
        preg_match_all('/<loc>/i', $sitemap['body'], $mloc);
        $urls_in_map = count($mloc[0]);
        $items[] = sa_item('sitemap', 'ok', 'sitemap.xml доступен',
            'Карта сайта найдена' . ($urls_in_map ? ' (' . $urls_in_map . ' URL в первом файле)' : '') . '. Ускоряет индексацию.',
            array('val' => $base_root . '/sitemap.xml'));
    } else {
        $items[] = sa_item('sitemap', 'warn', 'sitemap.xml не найден (код ' . $sitemap['status'] . ')', 'Создайте карту сайта и настройте её автообновление.');
    }

    // 4. Редирект www
    $www = fetch_page('https://www.' . $host_no_www . '/', ua_chrome(), 8000);
    if ($www['status'] === 200 && !$www['redirected']) {
        $items[] = sa_item('www', 'err', 'www-версия открывается без редиректа', 'https://www.' . $host_no_www . ' отдаёт 200 без 301. Поисковик видит дубль сайта.',
            array('fix' => array('title' => 'Склеить зеркала', 'desc' => '301-редирект с www на основной домен.',
                'code' => "RewriteCond %{HTTP_HOST} ^www\\.(.+)$ [NC]\nRewriteRule ^ https://%1%{REQUEST_URI} [R=301,L]")));
    } else {
        $items[] = sa_item('www', 'ok', 'Дублей по www нет', 'www-версия перенаправляет на основной домен или недоступна.');
    }

    // 5. index.php дубль
    $idx = fetch_page($base_root . '/index.php', ua_chrome(), 7000);
    if ($idx['status'] === 200 && !$idx['redirected']) {
        $items[] = sa_item('indexphp', 'warn', '/index.php открывается без редиректа', 'Главная доступна и по / и по /index.php - это дубль. Настройте 301 на /.',
            array('fix' => array('title' => 'Редирект index.php', 'desc' => '301 на корень.',
                'code' => "RewriteCond %{THE_REQUEST} /index\\.php [NC]\nRewriteRule ^(.*?)index\\.php$ /$1 [R=301,L]")));
    } else {
        $items[] = sa_item('indexphp', 'ok', 'Дубля /index.php нет', '/index.php перенаправляет на / или отдаёт 404.');
    }

    // 6. Склейка завершающего слеша (на примере первой внутренней страницы)
    $inner = null;
    foreach ($good_pages as $p) { if ($p['url'] !== $base_root && $p['url'] !== $base_root . '/') { $inner = $p['url']; break; } }
    if ($inner) {
        $alt = (substr($inner, -1) === '/') ? rtrim($inner, '/') : $inner . '/';
        $a = sa_head($inner); $b = sa_head($alt);
        if ($a === 200 && $b === 200) {
            $items[] = sa_item('slash', 'warn', 'Страница открывается со слешем и без', 'Один и тот же адрес доступен как ' . $inner . ' и ' . $alt . '. Настройте 301 на один вариант.');
        } else {
            $items[] = sa_item('slash', 'ok', 'Слеш в конце URL склеен', 'Вариант со слешем и без ведёт к одному адресу.');
        }
    }

    // 7. 404
    $nf = fetch_page($base_root . '/nitochka-404-proverka-xyz-9981', ua_chrome(), 7000);
    if ($nf['status'] === 404) {
        $items[] = sa_item('page404', 'ok', 'Страница 404 работает', 'Несуществующие адреса отдают корректный код 404.');
    } elseif ($nf['status'] === 200) {
        $items[] = sa_item('page404', 'err', 'Soft 404 - несуществующие страницы отдают 200', 'Запрос несуществующего адреса вернул 200. В индекс попадут пустые страницы.',
            array('fix' => array('title' => 'Исправить 404', 'desc' => 'Сервер должен отдавать 404.', 'code' => "ErrorDocument 404 /404.php\n// в 404.php: http_response_code(404);")));
    } else {
        $items[] = sa_item('page404', 'warn', 'Несуществующая страница отдаёт код ' . $nf['status'], 'Ожидается 404 для несуществующих адресов.');
    }

    // 8. Favicon
    $has_fav_link = (bool) preg_match('/<link[^>]+rel=["\'][^"\']*icon/i', $home_html);
    $fav = $has_fav_link ? 200 : sa_head($base_root . '/favicon.ico');
    if ($has_fav_link || $fav === 200) {
        $items[] = sa_item('favicon', 'ok', 'Favicon найден', 'Иконка сайта подключена.');
    } else {
        $items[] = sa_item('favicon', 'warn', 'Favicon не найден', 'Добавьте favicon (SVG или 120x120) - он виден в выдаче и вкладках.');
    }

    // 9. Счётчики аналитики (полезно знать, что стоит у текущего подрядчика)
    $has_metrika = (bool) preg_match('/mc\.yandex\.ru|ym\(|yandex_metrika|metrika\.js/i', $home_html);
    $has_ga = (bool) preg_match('/google-analytics\.com|gtag\(|googletagmanager\.com|ga\.js/i', $home_html);
    $tools = array();
    if ($has_metrika) $tools[] = 'Яндекс Метрика';
    if ($has_ga) $tools[] = 'Google Analytics / Tag Manager';
    if ($tools) {
        $items[] = sa_item('counters', 'ok', 'Счётчики аналитики установлены', 'На сайте найдены: ' . implode(', ', $tools) . '. Доступ к ним можно запросить у клиента для расширенного аудита.');
    } else {
        $items[] = sa_item('counters', 'warn', 'Счётчики аналитики не найдены', 'На главной не обнаружены Метрика и GA. Возможно, стоят через GTM или отсутствуют.');
    }

    // 10. Скорость ответа главной
    $home_ms = isset($home['total_ms']) ? $home['total_ms'] : null;
    // Переснимем время ответа главной отдельным замером (надёжнее)
    $tm = microtime(true); $probe = sa_head($base_root . '/'); $resp_ms = round((microtime(true) - $tm) * 1000);
    if ($resp_ms > 0) {
        if ($resp_ms < 700) $items[] = sa_item('speed', 'ok', 'Быстрый ответ сервера (' . $resp_ms . ' мс)', 'Сервер отвечает быстро.', array('metric'=>$resp_ms));
        elseif ($resp_ms < 2000) $items[] = sa_item('speed', 'warn', 'Ответ сервера ' . $resp_ms . ' мс', 'Приемлемо, но есть куда ускорять. Проверьте на PageSpeed.', array('metric'=>$resp_ms));
        else $items[] = sa_item('speed', 'err', 'Медленный ответ сервера (' . $resp_ms . ' мс)', 'Время ответа выше 2 секунд замедляет индексацию и ухудшает поведенческие. Нужна оптимизация хостинга/кэша.', array('metric'=>$resp_ms));
    }

    return $items;
}

function sa_cross_checks($pages, $broken_links) {
    $items = array();
    $n = count($pages);
    if ($n === 0) return $items;

    // Пустые Title
    $noTitle = array_values(array_filter($pages, function($p){ return $p['title'] === ''; }));
    if ($noTitle) {
        $items[] = sa_item('no_title', 'err', count($noTitle) . ' стр. без Title', 'На этих страницах нет тега <title>. У каждой страницы должен быть уникальный заголовок.',
            array('num'=>count($noTitle), 'den'=>$n, 'val' => implode("\n", array_slice(array_map(function($p){ return $p['url']; }, $noTitle), 0, 10))));
    } else {
        $items[] = sa_item('no_title', 'ok', 'Title есть у всех ' . $n . ' страниц', 'Пустых <title> не найдено.');
    }

    // Пустые Description
    $noDesc = array_values(array_filter($pages, function($p){ return $p['desc'] === ''; }));
    if ($noDesc) {
        $items[] = sa_item('no_desc', count($noDesc) > $n / 2 ? 'err' : 'warn', count($noDesc) . ' стр. без Description', 'Нет мета-описания. Поисковик соберёт сниппет сам - хуже кликабельность.',
            array('num'=>count($noDesc), 'den'=>$n, 'val' => implode("\n", array_slice(array_map(function($p){ return $p['url']; }, $noDesc), 0, 10))));
    } else {
        $items[] = sa_item('no_desc', 'ok', 'Description есть у всех страниц', 'Пустых мета-описаний не найдено.');
    }

    // H1: отсутствие и множественность
    $noH1 = array_values(array_filter($pages, function($p){ return $p['h1count'] === 0; }));
    $multiH1 = array_values(array_filter($pages, function($p){ return $p['h1count'] > 1; }));
    if ($noH1) {
        $items[] = sa_item('no_h1', 'err', count($noH1) . ' стр. без H1', 'Нет главного заголовка H1. На каждой странице должен быть ровно один H1.',
            array('num'=>count($noH1), 'den'=>$n, 'val' => implode("\n", array_slice(array_map(function($p){ return $p['url']; }, $noH1), 0, 10))));
    }
    if ($multiH1) {
        $items[] = sa_item('multi_h1', 'warn', count($multiH1) . ' стр. с несколькими H1', 'Несколько H1 на странице размывают релевантность. Оставьте один.',
            array('num'=>count($multiH1), 'den'=>$n, 'val' => implode("\n", array_slice(array_map(function($p){ return $p['url'] . ' (' . $p['h1count'] . ')'; }, $multiH1), 0, 10))));
    }
    if (!$noH1 && !$multiH1) {
        $items[] = sa_item('h1_ok', 'ok', 'H1 корректен на всех страницах', 'Ровно один H1 на каждой странице.');
    }

    // Дубли Title
    $dupT = sa_duplicates($pages, 'title');
    if ($dupT['groups']) {
        $items[] = sa_item('dup_title', 'err', $dupT['pages'] . ' стр. с дублирующимися Title', 'Одинаковые заголовки на разных страницах. Каждый Title должен быть уникальным.',
            array('num'=>$dupT['pages'], 'den'=>$n, 'val' => $dupT['sample']));
    } else {
        $items[] = sa_item('dup_title', 'ok', 'Дублей Title нет', 'Заголовки уникальны.');
    }

    // Дубли Description
    $dupD = sa_duplicates($pages, 'desc');
    if ($dupD['groups']) {
        $items[] = sa_item('dup_desc', 'warn', $dupD['pages'] . ' стр. с дублирующимися Description', 'Одинаковые мета-описания. Сделайте их уникальными.',
            array('val' => $dupD['sample']));
    }

    // Дубли H1
    $dupH = sa_duplicates($pages, 'h1');
    if ($dupH['groups']) {
        $items[] = sa_item('dup_h1', 'warn', $dupH['pages'] . ' стр. с дублирующимися H1', 'Повторяющиеся H1 на разных страницах.',
            array('val' => $dupH['sample']));
    }

    // Title == H1
    $sameTH = array_values(array_filter($pages, function($p){ return $p['title'] !== '' && $p['h1'] !== '' && mb_strtolower(trim($p['title'])) === mb_strtolower(trim($p['h1'])); }));
    if (count($sameTH) > $n / 2 && count($sameTH) > 1) {
        $items[] = sa_item('title_eq_h1', 'warn', 'На ' . count($sameTH) . ' стр. Title совпадает с H1', 'Title стоит делать более развёрнутым: коммерческие приставки, топоним, тогда как H1 - проще.');
    }

    // Короткий контент (МПК)
    $thin = array_values(array_filter($pages, function($p){ return $p['words'] < 150 && !$p['broken']; }));
    if ($thin) {
        $items[] = sa_item('thin', count($thin) > $n / 2 ? 'err' : 'warn', count($thin) . ' стр. с тонким контентом (<150 слов)', 'Малоценные страницы (МПК) рискуют выпасть из индекса. Добавьте полезный текст или закройте от индексации.',
            array('num'=>count($thin), 'den'=>$n, 'val' => implode("\n", array_slice(array_map(function($p){ return $p['url'] . ' (' . $p['words'] . ' сл.)'; }, $thin), 0, 10))));
    }

    // Длина Title (слишком короткие / длинные)
    $badTitleLen = array_values(array_filter($pages, function($p){ return $p['title'] !== '' && ($p['titleLen'] < 20 || $p['titleLen'] > 70); }));
    if (count($badTitleLen) > 0) {
        $items[] = sa_item('title_len', 'warn', count($badTitleLen) . ' стр. с неоптимальной длиной Title', 'Оптимум 30-65 символов. Слишком короткие недоработаны, длинные обрезаются в выдаче.',
            array('num'=>count($badTitleLen), 'den'=>$n, 'val' => implode("\n", array_slice(array_map(function($p){ return $p['url'] . ' (' . $p['titleLen'] . ')'; }, $badTitleLen), 0, 8))));
    }

    // Битые ссылки
    if ($broken_links) {
        $items[] = sa_item('broken', count($broken_links) > 3 ? 'err' : 'warn', count($broken_links) . ' битых внутренних ссылок', 'Ссылки ведут на несуществующие или недоступные страницы. Замените на рабочие адреса.',
            array('num'=>count($broken_links), 'val' => implode("\n", array_slice(array_map(function($b){ return $b['url'] . ' (код ' . $b['status'] . ')'; }, $broken_links), 0, 12))));
    } else {
        $items[] = sa_item('broken', 'ok', 'Битых внутренних ссылок не найдено', 'Проверенные ссылки отвечают корректно.');
    }

    return $items;
}

// Поиск дублей по полю среди страниц. Возвращает число групп, число страниц в дублях и примеры.
function sa_duplicates($pages, $field) {
    $map = array();
    foreach ($pages as $p) {
        $v = trim($p[$field]);
        if ($v === '') continue;
        $k = mb_strtolower($v);
        if (!isset($map[$k])) $map[$k] = array('val' => $v, 'urls' => array());
        $map[$k]['urls'][] = $p['url'];
    }
    $groups = 0; $pagesCnt = 0; $sampleLines = array();
    foreach ($map as $g) {
        if (count($g['urls']) > 1) {
            $groups++; $pagesCnt += count($g['urls']);
            if (count($sampleLines) < 6) {
                $sampleLines[] = '«' . mb_substr($g['val'], 0, 60) . '» - ' . count($g['urls']) . ' стр.';
            }
        }
    }
    return array('groups' => $groups, 'pages' => $pagesCnt, 'sample' => implode("\n", $sampleLines));
}

// ─── ПРОМПТ ДЛЯ DEEPSEEK ───────────────────────────────────────────────────────

function sa_report_prompt($res) {
    $errs = array(); $warns = array();
    foreach (array_merge($res['site'], $res['cross']) as $i) {
        if ($i['status'] === 'err') $errs[] = $i['title'];
        elseif ($i['status'] === 'warn') $warns[] = $i['title'];
    }
    // Примеры заголовков страниц
    $titles = array();
    foreach (array_slice($res['pages'], 0, 12) as $p) {
        if (!$p['broken']) $titles[] = $p['url'] . ' - «' . ($p['title'] ?: 'без Title') . '»';
    }

    $plat = (!empty($res['platform']['name'])) ? (' Сайт сделан на ' . $res['platform']['name'] . ' - давай советы с учётом этой платформы.') : '';
    return "Ты - старший SEO-специалист и аудитор сайтов с опытом продвижения в Яндекс и Google.\n\n"
        . "Я провёл автоматический технический обход сайта " . $res['domain'] . " (без доступа к Метрике и Вебмастеру, только публичные данные)." . $plat . "\n"
        . "Обойдено страниц: " . $res['pagesCrawled'] . ". Общий технический балл: " . $res['score'] . "/100.\n\n"
        . "НАЙДЕННЫЕ ОШИБКИ:\n" . ($errs ? '- ' . implode("\n- ", $errs) : 'критичных не найдено') . "\n\n"
        . "ПРЕДУПРЕЖДЕНИЯ:\n" . ($warns ? '- ' . implode("\n- ", $warns) : 'нет') . "\n\n"
        . "ПРИМЕРЫ СТРАНИЦ И ЗАГОЛОВКОВ:\n" . implode("\n", $titles) . "\n\n"
        . "Составь аудит сайта для клиента по разделам (каждый раздел - заголовок заглавными, затем 2-5 пунктов списком):\n"
        . "1. ТЕХНИЧЕСКОЕ СОСТОЯНИЕ\n2. МЕТА-ТЕГИ И ЗАГОЛОВКИ\n3. КОНТЕНТ И СТРУКТУРА\n4. ЮЗАБИЛИТИ И КОНВЕРСИЯ (по тому, что видно без аналитики)\n5. ПЛАН РАБОТ НА ПЕРВЫЙ МЕСЯЦ (приоритетные задачи по порядку)\n\n"
        . "Пиши по-деловому, конкретно, по-русски, без воды. Опирайся на реальные найденные проблемы выше. "
        . "Используй обычный дефис, НЕ длинное тире. Без markdown-символов (*, #, `). Простой текст с заголовками и списками через дефис.";
}
