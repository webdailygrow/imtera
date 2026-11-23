<?php
// API личного кабинета менеджера. ?r=login|logout|me|slots|bookings  (same-origin, сессия)
declare(strict_types=1);
require dirname(__DIR__) . '/_lib.php';
admin_start();

$r = $_GET['r'] ?? '';
$pdo = db();
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($r === 'login') {
    if ($method !== 'POST') fail('method', 'POST only', 405);
    $in = body_json();
    $login = trim((string)($in['login'] ?? ''));
    $pass  = (string)($in['password'] ?? '');
    $st = $pdo->prepare("SELECT * FROM users WHERE login=?");
    $st->execute([$login]);
    $u = $st->fetch();
    if (!$u || !password_verify($pass, $u['pass_hash'])) fail('bad_login', 'Неверный логин или пароль', 401);
    $_SESSION['uid'] = (int)$u['id'];
    $_SESSION['uname'] = $u['name'];
    $_SESSION['urole'] = $u['role'];
    $_SESSION['uproj'] = (int)($u['project_id'] ?? 1);
    json_out(['user' => ['id' => (int)$u['id'], 'name' => $u['name'], 'role' => $u['role']]]);
}

if ($r === 'logout') { admin_start(); $_SESSION = []; session_destroy(); json_out(['ok' => true]); }

if ($r === 'me') {
    $u = admin_user();
    json_out(['user' => $u]);
}

// дальше — только авторизованным
$me = admin_require();

if ($r === 'slots') {
    if ($method === 'GET') {
        $date = $_GET['date'] ?? (new DateTime())->format('Y-m-d');
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) fail('bad_date', 'Неверная дата');
        $courts = $pdo->query("SELECT id, name FROM courts WHERE active=1 ORDER BY sort, id")->fetchAll();
        $st = $pdo->prepare("SELECT court_id, hour, price, status FROM slots WHERE d=?");
        $st->execute([$date]);
        $map = [];
        foreach ($st as $s) $map[$s['court_id'] . '_' . $s['hour']] = ['price' => (int)$s['price'], 'status' => $s['status']];
        $bk = $pdo->prepare("SELECT court_id, hour FROM bookings WHERE d=? AND status IN ('new','confirmed')");
        $bk->execute([$date]);
        $booked = [];
        foreach ($bk as $b) $booked[$b['court_id'] . '_' . $b['hour']] = true;
        json_out([
            'date'   => $date,
            'courts' => array_map(fn($c) => ['id' => (int)$c['id'], 'name' => $c['name']], $courts),
            'hours'  => range(16, 23),
            'slots'  => $map,
            'booked' => array_keys($booked),
        ]);
    }
    if ($method === 'POST') {
        $in = body_json();
        $date = $in['date'] ?? '';
        $courtId = (int)($in['court_id'] ?? 0);
        $hour = (int)($in['hour'] ?? -1);
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || !$courtId || $hour < 0) fail('bad', 'Неверные данные');
        $status = ($in['status'] ?? 'free') === 'closed' ? 'closed' : 'free';
        $price = max(0, (int)($in['price'] ?? 0));
        $pdo->prepare("INSERT INTO slots (court_id, d, hour, price, status) VALUES (?,?,?,?,?)
                       ON DUPLICATE KEY UPDATE price=VALUES(price), status=VALUES(status)")
            ->execute([$courtId, $date, $hour, $price, $status]);
        json_out(['ok' => true]);
    }
    fail('method', 'GET/POST', 405);
}

