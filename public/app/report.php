<?php
/**
 * PDF-отчёт по проекту (печатно-оптимизированная страница).
 * Собирает наши данные: позиции + динамика, ИИ-советы, AI-видимость, история аудитов.
 * Пользователь жмёт «Скачать PDF» → печать браузера в PDF. Светлая тема, A4-вёрстка.
 * URL: /app/report.php?project=<id>
 */
require_once __DIR__ . '/../lib/auth.php';
require_once __DIR__ . '/../lib/projects.php';
require_once __DIR__ . '/../lib/positions.php';
require_once __DIR__ . '/../lib/ai_advisor.php';
require_once __DIR__ . '/../lib/ai_visibility.php';

$user = auth_current_user();
if (!$user) { header('Location: /'); exit; }
$pid = isset($_GET['project']) ? (int)$_GET['project'] : 0;
$project = project_get($pid, $user['id']);
if (!$project) { http_response_code(404); echo 'Проект не найден'; exit; }

function e($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

// Данные
$domain   = $project['domain'];
$region   = pos_get_region($pid);
$posItems = pos_list($pid);
$buckets  = pos_buckets($posItems);
$series   = pos_history_series($pid);
$mem      = ai_memory_get($pid);
$aiv      = ai_vis_get($pid);

$st = db()->prepare('SELECT url, score, err_count, warn_count, ok_count, created_at FROM audits WHERE project_id = ? ORDER BY id DESC LIMIT 10');
$st->execute(array($pid));
$audits = $st->fetchAll();
$lastScore = isset($audits[0]) ? (int)$audits[0]['score'] : null;

// Названия регионов (частые)
$REG = array('225'=>'Россия','213'=>'Москва','2'=>'Санкт-Петербург','1'=>'Москва и область','10174'=>'Санкт-Петербург и область',
  '54'=>'Екатеринбург','65'=>'Новосибирск','43'=>'Казань','47'=>'Нижний Новгород','51'=>'Самара','66'=>'Омск','56'=>'Челябинск',
  '39'=>'Ростов-на-Дону','172'=>'Уфа','62'=>'Красноярск','38'=>'Краснодар','193'=>'Воронеж','15'=>'Волгоград','63'=>'Пермь',
  '11119'=>'Сочи','959'=>'Тюмень','20728'=>'Минск','187'=>'Киев','163'=>'Алматы');
$regionName = isset($REG[$region]) ? $REG[$region] : ('код '.$region);

// Инлайновый SVG-график динамики (линии Топ-10 и Топ-3)
function chart_svg($series){
    $n = count($series);
    if ($n < 2) return '';
    $W=760;$H=180;$padL=30;$padR=14;$padT=16;$padB=26;$iw=$W-$padL-$padR;$ih=$H-$padT-$padB;
    $maxV=1; foreach($series as $p){ $maxV=max($maxV,(int)$p['t10'],(int)$p['t3']); }
    $x=function($i)use($padL,$iw,$n){ return $padL + ($n==1?$iw/2:$iw*$i/($n-1)); };
    $y=function($v)use($padT,$ih,$maxV){ return $padT + $ih - $ih*($v/$maxV); };
    $line=function($key,$color)use($series,$x,$y){
        $pts=array();$dots='';
        foreach($series as $i=>$p){ $px=number_format($x($i),1,'.','');$py=number_format($y((int)$p[$key]),1,'.','');
            $pts[]="$px,$py"; $dots.='<circle cx="'.$px.'" cy="'.$py.'" r="2.6" fill="'.$color.'"/>'; }
        return '<polyline fill="none" stroke="'.$color.'" stroke-width="2" points="'.implode(' ',$pts).'"/>'.$dots;
    };
    $y0=number_format($y(0),1,'.','');$ym=number_format($y($maxV),1,'.','');
    $grid='<line x1="'.$padL.'" y1="'.$y0.'" x2="'.($W-$padR).'" y2="'.$y0.'" stroke="#e5e7eb"/>'.
          '<line x1="'.$padL.'" y1="'.$ym.'" x2="'.($W-$padR).'" y2="'.$ym.'" stroke="#e5e7eb" stroke-dasharray="3 3"/>'.
          '<text x="3" y="'.($ym+4).'" font-size="10" fill="#6b7280">'.$maxV.'</text>'.
          '<text x="3" y="'.($y0+4).'" font-size="10" fill="#6b7280">0</text>';
    $d1=substr($series[0]['date'],5);$d2=substr($series[$n-1]['date'],5);
    $xlab='<text x="'.$padL.'" y="'.($H-6).'" font-size="10" fill="#6b7280">'.e($d1).'</text>'.
          '<text x="'.($W-$padR).'" y="'.($H-6).'" font-size="10" fill="#6b7280" text-anchor="end">'.e($d2).'</text>';
    return '<svg viewBox="0 0 '.$W.' '.$H.'" width="100%">'.$grid.$line('t10','#3b74ff').$line('t3','#16a34a').$xlab.'</svg>';
}
$sc_color = function($v){ return $v<50?'#dc2626':($v<75?'#d97706':'#16a34a'); };
?><!doctype html>
<html lang="ru">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>SEO-отчёт · <?= e($domain) ?></title>
<style>
  *{box-sizing:border-box}
  body{margin:0;background:#f3f4f6;color:#111827;font-family:-apple-system,Segoe UI,Roboto,Arial,sans-serif;font-size:14px;line-height:1.5}
  .sheet{max-width:900px;margin:24px auto;background:#fff;padding:40px 44px;border-radius:12px;box-shadow:0 10px 40px -20px rgba(0,0,0,.3)}
  .toolbar{max-width:900px;margin:16px auto 0;display:flex;gap:10px;justify-content:flex-end;padding:0 8px}
  .btn{display:inline-flex;align-items:center;gap:8px;font:inherit;font-weight:600;border:1px solid #d1d5db;background:#fff;
       color:#111827;border-radius:10px;padding:9px 16px;cursor:pointer;text-decoration:none}
  .btn-primary{background:#3b74ff;border-color:#3b74ff;color:#fff}
  .rep-head{display:flex;justify-content:space-between;align-items:flex-start;border-bottom:2px solid #111827;padding-bottom:16px;margin-bottom:24px}
  .rep-title{font-size:24px;font-weight:800;margin:0}
  .rep-sub{color:#6b7280;font-size:13px;margin-top:4px}
  .rep-brand{font-weight:800;color:#3b74ff;font-size:16px}
  h2{font-size:17px;font-weight:800;margin:28px 0 12px;padding-bottom:6px;border-bottom:1px solid #e5e7eb}
  .kpis{display:grid;grid-template-columns:repeat(4,1fr);gap:12px}
  .kpi{border:1px solid #e5e7eb;border-radius:10px;padding:12px 14px}
  .kpi .l{font-size:11px;text-transform:uppercase;letter-spacing:.04em;color:#6b7280}
  .kpi .v{font-size:22px;font-weight:800;margin-top:2px}
  table{width:100%;border-collapse:collapse;margin-top:8px}
  th,td{text-align:left;padding:7px 8px;border-bottom:1px solid #eef0f2;font-size:13px}
  th{font-size:11px;text-transform:uppercase;letter-spacing:.04em;color:#6b7280}
  td.num,th.num{text-align:right}
  .badge{display:inline-block;padding:1px 8px;border-radius:20px;font-size:12px;font-weight:600}
  .b-good{background:#dcfce7;color:#16a34a}.b-bad{background:#fee2e2;color:#dc2626}
  .muted{color:#6b7280}
  ol.steps{margin:6px 0 0;padding-left:20px}ol.steps li{margin-bottom:5px}
  .sw{display:grid;grid-template-columns:1fr 1fr;gap:20px;margin-top:8px}
  .sw ul{margin:4px 0 0;padding-left:18px}
  .sum-line{font-size:13px;color:#6b7280;margin-top:2px}
  .big{font-size:22px;font-weight:800;color:#3b74ff}
  .foot{margin-top:36px;padding-top:14px;border-top:1px solid #e5e7eb;color:#9ca3af;font-size:11px;text-align:center}
  @media print{
    body{background:#fff}
    .toolbar{display:none}
    .sheet{box-shadow:none;margin:0;max-width:none;border-radius:0;padding:0}
    h2{break-after:avoid}
    table,.kpis,.sw{break-inside:avoid}
    @page{margin:16mm}
  }
</style>
</head>
<body>
<div class="toolbar">
  <a class="btn" href="/app/">← В кабинет</a>
  <button class="btn btn-primary" onclick="window.print()">Скачать PDF</button>
</div>
<div class="sheet">
  <div class="rep-head">
    <div>
      <h1 class="rep-title">SEO-отчёт: <?= e($domain) ?></h1>
      <div class="rep-sub">Регион позиций: <?= e($regionName) ?> · Сформирован: <?= e(date('d.m.Y')) ?></div>
    </div>
    <div class="rep-brand">SEO Audit AI</div>
  </div>

  <?php // Сводка
  $b=$buckets['cur']; ?>
  <h2>Ключевые показатели</h2>
  <div class="kpis">
    <div class="kpi"><div class="l">Оценка сайта</div><div class="v" style="color:<?= $lastScore!==null?$sc_color($lastScore):'#111827' ?>"><?= $lastScore!==null?e($lastScore):'—' ?></div></div>
    <div class="kpi"><div class="l">Запросов в Топ-10</div><div class="v"><?= (int)$b['t10'] ?></div></div>
    <div class="kpi"><div class="l">В Топ-3</div><div class="v"><?= (int)$b['t3'] ?></div></div>
    <div class="kpi"><div class="l">AI-видимость</div><div class="v"><?= (int)$aiv['visible'] ?>/<?= (int)$aiv['total'] ?></div></div>
  </div>

  <?php // Динамика позиций
  $chart = chart_svg($series);
  if ($chart || $posItems): ?>
  <h2>Позиции в Яндексе</h2>
  <?php if ($chart): ?><div style="border:1px solid #e5e7eb;border-radius:10px;padding:10px 12px;margin-bottom:12px">
    <div class="muted" style="font-size:12px;margin-bottom:4px">Динамика: <span style="color:#3b74ff">— в Топ-10</span> · <span style="color:#16a34a">— в Топ-3</span></div>
    <?= $chart ?>
  </div><?php endif; ?>
  <?php if ($posItems): ?>
  <table>
    <thead><tr><th>Запрос</th><th class="num">Позиция</th><th class="num">Δ</th></tr></thead>
    <tbody>
    <?php foreach (array_slice($posItems,0,25) as $it):
      $pos = $it['pos']!==null ? $it['pos'] : null;
      $delta='';
      if ($pos!==null && $it['prev']!==null){ $d=$it['prev']-$pos; $delta = $d>0?('▲ '.$d):($d<0?('▼ '.(-$d)):'0'); }
      elseif ($pos!==null && $it['prev']===null){ $delta='new'; }
    ?>
      <tr><td><?= e($it['query']) ?></td><td class="num"><?= $pos!==null?e($pos):'&gt;100' ?></td><td class="num muted"><?= e($delta) ?></td></tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  <?php endif; endif; ?>

  <?php // ИИ-советы
  if ($mem && (!empty($mem['summary']) || !empty($mem['advice']))): ?>
  <h2>Анализ ИИ и рекомендации</h2>
  <?php if (!empty($mem['summary'])): ?><p><?= e($mem['summary']) ?></p><?php endif; ?>
  <?php if (!empty($mem['advice'])): ?>
    <b>Что сделать дальше:</b>
    <ol class="steps"><?php foreach ($mem['advice'] as $a) echo '<li>'.e($a).'</li>'; ?></ol>
  <?php endif; ?>
  <?php if (!empty($mem['strengths']) || !empty($mem['weaknesses'])): ?>
    <div class="sw">
      <?php if (!empty($mem['strengths'])): ?><div><b style="color:#16a34a">Сильные стороны</b><ul><?php foreach($mem['strengths'] as $s) echo '<li>'.e($s).'</li>'; ?></ul></div><?php endif; ?>
      <?php if (!empty($mem['weaknesses'])): ?><div><b style="color:#dc2626">Слабые стороны</b><ul><?php foreach($mem['weaknesses'] as $s) echo '<li>'.e($s).'</li>'; ?></ul></div><?php endif; ?>
    </div>
  <?php endif; endif; ?>

  <?php // AI-видимость
  if ($aiv['total']): $pct=round($aiv['visible']/$aiv['total']*100); ?>
  <h2>AI-видимость бренда</h2>
  <div class="big"><?= (int)$aiv['visible'] ?> / <?= (int)$aiv['total'] ?></div>
  <div class="sum-line">запросов, где нейросеть рекомендует ваш сайт (<?= $pct ?>%)<?= $aiv['avgRank']!==null?' · среднее место: '.e($aiv['avgRank']):'' ?></div>
  <table>
    <thead><tr><th>Запрос</th><th>ИИ рекомендует</th><th class="num">Место</th></tr></thead>
    <tbody>
    <?php foreach ($aiv['items'] as $it): ?>
      <tr><td><?= e($it['query']) ?></td>
        <td><span class="badge <?= $it['mentioned']?'b-good':'b-bad' ?>"><?= $it['mentioned']?'да':'нет' ?></span></td>
        <td class="num"><?= $it['rank']!==null?('#'.e($it['rank'])):'—' ?></td></tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  <?php endif; ?>

  <?php // История аудитов
  if ($audits): ?>
  <h2>История аудитов</h2>
  <table>
    <thead><tr><th>Дата</th><th>Страница</th><th class="num">Оценка</th><th class="num">Ошибки</th><th class="num">Предупр.</th></tr></thead>
    <tbody>
    <?php foreach ($audits as $a): ?>
      <tr><td class="muted"><?= e(date('d.m.Y', strtotime($a['created_at']))) ?></td>
        <td class="muted" style="max-width:340px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap"><?= e($a['url']) ?></td>
        <td class="num" style="color:<?= $sc_color((int)$a['score']) ?>;font-weight:700"><?= (int)$a['score'] ?></td>
        <td class="num"><?= (int)$a['err_count'] ?></td>
        <td class="num"><?= (int)$a['warn_count'] ?></td></tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  <?php endif; ?>

  <div class="foot">Отчёт сформирован сервисом SEO Audit AI · seo-audit-ai.ru · <?= e(date('d.m.Y H:i')) ?></div>
</div>
</body>
</html>
