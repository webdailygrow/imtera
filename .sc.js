
function authTab(t){
  document.getElementById('auth-reg').hidden=t!=='reg';
  document.getElementById('auth-log').hidden=t!=='log';
  document.getElementById('tw-reg').classList.toggle('on',t==='reg');
  document.getElementById('tw-log').classList.toggle('on',t==='log');
}
function enterApp(){document.getElementById('st-auth').classList.remove('on');document.getElementById('st-app').classList.add('on');window.scrollTo({top:0});}
function logout(){document.getElementById('st-app').classList.remove('on');document.getElementById('st-auth').classList.add('on');window.scrollTo({top:0});}
function go(p,el){
  document.querySelectorAll('.pane').forEach(function(x){x.classList.remove('on');});
  document.getElementById('p-'+p).classList.add('on');
  document.querySelectorAll('.snav').forEach(function(x){x.classList.remove('on');});
  if(el)el.classList.add('on');
  if(p==='scen'){closeBuilder();}
  window.scrollTo({top:0});
}
function sub(s,el){
  document.querySelectorAll('.subpane').forEach(function(x){x.classList.remove('on');});
  document.getElementById('s-'+s).classList.add('on');
  el.parentNode.querySelectorAll('.subtab').forEach(function(x){x.classList.remove('on');});el.classList.add('on');
}
function openBuilder(){document.getElementById('scen-list').hidden=true;document.getElementById('scen-build').hidden=false;window.scrollTo({top:0});}
function closeBuilder(){document.getElementById('scen-list').hidden=false;document.getElementById('scen-build').hidden=true;}
function openRec(){document.getElementById('m-rec').classList.add('open');}
function closeRec(){document.getElementById('m-rec').classList.remove('open');}
function recView(v,el){
  document.getElementById('rec-jour').hidden=v!=='jour';
  document.getElementById('rec-list').hidden=v!=='list';
  el.parentNode.querySelectorAll('button').forEach(function(b){b.classList.remove('on');});el.classList.add('on');
}
function addRec(){
  var tb=document.getElementById('rec-body');
  var tr=document.createElement('tr');
  tr.innerHTML='<td class="td-n">Новый клиент</td><td><img class="ci" src="'+MAXIC+'"> Макс</td><td>Классический</td><td>Мартынов</td><td><span class="bdg new">Создано</span></td><td>только что</td>';
  tb.insertBefore(tr,tb.firstChild);
  closeRec();
  recView('list',document.querySelectorAll('.vtoggle button')[1]);
}
/* chart bars */
var data=[62,48,70,55,80,40,30,66,52,74,58,85,44,34];
document.getElementById('bars').innerHTML=data.map(function(v){return '<div class="bar" style="height:'+v+'%"></div>';}).join('');
var MAXIC=(document.querySelector('#rec-list img.ci')||{}).src||'';

/* ===== v3: карточка записи, оплаты, доступы, онлайн-запись ===== */
(function(){
  var css=''
  +'.dg-chip{display:inline-flex;align-items:center;gap:4px;font-size:11px;font-weight:600;padding:2px 8px;border-radius:6px}'
  +'.cc-max{background:#e8f0ff;color:#1a52be}.cc-tg{background:#e3f2fd;color:#0277bd}.cc-wa{background:#e8f5e9;color:#2e7d32}'
  +'.dg-st{font-size:11px;font-weight:600;padding:3px 10px;border-radius:20px;display:inline-block}'
  +'.st-ok{background:#dcfce7;color:#16a34a}.st-wait{background:#fef3c7;color:#b45309}.st-err{background:#fee2e2;color:#dc2626}.st-new{background:#eff4ff;color:#1d5bd4}'
  /* drawer */
  +'.dw{position:fixed;inset:0;background:rgba:(16,24,40,.35);background:rgba(16,24,40,.35);display:none;z-index:60}'
  +'.dw.open{display:block}'
  +'.dw-panel{position:absolute;top:0;right:0;height:100%;width:420px;max-width:94vw;background:#fff;box-shadow:-10px 0 40px rgba(16,24,40,.18);display:flex;flex-direction:column;animation:dwin .18s ease}'
  +'@keyframes dwin{from{transform:translateX(30px);opacity:.4}to{transform:none;opacity:1}}'
  +'.dw-h{display:flex;align-items:center;gap:12px;padding:18px 20px;border-bottom:1px solid var(--line)}'
  +'.dw-b{padding:18px 20px;overflow:auto;flex:1}'
  +'.dw-f{padding:14px 20px;border-top:1px solid var(--line);display:flex;gap:8px;flex-wrap:wrap}'
  +'.dw-x{margin-left:auto;cursor:pointer;color:var(--ink-3);background:none;border:0;font-size:20px;line-height:1}'
  +'.av{width:44px;height:44px;border-radius:50%;background:#eff4ff;color:#1d5bd4;display:flex;align-items:center;justify-content:center;font-weight:700}'
  +'.kv{display:flex;justify-content:space-between;gap:12px;padding:10px 0;border-bottom:1px dashed var(--line);font-size:13px}'
  +'.kv:last-child{border-bottom:0}.kv b{color:var(--ink);font-weight:600}.kv span{color:var(--ink-2)}'
  +'.tl{list-style:none;margin:14px 0 0;padding:0;font-size:12.5px;color:var(--ink-2)}'
  +'.tl li{position:relative;padding:0 0 12px 18px;border-left:2px solid var(--line);margin-left:4px}'
  +'.tl li::before{content:"";position:absolute;left:-5px;top:2px;width:8px;height:8px;border-radius:50%;background:var(--brand)}'
  +'.tl li:last-child{border-left-color:transparent}'
  +'.bn{display:inline-flex;align-items:center;gap:6px;padding:9px 14px;border-radius:9px;font:inherit;font-size:13px;font-weight:600;cursor:pointer;border:1px solid transparent}'
  +'.bn-pri{background:var(--brand);color:#fff}.bn-sec{background:#fff;color:var(--ink-2);border-color:var(--line)}.bn-gh{background:#f0f1f5;color:var(--ink-2)}'
  /* payments */
  +'.paysum{display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:14px;margin-bottom:18px}'
  +'.paytile{background:#fff;border:1px solid var(--line);border-radius:14px;padding:16px}'
  +'.paytile .n{font-size:22px;font-weight:800;margin-top:4px}.paytile .l{font-size:12px;color:var(--ink-3)}'
  /* roles */
  +'.rolecards{display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:12px;margin-bottom:20px}'
  +'.rolecard{border:1px solid var(--line);border-radius:12px;padding:14px;cursor:pointer}'
  +'.rolecard.on{border-color:var(--brand);box-shadow:0 0 0 2px rgba(29,91,212,.12)}'
  +'.rolecard h4{margin:0 0 4px;font-size:14px}.rolecard p{margin:0;font-size:12px;color:var(--ink-3)}'
  +'.rmx{width:100%;border-collapse:collapse;font-size:13px}.rmx th,.rmx td{padding:10px;border-bottom:1px solid var(--line);text-align:left}'
  +'.rmx th{font-size:11px;text-transform:uppercase;letter-spacing:.5px;color:var(--ink-4)}.rmx td.c{text-align:center}'
  +'.sw2{width:36px;height:20px;border-radius:20px;background:#d1d5db;position:relative;display:inline-block;cursor:pointer;transition:.15s}'
  +'.sw2.on{background:var(--brand)}.sw2::after{content:"";position:absolute;top:2px;left:2px;width:16px;height:16px;border-radius:50%;background:#fff;transition:.15s}.sw2.on::after{left:18px}'
  /* booking widget */
  +'.bk{max-width:460px;margin:0 auto}'
  +'.bk-steps{display:flex;gap:6px;margin-bottom:16px}'
  +'.bk-steps .s{flex:1;height:5px;border-radius:3px;background:var(--line)}.bk-steps .s.on{background:var(--brand)}'
  +'.bk-opt{display:flex;align-items:center;gap:12px;padding:13px 14px;border:1px solid var(--line);border-radius:12px;margin-bottom:10px;cursor:pointer}'
  +'.bk-opt:hover{border-color:#c7d2fe;background:#fafbff}'
  +'.bk-opt .ic{width:36px;height:36px;border-radius:9px;background:#eff4ff;color:#1d5bd4;display:flex;align-items:center;justify-content:center;font-weight:700}'
  +'.bk-opt .t{font-weight:600}.bk-opt .d{font-size:12px;color:var(--ink-3)}'
  +'.bk-sub{font-size:11px;text-transform:uppercase;letter-spacing:.5px;color:var(--ink-4);font-weight:700;margin:16px 0 8px}'
  +'.bk-pills{display:flex;flex-wrap:wrap;gap:8px;margin-bottom:4px}'
  +'.bk-pill{border:1px solid var(--line);background:#fff;border-radius:9px;padding:9px 16px;font:inherit;font-size:13px;font-weight:600;color:var(--ink-2);cursor:pointer}'
  +'.bk-pill.on{border-color:var(--brand);background:#eff4ff;color:var(--brand)}'
  +'.bk-chk{display:flex;align-items:center;gap:8px;font-size:13px;color:var(--ink-2);padding:8px 0;cursor:pointer}'
  +'.bk-timer{background:#fef3c7;color:#b45309;font-size:12px;font-weight:700;text-align:center;padding:8px;border-radius:9px;margin-bottom:12px}'
  +'.bk-cancel{font-size:11.5px;color:var(--ink-3);background:#fafbff;border:1px solid var(--line);border-radius:9px;padding:10px 12px;margin-bottom:12px;line-height:1.5}';
  var st=document.createElement('style');st.textContent=css;document.head.appendChild(st);

  var stage=document.querySelector('.main');

  /* ---- nav button: Оплаты ---- */
  var side=document.querySelector('.side'), sp=document.querySelector('.side-sp');
  function navBtn(p,label,svg,cnt){
    var b=document.createElement('button');b.className='snav';b.setAttribute('data-p',p);
    b.onclick=function(){go(p,b);};
    b.innerHTML=svg+label+(cnt?'<span class="cnt">'+cnt+'</span>':'');
    side.insertBefore(b,sp);return b;
  }
  navBtn('pay','Оплаты','<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="5" width="20" height="14" rx="2"/><path d="M2 10h20"/></svg>');

  function pane(id,html){var s=document.createElement('section');s.className='pane';s.id='p-'+id;s.innerHTML=html;stage.appendChild(s);return s;}

  /* ---- Оплаты ---- */
  var payRows=[
    ['Анна Петрова','cc-max','Макс','Классическая тренировка','1 200 ₽','ЮKassa','st-ok','Проведён','сегодня 19:02'],
    ['Игорь Соколов','cc-tg','Telegram','Аренда корта · 1 ч','1 800 ₽','СБП','st-ok','Проведён','сегодня 11:10'],
    ['Денис Лаптев','cc-max','Макс','Пляжка','900 ₽','ЮKassa','st-wait','Ждёт оплаты','ссылка отправлена'],
    ['Детская группа (8)','cc-wa','WhatsApp','Абонемент · 8 занятий','7 200 ₽','ЮKassa','st-ok','Проведён','вчера 18:40'],
    ['М. Орлова','cc-max','Макс','Возврат за отмену','−1 200 ₽','ЮKassa','st-err','Возврат','вчера 12:00']
  ];
  pane('pay',
    '<div class="page-head"><div><div class="h1">Оплаты</div><div class="sub">Транзакции по записям и абонементам. Приём через ЮKassa и СБП на реквизиты клиента.</div></div><button class="bn bn-sec">Выгрузить CSV</button></div>'
    +'<div class="paysum">'
    +'<div class="paytile"><div class="l">Поступления за 30 дней</div><div class="n">284 600 ₽</div></div>'
    +'<div class="paytile"><div class="l">Ждут оплаты</div><div class="n" style="color:#b45309">14 700 ₽</div></div>'
    +'<div class="paytile"><div class="l">Возвраты</div><div class="n" style="color:#dc2626">3 600 ₽</div></div>'
    +'<div class="paytile"><div class="l">Средний чек</div><div class="n">1 480 ₽</div></div>'
    +'</div>'
    +'<div class="card"><div class="card-t">Транзакции</div>'
    +'<table class="rmx"><thead><tr><th>Клиент</th><th>Канал</th><th>Назначение</th><th>Сумма</th><th>Метод</th><th>Статус</th><th>Когда</th></tr></thead><tbody>'
    +payRows.map(function(r){return '<tr style="cursor:pointer" class="pay-row"><td><b>'+r[0]+'</b></td><td><span class="dg-chip '+r[1]+'">'+r[2]+'</span></td><td>'+r[3]+'</td><td style="font-variant-numeric:tabular-nums;font-weight:600">'+r[4]+'</td><td>'+r[5]+'</td><td><span class="dg-st '+r[6]+'">'+r[7]+'</span></td><td style="color:var(--ink-3)">'+r[8]+'</td></tr>';}).join('')
    +'</tbody></table></div>');

  /* ---- Доступы (роли) ---- */
  var PRESETS={
    owner:{name:'Владелец',perm:[1,1,1,1,1,1]},
    admin:{name:'Администратор',perm:[1,1,1,1,0,0]},
    coach:{name:'Тренер',perm:[1,0,1,0,0,0]}
  };
  var SECTIONS=['Записи','Оплаты','Клиенты','Сценарии','Интеграции','Настройки'];
  function matrix(perm){
    return '<table class="rmx"><thead><tr><th>Раздел</th><th class="c">Доступ</th></tr></thead><tbody>'
      +SECTIONS.map(function(s,i){return '<tr><td>'+s+'</td><td class="c"><span class="sw2 mx-sw '+(perm[i]?'on':'')+'"></span></td></tr>';}).join('')
      +'</tbody></table>';
  }
  var accessHTML=''
    +'<div class="card" style="margin-bottom:20px" id="access-block"><div class="card-t">Пользователи и доступы</div><div class="card-s">роли задают, что видит и меняет сотрудник. Вход — по телефону через бота Макс или Telegram.</div>'
    +'<div class="rolecards" id="role-cards">'
    +Object.keys(PRESETS).map(function(k,i){var p=PRESETS[k];return '<div class="rolecard '+(i===0?'on':'')+'" data-role="'+k+'"><h4>'+p.name+'</h4><p>'+p.perm.reduce(function(a,b){return a+b;},0)+' из 6 разделов</p></div>';}).join('')
    +'</div><div id="role-matrix">'+matrix(PRESETS.owner.perm)+'</div></div>'
    +'<div class="card"><div class="card-t">Команда</div>'
    +'<table class="rmx"><thead><tr><th>Сотрудник</th><th>Роль</th><th>Вход</th><th>Статус</th></tr></thead><tbody>'
    +'<tr><td><b>Денис Т.</b></td><td>Владелец</td><td><span class="dg-chip cc-max">Макс</span></td><td><span class="dg-st st-ok">Активен</span></td></tr>'
    +'<tr><td><b>Мария О.</b></td><td>Тренер</td><td><span class="dg-chip cc-tg">Telegram</span></td><td><span class="dg-st st-ok">Активен</span></td></tr>'
    +'<tr><td><b>Пётр В.</b></td><td>Тренер</td><td><span class="dg-chip cc-max">Макс</span></td><td><span class="dg-st st-ok">Активен</span></td></tr>'
    +'<tr><td><b>Ольга Р.</b></td><td>Ресепшн</td><td>—</td><td><span class="dg-st st-wait">Приглашён</span></td></tr>'
    +'</tbody></table></div>';
  var setPane=document.getElementById('p-set');
  if(setPane){var holder=document.createElement('div');holder.innerHTML=accessHTML;while(holder.firstChild)setPane.appendChild(holder.firstChild);}

  /* role interactions */
  document.getElementById('role-cards').addEventListener('click',function(e){
    var c=e.target.closest('.rolecard');if(!c)return;
    this.querySelectorAll('.rolecard').forEach(function(x){x.classList.remove('on');});c.classList.add('on');
    document.getElementById('role-matrix').innerHTML=matrix(PRESETS[c.getAttribute('data-role')].perm);
  });
  if(setPane)setPane.addEventListener('click',function(e){
    if(e.target.classList.contains('mx-sw'))e.target.classList.toggle('on');
  });

  /* ---- Drawer: карточка записи ---- */
  var dw=document.createElement('div');dw.className='dw';dw.id='dw-appt';
  dw.innerHTML='<div class="dw-panel"><div class="dw-h"><span class="av" id="dw-av">АП</span><div><div style="font-weight:700" id="dw-name">Клиент</div><div style="font-size:12px;color:var(--ink-3)" id="dw-contact"></div></div><button class="dw-x" onclick="closeAppt()">×</button></div>'
    +'<div class="dw-b"><div style="margin-bottom:14px"><span class="dg-st" id="dw-status">—</span></div>'
    +'<div class="kv"><span>Услуга</span><b id="dw-serv"></b></div>'
    +'<div class="kv"><span>Сотрудник / ресурс</span><b id="dw-staff"></b></div>'
    +'<div class="kv"><span>Дата и время</span><b id="dw-time"></b></div>'
    +'<div class="kv"><span>Стоимость</span><b id="dw-price"></b></div>'
    +'<div class="kv"><span>Источник</span><b id="dw-src">Онлайн-запись</b></div>'
    +'<div style="font-size:11px;text-transform:uppercase;letter-spacing:.5px;color:var(--ink-4);font-weight:700;margin:18px 0 2px">История</div>'
    +'<ul class="tl"><li>Запись создана через бота</li><li>Напоминание за 24 ч отправлено</li><li id="dw-pay-ev">Ожидает оплаты</li></ul></div>'
    +'<div class="dw-f"><button class="bn bn-pri" id="dw-pay-btn">Оплатить</button><button class="bn bn-sec">Перенести</button><button class="bn bn-gh" style="margin-left:auto">Отменить</button></div></div>';
  document.body.appendChild(dw);
  dw.addEventListener('click',function(e){if(e.target===dw)closeAppt();});
  window.closeAppt=function(){dw.classList.remove('open');};
  function openAppt(d){
    document.getElementById('dw-name').textContent=d.name;
    document.getElementById('dw-av').textContent=d.name.split(' ').map(function(w){return w[0];}).slice(0,2).join('');
    document.getElementById('dw-contact').innerHTML='+7 999 ···-45-67 · <span class="dg-chip '+d.cc+'">'+d.ch+'</span>';
    var s=document.getElementById('dw-status');s.className='dg-st '+d.sc;s.textContent=d.stt;
    document.getElementById('dw-serv').textContent=d.serv;
    document.getElementById('dw-staff').textContent=d.staff;
    document.getElementById('dw-time').textContent=d.time;
    document.getElementById('dw-price').textContent=d.price;
    var paid=d.sc==='st-ok';
    document.getElementById('dw-pay-btn').style.display=paid?'none':'';
    document.getElementById('dw-pay-ev').textContent=paid?'Оплата проведена':'Ожидает оплаты';
    dw.classList.add('open');
  }

  /* click on journal appt */
  document.addEventListener('click',function(e){
    var a=e.target.closest('.appt');
    if(a&&document.getElementById('p-rec').contains(a)){
      var paid=/оплачено/i.test(a.textContent), wait=/ждёт|ожид/i.test(a.textContent);
      openAppt({name:(a.querySelector('b')||a).textContent.trim()||'Запись',cc:'cc-max',ch:'Макс',
        stt:paid?'Оплачено':wait?'Ждёт оплаты':'Новая',sc:paid?'st-ok':wait?'st-wait':'st-new',
        serv:(a.querySelectorAll('div,span')[1]||{}).textContent||'Тренировка',staff:'Тренер',time:'сегодня',price:'1 200 ₽'});
      return;
    }
    var pr=e.target.closest('.pay-row');
    if(pr){var td=pr.querySelectorAll('td');openAppt({name:td[0].textContent,cc:'cc-max',ch:td[1].textContent.trim(),
      stt:td[5].textContent.trim(),sc:(pr.querySelector('.dg-st')||{}).className.replace('dg-st ','')||'st-new',
      serv:td[2].textContent,staff:'—',time:td[6].textContent,price:td[3].textContent});return;}
    var lr=e.target.closest('#rec-body tr');
    if(lr){var c=lr.querySelectorAll('td');openAppt({name:c[0].textContent,cc:'cc-max',ch:(c[1]||{}).textContent||'Макс',
      stt:'Новая',sc:'st-new',serv:(c[2]||{}).textContent||'',staff:(c[3]||{}).textContent||'',time:(c[5]||{}).textContent||'',price:'1 200 ₽'});}
  });

  /* ---- Онлайн-запись (виджет клиента, превью) — Lunda-флоу ---- */
  var bk=document.createElement('div');bk.className='dw';bk.id='dw-book';
  bk.innerHTML='<div class="dw-panel"></div>';document.body.appendChild(bk);
  var bkStep=0, bkTimer=null;
  var bkState={serv:'Аренда корта',dur:'1 ч',date:'Пн 23 дек',time:'11:30 — 12:30',court:'Ultra Panoramic · Корт 1',tariff:3000,extras:{balls:false,water:false}};
  var bkTitles=['Услуга','Дата и длительность','Время и корт','Тренер и доп.услуги','Итого и оплата'];
  function bkExtrasSum(){return (bkState.extras.balls?300:0)+(bkState.extras.water?150:0);}
  function bkTotal(){return bkState.tariff+bkExtrasSum();}
  function fmt(n){return n.toLocaleString('ru-RU')+' ₽';}
  function stepBody(i){
    if(i===0)return opts([['Т','Тренировка','групповая · 60 мин','serv','Тренировка'],['А','Аренда корта','гибкий тариф по часам','serv','Аренда корта'],['К','Кемп','многодневное событие','serv','Кемп'],['Тр','Турнир','сетка + взнос','serv','Турнир']]);
    if(i===1)return '<div class="bk-sub">Дата</div>'+pills('date',[['Чт 11'],['Пт 12'],['Сб 13'],['Пн 23 дек']])
      +'<div class="bk-sub">Длительность</div>'+pills('dur',[['1 ч'],['1,5 ч'],['2 ч']]);
    if(i===2)return '<div class="bk-sub">Свободные слоты · тариф зависит от времени</div>'
      +opts([['11','11:30 — 12:30','3 000 ₽/ч · Корт 1','tariff',3000],['13','13:00 — 14:30','4 000 ₽/ч · Корт 2','tariff',4000],['19','19:00 — 20:00','4 000 ₽/ч · Корт 1','tariff',4000]])
      +'<label class="bk-chk"><input type="checkbox"> Со сменой корта</label>';
    if(i===3)return '<div class="bk-sub">Тренер (необязательно)</div>'
      +opts([['Д','Демьянов Павел','от 1000 ₽/чел · расчёт после тренировки','','skip'],['—','Без тренера','только корт','','skip']])
      +'<div class="bk-sub">Дополнительные услуги</div>'
      +'<label class="bk-chk"><input type="checkbox" data-ex="balls"'+(bkState.extras.balls?' checked':'')+'> Набор мячей · 300 ₽</label>'
      +'<label class="bk-chk"><input type="checkbox" data-ex="water"'+(bkState.extras.water?' checked':'')+'> Бутылка воды · 150 ₽</label>';
    /* summary */
    return '<div class="bk-timer" id="bk-timer">Время на оплату 15:00</div>'
      +'<table class="rmx" style="margin-bottom:12px"><tbody>'
      +'<tr><td>'+bkState.serv+'</td><td style="text-align:right">'+bkState.date+' · '+bkState.time+'</td></tr>'
      +'<tr><td>'+bkState.court+'</td><td style="text-align:right">'+bkState.dur+' · '+fmt(bkState.tariff)+'</td></tr>'
      +(bkState.extras.balls?'<tr><td>Набор мячей</td><td style="text-align:right">300 ₽</td></tr>':'')
      +(bkState.extras.water?'<tr><td>Бутылка воды</td><td style="text-align:right">150 ₽</td></tr>':'')
      +'<tr><td><b>Итого</b></td><td style="text-align:right;font-weight:800">'+fmt(bkTotal())+'</td></tr>'
      +'</tbody></table>'
      +'<div class="bk-cancel">Условия отмены: в течение 60 мин с момента оплаты — без удержания, полный возврат.</div>'
      +'<button class="bn bn-pri" data-done="1" style="width:100%;justify-content:center;margin-bottom:8px">Оплатить '+fmt(bkTotal())+' · ЮKassa / СБП</button>'
      +'<button class="bn bn-sec" data-done="1" style="width:100%;justify-content:center">Сплит-оплата · разделить на игроков</button>';
  }
  function opts(arr){return arr.map(function(o){return '<div class="bk-opt" data-next="1" data-k="'+(o[3]||'')+'" data-v="'+(o[4]!==undefined?o[4]:'')+'"><span class="ic">'+o[0]+'</span><div><div class="t">'+o[1]+'</div><div class="d">'+o[2]+'</div></div></div>';}).join('');}
  function pills(key,arr){return '<div class="bk-pills">'+arr.map(function(o){return '<button class="bk-pill" data-k="'+key+'" data-v="'+o[0]+'">'+o[0]+'</button>';}).join('')+'</div>';}
  function renderBk(i){
    bk.querySelector('.dw-panel').innerHTML='<div class="dw-h"><div style="font-weight:700">Онлайн-запись</div><div style="font-size:12px;color:var(--ink-3);margin-left:8px">превью виджета клиента</div><button class="dw-x" onclick="closeBook()">×</button></div>'
      +'<div class="dw-b"><div class="bk"><div class="bk-steps">'+bkTitles.map(function(_,j){return '<span class="s '+(j<=i?'on':'')+'"></span>';}).join('')+'</div>'
      +'<div style="font-weight:700;margin-bottom:12px">'+bkTitles[i]+'</div>'+stepBody(i)
      +(i>0?'<button class="bn bn-sec" data-back="1" style="margin-top:10px">← Назад</button>':'')
      +'</div></div>';
    if(i===4)startTimer();else stopTimer();
  }
  function startTimer(){stopTimer();var t=900;var el=document.getElementById('bk-timer');bkTimer=setInterval(function(){t--;if(t<0){stopTimer();return;}var m=Math.floor(t/60),s=t%60;if(el)el.textContent='Время на оплату '+m+':'+(s<10?'0':'')+s;},1000);}
  function stopTimer(){if(bkTimer){clearInterval(bkTimer);bkTimer=null;}}
  bk.addEventListener('click',function(e){
    if(e.target===bk)return closeBook();
    var pill=e.target.closest('.bk-pill');
    if(pill){bkState[pill.getAttribute('data-k')]=pill.getAttribute('data-v');pill.parentNode.querySelectorAll('.bk-pill').forEach(function(x){x.classList.remove('on');});pill.classList.add('on');return;}
    var ex=e.target.closest('input[data-ex]');if(ex){bkState.extras[ex.getAttribute('data-ex')]=ex.checked;return;}
    var nx=e.target.closest('[data-next]');
    if(nx){var k=nx.getAttribute('data-k');if(k){var v=nx.getAttribute('data-v');bkState[k]=(k==='tariff')?+v:v;}bkStep=Math.min(bkStep+1,4);renderBk(bkStep);return;}
    if(e.target.closest('[data-done]')){closeBook();return;}
    if(e.target.closest('[data-back]')){bkStep=Math.max(0,bkStep-1);renderBk(bkStep);}
  });
  window.closeBook=function(){stopTimer();bk.classList.remove('open');};
  window.openBook=function(){bkStep=0;renderBk(0);bk.classList.add('open');};

  window.openBookWidget=openBook;
})();

