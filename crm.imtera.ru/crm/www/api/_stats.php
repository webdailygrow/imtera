<?php
declare(strict_types=1);

function projectStats(PDO $pdo,int $project,int $days): array {
    if (!in_array($days,[7,30,90],true)) fail('period','Выберите период',400);
    $end=new DateTimeImmutable('today',new DateTimeZone('Europe/Moscow'));
    $start=$end->modify('-'.($days-1).' days');
    $q=$pdo->prepare("SELECT g.id,g.kind,g.status AS state,g.capacity,g.filled_extra,g.price,
        r.client_id,r.status,r.seats,r.paid
        FROM games g LEFT JOIN game_registrations r ON r.game_id=g.id AND r.project_id=g.project_id
        AND r.status IN ('active','reserve')
        WHERE g.project_id=? AND g.d BETWEEN ? AND ? AND g.kind IN ('game','training')
        ORDER BY g.id");
    $q->execute([$project,$start->format('Y-m-d'),$end->format('Y-m-d')]);
    $last=null;
    $players=[];
    $s=array_fill_keys(['game','training','cancelled','capacity','extra','entries','seats','reserve','paid','due'],0);
    while ($r=$q->fetch()) {
        $cancelled=$r['state']==='cancelled';
        if ($last!==$r['id']) {
            $last=$r['id'];
            if ($cancelled) $s['cancelled']++;
            else {
                $s[$r['kind']]++;
                $s['capacity']+=(int)$r['capacity'];
                $s['extra']+=(int)$r['filled_extra'];
            }
        }
        if ($cancelled || !$r['status']) continue;
        $n=(int)$r['seats'];
        if ($r['status']==='reserve') { $s['reserve']+=$n; continue; }
        $s['entries']++;
        $players[$r['client_id']]=true;
        $s['seats']+=$n;
        $s[$r['paid']?'paid':'due']+=$n*(int)$r['price'];
    }
    $s['unique']=count($players);
    $used=$s['seats']+$s['extra'];
    $fill=$s['capacity']?round(100*$used/$s['capacity']).'%':'—';
    $html='<p>'.$start->format('d.m.Y').' — '.$end->format('d.m.Y').' · МСК</p>';
    foreach (['События'=>['Игры'=>$s['game'],'Тренировки'=>$s['training'],'Отменённые события'=>$s['cancelled']],
        'Записи'=>['Активные записи'=>$s['entries'],'Уникальные участники'=>$s['unique'],'Места в резерве'=>$s['reserve'],
        'Занято мест'=>$used.' из '.$s['capacity'],'Заполняемость'=>$fill],
        'Оплаты'=>['Отмечено оплаченным'=>number_format($s['paid'],0,',',' ').' ₽','Без отметки об оплате'=>number_format($s['due'],0,',',' ').' ₽']] as $group=>$rows) {
        $html.='<h3 style="margin:18px 0 6px">'.$group.'</h3>';
        foreach ($rows as $label=>$value) $html.='<div style="display:flex;justify-content:space-between;gap:12px;padding:8px 0;border-bottom:1px solid #8883"><span>'.$label.'</span><strong style="white-space:nowrap">'.$value.'</strong></div>';
    }
    $html.='<p style="font-size:13px;line-height:1.45">По датам игр и тренировок, включая сегодня. Отменённые события учтены отдельно. Участники считаются по профилям. Дополнительные места без записи входят только в заполняемость. Суммы рассчитаны по текущей цене мест активных записей и отметкам администраторов.</p>';
    return ['stats'=>$s,'html'=>$html];
}
