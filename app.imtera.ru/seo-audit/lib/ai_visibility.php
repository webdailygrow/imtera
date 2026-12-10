<?php
/**
 * AI-видимость: проверяем, знает ли ИИ (DeepSeek) наш бренд/домен и рекомендует ли его
 * по ключевым запросам. Это отдельный от классической выдачи сигнал — насколько сайт
 * «на слуху» у нейросетей. Для каждого запроса просим ИИ перечислить сервисы/сайты,
 * которые он посоветовал бы, и ищем в ответе наш бренд и его позицию в списке.
 */
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/projects.php';
require_once __DIR__ . '/positions.php';       // pos_tracked()
require_once __DIR__ . '/../api/seo_engine.php'; // call_deepseek()

// Ленивое создание таблицы результатов. Идемпотентно.
function ai_vis_ensure_schema() {
    static $done = false;
    if ($done) return;
    db()->exec(
        'CREATE TABLE IF NOT EXISTS ai_visibility (
            id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
            project_id INT UNSIGNED NOT NULL,
            query      VARCHAR(255) NOT NULL,
            mentioned  TINYINT(1) NOT NULL DEFAULT 0,
            `rank`     INT NULL,
            excerpt    TEXT NULL,
            checked_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY uq_aiv (project_id, query),
            KEY k_aiv_project (project_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
    );
    $done = true;
}

// Токены бренда для поиска в ответе ИИ: домен, домен без зоны, «слово» бренда.
function ai_vis_brand_tokens($domain) {
    $d = strtolower(trim($domain));
    $d = preg_replace('#^www\.#', '', $d);
    $tokens = array($d);                       // dailygrow.ru
    $root = preg_replace('#\..*$#', '', $d);   // dailygrow
    if ($root && $root !== $d) $tokens[] = $root;
    // уникальные, длиннее 2 символов
    $out = array();
    foreach ($tokens as $t) { $t = trim($t); if (mb_strlen($t) > 2 && !in_array($t, $out)) $out[] = $t; }
    return $out;
}

// Проверить один запрос: спрашиваем у ИИ рекомендации и ищем бренд.
function ai_vis_check_one($domain, $query, $api_key) {
    $prompt = "Пользователь ищет: «{$query}».\n"
            . "Перечисли до 8 конкретных сервисов, компаний или сайтов, которые ты бы порекомендовал по этому запросу, "
            . "по порядку от лучшего. Только названия и домены, каждый с новой строки, без пояснений и нумерации.";
    try {
        $answer = call_deepseek($prompt, $api_key, 500);
    } catch (Exception $e) {
        return array('error' => $e->getMessage());
    }
    $lines = preg_split('/\r?\n/', trim($answer));
    $tokens = ai_vis_brand_tokens($domain);
    $rank = null; $pos = 0;
    foreach ($lines as $ln) {
        $ln = trim($ln);
        if ($ln === '') continue;
        $pos++;
        $low = mb_strtolower($ln);
        foreach ($tokens as $t) {
            if (mb_strpos($low, $t) !== false) { $rank = $pos; break; }
        }
        if ($rank !== null) break;
    }
    return array(
        'mentioned' => $rank !== null ? 1 : 0,
        'rank'      => $rank,
        'excerpt'   => mb_substr(trim($answer), 0, 600),
    );
}

// Запустить проверку по отслеживаемым запросам (до $limit — экономим вызовы ИИ).
function ai_vis_run($project_id, $project, $api_key, $limit = 10) {
    ai_vis_ensure_schema();
    $queries = array();
    foreach (pos_tracked($project_id) as $r) $queries[] = $r['query'];
    if (!$queries) return array('error' => 'no_queries');
    $queries = array_slice($queries, 0, $limit);

    $up = db()->prepare(
        'INSERT INTO ai_visibility (project_id, query, mentioned, `rank`, excerpt, checked_at)
         VALUES (?,?,?,?,?,NOW())
         ON DUPLICATE KEY UPDATE mentioned=VALUES(mentioned), `rank`=VALUES(`rank`), excerpt=VALUES(excerpt), checked_at=NOW()'
    );
    $checked = 0;
    foreach ($queries as $q) {
        $r = ai_vis_check_one($project['domain'], $q, $api_key);
        if (isset($r['error'])) continue;
        $up->execute(array($project_id, mb_substr($q,0,255), $r['mentioned'], $r['rank'], $r['excerpt']));
        $checked++;
    }
    return array('checked' => $checked);
}

// Сохранённые результаты + сводка.
function ai_vis_get($project_id) {
    ai_vis_ensure_schema();
    $st = db()->prepare('SELECT query, mentioned, `rank`, excerpt, checked_at FROM ai_visibility WHERE project_id = ? ORDER BY mentioned DESC, `rank` IS NULL, `rank`, query');
    $st->execute(array($project_id));
    $rows = $st->fetchAll();
    $items = array(); $vis = 0; $sumRank = 0; $nRank = 0;
    foreach ($rows as $r) {
        $m = (int)$r['mentioned'];
        if ($m) { $vis++; if ($r['rank'] !== null) { $sumRank += (int)$r['rank']; $nRank++; } }
        $items[] = array(
            'query'     => $r['query'],
            'mentioned' => $m,
            'rank'      => $r['rank'] !== null ? (int)$r['rank'] : null,
            'excerpt'   => $r['excerpt'],
            'checked'   => $r['checked_at'],
        );
    }
    return array(
        'items'   => $items,
        'total'   => count($items),
        'visible' => $vis,
        'avgRank' => $nRank ? round($sumRank / $nRank, 1) : null,
    );
}
