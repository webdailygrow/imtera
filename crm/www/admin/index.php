<!doctype html>
<html lang="ru">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title>SunVolley — ЛК менеджера</title>
<style>
:root{--ink:#1c1c20;--mut:#6b6b73;--line:#e6e6ea;--brand:#2f80ed;--gold:#e9b949;--bg:#f5f6f8}
*{box-sizing:border-box}
body{margin:0;font:15px/1.45 -apple-system,Segoe UI,Roboto,Arial,sans-serif;color:var(--ink);background:var(--bg)}
a{color:var(--brand)}
.hidden{display:none!important}
.top{display:flex;align-items:center;justify-content:space-between;background:#fff;border-bottom:1px solid var(--line);padding:12px 20px}
.top b{font-size:17px}
.top .who{color:var(--mut);font-size:13px;margin-right:12px}
.wrap{max-width:1100px;margin:0 auto;padding:20px}
.tabs{display:flex;gap:8px;margin-bottom:16px}
.tab{padding:9px 18px;border:1px solid var(--line);background:#fff;border-radius:10px;cursor:pointer;font-weight:600;color:var(--mut)}
.tab.on{background:var(--ink);color:#fff;border-color:var(--ink)}
.card{background:#fff;border:1px solid var(--line);border-radius:14px;padding:18px}
.row{display:flex;gap:10px;align-items:center;flex-wrap:wrap}
.btn{background:var(--ink);color:#fff;border:0;border-radius:10px;padding:10px 18px;font-weight:600;cursor:pointer}
.btn.ghost{background:#f1f1f3;color:var(--ink)}
.btn.ok{background:#2e7d32}.btn.no{background:#c0392b}
input,select{border:1px solid var(--line);border-radius:9px;padding:9px 10px;font:inherit}
label{font-size:13px;color:var(--mut)}
/* login */
.login{max-width:360px;margin:60px auto}
.login .card>*{width:100%;margin-top:10px}
.err{color:#c0392b;font-size:13px;margin-top:8px;min-height:16px}
/* schedule */
.sched{overflow-x:auto}
table{border-collapse:separate;border-spacing:4px}
th{font-size:12px;color:var(--mut);font-weight:600;padding:4px;white-space:nowrap}
td{padding:0}
.cell{width:118px;border:1px solid var(--line);border-radius:9px;padding:6px;text-align:center;background:#fff}
.cell.closed{background:#f3f3f5;border-style:dashed}
.cell.booked{background:#fff7e6;border-color:#f0c35a}
.cell .p{width:70px;text-align:center;padding:5px;margin-bottom:5px}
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
.muted{color:var(--mut)}
</style>
</head>
<body>

<div id="login" class="login">
  <div class="card">
    <h2 style="margin:0 0 4px">SunVolley · ЛК</h2>
    <div class="muted" style="font-size:13px">Вход для менеджера</div>
    <input id="l_login" placeholder="Логин" autocomplete="username">
    <input id="l_pass" type="password" placeholder="Пароль" autocomplete="current-password">
    <button class="btn" id="l_btn" style="margin-top:12px">Войти</button>
    <div class="err" id="l_err"></div>
  </div>
</div>

<div id="app" class="hidden">
  <div class="top">
    <b>SunVolley · ЛК менеджера</b>
    <div class="row"><span class="who" id="who"></span><button class="btn ghost" id="logout">Выйти</button></div>
  </div>
  <div class="wrap">
    <div class="tabs">
      <div class="tab on" data-tab="sched">Расписание</div>
      <div class="tab" data-tab="book">Брони <span id="newcnt" class="badge b-new hidden"></span></div>
    </div>

    <div id="t_sched" class="card">
      <div class="row" style="margin-bottom:14px">
        <label>Дата</label>
        <input type="date" id="s_date">
        <span class="muted" style="font-size:13px">Клик по статусу — открыть/закрыть слот. Цена — ₽/час.</span>
      </div>
      <div class="sched"><table id="s_grid"></table></div>
    </div>

    <div id="t_book" class="card hidden">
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

// ---- tabs ----
document.querySelectorAll('.tab').forEach(tb=>tb.onclick=()=>{
  document.querySelectorAll('.tab').forEach(x=>x.classList.remove('on')); tb.classList.add('on');
  const t=tb.dataset.tab;
  $('#t_sched').classList.toggle('hidden', t!=='sched');
  $('#t_book').classList.toggle('hidden', t!=='book');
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

// ---- bookings ----
$('#b_filter').onchange = loadBookings;
async function loadBookings(){
  const d = await api('bookings'+($('#b_filter').value?('&status='+$('#b_filter').value):''));
  const items = d.items||[];
  const newCount = (await api('bookings&status=new')).items.length;
  const nc=$('#newcnt'); if(newCount){nc.textContent=newCount;nc.classList.remove('hidden');}else nc.classList.add('hidden');
  if(!items.length){ $('#b_list').innerHTML='<div class="muted">Нет броней</div>'; return; }
  $('#b_list').innerHTML='';
  items.forEach(b=>{
    const wrap=el('div','bk-item');
    wrap.appendChild(el('div',null,
      '<b>'+b.court+'</b> · '+b.d+' '+String(b.hour).padStart(2,'0')+':00'
      +'<div class="m">'+(b.client_name||'—')+' · '+(b.client_phone||'')+' · заявка '+b.created_at.slice(0,16).replace('T',' ')+'</div>'));
    const right=el('div','row');
    right.appendChild(el('span','badge b-'+b.status, {new:'Новая',confirmed:'Подтверждена',cancelled:'Отменена'}[b.status]));
    if(b.status==='new'){
      const ok=el('button','btn ok','Подтвердить'); ok.onclick=()=>act(b.id,'confirm');
      const no=el('button','btn no','Отменить'); no.onclick=()=>act(b.id,'cancel');
      right.appendChild(ok); right.appendChild(no);
    } else if(b.status==='confirmed'){
      const no=el('button','btn no','Отменить'); no.onclick=()=>act(b.id,'cancel'); right.appendChild(no);
    }
    wrap.appendChild(right); $('#b_list').appendChild(wrap);
  });
}
async function act(id,action){ try{ await api('bookings',{method:'POST',body:JSON.stringify({id,action})}); loadBookings(); loadSched(); }catch(e){ alert(e.message||'Ошибка'); } }

boot();
</script>
</body>
</html>
