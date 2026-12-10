<?php
/**
 * Аккуратный обход всех страниц сайта по списку из Метрики.
 * Список реальных страниц берём из Метрики (ym:pv:URL), нормализуем (без query/fragment,
 * только хост проекта, без файлов), затем обходим порциями (батчами) с паузой между
 * запросами, чтобы не нагружать сайт. Прогресс хранится в БД, фронт идёт по шагам.
 *
 * Зависит от seo_engine.php (fetch_page, ensure_utf8) и site_audit.php (sa_page_signals, sa_is_internal).
 */
require_once __DIR__ . '/../api/seo_engine.php';
require_once __DIR__ . '/site_audit.php';
require_once __DIR__ . '/yandex.php';

function crawl_ensure_schema() {
    static $done = false; if ($done) return;
    db()->exec("CREATE TABLE IF NOT EXISTS site_crawls (
        id INT AUTO_INCREMENT PRIMARY KEY,
        project_id INT NOT NULL,
        domain VARCHAR(190) NULL,
        status ENUM('running','done','error') NOT NULL DEFAULT 'running',
        total INT NOT NULL DEFAULT 0,
        done INT NOT NULL DEFAULT 0,
        min_pv INT NOT NULL DEFAULT 2,
        error VARCHAR(255) NULL,
        started_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        finished_at DATETIME NULL,
        KEY idx_proj (project_id, id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    db()->exec("CREATE TABLE IF NOT EXISTS site_crawl_pages (
        id INT AUTO_INCREMENT PRIMARY KEY,
        crawl_id INT NOT NULL,
        url VARCHAR(600) NOT NULL,
        pv INT NOT NULL DEFAULT 0,
        done TINYINT NOT NULL DEFAULT 0,
        status SMALLINT NULL,
        title VARCHAR(512) NULL,
        title_len SMALLINT NULL,
        desc_len SMALLINT NULL,
        h1 VARCHAR(512) NULL,
        h1count SMALLINT NULL,
        words INT NULL,
        noindex TINYINT NULL,
        canonical VARCHAR(600) NULL,
        redirect_to VARCHAR(600) NULL,
        KEY idx_crawl (crawl_id, done)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    // Самолечащаяся миграция: колонка редиректа (для таблиц, созданных до её появления)
    $col = db()->query("SELECT COUNT(*) c FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='site_crawl_pages' AND COLUMN_NAME='redirect_to'")->fetch();
    if (!$col || (int)$col['c'] === 0) { @db()->exec("ALTER TABLE site_crawl_pages ADD COLUMN redirect_to VARCHAR(600) NULL"); }
    $done = true;
}

// Две ссылки ведут на одну и ту же страницу? (игнорируем схему, www, хвостовой слэш, query/fragment)
function crawl_same_page($a, $b) {
    $k = function($u) { return strtolower(preg_replace('#^https?://(www\.)?#i', '', rtrim(preg_replace('/[?#].*$/', '', (string)$u), '/'))); };
    return $k($a) === $k($b);
}

// Куда ведёт редирект (без следования). Возвращает ['status'=>код, 'to'=>абсолютный адрес цели или ''].
function crawl_redirect_target($url) {
    $ch = curl_init($url);
    curl_setopt_array($ch, array(
        CURLOPT_NOBODY => true,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 8,
        CURLOPT_CONNECTTIMEOUT => 6,
        CURLOPT_USERAGENT => ua_chrome(),
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_SSL_VERIFYHOST => false,
    ));
    curl_exec($ch);
    $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $loc = (string)curl_getinfo($ch, CURLINFO_REDIRECT_URL);
    unset($ch);
    $to = ($status >= 300 && $status < 400 && $loc !== '') ? $loc : '';
    return array('status' => $status, 'to' => $to);
}

// Нормализация URL для списка обхода: без fragment/query, без хвостового слэша
function crawl_norm_url($u) {
    $u = preg_replace('/#.*$/', '', (string)$u);
    $u = preg_replace('/\?.*$/', '', $u);
    $u = rtrim($u, '/');
    return $u;
}

// Собрать список страниц сайта из Метрики (только хост проекта, нормализованные, без файлов).
// Возвращает массив ['url'=>..,'pv'=>..], отсортированный по просмотрам.
function crawl_build_urls($token, $counter, $host_no_www, $min_pv = 2, $cap = 1500) {
    $params = array(
        'ids'        => $counter,
        'metrics'    => 'ym:pv:pageviews',
        'dimensions' => 'ym:pv:URL',
        'sort'       => '-ym:pv:pageviews',
        'date1'      => date('Y-m-d', strtotime('-365 days')),
        'date2'      => date('Y-m-d'),
        'limit'      => 5000,
        'accuracy'   => 'full',
    );
    $sturl = 'https://api-metrika.yandex.net/stat/v1/data?' . http_build_query($params);
    $r = yandex_api_get($sturl, $token);
    // Метрика изредка отдаёт разовый 400 - одна повторная попытка
    if (isset($r['error']) && $r['error'] === 'http_400') { usleep(500000); $r = yandex_api_get($sturl, $token); }
    if (isset($r['error'])) return array('error' => $r['error']);
    $agg = array();
    foreach (isset($r['data']) ? $r['data'] : array() as $row) {
        $u = isset($row['dimensions'][0]['name']) ? $row['dimensions'][0]['name'] : '';
        $pv = isset($row['metrics'][0]) ? (int)round($row['metrics'][0]) : 0;
        if ($u === '') continue;
        // Только http(s)-страницы нужного хоста
        if (!preg_match('#^https?://#i', $u)) { if (strpos($u, '/') === 0) $u = 'https://' . $host_no_www . $u; else continue; }
        $h = parse_url($u, PHP_URL_HOST); if (!$h) continue;
        $h = preg_replace('/^www\./', '', strtolower($h));
        if ($h !== $host_no_www) continue; // чужой хост (напр. кабинет на поддомене) не трогаем
        // Пропускаем файлы
        $path = parse_url($u, PHP_URL_PATH) ?: '/';
        if (preg_match('/\.(jpe?g|png|gif|webp|svg|ico|pdf|docx?|xlsx?|pptx?|zip|rar|7z|mp4|mp3|avi|css|js|json|xml|rss)$/i', $path)) continue;
        $n = crawl_norm_url($u);
        if ($n === '' ) $n = 'https://' . $host_no_www;
        if (!isset($agg[$n])) $agg[$n] = 0;
        $agg[$n] += $pv;
    }
    // Фильтр по минимальным просмотрам + сортировка + ограничение
    $list = array();
    foreach ($agg as $u => $pv) { if ($pv >= $min_pv) $list[] = array('url' => $u, 'pv' => $pv); }
    usort($list, function($a, $b){ return $b['pv'] - $a['pv']; });
    if (count($list) > $cap) $list = array_slice($list, 0, $cap);
    return array('urls' => $list, 'raw_total' => isset($r['total_rows']) ? (int)$r['total_rows'] : count($agg));
}

// Запустить обход: строим список и создаём сессию. Возвращает ['crawl_id','total'] или ['error'].
function crawl_start($project_id, $domain, $token, $counter, $min_pv = 2, $cap = 1500) {
    crawl_ensure_schema();
    $host = preg_replace('/^www\./', '', strtolower((string)$domain));
    if ($host === '' || strpos($host, '.') === false) return array('error' => 'no_domain');
    $b = crawl_build_urls($token, $counter, $host, $min_pv, $cap);
    if (isset($b['error'])) return array('error' => $b['error']);
    if (empty($b['urls'])) return array('error' => 'no_pages');
    // Закрываем прежние незавершённые сессии проекта
    db()->prepare("UPDATE site_crawls SET status='done', finished_at=NOW() WHERE project_id=? AND status='running'")->execute(array($project_id));
    $st = db()->prepare('INSERT INTO site_crawls (project_id, domain, status, total, done, min_pv) VALUES (?,?,?,?,0,?)');
    $st->execute(array($project_id, $host, 'running', count($b['urls']), $min_pv));
    $cid = (int)db()->lastInsertId();
    $ins = db()->prepare('INSERT INTO site_crawl_pages (crawl_id, url, pv) VALUES (?,?,?)');
    foreach ($b['urls'] as $it) $ins->execute(array($cid, mb_substr($it['url'], 0, 600), $it['pv']));
    return array('crawl_id' => $cid, 'total' => count($b['urls']), 'raw_total' => $b['raw_total']);
}

// Обойти очередную порцию страниц. Возвращает прогресс.
function crawl_step($project_id, $crawl_id, $batch = 20) {
    crawl_ensure_schema();
    $c = db()->prepare('SELECT * FROM site_crawls WHERE id=? AND project_id=?');
    $c->execute(array($crawl_id, $project_id));
    $cr = $c->fetch();
    if (!$cr) return array('error' => 'not_found');
    if ($cr['status'] !== 'running') return array('finished' => true, 'done' => (int)$cr['done'], 'total' => (int)$cr['total']);

    $sel = db()->prepare('SELECT id, url FROM site_crawl_pages WHERE crawl_id=? AND done=0 ORDER BY pv DESC LIMIT ?');
    $sel->bindValue(1, $crawl_id, PDO::PARAM_INT);
    $sel->bindValue(2, (int)$batch, PDO::PARAM_INT);
    $sel->execute();
    $rows = $sel->fetchAll();

    $upd = db()->prepare('UPDATE site_crawl_pages SET done=1, status=?, title=?, title_len=?, desc_len=?, h1=?, h1count=?, words=?, noindex=?, canonical=?, redirect_to=? WHERE id=?');
    $t0 = microtime(true);
    foreach ($rows as $p) {
        $r = fetch_page($p['url'], ua_chrome(), 9000);
        $status = (int)$r['status'];
        // Редирект на ДРУГУЮ страницу - это не отдельная страница, а перенаправление.
        // Такие не считаем за контент (иначе Title цели ложно попадает в «дубли»).
        $redir = (!empty($r['redirected']) && !empty($r['final_url']) && !crawl_same_page($p['url'], $r['final_url'])) ? $r['final_url'] : '';
        if ($redir !== '') {
            // Сохраняем как редирект: без Title/контента, чтобы не плодить ложные задачи
            $upd->execute(array($status, '', 0, 0, '', 0, 0, 0, '', mb_substr($redir, 0, 600), $p['id']));
        } elseif ($status <= 0 || $status >= 400 || !$r['body']) {
            $upd->execute(array($status, '', 0, 0, '', 0, 0, 0, '', '', $p['id']));
        } else {
            $html = ensure_utf8($r['body'], $r['headers']);
            $sig = sa_page_signals($html, $p['url']);
            $upd->execute(array(
                $status,
                mb_substr((string)$sig['title'], 0, 500), mb_strlen((string)$sig['title']),
                mb_strlen((string)$sig['desc']),
                mb_substr((string)$sig['h1'], 0, 500), (int)$sig['h1count'],
                (int)$sig['words'], !empty($sig['noindex']) ? 1 : 0,
                mb_substr((string)$sig['canonical'], 0, 600), '', $p['id']
            ));
        }
        usleep(350000); // 0.35с вежливая пауза между страницами
        if (microtime(true) - $t0 > 55) break; // бюджет запроса
    }
    // Обновляем счётчик done
    $dn = db()->prepare('SELECT COUNT(*) c FROM site_crawl_pages WHERE crawl_id=? AND done=1');
    $dn->execute(array($crawl_id)); $done = (int)$dn->fetch()['c'];
    $finished = ($done >= (int)$cr['total']);
    if ($finished) {
        db()->prepare("UPDATE site_crawls SET status='done', done=?, finished_at=NOW() WHERE id=?")->execute(array($done, $crawl_id));
    } else {
        db()->prepare('UPDATE site_crawls SET done=? WHERE id=?')->execute(array($done, $crawl_id));
    }
    return array('done' => $done, 'total' => (int)$cr['total'], 'finished' => $finished);
}

// Лёгкая оценка страницы по сигналам обхода (0..100) или null, если страницу оценивать не нужно.
// Это предварительная оценка «по обходу»: только on-page факторы. Полная (по кнопке «Проверить»)
// учитывает больше (robots, sitemap, микроразметка, ИИ-поиск) и перезаписывает её.
function crawl_signal_score($status, $title_len, $desc_len, $h1count, $words, $noindex, $redirect_to) {
    // Редиректы и битые/недоступные не оцениваем - это не самостоятельная страница
    if ($redirect_to !== '' && $redirect_to !== null) return null;
    $st = (int)$status;
    if ($st <= 0 || $st >= 400) return null;
    if ((int)$noindex === 1) return null; // страница намеренно скрыта из индекса
    $s = 100;
    $tl = (int)$title_len; $dl = (int)$desc_len; $h1 = (int)$h1count; $w = (int)$words;
    // Title
    if ($tl === 0) $s -= 25; elseif ($tl < 10 || $tl > 70) $s -= 8;
    // Description
    if ($dl === 0) $s -= 20; elseif ($dl < 50 || $dl > 160) $s -= 6;
    // H1
    if ($h1 === 0) $s -= 15; elseif ($h1 > 1) $s -= 8;
    // Объём текста
    if ($w < 200) $s -= 15; elseif ($w < 350) $s -= 6;
    if ($s < 0) $s = 0; if ($s > 100) $s = 100;
    return $s;
}

// Оценки страниц по последнему завершённому обходу: нормализованный URL (без схемы/www/слэша) => балл.
// Используется как предварительная оценка на вкладке «Страницы», пока нет полного аудита.
function crawl_page_scores($project_id) {
    crawl_ensure_schema();
    $norm = function($u) { return strtolower(preg_replace('#^https?://(www\.)?#i', '', rtrim(preg_replace('/[?#].*$/', '', (string)$u), '/'))); };
    $c = db()->prepare("SELECT id FROM site_crawls WHERE project_id=? AND status='done' ORDER BY id DESC LIMIT 1");
    $c->execute(array($project_id));
    $cr = $c->fetch();
    if (!$cr) return array();
    $ps = db()->prepare('SELECT url, status, title_len, desc_len, h1count, words, noindex, redirect_to FROM site_crawl_pages WHERE crawl_id=? AND done=1');
    $ps->execute(array($cr['id']));
    $out = array();
    foreach ($ps->fetchAll() as $p) {
        $sc = crawl_signal_score($p['status'], $p['title_len'], $p['desc_len'], $p['h1count'], $p['words'], $p['noindex'], $p['redirect_to']);
        if ($sc === null) continue;
        $out[$norm($p['url'])] = $sc;
    }
    return $out;
}

// Предварительный балл проекта по последнему завершённому обходу: среднее по страницам.
// Возвращает int 0..100 или null (если обхода нет или нет оценённых страниц).
function crawl_project_score($project_id) {
    $scores = crawl_page_scores($project_id);
    if (!$scores) return null;
    return (int)round(array_sum($scores) / count($scores));
}

// Последняя сессия обхода проекта + сводка по проблемам
function crawl_latest($project_id) {
    crawl_ensure_schema();
    $c = db()->prepare('SELECT * FROM site_crawls WHERE project_id=? ORDER BY id DESC LIMIT 1');
    $c->execute(array($project_id));
    $cr = $c->fetch();
    if (!$cr) return array('exists' => false);
    $out = array('exists' => true, 'crawl_id' => (int)$cr['id'], 'status' => $cr['status'],
        'total' => (int)$cr['total'], 'done' => (int)$cr['done'], 'min_pv' => (int)$cr['min_pv'],
        'started_at' => $cr['started_at'], 'finished_at' => $cr['finished_at']);
    // Сводка считается только по обойдённым страницам
    $ps = db()->prepare('SELECT url, status, title, title_len, desc_len, h1count, words, noindex, canonical FROM site_crawl_pages WHERE crawl_id=? AND done=1');
    $ps->execute(array($cr['id']));
    $pages = $ps->fetchAll();
    $broken = array(); $noTitle = 0; $noDesc = 0; $noindex = 0; $thin = 0; $multiH1 = 0; $noH1 = 0;
    $titles = array(); $dupTitles = 0;
    foreach ($pages as $p) {
        $st = (int)$p['status'];
        if ($st <= 0 || $st >= 400) { $broken[] = array('url'=>$p['url'],'status'=>$st); continue; }
        if ((int)$p['title_len'] === 0) $noTitle++;
        if ((int)$p['desc_len'] === 0) $noDesc++;
        if ((int)$p['noindex'] === 1) $noindex++;
        if ((int)$p['words'] < 200) $thin++;
        if ((int)$p['h1count'] === 0) $noH1++;
        if ((int)$p['h1count'] > 1) $multiH1++;
        $t = trim((string)$p['title']);
        if ($t !== '') { $k = mb_strtolower($t); if (!isset($titles[$k])) $titles[$k]=0; $titles[$k]++; }
    }
    foreach ($titles as $k=>$n) if ($n > 1) $dupTitles += $n;
    $out['summary'] = array(
        'crawled' => count($pages),
        'ok' => count($pages) - count($broken),
        'broken' => count($broken),
        'brokenList' => array_slice($broken, 0, 50),
        'noTitle' => $noTitle, 'noDesc' => $noDesc, 'noindex' => $noindex,
        'thin' => $thin, 'noH1' => $noH1, 'multiH1' => $multiH1, 'dupTitles' => $dupTitles,
    );
    return $out;
}
