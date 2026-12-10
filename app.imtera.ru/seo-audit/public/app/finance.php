<?php
// AI Финансы внутри ЛК. Два замка:
//   1) вход в кабинет (сессия, как у остальных разделов);
//   2) отдельный логин/пароль на сам раздел (кука fin_auth, по образцу /app/crm.php).
// Страница — SPA-шелл, в который инлайном подкладывается серверный снимок данных.
require_once __DIR__ . '/../lib/auth.php';
require_once __DIR__ . '/../lib/finance.php';

// ── Замок 1: вход в кабинет ───────────────────────────────────────────────
$user = auth_current_user();
if (!$user) { header('Location: /app/?login=need'); exit; }

// ── Замок 2: отдельный пароль раздела ─────────────────────────────────────
$USERS_FILE = __DIR__ . '/../../fin_users.php';   // выше docroot, из веба не достать
$COOKIE     = 'fin_auth';
$TTL        = 12 * 3600;

header('X-Robots-Tag: noindex, nofollow');
header('Referrer-Policy: no-referrer');

$fin = array('salt' => '', 'secret' => '', 'users' => array());
if (is_file($USERS_FILE)) { $u = include $USERS_FILE; if (is_array($u)) $fin = $u + $fin; }
$secret = isset($fin['secret']) ? (string)$fin['secret'] : '';

function fin_sign($login, $exp, $secret) {
    return hash_hmac('sha256', $login . '.' . $exp, $secret);
}
function fin_set_cookie($login, $secret, $ttl, $name) {
    $exp = time() + $ttl;
    $val = rawurlencode($login) . '.' . $exp . '.' . fin_sign($login, $exp, $secret);
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    setcookie($name, $val, array('expires' => $exp, 'path' => '/app/', 'secure' => $https,
        'httponly' => true, 'samesite' => 'Lax'));
}
function fin_check_cookie($secret, $name) {
    if (empty($_COOKIE[$name])) return null;
    $p = explode('.', $_COOKIE[$name]);
    if (count($p) !== 3) return null;
    $login = rawurldecode($p[0]); $exp = (int)$p[1]; $sig = $p[2];
    if ($exp < time()) return null;
    if (!hash_equals(fin_sign($login, $exp, $secret), $sig)) return null;
    return $login;
}

// Выход из раздела (не из кабинета)
if (isset($_GET['logout'])) {
    setcookie($COOKIE, '', array('expires' => time() - 3600, 'path' => '/app/'));
    header('Location: /app/finance.php'); exit;
}

$authed = $secret ? fin_check_cookie($secret, $COOKIE) : null;
$err = '';

// Приём формы входа в раздел
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$authed) {
    $login = isset($_POST['login']) ? trim((string)$_POST['login']) : '';
    $pass  = isset($_POST['password']) ? (string)$_POST['password'] : '';
    $salt  = isset($fin['salt']) ? (string)$fin['salt'] : '';
    $hash  = isset($fin['users'][$login]) ? $fin['users'][$login] : '';
    usleep(300000); // лёгкий троттлинг перебора
    if ($secret && $hash && hash_equals($hash, hash('sha256', $salt . $pass))) {
        fin_set_cookie($login, $secret, $TTL, $COOKIE);
        header('Location: /app/finance.php'); exit;
    }
    $err = 'Неверный логин или пароль.';
}

// Не авторизован в разделе — показываем форму входа в стиле кабинета
if (!$authed) {
    header('Content-Type: text/html; charset=utf-8');
    ?><!doctype html>
<html lang="ru">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>AI Финансы — вход в раздел</title>
<link rel="icon" href="/favicon.ico">
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Manrope:wght@500;600;700;800&family=IBM+Plex+Mono:wght@500;600&display=swap">
<link rel="stylesheet" href="/assets/styles.css?v=121">
<script>(function(){try{var t=localStorage.getItem('sa_theme');if(t)document.documentElement.setAttribute('data-theme',t);}catch(e){}})();</script>
</head>
<body>
<header class="top"><div class="wrap row">
  <a class="brand" href="/" aria-label="Imtera"><img class="brand-logo logo-on-dark" src="/assets/logo-on-dark.webp" alt="Imtera" height="22"><img class="brand-logo logo-on-light" src="/assets/logo-on-light.webp" alt="Imtera" height="22"></a>
  <nav class="nav">
    <a href="/app/" class="nav-a">Кабинет</a>
    <span class="muted"><?= htmlspecialchars($user['name'] ?: $user['email'] ?: 'Аккаунт') ?></span>
  </nav>
</div></header>
<main class="wrap" style="padding-block:32px">
  <div style="max-width:420px;margin:0 auto">
    <h1 style="font-size:26px;font-weight:800">AI Финансы</h1>
    <p class="muted" style="margin-top:8px">Раздел защищён отдельным паролем. Логин и пароль — те же, что у раздела «Клиенты».</p>
    <?php if ($err): ?><div class="notice err"><?= htmlspecialchars($err) ?></div><?php endif; ?>
    <?php if (!$secret): ?><div class="notice err">Файл доступов раздела не настроен на сервере.</div><?php endif; ?>
    <form method="post" class="card" style="margin-top:18px">
      <label class="muted" style="font-size:13px">Логин</label>
      <input class="input" type="text" name="login" autocomplete="username" style="margin-top:6px" required autofocus>
      <label class="muted" style="font-size:13px;margin-top:12px;display:block">Пароль</label>
      <input class="input" type="password" name="password" autocomplete="current-password" style="margin-top:6px" required>
      <button class="btn btn-primary" type="submit" style="width:100%;margin-top:14px">Войти в раздел</button>
    </form>
  </div>
</main>
</body>
</html><?php
    exit;
}

