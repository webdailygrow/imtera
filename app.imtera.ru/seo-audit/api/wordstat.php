<?php
/**
 * GET /api/wordstat.php?project=<id>            → обогащение запросов Вебмастера частотой Wordstat
 * GET /api/wordstat.php?project=<id>&phrase=... → спрос по конкретной фразе (топ + похожие + динамика)
 * Wordstat работает на общем ключе приложения (Yandex Search API), пользователю подключать ничего не нужно.
 */
require_once __DIR__ . '/../lib/auth.php';
require_once __DIR__ . '/../lib/projects.php';
require_once __DIR__ . '/../lib/yandex.php';
require_once __DIR__ . '/../lib/wordstat.php';
require_once __DIR__ . '/../lib/ai_advisor.php';

header('Content-Type: application/json; charset=utf-8');
$user = auth_current_user();
if (!$user) { http_response_code(401); echo json_encode(array('ok'=>false,'error'=>'auth required')); exit; }

try {
    $project_id = isset($_GET['project']) ? (int)$_GET['project'] : 0;
    $project = project_get($project_id, $user['id']);
    if (!$project) { http_response_code(404); echo json_encode(array('ok'=>false,'error'=>'not found')); exit; }

    if (!wordstat_enabled()) { echo json_encode(array('ok'=>true, 'enabled'=>false)); exit; }

    // Регионы пока не фильтруем — весь спрос по России и не только (можно добавить позже).
    $regions = array();
    $mode = isset($_GET['mode']) ? $_GET['mode'] : '';

    // Режим «анализ всего сайта»: собираем запросы из Вебмастера и Метрики,
    // добавляем частоту Wordstat и рекомендуем НОВЫЕ запросы для расширения (похожие + вложенные).
    if ($mode === 'site') {
        $ints = project_integrations($project_id);
        $base = array();     // запросы, по которым сайт уже виден
        $have = array();     // нормализованные тексты (чтобы исключить из рекомендаций)
        $addBase = function($query, $src, $shows=null, $clicks=null, $visits=null) use (&$base, &$have) {
            $lp = mb_strtolower(trim($query), 'UTF-8');
            if ($lp === '' || isset($have[$lp])) return;
            $have[$lp] = true;
            $base[] = array('query'=>$query, 'source'=>$src, 'shows'=>$shows, 'clicks'=>$clicks, 'visits'=>$visits, 'freq'=>null);
        };
        // Вебмастер
        if (!empty($ints['yandex_webmaster']['ext_id'])) {
            $token = project_get_token($project_id, 'yandex_webmaster');
            $meta = !empty($ints['yandex_webmaster']['meta']) ? json_decode($ints['yandex_webmaster']['meta'], true) : array();
            if ($token && !empty($meta['user_id'])) {
                $q = yandex_webmaster_queries($token, $meta['user_id'], $ints['yandex_webmaster']['ext_id'], 20);
                foreach (isset($q['queries']) ? $q['queries'] : array() as $row) $addBase($row['query'], 'wm', $row['shows'], $row['clicks']);
            }
        }
        // Метрика (поисковые фразы)
        if (!empty($ints['yandex_metrika']['ext_id'])) {
            $token = project_get_token($project_id, 'yandex_metrika');
            if ($token) {
                $d1 = date('Y-m-d', strtotime('-90 day')); $d2 = date('Y-m-d');
                $sp = yandex_metrika_search_phrases($token, $ints['yandex_metrika']['ext_id'], $d1, $d2, null, 20);
                foreach (isset($sp['phrases']) ? $sp['phrases'] : array() as $row) $addBase($row['query'], 'metrika', null, null, $row['visits']);
            }
        }
        // Частота Wordstat для базовых запросов (кэшируется)
        foreach ($base as &$b) { $b['freq'] = wordstat_freq($b['query'], $regions); }
        unset($b);
        // Рекомендации: похожие + вложенные по топ-8 сидам, кроме уже имеющихся
        $expand = array();
        $seeds = array_slice($base, 0, 8);
        foreach ($seeds as $s) {
            $t = wordstat_top($s['query'], $regions, 40);
            if (isset($t['error'])) continue;
            $pool = array_merge(isset($t['results'])?$t['results']:array(), isset($t['associations'])?$t['associations']:array());
            foreach ($pool as $it) {
                $lp = mb_strtolower(trim($it['phrase']), 'UTF-8');
                if ($lp === '' || isset($have[$lp])) continue;
                if (!isset($expand[$lp]) || $expand[$lp]['count'] < $it['count']) $expand[$lp] = array('phrase'=>$it['phrase'], 'count'=>$it['count']);
            }
        }
        $expand = array_values($expand);
        usort($expand, function($a,$b){ return $b['count'] - $a['count']; });
        $expand = array_slice($expand, 0, 60);
        // Фильтр релевантности по памяти проекта (ИИ-слой): показываем только релевантные запросы
        $mem = ai_memory_get($project_id);
        $flt = ai_relevance_filter($mem, $expand);
        $expand = array_slice($flt['items'], 0, 40);
        // Базовые сортируем по частоте
        usort($base, function($a,$b){ return (int)$b['freq'] - (int)$a['freq']; });
        echo json_encode(array('ok'=>true,'enabled'=>true,'mode'=>'site','base'=>$base,'expand'=>$expand,'aiFiltered'=>$flt['filtered']), JSON_UNESCAPED_UNICODE);
        exit;
    }

    // Режим «конкретная фраза» ИЛИ «страница сайта» (если введён URL)
    $phrase = isset($_GET['phrase']) ? trim($_GET['phrase']) : '';
    if ($phrase !== '') {
        $isUrl = (bool)filter_var($phrase, FILTER_VALIDATE_URL);
        $pageUrl = null; $seed = $phrase;
        if ($isUrl) {
            $pageUrl = $phrase;
            $seed = wordstat_page_seed($phrase);
            if ($seed === '') { echo json_encode(array('ok'=>false,'enabled'=>true,'error'=>'Не удалось определить тему страницы')); exit; }
        }
        $top = wordstat_top($seed, $regions, 60);
        if (isset($top['error'])) { echo json_encode(array('ok'=>false,'enabled'=>true,'error'=>$top['error'])); exit; }
        $dyn = wordstat_dynamics($seed, $regions);
        echo json_encode(array(
            'ok'      => true,
            'enabled' => true,
            'mode'    => $isUrl ? 'page' : 'phrase',
            'phrase'  => $seed,
            'pageUrl' => $pageUrl,
            'top'     => $top,
            'dynamics'=> isset($dyn['points']) ? $dyn['points'] : array(),
        ), JSON_UNESCAPED_UNICODE);
        exit;
    }

    // Режим «обогащение»: берём популярные запросы Вебмастера и добавляем частоту Wordstat.
    $items = array();
    $ints = project_integrations($project_id);
    if (!empty($ints['yandex_webmaster']['ext_id'])) {
        $token = project_get_token($project_id, 'yandex_webmaster');
        $meta = !empty($ints['yandex_webmaster']['meta']) ? json_decode($ints['yandex_webmaster']['meta'], true) : array();
        if ($token && !empty($meta['user_id'])) {
            $q = yandex_webmaster_queries($token, $meta['user_id'], $ints['yandex_webmaster']['ext_id'], 12);
            foreach (isset($q['queries']) ? $q['queries'] : array() as $row) {
                $freq = wordstat_freq($row['query'], $regions);
                $items[] = array(
                    'query'  => $row['query'],
                    'shows'  => isset($row['shows'])  ? $row['shows']  : null,   // показы в поиске (Вебмастер)
                    'clicks' => isset($row['clicks']) ? $row['clicks'] : null,   // клики (Вебмастер)
                    'freq'   => $freq,                                            // спрос в месяц (Wordstat)
                );
            }
        }
    }
    echo json_encode(array('ok'=>true, 'enabled'=>true, 'mode'=>'match', 'items'=>$items), JSON_UNESCAPED_UNICODE);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(array('ok'=>false, 'error'=>'Ошибка сервера: ' . $e->getMessage()), JSON_UNESCAPED_UNICODE);
}
