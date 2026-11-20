const root=document.querySelector('[data-gw]');if(root){
const API='https://crm.imtera.ru/api/public.php?r=';
const WD=['воскресенье','понедельник','вторник','среда','четверг','пятница','суббота'];
const WDS=['Пн','Вт','Ср','Чт','Пт','Сб','Вс'];
const MO=['января','февраля','марта','апреля','мая','июня','июля','августа','сентября','октября','ноября','декабря'];
const MOS=['янв','фев','мар','апр','мая','июн','июл','авг','сен','окт','ноя','дек'];
const DAYS=5;
let games=[],cur=null,seatCount=1,week=today0();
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
  wkLabel.textContent=mon.getDate()+' '+MOS[mon.getMonth()]+' – '+sun.getDate()+' '+MOS[sun.getMonth()];
  listEl.innerHTML='<div class="gw-load">Загрузка игр…</div>';
  try{const res=await fetch(API+'games&from='+iso(mon)+'&to='+iso(sun));const d=await res.json();if(d.error)throw 0;games=d.games||[];renderList();}
  catch(e){listEl.innerHTML='<div class="gw-load">Не удалось загрузить игры. Обновите страницу.</div>';}
}
function renderList(){ isMobile()?renderDays():renderGrid(); }
function blockInner(g,full){return '<span class="gw-bbadge">'+kindFull(g.kind)+'</span><div class="gw-btime">'+g.time_start+' – '+g.time_end+'</div><div class="gw-bprice">'+g.price+' ₽</div><div class="gw-bfree">'+g.filled+' из '+g.capacity+'</div>';}
// раскладка пересекающихся игр по полосам внутри дня (как в календаре)
function layoutDay(dayG){
  const evs=dayG.map(g=>{let s=toH(g.time_start),e=toH(g.time_end);if(e<=s)e+=24;return {g,s,e};}).sort((a,b)=>a.s-b.s||a.e-b.e);
  let i=0;
  while(i<evs.length){
    let j=i,maxEnd=evs[i].e;
    while(j+1<evs.length && evs[j+1].s<maxEnd){ j++; maxEnd=Math.max(maxEnd,evs[j].e); }
    const cluster=evs.slice(i,j+1),laneEnd=[];
    cluster.forEach(ev=>{let lane=laneEnd.findIndex(end=>end<=ev.s);if(lane<0){lane=laneEnd.length;laneEnd.push(ev.e);}else laneEnd[lane]=ev.e;ev.lane=lane;});
    cluster.forEach(ev=>ev.lanes=laneEnd.length);
    i=j+1;
  }
  return evs;
}
function renderGrid(){
  const days=[...Array(DAYS)].map((_,i)=>addDays(week,i));
  let START=10,END=20;
  games.forEach(g=>{let s=toH(g.time_start),e=toH(g.time_end);if(e<=s)e+=24;START=Math.min(START,Math.floor(s));END=Math.max(END,Math.ceil(e));});
  const ROW=44,hrs=END-START;const today=iso(new Date());
  let tl='';for(let h=START;h<END;h++)tl+='<div class="gw-tl" style="height:'+ROW+'px">'+h+':00</div>';
  let cols='';
  days.forEach(d=>{
    const ds=iso(d),dayG=games.filter(g=>g.d===ds);
    let blk='';
    layoutDay(dayG).forEach(ev=>{const g=ev.g,full=g.free<=0,w=100/ev.lanes,left=ev.lane*w;
      blk+='<div class="gw-blk '+(g.kind==='training'?'train':'game')+(full?' full':'')+'" data-g="'+g.id+'" style="top:'+((ev.s-START)*ROW)+'px;height:'+((ev.e-ev.s)*ROW-5)+'px;left:calc('+left+'% + 2px);width:calc('+w+'% - 4px)">'+blockInner(g,full)+'</div>';});
    cols+='<div class="gw-col"><div class="gw-ch'+(ds===today?' today':'')+'"><span>'+WDS[(d.getDay()+6)%7]+'</span><b>'+d.getDate()+'</b></div><div class="gw-cbody" style="height:'+(hrs*ROW)+'px">'+blk+'</div></div>';
  });
  listEl.innerHTML='<div class="gw-grid"><div class="gw-tcol"><div class="gw-ch gw-corner"></div><div class="gw-tbody">'+tl+'</div></div><div class="gw-cols">'+cols+'</div></div>';
}
function renderDays(){
  const byDay={};games.forEach(g=>{(byDay[g.d]=byDay[g.d]||[]).push(g);});
  const keys=Object.keys(byDay).sort();
  if(!keys.length){listEl.innerHTML='<div class="gw-load">На этой неделе игр нет. Листайте ›.</div>';return;}
  let h='';
  keys.forEach(ds=>{
    h+='<div class="gw-day">'+dayLabel(ds)+'</div>';
    byDay[ds].forEach(g=>{const full=g.free<=0;
      h+='<div class="gw-card'+(g.kind==='training'?' train':'')+'" data-g="'+g.id+'"><div class="gw-crow"><span class="gw-ctime">'+g.time_start+' – '+g.time_end+'</span><span class="gw-cap'+(full?' full':'')+'">'+g.filled+' из '+g.capacity+'</span></div>'
        +'<div class="gw-cmeta">'+kindFull(g.kind)+' · '+g.price+' ₽</div></div>';});
  });
  listEl.innerHTML=h;
}
root.querySelectorAll('[data-wk]').forEach(b=>b.addEventListener('click',()=>{const v=+b.getAttribute('data-wk');week=v===0?today0():addDays(week,v*DAYS);loadWeek();}));
let rz;window.addEventListener('resize',()=>{clearTimeout(rz);rz=setTimeout(()=>{if(!root.querySelector('[data-step="list"]').hidden)renderList();},150);});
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
function renderGame(g,main,reserve){
  seatCount=1;seatEl.textContent='1';
  const full=g.free<=0;
  gheadEl.innerHTML='<div class="gw-ginfo">'
      +'<div class="gw-gt">'+kindFull(g.kind)+'</div>'
      +row('Дата и время', shortDate(g.d)+' | '+g.time_start+' – '+g.time_end)
      +(g.location?row('Локация', esc(g.location)):'')
      +row('Цена', '<b>'+g.price+' ₽</b>')
      +(g.description?row('Описание', esc(g.description)):'')
    +'</div>'
    +'<div class="gw-gros">'
      +'<div class="gw-rosblk"><div class="gw-rost">Основа <b class="gw-pcnt'+(full?' full':'')+'">'+g.filled+'/'+g.capacity+'</b></div><div class="gw-avgrid">'+avatars(main,g.filled)+'</div></div>'
      +((g.reserve>0||full)?'<div class="gw-rosblk"><div class="gw-rost">Резерв <b>'+g.reserve+'</b></div><div class="gw-avgrid">'+avatars(reserve,g.reserve)+'</div></div>':'')
    +'</div>';
  const jb=root.querySelector('[data-join]');
  jb.disabled=false;jb.textContent=full?'В резерв':'Записаться';
}
root.querySelector('[data-seat-dec]').addEventListener('click',()=>{if(seatCount>1){seatCount--;seatEl.textContent=seatCount;}});
root.querySelector('[data-seat-inc]').addEventListener('click',()=>{if(seatCount<5){seatCount++;seatEl.textContent=seatCount;}});
function authRecap(g){
  return '<div class="gw-gt">'+kindFull(g.kind)+'</div>'
    +row('Дата и время', shortDate(g.d)+' | '+g.time_start+' – '+g.time_end)
    +(g.location?row('Локация', esc(g.location)):'')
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
  if(window.Telegram&&window.Telegram.Login&&window.Telegram.Login.auth){
    window.Telegram.Login.auth({bot_id:TG_BOT_ID,request_access:'write'},u=>{if(u)gwAuth(u);});
  }else{loadTg();alert('Telegram ещё загружается, нажмите ещё раз через секунду');}
});
function gate(){const ok=c1.checked&&c2.checked;gated.style.opacity=ok?'1':'.5';gated.style.pointerEvents=ok?'auto':'none';cerr1.style.display=c1.checked?'none':'block';cerr2.style.display=c2.checked?'none':'block';}
c1.addEventListener('change',gate);c2.addEventListener('change',gate);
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
loadWeek();
}