if ($r === 'bookings') {
    if ($method === 'GET') {
        $status = $_GET['status'] ?? '';
        $from   = $_GET['from'] ?? '';
        $to     = $_GET['to'] ?? '';
        $sql = "SELECT b.id, b.court_id, c.name AS court, b.d, b.hour, b.status, b.created_at, b.comment,
                       cl.id AS client_id, cl.name AS client_name, cl.phone AS client_phone,
                       (SELECT s.price FROM slots s WHERE s.court_id=b.court_id AND s.d=b.d AND s.hour=b.hour) AS price
                FROM bookings b
                JOIN courts c ON c.id=b.court_id
                JOIN clients cl ON cl.id=b.client_id";
        $args = [];
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $from) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)) {
            $sql .= " WHERE b.d BETWEEN ? AND ? AND b.status IN('new','confirmed')";
            $args[] = $from; $args[] = $to;
            $sql .= " ORDER BY b.d, b.hour";
        } else {
            if (in_array($status, ['new', 'confirmed', 'cancelled'], true)) { $sql .= " WHERE b.status=?"; $args[] = $status; }
            $sql .= " ORDER BY b.created_at DESC LIMIT 300";
        }
        $st = $pdo->prepare($sql); $st->execute($args);
        $rows = $st->fetchAll();
        foreach ($rows as &$row) { $row['price'] = $row['price'] !== null ? (int)$row['price'] : 0; }
        unset($row);
        json_out(['items' => $rows]);
    }
    if ($method === 'POST') {
        $in = body_json();
        $action = $in['action'] ?? '';

        // Менеджер создаёт бронь вручную (запись с ресепшена/телефона)
        if ($action === 'create') {
            $date = $in['date'] ?? '';
            $courtId = (int)($in['court_id'] ?? 0);
            $hour = (int)($in['hour'] ?? -1);
            $name = trim((string)($in['name'] ?? ''));
            $phone = norm_phone((string)($in['phone'] ?? ''));
            $status = in_array(($in['status'] ?? ''), ['new','confirmed'], true) ? $in['status'] : 'confirmed';
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || !$courtId || $hour < 0) fail('bad', 'Неверные данные брони');
            if ($name === '' || $phone === '') fail('no_identity', 'Нужны имя и телефон клиента');
            $bk = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE court_id=? AND d=? AND hour=? AND status IN('new','confirmed')");
            $bk->execute([$courtId, $date, $hour]);
            if ((int)$bk->fetchColumn() > 0) fail('slot_taken', 'Этот слот уже занят', 409);
            // клиент: дедуп по телефону
            $st = $pdo->prepare("SELECT id FROM clients WHERE phone=?"); $st->execute([$phone]); $cid = $st->fetchColumn();
            if (!$cid) {
                $pdo->prepare("INSERT INTO clients (name, phone) VALUES (?,?)")->execute([$name, $phone]);
                $cid = (int)$pdo->lastInsertId();
            } else {
                $cid = (int)$cid;
                $pdo->prepare("UPDATE clients SET name=COALESCE(NULLIF(?,''),name) WHERE id=?")->execute([$name, $cid]);
            }
            // слот должен существовать и быть открыт — создадим/откроем при ручной записи
            $pr = $pdo->prepare("SELECT price FROM slots WHERE court_id=? AND d=? AND hour=?");
            $pr->execute([$courtId, $date, $hour]); $price = $pr->fetchColumn();
            if ($price === false) {
                $def = ($hour >= 18 && $hour <= 21) ? 5000 : ($hour >= 22 ? 4000 : 3300);
                $pdo->prepare("INSERT INTO slots (court_id, d, hour, price, status) VALUES (?,?,?,?, 'free')")
                    ->execute([$courtId, $date, $hour, $def]);
            }
            $confAt = $status === 'confirmed' ? date('Y-m-d H:i:s') : null;
            $pdo->prepare("INSERT INTO bookings (court_id, d, hour, client_id, status, confirmed_at) VALUES (?,?,?,?,?,?)")
                ->execute([$courtId, $date, $hour, $cid, $status, $confAt]);
            json_out(['ok' => true, 'id' => (int)$pdo->lastInsertId()], 201);
        }

        $id = (int)($in['id'] ?? 0);
        if (!$id) fail('bad', 'Нет id');
        if ($action === 'confirm') {
            $pdo->prepare("UPDATE bookings SET status='confirmed', confirmed_at=NOW() WHERE id=?")->execute([$id]);
        } elseif ($action === 'cancel') {
            $pdo->prepare("UPDATE bookings SET status='cancelled' WHERE id=?")->execute([$id]);
        } elseif ($action === 'delete') {
            $pdo->prepare("DELETE FROM bookings WHERE id=?")->execute([$id]);
        } else {
            fail('bad_action', 'create|confirm|cancel|delete');
        }
        json_out(['ok' => true]);
    }
    fail('method', 'GET/POST', 405);
}

