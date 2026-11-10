<?php
/**
 * Дашборд базы знаний (под ADMIN_TOKEN): тарифы/кейсы/возражения/FAQ по проектам.
 * Открыть: /admin/kb.php?token=<ADMIN_TOKEN>
 */
require_once __DIR__ . '/../lib/kb.php';
$cfg = app_config();
$secret = kb_admin_secret($cfg);
$token = isset($_GET['token']) ? $_GET['token'] : '';
if ($secret === '' || !hash_equals((string)$secret, (string)$token)) {
    http_response_code(403); header('Content-Type: text/plain; charset=utf-8'); echo 'forbidden'; exit;
}
$T = htmlspecialchars($token, ENT_QUOTES);
?><!doctype html>
<html lang="ru"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>База знаний — SEO Audit AI</title>
<style>
  :root{color-scheme:light}
  *{box-sizing:border-box}
  body{margin:0;background:#f4f6fb;color:#1a2540;font-family:-apple-system,Segoe UI,Roboto,Arial,sans-serif;font-size:14px}
  .wrap{max-width:1180px;margin:0 auto;padding:24px 18px 70px}
  h1{font-size:23px;margin:0 0 4px}
  .muted{color:#6b7690}
  h2{font-size:16px;margin:28px 0 12px}
  .cards{display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:12px}
  .pcard{background:#fff;border:1px solid #e3e8f0;border-radius:12px;padding:14px 16px}
  .pcard .pn{font-weight:700;font-size:15px}
  .pcard .pr{color:#6b7690;font-size:12px;margin-top:6px;line-height:1.7}
  .bar{display:flex;gap:8px;flex-wrap:wrap;align-items:center;margin:14px 0}
  select,input,textarea{font:inherit;border:1px solid #cfd6e4;border-radius:8px;padding:8px 10px;background:#fff}
  textarea{width:100%;min-height:90px;resize:vertical}
  button{font:inherit;border:0;border-radius:8px;padding:9px 16px;background:#3f6aff;color:#fff;font-weight:600;cursor:pointer}
  button.ghost{background:#eef1f8;color:#33405c}
  button.danger{background:#fde8e6;color:#d04337}
  table{width:100%;border-collapse:collapse;background:#fff;border:1px solid #e3e8f0;border-radius:12px;overflow:hidden}
  th,td{text-align:left;padding:10px 12px;border-bottom:1px solid #eef1f6;font-size:13px;vertical-align:top}
  th{background:#f8fafc;color:#6b7690;font-weight:600}
  tr:last-child td{border-bottom:0}
  .tag{display:inline-block;font-size:11px;font-weight:700;padding:2px 8px;border-radius:100px;background:#eef1f8;color:#33405c}
  .tag.tariff{background:#e5f0ff;color:#2558c8}.tag.case{background:#dcfce7;color:#166534}
  .tag.objection{background:#fef3c7;color:#92400e}.tag.faq{background:#f3e8ff;color:#6b21a8}
  .tag.persona{background:#e0e7ff;color:#3730a3}.tag.note{background:#eef1f8;color:#475569}
  .price{font-weight:700}
  .form{background:#fff;border:1px solid #e3e8f0;border-radius:12px;padding:16px;margin-bottom:16px;display:none}
  .form.open{display:block}
  .frow{display:grid;grid-template-columns:160px 1fr;gap:12px;margin-bottom:12px;align-items:start}
  .frow label{color:#6b7690;font-size:13px;padding-top:9px}
  @media(max-width:700px){.frow{grid-template-columns:1fr}.frow label{padding-top:0}}
  .acts{display:flex;gap:6px}
  a{color:#3f6aff}
</style></head>
<body>
<div class="wrap">
  <h1>База знаний продаж</h1>
  <div class="muted">Тарифы, кейсы, возражения и FAQ по проектам. Источник для чат-бота и менеджеров.</div>

  <h2>Проекты</h2>
  <div class="cards" id="pcards"><div class="muted">Загрузка…</div></div>

  <h2>Записи</h2>
  <div class="bar">
    <select id="fProject"><option value="">Все проекты</option></select>
    <select id="fType">
      <option value="">Все типы</option>
      <option value="tariff">Тарифы</option><option value="case">Кейсы</option>
      <option value="objection">Возражения</option><option value="faq">FAQ</option>
      <option value="persona">Персона</option><option value="note">Заметки</option>
    </select>
    <button class="ghost" onclick="loadAll()">Обновить</button>
    <button onclick="openForm()">+ Добавить запись</button>
  </div>

  <div class="form" id="form">
    <input type="hidden" id="f_id">
    <div class="frow"><label>Проект</label><input id="f_project" placeholder="DailyGrow / ИМТЕРА / клиент"></div>
    <div class="frow"><label>Тип</label>
      <select id="f_type">
        <option value="tariff">Тариф</option><option value="case">Кейс</option>
        <option value="objection">Возражение</option><option value="faq">FAQ</option>
        <option value="persona">Персона</option><option value="note">Заметка</option>
      </select></div>
    <div class="frow"><label>Название</label><input id="f_title" placeholder="Напр. SEO-продвижение (абонентка)"></div>
    <div class="frow"><label>Цена / вилка</label><input id="f_price" placeholder="напр. от 40 000 ₽/мес или по запросу"></div>
    <div class="frow"><label>Текст</label><textarea id="f_body" placeholder="Что входит, кому, сроки, детали кейса, ответ на возражение…"></textarea></div>
    <div class="acts"><button onclick="save()">Сохранить</button><button class="ghost" onclick="closeForm()">Отмена</button></div>
  </div>

  <div id="tbl"></div>
</div>
<script>
  var TOKEN='<?= $T ?>';
  var API='/api/kb.php?token='+encodeURIComponent(TOKEN);
  var TYPES={tariff:'Тариф',case:'Кейс',objection:'Возражение',faq:'FAQ',persona:'Персона',note:'Заметка'};
  function esc(s){return String(s==null?'':s).replace(/[&<>"]/g,function(c){return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c];});}

  function loadSummary(){
    fetch(API+'&action=summary').then(r=>r.json()).then(function(d){
      var s=d.summary||{}, host=document.getElementById('pcards'), sel=document.getElementById('fProject');
      var keys=Object.keys(s);
      host.innerHTML = keys.length ? keys.map(function(p){
        var x=s[p];
        return '<div class="pcard"><div class="pn">'+esc(p)+'</div><div class="pr">'+
          'Тарифы: <b>'+x.tariff+'</b> · Кейсы: <b>'+x.case+'</b><br>Возражения: <b>'+x.objection+'</b> · FAQ: <b>'+x.faq+'</b> · Всего: <b>'+x.total+'</b></div></div>';
      }).join('') : '<div class="muted">Пока пусто. Добавьте первую запись.</div>';
      // наполняем фильтр проектов
      var cur=sel.value;
      sel.innerHTML='<option value="">Все проекты</option>'+keys.map(function(p){return '<option'+(p===cur?' selected':'')+'>'+esc(p)+'</option>';}).join('');
    });
  }
  function loadList(){
    var p=document.getElementById('fProject').value, t=document.getElementById('fType').value;
    fetch(API+'&action=list&project='+encodeURIComponent(p)+'&type='+encodeURIComponent(t)).then(r=>r.json()).then(function(d){
      var rows=d.entries||[];
      if(!rows.length){document.getElementById('tbl').innerHTML='<div class="muted">Записей нет.</div>';return;}
      var h='<table><thead><tr><th>Проект</th><th>Тип</th><th>Название</th><th>Цена</th><th>Текст</th><th>Обновлено</th><th></th></tr></thead><tbody>';
      rows.forEach(function(r){
        h+='<tr><td>'+esc(r.project)+'</td><td><span class="tag '+r.type+'">'+(TYPES[r.type]||r.type)+'</span></td>'+
          '<td><b>'+esc(r.title)+'</b></td><td class="price">'+esc(r.price||'')+'</td>'+
          '<td style="max-width:420px">'+esc((r.body||'').slice(0,240))+((r.body||'').length>240?'…':'')+'</td>'+
          '<td class="muted">'+esc((r.updated_at||'').slice(0,16))+'</td>'+
          '<td class="acts"><button class="ghost" onclick=\'edit('+JSON.stringify(r)+')\'>✎</button>'+
          '<button class="danger" onclick="del('+r.id+')">✕</button></td></tr>';
      });
      document.getElementById('tbl').innerHTML=h+'</tbody></table>';
    });
  }
  function loadAll(){loadSummary();loadList();}

  function openForm(){document.getElementById('form').classList.add('open');}
  function closeForm(){document.getElementById('form').classList.remove('open');clearForm();}
  function clearForm(){['f_id','f_project','f_title','f_price','f_body'].forEach(function(i){document.getElementById(i).value='';});document.getElementById('f_type').value='tariff';}
  function edit(r){
    document.getElementById('f_id').value=r.id;document.getElementById('f_project').value=r.project||'';
    document.getElementById('f_type').value=r.type||'tariff';document.getElementById('f_title').value=r.title||'';
    document.getElementById('f_price').value=r.price||'';document.getElementById('f_body').value=r.body||'';
    openForm();window.scrollTo({top:0,behavior:'smooth'});
  }
  function save(){
    var payload={action:'save',id:document.getElementById('f_id').value||0,
      project:document.getElementById('f_project').value||'DailyGrow',type:document.getElementById('f_type').value,
      title:document.getElementById('f_title').value,price:document.getElementById('f_price').value,
      body:document.getElementById('f_body').value};
    if(!payload.title.trim()){alert('Укажите название');return;}
    fetch(API,{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify(payload)})
      .then(r=>r.json()).then(function(d){if(d.ok){closeForm();loadAll();}else alert('Ошибка: '+(d.error||''));});
  }
  function del(id){
    if(!confirm('Удалить запись?'))return;
    fetch(API,{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({action:'delete',id:id})})
      .then(r=>r.json()).then(function(){loadAll();});
  }
  document.getElementById('fProject').addEventListener('change',loadList);
  document.getElementById('fType').addEventListener('change',loadList);
  loadAll();
</script>
</body></html>
