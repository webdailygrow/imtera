<?php
/**
 * Публичный просмотр Базы знаний по ссылке «Поделиться» (без входа в кабинет).
 *   /app/kb_share.php?e=<id записи>&k=<подпись>      — одна статья
 *   /app/kb_share.php?s=<раздел>&k=<подпись>         — один раздел целиком
 * Подпись считается на сервере от секрета приложения (kb_share_key). Без верной подписи 404.
 * Ссылка работает, только пока доступ включён в кабинете (кнопка-переключатель, таблица kb_shares); по умолчанию выключен.
 * По ссылке видно только то, чем поделились: одну статью или один раздел. Только чтение.
 */
require_once __DIR__ . '/../lib/kb.php';
header('X-Robots-Tag: noindex, nofollow');
header('Cache-Control: no-store');

$cfg = app_config();
$k   = isset($_GET['k']) ? (string)$_GET['k'] : '';
$eid = isset($_GET['e']) ? (int)$_GET['e'] : 0;
$sec = isset($_GET['s']) ? kb_project((string)$_GET['s']) : '';

$TYPES = array('tariff' => 'Тариф', 'case' => 'Кейс', 'objection' => 'Возражение', 'faq' => 'FAQ', 'persona' => 'Персона',
    'note' => 'Заметка', 'feature' => 'Возможность', 'howto' => 'Инструкция', 'insight' => 'Инсайт', 'anomaly' => 'Аномалия',
    'rule' => 'Правило для клиентов');

$rows = array(); $title = ''; $isSection = false;
try {
    if ($eid > 0 && kb_share_ok($cfg, 'e', $eid, $k) && kb_share_on('e', $eid)) {
        $r = kb_get($eid);
        if ($r && $r['status'] === 'active') { $rows[] = $r; $title = $r['title']; }
    } elseif ($eid === 0 && $sec !== '' && isset($_GET['s']) && kb_share_ok($cfg, 's', $sec, $k) && kb_share_on('s', $sec)) {
        $rows = kb_list($sec, '', 'active'); $title = 'База знаний: ' . $sec; $isSection = true;
    }
} catch (Exception $e) { $rows = array(); }

if (!$rows && !$isSection) {
    http_response_code(404);
    $title = 'Ссылка недействительна';
}
function h($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
// текст статьи: экранируем, ссылки делаем кликабельными, переносы строк сохраняем
function kb_body($s) {
    $t = h($s);
    $t = preg_replace('~(https?://[^\s<]+[^\s<.,;:!?)])~u', '<a href="$1" target="_blank" rel="noopener nofollow">$1</a>', $t);
    return nl2br($t);
}
?><!doctype html>
<html lang="ru">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title><?= h($title) ?></title>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Manrope:wght@500;600;700;800&display=swap">
<style>
  :root{--bg:#fff;--ink:#16181d;--ink2:#3d4350;--ink3:#9aa1ad;--line:#eceef2;--brand:#3b74ff}
  @media (prefers-color-scheme: dark){:root{--bg:#111318;--ink:#f1f2f5;--ink2:#c3c8d2;--ink3:#6f7684;--line:#23272f}}
  *{box-sizing:border-box}
  body{margin:0;background:var(--bg);color:var(--ink);font:500 16px/1.7 Manrope,system-ui,sans-serif}
  .wrap{max-width:680px;margin:0 auto;padding:56px 20px 64px}
  h1{font-size:26px;line-height:1.25;margin:0 0 6px;font-weight:800;letter-spacing:-.01em}
  .meta{color:var(--ink3);font-size:13px;margin-bottom:28px}
  .meta .price{color:var(--ink2);font-weight:700}
  .body{color:var(--ink2);overflow-wrap:anywhere}
  .body a{color:var(--brand);text-decoration:none}
  .body a:hover{text-decoration:underline}
  details{border-top:1px solid var(--line);padding:14px 0}
  details:last-of-type{border-bottom:1px solid var(--line)}
  summary{cursor:pointer;font-weight:700;list-style:none;display:flex;justify-content:space-between;gap:12px}
  summary::-webkit-details-marker{display:none}
  summary span{color:var(--ink3);font-weight:500;font-size:13px;white-space:nowrap}
  details[open] summary{margin-bottom:8px}
  .foot{color:var(--ink3);font-size:12px;margin-top:40px}
</style>
</head>
<body>
<div class="wrap">
<?php if (!$rows && !$isSection): ?>
  <h1>Ссылка не работает</h1>
  <div class="body">Доступ по этой ссылке закрыт или статья убрана. Попросите отправить ссылку ещё раз.</div>
<?php elseif ($isSection): ?>
  <h1><?= h($sec) ?></h1>
  <div class="meta">База знаний · <?= count($rows) ?> <?= count($rows) % 10 === 1 && count($rows) % 100 !== 11 ? 'запись' : 'записей' ?></div>
  <?php foreach ($rows as $r): ?>
  <details>
    <summary><?= h($r['title']) ?><span><?= h(isset($TYPES[$r['type']]) ? $TYPES[$r['type']] : $r['type']) ?><?= !empty($r['price']) ? ' · ' . h($r['price']) : '' ?></span></summary>
    <div class="body"><?= kb_body($r['body']) ?></div>
  </details>
  <?php endforeach; ?>
<?php else: $r = $rows[0]; ?>
  <h1><?= h($r['title']) ?></h1>
  <div class="meta"><?= h(isset($TYPES[$r['type']]) ? $TYPES[$r['type']] : $r['type']) ?> · <?= h($r['project']) ?><?php if (!empty($r['price'])): ?> · <span class="price"><?= h($r['price']) ?></span><?php endif; ?> · обновлено <?= h(implode('.', array_reverse(explode('-', substr((string)$r['updated_at'], 0, 10))))) ?></div>
  <div class="body"><?= kb_body($r['body']) ?></div>
<?php endif; ?>
  <div class="foot">Imtera · база знаний</div>
</div>
</body></html>
