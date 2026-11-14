<?php
/**
 * Защищённая витрина клиентов DailyGrow (отдельный логин/пароль, НЕ общий кабинет otchetimtera).
 * Данные — статический HTML выше docroot (htdocs/crm_dash_data.html): напрямую из веба не достать.
 * Доступы — htdocs/crm_users.php: array('salt'=>..., 'users'=>array('логин'=>sha256(salt.пароль))).
 * Сессия — подписанная кука (HMAC на INTERNAL_TOKEN), срок 12 часов.
 */
$USERS_FILE = __DIR__ . '/../../crm_users.php';
$DATA_FILE  = __DIR__ . '/../../crm_dash_data.html';
$COOKIE     = 'crm_auth';
$TTL        = 12 * 3600;

header('X-Robots-Tag: noindex, nofollow');
header('Referrer-Policy: no-referrer');

$users = array('salt' => '', 'secret' => '', 'users' => array());
if (is_file($USERS_FILE)) { $u = include $USERS_FILE; if (is_array($u)) $users = $u + $users; }
// Секрет для подписи куки — из файла доступов (самодостаточно, не зависит от конфига приложения).
$secret = isset($users['secret']) ? (string)$users['secret'] : '';

function crm_sign($login, $exp, $secret) {
    return hash_hmac('sha256', $login . '.' . $exp, $secret);
}
function crm_set_cookie($login, $secret, $ttl, $name) {
    $exp = time() + $ttl;
    $val = rawurlencode($login) . '.' . $exp . '.' . crm_sign($login, $exp, $secret);
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    setcookie($name, $val, array('expires' => $exp, 'path' => '/app/', 'secure' => $https,
        'httponly' => true, 'samesite' => 'Lax'));
}
function crm_check_cookie($secret, $name) {
    if (empty($_COOKIE[$name])) return null;
    $p = explode('.', $_COOKIE[$name]);
    if (count($p) !== 3) return null;
    $login = rawurldecode($p[0]); $exp = (int)$p[1]; $sig = $p[2];
    if ($exp < time()) return null;
    if (!hash_equals(crm_sign($login, $exp, $secret), $sig)) return null;
    return $login;
}

// Выход
if (isset($_GET['logout'])) {
    setcookie($COOKIE, '', array('expires' => time() - 3600, 'path' => '/app/'));
    header('Location: /app/crm.php'); exit;
}

$authed = $secret ? crm_check_cookie($secret, $COOKIE) : null;
$err = '';

// Приём формы входа
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$authed) {
    $login = isset($_POST['login']) ? trim((string)$_POST['login']) : '';
    $pass  = isset($_POST['password']) ? (string)$_POST['password'] : '';
    $salt  = isset($users['salt']) ? (string)$users['salt'] : '';
    $hash  = isset($users['users'][$login]) ? $users['users'][$login] : '';
    usleep(300000); // лёгкий троттлинг перебора
    if ($secret && $hash && hash_equals($hash, hash('sha256', $salt . $pass))) {
        crm_set_cookie($login, $secret, $TTL, $COOKIE);
        header('Location: /app/crm.php'); exit;
    }
    $err = 'Неверный логин или пароль.';
}

// Авторизован — отдаём дашборд
if ($authed) {
    if (!is_file($DATA_FILE)) {
        http_response_code(503);
        echo 'Данные ещё не загружены. Обновите позже.';
        exit;
    }
    $html = file_get_contents($DATA_FILE);
    // Вставляем тонкую панель с выходом перед </body>
    $bar = '<div style="position:fixed;top:0;right:0;z-index:9999;background:rgba(0,0,0,.6);color:#fff;'
         . 'font:12px/1 system-ui;padding:7px 12px;border-bottom-left-radius:10px">'
         . htmlspecialchars($authed) . ' · <a href="/app/crm.php?logout=1" style="color:#9cf">выйти</a></div>';
    $html = str_replace('</body>', $bar . '</body>', $html);
    header('Content-Type: text/html; charset=utf-8');
    echo $html;
    exit;
}

// Экран входа
?><!doctype html>
<html lang="ru"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<title>Витрина клиентов — вход</title>
<style>
:root{--bg:#0f1421;--card:#171d2c;--line:#2a3347;--ink:#eef1f7;--ink3:#727c92;--brand:#4b94ff}
*{box-sizing:border-box}
body{margin:0;min-height:100vh;display:flex;align-items:center;justify-content:center;background:var(--bg);color:var(--ink);font:14px/1.5 system-ui,-apple-system,Segoe UI,sans-serif}
.box{width:340px;background:var(--card);border:1px solid var(--line);border-radius:16px;padding:26px}
h1{font-size:18px;margin:0 0 4px}.m{color:var(--ink3);font-size:13px;margin:0 0 18px}
label{display:block;font-size:12px;color:var(--ink3);margin:12px 0 5px}
input{width:100%;padding:10px 12px;border:1px solid var(--line);border-radius:9px;background:#0f1421;color:var(--ink);font:inherit}
button{width:100%;margin-top:18px;padding:11px;border:0;border-radius:9px;background:var(--brand);color:#fff;font-weight:700;font-size:14px;cursor:pointer}
.err{background:rgba(220,38,38,.15);color:#ff8a8a;border-radius:8px;padding:9px 11px;font-size:13px;margin-top:14px}
</style></head><body>
<form class="box" method="post" autocomplete="off">
  <h1>Витрина клиентов</h1>
  <p class="m">Доступ только для сотрудников агентства.</p>
  <label>Логин</label><input name="login" autofocus>
  <label>Пароль</label><input name="password" type="password">
  <?php if ($err): ?><div class="err"><?= htmlspecialchars($err) ?></div><?php endif; ?>
  <button type="submit">Войти</button>
</form>
</body></html>
