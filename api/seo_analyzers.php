<?php
/**
 * Анализаторы SEO-аудита — порт функций analyze* из worker.js.
 * Подключается из seo_engine.php. Каждая функция возвращает секцию отчёта:
 * array('id','icon','title','status','items').
 */

// Хелпер: статус секции по её пунктам
function _section_status($items) {
    foreach ($items as $i) if ($i['status'] === 'err') return 'err';
    foreach ($items as $i) if ($i['status'] === 'warn') return 'warn';
    return 'ok';
}

// ─── МЕТА-ТЕГИ ───────────────────────────────────────────────────────────────

function analyze_meta($html, $page_url, $ctx) {
    $items = array();
    $title = $ctx['title'];
    $desc  = $ctx['desc'];
    $host  = str_replace('www.', '', parse_url($page_url, PHP_URL_HOST));

    if (!$title) {
        $items[] = array('id'=>'title','status'=>'err','title'=>'Title отсутствует',
            'desc'=>'Тег <title> не найден. Критическая ошибка: поисковик генерирует заголовок сам.',
            'impact'=>'Снижение CTR на 30–50%, низкие позиции по всем запросам',
            'fix'=>array('title'=>'Добавить Title','desc'=>'50–60 символов, главный запрос в начале.',
                'code'=>'<title>Ключевое слово — описание | Бренд</title>'));
    } elseif (mb_strlen($title) > 70) {
        $items[] = array('id'=>'title','status'=>'warn','title'=>'Title длинный — ' . mb_strlen($title) . ' симв. (норма 50–60)',
            'desc'=>'Яндекс обрезает title после ~70 символов. Коммерческий аргумент в конце не виден.',
            'val'=>mb_substr($title,0,90) . (mb_strlen($title)>90?'…':''),
            'impact'=>'Потеря коммерческих аргументов в сниппете, снижение CTR',
            'fix'=>array('title'=>'Сократить Title','desc'=>'Оставьте 55–60 символов с ключевым словом в начале.',
                'code'=>'<title>' . trim(mb_substr($title,0,55)) . ' | ' . $host . '</title>'));
    } elseif (mb_strlen($title) < 30) {
        $items[] = array('id'=>'title','status'=>'warn','title'=>'Title короткий — ' . mb_strlen($title) . ' симв.',
            'desc'=>'Слишком короткий title не использует весь объём для ключевых слов.','val'=>$title,
            'impact'=>'Недоиспользование семантического потенциала заголовка',
            'fix'=>array('title'=>'Расширить Title','desc'=>'Добавьте ключевые слова до 55–60 символов.',
                'code'=>'<title>' . $title . ' — купить с доставкой | ' . $host . '</title>'));
    } else {
        $items[] = array('id'=>'title','status'=>'ok','title'=>'Title оптимален — ' . mb_strlen($title) . ' симв.','desc'=>'Длина в норме.','val'=>$title);
    }

    if (!$desc) {
        $items[] = array('id'=>'desc','status'=>'err','title'=>'Meta description отсутствует',
            'desc'=>'Поисковик генерирует сниппет автоматически — обычно нерелевантный фрагмент.',
            'impact'=>'CTR ниже на 20–35%',
            'fix'=>array('title'=>'Добавить Description','desc'=>'130–155 символов: запрос + УТП + CTA.',
                'code'=>'<meta name="description" content="Описание страницы 130–155 символов с ключевым словом и призывом к действию.">'));
    } elseif (mb_strlen($desc) > 165) {
        $items[] = array('id'=>'desc','status'=>'warn','title'=>'Description длинный — ' . mb_strlen($desc) . ' симв.',
            'desc'=>'Поисковики обрезают после ~155 символов. CTA или важная информация не отображается.',
            'val'=>mb_substr($desc,0,100) . '…','impact'=>'Конец description обрезается',
            'fix'=>array('title'=>'Сократить Description','desc'=>'Уберите лишнее, оставьте запрос + УТП + CTA.',
                'code'=>'<meta name="description" content="' . trim(mb_substr($desc,0,150)) . '">'));
    } elseif (mb_strlen($desc) < 70) {
        $items[] = array('id'=>'desc','status'=>'warn','title'=>'Description короткий — ' . mb_strlen($desc) . ' симв.',
            'desc'=>'Слишком мало текста — поисковик может заменить его фрагментом из страницы.','val'=>$desc,
            'fix'=>array('title'=>'Расширить Description','desc'=>'Добавьте ключевые слова до 130–155 символов.',
                'code'=>'<meta name="description" content="' . $desc . ' Подробнее на нашем сайте.">'));
    } else {
        $items[] = array('id'=>'desc','status'=>'ok','title'=>'Description оптимален — ' . mb_strlen($desc) . ' симв.','desc'=>'Длина в норме.','val'=>mb_substr($desc,0,80) . (mb_strlen($desc)>80?'…':''));
    }

    $og_title = get_meta_property($html, 'og:title');
    $og_desc  = get_meta_property($html, 'og:description');
    $og_image = get_meta_property($html, 'og:image');
    $og_url   = get_meta_property($html, 'og:url');

    if ($og_title && $title && preg_match('/контакт|главн|home|contact/i', $og_title)) {
        $items[] = array('id'=>'og','status'=>'err','title'=>'og:title содержит нерелевантное значение: «' . mb_substr($og_title,0,40) . '»',
            'desc'=>'og:title захардкожен в шаблоне CMS. При репосте в соцсетях показывается неверный заголовок.',
            'val'=>'og:title = "' . $og_title . '"','impact'=>'Все репосты страницы в соцсетях показывают неверный заголовок',
            'fix'=>array('title'=>'Исправить og:title','desc'=>'Замените на актуальный заголовок страницы.',
                'code'=>'<meta property="og:title" content="' . $title . '">'));
    } else {
        $missing = array();
        if (!$og_title) $missing[] = 'og:title';
        if (!$og_desc)  $missing[] = 'og:description';
        if (!$og_image) $missing[] = 'og:image';
        if (!$og_url)   $missing[] = 'og:url';
        if (count($missing) >= 3) {
            $items[] = array('id'=>'og','status'=>'warn','title'=>'Open Graph теги отсутствуют',
                'desc'=>'Без OG-тегов ссылки в ВКонтакте и Telegram отображаются без картинки и описания.',
                'impact'=>'Низкая кликабельность ссылок в соцсетях',
                'fix'=>array('title'=>'Добавить Open Graph','desc'=>'Минимальный набор OG-тегов.',
                    'code'=>'<meta property="og:title" content="' . ($title ?: 'Заголовок') . "\">\n"
                        . '<meta property="og:description" content="' . ($desc ?: 'Описание') . "\">\n"
                        . '<meta property="og:image" content="https://' . parse_url($page_url, PHP_URL_HOST) . "/og-image.jpg\">\n"
                        . '<meta property="og:url" content="' . $page_url . "\">\n"
                        . '<meta property="og:type" content="website">'));
        } elseif (count($missing) > 0) {
            $code_lines = array();
            foreach ($missing as $p) $code_lines[] = '<meta property="' . $p . '" content="...">';
            $items[] = array('id'=>'og','status'=>'warn','title'=>'Open Graph неполный — нет: ' . implode(', ', $missing),
                'desc'=>'Частичный набор OG-тегов. Соцсети могут отображать карточку некорректно.',
                'fix'=>array('title'=>'Дополнить Open Graph','desc'=>'Добавьте недостающие теги.','code'=>implode("\n", $code_lines)));
        } else {
            $items[] = array('id'=>'og','status'=>'ok','title'=>'Open Graph теги заполнены','desc'=>'Все ключевые OG-теги найдены.');
        }
    }

    $canonical = preg_match('/<link[^>]+rel=["\']canonical["\'][^>]+href=["\']([^"\']*)["\']/i', $html, $m) ? trim($m[1]) : '';
    if (!$canonical) {
        $items[] = array('id'=>'canon','status'=>'err','title'=>'Canonical тег отсутствует',
            'desc'=>'Без canonical возможны проблемы с дублями при наличии GET-параметров.','impact'=>'Риск дублирования страниц',
            'fix'=>array('title'=>'Добавить Canonical','desc'=>'Укажите основной URL страницы.','code'=>'<link rel="canonical" href="' . $page_url . '">'));
    } else {
        $items[] = array('id'=>'canon','status'=>'ok','title'=>'Canonical указан корректно','desc'=>'Защита от дублей активна.','val'=>mb_substr($canonical,0,70));
    }

    $robots_val = preg_match('/<meta[^>]+name=["\']robots["\'][^>]+content=["\']([^"\']*)["\']/i', $html, $m) ? mb_strtolower($m[1]) : '';
    if (strpos($robots_val, 'noindex') !== false) {
        $items[] = array('id'=>'robots','status'=>'err','title'=>'Страница закрыта от индексации (noindex)',
            'desc'=>'Мета-тег robots содержит noindex — страница не попадёт в поиск.',
            'impact'=>'Страница полностью выпадает из поисковой выдачи','val'=>$robots_val,
            'fix'=>array('title'=>'Открыть страницу','desc'=>'Удалите noindex.','code'=>'<meta name="robots" content="index, follow">'));
    } else {
        $items[] = array('id'=>'robots','status'=>'ok','title'=>'Страница открыта для индексации','desc'=>$robots_val ?: 'robots не задан — страница индексируется.');
    }

    return array('id'=>'meta','icon'=>'🏷','title'=>'Мета-теги','status'=>_section_status($items),'items'=>$items);
}

