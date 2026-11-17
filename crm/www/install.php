<?php
// Одноразовая установка: таблицы + демо-данные. Доступ по ключу. После — удалить файл.
declare(strict_types=1);
require __DIR__ . '/_lib.php';

if (($_GET['key'] ?? '') !== cfg()['install_key']) { http_response_code(403); exit('forbidden'); }
header('Content-Type: text/plain; charset=utf-8');
$pdo = db();

$pdo->exec("CREATE TABLE IF NOT EXISTS courts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    project_id INT NOT NULL DEFAULT 1,
    name VARCHAR(120) NOT NULL,
    sort SMALLINT NOT NULL DEFAULT 0,
    active TINYINT NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

$pdo->exec("CREATE TABLE IF NOT EXISTS slots (
    id INT AUTO_INCREMENT PRIMARY KEY,
    project_id INT NOT NULL DEFAULT 1,
    court_id INT NOT NULL,
    d DATE NOT NULL,
    hour TINYINT NOT NULL,
    price INT NOT NULL DEFAULT 0,
    status ENUM('free','closed') NOT NULL DEFAULT 'free',
    UNIQUE KEY uniq_slot (court_id, d, hour),
    KEY idx_day (d)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

$pdo->exec("CREATE TABLE IF NOT EXISTS clients (
    id INT AUTO_INCREMENT PRIMARY KEY,
    project_id INT NOT NULL DEFAULT 1,
    name VARCHAR(120) NOT NULL DEFAULT '',
    phone VARCHAR(20) NOT NULL DEFAULT '',
    tg_id BIGINT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uniq_phone (project_id, phone)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

$pdo->exec("CREATE TABLE IF NOT EXISTS bookings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    project_id INT NOT NULL DEFAULT 1,
    court_id INT NOT NULL,
    d DATE NOT NULL,
    hour TINYINT NOT NULL,
    client_id INT NOT NULL,
    status ENUM('new','confirmed','cancelled') NOT NULL DEFAULT 'new',
    comment VARCHAR(255) NOT NULL DEFAULT '',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    confirmed_at DATETIME NULL,
    KEY idx_slot (court_id, d, hour),
    KEY idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

$pdo->exec("CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    project_id INT NOT NULL DEFAULT 1,
    login VARCHAR(60) NOT NULL,
    pass_hash VARCHAR(255) NOT NULL,
    name VARCHAR(120) NOT NULL DEFAULT '',
    role ENUM('admin','manager') NOT NULL DEFAULT 'manager',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uniq_login (login)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

echo "Таблицы созданы.\n";

// --- демо-менеджер ---
$DEMO_LOGIN = 'manager';
$DEMO_PASS  = 'sunvolley2026';
$st = $pdo->prepare("SELECT id FROM users WHERE login=?");
$st->execute([$DEMO_LOGIN]);
if (!$st->fetch()) {
    $pdo->prepare("INSERT INTO users (login, pass_hash, name, role) VALUES (?,?,?, 'admin')")
        ->execute([$DEMO_LOGIN, password_hash($DEMO_PASS, PASSWORD_DEFAULT), 'Менеджер']);
    echo "Демо-менеджер создан: логин={$DEMO_LOGIN} пароль={$DEMO_PASS} (сменить после входа)\n";
} else {
    echo "Менеджер уже есть (логин={$DEMO_LOGIN}).\n";
}

// --- корты ---
$COURTS = ['Панорамик 2','Панорамик 7','Панорамик 8','Панорамик 9','Панорамик 13','Панорамик 14','Панорамик 16','Панорамик 17','Панорамик 18'];
$have = (int)$pdo->query("SELECT COUNT(*) FROM courts")->fetchColumn();
if ($have === 0) {
    $ins = $pdo->prepare("INSERT INTO courts (name, sort) VALUES (?,?)");
    foreach ($COURTS as $i => $n) $ins->execute([$n, $i]);
    echo count($COURTS) . " кортов добавлено.\n";
} else {
    echo "Корты уже есть ($have).\n";
}
$courtIds = $pdo->query("SELECT id FROM courts ORDER BY sort")->fetchAll(PDO::FETCH_COLUMN);

// --- слоты на 14 дней, 16:00–23:00 ---
$priceFor = function (int $h): int { return ($h >= 18 && $h <= 21) ? 5000 : ($h >= 22 ? 4000 : 3300); };
$ins = $pdo->prepare("INSERT IGNORE INTO slots (court_id, d, hour, price, status) VALUES (?,?,?,?,?)");
$added = 0;
for ($day = 0; $day < 14; $day++) {
    $d = (new DateTime("+$day day"))->format('Y-m-d');
    foreach ($courtIds as $ci => $cid) {
        for ($h = 16; $h <= 23; $h++) {
            $closed = ((($day * 7) + ($ci * 3) + ($h * 5)) % 10) <= 3; // ~40% закрыто (демо-занятость)
            $ins->execute([$cid, $d, $h, $priceFor($h), $closed ? 'closed' : 'free']);
            $added += $ins->rowCount();
        }
    }
}
echo "Слотов добавлено: $added.\n";

// --- пара демо-броней на сегодня ---
$cl = $pdo->prepare("INSERT IGNORE INTO clients (name, phone) VALUES (?,?)");
$cl->execute(['Иван', '+79851112233']);
$clientId = (int)($pdo->query("SELECT id FROM clients WHERE phone='+79851112233'")->fetchColumn());
if ($clientId && $courtIds) {
    $today = (new DateTime())->format('Y-m-d');
    $bk = $pdo->prepare("INSERT INTO bookings (court_id, d, hour, client_id, status) VALUES (?,?,?,?, 'new')");
    $exists = (int)$pdo->query("SELECT COUNT(*) FROM bookings")->fetchColumn();
    if ($exists === 0) {
        $bk->execute([$courtIds[0], $today, 19, $clientId]);
        $bk->execute([$courtIds[1], $today, 20, $clientId]);
        echo "2 демо-брони добавлены.\n";
    }
}

echo "\nГотово. Откройте /admin/ и ВХОД. Затем УДАЛИТЕ install.php.\n";
