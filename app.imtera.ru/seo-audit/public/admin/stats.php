<?php
/**
 * Админ-дашборд SEO Audit AI: статистика проверок и лидов, поиск аномалий.
 * Доступ по токену: /admin/stats.php?token=<INSTALL_TOKEN>
 */
require_once __DIR__ . '/../lib/db.php';
$cfg = app_config();

// Доступ: либо по токену (прямой вход в админку), либо из ЛК по сессии админа —
// тогда включающий файл (/app/stats.php) выставляет $SA_STATS_SESSION_OK = true.
if (empty($GLOBALS['SA_STATS_SESSION_OK'])) {
    $token = isset($_GET['token']) ? $_GET['token'] : '';
    // Админка на отдельном ADMIN_TOKEN; пока он не задан - фолбэк на INSTALL_TOKEN (без простоя)
    $adminSecret = !empty($cfg['ADMIN_TOKEN']) ? $cfg['ADMIN_TOKEN'] : (isset($cfg['INSTALL_TOKEN']) ? $cfg['INSTALL_TOKEN'] : '');
    if ($adminSecret === '' || !hash_equals((string)$adminSecret, (string)$token)) {
        http_response_code(403);
        header('Content-Type: text/plain; charset=utf-8');
        echo 'forbidden';
        exit;
    }
}

$pdo = db();
function q1($sql, $args = array()) { global $pdo; try { $s = $pdo->prepare($sql); $s->execute($args); return $s->fetchColumn(); } catch (Exception $e) { return null; } }
function qa($sql, $args = array()) { global $pdo; try { $s = $pdo->prepare($sql); $s->execute($args); return $s->fetchAll(); } catch (Exception $e) { return array(); } }

// Удаление заявки (например, тестовой). Доступно только прошедшему проверку доступа выше.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['del_src'], $_POST['del_id'])) {
    $ds = (string) $_POST['del_src']; $did = (int) $_POST['del_id'];
    try {
        if ($ds === 'seo')      { $s = $pdo->prepare("DELETE FROM audit_unlock_log WHERE id = ?"); $s->execute(array($did)); }
        elseif ($ds === 'geo')  { $s = $pdo->prepare("DELETE FROM geo_lead_log WHERE id = ?");     $s->execute(array($did)); }
    } catch (Exception $e) {}
    header('Location: ' . $_SERVER['REQUEST_URI']); exit;
}

// ── Сводка по аудитам ──
$a_total  = (int) q1("SELECT COUNT(*) FROM audits");
$a_today  = (int) q1("SELECT COUNT(*) FROM audits WHERE created_at >= CURDATE()");
$a_7d     = (int) q1("SELECT COUNT(*) FROM audits WHERE created_at > NOW() - INTERVAL 7 DAY");
$a_30d    = (int) q1("SELECT COUNT(*) FROM audits WHERE created_at > NOW() - INTERVAL 30 DAY");
$dom_30d  = (int) q1("SELECT COUNT(DISTINCT domain) FROM audits WHERE created_at > NOW() - INTERVAL 30 DAY");
$ip_today = (int) q1("SELECT COUNT(DISTINCT ip) FROM audits WHERE created_at >= CURDATE()");
$avg_30d  = q1("SELECT ROUND(AVG(score)) FROM audits WHERE created_at > NOW() - INTERVAL 30 DAY AND score IS NOT NULL");

// ── Сводка по GEO-аудитам (карточки на Яндекс Картах / 2ГИС) ──
$g_total = (int) q1("SELECT COUNT(*) FROM geo_audit_log");
$g_today = (int) q1("SELECT COUNT(*) FROM geo_audit_log WHERE created_at >= CURDATE()");
$g_7d    = (int) q1("SELECT COUNT(*) FROM geo_audit_log WHERE created_at > NOW() - INTERVAL 7 DAY");
$g_30d   = (int) q1("SELECT COUNT(*) FROM geo_audit_log WHERE created_at > NOW() - INTERVAL 30 DAY");
$g_ya    = (int) q1("SELECT COUNT(*) FROM geo_audit_log WHERE source = 'yandex'");
$g_2gis  = (int) q1("SELECT COUNT(*) FROM geo_audit_log WHERE source = '2gis'");

