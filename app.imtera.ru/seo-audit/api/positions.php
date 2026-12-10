<?php
/**
 * Позиции в Яндексе (Yandex Search API).
 *  GET  ?project=<id>                          → отслеживаемые запросы + последние позиции + история
 *  POST {project, action:add, queries:[...]}    → добавить запросы
 *  POST {project, action:remove, query}         → убрать запрос
 *  POST {project, action:import}                → импортировать топ-запросы из Вебмастера
 *  POST {project, action:check, query}          → проверить позицию одного запроса сейчас
 */
require_once __DIR__ . '/../lib/auth.php';
require_once __DIR__ . '/../lib/projects.php';
require_once __DIR__ . '/../lib/positions.php';

header('Content-Type: application/json; charset=utf-8');
$user = auth_current_user();
if (!$user) { http_response_code(401); echo json_encode(array('ok'=>false,'error'=>'auth required')); exit; }

// Получить поисковые запросы из Вебмастера для проекта.
// user_id берём из meta интеграции; если его там нет (проект привязан новым способом
// через link.php, который user_id не сохраняет) — достаём из токена и дописываем в meta.
// Возвращает ['error'=>...] либо ['queries'=>[...]].
function pos_webmaster_fetch($project_id, $limit) {
    require_once __DIR__ . '/../lib/yandex.php';
    $ints = project_integrations($project_id);
    if (empty($ints['yandex_webmaster']['ext_id'])) return array('error' => 'not_linked');
    $token = project_get_token($project_id, 'yandex_webmaster');
    if (!$token) return array('error' => 'reconnect');
    $meta = !empty($ints['yandex_webmaster']['meta']) ? json_decode($ints['yandex_webmaster']['meta'], true) : array();
    $uid = !empty($meta['user_id']) ? $meta['user_id'] : null;
    if (!$uid) {
        $u = yandex_webmaster_user_id($token);
        if (isset($u['error']) || empty($u['user_id'])) return array('error' => isset($u['error']) ? $u['error'] : 'no_user');
        $uid = $u['user_id'];
        project_integration_meta_merge($project_id, 'yandex_webmaster', array('user_id' => $uid)); // чтобы дальше не дёргать
    }
    $host = $ints['yandex_webmaster']['ext_id'];
    // Объединяем два источника: «Мониторинг запросов» (query-analytics — то, что пользователь ведёт,
    // есть даже у сайтов с малым трафиком) и «Популярные запросы». Мониторинг первым.
    $mon = yandex_webmaster_monitored_queries($token, $uid, $host, $limit);
    $pop = yandex_webmaster_queries($token, $uid, $host, $limit);
    $merged = array(); $seen = array();
    foreach (array($mon, $pop) as $src) {
        if (!is_array($src) || isset($src['error'])) continue;
        foreach (isset($src['queries']) ? $src['queries'] : array() as $row) {
            $k = mb_strtolower(trim($row['query']));
            if ($k === '' || isset($seen[$k])) continue;
            $seen[$k] = true; $merged[] = $row;
        }
    }
    if ($merged) return array('queries' => $merged);
    // Обе ветки пусты: если обе вернули ошибку — отдадим причину, иначе просто пустой список
    if (isset($mon['error']) && isset($pop['error'])) return array('error' => $pop['error']);
    return array('queries' => array());
}

