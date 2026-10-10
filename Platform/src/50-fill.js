  /* ===== наполнение Дашборд / Сценарии / Интеграции ===== */
  function elAppend(parent,html){var h=document.createElement('div');h.innerHTML=html;while(h.firstChild)parent.appendChild(h.firstChild);}
  var exSt=document.createElement('style');
  exSt.textContent='#p-mods .tiles{grid-template-columns:repeat(3,1fr)!important}#p-mods .conn-ic,#p-mods img{display:none!important}.jg table{table-layout:fixed}';
  document.head.appendChild(exSt);

  /* Дашборд */
  var dash=document.getElementById('p-dash');
  if(dash){
    elAppend(dash,
      '<div class="paysum" style="margin:18px 0">'
      +'<div class="paytile"><div class="l">Записей за 30 дней</div><div class="n">142</div></div>'
      +'<div class="paytile"><div class="l">Выручка</div><div class="n">284 600 ₽</div></div>'
      +'<div class="paytile"><div class="l">Заполняемость</div><div class="n">78%</div></div>'
      +'<div class="paytile"><div class="l">Новые клиенты</div><div class="n">36</div></div></div>'
      +'<div class="card"><div class="card-t">Топ услуг за период</div>'
      +'<table class="dgtable"><thead><tr><th>Услуга</th><th>Записей</th><th>Выручка</th><th>Заполняемость</th></tr></thead><tbody>'
      +[['Классическая тренировка',48,'57 600 ₽',92],['Аренда корта',36,'64 800 ₽',71],['Детская группа',28,'25 200 ₽',88],['Пляжный волейбол',18,'18 000 ₽',54],['Группа · набор',12,'14 400 ₽',40]]
        .map(function(r){return '<tr><td><b>'+r[0]+'</b></td><td>'+r[1]+'</td><td style="font-weight:600;font-variant-numeric:tabular-nums">'+r[2]+'</td><td><div class="prog" style="width:120px;margin:0"><i style="width:'+r[3]+'%"></i></div></td></tr>';}).join('')
      +'</tbody></table></div>'
      +'<div class="card" style="margin-top:16px"><div class="card-t">Расписание на сегодня</div><div class="card-s">4 октября · ближайшие события</div>'
      +['10:00 · Детская группа · Орлова · 8/8','12:00 · Классическая · Мартынов · 1/1','18:00 · Группа · набор · Петров · 3/12','19:00 · Аренда корта · Корт Мякинино','20:00 · Пляжный волейбол · 2/6 · ждёт оплаты']
        .map(function(s){var wait=/ждёт/.test(s);return '<div class="vrow"><div>'+s.replace(' · ждёт оплаты','')+'</div><span class="dg-st '+(wait?'st-wait':'st-ok')+'">'+(wait?'Ждёт оплаты':'Подтверждено')+'</span></div>';}).join('')
      +'</div>');
  }

  /* Сценарии — библиотека */
  var scenList=document.getElementById('scen-list');
  var SCEN=[
    ['⏰','Напоминание о тренировке','За 24 ч до события','Сообщение в Макс / Telegram',1,'1 240 раз'],
    ['⭐','Запрос отзыва после визита','Отметка «Пришёл»','Через 2 ч — запрос отзыва',1,'860 раз'],
    ['💳','Доплата по сплиту','Создан сплит','Ссылка на оплату + напоминание за 3 ч',1,'320 раз'],
    ['🎫','Окончание абонемента','Осталось ≤ 2 занятий','Предложение продлить',1,'180 раз'],
    ['🔄','Реактивация клиента','Не был 30 дней','Спецпредложение со скидкой',0,'540 раз'],
    ['🛒','Брошенная запись','Не оплатил за 15 мин','Напоминание завершить оплату',1,'95 раз']
  ];
  var SEP='<div class="conn"></div><button class="addbtn">+</button><div class="conn"></div>';
  var ICO={trg:'⚡',delay:'⏱️',msg:'💬',act:'✅'};
  var SCEN_DEFS=[
    {title:'Напоминание о тренировке',steps:[
      {type:'trg',t:'Триггер срабатывания',sub:'Событие в журнале',body:'Создана запись на тренировку · наступает <b>T-24 ч</b>'},
      {type:'delay',t:'Подождать',sub:'задержка',body:'До <b>24 часов</b> до начала события'},
      {type:'msg',t:'Напоминание',sub:'каскад Макс → Telegram',body:'@Имя, напоминаем: <b>@Услуга</b> завтра в <b>@Время</b>. Ждём вас!'},
      {type:'cond',t:'Если / То — подтверждение',sub:'ИИ ловит ответ клиента'}],
      branch:{good:{t:'Подтвердил',body:'Отлично, до встречи! Отметка в журнале.'},bad:{t:'Не ответил',body:'Повторное напоминание за 3 ч до начала'}}},
    {title:'Запрос отзыва после визита',steps:[
      {type:'trg',t:'Триггер срабатывания',sub:'Статус записи',body:'Клиент отмечен как <b>«Пришёл»</b>'},
      {type:'delay',t:'Подождать',sub:'задержка',body:'<b>2 часа</b> после визита'},
      {type:'msg',t:'Запрос оценки',sub:'каскад Макс → TG → WA',body:'@Имя, как прошла тренировка? Оцените от 1 до 5 ⭐'},
      {type:'cond',t:'Если / То / Иначе — оценка',sub:'ИИ определяет оценку и тональность'}],
      branch:{good:{t:'5★ — позитив',body:'Спасибо! Оставьте отзыв: @Ссылка 🎁 промокод'},bad:{t:'≤4 — негатив',body:'Что было не так? Перехват негатива, ссылку не шлём'}}},
    {title:'Доплата по сплиту',steps:[
      {type:'trg',t:'Триггер срабатывания',sub:'Оплаты',body:'Создан <b>сплит</b> — сумма разделена на участников'},
      {type:'msg',t:'Ссылка на оплату',sub:'в канал участника',body:'@Имя, ваша часть <b>@Сумма ₽</b>. Оплатить: @Ссылка (до @Дедлайн)'},
      {type:'delay',t:'Подождать',sub:'задержка',body:'За <b>3 часа</b> до дедлайна'},
      {type:'cond',t:'Если / То — оплата',sub:'проверка статуса оплаты'}],
      branch:{good:{t:'Оплачено',body:'Спасибо! Место за вами.'},bad:{t:'Не оплачено',body:'Напоминание + предупреждение об отмене брони'}}},
    {title:'Окончание абонемента',steps:[
      {type:'trg',t:'Триггер срабатывания',sub:'Абонементы',body:'После списания занятия остаток <b>≤ 2</b>'},
      {type:'msg',t:'Предложение продлить',sub:'каскад Макс → TG',body:'@Имя, в абонементе осталось <b>@Остаток</b>. Продлить со скидкой?'},
      {type:'cond',t:'Если / То — ответ',sub:'ИИ ловит согласие'}],
      branch:{good:{t:'Согласен',body:'Выставить счёт на продление в ЮKassa'},bad:{t:'Нет / молчит',body:'Напомнить при следующем визите'}}},
    {title:'Реактивация клиента',steps:[
      {type:'trg',t:'Триггер срабатывания',sub:'Сегмент базы',body:'Клиент <b>не был 30 дней</b>'},
      {type:'msg',t:'Спецпредложение',sub:'в канал клиента',body:'@Имя, скучаем! −20% на тренировку по промокоду COMEBACK'},
      {type:'delay',t:'Подождать',sub:'задержка',body:'<b>7 дней</b>'},
      {type:'cond',t:'Если / То — вернулся?',sub:'проверка новой записи'}],
      branch:{good:{t:'Записался',body:'Убрать из сегмента «потерянные»'},bad:{t:'Нет',body:'Ещё одно касание или в архив'}}},
    {title:'Брошенная запись',steps:[
      {type:'trg',t:'Триггер срабатывания',sub:'Онлайн-запись',body:'Запись начата, но <b>не оплачена 15 мин</b>'},
      {type:'msg',t:'Напоминание',sub:'в канал клиента',body:'@Имя, держим бронь ещё 15 мин. Завершить оплату: @Ссылка'},
      {type:'delay',t:'Подождать',sub:'задержка',body:'<b>15 минут</b>'},
      {type:'cond',t:'Если / То — оплата',sub:'проверка статуса'}],
      branch:{good:{t:'Оплачено',body:'Подтвердить запись, слот закреплён'},bad:{t:'Нет',body:'Освободить слот в журнале'}}}
  ];
  function nodeHTML(s){
    if(s.type==='cond')return '<div class="node cond" style="max-width:520px"><div class="node-top"><div class="node-ic">🤖</div><div><div class="node-t">'+s.t+'</div><div class="node-sub">'+(s.sub||'ИИ-ветвление')+'</div></div></div></div>';
    return '<div class="node '+s.type+'"><div class="node-top"><div class="node-ic">'+(ICO[s.type]||'•')+'</div><div><div class="node-t">'+s.t+'</div><div class="node-sub">'+(s.sub||'')+'</div></div></div>'+(s.body?'<div class="node-body">'+s.body+'</div>':'')+'</div>';
  }
  function flowHTML(d){
    var h=d.steps.map(nodeHTML).join(SEP);
    if(d.branch)h+='<div class="conn"></div><div class="branch">'
      +'<div class="bcol"><span class="bh good">'+d.branch.good.t+'</span><div class="node msg"><div class="node-top"><div class="node-ic">💬</div><div class="node-t">Ответ</div></div><div class="node-body">'+d.branch.good.body+'</div></div></div>'
      +'<div class="bcol"><span class="bh bad">'+d.branch.bad.t+'</span><div class="node msg"><div class="node-top"><div class="node-ic">💬</div><div class="node-t">Ответ</div></div><div class="node-body">'+d.branch.bad.body+'</div></div></div>'
      +'</div>';
    return h;
  }
  window.openScenario=function(i){
    var d=SCEN_DEFS[i];if(!d)return;
    var flowEl=document.querySelector('#scen-build .flow');if(flowEl)flowEl.innerHTML=flowHTML(d);
    var subEl=document.querySelector('#scen-build .page-head .sub');if(subEl)subEl.textContent=d.title+' · кликните узел для редактирования';
    var h1=document.querySelector('#scen-build .page-head .h1');if(h1)h1.textContent=d.title;
    if(typeof openBuilder==='function')openBuilder();
  };

  if(scenList){
    elAppend(scenList,'<div class="card" style="margin-top:16px"><div class="card-t">Библиотека сценариев</div><div class="card-s">нажмите на сценарий — откроется в конструкторе; тумблер включает/выключает</div>'
      +'<div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(300px,1fr));gap:12px;margin-top:12px" id="scen-lib">'
      +SCEN.map(function(s,i){return '<div class="card sc-card" data-key="'+i+'" style="border-radius:12px;cursor:pointer"><div style="display:flex;align-items:flex-start;gap:10px"><div style="flex:1"><div style="font-weight:700">'+s[1]+'</div><div style="font-size:12px;color:var(--ink-3);margin-top:4px">'+s[2]+' → '+s[3]+'</div></div><span class="sw2 sc-sw '+(s[4]?'on':'')+'"></span></div><div style="font-size:11px;color:var(--ink-4);margin-top:10px">Сработало: '+s[5]+' · <span style="color:var(--brand);font-weight:600">Открыть →</span></div></div>';}).join('')
      +'</div></div>');
    document.getElementById('scen-lib').addEventListener('click',function(e){
      if(e.target.classList.contains('sc-sw')){e.target.classList.toggle('on');return;}
      var c=e.target.closest('.sc-card');if(c)window.openScenario(+c.getAttribute('data-key'));
    });
  }

  /* Интеграции — статусы */
  var intp=document.getElementById('p-int');
  if(intp){
    var CONN=[
      ['AmoCRM','CRM','ok','2 мин назад'],['Битрикс24','CRM','off','—'],
      ['ЮKassa','Оплаты','ok','5 мин назад'],['СБП','Оплаты','ok','5 мин назад'],
      ['Макс','Канал','ok','сейчас'],['Telegram','Канал','ok','сейчас'],
      ['WhatsApp','Канал','ok','1 ч назад'],['ВКонтакте','Канал','err','ошибка токена']
    ];
    var SMAP={ok:['st-ok','Активно'],off:['s-muted','Не подключено'],err:['st-err','Ошибка']};
    elAppend(intp,'<div class="card" style="margin-top:16px"><div class="card-t">Статус подключений</div><div class="card-s">здоровье коннекторов — одни реквизиты на все модули и сценарии</div>'
      +'<table class="dgtable"><thead><tr><th>Сервис</th><th>Тип</th><th>Статус</th><th>Синхронизация</th></tr></thead><tbody>'
      +CONN.map(function(c){var m=SMAP[c[2]];return '<tr><td><b>'+c[0]+'</b></td><td>'+c[1]+'</td><td><span class="dg-st '+(c[2]==='off'?'st-new':m[0])+'" '+(c[2]==='off'?'style="background:#f0f1f5;color:#6b7280"':'')+'>'+m[1]+'</span></td><td style="color:var(--ink-3)">'+c[3]+'</td></tr>';}).join('')
      +'</tbody></table></div>');
  }
})();
