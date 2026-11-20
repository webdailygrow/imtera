const root=document.querySelector('[data-gw]');if(root){
const API='https://crm.imtera.ru/api/public.php?r=';
const WD=['воскресенье','понедельник','вторник','среда','четверг','пятница','суббота'];
const WDS=['Пн','Вт','Ср','Чт','Пт','Сб','Вс'];
const MO=['января','февраля','марта','апреля','мая','июня','июля','августа','сентября','октября','ноября','декабря'];
const MOS=['янв','фев','мар','апр','мая','июн','июл','авг','сен','окт','ноя','дек'];
let games=[],cur=null,partner='',week=today0();
const listEl=root.querySelector('[data-games]'),wkLabel=root.querySelector('[data-wk-label]'),gheadEl=root.querySelector('[data-ghead]'),partsEl=root.querySelector('[data-parts]'),pcountEl=root.querySelector('[data-pcount]'),plus=root.querySelector('[data-plus]'),partnerEl=root.querySelector('[data-partner]'),hint=root.querySelector('[data-hint]'),gated=root.querySelector('[data-gated]'),tgBox=root.querySelector('[data-tg]'),c1=root.querySelector('[data-c1]'),c2=root.querySelector('[data-c2]'),nameEl=root.querySelector('[data-name]'),phoneEl=root.querySelector('[data-phone]'),phoneBtn=root.querySelector('[data-phone-submit]'),doneText=root.querySelector('[data-done-text]'),authSub=root.querySelector('[data-auth-sub]');
function iso(d){return d.getFullYear()+'-'+String(d.getMonth()+1).padStart(2,'0')+'-'+String(d.getDate()).padStart(2,'0');}
function addDays(d,n){const x=new Date(d);x.setDate(x.getDate()+n);return x;}
function today0(){const x=new Date();x.setHours(0,0,0,0);return x;}
function dayLabel(ds){const d=new Date(ds+'T00:00:00');return WD[d.getDay()].charAt(0).toUpperCase()+WD[d.getDay()].slice(1)+', '+d.getDate()+' '+MO[d.getMonth()];}
function toH(t){const p=(t||'0:0').split(':');return (+p[0])+((+p[1]||0)/60);}
function esc(s){return(s==null?'':String(s)).replace(/[<>&]/g,c=>({'<':'&lt;','>':'&gt;','&':'&amp;'}[c]));}
function kindLabel(k){return k==='training'?'Трен.':'Игра';}
function kindFull(k){return k==='training'?'Тренировка':'Игра';}
function shortDate(ds){const d=new Date(ds+'T00:00:00');return WDS[(d.getDay()+6)%7]+' '+d.getDate()+' '+MO[d.getMonth()];}
const IC={
  cal:'<svg class="gw-ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="4.5" width="18" height="17" rx="2"/><path d="M16 2.5v4M8 2.5v4M3 9.5h18"/></svg>',
  loc:'<svg class="gw-ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M20 10c0 6-8 11-8 11s-8-5-8-11a8 8 0 0116 0z"/><circle cx="12" cy="10" r="2.6"/></svg>',
  rub:'<svg class="gw-ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M8 21V4h5.5a4.5 4.5 0 010 9H6m0 4h8"/></svg>',
  usr:'<svg class="gw-ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M17 21v-1.5a4 4 0 00-4-4H7a4 4 0 00-4 4V21"/><circle cx="10" cy="7" r="4"/></svg>',
  note:'<svg class="gw-ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M4 6h16M4 12h16M4 18h11"/></svg>'
};
function show(s){root.querySelectorAll('.gw-step').forEach(el=>{el.hidden=el.dataset.step!==s;});}
function isMobile(){return window.matchMedia('(max-width:640px)').matches;}
async function loadWeek(){
  const mon=week,sun=addDays(week,6);
  wkLabel.textContent=mon.getDate()+'–'+sun.getDate()+' '+MOS[sun.getMonth()];
  listEl.innerHTML='<div class="gw-load">Загрузка игр…</div>';
  try{const res=await fetch(API+'games&from='+iso(mon)+'&to='+iso(sun));const d=await res.json();if(d.error)throw 0;games=d.games||[];renderList();}
  catch(e){listEl.innerHTML='<div class="gw-load">Не удалось загрузить игры. Обновите страницу.</div>';}
}
function renderList(){ isMobile()?renderDays():renderGrid(); }
function blockInner(g,full){return '<div class="gw-btime">'+g.time_start+' – '+g.time_end+'</div><div class="gw-bkind">'+kindFull(g.kind)+'</div><div class="gw-bprice">'+g.price+' ₽</div><div class="gw-bfree">'+g.filled+' из '+g.capacity+'</div>';}
function renderGrid(){
  const days=[...Array(7)].map((_,i)=>addDays(week,i));
  let START=10,END=20;
  games.forEach(g=>{let s=toH(g.time_start),e=toH(g.time_end);if(e<=s)e+=24;START=Math.min(START,Math.floor(s));END=Math.max(END,Math.ceil(e));});
  const ROW=44,hrs=END-START;const today=iso(new Date());
  let tl='';for(let h=START;h<END;h++)tl+='<div class="gw-tl" style="height:'+ROW+'px">'+h+':00</div>';
  let cols='';
  days.forEach(d=>{
    const ds=iso(d),dayG=games.filter(g=>g.d===ds);
    let blk='';
    dayG.forEach(g=>{let s=toH(g.time_start),e=toH(g.time_end);if(e<=s)e+=24;const full=g.free<=0;
      blk+='<div class="gw-blk '+(g.kind==='training'?'train':'game')+(full?' full':'')+'" data-g="'+g.id+'" style="top:'+((s-START)*ROW)+'px;height:'+((e-s)*ROW-5)+'px">'+blockInner(g,full)+'</div>';});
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
root.querySelectorAll('[data-wk]').forEach(b=>b.addEventListener('click',()=>{const v=+b.getAttribute('data-wk');week=v===0?today0():addDays(week,v*7);loadWeek();}));
let rz;window.addEventListener('resize',()=>{clearTimeout(rz);rz=setTimeout(()=>{if(!root.querySelector('[data-step="list"]').hidden)renderList();},150);});
async function openGame(id){
  try{const res=await fetch(API+'game&id='+id);const d=await res.json();if(d.error)throw 0;cur=d.game;renderGame(d.game,d.participants||[]);show('game');}
  catch(e){alert('Не удалось открыть игру');}
}
function renderGame(g,parts){
  partner='';plus.checked=false;partnerEl.hidden=true;partnerEl.value='';
  const full=g.free<=0;
  let avs='';parts.forEach(p=>{avs+='<span class="gw-av" title="'+esc(p.name||'')+'">'+esc((p.name||'?')[0]||'?')+'</span>';if(p.partner)avs+='<span class="gw-av gw-av2" title="'+esc(p.partner)+'">'+esc((p.partner||'+')[0]||'+')+'</span>';});
  gheadEl.innerHTML='<div class="gw-gt">'+kindFull(g.kind)+'</div>'
    +'<div class="gw-gr">'+IC.cal+'<span>'+shortDate(g.d)+' | '+g.time_start+' – '+g.time_end+'</span></div>'
    +(g.location?'<div class="gw-gr">'+IC.loc+'<span>'+esc(g.location)+'</span></div>':'')
    +'<div class="gw-gr">'+IC.rub+'<span><b>'+g.price+' ₽</b></span></div>'
    +'<div class="gw-gr">'+IC.usr+'<span class="gw-pcnt'+(full?' full':'')+'">'+g.filled+'/'+g.capacity+'</span><span class="gw-avs">'+avs+'</span></div>'
    +(g.description?'<div class="gw-gr">'+IC.note+'<span>'+esc(g.description)+'</span></div>':'');
  const jb=root.querySelector('[data-join]');
  if(full){jb.disabled=true;jb.textContent='Мест нет';}else{jb.disabled=false;jb.textContent='Записаться';}
}
plus.addEventListener('change',()=>{partnerEl.hidden=!plus.checked;if(!plus.checked)partnerEl.value='';});
root.querySelector('[data-join]').addEventListener('click',()=>{
  partner=plus.checked?(partnerEl.value||'').trim():'';
  if(plus.checked&&!partner){alert('Укажите имя напарника');return;}
  authSub.textContent=cur.title+' · '+dayLabel(cur.d)+' · '+cur.time+(partner?' · с напарником '+partner:'');
  show('auth');gate();
});
root.querySelector('[data-back-game]').addEventListener('click',()=>show('game'));
root.querySelectorAll('[data-back-list]').forEach(b=>b.addEventListener('click',()=>{loadWeek();show('list');}));
let tgLoaded=false;function renderTg(){if(tgLoaded)return;tgLoaded=true;const s=document.createElement('script');s.src='https://telegram.org/js/telegram-widget.js?22';s.async=true;s.setAttribute('data-telegram-login','crmsunvolleybot');s.setAttribute('data-size','large');s.setAttribute('data-radius','10');s.setAttribute('data-onauth','gwAuth(user)');s.setAttribute('data-request-access','write');tgBox.appendChild(s);}
function gate(){const ok=c1.checked&&c2.checked;gated.style.opacity=ok?'1':'.35';gated.style.pointerEvents=ok?'auto':'none';hint.style.display=ok?'none':'block';if(ok)renderTg();}
c1.addEventListener('change',gate);c2.addEventListener('change',gate);
let sending=false;
async function submit(identity){
  if(sending||!cur)return;sending=true;
  const body=Object.assign({game_id:cur.id,partner_name:partner,consent:true},identity);
  try{const res=await fetch(API+'join',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify(body)});const d=await res.json();
    if(!res.ok||d.error){alert((d.error&&d.error.message)||'Не удалось записаться');sending=false;return;}
    doneText.textContent=cur.title+' · '+dayLabel(cur.d)+' · '+cur.time+'. '+(d.message||'');show('done');
  }catch(e){alert('Ошибка сети, попробуйте ещё раз');}
  sending=false;
}
window.gwAuth=function(user){submit({tg:user});};
phoneBtn.addEventListener('click',()=>{const nm=(nameEl.value||'').trim(),ph=(phoneEl.value||'').trim();if(!nm||ph.replace(/\D/g,'').length<10){alert('Укажите имя и телефон');return;}submit({name:nm,phone:ph});});
root.addEventListener('click',e=>{const o=e.target.closest('[data-g]');if(o){openGame(o.getAttribute('data-g'));}});
loadWeek();
}