if ($r === 'clients') {
    // Клиенты аренды площадки: имя, телефон, число броней, ближайшая бронь, статус
    $q = trim((string)($_GET['q'] ?? ''));
    $args = [(int)($me['project_id'] ?? 1)];
    $where = "WHERE cl.project_id=?";
    if ($q !== '') { $where .= " AND (cl.name LIKE ? OR cl.phone LIKE ?)"; $args[] = "%$q%"; $args[] = "%$q%"; }
    $sql = "SELECT cl.id, cl.name, cl.phone, cl.tg_id, cl.created_at,
                   (SELECT COUNT(*) FROM bookings b WHERE b.client_id=cl.id) AS total,
                   (SELECT COUNT(*) FROM bookings b WHERE b.client_id=cl.id AND b.status IN('new','confirmed')) AS active,
                   (SELECT COUNT(*) FROM messages m WHERE m.client_id=cl.id AND m.direction='in' AND m.read_at IS NULL) AS unread
            FROM clients cl $where
            ORDER BY cl.created_at DESC LIMIT 500";
    $st = $pdo->prepare($sql); $st->execute($args);
    $rows = $st->fetchAll();
    $nextSt = $pdo->prepare("SELECT c.name AS court, b.d, b.hour, b.status
                             FROM bookings b JOIN courts c ON c.id=b.court_id
                             WHERE b.client_id=? AND b.status IN('new','confirmed') AND b.d>=CURDATE()
                             ORDER BY b.d, b.hour LIMIT 1");
    foreach ($rows as &$row) {
        $nextSt->execute([$row['id']]);
        $n = $nextSt->fetch();
        $row['id']    = (int)$row['id'];
        $row['total'] = (int)$row['total'];
        $row['active']= (int)$row['active'];
        $row['unread']= (int)$row['unread'];
        $row['tg']    = $row['tg_id'] ? 1 : 0;
        $row['next']  = $n ? ['court' => $n['court'], 'd' => $n['d'], 'hour' => (int)$n['hour']] : null;
    }
    unset($row);
    json_out(['items' => $rows]);
}

if ($r === 'courts') {
    // Услуги/ресурсы аренды площадки: корты, их цена и активность
    if ($method === 'GET') {
        $courts = $pdo->query("SELECT id, name, sort, active FROM courts ORDER BY sort, id")->fetchAll();
        $prSt = $pdo->prepare("SELECT price FROM slots WHERE court_id=? AND d>=CURDATE() AND status='free' ORDER BY d, hour LIMIT 1");
        $bkSt = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE court_id=? AND status IN('new','confirmed') AND d>=CURDATE()");
        $out = [];
        foreach ($courts as $c) {
            $prSt->execute([$c['id']]); $price = $prSt->fetchColumn();
            $bkSt->execute([$c['id']]);
            $out[] = [
                'id'       => (int)$c['id'],
                'name'     => $c['name'],
                'active'   => (int)$c['active'],
                'price'    => $price !== false ? (int)$price : 0,
                'bookings' => (int)$bkSt->fetchColumn(),
            ];
        }
        json_out(['items' => $out]);
    }
    if ($method === 'POST') {
        $in = body_json();
        $action = $in['action'] ?? '';
        if ($action === 'add') {
            $name = trim((string)($in['name'] ?? ''));
            if ($name === '') fail('bad', 'Нужно название');
            $mx = (int)$pdo->query("SELECT COALESCE(MAX(sort),0) FROM courts")->fetchColumn();
            $pdo->prepare("INSERT INTO courts (name, sort, active) VALUES (?,?,1)")->execute([$name, $mx + 1]);
            json_out(['ok' => true, 'id' => (int)$pdo->lastInsertId()]);
        }
        $id = (int)($in['id'] ?? 0);
        if (!$id) fail('bad', 'Нет id');
        if ($action === 'rename') {
            $name = trim((string)($in['name'] ?? ''));
            if ($name === '') fail('bad', 'Нужно название');
            $pdo->prepare("UPDATE courts SET name=? WHERE id=?")->execute([$name, $id]);
            json_out(['ok' => true]);
        }
        if ($action === 'toggle') {
            $pdo->prepare("UPDATE courts SET active=1-active WHERE id=?")->execute([$id]);
            json_out(['ok' => true]);
        }
        if ($action === 'setprice') {
            $price = max(0, (int)($in['price'] ?? 0));
            $upd = $pdo->prepare("UPDATE slots SET price=? WHERE court_id=? AND d>=CURDATE()");
            $upd->execute([$price, $id]);
            json_out(['ok' => true, 'updated' => $upd->rowCount()]);
        }
        fail('bad_action', 'add|rename|toggle|setprice');
    }
    fail('method', 'GET/POST', 405);
}

// ---- Игры (сборные сессии) в ЛК ----
function adm_game_row(array $g): array {
    return [
        'id' => (int)$g['id'], 'd' => $g['d'],
        'time_start' => $g['time_start'], 'time_end' => $g['time_end'],
        'time' => $g['time_start'] . '–' . $g['time_end'],
        'kind' => $g['kind'], 'title' => $g['title'], 'location' => $g['location'],
        'trainer' => $g['courts_label'] ?? '',
        'price' => (int)$g['price'], 'capacity' => (int)$g['capacity'],
        'filled_extra' => (int)$g['filled_extra'], 'status' => $g['status'],
        'reg_deadline' => $g['reg_deadline'],
        'filled' => (int)$g['filled'], 'reserve' => (int)$g['reserve'], 'paid_seats' => (int)$g['paid_seats'],
    ];
}
function adm_games_select(): string {
    return "SELECT g.*,
        g.filled_extra + COALESCE((SELECT SUM(r.seats) FROM game_registrations r WHERE r.game_id=g.id AND r.status='active'),0) AS filled,
        COALESCE((SELECT SUM(r.seats) FROM game_registrations r WHERE r.game_id=g.id AND r.status='reserve'),0) AS reserve,
        COALESCE((SELECT SUM(r.seats) FROM game_registrations r WHERE r.game_id=g.id AND r.status='active' AND r.paid=1),0) AS paid_seats
        FROM games g";
}

if ($r === 'games') {
    if ($method === 'GET') {
        $from = $_GET['from'] ?? date('Y-m-d');
        $to   = $_GET['to'] ?? date('Y-m-d', strtotime('+60 day'));
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)) $from = date('Y-m-d');
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)) $to = date('Y-m-d', strtotime('+60 day'));
        $st = $pdo->prepare(adm_games_select() . " WHERE g.d BETWEEN ? AND ? ORDER BY g.d, g.time_start");
        $st->execute([$from, $to]);
        json_out(['items' => array_map('adm_game_row', $st->fetchAll())]);
    }
    if ($method === 'POST') {
        $in = body_json();
        $action = $in['action'] ?? '';
        if ($action === 'create' || $action === 'update') {
            $d = (string)($in['d'] ?? '');
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $d)) fail('bad', 'Неверная дата');
            $ts = preg_match('/^\d{1,2}:\d{2}$/', (string)($in['time_start'] ?? '')) ? $in['time_start'] : '';
            $te = preg_match('/^\d{1,2}:\d{2}$/', (string)($in['time_end'] ?? '')) ? $in['time_end'] : '';
            if ($ts === '' || $te === '') fail('bad', 'Нужно время начала и конца');
            $kind = ($in['kind'] ?? 'game') === 'training' ? 'training' : 'game';
            $title = trim((string)($in['title'] ?? ''));
            $location = trim((string)($in['location'] ?? ''));
            $trainer = $kind === 'training' ? trim((string)($in['trainer'] ?? '')) : '';
            $price = max(0, (int)($in['price'] ?? 0));
            $capacity = max(1, (int)($in['capacity'] ?? 6));
            $status = in_array(($in['status'] ?? 'open'), ['open','closed','cancelled'], true) ? $in['status'] : 'open';
            $deadline = (string)($in['reg_deadline'] ?? '');
            $deadline = preg_match('/^\d{4}-\d{2}-\d{2}[ T]\d{2}:\d{2}/', $deadline) ? str_replace('T', ' ', $deadline) : null;
            if ($action === 'create') {
                $pdo->prepare("INSERT INTO games (d,time_start,time_end,kind,title,location,courts_label,price,capacity,status,reg_deadline)
                               VALUES (?,?,?,?,?,?,?,?,?,?,?)")
                    ->execute([$d,$ts,$te,$kind,$title,$location,$trainer,$price,$capacity,$status,$deadline]);
                json_out(['ok' => true, 'id' => (int)$pdo->lastInsertId()], 201);
            }
            $id = (int)($in['id'] ?? 0);
            if (!$id) fail('bad', 'Нет id');
            $pdo->prepare("UPDATE games SET d=?,time_start=?,time_end=?,kind=?,title=?,location=?,courts_label=?,price=?,capacity=?,status=?,reg_deadline=? WHERE id=?")
                ->execute([$d,$ts,$te,$kind,$title,$location,$trainer,$price,$capacity,$status,$deadline,$id]);
            json_out(['ok' => true]);
        }
        $id = (int)($in['id'] ?? 0);
        if (!$id) fail('bad', 'Нет id');
        if ($action === 'cancel') { $pdo->prepare("UPDATE games SET status='cancelled' WHERE id=?")->execute([$id]); json_out(['ok' => true]); }
        if ($action === 'delete') {
            $pdo->prepare("DELETE FROM game_registrations WHERE game_id=?")->execute([$id]);
            $pdo->prepare("DELETE FROM games WHERE id=?")->execute([$id]);
            json_out(['ok' => true]);
        }
        fail('bad_action', 'create|update|cancel|delete');
    }
    fail('method', 'GET/POST', 405);
}

