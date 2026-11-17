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

    // клиент: по tg_id, иначе по телефону (дедуп)
    $client = null;
    if ($tgId) {
        $st = $pdo->prepare("SELECT * FROM clients WHERE tg_id=?"); $st->execute([$tgId]); $client = $st->fetch();
    }
    if (!$client && $phone) {
        $st = $pdo->prepare("SELECT * FROM clients WHERE phone=?"); $st->execute([$phone]); $client = $st->fetch();
    }
    if (!$client) {
        $pdo->prepare("INSERT INTO clients (name, phone, tg_id) VALUES (?,?,?)")->execute([$name, $phone, $tgId]);
        $cid = (int)$pdo->lastInsertId();
    } else {
        $cid = (int)$client['id'];
        $pdo->prepare("UPDATE clients SET name=COALESCE(NULLIF(?,''),name), tg_id=COALESCE(?,tg_id) WHERE id=?")
            ->execute([$name, $tgId, $cid]);
    }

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

fail('not_found', 'Неизвестный метод', 404);
