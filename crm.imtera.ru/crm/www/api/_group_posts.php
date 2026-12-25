<?php
declare(strict_types=1);

function groupQuery(PDO $db,string $sql,array $args=[]): PDOStatement {
    $q=$db->prepare($sql);
    $q->execute($args);
    return $q;
}

function groupThread(array $msg): int {
    return !empty($msg['is_topic_message']) && ($msg['message_thread_id']??0)>1 ? (int)$msg['message_thread_id'] : 0;
}
function shareMessage(string $status): string {
    return [
        'sent'=>'Опубликовано',
        'updated'=>'Карточка обновлена',
        'same'=>'Карточка уже опубликована',
        'busy'=>'Карточка обновляется. Повторите через несколько секунд.',
        'missing'=>'Событие завершилось, отменено или недоступно.',
        'anonymous'=>'Telegram не подтвердил права администратора. Для первой публикации отправьте ссылку от своего имени.',
        'rights'=>'В группе ограничена отправка сообщений. Нужны права администратора Telegram.',
        'check'=>'Не удалось проверить права. Убедитесь, что бот добавлен в группу.',
        'topic'=>'Тема закрыта или удалена. Откройте её или выберите другую.',
        'denied'=>'Бот не может писать в чат. Проверьте его участие и разрешение на отправку сообщений.',
        'deleted'=>'Старая карточка удалена. Повторите публикацию.',
        'rate'=>'Telegram временно ограничил отправку. Подождите и повторите.',
        'format'=>'Telegram отклонил текст. Проверьте длину и оформление описания.',
        'timeout'=>'Telegram не подтвердил отправку. Перед повтором проверьте чат.',
        'failed'=>'Не удалось опубликовать. Проверьте чат и повторите попытку.'
    ][$status]??'Не удалось подтвердить публикацию.';
}
function shareResult(PDO $db,string $code,array $msg,string $status,int $expires): void {
    $title=mb_substr((string)($msg['chat']['title']??'Группа'),0,120);
    $thread=groupThread($msg);
    if($thread)$title.=' · Тема №'.$thread;
    elseif(!empty($msg['chat']['is_forum']))$title.=' · Общая';
    groupQuery($db,'REPLACE INTO mini_share_results(code,chat_id,thread_id,title,outcome,expires) VALUES(?,?,?,?,?,?)',
        [$code,$msg['chat']['id'],$thread,$title,$status,$expires]);
}

