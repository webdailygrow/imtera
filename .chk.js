
function qs(s){return document.querySelector(s);}
function setSteps(n){for(var i=1;i<=5;i++){var b=document.getElementById('sb'+i);if(b)b.classList.toggle('on',i===n);}}
function roleSel(v){v=+v;document.querySelectorAll('#st-staff .rolepane').forEach(function(p,idx){p.classList.toggle('on',idx===v);});window.scrollTo({top:0});}
function openCreate(name,type){var t=name.replace(/^\S+\s/,'');var c=document.getElementById('create-card');
  c.innerHTML='<span class="modal-x" onclick="closeM()">&times;</span><div class="auth-step">Новая услуга</div><h3>'+name+'</h3><p class="sub">'+type+' · появится в записи у клиента и в виджете</p>'
   +'<input class="tin" value="'+t+' · новая" style="margin-bottom:10px">'
   +'<div style="display:flex;gap:10px;margin-bottom:10px"><input class="tin" placeholder="Цена, ₽"><input class="tin" placeholder="Мест / часов"></div>'
   +'<button class="ybtn block" onclick="closeM()">Создать и опубликовать</button>';
  document.getElementById('m-create').classList.add('open');}
function closeM(){document.querySelectorAll('.modal-bg').forEach(function(m){m.classList.remove('open');});}
function go(step){
  closeM();
  if(step===1){show('st-site');setSteps(1);}
  if(step===2){show('st-site');setSteps(2);qs('#m-login').classList.add('open');}
  if(step===3){show('st-site');setSteps(3);qs('#m-code').classList.add('open');}
  if(step===4){show('st-lk');setSteps(4);renderCatalog();lk('home',qs('[data-p=home]'));}
  window.scrollTo({top:0});
}
function openCabinet(){if(window.parent!==window&&window.parent.svSwitch){window.parent.svSwitch('lk');}else{location.href='sunvolley_cabinet.html';}}
var PENDING=null;
function bookStart(name,when,price){PENDING={name:name,when:when,price:price};closeM();qs('#m-login').classList.add('open');}
function openCode(){closeM();qs('#m-code').classList.add('open');}
function payPending(){closeM();if(PENDING)openPay(PENDING.name,PENDING.when,PENDING.price);}
function openEntry(){closeM();qs('#m-entry').classList.add('open');}
var SLOTS={'Аренда корта':[['Сб 3 окт, 11:00 · Корт 1','2 400 ₽/ч'],['Сб 3 окт, 19:00 · Корт 2','2 400 ₽/ч'],['Вс 4 окт, 10:00 · Корт 1','2 400 ₽/ч']],'Корт с тренером':[['Сб 3 окт, 12:00 · Мартынов','3 400 ₽/ч'],['Вс 4 окт, 18:00 · Орлова','3 400 ₽/ч']],'Тренировка':[['Сб 3 окт, 10:00 · Детская Пляжка','1 500 ₽'],['Сб 3 окт, 19:00 · Классика ЦСКА','1 200 ₽'],['Сб 3 окт, 20:30 · Пляжка','1 400 ₽']],'Кэмп / выезд':[['Турция. Яхтинг · 10–17 окт','150 000 ₽'],['Кемп в Турции · 24 окт – 1 ноя','от 29 000 ₽'],['Кимры · 6–8 ноя','от 14 000 ₽']]};
function openSlots(cat){closeM();var list=(SLOTS[cat]||[]);var card=document.getElementById('slots-card');card.innerHTML='<span class="modal-x" onclick="closeM()">×</span>'+'<div style="font-size:13px;color:#9bbcf5;cursor:pointer;margin-bottom:8px" onclick="openEntry()">‹ Назад</div>'+'<h3>'+cat+'</h3><p class="sub">Выберите доступный слот</p>'+list.map(function(s){return '<div class="pay-opt" onclick="bookStart(''+cat+'',''+s[0]+'',''+s[1]+'')"><div class="pm"><div class="pt">'+s[0]+'</div><div class="ps">'+s[1]+'</div></div><div class="radio"></div></div>';}).join('')+'<div style="font-size:11px;color:var(--ink-3,#8a94a6);text-align:center;margin-top:10px">Далее: подтверждение телефона и оплата</div>';document.getElementById('m-slots').classList.add('open');}
/* когда виджет встроен в объединённый прототип — прячем собственную плашку, тумблер даёт обёртка */
if(window.parent!==window){var _pr=document.querySelector('.proto');if(_pr)_pr.style.display='none';}
function show(id){document.querySelectorAll('.stage').forEach(function(s){s.classList.toggle('on',s.id===id);});}
function openCaptcha(){closeM();qs('#m-captcha').classList.add('open');}
function openAuth(){closeM();qs('#m-auth').classList.add('open');}
function phoneFocus(){var i=qs('#phone-in');if(i.value.indexOf('_')>-1){var p=i.value.indexOf('_');i.setSelectionRange(p,p);}}
function maskPhone(el){
  var d=el.value.replace(/\D/g,'');
  if(d[0]==='8')d='7'+d.slice(1);
  if(d[0]!=='7')d='7'+d;
  d=d.slice(0,11);
  var r='+7 (';
  var t=d.slice(1);
  r+=(t.slice(0,3)||'___');
  r+=') '+(t.slice(3,6)||'___');
  r+='-'+(t.slice(6,8)||'__');
  r+='-'+(t.slice(8,10)||'__');
  el.value=r;
}
/* ===== Унифицированный каталог (модель YCLIENTS) ===== */
var PRESETS={
  volley:{brand:'SUN<span>VOLLEY</span>',sub:'Тренировки, аренда и кемпы',cats:['Все','Тренировки','Аренда','Кемпы'],services:[
    {cat:'Тренировки',type:'group',title:'Детская пляжка · Мякинино',badge:'Дети',meta:'Сб 10:00–12:00 · Международная 20',people:['А','К','Р'],cap:'8 мест',price:'1 500 ₽'},
    {cat:'Тренировки',type:'group',title:'Классический · зал ЦСКА',badge:'Средний',meta:'Сб 19:00–20:30 · тренер Мартынов',people:['М','И','О','+5'],cap:'4 места',price:'1 200 ₽'},
    {cat:'Аренда',type:'resource',title:'Пляжный корт · Мякинино',badge:'Ресурс',meta:'Аренда по часам · корт 1',cap:'свободно',price:'3 500 ₽',unit:'/ч'},
    {cat:'Кемпы',type:'event',title:'Кемп Турция · октябрь',ban:['🏖️','linear-gradient(135deg,#f2994a,#eb5757)'],meta:'11–18 окт 2026 · классика + пляж',price:'от 68 000 ₽',unit:'/чел',pay:'предоплата 20 000 ₽'},
    {cat:'Кемпы',type:'event',title:'Кемп Кимры',ban:['🌲','linear-gradient(135deg,#9b51e0,#2f80ed)'],meta:'6–8 ноя 2026 · интенсив',price:'от 16 000 ₽',unit:'/чел',pay:'предоплата 5 000 ₽'}
  ]},
  barber:{brand:'BOSS<span>BARBER</span>',sub:'Стрижки, борода и уход',cats:['Все','Стрижки','Борода','Комплекс'],services:[
    {cat:'Стрижки',type:'appointment',title:'Мужская стрижка',badge:'60 мин',meta:'Сегодня 14:00 · барбер Артём',cap:'свободно',price:'1 800 ₽'},
    {cat:'Борода',type:'appointment',title:'Моделирование бороды',badge:'40 мин',meta:'Сегодня 15:30 · барбер Игорь',cap:'свободно',price:'1 200 ₽'},
    {cat:'Комплекс',type:'appointment',title:'Стрижка + борода',badge:'90 мин',meta:'Завтра 12:00 · барбер Артём',cap:'свободно',price:'2 700 ₽'},
    {cat:'Комплекс',type:'event',title:'Выездной груминг на съёмку',ban:['🎬','linear-gradient(135deg,#3a3a3a,#777)'],meta:'по согласованию дат',price:'от 15 000 ₽',unit:'',pay:'предоплата 5 000 ₽'}
  ]},
  clinic:{brand:'DENTA<span>LAB</span>',sub:'Приём врачей и процедуры',cats:['Все','Стоматология','Гигиена','Диагностика'],services:[
    {cat:'Стоматология',type:'appointment',title:'Консультация стоматолога',badge:'30 мин',meta:'Сегодня 11:00 · д-р Ким',cap:'свободно',price:'1 000 ₽'},
    {cat:'Гигиена',type:'appointment',title:'Профессиональная чистка',badge:'60 мин',meta:'Завтра 10:00 · гигиенист Орлова',cap:'свободно',price:'4 500 ₽'},
    {cat:'Диагностика',type:'appointment',title:'КТ челюсти',badge:'15 мин',meta:'Сегодня 13:20 · кабинет 3',cap:'свободно',price:'2 200 ₽'},
    {cat:'Гигиена',type:'group',title:'Школа гигиены · группа',badge:'Группа',meta:'Сб 12:00 · до 6 человек',people:['А','М','+2'],cap:'6 мест',price:'800 ₽'}
  ]}
};
var VERT='volley', ACAT='Все';
var CLK='<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>';
function esc(s){return String(s).replace(/'/g,"\\'");}
function setVert(v){VERT=v;ACAT='Все';
  ['volley','barber','clinic'].forEach(function(x){var b=document.getElementById('v-'+x);if(b)b.classList.toggle('on',x===v);});
  document.getElementById('biz-brand').innerHTML=PRESETS[v].brand;
  renderCatalog();
}
function renderCatalog(){
  var P=PRESETS[VERT]; if(!P)return;
  var sub=document.getElementById('book-sub'); if(sub)sub.textContent='Выберите услугу и запишитесь — '+P.sub.toLowerCase();
  var cats=document.getElementById('book-cats');
  cats.innerHTML=P.cats.map(function(c){return '<button class="fchip'+(c===ACAT?' on':'')+'" onclick="setCat(\''+esc(c)+'\')">'+c+'</button>';}).join('');
  var list=P.services.filter(function(s){return ACAT==='Все'||s.cat===ACAT;});
  var cards=list.filter(function(s){return s.type!=='event';});
  var events=list.filter(function(s){return s.type==='event';});
  var html='';
  cards.forEach(function(s){
    var people=s.people?'<div class="parts">'+s.people.map(function(p){return '<div class="p'+(/\+/.test(p)?' more':'')+'">'+p+'</div>';}).join('')+'<div class="free p">+</div></div>':'';
    var label=s.type==='resource'?'Забронировать':'Записаться';
    html+='<div class="tr-card"><div class="tr-top"><div class="tr-nm">'+s.title+'</div><span class="tr-badge">'+s.badge+'</span></div>'
      +'<div class="tr-meta"><div class="mr">'+CLK+s.meta+'</div></div>'+people
      +'<div class="tr-foot"><div class="tr-price">'+s.price+' <small>· '+s.cap+(s.unit||'')+'</small></div>'
      +'<button class="ybtn" onclick="openPay(\''+esc(s.title)+'\',\''+esc(s.meta)+'\',\''+esc(s.price)+'\')">'+label+'</button></div></div>';
  });
  if(events.length){
    html+='<div class="camp-grid" style="margin-top:14px">'+events.map(function(s){
      return '<div class="camp"><div class="ban" style="background:'+s.ban[1]+'">'+s.ban[0]+'</div><div class="body"><div class="cn">'+s.title+'</div><div class="cm"><span>'+s.meta+'</span></div><div class="cp">'+s.price+' <small>'+(s.unit||'')+'</small></div><button class="ybtn block" onclick="openPay(\''+esc(s.title)+'\',\''+esc(s.meta)+'\',\''+esc(s.pay)+'\')">Забронировать</button></div></div>';
    }).join('')+'</div>';
  }
  document.getElementById('cat-root').innerHTML=html||'<div class="flow-tip">Нет услуг в этой категории.</div>';
}
function setCat(c){ACAT=c;renderCatalog();}
function myTab(i,el){
  el.parentNode.querySelectorAll('.tab2').forEach(function(t){t.classList.remove('on');});el.classList.add('on');
  document.querySelectorAll('#lk-my .my-grp').forEach(function(g,idx){g.hidden=(idx!==i);});
}
function abTab(i,el){
  el.parentNode.querySelectorAll('.tab2').forEach(function(t){t.classList.remove('on');});el.classList.add('on');
  document.querySelectorAll('#lk-ab .ab-grp').forEach(function(g,idx){g.hidden=(idx!==i);});
}
function lk(p,el){
  document.querySelectorAll('.lkpane').forEach(function(x){x.classList.toggle('on',x.id==='lk-'+p);});
  document.querySelectorAll('.snav').forEach(function(x){x.classList.remove('on');});
  if(el)el.classList.add('on'); else {var d=qs('[data-p='+p+']'); if(d)d.classList.add('on');}
}
var payTimer=null;
function startPayTimer(){clearInterval(payTimer);var t=900;var el=document.getElementById('pay-timer');payTimer=setInterval(function(){t--;if(t<0){clearInterval(payTimer);return;}var m=Math.floor(t/60),ss=t%60;if(el)el.textContent='Время на оплату '+m+':'+(ss<10?'0':'')+ss;},1000);}
function openPay(name,when,price){
  var card=document.getElementById('pay-card');
  var noAbo=/Абонемент|Кемп|Кэмп|Новый год|Рождество|Выезд/.test(name)||/предоплата/.test(price);
  var abonementOpt = (!noAbo) ?
    '<div class="pay-opt sel" onclick="selPay(this)"><div class="pic">🎟️</div><div class="pm"><div class="pt">Списать с абонемента</div><div class="ps">Осталось 3 из 8 занятий</div></div><div class="radio"></div></div>' : '';
  card.innerHTML='<span class="modal-x" onclick="closeM()">×</span>'
   +'<div id="pay-timer" style="background:#fef3c7;color:#92400e;font-size:12px;font-weight:700;text-align:center;padding:7px;border-radius:9px;margin-bottom:12px">Время на оплату 15:00</div>'
   +'<h3>Запись и оплата</h3>'
   +'<p class="sub">'+name+' · '+when+'</p>'
   +abonementOpt
   +'<div class="pay-opt'+(abonementOpt?'':' sel')+'" onclick="selPay(this)"><div class="pic">💳</div><div class="pm"><div class="pt">Оплатить '+price+'</div><div class="ps">Картой через ЮKassa</div></div><div class="radio"></div></div>'
   +'<div class="pay-opt" onclick="selPay(this)"><div class="pic">📱</div><div class="pm"><div class="pt">СБП · по QR</div><div class="ps">Система быстрых платежей</div></div><div class="radio"></div></div>'
   +'<button class="ybtn block" style="margin-top:8px" onclick="paid()">Оплатить '+price+'</button>'
   +'<div style="font-size:11px;color:#8a94a6;text-align:center;margin-top:10px;line-height:1.5">Нажимая «Оплатить», вы соглашаетесь с политикой конфиденциальности и офертой. Подтверждение и напоминания придут в Макс или Telegram.</div>';
  document.getElementById('m-pay').classList.add('open');
  startPayTimer();
}
function selPay(el){el.parentNode.querySelectorAll('.pay-opt').forEach(function(x){x.classList.remove('sel');});el.classList.add('sel');}
function paid(){clearInterval(payTimer);
  document.getElementById('pay-card').innerHTML='<div class="ok-c">✓</div><h3 style="text-align:center">Запись оплачена</h3><p class="sub" style="text-align:center">Готово! Подтверждение, детали брони и напоминание отправлены в Макс / Telegram. Чек об оплате — на e-mail.</p><button class="ybtn block" onclick="closeM()">Готово</button>';
}
