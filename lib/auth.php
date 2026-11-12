<?php
/**
 * Авторизация: серверные сессии, email magic-link, вход через Telegram.
 * Аккаунт = запись в users; способы входа — записи в identities.
 */

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/mailer.php';

// ─── СЕССИИ ──────────────────────────────────────────────────────────────────

function auth_start_session($user_id) {
    $cfg = app_config();
    $token = bin2hex(random_bytes(32));            // сырой токен → в куку
    $hash  = hash('sha256', $token);               // хэш → в БД
    $ttl   = (int) $cfg['SESSION_TTL_DAYS'] * 86400;
    $expires = date('Y-m-d H:i:s', time() + $ttl);

    $st = db()->prepare('INSERT INTO sessions (id, user_id, expires_at, last_seen, ip, user_agent) VALUES (?,?,?,NOW(),?,?)');
    $st->execute(array($hash, $user_id, $expires,
        client_ip(), isset($_SERVER['HTTP_USER_AGENT']) ? substr($_SERVER['HTTP_USER_AGENT'], 0, 255) : null));

    setcookie($cfg['SESSION_COOKIE'], $token, array(
        'expires'  => time() + $ttl,
        'path'     => '/',
        'domain'   => '.' . $cfg['APP_DOMAIN'],   // работает и на поддоменах
        'secure'   => true,
        'httponly' => true,
        'samesite' => 'Lax',
    ));
    db()->prepare('UPDATE users SET last_login_at = NOW() WHERE id = ?')->execute(array($user_id));
    return $token;
}

function auth_current_user() {
    static $cached = false;
    if ($cached !== false) return $cached;
    $cfg = app_config();
    $cookie = isset($_COOKIE[$cfg['SESSION_COOKIE']]) ? $_COOKIE[$cfg['SESSION_COOKIE']] : '';
    if (!$cookie) { $cached = null; return null; }
    $hash = hash('sha256', $cookie);
    $st = db()->prepare('SELECT u.* FROM sessions s JOIN users u ON u.id = s.user_id WHERE s.id = ? AND s.expires_at > NOW() LIMIT 1');
    $st->execute(array($hash));
    $user = $st->fetch();
    if ($user) {
        db()->prepare('UPDATE sessions SET last_seen = NOW() WHERE id = ?')->execute(array($hash));
        $cached = $user;
        return $user;
    }
    $cached = null;
    return null;
}

// Внутренний админ-аккаунт (видит раздел «Аналитика»). Список можно расширить через
// config ADMIN_EMAILS (через запятую), по умолчанию — аккаунт кабинета otchetimtera.
function is_admin_user($user) {
    if (empty($user['email'])) return false;
    $cfg = app_config();
    $list = !empty($cfg['ADMIN_EMAILS']) ? $cfg['ADMIN_EMAILS'] : 'otchetimtera@yandex.ru';
    $admins = array_filter(array_map('trim', explode(',', mb_strtolower($list))));
    return in_array(mb_strtolower($user['email']), $admins, true);
}

function auth_logout() {
    $cfg = app_config();
    $cookie = isset($_COOKIE[$cfg['SESSION_COOKIE']]) ? $_COOKIE[$cfg['SESSION_COOKIE']] : '';
    if ($cookie) {
        db()->prepare('DELETE FROM sessions WHERE id = ?')->execute(array(hash('sha256', $cookie)));
    }
    setcookie($cfg['SESSION_COOKIE'], '', array('expires' => time() - 3600, 'path' => '/', 'domain' => '.' . $cfg['APP_DOMAIN']));
}

// ─── ПОЛЬЗОВАТЕЛИ И ПРИВЯЗКИ ─────────────────────────────────────────────────

// Белый список почт: если задан ALLOWED_EMAILS, завести/пустить можно только эти адреса
// (даже при закрытой регистрации). Пустой/не задан — ограничение по ALLOWED_EMAILS не действует.
function auth_email_allowed($cfg, $email) {
    if (empty($cfg['ALLOWED_EMAILS'])) return true;
    $email = strtolower(trim((string)$email));
    $list = array_map(function ($e) { return strtolower(trim($e)); }, (array)$cfg['ALLOWED_EMAILS']);
    return $email !== '' && in_array($email, $list, true);
}

