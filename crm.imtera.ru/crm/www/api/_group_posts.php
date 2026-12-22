<?php
declare(strict_types=1);

function groupQuery(PDO $db,string $sql,array $args=[]): PDOStatement {
    $q=$db->prepare($sql);
    $q->execute($args);
    return $q;
}

// A Telegram group command only consumes a code issued to the same club admin.
function groupBind(PDO $db,array $msg,string $code,callable $send): void {
    $tg=(int)$msg['from']['id'];
    $chat=(int)$msg['chat']['id'];
    if($chat>=0 || isset($msg['sender_chat']) || !in_array($msg['chat']['type']??'',['group','supergroup'],true))return;
    $sql="SELECT l.project_id FROM mini_group_links l JOIN mini_roles m ON m.project_id=l.project_id AND m.tg_id=l.tg_id
          WHERE l.code=? AND l.tg_id=? AND l.expires>? AND m.access_level=2";
    $pid=(int)groupQuery($db,$sql,[$code,$tg,time()])->fetchColumn();
    if(!$pid)return;
    $check=$send('getChatAdministrators',['chat_id'=>(string)$chat]);
    $allowed=false;
    foreach($check['result']??[] as $admin)
        if((int)$admin['user']['id']===$tg && in_array($admin['status'],['creator','administrator'],true))$allowed=true;
    if(!$allowed){
        $reason=empty($check['ok'])?'Бот не смог проверить группу. Проверьте его доступ.':'Привязать группу может только её администратор.';
        groupQuery($db,'UPDATE mini_group_links SET feedback=? WHERE code=?',[$reason,$code]);
        return;
    }
    $db->beginTransaction();
    try{
        if(groupQuery($db,$sql.' FOR UPDATE',[$code,$tg,time()])->fetchColumn()){
            groupQuery($db,'REPLACE INTO mini_groups(project_id,chat_id,title,linked_by) VALUES(?,?,?,?)',
                [$pid,$chat,mb_substr($msg['chat']['title']??'Группа',0,255),$tg]);
            groupQuery($db,'DELETE FROM mini_group_links WHERE code=?',[$code]);
        }
        $db->commit();
    }catch(Throwable $e){$db->rollBack();throw $e;}
}

function groupCard(PDO $db,array $g,string $token): array {
    $id=(int)$g['id'];
    $ended=strtotime($g['d'].' '.$g['time_end'])<=time();
    $cancelled=$g['status']==='cancelled';
    $open=$g['status']==='open' && strtotime($g['d'].' '.$g['time_start'])>time()
        && (empty($g['reg_deadline']) || strtotime($g['reg_deadline'])>=time());
    $title=$g['title']?:($g['kind']==='training'?'Тренировка':'Игра');
    $lines=['🏐 '.mb_substr($title,0,350),'🗓 '.ru_when($g['d'],substr($g['time_start'],0,5),substr($g['time_end'],0,5)).' МСК'];
    if($g['location'])$lines[]='📍 '.mb_substr($g['location'],0,180);
    if($g['courts_label'])$lines[]=($g['kind']==='training'?'Тренер: ':'Корты: ').mb_substr($g['courts_label'],0,180);
    if(!empty($g['level']) && mb_strtolower($g['level'])!=='любой')$lines[]='Уровень: '.mb_substr($g['level'],0,180);
    if($g['price']>0)$lines[]=number_format($g['price'],0,'',' ').' ₽';
    $keys=[];
    if($cancelled || $ended)$lines[]=$cancelled?'❌ Событие отменено':'Событие завершено';
    else{
        $filled=(int)$g['filled_extra'];$reserve=0;$names=[];
        $people=groupQuery($db,"SELECT r.status,r.seats,c.name,b.first_name,b.last_name FROM game_registrations r
            JOIN clients c ON c.project_id=r.project_id AND c.id=r.client_id LEFT JOIN bot_users b ON b.tg_id=c.tg_id
            WHERE r.project_id=? AND r.game_id=? AND r.status IN ('active','reserve') ORDER BY r.created_at,r.id",[$g['project_id'],$id]);
        foreach($people as $r){
            $n=(int)$r['seats'];
            if($r['status']==='reserve'){$reserve+=$n;continue;}
            $filled+=$n;
            $name=trim(($r['first_name']??'').' '.($r['last_name']??''))?:$r['name'];
            $short=mb_substr(tg_short_name($name),0,26);
            if(preg_match('/[0-9@]/u',$short))$short='Игрок';
            $names[]=$short.($n>1?' +'.($n-1):'');
        }
        $lines[]="\n👥 Записано ".$filled.'/'.$g['capacity'];
        foreach(array_slice($names,0,35) as $i=>$name)$lines[]=($i+1).'. '.$name;
        if(count($names)>35)$lines[]='Полный состав в приложении';
        if($reserve)$lines[]='Резерв: '.$reserve;
        if(!$open)$lines[]='Запись закрыта';
        else $keys[]=[['text'=>$filled>=$g['capacity']?'В резерв':'Я буду','callback_data'=>'gp:join:'.$id],
                      ['text'=>'Выйти','callback_data'=>'gp:leave:'.$id]];
        $keys[]=[['text'=>'Открыть игру','url'=>'https://t.me/daily_appbot?startapp=event_'.$token]];
    }
    return ['text'=>implode("\n",$lines),'disable_web_page_preview'=>'true','reply_markup'=>json_encode(['inline_keyboard'=>$keys],JSON_UNESCAPED_UNICODE)];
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
        groupQuery($db,'DELETE FROM mini_group_posts WHERE project_id=? AND chat_id=? AND game_id=? AND message_id=?',
            [$post['project_id'],$post['chat_id'],$post['game_id'],$post['message_id']]);
        return 'removed';
    }
    return (int)($res['error_code']??0)===429?'rate':'failed';
}

