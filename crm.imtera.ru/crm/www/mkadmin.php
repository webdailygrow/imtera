<?php
// РАЗОВОЕ: назначить denis@imtera.ru администратором (active+admin) и убрать демо-админа SunVolley (login=manager).
declare(strict_types=1);
require __DIR__ . '/_lib.php';
if ((string)($_GET['key'] ?? '') !== 'adm-9x4Qk7Vt2Zp') { http_response_code(403); exit('forbidden'); }
header('Content-Type: text/plain; charset=utf-8');
$pdo = db();

$n = $pdo->prepare("UPDATE users SET status='active', role='admin' WHERE login=?");
$n->execute(['denis@imtera.ru']);
echo "denis@imtera.ru → admin/active: затронуто " . $n->rowCount() . "\n";

$d = $pdo->prepare("DELETE FROM users WHERE login='manager' AND role='admin'");
$d->execute();
echo "демо-админ manager удалён: " . $d->rowCount() . "\n\n";

echo "-- users сейчас --\n";
foreach ($pdo->query("SELECT id,login,name,role,status FROM users ORDER BY id")->fetchAll() as $u) {
    echo "  #{$u['id']} {$u['login']} · {$u['role']} · {$u['status']}\n";
}
echo "\nУДАЛИТЕ mkadmin.php.\n";
