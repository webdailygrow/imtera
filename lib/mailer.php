<?php
/**
 * Отправка писем. MVP через PHP mail(); позже можно переключить на Rusender API
 * (у аккаунта уже используется Rusender для транзакционных писем).
 */

function send_mail($to, $subject, $html) {
    $cfg = app_config();
    $from = $cfg['MAIL_FROM'];
    $from_name = mb_encode_mimeheader($cfg['MAIL_FROM_NAME'], 'UTF-8');
    $headers = array(
        'MIME-Version: 1.0',
        'Content-Type: text/html; charset=UTF-8',
        'From: ' . $from_name . ' <' . $from . '>',
        'Reply-To: ' . $from,
        'X-Mailer: PHP/' . phpversion(),
    );
    $subj = '=?UTF-8?B?' . base64_encode($subject) . '?=';
    return @mail($to, $subj, $html, implode("\r\n", $headers));
}

function send_magic_link_email($to, $link) {
    $subject = 'Вход в SEO Audit AI';
    $html = '<div style="font-family:Arial,sans-serif;max-width:480px;margin:0 auto;padding:24px">'
        . '<h2 style="color:#141a24">Вход в SEO Audit AI</h2>'
        . '<p style="color:#54607a;font-size:15px">Нажмите кнопку, чтобы войти. Ссылка действует 15 минут и работает один раз.</p>'
        . '<p style="margin:24px 0"><a href="' . htmlspecialchars($link) . '" '
        . 'style="background:#2b4fe0;color:#fff;text-decoration:none;padding:12px 22px;border-radius:10px;font-weight:bold;display:inline-block">Войти</a></p>'
        . '<p style="color:#8a93a6;font-size:13px">Если кнопка не работает, скопируйте ссылку:<br>'
        . '<span style="word-break:break-all">' . htmlspecialchars($link) . '</span></p>'
        . '<p style="color:#8a93a6;font-size:13px">Если вы не запрашивали вход, просто игнорируйте письмо.</p>'
        . '</div>';
    return send_mail($to, $subject, $html);
}
