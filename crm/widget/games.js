const root=document.querySelector('[data-gw]');if(root){
const API='https://crm.imtera.ru/api/public.php?r=';
const WD=['воскресенье','понедельник','вторник','среда','четверг','пятница','суббота'];
const MO=['января','февраля','марта','апреля','мая','июня','июля','августа','сентября','октября','ноября','декабря'];
let games=[],cur=null,partner='';
const listEl=root.querySelector('[data-games]'),gheadEl=root.querySelector('[data-ghead]'),partsEl=root.querySelector('[data-parts]'),pcountEl=root.querySelector('[data-pcount]'),plus=root.querySelector('[data-plus]'),partnerEl=root.querySelector('[data-partner]'),hint=root.querySelector('[data-hint]'),gated=root.querySelector('[data-gated]'),tgBox=root.querySelector('[data-tg]'),c1=root.querySelector('[data-c1]'),c2=root.querySelector('[data-c2]'),nameEl=root.querySelector('[data-name]'),phoneEl=root.querySelector('[data-phone]'),phoneBtn=root.querySelector('[data-phone-submit]'),doneText=root.querySelector('[data-done-text]'),authSub=root.querySelector('[data-auth-sub]');
function dayLabel(ds){const d=new Date(ds+'T00:00:00');return WD[d.getDay()].charAt(0).toUpperCase()+WD[d.getDay()].slice(1)+', '+d.getDate()+' '+MO[d.getMonth()];}
function esc(s){return(s==null?'':String(s)).replace(/[<>&]/g,c=>({'<':'&lt;','>':'&gt;','&':'&amp;'}[c]));}
function show(s){root.querySelectorAll('.gw-step').forEach(el=>{el.hidden=el.dataset.step!==s;});}
async function loadGames(){
  listEl.innerHTML='<div class="gw-load">Загрузка игр…</div>';
  try{const res=await fetch(API+'games');const d=await res.json();if(d.error)throw 0;games=d.games||[];renderList();}
  catch(e){listEl.innerHTML='<div class="gw-load">Не удалось загрузить игры. Обновите страницу.</div>';}
}
function renderList(){
  if(!games.length){listEl.innerHTML='<div class="gw-load">Пока нет открытых игр. Загляните позже.</div>';return;}
  const byDay={};games.forEach(g=>{(byDay[g.d]=byDay[g.d]||[]).push(g);});
  let h='';
  Object.keys(byDay).sort().forEach(ds=>{
    h+='<div class="gw-day">'+dayLabel(ds)+'</div>';
    byDay[ds].forEach(g=>{
      const full=g.free<=0;const pct=Math.min(100,Math.round(g.filled/g.capacity*100));
      h+='<div class="gw-card" data-g="'+g.id+'"><div class="gw-crow"><span class="gw-time">'+esc(g.time)+'</span>'
        +'<span class="gw-cap'+(full?' full':'')+'">'+g.filled+'/'+g.capacity+'</span></div>'
        +'<div class="gw-title">'+esc(g.title)+'</div>'
        +'<div class="gw-meta">Корты '+esc(g.courts)+' · уровень '+esc(g.level)+' · '+g.price+' ₽</div>'
        +'<div class="gw-bar"><i style="width:'+pct+'%"></i></div>'
        +'<button type="button" class="gw-open'+(full?' off':'')+'" data-g="'+g.id+'">'+(full?'Мест нет':'Записаться')+'</button>'
        +'</div>';
    });
  });
  listEl.innerHTML=h;
}
async function openGame(id){
  try{const res=await fetch(API+'game&id='+id);const d=await res.json();if(d.error)throw 0;cur=d.game;renderGame(d.game,d.participants||[]);show('game');}
  catch(e){alert('Не удалось открыть игру');}
}
function renderGame(g,parts){
  partner='';plus.checked=false;partnerEl.hidden=true;partnerEl.value='';
  const full=g.free<=0;
  gheadEl.innerHTML='<div class="gw-gd">'+dayLabel(g.d)+' · '+esc(g.time)+'</div>'
    +'<div class="gw-gt">'+esc(g.title)+'</div>'
    +'<div class="gw-gmeta"><span class="gw-cap'+(full?' full':'')+'">'+g.filled+'/'+g.capacity+' мест</span> · Корты '+esc(g.courts)+' · уровень '+esc(g.level)+' · <b>'+g.price+' ₽</b></div>';
  pcountEl.textContent=parts.length?('('+parts.length+')'):'';
  partsEl.innerHTML=parts.length?parts.map(p=>'<span class="gw-pi"><span class="gw-av">'+esc((p.name||'?')[0]||'?')+'</span>'+esc(p.name||'—')+(p.partner?' <span class="gw-p1">+'+esc(p.partner)+'</span>':'')+'</span>').join(''):'<span class="gw-pe">Пока никто не записался — будьте первым</span>';
  const jb=root.querySelector('[data-join]');
  if(full){jb.disabled=true;jb.textContent='Мест нет';}else{jb.disabled=false;jb.textContent='Записаться';}
}
plus.addEventListener('change',()=>{partnerEl.hidden=!plus.checked;if(!plus.checked)partnerEl.value='';});
root.querySelector('[data-join]').addEventListener('click',()=>{
  partner=plus.checked?(partnerEl.value||'').trim():'';
  if(plus.checked&&!partner){alert('Укажите имя напарника');return;}
  authSub.textContent='Игра: '+cur.title+' · '+dayLabel(cur.d)+' · '+cur.time+(partner?' · с напарником '+partner:'');
  show('auth');gate();
});
root.querySelector('[data-back-game]').addEventListener('click',()=>show('game'));
root.querySelectorAll('[data-back-list]').forEach(b=>b.addEventListener('click',()=>{loadGames();show('list');}));
// авторизация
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
loadGames();
}
