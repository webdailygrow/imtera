<?php
// API личного кабинета. Мультипроект: каждый клиент = проект. Данные фильтруются по активному проекту.
// Роли: superadmin (видит/переключает все проекты, подтверждает регистрации), admin, manager.
declare(strict_types=1);
require dirname(__DIR__) . '/_lib.php';
require_once __DIR__.'/tg_events.php';
require dirname(__DIR__) . '/_channels.php';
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
    if (($u['status'] ?? 'active') === 'pending') fail('pending', 'Заявка на регистрацию ещё не подтверждена администратором.', 403);
    if ((int)($u['project_id'] ?? 0) === 0 && ($u['role'] ?? '') !== 'superadmin') {
        fail('no_project', 'Проект ещё не назначен администратором.', 403);
    }
    $_SESSION['uid'] = (int)$u['id'];
    $_SESSION['uname'] = $u['name'];
    $_SESSION['urole'] = $u['role'];
    $_SESSION['uproj'] = (int)($u['project_id'] ?? 0);
    unset($_SESSION['active_proj']);
    json_out(['user' => ['id' => (int)$u['id'], 'name' => $u['name'], 'role' => $u['role']]]);
}

if ($r === 'logout') { admin_start(); $_SESSION = []; session_destroy(); json_out(['ok' => true]); }

// Публичная саморегистрация. Проект НЕ задаётся — назначит суперадмин при подтверждении.
if ($r === 'register') {
    if ($method !== 'POST') fail('method', 'POST only', 405);
    $in = body_json();
    $login = trim((string)($in['login'] ?? ''));
    $pass  = (string)($in['password'] ?? '');
    $name  = trim((string)($in['name'] ?? '')) ?: $login;
    if (mb_strlen($login) < 3) fail('bad', 'Логин минимум 3 символа');
    if (mb_strlen($pass) < 8)  fail('bad', 'Пароль минимум 8 символов');
    $st = $pdo->prepare("SELECT id FROM users WHERE login=?");
    $st->execute([$login]);
    if ($st->fetch()) fail('exists', 'Такой логин уже зарегистрирован', 409);
    $pdo->prepare("INSERT INTO users (login, pass_hash, name, role, status, project_id) VALUES (?,?,?, 'manager', 'pending', 0)")
        ->execute([$login, password_hash($pass, PASSWORD_DEFAULT), $name]);
    json_out(['ok' => true, 'message' => 'Заявка отправлена. Вход станет доступен после подтверждения администратором.'], 201);
}

if ($r === 'me') {
    $u = admin_user();
    if ($u) {
        $isSuper = $u['role'] === 'superadmin';
        $active = $isSuper ? (int)($_SESSION['active_proj'] ?? $u['project_id'] ?? 0) : (int)$u['project_id'];
        if ($isSuper && $active === 0) {
            $active = (int)($pdo->query("SELECT id FROM projects ORDER BY id LIMIT 1")->fetchColumn() ?: 0);
        }
        $pn = '';
        if ($active) { $ps = $pdo->prepare("SELECT name FROM projects WHERE id=?"); $ps->execute([$active]); $pn = (string)$ps->fetchColumn(); }
        $u['is_super'] = $isSuper;
        $u['active_project'] = $active;
        $u['active_project_name'] = $pn;
    }
    json_out(['user' => $u]);
}

// дальше — только авторизованным
$me = admin_require();
$IS_SUPER = ($me['role'] ?? '') === 'superadmin';

// Активный проект: суперадмин переключает (хранится в сессии), остальные — свой.
$PROJ = (int)($me['project_id'] ?? 0);
if ($IS_SUPER) {
    $PROJ = (int)($_SESSION['active_proj'] ?? $me['project_id'] ?? 0);
    if ($PROJ === 0) $PROJ = (int)($pdo->query("SELECT id FROM projects ORDER BY id LIMIT 1")->fetchColumn() ?: 0);
}

// Список проектов (для переключателя и назначения). Только суперадмин.
if ($r === 'projects') {
    if (!$IS_SUPER) fail('forbidden', 'Только для суперадмина', 403);
    if ($method === 'GET') {
        $rows = $pdo->query("SELECT id, name, slug FROM projects ORDER BY id")->fetchAll();
        json_out(['items' => array_map(fn($p) => ['id' => (int)$p['id'], 'name' => $p['name'], 'slug' => $p['slug']], $rows), 'active' => $PROJ]);
    }
    if ($method === 'POST') {
        $in = body_json();
        $act = $in['action'] ?? 'switch';
        if ($act === 'switch') {
            $pid = (int)($in['project_id'] ?? 0);
            $ck = $pdo->prepare("SELECT id FROM projects WHERE id=?"); $ck->execute([$pid]);
            if (!$ck->fetch()) fail('not_found', 'Проект не найден', 404);
            $_SESSION['active_proj'] = $pid;
            json_out(['ok' => true, 'active' => $pid]);
        }
        if ($act === 'add') {
            $name = trim((string)($in['name'] ?? ''));
            $slug = strtolower(trim((string)($in['slug'] ?? '')));
            $slug = preg_replace('/[^a-z0-9_-]+/', '', $slug);
            if ($name === '' || $slug === '') fail('bad', 'Нужно название и slug (латиницей)');
            $ck = $pdo->prepare("SELECT id FROM projects WHERE slug=?"); $ck->execute([$slug]);
            if ($ck->fetch()) fail('exists', 'Проект с таким slug уже есть', 409);
            $pdo->prepare("INSERT INTO projects (name, slug) VALUES (?,?)")->execute([$name, $slug]);
            json_out(['ok' => true, 'id' => (int)$pdo->lastInsertId()]);
        }
        fail('bad_action', 'switch|add');
    }
    fail('method', 'GET/POST', 405);
}

