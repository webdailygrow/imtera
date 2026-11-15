<?php
/**
 * Раздел «SEO по проектам» внутри ЛК: сводная таблица по выбранным проектам.
 * Рост органики / заявок / ТОП-10 (MoM и YoY) за выбранный период. Доступ — только админу.
 * Данные тянет /api/seo_kpi.php прогрессивно по проекту (кэш на сутки, фон-обновление устаревших).
 */
require_once __DIR__ . '/../lib/auth.php';
$cfg  = app_config();
$user = auth_current_user();
if (!$user) { header('Location: /app/?login=need'); exit; }
if (!is_admin_user($user)) {
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Раздел «SEO по проектам» доступен только администратору.';
    exit;
}
?><!doctype html>
<html lang="ru">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>SEO по проектам — Личный кабинет</title>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Manrope:wght@500;600;700;800&family=IBM+Plex+Mono:wght@500;600&display=swap">
<link rel="stylesheet" href="/assets/styles.css?v=111">
<script>(function(){try{var t=localStorage.getItem('sa_theme');if(t)document.documentElement.setAttribute('data-theme',t);}catch(e){}})();</script>
<style>
  .kpi-wrap{overflow-x:auto;border:1px solid var(--line);border-radius:14px;margin-top:4px}
  table.kpi{width:100%;border-collapse:collapse;min-width:720px}
  table.kpi th,table.kpi td{padding:12px 14px;border-bottom:1px solid var(--line);font-size:13px;text-align:right;white-space:nowrap}
  table.kpi th{opacity:.7;font-weight:600;position:sticky;top:0;background:var(--bg,#fff);user-select:none}
  table.kpi th.sortable{cursor:pointer}
  table.kpi th.sortable:hover{opacity:1}
  table.kpi th .sar{font-size:10px;opacity:.6;margin-left:3px}
  table.kpi th:first-child,table.kpi td:first-child{text-align:left}
  table.kpi tr:last-child td{border-bottom:0}
  table.kpi tbody tr:hover{background:rgba(128,128,128,.045)}
  table.kpi th.grp{text-align:center;border-bottom:1px solid var(--line);border-left:1px solid var(--line)}
  table.kpi th.workcol{border-left:1px solid var(--line)}
  table.kpi .subhead th:nth-child(3n+1){border-left:1px solid var(--line)}
  table.kpi tbody td:nth-child(2),table.kpi tbody td:nth-child(5),table.kpi tbody td:nth-child(8),table.kpi tbody td:nth-child(11){border-left:1px solid var(--line)}
  .kpi-wk{font-weight:700;font-variant-numeric:tabular-nums;opacity:.6}
  .kpi-wk .pl{opacity:.5;font-weight:600}
  .kpi-wb{font-size:10px;opacity:.6;margin-top:3px;white-space:nowrap}
  .wk-red{color:#e5484d}.wk-amb{color:#e0a052}.wk-grn{color:var(--good,#3bbd6a)}
  table.kpi th.dcol,table.kpi td.dcol{font-size:12px;padding-left:8px;padding-right:8px}
  table.kpi td.dcol{cursor:default;white-space:nowrap;font-variant-numeric:tabular-nums}
  table.kpi td.dcol .dv{opacity:.65;font-weight:600;margin-right:3px}
  table.kpi td.dcol .d-up,table.kpi td.dcol .d-dn,table.kpi td.dcol .d-zero{font-size:11px}
  table.kpi .subhead th{font-size:10px;opacity:.6;font-weight:600;padding-top:4px;padding-bottom:8px}
  .kpi-kv{font-weight:700;font-variant-numeric:tabular-nums;font-size:14px}
  .kpi-kd{display:flex;gap:10px;justify-content:flex-end;margin-top:3px;font-size:11px;font-variant-numeric:tabular-nums}
  .kpi-kd .kl{opacity:.45;font-weight:600;margin-right:2px}
  .kpi-pn{font-weight:700}
  a.kpi-pn{color:inherit;text-decoration:none;border-bottom:1px solid transparent}
  a.kpi-pn:hover{border-bottom-color:currentColor}
  .kpi-pd{opacity:.55;font-size:11px;font-weight:500;margin-top:2px}
  .kpi-sub{opacity:.5;font-size:10px;font-weight:600;text-transform:uppercase;letter-spacing:.03em;display:block;margin-top:1px}
  .d-up{color:var(--good,#3bbd6a);font-weight:700}
  .d-dn{color:#e5484d;font-weight:700}
  .d-zero{opacity:.45}
  .kpi-dash{opacity:.35}
  .kpi-reconn{color:#e0a052;font-size:12px}
  .kpi-skel{display:inline-block;width:38px;height:11px;border-radius:5px;background:rgba(128,128,128,.16);animation:kpipulse 1.2s ease-in-out infinite}
  @keyframes kpipulse{0%,100%{opacity:.4}50%{opacity:.85}}
  .kpi-chk{display:inline-flex;align-items:center;gap:6px;justify-content:flex-end}
  .kpi-chk .dt{opacity:.6;font-size:11px}
  .kpi-rfr{border:0;background:none;color:inherit;opacity:.4;cursor:pointer;line-height:1;padding:2px;border-radius:6px;font-size:13px}
  .kpi-rfr:hover{opacity:1;background:rgba(128,128,128,.12)}
  .kpi-rfr.spin{animation:kpispin .8s linear infinite}
  @keyframes kpispin{to{transform:rotate(360deg)}}
  .kpi-del{border:0;background:none;color:inherit;opacity:.35;cursor:pointer;font-size:14px;line-height:1;padding:4px;border-radius:6px}
  .kpi-del:hover{opacity:1;color:#e5484d;background:rgba(229,72,77,.1)}
  .kpi-addbox{border:1px solid var(--line);border-radius:12px;padding:12px 14px;margin:6px 0 2px;background:rgba(128,128,128,.04)}
  .kpi-addbox select{font:inherit;color:inherit;border:1px solid var(--line);border-radius:9px;padding:8px 10px;background:var(--bg,#fff);max-width:340px}
</style>
</head>
<body>
<header class="top"><div class="wrap row">
  <a class="brand" href="/" aria-label="Imtera"><img class="brand-logo logo-on-dark" src="/assets/logo-on-dark.webp" alt="Imtera" height="22"><img class="brand-logo logo-on-light" src="/assets/logo-on-light.webp" alt="Imtera" height="22"></a>
  <nav class="nav">
    <a href="/app/crm.php" class="nav-a">Клиенты</a><a href="/app/stats.php" class="nav-a">Аналитика</a>
    <a href="/app/seo-kpi.php" class="nav-a">KPI SEO</a>
    <a href="/app/kb.php" class="nav-a">База знаний</a>
    <span class="muted"><?= htmlspecialchars($user['name'] ?: $user['email'] ?: 'Аккаунт') ?></span>
    <a href="#" id="logout" class="btn btn-ghost">Выйти</a>
  </nav>
</div></header>

<main class="wrap" style="padding-block:32px">
  <h1 style="font-size:26px;font-weight:800;margin:0">SEO по проектам</h1>
  <div class="muted" style="font-size:13px;margin-top:4px">Период <b id="kpiMonth">—</b></div>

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
    <span id="kpiCustom" class="an-custom" style="display:none"><input type="date" id="kpiFrom" class="an-date"><input type="date" id="kpiTo" class="an-date"><button class="btn btn-primary mini" id="kpiApply" type="button">Ок</button></span>
    <button id="kpiAdd" class="btn btn-ghost mini" type="button">+ Проект</button>
    <button id="kpiRefresh" class="btn btn-ghost mini" type="button">Обновить</button>
  </div>

  <div id="kpiAddBox" class="kpi-addbox" style="display:none"></div>

  <div class="kpi-wrap">
    <table class="kpi">
      <thead>
        <tr>
          <th class="sortable" rowspan="2" data-sort="name">Проект<span class="sar"></span></th>
          <th class="grp" colspan="3">Органика<span class="kpi-sub">визиты из поиска</span></th>
          <th class="grp" colspan="3">Заявки<span class="kpi-sub">из органики</span></th>
          <th class="grp" colspan="3">ТОП-10<span class="kpi-sub">в приоритете</span></th>
          <th class="sortable workcol" rowspan="2" data-sort="work" title="Задачи из аудита в работе по проекту.">Задачи<span class="kpi-sub">из аудита</span><span class="sar"></span></th>
          <th rowspan="2"></th>
        </tr>
        <tr class="subhead">
          <th class="sortable" data-sort="org">за период<span class="sar"></span></th><th title="К предыдущему такому же отрезку">M</th><th title="К тому же отрезку год назад">Y</th>
          <th class="sortable" data-sort="lead">за период<span class="sar"></span></th><th title="К предыдущему такому же отрезку">M</th><th title="К тому же отрезку год назад">Y</th>
          <th class="sortable" data-sort="top">за период<span class="sar"></span></th><th title="К предыдущему такому же отрезку">M</th><th title="К тому же отрезку год назад">Y</th>
        </tr>
      </thead>
      <tbody id="kpiBody">
        <tr><td colspan="12" style="text-align:center;opacity:.6;padding:22px">Загрузка…</td></tr>
      </tbody>
    </table>
  </div>

  <div class="muted" style="font-size:12px;opacity:.6;line-height:1.7;margin:14px 2px 0">
    <b>Работа</b> — факт/план по задачам из аудита за период: факт = закрытые задачи (проверка по закрытию), план = закрытые + ещё открытые; ниже — авто-сигналы работы (съёмы позиций, статьи, добавленные запросы). «нет плана» = по проекту не заведены задачи (запустите аудит). В показателях: значение за период, затем <b>M</b> (MoM) и <b>Y</b> (YoY); при наведении на процент видны абсолютные числа. Данные обновляются автоматически 1 числа каждого месяца; «Обновить» пересчитывает сразу.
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

  // Выход — как в кабинете
  var lo=document.getElementById('logout');
  if(lo) lo.addEventListener('click',function(e){ e.preventDefault(); fetch('/api/auth/logout.php',{method:'POST',credentials:'include'}).then(function(){location.href='/';}); });

  var CUSTOM={from:null,to:null};
  function period(){ return periodEl ? periodEl.value : '30'; }
  function qsPeriod(){
    var p=period();
    if(p==='custom' && CUSTOM.from && CUSTOM.to) return 'period=custom&from='+CUSTOM.from+'&to='+CUSTOM.to;
    return 'period='+encodeURIComponent(p);
  }

  function esc(s){ var d=document.createElement('div'); d.textContent=(s===null||s===undefined)?'':s; return d.innerHTML; }
  function fmtInt(n){ if(n===null||n===undefined) return '—'; return (n+'').replace(/\B(?=(\d{3})+(?!\d))/g,' '); }
  function pct(v){
    if(v===null||v===undefined) return '<span class="kpi-dash">—</span>';
    if(v===0) return '<span class="d-zero">0%</span>';
    return '<span class="'+(v>0?'d-up':'d-dn')+'">'+(v>0?'+':'')+v+'%</span>';
  }
  // Подсказка при наведении на %: абсолютные значения за период и за базу сравнения
  function tip(cur, base, lbl){ if(base===null||base===undefined) return ''; return 'период: '+fmtInt(cur)+' · '+lbl+': '+fmtInt(base); }
  // Ячейка динамики: абсолютное значение базы + процент рядом
  function dcell(base, p, lbl){
    if(base===null||base===undefined) return '<td class="num dcol"><span class="kpi-dash">—</span></td>';
    return '<td class="num dcol" title="'+lbl+': '+fmtInt(base)+'"><span class="dv">'+fmtInt(base)+'</span> '+pct(p)+'</td>';
  }
  // Три ячейки метрики: значение за период, M (пред.) и Y (год назад) — значение + динамика
  function cell3(valHtml, mom, yoy, cur, prev, yoyAbs){
    return '<td class="num kv"><b>'+valHtml+'</b></td>'+
      dcell(prev, mom, 'пред. период')+
      dcell(yoyAbs, yoy, 'год назад');
  }
  function dash3(txt){ return '<td class="num"><span class="kpi-dash">'+txt+'</span></td><td class="num dcol"></td><td class="num dcol"></td>'; }
  function skel3(){ return '<td class="num"><span class="kpi-skel"></span></td><td class="num dcol"></td><td class="num dcol"></td>'; }
  // Ячейка «Работа за период»: факт/план по задачам + авто-сигналы (съёмы, статьи, запросы)
  function wkBreak(w){
    var parts=[];
    if(w.checks)   parts.push('съёмы '+w.checks);
    if(w.articles) parts.push('статьи '+w.articles);
    if(w.queries)  parts.push('+'+w.queries+' зпр');
    return parts.length ? '<div class="kpi-wb">'+parts.join(' · ')+'</div>' : '';
  }
  function workCell(w){
    if(!w) return '<td class="num"><span class="kpi-dash">—</span></td>';
    if(!w.plan){ return '<td class="num" title="Нет задач из аудита — запустите аудит, чтобы сформировать план работ"><span class="kpi-dash">нет плана</span>'+wkBreak(w)+'</td>'; }
    var t='Задач из аудита в работе: '+w.plan+' (открытых: '+w.open+').';
    return '<td class="num" title="'+t+'"><span class="kpi-wk">'+w.plan+'</span>'+wkBreak(w)+'</td>';
  }
  function skelW(){ return '<td class="num"><span class="kpi-skel"></span></td>'; }

  var projects = [];           // [{id,name,domain}]
  var ROWS = {};               // pid -> data|null
  var SORT = {key:null, dir:null}; // dir: 'desc'|'asc'|null

  function sortVal(p){
    var d=ROWS[p.id];
    if(SORT.key==='name') return (p.name||'').toLowerCase();
    if(SORT.key==='work') return (d&&d.work)?d.work.plan:-Infinity;
    if(!d||!d.ok||d.linked===false) return -Infinity;
    if(SORT.key==='org')  return d.organic?d.organic.visits:-Infinity;
    if(SORT.key==='lead') return d.leads?(d.leads.count||0):-Infinity;
    if(SORT.key==='top')  return (d.top&&d.top.t10!=null)?d.top.t10:-Infinity;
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

  function rowHtml(p){
    var d=ROWS[p.id];
    var head='<td><a class="kpi-pn" href="/app/?project='+p.id+'">'+esc(p.name)+'</a>'+(p.domain?'<div class="kpi-pd">'+esc(p.domain)+'</div>':'')+'</td>';
    var del='<td style="text-align:center"><button class="kpi-del" title="Убрать из свода" data-id="'+p.id+'">✕</button></td>';
    if(d===undefined){ return '<tr data-id="'+p.id+'">'+head+skel3()+skel3()+skel3()+skelW()+del+'</tr>'; }
    if(!d || !d.ok){ return '<tr data-id="'+p.id+'">'+head+'<td class="num" colspan="9"><span class="kpi-reconn">ошибка</span></td>'+workCell(d&&d.work)+del+'</tr>'; }
    if(d.linked===false){ return '<tr data-id="'+p.id+'">'+head+'<td class="num" colspan="9"><span class="kpi-dash">нет подключённой Метрики</span></td>'+workCell(d.work)+del+'</tr>'; }
    if(d.error==='reconnect'){ return '<tr data-id="'+p.id+'">'+head+'<td class="num" colspan="9"><span class="kpi-reconn">переподключить Метрику</span></td>'+workCell(d.work)+del+'</tr>'; }
    var o=d.organic||{};
    var org=cell3(fmtInt(o.visits), o.mom, o.yoy, o.visits, o.prev, o.yoyAbs);
    var lead=d.leads ? cell3(fmtInt(d.leads.count), d.leads.mom, d.leads.yoy, d.leads.count, d.leads.prev, d.leads.yoyAbs) : dash3('нет целей');
    var t=d.top||{};
    var top=t.total ? cell3(t.t10+'<span class="kpi-pd" style="display:inline"> / '+t.total+'</span>', t.mom, t.yoy, t.t10, t.prev, t.yoyAbs) : dash3('нет трекера');
    return '<tr data-id="'+p.id+'">'+head+org+lead+top+workCell(d.work)+del+'</tr>';
  }

  function render(){
    if(!projects.length){ body.innerHTML='<tr><td colspan="12" style="text-align:center;opacity:.6;padding:22px">Список пуст. Нажмите «+ Проект», чтобы добавить проект в свод.</td></tr>'; markSort(); return; }
    body.innerHTML = ordered().map(rowHtml).join('');
    body.querySelectorAll('.kpi-del').forEach(function(b){ b.addEventListener('click',function(){
      var id=b.getAttribute('data-id');
      var pn=(projects.find(function(x){return ''+x.id===''+id;})||{}).name||'проект';
      if(!confirm('Убрать «'+pn+'» из свода SEO?')) return;
      fetch('/api/seo_kpi.php',{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/json'},body:JSON.stringify({action:'remove_project',project:+id})})
        .then(function(r){return r.json();}).then(function(){ boot(false); });
    }); });
    markSort();
  }
  function markSort(){
    document.querySelectorAll('th.sortable').forEach(function(th){
      var ar=th.querySelector('.sar'); if(!ar) return;
      ar.textContent = (SORT.key===th.getAttribute('data-sort') && SORT.dir) ? (SORT.dir==='desc'?'▼':'▲') : '';
    });
  }

  function loadOne(p, fresh){
    return fetch('/api/seo_kpi.php?project='+p.id+'&'+qsPeriod()+(fresh?'&fresh=1':''), {credentials:'same-origin'})
      .then(function(r){ return r.json(); })
      .then(function(d){
        if(d&&d.month) monthEl.textContent=d.month;
        ROWS[p.id]=d;
        // Устаревший кэш — тихо обновляем фоном один раз
        if(d&&d.stale&&!p._bg){ p._bg=true; loadOne(p,true).then(function(){ render(); }); }
      })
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
    monthEl.textContent='—';
    fetch('/api/seo_kpi.php?list=1',{credentials:'same-origin'})
      .then(function(r){return r.json();})
      .then(function(d){
        projects=(d&&d.projects)?d.projects:[];
        ROWS={};
        render();
        loadAll(fresh);
      })
      .catch(function(){ body.innerHTML='<tr><td colspan="12" style="text-align:center;color:#e5484d;padding:22px">Не удалось загрузить список проектов.</td></tr>'; refreshBtn.disabled=false; refreshBtn.textContent='Обновить'; });
  }

  // Добавление проекта в свод
  function openAdd(){
    if(addBox.style.display!=='none'){ addBox.style.display='none'; return; }
    addBox.style.display='block';
    addBox.innerHTML='<span class="muted" style="font-size:13px">Загрузка…</span>';
    fetch('/api/seo_kpi.php?candidates=1',{credentials:'same-origin'})
      .then(function(r){return r.json();}).then(function(d){
        var list=(d&&d.projects)?d.projects:[];
        if(!list.length){ addBox.innerHTML='<span class="muted" style="font-size:13px">Все проекты с Метрикой уже в своде.</span>'; return; }
        var opts=list.map(function(p){ return '<option value="'+p.id+'">'+esc(p.name)+(p.domain?' — '+esc(p.domain):'')+'</option>'; }).join('');
        addBox.innerHTML='<div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap"><select id="kpiAddSel">'+opts+'</select>'+
          '<button id="kpiAddOk" class="btn btn-ghost mini" type="button">Добавить в свод</button></div>';
        document.getElementById('kpiAddOk').addEventListener('click',function(){
          var id=document.getElementById('kpiAddSel').value;
          fetch('/api/seo_kpi.php',{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/json'},body:JSON.stringify({action:'add_project',project:+id})})
            .then(function(r){return r.json();}).then(function(){ addBox.style.display='none'; boot(false); });
        });
      })
      .catch(function(){ addBox.innerHTML='<span class="kpi-reconn">Не удалось загрузить список.</span>'; });
  }

  // Сортировка по клику на заголовок: по убыванию → по возрастанию → по умолчанию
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
    if(periodEl.value==='custom'){ custEl.style.display='inline-flex'; return; }
    custEl.style.display='none'; boot(false);
  });
  var ap=document.getElementById('kpiApply');
  if(ap) ap.addEventListener('click',function(){
    var f=document.getElementById('kpiFrom').value, t=document.getElementById('kpiTo').value;
    if(!f||!t){ alert('Укажите обе даты'); return; }
    CUSTOM.from=f; CUSTOM.to=t; boot(false);
  });
  refreshBtn.addEventListener('click',function(){ boot(true); });
  if(addBtn) addBtn.addEventListener('click', openAdd);
  boot(false);
})();
</script>
</body>
</html>