try {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $body = json_decode(file_get_contents('php://input'), true);
        $project_id = isset($body['project']) ? (int)$body['project'] : 0;
        $action = isset($body['action']) ? $body['action'] : '';
        $project = project_get($project_id, $user['id']);
        if (!$project) { http_response_code(404); echo json_encode(array('ok'=>false,'error'=>'not found')); exit; }

        if ($action === 'add' && !empty($body['queries']) && is_array($body['queries'])) {
            $n = pos_add($project_id, $body['queries']);
            $items = pos_list($project_id);
            echo json_encode(array('ok'=>true, 'added'=>$n, 'items'=>$items, 'summary'=>pos_buckets($items)), JSON_UNESCAPED_UNICODE); exit;
        }
        if ($action === 'remove' && !empty($body['query'])) {
            pos_remove($project_id, $body['query'], isset($body['region'])?$body['region']:'225');
            $items = pos_list($project_id);
            echo json_encode(array('ok'=>true, 'items'=>$items, 'summary'=>pos_buckets($items)), JSON_UNESCAPED_UNICODE); exit;
        }
        if ($action === 'wm_candidates') {
            // Кандидаты из Вебмастера для модалки выбора (ничего не добавляем, только список с показами/кликами)
            $limit = isset($body['limit']) ? max(1, min(100, (int)$body['limit'])) : 50;
            $q = pos_webmaster_fetch($project_id, $limit);
            if (isset($q['error'])) {
                $err = $q['error'];
                // 403/no_user → приложению не выдан доступ к Вебмастеру; not_linked → сайт не привязан
                echo json_encode(array('ok'=>false, 'error'=>$err), JSON_UNESCAPED_UNICODE); exit;
            }
            // Отметим уже отслеживаемые, чтобы в модалке их не предлагать повторно
            $have = array();
            foreach (pos_tracked($project_id) as $t) $have[mb_strtolower($t['query'])] = true;
            $cand = array();
            foreach (isset($q['queries'])?$q['queries']:array() as $row) {
                if (empty($row['query'])) continue;
                $cand[] = array(
                    'query'  => $row['query'],
                    'shows'  => isset($row['shows'])  ? $row['shows']  : null,
                    'clicks' => isset($row['clicks']) ? $row['clicks'] : null,
                    'tracked'=> isset($have[mb_strtolower($row['query'])]),
                );
            }
            echo json_encode(array('ok'=>true, 'candidates'=>$cand), JSON_UNESCAPED_UNICODE); exit;
        }
        if ($action === 'import') {
            // Авто-импорт топ-запросов (запасной путь без модалки)
            $q = pos_webmaster_fetch($project_id, 20);
            if (isset($q['error'])) { echo json_encode(array('ok'=>false, 'error'=>$q['error']), JSON_UNESCAPED_UNICODE); exit; }
            $qs = array();
            foreach (isset($q['queries'])?$q['queries']:array() as $row) if (!empty($row['query'])) $qs[] = $row['query'];
            $n = pos_add($project_id, $qs);
            $items = pos_list($project_id);
            echo json_encode(array('ok'=>true, 'added'=>$n, 'items'=>$items, 'summary'=>pos_buckets($items)), JSON_UNESCAPED_UNICODE); exit;
        }
        if ($action === 'ai_suggest') {
            // ИИ-подбор: берём запросы, по которым сайт УЖЕ показывается (Вебмастер, shows>0),
            // и фильтруем по релевантности из памяти проекта.
            require_once __DIR__ . '/../lib/ai_advisor.php';
            $cand = array();
            $q = pos_webmaster_fetch($project_id, 50);
            if (!isset($q['error'])) {
                foreach (isset($q['queries'])?$q['queries']:array() as $row) {
                    if (!empty($row['query']) && (int)(isset($row['shows'])?$row['shows']:0) > 0)
                        $cand[] = array('phrase'=>$row['query'], 'count'=>(int)$row['shows']);
                }
            }
            if (!$cand) { echo json_encode(array('ok'=>true,'added'=>0,'items'=>pos_list($project_id),'summary'=>pos_buckets(pos_list($project_id)),'note'=>'no_webmaster')); exit; }
            // релевантность по памяти проекта
            $mem = ai_memory_get($project_id);
            $flt = ai_relevance_filter($mem, $cand);
            $picked = array();
            foreach (array_slice($flt['items'], 0, 20) as $it) $picked[] = $it['phrase'];
            $n = pos_add($project_id, $picked);
            $items = pos_list($project_id);
            echo json_encode(array('ok'=>true,'added'=>$n,'items'=>$items,'summary'=>pos_buckets($items)), JSON_UNESCAPED_UNICODE); exit;
        }
        if ($action === 'set_region') {
            // Сменить регион съёма проекта (переносит отслеживаемые запросы на новый регион)
            $reg = pos_set_region($project_id, isset($body['region'])?$body['region']:'225');
            $items = pos_list($project_id);
            echo json_encode(array('ok'=>true, 'region'=>$reg, 'items'=>$items, 'summary'=>pos_buckets($items), 'series'=>pos_history_series($project_id)), JSON_UNESCAPED_UNICODE); exit;
        }
        if ($action === 'submit') {
            // Отложенный съём (дёшево): отправляем задания, результаты собираем опросом/кроном
            $n = pos_submit($project_id, $project['domain']);
            echo json_encode(array('ok'=>true, 'submitted'=>$n), JSON_UNESCAPED_UNICODE); exit;
        }
        if ($action === 'check_all') {
            // Синхронный групповой съём: обновляем ВСЕ запросы, батчами (клиент идёт по offset),
            // чтобы не упереться в таймаут PHP. Каждый запрос снимается сразу (как ручная проверка).
            @set_time_limit(120);
            $region = pos_get_region($project_id);
            $qs = array(); foreach (pos_tracked($project_id) as $t) $qs[] = $t['query'];
            $total  = count($qs);
            $offset = isset($body['offset']) ? max(0, (int)$body['offset']) : 0;
            $limit  = isset($body['limit'])  ? max(1, min(10, (int)$body['limit'])) : 6;
            $slice  = array_slice($qs, $offset, $limit);
            $done = 0; $failed = 0; $note = null; $stop = false;
            foreach ($slice as $q) {
                // Повторяем при временных ошибках Search API (лимиты/5xx), чтобы не терять запросы:
                // при массовом съёме часть ответов приходит с 429/5xx, и раньше такие запросы молча пропускались.
                $ok = false; $lastErr = null;
                for ($att = 0; $att < 3; $att++) {
                    $r = pos_check_one($project_id, $project['domain'], $q, $region);
                    if (!isset($r['error'])) { $ok = true; break; }
                    $lastErr = $r['error'];
                    if ($lastErr === 'not_configured') { $stop = true; break; }
                    usleep(700000); // пауза перед повтором при лимите
                }
                if ($stop) { $note = 'not_configured'; break; }
                if ($ok) { $done++; } else { $failed++; $note = $lastErr; }
                usleep(250000); // троттлинг между запросами
            }
            $next = ($offset + $limit < $total) ? ($offset + $limit) : null;
            $resp = array('ok'=>true, 'processed'=>$done, 'failed'=>$failed, 'offset'=>$offset, 'next'=>$next, 'total'=>$total);
            if ($note) $resp['note'] = $note;
            if ($next === null) {
                $items = pos_list($project_id);
                $resp['items'] = $items; $resp['summary'] = pos_buckets($items); $resp['matrix'] = pos_matrix($project_id);
            }
            echo json_encode($resp, JSON_UNESCAPED_UNICODE); exit;
        }
        if ($action === 'freq_fill') {
            // Догрузка частот Вордстата (спрос) по отслеживаемым запросам батчами.
            // Дорого обращаться к Вордстату на каждый показ, поэтому кэшируем на 7 дней
            // (частотность Вордстата обновляется ~раз в месяц) и тянем только недостающее.
            require_once __DIR__ . '/../lib/wordstat.php';
            @set_time_limit(120);
            $region = pos_get_region($project_id);
            $qs = array(); foreach (pos_tracked($project_id) as $t) $qs[] = $t['query'];
            $total  = count($qs);
            $offset = isset($body['offset']) ? max(0, (int)$body['offset']) : 0;
            $limit  = isset($body['limit'])  ? max(1, min(12, (int)$body['limit'])) : 8;
            $slice  = array_slice($qs, $offset, $limit);
            $map = array();
            foreach ($slice as $q) {
                $f = wordstat_freq($q, array((string)$region)); // внутри кэш 7 дней
                $map[$q] = ($f === null) ? null : (int)$f;
            }
            $next = ($offset + $limit < $total) ? ($offset + $limit) : null;
            echo json_encode(array('ok'=>true, 'freq'=>$map, 'offset'=>$offset, 'next'=>$next, 'total'=>$total), JSON_UNESCAPED_UNICODE); exit;
        }
        if ($action === 'poll') {
            $r = pos_poll($project_id);
            $items = pos_list($project_id);
            echo json_encode(array('ok'=>true, 'done'=>$r['done'], 'pending'=>$r['pending'], 'items'=>$items, 'summary'=>pos_buckets($items), 'matrix'=>pos_matrix($project_id)), JSON_UNESCAPED_UNICODE); exit;
        }
        if ($action === 'check' && !empty($body['query'])) {
            // Ручной синхронный съём одного запроса (мгновенно, дороже) — оставлен как запасной
            $r = pos_check_one($project_id, $project['domain'], $body['query'], pos_get_region($project_id));
            if (isset($r['error'])) { echo json_encode(array('ok'=>false,'error'=>$r['error'])); exit; }
            echo json_encode(array('ok'=>true, 'query'=>$body['query'], 'pos'=>$r['pos'], 'url'=>$r['url']), JSON_UNESCAPED_UNICODE); exit;
        }
        http_response_code(400); echo json_encode(array('ok'=>false,'error'=>'bad request')); exit;
    }

    $project_id = isset($_GET['project']) ? (int)$_GET['project'] : 0;
    $project = project_get($project_id, $user['id']);
    if (!$project) { http_response_code(404); echo json_encode(array('ok'=>false,'error'=>'not found')); exit; }
    // Диапазон дат берём из общего фильтра вверху страницы (from/to). Запасной путь — days или 30 дней.
    // Виджеты Топ-N показываются в сравнении с прошлым периодом (дельта к состоянию на входе в период).
    $reDate = '/^\d{4}-\d{2}-\d{2}$/';
    $from = (isset($_GET['from']) && preg_match($reDate, $_GET['from'])) ? $_GET['from'] : null;
    $to   = (isset($_GET['to'])   && preg_match($reDate, $_GET['to']))   ? $_GET['to']   : null;
    if (!$from || !$to) {
        $days = isset($_GET['days']) ? max(1, min(365, (int)$_GET['days'])) : 30;
        $to   = date('Y-m-d');
        $from = date('Y-m-d', strtotime('-' . ($days - 1) . ' days'));
    }
    $items = pos_list($project_id);
    $summary = pos_buckets_range($project_id, $from, $to);
    // Визиты и заявки ИЗ ПОИСКА по всему сайту (из Метрики) за период + прошлый период для динамики.
    // Заявки — по целям из общего фильтра (meta Метрики). Домен не фильтруем — весь сайт.
    $search = null;
    $ints = project_integrations($project_id);
    if (!empty($ints['yandex_metrika']['ext_id'])) {
        require_once __DIR__ . '/../lib/yandex.php';
        $mtok = project_get_token($project_id, 'yandex_metrika');
        if ($mtok) {
            $counter = $ints['yandex_metrika']['ext_id'];
            $mmeta = !empty($ints['yandex_metrika']['meta']) ? json_decode($ints['yandex_metrika']['meta'], true) : array();
            $goals = (!empty($mmeta['goals']) && is_array($mmeta['goals'])) ? array_map('intval', $mmeta['goals']) : array();
            // Прошлый период той же длины, вплотную перед выбранным
            $len = max(1, (int)round((strtotime($to) - strtotime($from)) / 86400) + 1);
            $pTo   = date('Y-m-d', strtotime($from . ' -1 day'));
            $pFrom = date('Y-m-d', strtotime($pTo . ' -' . ($len - 1) . ' day'));
            $cur  = yandex_metrika_summary($mtok, $counter, $from, $to, null, $goals, 'seo');
            $prev = yandex_metrika_summary($mtok, $counter, $pFrom, $pTo, null, $goals, 'seo');
            if (!isset($cur['error'])) {
                $search = array(
                    'visits'     => isset($cur['visits']) ? (int)$cur['visits'] : null,
                    'visitsPrev' => (!isset($prev['error']) && isset($prev['visits'])) ? (int)$prev['visits'] : null,
                    'leads'      => isset($cur['conversions']) ? $cur['conversions'] : null,
                    'leadsPrev'  => (!isset($prev['error']) && isset($prev['conversions'])) ? $prev['conversions'] : null,
                );
            }
        }
    }
    $summary['search'] = $search;
    $matrix = pos_matrix($project_id, 30, $from, $to);
    // Частота Вордстата (спрос) — только из кэша, без обращений к API (их догрузит freq_fill).
    require_once __DIR__ . '/../lib/wordstat.php';
    $region = pos_get_region($project_id);
    $regKey = implode(',', array((string)$region));
    foreach ($matrix['rows'] as $i => $row) {
        $key = 'freq|' . md5(trim($row['query']) . '|' . $regKey);
        $c = wordstat_cache_get($key, 7 * 86400);
        $matrix['rows'][$i]['freq'] = ($c !== null && isset($c['total'])) ? (int)$c['total'] : null;
    }
    echo json_encode(array(
        'ok'      => true,
        'items'   => $items,
        'summary' => $summary,
        'region'  => $region,
        'matrix'  => $matrix,
        'period'  => array('from'=>$from, 'to'=>$to),
    ), JSON_UNESCAPED_UNICODE);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(array('ok'=>false, 'error'=>'Ошибка сервера: ' . $e->getMessage()), JSON_UNESCAPED_UNICODE);
}
