<?php
declare(strict_types=1);

// Loaded by mini.php only after Telegram verification and club selection.
function playerInfo(int $pid,int $id): array {
    $row=queryMini("SELECT c.name,b.first_name,b.last_name,a.photo,l.skill FROM clients c LEFT JOIN bot_users b ON b.tg_id=c.tg_id LEFT JOIN mini_avatars a
        ON a.client_id=c.id AND a.project_id=c.project_id
        LEFT JOIN mini_player_levels l ON l.tg_id=c.tg_id WHERE c.project_id=? AND c.id=?",[$pid,$id])->fetch();
    if (!$row) forbidden();
    return ['player'=>$id,'skill'=>(int)$row['skill'],'name'=>miniPlayerName($row),'photo'=>$row['photo']];
}

function playerProfile(int $pid,int $id,int $self,int $group=0,string $invite=""): array {
    $info=playerInfo($pid,$id);
    $events=queryMini("SELECT DISTINCT g.id,g.kind,g.title,g.d,g.time_start FROM games g
        JOIN game_registrations r ON r.game_id=g.id AND r.project_id=g.project_id
        WHERE g.project_id=? AND r.client_id=? AND r.status='active' AND g.status<>'cancelled'
        AND g.kind IN ('game','training') ORDER BY g.d DESC,g.time_start DESC",[$pid,$id])->fetchAll();
    $visible=false;
    if ($group>0) {
        $meeting=queryMini("SELECT visibility,invite,roster FROM court_groups WHERE project_id=? AND id=? AND state<>'cancelled' AND d>=?",[$pid,$group,date('Y-m-d')])->fetch();
        if ($meeting) {
            $participants=json_decode($meeting['roster'],true);
            $visible=isset($participants[$id]) && (isset($participants[$self]) || $meeting['visibility']==='open' || hash_equals($meeting['invite'],$invite));
        }
    }
    if(!$visible && $id!==$self && !$events){
        $visible=(bool)queryMini("SELECT 1 FROM mini_owners o
            JOIN games g ON g.id=o.game_id AND g.project_id=o.project_id
            JOIN clients c ON c.project_id=o.project_id AND c.tg_id=o.tg_id
            WHERE o.project_id=? AND c.id=? AND g.status<>'cancelled' AND g.kind IN ('game','training')
            AND (g.d>? OR (g.d=? AND g.time_end>?)) LIMIT 1",[$pid,$id,date('Y-m-d'),date('Y-m-d'),date('H:i')])->fetchColumn();
    }
    if (!$visible && $id!==$self && !$events && !queryMini("SELECT 1 FROM game_registrations WHERE project_id=? AND client_id=? AND status='reserve'",[$pid,$id])->fetchColumn()) forbidden();
    $history=[]; $counts=['game'=>0,'training'=>0];
    foreach ($events as $e) {
        if (strtotime($e['d'].' '.$e['time_start'])>time()) continue;
        $counts[$e['kind']]++;
        if (count($history)<20) $history[]=$e;
    }
    $mates=[]; $cups=[];
    $rows=queryMini("SELECT m.a1,m.a2,m.b1,m.b2,m.tournament,g.d FROM beach_matches m
        JOIN games g ON g.id=m.game_id AND g.project_id=m.project_id
        WHERE m.project_id=? AND m.voided=0 AND g.status<>'cancelled'
        AND (m.a1=? OR m.a2=? OR m.b1=? OR m.b2=?) ORDER BY g.d DESC",[$pid,$id,$id,$id,$id]);
    foreach ($rows as $m) {
        $side=($m['a1']==$id || $m['a2']==$id)?'a':'b';
        $mate=(int)($m[$side.'1']==$id?$m[$side.'2']:$m[$side.'1']);
        if (!isset($mates[$mate])) $mates[$mate]=playerInfo($pid,$mate);
        if ($m['tournament']!=='') $cups[$m['d'].'/'.$m['tournament']]=['name'=>$m['tournament'],'day'=>$m['d']];
    }
    return $info+['events'=>$history,'counts'=>$counts,'partners'=>array_values($mates),'tournaments'=>array_values($cups)];
}