if ($r === 'game') {
    $id = (int)($_GET['id'] ?? 0);
    $st = $pdo->prepare(adm_games_select() . " WHERE g.id=?");
    $st->execute([$id]); $g = $st->fetch();
    if (!$g) fail('not_found', 'Игра не найдена', 404);
    $rs = $pdo->prepare("SELECT r.id, r.seats, r.paid, r.status, r.partner_name, r.created_at,
                                cl.id AS client_id, cl.name, cl.phone, cl.tg_id, cl.messenger
                         FROM game_registrations r JOIN clients cl ON cl.id=r.client_id
                         WHERE r.game_id=? AND r.status IN('active','reserve')
                         ORDER BY r.created_at");
    $rs->execute([$id]);
    $main = []; $reserve = [];
    foreach ($rs as $row) {
        $item = ['id' => (int)$row['id'], 'client_id' => (int)$row['client_id'], 'name' => $row['name'], 'phone' => $row['phone'],
                 'seats' => (int)$row['seats'], 'paid' => (int)$row['paid'],
                 'tg' => $row['tg_id'] ? 1 : 0, 'messenger' => $row['messenger']];
        if ($row['status'] === 'active') $main[] = $item; else $reserve[] = $item;
    }
    json_out(['game' => adm_game_row($g), 'main' => $main, 'reserve' => $reserve]);
}

if ($r === 'reg') {
    if ($method !== 'POST') fail('method', 'POST only', 405);
    $in = body_json();
    $action = $in['action'] ?? '';
    // ручное добавление участника менеджером
    if ($action === 'add') {
        $gid = (int)($in['game_id'] ?? 0);
        $name = trim((string)($in['name'] ?? ''));
        $phone = norm_phone((string)($in['phone'] ?? ''));
        $seats = (int)($in['seats'] ?? 1); if ($seats < 1) $seats = 1; if ($seats > 5) $seats = 5;
        $status = ($in['status'] ?? 'active') === 'reserve' ? 'reserve' : 'active';
        if (!$gid) fail('bad', 'Нет игры');
        if ($name === '') fail('bad', 'Нужно имя участника');
        $g = $pdo->prepare("SELECT id FROM games WHERE id=?"); $g->execute([$gid]);
        if (!$g->fetch()) fail('not_found', 'Игра не найдена', 404);
        // дедуп клиента по телефону
        $cid = null;
        if ($phone !== '') { $s = $pdo->prepare("SELECT id FROM clients WHERE phone=?"); $s->execute([$phone]); $cid = $s->fetchColumn(); }
        if (!$cid) { $pdo->prepare("INSERT INTO clients (name, phone) VALUES (?,?)")->execute([$name, $phone]); $cid = (int)$pdo->lastInsertId(); }
        else { $cid = (int)$cid; $pdo->prepare("UPDATE clients SET name=COALESCE(NULLIF(?,''),name) WHERE id=?")->execute([$name, $cid]); }
        $ex = $pdo->prepare("SELECT id FROM game_registrations WHERE game_id=? AND client_id=? AND status IN('active','reserve')");
        $ex->execute([$gid, $cid]);
        if ($ex->fetch()) fail('already', 'Этот клиент уже в составе', 409);
        $pdo->prepare("INSERT INTO game_registrations (game_id, client_id, seats, status) VALUES (?,?,?,?)")
            ->execute([$gid, $cid, $seats, $status]);
        json_out(['ok' => true, 'id' => (int)$pdo->lastInsertId()], 201);
    }
    $id = (int)($in['id'] ?? 0);
    if (!$id) fail('bad', 'Нет id записи');
    if ($action === 'paid') {
        $paid = !empty($in['paid']) ? 1 : 0;
        $pdo->prepare("UPDATE game_registrations SET paid=? WHERE id=?")->execute([$paid, $id]);
        json_out(['ok' => true, 'paid' => $paid]);
    }
    if ($action === 'to_reserve') { $pdo->prepare("UPDATE game_registrations SET status='reserve' WHERE id=?")->execute([$id]); json_out(['ok' => true]); }
    if ($action === 'to_active')  { $pdo->prepare("UPDATE game_registrations SET status='active' WHERE id=?")->execute([$id]); json_out(['ok' => true]); }
    if ($action === 'cancel')     { $pdo->prepare("UPDATE game_registrations SET status='cancelled' WHERE id=?")->execute([$id]); json_out(['ok' => true]); }
    fail('bad_action', 'add|paid|to_reserve|to_active|cancel');
}

// ---- Чат с клиентом через бота (уведомления/переписка) ----
if ($r === 'messages') {
    $proj = (int)($me['project_id'] ?? 1);
    // клиент в рамках проекта менеджера
    $cid = (int)($method === 'GET' ? ($_GET['client_id'] ?? 0) : (body_json()['client_id'] ?? 0));
    $cs = $pdo->prepare("SELECT id, name, phone, tg_id FROM clients WHERE id=? AND project_id=?");
    $cs->execute([$cid, $proj]); $cl = $cs->fetch();
    if (!$cl) fail('not_found', 'Клиент не найден', 404);
    $started = 0;
    if ($cl['tg_id']) {
        $bs = $pdo->prepare("SELECT started FROM bot_users WHERE tg_id=?");
        $bs->execute([$cl['tg_id']]); $started = (int)($bs->fetchColumn() ?: 0);
    }
    $canMsg = ($cl['tg_id'] && $started) ? 1 : 0;
    $clientOut = ['id' => (int)$cl['id'], 'name' => $cl['name'], 'phone' => $cl['phone'],
                  'tg_id' => $cl['tg_id'] ? (string)$cl['tg_id'] : null, 'can_message' => $canMsg];

    if ($method === 'GET') {
        $ms = $pdo->prepare("SELECT id, direction, kind, text, status, manager_id, created_at, read_at
                             FROM messages WHERE client_id=? ORDER BY id");
        $ms->execute([$cid]);
        $items = array_map(fn($m) => [
            'id' => (int)$m['id'], 'direction' => $m['direction'], 'kind' => $m['kind'],
            'text' => $m['text'], 'status' => $m['status'], 'created_at' => $m['created_at'],
        ], $ms->fetchAll());
        // входящие отмечаем прочитанными
        $pdo->prepare("UPDATE messages SET read_at=NOW() WHERE client_id=? AND direction='in' AND read_at IS NULL")->execute([$cid]);
        json_out(['client' => $clientOut, 'messages' => $items]);
    }
    if ($method === 'POST') {
        $in = body_json();
        $text = trim((string)($in['text'] ?? ''));
        if ($text === '') fail('bad', 'Пустое сообщение');
        if (mb_strlen($text) > 4000) fail('bad', 'Слишком длинное сообщение (макс. 4000)');
        if (!$cl['tg_id']) fail('no_tg', 'У клиента нет Telegram — отправить через бота нельзя');
        if (!$started) fail('not_started', 'Клиент ещё не писал боту — бот не может начать диалог первым. Клиент должен открыть бота и нажать «Старт».', 409);
        $pdo->prepare("INSERT INTO messages (project_id, client_id, tg_id, direction, kind, text, manager_id, status)
                       VALUES (?,?,?, 'out', 'chat', ?, ?, 'pending')")
            ->execute([$proj, $cid, $cl['tg_id'], $text, (int)$me['id']]);
        $mid = (int)$pdo->lastInsertId();
        $res = tg_api('sendMessage', ['chat_id' => (string)$cl['tg_id'], 'text' => $text]);
        if (!empty($res['ok'])) {
            $tgmid = (int)($res['result']['message_id'] ?? 0);
            $pdo->prepare("UPDATE messages SET status='sent', tg_message_id=? WHERE id=?")->execute([$tgmid ?: null, $mid]);
            json_out(['ok' => true, 'id' => $mid, 'status' => 'sent']);
        }
        $pdo->prepare("UPDATE messages SET status='failed' WHERE id=?")->execute([$mid]);
        fail('send_failed', 'Telegram не принял сообщение: ' . (string)($res['description'] ?? 'ошибка'), 502);
    }
    fail('method', 'GET/POST', 405);
}

// ---- Настройки: площадки (venues) и тренеры (trainers) ----
if ($r === 'venues' || $r === 'trainers') {
    $tbl = $r === 'venues' ? 'venues' : 'trainers';
    if ($method === 'GET') {
        $all = isset($_GET['all']);
        $where = $all ? '' : ' WHERE active=1';
        $rows = $pdo->query("SELECT * FROM $tbl$where ORDER BY sort, id")->fetchAll();
        $out = array_map(fn($x) => [
            'id' => (int)$x['id'], 'name' => $x['name'],
            'active' => (int)$x['active'],
        ] + ($tbl === 'trainers' ? ['photo' => $x['photo'] ?? ''] : []), $rows);
        json_out(['items' => $out]);
    }
    if ($method === 'POST') {
        $in = body_json();
        $action = $in['action'] ?? '';
        if ($action === 'add') {
            $name = trim((string)($in['name'] ?? ''));
            if ($name === '') fail('bad', 'Нужно название');
            $mx = (int)$pdo->query("SELECT COALESCE(MAX(sort),0) FROM $tbl")->fetchColumn();
            $pdo->prepare("INSERT INTO $tbl (name, sort, active) VALUES (?,?,1)")->execute([$name, $mx + 1]);
            json_out(['ok' => true, 'id' => (int)$pdo->lastInsertId()]);
        }
        $id = (int)($in['id'] ?? 0);
        if (!$id) fail('bad', 'Нет id');
        if ($action === 'rename') {
            $name = trim((string)($in['name'] ?? ''));
            if ($name === '') fail('bad', 'Нужно название');
            $pdo->prepare("UPDATE $tbl SET name=? WHERE id=?")->execute([$name, $id]);
            json_out(['ok' => true]);
        }
        if ($action === 'toggle') {
            $pdo->prepare("UPDATE $tbl SET active=1-active WHERE id=?")->execute([$id]);
            json_out(['ok' => true]);
        }
        if ($action === 'delete') {
            $pdo->prepare("DELETE FROM $tbl WHERE id=?")->execute([$id]);
            json_out(['ok' => true]);
        }
        fail('bad_action', 'add|rename|toggle|delete');
    }
    fail('method', 'GET/POST', 405);
}

fail('not_found', 'Неизвестный метод', 404);
