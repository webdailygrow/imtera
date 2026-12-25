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
// null preserves manual entry for clubs without a court directory.
function eventCourts(int $pid): ?array {
    if (!queryMini("SELECT 1 FROM court_rules WHERE project_id=? LIMIT 1",[$pid])->fetchColumn()) {
        return queryMini("SELECT name,NULL AS place FROM courts WHERE project_id=? AND active=1 ORDER BY sort,id",[$pid])->fetchAll(PDO::FETCH_ASSOC) ?: null;
    }
    return queryMini("SELECT c.name,v.name AS place FROM courts c
        JOIN court_rules r ON r.court_id=c.id AND r.project_id=c.project_id
        JOIN venues v ON v.id=r.venue_id AND v.project_id=c.project_id
        WHERE c.project_id=? AND c.active=1 AND v.active=1 AND (r.enabled=1 OR r.week='') ORDER BY c.sort,c.id",[$pid])->fetchAll(PDO::FETCH_ASSOC);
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
// Shareable club links do not depend on publication in a Telegram group.
function gameInvite(int $project,int $game): string {
    $tag=hash_hmac('sha256',"mini:invite:$project:$game",cfg()['tg_bot_token']);
    return 'game_'.$game.'_'.substr($tag,0,24);
}
$eventLink=0;
if(($in['action']??'list')==='list' && !empty($in['launch']) && !empty($in['eventLink'])){
    $startParam=(string)($auth['start_param']??'');
    $event=null;
    if(preg_match('/^(?:event|pay)_([a-f0-9]{24})$/D',$startParam,$match)){
        $event=queryMini("SELECT g.id,g.project_id FROM mini_group_posts x JOIN games g ON x.project_id=g.project_id AND x.game_id=g.id
            WHERE x.token=? AND g.status<>'cancelled' AND (g.d>? OR (g.d=? AND g.time_end>?))",
            [$match[1],date('Y-m-d'),date('Y-m-d'),date('H:i')])->fetch();
    }elseif(preg_match('/^game_([1-9][0-9]{0,18})_[a-f0-9]{24}$/D',$startParam,$match)){
        $event=queryMini("SELECT id,project_id FROM games WHERE id=? AND kind IN ('game','training')
            AND status<>'cancelled' AND (d>? OR (d=? AND time_end>?))",
            [$match[1],date('Y-m-d'),date('Y-m-d'),date('H:i')])->fetch();
        if($event && !hash_equals(gameInvite((int)$event['project_id'],(int)$event['id']),$startParam))$event=null;
    }
    if($event){
        require_once __DIR__.'/tg_handler.php';
        $pdo->beginTransaction();
        queryMini('UPDATE bot_users SET active_project_id=? WHERE tg_id=?',[$event['project_id'],$tg]);
        ensure_client($pdo,(int)$event['project_id'],$tg,$user['first_name']??null,$user['last_name']??null);
        $pdo->commit();
        $eventLink=(int)$event['id'];
    }
}
$launchCode='';
if(($in['action']??'list')==='list' && !empty($in['launch']) && empty($in['eventLink']) && array_key_exists('courtLink',$in)){
    $launchCode=(string)$in['courtLink'];
    if($launchCode==='')$launchCode=(string)queryMini("SELECT g.invite FROM court_launch l JOIN court_groups g ON l.group_id=g.id WHERE l.tg_id=? AND l.expires_at>?",[$tg,time()])->fetchColumn();
    if(preg_match('/^[a-f0-9]{24}$/D',$launchCode)){
        $meeting=queryMini("SELECT id,project_id,d,start_hour FROM court_groups WHERE invite=? AND state<>'cancelled' AND visibility<>'rent'",[$launchCode])->fetch();
        if($meeting && strtotime($meeting['d'].' '.$meeting['start_hour'].':00')>time()){
            require_once __DIR__.'/tg_handler.php';
            $pdo->beginTransaction();
            queryMini('UPDATE bot_users SET active_project_id=? WHERE tg_id=?',[$meeting['project_id'],$tg]);
            ensure_client($pdo,(int)$meeting['project_id'],$tg,$user['first_name']??null,$user['last_name']??null);
            queryMini("DELETE FROM court_launch WHERE tg_id=? AND group_id=?",[$tg,$meeting['id']]);
            $pdo->commit();
        }
    }else $launchCode='';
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
require_once __DIR__.'/_courts.php';
scheduleNotificationCheck($pdo);
$projects=$role===2?queryMini("SELECT DISTINCT p.id,p.name,p.slug FROM projects p JOIN clients c ON c.project_id=p.id
    JOIN mini_roles m ON m.project_id=p.id AND m.tg_id=c.tg_id WHERE c.tg_id=? AND m.access_level=2 ORDER BY p.name",[$tg])->fetchAll():[];
if ($action==='switch') {
    $target=(int)($in['target']??0);
    if ($role!==2 || !in_array($target,array_map('intval',array_column($projects,'id')),true)) forbidden();
    queryMini("UPDATE bot_users SET active_project_id=? WHERE tg_id=?",[$target,$tg]);
    json_out(['ok'=>true]);
}
if ($action==='playerNotices') {
    if (($in['pid']??0)!==$pid) forbidden();
    if (array_intersect(['promoted','day','hours'],array_keys($in))) {
        foreach(['promoted','day','hours'] as $key)
            if(!is_bool($in[$key]??null)) fail('invalid','Проверьте настройки уведомлений');
        $pdo->beginTransaction();
        queryMini("REPLACE INTO mini_player_preferences(project_id,tg_id,promoted,day_before,two_hours) VALUES(?,?,?,?,?)",
            [$pid,$tg,(int)$in['promoted'],(int)$in['day'],(int)$in['hours']]);
        if(!$in['promoted'])queryMini("DELETE FROM mini_owner_notices WHERE project_id=? AND tg_id=? AND event_type=2",[$pid,$tg]);
        $pdo->commit();
    }
    $prefs=queryMini("SELECT promoted,day_before,two_hours FROM mini_player_preferences WHERE project_id=? AND tg_id=?",[$pid,$tg])->fetch();
    json_out(['promoted'=>(bool)($prefs['promoted']??1),'day'=>(bool)($prefs['day_before']??1),'hours'=>(bool)($prefs['two_hours']??1)]);
}
if ($action==='addCourt') {
    if ($role!==2 || ($in['pid']??0)!==$pid) forbidden();
    $place=cleanField('place',160);
    $name=is_string($in['name']??null)?trim(preg_replace('/\s+/u',' ',$in['name'])):'';
    courtCheck($name!=='' && mb_strlen($name)<=100 && !preg_match('/[<>[:cntrl:]]/u',$name),'Проверьте название корта (до 100 символов)');
    courtLock($pid);
    $venues=cq("SELECT id FROM venues WHERE project_id=? AND active=1 AND name=? FOR UPDATE",[$pid,$place])->fetchAll(PDO::FETCH_COLUMN);
    courtCheck(count($venues)===1,'Выберите действующую площадку с уникальным названием');
    $venue=$venues[0];
    $court=cq("SELECT c.id,c.name,c.active,r.enabled,r.week FROM courts c
        JOIN court_rules r ON r.project_id=c.project_id AND r.court_id=c.id
        WHERE c.project_id=? AND r.venue_id=? AND c.name=? ORDER BY c.id LIMIT 1",[$pid,$venue,$name])->fetch();
    if ($court) {
        courtCheck($court['active'] && ($court['enabled'] || $court['week']===''),'Корт отключён. Проверьте его в ЛК в разделе «Корты».');
        $courtId=(int)$court['id'];
        $name=$court['name'];
    } else {
        $sort=(int)cq("SELECT MAX(sort) FROM courts WHERE project_id=?",[$pid])->fetchColumn()+1;
        cq("INSERT INTO courts(project_id,name,active,sort) VALUES(?,?,1,?)",[$pid,$name,$sort]);
        $courtId=(int)$pdo->lastInsertId();
        // Empty week denotes an event-only court until the club sets its rates.
        cq("INSERT INTO court_rules(court_id,project_id,venue_id,enabled,week) VALUES(?,?,?,0,'')",[$courtId,$pid,$venue]);
    }
    $pdo->commit();
    json_out(['id'=>$courtId,'name'=>$name,'created'=>!$court,'eventCourts'=>eventCourts($pid)]);
}
if ($action==='addTrainer' || $action==='addVenue') {
    $venue=$action==='addVenue';
    $table=$venue?'venues':'trainers';
    if ($role!==2 || ($in['pid']??0)!==$pid) forbidden();
    $raw=$in['name']??null;
    $name=is_string($raw)?trim(preg_replace('/\s+/u',' ',$raw)):'';
    if ($name==='' || mb_strlen($name)>($venue?160:120) || preg_match('/[[:cntrl:]]/u',$name))
        fail('name',$venue?'Введите название площадки до 160 символов':'Введите имя тренера до 120 символов');
    $pdo->beginTransaction();
    queryMini("SELECT id FROM projects WHERE id=? FOR UPDATE",[$pid])->fetchColumn();
    $existing=queryMini("SELECT name,active FROM $table WHERE project_id=? AND name=? ORDER BY active DESC,id LIMIT 1",[$pid,$name])->fetch();
    if ($existing && !$existing['active']) {
        $pdo->rollBack();
        fail('inactive',$venue?'Площадка отключена. Включите её в настройках ЛК.':'Специалист отключён. Включите его в настройках ЛК.',409);
    }
    if (!$existing) {
        $sort=(int)queryMini("SELECT MAX(sort) FROM $table WHERE project_id=?",[$pid])->fetchColumn()+1;
        queryMini("INSERT INTO $table(project_id,name,sort,active) VALUES(?,?,?,1)",[$pid,$name,$sort]);
    }
    $pdo->commit();
    json_out(['name'=>$existing['name']??$name,'created'=>!$existing]);
}
if ($action==='projectStats') {
    if ($role!==2 || ($in['pid']??0)!==$pid) forbidden();
    require __DIR__.'/_stats.php';
    json_out(projectStats($pdo,$pid,(int)($in['days']??30)));
}
if ($action==='ownerNotices') {
    if ($role!==2 || ($in['pid']??0)!==$pid) forbidden();
    if (array_key_exists('join',$in) || array_key_exists('leave',$in)) {
        if (!is_bool($in['join']??null) || !is_bool($in['leave']??null)) fail('invalid','Проверьте настройки уведомлений');
        $pdo->beginTransaction();
        queryMini("REPLACE INTO mini_owner_preferences(project_id,tg_id,on_join,on_leave) VALUES(?,?,?,?)",
            [$pid,$tg,(int)$in['join'],(int)$in['leave']]);
        queryMini("DELETE FROM mini_owner_notices WHERE project_id=? AND tg_id=? AND ((event_type=1 AND ?=0) OR (event_type=0 AND ?=0))",
            [$pid,$tg,(int)$in['join'],(int)$in['leave']]);
        $pdo->commit();
    }
    $prefs=queryMini("SELECT on_join,on_leave FROM mini_owner_preferences WHERE project_id=? AND tg_id=?",[$pid,$tg])->fetch();
    json_out(['join'=>!empty($prefs['on_join']),'leave'=>!empty($prefs['on_leave'])]);
}
if ($action==='groupChats') {
    if ($role!==2 || ($in['pid']??0)!==$pid) forbidden();
    groupSettings($pdo,$pid,$tg,$in,'tg_api');
}
if ($action==='playerKnowledge') {
    if (($in['pid']??0)!==$pid) forbidden();
    json_out(['sections'=>require __DIR__.'/_player_knowledge.php']);
}
if ($action==='knowledge') {
    if ($role!==2 || ($in['pid']??0)!==$pid) forbidden();
    $sections=require __DIR__.'/_knowledge.php';
    json_out(['sections'=>$sections]);
}
if ($action==='setLevel') {
    if (($in['pid']??0)!==$pid) forbidden();
    $skill=$in['skill']??null;
    if (!is_int($skill) || $skill<0 || $skill>7) fail('skill','Выберите уровень из списка');
    if (!$skill) queryMini("DELETE FROM mini_player_levels WHERE tg_id=?",[$tg]);
    else queryMini("INSERT INTO mini_player_levels(tg_id,skill) VALUES(?,?) ON DUPLICATE KEY UPDATE skill=VALUES(skill)",[$tg,$skill]);
    json_out(['ok'=>true]);
}
if ($action==='profile') {
    if (($in['pid']??0)!==$pid) forbidden();
    json_out(playerProfile($pid,(int)($in['player']??$cid),$cid,(int)($in['group']??0),(string)($in['code']??'')));
}
if (in_array($action,['scores','saveScore','voidScore'],true)) forbidden();
$base="SELECT g.*,o.tg_id AS owner FROM games g LEFT JOIN mini_owners o ON o.game_id=g.id AND o.project_id=g.project_id
 WHERE g.project_id=? AND g.kind IN ('game','training')";
if ($action==='list') {
    $profile=trim(($user['first_name']??'').' '.($user['last_name']??''));
    $photo=(string)($user['photo_url']??'');
    if (strlen($photo)>1024 || !preg_match('~^https://(?:[a-z0-9-]+\.)*(?:t\.me|telegram\.org|telegram-cdn\.org)/~i',$photo)) $photo='';
    if (!empty($in['launch'])) {
        if ($profile!=='') queryMini("UPDATE bot_users SET first_name=?,last_name=?,username=? WHERE tg_id=?",[$user['first_name']??null,$user['last_name']??null,$user['username']??null,$tg]);
        if ($photo==='') queryMini("DELETE FROM mini_avatars WHERE project_id=? AND client_id=?",[$pid,$cid]);
        else queryMini("INSERT INTO mini_avatars(client_id,project_id,photo) VALUES(?,?,?) ON DUPLICATE KEY UPDATE photo=VALUES(photo)",[$cid,$pid,$photo]);
    }
    $venues=queryMini("SELECT id,name FROM venues WHERE project_id=? AND active=1 ORDER BY sort,id",[$pid])->fetchAll(PDO::FETCH_ASSOC);
    $contacts=cfg()['venue_info'][$pid]??[];
    if ($pid===1 && $actor['slug']==='sunvolley') {
        $contacts[1]??=[
            'address'=>'Красногорск, ул. Международная, 20 · м. Мякинино',
            'description'=>'Крокус Экспо, вход через отель «Аквариум». На лифте на 4 этаж, затем налево. Пять крытых кортов с кварцевым песком, раздевалки и душевые.',
            'phone'=>'+79361921722','telegram'=>'MatchPoint_Mykinino'
        ];
    }
    $info=[];
    foreach ($venues as $v) $info[$v['name']]=$contacts[$v['id']]??null;
    $items=[];
    $today=date('Y-m-d');
    $assigned=[];
    foreach(queryMini("SELECT a.game_id,c.id,c.name FROM game_courts a
        JOIN games g ON g.project_id=a.project_id AND g.id=a.game_id
        JOIN courts c ON c.project_id=a.project_id AND c.id=a.court_id
        WHERE g.project_id=? AND g.kind='game' AND g.d>=? ORDER BY c.sort,c.id",[$pid,$today]) as $row)
        $assigned[$row['game_id']][(int)$row['id']]=$row['name'];
    $coachPhotos=[];
    foreach(queryMini("SELECT name,photo FROM trainers WHERE project_id=? AND active=1 AND photo<>''",[$pid]) as $coach){
        if(preg_match('~^(?:https://|/(?!/))~i',$coach['photo']))$coachPhotos[$coach['name']]=$coach['photo'];
    }
    $hosts=[];
    foreach(queryMini("SELECT o.game_id,c.id,c.name,b.first_name,b.last_name,b.username FROM mini_owners o
        JOIN games g ON g.project_id=o.project_id AND g.id=o.game_id
        JOIN clients c ON c.project_id=o.project_id AND c.tg_id=o.tg_id
        LEFT JOIN bot_users b ON b.tg_id=o.tg_id
        WHERE o.project_id=? AND g.d>=? ORDER BY c.id",[$pid,$today]) as $host)
        $hosts[$host['game_id']]??=$host;
    $games=queryMini($base." AND g.d>=? ORDER BY g.d,g.time_start",[$pid,$today]);
    $rows=queryMini("SELECT r.id,r.game_id,r.seats,r.status,r.paid,c.name,b.first_name,b.last_name,c.id AS cid,a.photo,l.skill FROM game_registrations r
        JOIN games g ON g.id=r.game_id AND g.project_id=r.project_id
        JOIN clients c ON c.id=r.client_id AND c.project_id=g.project_id
        LEFT JOIN bot_users b ON b.tg_id=c.tg_id
        LEFT JOIN mini_player_levels l ON l.tg_id=c.tg_id
        LEFT JOIN mini_avatars a ON a.client_id=c.id AND a.project_id=g.project_id
        WHERE g.project_id=? AND g.d>=? AND r.status IN ('active','reserve') ORDER BY r.created_at,r.id",[$pid,$today]);
    $groups=[];
    foreach ($rows as $r) $groups[$r['game_id']][]=$r;
    foreach ($games as $g) {
        if ($g['d']===$today && strtotime($today.' '.$g['time_end'])<=time()) continue;
        $owner=(int)$g['owner']===$tg;
        $admin=$role===2 || (($role===1 || $playerGames) && $owner);
        $host=$hosts[$g['id']]??null;
        $organizer=$host?['player'=>(int)$host['id'],'name'=>miniPlayerName($host)]:null;
        $members=[]; $joined=false;
        foreach ($groups[$g['id']]??[] as $r) {
            $me=(int)$r['cid']===$cid;
            $joined=$joined||$me;
            if($me && $r['status']==='active' && !$r['paid'] && $g['price']>0 && $g['status']!=='cancelled'
                && preg_match('/^[a-zA-Z0-9_]{4,32}$/D',$host['username']??''))
                $organizer['chat']=$host['username'];
            $members[]=['player'=>(int)$r['cid'],'skill'=>(int)$r['skill'],'photo'=>$me?$photo:$r['photo'],'id'=>($admin||$me)?(int)$r['id']:null,'me'=>$me,
              'name'=>$me?(($profile?:$r['name']).' (Вы)'):miniPlayerName($r),
              'n'=>(int)$r['seats'],'wait'=>$r['status']==='reserve','paid'=>(bool)$r['paid']];
        }
        if ($g['status']==='cancelled' && !$admin && !$joined) continue;
        $invite=$g['status']==='open' && strtotime($g['d'].' '.$g['time_start'])>time()
            && (empty($g['reg_deadline']) || strtotime($g['reg_deadline'])>=time()) ? gameInvite($pid,(int)$g['id']) : null;
        $items[]=['id'=>(int)$g['id'],'invite'=>$invite,'day'=>$g['d'],'start'=>$g['time_start'],'end'=>$g['time_end'],
          'description'=>$g['event_description']??'', 'name'=>$g['title']?:($g['kind']==='game'?'Пляжный волейбол':'Тренировка'),'kind'=>(int)($g['kind']==='training'),'kids'=>$g['kind']==='training' && (bool)$g['is_kids'],
          'place'=>$g['location'],'venue'=>$info[$g['location']]??null,'court'=>isset($assigned[$g['id']])?implode(', ',$assigned[$g['id']]):$g['courts_label'],
          'courtIds'=>array_keys($assigned[$g['id']]??[]),'level'=>$g['level'],'owner'=>$owner,'organizer'=>$organizer,
          'coachPhoto'=>$g['kind']==='training'?($coachPhotos[$g['courts_label']]??null):null,
          'price'=>(int)$g['price'],'cap'=>(int)$g['capacity'],'extra'=>(int)$g['filled_extra'],
          'state'=>$g['status']==='cancelled'?'cancel':$g['status'],'rows'=>$members];
    }
    // The HTML entry point is published last and identifies the active release.
    $entry=dirname(__DIR__).'/mini/index.html';
    $release=null;
    if (is_file($entry) && preg_match('~app[.]js[?]v=([a-f0-9]{16})"~',file_get_contents($entry),$match)) $release=$match[1];
    json_out(['paymentLink'=>$eventLink && str_starts_with($startParam??'','pay_'),'eventLink'=>$eventLink,'courtLink'=>$launchCode,'groups'=>courtList($pid,$cid,$launchCode,false,$today),'release'=>$release,'slug'=>$actor['slug'],'self'=>['skill'=>(int)queryMini('SELECT skill FROM mini_player_levels WHERE tg_id=?',[$tg])->fetchColumn(),'player'=>$cid,'name'=>$profile?:'Мой профиль','photo'=>$photo],'role'=>$role,'projects'=>$projects,'pid'=>$pid,'playerGames'=>$playerGames,'club'=>$actor['name'],'today'=>$today,'games'=>$items,
      'kidsTrainer'=>$role?queryMini("SELECT name FROM trainers WHERE project_id=? AND active=1 AND id=3",[$pid])->fetchColumn():null,
      'trainers'=>$role?queryMini("SELECT name FROM trainers WHERE project_id=? AND active=1 ORDER BY sort,id",[$pid])->fetchAll(PDO::FETCH_COLUMN):[],
      'eventCourts'=>$role?eventCourts($pid):null,'places'=>array_column($venues,'name')]);
}

if (($in['pid']??0)!==$pid) conflict('Выбран другой клуб. Обновите расписание');
if ($action==='availableCourts') {
    if(!$role)forbidden();
    $id=(int)($in['id']??0);
    if($id){
        $event=queryMini($base." AND g.id=?",[$pid,$id])->fetch();
        if(!$event||($role!==2 && (int)$event['owner']!==$tg))forbidden();
    }
    $day=cleanField('day',10);$start=cleanField('start',5);$end=cleanField('end',5);$place=cleanField('place',160);
    if(!preg_match('/^\d{4}-\d{2}-\d{2}$/D',$day)||date('Y-m-d',strtotime($day)?:0)!==$day||
       !preg_match('/^([01]\d|2[0-3]):[0-5]\d$/D',$start)||!preg_match('/^([01]\d|2[0-3]):[0-5]\d$/D',$end)||$start>=$end)
        fail('invalid','Проверьте дату и время');
    json_out(['courts'=>courtGrid($pid,$day,null,compact('id','place','start','end'))]);
}
if ($action==='courts') courtMini($pid,$cid,$in);
if (in_array($action,['create','update'],true)) courtLock($pid);
else $pdo->beginTransaction();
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
$watch=$g && in_array($action,['join','guest','active','reserve','leave','open','update'],true)
    ? noticeWatch($pdo,$pid,$id) : null;
if (in_array($action,['create','update'],true)) {
    $d=cleanField('day',10);
    $start=cleanField('start',5); $end=cleanField('end',5);
    $cap=(int)($in['cap']??0); $price=(int)($in['price']??-1);
    if (strtotime($d.' '.$start)<=time() || date('Y-m-d',strtotime($d)?:0)!==$d || $d<date('Y-m-d') ||
        !preg_match('/^([01]\d|2[0-3]):[0-5]\d$/',$start) ||
        !preg_match('/^([01]\d|2[0-3]):[0-5]\d$/',$end) || $end<=$start ||
        $cap<1 || $cap>200 || $price<0 || $price>999999) fail('invalid','Проверьте дату, время, цену и вместимость');
    $kids=($in['kind']??0)===1 && (bool)($in['kids']??($g['is_kids']??false));
    if($kids && !$role)forbidden();
    $label=cleanField('court',120,false);
    if (($in['kind']??0)===1 && $label!=='' && !($g && $g['kind']==='training' && $label===$g['courts_label'])
        && !queryMini("SELECT 1 FROM trainers WHERE project_id=? AND active=1 AND name=?",[$pid,$label])->fetchColumn())
        fail('trainer','Выберите специалиста из списка клуба');
    $fields=[$d,$start,$end,($in['kind']??0)===1?'training':'game',cleanField('name',160,false) ?: (($in['kind']??0)===1?'Тренировка':'Пляжный волейбол'),
        cleanField('place',160),$label,cleanField('level',160),$price,$cap];
    $selected=[];
    if ($role && $fields[3]==='game' && eventCourts($pid)!==null) {
        $place=$fields[5];
        $free=courtGrid($pid,$d,null,['id'=>$g?(int)$g['id']:0,'place'=>$place,'start'=>$start,'end'=>$end]);
        $ids=$in['courtIds']??null;
        if($ids===null){
            // Accept a single label from an older client only when unambiguous.
            $ids=array_column(array_filter($free,fn($c)=>$c['name']===$label),'id');
            if(count($ids)!==1)courtCheck(false,'Корт занят или недоступен на этой площадке');
        }
        courtCheck(is_array($ids) && count($ids)<=200 && count(array_filter($ids,'is_int'))===count($ids),'Проверьте выбранные корты');
        $selected=array_filter($free,fn($c)=>in_array($c['id'],$ids,true));
        courtCheck(count($selected)===count($ids),'Корт занят или недоступен. Обновите список кортов.');
        $required=(int)ceil($cap/6);
        courtCheck(count($selected)>=$required,"Выберите минимум кортов: ".$required);
        $fields[6]=implode(', ',array_column($selected,'name'));
        if(mb_strlen($fields[6])>120)$fields[6]=count($selected).' кортов';
    }
    if(!$role && cq("SELECT 1 FROM court_rules WHERE project_id=? AND enabled=1",[$pid])->fetchColumn() && !$g)forbidden();
    if(!$selected)courtGuardEvent($pid,$d,$fields[5],$start,$end,$fields[3]==='game'?$label:'',$g?(int)$g['id']:0);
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
    if(array_key_exists('description',$in)){
        queryMini("UPDATE games SET event_description=? WHERE project_id=? AND id=?",[cleanField('description',700,false),$pid,$id]);
    }
    if($role){
        queryMini("UPDATE games SET is_kids=? WHERE project_id=? AND id=?",[(int)$kids,$pid,$id]);
        queryMini("DELETE FROM game_courts WHERE project_id=? AND game_id=?",[$pid,$id]);
        foreach($selected as $c)queryMini("INSERT INTO game_courts(project_id,game_id,court_id) VALUES(?,?,?)",[$pid,$id,$c['id']]);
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
    if($action==='paid'){
        if($role!==2)forbidden();
        if($r['status']!=='active')conflict('Сначала переведите участника в основной состав');
        if(!is_bool($in[$action]??null))fail('invalid','Укажите статус');
        queryMini("UPDATE game_registrations SET paid=? WHERE id=? AND project_id=? AND game_id=?",[(int)$in['paid'],$rid,$pid,$id]);
    } elseif (in_array($action,['active','reserve','leave'],true)) {
        if ($action==='active' && tg_filled_others($pdo,$g,(int)$r['client_id'])+$r['seats']>$g['capacity']) conflict('Недостаточно мест');
        queryMini("UPDATE game_registrations SET status=? WHERE id=?",[$action==='leave'?'cancelled':$action,$rid]);
        if ($action==='leave' && $g['status']==='open') tg_event_promote_reserve($pdo,$g);
    } else forbidden();
}
if($watch && $action==='update'){
    $watch['title']=$fields[4];$watch['d']=$d;$watch['time_start']=$start;
}
noticeChanges($pdo,$watch);
$pdo->commit();
json_out(['ok'=>true,'id'=>$id]);
