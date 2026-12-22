<?php
declare(strict_types=1);

// Mutations already hold the game row lock. Queue only changes of active membership.
function noticeRoster(PDO $pdo,int $project,int $game): array {
    $q=$pdo->prepare("SELECT client_id FROM game_registrations WHERE project_id=? AND game_id=? AND status='active'");
    $q->execute([$project,$game]);
    return $q->fetchAll(PDO::FETCH_COLUMN);
}

function noticeWatch(PDO $pdo,int $project,int $game): ?array {
    $q=$pdo->prepare("SELECT g.id,g.project_id,g.title,g.kind,g.d,g.time_start,o.tg_id,p.on_join,p.on_leave
        FROM games g LEFT JOIN mini_owners o ON o.project_id=g.project_id AND o.game_id=g.id
        LEFT JOIN mini_roles m ON m.project_id=o.project_id AND m.tg_id=o.tg_id AND m.access_level=2
        LEFT JOIN mini_owner_preferences p ON p.project_id=m.project_id AND p.tg_id=m.tg_id
        WHERE g.project_id=? AND g.id=? AND g.status<>'cancelled'");
    $q->execute([$project,$game]);
    $row=$q->fetch(PDO::FETCH_ASSOC);
    if(!$row)return null;
    $q=$pdo->prepare("SELECT client_id FROM game_registrations WHERE project_id=? AND game_id=? AND status='reserve'");
    $q->execute([$project,$game]);
    $row['reserve']=$q->fetchAll(PDO::FETCH_COLUMN);
    if(!$row['reserve']&&!$row['on_join']&&!$row['on_leave'])return null;
    $row['before']=noticeRoster($pdo,$project,$game);
    return $row;
}

function noticeChanges(PDO $pdo,?array $watch,?array $after=null): void {
    if(!$watch)return;
    $project=(int)$watch['project_id'];
    $after=$after??noticeRoster($pdo,$project,(int)$watch['id']);
    $before=$watch['before'];
    $title=$watch['title']?:($watch['kind']==='training'?'Тренировка':'Игра');
    $date=implode('.',array_reverse(explode('-',$watch['d']))).' · '.substr($watch['time_start'],0,5).' МСК';
    // Queue types 0 and 1 are owner alerts. Type 2 goes to the promoted player.
    foreach(array_intersect($watch['reserve']??[],$after) as $client){
        $q=$pdo->prepare("SELECT c.tg_id FROM clients c LEFT JOIN mini_player_preferences p
            ON p.project_id=c.project_id AND p.tg_id=c.tg_id
            WHERE c.project_id=? AND c.id=? AND c.tg_id>0 AND COALESCE(p.promoted,1)=1");
        $q->execute([$project,$client]);
        if($tg=$q->fetchColumn()){
            scheduleNotificationCheck($pdo,true);
            $text="Вы в основном составе! Вас перевели из резерва.\n".$title."\n".$date;
            $pdo->prepare("INSERT INTO mini_owner_notices(project_id,tg_id,event_type,game_id,body,created,due) VALUES(?,?,2,?,?,?,?)")
                ->execute([$project,$tg,$watch['id'],$text,time(),time()]);
        }
    }
    foreach([0=>array_diff($before,$after),1=>array_diff($after,$before)] as $joined=>$changes){
        if(!$watch[$joined?'on_join':'on_leave'])continue;
        foreach($changes as $client){
            $q=$pdo->prepare('SELECT name,tg_id FROM clients WHERE project_id=? AND id=?');
            $q->execute([$project,$client]);
            $player=$q->fetch(PDO::FETCH_ASSOC);
            if(!$player||(int)$watch['tg_id']===(int)$player['tg_id'])continue;
            scheduleNotificationCheck($pdo,true);
            $who=preg_replace('/[\r\n]+/u',' ',trim($player['name']??''))?:'Игрок';
            $text=($joined?'Новый участник':'Участник вышел из игры')." · ".$who."\n".$title."\n".$date;
            $pdo->prepare("INSERT INTO mini_owner_notices(project_id,tg_id,event_type,body,created,due) VALUES(?,?,?,?,?,?)")
                ->execute([$project,$watch['tg_id'],$joined,$text,time(),time()]);
        }
    }
}

function noticeCourt(PDO $pdo,array $g,array $after): void {
    $q=$pdo->prepare("SELECT c.tg_id,p.on_join,p.on_leave FROM clients c
       JOIN mini_owner_preferences p ON p.project_id=c.project_id AND p.tg_id=c.tg_id
       JOIN mini_roles m ON m.project_id=c.project_id AND m.tg_id=c.tg_id AND m.access_level=2
       WHERE c.id=? AND c.project_id=?");
    $q->execute([$g['host_id'],$g['project_id']]);
    $watch=$q->fetch(PDO::FETCH_ASSOC);
    if(!$watch)return;
    $watch['title']=$g['visibility']==='private'?'Закрытая игра':'Открытая игра';
    $watch['time_start']=sprintf('%02d:00',$g['start_hour']);
    $watch['before']=array_keys(json_decode($g['roster'],true));
    noticeChanges($pdo,$watch+$g,array_keys($after));
}

// Run from the single locked reminders worker, outside user transactions.
function sendOwnerNotices(PDO $pdo,callable $send,int $now): int {
    $pdo->prepare("DELETE FROM mini_owner_notices WHERE created<?")->execute([$now-86400]);
    $q=$pdo->prepare("SELECT n.*,p.on_join,p.on_leave,m.access_level FROM mini_owner_notices n
        LEFT JOIN mini_owner_preferences p ON n.project_id=p.project_id AND n.tg_id=p.tg_id
        LEFT JOIN mini_roles m ON m.project_id=n.project_id AND n.tg_id=m.tg_id
        WHERE n.due<=? ORDER BY n.id LIMIT 40");
    $q->execute([$now]);
    $sent=0;
    $delete=$pdo->prepare('DELETE FROM mini_owner_notices WHERE id=?');
    foreach($q->fetchAll(PDO::FETCH_ASSOC) as $row){
        $id=$row['id'];
        if((int)$row['event_type']===2){
            $check=$pdo->prepare("SELECT 1 FROM game_registrations r
                JOIN games g ON g.id=r.game_id AND g.project_id=r.project_id
                JOIN clients c ON c.id=r.client_id AND c.project_id=r.project_id
                LEFT JOIN mini_player_preferences p ON p.project_id=c.project_id AND p.tg_id=c.tg_id
                WHERE r.project_id=? AND c.tg_id=? AND r.game_id=? AND r.status='active'
                AND g.status IN ('open','closed') AND COALESCE(p.promoted,1)=1");
            $check->execute([$row['project_id'],$row['tg_id'],$row['game_id']]);
            if(!$check->fetchColumn()){$delete->execute([$id]);continue;}
        }elseif((int)$row['access_level']!==2||!$row[$row['event_type']?'on_join':'on_leave']){
            $delete->execute([$id]);
            continue;
        }
        $result=$send('sendMessage',['chat_id'=>(string)$row['tg_id'],'text'=>$row['body'],'disable_web_page_preview'=>'true']);
        $code=(int)($result['error_code']??0);
        if(!empty($result['ok'])){$delete->execute([$id]);$sent++;continue;}
        if(in_array($code,[400,403],true)||$row['attempts']>=4){$delete->execute([$id]);continue;}
        $delay=max(60*(1<<$row['attempts']),(int)($result['parameters']['retry_after']??0));
        $pdo->prepare('UPDATE mini_owner_notices SET due=?,attempts=attempts+1 WHERE id=?')->execute([$now+$delay,$id]);
        if($code===429)break;
    }
    return $sent;
}

// Flush the HTTP response first. No external calls while a write is uncommitted.
function scheduleNotificationCheck(PDO $pdo,bool $immediate=false): void {
    static $registered=false,$urgent=false;
    if(PHP_SAPI!=='apache2handler'&&!function_exists('fastcgi_finish_request'))return;
    $urgent=$urgent||$immediate;
    if($registered)return;
    $registered=true;
    if(!function_exists('fastcgi_finish_request'))ob_start();
    register_shutdown_function(static function()use($pdo,&$urgent){
        if($pdo->inTransaction()||http_response_code()>=400)return;
        $base=dirname(__DIR__,2);
        if(!$urgent && time()-@filemtime($base.'/reminders.lock')<50)return;
        ignore_user_abort(true);
        if(function_exists('fastcgi_finish_request'))fastcgi_finish_request();
        else{
            if(function_exists('apache_setenv'))apache_setenv('no-gzip','1');
            if(!headers_sent() && ob_get_length() && !ini_get('zlib.output_compression')){
                header('Content-Length: '.ob_get_length());
                header('Connection: close');
            }
            while(ob_get_level()>0 && @ob_end_flush()){}
            flush();
        }
        try{
            require_once $base.'/reminders.php';
            processNotifications($pdo,$urgent);
        }catch(Throwable $e){error_log('Notification worker failed after request');}
    });
}