// Пользователи и заявки на регистрацию. Только суперадмин; при подтверждении назначается проект.
if ($r === 'users') {
    if (!$IS_SUPER) fail('forbidden', 'Только для суперадмина', 403);
    if ($method === 'GET') {
        $rows = $pdo->query("SELECT u.id, u.login, u.name, u.role, u.status, u.project_id, u.created_at, p.name AS project_name
                             FROM users u LEFT JOIN projects p ON p.id=u.project_id
                             ORDER BY (u.status='pending') DESC, u.created_at DESC")->fetchAll();
        json_out(['items' => array_map(fn($u) => [
            'id' => (int)$u['id'], 'login' => $u['login'], 'name' => $u['name'],
            'role' => $u['role'], 'status' => $u['status'],
            'project_id' => (int)$u['project_id'], 'project_name' => $u['project_name'] ?: '',
            'created_at' => $u['created_at'],
        ], $rows)]);
    }
    if ($method === 'POST') {
        $in = body_json();
        $action = $in['action'] ?? '';
        $id = (int)($in['id'] ?? 0);
        if (!$id) fail('bad', 'Нет id');
        if ($id === (int)$me['id']) fail('bad', 'Нельзя менять свою учётную запись', 409);
        if ($action === 'approve') {
            $pid = (int)($in['project_id'] ?? 0);
            if (!$pid) fail('bad', 'Выберите проект для менеджера');
            $ck = $pdo->prepare("SELECT id FROM projects WHERE id=?"); $ck->execute([$pid]);
            if (!$ck->fetch()) fail('not_found', 'Проект не найден', 404);
            $pdo->prepare("UPDATE users SET status='active', project_id=? WHERE id=?")->execute([$pid, $id]);
            json_out(['ok' => true]);
        }
        if ($action === 'setproject') {
            $pid = (int)($in['project_id'] ?? 0);
            $pdo->prepare("UPDATE users SET project_id=? WHERE id=?")->execute([$pid, $id]);
            json_out(['ok' => true]);
        }
        if ($action === 'reject')  { $pdo->prepare("DELETE FROM users WHERE id=? AND status='pending'")->execute([$id]); json_out(['ok' => true]); }
        if ($action === 'block')   { $pdo->prepare("UPDATE users SET status='pending' WHERE id=?")->execute([$id]); json_out(['ok' => true]); }
        fail('bad_action', 'approve|setproject|reject|block');
    }
    fail('method', 'GET/POST', 405);
}

// Статус интеграций активного проекта (у каждого клиента свои ключи).
if ($r === 'integrations') {
    $c = cfg();
    $tg = channel_settings($pdo, $PROJ, 'telegram');
    $tgOn = tg_token_for($pdo, $PROJ) !== '';
    $maxOn = max_configured($pdo, $PROJ);
    $tgInfo = $tgOn ? (($tg && (string)$tg['bot_url'] !== '') ? (string)$tg['bot_url'] : ('@' . (string)($c['tg_bot'] ?? ''))) : 'Не настроен';
    json_out(['items' => [
        ['key' => 'telegram', 'name' => 'Telegram Бот', 'connected' => $tgOn, 'info' => $tgInfo],
        ['key' => 'max', 'name' => 'Макс', 'connected' => $maxOn, 'info' => $maxOn ? 'GREEN-API подключён' : 'Не настроен'],
    ]]);
}

// Настройки одной интеграции активного проекта: чтение и сохранение.
if ($r === 'integration') {
    $type = (string)($_GET['type'] ?? (body_json()['type'] ?? ''));
    if (!in_array($type, ['telegram', 'max'], true)) fail('bad', 'type: telegram|max');
    if ($method === 'GET') {
        $st = channel_settings($pdo, $PROJ, $type) ?: [];
        if ($type === 'telegram') {
            json_out(['type' => 'telegram', 'bot_url' => (string)($st['bot_url'] ?? ''), 'bot_token' => (string)($st['bot_token'] ?? '')]);
        }
        json_out(['type' => 'max', 'id_instance' => (string)($st['id_instance'] ?? ''),
                  'api_token' => (string)($st['api_token'] ?? ''), 'api_url' => (string)($st['api_url'] ?? '')]);
    }
    if ($method === 'POST') {
        $in = body_json();
        if ($type === 'telegram') {
            $pdo->prepare("INSERT INTO channel_settings (project_id, type, bot_url, bot_token) VALUES (?, 'telegram', ?, ?)
                           ON DUPLICATE KEY UPDATE bot_url=VALUES(bot_url), bot_token=VALUES(bot_token)")
                ->execute([$PROJ, trim((string)($in['bot_url'] ?? '')), trim((string)($in['bot_token'] ?? ''))]);
            json_out(['ok' => true]);
        }
        // max
        $idi = trim((string)($in['id_instance'] ?? ''));
        $tok = trim((string)($in['api_token'] ?? ''));
        $apiUrl = trim((string)($in['api_url'] ?? '')) ?: 'https://api.green-api.com';
        $cur = channel_settings($pdo, $PROJ, 'max');
        $wtok = ($cur && (string)($cur['webhook_token'] ?? '') !== '') ? (string)$cur['webhook_token'] : bin2hex(random_bytes(16));
        $pdo->prepare("INSERT INTO channel_settings (project_id, type, id_instance, api_token, api_url, webhook_token) VALUES (?, 'max', ?, ?, ?, ?)
                       ON DUPLICATE KEY UPDATE id_instance=VALUES(id_instance), api_token=VALUES(api_token), api_url=VALUES(api_url), webhook_token=VALUES(webhook_token)")
            ->execute([$PROJ, $idi, $tok, $apiUrl, $wtok]);
        // Регистрация вебхука в green-api (не критично при ошибке).
        $hook = null;
        if ($idi !== '' && $tok !== '') {
            $host = (string)($_SERVER['HTTP_HOST'] ?? 'crm.imtera.ru');
            $set = green_call($pdo, $PROJ, 'setSettings', [
                'webhookUrl' => 'https://' . $host . '/api/green_webhook.php',
                'webhookUrlToken' => $wtok,
                'incomingWebhook' => 'yes',
                'outgoingMessageWebhook' => 'yes',
                'stateWebhook' => 'yes',
            ]);
            $hook = !empty($set['ok']);
        }
        json_out(['ok' => true, 'webhook_registered' => $hook]);
    }
    fail('method', 'GET/POST', 405);
}

if ($r==='projectStats') {
    if (!$PROJ || (!$IS_SUPER && $me['role']!=='admin')) fail('denied','Нет доступа',403);
    require __DIR__.'/_stats.php';
    header('Cache-Control: no-store');
    json_out(projectStats($pdo,$PROJ,(int)($_GET['days']??30)));
}
if ($PROJ === 0) fail('no_project', 'Проект не выбран', 409);

require_once __DIR__.'/_courts.php';
if ($r==='courtDesk') {
    if (!in_array($me['role'],['admin','superadmin'],true)) fail('denied','Только администратор',403);
    courtAdmin($PROJ,$method);
}
if ($r === 'slots') {
    if ($method === 'GET') {
        $date = $_GET['date'] ?? (new DateTime())->format('Y-m-d');
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) fail('bad_date', 'Неверная дата');
        $courts = $pdo->prepare("SELECT id, name FROM courts WHERE active=1 AND project_id=? ORDER BY sort, id");
        $courts->execute([$PROJ]); $courts = $courts->fetchAll();
        $st = $pdo->prepare("SELECT court_id, hour, price, status FROM slots WHERE d=? AND project_id=?");
        $st->execute([$date, $PROJ]);
        $map = [];
        foreach ($st as $s) $map[$s['court_id'] . '_' . $s['hour']] = ['price' => (int)$s['price'], 'status' => $s['status']];
        $bk = $pdo->prepare("SELECT court_id, hour FROM bookings WHERE d=? AND project_id=? AND status IN ('new','confirmed')");
        $bk->execute([$date, $PROJ]);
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
        // корт должен принадлежать проекту
        $ck = $pdo->prepare("SELECT id FROM courts WHERE id=? AND project_id=?"); $ck->execute([$courtId, $PROJ]);
        if (!$ck->fetch()) fail('forbidden', 'Корт не из этого проекта', 403);
        $status = ($in['status'] ?? 'free') === 'closed' ? 'closed' : 'free';
        $price = max(0, (int)($in['price'] ?? 0));
        $pdo->prepare("INSERT INTO slots (project_id, court_id, d, hour, price, status) VALUES (?,?,?,?,?,?)
                       ON DUPLICATE KEY UPDATE price=VALUES(price), status=VALUES(status)")
            ->execute([$PROJ, $courtId, $date, $hour, $price, $status]);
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
                       COALESCE((SELECT price FROM court_hours WHERE booking_id=b.id),(SELECT s.price FROM slots s WHERE s.court_id=b.court_id AND s.d=b.d AND s.hour=b.hour)) AS price
                FROM bookings b
                JOIN courts c ON c.id=b.court_id
                JOIN clients cl ON cl.id=b.client_id
                WHERE b.project_id=?";
        $args = [$PROJ];
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $from) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)) {
            $sql .= " AND b.d BETWEEN ? AND ? AND b.status IN('new','confirmed')";
            $args[] = $from; $args[] = $to;
            $sql .= " ORDER BY b.d, b.hour";
        } else {
            if (in_array($status, ['new', 'confirmed', 'cancelled'], true)) { $sql .= " AND b.status=?"; $args[] = $status; }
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

        // Менеджер создаёт бронь вручную
        if ($action === 'create') {
            $date = $in['date'] ?? '';
            $courtId = (int)($in['court_id'] ?? 0);
            $hour = (int)($in['hour'] ?? -1);
            $name = trim((string)($in['name'] ?? ''));
            $phone = norm_phone((string)($in['phone'] ?? ''));
            $status = in_array(($in['status'] ?? ''), ['new','confirmed'], true) ? $in['status'] : 'confirmed';
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || !$courtId || $hour < 0) fail('bad', 'Неверные данные брони');
            if ($name === '' || $phone === '') fail('no_identity', 'Нужны имя и телефон клиента');
            $ck = $pdo->prepare("SELECT id FROM courts WHERE id=? AND project_id=?"); $ck->execute([$courtId, $PROJ]);
            if (!$ck->fetch()) fail('forbidden', 'Корт не из этого проекта', 403);
            courtLock($PROJ);
            $bk = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE project_id=? AND court_id=? AND d=? AND hour=? AND status IN('new','confirmed')");
            $bk->execute([$PROJ, $courtId, $date, $hour]);
            if ((int)$bk->fetchColumn() > 0) fail('slot_taken', 'Этот слот уже занят', 409);
            // клиент: дедуп по телефону в рамках проекта
            $st = $pdo->prepare("SELECT id FROM clients WHERE phone=? AND project_id=?"); $st->execute([$phone, $PROJ]); $cid = $st->fetchColumn();
            if (!$cid) {
                $pdo->prepare("INSERT INTO clients (project_id, name, phone) VALUES (?,?,?)")->execute([$PROJ, $name, $phone]);
                $cid = (int)$pdo->lastInsertId();
            } else {
                $cid = (int)$cid;
                $pdo->prepare("UPDATE clients SET name=COALESCE(NULLIF(?,''),name) WHERE id=?")->execute([$name, $cid]);
            }
            $pr = $pdo->prepare("SELECT price FROM slots WHERE court_id=? AND d=? AND hour=?");
            $pr->execute([$courtId, $date, $hour]); $price = $pr->fetchColumn();
            if ($price === false) {
                $pdo->prepare("INSERT INTO slots (project_id, court_id, d, hour, price, status) VALUES (?,?,?,?,0,'free')")
                    ->execute([$PROJ, $courtId, $date, $hour]);
            }
            $confAt = $status === 'confirmed' ? date('Y-m-d H:i:s') : null;
            $pdo->prepare("INSERT INTO bookings (project_id, court_id, d, hour, client_id, status, confirmed_at) VALUES (?,?,?,?,?,?,?)")
                ->execute([$PROJ, $courtId, $date, $hour, $cid, $status, $confAt]);
            $newId=(int)$pdo->lastInsertId();
            $pdo->commit();
            json_out(['ok'=>true,'id'=>$newId],201);
        }

        $id = (int)($in['id'] ?? 0);
        if (!$id) fail('bad', 'Нет id');
        courtCheck(!cq('SELECT 1 FROM court_hours WHERE booking_id=?',[$id])->fetchColumn(),'Используйте раздел «Корты»');
        if ($action === 'confirm') {
            $pdo->prepare("UPDATE bookings SET status='confirmed', confirmed_at=NOW() WHERE id=? AND project_id=? AND status='new'")->execute([$id, $PROJ]);
        } elseif ($action === 'cancel') {
            $pdo->prepare("UPDATE bookings SET status='cancelled' WHERE id=? AND project_id=?")->execute([$id, $PROJ]);
        } elseif ($action === 'delete') {
            $pdo->prepare("DELETE FROM bookings WHERE id=? AND project_id=?")->execute([$id, $PROJ]);
        } else {
            fail('bad_action', 'create|confirm|cancel|delete');
        }
        json_out(['ok' => true]);
    }
    fail('method', 'GET/POST', 405);
}