// ─── ЗАГОЛОВКИ ───────────────────────────────────────────────────────────────

function analyze_headings($html) {
    $items = array();
    $stripped = preg_replace('/<script[\s\S]*?<\/script>/i', '', $html);
    $stripped = preg_replace('/<style[\s\S]*?<\/style>/i', '', $stripped);

    $h1s = array();
    if (preg_match_all('/<h1[^>]*>([\s\S]*?)<\/h1>/i', $stripped, $mm)) {
        foreach ($mm[1] as $h) $h1s[] = decode_entities(trim(preg_replace('/<[^>]+>/', '', $h)));
    }
    $h2s = array();
    if (preg_match_all('/<h2[^>]*>([\s\S]*?)<\/h2>/i', $stripped, $mm)) {
        foreach ($mm[1] as $h) $h2s[] = decode_entities(trim(preg_replace('/<[^>]+>/', '', $h)));
    }
    $h3c = preg_match_all('/<h3[^>]*>/i', $stripped);

    if (count($h1s) === 0) {
        $items[] = array('id'=>'h1','status'=>'err','title'=>'H1 отсутствует',
            'desc'=>'Страница без H1 — поисковик не получает главного текстового сигнала о теме.',
            'impact'=>'Снижение позиций по коммерческим запросам на 3–10 позиций',
            'fix'=>array('title'=>'Добавить H1','desc'=>'Один H1 с главным ключевым словом, 40–70 символов.','code'=>'<h1>Главный ключевой запрос страницы</h1>'));
    } elseif (count($h1s) > 1) {
        $list = array();
        foreach ($h1s as $i => $h) $list[] = ($i+1) . '. ' . $h;
        $list_text = implode("\n", $list);
        $main_h1 = $h1s[0];
        $others = array_slice($h1s, 1);
        $others_code = array();
        foreach (array_slice($others, 0, 5) as $h) $others_code[] = '<h2>' . $h . '</h2>';
        $items[] = array('id'=>'h1','status'=>'err','title'=>'Несколько H1 на странице — ' . count($h1s) . ' штук',
            'desc'=>"Все H1 найденные на странице:\n" . $list_text . "\n\nПервый H1 — главный заголовок страницы. Остальные, как правило, заголовки карточек в блоках \"Похожие товары\" или \"Популярные проекты\" — их нужно заменить на H2 или H3.",
            'val'=>$list_text,'impact'=>'Снижение релевантности для главного запроса',
            'fix'=>array('title'=>'Оставить один H1, остальные → H2',
                'desc'=>'Оставьте первый H1 как главный заголовок страницы. Все остальные H1 замените на H2 или H3.',
                'code'=>"<!-- Оставить только главный: -->\n<h1>" . $main_h1 . "</h1>\n\n<!-- Остальные " . count($others) . " H1 заменить на H2: -->\n" . implode("\n", $others_code) . (count($others) > 5 ? "\n<!-- ... и ещё " . (count($others)-5) . " -->" : '')));
    } else {
        $h1 = $h1s[0];
        if (mb_strlen($h1) < 10) {
            $items[] = array('id'=>'h1','status'=>'warn','title'=>'H1 слишком короткий — ' . mb_strlen($h1) . ' симв.',
                'desc'=>'Рекомендуется 30–70 символов.','val'=>$h1,
                'fix'=>array('title'=>'Расширить H1','desc'=>'Добавьте ключевое слово.','code'=>'<h1>' . $h1 . ' — расширенное описание с ключевым словом</h1>'));
        } else {
            $items[] = array('id'=>'h1','status'=>'ok','title'=>'H1 найден — ' . mb_strlen($h1) . ' симв.','desc'=>'Один H1, длина оптимальна.','val'=>mb_substr($h1,0,80) . (mb_strlen($h1)>80?'…':''));
        }
    }

    if (count($h2s) === 0 && $h3c > 0) {
        $items[] = array('id'=>'h2','status'=>'warn','title'=>'H3 есть, H2 отсутствуют — нарушена иерархия',
            'desc'=>'Пропуск уровней иерархии H1→H3 нарушает логику документа.',
            'impact'=>'Ухудшение машинного понимания структуры страницы',
            'fix'=>array('title'=>'Восстановить иерархию','desc'=>'Оберните разделы в H2, подразделы в H3.',
                'code'=>"<h2>Раздел 1</h2>\n  <h3>Подраздел 1.1</h3>\n<h2>Раздел 2</h2>"));
    } elseif (count($h2s) > 0) {
        $items[] = array('id'=>'h2','status'=>'ok','title'=>'H2 заголовков: ' . count($h2s),'desc'=>'Хорошая структура контента.','val'=>mb_substr(implode(' | ', array_slice($h2s,0,3)),0,100));
    } else {
        $items[] = array('id'=>'h2','status'=>'info','title'=>'H2 заголовки отсутствуют','desc'=>'Для длинных страниц рекомендуется структурировать контент через H2.');
    }

    return array('id'=>'headings','icon'=>'📝','title'=>'Структура заголовков','status'=>_section_status($items),'items'=>$items);
}

