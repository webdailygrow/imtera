<?php
/**
 * API проектов.
 *  GET  /api/projects.php               → список проектов пользователя
 *  GET  /api/projects.php?id=<id>       → детали проекта (интеграции + сводка + история)
 *  POST /api/projects.php {action:create, domain} → создать проект вручную
 */
require_once __DIR__ . '/../lib/auth.php';
require_once __DIR__ . '/../lib/projects.php';
require_once __DIR__ . '/../lib/yandex.php';

header('Content-Type: application/json; charset=utf-8');
$user = auth_current_user();
if (!$user) { http_response_code(401); echo json_encode(array('ok'=>false,'error'=>'auth required')); exit; }

try {

// Создание проекта вручную
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $body = json_decode(file_get_contents('php://input'), true);
    $action = $body['action'] ?? '';
    if ($action === 'create') {
        // Название произвольное; адрес (домен) опционален — подтянется из Метрики/Вебмастера
        $name = isset($body['name']) ? trim((string)$body['name']) : '';
        $domain = isset($body['domain']) ? (string)$body['domain'] : '';
        if ($name === '' && trim($domain) === '') { http_response_code(400); echo json_encode(array('ok'=>false,'error'=>'need_name')); exit; }
        $pid = project_create($user['id'], $name !== '' ? $name : $domain, $domain);
        echo json_encode(array('ok'=>true, 'project_id'=>$pid), JSON_UNESCAPED_UNICODE);
        exit;
    }
    if ($action === 'rename' && !empty($body['id']) && isset($body['name']) && trim($body['name']) !== '') {
        project_rename($user['id'], (int)$body['id'], $body['name']);
        echo json_encode(array('ok'=>true), JSON_UNESCAPED_UNICODE);
        exit;
    }
    if ($action === 'set_domain' && !empty($body['id'])) {
        $r = project_set_domain($user['id'], (int)$body['id'], isset($body['domain']) ? $body['domain'] : '');
        if (isset($r['error'])) { echo json_encode(array('ok'=>false, 'error'=>$r['error']), JSON_UNESCAPED_UNICODE); exit; }
        echo json_encode(array('ok'=>true, 'domain'=>$r['domain']), JSON_UNESCAPED_UNICODE);
        exit;
    }
    if ($action === 'reorder' && !empty($body['ids']) && is_array($body['ids'])) {
        $n = projects_reorder($user['id'], $body['ids']);
        echo json_encode(array('ok'=>true, 'saved'=>$n), JSON_UNESCAPED_UNICODE);
        exit;
    }
    if ($action === 'delete' && !empty($body['id'])) {
        // Проверяем владельца и удаляем (интеграции удалятся каскадом)
        $project = project_get((int)$body['id'], $user['id']);
        if (!$project) { http_response_code(404); echo json_encode(array('ok'=>false,'error'=>'not found')); exit; }
        $st = db()->prepare('DELETE FROM projects WHERE id = ? AND user_id = ?');
        $st->execute(array((int)$body['id'], $user['id']));
        echo json_encode(array('ok'=>true), JSON_UNESCAPED_UNICODE);
        exit;
    }
    http_response_code(400); echo json_encode(array('ok'=>false,'error'=>'bad request')); exit;
}

// Детали одного проекта (лёгкие: статус интеграций + история; аналитика — в /api/analytics.php)
if (isset($_GET['id'])) {
    $project = project_get((int)$_GET['id'], $user['id']);
    if (!$project) { http_response_code(404); echo json_encode(array('ok'=>false,'error'=>'not found')); exit; }
    $ints = project_integrations($project['id']);

    // Сохранённый выбор доменов и целей Метрики (массивы; пусто = не выбрано)
    $saved_domains = array();
    $saved_goals = array();
    $saved_source = 'seo';
    if (!empty($ints['yandex_metrika']['meta'])) {
        $mm = json_decode($ints['yandex_metrika']['meta'], true);
        if (!empty($mm['domains']) && is_array($mm['domains'])) $saved_domains = $mm['domains'];
        if (!empty($mm['goals']) && is_array($mm['goals'])) $saved_goals = array_map('intval', $mm['goals']);
        if (!empty($mm['source'])) $saved_source = $mm['source'];
    }

    // История аудитов проекта
    $st = db()->prepare('SELECT id, url, score, err_count, warn_count, ok_count, created_at
                         FROM audits WHERE project_id = ? ORDER BY id DESC LIMIT 30');
    $st->execute(array($project['id']));

    $mi_linked = !empty($ints['yandex_metrika']['ext_id']);
    $wi_linked = !empty($ints['yandex_webmaster']['ext_id']);
    $di_linked = !empty($ints['yandex_direct']['access_token']); // у Директа нет ext_id — признак связи это токен
    echo json_encode(array(
        'ok'        => true,
        'project'   => array('id'=>$project['id'],'domain'=>$project['domain'],'name'=>$project['name']),
        'integrations' => array(
            'metrika'   => array('connected'=>!empty($ints['yandex_metrika']), 'linked'=>$mi_linked, 'ext_id'=>$mi_linked?$ints['yandex_metrika']['ext_id']:null, 'savedDomains'=>$saved_domains, 'savedGoals'=>$saved_goals, 'savedSource'=>$saved_source),
            'webmaster' => array('connected'=>!empty($ints['yandex_webmaster']), 'linked'=>$wi_linked, 'ext_id'=>$wi_linked?$ints['yandex_webmaster']['ext_id']:null),
            'direct'    => array('connected'=>!empty($ints['yandex_direct']), 'linked'=>$di_linked),
            'flexbe'    => array('connected'=>!empty($ints['flexbe']['access_token']), 'siteId'=>(!empty($ints['flexbe']['ext_id'])?(int)$ints['flexbe']['ext_id']:null)),
        ),
        'history'   => $st->fetchAll(),
    ), JSON_UNESCAPED_UNICODE);
    exit;
}

// Список проектов
echo json_encode(array('ok'=>true, 'projects'=>projects_list($user['id'])), JSON_UNESCAPED_UNICODE);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(array('ok'=>false, 'error'=>'Ошибка сервера: ' . $e->getMessage()), JSON_UNESCAPED_UNICODE);
}
