<?php
// Одноразовое создание менеджера ЛК. Доступ по ключу install_key.
// Пароль задаёт сам заказчик в форме — сервер хеширует (password_hash), в открытом виде нигде не хранится.
// После создания нужного логина — УДАЛИТЬ этот файл с хостинга.
declare(strict_types=1);
require dirname(__DIR__) . '/_lib.php';

$key = (string)($_GET['key'] ?? ($_POST['key'] ?? ''));
if ($key === '' || !hash_equals((string)cfg()['install_key'], $key)) {
    http_response_code(403);
    exit('forbidden');
}

$pdo = db();
$msg = '';
$ok = false;

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $login = trim((string)($_POST['login'] ?? ''));
    $pass  = (string)($_POST['password'] ?? '');
    $name  = trim((string)($_POST['name'] ?? '')) ?: $login;
    $role  = ($_POST['role'] ?? 'manager') === 'admin' ? 'admin' : 'manager';

    if ($login === '' || mb_strlen($login) < 3) {
        $msg = 'Логин минимум 3 символа.';
    } elseif (mb_strlen($pass) < 8) {
        $msg = 'Пароль минимум 8 символов.';
    } else {
        $st = $pdo->prepare("SELECT id FROM users WHERE login=?");
        $st->execute([$login]);
        if ($st->fetch()) {
            $msg = 'Такой логин уже есть. Выберите другой.';
        } else {
            $pdo->prepare("INSERT INTO users (login, pass_hash, name, role, project_id) VALUES (?,?,?,?,1)")
                ->execute([$login, password_hash($pass, PASSWORD_DEFAULT), $name, $role]);
            $ok = true;
            $msg = 'Готово. Менеджер «' . htmlspecialchars($login) . '» создан. Войдите на /admin/ и УДАЛИТЕ файл adduser.php с хостинга.';
        }
    }
}

header('Content-Type: text/html; charset=utf-8');
?><!doctype html>
<html lang="ru"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex"><title>Создание менеджера</title>
<style>
body{font:15px/1.5 -apple-system,Segoe UI,Roboto,Arial,sans-serif;background:#f5f6f8;color:#1c1c20;margin:0}
.box{max-width:420px;margin:48px auto;background:#fff;border:1px solid #e6e6ea;border-radius:14px;padding:24px}
h1{font-size:19px;margin:0 0 4px}.sub{color:#6b6b73;font-size:13.5px;margin-bottom:18px}
label{display:block;font-size:13px;color:#6b6b73;margin:12px 0 4px}
input,select{width:100%;box-sizing:border-box;border:1px solid #e6e6ea;border-radius:9px;padding:10px}
.btn{margin-top:18px;width:100%;background:#1c1c20;color:#fff;border:0;border-radius:10px;padding:12px;font-weight:600;cursor:pointer}
.msg{margin-top:16px;padding:10px 12px;border-radius:9px;font-size:14px}
.msg.ok{background:#e6f4ea;color:#2e7d32}.msg.err{background:#fdecea;color:#c0392b}
.note{margin-top:14px;color:#6b6b73;font-size:12px}
</style></head><body>
<div class="box">
  <h1>Создание менеджера ЛК</h1>
  <div class="sub">Пароль видите только вы — он сразу хешируется на сервере.</div>
  <?php if ($msg): ?><div class="msg <?= $ok ? 'ok' : 'err' ?>"><?= $msg ?></div><?php endif; ?>
  <?php if (!$ok): ?>
  <form method="post">
    <input type="hidden" name="key" value="<?= htmlspecialchars($key) ?>">
    <label>Логин</label>
    <input name="login" value="<?= htmlspecialchars((string)($_POST['login'] ?? 'Frangipani')) ?>" autocomplete="off" required>
    <label>Имя (как показывать в ЛК)</label>
    <input name="name" value="<?= htmlspecialchars((string)($_POST['name'] ?? '')) ?>" autocomplete="off">
    <label>Пароль (мин. 8 символов)</label>
    <input name="password" type="password" autocomplete="new-password" required>
    <label>Роль</label>
    <select name="role"><option value="admin">Администратор</option><option value="manager">Менеджер</option></select>
    <button class="btn" type="submit">Создать</button>
  </form>
  <div class="note">После создания логина удалите файл <b>adduser.php</b> с хостинга — он больше не нужен.</div>
  <?php endif; ?>
</div>
</body></html>