// ─── SCHEMA.ORG ──────────────────────────────────────────────────────────────

function analyze_schema($html, $ctx) {
    $items = array();
    $blocks = array();
    if (preg_match_all('/<script[^>]+type=["\']application\/ld\+json["\'][^>]*>([\s\S]*?)<\/script>/i', $html, $mm)) {
        $blocks = $mm[1];
    }

    if (count($blocks) === 0) {
        $items[] = array('id'=>'schema_missing','status'=>'err','title'=>'Микроразметка Schema.org отсутствует',
            'desc'=>'Без JSON-LD разметки поисковики не покажут расширенный сниппет: цену, рейтинг, хлебные крошки.',
            'impact'=>'Сниппет без расширений — ниже кликабельность',
            'fix'=>array('title'=>'Добавить базовую разметку','desc'=>'Шаблон для этой страницы:','code'=>get_rich_schema_template($ctx)));
        return array('id'=>'schema','icon'=>'🧩','title'=>'Микроразметка Schema.org','status'=>'err','items'=>$items);
    }

    $parsed = array();
    $parse_err = false;
    foreach ($blocks as $b) {
        $o = json_decode(trim($b), true);
        if ($o === null && json_last_error() !== JSON_ERROR_NONE) { $parse_err = true; continue; }
        if (isset($o[0])) $parsed = array_merge($parsed, $o);
        else $parsed[] = $o;
    }

    if ($parse_err) {
        $items[] = array('id'=>'schema_err','status'=>'err','title'=>'Ошибка синтаксиса в JSON-LD блоке',
            'desc'=>'Невалидный JSON в application/ld+json — поисковик не прочитает разметку.',
            'impact'=>'Вся микроразметка игнорируется поисковиком',
            'fix'=>array('title'=>'Валидировать JSON-LD','desc'=>'Проверьте через validator.schema.org','code'=>'// https://validator.schema.org/'));
    }

    $types = array();
    foreach ($parsed as $p) {
        if (!is_array($p)) continue;
        // Поддержка @graph: типы лежат внутри узлов графа
        $nodes = (isset($p['@graph']) && is_array($p['@graph'])) ? $p['@graph'] : array($p);
        foreach ($nodes as $node) {
            if (!is_array($node) || !isset($node['@type'])) continue;
            $t = $node['@type'];
            if (is_array($t)) $types = array_merge($types, $t);
            else $types[] = $t;
        }
    }

    $items[] = array('id'=>'schema_found','status'=>'ok','title'=>'Найдено ' . count($parsed) . ' Schema.org блоков','desc'=>'Типы: ' . (implode(', ', $types) ?: 'не определены'));

    if (in_array('BreadcrumbList', $types)) {
        $items[] = array('id'=>'breadcrumb','status'=>'ok','title'=>'BreadcrumbList найден','desc'=>'Хлебные крошки могут отображаться в выдаче.');
    } else {
        // Строим BreadcrumbList из реальных крошек или из сегментов URL
        if (!empty($ctx['breadcrumbItems']) && count($ctx['breadcrumbItems']) >= 2) {
            $li = array();
            foreach ($ctx['breadcrumbItems'] as $i => $bc) {
                $li[] = '    {"@type":"ListItem","position":' . ($i+1) . ',"name":"' . $bc['name'] . '","item":"' . $bc['item'] . '"}';
            }
        } else {
            $segs = $ctx['segments'];
            $bc_items = array(array('name'=>'Главная','item'=>'https://' . $ctx['domain'] . '/'));
            $built = 'https://' . $ctx['domain'];
            foreach ($segs as $i => $seg) {
                $built .= '/' . $seg;
                if ($i < count($segs) - 1) $bc_items[] = array('name'=>str_replace('-', ' ', $seg), 'item'=>$built . '/');
            }
            $last = $ctx['h1'] ?: (count($segs) ? $segs[count($segs)-1] : $ctx['title']);
            $bc_items[] = array('name'=>$last, 'item'=>$ctx['canonical'] ?: $built . '/');
            $li = array();
            foreach ($bc_items as $i => $bc) {
                $li[] = '    {"@type":"ListItem","position":' . ($i+1) . ',"name":"' . $bc['name'] . '","item":"' . $bc['item'] . '"}';
            }
        }
        $bc_code = "<script type=\"application/ld+json\">\n{\n  \"@context\":\"https://schema.org\",\n  \"@type\":\"BreadcrumbList\",\n  \"itemListElement\":[\n" . implode(",\n", $li) . "\n  ]\n}\n<\/script>";
        $items[] = array('id'=>'breadcrumb','status'=>'warn','title'=>'BreadcrumbList отсутствует',
            'desc'=>'Поисковик показывает URL вместо понятного пути навигации в сниппете.',
            'impact'=>'Сниппет без навигационного пути — ниже CTR',
            'fix'=>array('title'=>'Добавить BreadcrumbList','desc'=>'Готовая разметка хлебных крошек для этой страницы:','code'=>$bc_code));
    }

    $product_obj = null;
    foreach ($parsed as $p) { if (is_array($p) && isset($p['@type']) && $p['@type'] === 'Product') { $product_obj = $p; break; } }
    if ($product_obj) {
        if (empty($product_obj['offers'])) {
            $items[] = array('id'=>'product_offers','status'=>'warn','title'=>'Product Schema без блока offers (цены)',
                'desc'=>'Цена не указана — Google не покажет сниппет с ценой.','impact'=>'Конкуренты с offers выглядят убедительнее в выдаче',
                'fix'=>array('title'=>'Добавить offers','desc'=>'Укажите цену, валюту и наличие.',
                    'code'=>"\"offers\": {\n  \"@type\": \"Offer\",\n  \"price\": \"" . ($ctx['priceNum'] ?: '0') . "\",\n  \"priceCurrency\": \"RUB\",\n  \"availability\": \"https://schema.org/InStock\"\n}"));
        } else {
            $items[] = array('id'=>'product_offers','status'=>'ok','title'=>'Product Schema с offers','desc'=>'Цена и наличие размечены — расширенный сниппет возможен.');
        }
    }

    if (!in_array('FAQPage', $types)) {
        $items[] = array('id'=>'faq','status'=>'info','title'=>'FAQ Schema отсутствует',
            'desc'=>'С мая 2026 Google убрал FAQ rich results из выдачи. FAQPage Schema больше не даёт расширенный сниппет, но остаётся полезным сигналом для AI-поисковиков (ChatGPT, Perplexity, Google AI Mode).',
            'fix'=>array('title'=>'Добавить FAQPage (как AI-сигнал)','desc'=>'Добавьте 3–5 вопросов-ответов о товаре/услуге.',
                'code'=>"<script type=\"application/ld+json\">\n{\n  \"@context\":\"https://schema.org\",\n  \"@type\":\"FAQPage\",\n  \"mainEntity\":[{\n    \"@type\":\"Question\",\n    \"name\":\"Вопрос?\",\n    \"acceptedAnswer\":{\"@type\":\"Answer\",\"text\":\"Ответ.\"}\n  }]\n}\n<\/script>"));
    }

    return array('id'=>'schema','icon'=>'🧩','title'=>'Микроразметка Schema.org','status'=>_section_status($items),'items'=>$items);
}

