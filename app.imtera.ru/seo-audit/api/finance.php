<?php
/**
 * API модуля «AI Финансы». Доступ только по сессии ЛК (как kb.php — без токена).
 *   GET  ?action=get                      → текущий снимок {version, tx_count, doc}
 *   GET  ?action=backups                  → список бэкапов
 *   GET  ?action=backup&id=N              → снимок одного бэкапа (с doc)
 *   POST {action:save, base_version, doc} → сохранить снимок (оптимистичная версия, 409 при конфликте)
 *   POST {action:backup, kind?, note?}    → сделать ручной бэкап текущего состояния
 *   POST {action:restore, id}            → восстановить снимок из бэкапа (станет актуальным)
 *   POST {action:ai, ...}                 → прокси к DeepSeek (ключ прячется на сервере)
 */
require_once __DIR__ . '/../lib/auth.php';
require_once __DIR__ . '/../lib/finance.php';

header('Content-Type: application/json; charset=utf-8');

function fin_json($data, $code = 200) {
    if ($code !== 200) http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

$cfg  = app_config();
$user = auth_current_user();
if (!$user) fin_json(array('ok' => false, 'error' => 'forbidden'), 403);
$uid = (int)$user['id'];

$method = $_SERVER['REQUEST_METHOD'];
$body   = array();
if ($method === 'POST') {
    $raw  = file_get_contents('php://input');
    $body = json_decode($raw, true);
    if (!is_array($body)) $body = $_POST;
}
// Для POST берём action из тела; запасной вариант — из query (так работает AI-прокси по ?action=ai,
// где тело приходит от app.js без поля action).
$action = $method === 'POST'
    ? (isset($body['action']) ? $body['action'] : (isset($_GET['action']) ? $_GET['action'] : ''))
    : (isset($_GET['action']) ? $_GET['action'] : 'get');

try {
    switch ($action) {

        case 'get': {
            $snap = fin_get_document($uid);
            fin_json(array('ok' => true, 'version' => $snap['version'],
                'tx_count' => $snap['tx_count'], 'updated_at' => $snap['updated_at'], 'doc' => $snap['doc']));
            break;
        }

        case 'save': {
            if ($method !== 'POST') fin_json(array('ok' => false, 'error' => 'bad_method'), 405);
            $base = isset($body['base_version']) ? (int)$body['base_version'] : 0;
            $doc  = isset($body['doc']) ? $body['doc'] : array();
            $res  = fin_save_document($uid, $base, $doc);
            if (!empty($res['ok'])) {
                fin_json(array('ok' => true, 'version' => $res['version'], 'tx_count' => $res['tx_count']));
            } elseif (isset($res['error']) && $res['error'] === 'conflict') {
                fin_json(array('ok' => false, 'error' => 'conflict', 'version' => $res['version']), 409);
            } elseif (isset($res['error']) && $res['error'] === 'too_large') {
                fin_json(array('ok' => false, 'error' => 'too_large'), 413);
            } else {
                fin_json(array('ok' => false, 'error' => isset($res['error']) ? $res['error'] : 'save_failed'), 422);
            }
            break;
        }

        case 'backups': {
            fin_json(array('ok' => true, 'backups' => fin_list_backups($uid)));
            break;
        }

        case 'backup': {
            if ($method === 'POST') {
                $kind = isset($body['kind']) ? $body['kind'] : 'manual';
                $note = isset($body['note']) ? $body['note'] : '';
                fin_json(fin_make_backup($uid, $kind, $note));
            } else {
                $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
                $bk = fin_get_backup($uid, $id);
                if (!$bk) fin_json(array('ok' => false, 'error' => 'not_found'), 404);
                fin_json(array('ok' => true, 'backup' => $bk));
            }
            break;
        }

        case 'restore': {
            if ($method !== 'POST') fin_json(array('ok' => false, 'error' => 'bad_method'), 405);
            $id = isset($body['id']) ? (int)$body['id'] : 0;
            $bk = fin_get_backup($uid, $id);
            if (!$bk) fin_json(array('ok' => false, 'error' => 'not_found'), 404);
            // Текущую версию читаем, чтобы корректно пройти оптимистичную блокировку
            $cur = fin_get_document($uid);
            $res = fin_save_document($uid, $cur['version'], $bk['doc']);
            if (!empty($res['ok'])) fin_json(array('ok' => true, 'version' => $res['version'], 'tx_count' => $res['tx_count']));
            fin_json(array('ok' => false, 'error' => isset($res['error']) ? $res['error'] : 'restore_failed'), 422);
            break;
        }

        case 'ai': {
            if ($method !== 'POST') fin_json(array('ok' => false, 'error' => 'bad_method'), 405);
            fin_ai_proxy($cfg, $body);
            break;
        }

        case 'modulbank_accounts': {
            // Список счетов из Модульбанка (проверка подключения)
            $token = fin_modulbank_token();
            if ($token === '') fin_json(array('ok' => false, 'error' => 'no_token'), 503);
            fin_json(fin_modulbank_accounts($token));
            break;
        }

        case 'modulbank_sync': {
            if ($method !== 'POST') fin_json(array('ok' => false, 'error' => 'bad_method'), 405);
            $from = isset($body['from']) ? preg_replace('~[^0-9\-]~', '', (string)$body['from']) : '';
            $till = isset($body['till']) ? preg_replace('~[^0-9\-]~', '', (string)$body['till']) : '';
            $res  = fin_modulbank_sync($uid, $from, $till);
            if (empty($res['ok'])) {
                $err = isset($res['error']) ? $res['error'] : 'sync_failed';
                fin_json($res, $err === 'no_token' ? 503 : 502);
            }
            fin_json($res);
            break;
        }

        case 'insights': {
            // GET — вернуть кэш AI-инсайтов; POST {tips, data_sig} — сохранить.
            if ($method === 'POST') {
                $tips = isset($body['tips']) && is_array($body['tips']) ? $body['tips'] : array();
                $sig  = isset($body['data_sig']) ? (string)$body['data_sig'] : '';
                $r = fin_save_insights($uid, $tips, $sig);
                if (empty($r['ok'])) fin_json($r, 422);
                fin_json(array('ok' => true));
            } else {
                $ins = fin_get_insights($uid);
                fin_json(array('ok' => true, 'insights' => $ins));
            }
            break;
        }

        case 'apply_rules': {
            // Разовый пересчёт уже сохранённых операций по текущим правилам:
            // карточные счета и копилка → переводы (вне P&L) + сами счета убираются из справочника.
            if ($method !== 'POST') fin_json(array('ok' => false, 'error' => 'bad_method'), 405);
            $res = fin_apply_account_rules($uid);
            if (empty($res['ok'])) fin_json($res, 422);
            fin_json($res);
            break;
        }

        default:
            fin_json(array('ok' => false, 'error' => 'bad_action'), 400);
    }
} catch (Exception $e) {
    fin_json(array('ok' => false, 'error' => 'server_error'), 500);
}

/**
 * Прокси к DeepSeek. Принимает тело от app.js вида
 *   {provider:'deepseek', model, max_tokens, system, messages:[{role,content}]}
 * и возвращает {content:[{text: <ответ модели>}]} — формат, который ждёт app.js.
 */
function fin_ai_proxy($cfg, $body) {
    $key = isset($cfg['DEEPSEEK_API_KEY']) ? $cfg['DEEPSEEK_API_KEY'] : '';
    if ($key === '') fin_json(array('ok' => false, 'error' => 'no_ai_key'), 503);

    $model  = isset($body['model']) ? (string)$body['model'] : 'deepseek-chat';
    $maxTok = isset($body['max_tokens']) ? (int)$body['max_tokens'] : 1500;
    if ($maxTok < 1 || $maxTok > 8000) $maxTok = 1500;

    $messages = array();
    if (!empty($body['system'])) {
        $messages[] = array('role' => 'system', 'content' => (string)$body['system']);
    }
    if (!empty($body['messages']) && is_array($body['messages'])) {
        foreach ($body['messages'] as $m) {
            if (!is_array($m) || !isset($m['role']) || !isset($m['content'])) continue;
            $role = in_array($m['role'], array('system', 'user', 'assistant'), true) ? $m['role'] : 'user';
            $messages[] = array('role' => $role, 'content' => (string)$m['content']);
        }
    }
    if (!$messages) fin_json(array('ok' => false, 'error' => 'empty_messages'), 400);

    $payload = json_encode(array(
        'model'      => $model === 'deepseek-chat' ? 'deepseek-chat' : 'deepseek-chat',
        'max_tokens' => $maxTok,
        'messages'   => $messages,
    ), JSON_UNESCAPED_UNICODE);

    $ch = curl_init('https://api.deepseek.com/chat/completions');
    curl_setopt_array($ch, array(
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => $payload,
        CURLOPT_TIMEOUT        => 60,
        CURLOPT_HTTPHEADER     => array('Content-Type: application/json', 'Authorization: Bearer ' . $key),
    ));
    $raw  = curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($raw === false || $code < 200 || $code >= 300) {
        fin_json(array('ok' => false, 'error' => 'ai_upstream', 'code' => $code), 502);
    }
    $j = json_decode($raw, true);
    $text = '';
    if (is_array($j) && isset($j['choices'][0]['message']['content'])) {
        $text = (string)$j['choices'][0]['message']['content'];
    }
    // Формат, который умеет читать app.js: data.content[0].text (с запасным data.result)
    fin_json(array('content' => array(array('text' => $text)), 'result' => $text));
}