// Самовосстановление схемы привязок: в ENUM изначально не было 'yandex',
// из-за чего вход через Яндекс писался пустым значением и ломал повторный вход.
function auth_ensure_schema() {
    static $done = false;
    if ($done) return;
    $done = true;
    try { db()->exec("ALTER TABLE identities MODIFY provider ENUM('telegram','email','max','yandex') NOT NULL"); } catch (Throwable $e) {}
    // Чиним записи, где yandex когда-то сохранился пустым значением (ENUM без 'yandex')
    try { db()->exec("UPDATE identities SET provider='yandex' WHERE provider=''"); } catch (Throwable $e) {}
}

// Находим пользователя по привязке, при отсутствии — создаём.
// $email при наличии дополнительно связывает/заполняет учётку.
function auth_find_or_create($provider, $uid, $meta = array(), $email = null, $name = null) {
    $pdo = db();
    auth_ensure_schema();

    // 1. Уже есть такая привязка?
    $st = $pdo->prepare('SELECT user_id FROM identities WHERE provider = ? AND provider_uid = ? LIMIT 1');
    $st->execute(array($provider, (string)$uid));
    $row = $st->fetch();
    if ($row) {
        if ($meta) $pdo->prepare('UPDATE identities SET meta = ? WHERE provider = ? AND provider_uid = ?')
            ->execute(array(json_encode($meta, JSON_UNESCAPED_UNICODE), $provider, (string)$uid));
        return (int) $row['user_id'];
    }

    // 2. Если пришёл email и есть пользователь с таким email — привязываем к нему
    $user_id = null;
    if ($email) {
        $st = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
        $st->execute(array($email));
        $u = $st->fetch();
        if ($u) $user_id = (int) $u['id'];
    }

    // 3. Иначе создаём нового пользователя (если регистрация открыта или почта в белом списке)
    if (!$user_id) {
        $cfg = app_config();
        $regOpen = !isset($cfg['REGISTRATION_OPEN']) || $cfg['REGISTRATION_OPEN'];
        // Закрытая регистрация: заводим только адреса из белого списка (наши сотрудники).
        if (!$regOpen && !auth_email_allowed($cfg, $email)) return null;
        if (!auth_email_allowed($cfg, $email)) return null; // белый список (если задан) — жёстко
        $st = $pdo->prepare('INSERT INTO users (email, email_verified, name) VALUES (?,?,?)');
        $st->execute(array($email, $provider === 'email' ? 1 : 0, $name));
        $user_id = (int) $pdo->lastInsertId();
    } elseif ($email && $provider === 'email') {
        $pdo->prepare('UPDATE users SET email_verified = 1 WHERE id = ?')->execute(array($user_id));
    }

    // 4. Создаём привязку (идемпотентно: при коллизии уникального ключа перенаправляем на нужного пользователя)
    $pdo->prepare('INSERT INTO identities (user_id, provider, provider_uid, meta) VALUES (?,?,?,?)
        ON DUPLICATE KEY UPDATE user_id = VALUES(user_id), meta = VALUES(meta)')
        ->execute(array($user_id, $provider, (string)$uid, $meta ? json_encode($meta, JSON_UNESCAPED_UNICODE) : null));

    return $user_id;
}

// ─── EMAIL MAGIC-LINK ────────────────────────────────────────────────────────

function auth_request_magic_link($email) {
    $email = strtolower(trim($email));
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) return array('ok' => false, 'error' => 'Некорректный e-mail');

    // Белый список (если задан): шлём ссылку только разрешённым адресам
    $cfg0 = app_config();
    if (!auth_email_allowed($cfg0, $email)) {
        return array('ok' => false, 'error' => 'Доступ только для сотрудников - обратитесь к администратору.');
    }
    // Регистрация закрыта по умолчанию: ссылку шлём только существующим пользователям или
    // адресам из белого списка. Открыть можно явно через REGISTRATION_OPEN=true в config.
    $regOpen = isset($cfg0['REGISTRATION_OPEN']) ? (bool)$cfg0['REGISTRATION_OPEN'] : false;
    if (!$regOpen) {
        $st = db()->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
        $st->execute(array($email));
        if (!$st->fetch() && !auth_email_allowed($cfg0, $email)) {
            return array('ok' => false, 'error' => 'Регистрация закрыта. Доступ только для сотрудников - обратитесь к администратору.');
        }
    }

    // Антиспам: не чаще 1 письма в минуту на адрес
    $st = db()->prepare('SELECT created_at FROM magic_tokens WHERE email = ? ORDER BY id DESC LIMIT 1');
    $st->execute(array($email));
    $last = $st->fetch();
    if ($last && (time() - strtotime($last['created_at'])) < 60) {
        return array('ok' => false, 'error' => 'Письмо уже отправлено, проверьте почту');
    }

    $cfg = app_config();
    $token = bin2hex(random_bytes(32));
    $hash  = hash('sha256', $token);
    $expires = date('Y-m-d H:i:s', time() + 900); // 15 минут

    db()->prepare('INSERT INTO magic_tokens (email, token_hash, expires_at, created_ip) VALUES (?,?,?,?)')
        ->execute(array($email, $hash, $expires, client_ip()));

    $link = $cfg['APP_URL'] . '/api/auth/verify.php?token=' . $token;
    $sent = send_magic_link_email($email, $link);
    return array('ok' => (bool)$sent, 'error' => $sent ? null : 'Не удалось отправить письмо');
}

