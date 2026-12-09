<?php
// РАЗОВОЕ подтверждение заявки на регистрацию. Защита токеном. После прогона файл УДАЛИТЬ.
// Активирует пользователя по логину (status pending -> active). Пароль не трогаем.
declare(strict_types=1);
require __DIR__ . '/_lib.php';

$TOKEN = 'appr-5m8Qd2Vx9Kt';
if ((string)($_GET['key'] ?? '') !== $TOKEN) { http_response_code(403); exit('forbidden'); }
header('Content-Type: text/plain; charset=utf-8');

$login = (string)($_GET['login'] ?? 'frangipani@mapsend.ru');
$pdo = db();
$s = $pdo->prepare("SELECT id, login, name, role, status FROM users WHERE login=?");
$s->execute([$login]);
$u = $s->fetch();

if (!$u) { exit("Заявка не найдена: $login. Сначала зарегистрируйтесь через форму на /admin/.\n"); }

echo "Найден: {$u['login']} · роль {$u['role']} · статус {$u['status']}\n";
if ($u['status'] === 'active') { exit("Уже активен — вход открыт.\nУДАЛИТЕ approve.php.\n"); }

$pdo->prepare("UPDATE users SET status='active' WHERE id=?")->execute([(int)$u['id']]);
echo "Готово: статус -> active. Вход открыт.\nУДАЛИТЕ approve.php с хостинга.\n";
