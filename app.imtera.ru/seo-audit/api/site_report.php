<?php
/**
 * GET /api/site_report.php?id=<id>
 * Клиентская презентация по сохранённому аудиту сайта (HTML, печать в PDF).
 * Доступ только владельцу аудита. Белый лейбл берётся из config (REPORT_BRAND_*).
 */
require_once __DIR__ . '/../lib/auth.php';
require_once __DIR__ . '/../lib/db.php';
require_once __DIR__ . '/../lib/site_audit_report.php';

$cfg = app_config();
$user = auth_current_user();
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
// Техдоступ по install-токену (для проверки рендера без входа)
// Доступ по токену: отдельный ADMIN_TOKEN, иначе фолбэк на INSTALL_TOKEN (на период перехода)
$adminSecret = !empty($cfg['ADMIN_TOKEN']) ? $cfg['ADMIN_TOKEN'] : (isset($cfg['INSTALL_TOKEN']) ? $cfg['INSTALL_TOKEN'] : '');
$adminToken = (isset($_GET['token']) && $adminSecret !== '' && hash_equals((string)$adminSecret, (string)$_GET['token']));

if ((!$user && !$adminToken) || !$id) { http_response_code(403); header('Content-Type: text/plain; charset=utf-8'); echo 'Нет доступа'; exit; }

$st = db()->prepare('SELECT user_id, payload FROM site_audits WHERE id = ?');
$st->execute(array($id));
$row = $st->fetch();
if (!$row || (!$adminToken && (int)$row['user_id'] !== (int)$user['id'])) {
    http_response_code(404); header('Content-Type: text/plain; charset=utf-8'); echo 'Аудит не найден'; exit;
}

$res = json_decode($row['payload'], true);
if (!$res) { http_response_code(500); header('Content-Type: text/plain; charset=utf-8'); echo 'Повреждённый отчёт'; exit; }

$brand = array(
    'name'    => isset($cfg['REPORT_BRAND_NAME']) ? $cfg['REPORT_BRAND_NAME'] : 'AI SEO Аудит',
    'tagline' => isset($cfg['REPORT_BRAND_TAGLINE']) ? $cfg['REPORT_BRAND_TAGLINE'] : 'seo-audit-ai.ru',
);

header('Content-Type: text/html; charset=utf-8');
echo site_audit_render_html($res, $brand);
