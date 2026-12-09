<?php
// РАЗОВАЯ инвентаризация (только чтение). Показывает, что лежит в БД проекта. Удалить после.
declare(strict_types=1);
require __DIR__ . '/_lib.php';
if ((string)($_GET['key'] ?? '') !== 'inv-3k9Qw7Zt2Rd') { http_response_code(403); exit('forbidden'); }
header('Content-Type: text/plain; charset=utf-8');
$pdo = db();
$cnt = function (string $t) use ($pdo): int {
    try { return (int)$pdo->query("SELECT COUNT(*) FROM `$t`")->fetchColumn(); } catch (Throwable $e) { return -1; }
};
foreach (['users','projects','courts','slots','bookings','clients','games','game_registrations','venues','trainers','messages','conversations','bot_users','channels'] as $t) {
    printf("%-20s %d\n", $t, $cnt($t));
}
echo "\n-- users --\n";
foreach ($pdo->query("SELECT id,login,name,role,status FROM users ORDER BY id")->fetchAll() as $u) {
    echo "  #{$u['id']} {$u['login']} · {$u['name']} · {$u['role']} · {$u['status']}\n";
}
echo "\n-- clients (до 20) --\n";
foreach ($pdo->query("SELECT id,name,phone,tg_id,messenger FROM clients ORDER BY id LIMIT 20")->fetchAll() as $c) {
    echo "  #{$c['id']} {$c['name']} · " . ($c['phone'] ?: '—') . " · tg=" . ($c['tg_id'] ?: '—') . " · " . ($c['messenger'] ?: '—') . "\n";
}
echo "\n-- courts --\n";
foreach ($pdo->query("SELECT id,name FROM courts ORDER BY id")->fetchAll() as $c) echo "  #{$c['id']} {$c['name']}\n";
echo "\n-- games (до 10) --\n";
foreach ($pdo->query("SELECT id,d,title,kind FROM games ORDER BY d LIMIT 10")->fetchAll() as $g) echo "  #{$g['id']} {$g['d']} {$g['kind']} {$g['title']}\n";
echo "\n-- venues/trainers --\n";
foreach ($pdo->query("SELECT name FROM venues")->fetchAll() as $v) echo "  venue: {$v['name']}\n";
foreach ($pdo->query("SELECT name FROM trainers")->fetchAll() as $v) echo "  trainer: {$v['name']}\n";
