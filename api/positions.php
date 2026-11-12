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
        if ($action === 'import') {
            // берём топ-запросы Вебмастера как кандидаты
            require_once __DIR__ . '/../lib/yandex.php';
            $ints = project_integrations($project_id);
            $qs = array();
            if (!empty($ints['yandex_webmaster']['ext_id'])) {
                $token = project_get_token($project_id, 'yandex_webmaster');
                $meta = !empty($ints['yandex_webmaster']['meta']) ? json_decode($ints['yandex_webmaster']['meta'], true) : array();
                if ($token && !empty($meta['user_id'])) {
                    $q = yandex_webmaster_queries($token, $meta['user_id'], $ints['yandex_webmaster']['ext_id'], 20);
                    foreach (isset($q['queries'])?$q['queries']:array() as $row) if (!empty($row['query'])) $qs[] = $row['query'];
                }
            }
            $n = pos_add($project_id, $qs);
            $items = pos_list($project_id);
            echo json_encode(array('ok'=>true, 'added'=>$n, 'items'=>$items, 'summary'=>pos_buckets($items)), JSON_UNESCAPED_UNICODE); exit;
        }
        if ($action === 'ai_suggest') {
            // ИИ-подбор: берём запросы, по которым сайт УЖЕ показывается (Вебмастер, shows>0),
            // и фильтруем по релевантности из памяти проекта.
            require_once __DIR__ . '/../lib/yandex.php';
            require_once __DIR__ . '/../lib/ai_advisor.php';
            $ints = project_integrations($project_id);
            $cand = array();
            if (!empty($ints['yandex_webmaster']['ext_id'])) {
                $token = project_get_token($project_id, 'yandex_webmaster');
                $meta = !empty($ints['yandex_webmaster']['meta']) ? json_decode($ints['yandex_webmaster']['meta'], true) : array();
                if ($token && !empty($meta['user_id'])) {
                    $q = yandex_webmaster_queries($token, $meta['user_id'], $ints['yandex_webmaster']['ext_id'], 50);
                    foreach (isset($q['queries'])?$q['queries']:array() as $row) {
                        if (!empty($row['query']) && (int)(isset($row['shows'])?$row['shows']:0) > 0)
                            $cand[] = array('phrase'=>$row['query'], 'count'=>(int)$row['shows']);
                    }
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
            $done = 0; $note = null;
            foreach ($slice as $q) {
                $r = pos_check_one($project_id, $project['domain'], $q, $region);
                if (isset($r['error'])) { $note = $r['error']; if ($note === 'not_configured') break; continue; }
                $done++;
            }
            $next = ($offset + $limit < $total) ? ($offset + $limit) : null;
            $resp = array('ok'=>true, 'processed'=>$done, 'offset'=>$offset, 'next'=>$next, 'total'=>$total);
            if ($note) $resp['note'] = $note;
            if ($next === null) {
                $items = pos_list($project_id);
                $resp['items'] = $items; $resp['summary'] = pos_buckets($items); $resp['matrix'] = pos_matrix($project_id);
            }
            echo json_encode($resp, JSON_UNESCAPED_UNICODE); exit;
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
    $items = pos_list($project_id);
    echo json_encode(array('ok'=>true, 'items'=>$items, 'summary'=>pos_buckets($items), 'region'=>pos_get_region($project_id), 'matrix'=>pos_matrix($project_id)), JSON_UNESCAPED_UNICODE);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(array('ok'=>false, 'error'=>'Ошибка сервера: ' . $e->getMessage()), JSON_UNESCAPED_UNICODE);
}
