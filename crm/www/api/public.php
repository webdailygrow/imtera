<?php
// Публичный API виджета записи. ?r=meta|slots|book
declare(strict_types=1);
require dirname(__DIR__) . '/_lib.php';
cors_public();

$r = $_GET['r'] ?? '';
$pdo = db();

if ($r === 'meta') {
    $courts = $pdo->query("SELECT id, name FROM courts WHERE active=1 ORDER BY sort, id")->fetchAll();
    json_out([
        'project' => ['name' => 'SunVolley', 'timezone' => 'Europe/Moscow'],
        'courts'  => array_map(fn($c) => ['id' => (int)$c['id'], 'name' => $c['name']], $courts),
        'hours'   => range(16, 23),
    ]);
}

if ($r === 'slots') {
    $date = $_GET['date'] ?? (new DateTime())->format('Y-m-d');
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) fail('bad_date', 'Неверная дата');
    $courts = $pdo->query("SELECT id, name FROM courts WHERE active=1 ORDER BY sort, id")->fetchAll();

    $st = $pdo->prepare("SELECT court_id, hour, price, status FROM slots WHERE d=?");
    $st->execute([$date]);
    $slotMap = [];
    foreach ($st as $s) $slotMap[$s['court_id'] . '_' . $s['hour']] = $s;

    $bk = $pdo->prepare("SELECT court_id, hour FROM bookings WHERE d=? AND status IN ('new','confirmed')");
    $bk->execute([$date]);
    $booked = [];
    foreach ($bk as $b) $booked[$b['court_id'] . '_' . $b['hour']] = true;

    $cells = [];
    foreach ($courts as $c) {
        for ($h = 16; $h <= 23; $h++) {
            $key = $c['id'] . '_' . $h;
            $slot = $slotMap[$key] ?? null;
            $free = $slot && $slot['status'] === 'free' && empty($booked[$key]);
            $cells[$key] = ['status' => $free ? 'free' : 'busy', 'price' => $slot ? (int)$slot['price'] : 0];
        }
    }
    json_out([
        'date'   => $date,
        'courts' => array_map(fn($c) => ['id' => (int)$c['id'], 'name' => $c['name']], $courts),
        'hours'  => range(16, 23),
        'cells'  => $cells,
    ]);
}

if ($r === 'book') {
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') fail('method', 'POST only', 405);
    $in = body_json();
    $date  = $in['date'] ?? '';
    $items = $in['items'] ?? [];
    $tg    = $in['tg'] ?? null;
    if (empty($in['consent'])) fail('consent', 'Нужно согласие на обработку ПДн', 422);
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) fail('bad_date', 'Неверная дата');
    if (!is_array($items) || !$items) fail('no_items', 'Не выбраны слоты');

    // идентификация клиента: Telegram (с проверкой подписи, если задан токен) либо имя+телефон
    $token = cfg()['tg_bot_token'];
    $name = ''; $phone = ''; $tgId = null;
    if (is_array($tg) && !empty($tg['id'])) {
        if ($token !== '' && !tg_check($tg, $token)) fail('tg_invalid', 'Подпись Telegram не прошла проверку', 403);
        $tgId = (int)$tg['id'];
        $name = trim(($tg['first_name'] ?? '') . ' ' . ($tg['last_name'] ?? '')) ?: ('tg' . $tgId);
    } else {
        $name  = trim((string)($in['name'] ?? ''));
        $phone = norm_phone((string)($in['phone'] ?? ''));
        if ($name === '' || $phone === '') fail('no_identity', 'Нужен вход через Telegram или имя и телефон');
    }

    // клиент: дедуп (tg_id → телефон) + канал уведомлений
    $cid = upsert_client($pdo, $name, $phone, $tgId);

    // проверка доступности и создание броней
    $created = [];
    $pdo->beginTransaction();
    try {
        foreach ($items as $it) {
            $courtId = (int)($it['court_id'] ?? 0);
            $hour    = (int)($it['hour'] ?? -1);
            $sl = $pdo->prepare("SELECT status FROM slots WHERE court_id=? AND d=? AND hour=?");
            $sl->execute([$courtId, $date, $hour]);
            $slot = $sl->fetch();
            $bk = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE court_id=? AND d=? AND hour=? AND status IN ('new','confirmed')");
            $bk->execute([$courtId, $date, $hour]);
            if (!$slot || $slot['status'] !== 'free' || (int)$bk->fetchColumn() > 0) {
                $pdo->rollBack();
                fail('slot_taken', 'Слот уже занят, обновите расписание', 409, ['court_id' => $courtId, 'hour' => $hour]);
            }
            $pdo->prepare("INSERT INTO bookings (court_id, d, hour, client_id, status) VALUES (?,?,?,?, 'new')")
                ->execute([$courtId, $date, $hour, $cid]);
            $created[] = ['court_id' => $courtId, 'hour' => $hour];
        }
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        fail('server', 'Не удалось создать бронь', 500);
    }
    json_out(['ok' => true, 'bookings' => $created, 'message' => 'Заявка принята, менеджер подтвердит бронь.'], 201);
}

