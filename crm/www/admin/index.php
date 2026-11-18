<!doctype html>
<html lang="ru">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title>SunVolley — ЛК менеджера</title>
<style>
:root{--ink:#1c1c20;--ink2:#4a4a52;--mut:#6b6b73;--line:#e6e6ea;--brand:#2f80ed;--brand050:#eaf1fd;--brand600:#1d5bd4;--gold:#e9b949;--green:#5c7c53;--bg:#f5f6f8}
*{box-sizing:border-box}
body{margin:0;font:15px/1.45 -apple-system,Segoe UI,Roboto,Arial,sans-serif;color:var(--ink);background:var(--bg)}
a{color:var(--brand)}
.hidden{display:none!important}
.muted{color:var(--mut)}
input,select,button{font:inherit}
input,select{border:1px solid var(--line);border-radius:9px;padding:9px 10px;color:var(--ink);background:#fff}
label{font-size:13px;color:var(--mut)}
.btn{background:var(--ink);color:#fff;border:0;border-radius:10px;padding:10px 18px;font-weight:600;cursor:pointer}
.btn.ghost{background:#f1f1f3;color:var(--ink)}
.btn.ok{background:#2e7d32;color:#fff}.btn.no{background:#c0392b;color:#fff}
.btn.sm{padding:7px 12px;font-size:13px;border-radius:8px}
.card{background:#fff;border:1px solid var(--line);border-radius:14px;padding:18px}
.row{display:flex;gap:10px;align-items:center;flex-wrap:wrap}
.h1{font-size:21px;font-weight:700;margin:0}
.sub{color:var(--mut);font-size:13.5px;margin-top:3px}
.page-head{margin-bottom:16px}
/* login */
.login{max-width:360px;margin:60px auto}
.login .card>*{width:100%;margin-top:10px}
.err{color:#c0392b;font-size:13px;margin-top:8px;min-height:16px}
/* shell */
.shell{display:flex;min-height:100vh}
.side{width:230px;flex:0 0 230px;background:#fff;border-right:1px solid var(--line);display:flex;flex-direction:column;padding:16px 12px}
.brand{display:flex;align-items:center;gap:8px;font-weight:800;font-size:18px;padding:6px 8px 14px}
.brand .dot{width:22px;height:22px;border-radius:7px;background:var(--gold);display:inline-block}
.side-sec{font-size:11px;letter-spacing:.06em;text-transform:uppercase;color:var(--mut);padding:10px 10px 6px;font-weight:700}
.nav{display:flex;align-items:center;gap:10px;padding:10px 11px;border-radius:10px;color:var(--ink2);cursor:pointer;font-weight:600;font-size:14px;text-decoration:none;margin-bottom:2px}
.nav:hover{background:#f3f4f6}
.nav.on{background:var(--brand050);color:var(--brand600)}
.nav .ic{width:18px;text-align:center}
.nav .cnt{margin-left:auto;background:var(--brand);color:#fff;font-size:11px;font-weight:700;border-radius:20px;padding:1px 7px}
.side-foot{margin-top:auto;border-top:1px solid var(--line);padding:12px 8px 2px;font-size:13px;color:var(--mut)}
.side-foot .who{display:block;color:var(--ink2);font-weight:600;margin-bottom:8px}
.main{flex:1;min-width:0;padding:22px 26px;max-width:1120px}
/* schedule */
.sched{overflow-x:auto}
table.grid{border-collapse:separate;border-spacing:4px}
.grid th{font-size:12px;color:var(--mut);font-weight:600;padding:4px;white-space:nowrap}
.grid td{padding:0}
.cell{width:118px;border:1px solid var(--line);border-radius:9px;padding:6px;text-align:center;background:#fff}
.cell.closed{background:#f3f3f5;border-style:dashed}
.cell.booked{background:#fff7e6;border-color:#f0c35a}
.cell .p{width:72px;text-align:center;padding:5px;margin-bottom:5px}
.cell .st{font-size:12px;border:0;border-radius:7px;padding:5px 8px;cursor:pointer;width:100%}
.cell .st.free{background:#e6f4ea;color:#2e7d32}
.cell .st.closed{background:#ececee;color:#6b6b73}
.cell .bk{font-size:11px;color:#b9871a}
.htime{color:var(--mut);font-size:13px;padding-right:8px;text-align:right}
/* bookings */
.bk-item{display:flex;align-items:center;gap:14px;justify-content:space-between;padding:12px 0;border-bottom:1px solid #f0f0f2;flex-wrap:wrap}
.bk-item .m{color:var(--mut);font-size:13px}
.badge{font-size:12px;padding:3px 9px;border-radius:20px;font-weight:600}
.b-new{background:#eaf1fd;color:#2f80ed}.b-confirmed{background:#e6f4ea;color:#2e7d32}.b-cancelled{background:#f3f3f5;color:#9a9aa2}
/* tables */
.tbl{width:100%;border-collapse:collapse;font-size:14px}
.tbl th{text-align:left;font-size:12px;color:var(--mut);font-weight:600;padding:9px 10px;border-bottom:1px solid var(--line)}
.tbl td{padding:11px 10px;border-bottom:1px solid #f0f0f2}
.tbl tr:last-child td{border-bottom:0}
.av{display:inline-flex;width:26px;height:26px;border-radius:50%;background:var(--brand600);color:#fff;align-items:center;justify-content:center;font-size:12px;font-weight:700;margin-right:9px;vertical-align:middle}
.chip{font-size:11px;padding:2px 8px;border-radius:20px;background:#eef0f3;color:var(--mut)}
.chip.tg{background:#e5f3fd;color:#2b9fe0}
/* services */
.svcrow{display:flex;justify-content:space-between;align-items:center;gap:12px;padding:12px 2px;border-bottom:1px solid var(--line);flex-wrap:wrap}
.svcrow:last-child{border-bottom:0}
.svcrow b{color:var(--ink)}
.svc-p{font-weight:700;font-variant-numeric:tabular-nums}
.sub-head{display:flex;align-items:center;gap:10px;margin:0 0 6px}
.card-t{font-weight:700}
.card-s{color:var(--mut);font-size:13px;margin:2px 0 10px}
.togg{font-size:12px;padding:4px 10px;border-radius:20px;cursor:pointer;border:1px solid var(--line);background:#fff;color:var(--mut)}
.togg.on{background:#e6f4ea;color:#2e7d32;border-color:#bfe3c8}
.seg{display:inline-flex;border:1px solid var(--line);border-radius:10px;overflow:hidden}
.seg button{border:0;background:#fff;padding:8px 14px;font-size:13px;font-weight:600;color:var(--mut);cursor:pointer}
.seg button.on{background:var(--ink);color:#fff}
@media(max-width:720px){
  .shell{flex-direction:column}
  .side{width:auto;flex:none;flex-direction:row;flex-wrap:wrap;align-items:center;border-right:0;border-bottom:1px solid var(--line);padding:10px}
  .brand{padding:4px 8px}.side-sec{display:none}
  .nav{margin:0}.side-foot{margin:0 0 0 auto;border-top:0;padding:0}
  .main{padding:16px}
}
</style>
</head>
<body>

<div id="login" class="login">
  <div class="card">
    <div class="muted" style="font-size:13px">Вход для менеджера</div>
    <input id="l_login" placeholder="Логин" autocomplete="username">
    <input id="l_pass" type="password" placeholder="Пароль" autocomplete="current-password">
    <button class="btn" id="l_btn" style="margin-top:12px">Войти</button>
    <div class="err" id="l_err"></div>
  </div>
</div>

<div id="app" class="hidden">
  <div class="shell">
    <aside class="side">
      <div class="brand"><span class="dot"></span>SunVolley</div>
      <div class="side-sec">Записи</div>
      <nav id="nav">
        <a class="nav on" data-nav="sched"><span class="ic">📅</span>Расписание <span class="cnt hidden" id="nav-new"></span></a>
        <a class="nav" data-nav="cli"><span class="ic">👥</span>Клиенты</a>
        <a class="nav" data-nav="serv"><span class="ic">🎾</span>Услуги</a>
      </nav>
      <div class="side-foot"><span class="who" id="who"></span><button class="btn ghost sm" id="logout">Выйти</button></div>
    </aside>

    <main class="main">
      <!-- РАСПИСАНИЕ -->
      <section id="v-sched">
        <div class="page-head"><h1 class="h1">Расписание · аренда площадки</h1><div class="sub">Сетка кортов по часам: цена ₽/час, открытие и закрытие слотов, заявки на бронь.</div></div>
        <div class="row" style="margin-bottom:14px">
          <div class="seg"><button class="on" data-sview="grid">Сетка</button><button data-sview="req">Заявки <span id="req-cnt"></span></button></div>
          <span style="flex:1"></span>
          <label>Дата</label><input type="date" id="s_date">
        </div>
        <div id="sv-grid" class="card">
          <div class="card-s">Клик по статусу — открыть/закрыть слот. Поле — цена ₽/час. Занятые брони подсвечены.</div>
          <div class="sched"><table class="grid" id="s_grid"></table></div>
        </div>
        <div id="sv-req" class="card hidden">
          <div class="row" style="margin-bottom:12px">
            <label>Статус</label>
            <select id="b_filter">
              <option value="new">Новые</option>
              <option value="confirmed">Подтверждённые</option>
              <option value="cancelled">Отменённые</option>
              <option value="">Все</option>
            </select>
          </div>
          <div id="b_list"></div>
        </div>
      </section>

      <!-- КЛИЕНТЫ -->
      <section id="v-cli" hidden>
        <div class="page-head"><h1 class="h1">Клиенты</h1><div class="sub">Кто бронировал площадку. Дедуп по телефону; вход через Telegram или телефон с сайта.</div></div>
        <div class="row" style="margin-bottom:14px"><input id="cli_q" placeholder="Поиск по имени или телефону" style="min-width:260px"><button class="btn ghost sm" id="cli_search">Найти</button></div>
        <div class="card"><div id="cli_list"></div></div>
      </section>

      <!-- УСЛУГИ -->
      <section id="v-serv" hidden>
        <div class="page-head"><h1 class="h1">Услуги</h1><div class="sub">Аренда площадки и её ресурсы — корты. Цена и доступность управляют и сайтом, и расписанием.</div></div>
        <div class="card" style="margin-bottom:14px">
          <div class="card-t">Аренда площадки (корт · час)</div>
          <div class="card-s">Единственная услуга клуба в этом кабинете. Клиент выбирает корт, дату и час в виджете на сайте; цена берётся из слота расписания. Управляйте ценой и доступностью кортов ниже.</div>
          <div class="svcrow"><span><b>Аренда корта</b> <span class="muted">· почасовая</span></span><span class="svc-p" id="price-range">—</span></div>
        </div>
        <div class="card">
          <div class="sub-head"><div class="card-t">Ресурсы — корты</div></div>
          <div class="card-s">«Активен» = корт виден в виджете на сайте. Цена применяется ко всем будущим слотам корта. Клик по названию — переименовать.</div>
          <div id="courts_list"></div>
          <div style="margin-top:12px"><a id="court_add" style="font-size:13px;color:var(--brand);cursor:pointer">＋ Добавить корт</a></div>
        </div>
      </section>
    </main>
  </div>
</div>

<script>
const API = '../api/admin.php?r=';
async function api(r, opts={}){
  const res = await fetch(API+r, Object.assign({headers:{'Content-Type':'application/json'}}, opts));
  const data = await res.json().catch(()=>({}));
  if(!res.ok) throw (data.error||{message:'Ошибка'});
  return data;
}
const $ = s => document.querySelector(s);
const el = (t,c,h)=>{const e=document.createElement(t);if(c)e.className=c;if(h!=null)e.innerHTML=h;return e;};
const MO=['янв','фев','мар','апр','май','июн','июл','авг','сен','окт','ноя','дек'];
function fmtD(ds){const p=ds.split('-');return (+p[2])+' '+MO[(+p[1])-1];}

// ---- auth ----
async function boot(){
  try{ const me = await api('me'); if(me.user){ showApp(me.user); return; } }catch(e){}
  $('#login').classList.remove('hidden'); $('#app').classList.add('hidden');
}
$('#l_btn').onclick = async ()=>{
  $('#l_err').textContent='';
  try{
    const d = await api('login',{method:'POST',body:JSON.stringify({login:$('#l_login').value,password:$('#l_pass').value})});
    showApp(d.user);
  }catch(e){ $('#l_err').textContent = e.message||'Ошибка входа'; }
};
$('#l_pass').addEventListener('keydown',e=>{if(e.key==='Enter')$('#l_btn').click();});
$('#logout').onclick = async ()=>{ await api('logout',{method:'POST'}); location.reload(); };

function showApp(user){
  $('#login').classList.add('hidden'); $('#app').classList.remove('hidden');
  $('#who').textContent = user.name+' · '+user.role;
  const t = new Date(); $('#s_date').value = t.toISOString().slice(0,10);
  loadSched(); loadBookings();
}

// ---- left nav ----
document.querySelectorAll('.nav').forEach(n=>n.onclick=()=>{
  document.querySelectorAll('.nav').forEach(x=>x.classList.remove('on')); n.classList.add('on');
  const v=n.dataset.nav;
  $('#v-sched').hidden=v!=='sched'; $('#v-cli').hidden=v!=='cli'; $('#v-serv').hidden=v!=='serv';
  if(v==='cli')loadClients();
  if(v==='serv')loadCourts();
});
// schedule sub-view (grid / requests)
document.querySelectorAll('[data-sview]').forEach(b=>b.onclick=()=>{
  document.querySelectorAll('[data-sview]').forEach(x=>x.classList.remove('on')); b.classList.add('on');
  const v=b.dataset.sview;
  $('#sv-grid').classList.toggle('hidden', v!=='grid');
  $('#sv-req').classList.toggle('hidden', v!=='req');
  if(v==='req')loadBookings();
});

// ---- schedule ----
$('#s_date').onchange = loadSched;
async function loadSched(){
  const date = $('#s_date').value;
  const d = await api('slots&date='+date);
  const booked = new Set(d.booked||[]);
  let h = '<thead><tr><th></th>'+d.courts.map(c=>'<th>'+c.name+'</th>').join('')+'</tr></thead><tbody>';
  d.hours.forEach(hr=>{
    h += '<tr><td class="htime">'+hr+':00</td>';
    d.courts.forEach(c=>{
      const key=c.id+'_'+hr; const s=d.slots[key]||{price:0,status:'free'}; const isBooked=booked.has(key);
      h += '<td><div class="cell '+(s.status==='closed'?'closed':'')+(isBooked?' booked':'')+'" data-k="'+key+'" data-court="'+c.id+'" data-hour="'+hr+'">'
         + '<input class="p" type="number" value="'+(s.price||0)+'" '+(isBooked?'disabled':'')+'>'
         + (isBooked ? '<div class="bk">Бронь</div>' : '<button class="st '+(s.status==='closed'?'closed':'free')+'">'+(s.status==='closed'?'Закрыт':'Открыт')+'</button>')
         + '</div></td>';
    });
    h += '</tr>';
  });
  h += '</tbody>'; $('#s_grid').innerHTML = h;
  $('#s_grid').querySelectorAll('.cell').forEach(cell=>{
    const court=+cell.dataset.court, hour=+cell.dataset.hour;
    const price=cell.querySelector('.p'), st=cell.querySelector('.st');
    if(price) price.onchange=()=>saveSlot(date,court,hour,+price.value, cell.classList.contains('closed')?'closed':'free',cell);
    if(st) st.onclick=()=>{
      const next = cell.classList.contains('closed')?'free':'closed';
      saveSlot(date,court,hour,+price.value,next,cell);
    };
  });
}
async function saveSlot(date,court,hour,price,status,cell){
  try{
    await api('slots',{method:'POST',body:JSON.stringify({date,court_id:court,hour,price,status})});
    cell.classList.toggle('closed', status==='closed');
    const st=cell.querySelector('.st'); if(st){st.className='st '+(status==='closed'?'closed':'free');st.textContent=status==='closed'?'Закрыт':'Открыт';}
  }catch(e){ alert(e.message||'Ошибка сохранения'); }
}

// ---- bookings / requests ----
$('#b_filter').onchange = loadBookings;
async function loadBookings(){
  const d = await api('bookings'+($('#b_filter').value?('&status='+$('#b_filter').value):''));
  const items = d.items||[];
  const newCount = (await api('bookings&status=new')).items.length;
  const nn=$('#nav-new'); if(newCount){nn.textContent=newCount;nn.classList.remove('hidden');}else nn.classList.add('hidden');
  $('#req-cnt').textContent = newCount?('· '+newCount):'';
  if(!items.length){ $('#b_list').innerHTML='<div class="muted">Нет заявок</div>'; return; }
  $('#b_list').innerHTML='';
  items.forEach(b=>{
    const wrap=el('div','bk-item');
    wrap.appendChild(el('div',null,
      '<b>'+b.court+'</b> · '+fmtD(b.d)+' '+String(b.hour).padStart(2,'0')+':00'
      +'<div class="m">'+(b.client_name||'—')+' · '+(b.client_phone||'')+' · заявка '+b.created_at.slice(0,16).replace('T',' ')+'</div>'));
    const right=el('div','row');
    right.appendChild(el('span','badge b-'+b.status, {new:'Новая',confirmed:'Подтверждена',cancelled:'Отменена'}[b.status]));
    if(b.status==='new'){
      const ok=el('button','btn ok sm','Подтвердить'); ok.onclick=()=>act(b.id,'confirm');
      const no=el('button','btn no sm','Отменить'); no.onclick=()=>act(b.id,'cancel');
      right.appendChild(ok); right.appendChild(no);
    } else if(b.status==='confirmed'){
      const no=el('button','btn no sm','Отменить'); no.onclick=()=>act(b.id,'cancel'); right.appendChild(no);
    }
    wrap.appendChild(right); $('#b_list').appendChild(wrap);
  });
}
async function act(id,action){ try{ await api('bookings',{method:'POST',body:JSON.stringify({id,action})}); loadBookings(); loadSched(); }catch(e){ alert(e.message||'Ошибка'); } }

// ---- clients ----
$('#cli_search').onclick = loadClients;
$('#cli_q').addEventListener('keydown',e=>{if(e.key==='Enter')loadClients();});
async function loadClients(){
  const q = $('#cli_q').value.trim();
  const d = await api('clients'+(q?('&q='+encodeURIComponent(q)):''));
  const items=d.items||[];
  if(!items.length){ $('#cli_list').innerHTML='<div class="muted" style="padding:10px">Клиентов пока нет</div>'; return; }
  let h='<table class="tbl"><thead><tr><th>Клиент</th><th>Телефон</th><th>Броней</th><th>Ближайшая</th><th>Источник</th></tr></thead><tbody>';
  items.forEach(c=>{
    const nx=c.next?('<b>'+c.next.court+'</b> · '+fmtD(c.next.d)+' '+String(c.next.hour).padStart(2,'0')+':00'):'<span class="muted">—</span>';
    h+='<tr><td><span class="av">'+((c.name||'?')[0]||'?')+'</span><b>'+(c.name||'—')+'</b></td>'
      +'<td class="muted">'+(c.phone||'—')+'</td>'
      +'<td>'+c.active+(c.total>c.active?(' <span class="muted">/ '+c.total+'</span>'):'')+'</td>'
      +'<td>'+nx+'</td>'
      +'<td>'+(c.tg_id?'<span class="chip tg">Telegram</span>':'<span class="chip">Сайт</span>')+'</td></tr>';
  });
  h+='</tbody></table>';
  $('#cli_list').innerHTML=h;
}

// ---- services / courts ----
async function loadCourts(){
  const d = await api('courts');
  const items=d.items||[];
  const prices=items.filter(c=>c.price>0).map(c=>c.price);
  $('#price-range').textContent = prices.length?(Math.min(...prices)+'–'+Math.max(...prices)+' ₽/час'):'—';
  if(!items.length){ $('#courts_list').innerHTML='<div class="muted">Кортов нет</div>'; return; }
  $('#courts_list').innerHTML='';
  items.forEach(c=>{
    const row=el('div','svcrow');
    const left=el('span','',' ');
    left.style.minWidth='0';
    left.innerHTML='<b data-rename style="cursor:pointer">'+c.name+'</b>'
      +'<div style="font-size:12px;color:var(--mut);margin-top:2px">Корт · будущих броней: '+c.bookings+'</div>';
    const right=el('span','row');
    const price=el('button','btn ghost sm', (c.price?c.price+' ₽/час':'цена ↑'));
    price.title='Задать цену на все будущие слоты';
    price.onclick=async ()=>{
      const v=prompt('Цена за час для «'+c.name+'» (₽), применится ко всем будущим слотам:', c.price||'');
      if(v===null) return; const n=parseInt(v,10); if(isNaN(n)||n<0){alert('Неверная цена');return;}
      try{ const res=await api('courts',{method:'POST',body:JSON.stringify({action:'setprice',id:c.id,price:n})}); alert('Обновлено слотов: '+res.updated); loadCourts(); }catch(e){alert(e.message||'Ошибка');}
    };
    const tog=el('button','togg'+(c.active?' on':''), c.active?'Активен':'Скрыт');
    tog.title='Показывать корт в виджете на сайте';
    tog.onclick=async ()=>{ try{ await api('courts',{method:'POST',body:JSON.stringify({action:'toggle',id:c.id})}); loadCourts(); }catch(e){alert(e.message||'Ошибка');} };
    right.appendChild(price); right.appendChild(tog);
    left.querySelector('[data-rename]').onclick=async ()=>{
      const v=prompt('Название корта:', c.name); if(v===null)return; const nm=v.trim(); if(!nm)return;
      try{ await api('courts',{method:'POST',body:JSON.stringify({action:'rename',id:c.id,name:nm})}); loadCourts(); }catch(e){alert(e.message||'Ошибка');}
    };
    row.appendChild(left); row.appendChild(right); $('#courts_list').appendChild(row);
  });
}
$('#court_add').onclick=async ()=>{
  const v=prompt('Название нового корта:'); if(v===null)return; const nm=v.trim(); if(!nm)return;
  try{ await api('courts',{method:'POST',body:JSON.stringify({action:'add',name:nm})}); loadCourts(); }catch(e){alert(e.message||'Ошибка');}
};

boot();
</script>
</body>
</html>
