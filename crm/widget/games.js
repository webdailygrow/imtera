(function(){
const CSS_HREF='https://crm.imtera.ru/widget/games.css';
const TEMPLATE="<section class=\"gw-step\" data-step=\"list\"><h2 class=\"gw-h gw-title\">Запись на игры</h2><div class=\"gw-list\" data-games><div class=\"gw-load\">Загрузка…</div></div></section><section class=\"gw-step\" data-step=\"game\" hidden><button type=\"button\" class=\"gw-back\" data-back-list>← Все игры</button><div class=\"gw-gwrap\"><div class=\"gw-gleft\" data-ginfo></div><div class=\"gw-gright\"><div class=\"gw-gros\" data-gros></div><div class=\"gw-seats\"><span class=\"gw-seats-l\">Количество мест</span><div class=\"gw-stepper\"><button type=\"button\" class=\"gw-sbtn\" data-seat-dec>−</button><b data-seat>1</b><button type=\"button\" class=\"gw-sbtn\" data-seat-inc>+</button></div></div><div class=\"gw-foot\"><button type=\"button\" class=\"gw-join\" data-join>Записаться</button></div></div></div></section><section class=\"gw-step\" data-step=\"auth\" hidden><button type=\"button\" class=\"gw-back\" data-back-game>← Назад</button><div class=\"gw-auth2\"><div class=\"gw-aside\" data-authinfo></div><div class=\"gw-amain\"><h2 class=\"gw-h\">Войти или зарегистрироваться</h2><div class=\"gw-gated\" data-gated><button type=\"button\" class=\"gw-join gw-tgbtn\" data-tgbtn><svg class=\"gw-tgico\" viewBox=\"0 0 24 24\" fill=\"currentColor\" aria-hidden=\"true\"><path d=\"M9.78 18.65l.28-4.23 7.68-6.92c.34-.31-.07-.46-.52-.19L7.74 13.3 3.64 12c-.88-.25-.89-.86.2-1.3l15.97-6.16c.73-.33 1.43.18 1.15 1.3l-2.72 12.81c-.19.91-.74 1.13-1.5.71L12.6 16.3l-1.99 1.93c-.23.23-.42.42-.83.42z\"/></svg> Войти через Telegram</button></div><label class=\"gw-check\"><input type=\"checkbox\" data-c1> <span>Я принимаю условия <a href=\"/dogovor-oferta/\" target=\"_blank\" rel=\"noopener\">Публичной оферты</a></span></label><p class=\"gw-cerr\" data-cerr1>Необходимо принять условия публичной оферты</p><label class=\"gw-check\"><input type=\"checkbox\" data-c2> <span>Я даю <a href=\"/politika-konfidenczialnosti/\" target=\"_blank\" rel=\"noopener\">согласие на обработку персональных данных</a></span></label><p class=\"gw-cerr\" data-cerr2>Необходимо дать согласие на обработку персональных данных</p></div></div></section><section class=\"gw-step\" data-step=\"contact\" hidden><button type=\"button\" class=\"gw-back\" data-back-auth>← Назад</button><h2 class=\"gw-h\">Ваши данные</h2><p class=\"gw-sub\" data-contact-sub></p><div class=\"gw-form\"><input type=\"tel\" data-c-phone placeholder=\"Телефон, +7…\" autocomplete=\"tel\"><input type=\"text\" data-c-name placeholder=\"Имя\" autocomplete=\"given-name\"><input type=\"text\" data-c-surname placeholder=\"Фамилия\" autocomplete=\"family-name\"><button type=\"button\" class=\"gw-join\" data-contact-submit>Записаться</button></div></section><section class=\"gw-step\" data-step=\"done\" hidden><div class=\"gw-done\">✓ Готово</div><p class=\"gw-sub\" data-done-text></p><button type=\"button\" class=\"gw-back\" data-back-list style=\"margin-top:8px\">← К списку игр</button></section>";
function ensureAssets(){if(!document.querySelector('link[data-gw-css]')){var l=document.createElement('link');l.rel='stylesheet';l.href=CSS_HREF;l.setAttribute('data-gw-css','1');document.head.appendChild(l);}}
function initWidget(root){
const MODE=root.getAttribute('data-gw-mode')||'game'; // game | training | camp
ensureAssets();if(!root.querySelector('[data-step]'))root.innerHTML=TEMPLATE;
const API='https://crm.imtera.ru/api/public.php?r=';
const WD=['воскресенье','понедельник','вторник','среда','четверг','пятница','суббота'];
const WDS=['Пн','Вт','Ср','Чт','Пт','Сб','Вс'];
const MO=['января','февраля','марта','апреля','мая','июня','июля','августа','сентября','октября','ноября','декабря'];
const MOS=['янв','фев','мар','апр','мая','июн','июл','авг','сен','окт','ноя','дек'];
const DAYS=5;
const CAMP_SPAN=120;
const DEFAULT_IMG='/img/55036013.jpg';
const TRAINER_IMG={'Станислав Саломатов':'/img/55049263.jpg'};
function trainerImg(n){return TRAINER_IMG[(n||'').trim()]||'';}
function initials(n){return (n||'').trim().split(/\s+/).map(w=>w[0]||'').slice(0,2).join('').toUpperCase();}
function trAvatar(n,big){const img=trainerImg(n),c='gw-trav'+(big?' big':'');return img?'<span class="'+c+'"><img src="'+esc(img)+'" alt=""></span>':'<span class="'+c+' ph">'+esc(initials(n))+'</span>';}
function locParts(loc){return (loc||'').split('·').map(s=>s.trim()).filter(Boolean);}
function campKids(g){return /детск/i.test((g.title||'')+' '+(g.level||''))?'kids':'adult';}
function trainKind(g){return /детск/i.test(g.title||'')?'kids':'adult';}
function isPast(g){if((g.kind||'')==='camp'){return new Date(g.d+'T23:59:59').getTime()<Date.now();}const t=new Date(g.d+'T'+(g.time_start||'00:00')+':00');return t.getTime()<Date.now();}
function inMode(g){const k=g.kind||'game';return MODE==='camp'?k==='camp':MODE==='training'?k==='training':k!=='training'&&k!=='camp';}
let games=[],cur=null,seatCount=1,week=today0(),selDay=null,filter='all';
const listEl=root.querySelector('[data-games]'),seatEl=root.querySelector('[data-seat]'),gated=root.querySelector('[data-gated]'),tgBtn=root.querySelector('[data-tgbtn]'),c1=root.querySelector('[data-c1]'),c2=root.querySelector('[data-c2]'),cerr1=root.querySelector('[data-cerr1]'),cerr2=root.querySelector('[data-cerr2]'),authInfo=root.querySelector('[data-authinfo]'),cPhone=root.querySelector('[data-c-phone]'),cName=root.querySelector('[data-c-name]'),cSurname=root.querySelector('[data-c-surname]'),cSubmit=root.querySelector('[data-contact-submit]'),contactSub=root.querySelector('[data-contact-sub]'),doneText=root.querySelector('[data-done-text]');
const titleEl=root.querySelector('.gw-title');if(titleEl)titleEl.textContent=MODE==='camp'?'Запись на кемпы':MODE==='training'?'Запись на тренировки':'Запись на игры';
function iso(d){return d.getFullYear()+'-'+String(d.getMonth()+1).padStart(2,'0')+'-'+String(d.getDate()).padStart(2,'0');}
function addDays(d,n){const x=new Date(d);x.setDate(x.getDate()+n);return x;}
function today0(){const x=new Date();x.setHours(0,0,0,0);return x;}
function dayLabel(ds){const d=new Date(ds+'T00:00:00');return WD[d.getDay()].charAt(0).toUpperCase()+WD[d.getDay()].slice(1)+', '+d.getDate()+' '+MO[d.getMonth()];}
function toH(t){const p=(t||'0:0').split(':');return (+p[0])+((+p[1]||0)/60);}
function esc(s){return(s==null?'':String(s)).replace(/[<>&]/g,c=>({'<':'&lt;','>':'&gt;','&':'&amp;'}[c]));}
function kindFull(k){return k==='training'?'Тренировка':k==='camp'?'Кемп':'Игра';}
function shortDate(ds){const d=new Date(ds+'T00:00:00');return WDS[(d.getDay()+6)%7]+' '+d.getDate()+' '+MO[d.getMonth()];}
function row(l,v){return '<div class="gw-gr"><span class="gw-gl">'+l+'</span><span class="gw-gv">'+v+'</span></div>';}
function lrow(l,v){return '<div class="gw-irow"><span class="gw-ilabel">'+l+'</span><span class="gw-ival">'+v+'</span></div>';}
function lvl(g){return (g.level&&!/^\s*любой\s*$/i.test(g.level))?g.level:'';} // «любой» не показываем
function show(s){root.querySelectorAll('.gw-step').forEach(el=>{el.hidden=el.dataset.step!==s;});}
async function loadWeek(silent){
  const from=MODE==='camp'?today0():week,to=addDays(from,(MODE==='camp'?CAMP_SPAN:DAYS)-1);
  if(!silent)listEl.innerHTML='<div class="gw-load">Загрузка…</div>';
  try{const res=await fetch(API+'games&from='+iso(from)+'&to='+iso(to));const d=await res.json();if(d.error)throw 0;games=(d.games||[]).filter(inMode);renderList();}
  catch(e){if(!silent)listEl.innerHTML='<div class="gw-load">Не удалось загрузить. Обновите страницу.</div>';}
}
function hoursWord(h){if(h%1!==0)return 'часа';const n=h%100;if(n>=11&&n<=14)return 'часов';const dd=h%10;if(dd===1)return 'час';if(dd>=2&&dd<=4)return 'часа';return 'часов';}
function dur(g){let h=toH(g.time_end)-toH(g.time_start);if(h<0)h+=24;const s=(h%1===0)?String(h):String(h).replace('.',',');return s+' '+hoursWord(h);}
function fmtPrice(p){return String(p).replace(/\B(?=(\d{3})+(?!\d))/g,' ');}
function isClosed(g){return g.status && g.status!=='open';}
function rowHtml(g){
  const kind=g.kind||'game',closed=isClosed(g),full=g.free<=0;
  const sub=[g.title,lvl(g)].filter(Boolean).join(' • ');
  const tr=(kind==='training'&&g.courts)?'<div class="gw-r-trainer">'+trAvatar(g.courts)+'<span>'+esc(g.courts)+'</span></div>':'';
  const btn=closed?'<span class="gw-rbtn closed">Запись закрыта</span>':'<span class="gw-rbtn">'+(full?'В резерв':'Записаться')+'</span>';
  return '<div class="gw-r'+(closed?' is-closed':'')+'" data-g="'+g.id+'">'
    +'<div class="gw-r-time"><b>'+g.time_start+' – '+g.time_end+'</b><span>'+dur(g)+'</span></div>'
    +'<div class="gw-r-mid"><span class="gw-badge '+kind+'">'+kindFull(kind)+'</span>'+(sub?'<div class="gw-r-sub">'+esc(sub)+'</div>':'')+tr+'</div>'
    +'<div class="gw-r-end"><span class="gw-cap'+(full?' full':'')+'">'+g.filled+' из '+g.capacity+' мест</span><span class="gw-r-price">'+fmtPrice(g.price)+' ₽</span>'+btn+'</div>'
  +'</div>';
}
function campCard(g){
  const closed=isClosed(g),full=g.free<=0;
  const btn=closed?'<span class="gw-rbtn closed">Запись закрыта</span>':'<span class="gw-rbtn">'+(full?'В резерв':'Забронировать место')+'</span>';
  const price=g.price>0?'<span class="gw-r-price">'+fmtPrice(g.price)+' ₽</span>':'';
  return '<div class="gw-r gw-campr'+(closed?' is-closed':'')+'" data-g="'+g.id+'">'
    +'<div class="gw-r-mid"><span class="gw-badge camp">Кемп</span><div class="gw-camp-title">'+esc(g.title||'Кемп')+'</div>'
      +(g.level?'<div class="gw-r-sub">'+esc(g.level)+'</div>':'')
      +(g.location?'<div class="gw-camp-loc">'+esc(g.location)+'</div>':'')+'</div>'
    +'<div class="gw-r-end">'+price+btn+'</div>'
  +'</div>';
}
function renderCamps(){
  const list=games.filter(g=>!isPast(g)).sort((a,b)=>a.d.localeCompare(b.d));
  const rows=list.length?list.map(campCard).join(''):'<div class="gw-empty-day">Ближайших кемпов нет. Скоро добавим новые.</div>';
  listEl.innerHTML='<div class="gw-rows">'+rows+'</div>';
}
function renderList(){
  if(MODE==='camp'){renderCamps();return;}
  const days=[...Array(DAYS)].map((_,i)=>addDays(week,i)),dayIso=days.map(iso);
  const hasDay=ds=>games.some(g=>g.d===ds&&!isPast(g));
  if(!selDay||!dayIso.includes(selDay)) selDay=dayIso.find(hasDay)||dayIso[0];
  let tabs='<button type="button" class="gw-arrow" data-wk="-1">‹</button>';
  days.forEach((d,i)=>{const ds=dayIso[i],has=hasDay(ds);
    tabs+='<button type="button" class="gw-tab'+(ds===selDay?' on':'')+(has?'':' empty')+'" data-day="'+ds+'"><span>'+WDS[(d.getDay()+6)%7]+'</span><b>'+d.getDate()+' '+MOS[d.getMonth()]+'</b></button>';});
  tabs+='<button type="button" class="gw-arrow" data-wk="1">›</button>';
  let chips='';
  if(MODE==='training'){const F=[['all','Все'],['adult','Взрослая'],['kids','Детская']];
    F.forEach(a=>{chips+='<button type="button" class="gw-chip'+(filter===a[0]?' on':'')+'" data-filter="'+a[0]+'">'+a[1]+'</button>';});}
  const list=games.filter(g=>g.d===selDay&&!isPast(g)&&(MODE!=='training'||filter==='all'||trainKind(g)===filter)).sort((a,b)=>a.time_start.localeCompare(b.time_start));
  const rows=list.length?list.map(rowHtml).join(''):'<div class="gw-empty-day">На этот день записей нет.</div>';
  listEl.innerHTML='<div class="gw-toolbar"><div class="gw-daystrip">'+tabs+'</div>'+(chips?'<div class="gw-filters">'+chips+'</div>':'')+'</div><div class="gw-rows">'+rows+'</div>';
}
listEl.addEventListener('click',e=>{
  const day=e.target.closest('[data-day]');if(day){selDay=day.getAttribute('data-day');renderList();return;}
  const fl=e.target.closest('[data-filter]');if(fl){filter=fl.getAttribute('data-filter');renderList();return;}
  const wk=e.target.closest('[data-wk]');if(wk){week=addDays(week,(+wk.getAttribute('data-wk'))*DAYS);selDay=null;loadWeek(true);}
});
async function openGame(id){
  try{const res=await fetch(API+'game&id='+id);const d=await res.json();if(d.error)throw 0;cur=d.game;renderGame(d.game,d.main||[],d.reserve_list||[]);show('game');}
  catch(e){alert('Не удалось открыть запись');}
}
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
  const full=g.free<=0,kind=g.kind||'game',camp=kind==='camp';
  const ginfo=root.querySelector('[data-ginfo]'),gros=root.querySelector('[data-gros]');
  const img=g.image||DEFAULT_IMG;
  ginfo.innerHTML=
    '<div class="gw-gimg '+kind+'">'+(img?'<img src="'+esc(img)+'" alt="">':'<span class="gw-gimg-ph">🏐</span>')+'<span class="gw-gimg-badge '+kind+'">'+kindFull(kind)+'</span></div>'
    +'<h3 class="gw-gtitle">'+esc(g.title||kindFull(kind))+'</h3>'
    +(lvl(g)?'<p class="gw-gdesc">'+esc(lvl(g))+'</p>':'')
    +'<div class="gw-ginfo-rows">'
      +(camp?'':lrow('Дата', shortDate(g.d)))
      +(camp?'':lrow('Время', g.time_start+' – '+g.time_end+' ('+dur(g)+')'))
      +(camp&&lvl(g)?lrow('Когда', esc(g.level)):'')
      +(function(){const p=locParts(g.location);return (p[0]?lrow('Локация', esc(p[0])):'')+(p[1]?lrow('Адрес', esc(p[1])):'');})()
      +((kind==='training'&&g.courts)?lrow('Тренер', esc(g.courts)):'')
      +lrow('Мест', g.capacity)
    +'</div>'
    +(g.price>0?'<div class="gw-gprice"><span>Стоимость</span><b>'+fmtPrice(g.price)+' ₽</b></div>':'');
  gros.innerHTML=camp?'':
     '<div class="gw-rosblk"><div class="gw-rost">Основа <b class="gw-pcnt'+(full?' full':'')+'">'+g.filled+'/'+g.capacity+'</b></div><div class="gw-avgrid">'+avatars(main,g.filled)+'</div></div>'
    +((g.reserve>0||full)?'<div class="gw-rosblk"><div class="gw-rost">Резерв <b>'+g.reserve+'</b></div><div class="gw-avgrid">'+avatars(reserve,g.reserve)+'</div></div>':'');
  const jb=root.querySelector('[data-join]');
  jb.disabled=false;jb.textContent=camp?(full?'В резерв':'Забронировать'):(full?'В резерв':'Записаться');
}
root.querySelector('[data-seat-dec]').addEventListener('click',()=>{if(seatCount>1){seatCount--;seatEl.textContent=seatCount;}});
root.querySelector('[data-seat-inc]').addEventListener('click',()=>{if(seatCount<5){seatCount++;seatEl.textContent=seatCount;}});
function authRecap(g){
  const camp=(g.kind||'')==='camp',p=locParts(g.location);
  return '<div class="gw-gt">'+kindFull(g.kind)+'</div>'
    +(camp?'':row('Дата', shortDate(g.d)))
    +(camp?'':row('Время', g.time_start+' – '+g.time_end))
    +(camp&&g.level?row('Когда', esc(g.level)):'')
    +(p[0]?row('Локация', esc(p[0])):'')
    +(p[1]?row('Адрес', esc(p[1])):'')
    +((g.kind==='training'&&g.courts)?row('Тренер', esc(g.courts)):'')
    +(g.price>0?row('Цена', '<b>'+g.price+' ₽</b>'):'')
    +row('Количество мест', '<b>'+seatCount+'</b>')
    +(g.description&&g.description!==g.title?row('Описание', esc(g.description)):'');
}
root.querySelector('[data-join]').addEventListener('click',()=>{
  authInfo.innerHTML=authRecap(cur);
  show('auth');loadTg();gate();
});
root.querySelector('[data-back-game]').addEventListener('click',()=>show('game'));
root.querySelector('[data-back-auth]').addEventListener('click',()=>show('auth'));
root.querySelectorAll('[data-back-list]').forEach(b=>b.addEventListener('click',()=>{loadWeek();show('list');}));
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
  contactSub.textContent=kindFull(cur.kind)+' · '+(cur.title||'')+' · мест: '+seatCount;
  show('contact');
};
root.addEventListener('click',e=>{const o=e.target.closest('[data-g]');if(o){openGame(o.getAttribute('data-g'));}});
// Не закрывать модалку кликом по пустому месту (оверлею); крестик внутри (Flexbe inside) работает штатно
const modalSec=root.closest('[data-is="modal"]');
if(modalSec){
  const data=modalSec.querySelector('.modal-data');
  // блокируем только клики по оверлею ЭТОЙ модалки (её секции вне .modal-data); общий .modal-list не трогаем
  const blocker=e=>{if(e.target===modalSec||(modalSec.contains(e.target)&&data&&!data.contains(e.target))){e.stopImmediatePropagation();e.preventDefault();}};
  ['pointerdown','mousedown','click'].forEach(t=>modalSec.addEventListener(t,blocker,true));
}
loadWeek();
}
function initAll(){document.querySelectorAll('[data-gw]').forEach(r=>{if(!r.hasAttribute('data-gw-init')){r.setAttribute('data-gw-init','1');initWidget(r);}});}
if(document.readyState!=='loading')initAll();else document.addEventListener('DOMContentLoaded',initAll);
})();
