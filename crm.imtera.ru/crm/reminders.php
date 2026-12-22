<?php
declare(strict_types=1);
require_once __DIR__.'/www/_lib.php';
date_default_timezone_set('Europe/Moscow');

function runReminders(PDO $pdo, int $now, callable $send, bool $dry): int {
    $query=$pdo->prepare("SELECT g.id,g.d,g.time_start,g.time_end,g.title,g.kind,g.location,g.courts_label,
        prefs.day_before,prefs.two_hours,p.name AS club,c.tg_id,r.id AS rid
        FROM games g JOIN projects p ON p.id=g.project_id
        JOIN game_registrations r ON r.game_id=g.id AND r.project_id=g.project_id
        JOIN clients c ON c.id=r.client_id AND c.project_id=g.project_id
        LEFT JOIN mini_player_preferences prefs ON prefs.project_id=g.project_id AND prefs.tg_id=c.tg_id
        WHERE g.d BETWEEN ? AND ? AND g.kind IN ('game','training') AND g.status IN ('open','closed')
        AND r.status='active' AND c.tg_id>0 ORDER BY g.d,g.time_start,r.id");
    $query->execute([date('Y-m-d',$now),date('Y-m-d',$now+86400)]);
    $claim=$pdo->prepare("INSERT IGNORE INTO game_reminders(game_id,tg_id,starts_at,hours_before) VALUES(?,?,?,?)");
    $key='game_id=? AND tg_id=? AND starts_at=? AND hours_before=?';
    $lock=$pdo->prepare("UPDATE game_reminders SET retry_at=DATE_ADD(NOW(),INTERVAL 3 MINUTE)
        WHERE $key AND sent_at IS NULL AND (retry_at IS NULL OR retry_at<=NOW())");
    $finish=$pdo->prepare("UPDATE game_reminders SET sent_at=NOW(),error_code=NULL WHERE $key");
    $fail=$pdo->prepare("UPDATE game_reminders SET error_code=?,retry_at=DATE_ADD(NOW(),INTERVAL ? SECOND) WHERE $key");
    $active=$pdo->prepare("SELECT 1 FROM game_registrations r JOIN games g ON g.id=r.game_id AND g.project_id=r.project_id
        JOIN clients c ON c.id=r.client_id AND c.project_id=g.project_id
        WHERE r.id=? AND r.status='active' AND g.status IN ('open','closed') AND g.d=? AND g.time_start=? AND c.tg_id=?");
    $count=0;
    foreach ($query->fetchAll() as $g) {
        $start=strtotime($g['d'].' '.$g['time_start']);
        foreach ([24,2] as $hours) {
            if (!($g[$hours===24?'day_before':'two_hours']??1)) continue;
            $age=$now-($start-$hours*3600);
            // A short catch-up window tolerates delayed cron runs without sending stale notices.
            if ($age<0 || $age>=900) continue;
            if ($dry) { $count++; continue; }
            $args=[$g['id'],$g['tg_id'],date('Y-m-d H:i:s',$start),$hours];
            $claim->execute($args);
            $lock->execute($args);
            if (!$lock->rowCount()) continue;
            $active->execute([$g['rid'],$g['d'],$g['time_start'],$g['tg_id']]);
            if (!$active->fetchColumn()) continue;
            $title=$g['title']?:($g['kind']==='game'?'Игра':'Тренировка');
            $when=$hours===24?'через сутки':'через 2 часа';
            $text="🏐 ".$g['club']." · Напоминание\n$title — $when\n".date('d.m.Y, H:i',$start)."–".$g['time_end']." МСК";
            $place=implode(' · ',array_filter([$g['location'],$g['courts_label']]));
            if ($place!=='') $text.="\n📍 ".$place;
            $res=$send('sendMessage',['chat_id'=>(string)$g['tg_id'],'text'=>$text,'disable_web_page_preview'=>'true']);
            if (!empty($res['ok'])) {
                $finish->execute($args);
                $count++;
            } else {
                $code=(int)($res['error_code']??0);
                $delay=in_array($code,[400,403],true)?3600:max(60,(int)($res['parameters']['retry_after']??0));
                $fail->execute(array_merge([$code,$delay],$args));
                error_log("Game reminder failed: game=".$g['id']." code=".$code);
                if ($code===429) return $count;
            }
        }
    }
    return $count;
}

// Cron, the Telegram poller and completed requests share one worker lock.
function processNotifications(PDO $pdo,bool $immediate=false): void {
    if($pdo->inTransaction())return;
    $path=__DIR__.'/reminders.lock';
    $guard=fopen($path,'c');
    if(!$guard)return;
    try{
        if(!flock($guard,LOCK_EX|LOCK_NB))return;
        clearstatcache(true,$path);
        if(time()-filemtime($path)>=50){
            runReminders($pdo,time(),'tg_api',false);
            touch($path);
        }elseif(!$immediate)return;
        require_once __DIR__.'/www/api/_owner_notices.php';
        sendOwnerNotices($pdo,'tg_api',time());
    }finally{
        fclose($guard);
    }
}

if (PHP_SAPI==='cli' && realpath($_SERVER['SCRIPT_FILENAME']??'')===__FILE__) {
    $mode=$argv[1]??'';
    if($mode==='--dry-run')echo 'due: '.runReminders(db(),time(),'tg_api',true)."\n";
    elseif($mode==='--send'){
        processNotifications(db(),true);
        touch(__DIR__.'/reminders-cron.last');
    }
    else exit(1);
}