if ($r === 'mini_role') {
    if ($method !== 'POST' || ($_SERVER['HTTP_X_MINI_ROLE'] ?? '') !== '1'
        || !in_array($me['role'], ['admin','superadmin'], true)) fail('denied','Только администратор',403);
    $in = body_json();
    if (isset($in['player_games'])) {
        if (($in['pid']??0)!==$PROJ) fail('project','Обновите страницу',409);
        $pdo->prepare("INSERT INTO mini_settings(project_id,player_games) VALUES(?,?) ON DUPLICATE KEY UPDATE player_games=VALUES(player_games)")
            ->execute([$PROJ,(int)(bool)$in['player_games']]);
        json_out(['ok'=>true]);
    }
    $level = $in['level'] ?? null;
    if (!in_array($level,[0,1,2],true)) fail('invalid','Неверная роль');
    $st = $pdo->prepare("SELECT c.tg_id FROM clients c JOIN bot_users b ON b.tg_id=c.tg_id WHERE c.id=? AND c.project_id=? AND c.tg_id=?");
    $st->execute([$in['id']??0,$PROJ,$in['tg']??0]);
    $tg = $st->fetchColumn();
    if (!$tg) fail('missing','Сначала откройте бота через /start',404);
    $pdo->prepare("INSERT INTO mini_roles(project_id,tg_id,access_level,granted_by) VALUES(?,?,?,?)
        ON DUPLICATE KEY UPDATE access_level=VALUES(access_level), granted_by=VALUES(granted_by)")
        ->execute([$PROJ,$tg,$level,$me['id']]);
    json_out(['ok'=>true]);
}

if ($r === 'clients') {
    $q = trim((string)($_GET['q'] ?? ''));
    $args = [$PROJ];
    $where = "WHERE cl.project_id=?";
    if ($q !== '') { $where .= " AND (cl.name LIKE ? OR cl.phone LIKE ?)"; $args[] = "%$q%"; $args[] = "%$q%"; }
    $sql = "SELECT cl.id, cl.name, cl.phone, cl.tg_id, cl.messenger, cl.created_at,
                   (SELECT access_level FROM mini_roles WHERE project_id=cl.project_id AND tg_id=cl.tg_id) AS mini_role,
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
        $row['src']   = ($row['messenger'] ?? '') === 'max' ? 'max' : ($row['tg_id'] ? 'telegram' : 'site');
        $row['next']  = $n ? ['court' => $n['court'], 'd' => $n['d'], 'hour' => (int)$n['hour']] : null;
    }
    unset($row);
    $setting=$pdo->prepare("SELECT player_games FROM mini_settings WHERE project_id=?");
    $setting->execute([$PROJ]);
    json_out(['items' => $rows,'pid'=>$PROJ,'player_games'=>(bool)$setting->fetchColumn(),'grant'=>in_array($me['role'],['admin','superadmin'],true)]);
}

