<?php
/**
 * Задачи SEO (канбан). Генерируются ПРАВИЛАМИ из находок обхода сайта (lib/site_crawl.php),
 * без обращения к ИИ — значит бесплатно. Каждая задача привязана к конкретной странице и типу
 * проблемы. Приоритет = грубость ошибки. Колонки: план → в работе → выполнено → завершено (+архив).
 * При переносе в «выполнено» страница перепроверяется: исправлено → «завершено», нет → остаётся.
 */
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/../api/seo_engine.php';
require_once __DIR__ . '/site_audit.php'; // sa_page_signals, ua_chrome, ensure_utf8
require_once __DIR__ . '/site_crawl.php'; // crawl_redirect_target, crawl_same_page
require_once __DIR__ . '/flexbe.php';     // применение правок на сайте Flexbe

function tasks_ensure_schema() {
    static $done = false; if ($done) return;
    db()->exec("CREATE TABLE IF NOT EXISTS project_tasks (
        id INT AUTO_INCREMENT PRIMARY KEY,
        project_id INT NOT NULL,
        url VARCHAR(600) NOT NULL,
        type VARCHAR(32) NOT NULL,
        title VARCHAR(512) NOT NULL,
        detail VARCHAR(600) NULL,
        priority TINYINT NOT NULL DEFAULT 2,
        status ENUM('plan','doing','done','closed','archived') NOT NULL DEFAULT 'plan',
        recheck VARCHAR(16) NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        closed_at DATETIME NULL,
        UNIQUE KEY uq_task (project_id, url, type),
        KEY idx_proj (project_id, status)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    // detail2 — доп. поле (для дубля Title: адрес страницы-двойника)
    $col = db()->query("SELECT COUNT(*) c FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='project_tasks' AND COLUMN_NAME='detail2'")->fetch();
    if ($col && (int)$col['c'] === 0) db()->exec("ALTER TABLE project_tasks ADD COLUMN detail2 VARCHAR(600) NULL AFTER detail");
    // Колонку «Завершено» убрали: старые закрытые задачи переносим в архив (разово, идемпотентно)
    db()->exec("UPDATE project_tasks SET status='archived' WHERE status='closed'");
    $done = true;
}

// Описание типов задач: приоритет (1 высокий .. 3 низкий) и текст
function tasks_types() {
    return array(
        'broken'   => array(1, 'Страница не отвечает - почините или уберите из индексации'),
        'noindex'  => array(1, 'На странице noindex - уберите, если она должна быть в поиске'),
        'no-title' => array(1, 'Нет Title - добавьте заголовок страницы'),
        'dup-title'=> array(1, 'Дубль Title с другой страницей - сделайте уникальным'),
        'no-h1'    => array(2, 'Нет H1 - добавьте главный заголовок на странице'),
        'no-desc'  => array(2, 'Нет Description - добавьте мета-описание'),
        'multi-h1' => array(2, 'Несколько H1 - оставьте один главный заголовок'),
        'thin'     => array(3, 'Мало текста (меньше 200 слов) - добавьте полезное содержание'),
    );
}

// Собрать проблемы по странице (из строки site_crawl_pages)
function tasks_issues_for_page($p, $titleCounts) {
    $issues = array();
    $st = (int)$p['status'];
    if ($st <= 0 || $st >= 400) { $issues['broken'] = 'код ' . $st; return $issues; } // битая - остальное не смотрим
    if ((int)$p['noindex'] === 1) $issues['noindex'] = '';
    if ((int)$p['title_len'] === 0) $issues['no-title'] = '';
    else {
        $tk = mb_strtolower(trim((string)$p['title']));
        if ($tk !== '' && isset($titleCounts[$tk]) && $titleCounts[$tk] > 1) $issues['dup-title'] = (string)$p['title'];
    }
    if ((int)$p['desc_len'] === 0) $issues['no-desc'] = '';
    if ((int)$p['h1count'] === 0) $issues['no-h1'] = '';
    elseif ((int)$p['h1count'] > 1) $issues['multi-h1'] = '';
    if ((int)$p['words'] < 200) $issues['thin'] = (int)$p['words'] . ' слов';
    return $issues;
}

// Сгенерировать/обновить задачи из последнего завершённого обхода. Возвращает число активных задач.
function tasks_generate_from_crawl($project_id) {
    tasks_ensure_schema();
    crawl_ensure_schema(); // колонка redirect_to нужна для выборки ниже
    // Последний обход с обойдёнными страницами
    $c = db()->prepare("SELECT id FROM site_crawls WHERE project_id=? ORDER BY id DESC LIMIT 1");
    $c->execute(array($project_id));
    $cr = $c->fetch();
    if (!$cr) return array('error' => 'no_crawl');
    $ps = db()->prepare('SELECT url, status, title, title_len, desc_len, h1count, noindex, words, redirect_to FROM site_crawl_pages WHERE crawl_id=? AND done=1');
    $ps->execute(array($cr['id']));
    $pages = $ps->fetchAll();
    if (!$pages) return array('error' => 'no_pages');

    // Страницы-редиректы (ведут на другой адрес) исключаем: это не отдельные страницы,
    // а перенаправления. Иначе Title цели редиректа ложно попадает в «дубли Title».
    $pages = array_values(array_filter($pages, function($p){ return empty($p['redirect_to']); }));
    if (!$pages) return array('error' => 'no_pages');

    // Если Flexbe подключён - выкидываем черновики и закрытые от индексации страницы,
    // чтобы не плодить задачи по страницам, которых в поиске всё равно нет.
    $fx = tasks_flexbe_ctx($project_id);
    if ($fx) {
        $fxmap = flexbe_all_pages_map($fx['key'], $fx['siteId']);
        if (is_array($fxmap)) {
            $pages = array_values(array_filter($pages, function($p) use ($fxmap) {
                $path = flexbe_path($p['url']);
                if (!isset($fxmap[$path])) return true; // нет данных в Flexbe - оставляем
                $info = $fxmap[$path];
                if (in_array($info['status'], array('drafted','removed','deleted'), true)) return false; // черновик/снята
                if (!empty($info['noindex'])) return false; // закрыта от индексации
                return true;
            }));
            if (!$pages) return array('error' => 'no_pages');
        }
    }

    // Счётчик дублей Title + карта «заголовок → адреса страниц» (для указания двойника)
    $titleCounts = array(); $titleUrls = array();
    foreach ($pages as $p) {
        $t = mb_strtolower(trim((string)$p['title']));
        if ($t !== '') { if (!isset($titleCounts[$t])) { $titleCounts[$t]=0; $titleUrls[$t]=array(); } $titleCounts[$t]++; $titleUrls[$t][]=$p['url']; }
    }

    $types = tasks_types();
    $current = array(); // "url\0type" => [url,type,detail,detail2]
    foreach ($pages as $p) {
        foreach (tasks_issues_for_page($p, $titleCounts) as $type => $detail) {
            if (!isset($types[$type])) continue;
            $partner = '';
            if ($type === 'dup-title') {
                $tk = mb_strtolower(trim((string)$p['title']));
                foreach ((isset($titleUrls[$tk]) ? $titleUrls[$tk] : array()) as $u) { if ($u !== $p['url']) { $partner = $u; break; } }
            }
            $current[$p['url'] . "\0" . $type] = array('url'=>$p['url'], 'type'=>$type, 'detail'=>$detail, 'detail2'=>$partner);
        }
    }

    // Upsert текущих проблем
    $ins = db()->prepare('INSERT INTO project_tasks (project_id, url, type, title, detail, detail2, priority, status)
        VALUES (?,?,?,?,?,?,?,\'plan\')
        ON DUPLICATE KEY UPDATE detail=VALUES(detail), detail2=VALUES(detail2),
            priority=VALUES(priority),
            title=VALUES(title),
            status=IF(status IN (\'closed\',\'archived\'), \'plan\', status),
            recheck=IF(status IN (\'closed\',\'archived\'), NULL, recheck)');
    foreach ($current as $it) {
        $meta = $types[$it['type']];
        $title = $meta[1];
        if ($it['type']==='dup-title' && $it['detail']!=='') $title = 'Дубль Title «' . mb_substr($it['detail'],0,80) . '» - сделайте уникальным';
        if ($it['type']==='broken') $title = 'Страница не отвечает (' . $it['detail'] . ') - почините или уберите из индексации';
        $ins->execute(array($project_id, mb_substr($it['url'],0,600), $it['type'], mb_substr($title,0,500), mb_substr((string)$it['detail'],0,600), mb_substr((string)$it['detail2'],0,600), $meta[0]));
    }

    // Активные задачи (plan/doing), проблема которых исчезла → автозакрытие (исправлено вне доски)
    $act = db()->prepare("SELECT id, url, type FROM project_tasks WHERE project_id=? AND status IN ('plan','doing')");
    $act->execute(array($project_id));
    // Проблема исчезла (исправлена вне доски) → сразу в архив с датой
    $close = db()->prepare("UPDATE project_tasks SET status='archived', recheck='fixed', closed_at=NOW() WHERE id=?");
    foreach ($act->fetchAll() as $t) {
        if (!isset($current[$t['url'] . "\0" . $t['type']])) $close->execute(array($t['id']));
    }
    return array('ok' => true);
}

// Оставить в «завершено» последние 10, остальные в архив
function tasks_trim_closed($project_id) {
    $st = db()->prepare("SELECT id FROM project_tasks WHERE project_id=? AND status='closed' ORDER BY closed_at DESC, id DESC");
    $st->execute(array($project_id));
    $ids = array();
    foreach ($st->fetchAll() as $r) $ids[] = (int)$r['id'];
    if (count($ids) > 10) {
        $arch = array_slice($ids, 10);
        $in = implode(',', array_fill(0, count($arch), '?'));
        $q = db()->prepare("UPDATE project_tasks SET status='archived' WHERE id IN ($in)");
        $q->execute($arch);
    }
}

// Список задач по колонкам
function tasks_board($project_id) {
    tasks_ensure_schema();
    $all = db()->prepare("SELECT id, url, type, title, detail, detail2, priority, status, recheck, closed_at
                          FROM project_tasks WHERE project_id=? AND status IN ('plan','doing','done')
                          ORDER BY priority ASC, id ASC");
    $all->execute(array($project_id));
    $cols = array('plan'=>array(), 'doing'=>array(), 'done'=>array());
    foreach ($all->fetchAll() as $t) { if (isset($cols[$t['status']])) $cols[$t['status']][] = $t; }
    $ac = db()->prepare("SELECT COUNT(*) c FROM project_tasks WHERE project_id=? AND status='archived'");
    $ac->execute(array($project_id));
    return array('columns' => $cols, 'archived' => (int)$ac->fetch()['c']);
}

// Список архивных (завершённых) задач с датами, свежие сверху.
function tasks_archived($project_id) {
    tasks_ensure_schema();
    $st = db()->prepare("SELECT id, url, type, title, detail, priority, recheck, closed_at
                         FROM project_tasks WHERE project_id=? AND status='archived'
                         ORDER BY closed_at DESC, id DESC LIMIT 300");
    $st->execute(array($project_id));
    return array('items' => $st->fetchAll());
}

function tasks_get($project_id, $id) {
    tasks_ensure_schema();
    $st = db()->prepare('SELECT * FROM project_tasks WHERE id=? AND project_id=?');
    $st->execute(array($id, $project_id));
    return $st->fetch();
}

// Перепроверить страницу задачи: исправлена ли проблема. Возвращает true/false.
function tasks_check_fixed($task) {
    $r = fetch_page($task['url'], ua_chrome(), 9000);
    $st = (int)$r['status'];
    if ($task['type'] === 'broken') return ($st > 0 && $st < 400);
    if ($st <= 0 || $st >= 400 || !$r['body']) return false; // страница недоступна - не исправлено
    $html = ensure_utf8($r['body'], $r['headers']);
    $s = sa_page_signals($html, $task['url']);
    switch ($task['type']) {
        case 'noindex':  return empty($s['noindex']);
        case 'no-title': return mb_strlen((string)$s['title']) > 0;
        case 'no-desc':  return mb_strlen((string)$s['desc']) > 0;
        case 'no-h1':    return (int)$s['h1count'] >= 1;
        case 'multi-h1': return (int)$s['h1count'] <= 1;
        case 'thin':     return (int)$s['words'] >= 200;
        case 'dup-title':
            // Исправлено, если Title непустой и отличается от прежнего дубля
            $cur = trim((string)$s['title']);
            return $cur !== '' && mb_strtolower($cur) !== mb_strtolower(trim((string)$task['detail']));
    }
    return false;
}

// Подготовить исправление через DeepSeek: по содержимому страницы предложить Title/Description/H1/структуру.
// Возвращает ['suggestion'=>текст] или ['error'=>...]. Доступно не для всех типов (битые/noindex правятся руками).
function tasks_fix($project_id, $id, $cfg) {
    tasks_ensure_schema();
    if (empty($cfg['DEEPSEEK_API_KEY'])) return array('error' => 'no_ai_key');
    $t = tasks_get($project_id, $id);
    if (!$t) return array('error' => 'not_found');
    $aiTypes = array('no-title','dup-title','no-desc','no-h1','multi-h1','thin');
    if (!in_array($t['type'], $aiTypes, true)) return array('error' => 'manual_only');

    $r = fetch_page($t['url'], ua_chrome(), 9000);
    if ((int)$r['status'] <= 0 || (int)$r['status'] >= 400 || !$r['body']) return array('error' => 'page_unavailable');
    $html = ensure_utf8($r['body'], $r['headers']);
    $ctx = extract_page_context($html, $t['url']);
    // Текст страницы (без скриптов/навигации) для контекста
    $txt = preg_replace('/<script[\s\S]*?<\/script>/i', ' ', $html);
    $txt = preg_replace('/<style[\s\S]*?<\/style>/i', ' ', $txt);
    $txt = preg_replace('/<(nav|header|footer)[\s\S]*?<\/\1>/i', ' ', $txt);
    $txt = trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($txt), ENT_QUOTES, 'UTF-8')));
    $txt = mb_substr($txt, 0, 1800);

    $cur = "Текущий Title: «" . (string)$ctx['title'] . "».\nТекущий H1: «" . (string)$ctx['h1'] . "».\nСодержание страницы (фрагмент): " . $txt;
    $base = "Ты SEO-специалист. Страница сайта: " . $t['url'] . "\n" . $cur . "\n\nПиши по-русски, без воды, обычный дефис (не длинное тире).\n\n";
    switch ($t['type']) {
        case 'no-title':
            $p = $base . "У страницы нет Title. Предложи 3 варианта уникального SEO-Title длиной 50-60 символов, по сути страницы. Выведи списком, без пояснений."; break;
        case 'dup-title':
            $dup = (string)$t['detail']; $partner = (string)$t['detail2'];
            $p = $base . "Title этой страницы совпадает с другой страницей (" . $partner . "), заголовок-дубль: «" . $dup . "». Предложи 3 варианта НОВОГО уникального Title 50-60 символов именно для этой страницы, чтобы он отличался от дубля и точно отражал её содержание. Выведи списком, без пояснений."; break;
        case 'no-desc':
            $p = $base . "У страницы нет meta description. Предложи 2 варианта description длиной 120-160 символов с сутью страницы и мягким призывом. Выведи списком."; break;
        case 'no-h1':
            $p = $base . "На странице нет H1. Предложи 2 варианта заголовка H1, отражающего тему страницы. Выведи списком."; break;
        case 'multi-h1':
            $p = $base . "На странице несколько H1 - это ошибка. Предложи один главный H1 для этой страницы и коротко укажи, что остальные заголовки нужно сделать H2/H3."; break;
        case 'thin':
            $p = $base . "На странице мало текста. Предложи план расширения: 4-6 подзаголовков H2 по теме страницы и один готовый вводный абзац (2-3 предложения). Это черновик для дополнения контента."; break;
        default: return array('error' => 'manual_only');
    }
    try { $raw = call_deepseek($p, $cfg['DEEPSEEK_API_KEY'], 800); }
    catch (Exception $e) { return array('error' => 'ai_failed'); }
    $raw = preg_replace('/^```[a-zA-Z]*\s*/', '', (string)$raw);
    $raw = preg_replace('/\s*```$/', '', $raw);
    $raw = str_replace(array("\xE2\x80\x94", "\xE2\x80\x93"), "-", trim($raw));
    if ($raw === '') return array('error' => 'empty');
    return array('suggestion' => $raw);
}

// Применить правку к странице через Flexbe. $field: title|description|noindex. После записи — автоперепроверка.
function tasks_apply($project_id, $id, $field, $value) {
    tasks_ensure_schema();
    $t = tasks_get($project_id, $id);
    if (!$t) return array('error' => 'not_found');
    $ints = project_integrations($project_id);
    if (empty($ints['flexbe']['access_token']) || empty($ints['flexbe']['ext_id'])) return array('error' => 'flexbe_not_connected');
    $key = $ints['flexbe']['access_token'];
    $siteId = (int)$ints['flexbe']['ext_id'];

    $page = flexbe_find_page($key, $siteId, $t['url']);
    if (!$page || empty($page['id'])) return array('error' => 'page_not_found');

    $patch = array();
    if ($field === 'title') { $v = trim((string)$value); if ($v === '') return array('error'=>'empty_value'); $patch['title'] = mb_substr($v, 0, 200); }
    elseif ($field === 'description') { $v = trim((string)$value); if ($v === '') return array('error'=>'empty_value'); $patch['description'] = mb_substr($v, 0, 1000); }
    elseif ($field === 'noindex') { $patch['noindex'] = false; }
    else return array('error' => 'bad_field');

    $r = flexbe_update_meta($key, $siteId, (int)$page['id'], $patch);
    if (isset($r['error'])) return $r;

    // Автоперепроверка и, если исправлено, закрываем задачу
    $fixed = false;
    try { $fixed = tasks_check_fixed($t); } catch (Throwable $e) {}
    if ($fixed) {
        db()->prepare("UPDATE project_tasks SET status='closed', recheck='fixed', closed_at=NOW() WHERE id=?")->execute(array($id));
        tasks_trim_closed($project_id);
    }
    return array('ok' => true, 'applied' => $field, 'fixed' => $fixed ? 1 : 0);
}

// Контекст Flexbe проекта или null.
function tasks_flexbe_ctx($project_id) {
    $ints = project_integrations($project_id);
    if (empty($ints['flexbe']['access_token']) || empty($ints['flexbe']['ext_id'])) return null;
    return array('key' => $ints['flexbe']['access_token'], 'siteId' => (int)$ints['flexbe']['ext_id']);
}

// Похож ли адрес на копию/черновик/служебную страницу (по слагу).
function tasks_is_copy_slug($url) {
    $p = rtrim((string)parse_url($url, PHP_URL_PATH), '/');
    if ($p === '') return false;
    if (preg_match('~(_copy\d*|_old\d*|_test\d*|_rs|_draft|copy\d*|old\d*)$~i', $p)) return true;
    if (preg_match('~/\d{5,}$~', $p)) return true; // системный числовой слаг вида /1333754
    return false;
}

// Разобрать задачу «дубль Title»: собрать все страницы с таким Title, их статусы (живьём из Flexbe)
// и выдать вердикт с рекомендацией. Возвращает структуру для модалки «Разобрать».
function tasks_analyze($project_id, $id) {
    tasks_ensure_schema();
    crawl_ensure_schema(); // гарантируем наличие колонки redirect_to в site_crawl_pages
    $t = tasks_get($project_id, $id);
    if (!$t) return array('error' => 'not_found');
    if ($t['type'] !== 'dup-title') return array('error' => 'only_dup');

    $dupTitle = mb_strtolower(trim((string)$t['detail']));
    // Все страницы из последнего обхода с этим Title
    $pagesByUrl = array();
    $c = db()->prepare("SELECT id FROM site_crawls WHERE project_id=? ORDER BY id DESC LIMIT 1");
    $c->execute(array($project_id));
    $cr = $c->fetch();
    if ($cr) {
        $ps = db()->prepare('SELECT url, status, title, redirect_to FROM site_crawl_pages WHERE crawl_id=? AND done=1');
        $ps->execute(array($cr['id']));
        foreach ($ps->fetchAll() as $p) {
            if ($dupTitle !== '' && mb_strtolower(trim((string)$p['title'])) === $dupTitle) $pagesByUrl[$p['url']] = $p;
        }
    }
    // Текущая и партнёр обязательно в наборе
    if (!isset($pagesByUrl[$t['url']])) $pagesByUrl[$t['url']] = array('url'=>$t['url'], 'status'=>null, 'title'=>$t['detail']);
    if (!empty($t['detail2']) && !isset($pagesByUrl[$t['detail2']])) $pagesByUrl[$t['detail2']] = array('url'=>$t['detail2'], 'status'=>null, 'title'=>$t['detail']);

    $fx = tasks_flexbe_ctx($project_id);
    $enrich = function($url, $row) use ($fx) {
        $o = array('url'=>$url, 'title'=>(string)$row['title'], 'httpStatus'=>isset($row['status'])?(int)$row['status']:null,
                   'fxStatus'=>null, 'metaTitle'=>null, 'name'=>null, 'pageId'=>null, 'fromMeta'=>null, 'isCopy'=>tasks_is_copy_slug($url),
                   'redirect'=>'');
        // Редирект: берём из обхода, а если не записан (старый обход) - проверяем живьём без следования
        $redir = isset($row['redirect_to']) ? (string)$row['redirect_to'] : '';
        if ($redir === '') {
            $rt = crawl_redirect_target($url);
            if (!empty($rt['to']) && !crawl_same_page($url, $rt['to'])) $redir = $rt['to'];
        }
        if ($redir !== '') { $o['redirect'] = $redir; $o['title'] = ''; }
        if ($fx) {
            $pg = flexbe_find_page($fx['key'], $fx['siteId'], $url);
            if ($pg) {
                $o['fxStatus'] = isset($pg['status']) ? $pg['status'] : null;
                $o['pageId']   = isset($pg['id']) ? (int)$pg['id'] : null;
                $o['name']     = isset($pg['name']) ? (string)$pg['name'] : null;
                $mt = isset($pg['meta']['title']) ? (string)$pg['meta']['title'] : '';
                $o['metaTitle'] = $mt;
                $o['fromMeta']  = ($mt !== '');
                if ($o['title'] === '') $o['title'] = ($mt !== '' ? $mt : (string)$o['name']);
            }
        }
        return $o;
    };
    $current = $enrich($t['url'], $pagesByUrl[$t['url']]);
    $dups = array();
    foreach ($pagesByUrl as $url => $row) { if ($url === $t['url']) continue; $dups[] = $enrich($url, $row); }

    return array('ok'=>true, 'type'=>'dup-title', 'flexbe'=>(bool)$fx,
                 'current'=>$current, 'dups'=>$dups, 'verdict'=>tasks_dup_verdict($current, $dups, (bool)$fx));
}

// Вердикт по дублю Title: что именно за дубли и что рекомендуем.
function tasks_dup_verdict($current, $dups, $hasFx) {
    // Редиректы - это не дубли, а перенаправления. Отделяем их от настоящих двойников.
    $redirDups = array_values(array_filter($dups, function($x){ return !empty($x['redirect']); }));
    $realDups  = array_values(array_filter($dups, function($x){ return empty($x['redirect']); }));
    if (count($redirDups) > 0 && count($realDups) === 0) {
        return array('code'=>'dup_is_redirect', 'text'=>'Двойник - это не отдельная страница, а редирект (перенаправление) на другой адрес. В индекс он не попадает, Title повторяется только из-за переадресации. Это НЕ ошибка, менять ничего не нужно.');
    }
    // Дальше рассматриваем только настоящие двойники
    $dups = $realDups;
    if (count($dups) === 0) {
        return array('code'=>'no_dup', 'text'=>'Настоящих двойников с таким Title не найдено (остальные совпадения - редиректы или служебные адреса). Менять ничего не нужно.');
    }
    if (!$hasFx) {
        return array('code'=>'need_flexbe', 'text'=>'Flexbe не подключён, статус страниц (опубликована или черновик) неизвестен. Если дубль - это старая или черновая страница, Title основной менять не нужно. Подключите Flexbe в настройках проекта, чтобы видеть точный статус и применять правки в один клик.');
    }
    $isPub    = function($x){ return $x['fxStatus'] === 'published'; };
    $isHidden = function($x){ return in_array($x['fxStatus'], array('drafted','removed','deleted'), true); };
    $pubDups    = array_values(array_filter($dups, $isPub));
    $hiddenDups = array_values(array_filter($dups, $isHidden));

    if (count($dups) > 0 && count($hiddenDups) === count($dups)) {
        return array('code'=>'dup_is_draft', 'text'=>'Все двойники - черновики или снятые с публикации страницы, в индекс они не попадают. Title этой страницы менять НЕ нужно. По желанию можно удалить двойники или оставить их черновиками.');
    }
    if ($current['isCopy'] && count($pubDups) > 0) {
        return array('code'=>'this_is_copy', 'text'=>'Похоже, это сама копия (служебный или временный адрес), а основная страница опубликована. Рекомендую поставить 301 с этой страницы на основную или скрыть её из индекса. Title основной не трогаем.');
    }
    $copyPub = array_values(array_filter($pubDups, function($x){ return $x['isCopy']; }));
    if (count($copyPub) > 0) {
        return array('code'=>'dup_is_copy', 'text'=>'Двойник - это опубликованная копия. Рекомендую 301 с копии на эту страницу или скрыть копию из индекса. Title этой страницы оставляем как есть.');
    }
    if (count($pubDups) > 0) {
        return array('code'=>'both_live', 'text'=>'Обе страницы опубликованы и, похоже, разные по смыслу. Сделайте Title уникальным хотя бы у одной, лучше у обеих.');
    }
    return array('code'=>'unknown', 'text'=>'Не получилось однозначно определить картину - посмотрите страницы вручную по ссылкам ниже.');
}

// Применить действие из панели «Разобрать». $op: set_title|noindex|unpublish|delete|redirect.
// $url - над какой страницей действуем (пусто = текущая страница задачи).
function tasks_resolve($project_id, $id, $op, $url, $value) {
    tasks_ensure_schema();
    $t = tasks_get($project_id, $id);
    if (!$t) return array('error' => 'not_found');
    $fx = tasks_flexbe_ctx($project_id);
    if (!$fx) return array('error' => 'flexbe_not_connected');
    $url = trim((string)$url); if ($url === '') $url = $t['url'];

    if ($op === 'redirect') {
        // 301 с двойника ($url) на основную страницу задачи
        $from = flexbe_path($url); $to = flexbe_path($t['url']);
        if ($from === $to) return array('error' => 'same_page');
        $r = flexbe_create_redirect($fx['key'], $fx['siteId'], $from, $to);
        if (isset($r['error'])) return $r;
        // Редирект считаем решающим проблему дубля
        tasks_close_fixed($project_id, $id);
        return array('ok'=>true, 'op'=>$op, 'done'=>1, 'board'=>tasks_board($project_id));
    }

    $page = flexbe_find_page($fx['key'], $fx['siteId'], $url);
    if (!$page || empty($page['id'])) return array('error' => 'page_not_found');
    $pid = (int)$page['id'];

    if ($op === 'set_title') {
        $v = trim((string)$value); if ($v === '') return array('error' => 'empty_value');
        $r = flexbe_update_meta($fx['key'], $fx['siteId'], $pid, array('title' => mb_substr($v, 0, 200)));
    } elseif ($op === 'noindex') {
        $r = flexbe_update_meta($fx['key'], $fx['siteId'], $pid, array('noindex' => true));
    } elseif ($op === 'unpublish') {
        $r = flexbe_set_status($fx['key'], $fx['siteId'], $pid, 'drafted');
    } elseif ($op === 'delete') {
        $r = flexbe_delete_page($fx['key'], $fx['siteId'], $pid);
    } else {
        return array('error' => 'bad_op');
    }
    if (isset($r['error'])) return $r;

    // Решена ли проблема дубля
    $done = false;
    if ($op === 'set_title') {
        try { $done = tasks_dup_titles_differ($t, $url); } catch (Throwable $e) {}
    } else {
        // noindex/unpublish/delete убирают двойник из индекса намеренно
        $done = true;
    }
    if ($done) tasks_close_fixed($project_id, $id);
    return array('ok'=>true, 'op'=>$op, 'done'=>$done?1:0, 'board'=>tasks_board($project_id));
}

// Закрыть задачу как исправленную.
function tasks_close_fixed($project_id, $id) {
    db()->prepare("UPDATE project_tasks SET status='closed', recheck='fixed', closed_at=NOW() WHERE id=?")->execute(array($id));
    tasks_trim_closed($project_id);
}

// Отличается ли теперь Title текущей страницы от двойника (после правки Title у одной из них).
function tasks_dup_titles_differ($task, $editedUrl) {
    $ra = fetch_page($task['url'], ua_chrome(), 9000);
    if ((int)$ra['status'] <= 0 || (int)$ra['status'] >= 400 || !$ra['body']) return false;
    $ta = trim((string)sa_page_signals(ensure_utf8($ra['body'], $ra['headers']), $task['url'])['title']);
    if ($ta === '') return false;
    if ($editedUrl === $task['url']) return mb_strtolower($ta) !== mb_strtolower(trim((string)$task['detail']));
    // Правили двойник
    $rb = fetch_page($editedUrl, ua_chrome(), 9000);
    if ((int)$rb['status'] <= 0 || (int)$rb['status'] >= 300 || !$rb['body']) return true;
    $tb = trim((string)sa_page_signals(ensure_utf8($rb['body'], $rb['headers']), $editedUrl)['title']);
    if ($tb === '') return true;
    return mb_strtolower($tb) !== mb_strtolower($ta);
}

// Переместить задачу. Для 'done' делаем автоперепроверку: исправлено → 'closed', нет → остаётся в 'done' (recheck=failed).
function tasks_move($project_id, $id, $status) {
    tasks_ensure_schema();
    $allowed = array('plan','doing','done','archived');
    if (!in_array($status, $allowed, true)) return array('error' => 'bad_status');
    $t = tasks_get($project_id, $id);
    if (!$t) return array('error' => 'not_found');

    if ($status === 'done') {
        // Перенос в «Выполнено» запускает автоперепроверку: исправлено → улетает в Архив с датой,
        // не исправлено → остаётся в «Выполнено» с пометкой.
        $fixed = tasks_check_fixed($t);
        if ($fixed) {
            db()->prepare("UPDATE project_tasks SET status='archived', recheck='fixed', closed_at=NOW() WHERE id=?")->execute(array($id));
        } else {
            db()->prepare("UPDATE project_tasks SET status='done', recheck='failed' WHERE id=?")->execute(array($id));
        }
        $t2 = tasks_get($project_id, $id);
        $t2['fixed'] = $fixed ? 1 : 0;
        return array('ok' => true, 'task' => $t2);
    }
    // Прочие колонки - просто меняем статус (в архив вручную тоже можно)
    $closed = ($status === 'archived') ? ', closed_at=NOW()' : '';
    db()->prepare("UPDATE project_tasks SET status=?, recheck=NULL $closed WHERE id=? AND project_id=?")->execute(array($status, $id, $project_id));
    return array('ok' => true, 'task' => tasks_get($project_id, $id));
}
