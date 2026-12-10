<?php
/**
 * Раздел «KPI Директ» в ЛК: свод по проектам с подключённым Яндекс.Директом.
 * Бюджет / Заявки / CPL за период + Обновления (реальные изменения специалиста в аккаунте).
 * Данные тянет /api/direct_kpi.php прогрессивно по проекту. Доступ — только админу.
 */
require_once __DIR__ . '/../lib/auth.php';
$cfg  = app_config();
$user = auth_current_user();
if (!$user) { header('Location: /app/?login=need'); exit; }
if (!is_admin_user($user)) {
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Раздел «KPI Директ» доступен только администратору.';
    exit;
}
?><!doctype html>
<html lang="ru">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>KPI Директ — Личный кабинет</title>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Manrope:wght@500;600;700;800&family=IBM+Plex+Mono:wght@500;600&display=swap">
<link rel="stylesheet" href="/assets/styles.css?v=111">
<script>(function(){try{var t=localStorage.getItem('sa_theme');if(t)document.documentElement.setAttribute('data-theme',t);}catch(e){}})();</script>
<style>
  .kpi-wrap{overflow-x:auto;border:1px solid var(--line);border-radius:14px;margin-top:4px}
  table.kpi{width:100%;border-collapse:collapse;min-width:720px}
  table.kpi th,table.kpi td{padding:12px 14px;border-bottom:1px solid var(--line);font-size:13px;text-align:left;white-space:nowrap}
  table.kpi th{opacity:.7;font-weight:600;position:sticky;top:0;background:var(--bg,#fff);user-select:none}
  table.kpi th.sortable{cursor:pointer}
  table.kpi th.sortable:hover{opacity:1}
  table.kpi th .sar{font-size:10px;opacity:.6;margin-left:3px}
  table.kpi th:first-child,table.kpi td:first-child{text-align:left}
  table.kpi tr:last-child td{border-bottom:0}
  table.kpi tbody tr:hover{background:rgba(128,128,128,.045)}
  table.kpi th .kpi-sub{opacity:.5;font-size:10px;font-weight:600;text-transform:uppercase;letter-spacing:.03em;display:block;margin-top:1px}
  table.kpi th.grp{text-align:center;border-bottom:1px solid var(--line);border-left:1px solid var(--line)}
  table.kpi th.workcol{border-left:1px solid var(--line)}
  table.kpi .subhead th{font-size:10px;opacity:.6;font-weight:600;padding-top:4px;padding-bottom:8px}
  table.kpi .subhead th:nth-child(2n+1){border-left:1px solid var(--line)}
  table.kpi tbody td:nth-child(2),table.kpi tbody td:nth-child(4),table.kpi tbody td:nth-child(6),table.kpi tbody td:nth-child(8),table.kpi tbody td:nth-child(9){border-left:1px solid var(--line)}
  /* Без режима «Оплата» столбцы фиксированной ширины: три группы (Бюджет/Заявки/CPL) ровно одинаковые */
  table.kpi:not(.bonus-on){table-layout:fixed}
  table.kpi:not(.bonus-on) thead tr:first-child>th:first-child{width:20%}
  table.kpi:not(.bonus-on) .subhead th:nth-child(odd){width:15%}
  table.kpi:not(.bonus-on) .subhead th:nth-child(even){width:9%}
  table.kpi td.dcol{font-size:12px;padding-left:8px;padding-right:8px;white-space:nowrap;font-variant-numeric:tabular-nums}
  table.kpi td.dcol .dv{opacity:.65;font-weight:600;margin-right:3px}
  .kpi-kv{font-weight:700;font-variant-numeric:tabular-nums;font-size:14px}
  .kpi-kb{font-size:11px;opacity:.6;margin-top:3px;white-space:nowrap;font-variant-numeric:tabular-nums}
  .kpi-pn{font-weight:700}
  a.kpi-pn{color:inherit;text-decoration:none;border-bottom:1px solid transparent}
  a.kpi-pn:hover{border-bottom-color:currentColor}
  .kpi-pd{opacity:.55;font-size:11px;font-weight:500;margin-top:2px}
  .kpi-pb{opacity:.6;font-size:11px;font-weight:600;margin-top:3px;font-variant-numeric:tabular-nums}
  .kpi-pb-low{color:#e0a052;opacity:1}
  a.kpi-cfg{color:var(--accent,#2a7de1);font-size:11px;font-weight:600;cursor:pointer;text-decoration:none;border-bottom:1px dashed currentColor}
  a.kpi-cfg:hover{opacity:.8}
  a.kpi-recplan{color:inherit;font-weight:800;font-size:15px;font-variant-numeric:tabular-nums;cursor:pointer;text-decoration:none;border-bottom:1px dashed var(--accent,#2a7de1)}
  a.kpi-recplan:hover{color:var(--accent,#2a7de1)}
  a.kpi-hist{color:inherit;cursor:pointer;text-decoration:none;border-bottom:1px dashed var(--accent,#2a7de1)}
  a.kpi-hist:hover{color:var(--accent,#2a7de1)}
  table.kpi-hist-tbl{width:100%;border-collapse:collapse;font-size:12px}
  table.kpi-hist-tbl th,table.kpi-hist-tbl td{text-align:left;padding:6px 10px;border-bottom:1px solid var(--line);white-space:nowrap}
  table.kpi-hist-tbl th{opacity:.6;font-weight:600;position:sticky;top:0;background:var(--bg,#fff)}
  table.kpi-hist-tbl td:last-child{white-space:normal;max-width:360px}
  .hist-add{color:var(--good,#3bbd6a)}.hist-upd{color:#2a7de1}.hist-rem{color:#e5484d}
  .d-up{color:var(--good,#3bbd6a);font-weight:700}
  .d-dn{color:#e5484d;font-weight:700}
  .d-neu{opacity:.55;font-weight:700}
  .d-zero{opacity:.45}
  .kpi-dash{opacity:.35}
  .kpi-reconn{color:#e0a052;font-size:12px}
  .kpi-skel{display:inline-block;width:40px;height:11px;border-radius:5px;background:rgba(128,128,128,.16);animation:kpipulse 1.2s ease-in-out infinite}
  @keyframes kpipulse{0%,100%{opacity:.4}50%{opacity:.85}}
  .kpi-del{border:0;background:none;color:inherit;opacity:.35;cursor:pointer;font-size:14px;line-height:1;padding:4px;border-radius:6px}
  .kpi-del:hover{opacity:1;color:#e5484d;background:rgba(229,72,77,.1)}
  .kpi-addbox{border:1px solid var(--line);border-radius:12px;padding:12px 14px;margin:6px 0 2px;background:rgba(128,128,128,.04)}
  .kpi-addbox select{font:inherit;color:inherit;border:1px solid var(--line);border-radius:9px;padding:8px 10px;background:var(--bg,#fff);max-width:340px}
  .upd-big{font-weight:800;font-variant-numeric:tabular-nums;font-size:15px}
  .upd-zero{color:inherit}
  .upd-warn{color:#e0a052;font-size:11px}
  /* Колонка «Премия» и строка-итог — показываются только когда включён режим премии */
  table.kpi .bonus-col{display:none}
  table.kpi.bonus-on .bonus-col{display:table-cell}
  table.kpi tfoot{display:none}
  table.kpi.bonus-on tfoot{display:table-footer-group}
  table.kpi tfoot td{border-top:2px solid var(--line);padding:12px 14px}
  .bon-big{font-weight:800;font-variant-numeric:tabular-nums;font-size:15px}
  .bon-l3{color:var(--good,#3bbd6a)}
  .bon-no{opacity:.5;font-size:11px;font-weight:600}
  .bon-kb{font-size:11px;opacity:.6;margin-top:3px;white-space:nowrap;font-variant-numeric:tabular-nums}
  .kpi-bonusbox label{font-size:12px;opacity:.75;display:inline-flex;flex-direction:column;gap:3px}
  .kpi-bonusbox input{font:inherit;color:inherit;border:1px solid var(--line);border-radius:9px;padding:7px 9px;background:var(--bg,#fff);width:120px}
  .kpi-info{border:1px solid var(--line);border-radius:12px;padding:14px 18px;margin-top:18px;font-size:13px;line-height:1.6}
  .kpi-info h3{margin:0 0 8px;font-size:15px;font-weight:800}
  .kpi-info ul{margin:8px 0;padding-left:18px}
  .kpi-info li{margin:5px 0}
  .kpi-info p{margin:7px 0;opacity:.85}
</style>
</head>
<body>
<header class="top"><div class="wrap row">
  <a class="brand" href="/" aria-label="Imtera"><img class="brand-logo logo-on-dark" src="/assets/logo-on-dark.webp" alt="Imtera" height="22"><img class="brand-logo logo-on-light" src="/assets/logo-on-light.webp" alt="Imtera" height="22"></a>
  <nav class="nav">
    <a href="/app/crm.php" class="nav-a">Клиенты</a><a href="/app/stats.php" class="nav-a">Аналитика</a>
    <a href="/app/seo-kpi.php" class="nav-a">KPI SEO</a>
    <a href="/app/direct-kpi.php" class="nav-a">KPI Директ</a>
    <a href="/app/kb.php" class="nav-a">База знаний</a>
    <span class="muted"><?= htmlspecialchars($user['name'] ?: $user['email'] ?: 'Аккаунт') ?></span>
    <a href="#" id="logout" class="btn btn-ghost">Выйти</a>
  </nav>
</div></header>

<main class="wrap" style="padding-block:32px">
  <h1 style="font-size:26px;font-weight:800;margin:0">KPI Директ</h1>
  <div class="muted" style="font-size:13px;margin-top:4px">Период <b id="kpiMonth">—</b><span id="kpiTotalWrap" style="display:none"> · Оплата всего: <b id="kpiTotal" style="color:var(--accent,#2a7de1)">—</b></span></div>

  <div class="an-filters" style="margin:16px 0 4px">
    <select id="kpiPeriod" class="an-select">
      <option value="today">Сегодня</option>
      <option value="yesterday">Вчера</option>
      <option value="7">7 дней</option>
      <option value="30" selected>30 дней</option>
      <option value="90">90 дней</option>
      <option value="365">365 дней</option>
      <option value="custom">Произвольный</option>
    </select>
    <select id="kpiMonthSel" class="an-select" title="Быстрый выбор месяца"><option value="">— месяц —</option></select>
    <span id="kpiCustom" class="an-custom" style="display:none"><input type="date" id="kpiFrom" class="an-date"><input type="date" id="kpiTo" class="an-date"><button class="btn btn-primary mini" id="kpiApply" type="button">Ок</button></span>
    <button id="kpiAdd" class="btn btn-ghost mini" type="button">+ Проект</button>
    <button id="kpiRefresh" class="btn btn-ghost mini" type="button">Обновить</button>
    <button id="kpiBonus" class="btn btn-ghost mini" type="button">Оплата</button>
  </div>

  <div id="kpiAddBox" class="kpi-addbox" style="display:none"></div>
  <div id="kpiBonusBox" class="kpi-addbox" style="display:none"></div>

  <div class="kpi-wrap">
    <table class="kpi">
      <thead>
        <tr>
          <th class="sortable" rowspan="2" data-sort="name">Проект<span class="sar"></span></th>
          <th class="grp" colspan="2">Бюджет<span class="kpi-sub">расход</span></th>
          <th class="grp" colspan="2">Заявки<span class="kpi-sub">целевые, по целям</span></th>
          <th class="grp" colspan="2">CPL<span class="kpi-sub">цена заявки</span></th>
          <th class="bonus-col sortable workcol" rowspan="2" data-sort="bonus" title="Оплата за проект: пропорция выполнения плана (сумма × факт/план)">Оплата<span class="kpi-sub">за проект</span><span class="sar"></span></th>
          <th class="bonus-col workcol" rowspan="2" title="План и факт за выбранный месяц. Снизу — рекомендованный план на следующий месяц (клик применяет)">План / факт<span class="kpi-sub">+ рекоменд.</span></th>
          <th rowspan="2"></th>
        </tr>
        <tr class="subhead">
          <th class="sortable" data-sort="budget">за период<span class="sar"></span></th><th title="К предыдущему такому же отрезку">M</th>
          <th class="sortable" data-sort="leads">за период<span class="sar"></span></th><th title="К предыдущему такому же отрезку">M</th>
          <th class="sortable" data-sort="cpl">за период<span class="sar"></span></th><th title="К предыдущему такому же отрезку">M</th>
        </tr>
      </thead>
      <tbody id="kpiBody">
        <tr><td colspan="10" style="text-align:center;opacity:.6;padding:22px">Загрузка…</td></tr>
      </tbody>
      <tfoot id="kpiFoot">
        <tr>
          <td colspan="7" style="text-align:right;font-weight:700">Итого за месяц</td>
          <td class="num" id="kpiFootTotal" style="font-weight:800;font-size:15px;color:var(--accent,#2a7de1)">—</td>
          <td></td><td></td>
        </tr>
      </tfoot>
    </table>
  </div>

</main>

<script>
(function(){
  var body = document.getElementById('kpiBody');
  var monthEl = document.getElementById('kpiMonth');
  var refreshBtn = document.getElementById('kpiRefresh');
  var periodEl = document.getElementById('kpiPeriod');
  var custEl = document.getElementById('kpiCustom');
  var addBtn = document.getElementById('kpiAdd');
  var addBox = document.getElementById('kpiAddBox');
  var bonusBtn = document.getElementById('kpiBonus');
  var bonusBox = document.getElementById('kpiBonusBox');
  var table = document.querySelector('table.kpi');

  // Премия: только переключатель показа колонки. Настройки (цель, сумма) — у каждого проекта свои (с сервера).
  var BONUS = {on:false};
  try{ BONUS.on = localStorage.getItem('dkpi_bonus_on')==='1'; }catch(e){}
  function bonusSave(){ try{ localStorage.setItem('dkpi_bonus_on',BONUS.on?'1':'0'); }catch(e){} }

  var lo=document.getElementById('logout');
  if(lo) lo.addEventListener('click',function(e){ e.preventDefault(); fetch('/api/auth/logout.php',{method:'POST',credentials:'include'}).then(function(){location.href='/';}); });

  var CUSTOM={from:null,to:null};
  var MONTH=null; // выбранный месяц YYYY-MM (имеет приоритет над периодом)
  var monthSel=document.getElementById('kpiMonthSel');
  var MONTH_NAMES=['Январь','Февраль','Март','Апрель','Май','Июнь','Июль','Август','Сентябрь','Октябрь','Ноябрь','Декабрь'];
  // Заполняем список последними 15 месяцами.
  (function fillMonths(){
    if(!monthSel) return;
    var now=new Date(), html='<option value="">— месяц —</option>';
    for(var i=0;i<15;i++){
      var dt=new Date(now.getFullYear(), now.getMonth()-i, 1);
      var ym=dt.getFullYear()+'-'+('0'+(dt.getMonth()+1)).slice(-2);
      html+='<option value="'+ym+'">'+MONTH_NAMES[dt.getMonth()]+' '+dt.getFullYear()+'</option>';
    }
    monthSel.innerHTML=html;
  })();
  function period(){ return periodEl ? periodEl.value : '30'; }
  function qsPeriod(){
    if(MONTH) return 'period='+encodeURIComponent(MONTH);
    var p=period();
    if(p==='custom' && CUSTOM.from && CUSTOM.to) return 'period=custom&from='+CUSTOM.from+'&to='+CUSTOM.to;
    return 'period='+encodeURIComponent(p);
  }

  function esc(s){ var d=document.createElement('div'); d.textContent=(s===null||s===undefined)?'':s; return d.innerHTML; }
  function fmtInt(n){ if(n===null||n===undefined) return '—'; return (Math.round(n)+'').replace(/\B(?=(\d{3})+(?!\d))/g,' '); }
  function money(n){ if(n===null||n===undefined) return '—'; return fmtInt(n)+' ₽'; }
  // Процент динамики. mode: 'up_good' (заявки — рост хорошо), 'down_good' (CPL — ниже лучше),
  // 'dir' (бюджет — просто динамика: рост зелёным, падение красным), 'neutral' (без окраски).
  function pct(v, mode){
    if(v===null||v===undefined) return '<span class="kpi-dash">—</span>';
    if(v===0) return '<span class="d-zero">0%</span>';
    var cls='d-neu';
    if(mode==='up_good'||mode==='dir') cls = v>0?'d-up':'d-dn';
    else if(mode==='down_good') cls = v<0?'d-up':'d-dn';
    return '<span class="'+cls+'">'+(v>0?'+':'')+v+'%</span>';
  }
  // Ячейка динамики: абсолютное значение базы + процент. fmt: 'money' | 'int'.
  function dcell(base, p, mode, fmt){
    if(base===null||base===undefined) return '<td class="num dcol"><span class="kpi-dash">—</span></td>';
    var bv = fmt==='money' ? money(base) : fmtInt(base);
    return '<td class="num dcol"><span class="dv">'+bv+'</span> '+pct(p,mode)+'</td>';
  }
  // Две ячейки метрики: значение за период + M (сравнение с предыдущим месяцем). Параметры yoy/yoyAbs не используются.
  function cell3(valHtml, mom, yoy, prev, yoyAbs, mode, fmt){
    return '<td class="num"><span class="kpi-kv">'+valHtml+'</span></td>'+dcell(prev,mom,mode,fmt);
  }
  function dash3(txt){ return '<td class="num"><span class="kpi-dash">'+txt+'</span></td><td class="num dcol"></td>'; }
  function skel3(){ return '<td class="num"><span class="kpi-skel"></span></td><td class="num dcol"></td>'; }

  var projects = [];
  var ROWS = {};
  var SORT = {key:null, dir:null};

  function sortVal(p){
    var d=ROWS[p.id];
    if(SORT.key==='name') return (p.name||'').toLowerCase();
    if(!d||!d.ok||d.linked===false||d.error) return -Infinity;
    if(SORT.key==='budget') return d.budget?d.budget.value:-Infinity;
    if(SORT.key==='leads')  return d.leads?d.leads.value:-Infinity;
    if(SORT.key==='cpl')    return (d.cpl&&d.cpl.value!=null)?d.cpl.value:-Infinity;
    if(SORT.key==='bonus')  { var cb=computeBonus(p, d); return (cb&&!cb.unset)?cb.total:-Infinity; }
    return 0;
  }
  function ordered(){
    if(!SORT.key || !SORT.dir) return projects.slice();
    var arr=projects.slice();
    arr.sort(function(a,b){
      var va=sortVal(a), vb=sortVal(b), r;
      if(typeof va==='string'||typeof vb==='string') r=(''+va).localeCompare(''+vb);
      else r=va-vb;
      return SORT.dir==='asc'?r:-r;
    });
    return arr;
  }

  // Расчёт оплаты по проекту: план по заявкам + фикс-оплата за них, пропорционально выполнению плана.
  // Оплата = сумма × факт/план. Без премии за рост и без штрафа — только выполнение плана.
  function computeBonus(p, d){
    if(!d||!d.ok||d.linked===false||d.error||!d.leads) return null;
    var target=+(p.target||0), sum=+(p.sum||0);
    if(target<=0||sum<=0) return {unset:true};
    var actual=d.leads.value||0;
    var total=sum*(actual/target);              // пропорция выполнения плана
    return {unset:false, target:target, sum:sum, actual:actual, hit:actual>=target,
      total:Math.round(total)};
  }
  function bonusTd(p, d){
    if(!BONUS.on) return '<td class="num bonus-col"></td>';
    var cb=computeBonus(p, d);
    if(!cb) return '<td class="num bonus-col"><span class="kpi-dash">—</span></td>';
    if(cb.unset) return '<td class="num bonus-col"><a class="kpi-cfg" data-id="'+p.id+'">задать KPI</a></td>';
    var sub='<div class="bon-kb">план '+fmtInt(cb.target)+' · факт '+fmtInt(cb.actual)+(cb.hit?' ✓':'')+'</div>';
    var title='Факт/план: '+fmtInt(cb.actual)+'/'+fmtInt(cb.target)+'\nОплата = сумма × факт/план';
    return '<td class="num bonus-col" title="'+title+'"><span class="bon-big">'+money(cb.total)+'</span>'+sub+'</td>';
  }

  // Рекомендованный план на следующий месяц: подтягиваем план к факту на половину перевыполнения,
  // но не более +15% за месяц и не ниже текущего плана. Плавный рост, без резких скачков.
  function computeRec(p, d){
    var cb=computeBonus(p, d);
    if(!cb||cb.unset) return null;
    var plan=cb.target, actual=cb.actual;
    if(actual<=plan) return plan;                 // недовыполнил — планку не повышаем
    var rec=Math.min(plan + 0.5*(actual-plan), plan*1.15);
    return Math.max(plan, Math.round(rec));
  }
  function recTd(p, d){
    if(!BONUS.on) return '<td class="num bonus-col"></td>';
    var cb=computeBonus(p, d);
    if(!cb||cb.unset) return '<td class="num bonus-col"></td>';
    // План и факт за выбранный месяц
    var hitCls = cb.hit ? 'd-up' : 'd-neu';
    var pf='<span class="bon-big">'+fmtInt(cb.target)+' / <span class="'+hitCls+'">'+fmtInt(cb.actual)+'</span></span>';
    // Снизу — рекомендованный план на следующий месяц (клик применяет)
    var rec=computeRec(p, d), recHtml='';
    if(rec!=null){
      var cur=+(p.target||0);
      var up = rec>cur ? '<span class="d-up">↑ </span>' : '';
      recHtml='<div class="bon-kb"><a class="kpi-recplan" data-id="'+p.id+'" data-rec="'+rec+'" title="Принять как план на следующий месяц (сейчас '+fmtInt(cur)+')">реком. '+up+fmtInt(rec)+'</a></div>';
    }
    return '<td class="num bonus-col">'+pf+recHtml+'</td>';
  }

  function rowHtml(p){
    var d=ROWS[p.id];
    var balHtml='';
    if(d && d.balance && d.balance.amount!=null){
      var lowCls = d.balance.amount < 3000 ? ' kpi-pb-low' : '';
      balHtml='<div class="kpi-pb'+lowCls+'" title="Остаток на счёте аккаунта на сегодня">остаток '+money(d.balance.amount)+'</div>';
    }
    var cfgHtml='';
    if(BONUS.on){
      var tg=+(p.target||0), sm=+(p.sum||0);
      cfgHtml = (tg>0&&sm>0)
        ? '<div class="kpi-pd"><a class="kpi-cfg" data-id="'+p.id+'" title="Настроить KPI проекта">⚙ план '+fmtInt(tg)+' · '+fmtInt(sm)+' ₽</a></div>'
        : '<div class="kpi-pd"><a class="kpi-cfg" data-id="'+p.id+'" title="Настроить KPI проекта">⚙ задать KPI</a></div>';
    }
    var head='<td><a class="kpi-pn" href="/app/?project='+p.id+'">'+esc(p.name)+'</a>'+(p.domain?'<div class="kpi-pd">'+esc(p.domain)+'</div>':'')+balHtml+cfgHtml+'</td>';
    var del='<td style="text-align:center"><button class="kpi-del" title="Убрать из свода" data-id="'+p.id+'">✕</button></td>';
    if(d===undefined){ return '<tr data-id="'+p.id+'">'+head+skel3()+skel3()+skel3()+bonusTd(p,d)+recTd(p,d)+del+'</tr>'; }
    if(!d || !d.ok){ return '<tr data-id="'+p.id+'">'+head+'<td class="num" colspan="6"><span class="kpi-reconn">ошибка</span></td>'+bonusTd(p,d)+recTd(p,d)+del+'</tr>'; }
    if(d.linked===false){ return '<tr data-id="'+p.id+'">'+head+'<td class="num" colspan="6"><span class="kpi-dash">нет подключённого Директа</span></td>'+bonusTd(p,d)+recTd(p,d)+del+'</tr>'; }
    if(d.error==='reconnect'){ return '<tr data-id="'+p.id+'">'+head+'<td class="num" colspan="6"><span class="kpi-reconn">переподключить Директ</span></td>'+bonusTd(p,d)+recTd(p,d)+del+'</tr>'; }
    if(d.error){ return '<tr data-id="'+p.id+'">'+head+'<td class="num" colspan="6"><span class="kpi-reconn">'+esc(d.message||d.error)+'</span></td>'+bonusTd(p,d)+recTd(p,d)+del+'</tr>'; }
    var b=d.budget||{}, l=d.leads, c=d.cpl||{};
    var budget=cell3(money(b.value), b.mom, b.yoy, b.prev, b.yoyAbs, 'dir', 'money');
    var leads = l ? cell3(fmtInt(l.value), l.mom, l.yoy, l.prev, l.yoyAbs, 'up_good', 'int') : dash3('нет целей');
    var cpl = (c.value!=null) ? cell3(money(c.value), c.mom, c.yoy, c.prev, c.yoyAbs, 'down_good', 'money') : dash3('—');
    return '<tr data-id="'+p.id+'">'+head+budget+leads+cpl+bonusTd(p,d)+recTd(p,d)+del+'</tr>';
  }

  // Итоговая сумма премии по всем проектам (в шапке). Показываем только в режиме «Премия».
  function updateTotal(){
    var tw=document.getElementById('kpiTotalWrap');
    var ft=document.getElementById('kpiFootTotal');
    var tot=0, any=false;
    projects.forEach(function(p){ var cb=computeBonus(p, ROWS[p.id]); if(cb&&!cb.unset){ tot+=cb.total; any=true; } });
    if(tw){ if(BONUS.on&&any){ tw.style.display=''; document.getElementById('kpiTotal').textContent=fmtInt(tot)+' ₽'; } else tw.style.display='none'; }
    if(ft){ ft.textContent = any ? (fmtInt(tot)+' ₽') : '—'; }
  }
  function render(){
    if(table) table.classList.toggle('bonus-on', BONUS.on);
    if(!projects.length){ body.innerHTML='<tr><td colspan="10" style="text-align:center;opacity:.6;padding:22px">Список пуст. Нажмите «+ Проект», чтобы добавить проект с Директом в свод.</td></tr>'; markSort(); updateTotal(); return; }
    body.innerHTML = ordered().map(rowHtml).join('');
    body.querySelectorAll('.kpi-del').forEach(function(b){ b.addEventListener('click',function(){
      var id=b.getAttribute('data-id');
      var pn=(projects.find(function(x){return ''+x.id===''+id;})||{}).name||'проект';
      if(!confirm('Убрать «'+pn+'» из свода Директа?')) return;
      fetch('/api/direct_kpi.php',{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/json'},body:JSON.stringify({action:'remove_project',project:+id})})
        .then(function(r){return r.json();}).then(function(){ boot(false); });
    }); });
    body.querySelectorAll('.kpi-cfg').forEach(function(a){ a.addEventListener('click',function(e){ e.preventDefault(); openKpiCfg(a.getAttribute('data-id')); }); });
    body.querySelectorAll('.kpi-recplan').forEach(function(a){ a.addEventListener('click',function(e){ e.preventDefault();
      var id=a.getAttribute('data-id'), rec=parseInt(a.getAttribute('data-rec'),10);
      var p=projects.find(function(x){return ''+x.id===''+id;}); if(!p) return;
      if(!confirm('Поставить план '+rec+' для «'+p.name+'»? (сейчас '+(+(p.target||0))+')')) return;
      fetch('/api/direct_kpi.php',{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/json'},body:JSON.stringify({action:'set_kpi',project:+id,target:rec,sum:+(p.sum||0)})})
        .then(function(r){return r.json();}).then(function(){ p.target=rec; render(); });
    }); });
    markSort();
    updateTotal();
  }
  function markSort(){
    document.querySelectorAll('th.sortable').forEach(function(th){
      var ar=th.querySelector('.sar'); if(!ar) return;
      ar.textContent = (SORT.key===th.getAttribute('data-sort') && SORT.dir) ? (SORT.dir==='desc'?'▼':'▲') : '';
    });
  }

  function loadOne(p, fresh){
    return fetch('/api/direct_kpi.php?project='+p.id+'&'+qsPeriod()+(fresh?'&fresh=1':''), {credentials:'same-origin'})
      .then(function(r){ return r.json(); })
      .then(function(d){ ROWS[p.id]=d; })
      .catch(function(){ ROWS[p.id]={ok:false}; });
  }
  function loadAll(fresh){
    var i=0;
    (function next(){
      if(i>=projects.length){ refreshBtn.disabled=false; refreshBtn.textContent='Обновить'; return; }
      var p=projects[i++];
      loadOne(p, fresh).then(function(){ render(); next(); });
    })();
  }
  function boot(fresh){
    refreshBtn.disabled=true; refreshBtn.textContent='Обновляю…';
    var p=period();
    if(MONTH){ var mp=MONTH.split('-'); monthEl.textContent = MONTH_NAMES[(+mp[1])-1]+' '+mp[0]; }
    else monthEl.textContent = (p==='custom'&&CUSTOM.from&&CUSTOM.to) ? (CUSTOM.from+' … '+CUSTOM.to) : ({today:'сегодня',yesterday:'вчера','7':'7 дней','30':'30 дней','90':'90 дней','365':'365 дней'}[p]||p);
    fetch('/api/direct_kpi.php?list=1',{credentials:'same-origin'})
      .then(function(r){return r.json();})
      .then(function(d){ projects=(d&&d.projects)?d.projects:[]; ROWS={}; render(); loadAll(fresh); })
      .catch(function(){ body.innerHTML='<tr><td colspan="10" style="text-align:center;color:#e5484d;padding:22px">Не удалось загрузить список проектов.</td></tr>'; refreshBtn.disabled=false; refreshBtn.textContent='Обновить'; });
  }

  function openAdd(){
    if(addBox.style.display!=='none'){ addBox.style.display='none'; return; }
    addBox.style.display='block';
    addBox.innerHTML='<span class="muted" style="font-size:13px">Загрузка…</span>';
    fetch('/api/direct_kpi.php?candidates=1',{credentials:'same-origin'})
      .then(function(r){return r.json();}).then(function(d){
        var list=(d&&d.projects)?d.projects:[];
        if(!list.length){ addBox.innerHTML='<span class="muted" style="font-size:13px">Все проекты с Директом уже в своде.</span>'; return; }
        var opts=list.map(function(p){ return '<option value="'+p.id+'">'+esc(p.name)+(p.domain?' — '+esc(p.domain):'')+'</option>'; }).join('');
        addBox.innerHTML='<div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap"><select id="kpiAddSel">'+opts+'</select>'+
          '<button id="kpiAddOk" class="btn btn-ghost mini" type="button">Добавить в свод</button></div>';
        document.getElementById('kpiAddOk').addEventListener('click',function(){
          var id=document.getElementById('kpiAddSel').value;
          fetch('/api/direct_kpi.php',{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/json'},body:JSON.stringify({action:'add_project',project:+id})})
            .then(function(r){return r.json();}).then(function(){ addBox.style.display='none'; boot(false); });
        });
      })
      .catch(function(){ addBox.innerHTML='<span class="kpi-reconn">Не удалось загрузить список.</span>'; });
  }

  document.querySelectorAll('th.sortable').forEach(function(th){
    th.addEventListener('click',function(){
      var k=th.getAttribute('data-sort');
      if(SORT.key!==k){ SORT.key=k; SORT.dir='desc'; }
      else if(SORT.dir==='desc') SORT.dir='asc';
      else if(SORT.dir==='asc'){ SORT.key=null; SORT.dir=null; }
      else SORT.dir='desc';
      render();
    });
  });

  periodEl.addEventListener('change',function(){
    MONTH=null; if(monthSel) monthSel.value=''; // выбор периода сбрасывает месяц
    if(periodEl.value==='custom'){ custEl.style.display='inline-flex'; return; }
    custEl.style.display='none'; boot(false);
  });
  if(monthSel) monthSel.addEventListener('change',function(){
    MONTH = monthSel.value || null;
    if(MONTH){ custEl.style.display='none'; }
    boot(false);
  });
  var ap=document.getElementById('kpiApply');
  if(ap) ap.addEventListener('click',function(){
    var f=document.getElementById('kpiFrom').value, t=document.getElementById('kpiTo').value;
    if(!f||!t){ alert('Укажите обе даты'); return; }
    CUSTOM.from=f; CUSTOM.to=t; boot(false);
  });
  refreshBtn.addEventListener('click',function(){ boot(true); });
  if(addBtn) addBtn.addEventListener('click', openAdd);

  // Попроектный редактор KPI: план по заявкам и сумма (фикс-оплата за план).
  function openKpiCfg(id){
    var p=projects.find(function(x){return ''+x.id===''+id;}); if(!p) return;
    bonusBox.style.display='block';
    bonusBox.className='kpi-addbox kpi-bonusbox';
    bonusBox.innerHTML='<div style="display:flex;gap:16px;align-items:flex-end;flex-wrap:wrap">'
      +'<b style="font-size:13px;padding-bottom:7px">KPI: '+esc(p.name)+'</b>'
      +'<label>План по заявкам<input type="number" id="cfgTarget" min="0" step="1" value="'+(+(p.target||0))+'"></label>'
      +'<label>Оплата за план, ₽<input type="number" id="cfgSum" min="0" step="100" value="'+(+(p.sum||0))+'"></label>'
      +'<button id="cfgSave" class="btn btn-primary mini" type="button">Сохранить</button>'
      +'<button id="cfgCancel" class="btn btn-ghost mini" type="button">Отмена</button></div>';
    document.getElementById('cfgCancel').addEventListener('click',function(){ bonusBox.style.display='none'; });
    document.getElementById('cfgSave').addEventListener('click',function(){
      var t=parseInt(document.getElementById('cfgTarget').value,10); if(isNaN(t)||t<0) t=0;
      var s=parseFloat(document.getElementById('cfgSum').value); if(isNaN(s)||s<0) s=0;
      fetch('/api/direct_kpi.php',{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/json'},body:JSON.stringify({action:'set_kpi',project:+id,target:t,sum:s})})
        .then(function(r){return r.json();}).then(function(){ p.target=t; p.sum=s; bonusBox.style.display='none'; render(); });
    });
  }
  function currentMonth(){ var n=new Date(); return n.getFullYear()+'-'+('0'+(n.getMonth()+1)).slice(-2); }
  if(bonusBtn){
    if(BONUS.on) bonusBtn.classList.add('btn-primary');
    bonusBtn.addEventListener('click',function(){
      BONUS.on=!BONUS.on; bonusSave();
      bonusBtn.classList.toggle('btn-primary', BONUS.on);
      if(BONUS.on){
        // Включили премию — автоматически показываем текущий месяц.
        MONTH=currentMonth(); if(monthSel) monthSel.value=MONTH; custEl.style.display='none';
        boot(false);
      } else {
        bonusBox.style.display='none';
        render();
      }
    });
  }

  // При загрузке с уже включённой премией — сразу текущий месяц.
  if(BONUS.on){ MONTH=currentMonth(); if(monthSel) monthSel.value=MONTH; }
  boot(false);
})();
</script>
</body>
</html>
