<?php
declare(strict_types=1);
require dirname(__DIR__).'/_lib.php';
require_once __DIR__.'/tg_events.php';
date_default_timezone_set('Europe/Moscow');
header('Cache-Control: no-store');
if ($_SERVER['REQUEST_METHOD']!=='POST') fail('method','Нужен POST',405);
$in=body_json();
$raw=(string)($in['initData']??'');
parse_str($raw,$auth);
$user=tg_check_initdata($raw,cfg()['tg_bot_token']??'');
if (!$user || abs(time()-(int)($auth['auth_date']??0))>3600)
    fail('auth','Откройте приложение заново кнопкой «Старт» в Telegram',401);
$tg=(int)$user['id'];
$pdo=db();
function queryMini(string $sql,array $args=[]): PDOStatement {
    global $pdo;
    $st=$pdo->prepare($sql);
    $st->execute($args);
    return $st;
}
function forbidden(): void { fail('denied','Недостаточно прав',403); }
function conflict(string $msg): void { fail('conflict',$msg,409); }
function cleanField(string $key,int $max,bool $required=true): string {
    global $in;
    $v=trim((string)($in[$key]??''));
    if (($required && $v==='') || mb_strlen($v)>$max) fail('field','Проверьте поле '.$key);
    return $v;
}
// First launch via the menu may precede /start. Never infer messaging consent.
if (($in['action']??'list')==='list' && !queryMini(
    "SELECT 1 FROM bot_users b JOIN clients c ON c.tg_id=b.tg_id AND c.project_id=b.active_project_id WHERE b.tg_id=?",[$tg]
)->fetchColumn()) {
    require_once __DIR__.'/tg_handler.php';
    $pdo->beginTransaction();
    queryMini("INSERT INTO bot_users(tg_id,username,first_name,last_name) VALUES(?,?,?,?)
        ON DUPLICATE KEY UPDATE tg_id=tg_id",[$tg,$user['username']??null,$user['first_name']??null,$user['last_name']??null]);
    $project=queryMini("SELECT p.id FROM bot_users b JOIN projects p ON p.id=b.active_project_id WHERE b.tg_id=? FOR UPDATE",[$tg])->fetchColumn();
    if (!$project) fail('project','Проект недоступен',409);
    ensure_client($pdo,(int)$project,$tg,$user['first_name']??null,$user['last_name']??null);
    $pdo->commit();
}
$actor=queryMini("SELECT c.id,b.active_project_id AS pid,p.name,p.slug,COALESCE(m.access_level,0) AS lvl
 FROM bot_users b JOIN projects p ON p.id=b.active_project_id
 JOIN clients c ON c.project_id=p.id AND c.tg_id=b.tg_id
 LEFT JOIN mini_roles m ON m.project_id=p.id AND m.tg_id=b.tg_id
 WHERE b.tg_id=? ORDER BY c.id LIMIT 1",[$tg])->fetch();
if (!$actor) fail('project','Проект недоступен',409);
$pid=(int)$actor['pid'];
$cid=(int)$actor['id'];
$role=(int)$actor['lvl'];
$playerGames=(bool)queryMini("SELECT player_games FROM mini_settings WHERE project_id=?",[$pid])->fetchColumn();
$action=$in['action']??'list';
require_once __DIR__.'/_profiles.php';
$projects=$role===2?queryMini("SELECT DISTINCT p.id,p.name,p.slug FROM projects p JOIN clients c ON c.project_id=p.id
    JOIN mini_roles m ON m.project_id=p.id AND m.tg_id=c.tg_id WHERE c.tg_id=? AND m.access_level=2 ORDER BY p.name",[$tg])->fetchAll():[];
if ($action==='switch') {
    $target=(int)($in['target']??0);
    if ($role!==2 || !in_array($target,array_map('intval',array_column($projects,'id')),true)) forbidden();
    queryMini("UPDATE bot_users SET active_project_id=? WHERE tg_id=?",[$target,$tg]);
    json_out(['ok'=>true]);
}
// A player's beach volleyball self-assessment follows their signed Telegram account.
if ($action==='setLevel') {
    if (($in['pid']??0)!==$pid) forbidden();
    $skill=$in['skill']??null;
    if (!is_int($skill) || $skill<0 || $skill>6) fail('skill','Выберите уровень из списка');
    if (!$skill) queryMini("DELETE FROM mini_player_levels WHERE tg_id=?",[$tg]);
    else queryMini("INSERT INTO mini_player_levels(tg_id,skill) VALUES(?,?) ON DUPLICATE KEY UPDATE skill=VALUES(skill)",[$tg,$skill]);
    json_out(['ok'=>true]);
}
if ($action==='profile') {
    if (($in['pid']??0)!==$pid) forbidden();
    json_out(playerProfile($pid,(int)($in['player']??$cid),$cid));
}
if (in_array($action,['scores','saveScore','voidScore'],true)) forbidden();
$base="SELECT g.*,o.tg_id AS owner FROM games g LEFT JOIN mini_owners o ON o.game_id=g.id AND o.project_id=g.project_id
 WHERE g.project_id=? AND g.kind IN ('game','training')";
if ($action==='list') {
    $profile=trim(($user['first_name']??'').' '.($user['last_name']??''));
    $photo=(string)($user['photo_url']??'');
    if (strlen($photo)>1024 || !preg_match('~^https://(?:[a-z0-9-]+\.)*(?:t\.me|telegram\.org|telegram-cdn\.org)/~i',$photo)) $photo='';
    if (!empty($in['launch'])) {
        if ($photo==='') queryMini("DELETE FROM mini_avatars WHERE project_id=? AND client_id=?",[$pid,$cid]);
        else queryMini("INSERT INTO mini_avatars(client_id,project_id,photo) VALUES(?,?,?) ON DUPLICATE KEY UPDATE photo=VALUES(photo)",[$cid,$pid,$photo]);
    }
    $venues=queryMini("SELECT id,name FROM venues WHERE project_id=? AND active=1 ORDER BY sort,id",[$pid])->fetchAll(PDO::FETCH_ASSOC);
    $contacts=cfg()['venue_info'][$pid]??[];
    if ($pid===1 && $actor['slug']==='sunvolley') {
        $contacts[1]??=[
            'address'=>'Красногорск, ул. Международная, 20 · м. Мякинино',
            'description'=>'Крокус Экспо, вход через отель «Аквариум». На лифте на 4 этаж, затем налево. Шесть крытых кортов с кварцевым песком, раздевалки и душевые.',
            'phone'=>'+79361921722','telegram'=>'MatchPoint_Mykinino'
        ];
    }
    $info=[];
    foreach ($venues as $v) $info[$v['name']]=$contacts[$v['id']]??null;
    $items=[];
    $today=date('Y-m-d');
    $games=queryMini($base." AND g.d>=? ORDER BY g.d,g.time_start",[$pid,$today]);
    $rows=queryMini("SELECT r.id,r.game_id,r.seats,r.status,r.paid,c.name,c.id AS cid,a.photo,l.skill FROM game_registrations r
        JOIN games g ON g.id=r.game_id AND g.project_id=r.project_id
        JOIN clients c ON c.id=r.client_id AND c.project_id=g.project_id
        LEFT JOIN mini_player_levels l ON l.tg_id=c.tg_id
        LEFT JOIN mini_avatars a ON a.client_id=c.id AND a.project_id=g.project_id
        WHERE g.project_id=? AND g.d>=? AND r.status IN ('active','reserve') ORDER BY r.created_at,r.id",[$pid,$today]);
    $groups=[];
    foreach ($rows as $r) $groups[$r['game_id']][]=$r;
    foreach ($games as $g) {
        if ($g['d']===$today && strtotime($today.' '.$g['time_end'])<=time()) continue;
        $owner=(int)$g['owner']===$tg;
        $admin=$role===2 || (($role===1 || $playerGames) && $owner);
        $members=[]; $joined=false;
        foreach ($groups[$g['id']]??[] as $r) {
            $me=(int)$r['cid']===$cid;
            $joined=$joined||$me;
            $members[]=['player'=>(int)$r['cid'],'skill'=>(int)$r['skill'],'photo'=>$me?$photo:$r['photo'],'id'=>($admin||$me)?(int)$r['id']:null,'me'=>$me,
              'name'=>$me?(($profile?:$r['name']).' (Вы)'):($admin?$r['name']:tg_short_name($r['name'])),
              'n'=>(int)$r['seats'],'wait'=>$r['status']==='reserve','paid'=>(bool)$r['paid']];
        }
        if ($g['status']==='cancelled' && !$admin && !$joined) continue;
        $items[]=['id'=>(int)$g['id'],'day'=>$g['d'],'start'=>$g['time_start'],'end'=>$g['time_end'],
          'name'=>$g['title']?:($g['kind']==='game'?'Пляжный волейбол':'Тренировка'),'kind'=>(int)($g['kind']==='training'),
          'place'=>$g['location'],'venue'=>$info[$g['location']]??null,'court'=>$g['courts_label'],'level'=>$g['level'],'owner'=>$owner,
          'price'=>(int)$g['price'],'cap'=>(int)$g['capacity'],'extra'=>(int)$g['filled_extra'],
          'state'=>$g['status']==='cancelled'?'cancel':$g['status'],'rows'=>$members];
    }
    // The HTML entry point is published last and identifies the active release.
    $entry=dirname(__DIR__).'/mini/index.html';
    $release=null;
    if (is_file($entry) && preg_match('~app[.]js[?]v=([a-f0-9]{16})"~',file_get_contents($entry),$match)) $release=$match[1];
    json_out(['release'=>$release,'slug'=>$actor['slug'],'self'=>['skill'=>(int)queryMini('SELECT skill FROM mini_player_levels WHERE tg_id=?',[$tg])->fetchColumn(),'player'=>$cid,'name'=>$profile?:'Мой профиль','photo'=>$photo],'role'=>$role,'projects'=>$projects,'pid'=>$pid,'playerGames'=>$playerGames,'club'=>$actor['name'],'today'=>$today,'games'=>$items,
      'trainers'=>$role?queryMini("SELECT name FROM trainers WHERE project_id=? AND active=1 ORDER BY sort,id",[$pid])->fetchAll(PDO::FETCH_COLUMN):[],
      'places'=>array_column($venues,'name')]);
}

if (($in['pid']??0)!==$pid) conflict('Выбран другой клуб. Обновите расписание');
$pdo->beginTransaction();
$id=(int)($in['id']??0);
$g=null;
if ($action!=='create') {
    $g=queryMini($base." AND g.id=? FOR UPDATE",[$pid,$id])->fetch();
    if (!$g) fail('missing','Игра не найдена',404);
    if ($g['status']==='cancelled') conflict('Игра отменена');
}
$manage=$role===2 || (($role===1 || $playerGames) && (!$g || (int)$g['owner']===$tg));
if (!$role && ($action==='paid' || ($action==='create' && !empty($in['kind'])) ||
    ($action==='update' && ($g['kind']!=='game' || !empty($in['kind']))))) forbidden();
if (!$manage && !in_array($action,['join','leave'],true)) forbidden();
if (in_array($action,['create','update'],true)) {
    $d=cleanField('day',10);
    $start=cleanField('start',5); $end=cleanField('end',5);
    $cap=(int)($in['cap']??0); $price=(int)($in['price']??-1);
    if (strtotime($d.' '.$start)<=time() || date('Y-m-d',strtotime($d)?:0)!==$d || $d<date('Y-m-d') ||
        !preg_match('/^([01]\d|2[0-3]):[0-5]\d$/',$start) ||
        !preg_match('/^([01]\d|2[0-3]):[0-5]\d$/',$end) || $end<=$start ||
        $cap<1 || $cap>200 || $price<0 || $price>999999) fail('invalid','Проверьте дату, время, цену и вместимость');
    $label=cleanField('court',120,false);
    if (($in['kind']??0)===1 && $label!=='' && !($g && $g['kind']==='training' && $label===$g['courts_label'])
        && !queryMini("SELECT 1 FROM trainers WHERE project_id=? AND active=1 AND name=?",[$pid,$label])->fetchColumn())
        fail('trainer','Выберите специалиста из списка клуба');
    $fields=[$d,$start,$end,($in['kind']??0)===1?'training':'game',cleanField('name',160,false) ?: (($in['kind']??0)===1?'Тренировка':'Пляжный волейбол'),
        cleanField('place',160),$label,cleanField('level',160),$price,$cap];
    if (!$g) {
        $key=cleanField('key',64);
        queryMini("INSERT INTO games(d,time_start,time_end,kind,title,location,courts_label,level,price,capacity,project_id)
          VALUES(?,?,?,?,?,?,?,?,?,?,?)",array_merge($fields,[$pid]));
        $id=(int)$pdo->lastInsertId();
        queryMini("INSERT INTO mini_owners(game_id,project_id,tg_id,request_id) VALUES(?,?,?,?)",[$id,$pid,$tg,$key]);
    } else {
        if ($cap<tg_filled_others($pdo,$g,0)) conflict('В составе уже больше участников');
        queryMini("UPDATE games SET d=?,time_start=?,time_end=?,kind=?,title=?,location=?,courts_label=?,level=?,price=?,capacity=? WHERE id=? AND project_id=?",array_merge($fields,[$id,$pid]));
        $g['capacity']=$cap;
        if ($g['status']==='open') tg_event_promote_reserve($pdo,$g);
    }
} elseif (in_array($action,['open','closed','cancelled'],true)) {
    queryMini("UPDATE games SET status=? WHERE id=? AND project_id=?",[$action,$id,$pid]);
    if ($action==='open') tg_event_promote_reserve($pdo,$g);
} elseif ($action==='join' || $action==='guest') {
    if ($g['status']!=='open' || strtotime($g['d'].' '.$g['time_start'])<=time() ||
        ($g['reg_deadline'] && strtotime($g['reg_deadline'])<time())) conflict('Запись закрыта');
    $n=(int)($in['n']??0);
    if ($n<1 || $n>5 || $n>$g['capacity']) fail('seats','Проверьте число мест');
    if ($action==='guest') {
        queryMini("INSERT INTO clients(project_id,name,phone) VALUES(?,?,NULL)",[$pid,cleanField('name',35)]);
        $cid=(int)$pdo->lastInsertId();
    }
    $old=queryMini("SELECT * FROM game_registrations WHERE game_id=? AND project_id=? AND client_id=? AND status IN ('active','reserve')",[$id,$pid,$cid])->fetch();
    if ((int)($old['id']??0)!==(int)($in['reg']??0)) conflict('Состав изменился, обновите расписание');
    $wait=tg_filled_others($pdo,$g,$cid)+$n>$g['capacity'];
    if ($wait!==($in['wait']??null)) conflict('Места изменились, подтвердите запись заново');
    $status=$wait?'reserve':'active';
    if ($old) {
        if ($old['paid']) conflict('Для изменения оплаченной записи обратитесь в клуб');
        queryMini("UPDATE game_registrations SET seats=?,status=? WHERE id=?",[$n,$status,$old['id']]);
        tg_event_promote_reserve($pdo,$g);
    } else queryMini("INSERT INTO game_registrations(project_id,game_id,client_id,seats,status) VALUES(?,?,?,?,?)",[$pid,$id,$cid,$n,$status]);
} else {
    $rid=(int)($in['reg']??0);
    $r=queryMini("SELECT * FROM game_registrations WHERE id=? AND game_id=? AND project_id=? AND status IN ('active','reserve')",[$rid,$id,$pid])->fetch();
    if (!$r || (!$manage && (int)$r['client_id']!==$cid)) forbidden();
    if ($action==='paid' && $role===2) {
        queryMini("UPDATE game_registrations SET paid=? WHERE id=?",[(int)!empty($in['paid']),$rid]);
    } elseif (in_array($action,['active','reserve','leave'],true)) {
        if ($action==='active' && tg_filled_others($pdo,$g,(int)$r['client_id'])+$r['seats']>$g['capacity']) conflict('Недостаточно мест');
        queryMini("UPDATE game_registrations SET status=? WHERE id=?",[$action==='leave'?'cancelled':$action,$rid]);
        if ($action==='leave' && $g['status']==='open') tg_event_promote_reserve($pdo,$g);
    } else forbidden();
}
$pdo->commit();
json_out(['ok'=>true,'id'=>$id]);