if ($r === 'courts') {
    if ($method === 'GET') {
        $courts = $pdo->prepare("SELECT id, name, sort, active FROM courts WHERE project_id=? ORDER BY sort, id");
        $courts->execute([$PROJ]); $courts = $courts->fetchAll();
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
            $mx = $pdo->prepare("SELECT COALESCE(MAX(sort),0) FROM courts WHERE project_id=?"); $mx->execute([$PROJ]);
            $pdo->prepare("INSERT INTO courts (project_id, name, sort, active) VALUES (?,?,?,1)")->execute([$PROJ, $name, (int)$mx->fetchColumn() + 1]);
            json_out(['ok' => true, 'id' => (int)$pdo->lastInsertId()]);
        }
        $id = (int)($in['id'] ?? 0);
        if (!$id) fail('bad', 'Нет id');
        // корт должен быть из активного проекта
        $ck = $pdo->prepare("SELECT id FROM courts WHERE id=? AND project_id=?"); $ck->execute([$id, $PROJ]);
        if (!$ck->fetch()) fail('forbidden', 'Корт не из этого проекта', 403);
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

// ---- Записи (сборные сессии) в ЛК ----
function adm_game_row(array $g): array {
    return [
        'id' => (int)$g['id'], 'd' => $g['d'],
        'time_start' => $g['time_start'], 'time_end' => $g['time_end'],
        'time' => $g['time_start'] . '–' . $g['time_end'],
        'kind' => $g['kind'], 'kids'=>!empty($g['is_kids']), 'description'=>$g['event_description']??'', 'title' => $g['title'], 'location' => $g['location'],
        'trainer' => $g['courts_label'] ?? '', 'level'=>$g['level'],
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
        $st = $pdo->prepare(adm_games_select() . " WHERE g.project_id=? AND g.d BETWEEN ? AND ? ORDER BY g.d, g.time_start");
        $st->execute([$PROJ, $from, $to]);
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
            $description=trim((string)($in['description']??''));
            if(mb_strlen($description)>700)fail('bad','Описание до 700 символов');
            $title = trim((string)($in['title'] ?? ''));
            if ($title==='') $title=$kind==='training'?'Тренировка':'Пляжный волейбол';
            $location = trim((string)($in['location'] ?? ''));
            $skill=trim((string)($in['level']??'Любой'))?:'Любой';
            if (mb_strlen($skill)>160) fail('bad','Слишком длинный список уровней');
            $trainer = $kind === 'training' ? trim((string)($in['trainer'] ?? '')) : '';
            $price = max(0, (int)($in['price'] ?? 0));
            $capacity = max(1, (int)($in['capacity'] ?? 6));
            $status = in_array(($in['status'] ?? 'open'), ['open','closed','cancelled'], true) ? $in['status'] : 'open';
            $deadline = (string)($in['reg_deadline'] ?? '');
            $deadline = preg_match('/^\d{4}-\d{2}-\d{2}[ T]\d{2}:\d{2}/', $deadline) ? str_replace('T', ' ', $deadline) : null;
            courtLock($PROJ);
            if ($action === 'create') {
                if ($status!=='cancelled') courtGuardEvent($PROJ,$d,$location,$ts,$te);
                $pdo->prepare("INSERT INTO games (project_id,d,time_start,time_end,kind,title,location,courts_label,level,price,capacity,status,reg_deadline)
                               VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)")
                    ->execute([$PROJ,$d,$ts,$te,$kind,$title,$location,$trainer,$skill,$price,$capacity,$status,$deadline]);
                $createdId=(int)$pdo->lastInsertId();
                if($description!=='')$pdo->prepare("UPDATE games SET event_description=? WHERE project_id=? AND id=?")->execute([$description,$PROJ,$createdId]);
                if ($kind==='training' && !empty($in['kids'])) $pdo->prepare("UPDATE games SET is_kids=1 WHERE project_id=? AND id=?")->execute([$PROJ,$createdId]);
                $pdo->commit();
                json_out(['ok'=>true,'id'=>$createdId],201);
            }
            $id = (int)($in['id'] ?? 0);
            if (!$id) fail('bad', 'Нет id');
            $lock=$pdo->prepare("SELECT * FROM games WHERE id=? AND project_id=? FOR UPDATE");
            $lock->execute([$id,$PROJ]);
            $event=$lock->fetch();
            if (!$event) fail('missing','Игра не найдена',404);
            if ($capacity<tg_filled_others($pdo,$event,0)) fail('full','В составе больше мест, чем новый лимит',409);
            if (!isset($in['level'])) $skill=$event['level'];
            if ($kind==='game' && $event['kind']==='game') $trainer=$event['courts_label'];
            if ($status!=='cancelled') courtGuardEvent($PROJ,$d,$location,$ts,$te,$kind==='game'?$trainer:'',$id);
            $pdo->prepare("UPDATE games SET d=?,time_start=?,time_end=?,kind=?,title=?,location=?,courts_label=?,level=?,price=?,capacity=?,status=?,reg_deadline=? WHERE id=? AND project_id=?")
                ->execute([$d,$ts,$te,$kind,$title,$location,$trainer,$skill,$price,$capacity,$status,$deadline,$id,$PROJ]);
            if(array_key_exists('description',$in))$pdo->prepare("UPDATE games SET event_description=? WHERE project_id=? AND id=?")->execute([$description,$PROJ,$id]);
            $kids=$kind==='training' && (bool)($in['kids']??$event['is_kids']);
            $pdo->prepare("UPDATE games SET is_kids=? WHERE project_id=? AND id=?")->execute([(int)$kids,$PROJ,$id]);
            $watch=noticeWatch($pdo,$PROJ,$id);
            $event['capacity']=$capacity;
            if ($status==='open') tg_event_promote_reserve($pdo,$event);
            noticeChanges($pdo,$watch);
            $pdo->commit();
            json_out(['ok' => true]);
        }
        $id = (int)($in['id'] ?? 0);
        if (!$id) fail('bad', 'Нет id');
        if ($action === 'cancel') { $pdo->prepare("UPDATE games SET status='cancelled' WHERE id=? AND project_id=?")->execute([$id, $PROJ]); json_out(['ok' => true]); }
        if ($action === 'delete') {
            $pdo->prepare("DELETE FROM game_registrations WHERE game_id=? AND project_id=?")->execute([$id, $PROJ]);
            $pdo->prepare("DELETE FROM games WHERE id=? AND project_id=?")->execute([$id, $PROJ]);
            json_out(['ok' => true]);
        }
        fail('bad_action', 'create|update|cancel|delete');
    }
    fail('method', 'GET/POST', 405);
}