// ── Сводка по лидам ──
$l_total = (int) q1("SELECT COUNT(*) FROM leads_log");
$l_today = (int) q1("SELECT COUNT(*) FROM leads_log WHERE created_at >= CURDATE()");
$l_7d    = (int) q1("SELECT COUNT(*) FROM leads_log WHERE created_at > NOW() - INTERVAL 7 DAY");
$l_b24   = (int) q1("SELECT COUNT(*) FROM leads_log WHERE b24_id IS NOT NULL");

// ── Аномалии: топ IP по числу проверок за сегодня ──
$ip_top = qa("SELECT ip, COUNT(*) c FROM audits WHERE created_at >= CURDATE() AND ip IS NOT NULL GROUP BY ip ORDER BY c DESC LIMIT 12");
$ANOM_IP = 30; // порог: подозрительно много проверок с одного IP за день

// Адрес (город/регион) по IP — через уже существующий резолвер лид-магнита
require_once __DIR__ . '/../lib/lead.php';
$ip_geo = array();
foreach ($ip_top as $r) {
    $ip = isset($r['ip']) ? $r['ip'] : '';
    if ($ip !== '' && !isset($ip_geo[$ip])) $ip_geo[$ip] = lead_geo_city($ip);
}

// ── По дням (14) ──
$by_day = qa("SELECT DATE(created_at) d, COUNT(*) a, COUNT(DISTINCT domain) dom, COUNT(DISTINCT ip) ips
              FROM audits WHERE created_at > NOW() - INTERVAL 14 DAY GROUP BY DATE(created_at) ORDER BY d DESC");
$leads_by_day = array();
foreach (qa("SELECT DATE(created_at) d, COUNT(*) c FROM leads_log WHERE created_at > NOW() - INTERVAL 14 DAY GROUP BY DATE(created_at)") as $r) {
    $leads_by_day[$r['d']] = (int)$r['c'];
}
$max_day = 1; foreach ($by_day as $r) { $max_day = max($max_day, (int)$r['a']); }

// ── Топ доменов ──
$dom_top = qa("SELECT domain, COUNT(*) c, ROUND(AVG(score)) sc, MAX(created_at) last
               FROM audits WHERE domain IS NOT NULL AND domain<>'' GROUP BY domain ORDER BY c DESC LIMIT 20");

// ── Последние лиды ──
$leads_recent = qa("SELECT domain, b24_id, phones, emails, created_at FROM leads_log ORDER BY id DESC LIMIT 20");

// ── Все заявки: кто нажал «Исправить»/«Скачать» (SEO) и «Исправить» (GEO) ──
// Колонки деталей могли ещё не появиться на старой базе — безопасно доращиваем.
foreach (array(
    "ALTER TABLE audit_unlock_log ADD COLUMN kind VARCHAR(16) NULL",
    "ALTER TABLE audit_unlock_log ADD COLUMN name VARCHAR(190) NULL",
    "ALTER TABLE audit_unlock_log ADD COLUMN phone VARCHAR(40) NULL",
) as $__s) { try { $pdo->exec($__s); } catch (Exception $e) {} }
$req_seo = qa("SELECT id, kind, domain, name, email, phone, b24_id, created_at FROM audit_unlock_log ORDER BY id DESC LIMIT 60");
$req_geo = qa("SELECT id, name, email, phone, card, url, b24_id, created_at FROM geo_lead_log ORDER BY id DESC LIMIT 60");
$requests = array();
foreach ($req_seo as $r) {
    $requests[] = array('id' => $r['id'], 'src' => 'seo', 'kind' => $r['kind'], 'who' => $r['name'],
        'contact' => ($r['email'] !== '' && $r['email'] !== null) ? $r['email'] : $r['phone'],
        'obj' => $r['domain'], 'b24' => $r['b24_id'], 't' => $r['created_at']);
}
foreach ($req_geo as $r) {
    $requests[] = array('id' => $r['id'], 'src' => 'geo', 'kind' => 'fix', 'who' => $r['name'],
        'contact' => ($r['email'] !== '' && $r['email'] !== null) ? $r['email'] : $r['phone'],
        'obj' => (!empty($r['card']) ? $r['card'] : $r['url']), 'b24' => $r['b24_id'], 't' => $r['created_at']);
}
usort($requests, function ($a, $b) { return strcmp((string)$b['t'], (string)$a['t']); });
$requests = array_slice($requests, 0, 30);
$req_today_seo = (int) q1("SELECT COUNT(*) FROM audit_unlock_log WHERE created_at >= CURDATE()");
$req_today_geo = (int) q1("SELECT COUNT(*) FROM geo_lead_log WHERE created_at >= CURDATE()");

function h($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
?><!doctype html>
<html lang="ru">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>SEO Audit AI — статистика</title>
<style>
  :root{color-scheme:light}
  *{box-sizing:border-box}
  body{margin:0;background:#f4f6fb;color:#1a2540;font-family:-apple-system,Segoe UI,Roboto,Arial,sans-serif;font-size:14px}
  .wrap{max-width:1140px;margin:0 auto;padding:28px 18px 70px}
  h1{font-size:24px;margin:0 0 4px}
  .muted{color:#6b7690}
  h2{font-size:17px;margin:34px 0 12px}
  .cards{display:grid;grid-template-columns:repeat(4,1fr);gap:12px}
  @media(max-width:900px){.cards{grid-template-columns:repeat(2,1fr)}}
  .card{background:#fff;border:1px solid #e3e8f0;border-radius:12px;padding:16px 18px}
  .card .n{font-size:26px;font-weight:800}
  .card .t{color:#6b7690;font-size:12.5px;margin-top:2px}
  .card .s{color:#8a93a8;font-size:11.5px;margin-top:6px}
  table{width:100%;border-collapse:collapse;background:#fff;border:1px solid #e3e8f0;border-radius:12px;overflow:hidden}
  th,td{text-align:left;padding:9px 12px;border-bottom:1px solid #eef1f6;font-size:13px}
  th{background:#f8fafc;color:#6b7690;font-weight:600}
  tr:last-child td{border-bottom:0}
  .bar{height:8px;background:#e9eef7;border-radius:5px;overflow:hidden;min-width:60px}
  .bar span{display:block;height:100%;background:linear-gradient(90deg,#3f6aff,#22d3aa)}
  .flag{display:inline-block;background:#fde8e6;color:#d04337;font-weight:700;font-size:11px;padding:2px 8px;border-radius:100px;margin-left:8px}
  .tag{display:inline-block;font-weight:700;font-size:11px;padding:2px 9px;border-radius:100px}
  .tag-seo{background:#e6effe;color:#2f6bf0}
  .tag-geo{background:#e3f7ee;color:#1f9d57}
  .del{border:1px solid #f0c9c4;background:#fff;color:#d04337;font:inherit;font-size:12px;padding:4px 10px;border-radius:7px;cursor:pointer}
  .del:hover{background:#fde8e6}
  .ok{color:#1f9d57}
  a{color:#3f6aff}
  code{background:#f1f4fa;padding:1px 6px;border-radius:5px}
</style>
</head>
<body>
<div class="wrap">
  <h1>SEO Audit AI — статистика</h1>
  <div class="muted">Проверки и лиды лид-магнита · <?= date('d.m.Y H:i') ?></div>

  <h2>Проверки</h2>
  <div class="cards">
    <div class="card"><div class="n"><?= $a_today ?></div><div class="t">проверок сегодня</div><div class="s">за 7 дней: <?= $a_7d ?> · за 30: <?= $a_30d ?></div></div>
    <div class="card"><div class="n"><?= $a_total ?></div><div class="t">всего проверок</div><div class="s">уник. доменов за 30д: <?= $dom_30d ?></div></div>
    <div class="card"><div class="n"><?= $ip_today ?></div><div class="t">уник. IP сегодня</div><div class="s">аномалия, если на 1 IP > <?= $ANOM_IP ?> проверок</div></div>
    <div class="card"><div class="n"><?= $avg_30d !== null ? (int)$avg_30d : '—' ?></div><div class="t">средний балл (30д)</div><div class="s">из 100</div></div>
  </div>

  <h2>GEO-аудиты <span class="muted" style="font-size:13px;font-weight:400">(карточки на Яндекс Картах и 2ГИС)</span></h2>
  <div class="cards">
    <div class="card"><div class="n"><?= $g_today ?></div><div class="t">проверок карточек сегодня</div><div class="s">за 7 дней: <?= $g_7d ?> · за 30: <?= $g_30d ?></div></div>
    <div class="card"><div class="n"><?= $g_total ?></div><div class="t">всего проверок карточек</div></div>
    <div class="card"><div class="n"><?= $g_ya ?></div><div class="t">Яндекс Карты</div></div>
    <div class="card"><div class="n"><?= $g_2gis ?></div><div class="t">2ГИС</div></div>
  </div>

  <h2>Лиды в Битрикс24</h2>
  <div class="cards">
    <div class="card"><div class="n"><?= $l_today ?></div><div class="t">лидов сегодня</div><div class="s">за 7 дней: <?= $l_7d ?></div></div>
    <div class="card"><div class="n"><?= $l_total ?></div><div class="t">всего лидов (лог)</div></div>
    <div class="card"><div class="n"><?= $l_b24 ?></div><div class="t">создано в Б24</div><div class="s">остальные - дубль/мёртвый сайт</div></div>
    <div class="card"><div class="n"><?= $l_total ? round($l_b24 / max($l_total,1) * 100) : 0 ?>%</div><div class="t">доля в Б24</div></div>
  </div>

  <h2>Все заявки <span class="muted" style="font-size:13px;font-weight:400">(нажали «Исправить» / «Скачать») · сегодня SEO <?= $req_today_seo ?> · GEO <?= $req_today_geo ?></span></h2>
  <table>
    <tr><th>Тип</th><th>Действие</th><th>Имя</th><th>Контакт</th><th>Сайт / карточка</th><th>Б24</th><th>Когда</th><th></th></tr>
    <?php if (!$requests): ?><tr><td colspan="8" class="muted">Заявок пока нет.</td></tr><?php endif; ?>
    <?php foreach ($requests as $r): $isgeo = $r['src'] === 'geo';
      $kl = $r['kind'] === 'fix' ? 'Исправить' : ($r['kind'] === 'pdf' ? 'Скачать' : 'Заявка'); ?>
    <tr>
      <td><span class="tag <?= $isgeo ? 'tag-geo' : 'tag-seo' ?>"><?= $isgeo ? 'GEO' : 'SEO' ?></span></td>
      <td><?= h($kl) ?></td>
      <td><?= $r['who'] ? h($r['who']) : '<span class="muted">—</span>' ?></td>
      <td><?= $r['contact'] ? h($r['contact']) : '<span class="muted">—</span>' ?></td>
      <td><?= $r['obj'] ? h($r['obj']) : '<span class="muted">—</span>' ?></td>
      <td><?= $r['b24'] ? '#'.(int)$r['b24'] : '<span class="muted">—</span>' ?></td>
      <td class="muted"><?= h(date('d.m.Y H:i', strtotime($r['t']))) ?></td>
      <td><form method="post" action="<?= h($_SERVER['REQUEST_URI']) ?>" style="margin:0" onsubmit="return confirm('Удалить эту заявку из списка?')"><input type="hidden" name="del_src" value="<?= h($r['src']) ?>"><input type="hidden" name="del_id" value="<?= (int)$r['id'] ?>"><button type="submit" class="del">Удалить</button></form></td>
    </tr>
    <?php endforeach; ?>
  </table>

  <h2>Топ IP за сегодня <span class="muted" style="font-size:13px;font-weight:400">(поиск аномалий / абьюза)</span></h2>
  <table>
    <tr><th>IP</th><th>Адрес</th><th>Проверок сегодня</th><th></th></tr>
    <?php if (!$ip_top): ?><tr><td colspan="4" class="muted">Сегодня проверок ещё не было.</td></tr><?php endif; ?>
    <?php foreach ($ip_top as $r): $c=(int)$r['c']; $geo = isset($ip_geo[$r['ip']]) ? $ip_geo[$r['ip']] : ''; ?>
    <tr>
      <td><code><?= h($r['ip']) ?></code><?= $c > $ANOM_IP ? '<span class="flag">аномалия</span>' : '' ?></td>
      <td><?= $geo !== '' ? h($geo) : '<span class="muted">—</span>' ?></td>
      <td><?= $c ?></td>
      <td><div class="bar"><span style="width:<?= min(100, round($c / max($ANOM_IP,1) * 100)) ?>%"></span></div></td>
    </tr>
    <?php endforeach; ?>
  </table>

  <h2>По дням (14 дней)</h2>
  <table>
    <tr><th>Дата</th><th>Проверок</th><th></th><th>Доменов</th><th>IP</th><th>Лидов</th></tr>
    <?php foreach ($by_day as $r): $a=(int)$r['a']; $d=$r['d']; ?>
    <tr>
      <td><?= h(date('d.m.Y', strtotime($d))) ?></td>
      <td><?= $a ?></td>
      <td style="width:180px"><div class="bar"><span style="width:<?= round($a / $max_day * 100) ?>%"></span></div></td>
      <td><?= (int)$r['dom'] ?></td>
      <td><?= (int)$r['ips'] ?></td>
      <td><?= isset($leads_by_day[$d]) ? $leads_by_day[$d] : 0 ?></td>
    </tr>
    <?php endforeach; ?>
    <?php if (!$by_day): ?><tr><td colspan="6" class="muted">Данных пока нет.</td></tr><?php endif; ?>
  </table>

  <h2>Топ доменов (20)</h2>
  <table>
    <tr><th>Домен</th><th>Проверок</th><th>Ср. балл</th><th>Последняя</th></tr>
    <?php foreach ($dom_top as $r): ?>
    <tr>
      <td><?= h($r['domain']) ?></td>
      <td><?= (int)$r['c'] ?></td>
      <td><?= $r['sc'] !== null ? (int)$r['sc'] : '—' ?></td>
      <td class="muted"><?= h(date('d.m.Y H:i', strtotime($r['last']))) ?></td>
    </tr>
    <?php endforeach; ?>
    <?php if (!$dom_top): ?><tr><td colspan="4" class="muted">Данных пока нет.</td></tr><?php endif; ?>
  </table>

  <h2>Последние лиды (20)</h2>
  <table>
    <tr><th>Домен</th><th>Б24 ID</th><th>Телефоны</th><th>Почты</th><th>Когда</th></tr>
    <?php foreach ($leads_recent as $r): ?>
    <tr>
      <td><?= h($r['domain']) ?></td>
      <td><?= $r['b24_id'] ? '#'.(int)$r['b24_id'] : '<span class="muted">—</span>' ?></td>
      <td><?= h($r['phones']) ?: '<span class="muted">—</span>' ?></td>
      <td><?= h($r['emails']) ?: '<span class="muted">—</span>' ?></td>
      <td class="muted"><?= h(date('d.m.Y H:i', strtotime($r['created_at']))) ?></td>
    </tr>
    <?php endforeach; ?>
    <?php if (!$leads_recent): ?><tr><td colspan="5" class="muted">Лидов пока нет.</td></tr><?php endif; ?>
  </table>
</div>
</body>
</html>
