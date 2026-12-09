<?php
// РАЗОВАЯ миграция под мультипроектность. Защита токеном. Удалить после прогона.
// - роль superadmin; project_id у venues/trainers (общие были → проект 1 SunVolley);
// - проект Frangipani (спа-салон); раскидать пользователей; denis -> superadmin.
declare(strict_types=1);
require __DIR__ . '/_lib.php';
if ((string)($_GET['key'] ?? '') !== 'ten-6p3Qm8Wx4Rd') { http_response_code(403); exit('forbidden'); }
header('Content-Type: text/plain; charset=utf-8');
$pdo = db();
$log = fn(string $m) => print($m . "\n");
$col = function (string $t, string $c) use ($pdo): bool {
    $s = $pdo->prepare("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND COLUMN_NAME=?");
    $s->execute([$t, $c]); return (int)$s->fetchColumn() > 0;
};

// 1) роль superadmin
$pdo->exec("ALTER TABLE users MODIFY role ENUM('superadmin','admin','manager') NOT NULL DEFAULT 'manager'");
$log('users.role: + superadmin');

// 2) project_id у venues/trainers (общие записи были волейбольные → проект 1)
foreach (['venues', 'trainers'] as $t) {
    if (!$col($t, 'project_id')) {
        $pdo->exec("ALTER TABLE `$t` ADD COLUMN project_id INT NOT NULL DEFAULT 1 AFTER id");
        $log("$t.project_id: added (=1)");
    }
}

// 3) проект Frangipani (спа-салон, Подольск)
$s = $pdo->prepare("SELECT id FROM projects WHERE slug='frangipani'"); $s->execute();
$fid = $s->fetchColumn();
if (!$fid) {
    $pdo->prepare("INSERT INTO projects (name, slug) VALUES ('Frangipani','frangipani')")->execute();
    $fid = (int)$pdo->lastInsertId();
    $log("project Frangipani: created #$fid");
} else {
    $fid = (int)$fid;
    $log("project Frangipani: уже есть #$fid");
}

// 4) пользователи
$pdo->prepare("UPDATE users SET project_id=? WHERE login='frangipani@mapsend.ru'")->execute([$fid]);
$log('frangipani@mapsend.ru -> проект Frangipani');
$pdo->prepare("UPDATE users SET role='superadmin', status='active' WHERE login='denis@imtera.ru'")->execute();
$log('denis@imtera.ru -> superadmin');

$log("\n-- users --");
foreach ($pdo->query("SELECT u.login,u.role,u.status,u.project_id,p.name pn FROM users u LEFT JOIN projects p ON p.id=u.project_id ORDER BY u.id")->fetchAll() as $u) {
    $log("  {$u['login']} · {$u['role']} · {$u['status']} · проект " . ($u['pn'] ?: ('#' . $u['project_id'])));
}
$log("\n-- projects --");
foreach ($pdo->query("SELECT id,name,slug FROM projects ORDER BY id")->fetchAll() as $p) $log("  #{$p['id']} {$p['name']} ({$p['slug']})");
$log("\nГотово. УДАЛИТЕ tenant.php.");