// upsert клиента: дедуп (tg_id → телефон) + мессенджер-агностичный канал уведомлений.
// messenger: telegram|max|phone; messenger_id — id в этом канале (для telegram = tg_id).
// Канал телеграма апгрейдит запись; телефон не перетирает уже привязанный канал.
function upsert_client(PDO $pdo, string $name, string $phone, ?int $tgId): int {
    $client = null;
    if ($tgId) { $s = $pdo->prepare("SELECT * FROM clients WHERE tg_id=?"); $s->execute([$tgId]); $client = $s->fetch(); }
    if (!$client && $phone !== '') { $s = $pdo->prepare("SELECT * FROM clients WHERE phone=?"); $s->execute([$phone]); $client = $s->fetch(); }
    if (!$client) {
        $channel   = $tgId ? 'telegram' : 'phone';
        $channelId = $tgId ? (string)$tgId : null;
        $pdo->prepare("INSERT INTO clients (name, phone, tg_id, messenger, messenger_id) VALUES (?,?,?,?,?)")
            ->execute([$name, $phone, $tgId, $channel, $channelId]);
        return (int)$pdo->lastInsertId();
    }
    $cid = (int)$client['id'];
    $pdo->prepare("UPDATE clients SET name=COALESCE(NULLIF(?,''),name), phone=COALESCE(NULLIF(?,''),phone), tg_id=COALESCE(?,tg_id) WHERE id=?")
        ->execute([$name, $phone, $tgId, $cid]);
    if ($tgId) {
        $pdo->prepare("UPDATE clients SET messenger='telegram', messenger_id=? WHERE id=?")->execute([(string)$tgId, $cid]);
    } else {
        $pdo->prepare("UPDATE clients SET messenger=COALESCE(messenger,'phone') WHERE id=?")->execute([$cid]);
    }
    return $cid;
}

// ---- Игры (сборные сессии) ----
function game_seats(PDO $pdo, int $gid, string $status): int {
    $st = $pdo->prepare("SELECT COALESCE(SUM(seats),0) FROM game_registrations WHERE game_id=? AND status=?");
    $st->execute([$gid, $status]);
    return (int)$st->fetchColumn();
}
function game_filled(PDO $pdo, int $gid, int $extra): int {
    return $extra + game_seats($pdo, $gid, 'active');
}
function game_row(PDO $pdo, array $g): array {
    $gid = (int)$g['id'];
    $filled = game_filled($pdo, $gid, (int)$g['filled_extra']);
    $reserve = game_seats($pdo, $gid, 'reserve');
    $cap = (int)$g['capacity'];
    return [
        'id'       => $gid,
        'd'        => $g['d'],
        'time'     => $g['time_start'] . '–' . $g['time_end'],
        'time_start' => $g['time_start'],
        'time_end' => $g['time_end'],
        'title'    => $g['title'],
        'description' => $g['title'],
        'location' => $g['location'] ?? '',
        'level'    => $g['level'],
        'kind'     => $g['kind'] ?? 'game',
        'courts'   => $g['courts_label'],
        'price'    => (int)$g['price'],
        'capacity' => $cap,
        'filled'   => $filled,
        'free'     => max(0, $cap - $filled),
        'reserve'  => $reserve,
        'status'   => $g['status'],
        'deadline' => $g['reg_deadline'],
    ];
}
function game_people(PDO $pdo, int $gid, string $status): array {
    $ps = $pdo->prepare("SELECT cl.name, r.seats FROM game_registrations r
                         JOIN clients cl ON cl.id=r.client_id
                         WHERE r.game_id=? AND r.status=? ORDER BY r.created_at");
    $ps->execute([$gid, $status]);
    return array_map(fn($p) => ['name' => $p['name'], 'seats' => (int)$p['seats']], $ps->fetchAll());
}

if ($r === 'games') {
    $from = $_GET['from'] ?? (new DateTime())->format('Y-m-d');
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)) $from = (new DateTime())->format('Y-m-d');
    $to = $_GET['to'] ?? (new DateTime($from))->modify('+21 day')->format('Y-m-d');
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)) $to = (new DateTime($from))->modify('+21 day')->format('Y-m-d');
    $st = $pdo->prepare("SELECT * FROM games WHERE status<>'cancelled' AND d BETWEEN ? AND ? ORDER BY d, time_start");
    $st->execute([$from, $to]);
    json_out(['games' => array_map(fn($g) => game_row($pdo, $g), $st->fetchAll())]);
}

