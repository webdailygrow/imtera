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