// Serialize sending and editing the same message across HTTP, cron and callback workers.
function groupPublish(PDO $db,int $pid,int $chat,int $id,callable $send,bool $auto=false): string {
    $lock="club:$pid:$chat:$id";
    $mysql=$db->getAttribute(PDO::ATTR_DRIVER_NAME)==='mysql';
    if($mysql && !groupQuery($db,'SELECT GET_LOCK(?,0)',[$lock])->fetchColumn())return 'busy';
    try{
        $g=groupQuery($db,"SELECT g.* FROM games g JOIN mini_groups c ON c.project_id=g.project_id
            WHERE g.project_id=? AND c.chat_id=? AND g.id=? AND g.kind IN ('game','training')",[$pid,$chat,$id])->fetch();
        if(!$g)return 'missing';
        if(!$auto && ($g['status']==='cancelled'||strtotime($g['d'].' '.$g['time_end'])<=time()))return 'missing';
        $args=[$pid,$chat,$id];
        $where='project_id=? AND chat_id=? AND game_id=?';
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
        $res=$send($post?'editMessageText':'sendMessage',$card);
        $error=strtolower((string)($res['description']??''));
        if(empty($res['ok']) && strpos($error,'message is not modified')===false){
            if($post && strpos($error,'message to edit not found')!==false){
                groupQuery($db,"DELETE FROM mini_group_posts WHERE $where",$args);
                return 'deleted';
            }
            return ($res['error_code']??0)===429?'rate':'failed';
        }
        if($post)groupQuery($db,"UPDATE mini_group_posts SET fingerprint=? WHERE $where",array_merge([$hash],$args));
        else groupQuery($db,'INSERT INTO mini_group_posts(project_id,chat_id,game_id,message_id,token,fingerprint) VALUES(?,?,?,?,?,?)',
            [$pid,$chat,$id,$res['result']['message_id'],$token,$hash]);
        return $post?'updated':'sent';
    }finally{
        if($mysql)groupQuery($db,'SELECT RELEASE_LOCK(?)',[$lock]);
    }
}
function groupRefresh(PDO $db,callable $send): void {
    $rows=groupQuery($db,"SELECT p.project_id,p.chat_id,p.game_id FROM mini_group_posts p
        JOIN games g ON g.project_id=p.project_id AND g.id=p.game_id
        ORDER BY g.d DESC,g.time_start")->fetchAll();
    foreach($rows as $r){
        if(groupPublish($db,(int)$r['project_id'],(int)$r['chat_id'],(int)$r['game_id'],$send,true)==='rate')break;
    }
}

function groupSettings(PDO $db,int $pid,int $tg,array $in,callable $send): void {
    $op=$in['op']??'list';
    $chat=(int)($in['chat']??0);
    $id=(int)($in['id']??0);
    if($op==='bind'){
        groupQuery($db,'DELETE FROM mini_group_links WHERE expires<=?',[time()]);
        groupQuery($db,'REPLACE INTO mini_group_links(project_id,tg_id,code,expires) VALUES(?,?,?,?)',
            [$pid,$tg,bin2hex(random_bytes(12)),time()+600]);
    }elseif($op==='remove'){
        $db->beginTransaction();
        groupQuery($db,'DELETE FROM mini_groups WHERE project_id=? AND chat_id=?',[$pid,$chat]);
        groupQuery($db,'DELETE FROM mini_group_posts WHERE project_id=? AND chat_id=?',[$pid,$chat]);
        $db->commit();
    }elseif($op==='publish'){
        $result=groupPublish($db,$pid,$chat,$id,$send);
        if(!in_array($result,['sent','updated'],true)){
            $errors=['deleted'=>'Прежнее сообщение удалено. Нажмите ещё раз для новой публикации.',
                'busy'=>'Публикация уже выполняется.','rate'=>'Telegram просит подождать. Повторите позже.',
                'missing'=>'Чат или событие недоступны.'];
            fail('publish',$errors[$result]??'Не удалось опубликовать. Проверьте, что бот в группе и может отправлять сообщения.',409);
        }
        json_out(['result'=>$result]);
    }elseif($op!=='list')forbidden();
    $groups=groupQuery($db,'SELECT c.title,c.chat_id,p.message_id FROM mini_groups c LEFT JOIN mini_group_posts p
        ON p.project_id=c.project_id AND p.chat_id=c.chat_id AND p.game_id=? WHERE c.project_id=? ORDER BY c.title',[$id,$pid])->fetchAll();
    $out=[];
    foreach($groups as $c)$out[]=['chat'=>(string)$c['chat_id'],'name'=>$c['title'],'published'=>!empty($c['message_id'])];
    $pending=groupQuery($db,'SELECT code,feedback FROM mini_group_links WHERE project_id=? AND tg_id=? AND expires>?',[$pid,$tg,time()])->fetch();
    json_out(['groups'=>$out,'pending'=>$pending?:null]);
}