// Проверяем токен из письма, создаём сессию. Возвращает user_id или false.
function auth_verify_magic_token($token) {
    if (!$token || !ctype_xdigit($token)) return false;
    $hash = hash('sha256', $token);
    $pdo = db();
    $st = $pdo->prepare('SELECT * FROM magic_tokens WHERE token_hash = ? AND used_at IS NULL AND expires_at > NOW() LIMIT 1');
    $st->execute(array($hash));
    $row = $st->fetch();
    if (!$row) return false;

    $pdo->prepare('UPDATE magic_tokens SET used_at = NOW() WHERE id = ?')->execute(array($row['id']));
    $user_id = auth_find_or_create('email', $row['email'], array(), $row['email']);
    if (!$user_id) return false; // регистрация закрыта, нового не создаём
    auth_start_session($user_id);
    return $user_id;
}

// ─── TELEGRAM LOGIN WIDGET ───────────────────────────────────────────────────
// Проверка подписи по алгоритму Telegram: secret = SHA256(bot_token),
// hash = HMAC-SHA256(data_check_string, secret).

function auth_verify_telegram($data) {
    $cfg = app_config();
    $bot_token = $cfg['TELEGRAM_BOT_TOKEN'];
    if (!$bot_token) return false;
    if (empty($data['hash'])) return false;

    $check_hash = $data['hash'];
    $pairs = array();
    foreach ($data as $k => $v) {
        if ($k === 'hash') continue;
        $pairs[] = $k . '=' . $v;
    }
    sort($pairs);
    $data_check_string = implode("\n", $pairs);
    $secret = hash('sha256', $bot_token, true);
    $hmac = hash_hmac('sha256', $data_check_string, $secret);

    if (!hash_equals($hmac, $check_hash)) return false;
    // Защита от повторного использования старых данных (не старше 24 ч)
    if (isset($data['auth_date']) && (time() - (int)$data['auth_date']) > 86400) return false;

    $meta = array(
        'username'   => isset($data['username']) ? $data['username'] : null,
        'first_name' => isset($data['first_name']) ? $data['first_name'] : null,
        'photo_url'  => isset($data['photo_url']) ? $data['photo_url'] : null,
    );
    $name = trim((isset($data['first_name']) ? $data['first_name'] : '') . ' ' . (isset($data['last_name']) ? $data['last_name'] : ''));
    $user_id = auth_find_or_create('telegram', $data['id'], $meta, null, $name ?: null);
    if (!$user_id) return false; // регистрация закрыта, нового не создаём
    auth_start_session($user_id);
    return $user_id;
}

// Публичное представление пользователя для фронта
function auth_public_user($user) {
    if (!$user) return null;
    return array(
        'id'    => (int) $user['id'],
        'email' => $user['email'],
        'name'  => $user['name'],
        'plan'  => $user['plan'],
    );
}
