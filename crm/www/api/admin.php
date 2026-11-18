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
    $args = [];
    $where = '';
    if ($q !== '') { $where = "WHERE cl.name LIKE ? OR cl.phone LIKE ?"; $args[] = "%$q%"; $args[] = "%$q%"; }
    $sql = "SELECT cl.id, cl.name, cl.phone, cl.tg_id, cl.created_at,
                   (SELECT COUNT(*) FROM bookings b WHERE b.client_id=cl.id) AS total,
                   (SELECT COUNT(*) FROM bookings b WHERE b.client_id=cl.id AND b.status IN('new','confirmed')) AS active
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

fail('not_found', 'Неизвестный метод', 404);
