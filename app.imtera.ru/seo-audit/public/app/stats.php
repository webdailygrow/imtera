<?php
/**
 * Раздел «Аналитика» внутри ЛК: дашборд по использованию страницы аудитов.
 * Доступ по сессии и только для внутреннего админ-аккаунта (otchetimtera).
 * Сам дашборд рисует admin/stats.php — здесь только гейт доступа.
 */
require_once __DIR__ . '/../lib/auth.php';
$cfg  = app_config();
$user = auth_current_user();
if (!$user) { header('Location: /app/?login=need'); exit; }
if (!is_admin_user($user)) {
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Раздел «Аналитика» доступен только администратору.';
    exit;
}
// Пропускаем токен-проверку в admin/stats.php — доступ уже подтверждён сессией админа.
$GLOBALS['SA_STATS_SESSION_OK'] = true;
require __DIR__ . '/../admin/stats.php';