if ($r === 'game') {
    $id = (int)($_GET['id'] ?? 0);
    $st = $pdo->prepare("SELECT * FROM games WHERE id=?"); $st->execute([$id]); $g = $st->fetch();
    if (!$g) fail('not_found', 'Игра не найдена', 404);
    json_out([
        'game'        => game_row($pdo, $g),
        'main'        => game_people($pdo, $id, 'active'),
        'reserve_list'=> game_people($pdo, $id, 'reserve'),
    ]);
}

if ($r === 'join') {
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') fail('method', 'POST only', 405);
    $in = body_json();
    $gid = (int)($in['game_id'] ?? 0);
    $seats = (int)($in['seats'] ?? 1);
    if ($seats < 1) $seats = 1; if ($seats > 5) $seats = 5;
    $tg = $in['tg'] ?? null;
    if (empty($in['consent'])) fail('consent', 'Нужно согласие на обработку ПДн', 422);

    $st = $pdo->prepare("SELECT * FROM games WHERE id=?"); $st->execute([$gid]); $g = $st->fetch();
    if (!$g) fail('not_found', 'Игра не найдена', 404);
    if ($g['status'] !== 'open') fail('closed', 'Запись на игру закрыта', 409);
    if ($g['reg_deadline'] && strtotime($g['reg_deadline']) < time()) fail('deadline', 'Время записи истекло', 409);

    // идентификация клиента: Telegram (+ телефон/имя из формы) или имя+телефон
    $token = cfg()['tg_bot_token'];
    $inName  = trim((string)($in['name'] ?? ''));
    $inPhone = norm_phone((string)($in['phone'] ?? ''));
    $name = ''; $phone = ''; $tgId = null;
    if (is_array($tg) && !empty($tg['id'])) {
        if ($token !== '' && !tg_check($tg, $token)) fail('tg_invalid', 'Подпись Telegram не прошла проверку', 403);
        $tgId = (int)$tg['id'];
        // имя из формы «Ваши данные», иначе из Telegram-профиля
        $name = $inName !== '' ? $inName : (trim(($tg['first_name'] ?? '') . ' ' . ($tg['last_name'] ?? '')) ?: ('tg' . $tgId));
        $phone = $inPhone; // телефон вводится после входа через Telegram
    } else {
        $name = $inName;
        $phone = $inPhone;
        if ($name === '' || $phone === '') fail('no_identity', 'Нужен вход через Telegram или имя и телефон');
    }

    // клиент: дедуп (tg_id → телефон) + канал уведомлений
    $cid = upsert_client($pdo, $name, $phone, $tgId);

    // уже записан?
    $ex = $pdo->prepare("SELECT id FROM game_registrations WHERE game_id=? AND client_id=? AND status IN ('active','reserve')");
    $ex->execute([$gid, $cid]);
    if ($ex->fetch()) fail('already', 'Вы уже записаны на эту игру', 409);

    // основа не может превышать лимит: помещается вся группа — в основу, иначе в резерв
    $filled = game_filled($pdo, $gid, (int)$g['filled_extra']);
    $free = (int)$g['capacity'] - $filled;
    $status = ($seats <= $free) ? 'active' : 'reserve';

    $pdo->prepare("INSERT INTO game_registrations (game_id, client_id, seats, status) VALUES (?,?,?,?)")
        ->execute([$gid, $cid, $seats, $status]);

    $msg = $status === 'active'
        ? 'Вы записаны. За сутки до игры пришлём в Telegram ссылку на оплату.'
        : 'Свободных мест нет — вы в резерве. Сообщим, если место освободится.';
    json_out(['ok' => true, 'status' => $status, 'message' => $msg], 201);
}

fail('not_found', 'Неизвестный метод', 404);