// ─── ТЕХНИЧЕСКИЕ ─────────────────────────────────────────────────────────────

function analyze_tech($html, $headers, $status_code, $page_url) {
    $items = array();

    if ($status_code >= 400) {
        $items[] = array('id'=>'status','status'=>'err','title'=>'HTTP ' . $status_code . ' — страница недоступна',
            'desc'=>'Сервер вернул ' . $status_code . '. Страница не будет проиндексирована.','impact'=>'Полное выпадение из индекса');
    }

    if (!preg_match('/<meta[^>]+name=["\']viewport["\']/i', $html)) {
        $items[] = array('id'=>'viewport','status'=>'err','title'=>'Viewport мета-тег отсутствует',
            'desc'=>'Без viewport страница не адаптирована для мобильных. Google использует mobile-first индексацию.',
            'impact'=>'Низкие позиции в мобильной выдаче',
            'fix'=>array('title'=>'Добавить Viewport','desc'=>'Стандартный тег для адаптивной вёрстки.','code'=>'<meta name="viewport" content="width=device-width, initial-scale=1.0">'));
    } else {
        $items[] = array('id'=>'viewport','status'=>'ok','title'=>'Viewport настроен корректно','desc'=>'Страница адаптирована для мобильных.');
    }

    if (strpos($page_url, 'https://') !== 0) {
        $items[] = array('id'=>'https','status'=>'err','title'=>'Страница загружается по HTTP',
            'desc'=>'HTTPS — прямой фактор ранжирования Google. Браузеры показывают предупреждение.','impact'=>'Потеря позиций, высокий bounce rate',
            'fix'=>array('title'=>'Перейти на HTTPS','desc'=>'Установите SSL и настройте 301-редирект.',
                'code'=>"# .htaccess\nRewriteEngine On\nRewriteCond %{HTTPS} off\nRewriteRule ^(.*)$ https://%{HTTP_HOST}%{REQUEST_URI} [L,R=301]"));
    } else {
        $items[] = array('id'=>'https','status'=>'ok','title'=>'HTTPS активен','desc'=>'Защищённый протокол.');
    }

    // Анализ alt: учитываем только контентные <img>; alt="" у декоративных - это норма, не ошибка
    preg_match_all('/<img[^>]+>/i', $html, $mm);
    $img_all = $mm[0];
    $content_imgs = array();
    foreach ($img_all as $tag) {
        // пропускаем svg-иконки и data-URI
        if (preg_match('/\ssrc=["\'][^"\']*\.svg(\?|["\'])/i', $tag) || preg_match('/\ssrc=["\']data:/i', $tag)) continue;
        // явно декоративные: role="presentation" / aria-hidden="true"
        if (preg_match('/role=["\']presentation["\']/i', $tag) || preg_match('/aria-hidden=["\']true["\']/i', $tag)) continue;
        // пиксели и мелкие иконки: width или height <= 32px
        if (preg_match('/\b(?:width|height)=["\']?(\d{1,3})(?:px)?["\']?/i', $tag, $wm) && (int)$wm[1] <= 32) continue;
        $content_imgs[] = $tag;
    }
    $total_c = count($content_imgs);
    // alt отсутствует = нет атрибута alt вовсе; alt="" считаем осознанно декоративным (ок)
    $missing = array_filter($content_imgs, function($m){ return !preg_match('/\salt\s*=/i', $m); });
    $miss_c = count($missing);
    if ($total_c > 0 && $miss_c > 0) {
        $ratio = $miss_c / $total_c;
        $status = $ratio > 0.30 ? 'err' : ($ratio >= 0.10 ? 'warn' : 'info');
        // склонение «изображение/изображения/изображений»
        $m10 = $miss_c % 10; $m100 = $miss_c % 100;
        $word = ($m10 == 1 && $m100 != 11) ? 'изображение'
              : (($m10 >= 2 && $m10 <= 4 && ($m100 < 10 || $m100 >= 20)) ? 'изображения' : 'изображений');
        $items[] = array('id'=>'img_alt','status'=>$status,
            'title'=>$miss_c . ' ' . $word . ' без alt-текста',
            'desc'=>'Из ' . $total_c . ' смысловых изображений у ' . $miss_c . ' не заполнен alt. Alt-текст описывает картинку для поисковых систем, скринридеров и нейросетей, участвует в ранжировании в поиске по картинкам и показывается, если изображение не загрузилось. Заполните осмысленный alt у значимых изображений; у чисто декоративных оставьте пустой alt="".',
            'val'=>$miss_c . ' из ' . $total_c . ' изображений',
            'impact'=>'Теряется трафик из Яндекс.Картинок и Google Images, хуже доступность',
            'fix'=>array('title'=>'Добавить alt значимым изображениям','desc'=>'Короткое осмысленное описание для каждого смыслового изображения; у декоративных - пустой alt="".','code'=>'<img src="product.jpg" alt="Название товара — цвет, вид спереди">'));
    } elseif ($total_c > 0) {
        $items[] = array('id'=>'img_alt','status'=>'ok','title'=>'Alt заполнен у всех изображений','desc'=>'У всех ' . $total_c . ' смысловых изображений заполнен alt-текст.');
    }

    if (!preg_match('/<html[^>]+lang=/i', substr($html, 0, 500))) {
        $items[] = array('id'=>'lang','status'=>'warn','title'=>'Атрибут lang у <html> отсутствует',
            'desc'=>'Без lang поисковики могут неверно определить язык страницы.',
            'fix'=>array('title'=>'Добавить lang','desc'=>'Укажите язык в теге html.','code'=>'<html lang="ru">'));
    } else {
        $items[] = array('id'=>'lang','status'=>'ok','title'=>'Атрибут lang задан','desc'=>'Язык страницы указан корректно.');
    }

    if (preg_match('/<link[^>]+hreflang=/i', $html)) {
        $items[] = array('id'=>'hreflang','status'=>'ok','title'=>'Hreflang теги заданы','desc'=>'Указаны языковые/региональные версии страницы.');
    } else {
        $items[] = array('id'=>'hreflang','status'=>'info','title'=>'Hreflang теги не заданы',
            'desc'=>'Если сайт многоязычный — добавьте hreflang для корректной геотаргетации. Для одноязычного сайта можно указать ru и x-default.',
            'fix'=>array('title'=>'Добавить Hreflang (если нужно)','desc'=>'Ссылки на языковые версии.',
                'code'=>'<link rel="alternate" hreflang="ru" href="' . $page_url . "\">\n<link rel=\"alternate\" hreflang=\"x-default\" href=\"" . $page_url . '">'));
    }

    return array('id'=>'tech','icon'=>'⚙️','title'=>'Технические факторы','status'=>_section_status($items),'items'=>$items);
}