// ── Оба замка пройдены ────────────────────────────────────────────────────
// ?app=1 — отдаём само приложение (грузится внутри iframe).
// Без параметра — страница ЛК с общей шапкой/меню, приложение внутри .wrap (как другие разделы).
if (isset($_GET['app']) && $_GET['app'] === '1') {
    $snap = fin_get_document((int)$user['id']);
    $bootstrap = json_encode(array(
        'apiBase' => '/api/finance.php',
        'version' => (int)$snap['version'],
        'doc'     => $snap['doc'],
    ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP);
    if ($bootstrap === false) $bootstrap = '{}';

    // Шелл лежит ВЫШЕ docroot (htdocs/finance.shell.html) — напрямую из веба не достать.
    $shell = @file_get_contents(__DIR__ . '/../../finance.shell.html');
    if ($shell === false) { http_response_code(500); echo 'Шелл приложения не найден'; exit; }
    $shell = str_replace(
        '/*__FIN_BOOTSTRAP__*/{}/*__END__*/',
        '/*__FIN_BOOTSTRAP__*/' . $bootstrap . '/*__END__*/',
        $shell
    );
    header('Content-Type: text/html; charset=utf-8');
    echo $shell;
    exit;
}

// Обёртка ЛК: та же шапка и меню, что на главной кабинета; приложение — в iframe шириной .wrap.
header('Content-Type: text/html; charset=utf-8');
$uname = htmlspecialchars($user['name'] ?: ($user['email'] ?: 'Аккаунт'));
?><!doctype html>
<html lang="ru">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>Финансы — Личный кабинет</title>
<link rel="icon" href="/favicon.ico">
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Manrope:wght@500;600;700;800&family=IBM+Plex+Mono:wght@500;600&display=swap">
<link rel="stylesheet" href="/assets/styles.css?v=121">
<script>(function(){try{var t=localStorage.getItem('sa_theme');if(t)document.documentElement.setAttribute('data-theme',t);}catch(e){}})();</script>
<style>
  html,body{height:100%;margin:0}
  body{overflow:hidden}
  /* main = .wrap (max-width 1320 + боковые отступы 16px => рабочая область 1288px, как у проектов),
     блочная раскладка, иначе auto-margin .wrap схлопывает iframe до интринсик-ширины */
  main.finmain{padding-block:16px;box-sizing:border-box}
  main.finmain iframe{width:100%;height:100%;border:1px solid var(--line);border-radius:14px;background:#fff;display:block}
</style>
</head>
<body>
<header class="top"><div class="wrap row">
  <a class="brand" href="/" aria-label="Imtera"><img class="brand-logo logo-on-dark" src="/assets/logo-on-dark.webp" alt="Imtera" height="22"><img class="brand-logo logo-on-light" src="/assets/logo-on-light.webp" alt="Imtera" height="22"></a>
  <nav class="nav">
    <?php if (is_admin_user($user)): ?><a href="/app/crm.php" class="nav-a">Клиенты</a><a href="/app/stats.php" class="nav-a">Аналитика</a><a href="/app/seo-kpi.php" class="nav-a">KPI SEO</a><a href="/app/direct-kpi.php" class="nav-a">KPI Директ</a><?php endif; ?>
    <a href="/app/kb.php" class="nav-a">База знаний</a>
    <?php if (is_admin_user($user)): ?><a href="/app/finance.php" class="nav-a">Финансы</a><?php endif; ?>
    <span class="muted"><?= $uname ?></span>
    <a href="#" id="logout" class="btn btn-ghost">Выйти</a>
  </nav>
</div></header>
<main class="wrap finmain">
  <iframe src="/app/finance.php?app=1" title="Финансы"></iframe>
</main>
<script>
var lo=document.getElementById('logout');
if(lo){lo.addEventListener('click',function(e){e.preventDefault();
  fetch('/api/auth/logout.php',{method:'POST',credentials:'include'}).then(function(){location.href='/';});});}
// Высота рабочей области = окно минус шапка (приложение скроллится внутри iframe)
(function(){var m=document.querySelector('main.finmain'),h=document.querySelector('header.top');
 function sz(){ if(m&&h) m.style.height=(window.innerHeight-h.offsetHeight)+'px'; }
 window.addEventListener('resize',sz); sz();})();
</script>
</body>
</html><?php
exit;
