<?php
/**
 * GET /api/yandex/pages.php?project=<id>
 * Топ-50 страниц проекта по визитам (Метрика). Главная — первой.
 * К каждой странице подставляем последний балл аудита из истории, если он есть.
 */
require_once __DIR__ . '/../../lib/auth.php';
require_once __DIR__ . '/../../lib/projects.php';
require_once __DIR__ . '/../../lib/yandex.php';
require_once __DIR__ . '/../../lib/site_crawl.php';

header('Content-Type: application/json; charset=utf-8');
$user = auth_current_user();
if (!$user) { http_response_code(401); echo json_encode(array('ok'=>false,'error'=>'auth required')); exit; }

try {
    $project_id = isset($_GET['project']) ? (int)$_GET['project'] : 0;
    $project = project_get($project_id, $user['id']);
    if (!$project) { http_response_code(404); echo json_encode(array('ok'=>false,'error'=>'not found')); exit; }

    $ints = project_integrations($project_id);
    if (empty($ints['yandex_metrika']['ext_id'])) {
        echo json_encode(array('ok'=>false, 'error'=>'metrika_not_linked')); exit;
    }
    $token = project_get_token($project_id, 'yandex_metrika');
    if (!$token) { echo json_encode(array('ok'=>false,'error'=>'no_token')); exit; }

    $r = yandex_metrika_top_pages($token, $ints['yandex_metrika']['ext_id'], 50);
    if (isset($r['error'])) { echo json_encode(array('ok'=>false,'error'=>$r['error'])); exit; }
    $pages = $r['pages'];

    // Главную (путь «/») выносим наверх
    $home = array(); $rest = array();
    foreach ($pages as $p) {
        if (preg_match('#^https?://[^/]+/?$#i', $p['url'])) $home[] = $p; else $rest[] = $p;
    }
    $pages = array_merge($home, $rest);

    // Последние баллы аудитов проекта по URL
    $scores = array();
    $st = db()->prepare('SELECT url, score FROM audits WHERE project_id = ? ORDER BY id DESC');
    $st->execute(array($project_id));
    foreach ($st->fetchAll() as $a) {
        $key = rtrim($a['url'], '/');
        if (!array_key_exists($key, $scores)) $scores[$key] = $a['score'];
    }
    // Предварительные оценки по последнему обходу (нормализованный URL => балл)
    $crawlScores = crawl_page_scores($project_id);
    $norm = function($u) { return strtolower(preg_replace('#^https?://(www\.)?#i', '', rtrim(preg_replace('/[?#].*$/', '', (string)$u), '/'))); };
    foreach ($pages as &$p) {
        $key = rtrim($p['url'], '/');
        if (array_key_exists($key, $scores)) {
            // Есть полный аудит - он приоритетнее
            $p['score'] = (int)$scores[$key];
            $p['score_src'] = 'audit';
        } else {
            // Фолбэк: предварительная оценка по обходу
            $nk = $norm($p['url']);
            if (array_key_exists($nk, $crawlScores)) {
                $p['score'] = (int)$crawlScores[$nk];
                $p['score_src'] = 'crawl';
            } else {
                $p['score'] = null;
                $p['score_src'] = null;
            }
        }
    }
    unset($p);

    echo json_encode(array('ok'=>true, 'pages'=>$pages), JSON_UNESCAPED_UNICODE);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(array('ok'=>false, 'error'=>'Ошибка сервера: ' . $e->getMessage()), JSON_UNESCAPED_UNICODE);
}