// ─── КОНТЕНТ И ПЕРЕСПАМ ──────────────────────────────────────────────────────

function analyze_content($html) {
    $items = array();
    $stripped = $html;
    $stripped = preg_replace('/<script[\s\S]*?<\/script>/i', '', $stripped);
    $stripped = preg_replace('/<style[\s\S]*?<\/style>/i', '', $stripped);
    $stripped = preg_replace('/<nav[\s\S]*?<\/nav>/i', '', $stripped);
    $stripped = preg_replace('/<header[\s\S]*?<\/header>/i', '', $stripped);
    $stripped = preg_replace('/<footer[\s\S]*?<\/footer>/i', '', $stripped);
    // Убираем атрибуты тегов ДО удаления самих тегов (иначе домены в href попадут в счётчик слов)
    $stripped = preg_replace_callback('/<[a-zA-Z][^>]*>/', function($mm){
        $tag = $mm[0];
        return preg_match('/^<\/?[a-zA-Z][a-zA-Z0-9]*/', $tag, $t) ? $t[0] . '>' : ' ';
    }, $stripped);
    $stripped = preg_replace('/<[^>]+>/', ' ', $stripped);
    $stripped = preg_replace('/https?:\/\/\S+/', ' ', $stripped);
    $stripped = preg_replace('/xn--[\w-]+/i', ' ', $stripped);
    $stripped = preg_replace('/www\.\S+/', ' ', $stripped);
    $stripped = preg_replace('/\S+\.(ru|com|net|org|рф|biz|info|онлайн)/iu', ' ', $stripped);
    $stripped = trim(preg_replace('/\s+/', ' ', $stripped));

    $words = array_values(array_filter(preg_split('/\s+/', $stripped), function($w){ return mb_strlen($w) > 2; }));
    $wc = count($words);

    if ($wc < 200) {
        $items[] = array('id'=>'textlen','status'=>'err','title'=>'Очень мало текстового контента — ' . $wc . ' слов',
            'desc'=>'Тонкий контент — фактор понижения в ранжировании Google (алгоритм Panda).','impact'=>'Риск понижения позиций, слабое семантическое покрытие');
    } elseif ($wc < 400) {
        $items[] = array('id'=>'textlen','status'=>'warn','title'=>'Контент средний — ' . $wc . ' слов (норма 500+)',
            'desc'=>'Для коммерческих страниц рекомендуется 500–800 слов.');
    } else {
        $items[] = array('id'=>'textlen','status'=>'ok','title'=>'Контент достаточный — ' . $wc . ' слов','desc'=>'Объём в норме.');
    }

    $stop = array('и','в','на','с','по','для','из','что','как','но','от','до','за','не','это','или','так','же','при','то','все','они','мы','вы','их','его','её','быть','нет','да','есть','был','была','были','который','которая','которые','один','два','три','этот','эта','эти','того','тот','уже','ещё','еще','будет','также','более','меньше','очень','всего','можно','нужно','этого','этой','этом');
    $stop = array_flip($stop);
    $freq = array();
    foreach ($words as $w) {
        $c = preg_replace('/[^а-яёa-z]/iu', '', mb_strtolower($w));
        if (mb_strlen($c) < 4) continue;
        if (isset($stop[$c])) continue;
        if (preg_match('/^[a-z]{2,4}$/', $c) && !preg_match('/[аоуыиэяёюеь]/u', $c)) continue;
        $freq[$c] = isset($freq[$c]) ? $freq[$c] + 1 : 1;
    }
    arsort($freq);
    $sorted = array_slice($freq, 0, 10, true);
    // Переспам: плотность > 5% И встречается хотя бы 5 раз
    $spam = array();
    foreach ($sorted as $word => $cnt) {
        if ($wc > 0 && $cnt / $wc > 0.05 && $cnt >= 5) $spam[$word] = $cnt;
    }

    if (count($spam) > 0) {
        $spam_parts = array();
        foreach ($spam as $word => $cnt) $spam_parts[] = '«' . $word . '»: ' . number_format($cnt / $wc * 100, 1) . '%';
        $spam_list = implode(', ', $spam_parts);

        // Контекстные фрагменты: предложения со словом-спамером
        $sent_src = trim(preg_replace('/\s+/', ' ', preg_replace('/<[^>]+>/', ' ', $stripped)));
        $sentences = array_filter(preg_split('/(?<=[.!?])\s+/', $sent_src), function($s){ $s=trim($s); return mb_strlen($s) > 20 && mb_strlen($s) < 300; });
        $excerpts = array();
        foreach (array_keys($spam) as $word) {
            $found = 0;
            foreach ($sentences as $sent) {
                if ($found >= 3) break;
                if (preg_match('/\b' . preg_quote($word, '/') . '\S*/iu', $sent)) {
                    $hl = preg_replace('/\b' . preg_quote($word, '/') . '\S*/iu', '**$0**', trim($sent));
                    $excerpts[] = array('word'=>$word, 'text'=>mb_substr($hl, 0, 200));
                    $found++;
                }
            }
        }

        $items[] = array('id'=>'density','status'=>'err','title'=>'Переспам ключевых слов',
            'desc'=>'Слова с плотностью > 5% (от ' . $wc . ' слов контента): ' . $spam_list . '. Риск фильтра поисковика.',
            'val'=>$spam_list,'impact'=>'Риск попадания под фильтр переоптимизации','excerpts'=>$excerpts);
    } elseif (count($sorted) > 0) {
        $top_parts = array();
        $i = 0;
        foreach ($sorted as $word => $cnt) { if ($i++ >= 3) break; $top_parts[] = '«' . $word . '»: ' . number_format($cnt / $wc * 100, 1) . '%'; }
        $top3 = implode(', ', $top_parts);
        $items[] = array('id'=>'density','status'=>'ok','title'=>'Плотность ключевых слов в норме','desc'=>'Топ слова: ' . $top3,'val'=>$top3);
    }

    return array('id'=>'content','icon'=>'📊','title'=>'Контент и переспам','status'=>_section_status($items),'items'=>$items);
}

