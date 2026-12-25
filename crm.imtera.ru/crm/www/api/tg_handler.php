<?php
// Общая обработка входящего апдейта Telegram — используется и поллером (poll.php, long polling),
// и вебхуком (tg_webhook.php). Логика одна: апсерт bot_user, /start [slug] → привязка к проекту,
// обычное сообщение → запись в messages активного проекта. Бот пишет клиенту только после /start.
declare(strict_types=1);
require_once __DIR__ . '/tg_events.php';
require_once dirname(__DIR__) . '/_channels.php';

// Найти/создать клиента проекта по tg_id
function ensure_client(PDO $pdo, int $projId, int $tgId, ?string $fn, ?string $ln): int {
    $s = $pdo->prepare("SELECT id FROM clients WHERE tg_id=? AND project_id=?");
    $s->execute([$tgId, $projId]); $cid = $s->fetchColumn();
    if ($cid) return (int)$cid;
    $name = trim((string)$fn . ' ' . (string)$ln);
    if ($name === '') $name = 'tg' . $tgId;
    // пустой телефон → NULL: uniq_phone(project_id, phone) не применяется к NULL,
    // поэтому много Telegram-клиентов без телефона в одном проекте не конфликтуют.
    $pdo->prepare("INSERT INTO clients (project_id, name, phone, tg_id, messenger, messenger_id)
                   VALUES (?,?,?,?,?,?)")
        ->execute([$projId, $name, null, $tgId, 'telegram', (string)$tgId]);
    return (int)$pdo->lastInsertId();
}

// Обработать один апдейт. Возвращает true, если это было сообщение (для статистики поллера).
function tg_process_update(PDO $pdo, array $u): bool {
    if(isset($u['my_chat_member'])){
        groupMembership($pdo,$u['my_chat_member']);
        return true;
    }
    // нажатие инлайн-кнопки на карточке события
    if (!empty($u['callback_query'])) { tg_handle_callback($pdo, $u['callback_query']); return true; }

    $msg = $u['message'] ?? $u['edited_message'] ?? null;
    if (!$msg || (empty($msg['from']['id']) && (int)($msg['chat']['id']??0)>=0)) return false;

    $from  = $msg['from']??['id'=>0];
    $tgId  = (int)$from['id'];
    $text  = (string)($msg['text'] ?? '');
    $uname = $from['username'] ?? null;
    $fn    = $from['first_name'] ?? null;
    $ln    = $from['last_name'] ?? null;
    $chatId = $msg['chat']['id'] ?? $tgId;

    // Group conversations must never be imported into a private CRM dialogue.
    if((int)$chatId<0){
        if(!isset($u['message']))return false;
        if(!empty($msg['chat']['is_forum']) || !empty($msg['is_topic_message']))discoverTopic($pdo,$msg);
        if(trim($text)==='/connect@daily_appbot' && $tgId>0 && !isset($msg['sender_chat']) && !isset($msg['forward_origin'])
            && in_array($msg['chat']['type']??'',['group','supergroup'],true)){
            $project=groupQuery($pdo,"SELECT m.project_id FROM mini_roles m JOIN bot_users b ON b.tg_id=m.tg_id AND b.active_project_id=m.project_id
                WHERE m.tg_id=? AND m.access_level=2",[$tgId])->fetchColumn();
            if($project){
                $thread=groupThread($msg);
                $topic=$thread?($msg['reply_to_message']['forum_topic_created']['name']??''):(!empty($msg['chat']['is_forum'])?'Общая':'');
                saveDestination($pdo,(int)$project,$tgId,(int)$chatId,$thread,$msg['chat']['title']??'Группа',$topic);
                if(!empty($msg['message_id']))tg_api('deleteMessage',['chat_id'=>(string)$chatId,'message_id'=>$msg['message_id']]);
            }
            return true;
        }
        if(preg_match('~^(?:https://t\.me/daily_appbot\?startapp=post_|/post_)([a-f0-9]{24})(@daily_appbot)?$~iD',trim($text),$m)){
            if(($m[0][0]==='/')!==isset($m[2]))return true;
            if(isset($msg['forward_origin']) || isset($msg['forward_date']))return true;
            $link=groupQuery($pdo,"SELECT l.tg_id FROM mini_group_links l
                JOIN bot_users b ON b.tg_id=l.tg_id AND b.active_project_id=l.project_id
                WHERE l.code=? AND l.expires>?",[$m[1],time()])->fetch();
            if($link && (isset($msg['sender_chat']) || (int)$link['tg_id']===$tgId))
                groupBind($pdo,$msg,$m[1],'tg_api',(int)$link['tg_id']);
            return true;
        }
        if(preg_match('~^/publish_([1-9][0-9]{0,9})@daily_appbot(?: +([a-f0-9]{24}))?$~iD',trim($text),$match)){
            $eventId=(int)($match[1]??0);
            $key=$match[2]??'';
            if(isset($msg['sender_chat']))return true;
            $ticket=groupQuery($pdo,"SELECT l.code,l.game_id FROM mini_group_links l
                JOIN bot_users b ON b.tg_id=l.tg_id AND b.active_project_id=l.project_id
                WHERE l.tg_id=? AND l.expires>?",[$tgId,time()])->fetch();
            if($ticket && (!$key || hash_equals($ticket['code'],$key)) && (int)$ticket['game_id']===$eventId)groupBind($pdo,$msg,$ticket['code'],'tg_api');
        }
        return true;
    }

    // апсерт bot_user (started=1 — юзер написал боту, можно отвечать)
    $pdo->prepare("INSERT INTO bot_users (tg_id, username, first_name, last_name, started)
                   VALUES (?,?,?,?,1)
                   ON DUPLICATE KEY UPDATE username=VALUES(username), first_name=VALUES(first_name),
                                           last_name=VALUES(last_name), started=1")
        ->execute([$tgId, $uname, $fn, $ln]);

    // команда /t<id> (с опц. @bot) — постим карточку события в этот чат, триггер-сообщение удаляем
    if (preg_match('~^/t_?(\d+)(@\w+)?~', $text, $cm)) {
        tg_event_post($pdo, $chatId, (int)$cm[1], $tgId);
        tg_api('deleteMessage', ['chat_id' => (string)$chatId, 'message_id' => (int)($msg['message_id'] ?? 0)]);
        return true;
    }

    if ($text === '/games' && $chatId == $tgId) $text='/start';

    // /start [payload] — deep-link на событие (t_<id>) или привязка к проекту (slug)
    if (strpos($text, '/start') === 0) {
        $slug = trim(substr($text, 6));
        if ($chatId==$tgId && preg_match('/^court_([a-f0-9]{24})$/D',$slug,$match)) {
            $query=$pdo->prepare("SELECT id,d,start_hour FROM court_groups WHERE invite=? AND state<>'cancelled' AND visibility<>'rent'");
            $query->execute([$match[1]]);
            $game=$query->fetch();
            if($game && strtotime($game['d'].' '.$game['start_hour'].':00 Europe/Moscow')>time()){
                $pdo->prepare("INSERT INTO court_launch(tg_id,group_id,expires_at) VALUES(?,?,?)
                    ON DUPLICATE KEY UPDATE group_id=VALUES(group_id),expires_at=VALUES(expires_at)")
                    ->execute([$tgId,$game['id'],time()+900]);
                $button=['text'=>'Открыть игру','web_app'=>['url'=>'https://crm.imtera.ru/mini/?court='.$match[1]]];
                tg_api('sendMessage',['chat_id'=>(string)$chatId,'text'=>'Приглашение на игру · '.date('d.m',strtotime($game['d'])).' · '.$game['start_hour'].':00 МСК',
                    'reply_markup'=>json_encode(['inline_keyboard'=>[[$button]]],JSON_UNESCAPED_UNICODE)]);
            }else tg_api('sendMessage',['chat_id'=>(string)$chatId,'text'=>'Игра уже началась или приглашение недействительно.']);
            tg_api('deleteMessage',['chat_id'=>(string)$chatId,'message_id'=>(int)$msg['message_id']]);
            return true;
        }
        if (preg_match('~^t_?(\d+)$~', $slug, $sm)) {
            tg_event_post($pdo, $chatId, (int)$sm[1], $tgId);
            tg_api('deleteMessage', ['chat_id' => (string)$chatId, 'message_id' => (int)($msg['message_id'] ?? 0)]);
            return true;
        }
        $active=$pdo->prepare("SELECT active_project_id FROM bot_users WHERE tg_id=?");
        $active->execute([$tgId]);
        $projId=(int)($active->fetchColumn() ?: 1);
        if ($slug !== '') {
            $ps = $pdo->prepare("SELECT id FROM projects WHERE slug=?");
            $ps->execute([$slug]); $pid = $ps->fetchColumn();
            if ($pid) $projId = (int)$pid;
        }
        $pdo->prepare("UPDATE bot_users SET active_project_id=? WHERE tg_id=?")->execute([$projId, $tgId]);
        ensure_client($pdo, $projId, $tgId, $fn, $ln);
        if ($chatId == $tgId) {
            tg_api('deleteMessage', ['chat_id'=>(string)$chatId, 'message_id'=>(int)$msg['message_id']]);
        }
        return true;
    }

    // обычное сообщение → активный проект юзера
    $bs = $pdo->prepare("SELECT active_project_id FROM bot_users WHERE tg_id=?");
    $bs->execute([$tgId]);
    $projId = (int)($bs->fetchColumn() ?: 1);
    $cid = ensure_client($pdo, $projId, $tgId, $fn, $ln);

    if ($text !== '') {
        $chId = channel_id_by_type($pdo, $projId, 'telegram');
        $convId = conversation_upsert($pdo, $projId, $chId, $cid, (string)$tgId);
        $pdo->prepare("INSERT INTO messages (project_id, channel_id, conversation_id, client_id, tg_id, direction, kind, text, tg_message_id, ext_message_id, status)
                       VALUES (?,?,?,?,?, 'in', 'chat', ?, ?, ?, 'received')")
            ->execute([$projId, $chId, $convId, $cid, $tgId, $text, (int)($msg['message_id'] ?? 0) ?: null, (string)($msg['message_id'] ?? '') ?: null]);
        conversation_touch($pdo, $convId, 'in');
    }
    return true;
}
