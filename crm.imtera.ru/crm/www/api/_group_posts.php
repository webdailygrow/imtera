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
// A Telegram group command only consumes a code issued to the same club admin.
function groupBind(PDO $db,array $msg,string $code,callable $send): void {
    $tg=(int)$msg['from']['id'];
    $chat=(int)$msg['chat']['id'];
    if($chat>=0 || isset($msg['sender_chat']) || !in_array($msg['chat']['type']??'',['group','supergroup'],true))return;
    $sql="SELECT l.project_id,l.game_id,l.topic FROM mini_group_links l JOIN mini_roles m ON m.project_id=l.project_id AND m.tg_id=l.tg_id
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
    if(!$allowed){
        $info=$send('getChat',['chat_id'=>(string)$chat]);
        $allowed=!empty($info['result']['permissions']['can_send_messages']);
    }
    if(!$allowed){
        $reason=empty($check['ok'])?'Бот не смог проверить группу. Проверьте его доступ.':'В группе ограничена отправка сообщений. Нужны права администратора Telegram.';
        groupQuery($db,'UPDATE mini_group_links SET feedback=? WHERE code=?',[$reason,$code]);
        return;
    }
    $bound=false;
    $db->beginTransaction();
    try{
        if(groupQuery($db,$sql.' FOR UPDATE',[$code,$tg,time()])->fetchColumn()){
            $bound=true;
            groupQuery($db,'DELETE FROM mini_group_links WHERE code=?',[$code]);
        }
        $db->commit();
    }catch(Throwable $e){$db->rollBack();throw $e;}
    if(!$bound)return;
    if($link['game_id']){
        $result=groupPublish($db,$pid,$chat,(int)$link['game_id'],$send,false,$tg,$thread);
        if(!in_array($result,['sent','updated'],true)){
            groupQuery($db,"INSERT INTO mini_group_links(project_id,tg_id,code,expires,feedback) SELECT ?,?,?,?,? WHERE NOT EXISTS (SELECT 1 FROM mini_group_links WHERE project_id=? AND tg_id=?)",
                [$pid,$tg,bin2hex(random_bytes(12)),time()+600,'Не удалось опубликовать. Проверьте права бота и повторите отправку.',$pid,$tg]);
            return;
        }
    }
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
    $lock=hash('sha256',implode(':',['group',$pid,$chat,$id,$owner,$thread]));
    $mysql=$db->getAttribute(PDO::ATTR_DRIVER_NAME)==='mysql';
    if($mysql && !groupQuery($db,'SELECT GET_LOCK(?,0)',[$lock])->fetchColumn())return 'busy';
    try{
        $g=groupQuery($db,"SELECT g.* FROM games g WHERE g.project_id=? AND g.id=? AND g.kind IN ('game','training')",[$pid,$id])->fetch();
        if(!$g)return 'missing';
        if(!$auto && ($g['status']==='cancelled'||strtotime($g['d'].' '.$g['time_end'])<=time()))return 'missing';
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

function groupSettings(PDO $db,int $pid,int $tg,array $in,callable $send): void {
    $op=$in['op']??'';
    $id=(int)($in['id']??0);
    if($op==='share'){
        if(!groupQuery($db,"SELECT id FROM games WHERE project_id=? AND id=? AND status<>'cancelled' AND kind IN ('game','training')",[$pid,$id])->fetchColumn())forbidden();
        groupQuery($db,'DELETE FROM mini_group_links WHERE expires<=?',[time()]);
        groupQuery($db,'REPLACE INTO mini_group_links(project_id,tg_id,code,expires,game_id) VALUES(?,?,?,?,?)',
            [$pid,$tg,bin2hex(random_bytes(12)),time()+600,$id]);
        json_out(['ok'=>true]);
    }
    if($op!=='status')forbidden();
    $pending=groupQuery($db,'SELECT feedback FROM mini_group_links WHERE project_id=? AND tg_id=? AND game_id=? AND expires>?',[$pid,$tg,$id,time()])->fetch();
    json_out(['pending'=>(bool)$pending,'feedback'=>$pending['feedback']??'']);
}
