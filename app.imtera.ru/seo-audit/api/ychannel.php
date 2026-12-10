<?php
/**
 * Платный канал (Яндекс.Директ), режим чтения. Имя эндпоинта нейтральное —
 * чтобы блокировщики рекламы (uBlock/AdGuard) не резали запросы, как это происходит
 * с адресами, содержащими «direct/ads/campaign».
 *  GET  ?project=<id>[&days=30]     → статус подключения + кампании со статистикой
 *  GET  ?project=<id>&item=<cid>    → группы и объявления кампании
 *  POST {project, action:analyze}   → ИИ-разбор кампаний (DeepSeek)
 */
require_once __DIR__ . '/../lib/auth.php';
require_once __DIR__ . '/../lib/projects.php';
require_once __DIR__ . '/../lib/direct.php';
require_once __DIR__ . '/../lib/direct_builder.php';

header('Content-Type: application/json; charset=utf-8');
$cfg = app_config();
$user = auth_current_user();
if (!$user) { http_response_code(401); echo json_encode(array('ok'=>false,'error'=>'auth required')); exit; }

try {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $body = json_decode(file_get_contents('php://input'), true);
        $project_id = isset($body['project']) ? (int)$body['project'] : 0;
        $project = project_get($project_id, $user['id']);
        if (!$project) { http_response_code(404); echo json_encode(array('ok'=>false,'error'=>'not found')); exit; }
        $action = isset($body['action']) ? $body['action'] : '';

        // Клиентский аккаунт представителя (Client-Login) — применяем ко всем вызовам Директа ниже.
        $pints0 = project_integrations($project_id);
        if (!empty($pints0['yandex_direct']['meta'])) {
            $dm0 = json_decode($pints0['yandex_direct']['meta'], true);
            if (is_array($dm0) && !empty($dm0['client_login'])) direct_client_login($dm0['client_login']);
        }

        // Сохранить выбранный клиентский аккаунт Директа (логин для Client-Login; пусто — свой аккаунт токена).
        if ($action === 'set_account') {
            $login = isset($body['login']) ? trim((string)$body['login']) : '';
            project_integration_meta_merge($project_id, 'yandex_direct', array('client_login' => $login));
            direct_overview_cache_clear($project_id);
            direct_detail_cache_clear($project_id);
            echo json_encode(array('ok'=>true, 'login'=>$login), JSON_UNESCAPED_UNICODE); exit;
        }

        if ($action === 'analyze') {
            if (empty($cfg['DEEPSEEK_API_KEY'])) { echo json_encode(array('ok'=>false,'error'=>'no_ai_key')); exit; }
            // Используем уже загруженные данные с фронта (быстро, без повторных вызовов API).
            if (!empty($body['overview']) && is_array($body['overview']) && isset($body['overview']['items'])) {
                $ov = $body['overview'];
                if (!isset($ov['totals'])) $ov['totals'] = array('impr'=>0,'clicks'=>0,'cost'=>0,'conv'=>0,'ctr'=>0,'cpc'=>0,'cpa'=>null);
                if (!isset($ov['from'])) $ov['from'] = date('Y-m-d', strtotime('-29 day'));
                if (!isset($ov['to'])) $ov['to'] = date('Y-m-d');
            } else {
                $token = project_get_token($project_id, 'yandex_direct');
                if (!$token) { echo json_encode(array('ok'=>false,'error'=>'not_linked')); exit; }
                $ov = direct_overview($token, isset($body['days'])?(int)$body['days']:30);
                if (isset($ov['error'])) { echo json_encode(array('ok'=>false,'error'=>$ov['error'],'message'=>isset($ov['message'])?$ov['message']:'')); exit; }
            }
            require_once __DIR__ . '/seo_engine.php'; // call_deepseek()
            $lines = array();
            foreach ($ov['items'] as $c) {
                $lines[] = sprintf('%s | показы %d, клики %d, CTR %s%%, расход %s₽, CPC %s₽, конверсии %d, CPA %s',
                    $c['name'], $c['impressions'], $c['clicks'], $c['ctr'], $c['cost'], $c['cpc'], $c['conversions'], $c['cpa']!==null?($c['cpa'].'₽'):'—');
            }
            $t = $ov['totals'];
            $prompt = "Ты специалист по контекстной рекламе. Проанализируй кампании Яндекс.Директ за период {$ov['from']}–{$ov['to']} для сайта {$project['domain']}.\n"
                . "Итого: показы {$t['impr']}, клики {$t['clicks']}, CTR {$t['ctr']}%, расход {$t['cost']}₽, конверсии {$t['conv']}, CPA " . ($t['cpa']!==null?($t['cpa'].'₽'):'—') . ".\n"
                . "Кампании:\n" . implode("\n", $lines) . "\n\n"
                . "Дай сжато: 1) общая оценка эффективности; 2) 3-5 конкретных шагов для улучшения (каждый одним коротким предложением); 3) на что обратить внимание по бюджету/ставкам. Без воды.";
            try { $answer = call_deepseek($prompt, $cfg['DEEPSEEK_API_KEY'], 700); }
            catch (Throwable $e) { echo json_encode(array('ok'=>false,'error'=>'ai_failed','message'=>$e->getMessage())); exit; }
            echo json_encode(array('ok'=>true, 'analysis'=>$answer, 'overview'=>$ov), JSON_UNESCAPED_UNICODE); exit;
        }
        if ($action === 'recommend') {
            // Этап 1: рекомендации по семантике/ставкам одной кампании. Только чтение — ничего не пишем.
            if (empty($cfg['DEEPSEEK_API_KEY'])) { echo json_encode(array('ok'=>false,'error'=>'no_ai_key')); exit; }
            $cid = isset($body['item']) ? (int)$body['item'] : 0;
            $cname = isset($body['name']) ? (string)$body['name'] : '';
            if (!$cid) { echo json_encode(array('ok'=>false,'error'=>'no_campaign')); exit; }
            $token = project_get_token($project_id, 'yandex_direct');
            if (!$token) { echo json_encode(array('ok'=>false,'error'=>'not_linked')); exit; }
            // Цели проекта — чтобы конверсии/CPA по ключам считались как «Заявки»
            $ints = project_integrations($project_id);
            $goals = array();
            if (!empty($ints['yandex_metrika']['meta'])) {
                $m = json_decode($ints['yandex_metrika']['meta'], true);
                if (!empty($m['goals']) && is_array($m['goals'])) $goals = array_map('intval', $m['goals']);
            }
            $kw = direct_keywords_overview($token, $cid, 30, $goals);
            if (isset($kw['error'])) { echo json_encode(array('ok'=>false,'error'=>$kw['error'],'message'=>isset($kw['message'])?$kw['message']:'')); exit; }
            $items = $kw['keywords'];
            if (empty($items)) { echo json_encode(array('ok'=>true, 'keywords'=>array(), 'recommendations'=>'В кампании нет ключевых фраз для анализа.')); exit; }
            // Готовим строки для ИИ: топ по расходу (ограничим, чтобы уложиться в контекст)
            $lines = array();
            foreach (array_slice($items, 0, 40) as $k) {
                $lines[] = sprintf('«%s» | ставка %s₽, показы %d, клики %d, расход %s₽, конверсии %d, CPA %s',
                    $k['keyword'], $k['bid']!==null?$k['bid']:'—', $k['impressions'], $k['clicks'],
                    $k['cost'], $k['conversions'], $k['cpa']!==null?($k['cpa'].'₽'):'—');
            }
            require_once __DIR__ . '/seo_engine.php';
            $prompt = "Ты специалист по контекстной рекламе Яндекс.Директ. Кампания «{$cname}» сайта {$project['domain']}, данные за 30 дней.\n"
                . "Ключевые фразы (ставка и статистика):\n" . implode("\n", $lines) . "\n\n"
                . "Дай список КОНКРЕТНЫХ правок, каждая отдельной строкой в формате: «действие — фраза — причина». "
                . "Действия: поднять ставку / снизить ставку / остановить фразу / оставить как есть только для важных. "
                . "Отметь фразы, где есть расход без конверсий (кандидаты на снижение/остановку) и фразы с дешёвыми конверсиями (кандидаты на рост ставки). "
                . "В конце 1-2 строки: какие минус-слова или новые фразы стоит проверить. Без воды, по делу.";
            try { $answer = call_deepseek($prompt, $cfg['DEEPSEEK_API_KEY'], 900); }
            catch (Throwable $e) { echo json_encode(array('ok'=>false,'error'=>'ai_failed','message'=>$e->getMessage())); exit; }
            echo json_encode(array('ok'=>true, 'keywords'=>$items, 'recommendations'=>$answer, 'statsError'=>$kw['statsError']), JSON_UNESCAPED_UNICODE); exit;
        }

        // ── Билдер кампаний (Этап 1: бриф). Ничего в Директ не пишем. ──
        if ($action === 'brief_save') {
            $data = brief_save($project_id, isset($body['brief']) ? $body['brief'] : array());
            echo json_encode(array('ok'=>true, 'brief'=>$data), JSON_UNESCAPED_UNICODE); exit;
        }
        if ($action === 'brief_assist') {
            $landing = isset($body['landing']) ? (string)$body['landing'] : '';
            $r = brief_assist($project, $landing);
            if (isset($r['error'])) { echo json_encode(array('ok'=>false,'error'=>$r['error'],'message'=>isset($r['message'])?$r['message']:'')); exit; }
            echo json_encode(array('ok'=>true, 'suggest'=>$r), JSON_UNESCAPED_UNICODE); exit;
        }
        // ── Этап 2: генерация черновика структуры (семантика + группы + объявления). В Директ не пишем. ──
        if ($action === 'draft_generate') {
            $brief = brief_get($project_id);
            $append = !empty($body['append']);
            $r = draft_generate($project_id, $project, $brief, $append);
            if (isset($r['error'])) { echo json_encode(array('ok'=>false,'error'=>$r['error'],'message'=>isset($r['message'])?$r['message']:'')); exit; }
            echo json_encode(array('ok'=>true, 'draft'=>$r['draft'], 'semanticsCount'=>$r['semanticsCount']), JSON_UNESCAPED_UNICODE); exit;
        }
        if ($action === 'draft_save') {
            $data = draft_save($project_id, isset($body['draft']) ? $body['draft'] : array());
            echo json_encode(array('ok'=>true, 'draft'=>$data), JSON_UNESCAPED_UNICODE); exit;
        }
        // ── Этап 4: заливка одной кампании черновика в Директ (на паузе). Реальная запись в кабинет. ──
        if ($action === 'draft_deploy') {
            $token = project_get_token($project_id, 'yandex_direct');
            if (!$token) { echo json_encode(array('ok'=>false,'error'=>'not_linked','message'=>'Директ не подключён к проекту')); exit; }
            $idx = isset($body['index']) ? (int)$body['index'] : -1;
            if ($idx < 0) { echo json_encode(array('ok'=>false,'error'=>'no_index')); exit; }
            $r = draft_deploy($project_id, $token, $idx);
            if (isset($r['error'])) { echo json_encode(array('ok'=>false,'error'=>$r['error'],'message'=>isset($r['message'])?$r['message']:'')); exit; }
            echo json_encode(array('ok'=>true, 'report'=>$r['report']), JSON_UNESCAPED_UNICODE); exit;
        }
        if ($action === 'draft_city_ai') {
            // Сохраняем присланный черновик (актуальные правки), затем разбиваем группу по городам через ИИ
            $draftIn = isset($body['draft']) && is_array($body['draft']) ? $body['draft'] : null;
            if ($draftIn) draft_save($project_id, $draftIn);
            $ci = isset($body['ci']) ? (int)$body['ci'] : -1;
            $gi = isset($body['gi']) ? (int)$body['gi'] : -1;
            if ($ci < 0 || $gi < 0) { echo json_encode(array('ok'=>false,'error'=>'no_index')); exit; }
            $r = draft_city_ai($project_id, $project, $ci, $gi, $draftIn);
            if (isset($r['error'])) { echo json_encode(array('ok'=>false,'error'=>$r['error'],'message'=>isset($r['message'])?$r['message']:'')); exit; }
            echo json_encode(array('ok'=>true, 'draft'=>$r['draft'], 'cities'=>$r['cities']), JSON_UNESCAPED_UNICODE); exit;
        }
        // ── Этап 5: полная синхронизация уже залитой кампании с Директом ──
        if ($action === 'draft_sync') {
            $token = project_get_token($project_id, 'yandex_direct');
            if (!$token) { echo json_encode(array('ok'=>false,'error'=>'not_linked','message'=>'Директ не подключён')); exit; }
            if (isset($body['draft'])) draft_save($project_id, $body['draft']);
            $idx = isset($body['index']) ? (int)$body['index'] : -1;
            if ($idx < 0) { echo json_encode(array('ok'=>false,'error'=>'no_index')); exit; }
            // Удаление живых объектов в Директе — только по явному подтверждению (иначе безопасный режим)
            $allowDelete = !empty($body['confirmDelete']);
            $r = draft_sync($project_id, $token, $idx, $allowDelete);
            if (isset($r['error'])) { echo json_encode(array('ok'=>false,'error'=>$r['error'],'message'=>isset($r['message'])?$r['message']:'')); exit; }
            echo json_encode(array('ok'=>true, 'report'=>$r['report'], 'draft'=>draft_get($project_id)), JSON_UNESCAPED_UNICODE); exit;
        }
        // ── Пересборка залитой кампании: удалить все группы/объявления и залить заново из черновика (ID кампании сохраняется) ──
        if ($action === 'draft_redeploy') {
            $token = project_get_token($project_id, 'yandex_direct');
            if (!$token) { echo json_encode(array('ok'=>false,'error'=>'not_linked','message'=>'Директ не подключён')); exit; }
            if (isset($body['draft'])) draft_save($project_id, $body['draft']);
            $idx = isset($body['index']) ? (int)$body['index'] : -1;
            if ($idx < 0) { echo json_encode(array('ok'=>false,'error'=>'no_index')); exit; }
            $r = draft_redeploy($project_id, $token, $idx);
            if (isset($r['error'])) { echo json_encode(array('ok'=>false,'error'=>$r['error'],'message'=>isset($r['message'])?$r['message']:'')); exit; }
            echo json_encode(array('ok'=>true, 'report'=>$r['report'], 'draft'=>draft_get($project_id)), JSON_UNESCAPED_UNICODE); exit;
        }
        // ── Обратная синхронизация: загрузить структуру кампании ИЗ Директа в наш черновик ──
        if ($action === 'draft_import') {
            $token = project_get_token($project_id, 'yandex_direct');
            if (!$token) { echo json_encode(array('ok'=>false,'error'=>'not_linked','message'=>'Директ не подключён')); exit; }
            $idx = isset($body['index']) ? (int)$body['index'] : -1;
            if ($idx < 0) { echo json_encode(array('ok'=>false,'error'=>'no_index')); exit; }
            $r = draft_import_from_direct($project_id, $token, $idx);
            if (isset($r['error'])) { echo json_encode(array('ok'=>false,'error'=>$r['error'],'message'=>isset($r['message'])?$r['message']:'')); exit; }
            echo json_encode(array('ok'=>true, 'report'=>$r['report'], 'draft'=>draft_get($project_id)), JSON_UNESCAPED_UNICODE); exit;
        }
        // ── Подбор ключей из статистики (Wordstat + Метрика + Директ), фильтр по памяти проекта ──
        if ($action === 'kw_suggest') {
            $mode = (isset($body['mode']) && $body['mode'] === 'minus') ? 'minus' : 'keyword';
            $seed = isset($body['seed']) ? (string)$body['seed'] : '';
            $existing = isset($body['existing']) && is_array($body['existing']) ? $body['existing'] : array();
            // Источники по умолчанию: ключи — все 3; минусы — Wordstat+Директ
            $def = ($mode === 'minus') ? array('wordstat','direct') : array('wordstat','metrika','direct');
            $want = isset($body['sources']) && is_array($body['sources']) ? $body['sources'] : $def;
            $pints = project_integrations($project_id);
            $src = array('wordstat' => in_array('wordstat', $want));
            if (in_array('metrika', $want) && !empty($pints['yandex_metrika']['ext_id'])) {
                $mt = project_get_token($project_id, 'yandex_metrika');
                if ($mt) { $src['metrika_token'] = $mt; $src['metrika_counter'] = $pints['yandex_metrika']['ext_id']; }
            }
            if (in_array('direct', $want)) {
                $dt = project_get_token($project_id, 'yandex_direct');
                if ($dt) $src['direct_token'] = $dt;
            }
            $brief = brief_get($project_id);
            $list = builder_kw_suggest($project_id, $project, is_array($brief)?$brief:array(), $seed, $existing, $src, $mode);
            echo json_encode(array('ok'=>true, 'items'=>$list, 'mode'=>$mode), JSON_UNESCAPED_UNICODE); exit;
        }
        if ($action === 'draft_regen_ad') {
            $brief = brief_get($project_id);
            $gname = isset($body['group']) ? (string)$body['group'] : '';
            $kws   = isset($body['keywords']) && is_array($body['keywords']) ? $body['keywords'] : array();
            $avoid = isset($body['avoid']) ? (string)$body['avoid'] : '';
            $r = draft_regen_ad($project, $brief, $gname, $kws, $avoid);
            if (isset($r['error'])) { echo json_encode(array('ok'=>false,'error'=>$r['error'],'message'=>isset($r['message'])?$r['message']:'')); exit; }
            echo json_encode(array('ok'=>true, 'ad'=>$r['ad']), JSON_UNESCAPED_UNICODE); exit;
        }
        // ── РСЯ-изображения: промт для генерации (ИИ) и загрузка готовой картинки в аккаунт Директа ──
        if ($action === 'utm_assist') {
            $brief = brief_get($project_id);
            $r = builder_utm_assist($project, is_array($brief)?$brief:array());
            echo json_encode(array('ok'=>true, 'utm'=>$r['utm']), JSON_UNESCAPED_UNICODE); exit;
        }
        if ($action === 'draft_gen_group') {
            $brief = brief_get($project_id);
            $ctype = (isset($body['ctype']) && $body['ctype'] === 'rsya') ? 'rsya' : 'search';
            $names = isset($body['names']) && is_array($body['names']) ? $body['names'] : array();
            $r = draft_gen_group($project_id, $project, is_array($brief)?$brief:array(), $ctype, $names);
            if (isset($r['error'])) { echo json_encode(array('ok'=>false,'error'=>$r['error'],'message'=>isset($r['message'])?$r['message']:'')); exit; }
            echo json_encode(array('ok'=>true, 'group'=>$r['group']), JSON_UNESCAPED_UNICODE); exit;
        }
        if ($action === 'img_prompt') {
            $brief = brief_get($project_id);
            $gname = isset($body['group']) ? (string)$body['group'] : '';
            $atitle = isset($body['title']) ? (string)$body['title'] : '';
            $r = builder_img_prompt($project, is_array($brief)?$brief:array(), $gname, $atitle);
            if (isset($r['error'])) { echo json_encode(array('ok'=>false,'error'=>$r['error'],'message'=>isset($r['message'])?$r['message']:'')); exit; }
            echo json_encode(array('ok'=>true, 'prompt'=>$r['prompt']), JSON_UNESCAPED_UNICODE); exit;
        }
        if ($action === 'img_upload') {
            $token = project_get_token($project_id, 'yandex_direct');
            if (!$token) { echo json_encode(array('ok'=>false,'error'=>'not_linked','message'=>'Директ не подключён к проекту')); exit; }
            $data = isset($body['image']) ? (string)$body['image'] : '';
            $name = isset($body['name']) ? (string)$body['name'] : ('rsya_' . $project_id);
            if ($data === '') { echo json_encode(array('ok'=>false,'error'=>'no_image')); exit; }
            $r = builder_img_upload($token, $name, $data);
            if (isset($r['error'])) { echo json_encode(array('ok'=>false,'error'=>$r['error'],'message'=>isset($r['message'])?$r['message']:'')); exit; }
            echo json_encode(array('ok'=>true, 'hash'=>$r['hash']), JSON_UNESCAPED_UNICODE); exit;
        }

        if ($action === 'collect') {
            // Разовый сбор истории по кнопке — чтобы не ждать ночного крона
            $token = project_get_token($project_id, 'yandex_direct');
            if (!$token) { echo json_encode(array('ok'=>false,'error'=>'not_linked')); exit; }
            $ints = project_integrations($project_id);
            $goals = array();
            if (!empty($ints['yandex_metrika']['meta'])) {
                $m = json_decode($ints['yandex_metrika']['meta'], true);
                if (!empty($m['goals']) && is_array($m['goals'])) $goals = array_map('intval', $m['goals']);
            }
            $r = direct_stats_collect($project_id, $token, $goals, 30);
            if (isset($r['error'])) { echo json_encode(array('ok'=>false,'error'=>$r['error'],'message'=>isset($r['message'])?$r['message']:'')); exit; }
            // Сброс кэша сводки и групп/объявлений — «Обновить» подтягивает всё свежее сразу
            direct_overview_cache_clear($project_id);
            direct_detail_cache_clear($project_id);
            echo json_encode(array('ok'=>true, 'rows'=>$r['rows'], 'series'=>direct_stats_series($project_id, 30)), JSON_UNESCAPED_UNICODE); exit;
        }
        http_response_code(400); echo json_encode(array('ok'=>false,'error'=>'bad request')); exit;
    }

    // Диагностика доступности ИИ (не требует проекта)
    if (isset($_GET['aitest'])) {
        require_once __DIR__ . '/seo_engine.php';
        $t0 = microtime(true);
        try { $ans = call_deepseek('Ответь одним словом: тест', $cfg['DEEPSEEK_API_KEY'], 20); $err = null; }
        catch (Throwable $e) { $ans = null; $err = $e->getMessage(); }
        echo json_encode(array('ok'=>true, 'ai'=>$ans, 'error'=>$err, 'seconds'=>round(microtime(true)-$t0,1)), JSON_UNESCAPED_UNICODE); exit;
    }

    $project_id = isset($_GET['project']) ? (int)$_GET['project'] : 0;
    if (!$project_id && isset($_GET['debug'])) {
        $rows = db()->prepare('SELECT p.id FROM projects p JOIN project_integrations i ON i.project_id=p.id
                               WHERE p.user_id=? AND i.provider="yandex_direct" AND i.access_token IS NOT NULL ORDER BY p.id LIMIT 1');
        $rows->execute(array($user['id']));
        $project_id = (int)$rows->fetchColumn();
    }
    $project = project_get($project_id, $user['id']);
    if (!$project) { http_response_code(404); echo json_encode(array('ok'=>false,'error'=>'not found')); exit; }

    $ints = project_integrations($project_id);

    // Список доступных аккаунтов Директа: свой (из токена) + клиентские аккаунты организации/агентства.
    // Выполняется БЕЗ Client-Login, чтобы увидеть и представителя, и его клиентов (напр. аккаунт eLama).
    if (isset($_GET['accounts'])) {
        $token = project_get_token($project_id, 'yandex_direct');
        if (!$token) { echo json_encode(array('ok'=>true, 'linked'=>true, 'error'=>'reconnect')); exit; }
        $self = direct_api('clients', 'get', array('FieldNames'=>array('Login','ClientId','Type')), $token);
        $ag   = direct_api('agencyclients', 'get', array('FieldNames'=>array('Login','ClientId')), $token);
        $list = array(); $seen = array();
        foreach ((isset($self['result']['Clients'])?$self['result']['Clients']:array()) as $c) {
            $lg = isset($c['Login']) ? $c['Login'] : ''; if ($lg!=='' && empty($seen[$lg])) { $seen[$lg]=1; $list[]=array('login'=>$lg,'self'=>true); }
        }
        foreach ((isset($ag['result']['Clients'])?$ag['result']['Clients']:array()) as $c) {
            $lg = isset($c['Login']) ? $c['Login'] : ''; if ($lg!=='' && empty($seen[$lg])) { $seen[$lg]=1; $list[]=array('login'=>$lg,'self'=>false); }
        }
        $cur = '';
        if (!empty($ints['yandex_direct']['meta'])) { $dm=json_decode($ints['yandex_direct']['meta'],true); if (is_array($dm)&&!empty($dm['client_login'])) $cur=$dm['client_login']; }
        echo json_encode(array('ok'=>true, 'accounts'=>$list, 'current'=>$cur,
            'agencyError'=>isset($ag['error'])?$ag['error']:null,
            'selfError'=>isset($self['error'])?$self['error']:null), JSON_UNESCAPED_UNICODE); exit;
    }

    // Проба доступа к конкретному клиентскому логину (Client-Login). Не сохраняет выбор —
    // просто проверяет, пускает ли API токен к этому аккаунту (для аккаунтов eLama/организации,
    // которые не видны в agencyclients). Успех = clients.get вернул логин и валюту.
    if (isset($_GET['probe'])) {
        $token = project_get_token($project_id, 'yandex_direct');
        if (!$token) { echo json_encode(array('ok'=>true, 'linked'=>true, 'error'=>'reconnect')); exit; }
        $login = trim((string)$_GET['probe']);
        direct_client_login($login);
        $r = direct_api('clients', 'get', array('FieldNames'=>array('Login','Currency','ClientId')), $token);
        direct_client_login('');
        if (isset($r['error'])) { echo json_encode(array('ok'=>false, 'error'=>$r['error'], 'message'=>isset($r['message'])?$r['message']:''), JSON_UNESCAPED_UNICODE); exit; }
        $c = isset($r['result']['Clients'][0]) ? $r['result']['Clients'][0] : null;
        echo json_encode(array('ok'=>true, 'login'=>$c&&isset($c['Login'])?$c['Login']:'', 'currency'=>$c&&isset($c['Currency'])?$c['Currency']:''), JSON_UNESCAPED_UNICODE); exit;
    }

    // Если в проекте выбран клиентский аккаунт представителя — все вызовы Директа идут с его Client-Login.
    if (!empty($ints['yandex_direct']['meta'])) {
        $dm = json_decode($ints['yandex_direct']['meta'], true);
        if (is_array($dm) && !empty($dm['client_login'])) direct_client_login($dm['client_login']);
    }

    // Бриф билдера кампаний (Этап 1). Доступен и без подключённого Директа.
    if (isset($_GET['brief'])) {
        $goalsAvail = array();
        if (!empty($ints['yandex_metrika']['ext_id'])) {
            $mtoken = project_get_token($project_id, 'yandex_metrika');
            if ($mtoken) {
                require_once __DIR__ . '/../lib/yandex.php';
                $g = yandex_metrika_goals($mtoken, $ints['yandex_metrika']['ext_id']);
                if (!isset($g['error'])) $goalsAvail = $g['goals'];
            }
        }
        echo json_encode(array(
            'ok'         => true,
            'brief'      => brief_get($project_id),
            'draft'      => draft_get($project_id),
            'goalsAvail' => $goalsAvail,
            'domain'     => $project['domain'],
            'aiKey'      => !empty($cfg['DEEPSEEK_API_KEY']),
            'utmDefault' => (function(){ require_once __DIR__.'/../lib/direct.php'; return direct_default_utm(); })(),
            'wordstat'   => (function(){ require_once __DIR__.'/../lib/wordstat.php'; return wordstat_enabled(); })(),
        ), JSON_UNESCAPED_UNICODE); exit;
    }

    $linked = !empty($ints['yandex_direct']['access_token']);
    if (!$linked) { echo json_encode(array('ok'=>true, 'linked'=>false)); exit; }

    // Детали одной кампании: группы + объявления (параметр item — нейтральное имя)
    if (isset($_GET['item'])) {
        $token = project_get_token($project_id, 'yandex_direct');
        $ddays = isset($_GET['days']) ? max(1, min(365, (int)$_GET['days'])) : 30;
        $cid_req = (int)$_GET['item'];
        // Кэш готового ответа (группы/объявления с конверсиями) — если не просят обновить
        if (empty($_GET['fresh'])) {
            $hit = direct_detail_cache_get($project_id, $cid_req, $ddays);
            if ($hit) { echo json_encode($hit, JSON_UNESCAPED_UNICODE); exit; }
        }
        $det = direct_campaign_detail($token, $cid_req, $ddays);
        if (isset($det['error'])) { echo json_encode(array('ok'=>false,'error'=>$det['error'],'message'=>isset($det['message'])?$det['message']:''), JSON_UNESCAPED_UNICODE); exit; }
        // Конверсии по группам и объявлениям из Метрики (у Директа часто нули)
        $goals = array();
        if (!empty($ints['yandex_metrika']['meta'])) {
            $m = json_decode($ints['yandex_metrika']['meta'], true);
            if (!empty($m['goals']) && is_array($m['goals'])) $goals = array_map('intval', $m['goals']);
        }
        if (!empty($goals) && !empty($ints['yandex_metrika']['ext_id'])) {
            $mtoken = project_get_token($project_id, 'yandex_metrika');
            $counter = $ints['yandex_metrika']['ext_id'];
            if ($mtoken) {
                require_once __DIR__ . '/../lib/yandex.php';
                $to = date('Y-m-d'); $from = date('Y-m-d', strtotime('-' . ($ddays - 1) . ' day'));
                $gc = yandex_metrika_direct_conversions($mtoken, $counter, $from, $to, $goals, 'ym:s:directBannerGroup');
                $ac = yandex_metrika_direct_conversions($mtoken, $counter, $from, $to, $goals, 'ym:s:directBanner');
                // id Метрики ≠ id Директа, поэтому привязываем по имени (а по id — как запасной вариант)
                $norm = function($s){ return function_exists('mb_strtolower') ? mb_strtolower(trim(preg_replace('/\s+/u',' ',$s)), 'UTF-8') : strtolower(trim(preg_replace('/\s+/u',' ',$s))); };
                $gmap = isset($gc['map']) ? $gc['map'] : array();
                $amap = isset($ac['map']) ? $ac['map'] : array();
                $gnmap = array(); if (isset($gc['nmap'])) foreach ($gc['nmap'] as $k=>$v) $gnmap[$norm($k)] = (isset($gnmap[$norm($k)])?$gnmap[$norm($k)]:0)+(int)$v;
                $anmap = array(); if (isset($ac['nmap'])) foreach ($ac['nmap'] as $k=>$v) $anmap[$norm($k)] = (isset($anmap[$norm($k)])?$anmap[$norm($k)]:0)+(int)$v;
                foreach ($det['groups'] as &$g) {
                    $gid = (string)$g['id']; $gkey = $norm($g['name']);
                    $gconv = isset($gnmap[$gkey]) ? (int)$gnmap[$gkey] : (isset($gmap[$gid]) ? (int)$gmap[$gid] : 0);
                    $gcost = isset($g['stats']['cost']) ? (float)$g['stats']['cost'] : 0;
                    $g['stats']['conv'] = $gconv;
                    $g['stats']['cpa'] = $gconv ? round($gcost / $gconv, 2) : null;
                    foreach ($g['ads'] as &$a) {
                        $aid = (string)$a['id'];
                        $akey = isset($a['name']) ? $norm($a['name']) : '';
                        $aconv = ($akey!=='' && isset($anmap[$akey])) ? (int)$anmap[$akey] : (isset($amap[$aid]) ? (int)$amap[$aid] : 0);
                        $acost = isset($a['stats']['cost']) ? (float)$a['stats']['cost'] : 0;
                        $a['stats']['conv'] = $aconv;
                        $a['stats']['cpa'] = $aconv ? round($acost / $aconv, 2) : null;
                    }
                    unset($a);
                }
                unset($g);
            }
        }
        $out = array('ok'=>true, 'groups'=>$det['groups'], 'statsError'=>isset($det['statsError'])?$det['statsError']:null, 'statsErrorMsg'=>isset($det['statsErrorMsg'])?$det['statsErrorMsg']:'');
        // Кэшируем только успешный результат (без ошибки статистики)
        if (empty($out['statsError'])) direct_detail_cache_set($project_id, $cid_req, $ddays, $out);
        echo json_encode($out, JSON_UNESCAPED_UNICODE); exit;
    }

    $token = project_get_token($project_id, 'yandex_direct');
    // Привязка есть, но токен недействителен — доступ истёк, нужен реконнект
    if (!$token) {
        echo json_encode(array('ok'=>true, 'linked'=>true, 'error'=>'reconnect'), JSON_UNESCAPED_UNICODE); exit;
    }

    if (isset($_GET['debug'])) {
        $dbg = array(
            'base' => direct_base(),
            'clients' => direct_api('clients', 'get', array('FieldNames' => array('Login','Currency','ClientId','Type')), $token),
            'agencyClients' => direct_api('agencyclients', 'get', array('FieldNames' => array('Login','ClientId')), $token),
            'campaigns' => direct_api('campaigns', 'get', array('SelectionCriteria' => new stdClass(), 'FieldNames' => array('Id','Name','State','Status','StatusClarification','Type')), $token),
        );
        echo json_encode(array('ok'=>true, 'debug'=>$dbg), JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT); exit;
    }

    $days = isset($_GET['days']) ? max(1, min(365, (int)$_GET['days'])) : 30;
    $sandbox = !empty($cfg['DIRECT_SANDBOX']);
    // Цели проекта («Заявки») — чтобы конверсии в обзоре совпадали с дашбордом
    $goals = array();
    if (!empty($ints['yandex_metrika']['meta'])) {
        $m = json_decode($ints['yandex_metrika']['meta'], true);
        if (!empty($m['goals']) && is_array($m['goals'])) $goals = array_map('intval', $m['goals']);
    }
    $includeArchived = !empty($_GET['archived']);
    // Явные from/to (сегодня/вчера/произвольный) с фронта имеют приоритет над days
    $qFrom = isset($_GET['from']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['from']) ? $_GET['from'] : null;
    $qTo   = isset($_GET['to'])   && preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['to'])   ? $_GET['to']   : null;
    // Кэш сводки: собирается она медленно, поэтому держим готовый ответ сутки.
    // Ключ учитывает период/цели/архив; для режима «по дням» добавляем дату — так авто-обновление раз в сутки.
    // Байпас: ?fresh=1 (кнопка «Обновить») и ?convdebug=1 (всегда свежий для диагностики).
    $goalsK = $goals; sort($goalsK);
    $ckRange = ($qFrom && $qTo) ? ($qFrom . '_' . $qTo) : ('d' . $days . '_' . date('Y-m-d'));
    $ovCacheKey = md5($ckRange . '|' . implode(',', $goalsK) . '|' . ($includeArchived ? 1 : 0) . '|' . ($sandbox ? 1 : 0));
    $ovCacheable = empty($_GET['fresh']) && empty($_GET['convdebug']);
    if ($ovCacheable) {
        $cached = direct_overview_cache_get($project_id, $ovCacheKey);
        if ($cached !== null) { echo $cached; exit; }
    }
    $ov = direct_overview($token, $days, $goals, $includeArchived, $qFrom, $qTo);
    // Диагностика конверсий (?convdebug=1): цели, счётчик, что вернул join Метрики.
    $convDbg = array('goals'=>$goals, 'counter'=>(isset($ints['yandex_metrika']['ext_id'])?$ints['yandex_metrika']['ext_id']:null), 'mtoken'=>false, 'blockRan'=>false, 'mapSize'=>0, 'mapSample'=>array(), 'itemIds'=>array());
    if (isset($ov['error'])) {
        echo json_encode(array('ok'=>true, 'linked'=>true, 'sandbox'=>$sandbox, 'error'=>$ov['error'], 'message'=>isset($ov['message'])?$ov['message']:''), JSON_UNESCAPED_UNICODE); exit;
    }
    // Конверсии: ОСНОВНОЙ источник — отчёт Директа (Reports API с целями, разрез по кампаниям).
    // Он отдаёт конверсии по всем кампаниям, включая Мастер кампаний, и уже разложен по item'ам в direct_overview.
    // Метрику держим как ЗАПАСНОЙ источник: если у Директа по кампаниям 0, а в Метрике конверсии есть
    // (бывает при недавней привязке счётчика/иной атрибуции) — подставляем по имени кампании, без дублей.
    $ov['convSource'] = 'direct';
    if (!empty($goals) && !empty($ints['yandex_metrika']['ext_id'])) {
        $mtoken = project_get_token($project_id, 'yandex_metrika');
        $counter = $ints['yandex_metrika']['ext_id'];
        $convDbg['mtoken'] = (bool)$mtoken;
        if ($mtoken) {
            $convDbg['blockRan'] = true;
            require_once __DIR__ . '/../lib/yandex.php';
            $len = (int)floor((strtotime($ov['to']) - strtotime($ov['from'])) / 86400) + 1; if ($len < 1) $len = 1;
            $pto = date('Y-m-d', strtotime($ov['from'] . ' -1 day'));
            $pfrom = date('Y-m-d', strtotime($pto . ' -' . ($len - 1) . ' day'));
            $cm = yandex_metrika_direct_conversions($mtoken, $counter, $ov['from'], $ov['to'], $goals);
            $pm = yandex_metrika_direct_conversions($mtoken, $counter, $pfrom, $pto, $goals);
            $nmapM = isset($cm['nmap']) ? $cm['nmap'] : array();
            $sumM = 0; foreach ($nmapM as $v) $sumM += (int)$v;
            $ov['metrikaConv'] = $sumM;
            $convDbg['mapSize'] = count($nmapM);
            $convDbg['nameMap'] = $nmapM;
            $convDbg['directTotal'] = (int)(isset($ov['totals']['conv']) ? $ov['totals']['conv'] : 0);
            $convDbg['itemNames'] = array_map(function($x){ return (string)$x['name']; }, array_slice($ov['items'], 0, 12));
            if (isset($cm['error'])) $convDbg['cmError'] = $cm['error'];
            // Запасной путь: Директ по кампаниям дал 0, Метрика — нет. Привязываем по имени кампании.
            if (empty($convDbg['directTotal']) && $sumM > 0 && !isset($cm['error'])) {
                $pnmap = isset($pm['nmap']) ? $pm['nmap'] : array();
                $norm = function($s){ return function_exists('mb_strtolower') ? mb_strtolower(trim(preg_replace('/\s+/u',' ',$s)), 'UTF-8') : strtolower(trim(preg_replace('/\s+/u',' ',$s))); };
                $N = array();  foreach ($nmapM as $k=>$v)  $N[$norm($k)]  = (isset($N[$norm($k)])?$N[$norm($k)]:0) + (int)$v;
                $PN = array(); foreach ($pnmap as $k=>$v) $PN[$norm($k)] = (isset($PN[$norm($k)])?$PN[$norm($k)]:0) + (int)$v;
                $used = array();
                foreach ($ov['items'] as &$it) {
                    $key = $norm($it['name']);
                    $c = isset($N[$key]) ? (int)$N[$key] : 0;
                    $p = isset($PN[$key]) ? (int)$PN[$key] : 0;
                    $it['conversions'] = $c;
                    $it['cpa'] = $c ? round($it['cost'] / $c, 2) : null;
                    if (!isset($it['prev'])) $it['prev'] = array();
                    $it['prev']['conversions'] = $p;
                    if ($c || $p) $used[$key] = true;
                }
                unset($it);
                $sumP = 0; foreach ($pnmap as $v) $sumP += (int)$v;
                $ov['totals']['conv'] = $sumM;
                $ov['totals']['cpa'] = $sumM ? round($ov['totals']['cost'] / $sumM, 2) : null;
                if (!isset($ov['totalsPrev'])) $ov['totalsPrev'] = array();
                $ov['totalsPrev']['conv'] = $sumP;
                $ov['convSource'] = 'metrika';
                $ov['metrikaConvPrev'] = $sumP;
            }
        }
    }
    // Доход (электронная коммерция) по кампаниям из Метрики — привязываем по имени кампании,
    // независимо от целей. Плюс считаем ДРР (доля рекламных расходов = расход / доход).
    if (!empty($ints['yandex_metrika']['ext_id'])) {
        if (!isset($mtoken)) $mtoken = project_get_token($project_id, 'yandex_metrika');
        $rcounter = $ints['yandex_metrika']['ext_id'];
        if ($mtoken) {
            require_once __DIR__ . '/../lib/yandex.php';
            // Переиспользуем результат из блока конверсий, если он уже получен (без лишнего запроса).
            $rm = isset($cm) && is_array($cm) ? $cm : yandex_metrika_direct_conversions($mtoken, $rcounter, $ov['from'], $ov['to'], $goals);
            // Общий доход сайта за период — чтобы показывать столбец, если ecommerce включён,
            // даже когда по кампаниям выручка ещё не привязалась.
            $siteRev = yandex_metrika_ecommerce_total($mtoken, $rcounter, $ov['from'], $ov['to']);
            if (!isset($rm['error'])) {
                $nrev = isset($rm['nrev']) ? $rm['nrev'] : array();
                $normR = function($s){ return function_exists('mb_strtolower') ? mb_strtolower(trim(preg_replace('/\s+/u',' ',$s)), 'UTF-8') : strtolower(trim(preg_replace('/\s+/u',' ',$s))); };
                $RV = array(); foreach ($nrev as $k=>$v) $RV[$normR($k)] = (isset($RV[$normR($k)])?$RV[$normR($k)]:0) + (float)$v;
                $totRev = 0.0;
                foreach ($ov['items'] as &$it) {
                    $key = $normR($it['name']);
                    $rv = isset($RV[$key]) ? (float)$RV[$key] : 0.0;
                    $it['revenue'] = $rv;
                    $it['drr'] = $rv > 0 ? round(((float)$it['cost']) / $rv * 100, 1) : null; // ДРР, %
                    $totRev += $rv;
                }
                unset($it);
                $ov['totals']['revenue'] = $totRev;
                $ov['totals']['drr'] = $totRev > 0 ? round(((float)$ov['totals']['cost']) / $totRev * 100, 1) : null;
                // Столбец показываем, если есть выручка по кампаниям ИЛИ ecommerce активен на сайте.
                $ov['hasRevenue'] = ($totRev > 0 || $siteRev > 0);
            }
        }
    }

    // Баланс счёта + оценка «на сколько ещё хватит» (по среднему расходу за период).
    // Попадает в суточный кэш overview — для примерной оценки этого достаточно.
    if (!empty($ov['account'])) {
        $bal = direct_account_balance($token, $ov['account']);
        if ($bal && $bal['amount'] !== null) {
            $ov['balance'] = round($bal['amount'], 2);
            $ov['balanceCur'] = $bal['currency'];
            $pdays = (int)floor((strtotime($ov['to']) - strtotime($ov['from'])) / 86400) + 1; if ($pdays < 1) $pdays = 1;
            $avgDay = isset($ov['totals']['cost']) ? ((float)$ov['totals']['cost'] / $pdays) : 0;
            $ov['balanceDays'] = ($avgDay > 0) ? (int)floor($bal['amount'] / $avgDay) : null;
        }
    }
    // График: берём быстрый ряд из БД (ночной сбор). Если пусто — падаем в живой отчёт.
    $len = (int)floor((strtotime($ov['to']) - strtotime($ov['from'])) / 86400) + 1; if ($len < 1) $len = 1;
    $series = direct_stats_series($project_id, $len);
    // оставляем только точки внутри выбранного периода
    if ($series) { $series = array_values(array_filter($series, function($p) use ($ov){ return $p['date'] >= $ov['from'] && $p['date'] <= $ov['to']; })); }
    // Покрывает ли БД начало периода? В ночном сборе история копится постепенно (30 дней),
    // поэтому при длинном фильтре (90/365) начало ряда отсутствует — тянем живой ряд за весь период.
    $earliest = !empty($series) ? $series[0]['date'] : null;
    $covers = (count($series) >= 2) && $earliest && ($earliest <= date('Y-m-d', strtotime($ov['from'] . ' +2 day')));
    if (!$covers) { $live = direct_daily_series($token, $ov['from'], $ov['to'], $goals); if (count($live) >= 2) $series = $live; }
    // Конверсии для графика берём из Метрики по дням (у Директа они часто 0)
    if (!empty($goals) && !empty($ints['yandex_metrika']['ext_id'])) {
        $mtoken = isset($mtoken) ? $mtoken : project_get_token($project_id, 'yandex_metrika');
        $counter = $ints['yandex_metrika']['ext_id'];
        if ($mtoken) {
            require_once __DIR__ . '/../lib/yandex.php';
            $dc = yandex_metrika_daily_conversions($mtoken, $counter, $ov['from'], $ov['to'], $goals);
            if (!isset($dc['error'])) {
                $dm = $dc['map'];
                foreach ($series as &$pt) { $pt['conv'] = isset($dm[$pt['date']]) ? (int)$dm[$pt['date']] : 0; }
                unset($pt);
            }
        }
    }
    $resp = array('ok'=>true, 'linked'=>true, 'sandbox'=>$sandbox, 'overview'=>$ov, 'series'=>$series);
    if (!empty($_GET['convdebug'])) $resp['convDebug'] = $convDbg;
    $json = json_encode($resp, JSON_UNESCAPED_UNICODE);
    // Кладём готовый ответ в кэш на сутки (кроме диагностики и форс-обновления)
    if ($ovCacheable) direct_overview_cache_set($project_id, $ovCacheKey, $json);
    echo $json;
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(array('ok'=>false, 'error'=>'Ошибка сервера: ' . $e->getMessage()), JSON_UNESCAPED_UNICODE);
}
