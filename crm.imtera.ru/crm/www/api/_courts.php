<?php
declare(strict_types=1);
require_once __DIR__.'/_owner_notices.php';
// Both controllers obtain project and identity from their authenticated session.
function cq(string $sql,array $args=[]): PDOStatement {
    global $pdo;
    $s=$pdo->prepare($sql);
    $s->execute($args);
    return $s;
}
function courtCheck($ok,string $msg='Проверьте параметры бронирования'): void {
    if (!$ok) fail('court',$msg,409);
}
function courtLock(int $pid): void {
    global $pdo;
    $pdo->beginTransaction();
    cq('SELECT id FROM projects WHERE id=? FOR UPDATE',[$pid])->fetchColumn();
}
function courtDay(string $day): void {
    courtCheck(preg_match('/^\d{4}-\d\d-\d\d$/D',$day) && date('Y-m-d',strtotime($day)?:0)===$day &&
      $day>=date('Y-m-d') && $day<=date('Y-m-d',strtotime('+90 days')),'Выберите дату в пределах 90 дней');
}
function courtGrid(int $p,string $d,?array $candidate=null,?array $window=null): array {
    $grid=[];
    $day=(int)date('N',strtotime($d))-1;
    foreach(cq("SELECT c.id,c.name,r.venue_id,v.name AS place,r.week FROM courts c
      JOIN court_rules r ON r.court_id=c.id AND r.project_id=c.project_id
      JOIN venues v ON v.id=r.venue_id AND v.project_id=c.project_id
      WHERE c.project_id=? AND (r.enabled=1 OR r.week='') AND c.active=1 AND v.active=1 ORDER BY c.sort,c.id",[$p]) as $c){
        if ($c['week']==='') {
            // Include in conflict resolution, never offer public rental hours.
            $eventOnly[$c['id']]=true;
            $grid[$c['id']]=['id'=>(int)$c['id'],'name'=>$c['name'],'venue'=>(int)$c['venue_id'],'place'=>$c['place'],'hours'=>[]];
            continue;
        }
        $line=json_decode($c['week'],true)[$day];
        [$a,$b,$peak,$base,$late]=$line;
        $hours=[];
        if($window)$bounds[$c['id']]=[$a*60,$b*60];
        for($h=$a;$h<$b;$h++){
            if(strtotime("$d $h:00")<=time())continue;
            $hours[$h]=$h<$peak?$base:$late;
            for($j=5;$j<count($line);$j+=2)if($h>=$line[$j])$hours[$h]=$line[$j+1];
        }
        $grid[$c['id']]=['id'=>(int)$c['id'],'name'=>$c['name'],'venue'=>(int)$c['venue_id'],'place'=>$c['place'],'hours'=>$hours];
    }
    // Admin availability uses exact minutes, including the current partial hour.
    if($window && !cq("SELECT 1 FROM court_rules WHERE project_id=? AND week<>'' LIMIT 1",[$p])->fetchColumn()){
        foreach(cq("SELECT id,name FROM courts WHERE project_id=? AND active=1 AND NOT EXISTS (SELECT 1 FROM court_rules r WHERE r.court_id=courts.id AND r.project_id=courts.project_id) ORDER BY sort,id",[$p]) as $c)
            $grid[$c['id']]=['id'=>(int)$c['id'],'name'=>$c['name'],'place'=>$window['place'],'hours'=>[]];
    }
    $busy=[];
    foreach(cq("SELECT court_id,hour FROM bookings WHERE project_id=? AND d=? AND status IN ('new','confirmed')
        UNION SELECT court_id,hour FROM slots WHERE project_id=? AND d=? AND status='closed'",[$p,$d,$p,$d]) as $b){
        $h=60*(int)$b['hour'];
        $busy[$b['court_id']][]=[$h,$h+60];
    }
    // Trainers share the legacy courts_label field. Allocate named games first,
    // then give each unassigned event a single court for its entire interval.
    $events=cq("SELECT id,location,kind,courts_label,time_start,time_end FROM games
        WHERE project_id=? AND d=? AND status<>'cancelled' ORDER BY time_start,id",[$p,$d])->fetchAll();
    $assigned=[];
    foreach(cq("SELECT a.game_id,a.court_id FROM game_courts a JOIN games g ON g.id=a.game_id AND g.project_id=a.project_id
        WHERE g.project_id=? AND g.d=? AND g.kind='game' AND g.status<>'cancelled'",[$p,$d]) as $row)
        $assigned[$row['game_id']][]=(int)$row['court_id'];
    if($candidate)$events[]=$candidate;
    $fixed=[];$flex=[];
    $minutes=static fn($s)=>(int)substr($s,0,2)*60+(int)substr($s,3,2);
    foreach($events as $g){
        if($candidate && !isset($g['candidate']) && $g['id']==$candidate['id'])continue;
        if($window && $g['id']==$window['id'])continue;
        $same=array_filter($grid,fn($c)=>$c['place']===$g['location']);
        if(!$same)continue;
        $ids=$g['kind']==='game'?array_intersect($assigned[$g['id']]??[],array_keys($same)):[];
        if($ids){
            foreach($ids as $court)$fixed[]=[$minutes($g['time_start']),$minutes($g['time_end']),[$court],$g['location']];
            continue;
        }
        $named=$g['kind']==='game'?array_filter($same,fn($c)=>$c['name']===$g['courts_label']):[];
        $entry=[$minutes($g['time_start']),$minutes($g['time_end']),array_keys($named?:$same),$g['location']];
        if($named)$fixed[]=$entry;
        else $flex[]=$entry;
    }
    foreach(array_merge($fixed,$flex) as [$start,$end,$choices,$place]){
        $chosen=null;
        foreach($choices as $court){
            foreach($busy[$court]??[] as [$a,$b])if($start<$b && $end>$a)continue 2;
            $chosen=$court;
            break;
        }
        if($chosen===null){
            if($candidate && $place===$candidate['location'] && $start<$minutes($candidate['time_end']) && $end>$minutes($candidate['time_start']))
                courtCheck(false,'На это время корт занят. Выберите другое время или корт.');
            // Existing overcapacity must never expose a conflicting hour.
            foreach($choices as $court)$busy[$court][]=[$start,$end];
        }else $busy[$chosen][]=[$start,$end];
    }
    if($window){
        $start=$minutes($window['start']);$end=$minutes($window['end']);
        $free=[];
        foreach($grid as $id=>$c){
            if($c['place']!==$window['place'])continue;
            [$from,$to]=$bounds[$id]??[0,1440];
            if($start<$from || $end>$to)continue;
            foreach($busy[$id]??[] as [$a,$b])if($start<$b && $end>$a)continue 2;
            $free[]=['id'=>(int)$id,'name'=>$c['name']];
        }
        return $free;
    }
    foreach($eventOnly??[] as $id=>$_)unset($grid[$id]);
    foreach($grid as $id=>$c)foreach($busy[$id]??[] as [$a,$b])
        for($h=intdiv($a,60);$h*60<$b;$h++)unset($grid[$id]['hours'][$h]);
    return array_values($grid);
}
function courtQuote(int $p,array $g): array {
    courtDay($g['d']);
    $best=null;
    foreach(courtGrid($p,$g['d']) as $c){
        if ($c['venue']!=(int)$g['venue_id'] || (!$g['flexible'] && $c['id']!=$g['court_id'])) continue;
        $fees=[];
        for($i=0;$i<$g['duration'];$i++){
            $h=$g['start_hour']+$i;
            if(!isset($c['hours'][$h])) continue 2;
            $fees[$h]=$c['hours'][$h];
        }
        if(!$best || array_sum($fees)<array_sum($best[1])) $best=[$c['id'],$fees];
    }
    courtCheck($best && array_sum($best[1])===$g['total']*1,'Время занято или тариф изменился. Выберите время заново.');
    return $best;
}
function courtCancel(int $p,int $id): void {
    cq("UPDATE bookings SET status='cancelled' WHERE project_id=? AND id IN (SELECT booking_id FROM court_hours WHERE group_id=?)",[$p,$id]);
    cq("UPDATE court_groups SET state='cancelled',revision=revision+1 WHERE project_id=? AND id=?",[$p,$id]);
}
function courtBook(int $p,int $id,array $g,array $quote): void {
    global $pdo;
    [$c,$fees]=$quote;
    foreach($fees as $h=>$price){
        cq("INSERT INTO bookings(project_id,court_id,d,hour,client_id,status,confirmed_at,comment) VALUES(?,?,?,?,?,'confirmed',CURRENT_TIMESTAMP,?)",
           [$p,$c,$g['d'],$h,$g['host_id'],'Telegram · тестовая оплата · №'.$id]);
        cq('INSERT INTO court_hours(booking_id,group_id,price) VALUES(?,?,?)',[$pdo->lastInsertId(),$id,$price]);
    }
    cq("UPDATE court_groups SET state='booked',court_id=?,flexible=0 WHERE project_id=? AND id=?",[$c,$p,$id]);
}
// Prefer Telegram profile names over internal CRM labels in player-facing lists.
function miniPlayerName(array $row): string {
    $name=trim(($row['first_name']??'').' '.($row['last_name']??''));
    return $name!==''?$name:(trim((string)$row['name'])?:'Игрок');
}
function courtList(int $p,int $cid,string $code,bool $admin,string $date): array {
    $items=[];$ids=[];$requests=[];
    $opened=$admin?[]:cq("SELECT i.group_id,i.invite_hash FROM court_invites i JOIN court_groups g
        ON g.id=i.group_id AND g.project_id=i.project_id WHERE i.project_id=? AND i.client_id=? AND g.d>=? AND g.state<>'cancelled'",
        [$p,$cid,date('Y-m-d')])->fetchAll(PDO::FETCH_KEY_PAIR);
    if(!$admin)foreach(cq("SELECT r.group_id,r.client_id FROM court_requests r JOIN court_groups g
        ON g.id=r.group_id AND g.project_id=r.project_id
        WHERE g.project_id=? AND g.d>=? AND g.state<>'cancelled' AND (g.host_id=? OR r.client_id=?)
        ORDER BY r.created_at,r.client_id",[$p,date('Y-m-d'),$cid,$cid]) as $r)
        $requests[$r['group_id']][(int)$r['client_id']]=true;
    $q=cq("SELECT g.*,c.name AS court,v.name AS place FROM court_groups g
      JOIN courts c ON c.id=g.court_id AND c.project_id=g.project_id JOIN venues v ON v.id=g.venue_id AND v.project_id=g.project_id
      WHERE g.project_id=? AND g.state<>'cancelled' AND g.d>=? ORDER BY g.d,g.start_hour",[$p,date('Y-m-d')]);
    while($g=$q->fetch(PDO::FETCH_ASSOC)){
        $rows=json_decode($g['roster'],true);
        $member=isset($rows[$cid]);
        $direct=!$admin && hash_equals($g['invite'],$code);
        $digest=hash('sha256',$g['invite']);
        $known=hash_equals($digest,$opened[$g['id']]??'');
        $invited=$direct||$known;
        $waiting=$requests[$g['id']]??[];
        $g['requested']=isset($waiting[$cid]);
        $g['requests']=$g['host_id']==$cid?array_keys($waiting):[];
        if($admin ? $g['d']!==$date : (!$member && !$invited && !$g['requested'] && $g['visibility']!=='open')) continue;
        if(!$admin && strtotime($g['d'].' '.$g['start_hour'].':00')+3600*$g['duration']<=time()) continue;
        $g['invited']=$invited && !$member && !$g['requested'] && strtotime($g['d'].' '.$g['start_hour'].':00')>time();
        if($g['invited'] && !$known){
            cq("INSERT INTO court_invites(project_id,client_id,group_id,invite_hash) VALUES(?,?,?,?)
                ON DUPLICATE KEY UPDATE invite_hash=VALUES(invite_hash)",[$p,$cid,$g['id'],$digest]);
        }
        if(!$member && !$invited)unset($g['invite']);
        unset($g['request_key']);
        $g['roster']=$rows;
        $ids+= $rows;
        if($g['requests'])$ids+=$waiting;
        $items[]=$g;
    }
    $clients=[];
    if($ids)foreach(cq("SELECT c.id,c.name,b.first_name,b.last_name,l.skill,a.photo FROM clients c LEFT JOIN bot_users b ON b.tg_id=c.tg_id LEFT JOIN mini_player_levels l ON c.tg_id=l.tg_id
        LEFT JOIN mini_avatars a ON c.id=a.client_id AND a.project_id=c.project_id WHERE c.project_id=? AND c.id IN (".implode(',',array_map('intval',array_keys($ids))).")",[$p]) as $r)
        $clients[$r['id']]=['player'=>(int)$r['id'],'name'=>$admin?$r['name']:miniPlayerName($r),'skill'=>(int)$r['skill'],'photo'=>$r['photo']];
    foreach($items as &$g){
        $out=[];
        foreach($g['roster'] as $id=>$paid)$out[]=($clients[$id]??['player'=>$id,'name'=>'Игрок'])+['paid'=>$paid];
        $g['roster']=$out;
        $g['requests']=array_map(fn($id)=>$clients[$id]??['player'=>$id,'name'=>'Игрок'],$g['requests']);
    }
    return $items;
}
function courtTarget(array $in): array {
    $g=[];
    foreach(['venue_id','court_id','start_hour','duration','total'] as $k)$g[$k]=(int)($in[$k]??-1);
    $g['d']=(string)($in['d']??'');
    courtCheck($g['court_id']>=0 && $g['duration']>=1 && $g['duration']<=3 && $g['start_hour']>=0 && $g['start_hour']+$g['duration']<=24);
    $g['flexible']=(int)!$g['court_id'];
    return $g;
}
function courtMini(int $p,int $cid,array $in): void {
    global $pdo;
    $op=$in['op']??'list';
    $code=(string)($in['code']??'');
    if($op==='link'){
        $group=cq("SELECT roster FROM court_groups WHERE project_id=? AND id=? AND state<>'cancelled'",[$p,(int)$in['id']])->fetch();
        if(!$group || !isset(json_decode($group['roster'],true)[$cid]))forbidden();
        $bot=tg_api('getMe',[]);
        json_out(['direct'=>!empty($bot['result']['has_main_web_app'])]);
    }
    if($op==='list'){
        $day=(string)$in['d'];courtDay($day);
        $grid=courtGrid($p,$day);
        if(($in['nearest']??false)===true && $day===date('Y-m-d') && $grid
            && !array_filter($grid,static fn($court)=>array_filter($court['hours']))){
            // Keep manual date changes exact. New games default to two consecutive hours on one court.
            $limit=date('Y-m-d',strtotime('+90 days'));
            for($next=date('Y-m-d',strtotime($day.' +1 day'));$next<=$limit;$next=date('Y-m-d',strtotime($next.' +1 day'))){
                $candidate=courtGrid($p,$next);
                foreach($candidate as $court){
                    foreach($court['hours'] as $hour=>$price){
                        if(!$price || empty($court['hours'][$hour+1]))continue;
                        $day=$next;
                        $grid=$candidate;
                        break 3;
                    }
                }
            }
        }
        json_out(['d'=>$day,'grid'=>$grid,'groups'=>courtList($p,$cid,$code,false,$day)]);
    }
    courtLock($p);
    $id=(int)($in['id']??0);
    if($op==='create'){
        $key=(string)($in['key']??'');
        courtCheck(preg_match('/^[a-z0-9-]{16,64}$/iD',$key));
        $old=cq("SELECT id FROM court_groups WHERE project_id=? AND host_id=? AND request_key=?",[$p,$cid,$key])->fetchColumn();
        if($old){$pdo->commit();json_out(['id'=>(int)$old]);}
        $g=courtTarget($in);
        $quote=courtQuote($p,$g);
        $cap=(int)($in['capacity']??0);
        $vis=$in['visibility']??'';
        $rent=$vis==='rent';
        global $role;
        if(!$role && !$rent && !empty($in['now']))fail('denied','Игрок создаёт игру без бронирования. Корт закрепится после полной оплаты.',403);
        $now=$rent || !empty($in['now']);
        $split=!$rent && !empty($in['split']);
        $levels=(string)($in['levels']??'');
        courtCheck(in_array($vis,['open','private','rent'],true) && $cap>=4 && $cap<=8 && mb_strlen($levels)<=150);
        courtCheck(!cq("SELECT 1 FROM court_groups WHERE project_id=? AND host_id=? AND d=? AND state<>'cancelled' AND start_hour<? AND start_hour+duration>?",
            [$p,$cid,$g['d'],$g['start_hour']+$g['duration'],$g['start_hour']])->fetchColumn(),'У вас уже есть игра на это время');
        $g['host_id']=$cid;
        $rows=[$cid=>$now?($split?intdiv($g['total']*100,$cap):$g['total']*100):0];
        cq("INSERT INTO court_groups(project_id,host_id,venue_id,court_id,flexible,d,start_hour,duration,total,capacity,levels,visibility,split_fee,state,invite,request_key,roster)
            VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,'pending',?,?,?)",[$p,$cid,$g['venue_id'],$quote[0],$g['flexible'],$g['d'],$g['start_hour'],$g['duration'],$g['total'],$rent?1:$cap,$levels,$vis,(int)$split,bin2hex(random_bytes(12)),$key,json_encode($rows)]);
        $id=(int)$pdo->lastInsertId();
        if($now)courtBook($p,$id,$g,$quote);
    }else{
        $g=cq("SELECT * FROM court_groups WHERE project_id=? AND id=? FOR UPDATE",[$p,$id])->fetch();
        courtCheck($g && $g['state']!=='cancelled' && $g['revision']==($in['revision']??0),'Игра изменилась. Обновите список');
        $rows=json_decode($g['roster'],true);
        $owner=$g['host_id']==$cid;
        $target=(int)($in['target']??0);
        $pending=$g['state']==='pending';
        $cap=(int)$g['capacity'];
        $left=$g['total']*100-array_sum($rows);
        courtCheck($pending && in_array($op,['move','cancel','leave'],true) || strtotime($g['d'].' '.$g['start_hour'].':00')>time(),'Игра уже началась');
        if($op==='cancel' && $owner){
            courtCancel($p,$id);
        }elseif($op==='move' && $owner && $pending){
            $t=courtTarget($in);
            courtCheck(!cq("SELECT 1 FROM court_groups WHERE project_id=? AND host_id=? AND d=? AND id<>? AND state<>'cancelled' AND start_hour<? AND start_hour+duration>?",
                [$p,$cid,$t['d'],$id,$t['start_hour']+$t['duration'],$t['start_hour']])->fetchColumn(),'У вас уже есть игра на это время');
            $quote=courtQuote($p,$t);
            cq("UPDATE court_groups SET venue_id=?,court_id=?,flexible=?,d=?,start_hour=?,duration=?,total=? WHERE project_id=? AND id=?",
              [$t['venue_id'],$quote[0],$t['flexible'],$t['d'],$t['start_hour'],$t['duration'],$t['total'],$p,$id]);
            $rows=array_fill_keys(array_keys($rows),0);
        }elseif($op==='join'){
            courtCheck(!isset($rows[$cid]) && count($rows)<$cap && ($g['visibility']==='open'||($g['visibility']==='private'&&hash_equals($g['invite'],$code))),'Вход недоступен');
            if($pending)courtQuote($p,$g);
            courtCheck(!cq('SELECT 1 FROM court_requests WHERE group_id=? AND client_id=?',[$id,$cid])->fetchColumn(),'Заявка уже отправлена');
            cq("DELETE FROM court_invites WHERE project_id=? AND client_id=? AND group_id=?",[$p,$cid,$id]);
            cq("INSERT INTO court_requests(group_id,client_id,project_id) VALUES(?,?,?)",[$id,$cid,$p]);
        }elseif($op==='withdraw' || ($owner && in_array($op,['approve','decline'],true))){
            if($op==='withdraw')$target=$cid;
            courtCheck(cq('DELETE FROM court_requests WHERE project_id=? AND group_id=? AND client_id=?',[$p,$id,$target])->rowCount()===1,'Заявка уже обработана');
            if($op==='approve'){
                courtCheck(!isset($rows[$target]) && count($rows)<$cap,'Все места заняты');
                if($pending)courtQuote($p,$g);
                $rows[$target]=0;
            }
        }elseif($op==='remove' && $owner && $target!==$cid && isset($rows[$target])){
            unset($rows[$target]);
        }elseif($op==='leave' && !$owner && isset($rows[$cid])){
            unset($rows[$cid]);
        }elseif($op==='pay' && isset($rows[$cid]) && $left>0){
            if($pending)$quote=courtQuote($p,$g);
            if($owner && !empty($in['all']))$amount=$left;
            else{
                courtCheck($g['split_fee'] && !$rows[$cid] && (!$pending || count($rows)===$cap),'Сначала соберите состав');
                $amount=intdiv($left,$cap-count(array_filter($rows)));
            }
            courtCheck($amount===($in['amount']??0),'Сумма изменилась');
            $rows[$cid]+=$amount;
            if($pending && $amount===$left)courtBook($p,$id,$g,$quote);
        }else fail('denied','Действие недоступно',403);
        if(in_array($op,['approve','remove','leave'],true))noticeCourt($pdo,$g,$rows);
        cq("UPDATE court_groups SET roster=?,revision=revision+1 WHERE project_id=? AND id=?",[json_encode($rows),$p,$id]);
    }
    $pdo->commit();
    json_out(['id'=>$id]);
}
function courtAdmin(int $p,string $method): void {
    global $pdo;
    date_default_timezone_set('Europe/Moscow');
    if($method==='GET'){
        $d=$_GET['day']??date('Y-m-d');courtDay($d);
        $courts=cq("SELECT c.id,c.name,c.active,r.venue_id,r.enabled,r.week FROM courts c LEFT JOIN court_rules r ON c.id=r.court_id AND c.project_id=r.project_id WHERE c.project_id=? ORDER BY c.sort,c.id",[$p])->fetchAll();
        $venues=cq("SELECT id,name FROM venues WHERE active=1 AND project_id=? ORDER BY sort,id",[$p])->fetchAll();
        $taken=cq("SELECT b.hour,b.court_id,b.status,b.comment,c.name,h.group_id FROM bookings b LEFT JOIN clients c ON c.id=b.client_id AND c.project_id=b.project_id LEFT JOIN court_hours h ON b.id=h.booking_id WHERE b.project_id=? AND b.d=? AND b.status IN ('new','confirmed') ORDER BY b.hour",[$p,$d])->fetchAll();
        $closed=cq("SELECT court_id,hour FROM slots WHERE project_id=? AND d=? AND status='closed' ORDER BY hour",[$p,$d])->fetchAll();
        json_out(['closed'=>$closed,'day'=>$d,'pid'=>$p,'courts'=>$courts,'venues'=>$venues,'grid'=>courtGrid($p,$d),'groups'=>courtList($p,0,'',true,$d),'taken'=>$taken]);
    }
    courtCheck($method==='POST' && ($_SERVER['HTTP_X_COURT']??'')==='1');
    $in=body_json();
    courtCheck(($in['pid']??0)===$p,'Обновите проект');
    courtLock($p);
    $id=(int)($in['id']??0);
    if(($in['op']??'')==='block'){
        $d=(string)$in['day'];courtDay($d);
        $h=(int)$in['hour'];
        courtCheck($h>=0 && $h<24 && cq('SELECT id FROM courts WHERE project_id=? AND id=?',[$p,$id])->fetchColumn());
        courtCheck(!cq("SELECT 1 FROM bookings WHERE project_id=? AND court_id=? AND d=? AND hour=? AND status IN ('new','confirmed')",[$p,$id,$d,$h])->fetchColumn(),'Час уже забронирован');
        if(empty($in['closed'])){
            cq("UPDATE slots SET status='free' WHERE project_id=? AND court_id=? AND d=? AND hour=?",[$p,$id,$d,$h]);
        }else{
            $grid=array_column(courtGrid($p,$d),null,'id');
            courtCheck(isset($grid[$id]['hours'][$h]),'Час уже недоступен');
            cq("INSERT INTO slots(project_id,court_id,d,hour,price,status) VALUES(?,?,?,?,?,'closed') ON DUPLICATE KEY UPDATE status='closed'",[$p,$id,$d,$h,$grid[$id]['hours'][$h]]);
        }
    }elseif(($in['op']??'')==='cancel'){
        courtCancel($p,$id);
    }else{
        $v=(int)$in['venue'];
        $week=$in['week']??[];
        $name=trim((string)$in['name']);
        courtCheck($name!=='' && mb_strlen($name)<=100 && !preg_match('/[<>]/',$name) && is_array($week) && array_is_list($week) && count($week)===7);
        courtCheck(cq("SELECT id FROM venues WHERE project_id=? AND id=? AND active=1",[$p,$v])->fetchColumn(),'Выберите локацию');
        foreach($week as $line){
            courtCheck(is_array($line) && array_is_list($line) && in_array(count($line),[5,7,9],true) && count(array_filter($line,'is_int'))===count($line));
            [$a,$b,$peak,$base,$late]=$line;
            courtCheck($peak>=0 && $peak<=24);
            for($j=5;$j<count($line);$j+=2){
                courtCheck($line[$j]>=$peak && $line[$j]<=24 && $line[$j+1]>=1 && $line[$j+1]<=999999,'Проверьте время и цены тарифов');
                $peak=$line[$j];
            }
            courtCheck($a>=0 && $a<=$b && $b<=24 && $peak>=0 && $peak<=24 && min($base,$late)>0 && max($base,$late)<=999999,'Проверьте часы и цены за час');
        }
        if(!$id){
            cq("INSERT INTO courts(project_id,name,active) VALUES(?,?,1)",[$p,$name]);
            $id=(int)$pdo->lastInsertId();
        }else{
            courtCheck(cq('SELECT id FROM courts WHERE project_id=? AND id=?',[$p,$id])->fetchColumn());
            courtCheck(!cq("SELECT 1 FROM court_groups WHERE project_id=? AND court_id=? AND state='booked' AND d>=? AND venue_id<>?",[$p,$id,date('Y-m-d'),$v])->fetchColumn(),'Есть действующие брони в другой локации');
            cq("UPDATE courts SET name=?,active=? WHERE project_id=? AND id=?",[$name,(int)!empty($in['active']),$p,$id]);
        }
        cq("INSERT INTO court_rules(court_id,project_id,venue_id,enabled,week) VALUES(?,?,?,?,?)
           ON DUPLICATE KEY UPDATE venue_id=VALUES(venue_id),enabled=VALUES(enabled),week=VALUES(week)",[$id,$p,$v,(int)!empty($in['enabled']),json_encode($week)]);
    }
    $pdo->commit();json_out(['ok'=>true]);
}
function courtGuardEvent(int $p,string $day,string $place,string $start,string $end,string $label='',int $id=0): void {
    courtGrid($p,$day,['candidate'=>true,'id'=>$id,'location'=>$place,'kind'=>'game',
        'courts_label'=>$label,'time_start'=>$start,'time_end'=>$end]);
}