if ($r === 'game') {
    $id = (int)($_GET['id'] ?? 0);
    $st = $pdo->prepare(adm_games_select() . " WHERE g.id=? AND g.project_id=?");
    $st->execute([$id, $PROJ]); $g = $st->fetch();
    if (!$g) fail('not_found', 'Запись не найдена', 404);
    $rs = $pdo->prepare("SELECT r.id, r.seats, r.paid, r.status, r.partner_name, r.created_at,
                                cl.id AS client_id, cl.name, cl.phone, cl.tg_id, cl.messenger
                         FROM game_registrations r JOIN clients cl ON cl.id=r.client_id AND cl.project_id=r.project_id
                         WHERE r.game_id=? AND r.project_id=? AND r.status IN('active','reserve')
                         ORDER BY r.created_at");
    $rs->execute([$id,$PROJ]);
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
    if ($action === 'add') {
        $gid = (int)($in['game_id'] ?? 0);
        $name = trim((string)($in['name'] ?? ''));
        $phone = norm_phone((string)($in['phone'] ?? ''));
        $seats = (int)($in['seats'] ?? 1); if ($seats < 1) $seats = 1; if ($seats > 5) $seats = 5;
        $status = ($in['status'] ?? 'active') === 'reserve' ? 'reserve' : 'active';
        if (!$gid) fail('bad', 'Нет записи');
        if ($name === '') fail('bad', 'Нужно имя участника');
        $pdo->beginTransaction();
        $g = $pdo->prepare("SELECT * FROM games WHERE id=? AND project_id=? FOR UPDATE"); $g->execute([$gid, $PROJ]);
        if (!($event=$g->fetch())) fail('not_found','Запись не найдена',404);
        if ($status==='active' && tg_filled_others($pdo,$event,0)+$seats>$event['capacity']) fail('full','Недостаточно мест',409);
        $cid = null;
        if ($phone !== '') { $s = $pdo->prepare("SELECT id FROM clients WHERE phone=? AND project_id=?"); $s->execute([$phone, $PROJ]); $cid = $s->fetchColumn(); }
        if (!$cid) { $pdo->prepare("INSERT INTO clients (project_id, name, phone) VALUES (?,?,?)")->execute([$PROJ, $name, $phone]); $cid = (int)$pdo->lastInsertId(); }
        else { $cid = (int)$cid; $pdo->prepare("UPDATE clients SET name=COALESCE(NULLIF(?,''),name) WHERE id=?")->execute([$name, $cid]); }
        $ex = $pdo->prepare("SELECT id FROM game_registrations WHERE game_id=? AND client_id=? AND status IN('active','reserve')");
        $ex->execute([$gid, $cid]);
        if ($ex->fetch()) fail('already', 'Этот клиент уже в составе', 409);
        $watch=noticeWatch($pdo,$PROJ,$gid);
        $pdo->prepare("INSERT INTO game_registrations (project_id, game_id, client_id, seats, status) VALUES (?,?,?,?,?)")
            ->execute([$PROJ, $gid, $cid, $seats, $status]);
        $newId=(int)$pdo->lastInsertId();
        noticeChanges($pdo,$watch);
        $pdo->commit();
        json_out(['ok' => true, 'id' => $newId], 201);
    }
    $id = (int)($in['id'] ?? 0);
    if (!$id) fail('bad', 'Нет id записи');
    // запись должна быть из активного проекта
    $ck = $pdo->prepare("SELECT id FROM game_registrations WHERE id=? AND project_id=?"); $ck->execute([$id, $PROJ]);
    if (!$ck->fetch()) fail('forbidden', 'Запись не из этого проекта', 403);
    if ($action === 'paid') {
        $paid = !empty($in['paid']) ? 1 : 0;
        $pdo->prepare("UPDATE game_registrations SET paid=? WHERE id=?")->execute([$paid, $id]);
        json_out(['ok' => true, 'paid' => $paid]);
    }
    if (in_array($action,['to_reserve','to_active','cancel'],true)) {
        $pdo->beginTransaction();
        $lock=$pdo->prepare("SELECT g.*,r.seats,r.client_id FROM games g JOIN game_registrations r ON g.id=r.game_id AND g.project_id=r.project_id WHERE r.id=? AND g.project_id=? AND r.status<>'cancelled' FOR UPDATE");
        $lock->execute([$id,$PROJ]); $event=$lock->fetch();
        if (!$event) fail('missing','Запись не найдена',404);
        if ($action==='to_active' && tg_filled_others($pdo,$event,(int)$event['client_id'])+$event['seats']>$event['capacity']) fail('full','Недостаточно мест',409);
        $status=['to_reserve'=>'reserve','to_active'=>'active','cancel'=>'cancelled'][$action];
        $watch=noticeWatch($pdo,$PROJ,(int)$event['id']);
        $pdo->prepare("UPDATE game_registrations SET status=? WHERE id=?")->execute([$status,$id]);
        if ($action==='cancel' && $event['status']==='open') tg_event_promote_reserve($pdo,$event);
        noticeChanges($pdo,$watch);
        $pdo->commit();
        json_out(['ok'=>true]);
    }
    fail('bad_action', 'add|paid|to_reserve|to_active|cancel');
}

// ---- Чат с клиентом через его канал (Telegram / MAX) ----
if ($r === 'messages') {
    $proj = $PROJ;
    $cid = (int)($method === 'GET' ? ($_GET['client_id'] ?? 0) : (body_json()['client_id'] ?? 0));
    $cs = $pdo->prepare("SELECT id, name, phone, tg_id, messenger, messenger_id FROM clients WHERE id=? AND project_id=?");
    $cs->execute([$cid, $proj]); $cl = $cs->fetch();
    if (!$cl) fail('not_found', 'Клиент не найден', 404);
    $channel = client_channel($cl);
    $canMsg = channel_can_initiate($pdo, $cl) ? 1 : 0;
    $chLabel = ['telegram' => 'Telegram', 'max' => 'MAX'][$channel] ?? '';
    $clientOut = ['id' => (int)$cl['id'], 'name' => $cl['name'], 'phone' => $cl['phone'],
                  'channel' => $channel, 'channel_label' => $chLabel, 'can_message' => $canMsg];

    if ($method === 'GET') {
        $ms = $pdo->prepare("SELECT id, direction, kind, text, status, manager_id, created_at, read_at
                             FROM messages WHERE client_id=? ORDER BY id");
        $ms->execute([$cid]);
        $items = array_map(fn($m) => [
            'id' => (int)$m['id'], 'direction' => $m['direction'], 'kind' => $m['kind'],
            'text' => $m['text'], 'status' => $m['status'], 'created_at' => $m['created_at'],
        ], $ms->fetchAll());
        $pdo->prepare("UPDATE messages SET read_at=NOW() WHERE client_id=? AND direction='in' AND read_at IS NULL")->execute([$cid]);
        $pdo->prepare("UPDATE conversations SET unread_count=0 WHERE client_id=?")->execute([$cid]);
        json_out(['client' => $clientOut, 'messages' => $items]);
    }
    if ($method === 'POST') {
        $in = body_json();
        $text = trim((string)($in['text'] ?? ''));
        if ($text === '') fail('bad', 'Пустое сообщение');
        if (mb_strlen($text) > 4000) fail('bad', 'Слишком длинное сообщение (макс. 4000)');
        if ($channel === '') fail('no_channel', 'У клиента нет подключённого мессенджера');
        if (!$canMsg) fail('not_started', $channel === 'telegram'
            ? 'Клиент ещё не писал боту — Telegram не даёт начать диалог первым. Клиент должен открыть бота и нажать «Старт».'
            : 'Нельзя начать диалог с этим клиентом в этом канале.', 409);
        $chatId = $channel === 'telegram' ? (string)$cl['tg_id'] : (string)$cl['messenger_id'];
        $chId = channel_id_by_type($pdo, $proj, $channel);
        $convId = conversation_upsert($pdo, $proj, $chId, $cid, $chatId);
        $pdo->prepare("INSERT INTO messages (project_id, channel_id, conversation_id, client_id, tg_id, direction, kind, text, manager_id, status)
                       VALUES (?,?,?,?,?, 'out', 'chat', ?, ?, 'pending')")
            ->execute([$proj, $chId, $convId, $cid, $channel === 'telegram' ? $cl['tg_id'] : null, $text, (int)$me['id']]);
        $mid = (int)$pdo->lastInsertId();
        $res = channel_send($pdo, $cl, $text, $proj);
        if (!empty($res['ok'])) {
            $extId = (string)($res['ext_id'] ?? '');
            $tgmid = $channel === 'telegram' ? ((int)$extId ?: null) : null;
            $pdo->prepare("UPDATE messages SET status='sent', ext_message_id=?, tg_message_id=? WHERE id=?")
                ->execute([$extId ?: null, $tgmid, $mid]);
            conversation_touch($pdo, $convId, 'out');
            json_out(['ok' => true, 'id' => $mid, 'status' => 'sent']);
        }
        $pdo->prepare("UPDATE messages SET status='failed' WHERE id=?")->execute([$mid]);
        fail('send_failed', 'Не удалось отправить: ' . (string)($res['error'] ?? 'ошибка'), 502);
    }
    fail('method', 'GET/POST', 405);
}

// ---- Настройки проекта: площадки (venues) и тренеры (trainers) ----
if ($r === 'venues' || $r === 'trainers') {
    $tbl = $r === 'venues' ? 'venues' : 'trainers';
    if ($method === 'GET') {
        $all = isset($_GET['all']);
        $where = "WHERE project_id=?" . ($all ? '' : ' AND active=1');
        $st = $pdo->prepare("SELECT * FROM $tbl $where ORDER BY sort, id"); $st->execute([$PROJ]);
        $rows = $st->fetchAll();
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
            $mx = $pdo->prepare("SELECT COALESCE(MAX(sort),0) FROM $tbl WHERE project_id=?"); $mx->execute([$PROJ]);
            $pdo->prepare("INSERT INTO $tbl (project_id, name, sort, active) VALUES (?,?,?,1)")->execute([$PROJ, $name, (int)$mx->fetchColumn() + 1]);
            json_out(['ok' => true, 'id' => (int)$pdo->lastInsertId()]);
        }
        $id = (int)($in['id'] ?? 0);
        if (!$id) fail('bad', 'Нет id');
        $ck = $pdo->prepare("SELECT id FROM $tbl WHERE id=? AND project_id=?"); $ck->execute([$id, $PROJ]);
        if (!$ck->fetch()) fail('forbidden', 'Запись не из этого проекта', 403);
        if ($action === 'rename') {
            $name = trim((string)($in['name'] ?? ''));
            if ($name === '') fail('bad', 'Нужно название');
            $pdo->beginTransaction();
            $old=$pdo->prepare("SELECT name FROM $tbl WHERE id=? AND project_id=? FOR UPDATE");
            $old->execute([$id,$PROJ]);
            $previous=$old->fetchColumn();
            if ($previous===false) fail('missing','Запись не найдена',404);
            if ($tbl==='venues') {
                if (mb_strlen($name)>160) fail('name','Слишком длинное название площадки');
                $dup=$pdo->prepare("SELECT id FROM venues WHERE project_id=? AND id<>? AND name IN (?,?) LIMIT 1");
                $dup->execute([$PROJ,$id,$previous,$name]);
                if ($dup->fetchColumn()) fail('duplicate','Названия площадок должны различаться',409);
                $pdo->prepare("UPDATE games SET location=? WHERE project_id=? AND location=? AND d>=?")
                    ->execute([$name,$PROJ,$previous,(new DateTimeImmutable('now',new DateTimeZone('Europe/Moscow')))->format('Y-m-d')]);
            } elseif ($previous!==$name) {
                $dup=$pdo->prepare("SELECT id FROM trainers WHERE project_id=? AND id<>? AND name IN (?,?) LIMIT 1");
                $dup->execute([$PROJ,$id,$previous,$name]);
                if ($dup->fetchColumn()) fail('duplicate','Имена специалистов должны различаться',409);
                $pdo->prepare("UPDATE games SET courts_label=? WHERE project_id=? AND kind='training' AND courts_label=? AND d>=?")
                    ->execute([$name,$PROJ,$previous,(new DateTimeImmutable('now',new DateTimeZone('Europe/Moscow')))->format('Y-m-d')]);
            }
            $pdo->prepare("UPDATE $tbl SET name=? WHERE id=? AND project_id=?")->execute([$name,$id,$PROJ]);
            $pdo->commit();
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
