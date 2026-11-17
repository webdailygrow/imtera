<?php
declare(strict_types=1);
require __DIR__ . '/_lib.php';
if (($_GET['key'] ?? '') !== cfg()['install_key']) { http_response_code(403); exit('forbidden'); }
header('Content-Type: text/plain; charset=utf-8');
$d = cfg()['db'];
echo "user={$d['user']}\n\n";
// разбор неоднозначных символов пароля C0Fw9N0l (0/O, l/1/I)
$cands = [
 'C0Fw9N0l','C0Fw9N01','C0Fw9N0I','C0Fw9NOl','C0Fw9NO1','C0Fw9NOI',
 'COFw9N0l','COFw9N01','COFw9N0I','COFw9NOl','COFw9NO1','COFw9NOI',
];
foreach ($cands as $p) {
    try { new PDO("mysql:host={$d['host']}", $d['user'], $p, [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]); echo "OK   -> $p\n"; }
    catch (Throwable $e) { echo "fail    $p\n"; }
}
