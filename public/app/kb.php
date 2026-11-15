<?php
// База знаний продаж внутри ЛК. Доступ по сессии (сотрудники), без токена.
require_once __DIR__ . '/../lib/auth.php';
$cfg  = app_config();
$user = auth_current_user();
if (!$user) { header('Location: /app/?login=need'); exit; }
?><!doctype html>
<html lang="ru">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>База знаний — Личный кабинет</title>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Manrope:wght@500;600;700;800&family=IBM+Plex+Mono:wght@500;600&display=swap">
<link rel="stylesheet" href="/assets/styles.css?v=108">
<script>(function(){try{var t=localStorage.getItem('sa_theme');if(t)document.documentElement.setAttribute('data-theme',t);}catch(e){}})();</script>
<style>
  /* Локальные стили базы знаний: нейтральные полупрозрачные тона работают в обеих темах */
  .kb-cards{display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:12px;margin:14px 0 6px}
  .kb-pcard{border:1px solid rgba(128,128,128,.25);border-radius:12px;padding:14px 16px;background:rgba(128,128,128,.06)}
  .kb-pcard .pn{font-weight:700;font-size:15px}
  .kb-pcard .pr{opacity:.75;font-size:12px;margin-top:6px;line-height:1.7}
  .kb-share{opacity:.45}.kb-share.on{opacity:1;background:rgba(59,116,255,.18);border-color:#3b74ff}
  #shareSec.on{background:rgba(59,116,255,.18);border-color:#3b74ff}
  .kb-tabs{display:flex;gap:6px;flex-wrap:wrap;margin:12px 0 4px}
  .kb-tab{font:inherit;font-weight:600;font-size:13px;color:inherit;cursor:pointer;border:1px solid rgba(128,128,128,.35);border-radius:999px;padding:7px 16px;background:transparent}
  .kb-tab.on{background:#3b74ff;border-color:#3b74ff;color:#fff}
  .kb-bar{display:flex;gap:8px;flex-wrap:wrap;align-items:center;margin:16px 0}
  .kb-bar select,.kb-form input,.kb-form select,.kb-form textarea{font:inherit;color:inherit;border:1px solid rgba(128,128,128,.35);border-radius:8px;padding:8px 10px;background:rgba(128,128,128,.08)}
  .kb-form textarea{width:100%;min-height:100px;resize:vertical}
  .kb-form{border:1px solid rgba(128,128,128,.25);border-radius:12px;padding:16px;margin:12px 0;display:none}
  .kb-form.open{display:block}
  .kb-frow{display:grid;grid-template-columns:160px 1fr;gap:12px;margin-bottom:12px;align-items:start}
  .kb-frow label{opacity:.7;font-size:13px;padding-top:9px}
  @media(max-width:700px){.kb-frow{grid-template-columns:1fr}.kb-frow label{padding-top:0}}
  table.kb{width:100%;border-collapse:collapse;border:1px solid rgba(128,128,128,.25);border-radius:12px;overflow:hidden}
  table.kb th,table.kb td{text-align:left;padding:10px 12px;border-bottom:1px solid rgba(128,128,128,.18);font-size:13px;vertical-align:top}
  table.kb th{opacity:.7;font-weight:600}
  table.kb tr:last-child td{border-bottom:0}
  .kb-tag{display:inline-block;font-size:11px;font-weight:700;padding:2px 8px;border-radius:100px;background:rgba(63,106,255,.16);color:#6a8bff}
  .kb-tag.case{background:rgba(22,163,74,.16);color:#3bbd6a}
  .kb-tag.objection{background:rgba(217,119,6,.16);color:#e0a052}
  .kb-tag.faq{background:rgba(147,51,234,.16);color:#b98bff}
  .kb-tag.persona{background:rgba(79,70,229,.16);color:#8b8bff}
  .kb-tag.feature{background:rgba(59,116,255,.16);color:#6f9bff}
  .kb-tag.howto{background:rgba(13,148,136,.16);color:#3bbdb0}
  .kb-tag.insight{background:rgba(234,179,8,.18);color:#c99a10}
  .kb-tag.anomaly{background:rgba(220,38,38,.16);color:#e06a6a}
  .kb-tag.rule{background:rgba(147,51,234,.16);color:#b98bff}
  .kb-tag.note{background:rgba(128,128,128,.18);color:inherit}
  .kb-price{font-weight:700;white-space:nowrap}
  .kb-acts{display:flex;gap:6px}
  .kb-acts button{padding:6px 10px}
  /* Статичные инструкции: раскрывающийся блок, нейтральные тона для обеих тем */
  .kb-doc{border:1px solid rgba(128,128,128,.25);border-radius:12px;background:rgba(128,128,128,.06);margin:10px 0;overflow:hidden}
  .kb-doc>summary{cursor:pointer;padding:13px 16px;font-weight:700;font-size:14px;list-style:none}
  .kb-doc>summary::-webkit-details-marker{display:none}
  .kb-doc>summary::before{content:'▸ ';opacity:.6}
  .kb-doc[open]>summary::before{content:'▾ '}
  .kb-doc-body{padding:4px 18px 16px;font-size:13.5px;line-height:1.65}
  .kb-doc-body p{margin:10px 0}
  .kb-doc-body ol,.kb-doc-body ul{margin:8px 0;padding-left:20px}
  .kb-doc-body li{margin:6px 0}
  .kb-doc-body code{background:rgba(128,128,128,.18);padding:1px 6px;border-radius:5px;font-family:'IBM Plex Mono',monospace;font-size:12px}
  .kb-shot{display:block;max-width:420px;width:100%;margin:8px 0 2px;border:1px solid rgba(128,128,128,.3);border-radius:8px}
  .kb-shots{display:flex;gap:10px;flex-wrap:wrap;margin:8px 0}
  .kb-shots .kb-shot{margin:0;max-width:300px}
  .kb-cap{font-size:11px;opacity:.6;margin:0 0 6px}
</style>
</head>
<body>
<header class="top"><div class="wrap row">
  <a class="brand" href="/app/"><span class="logo">SA</span> SEO&nbsp;Audit&nbsp;<span style="color:var(--ai)">AI</span></a>
  <nav class="nav">
    <a href="/app/" class="nav-a">← В кабинет</a>
    <span class="muted"><?= htmlspecialchars($user['name'] ?: $user['email'] ?: 'Аккаунт') ?></span>
  </nav>
</div></header>

<main class="wrap" style="padding-block:28px">
  <h1 style="font-size:24px;font-weight:800;margin:0 0 4px">База знаний продаж</h1>
  <div class="muted">Тарифы, кейсы, возражения и FAQ по проектам. Источник для чат-бота и менеджеров.</div>

  <h2 style="font-size:16px;margin:22px 0 2px">Инструкции</h2>
  <details class="kb-doc">
    <summary>Как подключить аккаунт Яндекс Директа из eLama или организации</summary>
    <div class="kb-doc-body">
      <p><b>Когда нужно.</b> Аккаунт заведён через eLama (номер вида <code>e-20351334</code>) или доступен «через организацию» (профиль <code>porg-xxxxxx</code>). Обычный OAuth его не подхватывает: токен видит только личный кабинет Яндекса, а не этот аккаунт.</p>
      <p><b>Почему так.</b> OAuth-токен всегда привязан к личному аккаунту Директа. Доступ «через организацию» работает в вебе, но на API не переносится. Нужен механизм «управляющий аккаунт» (представитель).</p>
      <p><b>Шаги подключения:</b></p>
      <ol>
        <li>В нужном аккаунте Директа (<code>porg-xxxxxx</code>): <b>Настройки → Представители → Управляющие аккаунты → «Добавить управляющий аккаунт»</b>. Укажи Яндекс-логин, под которым будешь подключать Директ в приложении (напр. <code>otchetimtera@yandex.ru</code>), роль <b>Администрирование</b>.
          <a href="/assets/kb/direct/predstaviteli.png" target="_blank"><img class="kb-shot" src="/assets/kb/direct/predstaviteli.png" alt="Представители и управляющие аккаунты"></a></li>
        <li>Зайди в этот Яндекс-аккаунт и <b>прими приглашение</b> стать управляющим — придёт письмо от Яндекс Директа, либо приглашение всплывёт в самом кабинете. Пока стоит «приглашение пока не принято» — доступ частичный, баланс не подтянется.
          <div class="kb-shots">
            <a href="/assets/kb/direct/invite-email.png" target="_blank"><img class="kb-shot" src="/assets/kb/direct/invite-email.png" alt="Приглашение в письме"></a>
            <a href="/assets/kb/direct/invite-accept.png" target="_blank"><img class="kb-shot" src="/assets/kb/direct/invite-accept.png" alt="Принять приглашение в кабинете"></a>
          </div></li>
        <li>Проверь, что включён программный доступ: в аккаунте Директа <b>Инструменты → Настройки API → Программный доступ: открыт</b>.
          <a href="/assets/kb/direct/api-access.png" target="_blank"><img class="kb-shot" src="/assets/kb/direct/api-access.png" alt="Программный доступ открыт"></a></li>
        <li>В приложении: проект → <b>Реклама → Подключить Директ</b>, авторизуйся под тем же управляющим логином.</li>
        <li>Реклама → <b>«Аккаунт ▾»</b> → в поле «Логин аккаунта Директа» впиши логин аккаунта (напр. <code>porg-xxxxxx</code>) → <b>«Проверить»</b>. Станет зелёным — логин сохранится, статистика пойдёт по этому аккаунту.
          <a href="/assets/kb/direct/app-account.png" target="_blank"><img class="kb-shot" src="/assets/kb/direct/app-account.png" alt="Выбор аккаунта в приложении"></a></li>
      </ol>
      <p><b>Важно:</b></p>
      <ul>
        <li>Логин для подключения — это именно <code>porg-xxxxxx</code> (логин аккаунта в Директе), а не номер eLama <code>e-xxxxxxxx</code>.</li>
        <li>Ошибка <code>api_8800</code> «логин не существует» — нет прав управляющего (проверь, принято ли приглашение) или логин указан неверно.</li>
        <li>Ошибка <code>api_58</code> «нет доступа» — нет прав представителя или не включён программный доступ.</li>
        <li>Ошибка <code>api_54</code> при автосписке клиентов — это норма: твой аккаунт не агентство, аккаунт просто не перечисляется, подключай по логину вручную.</li>
      </ul>
    </div>
  </details>

  <h2 style="font-size:16px;margin:22px 0 2px">Разделы</h2>
  <div class="kb-tabs" id="ptabs"></div>
  <div class="kb-cards" id="pcards"><div class="muted">Загрузка…</div></div>

  <h2 style="font-size:16px;margin:20px 0 2px">Записи</h2>
  <div class="kb-bar">
    <input type="hidden" id="fProject" value="">
    <select id="fType">
      <option value="">Все типы</option>
      <option value="feature">Возможности</option><option value="howto">Инструкции</option><option value="insight">Инсайты</option><option value="anomaly">Аномалии</option><option value="rule">Правила для клиентов</option>
      <option value="tariff">Тарифы</option><option value="case">Кейсы</option>
      <option value="objection">Возражения</option><option value="faq">FAQ</option>
      <option value="persona">Персона</option><option value="note">Заметки</option>
    </select>
    <button class="btn btn-ghost" onclick="loadAll()">Обновить</button>
    <button class="btn" onclick="openForm()">+ Добавить запись</button>
    <button class="btn btn-ghost" id="shareSec" onclick="shareSection()" title="Клик включает доступ к разделу по ссылке, ещё клик выключает">Доступ по ссылке: выкл</button>
    <span class="muted" id="shareMsg" style="font-size:12px"></span>
  </div>

  <div class="kb-form" id="form">
    <input type="hidden" id="f_id">
    <div class="kb-frow"><label>Проект</label><input id="f_project" list="f_projects" placeholder="DailyGrow / Imtera / клиент"><datalist id="f_projects"><option>DailyGrow</option><option>Imtera</option></datalist></div>
    <div class="kb-frow"><label>Тип</label>
      <select id="f_type">
        <option value="feature">Возможность</option><option value="howto">Инструкция</option><option value="insight">Инсайт</option><option value="anomaly">Аномалия</option><option value="rule">Правило для клиентов</option>
        <option value="tariff">Тариф</option><option value="case">Кейс</option>
        <option value="objection">Возражение</option><option value="faq">FAQ</option>
        <option value="persona">Персона</option><option value="note">Заметка</option>
      </select></div>
    <div class="kb-frow"><label>Название</label><input id="f_title" placeholder="Напр. SEO — Старт"></div>
    <div class="kb-frow"><label>Цена / вилка</label><input id="f_price" placeholder="напр. от 40 000 ₽/мес или по запросу"></div>
    <div class="kb-frow"><label>Текст</label><textarea id="f_body" placeholder="Что входит, кому, сроки, детали кейса, ответ на возражение…"></textarea></div>
    <div class="kb-acts"><button class="btn" onclick="save()">Сохранить</button><button class="btn btn-ghost" onclick="closeForm()">Отмена</button></div>
  </div>

  <div id="tbl"></div>
</main>

<script>
  var API='/api/kb.php';
  var TYPES={tariff:'Тариф',case:'Кейс',objection:'Возражение',faq:'FAQ',persona:'Персона',note:'Заметка',
    feature:'Возможность',howto:'Инструкция',insight:'Инсайт',anomaly:'Аномалия',rule:'Правило для клиентов'};
  var TYPES_N={tariff:'Тарифы',case:'Кейсы',objection:'Возражения',faq:'FAQ',persona:'Персоны',note:'Заметки',
    feature:'Возможности',howto:'Инструкции',insight:'Инсайты',anomaly:'Аномалии',rule:'Правила'};
  var SECTIONS=['DailyGrow','Imtera'];   // постоянные разделы, остальные проекты добавляются из данных
  var KB_KEYS=[], ROWS={};
  function setProject(p){document.getElementById('fProject').value=p;secBtn();try{localStorage.setItem('kb_section',p);}catch(e){}drawTabs();loadList();}
  function drawTabs(){var cur=document.getElementById('fProject').value;
    var all=[''].concat(SECTIONS,KB_KEYS.filter(function(p){return SECTIONS.indexOf(p)<0;}));
    document.getElementById('ptabs').innerHTML=all.map(function(p){
      return '<button type="button" class="kb-tab'+(p===cur?' on':'')+'" data-p="'+esc(p)+'">'+esc(p||'Все')+'</button>';}).join('');}
  document.getElementById('ptabs').addEventListener('click',function(e){var b=e.target.closest('.kb-tab');if(b)setProject(b.getAttribute('data-p'));});
  document.getElementById('pcards').addEventListener('click',function(e){var c=e.target.closest('.kb-pcard');if(c&&c.hasAttribute('data-p'))setProject(c.getAttribute('data-p'));});
  function esc(s){return String(s==null?'':s).replace(/[&<>"]/g,function(c){return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c];});}
  function api(qs){return fetch(API+qs,{credentials:'same-origin'}).then(function(r){return r.json();});}

  function loadSummary(){
    api('?action=summary').then(function(d){
      var s=(d&&d.summary)||{}, host=document.getElementById('pcards');
      SECTIONS.forEach(function(p){if(!s[p])s[p]={total:0};});
      var keys=SECTIONS.concat(Object.keys(s).filter(function(p){return SECTIONS.indexOf(p)<0;}));
      KB_KEYS=keys;drawTabs();
      host.innerHTML = keys.length ? keys.map(function(p){
        var x=s[p];
        var parts=Object.keys(TYPES_N).filter(function(t){return x[t]>0;}).map(function(t){return TYPES_N[t]+': <b>'+x[t]+'</b>';});
        return '<div class="kb-pcard" style="cursor:pointer" data-p="'+esc(p)+'"><div class="pn">'+esc(p)+'</div><div class="pr">'+
          (parts.length?parts.join(' · ')+'<br>':'Пока пусто<br>')+'Всего: <b>'+(x.total||0)+'</b></div></div>';
      }).join('') : '<div class="muted">Пока пусто. Добавьте первую запись.</div>';
    });
  }
  function loadList(){
    var p=document.getElementById('fProject').value, t=document.getElementById('fType').value;
    api('?action=list&project='+encodeURIComponent(p)+'&type='+encodeURIComponent(t)).then(function(d){
      var rows=(d&&d.entries)||[];
      if(!rows.length){document.getElementById('tbl').innerHTML='<div class="muted">Записей нет.</div>';return;}
      var h='<table class="kb"><thead><tr><th>Проект</th><th>Тип</th><th>Название</th><th>Цена</th><th>Текст</th><th>Обновлено</th><th></th></tr></thead><tbody>';
      ROWS={};
      rows.forEach(function(r){ROWS[r.id]=r;
        h+='<tr><td>'+esc(r.project)+'</td><td><span class="kb-tag '+r.type+'">'+(TYPES[r.type]||r.type)+'</span></td>'+
          '<td><b>'+esc(r.title)+'</b></td><td class="kb-price">'+esc(r.price||'')+'</td>'+
          '<td style="max-width:420px;white-space:pre-wrap">'+((r.body||'').length>240
            ?'<span class="kb-short">'+esc(r.body.slice(0,240))+'… <a href="#" class="kb-more">читать целиком</a></span><span class="kb-full" style="display:none">'+esc(r.body)+' <a href="#" class="kb-more">свернуть</a></span>'
            :esc(r.body||''))+'</td>'+
          '<td class="muted">'+esc((r.updated_at||'').slice(0,16))+'</td>'+
          '<td class="kb-acts"><button class="btn btn-ghost kb-share'+(SH.e[r.id]?' on':'')+'" title="'+(SH.e[r.id]?'Доступ по ссылке включён. Клик: выключить':'Клик: включить доступ к статье по ссылке')+'" onclick="shareEntry('+r.id+')">🔗</button>'+
          '<button class="btn btn-ghost" onclick="edit(ROWS['+r.id+'])">✎</button>'+
          '<button class="btn btn-ghost" onclick="del('+r.id+')">✕</button></td></tr>';
      });
      document.getElementById('tbl').innerHTML=h+'</tbody></table>';
    });
  }
  function loadAll(){loadSummary();loadList();}
  // «Поделиться»: получаем подписанную ссылку и кладём в буфер обмена; по ней видно только эту статью или раздел
  var SH={e:{},s:{}};   // какие ссылки сейчас включены
  function loadShares(){return api('?action=shares').then(function(d){SH={e:{},s:{}};
    ((d&&d.entries)||[]).forEach(function(x){SH.e[x]=1;});((d&&d.sections)||[]).forEach(function(x){SH.s[x]=1;});secBtn();});}
  function secBtn(){var p=document.getElementById('fProject').value,b=document.getElementById('shareSec');
    b.style.display=p?'':'none';b.textContent='Доступ по ссылке: '+(SH.s[p]?'вкл':'выкл');b.classList.toggle('on',!!SH.s[p]);}
  function shareDone(d,what){
    var m=document.getElementById('shareMsg');
    if(!(d&&d.ok)){m.textContent=(d&&d.error)||'Не удалось переключить доступ';return;}
    if(!d.on){m.textContent='Доступ по ссылке на '+what+' выключен';return;}
    var done=function(){m.innerHTML='Доступ включён, ссылка на '+what+' скопирована: <a href="'+esc(d.url)+'" target="_blank" rel="noopener">открыть</a>';};
    if(navigator.clipboard&&navigator.clipboard.writeText)navigator.clipboard.writeText(d.url).then(done,function(){prompt('Скопируйте ссылку',d.url);done();});
    else{prompt('Скопируйте ссылку',d.url);done();}
  }
  function shareEntry(id){post({action:'share_toggle',id:id}).then(function(d){if(d&&d.ok){if(d.on)SH.e[id]=1;else delete SH.e[id];loadList();}shareDone(d,'статью');});}
  function shareSection(){var p=document.getElementById('fProject').value;if(!p)return;
    post({action:'share_toggle',project:p}).then(function(d){if(d&&d.ok){if(d.on)SH.s[p]=1;else delete SH.s[p];secBtn();}shareDone(d,'раздел «'+p+'»');});}

  function openForm(){document.getElementById('form').classList.add('open');
    var f=document.getElementById('f_project');if(!f.value&&!document.getElementById('f_id').value)f.value=document.getElementById('fProject').value;}
  document.getElementById('tbl').addEventListener('click',function(e){var a=e.target.closest('.kb-more');if(!a)return;e.preventDefault();
    var td=a.closest('td'),s=td.querySelector('.kb-short'),f=td.querySelector('.kb-full'),open=f.style.display==='none';
    f.style.display=open?'':'none';s.style.display=open?'none':'';});
  function closeForm(){document.getElementById('form').classList.remove('open');clearForm();}
  function clearForm(){['f_id','f_project','f_title','f_price','f_body'].forEach(function(i){document.getElementById(i).value='';});document.getElementById('f_type').value='tariff';}
  function edit(r){
    document.getElementById('f_id').value=r.id;document.getElementById('f_project').value=r.project||'';
    document.getElementById('f_type').value=r.type||'tariff';document.getElementById('f_title').value=r.title||'';
    document.getElementById('f_price').value=r.price||'';document.getElementById('f_body').value=r.body||'';
    openForm();window.scrollTo({top:0,behavior:'smooth'});
  }
  function post(payload){return fetch(API,{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/json'},body:JSON.stringify(payload)}).then(function(r){return r.json();});}
  function save(){
    var payload={action:'save',id:document.getElementById('f_id').value||0,
      project:document.getElementById('f_project').value||document.getElementById('fProject').value||'DailyGrow',type:document.getElementById('f_type').value,
      title:document.getElementById('f_title').value,price:document.getElementById('f_price').value,
      body:document.getElementById('f_body').value};
    if(!payload.title.trim()){alert('Укажите название');return;}
    post(payload).then(function(d){if(d&&d.ok){closeForm();loadAll();}else alert('Ошибка: '+((d&&d.error)||''));});
  }
  function del(id){
    if(!confirm('Удалить запись?'))return;
    post({action:'delete',id:id}).then(function(){loadAll();});
  }
  try{var ks=localStorage.getItem('kb_section');if(ks)document.getElementById('fProject').value=ks;}catch(e){}
  document.getElementById('fType').addEventListener('change',loadList);
  // Переключатель темы (как в ЛК)
  (function(){var b=document.getElementById('themeToggle');if(!b)return;b.addEventListener('click',function(){
    var cur=document.documentElement.getAttribute('data-theme')==='light'?'dark':'light';
    document.documentElement.setAttribute('data-theme',cur);try{localStorage.setItem('sa_theme',cur);}catch(e){}
  });})();
  loadShares().then(loadAll,loadAll);
</script>
</body></html>