// ─── AI-ПОИСК И E-E-A-T ──────────────────────────────────────────────────────

// Закрыт ли в robots.txt доступ хотя бы одному AI-краулеру (или всем через *)?
function robots_blocks_ai($txt) {
    $txt = strtolower($txt);
    // Разбиваем на группы по user-agent
    $parts = preg_split('/^\s*user-agent:\s*/mi', $txt);
    array_shift($parts); // то, что до первого user-agent
    $bots = array('gptbot','chatgpt-user','anthropic-ai','ccbot','claudebot','perplexitybot','*');
    foreach ($parts as $g) {
        $nl = strpos($g, "\n");
        $ua = trim($nl === false ? $g : substr($g, 0, $nl));
        if (!in_array($ua, $bots, true)) continue;
        $body = $nl === false ? '' : substr($g, $nl);
        // Полный запрет: Disallow: /
        if (preg_match('/^\s*disallow:\s*\/\s*$/mi', $body)) return true;
    }
    return false;
}

function analyze_ai_search($html, $ctx) {
    $items = array();
    $stripped = preg_replace('/<script[\s\S]*?<\/script>/i', '', $html);
    $stripped = preg_replace('/<style[\s\S]*?<\/style>/i', '', $stripped);

    if (!preg_match('/speakable/i', $html)) {
        $items[] = array('id'=>'ai_speakable','status'=>'warn','title'=>'Speakable Schema отсутствует',
            'desc'=>'AI-поисковики (Google SGE, ChatGPT, Perplexity) используют Speakable Schema чтобы понять главные блоки страницы.',
            'impact'=>'AI-поисковики могут цитировать нерелевантный фрагмент',
            'fix'=>array('title'=>'Добавить Speakable Schema','desc'=>'Укажите CSS-селекторы важных блоков.',
                'code'=>"<script type=\"application/ld+json\">\n{\n  \"@context\": \"https://schema.org\",\n  \"@type\": \"WebPage\",\n  \"speakable\": {\n    \"@type\": \"SpeakableSpecification\",\n    \"cssSelector\": [\".main-content\", \"h1\", \".product-description\"]\n  },\n  \"url\": \"" . ($ctx['canonical'] ?: '') . "\"\n}\n<\/script>"));
    } else {
        $items[] = array('id'=>'ai_speakable','status'=>'ok','title'=>'Speakable Schema найдена','desc'=>'AI-поисковики могут определить главные блоки страницы.');
    }

    if (!preg_match('/вопрос|ответ|FAQ|<details|<summary/iu', $stripped)) {
        $items[] = array('id'=>'ai_answers','status'=>'warn','title'=>'Нет структурированных блоков вопрос-ответ',
            'desc'=>'AI-поисковики (ChatGPT, Perplexity, Google AI Overview) предпочитают страницы с чёткими блоками Q&A.',
            'impact'=>'Низкий приоритет при генерации AI-ответов',
            'fix'=>array('title'=>'Добавить FAQ-блок','desc'=>'3–5 вопросов с конкретными ответами.',
                'code'=>"<section class=\"faq\">\n  <h2>Часто задаваемые вопросы</h2>\n  <details>\n    <summary>Вопрос 1?</summary>\n    <p>Подробный ответ.</p>\n  </details>\n</section>"));
    } else {
        $items[] = array('id'=>'ai_answers','status'=>'ok','title'=>'Структурированные блоки Q&A найдены','desc'=>'Хороший сигнал для AI-поисковиков.');
    }

    $has_author = preg_match('/author|автор|itemprop="author"/iu', $html);
    $has_date   = preg_match('/datePublished|dateModified|опубликовано/iu', $html);
    $has_org    = preg_match('/Organization|Publisher/i', $html);
    $eat = ($has_author?1:0) + ($has_date?1:0) + ($has_org?1:0);
    if ($eat < 2) {
        $missing = array();
        if (!$has_author) $missing[] = 'автор';
        if (!$has_date)   $missing[] = 'дата публикации';
        if (!$has_org)    $missing[] = 'Organization Schema';
        $items[] = array('id'=>'ai_eeat','status'=>'warn','title'=>'E-E-A-T сигналы слабые — нет: ' . implode(', ', $missing),
            'desc'=>'Google оценивает Expertise, Experience, Authoritativeness, Trustworthiness. Страницы с автором, датой и организацией получают высший траст.',
            'impact'=>'Низкий траст снижает вероятность цитирования в AI-ответах',
            'fix'=>array('title'=>'Добавить E-E-A-T разметку','desc'=>'Автор, дата, организация.',
                'code'=>'<time datetime="' . date('Y-m-d') . '" itemprop="datePublished">' . date('d.m.Y') . "</time>\n<span itemprop=\"author\" itemscope itemtype=\"https://schema.org/Person\">\n  <span itemprop=\"name\">Имя Автора</span>\n</span>"));
    } else {
        $items[] = array('id'=>'ai_eeat','status'=>'ok','title'=>'E-E-A-T сигналы присутствуют','desc'=>'Автор, дата или организация размечены.');
    }

    $text_only = trim(preg_replace('/\s+/', ' ', preg_replace('/<[^>]+>/', ' ', $stripped)));
    $sent = array_filter(preg_split('/[.!?]+/', $text_only), function($s){ return mb_strlen(trim($s)) > 10; });
    $avg = 0;
    if (count($sent)) {
        $sum = 0;
        foreach ($sent as $s) $sum += count(preg_split('/\s+/', trim($s)));
        $avg = round($sum / count($sent));
    }
    if ($avg > 30) {
        $items[] = array('id'=>'ai_readability','status'=>'warn','title'=>'Длинные предложения — в среднем ' . $avg . ' слов',
            'desc'=>'AI-поисковики лучше обрабатывают предложения до 20 слов. Длинные сложные предложения снижают точность цитирования.',
            'impact'=>'AI может неточно цитировать ключевую информацию',
            'fix'=>array('title'=>'Упростить предложения','desc'=>'Разбейте длинные предложения на короткие (до 20 слов).',
                'code'=>"// Было: \"Наша компания, основанная в 2005 году, предлагает широкий ассортимент.\"\n// Стало: \"Компания основана в 2005 году. Предлагаем широкий ассортимент.\""));
    } elseif ($avg > 0) {
        $items[] = array('id'=>'ai_readability','status'=>'ok','title'=>'Читаемость хорошая — ' . $avg . ' слов в предложении','desc'=>'Структура текста подходит для AI-поисковиков.');
    }

    // Блокировку AI-краулеров проверяем по robots.txt (а не по упоминанию имён в тексте страницы)
    $ai_blocked = false;
    $dom_ai = isset($ctx['domain']) ? $ctx['domain'] : '';
    if ($dom_ai) {
        $rb = fetch_page('https://' . $dom_ai . '/robots.txt', ua_chrome(), 5000);
        if (isset($rb['status']) && $rb['status'] === 200 && !empty($rb['body'])) {
            $ai_blocked = robots_blocks_ai($rb['body']);
        }
    }
    if ($ai_blocked) {
        $items[] = array('id'=>'ai_bots','status'=>'err','title'=>'AI-краулеры заблокированы',
            'desc'=>'В robots.txt закрыт доступ для GPTBot, ClaudeBot, CCBot или PerplexityBot. Страница не индексируется AI-поисковиками.',
            'impact'=>'Полное отсутствие в ChatGPT, Perplexity, Claude',
            'fix'=>array('title'=>'Разрешить AI-краулеры','desc'=>'Уберите блокировку в robots.txt.',
                'code'=>"# robots.txt\nUser-agent: GPTBot\nAllow: /\n\nUser-agent: ClaudeBot\nAllow: /\n\nUser-agent: CCBot\nAllow: /\n\nUser-agent: PerplexityBot\nAllow: /"));
    } else {
        $items[] = array('id'=>'ai_bots','status'=>'ok','title'=>'AI-краулеры не заблокированы','desc'=>'GPTBot, ClaudeBot, Perplexity могут индексировать страницу.');
    }

    // Passage citability — абзацы 130–170 слов.
    // Режем по блочным тегам (абзацы), затем чистим разметку — иначе вся страница = один блок.
    $chunks = preg_split('/<\/(p|div|section|article|li|h[1-6]|blockquote|td)>/i', $stripped);
    $paras = array();
    foreach ($chunks as $c) {
        $t = trim(preg_replace('/\s+/', ' ', preg_replace('/<[^>]+>/', ' ', $c)));
        if (mb_strlen($t) > 50) $paras[] = $t;
    }
    $good = array_filter($paras, function($p){ $wc = count(preg_split('/\s+/', trim($p))); return $wc >= 130 && $wc <= 170; });
    if (count($good) === 0) {
        $items[] = array('id'=>'ai_passage','status'=>'warn','title'=>'Нет абзацев оптимального размера для AI-цитирования (130–170 слов)',
            'desc'=>'AI-поисковики предпочитают цитировать самодостаточные абзацы 130–170 слов с законченной мыслью. Такие блоки на странице не обнаружены.',
            'impact'=>'Страница реже появляется в AI-генерированных ответах',
            'fix'=>array('title'=>'Добавить passage-блоки','desc'=>'Напишите 2–3 абзаца 130–170 слов, каждый с полным ответом на один вопрос.',
                'code'=>"// Структура хорошего passage-блока:\n// - Один вопрос / тема = один абзац\n// - 130–170 слов (оптимальный диапазон для AI-цитирования)\n// - Начинается с ответа, потом объяснение\n// - Не требует контекста из других абзацев"));
    } else {
        $items[] = array('id'=>'ai_passage','status'=>'ok','title'=>'Найдено ' . count($good) . ' абзаца оптимального размера для AI-цитирования',
            'desc'=>'Страница содержит самодостаточные блоки 130–170 слов — AI-поисковики смогут их цитировать.');
    }

    return array('id'=>'ai_search','icon'=>'🤖','title'=>'AI-поиск и E-E-A-T','status'=>_section_status($items),'items'=>$items);
}

