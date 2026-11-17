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
        $sql = "SELECT b.id, b.court_id, c.name AS court, b.d, b.hour, b.status, b.created_at,
                       cl.name AS client_name, cl.phone AS client_phone
                FROM bookings b
                JOIN courts c ON c.id=b.court_id
                JOIN clients cl ON cl.id=b.client_id";
        $args = [];
        if (in_array($status, ['new', 'confirmed', 'cancelled'], true)) { $sql .= " WHERE b.status=?"; $args[] = $status; }
        $sql .= " ORDER BY b.created_at DESC LIMIT 300";
        $st = $pdo->prepare($sql); $st->execute($args);
        json_out(['items' => $st->fetchAll()]);
    }
    if ($method === 'POST') {
        $in = body_json();
        $id = (int)($in['id'] ?? 0);
        $action = $in['action'] ?? '';
        if (!$id) fail('bad', 'Нет id');
        if ($action === 'confirm') {
            $pdo->prepare("UPDATE bookings SET status='confirmed', confirmed_at=NOW() WHERE id=?")->execute([$id]);
        } elseif ($action === 'cancel') {
            $pdo->prepare("UPDATE bookings SET status='cancelled' WHERE id=?")->execute([$id]);
        } else {
            fail('bad_action', 'confirm|cancel');
        }
        json_out(['ok' => true]);
    }
    fail('method', 'GET/POST', 405);
}

fail('not_found', 'Неизвестный метод', 404);