/* ===== v5: журнал День/Неделя/Месяц, фильтры, клиенты, сотрудники ===== */
(function(){
  var css=''
  +'.rc-bar{display:flex;align-items:center;gap:10px;flex-wrap:wrap;margin-bottom:16px}'
  +'.rc-seg{display:inline-flex;background:var(--card-2,#f3f5f9);border:1px solid var(--line);border-radius:9px;padding:3px}'
  +'.rc-seg button{border:0;background:transparent;font:inherit;font-size:12.5px;font-weight:600;color:var(--ink-2);padding:6px 14px;border-radius:7px;cursor:pointer}'
  +'.rc-seg button.on{background:var(--brand);color:#fff}'
  +'.rc-nav{display:inline-flex;align-items:center;gap:4px;border:1px solid var(--line);border-radius:9px;padding:3px 6px;background:#fff}'
  +'.rc-nav button{border:0;background:transparent;cursor:pointer;color:var(--ink-2);font:inherit;font-size:14px;padding:4px 8px;border-radius:6px}'
  +'.rc-nav b{font-size:13px;padding:0 6px;white-space:nowrap}'
  +'.rc-sel{position:relative}'
  +'.rc-selbtn{display:inline-flex;align-items:center;gap:6px;border:1px solid var(--line);border-radius:9px;padding:8px 12px;background:#fff;font:inherit;font-size:13px;font-weight:600;color:var(--ink-2);cursor:pointer}'
  +'.rc-pop{position:absolute;top:calc(100% + 6px);left:0;background:#fff;border:1px solid var(--line);border-radius:10px;box-shadow:0 10px 30px rgba(16,24,40,.12);padding:8px;min-width:200px;z-index:20;display:none}'
  +'.rc-pop.open{display:block}'
  +'.rc-pop label{display:flex;align-items:center;gap:8px;padding:7px 8px;border-radius:7px;font-size:13px;cursor:pointer;color:var(--ink-2)}'
  +'.rc-pop label:hover{background:#f5f6fa}'
  +'.rc-right{margin-left:auto;display:inline-flex;gap:8px}'
  /* day grid */
  +'.jg{border:1px solid var(--line);border-radius:12px;overflow:auto;background:#fff}'
  +'.jg table{border-collapse:collapse;width:100%;min-width:640px}'
  +'.jg th,.jg td{border-bottom:1px solid var(--line);border-right:1px solid var(--line);vertical-align:top}'
  +'.jg th:last-child,.jg td:last-child{border-right:0}'
  +'.jg thead th{position:sticky;top:0;background:#fff;z-index:3;padding:12px 8px;text-align:center}'
  +'.jg .thhead{display:flex;flex-direction:column;align-items:center;gap:4px}'
  +'.jg .thav{width:30px;height:30px;border-radius:50%;color:#fff;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:12px}'
  +'.jg .thn{font-size:13px;font-weight:700;color:var(--ink)}.jg .thr{font-size:11px;color:var(--ink-3)}'
  +'.jg td.tcol,.jg th.tcol{width:60px;background:#fafbfc;position:sticky;left:0;z-index:2;text-align:right;padding:8px 10px;font-size:12px;color:var(--ink-3);font-weight:600}'
  +'.jg thead th.tcol{z-index:4}'
  +'.jg td.cell{height:56px;padding:4px;position:relative;cursor:pointer}'
  +'.jg td.cell:hover{background:#f7faff}'
  +'.jg td.cell:hover::after{content:"＋";position:absolute;inset:0;display:flex;align-items:center;justify-content:center;color:#9bbcf5;font-size:18px}'
  +'.ap{border-radius:8px;padding:6px 8px;font-size:12px;border-left:3px solid;cursor:pointer;height:100%;overflow:hidden}'
  +'.ap .apn{font-weight:700;color:var(--ink);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}'
  +'.ap .aps{color:var(--ink-2);font-size:11px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}'
  +'.ap .apx{font-size:11px;font-weight:600;margin-top:2px}'
  +'.ap.open{background:#eaf7ee;border-color:#16a34a}.ap.open .apx{color:#16a34a}'
  +'.ap.link{background:#eef3fe;border-color:#1d5bd4}.ap.link .apx{color:#1d5bd4}'
  +'.ap.cancel{background:#f6ebea;border-color:#e0524c}.ap.cancel .apx{color:#c23b36}.ap.cancel .apn{text-decoration:line-through;opacity:.75}'
  +'.ap.slot{background:#f3f4f6;border-color:#9ca3af}.ap.slot .apx{color:#6b7280}'
  /* week */
  +'.wk{display:grid;grid-template-columns:repeat(7,1fr);gap:8px}'
  +'.wk .wd{border:1px solid var(--line);border-radius:10px;padding:8px;min-height:160px;background:#fff}'
  +'.wk .wdh{font-size:12px;font-weight:700;margin-bottom:8px;text-align:center}.wk .wdh span{color:var(--ink-3);font-weight:600}'
  +'.wk .wc{font-size:11px;border-radius:6px;padding:4px 6px;margin-bottom:5px;border-left:3px solid;cursor:pointer}'
  /* month */
  +'.mo{display:grid;grid-template-columns:repeat(7,1fr);gap:6px}'
  +'.mo .mh{font-size:11px;color:var(--ink-3);text-align:center;font-weight:700;padding:4px}'
  +'.mo .mc{border:1px solid var(--line);border-radius:9px;min-height:78px;padding:6px;background:#fff;cursor:pointer}'
  +'.mo .mc.off{background:repeating-linear-gradient(45deg,#f4f6f9,#f4f6f9 6px,#eef1f6 6px,#eef1f6 12px);color:var(--ink-3);border-style:dashed}'
  +'.mo .md{font-size:12px;font-weight:700;display:flex;align-items:center;gap:6px}'
  +'.mo .mc.off .md{color:var(--ink-3);font-weight:600}'
  +'.mo .mo-tag{font-size:9px;font-weight:700;color:#fff;background:#aab4c4;border-radius:4px;padding:1px 5px;letter-spacing:.02em;text-transform:uppercase}'
  +'.mo .mcnt{margin-top:6px;font-size:11px;color:var(--brand);font-weight:700}'
  +'.mo .mc.off .mcnt{color:var(--ink-3)}'
  +'.mo .mc.today .md{background:var(--brand);color:#fff;border-radius:50%;width:22px;height:22px;display:flex;align-items:center;justify-content:center}'
  /* generic tables for clients/staff */
  +'.seglink{font-size:13px;font-weight:600;color:var(--brand);cursor:pointer;margin-right:16px}'
  +'.dgtable{width:100%;border-collapse:collapse;font-size:13px}.dgtable th,.dgtable td{text-align:left;padding:11px 10px;border-bottom:1px solid var(--line)}'
  +'.dgtable th{font-size:11px;text-transform:uppercase;letter-spacing:.5px;color:var(--ink-4)}'
  +'.dgtable tr,.dgtable tbody tr{cursor:pointer}.dgtable tbody tr:hover{background:#f7faff}'
  +'.miniav{width:28px;height:28px;border-radius:50%;color:#fff;font-weight:700;font-size:11px;display:inline-flex;align-items:center;justify-content:center;margin-right:8px;vertical-align:middle}'
  +'.tag{font-size:11px;font-weight:600;padding:2px 8px;border-radius:6px}'
  +'.dw{z-index:1000!important}'
  +'#rc-layout button.on{background:#eef1f6;color:var(--ink-2,#475467);box-shadow:none}'
  +'#rc-layout button{color:var(--ink-3)}'
  +'.wk-add{width:100%;margin-top:6px;border:1px dashed var(--line-strong,#cbd5e1);background:#fff;color:var(--ink-3);border-radius:8px;padding:7px;font:inherit;font-size:12px;font-weight:600;cursor:pointer}'
  +'.wk-add:hover{border-color:var(--brand);color:var(--brand);background:#f7faff}'
  +'.em{position:fixed;inset:0;background:rgba(16,24,40,.4);display:none;align-items:center;justify-content:center;z-index:1100}'
  +'.em.open{display:flex}'
  +'.em-card{background:#fff;border-radius:16px;width:440px;max-width:94vw;max-height:90vh;overflow:auto;box-shadow:0 20px 60px rgba(16,24,40,.25)}'
  +'.em-h{display:flex;align-items:center;padding:18px 20px;border-bottom:1px solid var(--line);font-weight:700}'
  +'.em-b{padding:18px 20px;display:grid;gap:12px}'
  +'.em-b label{font-size:12px;font-weight:600;color:var(--ink-2);display:block;margin-bottom:5px}'
  +'.em-b input,.em-b select{width:100%;padding:10px 12px;border:1px solid var(--line-strong,#d1d5db);border-radius:9px;font:inherit;font-size:13px;color:var(--ink);background:#fff}'
  +'.em-b .row2{display:grid;grid-template-columns:1fr 1fr;gap:12px}'
  +'.em-f{padding:14px 20px;border-top:1px solid var(--line);display:flex;gap:8px}'
  +'.ev-card{background:#fff;border-radius:16px;width:940px;max-width:96vw;height:86vh;max-height:760px;display:flex;flex-direction:column;overflow:hidden;box-shadow:0 20px 60px rgba(16,24,40,.25)}'
  +'.ev-top{display:flex;flex:1;min-height:0;position:relative}'
  +'.ev-side{width:240px;flex-shrink:0;border-right:1px solid var(--line);background:#fafbfc;padding:16px;overflow:auto}'
  +'.ev-sum{background:#fff;border:1px solid var(--line);border-radius:10px;padding:12px;margin-bottom:14px}'
  +'.ev-tabbtn{display:block;width:100%;text-align:left;border:1px solid var(--line);border-radius:9px;padding:10px 12px;margin-bottom:8px;background:#fff;cursor:pointer;font:inherit;font-size:13px;font-weight:600;color:var(--ink-2)}'
  +'.ev-tabbtn.on{border-color:var(--brand);background:#eff4ff;color:var(--brand)}'
  +'.ev-main{flex:1;padding:22px;overflow:auto}'
  +'.ev-foot{border-top:1px solid var(--line);padding:12px 20px;display:flex;gap:8px;align-items:center}'
  +'.ev-foot .bn-pri,.ev-foot .bn-sec{margin-left:0}.ev-foot .bn-gh{margin-right:auto}'
  +'.cli-row{display:flex;align-items:center;gap:12px;padding:12px 0;border-bottom:1px solid var(--line)}'
  +'.cli-add{display:grid;grid-template-columns:1fr 1fr auto;gap:8px;margin-top:16px}'
  +'.cli-add input{padding:9px 11px;border:1px solid var(--line-strong,#d1d5db);border-radius:9px;font:inherit;font-size:13px}'
  +'.fl2{display:block;font-size:12px;font-weight:600;color:var(--ink-2);margin:0 0 6px}'
  +'.row2b{display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-top:12px}.row2b select{width:100%;padding:9px 11px;border:1px solid var(--line-strong,#d1d5db);border-radius:9px;font:inherit;font-size:13px}'
  +'.note2{background:#fef3c7;color:#92400e;border-radius:9px;padding:10px 12px;font-size:12.5px;margin-bottom:14px}'
  +'.ckl{display:inline-flex;align-items:center;gap:7px;font-size:13px;color:var(--ink-2);margin-right:18px}';
  var s=document.createElement('style');s.textContent=css;document.head.appendChild(s);

  /* ---------- data ---------- */
  var STAFF=[
    {id:'mar',n:'Мартынов Илья',r:'тренер',c:'#1d5bd4',k:'staff'},
    {id:'orl',n:'Орлова Мария',r:'тренер',c:'#0ea5e9',k:'staff'},
    {id:'pet',n:'Петров Сергей',r:'тренер',c:'#1d5bd4',k:'staff'},
    {id:'court',n:'Корт Мякинино',r:'корт',c:'#7c3aed',k:'res'},
    {id:'hall',n:'Зал большой',r:'зал',c:'#0891b2',k:'res'},
    {id:'beach',n:'Пляжка',r:'площадка',c:'#d97706',k:'res'}
  ];
  var SERVICES=['Классическая тренировка','Пляжный волейбол','Аренда корта','Детская группа','Группа · набор'];
  var ALLTIMES=['10:00','11:00','12:00','13:00','14:00','15:00','16:00','17:00','18:00','19:00','20:00','21:00'];
  var STX={open:'Открытая',link:'Закрытая',cancel:'Отмена',slot:'Свободный слот'};
  /* ---- даты ---- */
  var MON=['января','февраля','марта','апреля','мая','июня','июля','августа','сентября','октября','ноября','декабря'];
  var MONN=['Январь','Февраль','Март','Апрель','Май','Июнь','Июль','Август','Сентябрь','Октябрь','Ноябрь','Декабрь'];
  var DOW=['воскресенье','понедельник','вторник','среда','четверг','пятница','суббота'];
  var TODAY=new Date(2026,9,3);
  function iso(d){return d.getFullYear()+'-'+('0'+(d.getMonth()+1)).slice(-2)+'-'+('0'+d.getDate()).slice(-2);}
  function addD(d,n){var x=new Date(d);x.setDate(x.getDate()+n);return x;}
  function weekStart(d){var x=new Date(d);var w=(x.getDay()+6)%7;return addD(x,-w);}
  function cid(){return 'e'+Math.random().toString(36).slice(2,8);}
  var anchor=new Date(TODAY);

  function sampleClients(n,paid){var names=['Нелли','Инга','Галина','Харитонова Ирина','Копанева А.','Силантьева М.','Пахомова О.','Комарова В.'];var out=[];for(var i=0;i<n;i++)out.push({name:names[i%names.length],phone:'+7 9'+(60+i)+'5 '+(100+i)+'-'+(10+i),pay:(paid||i%3!==0)?'paid':'wait',came:false,sub:(i%2===0?{left:(8-i>0?8-i:3)}:null)});return out;}
  function priceOf(sr){return ({'Классическая тренировка':1200,'Пляжный волейбол':1000,'Аренда корта':1800,'Детская группа':900,'Группа · набор':1200})[sr]||1200;}
  var EVENTS=[
    {id:cid(),s:'orl',date:iso(TODAY),t:'10:00',title:'Детская группа',sr:'Детская группа',st:'open',cap:8,clients:sampleClients(8,true)},
    {id:cid(),s:'court',date:iso(TODAY),t:'11:00',title:'Аренда корта',sr:'Аренда корта',st:'open',cap:1,clients:sampleClients(1,true)},
    {id:cid(),s:'mar',date:iso(TODAY),t:'12:00',title:'Классическая тренировка',sr:'Классическая тренировка',st:'open',cap:1,clients:[{name:'Сидоров А.',phone:'+7 926 551-68-59',pay:'paid',came:false}]},
    {id:cid(),s:'pet',date:iso(TODAY),t:'18:00',title:'Группа · набор',sr:'Группа · набор',st:'open',cap:12,clients:sampleClients(3,true)},
    {id:cid(),s:'mar',date:iso(TODAY),t:'19:00',title:'Классическая · VIP',sr:'Классическая тренировка',st:'open',cap:1,clients:[{name:'Анна Петрова',phone:'+7 926 699-24-89',pay:'paid',came:false}]},
    {id:cid(),s:'court',date:iso(TODAY),t:'19:00',title:'Аренда корта',sr:'Аренда корта',st:'open',cap:1,clients:[{name:'Игорь Соколов',phone:'+7 925 059-20-09',pay:'paid',came:false}]},
    {id:cid(),s:'orl',date:iso(TODAY),t:'20:00',title:'Пляжный волейбол',sr:'Пляжный волейбол',st:'link',cap:6,clients:sampleClients(2,false)},
    {id:cid(),s:'mar',date:iso(addD(TODAY,-2)),t:'11:00',title:'Классическая тренировка',sr:'Классическая тренировка',st:'open',cap:1,clients:sampleClients(1,true)},
    {id:cid(),s:'pet',date:iso(addD(TODAY,1)),t:'10:00',title:'Детская группа',sr:'Детская группа',st:'open',cap:8,clients:sampleClients(5,true)},
    {id:cid(),s:'orl',date:iso(addD(TODAY,1)),t:'18:00',title:'Силовая с мячом',sr:'Группа · набор',st:'open',cap:8,clients:sampleClients(4,true)},
    /* соседние месяцы — для вида «Месяц» и «серых» дней */
    {id:cid(),s:'mar',date:'2026-09-28',t:'11:00',title:'Классическая тренировка',sr:'Классическая тренировка',st:'open',cap:1,clients:sampleClients(1,true)},
    {id:cid(),s:'orl',date:'2026-09-29',t:'18:00',title:'Детская группа',sr:'Детская группа',st:'open',cap:8,clients:sampleClients(6,true)},
    {id:cid(),s:'pet',date:'2026-09-30',t:'19:00',title:'Группа · набор',sr:'Группа · набор',st:'open',cap:12,clients:sampleClients(4,true)},
    {id:cid(),s:'court',date:'2026-11-01',t:'10:00',title:'Аренда корта',sr:'Аренда корта',st:'open',cap:1,clients:sampleClients(1,true)},
    {id:cid(),s:'mar',date:'2026-11-02',t:'12:00',title:'Классическая · VIP',sr:'Классическая тренировка',st:'open',cap:1,clients:sampleClients(1,true)},
    {id:cid(),s:'orl',date:'2026-11-05',t:'20:00',title:'Пляжный волейбол',sr:'Пляжный волейбол',st:'cancel',cap:6,clients:sampleClients(3,false)},
    {id:cid(),s:'pet',date:'2026-11-06',t:'18:00',title:'Детская группа',sr:'Детская группа',st:'open',cap:8,clients:sampleClients(7,true)},
    {id:cid(),s:'mar',date:'2026-11-10',t:'19:00',title:'Классическая тренировка',sr:'Классическая тренировка',st:'open',cap:1,clients:sampleClients(1,true)}
  ];
  var DOWS=['Вс','Пн','Вт','Ср','Чт','Пт','Сб'];
  var view='day', layout='tile', staffSel=STAFF.map(function(x){return x.id;}), servSel='all', filterTab='staff';
  try{var _sl=localStorage.getItem('dg-sched-layout');if(_sl==='tile'||_sl==='table')layout=_sl;}catch(e){}
  function initials(n){var p=n.split(' ');return (p[0][0]||'')+(p[1]?p[1][0]:'');}

  var rec=document.getElementById('p-rec');
  if(!rec)return;
  var jour=document.getElementById('rec-jour'), list=document.getElementById('rec-list');
  var oldToolbar=jour?jour.previousElementSibling:null;
  if(oldToolbar)oldToolbar.style.display='none';
  if(jour)jour.style.display='none';
  if(list)list.style.display='none';

  var host=document.createElement('div');rec.appendChild(host);

  function dateLabel(){
    if(view==='day'){var dn=DOW[anchor.getDay()];var lbl=(iso(anchor)===iso(TODAY)?'Сегодня':dn.charAt(0).toUpperCase()+dn.slice(1))+', '+anchor.getDate()+' '+MON[anchor.getMonth()];return lbl;}
    if(view==='week'){var a=weekStart(anchor),b=addD(a,6);return a.getDate()+' '+MON[a.getMonth()].slice(0,3)+' – '+b.getDate()+' '+MON[b.getMonth()].slice(0,3);}
    return MONN[anchor.getMonth()]+' '+anchor.getFullYear();
  }
  function toolbar(){
    return '<div class="rc-bar">'
      +'<div class="rc-nav"><button data-nav="-1">‹</button><b id="rc-date">'+dateLabel()+'</b><button data-nav="1">›</button></div>'
      +'<button class="rc-selbtn" data-today="1" style="font-weight:600">Сегодня</button>'
      +'<div class="rc-seg" id="rc-view">'
        +'<button data-v="day" class="'+(view==='day'?'on':'')+'">День</button>'
        +'<button data-v="week" class="'+(view==='week'?'on':'')+'">Неделя</button>'
        +'<button data-v="month" class="'+(view==='month'?'on':'')+'">Месяц</button>'
      +'</div>'
      +'<div class="rc-seg" id="rc-layout"><button data-l="tile" class="'+(layout==='tile'?'on':'')+'" title="Плитка" style="font-size:15px;line-height:1">▦</button><button data-l="table" class="'+(layout==='table'?'on':'')+'" title="Таблица" style="font-size:15px;line-height:1">☰</button></div>'
      +'<div class="rc-sel"><button class="rc-selbtn" data-pop="staff">Сотрудники и ресурсы: '+(staffSel.length===STAFF.length?'все':staffSel.length)+' ▾</button>'
        +'<div class="rc-pop" id="pop-staff" style="min-width:240px">'
          +'<div class="rc-seg" style="margin-bottom:8px"><button data-tab="staff" class="'+(filterTab==='staff'?'on':'')+'">Сотрудники</button><button data-tab="res" class="'+(filterTab==='res'?'on':'')+'">Ресурсы</button></div>'
          +STAFF.filter(function(x){return x.k===filterTab;}).map(function(x){return '<label><input type="checkbox" data-sf="'+x.id+'"'+(staffSel.indexOf(x.id)>=0?' checked':'')+'> '+x.n+' <span style="margin-left:auto;font-size:11px;color:var(--ink-3)">'+x.r+'</span></label>';}).join('')
        +'</div></div>'
      +'<div class="rc-sel"><button class="rc-selbtn" data-pop="serv">Услуги: '+(servSel==='all'?'все':'1')+' ▾</button>'
        +'<div class="rc-pop" id="pop-serv"><label><input type="radio" name="sv" data-sv="all"'+(servSel==='all'?' checked':'')+'> Все услуги</label>'+SERVICES.map(function(x){return '<label><input type="radio" name="sv" data-sv="'+x+'"'+(servSel===x?' checked':'')+'> '+x+'</label>';}).join('')+'</div></div>'
      +'<button class="bn bn-pri" data-addrec="1" style="margin-left:auto"><svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2.4" style="vertical-align:-2px"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg> Добавить запись</button>'
      +'</div>';
  }
  function visStaff(){return STAFF.filter(function(x){return staffSel.indexOf(x.id)>=0;});}
  function okServ(a){return servSel==='all'||a.sr===servSel;}
  function evAt(dateIso,sid,t){return EVENTS.filter(function(e){return e.date===dateIso&&e.s===sid&&e.t===t&&okServ(e);})[0];}
  function sColor(e){return e.st==='open'?'#16a34a':e.st==='cancel'?'#e0524c':'#1d5bd4';}
  function sBg(e){return e.st==='open'?'#eaf7ee':e.st==='cancel'?'#f6ebea':'#eef3fe';}
  function cap(e){return e.clients.length+'/'+e.cap+' мест';}

  function dayGrid(){
    var sts=visStaff(), di=iso(anchor);
    var h='<div class="jg"><table><thead><tr><th class="tcol">Время</th>'+sts.map(function(x){return '<th><div class="thhead"><span class="thav" style="background:'+x.c+'">'+initials(x.n)+'</span><span class="thn">'+x.n+'</span><span class="thr">'+x.r+'</span></div></th>';}).join('')+'<th class="addcol-th"><button class="addcol-btn" data-addcol="1" title="Добавить сотрудника или ресурс">＋</button></th></tr></thead><tbody>';
    ALLTIMES.forEach(function(t){
      h+='<tr><td class="tcol">'+t+'</td>';
      sts.forEach(function(x){
        var e=evAt(di,x.id,t);
        if(e)h+='<td class="cell" data-filled="1"><div class="ap '+e.st+'" data-id="'+e.id+'"><div class="apn">'+e.title+'</div><div class="aps">'+cap(e)+'</div><div class="apx">'+STX[e.st]+'</div></div></td>';
        else h+='<td class="cell" data-s="'+x.id+'" data-t="'+t+'"></td>';
      });
      h+='<td class="addcol-cell"></td></tr>';
    });
    return h+'</tbody></table></div>';
  }
  function weekGrid(){
    var ws=weekStart(anchor);
    return '<div class="wk">'+[0,1,2,3,4,5,6].map(function(i){
      var d=addD(ws,i), di=iso(d), today=di===iso(TODAY);
      var evs=EVENTS.filter(function(e){return e.date===di&&okServ(e)&&staffSel.indexOf(e.s)>=0;}).sort(function(a,b){return a.t<b.t?-1:1;});
      return '<div class="wd"><div class="wdh"'+(today?' style="color:var(--brand)"':'')+'>'+d.getDate()+' '+MON[d.getMonth()]+' <span>('+DOWS[d.getDay()]+')</span></div>'
        +evs.map(function(e){return '<div class="wc" data-id="'+e.id+'" style="background:'+sBg(e)+';border-color:'+sColor(e)+'"><b>'+e.t+'</b> '+e.title+'</div>';}).join('')
        +'<button class="wk-add" data-wadd="'+di+'">＋ событие</button>'
        +'</div>';
    }).join('')+'</div>';
  }
  function monthGrid(){
    var names=['пн','вт','ср','чт','пт','сб','вс'];
    var first=new Date(anchor.getFullYear(),anchor.getMonth(),1);
    var off=(first.getDay()+6)%7;
    var start=addD(first,-off);
    var h='<div class="mo">'+names.map(function(n){return '<div class="mh">'+n+'</div>';}).join('');
    for(var i=0;i<42;i++){
      var d=addD(start,i), di=iso(d), inMonth=d.getMonth()===anchor.getMonth();
      var c=EVENTS.filter(function(e){return e.date===di&&okServ(e)&&staffSel.indexOf(e.s)>=0;}).length;
      h+='<div class="mc'+(inMonth?'':' off')+(di===iso(TODAY)?' today':'')+'" data-day="'+di+'"><div class="md">'+d.getDate()+(inMonth?'':'<span class="mo-tag">'+MON[d.getMonth()].slice(0,3)+'</span>')+'</div>'+(c?'<div class="mcnt">'+c+' событ.</div>':'')+'</div>';
      if(i>=34&&d.getMonth()!==anchor.getMonth()&&d.getDay()===0)break;
    }
    return h+'</div>';
  }
  function inRange(di){
    if(view==='day')return di===iso(anchor);
    if(view==='week'){var a=iso(weekStart(anchor)),b=iso(addD(weekStart(anchor),6));return di>=a&&di<=b;}
    var d=new Date(di+'T00:00:00');return d.getMonth()===anchor.getMonth()&&d.getFullYear()===anchor.getFullYear();
  }
  function tableGrid(){
    var rows=EVENTS.filter(function(e){return inRange(e.date)&&okServ(e)&&staffSel.indexOf(e.s)>=0;}).sort(function(a,b){return (a.date+a.t)<(b.date+b.t)?-1:1;});
    if(!rows.length)return '<div class="jg" style="padding:28px;text-align:center;color:var(--ink-3)">Нет событий в выбранном периоде</div>';
    var sn=function(id){return (STAFF.filter(function(x){return x.id===id;})[0]||{}).n||'—';};
    return '<div class="rc-table" style="background:var(--card);border:1px solid var(--line);border-radius:12px;overflow:hidden;margin-top:4px"><table class="dgtable" style="background:var(--card)"><thead><tr><th>Дата</th><th>Время</th><th>Событие</th><th>Сотрудник / ресурс</th><th>Услуга</th><th>Места</th><th>Статус</th></tr></thead><tbody>'
      +rows.map(function(e){var d=new Date(e.date+'T00:00:00');return '<tr data-id="'+e.id+'" style="cursor:pointer"><td style="white-space:nowrap;color:var(--ink-3)">'+d.getDate()+' '+MON[d.getMonth()].slice(0,3)+' <span style="font-size:11px">('+DOWS[d.getDay()]+')</span></td><td style="white-space:nowrap"><b>'+e.t+'</b></td><td>'+e.title+'</td><td>'+sn(e.s)+'</td><td style="color:var(--ink-3)">'+e.sr+'</td><td style="white-space:nowrap">'+cap(e)+'</td><td><span class="dg-st" style="background:'+sBg(e)+';color:'+sColor(e)+'">'+STX[e.st]+'</span></td></tr>';}).join('')
      +'</tbody></table></div>';
  }
  function grid(){return layout==='table'?tableGrid():view==='day'?dayGrid():view==='week'?weekGrid():monthGrid();}
  function render(){host.innerHTML=toolbar()+'<div id="rc-grid">'+grid()+'</div>';}
  function regrid(){document.getElementById('rc-grid').innerHTML=grid();}
  render();

  host.addEventListener('click',function(e){
    if(e.target.closest('[data-addcol]')){openAddCol();return;}
    var tab=e.target.closest('[data-tab]');
    if(tab){filterTab=tab.getAttribute('data-tab');render();var ps=document.getElementById('pop-staff');if(ps)ps.classList.add('open');return;}
    var vb=e.target.closest('[data-v]');
    if(vb){view=vb.getAttribute('data-v');render();return;}
    var lb=e.target.closest('[data-l]');
    if(lb){layout=lb.getAttribute('data-l');try{localStorage.setItem('dg-sched-layout',layout);}catch(e2){}render();return;}
    var trr=e.target.closest('.rc-table tr[data-id]');
    if(trr){openEventEdit(trr.getAttribute('data-id'));return;}
    if(e.target.closest('[data-today]')){anchor=new Date(TODAY);render();return;}
    var nb=e.target.closest('[data-nav]');
    if(nb){var dir=+nb.getAttribute('data-nav');anchor=addD(anchor,view==='day'?dir:view==='week'?dir*7:0);if(view==='month')anchor=new Date(anchor.getFullYear(),anchor.getMonth()+dir,1);render();return;}
    var pop=e.target.closest('[data-pop]');
    if(pop){var p=document.getElementById('pop-'+pop.getAttribute('data-pop'));document.querySelectorAll('.rc-pop').forEach(function(x){if(x!==p)x.classList.remove('open');});p.classList.toggle('open');return;}
    var sf=e.target.closest('[data-sf]');
    if(sf){var id=sf.getAttribute('data-sf');if(sf.checked){if(staffSel.indexOf(id)<0)staffSel.push(id);}else{staffSel=staffSel.filter(function(x){return x!==id;});}regrid();syncSelLabels();return;}
    var sv=e.target.closest('[data-sv]');
    if(sv){servSel=sv.getAttribute('data-sv');regrid();syncSelLabels();return;}
    var mday=e.target.closest('.mc[data-day]');
    if(mday&&view==='month'){anchor=new Date(mday.getAttribute('data-day')+'T00:00:00');view='day';render();return;}
    var wadd=e.target.closest('[data-wadd]');
    if(wadd){openEventEdit(null,{date:wadd.getAttribute('data-wadd')});return;}
    // существующее событие: клик по карточке .ap/.wc ИЛИ по ячейке, в которой она лежит (день)
    var ap=e.target.closest('.ap, .wc');
    if(!ap){var cc=e.target.closest('td.cell');if(cc)ap=cc.querySelector('.ap[data-id]');}
    if(ap&&ap.getAttribute('data-id')){openEventEdit(ap.getAttribute('data-id'));return;}
    var cell=e.target.closest('td.cell[data-s]');
    if(cell){openEventEdit(null,{s:cell.getAttribute('data-s'),t:cell.getAttribute('data-t'),date:iso(anchor)});return;}
    if(e.target.closest('[data-addrec]')){openEventEdit(null,{date:iso(anchor)});return;}
  });
  var oldAdd=document.querySelector('#p-rec .page-head button');if(oldAdd)oldAdd.style.display='none';
  function syncSelLabels(){var b1=host.querySelector('[data-pop="staff"]');if(b1)b1.textContent='Сотрудники и ресурсы: '+(staffSel.length===STAFF.length?'все':staffSel.length)+' ▾';var b2=host.querySelector('[data-pop="serv"]');if(b2)b2.textContent='Услуги: '+(servSel==='all'?'все':'1')+' ▾';}

  /* ---- добавление столбца (сотрудник / ресурс) в журнал ---- */
  (function(){var s=document.createElement('style');s.textContent='.addcol-th{width:44px}.addcol-btn{width:28px;height:28px;border-radius:8px;border:1px dashed #bcd3f7;background:var(--card);color:var(--brand);font-size:16px;cursor:pointer;line-height:1}.addcol-btn:hover{background:var(--brand-050)}.addcol-cell{border-left:1px solid var(--line)}';document.head.appendChild(s);})();
  var acm=document.createElement('div');acm.className='em';acm.id='m-addcol';document.body.appendChild(acm);
  var acKind='staff';
  acm.addEventListener('click',function(e){
    if(e.target===acm||e.target.closest('[data-acx]')){acm.classList.remove('open');return;}
    var k=e.target.closest('[data-ack]');if(k){acKind=k.getAttribute('data-ack');acRender();return;}
    if(e.target.closest('[data-acadd]')){
      var nm=(document.getElementById('ac-name').value||'').trim();if(!nm){document.getElementById('ac-name').focus();return;}
      var role=acKind==='staff'?'тренер':((document.getElementById('ac-rtype')||{}).value||'ресурс');
      var color=acKind==='staff'?'#1d5bd4':'#6b40e6';
      var it={id:cid(),n:nm,r:role,k:acKind,c:color};
      STAFF.push(it);staffSel.push(it.id);acm.classList.remove('open');render();
    }
  });
  function acRender(){
    acm.innerHTML='<div class="em-card"><div class="em-h">Добавить столбец<button class="dw-x" data-acx="1" style="margin-left:auto">×</button></div>'
      +'<div class="em-b">'
      +'<div><label>Что добавить</label><div class="vtoggle" style="margin:4px 0 0;display:inline-flex"><button class="'+(acKind==="staff"?"on":"")+'" data-ack="staff">Сотрудник</button><button class="'+(acKind==="res"?"on":"")+'" data-ack="res">Ресурс</button></div></div>'
      +'<div style="margin-top:12px"><label>Название</label><input id="ac-name" placeholder="'+(acKind==="staff"?"Имя сотрудника, напр. Смирнов Пётр":"Название, напр. Корт №3")+'" style="width:100%;padding:11px 13px;border:1px solid var(--line);border-radius:11px;font:inherit;font-size:14px;background:var(--card-2)"></div>'
      +(acKind==='res'?'<div style="margin-top:12px"><label>Тип ресурса</label><select id="ac-rtype" style="width:100%;padding:11px 13px;border:1px solid var(--line);border-radius:11px;font:inherit;font-size:14px;background:var(--card-2)"><option>корт</option><option>зал</option><option>площадка</option></select></div>':'')
      +'</div>'
      +'<div class="em-f"><button class="bn bn-pri" data-acadd="1">Добавить столбец</button><button class="bn bn-sec" data-acx="1" style="margin-left:auto">Отмена</button></div></div>';
    acm.classList.add('open');
  }
  function openAddCol(){acKind='staff';acRender();}

  /* ---- модалка создания/редактирования СОБЫТИЯ ---- */
  var em=document.createElement('div');em.className='em';em.id='m-edit';document.body.appendChild(em);
  var editId=null;
  em.addEventListener('click',function(e){
    if(e.target===em||e.target.closest('[data-ex]'))em.classList.remove('open');
    if(e.target.closest('[data-save]'))saveEvent();
    if(e.target.closest('[data-opencard]')){var id=editId;em.classList.remove('open');if(id)openEventCard(id);}
    if(e.target.closest('[data-del]')){if(editId)EVENTS=EVENTS.filter(function(x){return x.id!==editId;});em.classList.remove('open');regrid();}
  });
  // единое окно события = карточка с вкладками (первая вкладка «Событие» = параметры)
  function shortCode(seed){var s=String(seed),h=2166136261;for(var i=0;i<s.length;i++){h^=s.charCodeAt(i);h=Math.imul(h,16777619);}return ('0000000'+(h>>>0).toString(16)).slice(-8);}
  function openEventEdit(id,pre){
    pre=pre||{};
    if(id)evCur=EVENTS.filter(function(x){return x.id===id;})[0];
    if(!id||!evCur){evCur={id:cid(),s:pre.s||STAFF[0].id,date:pre.date||iso(anchor),t:pre.t||ALLTIMES[0],sr:SERVICES[0],title:SERVICES[0],st:'open',cap:8,clients:[],_new:true};}
    if(!evCur.channels)evCur.channels={max:true};
    if(!evCur.link)evCur.link='https://app.daily-grow.com/r/'+shortCode(evCur.id);
    evTab=id?'clients':'event';
    evRender();ev.classList.add('open');
  }
  function saveEvent(){
    var sr=document.getElementById('e-sv').value,s=document.getElementById('e-staff').value,date=document.getElementById('e-date').value,t=document.getElementById('e-time').value,capn=+document.getElementById('e-cap').value||1,st=document.getElementById('e-st').value;
    if(editId){var a=EVENTS.filter(function(x){return x.id===editId;})[0];if(a){a.sr=sr;a.title=sr;a.s=s;a.date=date;a.t=t;a.cap=capn;a.st=st;}}
    else EVENTS.push({id:cid(),s:s,date:date,t:t,title:sr,sr:sr,st:st,cap:capn,clients:[]});
    em.classList.remove('open');regrid();
  }

  /* ---- карточка СОБЫТИЯ с вкладками ---- */
  var ev=document.createElement('div');ev.className='em';ev.id='m-event';document.body.appendChild(ev);
  var evCur=null, evTab='clients';
  ev.addEventListener('click',function(e){
    if(e.target===ev||e.target.closest('[data-evx]'))return ev.classList.remove('open');
    var tb=e.target.closest('[data-et]');if(tb){evTab=tb.getAttribute('data-et');evRender();return;}
    var cm=e.target.closest('[data-came]');if(cm){var i=+cm.getAttribute('data-came');var c=evCur.clients[i];c.came=!c.came;if(c.sub){if(c.came)c.sub.left=Math.max(0,c.sub.left-1);else c.sub.left=c.sub.left+1;}evRender();return;}
    var pb=e.target.closest('[data-pay]');if(pb){evCur.clients[+pb.getAttribute('data-pay')].pay='paid';evRender();return;}
    if(e.target.closest('[data-addcli]')){var nm=document.getElementById('ev-cn').value;if(nm){evCur.clients.push({name:nm,phone:document.getElementById('ev-cp').value||'',pay:'wait',came:false});evRender();}return;}
    if(e.target.closest('[data-notify]')){var b=e.target.closest('[data-notify]');b.textContent='Отправлено ✓';setTimeout(function(){if(b)b.textContent='Отправить сообщение';},1500);return;}
    if(e.target.closest('[data-copylink]')){var cb=e.target.closest('[data-copylink]');try{navigator.clipboard.writeText(evCur.link);}catch(_){}cb.textContent='Скопировано ✓';setTimeout(function(){if(cb)cb.textContent='Копировать';},1500);return;}
    if(e.target.closest('[data-openlink]')){try{window.open(evCur.link,'_blank');}catch(_){}return;}
    if(e.target.closest('[data-genlink]')){evCur.link='https://app.daily-grow.com/r/'+shortCode(evCur.id+'-'+Math.random());evRender();return;}
    if(e.target.closest('[data-evcopy]')){
      var src=evCur;var copy={id:cid(),s:src.s,res:src.res,date:src.date,t:src.t,sr:src.sr,title:src.title,st:src.st,cap:src.cap,durH:src.durH,durM:src.durM,cat:src.cat,color:src.color,comment:src.comment,
        channels:Object.assign({},src.channels||{max:true}),reminders:Object.assign({h24:true,h2:true},src.reminders||{}),sched:JSON.parse(JSON.stringify(src.sched||{})),
        clients:(src.clients||[]).map(function(c){return {name:c.name,phone:c.phone,pay:c.pay,came:false,sub:c.sub?{left:c.sub.left}:null};}),_new:true};
      copy.link='https://app.daily-grow.com/r/'+shortCode(copy.id);
      evCur=copy;evTab='event';evRender();return;
    }
    if(e.target.closest('[data-evdel]')){EVENTS=EVENTS.filter(function(x){return x.id!==evCur.id;});ev.classList.remove('open');regrid();return;}
    if(e.target.closest('[data-evsave]')){if(evCur&&evCur._new){delete evCur._new;EVENTS.push(evCur);}ev.classList.remove('open');regrid();return;}
  });
  function evPersist(t){
    if(!evCur)return;
    var f=t.getAttribute&&t.getAttribute('data-ef');
    if(f){var v=t.value;if(f==='cap')v=+v||1;evCur[f]=v;if(f==='sr')evCur.title=v;return;}
    var stf=t.getAttribute&&t.getAttribute('data-estaff');if(stf!==null&&stf!==undefined&&stf!==''){evCur.sched=evCur.sched||{};(evCur.sched[stf]=evCur.sched[stf]||{}).staff=t.value;return;}
    var ers=t.getAttribute&&t.getAttribute('data-eres');if(ers!==null&&ers!==undefined&&ers!==''){evCur.sched=evCur.sched||{};(evCur.sched[ers]=evCur.sched[ers]||{}).res=t.value;return;}
    if(t.getAttribute&&t.getAttribute('data-ech')!==null&&t.getAttribute('data-ech')){evCur.channels=evCur.channels||{};evCur.channels[t.getAttribute('data-ech')]=t.checked;return;}
    var rm=t.getAttribute&&t.getAttribute('data-erem');if(rm){evCur.reminders=evCur.reminders||{h24:true,h2:true};evCur.reminders[rm]=t.checked;return;}
    var di=t.getAttribute&&t.getAttribute('data-eday');if(di!==null&&di!==undefined&&t.getAttribute('data-eday')){evCur.sched=evCur.sched||{};(evCur.sched[di]=evCur.sched[di]||{}).on=t.checked;return;}
    var ds=t.getAttribute&&t.getAttribute('data-estart');if(ds){evCur.sched=evCur.sched||{};(evCur.sched[ds]=evCur.sched[ds]||{}).start=t.value;return;}
    var de=t.getAttribute&&t.getAttribute('data-eend');if(de){evCur.sched=evCur.sched||{};(evCur.sched[de]=evCur.sched[de]||{}).end=t.value;return;}
  }
  ev.addEventListener('input',function(e){evPersist(e.target);});
  ev.addEventListener('change',function(e){evPersist(e.target);});
  function openEventCard(id){openEventEdit(id);}
  function evTabBody(){
    var e=evCur;
    if(evTab==='event'){
      var fin='width:100%;padding:11px 13px;border:1px solid var(--line);border-radius:11px;font:inherit;font-size:14px;background:var(--card-2)';
      var srvOpts=SERVICES.map(function(x){return '<option'+(e.sr===x?' selected':'')+'>'+x+'</option>';}).join('');
      var staffOnly=STAFF.filter(function(x){return x.k==='staff';});
      var resOnly=STAFF.filter(function(x){return x.k==='res';});
      var staffOpts='<option value=""'+(!e.s?' selected':'')+'>Не выбрано</option>'+staffOnly.map(function(x){return '<option value="'+x.id+'"'+(e.s===x.id?' selected':'')+'>'+x.n+'</option>';}).join('');
      var resOpts='<option value=""'+(!e.res?' selected':'')+'>Не выбрано</option>'+resOnly.map(function(x){return '<option value="'+x.id+'"'+(e.res===x.id?' selected':'')+'>'+x.n+'</option>';}).join('');
      var DAYTIMES=[];for(var H=0;H<24;H++){var hh=(H<10?'0'+H:''+H);DAYTIMES.push(hh+':00');DAYTIMES.push(hh+':30');}
      var timeOpts=DAYTIMES.map(function(x){return '<option'+(e.t===x?' selected':'')+'>'+x+'</option>';}).join('');
      var dh=(e.durH==null?1:e.durH), dm=(e.durM==null?0:e.durM);
      var durHOpts=[0,1,2,3,4,5,6,7,8].map(function(h){return '<option value="'+h+'"'+(dh==h?' selected':'')+'>'+h+' ч</option>';}).join('');
      var durMOpts=[0,5,10,15,20,25,30,40,45,50,55].map(function(m){return '<option value="'+m+'"'+(dm==m?' selected':'')+'>'+m+' мин</option>';}).join('');
      var stOpts=[['open','Открытая'],['link','Закрытая'],['cancel','Отмена']].map(function(s){return '<option value="'+s[0]+'"'+(e.st===s[0]?' selected':'')+'>'+s[1]+'</option>';}).join('');
      return '<div style="font-weight:700;font-size:16px;margin-bottom:14px">Параметры события</div>'
        +'<label class="fl2">Услуга</label><select data-ef="sr" style="'+fin+'">'+srvOpts+'</select>'
        +'<div class="row2b" style="margin-top:12px"><div><label class="fl2">Сотрудник</label><select data-ef="s" style="'+fin+'">'+staffOpts+'</select></div><div><label class="fl2">Площадка</label><select data-ef="res" style="'+fin+'">'+resOpts+'</select></div></div>'
        +'<div class="row2b" style="margin-top:12px"><div><label class="fl2">Дата</label><input type="date" data-ef="date" value="'+e.date+'" style="'+fin+'"></div><div><label class="fl2">Время</label><select data-ef="t" style="'+fin+'">'+timeOpts+'</select></div></div>'
        +'<div class="row2b" style="margin-top:12px"><div><label class="fl2">Длительность</label><div style="display:flex;gap:8px"><select data-ef="durH" style="'+fin+'">'+durHOpts+'</select><select data-ef="durM" style="'+fin+'">'+durMOpts+'</select></div></div><div><label class="fl2">Количество мест</label><input type="number" data-ef="cap" value="'+e.cap+'" style="'+fin+'"></div></div>'
        +'<div style="margin-top:12px"><label class="fl2">Статус</label><select data-ef="st" style="'+fin+'">'+stOpts+'</select>'
        +'<div style="font-size:11.5px;color:var(--ink-3);line-height:1.5;margin-top:7px"><b style="color:#16a34a">Открытая</b> — видна на сайте, доступна для записи · <b style="color:#1d5bd4">Закрытая</b> — только по прямой ссылке · <b style="color:#c23b36">Отмена</b> — игра не набралась, скрыта с сайта</div></div>';
    }
    if(evTab==='clients'){
      var price=priceOf(e.sr), total=price*e.clients.length;
      var head='<div style="display:flex;align-items:center;gap:10px;margin-bottom:12px;padding-right:34px"><div style="font-weight:700;font-size:16px">Клиенты '+e.clients.length+'/'+e.cap+'</div>'
        +'<div style="margin-left:auto;font-size:13px;color:var(--ink-3)">Сумма: <b style="color:var(--ink);font-size:15px">'+total.toLocaleString('ru-RU')+' ₽</b> <span style="font-weight:400">('+e.clients.length+' × '+price.toLocaleString('ru-RU')+' ₽)</span></div></div>';
      var rows=e.clients.map(function(c,i){
        var badge = (c.sub&&c.sub.left<=0) ? '<span class="dg-st st-err">Абонемент закончился</span>'
                  : c.sub ? '<span class="dg-st st-new">Абонемент: '+c.sub.left+' ост.</span>'
                  : c.pay==='paid' ? '<span class="dg-st st-ok">Оплачено</span>'
                  : '<span class="dg-st st-wait">Не оплачено</span>';
        var extra='';
        if(c.sub&&c.came&&c.sub.left>=0)extra='<span style="font-size:11px;color:#16a34a;white-space:nowrap">−1 занятие</span>';
        else if(!c.sub&&c.pay!=='paid')extra='<button class="bn bn-gh" data-pay="'+i+'" style="padding:6px 10px;white-space:nowrap">Оплатить</button>';
        var act='<button class="bn '+(c.came?'bn-pri':'bn-sec')+'" data-came="'+i+'" style="padding:6px 12px;white-space:nowrap">'+(c.came?'✓ Пришёл':'+ Пришёл')+'</button>';
        return '<div class="cli-row"><div style="min-width:0"><div style="font-weight:600">'+c.name+'</div><div style="font-size:12px;color:var(--ink-3)">'+c.phone+'</div></div>'
          +'<span style="margin-left:auto">'+badge+'</span>'+(extra?'<span>'+extra+'</span>':'')+act+'</div>';
      }).join('');
      return head+rows+'<div class="cli-add"><input id="ev-cn" placeholder="Имя клиента"><input id="ev-cp" placeholder="Телефон"><button class="bn bn-pri" data-addcli="1">Записать</button></div>';
    }
    if(evTab==='sched'){
      var days=['Понедельник','Вторник','Среда','Четверг','Пятница','Суббота','Воскресенье'];
      var sc=e.sched||{};
      var trainers=STAFF.filter(function(x){return x.k==='staff';});
      var ress=STAFF.filter(function(x){return x.k==='res';});
      var dd=new Date(e.date+'T00:00:00');
      var curStaff=(STAFF.filter(function(x){return x.id===e.s;})[0]||{}).n||'—';
      var selCss='padding:6px 8px;border:1px solid var(--line);border-radius:7px;font:inherit;font-size:12px;background:var(--card-2)';
      return '<div style="font-weight:700;font-size:16px;margin-bottom:8px">Расписание</div>'
        +'<div class="note2" style="background:#eef2ff;color:#4338ca;margin-bottom:14px">Ближайшее занятие: <b>'+dd.getDate()+' '+MON[dd.getMonth()]+', '+DOW[dd.getDay()]+'</b> · '+e.t+' · '+curStaff+'</div>'
        +'<div style="font-size:12px;color:var(--ink-3);margin-bottom:8px">Повторять еженедельно — отметьте дни, укажите время, сотрудника и ресурс:</div>'
        +'<table class="dgtable"><thead><tr><th>День</th><th>Начало</th><th>Конец</th><th>Сотрудник</th><th>Ресурс</th></tr></thead><tbody>'
        +days.map(function(d,i){var r=sc[i]||{};
          var selS='<select data-estaff="'+i+'" style="'+selCss+'"><option value=""'+(!r.staff?' selected':'')+'>Не выбрано</option>'+trainers.map(function(x){return '<option value="'+x.id+'"'+(r.staff===x.id?' selected':'')+'>'+x.n+'</option>';}).join('')+'</select>';
          var selR='<select data-eres="'+i+'" style="'+selCss+'"><option value=""'+(!r.res?' selected':'')+'>Не выбран</option>'+ress.map(function(x){return '<option value="'+x.id+'"'+(r.res===x.id?' selected':'')+'>'+x.n+'</option>';}).join('')+'</select>';
          return '<tr><td><label style="display:flex;gap:8px;align-items:center"><input type="checkbox" data-eday="'+i+'"'+(r.on?' checked':'')+'> '+d+'</label></td><td><input value="'+(r.start||e.t)+'" data-estart="'+i+'" style="width:72px;padding:6px 8px;border:1px solid var(--line);border-radius:7px"></td><td><input value="'+(r.end||'')+'" data-eend="'+i+'" placeholder="--:--" style="width:72px;padding:6px 8px;border:1px solid var(--line);border-radius:7px"></td><td>'+selS+'</td><td>'+selR+'</td></tr>';}).join('')
        +'</tbody></table>';
    }
    if(evTab==='details'){
      var fin2='width:100%;padding:10px;border:1px solid var(--line);border-radius:9px;font:inherit;font-size:13px;background:var(--card-2)';
      return '<div style="font-weight:700;font-size:16px;margin-bottom:14px">Детали события</div>'
        +'<div class="row2b"><div><label class="fl2">Категория</label><select data-ef="cat" style="'+fin2+'">'+['Не выбрано','VIP','Групповое','Детское'].map(function(o){return '<option'+(e.cat===o?' selected':'')+'>'+o+'</option>';}).join('')+'</select></div><div><label class="fl2">Цвет события</label><select data-ef="color" style="'+fin2+'">'+['По умолчанию','Зелёный','Оранжевый','Синий'].map(function(o){return '<option'+(e.color===o?' selected':'')+'>'+o+'</option>';}).join('')+'</select></div></div>'
        +'<div style="margin-top:12px"><label class="fl2">Комментарий</label><textarea data-ef="comment" placeholder="Комментарий к событию" style="width:100%;min-height:90px;padding:10px;border:1px solid var(--line);border-radius:9px;font:inherit;font-size:13px;background:var(--card-2)">'+(e.comment||'')+'</textarea></div>';
    }
    if(evTab==='notif'){
      var ch=e.channels||{};
      var rem=e.reminders||(e.reminders={h24:true,h2:true});
      return '<div style="font-weight:700;font-size:16px;margin-bottom:14px">Уведомления</div>'
        +'<label class="fl2">Автонапоминания клиентам</label>'
        +'<label class="ckl" style="display:flex"><input type="checkbox" data-erem="h24"'+(rem.h24?' checked':'')+'> За 24 часа до игры</label>'
        +'<label class="ckl" style="display:flex"><input type="checkbox" data-erem="h2"'+(rem.h2?' checked':'')+'> За 2 часа до игры</label>'
        +'<div class="note2" style="background:var(--card-2);color:var(--ink-3);margin-top:8px">Уйдут автоматически по выбранным каналам ниже. Напоминание: «Напоминаем о вашей игре «'+e.title+'» '+(new Date(e.date+"T00:00:00")).getDate()+' '+MON[(new Date(e.date+"T00:00:00")).getMonth()]+' в '+e.t+'».</div>'
        +'<label class="fl2" style="margin-top:14px">Произвольное сообщение</label><textarea data-ef="msg" placeholder="Введите текст сообщения" style="width:100%;min-height:80px;padding:10px;border:1px solid var(--line);border-radius:9px;font:inherit;font-size:13px">'+(e.msg||'')+'</textarea>'
        +'<label class="fl2" style="margin-top:12px">Каналы отправки</label>'
        +'<label class="ckl"><input type="checkbox" data-ech="max"'+(ch.max?' checked':'')+'> Макс</label><label class="ckl"><input type="checkbox" data-ech="tg"'+(ch.tg?' checked':'')+'> Telegram</label><label class="ckl"><input type="checkbox" data-ech="push"'+(ch.push?' checked':'')+'> Пуш</label><label class="ckl"><input type="checkbox" data-ech="mail"'+(ch.mail?' checked':'')+'> Почта</label>'
        +'<div><button class="bn bn-pri" style="margin-top:12px" data-notify="1">Отправить произвольное</button></div>';
    }
    var dl=new Date(e.date+'T00:00:00');
    var invite=e.instr||('Приглашаем на «'+e.title+'» '+dl.getDate()+' '+MON[dl.getMonth()]+' в '+e.t+'. Запись и оплата по ссылке:');
    return '<div style="font-weight:700;font-size:16px;margin-bottom:14px">Ссылка на событие</div>'
      +'<label class="fl2">Ссылка на событие</label>'
      +'<div style="display:flex;gap:8px;align-items:center"><input data-ef="link" value="'+(e.link||'')+'" readonly style="flex:1;min-width:0;padding:10px;border:1px solid var(--line);border-radius:9px;font:inherit;font-size:13px;background:var(--card-2)"><button class="bn bn-sec" data-copylink="1" style="white-space:nowrap">Копировать</button><button class="bn bn-gh" data-openlink="1" style="white-space:nowrap">Открыть</button></div>'
      +'<div style="margin-top:8px"><button class="bn bn-gh" data-genlink="1" style="font-size:12px">Сформировать заново</button></div>'
      +'<label class="fl2" style="margin-top:14px">Текст приглашения</label><textarea data-ef="instr" style="width:100%;min-height:90px;padding:10px;border:1px solid var(--line);border-radius:9px;font:inherit;font-size:13px">'+invite+'</textarea>';
  }
  function evRender(){
    var e=evCur, st=STAFF.filter(function(x){return x.id===e.s;})[0], rs=STAFF.filter(function(x){return x.id===e.res;})[0];
    var sub1=[(st?st.n:'Сотрудник не выбран'),(rs?rs.n:null)].filter(Boolean).join(' · ');
    var dd=new Date(e.date+'T00:00:00');
    var tabs=[['event','Событие'],['clients','Клиенты'],['sched','Расписание'],['details','Детали'],['notif','Уведомления'],['link','Ссылка']];
    ev.innerHTML='<div class="ev-card"><div class="ev-top">'
      +'<div class="ev-side">'
        +'<div class="ev-sum"><div style="font-weight:700">'+e.title+'</div><div style="font-size:12px;color:var(--ink-3);margin:4px 0">'+sub1+'</div>'
          +'<div style="font-size:12px;color:var(--ink-2)">'+dd.getDate()+' '+MON[dd.getMonth()]+' · '+e.t+'</div>'
          +'<div style="font-size:12px;color:var(--ink-3);margin-top:4px">'+e.cap+' мест · записано '+e.clients.length+'</div></div>'
        +tabs.map(function(t){return '<button class="ev-tabbtn '+(evTab===t[0]?'on':'')+'" data-et="'+t[0]+'">'+t[1]+'</button>';}).join('')
      +'</div>'
      +'<div class="ev-main">'+evTabBody()+'</div>'
      +'<button class="dw-x" data-evx="1" style="position:absolute;top:18px;right:22px;z-index:2">×</button>'
      +'</div>'
      +'<div class="ev-foot"><button class="bn bn-gh" data-evdel="1">Удалить событие</button><button class="bn bn-gh" data-evcopy="1">Копировать</button><button class="bn bn-sec" data-evx="1" style="margin-left:auto">Закрыть</button><button class="bn bn-pri" data-evsave="1">Сохранить изменения</button></div></div>';
  }
  document.addEventListener('click',function(e){if(!e.target.closest('.rc-sel'))document.querySelectorAll('.rc-pop').forEach(function(x){x.classList.remove('open');});});

  /* lightweight view drawer (просмотр записи) */
  var vw=document.createElement('div');vw.className='dw';vw.id='dw-view';
  vw.innerHTML='<div class="dw-panel"></div>';document.body.appendChild(vw);
  vw.addEventListener('click',function(e){if(e.target===vw||e.target.closest('[data-vx]'))vw.classList.remove('open');});
  function openView(name,st,el){
    var sv=(el&&el.querySelector('.aps'))?el.querySelector('.aps').textContent:'';
    var stt=STX[st]||'Открытая', cls=st==='open'?'st-ok':st==='cancel'?'st-err':'st-new';
    vw.querySelector('.dw-panel').innerHTML='<div class="dw-h"><span class="av">'+(name[0]||'З')+'</span><div><div style="font-weight:700">'+name+'</div><div style="font-size:12px;color:var(--ink-3)">+7 999 ···-45-67 · <span class="dg-chip cc-max">Макс</span></div></div><button class="dw-x" data-vx="1">×</button></div>'
      +'<div class="dw-b"><div style="margin-bottom:14px"><span class="dg-st '+cls+'">'+stt+'</span></div>'
      +'<div class="kv"><span>Услуга</span><b>'+(sv||'Тренировка')+'</b></div>'
      +'<div class="kv"><span>Сотрудник / ресурс</span><b>—</b></div>'
      +'<div class="kv"><span>Дата и время</span><b>Сегодня</b></div>'
      +'<div class="kv"><span>Стоимость</span><b>1 200 ₽</b></div>'
      +'<div class="kv"><span>Источник</span><b>Онлайн-запись</b></div></div>'
      +'<div class="dw-f">'+(st!=='paid'?'<button class="bn bn-pri">Оплатить</button>':'')+'<button class="bn bn-sec">Перенести</button><button class="bn bn-gh" style="margin-left:auto">Отменить</button></div>';
    vw.classList.add('open');
  }

  /* ---------- Клиенты ---------- */
  var side=document.querySelector('.side'), sp=document.querySelector('.side-sp'), main=document.querySelector('.main');
  function nav(p,label,svg){var b=document.createElement('button');b.className='snav';b.setAttribute('data-p',p);b.onclick=function(){go(p,b);};b.innerHTML=svg+label;side.insertBefore(b,sp);}
  function pane(id,html){var s=document.createElement('section');s.className='pane';s.id='p-'+id;s.innerHTML=html;main.appendChild(s);return s;}
  nav('cli','Клиенты','<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="9" cy="8" r="3"/><path d="M3 20c0-3.5 3-5 6-5s6 1.5 6 5"/><circle cx="17" cy="9" r="2"/></svg>');
  nav('emp','Сотрудники','<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="9" cy="10" r="2"/><path d="M6 16c0-1.5 1.3-2.5 3-2.5s3 1 3 2.5"/><path d="M15 9h4M15 13h4"/></svg>');

  var CLIENTS=[
    ['Анна Петрова','+7 926 551-68-59','cc-max','Макс',48600,'VIP','Абонемент · 12 из 24','vip'],
    ['Ольга Наталия','+7 791 753-69-65','cc-tg','Telegram',24450,'VIP','Абонемент · 3 из 8','vip'],
    ['Игорь Соколов','+7 925 059-20-09','cc-tg','Telegram',12800,'Постоянный','—','repeat'],
    ['Марина Пухова','+7 925 715-20-25','cc-wa','WhatsApp',9500,'Постоянный','Карта лояльности','repeat'],
    ['Сергей Крылов','+7 903 112-44-21','cc-max','Макс',15300,'Постоянный','Абонемент · 9 из 12','repeat'],
    ['Денис Лаптев','+7 985 911-97-59','cc-max','Макс',900,'Новый','Первая тренировка','new'],
    ['Юлия Орехова','+7 916 240-18-02','cc-tg','Telegram',1200,'Новый','—','new'],
    ['Павел Минин','+7 999 301-77-10','cc-wa','WhatsApp',0,'Новый','—','new'],
    ['Ксения Блинова','+7 962 500-33-14','cc-max','Макс',21800,'Постоянный','Абонемент · 1 из 8','subend'],
    ['Роман Фомин','+7 927 818-05-66','cc-tg','Telegram',17600,'Постоянный','Абонемент · 2 из 10','subend'],
    ['Алла Жданова','+7 904 655-29-80','cc-wa','WhatsApp',6400,'Лояльный','Не был(а) 68 дней','lost'],
    ['Виктор Седов','+7 983 447-12-39','cc-max','Макс',3200,'Лояльный','Не был 92 дня','lost'],
    ['Гость · чат Макс','+7 905 700-91-22','cc-max','Макс',0,'Лид','Диалог в Макс','lead'],
    ['Гость · Telegram','+7 931 204-55-63','cc-tg','Telegram',0,'Лид','Заявка из чата','lead']
  ];
  var CTAGC={'VIP':'#fbbf24;color:#92400e','Постоянный':'#86efac;color:#166534','Лояльный':'#c7d2fe;color:#1a52be','Новый':'#e5e7eb;color:#374151','Лид':'#fde68a;color:#92400e'};
  var CSEG=[['all','Все'],['new','Новые'],['repeat','Постоянные'],['vip','VIP'],['subend','Заканчивается абонемент'],['lost','Спящие'],['lead','Лиды из чата']];
  var cliSeg='all';
  function segCount(k){return k==='all'?CLIENTS.length:CLIENTS.filter(function(c){return c[7]===k;}).length;}
  function cliChips(){return CSEG.map(function(s){return '<span class="segchip'+(cliSeg===s[0]?' on':'')+'" data-seg="'+s[0]+'">'+s[1]+' <b>'+segCount(s[0])+'</b></span>';}).join('');}
  function cliTableHTML(){
    var rows=CLIENTS.map(function(c,i){return {c:c,i:i};}).filter(function(o){return cliSeg==='all'||o.c[7]===cliSeg;});
    return '<table class="dgtable"><thead><tr><th>Клиент</th><th>Канал</th><th>Продано</th><th>Категория</th><th>Абонемент / лояльность</th></tr></thead><tbody>'
      +rows.map(function(o){var c=o.c;return '<tr data-ci="'+o.i+'" style="cursor:pointer"><td><span class="miniav" style="background:#1d5bd4">'+c[0][0]+'</span><b>'+c[0]+'</b><div style="font-size:12px;color:var(--ink-3);margin-left:36px">'+c[1]+'</div></td><td><span class="dg-chip '+c[2]+'">'+c[3]+'</span></td><td style="font-variant-numeric:tabular-nums;font-weight:600">'+c[4].toLocaleString('ru-RU')+' ₽</td><td><span class="tag" style="background:'+CTAGC[c[5]]+'">'+c[5]+'</span></td><td style="color:var(--ink-2)">'+c[6]+'</td></tr>';}).join('')
      +'</tbody></table>';
  }
  pane('cli',
    '<div class="page-head"><div><div class="h1">Клиенты</div><div class="sub">Единая база по всем каналам: Макс, Telegram, WhatsApp. Сегменты, абонементы, лояльность.</div></div><button class="bn bn-pri">＋ Добавить клиента</button></div>'
    +'<div class="card" style="margin-bottom:16px"><input type="text" placeholder="Поиск по имени, телефону, email…" style="width:100%;padding:10px 12px;border:1px solid var(--line);border-radius:9px;font:inherit;font-size:13px">'
    +'<div style="margin-top:12px;display:flex;align-items:center;gap:8px;flex-wrap:wrap"><span style="font-size:12px;color:var(--ink-3);margin-right:4px">Сегменты:</span><span id="cli-chips">'+cliChips()+'</span></div></div>'
    +'<div class="card"><div id="cli-tbl">'+cliTableHTML()+'</div></div>'
    +'<div class="card" style="margin-top:16px"><div class="card-t">Категории и лояльность</div><div class="card-s">правила скидок по продажам/визитам, абонементы, карты лояльности — настраиваются здесь (модуль)</div></div>');

  var EMP=[
    ['Мартынов Илья','Тренер','Классический, Пляжка',32,'от 1 000 ₽/чел','cc-max','st-ok'],
    ['Орлова Мария','Тренер','Детские группы',28,'оклад + %','cc-tg','st-ok'],
    ['Петров Сергей','Тренер','Группы, набор',21,'% с тренировки','cc-max','st-ok'],
    ['Ольга Ресепшн','Администратор','—',40,'оклад','','st-wait']
  ];
  pane('emp',
    '<div class="page-head"><div><div class="h1">Сотрудники</div><div class="sub">Тренеры, администраторы и ресурсы. Услуги, загрузка, расчёт зарплаты, доступ в кабинет.</div></div><button class="bn bn-pri">＋ Добавить</button></div>'
    +'<div class="card"><table class="dgtable"><thead><tr><th>Сотрудник</th><th>Роль</th><th>Услуги</th><th>Загрузка / нед.</th><th>Вход</th><th>Статус</th></tr></thead><tbody>'
    +EMP.map(function(x){return '<tr><td><span class="miniav" style="background:#7c3aed">'+x[0][0]+'</span><b>'+x[0]+'</b></td><td>'+x[1]+'</td><td style="color:var(--ink-2)">'+x[2]+'</td><td style="font-weight:600">'+x[3]+' ч</td><td>'+(x[5]?'<span class="dg-chip '+x[5]+'">'+(x[5]==='cc-max'?'Макс':'Telegram')+'</span>':'—')+'</td><td><span class="dg-st '+x[6]+'">'+(x[6]==='st-ok'?'Активен':'Приглашён')+'</span></td></tr>';}).join('')
    +'</tbody></table></div>');

  /* общие базы платформы — ОДИН источник правды; линзы в модулях читают эти же массивы по ссылке */
  window.__DG_CLIENTS=CLIENTS; window.__DG_EMP=EMP; window.__DG_CTAGC=CTAGC;

  /* ===== карточки Клиента и Сотрудника ===== */
  var cardCss=''
    +'.dwtabs{display:flex;gap:2px;border-bottom:1px solid var(--line);padding:0 14px;overflow:auto}'
    +'.dwtab{border:0;background:none;font:inherit;font-size:12.5px;font-weight:600;color:var(--ink-3);padding:11px 9px;border-bottom:2px solid transparent;cursor:pointer;white-space:nowrap}'
    +'.dwtab.on{color:var(--brand);border-bottom-color:var(--brand)}'
    +'.statg{display:grid;grid-template-columns:1fr 1fr;gap:10px;margin:2px 0 16px}'
    +'.statc{border:1px solid var(--line);border-radius:10px;padding:10px 12px}'
    +'.statc .l{font-size:11px;color:var(--ink-3)}.statc .n{font-size:17px;font-weight:800;margin-top:2px}'
    +'.vrow{display:flex;justify-content:space-between;gap:8px;padding:11px 0;border-bottom:1px solid var(--line);font-size:13px}'
    +'.vrow:last-child{border-bottom:0}.vrow .vs{color:var(--ink-3);font-size:12px}'
    +'.bub{max-width:82%;padding:8px 11px;border-radius:11px;font-size:13px;margin-bottom:8px;line-height:1.4}'
    +'.bub.in{background:#f0f1f5;color:var(--ink)}.bub.out{background:#eff4ff;color:#1a52be;margin-left:auto}'
    +'.prog{height:8px;background:#f0f1f5;border-radius:5px;overflow:hidden;margin-top:6px}.prog i{display:block;height:100%;background:var(--brand);border-radius:5px}'
    +'.svc{display:flex;justify-content:space-between;padding:10px 0;border-bottom:1px solid var(--line);font-size:13px}'
    +'.wkh{display:flex;justify-content:space-between;padding:8px 0;border-bottom:1px solid var(--line);font-size:13px}';
  var cs=document.createElement('style');cs.textContent=cardCss;document.head.appendChild(cs);

  function chClass(t){return /макс/i.test(t)?'cc-max':/tele/i.test(t)?'cc-tg':/whats/i.test(t)?'cc-wa':'cc-max';}
  function drawer(id){var d=document.createElement('div');d.className='dw';d.id=id;d.innerHTML='<div class="dw-panel"></div>';document.body.appendChild(d);d.addEventListener('click',function(e){if(e.target===d||e.target.closest('[data-cx]'))d.classList.remove('open');});return d;}

  /* ----- Клиент ----- */
  var cd=drawer('dw-client'), cliTab='over', cliCur=null;
  var CTABS=[['over','Обзор'],['hist','История'],['subs','Абонементы'],['bills','Счета'],['chat','Чат']];
  cd.addEventListener('click',function(e){
    var t=e.target.closest('[data-ct]');if(t){cliTab=t.getAttribute('data-ct');renderCli();return;}
    if(e.target.closest('[data-book]'))openBookPicker();
  });

  /* ---- записать клиента в событие ---- */
  var bm=drawer('dw-book');
  bm.addEventListener('click',function(e){
    var r=e.target.closest('[data-bev]');
    if(r){var ev=EVENTS.filter(function(x){return x.id===r.getAttribute('data-bev');})[0];
      if(ev){ev.clients.push({name:cliCur[0],phone:cliCur[1],pay:'wait',came:false});regrid();
        bm.querySelector('.dw-panel').innerHTML='<div class="dw-b" style="text-align:center;padding-top:60px"><div style="font-size:40px">✓</div><div style="font-weight:700;margin:10px 0 4px">'+cliCur[0]+' записан</div><div style="font-size:13px;color:var(--ink-3)">'+ev.title+' · '+ev.t+'</div></div>';
        setTimeout(function(){bm.classList.remove('open');},1300);}
    }
  });
  function openBookPicker(){
    var free=EVENTS.filter(function(e){return e.date>=iso(TODAY)&&e.clients.length<e.cap;}).sort(function(a,b){return (a.date+a.t)<(b.date+b.t)?-1:1;});
    var st=function(s){return (STAFF.filter(function(x){return x.id===s;})[0]||{}).n||'';};
    var dl=function(d){var x=new Date(d+'T00:00:00');return x.getDate()+' '+MON[x.getMonth()];};
    bm.querySelector('.dw-panel').innerHTML='<div class="dw-h"><div><div style="font-weight:700">Записать в событие</div><div style="font-size:12px;color:var(--ink-3)">'+cliCur[0]+'</div></div><button class="dw-x" data-cx="1" style="margin-left:auto">×</button></div>'
      +'<div class="dw-b">'+(free.length?free.map(function(e){return '<div class="bk-opt" data-bev="'+e.id+'"><span class="ic">'+e.t.slice(0,2)+'</span><div><div class="t">'+e.title+'</div><div class="d">'+dl(e.date)+' · '+e.t+' · '+st(e.s)+' · свободно '+(e.cap-e.clients.length)+'</div></div></div>';}).join(''):'<div style="color:var(--ink-3);font-size:13px;padding:20px 0;text-align:center">Нет событий со свободными местами</div>')+'</div>';
    bm.classList.add('open');
  }
  function num(n){return n.toLocaleString('ru-RU');}
  function renderCli(){
    var c=cliCur, sold=c[4], visits=Math.max(1,Math.round(sold/1300)), avg=Math.round(sold/visits);
    var body;
    if(cliTab==='over')body='<div class="statg">'
        +'<div class="statc"><div class="l">Всего визитов</div><div class="n">'+visits+'</div></div>'
        +'<div class="statc"><div class="l">Продано</div><div class="n">'+num(sold)+' ₽</div></div>'
        +'<div class="statc"><div class="l">Средний чек</div><div class="n">'+num(avg)+' ₽</div></div>'
        +'<div class="statc"><div class="l">Не пришёл</div><div class="n">2</div></div></div>'
        +'<div class="kv"><span>Категория</span><b>'+c[5]+'</b></div>'
        +'<div class="kv"><span>Абонемент / лояльность</span><b>'+c[6]+'</b></div>'
        +'<div class="kv"><span>Баланс</span><b>0 ₽</b></div>'
        +'<div class="kv"><span>Последний визит</span><b>01.10 · 20:00</b></div>';
    else if(cliTab==='hist')body=[['01.10','Классическая тренировка','Мартынов','1 200 ₽','paid'],['24.09','Аренда корта','Корт Мякинино','1 800 ₽','paid'],['18.09','Детская группа','Орлова','900 ₽','paid'],['10.09','Пляжный волейбол','Пляжка','1 000 ₽','wait']].map(function(v){return '<div class="vrow"><div><div>'+v[1]+'</div><div class="vs">'+v[0]+' · '+v[2]+'</div></div><div style="text-align:right"><div style="font-weight:600">'+v[3]+'</div><div><span class="dg-st '+(v[4]==='paid'?'st-ok':'st-wait')+'">'+(v[4]==='paid'?'Оплачено':'Ждёт')+'</span></div></div></div>';}).join('');
    else if(cliTab==='subs')body='<div class="card" style="margin-bottom:12px"><div style="font-weight:700">'+(c[6]!=='—'?c[6]:'Абонемент · 12 из 24')+'</div><div style="font-size:12px;color:var(--ink-3);margin:4px 0">действует до 10.10.2026</div><div class="prog"><i style="width:50%"></i></div></div>'
        +'<div class="card"><div style="font-weight:700">Карта лояльности</div><div style="font-size:12px;color:var(--ink-3);margin-top:4px">накопительная · баланс 1 359 ₽</div></div>';
    else if(cliTab==='bills')body=[['01.10','Тренировка','1 200 ₽','ЮKassa','paid'],['24.09','Аренда корта','1 800 ₽','СБП','paid'],['10.09','Пляжка','1 000 ₽','ЮKassa','wait']].map(function(v){return '<div class="vrow"><div><div>'+v[1]+'</div><div class="vs">'+v[0]+' · '+v[3]+'</div></div><div style="text-align:right"><div style="font-weight:600">'+v[2]+'</div><div><span class="dg-st '+(v[4]==='paid'?'st-ok':'st-wait')+'">'+(v[4]==='paid'?'Проведён':'Ждёт')+'</span></div></div></div>';}).join('');
    else body='<div class="bub in">Здравствуйте! Подтвердите запись на завтра 19:00.</div><div class="bub out">Да, буду 👍</div><div class="bub in">Записал. До встречи!</div><div style="margin-top:12px;display:flex;gap:8px"><input placeholder="Сообщение в '+c[3]+'…" style="flex:1;padding:9px 11px;border:1px solid var(--line-strong,#d1d5db);border-radius:9px;font:inherit;font-size:13px"><button class="bn bn-pri">→</button></div>';
    cd.querySelector('.dw-panel').innerHTML='<div class="dw-h"><span class="av">'+(c[0][0])+'</span><div><div style="font-weight:700">'+c[0]+'</div><div style="font-size:12px;color:var(--ink-3)">'+c[1]+' · <span class="dg-chip '+c[2]+'">'+c[3]+'</span></div></div><button class="dw-x" data-cx="1">×</button></div>'
      +'<div class="dwtabs">'+CTABS.map(function(t){return '<button class="dwtab '+(cliTab===t[0]?'on':'')+'" data-ct="'+t[0]+'">'+t[1]+'</button>';}).join('')+'</div>'
      +'<div class="dw-b">'+body+'</div>'
      +'<div class="dw-f"><button class="bn bn-pri" data-book="1">Записать в событие</button><button class="bn bn-sec">Сообщение</button><button class="bn bn-gh" style="margin-left:auto">Профиль</button></div>';
  }
  function openClientCard(c){cliCur=c;cliTab='over';renderCli();cd.classList.add('open');}
  document.getElementById('p-cli').addEventListener('click',function(e){
    var ch=e.target.closest('[data-seg]');
    if(ch){cliSeg=ch.getAttribute('data-seg');var tb=document.getElementById('cli-tbl');if(tb)tb.innerHTML=cliTableHTML();var cc=document.getElementById('cli-chips');if(cc)cc.innerHTML=cliChips();return;}
    var tr=e.target.closest('tbody tr[data-ci]');if(!tr)return;var i=+tr.getAttribute('data-ci');if(CLIENTS[i])openClientCard(CLIENTS[i]);
  });
  (function(){var s=document.createElement('style');s.textContent='.segchip{display:inline-block;font-size:12px;font-weight:600;color:var(--ink-2);border:1px solid var(--line);background:var(--card);border-radius:20px;padding:5px 11px;cursor:pointer}.segchip:hover{border-color:#bcd3f7}.segchip.on{background:var(--brand-050);border-color:#bcd3f7;color:var(--brand-600)}.segchip b{font-weight:800}';document.head.appendChild(s);})();

  /* ----- Сотрудник ----- */
  var sd=drawer('dw-staff'), empTab='prof', empCur=null;
  var ETABS=[['prof','Профиль'],['svc','Услуги'],['sched','Расписание'],['sal','Зарплата'],['acc','Доступ']];
  sd.addEventListener('click',function(e){var t=e.target.closest('[data-st]');if(t){empTab=t.getAttribute('data-st');renderEmp();}});
  function renderEmp(){
    var x=empCur, body, ch=x[5]?'<span class="dg-chip '+x[5]+'">'+(x[5]==='cc-max'?'Макс':'Telegram')+'</span>':'—';
    if(empTab==='prof')body='<div class="kv"><span>Роль</span><b>'+x[1]+'</b></div>'
        +'<div class="kv"><span>Телефон</span><b>+7 999 ···-45-67</b></div>'
        +'<div class="kv"><span>Вход в кабинет</span><b>'+ch+'</b></div>'
        +'<div class="kv"><span>Статус</span><b><span class="dg-st '+x[6]+'">'+(x[6]==='st-ok'?'Активен':'Приглашён')+'</span></b></div>'
        +'<div class="kv"><span>Загрузка / нед.</span><b>'+x[3]+' ч</b></div>';
    else if(empTab==='svc')body=(x[2]==='—'?['—']:x[2].split(',')).map(function(sv,i){return sv.trim()==='—'?'<div style="color:var(--ink-3);font-size:13px">Услуги не назначены</div>':'<div class="svc"><div>'+sv.trim()+'</div><div style="color:var(--ink-2)">'+[1200,1000,900][i%3]+' ₽ · 60 мин</div></div>';}).join('');
    else if(empTab==='sched')body=['Пн','Вт','Ср','Чт','Пт','Сб','Вс'].map(function(d,i){return '<div class="wkh"><div>'+d+'</div><div style="color:var(--ink-2)">'+(i<5?'10:00 — 20:00':i===5?'10:00 — 16:00':'выходной')+'</div></div>';}).join('');
    else if(empTab==='sal')body='<div class="statg"><div class="statc"><div class="l">Схема</div><div class="n" style="font-size:14px">'+x[4]+'</div></div><div class="statc"><div class="l">Начислено за месяц</div><div class="n">84 300 ₽</div></div><div class="statc"><div class="l">Проведено тренировок</div><div class="n">52</div></div><div class="statc"><div class="l">К выплате</div><div class="n" style="color:#16a34a">41 150 ₽</div></div></div><div class="card-s">расчёт по услугам: оклад + % c проведённых занятий. Сверка по журналу.</div>';
    else body='<div class="kv"><span>Роль доступа</span><b>'+(x[1]==='Администратор'?'Администратор':'Тренер')+'</b></div><div class="kv"><span>Разделы</span><b>'+(x[1]==='Администратор'?'Записи, Оплаты, Клиенты':'Записи, свои клиенты')+'</b></div><div class="kv"><span>Вход</span><b>'+ch+' (по телефону)</b></div><div style="margin-top:12px"><a style="font-size:13px;color:var(--brand)">Открыть матрицу прав →</a></div>';
    sd.querySelector('.dw-panel').innerHTML='<div class="dw-h"><span class="av" style="background:#7c3aed;color:#fff">'+initials(x[0])+'</span><div><div style="font-weight:700">'+x[0]+'</div><div style="font-size:12px;color:var(--ink-3)">'+x[1]+'</div></div><button class="dw-x" data-cx="1">×</button></div>'
      +'<div class="dwtabs">'+ETABS.map(function(t){return '<button class="dwtab '+(empTab===t[0]?'on':'')+'" data-st="'+t[0]+'">'+t[1]+'</button>';}).join('')+'</div>'
      +'<div class="dw-b">'+body+'</div>'
      +'<div class="dw-f"><button class="bn bn-pri">Сохранить</button><button class="bn bn-sec">Расписание</button></div>';
  }
  function openStaffCard(x){empCur=x;empTab='prof';renderEmp();sd.classList.add('open');}
  document.getElementById('p-emp').addEventListener('click',function(e){var tr=e.target.closest('tbody tr');if(!tr)return;var i=Array.prototype.indexOf.call(tr.parentNode.children,tr);if(EMP[i])openStaffCard(EMP[i]);});

/* ===== v19: Интеграции — вкладка «Подключения» по умолчанию, реальные статусы, +Сайт/Яндекс Метрика ===== */
(function(){
  var intp=document.getElementById('p-int');if(!intp)return;
  var sc=document.getElementById('s-conn');if(!sc)return;
  /* убрать дублирующую карточку «Статус подключений», добавленную ранее */
  [].slice.call(intp.querySelectorAll('.card-t')).forEach(function(t){if(/Статус подключений/.test(t.textContent)){var c=t.closest('.card');if(c)c.parentNode.removeChild(c);}});

  var INTG=[
    {id:'amo',name:'AmoCRM',cat:'CRM',state:'on',was:true,sync:'2 мин назад',ds:'сделки и контакты'},
    {id:'b24',name:'Битрикс24',cat:'CRM',state:'off',was:false,ds:'сделки, задачи, открытые линии'},
    {id:'uk',name:'ЮKassa',cat:'Оплаты',state:'on',was:true,sync:'5 мин назад',ds:'онлайн-оплаты и возвраты'},
    {id:'sbp',name:'СБП',cat:'Оплаты',state:'on',was:true,sync:'5 мин назад',ds:'оплата по QR'},
    {id:'max',name:'Макс',cat:'Канал',state:'on',was:true,sync:'сейчас',ds:'бот и рассылки'},
    {id:'tg',name:'Telegram',cat:'Канал',state:'on',was:true,sync:'сейчас',ds:'бот и рассылки'},
    {id:'wa',name:'WhatsApp',cat:'Канал',state:'err',was:true,ds:'ошибка токена — переподключите'},
    {id:'vk',name:'ВКонтакте',cat:'Канал',state:'off',was:false,ds:'сообщения сообщества'},
    {id:'site',name:'Сайт · виджет записи',cat:'Источник',state:'off',was:false,ds:'форма записи и события на вашем сайте'},
    {id:'ym',name:'Яндекс Метрика',cat:'Аналитика',state:'off',was:false,ds:'цели и источники заявок'}
  ];
  function dot(it){return it.state==='on'?'<span class="dot on"></span>':it.state==='err'?'<span class="dot off"></span>':'<span class="dot" style="background:#c7ccd6"></span>';}
  function row(it){
    var right,status;
    if(it.state==='on'){status='Подключено · синхрон '+(it.sync||'только что');right='<button class="btn2 gh" data-iid="'+it.id+'" data-iact="off">Отключить</button>';}
    else if(it.state==='err'){status='Ошибка подключения — данные сохранены, переподключите';right='<button class="btn2 ol" data-iid="'+it.id+'" data-iact="on">Переподключить</button><button class="btn2 gh" data-iid="'+it.id+'" data-iact="rm" style="margin-left:8px">Убрать</button>';}
    else{status='Не подключено';right='<button class="btn2 ol" data-iid="'+it.id+'" data-iact="on">Подключить</button>';}
    return '<div class="conn-row"><div class="conn-ic">'+it.name[0]+'</div><div class="conn-m"><div class="nm">'+it.name+' <span style="font-weight:400;color:var(--ink-3);font-size:12px">· '+it.cat+'</span></div><div class="ds" style="'+(it.state==='err'?'color:var(--bad)':'')+'">'+dot(it)+status+'</div></div>'+right+'</div>';
  }
  function listCard(title,sub,items,empty){
    return '<div class="card"><div class="card-t">'+title+'</div><div class="card-s">'+sub+'</div>'+(items.length?items.map(row).join(''):'<div style="color:var(--ink-3);font-size:13px;padding:14px 0">'+empty+'</div>')+'</div>';
  }
  function render(){
    var connected=INTG.filter(function(i){return i.state==='on'||i.state==='err';});
    var avail=INTG.filter(function(i){return i.state==='off';});
    var okN=INTG.filter(function(i){return i.state==='on';}).length, errN=INTG.filter(function(i){return i.state==='err';}).length;
    sc.innerHTML='<div class="note" style="margin-bottom:16px">Один набор реквизитов на все модули и сценарии. Активно: <b>'+okN+'</b>'+(errN?' · <b style="color:var(--bad)">ошибок: '+errN+'</b>':'')+'. Подключите один раз — используют AI Запись, Рассылки, Оплата и остальные модули.</div>'
      +listCard('Подключённые','активные интеграции и те, что требуют внимания',connected,'Пока ничего не подключено — выберите ниже.')
      +listCard('Доступные для подключения','подключите, чтобы данные начали накапливаться',avail,'Все доступные интеграции подключены.');
  }
  intp.addEventListener('click',function(e){
    var b=e.target.closest('[data-iact]');if(!b)return;
    var it=INTG.filter(function(x){return x.id===b.getAttribute('data-iid');})[0];if(!it)return;
    var act=b.getAttribute('data-iact');
    if(act==='on'){it.state='on';it.was=true;it.sync='только что';}
    else if(act==='off'){it.state=it.was?'err':'off';}   /* отключение ранее подключённой → ошибка/требует внимания */
    else if(act==='rm'){it.state='off';it.was=false;}
    render();
  });
  render();
  /* сделать «Подключения» первой вкладкой и открывать её по умолчанию при входе в Интеграции */
  var subbar=intp.querySelector('.subtabs');
  var btns=subbar?[].slice.call(subbar.querySelectorAll('.subtab')):[];
  var connBtn=btns.filter(function(b){return /Подключени/.test(b.textContent);})[0];
  if(connBtn&&subbar){subbar.insertBefore(connBtn,subbar.firstChild);}
  function showConn(){try{if(connBtn&&window.sub)sub('conn',connBtn);}catch(_){}}
  showConn();
  if(window.go&&!window.__intHook){var _g=window.go;window.go=function(p,el){_g(p,el);if(p==='int')showConn();};window.__intHook=1;}
})();

;

/* ===== v20: Записи — подвкладки. Расписание/Услуги — собственность модуля; Клиенты/Команда — ЛИНЗЫ на общую базу платформы ===== */
(function(){
  var css=''
   +'.recsubtabs{display:flex;gap:4px;border-bottom:1px solid var(--line);margin:4px 0 18px}'
   +'.recsubtab{padding:9px 14px;font-size:13.5px;font-weight:600;color:var(--ink-3);cursor:pointer;border:0;background:none;border-bottom:2px solid transparent;margin-bottom:-1px;font-family:inherit}'
   +'.recsubtab.on{color:var(--brand-600);border-bottom-color:var(--brand)}'
   +'.lens-banner{display:flex;align-items:center;gap:8px;flex-wrap:wrap;background:var(--brand-050);border:1px solid #cfe0fb;border-radius:10px;padding:10px 13px;font-size:12.5px;color:var(--ink-2);margin-bottom:14px}'
   +'.lens-banner b{color:var(--brand-600)}'
   +'.lens-banner a{color:var(--brand);font-weight:600;margin-left:auto;cursor:pointer;text-decoration:none;white-space:nowrap}'
   +'.svcrow{display:flex;justify-content:space-between;align-items:center;padding:11px 2px;border-bottom:1px solid var(--line);font-size:13px}'
   +'.svcrow:last-child{border-bottom:0}.svcrow b{color:var(--ink)}.svcrow .svc-p{font-weight:700;font-variant-numeric:tabular-nums}';
  var st=document.createElement('style');st.textContent=css;document.head.appendChild(st);

  function banner(txt,target,label){return '<div class="lens-banner">🔗 <b>Общая база платформы.</b> <span>'+txt+'</span><a data-golink="'+target+'">'+label+' →</a></div>';}

  function renderCli(el){
    var C=window.__DG_CLIENTS||[], TG=window.__DG_CTAGC||{};
    var rows=C.map(function(c,i){return {c:c,i:i};}).filter(function(o){return o.c[7]!=='lead';});
    var near=['Сегодня 18:00','Завтра 10:30','Ср 19:00','Пт 12:00'];
    var t='<table class="dgtable"><thead><tr><th>Клиент</th><th>Канал</th><th>Записей</th><th>Категория</th><th>Ближайшая запись</th></tr></thead><tbody>'
      +rows.map(function(o){var c=o.c;var n=((o.i*7)%4)+1;return '<tr style="cursor:pointer"><td><span class="miniav" style="background:#1d5bd4">'+c[0][0]+'</span><b>'+c[0]+'</b><div style="font-size:12px;color:var(--ink-3);margin-left:36px">'+c[1]+'</div></td><td><span class="dg-chip '+c[2]+'">'+c[3]+'</span></td><td style="font-weight:600">'+n+'</td><td><span class="tag" style="background:'+(TG[c[5]]||'#e5e7eb;color:#374151')+'">'+c[5]+'</span></td><td style="color:var(--ink-2)">'+near[o.i%4]+'</td></tr>';}).join('')
      +'</tbody></table>';
    el.innerHTML=banner('Показаны клиенты с записями. Карточки, сегменты и лояльность — одна база на все модули.','cli','Полная база клиентов')
      +'<div class="card">'+t+'</div>';
  }
  function renderTeam(el){
    var E=window.__DG_EMP||[];
    var rows=E.filter(function(x){return x[2]&&x[2]!=='—';});
    var t='<table class="dgtable"><thead><tr><th>Сотрудник</th><th>Роль</th><th>Услуги</th><th>Загрузка/нед.</th></tr></thead><tbody>'
      +rows.map(function(x){return '<tr><td><span class="miniav" style="background:#7c3aed">'+x[0][0]+'</span><b>'+x[0]+'</b></td><td>'+x[1]+'</td><td style="color:var(--ink-2)">'+x[2]+'</td><td style="font-weight:600">'+x[3]+' ч</td></tr>';}).join('')
      +'</tbody></table>';
    el.innerHTML=banner('Показаны сотрудники, которые ведут запись. Доступы, роли и расчёт ЗП — в общей команде.','set','Команда в Настройках')
      +'<div class="card">'+t+'</div>';
  }
  function renderServ(el){
    var SV=[['Классическая тренировка','1 500 ₽ / чел'],['Пляжный волейбол','900 ₽ / чел'],['Аренда корта','2 400 ₽ / час'],['Детская группа','700 ₽ / чел'],['Группа · набор','1 100 ₽ / чел']];
    el.innerHTML='<div class="card" style="margin-bottom:14px;border-left:3px solid var(--brand)"><div class="card-t">Собственность модуля «Запись»</div><div class="card-s">Услуги, длительности и правила записи существуют только внутри этого модуля — другим модулям не нужны.</div></div>'
      +'<div class="card"><div class="card-t" style="margin-bottom:6px">Услуги и цены</div>'
      +SV.map(function(s){return '<div class="svcrow"><span><b>'+s[0]+'</b></span><span class="svc-p">'+s[1]+'</span></div>';}).join('')
      +'<div style="margin-top:12px"><a style="font-size:13px;color:var(--brand);cursor:pointer">＋ Добавить услугу</a></div></div>';
  }

  document.addEventListener('click',function(e){var a=e.target.closest('[data-golink]');if(!a)return;e.preventDefault();var p=a.getAttribute('data-golink');var nav=document.querySelector('.snav[data-p="'+p+'"]');if(window.go)window.go(p,nav);});

  function build(){
    var rec=document.getElementById('p-rec'); if(!rec||rec.__subt)return; rec.__subt=1;
    var head=rec.querySelector('.page-head');
    var sched=document.createElement('div'); sched.id='recsub-sched';
    [].slice.call(rec.children).forEach(function(k){ if(k!==head) sched.appendChild(k); });
    var bar=document.createElement('div'); bar.className='recsubtabs';
    var TABS=[['sched','Расписание'],['cli','Клиенты'],['team','Команда'],['serv','Услуги']];
    bar.innerHTML=TABS.map(function(t,i){return '<button class="recsubtab'+(i===0?' on':'')+'" data-rst="'+t[0]+'">'+t[1]+'</button>';}).join('');
    if(head){head.insertAdjacentElement('afterend',bar);}else{rec.insertBefore(bar,rec.firstChild);}
    bar.insertAdjacentElement('afterend',sched);
    var cli=document.createElement('div');cli.id='recsub-cli';cli.hidden=true;
    var team=document.createElement('div');team.id='recsub-team';team.hidden=true;
    var serv=document.createElement('div');serv.id='recsub-serv';serv.hidden=true;
    rec.appendChild(cli);rec.appendChild(team);rec.appendChild(serv);
    renderCli(cli);renderTeam(team);renderServ(serv);
    bar.addEventListener('click',function(e){var b=e.target.closest('[data-rst]');if(!b)return;
      [].forEach.call(bar.children,function(x){x.classList.remove('on');});b.classList.add('on');
      var v=b.getAttribute('data-rst');
      sched.hidden=v!=='sched';cli.hidden=v!=='cli';team.hidden=v!=='team';serv.hidden=v!=='serv';});
  }
  if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',function(){setTimeout(build,30);});
  else setTimeout(build,30);
})();

;

/* SunVolley boot: урезаем кабинет под клиента */
(function(){
  if(window.enterApp)enterApp();
  /* прячем разделы, которые SunVolley не используют */
  ['dash','scen','mods'].forEach(function(p){
    var b=document.querySelector('.snav[data-p="'+p+'"]');if(b)b.style.display='none';
  });
  /* кнопка «Виджет записи на сайте» — открывает превью клиентского бронирования */
  var recNav=document.querySelector('.snav[data-p="rec"]');
  if(recNav&&window.openBookWidget){
    var b=document.createElement('button');b.className='snav';b.setAttribute('data-p','bookw');
    b.innerHTML='<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="5" y="2" width="14" height="20" rx="2"/><path d="M9 6h6"/><path d="M12 18h.01"/></svg>Виджет записи';
    b.onclick=function(){openBookWidget();};
    recNav.parentNode.insertBefore(b,recNav.nextSibling);
  }
  /* стартуем на разделе Записи */
  if(window.go&&recNav)go('rec',recNav);
})();