// ─── ИНДЕКСАЦИЯ И ДОСТУПНОСТЬ ────────────────────────────────────────────────

function analyze_indexability($page_url, $domain, $html, $resp_headers) {
    $items = array();
    $base = 'https://' . $domain;
    $domain_no_www = preg_replace('/^www\./', '', $domain);

    // Последовательные проверки (на Hostland curl_multi можно добавить позже)
    $www      = fetch_page('https://www.' . $domain_no_www . '/', ua_chrome(), 8000);
    $not_found= fetch_page($base . '/seo-audit-check-404-page-not-found-xyz123', ua_chrome(), 8000);
    $robots   = fetch_page($base . '/robots.txt', ua_chrome(), 6000);
    $sitemap  = fetch_page($base . '/sitemap.xml', ua_chrome(), 6000);

    // 1. www ↔ без www
    $page_is_www = strpos($domain, 'www.') === 0;
    if ($www['status'] > 0) {
        if ($page_is_www) {
            $items[] = array('id'=>'www_redirect','status'=>'info','title'=>'Страница аудита с www-префиксом',
                'desc'=>'Аудит выполнен для URL с www (' . $domain . '). Убедитесь что без-www версия (' . $domain_no_www . ') автоматически перенаправляет на www, чтобы не было дублей.');
        } elseif ($www['redirected'] && strpos($www['final_url'], 'www.') === false) {
            $items[] = array('id'=>'www_redirect','status'=>'ok','title'=>'Редирект www → без www настроен',
                'desc'=>'https://www.' . $domain_no_www . ' перенаправляет на ' . $www['final_url'] . '. Дублей нет.');
        } elseif (!$www['redirected'] && $www['status'] === 200) {
            $items[] = array('id'=>'www_redirect','status'=>'err','title'=>'www-версия открывается без редиректа — дубль сайта',
                'desc'=>'https://www.' . $domain_no_www . ' возвращает 200 без редиректа. Поисковик видит две версии сайта с одинаковым контентом.',
                'impact'=>'Дублирование контента, потеря ссылочного веса',
                'fix'=>array('title'=>'Настроить 301-редирект с www','desc'=>'Добавьте редирект в .htaccess или nginx.',
                    'code'=>"# .htaccess (Apache)\nRewriteEngine On\nRewriteCond %{HTTP_HOST} ^www\\.(.+)$ [NC]\nRewriteRule ^ https://%1%{REQUEST_URI} [R=301,L]\n\n# nginx\nserver {\n  server_name www." . $domain_no_www . ";\n  return 301 https://" . $domain_no_www . "\$request_uri;\n}"));
        } else {
            $items[] = array('id'=>'www_redirect','status'=>'ok','title'=>'www-версия недоступна — дублей нет',
                'desc'=>'https://www.' . $domain_no_www . ' вернул ' . ($www['status'] ?: 'ошибку') . '.');
        }
    } else {
        $items[] = array('id'=>'www_redirect','status'=>'ok','title'=>'www-версия недоступна — дублей нет','desc'=>'Домен с www не отвечает — дублей по www нет.');
    }

    // 2. Страница 404
    if ($not_found['status'] > 0) {
        if ($not_found['status'] === 404) {
            $items[] = array('id'=>'page_404','status'=>'ok','title'=>'Страница 404 работает корректно',
                'desc'=>'Несуществующие страницы возвращают код 404. Поисковик правильно понимает что страница не существует.');
        } elseif ($not_found['status'] === 200) {
            $items[] = array('id'=>'page_404','status'=>'err','title'=>'Soft 404 — несуществующие страницы отдают код 200',
                'desc'=>'Запрос на несуществующую страницу вернул HTTP 200 вместо 404. Поисковик может проиндексировать страницу с ошибкой как полноценную.',
                'impact'=>'Сотни «пустых» страниц в индексе, размывание краулингового бюджета',
                'fix'=>array('title'=>'Исправить код ответа страницы 404','desc'=>'Настройте сервер на возврат кода 404 для несуществующих страниц.',
                    'code'=>"# PHP (в начале 404.php):\nhttp_response_code(404);\n\n# .htaccess:\nErrorDocument 404 /404.php\n\n# nginx:\nerror_page 404 /404.html;"));
        } else {
            $items[] = array('id'=>'page_404','status'=>'warn','title'=>'Страница 404: код ' . $not_found['status'],
                'desc'=>'Несуществующие страницы возвращают HTTP ' . $not_found['status'] . '. Рекомендуется 404.');
        }
    } else {
        $items[] = array('id'=>'page_404','status'=>'info','title'=>'Проверка страницы 404 не выполнена','desc'=>'Не удалось проверить код ответа для несуществующей страницы.');
    }

    // 3. robots.txt
    if ($robots['status'] === 200) {
        $robots_text = $robots['body'];
        if (preg_match('/Disallow:\s*\/\s*$/m', $robots_text)) {
            $items[] = array('id'=>'robots_txt','status'=>'err','title'=>'robots.txt закрывает весь сайт от индексации',
                'desc'=>'Файл robots.txt содержит "Disallow: /" — весь сайт закрыт от сканирования поисковиками.',
                'impact'=>'Сайт не индексируется поисковиками вообще','val'=>mb_substr($robots_text,0,200),
                'fix'=>array('title'=>'Открыть сайт для индексации','desc'=>'Убедитесь что robots.txt не закрывает весь сайт.',
                    'code'=>"User-agent: *\nDisallow:\n\nSitemap: https://" . $domain_no_www . "/sitemap.xml"));
        } else {
            $items[] = array('id'=>'robots_txt','status'=>'ok','title'=>'robots.txt доступен',
                'desc'=>'Файл найден и отвечает кодом 200. Сайт открыт для сканирования.','val'=>$base . '/robots.txt');
        }
    } else {
        $items[] = array('id'=>'robots_txt','status'=>'warn','title'=>'robots.txt не найден (код ' . $robots['status'] . ')',
            'desc'=>'Файл robots.txt недоступен. Рекомендуется создать robots.txt с указанием sitemap.',
            'fix'=>array('title'=>'Создать robots.txt','desc'=>'Добавьте файл в корень сайта.',
                'code'=>"User-agent: *\nDisallow:\n\nSitemap: https://" . $domain_no_www . "/sitemap.xml"));
    }

    // 4. sitemap.xml
    $sm_ok = in_array($sitemap['status'], array(200, 301, 302));
    if ($sm_ok) {
        $items[] = array('id'=>'sitemap','status'=>'ok','title'=>'sitemap.xml доступен',
            'desc'=>'Карта сайта найдена (HTTP ' . $sitemap['status'] . '). Это ускоряет индексацию страниц поисковиками.','val'=>$base . '/sitemap.xml');
    } else {
        $items[] = array('id'=>'sitemap','status'=>'warn','title'=>'sitemap.xml не найден (код ' . $sitemap['status'] . ')',
            'desc'=>'Карта сайта недоступна. Без неё поисковики медленнее находят новые страницы.','impact'=>'Медленная индексация новых страниц',
            'fix'=>array('title'=>'Создать sitemap.xml','desc'=>'Сгенерируйте XML-карту сайта и укажите её в robots.txt.',
                'code'=>"<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n<urlset xmlns=\"http://www.sitemaps.org/schemas/sitemap/0.9\">\n  <url>\n    <loc>https://" . $domain_no_www . "/</loc>\n    <changefreq>weekly</changefreq>\n    <priority>1.0</priority>\n  </url>\n</urlset>\n\n# Добавьте в robots.txt:\nSitemap: https://" . $domain_no_www . "/sitemap.xml"));
    }

    // 5. Favicon
    if (!preg_match('/<link[^>]+rel=["\'][^"\']*icon[^"\']*["\']/i', $html)) {
        $items[] = array('id'=>'favicon','status'=>'warn','title'=>'Favicon не найдена',
            'desc'=>'Тег <link rel="icon"> не обнаружен в <head>. Без фавиконки сайт выглядит незавершённым в браузерных вкладках.',
            'fix'=>array('title'=>'Добавить Favicon','desc'=>'Создайте favicon.ico или favicon.png и добавьте тег.',
                'code'=>"<link rel=\"icon\" type=\"image/x-icon\" href=\"/favicon.ico\">\n<!-- или SVG -->\n<link rel=\"icon\" type=\"image/svg+xml\" href=\"/favicon.svg\">"));
    } else {
        $items[] = array('id'=>'favicon','status'=>'ok','title'=>'Favicon найдена','desc'=>'Иконка сайта подключена.');
    }

    // 6. Кодировка UTF-8
    $charset_ok = preg_match('/charset=utf-8/i', isset($resp_headers['content-type']) ? $resp_headers['content-type'] : '')
               || preg_match('/<meta[^>]+charset=["\']?utf-8["\']?/i', $html);
    if (!$charset_ok) {
        $items[] = array('id'=>'charset','status'=>'warn','title'=>'Кодировка UTF-8 не объявлена явно',
            'desc'=>'Заголовок Content-Type или мета-тег charset не содержат UTF-8. Это может вызвать проблемы с отображением кириллицы.',
            'fix'=>array('title'=>'Указать кодировку UTF-8','desc'=>'Добавьте мета-тег в <head> первым элементом.','code'=>'<meta charset="UTF-8">'));
    } else {
        $items[] = array('id'=>'charset','status'=>'ok','title'=>'Кодировка UTF-8 установлена','desc'=>'Кодировка явно объявлена — кириллица будет отображаться корректно.');
    }

    return array('id'=>'indexability','icon'=>'🔍','title'=>'Индексация и доступность','status'=>_section_status($items),'items'=>$items);
}
