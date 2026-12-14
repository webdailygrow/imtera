<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') exit;
require __DIR__.'/www/_lib.php';
date_default_timezone_set('Europe/Moscow');

function runReminders(PDO $pdo, int $now, callable $send, bool $dry): int {
    $query=$pdo->prepare("SELECT g.id,g.d,g.time_start,g.time_end,g.title,g.kind,g.location,g.courts_label,
        p.name AS club,c.tg_id,r.id AS rid
        FROM games g JOIN projects p ON p.id=g.project_id
        JOIN game_registrations r ON r.game_id=g.id AND r.project_id=g.project_id
        JOIN clients c ON c.id=r.client_id AND c.project_id=g.project_id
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

if (realpath($_SERVER['SCRIPT_FILENAME']??'')===__FILE__) {
    $mode=$argv[1]??'';
    if (!in_array($mode,['--send','--dry-run'],true)) exit(1);
    $guard=fopen(__DIR__.'/reminders.lock','c');
    if (!$guard || !flock($guard,LOCK_EX|LOCK_NB)) exit;
    $count=runReminders(db(),time(),'tg_api',$mode==='--dry-run');
    if ($mode==='--dry-run') echo "due: $count\n";
}
