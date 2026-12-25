<?php
// Карточка события (тренировки) в чате Telegram + инлайн-кнопки (Я буду / Выйти / +1 / −1)
// и живой нумерованный список участников. Обновляется через editMessageText на нажатия.
// Используется из tg_handler.php (команда /t<id> постит карточку, callback_query применяет действие).
declare(strict_types=1);
require_once __DIR__.'/_owner_notices.php';
require_once __DIR__.'/_group_posts.php';

// Короткое имя: «Денис Т.»
function tg_short_name(string $n): string {
    $p = preg_split('/\s+/', trim($n)) ?: [];
    $s = $p[0] ?? '';
    if (!empty($p[1])) $s .= ' ' . mb_substr($p[1], 0, 1, 'UTF-8') . '.';
    return $s !== '' ? $s : 'Игрок';
}

// Занято мест другими (без учёта регистрации клиента $exceptCid).
function tg_filled_others(PDO $pdo, array $g, int $exceptCid): int {
    $st = $pdo->prepare("SELECT COALESCE(SUM(seats),0) FROM game_registrations WHERE game_id=? AND status='active' AND client_id<>?");
    $st->execute([(int)$g['id'], $exceptCid]);
    return (int)$st->fetchColumn() + (int)$g['filled_extra'];
}

// Карточка: ['text'=>..., 'reply_markup'=>json]. null — если тренировка не найдена.
function tg_event_card(PDO $pdo, int $gid): ?array {
    $st = $pdo->prepare("SELECT * FROM games WHERE id=? AND kind IN ('game','training')");
    $st->execute([$gid]); $g = $st->fetch();
    if (!$g) return null;

    $ps = $pdo->prepare("SELECT cl.name, cl.tg_id, bu.username, r.seats FROM game_registrations r
                         JOIN clients cl ON cl.id=r.client_id
                         LEFT JOIN bot_users bu ON bu.tg_id=cl.tg_id
                         WHERE r.game_id=? AND r.status='active' ORDER BY r.created_at");
    $ps->execute([$gid]); $people = $ps->fetchAll();

    $cap = (int)$g['capacity'];
    $title = trim((string)$g['title']) ?: ($g['kind']==='game'?'Игра':'Тренировка');
    $when  = ru_when($g['d'], $g['time_start'], $g['time_end']);
    $loc   = trim((string)$g['location']);
    $tr    = trim((string)$g['courts_label']);
    $price = (int)$g['price'];

    $head  = "🏐 <b>" . tg_esc($title) . "</b>\n🗓 " . tg_esc($when);
    if ($loc) $head .= "\n📍 " . tg_esc($loc);
    if ($tr)  $head .= "\n👤 " . tg_esc($tr);
    if ($price > 0) $head .= "\n💰 " . number_format($price, 0, '', ' ') . " ₽";

    // нумерованный список по слотам (seats), затем «занятые без имени» (filled_extra), затем пустые до cap
    $lines = ''; $n = 0;
    foreach ($people as $p) {
        $seats = max(1, (int)$p['seats']);
        $link = tg_profile_link((string)$p['name'], $p['username'] ?? null, (int)($p['tg_id'] ?? 0));
        for ($i = 0; $i < $seats; $i++) { $n++; $lines .= $n . '. ' . $link . ($i ? ' +1' : '') . "\n"; }
    }
    for ($i = 0; $i < (int)$g['filled_extra']; $i++) { $n++; $lines .= $n . ". —\n"; }
    $filled = $n; // реально занято (до добивки пустыми слотами)
    for (; $n < $cap; ) { $n++; $lines .= $n . ".\n"; }

    $text = $head . "\n\n👥 <b>Записано " . $filled . "/" . $cap . "</b>\n" . $lines;

    $kb = ['inline_keyboard' => [
        [['text' => '🤝 Я буду', 'callback_data' => "ev:join:$gid"],
         ['text' => '🏃 Выйти',  'callback_data' => "ev:leave:$gid"]],
        [['text' => '👥 +1',     'callback_data' => "ev:plus:$gid"],
         ['text' => '🚫 −1',     'callback_data' => "ev:minus:$gid"]],
    ]];
    return ['text' => $text, 'reply_markup' => json_encode($kb, JSON_UNESCAPED_UNICODE)];
}

function tg_esc(string $s): string {
    return str_replace(['&', '<', '>'], ['&amp;', '&lt;', '&gt;'], $s);
}

// Имя как HTML-ссылка на профиль Telegram: по username → t.me/username, иначе tg://user?id=.
// Без tg_id/username — просто экранированное имя (напр. добавленный вручную в ЛК).
function tg_profile_link(string $name, ?string $username, int $tgId): string {
    $safe = tg_esc(tg_short_name($name));
    if ($username !== null && $username !== '') return '<a href="https://t.me/' . tg_esc($username) . '">' . $safe . '</a>';
    if ($tgId > 0) return '<a href="tg://user?id=' . $tgId . '">' . $safe . '</a>';
    return $safe;
}

// Отправить карточку события в чат.
function tg_event_post(PDO $pdo, $chatId, int $gid, int $tgId): void {
    $check=$pdo->prepare("SELECT 1 FROM games g JOIN bot_users b ON b.active_project_id=g.project_id WHERE g.id=? AND b.tg_id=?");
    $check->execute([$gid,$tgId]);
    $card = $check->fetchColumn() ? tg_event_card($pdo, $gid) : null;
    if (!$card) { tg_api('sendMessage', ['chat_id' => (string)$chatId, 'text' => 'Событие не найдено или снята.']); return; }
    tg_api('sendMessage', ['chat_id' => (string)$chatId, 'text' => $card['text'],
        'parse_mode' => 'HTML', 'disable_web_page_preview' => 'true', 'reply_markup' => $card['reply_markup']]);
}

// Применить действие (join/leave/plus/minus) по callback. Возвращает текст тоста.
function tg_event_apply(PDO $pdo, int $gid, int $tgId, string $action, array $from, bool $group=false): string {
    $st = $pdo->prepare("SELECT * FROM games WHERE id=? AND kind IN ('game','training') FOR UPDATE");
    $st->execute([$gid]); $g = $st->fetch();
    if (!$g) return 'Событие не найдено';
    if (($g['status'] ?? '') !== 'open') return 'Запись закрыта';

    $tz=new DateTimeZone('Europe/Moscow');
    if ($action!=='leave' && ((new DateTimeImmutable($g['d'].' '.$g['time_start'],$tz))->getTimestamp()<=time()
        || ($g['reg_deadline'] && (new DateTimeImmutable($g['reg_deadline'],$tz))->getTimestamp()<time()))) return 'Запись завершена';
    $projId = (int)$g['project_id'];
    $active=$pdo->prepare("SELECT active_project_id FROM bot_users WHERE tg_id=?");
    $active->execute([$tgId]);
    if ((int)$active->fetchColumn()!==$projId) return 'Сначала откройте игру в приложении';
    $cid = ensure_client($pdo, $projId, $tgId, $from['first_name'] ?? null, $from['last_name'] ?? null);

    // текущая регистрация клиента
    $rs = $pdo->prepare("SELECT id, seats, status, paid FROM game_registrations WHERE game_id=? AND client_id=? AND status IN ('active','reserve') ORDER BY id DESC LIMIT 1");
    $rs->execute([$gid, $cid]); $reg = $rs->fetch();
    $cap = (int)$g['capacity'];

    if ($group && in_array($action,['plus','minus'],true)) {
        if (!$reg) return 'Сначала запишитесь сами';
        if ($reg['paid']) return 'Для изменения оплаченной записи обратитесь в клуб';
        $current=(int)$reg['seats'];
        if ($action==='minus' && $current<=1) return 'Гостей нет. Для отмены записи нажмите «Выйти»';
        if ($action==='plus') {
            if ($current>=min(5,$cap)) return 'Достигнут лимит мест на одну запись';
            if ($reg['status']==='active' && $current+tg_filled_others($pdo,$g,$cid)>=$cap)
                return 'Для гостя нет места. Ваша запись сохранена';
        }
        $next=$current+($action==='plus'?1:-1);
        $pdo->prepare("UPDATE game_registrations SET seats=? WHERE id=?")->execute([$next,$reg['id']]);
        if ($action==='minus') tg_event_promote_reserve($pdo,$g);
        return 'Мест в вашей записи: '.$next;
    }
    if ($action === 'leave') {
        if (!$reg) return 'Вы и не были записаны';
        $pdo->prepare("UPDATE game_registrations SET status='cancelled' WHERE id=?")->execute([$reg['id']]);
        tg_event_promote_reserve($pdo, $g);
        return 'Вы вышли из записи';
    }

    if ($action === 'minus') {
        if (!$reg) return 'Вы не записаны';
        $seats = (int)$reg['seats'] - 1;
        if ($seats <= 0) {
            $pdo->prepare("UPDATE game_registrations SET status='cancelled' WHERE id=?")->execute([$reg['id']]);
            tg_event_promote_reserve($pdo, $g);
            return 'Вы вышли из записи';
        }
        $status = $seats <= ($cap - tg_filled_others($pdo, $g, $cid)) ? 'active' : 'reserve';
        $pdo->prepare("UPDATE game_registrations SET seats=?, status=? WHERE id=?")->execute([$seats, $status, $reg['id']]);
        return 'Убрал −1';
    }

    // join / plus
    $curSeats = $reg ? (int)$reg['seats'] : 0;
    if ($action === 'join' && $reg) return 'Вы уже записаны';
    $seats = min(6, $curSeats + 1);
    $status = $seats <= ($cap - tg_filled_others($pdo, $g, $cid)) ? 'active' : 'reserve';
    if ($reg) {
        $pdo->prepare("UPDATE game_registrations SET seats=?, status=? WHERE id=?")->execute([$seats, $status, $reg['id']]);
        return $action === 'plus' ? ($status === 'active' ? 'Добавил +1' : 'Добавил +1 (в резерв)') : 'Обновлено';
    }
    $pdo->prepare("INSERT INTO game_registrations (project_id, game_id, client_id, seats, status) VALUES (?,?,?,?,?)")
        ->execute([$projId, $gid, $cid, $seats, $status]);
    return $status === 'active' ? 'Вы записаны ✅' : 'Мест нет — вы в резерве';
}

// Обработать нажатие инлайн-кнопки: применить действие, показать тост, обновить карточку.
function tg_handle_callback(PDO $pdo, array $cq): void {
    $cbId = (string)($cq['id'] ?? '');
    $data = (string)($cq['data'] ?? '');
    $from = $cq['from'] ?? [];
    $tgId = (int)($from['id'] ?? 0);
    $groupPost=null;
    if(preg_match('~^gp:(join|leave|plus|minus):(\d+)$~D',$data,$parts)){
        $groupPost=groupQuery($pdo,"SELECT p.* FROM mini_group_posts p
            WHERE p.chat_id=? AND p.message_id=? AND p.game_id=?",[$cq['message']['chat']['id']??0,$cq['message']['message_id']??0,$parts[2]])->fetch();
        if(!$groupPost){
            tg_api('answerCallbackQuery',['callback_query_id'=>$cbId,'text'=>'Публикация недоступна']);
            return;
        }
        $data='ev:'.$parts[1].':'.$parts[2];
    }
    if (!$tgId || !preg_match('~^ev:(join|leave|plus|minus):(\d+)$~', $data, $m)) {
        tg_api('answerCallbackQuery', ['callback_query_id' => $cbId]);
        return;
    }
    $pdo->beginTransaction();
    $project=$pdo->prepare('SELECT project_id FROM games WHERE id=? FOR UPDATE');
    $project->execute([(int)$m[2]]);
    $pid=(int)$project->fetchColumn();
    $watch=noticeWatch($pdo,$pid,(int)$m[2]);
    $toast = tg_event_apply($pdo, (int)$m[2], $tgId, $m[1], $from, (bool)$groupPost);
    noticeChanges($pdo,$watch);
    $pdo->commit();
    tg_api('answerCallbackQuery', ['callback_query_id' => $cbId, 'text' => $toast]);
    if($groupPost){
        groupPublish($pdo,(int)$groupPost['project_id'],(int)$groupPost['chat_id'],(int)$m[2],'tg_api',true,(int)$groupPost['linked_by'],(int)$groupPost['thread_id']);
        return;
    }
    // обновить ту же карточку
    $msg = $cq['message'] ?? null;
    if ($msg) {
        $card = tg_event_card($pdo, (int)$m[2]);
        if ($card) tg_api('editMessageText', [
            'chat_id'    => (string)$msg['chat']['id'],
            'message_id' => (int)$msg['message_id'],
            'text'       => $card['text'],
            'parse_mode' => 'HTML',
            'disable_web_page_preview' => 'true',
            'reply_markup' => $card['reply_markup'],
        ]);
    }
}

// Продвинуть резерв в основу, если освободилось место.
function tg_event_promote_reserve(PDO $pdo, array $g): void {
    $gid = (int)$g['id'];
    $free = (int)$g['capacity'] - tg_filled_others($pdo, $g, 0);
    if ($free <= 0) return;
    $rs = $pdo->prepare("SELECT id, seats FROM game_registrations WHERE game_id=? AND status='reserve' ORDER BY created_at,id");
    $rs->execute([$gid]);
    foreach ($rs as $res) {
        if ((int)$res['seats'] <= $free) {
            $pdo->prepare("UPDATE game_registrations SET status='active' WHERE id=?")->execute([$res['id']]);
            $free -= (int)$res['seats'];
        }
        if ($free <= 0) break;
    }
}
