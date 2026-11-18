const root=document.querySelector('[data-bw]');if(root){
const API='https://crm.imtera.ru/api/public.php?r=';
const WD=['вс','пн','вт','ср','чт','пт','сб'];
const MO=['янв','фев','мар','апр','май','июн','июл','авг','сен','окт','ноя','дек'];
const DATES=[...Array(7)].map((_,i)=>{const d=new Date();d.setDate(d.getDate()+i);return d;});
let dateIdx=0,step=1;
let COURTS=[],HOURS=[],cells={};
const sel=new Set();
const datesEl=root.querySelector('[data-dates]'),gridEl=root.querySelector('[data-grid]'),nextBtn=root.querySelector('[data-next]'),backBtn=root.querySelector('[data-back]'),summaryEl=root.querySelector('[data-summary]'),hint=root.querySelector('[data-hint]'),gated=root.querySelector('[data-gated]'),tgBox=root.querySelector('[data-tg]'),c1=root.querySelector('[data-c1]'),c2=root.querySelector('[data-c2]'),doneText=root.querySelector('[data-done-text]'),nameEl=root.querySelector('[data-name]'),phoneEl=root.querySelector('[data-phone]'),phoneBtn=root.querySelector('[data-phone-submit]');
function fmtDate(d){return d.getDate()+' '+MO[d.getMonth()];}
function iso(d){return d.getFullYear()+'-'+String(d.getMonth()+1).padStart(2,'0')+'-'+String(d.getDate()).padStart(2,'0');}
function renderDates(){datesEl.innerHTML='';DATES.forEach((d,i)=>{const b=document.createElement('button');b.type='button';b.className='bw-date'+(i===dateIdx?' on':'');b.innerHTML='<span>'+WD[d.getDay()]+'</span><b>'+d.getDate()+'</b>';b.onclick=()=>{dateIdx=i;sel.clear();renderDates();loadSlots();upd();};datesEl.appendChild(b);});}
async function loadSlots(){const d=DATES[dateIdx];gridEl.innerHTML='<tbody><tr><td class="bw-load">Загрузка расписания…</td></tr></tbody>';try{const res=await fetch(API+'slots&date='+iso(d));const data=await res.json();if(data.error)throw 0;cells=data.cells||{};if(data.courts&&data.courts.length)COURTS=data.courts;if(data.hours&&data.hours.length)HOURS=data.hours;renderGrid();}catch(e){gridEl.innerHTML='<tbody><tr><td class="bw-load">Не удалось загрузить расписание. Обновите страницу.</td></tr></tbody>';}}
function renderGrid(){let h='<thead><tr><th></th>'+COURTS.map(c=>'<th>'+c.name+'</th>').join('')+'</tr></thead><tbody>';HOURS.forEach(hr=>{h+='<tr><td class="bw-time">'+String(hr).padStart(2,'0')+':00</td>';COURTS.forEach(c=>{const key=c.id+'_'+hr,cell=cells[key]||{status:'busy',price:0},free=cell.status==='free',on=sel.has(key),cls=on?'sel':(free?'free':'busy');h+='<td><button type="button" class="cell '+cls+'" data-k="'+key+'" '+(free?'':'disabled')+'>'+(free?cell.price+' ₽':'')+'</button></td>';});h+='</tr>';});h+='</tbody>';gridEl.innerHTML=h;gridEl.querySelectorAll('.cell.free,.cell.sel').forEach(b=>{b.onclick=()=>{const k=b.dataset.k;sel.has(k)?sel.delete(k):sel.add(k);renderGrid();upd();};});}
function selList(){return[...sel].map(k=>{const p=k.split('_').map(Number),c=COURTS.find(x=>x.id===p[0])||{name:''},cell=cells[k]||{price:0};return{court_id:p[0],hour:p[1],court:c.name,time:String(p[1]).padStart(2,'0')+':00',price:cell.price};}).sort((a,b)=>a.hour-b.hour);}
function total(){return selList().reduce((s,x)=>s+x.price,0);}
function upd(){if(step===1){nextBtn.disabled=sel.size===0;nextBtn.textContent=sel.size?('Продолжить · '+sel.size+' ч'):'Выберите слот';}}
function renderSummary(){const d=DATES[dateIdx];summaryEl.innerHTML=selList().map(x=>'<div class="bw-row"><span>'+x.court+'</span><span>'+fmtDate(d)+', '+x.time+'</span><b>'+x.price+' ₽</b></div>').join('')+'<div class="bw-total">Итого: '+total()+' ₽ за '+sel.size+' ч</div>';}
let tgLoaded=false;function renderTg(){if(tgLoaded)return;tgLoaded=true;const s=document.createElement('script');s.src='https://telegram.org/js/telegram-widget.js?22';s.async=true;s.setAttribute('data-telegram-login','crmsunvolleybot');s.setAttribute('data-size','large');s.setAttribute('data-radius','10');s.setAttribute('data-onauth','bwAuth(user)');s.setAttribute('data-request-access','write');tgBox.appendChild(s);}
function gate(){const ok=c1.checked&&c2.checked;gated.style.opacity=ok?'1':'.35';gated.style.pointerEvents=ok?'auto':'none';hint.style.display=ok?'none':'block';if(ok)renderTg();}
function show(s){step=s;root.querySelectorAll('.bw-step').forEach(el=>{el.hidden=el.dataset.step!=String(s);});backBtn.hidden=(s===1||s==='done');nextBtn.hidden=(s===3||s==='done');if(s===1)upd();if(s===2){renderSummary();nextBtn.disabled=false;nextBtn.textContent='Продолжить';}if(s===3)gate();}
let sending=false;
async function submit(identity){if(sending)return;sending=true;const d=DATES[dateIdx];const body=Object.assign({date:iso(d),items:selList().map(x=>({court_id:x.court_id,hour:x.hour})),consent:true},identity);try{const res=await fetch(API+'book',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify(body)});const data=await res.json();if(!res.ok||data.error){const err=data.error||{};alert(err.message||'Не удалось оформить бронь');if(err.code==='slot_taken'){show(1);loadSlots();}sending=false;return;}doneText.textContent=selList().map(x=>x.court+' '+x.time).join(', ')+' · '+fmtDate(d)+' · '+total()+' ₽. '+(data.message||'Менеджер подтвердит бронь.');show('done');}catch(e){alert('Ошибка сети, попробуйте ещё раз');}sending=false;}
window.bwAuth=function(user){submit({tg:user});};
phoneBtn.addEventListener('click',()=>{const nm=(nameEl.value||'').trim(),ph=(phoneEl.value||'').trim();if(!nm||ph.replace(/\D/g,'').length<10){alert('Укажите имя и телефон');return;}submit({name:nm,phone:ph});});
c1.addEventListener('change',gate);c2.addEventListener('change',gate);
nextBtn.addEventListener('click',()=>{if(step===1&&sel.size)show(2);else if(step===2)show(3);});
backBtn.addEventListener('click',()=>{if(step===2)show(1);else if(step===3)show(2);});
(async function init(){renderDates();try{const res=await fetch(API+'meta');const m=await res.json();if(m.courts)COURTS=m.courts;if(m.hours)HOURS=m.hours;}catch(e){}await loadSlots();show(1);})();
}
