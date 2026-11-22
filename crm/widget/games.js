const root=document.querySelector('[data-gw]');if(root){
const API='https://crm.imtera.ru/api/public.php?r=';
const WD=['воскресенье','понедельник','вторник','среда','четверг','пятница','суббота'];
const WDS=['Пн','Вт','Ср','Чт','Пт','Сб','Вс'];
const MO=['января','февраля','марта','апреля','мая','июня','июля','августа','сентября','октября','ноября','декабря'];
const MOS=['янв','фев','мар','апр','мая','июн','июл','авг','сен','окт','ноя','дек'];
const DAYS=5;
const DEFAULT_IMG='/img/55036013.jpg';
const TRAINER_IMG={'Станислав Саломатов':'/img/55049263.jpg'};
function trainerImg(n){return TRAINER_IMG[(n||'').trim()]||'';}
function initials(n){return (n||'').trim().split(/\s+/).map(w=>w[0]||'').slice(0,2).join('').toUpperCase();}
function trAvatar(n,big){const img=trainerImg(n),c='gw-trav'+(big?' big':'');return img?'<span class="'+c+'"><img src="'+esc(img)+'" alt=""></span>':'<span class="'+c+' ph">'+esc(initials(n))+'</span>';}
function locParts(loc){return (loc||'').split('·').map(s=>s.trim()).filter(Boolean);}
function isPast(g){const t=new Date(g.d+'T'+(g.time_start||'00:00')+':00');return t.getTime()<Date.now();}
let games=[],cur=null,seatCount=1,week=today0(),selDay=null,filter='all';
const listEl=root.querySelector('[data-games]'),wkLabel=root.querySelector('[data-wk-label]'),gheadEl=root.querySelector('[data-ghead]'),seatEl=root.querySelector('[data-seat]'),hint=root.querySelector('[data-hint]'),gated=root.querySelector('[data-gated]'),tgBtn=root.querySelector('[data-tgbtn]'),c1=root.querySelector('[data-c1]'),c2=root.querySelector('[data-c2]'),cerr1=root.querySelector('[data-cerr1]'),cerr2=root.querySelector('[data-cerr2]'),authInfo=root.querySelector('[data-authinfo]'),cPhone=root.querySelector('[data-c-phone]'),cName=root.querySelector('[data-c-name]'),cSurname=root.querySelector('[data-c-surname]'),cSubmit=root.querySelector('[data-contact-submit]'),contactSub=root.querySelector('[data-contact-sub]'),doneText=root.querySelector('[data-done-text]');
function iso(d){return d.getFullYear()+'-'+String(d.getMonth()+1).padStart(2,'0')+'-'+String(d.getDate()).padStart(2,'0');}
function addDays(d,n){const x=new Date(d);x.setDate(x.getDate()+n);return x;}
function today0(){const x=new Date();x.setHours(0,0,0,0);return x;}
function dayLabel(ds){const d=new Date(ds+'T00:00:00');return WD[d.getDay()].charAt(0).toUpperCase()+WD[d.getDay()].slice(1)+', '+d.getDate()+' '+MO[d.getMonth()];}
function toH(t){const p=(t||'0:0').split(':');return (+p[0])+((+p[1]||0)/60);}
function esc(s){return(s==null?'':String(s)).replace(/[<>&]/g,c=>({'<':'&lt;','>':'&gt;','&':'&amp;'}[c]));}
function kindFull(k){return k==='training'?'Тренировка':'Игра';}
function shortDate(ds){const d=new Date(ds+'T00:00:00');return WDS[(d.getDay()+6)%7]+' '+d.getDate()+' '+MO[d.getMonth()];}
function row(l,v){return '<div class="gw-gr"><span class="gw-gl">'+l+'</span><span class="gw-gv">'+v+'</span></div>';}
function show(s){root.querySelectorAll('.gw-step').forEach(el=>{el.hidden=el.dataset.step!==s;});}
function isMobile(){return window.matchMedia('(max-width:640px)').matches;}
async function loadWeek(){
  const mon=week,sun=addDays(week,DAYS-1);
  listEl.innerHTML='<div class="gw-load">Загрузка…</div>';
  try{const res=await fetch(API+'games&from='+iso(mon)+'&to='+iso(sun));const d=await res.json();if(d.error)throw 0;games=d.games||[];renderList();}
  catch(e){listEl.innerHTML='<div class="gw-load">Не удалось загрузить. Обновите страницу.</div>';}
}
function hoursWord(h){if(h%1!==0)return 'часа';const n=h%100;if(n>=11&&n<=14)return 'часов';const dd=h%10;if(dd===1)return 'час';if(dd>=2&&dd<=4)return 'часа';return 'часов';}
function dur(g){let h=toH(g.time_end)-toH(g.time_start);if(h<0)h+=24;const s=(h%1===0)?String(h):String(h).replace('.',',');return s+' '+hoursWord(h);}
function fmtPrice(p){return String(p).replace(/\B(?=(\d{3})+(?!\d))/g,' ');}
function isClosed(g){return g.status && g.status!=='open';}
function rowHtml(g){
  const kind=g.kind||'game',closed=isClosed(g),full=g.free<=0;
  const sub=[g.title,g.level].filter(Boolean).join(' • ');
  const tr=(kind==='training'&&g.courts)?'<div class="gw-r-trainer">'+trAvatar(g.courts)+'<span>'+esc(g.courts)+'</span></div>':'';
  const btn=closed?'<span class="gw-rbtn closed">Запись закрыта</span>':'<span class="gw-rbtn">'+(full?'В резерв':'Записаться')+'</span>';
  return '<div class="gw-r'+(closed?' is-closed':'')+'" data-g="'+g.id+'">'
    +'<div class="gw-r-time"><b>'+g.time_start+' – '+g.time_end+'</b><span>'+dur(g)+'</span></div>'
    +'<div class="gw-r-mid"><span class="gw-badge '+kind+'">'+kindFull(kind)+'</span>'+(sub?'<div class="gw-r-sub">'+esc(sub)+'</div>':'')+tr+'</div>'
    +'<div class="gw-r-end"><span class="gw-cap'+(full?' full':'')+'">'+g.filled+' из '+g.capacity+' мест</span><span class="gw-r-price">'+fmtPrice(g.price)+' ₽</span>'+btn+'</div>'
  +'</div>';
}
function renderList(){
  const days=[...Array(DAYS)].map((_,i)=>addDays(week,i)),dayIso=days.map(iso);
  const hasDay=ds=>games.some(g=>g.d===ds&&!isPast(g));
  if(!selDay||!dayIso.includes(selDay)) selDay=dayIso.find(hasDay)||dayIso[0];
  let tabs='<button type="button" class="gw-arrow" data-wk="-1">‹</button>';
  days.forEach((d,i)=>{const ds=dayIso[i],has=hasDay(ds);
    tabs+='<button type="button" class="gw-tab'+(ds===selDay?' on':'')+(has?'':' empty')+'" data-day="'+ds+'"><span>'+WDS[(d.getDay()+6)%7]+'</span><b>'+d.getDate()+' '+MOS[d.getMonth()]+'</b></button>';});
  tabs+='<button type="button" class="gw-arrow" data-wk="1">›</button>';
  const F=[['all','Все'],['game','Игры'],['training','Тренировки']];
  let chips='';F.forEach(a=>{chips+='<button type="button" class="gw-chip'+(filter===a[0]?' on':'')+'" data-filter="'+a[0]+'">'+a[1]+'</button>';});
  const list=games.filter(g=>g.d===selDay&&(filter==='all'||(g.kind||'game')===filter)&&!isPast(g)).sort((a,b)=>a.time_start.localeCompare(b.time_start));
  const rows=list.length?list.map(rowHtml).join(''):'<div class="gw-empty-day">На этот день записей нет.</div>';
  listEl.innerHTML='<div class="gw-toolbar"><div class="gw-daystrip">'+tabs+'</div><div class="gw-filters">'+chips+'</div></div><div class="gw-rows">'+rows+'</div>';
}
listEl.addEventListener('click',e=>{
  const day=e.target.closest('[data-day]');if(day){selDay=day.getAttribute('data-day');renderList();return;}
  const fl=e.target.closest('[data-filter]');if(fl){filter=fl.getAttribute('data-filter');renderList();return;}
  const wk=e.target.closest('[data-wk]');if(wk){week=addDays(week,(+wk.getAttribute('data-wk'))*DAYS);selDay=null;loadWeek();}
});
async function openGame(id){
  try{const res=await fetch(API+'game&id='+id);const d=await res.json();if(d.error)throw 0;cur=d.game;renderGame(d.game,d.main||[],d.reserve_list||[]);show('game');}
  catch(e){alert('Не удалось открыть игру');}
}
// кружки: один на человека (бейдж +N для компании), остальное (счётчик без имён) — серые
function avatars(people,totalSeats){
  let html='',used=0;
  people.forEach(p=>{const b=p.seats>1?'<span class="gw-avb">+'+(p.seats-1)+'</span>':'';
    html+='<span class="gw-av gw-avp" title="'+esc(p.name||'')+'">'+esc((p.name||'?')[0]||'?')+b+'</span>';used+=p.seats;});
  for(let i=used;i<totalSeats;i++) html+='<span class="gw-av gw-avg"></span>';
  return html||'<span class="gw-empty">—</span>';
}
function irow(ic,v){return '<div class="gw-irow"><i>'+ic+'</i><span>'+v+'</span></div>';}
function renderGame(g,main,reserve){
  seatCount=1;seatEl.textContent='1';
  const full=g.free<=0,kind=g.kind||'game';
  const ginfo=root.querySelector('[data-ginfo]'),gros=root.querySelector('[data-gros]');
  const img=g.image||DEFAULT_IMG;
  ginfo.innerHTML=
    '<div class="gw-gimg '+kind+'">'+(img?'<img src="'+esc(img)+'" alt="">':'<span class="gw-gimg-ph">🏐</span>')+'<span class="gw-gimg-badge '+kind+'">'+kindFull(kind)+'</span></div>'
    +'<h3 class="gw-gtitle">'+esc(g.title||kindFull(kind))+'</h3>'
    +(g.level?'<p class="gw-gdesc">'+esc(g.level)+'</p>':'')
    +'<div class="gw-ginfo-rows">'
      +irow('📅', shortDate(g.d))
      +irow('🕒', g.time_start+' – '+g.time_end+' ('+dur(g)+')')
      +(function(){const p=locParts(g.location);return (p[0]?irow('📍', esc(p[0])):'')+(p[1]?irow('🏠', esc(p[1])):'');})()
      +((kind==='training'&&g.courts)?irow('🧑‍🏫', esc(g.courts)):'')
      +irow('👥', g.capacity+' мест')
    +'</div>'
    +'<div class="gw-gprice"><span>Стоимость</span><b>'+fmtPrice(g.price)+' ₽</b></div>';
  gros.innerHTML=
     '<div class="gw-rosblk"><div class="gw-rost">Основа <b class="gw-pcnt'+(full?' full':'')+'">'+g.filled+'/'+g.capacity+'</b></div><div class="gw-avgrid">'+avatars(main,g.filled)+'</div></div>'
    +((g.reserve>0||full)?'<div class="gw-rosblk"><div class="gw-rost">Резерв <b>'+g.reserve+'</b></div><div class="gw-avgrid">'+avatars(reserve,g.reserve)+'</div></div>':'');
  const jb=root.querySelector('[data-join]');
  jb.disabled=false;jb.textContent=full?'В резерв':'Записаться';
}
root.querySelector('[data-seat-dec]').addEventListener('click',()=>{if(seatCount>1){seatCount--;seatEl.textContent=seatCount;}});
root.querySelector('[data-seat-inc]').addEventListener('click',()=>{if(seatCount<5){seatCount++;seatEl.textContent=seatCount;}});
function authRecap(g){
  const p=locParts(g.location);
  return '<div class="gw-gt">'+kindFull(g.kind)+'</div>'
    +row('Дата', shortDate(g.d))
    +row('Время', g.time_start+' – '+g.time_end)
    +(p[0]?row('Локация', esc(p[0])):'')
    +(p[1]?row('Адрес', esc(p[1])):'')
    +((g.kind==='training'&&g.courts)?row('Тренер', esc(g.courts)):'')
    +row('Цена', '<b>'+g.price+' ₽</b>')
    +row('Количество мест', '<b>'+seatCount+'</b>')
    +(g.description?row('Описание', esc(g.description)):'');
}
root.querySelector('[data-join]').addEventListener('click',()=>{
  authInfo.innerHTML=authRecap(cur);
  show('auth');loadTg();gate();
});
root.querySelector('[data-back-game]').addEventListener('click',()=>show('game'));
root.querySelector('[data-back-auth]').addEventListener('click',()=>show('auth'));
root.querySelectorAll('[data-back-list]').forEach(b=>b.addEventListener('click',()=>{loadWeek();show('list');}));
// кастомная Telegram-кнопка (жёлтая, как «Игры»): грузим telegram-widget.js ради window.Telegram.Login.auth
const TG_BOT_ID='9103192346';
let tgLoaded=false;function loadTg(){if(tgLoaded)return;tgLoaded=true;const s=document.createElement('script');s.src='https://telegram.org/js/telegram-widget.js?22';s.async=true;document.head.appendChild(s);}
tgBtn.addEventListener('click',()=>{
  if(!c1.checked||!c2.checked){cerr1.style.display=c1.checked?'none':'block';cerr2.style.display=c2.checked?'none':'block';return;}
  if(window.Telegram&&window.Telegram.Login&&window.Telegram.Login.auth){
    window.Telegram.Login.auth({bot_id:TG_BOT_ID,request_access:'write'},u=>{if(u)gwAuth(u);});
  }else{loadTg();alert('Telegram ещё загружается, нажмите ещё раз через секунду');}
});
function gate(){cerr1.style.display='none';cerr2.style.display='none';gated.style.opacity='1';gated.style.pointerEvents='auto';}
c1.addEventListener('change',()=>{if(c1.checked)cerr1.style.display='none';});
c2.addEventListener('change',()=>{if(c2.checked)cerr2.style.display='none';});
// после входа через Telegram — шаг «Ваши данные»: телефон, имя, фамилия → Записаться
let tgUser=null;
cSubmit.addEventListener('click',()=>{
  const ph=(cPhone.value||'').trim(),nm=(cName.value||'').trim(),sn=(cSurname.value||'').trim();
  if(ph.replace(/\D/g,'').length<10){alert('Укажите телефон');return;}
  if(!nm){alert('Укажите имя');return;}
  submit({tg:tgUser,phone:ph,name:(nm+' '+sn).trim()});
});
let sending=false;
async function submit(identity){
  if(sending||!cur)return;sending=true;
  const body=Object.assign({game_id:cur.id,seats:seatCount,consent:true},identity);
  try{const res=await fetch(API+'join',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify(body)});const d=await res.json();
    if(!res.ok||d.error){alert((d.error&&d.error.message)||'Не удалось записаться');sending=false;return;}
    doneText.textContent=cur.title+' · '+dayLabel(cur.d)+' · '+cur.time+'. '+(d.message||'');show('done');
  }catch(e){alert('Ошибка сети, попробуйте ещё раз');}
  sending=false;
}
window.gwAuth=function(user){
  tgUser=user;
  cName.value=user.first_name||'';cSurname.value=user.last_name||'';cPhone.value='';
  contactSub.textContent=kindFull(cur.kind)+' · '+dayLabel(cur.d)+' · '+cur.time+' · мест: '+seatCount;
  show('contact');
};
root.addEventListener('click',e=>{const o=e.target.closest('[data-g]');if(o){openGame(o.getAttribute('data-g'));}});
// ✕ закрытие модалки-хоста (Flexbe/любой сайт): ищем кнопку закрытия контейнера, иначе Esc
const xBtn=root.querySelector('[data-gw-close]');
if(xBtn)xBtn.addEventListener('click',()=>{
  const m=root.closest('[class*="modal"],[class*="popup"],[data-modal],[role="dialog"]');
  const sel='[data-modal-close],[data-popup-close],.modal__close,.popup__close,[class*="close"],[aria-label="Закрыть"],[aria-label="Close"]';
  let b=m&&m.querySelector(sel);
  if(b&&b!==xBtn){b.click();return;}
  document.dispatchEvent(new KeyboardEvent('keydown',{key:'Escape',keyCode:27,which:27,bubbles:true}));
});
loadWeek();
}