function groupBind(PDO $db,array $msg,string $code,callable $send,int $owner=0): void {
    $anonymous=isset($msg['sender_chat']);
    $tg=$anonymous?$owner:(int)($msg['from']['id']??0);
    $chat=(int)$msg['chat']['id'];
    if(!$tg || $chat>=0 || ($anonymous && (int)($msg['sender_chat']['id']??0)!==$chat) || !in_array($msg['chat']['type']??'',['group','supergroup'],true))return;
    $sql="SELECT l.project_id,l.game_id,l.expires FROM mini_group_links l JOIN mini_roles m ON m.project_id=l.project_id AND m.tg_id=l.tg_id
          WHERE l.code=? AND l.tg_id=? AND l.expires>? AND m.access_level=2";
    $link=groupQuery($db,$sql,[$code,$tg,time()])->fetch();
    if(!$link)return;
    $pid=(int)$link['project_id'];
    $thread=groupThread($msg);
    if(!$link['game_id'])return;
    $check=$send('getChatAdministrators',['chat_id'=>(string)$chat]);
    $allowed=false;
    foreach($check['result']??[] as $admin)
        if((int)$admin['user']['id']===$tg && in_array($admin['status'],['creator','administrator'],true))$allowed=true;
    // Telegram can hide admins from a non-admin bot. sender_chat already matches
    // this group. Only accept a prior publication by this issuer in this project/chat.
    if(!$allowed && $anonymous && !empty($check['ok']) && empty($msg['is_automatic_forward'])){
        $allowed=(bool)groupQuery($db,'SELECT 1 FROM mini_group_posts
            WHERE project_id=? AND chat_id=? AND linked_by=? LIMIT 1',[$pid,$chat,$tg])->fetchColumn();
    }
    if(!$allowed && $anonymous){
        shareResult($db,$code,$msg,empty($check['ok'])?'check':'anonymous',(int)$link['expires']);
        return;
    }
    if(!$allowed){
        $info=$send('getChat',['chat_id'=>(string)$chat]);
        $allowed=!empty($info['result']['permissions']['can_send_messages']);
    }
    if(!$allowed){
        $status=empty($info['ok'])||empty($check['ok'])?'check':'rights';
        shareResult($db,$code,$msg,$status,(int)$link['expires']);
        return;
    }
    // A successful delivery never consumes or extends the ten-minute ticket.
    if(!groupQuery($db,$sql,[$code,$tg,time()])->fetchColumn())return;
    try{
        $result=groupPublish($db,$pid,$chat,(int)$link['game_id'],$send,false,$tg,$thread);
    }catch(Throwable $e){
        $result='timeout';
    }
    shareResult($db,$code,$msg,$result,(int)$link['expires']);
    if(!in_array($result,['sent','updated','same'],true))return;
    // Never overwrite a topic label chosen in the app on subsequent shares.
    $topic=$thread?($msg['reply_to_message']['forum_topic_created']['name']??''):(!empty($msg['chat']['is_forum'])?'Общая':'');
    $insert=$db->getAttribute(PDO::ATTR_DRIVER_NAME)==='mysql'?'INSERT IGNORE':'INSERT OR IGNORE';
    groupQuery($db,"$insert INTO mini_groups(project_id,linked_by,chat_id,thread_id,title,topic) VALUES(?,?,?,?,?,?)",
        [$pid,$tg,$chat,$thread,mb_substr($msg['chat']['title']??'Группа',0,180),mb_substr($topic,0,80)]);
    if(!empty($msg['message_id']))$send('deleteMessage',['chat_id'=>(string)$chat,'message_id'=>(int)$msg['message_id']]);
}

function groupCard(PDO $db,array $g,string $token): array {
    $id=(int)$g['id'];
    $ended=strtotime($g['d'].' '.$g['time_end'])<=time();
    $cancelled=$g['status']==='cancelled';
    $open=$g['status']==='open' && strtotime($g['d'].' '.$g['time_start'])>time()
        && (empty($g['reg_deadline']) || strtotime($g['reg_deadline'])>=time());
    $title=$g['title']?:($g['kind']==='training'?'Тренировка':'Игра');
    $esc=static fn($v)=>htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
    $lines=['🏐 <b>'.$esc(mb_substr($title,0,350)).'</b>','',
        '📅 '.$esc(ru_when($g['d'],substr($g['time_start'],0,5),substr($g['time_end'],0,5)))];
    if($g['location'])$lines[]='📍 '.$esc(mb_substr($g['location'],0,180));
    if($g['courts_label'])$lines[]=($g['kind']==='training'?'👤 Тренер: ':'🏐 Корты: ').$esc(mb_substr($g['courts_label'],0,180));
    if(!empty($g['level']) && mb_strtolower($g['level'])!=='любой')$lines[]='🎯 '.$esc(mb_substr($g['level'],0,180));
    if($g['price']>0)$lines[]='💳 <b>'.number_format($g['price'],0,'',' ').' ₽</b>';
    $host=groupQuery($db,"SELECT o.tg_id,b.username,b.first_name,b.last_name,c.name
        FROM mini_owners o JOIN clients c ON c.project_id=o.project_id AND c.tg_id=o.tg_id
        LEFT JOIN bot_users b ON b.tg_id=o.tg_id
        WHERE o.project_id=? AND o.game_id=? ORDER BY c.id LIMIT 1",[$g['project_id'],$id])->fetch();
    if($host && (int)$host['tg_id']>0){
        $public=preg_match('/^[a-zA-Z0-9_]{4,32}$/D',$host['username']??'');
        $url=$public?'https://t.me/'.$host['username']:'tg://user?id='.(int)$host['tg_id'];
        $name=trim(($host['first_name']??'').' '.($host['last_name']??''))?:$host['name'];
        if(!$name||preg_match('/[0-9@]/u',$name))$name=$public?'@'.$host['username']:'Написать';
        $organizerLine='💬 Организатор: <a href="'.$url.'">'.$esc(mb_substr($name,0,64)).'</a>';
    }
    if(trim($g['event_description']??'')!==''){
        $lines[]='';
        $lines[]=$esc(mb_substr($g['event_description'],0,700));
    }
    $keys=[];
    if($cancelled || $ended)$lines[]=$cancelled?'❌ Событие отменено':'Событие завершено';
    else{
        $filled=(int)$g['filled_extra'];$reserve=0;$names=[];
        $people=groupQuery($db,"SELECT r.status,r.seats,c.name,c.tg_id,b.username,b.first_name,b.last_name,l.skill FROM game_registrations r
            JOIN clients c ON c.project_id=r.project_id AND c.id=r.client_id LEFT JOIN bot_users b ON b.tg_id=c.tg_id
            LEFT JOIN mini_player_levels l ON l.tg_id=c.tg_id
            WHERE r.project_id=? AND r.game_id=? AND r.status IN ('active','reserve') ORDER BY r.created_at,r.id",[$g['project_id'],$id]);
        $badges=[1=>'⚪',2=>'🔵',7=>'🔷',3=>'🟢',4=>'🟡',5=>'🟠',6=>'🟣'];
        foreach($people as $r){
            $n=(int)$r['seats'];
            if($r['status']==='reserve'){$reserve+=$n;continue;}
            $filled+=$n;
            $name=trim(($r['first_name']??'').' '.($r['last_name']??''))?:$r['name'];
            $short=mb_substr(tg_short_name($name),0,26);
            if(preg_match('/[0-9@]/u',$short))$short='Игрок';
            $label=$esc($short);
            if((int)$r['tg_id']>0){
                $url=preg_match('/^[a-zA-Z0-9_]{5,32}$/D',$r['username']??'')
                    ?'https://t.me/'.$r['username']:'tg://user?id='.(int)$r['tg_id'];
                $label='<a href="'.$url.'">'.$label.'</a>';
            }
            $badge=$badges[(int)$r['skill']]??'';
            $names[]=($badge!==''?$badge.' ':'').$label.($n>1?' <b>+'.($n-1).'</b>':'');
        }
        $free=max(0,(int)$g['capacity']-$filled);
        $lines[]='';
        $lines[]='<b>👥 Участники · '.$filled.'/'.$g['capacity'].'</b>';
        if(!$open)$lines[]='🔒 Запись закрыта';
        if($reserve)$lines[]='🕓 Резерв: '.$reserve;
        if($names)$lines[]='';
        foreach(array_slice($names,0,35) as $i=>$name)$lines[]=($i+1).'. '.$name;
        if(count($names)>35)$lines[]='Полный состав в приложении';
        if($open){
            $keys[]=[['text'=>$free?'🤝 Я буду':'В резерв','callback_data'=>'gp:join:'.$id],
                     ['text'=>'👋 Выйти','callback_data'=>'gp:leave:'.$id]];
            $keys[]=[['text'=>'+1 участник','callback_data'=>'gp:plus:'.$id],
                     ['text'=>'−1 участник','callback_data'=>'gp:minus:'.$id]];
        }
        $links=[['text'=>$g['kind']==='training'?'Открыть тренировку':'Открыть игру','url'=>'https://t.me/daily_appbot?startapp=event_'.$token]];
        $keys[]=$links;
    }
    if(isset($organizerLine)){
        $lines[]='';
        $lines[]=$organizerLine;
    }
    return ['parse_mode'=>'HTML','text'=>implode("\n",$lines),'disable_web_page_preview'=>'true','reply_markup'=>json_encode(['inline_keyboard'=>$keys],JSON_UNESCAPED_UNICODE)];
}

// deleteMessage is limited by the age of the post, not the age of the event.
function groupCleanup(PDO $db,array $post,array $game,callable $send): string {
    $target=['chat_id'=>(string)$post['chat_id'],'message_id'=>(int)$post['message_id']];
    $res=$send('deleteMessage',$target);
    $error=strtolower((string)($res['description']??''));
    if(empty($res['ok']) && (int)($res['error_code']??0)===400 &&
        (strpos($error,"message can't be deleted")!==false || strpos($error,'message cannot be deleted')!==false)){
        $res=$send('editMessageText',$target+[
            'text'=>$game['status']==='cancelled'?'Событие отменено':'Событие завершено',
            'reply_markup'=>'{"inline_keyboard":[]}']);
        $error=strtolower((string)($res['description']??''));
    }
    if(!empty($res['ok']) || strpos($error,'message to delete not found')!==false ||
        strpos($error,'message to edit not found')!==false || strpos($error,'message is not modified')!==false){
        groupQuery($db,'DELETE FROM mini_group_posts WHERE project_id=? AND chat_id=? AND game_id=? AND message_id=? AND linked_by=? AND thread_id=?',
            [$post['project_id'],$post['chat_id'],$post['game_id'],$post['message_id'],$post['linked_by'],$post['thread_id']]);
        return 'removed';
    }
    return (int)($res['error_code']??0)===429?'rate':'failed';
}

// Serialize sending and editing the same message across HTTP, cron and callback workers.
function groupPublish(PDO $db,int $pid,int $chat,int $id,callable $send,bool $auto,int $owner,int $thread): string {
    $lock=hash('sha256',implode(':',['group',$pid,$chat,$id,$thread]));
    $mysql=$db->getAttribute(PDO::ATTR_DRIVER_NAME)==='mysql';
    if($mysql && !groupQuery($db,'SELECT GET_LOCK(?,0)',[$lock])->fetchColumn())return 'busy';
    try{
        $g=groupQuery($db,"SELECT g.* FROM games g WHERE g.project_id=? AND g.id=? AND g.kind IN ('game','training')",[$pid,$id])->fetch();
        if(!$g)return 'missing';
        if(!$auto && ($g['status']==='cancelled'||strtotime($g['d'].' '.$g['time_end'])<=time()))return 'missing';
        // Use the original author's row for repeated manual shares. Cron still updates every legacy post.
        if(!$auto){
            $original=groupQuery($db,'SELECT linked_by FROM mini_group_posts WHERE project_id=? AND chat_id=? AND game_id=? AND thread_id=? ORDER BY message_id LIMIT 1',[$pid,$chat,$id,$thread])->fetchColumn();
            if($original!==false)$owner=(int)$original;
        }
        $args=[$pid,$chat,$id,$owner,$thread];
        $where='project_id=? AND chat_id=? AND game_id=? AND linked_by=? AND thread_id=?';
        $post=groupQuery($db,"SELECT * FROM mini_group_posts WHERE $where",$args)->fetch();
        if($auto && !$post)return 'missing';
        if($auto && $post){
            $end=strtotime($g['d'].' '.$g['time_end']);
            if($end!==false && time()>=$end+86400)return groupCleanup($db,$post,$g,$send);
        }
        $token=$post['token']??bin2hex(random_bytes(12));
        $card=groupCard($db,$g,$token);
        $hash=hash('sha256',json_encode($card));
        if($post && $post['fingerprint']===$hash && $auto)return 'same';
        $card['chat_id']=(string)$chat;
        if($post)$card['message_id']=$post['message_id'];
        if(!$post && $thread)$card['message_thread_id']=$thread;
        $res=$send($post?'editMessageText':'sendMessage',$card);
        $error=strtolower((string)($res['description']??''));
        if(empty($res['ok']) && strpos($error,'message is not modified')===false){
            if($post && strpos($error,'message to edit not found')!==false){
                groupQuery($db,"DELETE FROM mini_group_posts WHERE $where",$args);
                return 'deleted';
            }
            if(str_contains($error,'thread')||str_contains($error,'topic'))return 'topic';
            if(($res['error_code']??0)===403 || preg_match('/not enough rights|chat not found|write forbidden|send_plain_forbidden|not a member/',$error))return 'denied';
            if(preg_match('/parse entities|too long|invalid.*url/',$error))return 'format';
            if(empty($res['error_code']))return 'timeout';
            return ($res['error_code']??0)===429?'rate':'failed';
        }
        if($post)groupQuery($db,"UPDATE mini_group_posts SET fingerprint=? WHERE $where",array_merge([$hash],$args));
        else groupQuery($db,'INSERT INTO mini_group_posts(project_id,chat_id,game_id,message_id,token,fingerprint,linked_by,thread_id) VALUES(?,?,?,?,?,?,?,?)',
            [$pid,$chat,$id,$res['result']['message_id'],$token,$hash,$owner,$thread]);
        return $post?'updated':'sent';
    }finally{
        if($mysql)groupQuery($db,'SELECT RELEASE_LOCK(?)',[$lock]);
    }
}
function groupRefresh(PDO $db,callable $send): void {
    $rows=groupQuery($db,"SELECT p.project_id,p.chat_id,p.game_id,p.linked_by,p.thread_id FROM mini_group_posts p
        JOIN games g ON g.project_id=p.project_id AND g.id=p.game_id
        ORDER BY g.d DESC,g.time_start")->fetchAll();
    foreach($rows as $r){
        if(groupPublish($db,(int)$r['project_id'],(int)$r['chat_id'],(int)$r['game_id'],$send,true,(int)$r['linked_by'],(int)$r['thread_id'])==='rate')break;
    }
}

// Only the identified inviter's active club receives a new group.
function groupMembership(PDO $db,array $update): void {
    $info=$update['chat']??[];
    $chat=(int)($info['id']??0);
    if($chat>=0 || !in_array($info['type']??'',['group','supergroup'],true))return;
    $inside=static function(array $member): bool {
        return in_array($member['status']??'',['creator','administrator','member'],true)
            || (($member['status']??'')==='restricted' && !empty($member['is_member']));
    };
    if(!$inside($update['new_chat_member']??[])){
        groupQuery($db,'DELETE FROM mini_groups WHERE chat_id=?',[$chat]);
        return;
    }
    if($inside($update['old_chat_member']??[]) || !empty($update['from']['is_bot']))return;
    $tg=(int)($update['from']['id']??0);
    if(!$tg)return;
    $pid=groupQuery($db,'SELECT m.project_id FROM mini_roles m JOIN bot_users b ON b.tg_id=m.tg_id
        AND b.active_project_id=m.project_id WHERE m.tg_id=? AND m.access_level=2',[$tg])->fetchColumn();
    if($pid)saveDestination($db,(int)$pid,$tg,$chat,0,$info['title']??'Группа',!empty($info['is_forum'])?'Общая':'');
}

// Learn only topic metadata. Never store conversation text.
function discoverTopic(PDO $db,array $msg): void {
    $chat=(int)$msg['chat']['id'];
    $thread=isset($msg['forum_topic_created'])?(int)($msg['message_id']??0):groupThread($msg);
    if($thread<=1)return;
    $name=mb_substr(trim($msg['forum_topic_edited']['name']??$msg['forum_topic_created']['name']
        ??$msg['reply_to_message']['forum_topic_created']['name']??''),0,80);
    if($name!==''){
        $filter=isset($msg['forum_topic_edited'])?'':" AND topic=''";
        groupQuery($db,"UPDATE mini_groups SET topic=? WHERE chat_id=? AND thread_id=?".$filter,[$name,$chat,$thread]);
    }
    $owners=groupQuery($db,'SELECT g.project_id,g.linked_by FROM mini_groups g
        JOIN mini_roles m ON m.project_id=g.project_id AND m.tg_id=g.linked_by AND m.access_level=2
        WHERE g.chat_id=? AND g.thread_id=0
        AND NOT EXISTS (SELECT 1 FROM mini_groups t WHERE t.project_id=g.project_id AND t.linked_by=g.linked_by AND t.chat_id=g.chat_id AND t.thread_id=?)
        AND NOT EXISTS (SELECT 1 FROM mini_hidden_topics h WHERE h.project_id=g.project_id AND h.linked_by=g.linked_by AND h.chat_id=g.chat_id AND h.thread_id=?)',
        [$chat,$thread,$thread])->fetchAll();
    foreach($owners as $owner)saveDestination($db,(int)$owner['project_id'],(int)$owner['linked_by'],$chat,$thread,$msg['chat']['title']??'Группа',$name);
}

function saveDestination(PDO $db,int $pid,int $tg,int $chat,int $thread,string $title,string $topic): void {
    if($thread)groupQuery($db,'DELETE FROM mini_hidden_topics WHERE project_id=? AND linked_by=? AND chat_id=? AND thread_id=?',[$pid,$tg,$chat,$thread]);
    groupQuery($db,'REPLACE INTO mini_groups(project_id,linked_by,chat_id,thread_id,title,topic) VALUES(?,?,?,?,?,?)',
        [$pid,$tg,$chat,$thread,mb_substr($title,0,180),mb_substr($topic,0,80)]);
}

function groupDestinations(PDO $db,int $pid,int $tg,array $in,callable $send): void {
    $op=$in['op'];
    $where='project_id=? AND linked_by=?';
    if($op==='addDestination'){
        $link=trim((string)($in['link']??''));
        if(!preg_match('~^https://t\.me/(?:c/([1-9]\d{0,11})|([a-zA-Z0-9_]{4,32}))/([1-9]\d{0,9})(?:/([1-9]\d{0,9}))?(?:\?([^#]*))?$~D',$link,$m))
            fail('link','Скопируйте ссылку на сообщение внутри группы или темы.',400);
        parse_str($m[5]??'',$query);
        $target=$m[1]!==''?'-100'.$m[1]:'@'.$m[2];
        $info=$send('getChat',['chat_id'=>$target])['result']??[];
        $chat=(int)($info['id']??0);
        if($chat>=0 || ($info['type']??'')!=='supergroup')
            fail('chat','Не удалось найти группу. Проверьте ссылку и добавьте DailyApp в группу.',409);
        $thread=0;
        if(!empty($info['is_forum'])){
            $v=isset($m[4]) && $m[4]!==''?$m[3]:($query['thread']??null);
            if($v===null && $m[3]==='1')$v='1';
            if(!is_string($v)||!preg_match('/^[1-9]\d{0,9}$/D',$v))
                fail('topic','Скопируйте ссылку на сообщение внутри темы с номером темы или используйте команду подключения.',409);
            $thread=(int)$v===1?0:(int)$v;
        }
        $known=groupQuery($db,"SELECT 1 FROM mini_groups WHERE $where AND chat_id=? LIMIT 1",[$pid,$tg,$chat])->fetchColumn();
        if(!$known){
            $member=$send('getChatMember',['chat_id'=>(string)$chat,'user_id'=>$tg])['result']??[];
            if(!in_array($member['status']??'',['creator','administrator'],true) &&
               !(($member['status']??'')==='member' && !empty($info['permissions']['can_send_messages'])))
                fail('member','Telegram не подтвердил права. Используйте команду подключения от своего имени.',403);
        }
        saveDestination($db,$pid,$tg,$chat,$thread,$info['title'],$thread?trim((string)($in['topic']??'')):(!empty($info['is_forum'])?'Общая':''));
    }
    if($op==='forgetDestination'||$op==='sendCard'){
        $chat=(int)($in['chat']??0);
        $thread=(int)($in['thread']??-1);
        $args=[$pid,$tg,$chat,$thread];
        $where.=' AND chat_id=? AND thread_id=?';
        if($chat>=0 || $thread<0 || !groupQuery($db,"SELECT 1 FROM mini_groups WHERE $where",$args)->fetchColumn())forbidden();
        if($op==='forgetDestination'){
            if($thread)groupQuery($db,'REPLACE INTO mini_hidden_topics(project_id,linked_by,chat_id,thread_id) VALUES(?,?,?,?)',$args);
            groupQuery($db,"DELETE FROM mini_groups WHERE $where",$args);
            json_out(['ok'=>true]);
        }
        $result=groupPublish($db,$pid,$chat,(int)($in['id']??0),$send,false,$tg,$thread);
        json_out(['ok'=>true,'success'=>in_array($result,['sent','updated','same'],true),'message'=>shareMessage($result)]);
    }
    $rows=groupQuery($db,"SELECT chat_id,thread_id,title,topic FROM mini_groups WHERE $where ORDER BY title,chat_id,thread_id",[$pid,$tg])->fetchAll(PDO::FETCH_ASSOC);
    json_out(['ok'=>true,'destinations'=>$rows]);
}

function groupSettings(PDO $db,int $pid,int $tg,array $in,callable $send): void {
    $op=$in['op']??'';
    $id=(int)($in['id']??0);
    if(in_array($op,['destinations','addDestination','forgetDestination','sendCard'],true))groupDestinations($db,$pid,$tg,$in,$send);
    if(!in_array($op,['share','status'],true))forbidden();
    $now=time();
    if($op==='share'){
        $event=groupQuery($db,"SELECT d,time_end FROM games WHERE project_id=? AND id=? AND status<>'cancelled' AND kind IN ('game','training')",[$pid,$id])->fetch();
        if(!$event || strtotime($event['d'].' '.$event['time_end'])<=$now)fail('event',shareMessage('missing'),409);
        groupQuery($db,'DELETE FROM mini_group_links WHERE expires<=?',[$now]);
        groupQuery($db,'DELETE FROM mini_share_results WHERE expires<=?',[$now]);
        groupQuery($db,'DELETE FROM mini_share_approvals WHERE expires<=?',[$now]);
        $old=groupQuery($db,'SELECT code FROM mini_group_links WHERE project_id=? AND tg_id=? AND game_id=?',[$pid,$tg,$id])->fetchColumn();
        $code=$old?:bin2hex(random_bytes(12));
        groupQuery($db,'REPLACE INTO mini_group_links(project_id,tg_id,code,expires,game_id) VALUES(?,?,?,?,?)',[$pid,$tg,$code,$now+600,$id]);
        if($old)groupQuery($db,'UPDATE mini_share_results SET expires=? WHERE code=?',[$now+600,$code]);
    }
    $ticket=groupQuery($db,'SELECT code,expires,game_id FROM mini_group_links WHERE project_id=? AND tg_id=?',[$pid,$tg])->fetch();
    $remaining=$ticket && (int)$ticket['game_id']===$id?max(0,(int)$ticket['expires']-$now):0;
    $results=[];
    if($remaining){
        foreach(groupQuery($db,'SELECT title,outcome FROM mini_share_results WHERE code=? ORDER BY title,thread_id',[$ticket['code']]) as $row){
            $results[]=['title'=>$row['title'],'success'=>in_array($row['outcome'],['sent','updated','same'],true),'message'=>shareMessage($row['outcome'])];
        }
    }
    $reason=$ticket && (int)$ticket['game_id']!==$id?'Вы открыли публикацию другого события.':'Срок отправки истёк.';
    json_out(['ok'=>true,'key'=>$remaining?$ticket['code']:'','pending'=>$remaining>0,'seconds'=>$remaining,'results'=>$results,'feedback'=>$remaining?'':$reason.' Нажмите «Поделиться» заново.']);
}
