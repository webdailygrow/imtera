<?php
/**
 * Генерация и хранение SEO-статей (Этап 1 контент-модуля).
 * Клик по запросу в Wordstat → DeepSeek пишет статью под SEO → сохраняем черновик.
 * Публикация в Flexbe делается отдельно (через MCP/агента), здесь только генерация и ревью.
 * Схема создаётся лениво (CREATE TABLE IF NOT EXISTS), отдельных миграций нет.
 */
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/../api/seo_engine.php'; // call_deepseek()

function articles_ensure_schema() {
    static $done = false; if ($done) return;
    db()->exec("CREATE TABLE IF NOT EXISTS project_articles (
        id INT AUTO_INCREMENT PRIMARY KEY,
        project_id INT NOT NULL,
        keyword VARCHAR(512) NOT NULL,
        title VARCHAR(512) NOT NULL DEFAULT '',
        slug VARCHAR(255) NOT NULL DEFAULT '',
        status ENUM('draft','ready','published') NOT NULL DEFAULT 'draft',
        meta_title VARCHAR(512) NOT NULL DEFAULT '',
        meta_desc VARCHAR(1024) NOT NULL DEFAULT '',
        body_html MEDIUMTEXT NULL,
        schema_jsonld MEDIUMTEXT NULL,
        img_prompt TEXT NULL,
        links_json TEXT NULL,
        flexbe_page_id INT NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        KEY idx_proj (project_id, status)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $done = true;
}

// Список статей проекта (без тяжёлого тела — для таблицы)
function articles_list($project_id) {
    articles_ensure_schema();
    $st = db()->prepare('SELECT id, keyword, title, slug, status, flexbe_page_id, updated_at
                         FROM project_articles WHERE project_id = ? ORDER BY id DESC LIMIT 200');
    $st->execute(array($project_id));
    return $st->fetchAll();
}

// Одна статья целиком
function articles_get($id, $project_id) {
    articles_ensure_schema();
    $st = db()->prepare('SELECT * FROM project_articles WHERE id = ? AND project_id = ?');
    $st->execute(array($id, $project_id));
    return $st->fetch();
}

// Правка полей статьи (ревью человеком)
function articles_update($id, $project_id, $fields) {
    articles_ensure_schema();
    $allowed = array('title','slug','status','meta_title','meta_desc','body_html','img_prompt','flexbe_page_id');
    $set = array(); $vals = array();
    foreach ($allowed as $k) {
        if (array_key_exists($k, $fields)) {
            if ($k === 'status' && !in_array($fields[$k], array('draft','ready','published'), true)) continue;
            $set[] = "$k = ?"; $vals[] = $fields[$k];
        }
    }
    // Если изменились заголовок/мета/FAQ — пересобираем JSON-LD
    if (!empty($set)) {
        $vals[] = $id; $vals[] = $project_id;
        $st = db()->prepare('UPDATE project_articles SET ' . implode(', ', $set) . ' WHERE id = ? AND project_id = ?');
        $st->execute($vals);
    }
    return articles_get($id, $project_id);
}

function articles_delete($id, $project_id) {
    articles_ensure_schema();
    $st = db()->prepare('DELETE FROM project_articles WHERE id = ? AND project_id = ?');
    $st->execute(array($id, $project_id));
    return true;
}

// Транслитерация в slug (кириллица → латиница, безопасные символы)
function articles_slug($s) {
    $map = array('а'=>'a','б'=>'b','в'=>'v','г'=>'g','д'=>'d','е'=>'e','ё'=>'e','ж'=>'zh','з'=>'z','и'=>'i','й'=>'y',
        'к'=>'k','л'=>'l','м'=>'m','н'=>'n','о'=>'o','п'=>'p','р'=>'r','с'=>'s','т'=>'t','у'=>'u','ф'=>'f','х'=>'h',
        'ц'=>'ts','ч'=>'ch','ш'=>'sh','щ'=>'sch','ъ'=>'','ы'=>'y','ь'=>'','э'=>'e','ю'=>'yu','я'=>'ya',' '=>'-');
    $s = mb_strtolower(trim($s), 'UTF-8');
    $s = strtr($s, $map);
    $s = preg_replace('/[^a-z0-9\-]/', '', $s);
    $s = preg_replace('/\-+/', '-', $s);
    return trim($s, '-');
}

// Кандидаты внутренних ссылок: реальные URL проекта из истории аудитов
function articles_internal_candidates($project_id, $domain, $limit = 18) {
    $st = db()->prepare('SELECT DISTINCT url FROM audits WHERE project_id = ? ORDER BY id DESC LIMIT 200');
    $st->execute(array($project_id));
    $urls = array();
    foreach ($st->fetchAll() as $r) {
        $u = $r['url']; if (!$u) continue;
        if (!in_array($u, $urls, true)) $urls[] = $u;
        if (count($urls) >= $limit) break;
    }
    return $urls;
}

// Ссылка на ЛК (CTA). Для DailyGrow — регистрация в платформе, иначе главная сайта.
function articles_cta($domain) {
    $d = strtolower((string)$domain);
    if (strpos($d, 'dailygrow') !== false || strpos($d, 'daily-grow') !== false) {
        return array('url' => 'https://app.daily-grow.com/register', 'anchor' => 'Попробовать DailyGrow бесплатно');
    }
    return array('url' => 'https://' . preg_replace('#^https?://#', '', $d) . '/', 'anchor' => 'Перейти на сайт');
}

// Снять обрамление ```json ... ``` и распарсить
function articles_parse_json($txt) {
    $t = preg_replace('/^\s*```[a-zA-Z]*\s*/', '', (string)$txt);
    $t = preg_replace('/\s*```\s*$/', '', $t);
    $d = json_decode($t, true);
    if (is_array($d)) return $d;
    // Фолбэк: вырезать первый {...}
    if (preg_match('/\{.*\}/s', $t, $m)) { $d = json_decode($m[0], true); if (is_array($d)) return $d; }
    return null;
}

// Собрать JSON-LD (Article + FAQPage) на сервере — надёжнее, чем просить у модели
function articles_build_jsonld($title, $desc, $domain, $slug, $faq) {
    $url = 'https://' . preg_replace('#^https?://#', '', strtolower((string)$domain)) . '/' . trim((string)$slug, '/') . '/';
    $graph = array(array(
        '@type' => 'Article',
        'headline' => $title,
        'description' => $desc,
        'mainEntityOfPage' => array('@type'=>'WebPage', '@id'=>$url),
        'datePublished' => date('c'),
        'dateModified' => date('c'),
    ));
    if (!empty($faq) && is_array($faq)) {
        $items = array();
        foreach ($faq as $f) {
            if (empty($f['q']) || empty($f['a'])) continue;
            $items[] = array('@type'=>'Question', 'name'=>$f['q'],
                'acceptedAnswer'=>array('@type'=>'Answer','text'=>$f['a']));
        }
        if ($items) $graph[] = array('@type'=>'FAQPage', 'mainEntity'=>$items);
    }
    return json_encode(array('@context'=>'https://schema.org', '@graph'=>$graph), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}

// Промт генерации статьи.
// ВАЖНО: ключ подставляем через {$keyword} (фигурные скобки). Если писать «{$keyword}»,
// PHP при интерполяции съедает закрывающую кавычку » (байты 0xC2 0xBB он считает частью
// имени переменной), ищет несуществующую $keyword» и подставляет пустую строку — тема
// запроса в промт не попадает, и DeepSeek пишет статью не по теме.
function articles_prompt($keyword, $domain, $links, $cta, $instructions = '', $current = null) {
    $linksList = '';
    foreach ($links as $u) $linksList .= "- $u\n";
    if ($linksList === '') $linksList = "(внутренних страниц нет — внутренние ссылки не добавляй)\n";
    $instructions = trim((string)$instructions);

    // РЕЖИМ ПРАВКИ: есть уточнения и есть текущий черновик. Не переписываем заново,
    // а вносим ТОЛЬКО требуемые изменения, остальное сохраняем слово в слово.
    if ($instructions !== '' && $current && !empty($current['body_html'])) {
        $curJson = json_encode(array(
            'title'            => (string)$current['title'],
            'slug'             => (string)(isset($current['slug']) ? $current['slug'] : ''),
            'meta_title'       => (string)(isset($current['meta_title']) ? $current['meta_title'] : ''),
            'meta_description' => (string)(isset($current['meta_desc']) ? $current['meta_desc'] : ''),
            'body_html'        => (string)$current['body_html'],
            'image_prompt'     => (string)(isset($current['img_prompt']) ? $current['img_prompt'] : ''),
        ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        return
"Ты редактируешь готовый черновик SEO-статьи. Тема (поисковый запрос): «{$keyword}».

Это РЕДАКТИРОВАНИЕ, а не написание заново. Внеси ТОЛЬКО те изменения, которые просит пользователь. Весь остальной текст, структуру, заголовки H1/H2/H3, абзацы, списки, внутренние ссылки, блок FAQ и мета-теги оставь БЕЗ изменений, слово в слово. Ничего не переписывай и не сокращай сверх просьбы, разделы не удаляй, если об этом прямо не просят.

Правки пользователя:
{$instructions}

Оформление сохраняется: русский язык, обычный дефис (НЕ длинное тире). Внутренние ссылки только реальные из списка ниже, URL не выдумывай. В конце статьи остаётся один CTA-абзац со ссылкой <a href=\"{$cta['url']}\">{$cta['anchor']}</a>.

Реальные страницы сайта для перелинковки (на случай, если по правкам нужно добавить или заменить ссылку):
{$linksList}
Текущий черновик (JSON) - примени к нему правки и верни его же с изменениями:
{$curJson}

Верни СТРОГО JSON без markdown-обрамления по той же схеме, с применёнными правками и сохранённым остальным содержимым:
{
  \"title\": \"H1 заголовок\",
  \"slug\": \"url-slug-na-latinice\",
  \"meta_title\": \"мета title до 60 символов\",
  \"meta_description\": \"мета description до 160 символов\",
  \"body_html\": \"<h2>...</h2><p>...</p> ... со всеми прежними разделами, ссылками и финальным CTA\",
  \"faq\": [{\"q\":\"вопрос\",\"a\":\"ответ\"}],
  \"image_prompt\": \"промт для обложки\"
}";
    }

    // РЕЖИМ ГЕНЕРАЦИИ С НУЛЯ
    return
"Тема статьи строго одна, это поисковый запрос пользователя: «{$keyword}».
Напиши ПОЛЕЗНУЮ ИНФОРМАЦИОННУЮ статью, которая прямо отвечает на запрос «{$keyword}» и помогает читателю решить его задачу (как это сделать, примеры, инструкция, разбор).
Это НЕ рекламная статья про сайт $domain: не расхваливай сервис, не делай материал о компании или её преимуществах. Пиши по сути запроса «{$keyword}».
Заголовок H1 должен раскрывать именно «{$keyword}», а не говорить о бренде.

Язык русский. Стиль деловой, человечный, без воды и канцелярита. Используй обычный дефис, НЕ длинное тире.
Объём тела статьи: 700–1100 слов. Структура: вступление, 3–5 подзаголовков H2 (при необходимости H3), списки где уместно, короткое заключение.

Требования к SEO:
- Ключ «{$keyword}» и его словоформы использовать естественно в H1, первом абзаце и подзаголовках.
- Добавь блок FAQ из 3–4 вопросов с короткими ответами.
- В тело вставь 2–4 внутренние ссылки на реальные страницы сайта из списка ниже (тег <a href>), по смыслу. Не выдумывай URL.
- В самом конце добавь ОДИН короткий ненавязчивый CTA-абзац со ссылкой <a href=\"{$cta['url']}\">{$cta['anchor']}</a> (это единственное упоминание сервиса, без рекламы в теле статьи).

Реальные страницы сайта для перелинковки:
$linksList
Верни СТРОГО JSON без markdown-обрамления, по схеме:
{
  \"title\": \"H1 заголовок\",
  \"slug\": \"url-slug-na-latinice\",
  \"meta_title\": \"мета title до 60 символов\",
  \"meta_description\": \"мета description до 160 символов\",
  \"body_html\": \"<h2>...</h2><p>...</p> ... включая внутренние ссылки и финальный CTA\",
  \"faq\": [{\"q\":\"вопрос\",\"a\":\"ответ\"}],
  \"image_prompt\": \"подробный промт на русском для генерации обложки в ChatGPT/DALL-E\"
}";
}

// Сгенерировать и сохранить статью по ключу
function articles_generate($project_id, $project, $keyword, $cfg) {
    articles_ensure_schema();
    if (empty($cfg['DEEPSEEK_API_KEY'])) return array('error' => 'no_ai_key');
    $keyword = mb_substr(trim((string)$keyword), 0, 512);
    if ($keyword === '') return array('error' => 'empty_keyword');

    $domain = $project['domain'];
    $links = articles_internal_candidates($project_id, $domain);
    $cta = articles_cta($domain);
    $prompt = articles_prompt($keyword, $domain, $links, $cta);

    try {
        $raw = call_deepseek($prompt, $cfg['DEEPSEEK_API_KEY'], 4000);
    } catch (Exception $e) {
        return array('error' => 'ai_failed: ' . $e->getMessage());
    }
    $data = articles_parse_json($raw);
    if (!$data || empty($data['title'])) return array('error' => 'bad_ai_response');

    $title = mb_substr((string)$data['title'], 0, 500);
    $slug  = !empty($data['slug']) ? articles_slug($data['slug']) : articles_slug($keyword);
    if ($slug === '') $slug = 'article-' . time();
    $mTitle = mb_substr((string)(isset($data['meta_title']) ? $data['meta_title'] : $title), 0, 500);
    $mDesc  = mb_substr((string)(isset($data['meta_description']) ? $data['meta_description'] : ''), 0, 1000);
    $body   = (string)(isset($data['body_html']) ? $data['body_html'] : '');
    $faq    = isset($data['faq']) && is_array($data['faq']) ? $data['faq'] : array();
    $imgP   = (string)(isset($data['image_prompt']) ? $data['image_prompt'] : '');
    // Убираем длинные тире (— и –) — по стилю пишем с обычным дефисом
    $nodash = function($s){ return str_replace(array("\xE2\x80\x94", "\xE2\x80\x93"), "-", (string)$s); };
    $title = $nodash($title); $mTitle = $nodash($mTitle); $mDesc = $nodash($mDesc); $body = $nodash($body); $imgP = $nodash($imgP);
    foreach ($faq as $fi => $f) { if (isset($f['q'])) $faq[$fi]['q'] = $nodash($f['q']); if (isset($f['a'])) $faq[$fi]['a'] = $nodash($f['a']); }
    $jsonld = articles_build_jsonld($title, $mDesc, $domain, $slug, $faq);

    $st = db()->prepare('INSERT INTO project_articles
        (project_id, keyword, title, slug, status, meta_title, meta_desc, body_html, schema_jsonld, img_prompt, links_json)
        VALUES (?,?,?,?,?,?,?,?,?,?,?)');
    $st->execute(array($project_id, $keyword, $title, $slug, 'draft', $mTitle, $mDesc, $body, $jsonld, $imgP, json_encode($links, JSON_UNESCAPED_UNICODE)));
    $id = (int)db()->lastInsertId();
    $a = articles_get($id, $project_id);
    // Проверка, что статья не ушла от темы: есть ли значимые слова запроса в заголовке/тексте
    $hay = mb_strtolower($title . ' ' . strip_tags($body), 'UTF-8');
    $hit = false;
    foreach (preg_split('/\s+/u', mb_strtolower($keyword, 'UTF-8')) as $w) {
        $w = trim($w);
        if (mb_strlen($w, 'UTF-8') >= 4 && mb_strpos($hay, $w) !== false) { $hit = true; break; }
    }
    $a['topic_warn'] = $hit ? 0 : 1;
    return $a;
}

// Перегенерировать существующую статью с учётом правок пользователя (перезаписывает тот же черновик)
function articles_regenerate($project_id, $project, $id, $instructions, $cfg) {
    articles_ensure_schema();
    if (empty($cfg['DEEPSEEK_API_KEY'])) return array('error' => 'no_ai_key');
    $cur = articles_get($id, $project_id);
    if (!$cur) return array('error' => 'not_found');
    $keyword = (string)$cur['keyword'];
    if (trim($keyword) === '') return array('error' => 'empty_keyword');

    $domain = $project['domain'];
    $links = articles_internal_candidates($project_id, $domain);
    $cta = articles_cta($domain);
    $prompt = articles_prompt($keyword, $domain, $links, $cta, (string)$instructions, $cur);

    try {
        // Больше токенов: при правке модель возвращает всю статью целиком с внесёнными изменениями
        $raw = call_deepseek($prompt, $cfg['DEEPSEEK_API_KEY'], 6000);
    } catch (Exception $e) {
        return array('error' => 'ai_failed: ' . $e->getMessage());
    }
    $data = articles_parse_json($raw);
    if (!$data || empty($data['title'])) return array('error' => 'bad_ai_response');

    $title  = mb_substr((string)$data['title'], 0, 500);
    $slug   = !empty($data['slug']) ? articles_slug($data['slug']) : articles_slug($keyword);
    if ($slug === '') $slug = 'article-' . time();
    $mTitle = mb_substr((string)(isset($data['meta_title']) ? $data['meta_title'] : $title), 0, 500);
    $mDesc  = mb_substr((string)(isset($data['meta_description']) ? $data['meta_description'] : ''), 0, 1000);
    $body   = (string)(isset($data['body_html']) ? $data['body_html'] : '');
    $faq    = isset($data['faq']) && is_array($data['faq']) ? $data['faq'] : array();
    $imgP   = (string)(isset($data['image_prompt']) ? $data['image_prompt'] : '');
    $nodash = function($s){ return str_replace(array("\xE2\x80\x94", "\xE2\x80\x93"), "-", (string)$s); };
    $title = $nodash($title); $mTitle = $nodash($mTitle); $mDesc = $nodash($mDesc); $body = $nodash($body); $imgP = $nodash($imgP);
    foreach ($faq as $fi => $f) { if (isset($f['q'])) $faq[$fi]['q'] = $nodash($f['q']); if (isset($f['a'])) $faq[$fi]['a'] = $nodash($f['a']); }
    $jsonld = articles_build_jsonld($title, $mDesc, $domain, $slug, $faq);

    // Перезаписываем тот же черновик (ключ и статус не трогаем)
    $st = db()->prepare('UPDATE project_articles
        SET title=?, slug=?, meta_title=?, meta_desc=?, body_html=?, schema_jsonld=?, img_prompt=?
        WHERE id=? AND project_id=?');
    $st->execute(array($title, $slug, $mTitle, $mDesc, $body, $jsonld, $imgP, $id, $project_id));

    $a = articles_get($id, $project_id);
    $hay = mb_strtolower($title . ' ' . strip_tags($body), 'UTF-8');
    $hit = false;
    foreach (preg_split('/\s+/u', mb_strtolower($keyword, 'UTF-8')) as $w) {
        $w = trim($w);
        if (mb_strlen($w, 'UTF-8') >= 4 && mb_strpos($hay, $w) !== false) { $hit = true; break; }
    }
    $a['topic_warn'] = $hit ? 0 : 1;
    return $a;
}
