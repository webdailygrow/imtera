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
  /* иконка,название,триггер,действие,вкл, отправлено,ответы,конверсия% */
  var SCEN=[
    ['⏰','Напоминание о тренировке','За 24 ч до события','Сообщение в Макс / Telegram',1,1240,980,79],
    ['⭐','Запрос отзыва','Пришёл / прилёт туриста','Через 2–3 дня — запрос отзыва',1,860,540,63],
    ['🎫','Окончание абонемента','Осталось ≤ 2 занятий','Предложение продлить',1,180,96,53],
    ['🔄','Реактивация клиента','Не был 30 дней','Спецпредложение со скидкой',0,540,118,22],
    ['🛒','Брошенная запись','Не оплатил за 15 мин','Напоминание завершить оплату',1,95,61,64],
    ['🎂','День рождения','За 1 день до ДР','Поздравление + подарок',1,210,150,71],
    ['👋','Welcome новичку','Клиент добавлен в базу','Цепочка знакомства из 3 шагов',1,320,180,56]
  ];
  var SEP='<div class="conn"></div><button class="addbtn">+</button><div class="conn"></div>';
  var ICO={trg:'⚡',delay:'⏱️',msg:'💬',act:'✅'};
  var SCEN_DEFS=[
    {title:'Напоминание о тренировке',steps:[
      {type:'trg',t:'Триггер срабатывания',src:'Модуль «Записи»',sub:'Создана запись',body:'Создана запись на тренировку · наступает <b>T-24 ч</b>'},
      {type:'delay',t:'Подождать',sub:'задержка',body:'До <b>24 часов</b> до начала события'},
      {type:'msg',t:'Напоминание',sub:'каскад Макс → Telegram',body:'@Имя, напоминаем: <b>@Услуга</b> завтра в <b>@Время</b>. Ждём вас!'},
      {type:'cond',t:'Если / То — подтверждение',sub:'ИИ ловит ответ клиента'}],
      branch:{good:{t:'Подтвердил',body:'Отлично, до встречи! Отметка в журнале.'},bad:{t:'Не ответил',body:'Повторное напоминание за 3 ч до начала'}}},
    {title:'Запрос отзыва',steps:[
      {type:'trg',t:'Триггер срабатывания',src:'Модуль «Записи»',sub:'Клиент пришёл',body:'Визит завершён («Пришёл») — модуль Записи, или <b>дата прилёта туриста</b> из CRM «Мои Документы»'},
      {type:'delay',t:'Подождать',sub:'задержка',body:'<b>2–3 дня</b> после визита / прилёта'},
      {type:'msg',t:'Запрос отзыва',sub:'каскад Макс → Telegram',body:'@Имя, как всё прошло? Оцените по шкале от 1 до 5 ⭐'},
      {type:'cond',t:'Если / То / Иначе — оценка',sub:'ИИ определяет тональность отзыва'}],
      branch:{good:{t:'Положительный',body:'Спасибо! Будем благодарны за отзыв на картах: @Ссылка (Яндекс / 2ГИС) 🙏'},bad:{t:'Отрицательный',body:'Жаль, что не всё идеально. Расскажите, что пошло не так? Передадим руководителю и разберёмся. (ссылку на карты не отправляем)'}},end:{act:1,note:'Отрицательный отзыв → уведомить руководителя и поставить задачу разобраться'}},
    {title:'Окончание абонемента',steps:[
      {type:'trg',t:'Триггер срабатывания',src:'Модуль «Записи»',sub:'Остаток абонемента',body:'После списания занятия остаток <b>≤ 2</b>'},
      {type:'msg',t:'Предложение продлить',sub:'каскад Макс → TG',body:'@Имя, в абонементе осталось <b>@Остаток</b>. Продлить со скидкой?'},
      {type:'cond',t:'Если / То — ответ',sub:'ИИ ловит согласие'}],
      branch:{good:{t:'Согласен',body:'Выставить счёт на продление в ЮKassa'},bad:{t:'Нет / молчит',body:'Напомнить при следующем визите'}}},
    {title:'Реактивация клиента',steps:[
      {type:'trg',t:'Триггер срабатывания',src:'Модуль «Записи»',sub:'Давно не было (30 дней)',body:'Клиент <b>не был 30 дней</b>'},
      {type:'msg',t:'Спецпредложение',sub:'в канал клиента',body:'@Имя, скучаем! −20% на тренировку по промокоду COMEBACK'},
      {type:'delay',t:'Подождать',sub:'задержка',body:'<b>7 дней</b>'},
      {type:'cond',t:'Если / То — вернулся?',sub:'проверка новой записи'}],
      branch:{good:{t:'Записался',body:'Убрать из сегмента «потерянные»'},bad:{t:'Нет',body:'Ещё одно касание или в архив'}}},
    {title:'Брошенная запись',steps:[
      {type:'trg',t:'Триггер срабатывания',src:'Модуль «Записи»',sub:'Онлайн-запись не оплачена',body:'Запись начата, но <b>не оплачена 15 мин</b>'},
      {type:'msg',t:'Напоминание',sub:'в канал клиента',body:'@Имя, держим бронь ещё 15 мин. Завершить оплату: @Ссылка'},
      {type:'delay',t:'Подождать',sub:'задержка',body:'<b>15 минут</b>'},
      {type:'cond',t:'Если / То — оплата',sub:'проверка статуса'}],
      branch:{good:{t:'Оплачено',body:'Подтвердить запись, слот закреплён'},bad:{t:'Нет',body:'Освободить слот в журнале'}}},
    {title:'День рождения',steps:[
      {type:'trg',t:'Триггер срабатывания',src:'Модуль «Записи»',sub:'День рождения клиента',body:'<b>За 1 день</b> до дня рождения клиента'},
      {type:'msg',t:'Поздравление',sub:'каскад Макс → Telegram',body:'@Имя, с наступающим! 🎉 Дарим подарок к визиту: @Промокод'},
      {type:'cond',t:'Если / То — пришёл?',sub:'проверка записи в течение 14 дней'}],
      branch:{good:{t:'Записался',body:'Отметить использование подарка'},bad:{t:'Не пришёл',body:'Напомнить о подарке за 3 дня до конца срока'}}},
    {title:'Welcome новичку',steps:[
      {type:'trg',t:'Триггер срабатывания',src:'Модуль «Записи»',sub:'Новый клиент',body:'Клиент <b>добавлен в базу</b>'},
      {type:'msg',t:'Знакомство',sub:'каскад Макс → Telegram',body:'@Имя, рады знакомству! Коротко о клубе и как записаться.'},
      {type:'delay',t:'Подождать',sub:'задержка',body:'<b>2 дня</b>'},
      {type:'msg',t:'Польза и оффер',sub:'в канал клиента',body:'Подборка для старта и бонус на первую тренировку.'},
      {type:'cond',t:'Если / То — записался?',sub:'проверка первой записи'}],
      branch:{good:{t:'Записался',body:'Перевести в сегмент «активные»'},bad:{t:'Нет',body:'Ещё одно касание через 5 дней'}}}
  ];
  /* ---- справочники для редактора (зависят от интеграций) ---- */
  var CHAN=['Макс','Telegram','WhatsApp','ВКонтакте'];
  /* источники триггера сгруппированы: сначала выбираем источник, потом событие */
  var TRGGRP=[
    {src:'Модуль «Записи»',events:[
      ['Создана запись','Создана запись · наступает <b>T-24 ч</b>'],
      ['Клиент пришёл','Клиент отмечен как <b>«Пришёл»</b>'],
      ['Онлайн-запись не оплачена','Запись начата, но <b>не оплачена 15 мин</b>'],
      ['Остаток абонемента','После списания занятия остаток <b>≤ 2</b>'],
      ['День рождения клиента','<b>За 1 день</b> до дня рождения'],
      ['Давно не было (30 дней)','Клиент <b>не был 30 дней</b>'],
      ['Новый клиент','Клиент <b>добавлен в базу</b>']
    ]},
    {src:'CRM «Мои Документы»',events:[
      ['Дата прилёта туриста','<b>Дата прилёта</b> из CRM «Мои Документы»'],
      ['Завершение тура','Тур в CRM <b>завершён</b>'],
      ['Новая заявка','Создана <b>заявка</b> (preorder)'],
      ['Смена стадии заявки','Заявка перешла на <b>новую стадию</b>'],
      ['Нужна оплата / остаток','По заявке или туру есть <b>неоплаченный остаток</b>'],
      ['День рождения клиента','<b>За 1 день</b> до ДР клиента из CRM']
    ]},
    {src:'Оплаты',events:[
      ['Создан сплит','Создан <b>сплит</b> — сумма разделена на участников'],
      ['Оплата получена','Поступила <b>оплата</b> по счёту']
    ]},
    {src:'Каналы',events:[
      ['Входящее сообщение','Новое <b>сообщение</b> в канале']
    ]}
  ];
  function trgEventOpts(gi,sel){var g=TRGGRP[gi]||TRGGRP[0];return g.events.map(function(e){return '<option'+(e[0]===sel?' selected':'')+'>'+e[0]+'</option>';}).join('');}
  var ENDACT=[
    ['Отметка в журнале','Статус записи обновлён, сценарий завершён'],
    ['Сделка / задача в CRM','Создать или обновить сделку и закрыть сценарий'],
    ['Убрать из сегмента','Клиент исключён из рассылки'],
    ['Просто завершить','Действий больше нет — сценарий закрыт']
  ];
  var ADDT=[['msg','Сообщение','💬'],['delay','Задержка','⏱️'],['cond','Условие / ИИ','🤖']];
  function esc(x){return String(x==null?'':x).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;');}
  function mdb(t){return esc(t).replace(/\*([^*]+)\*/g,'<b>$1</b>').replace(/\n/g,'<br>');}
  function unmdb(h){return String(h||'').replace(/<br\s*\/?>/g,'\n').replace(/<\/?b>/g,'*').replace(/&lt;/g,'<').replace(/&gt;/g,'>').replace(/&amp;/g,'&');}
  function newStep(type){
    if(type==='msg')return {type:'msg',t:'Сообщение',sub:'каскад Макс → Telegram',body:'@Имя, текст сообщения…'};
    if(type==='delay')return {type:'delay',t:'Подождать',sub:'задержка',body:'<b>1 час</b>'};
    return {type:'cond',t:'Если / То',sub:'ИИ ловит ответ клиента'};
  }

  function nodeHTML(s,i){
    var ic=s.type==='cond'?'🤖':(ICO[s.type]||'•'), ex=s.type==='cond'?' style="max-width:520px"':'';
    return '<div class="node '+s.type+'" data-ni="'+i+'"'+ex+'><div class="node-top"><div class="node-ic">'+ic+'</div><div><div class="node-t">'+s.t+'</div><div class="node-sub">'+(s.sub||'')+'</div></div></div>'+(s.body?'<div class="node-body">'+s.body+'</div>':'')+'</div>';
  }
  function sepHTML(i){return '<div class="conn"></div><button class="addbtn" data-add="'+i+'">+</button><div class="conn"></div>';}
  function endHTML(e){var a=ENDACT[e.act||0];return '<div class="conn"></div><div class="node act" data-end="1" style="border-left:4px solid #e0524c"><div class="node-top"><div class="node-ic">🏁</div><div><div class="node-t">Завершить</div><div class="node-sub">'+a[0]+'</div></div></div><div class="node-body">'+(e.note||a[1])+'</div></div>';}
  function flowHTML(d){
    var h=d.steps.map(function(s,i){return nodeHTML(s,i)+(i<d.steps.length-1?sepHTML(i):'');}).join('');
    if(d.branch)h+='<div class="conn"></div><div class="branch">'
      +'<div class="bcol"><span class="bh good">'+d.branch.good.t+'</span><div class="node msg" data-branch="good"><div class="node-top"><div class="node-ic">💬</div><div class="node-t">Ответ</div></div><div class="node-body">'+d.branch.good.body+'</div></div></div>'
      +'<div class="bcol"><span class="bh bad">'+d.branch.bad.t+'</span><div class="node msg" data-branch="bad"><div class="node-top"><div class="node-ic">💬</div><div class="node-t">Ответ</div></div><div class="node-body">'+d.branch.bad.body+'</div></div></div>'
      +'</div>';
    h+=endHTML(d.end||(d.end={act:0,note:''}));
    return h;
  }

  /* ---- рабочая модель + рендер ---- */
  var CUR=null;
  function clone(o){return JSON.parse(JSON.stringify(o));}
  function renderFlow(){var f=document.querySelector('#scen-build .flow');if(f)f.innerHTML=flowHTML(CUR);}
  window.openScenario=function(i){
    var d=SCEN_DEFS[i];if(!d)return;
    CUR=clone(d);if(!CUR.end)CUR.end={act:0,note:''};
    var subEl=document.querySelector('#scen-build .page-head .sub');if(subEl)subEl.textContent=CUR.title+' · кликните узел для редактирования';
    var h1=document.querySelector('#scen-build .page-head .h1');if(h1)h1.textContent=CUR.title;
    renderFlow();
    if(typeof _openBuilder==='function')_openBuilder();
  };
  /* конструктор без выбора из библиотеки («Создать сценарий», sc-row) — грузим шаблон */
  var _openBuilder=window.openBuilder;
  window.openBuilder=function(){if(!CUR){window.openScenario(0);return;}_openBuilder&&_openBuilder();};

  /* ---- панель редактирования узла ---- */
  var ndw=document.createElement('div');ndw.className='dw';ndw.id='dw-node';ndw.innerHTML='<div class="dw-panel"></div>';document.body.appendChild(ndw);
  var INP='width:100%;padding:9px 11px;border:1px solid var(--line-strong,#d1d5db);border-radius:9px;font:inherit;font-size:13px;box-sizing:border-box';
  var curSave=null;
  function fld(l,inner){return '<div style="margin-bottom:14px"><div style="font-size:12px;font-weight:600;color:var(--ink-3);margin-bottom:5px">'+l+'</div>'+inner+'</div>';}
  function val(id){var e=document.getElementById(id);return e?e.value:'';}
  function ta(id,v){return '<textarea id="'+id+'" style="'+INP+';min-height:70px;resize:vertical">'+esc(v)+'</textarea>';}
  function panel(title,sub,body,delI){
    ndw.querySelector('.dw-panel').innerHTML='<div class="dw-h"><div><div style="font-weight:700">'+title+'</div><div style="font-size:12px;color:var(--ink-3)">'+(sub||'')+'</div></div><button class="dw-x" data-cx="1" style="margin-left:auto">×</button></div>'
      +'<div class="dw-b">'+body+'</div>'
      +'<div class="dw-f"><button class="bn bn-pri" data-save="1">Сохранить</button>'+(delI!=null?'<button class="bn bn-gh" data-del="'+delI+'" style="margin-left:auto;color:#e0524c">Удалить шаг</button>':'')+'</div>';
    ndw.classList.add('open');
  }
  function openNodeEditor(ref){
    if(ref.kind==='end'){
      var e=CUR.end;
      panel('Завершить','финальное действие сценария',
        fld('Действие','<select id="ne-act" style="'+INP+'">'+ENDACT.map(function(o,k){return '<option value="'+k+'"'+(k===(e.act||0)?' selected':'')+'>'+o[0]+'</option>';}).join('')+'</select>')
        +fld('Комментарий',ta('ne-note',unmdb(e.note||ENDACT[e.act||0][1]))));
      curSave=function(){e.act=+val('ne-act');e.note=mdb(val('ne-note'));};return;
    }
    if(ref.kind==='branch'){
      var br=CUR.branch[ref.b];
      panel('Ответ · ветка',ref.b==='good'?'положительная':'отрицательная',
        fld('Заголовок ветки','<input id="ne-bt" style="'+INP+'" value="'+esc(br.t)+'">')
        +fld('Текст ответа',ta('ne-bb',unmdb(br.body))));
      curSave=function(){br.t=val('ne-bt');br.body=mdb(val('ne-bb'));};return;
    }
    var s=CUR.steps[ref.i], delI=(s.type==='trg'?null:ref.i);
    if(s.type==='trg'){
      /* определяем текущую группу-источник и событие */
      var gi=0;TRGGRP.forEach(function(g,k){if(g.src===s.src)gi=k;});
      if(!s.src){TRGGRP.forEach(function(g,k){if(g.events.some(function(e){return e[0]===s.sub;}))gi=k;});}
      panel('Триггер срабатывания','сначала источник, потом событие',
        fld('Источник триггера','<select id="ne-srcgrp" style="'+INP+'">'+TRGGRP.map(function(g,k){return '<option value="'+k+'"'+(k===gi?' selected':'')+'>'+g.src+'</option>';}).join('')+'</select>')
        +fld('Событие','<select id="ne-event" style="'+INP+'">'+trgEventOpts(gi,s.sub)+'</select>')
        +fld('Описание',ta('ne-body',unmdb(s.body)))
        +'<div class="card-s">Доступные источники зависят от подключённых интеграций. События подтягиваются из выбранного источника.</div>');
      curSave=function(){var k=+val('ne-srcgrp');var g=TRGGRP[k]||TRGGRP[0];s.src=g.src;var ev=val('ne-event');s.sub=ev;var f=g.events.filter(function(e){return e[0]===ev;})[0];s.body=mdb(val('ne-body'))||(f?f[1]:'');};
    } else if(s.type==='delay'){
      panel('Подождать','задержка перед следующим шагом',
        fld('Сколько ждать','<input id="ne-amt" style="'+INP+'" value="'+esc(unmdb(s.body).replace(/[*]/g,''))+'" placeholder="например: 24 часа до начала события">')
        +'<div class="card-s">Можно указывать относительно события (до начала) или предыдущего шага (после).</div>',delI);
      curSave=function(){var a=val('ne-amt').trim();s.body=a?'<b>'+esc(a.split(' ').slice(0,2).join(' '))+'</b> '+esc(a.split(' ').slice(2).join(' ')):s.body;};
    } else if(s.type==='msg'){
      panel('Сообщение','текст и каналы доставки',
        fld('Каналы (каскад по приоритету)','<div style="display:flex;flex-wrap:wrap;gap:8px">'+CHAN.map(function(c){var on=(s.sub||'').indexOf(c)>=0;return '<label style="display:flex;align-items:center;gap:6px;font-size:13px;border:1px solid var(--line);border-radius:8px;padding:6px 10px;cursor:pointer"><input type="checkbox" class="ne-ch" value="'+c+'"'+(on?' checked':'')+'>'+c+'</label>';}).join('')+'</div>')
        +fld('Текст',ta('ne-body',unmdb(s.body)))
        +'<div class="card-s">Переменные: @Имя, @Услуга, @Время, @Ссылка, @Сумма. <b>*жирный*</b> через звёздочки.</div>',delI);
      curSave=function(){var ch=[].slice.call(document.querySelectorAll('.ne-ch')).filter(function(x){return x.checked;}).map(function(x){return x.value;});s.sub=ch.length?'каскад '+ch.join(' → '):'канал не выбран';s.body=mdb(val('ne-body'));};
    } else { /* cond */
      panel('Условие / ИИ-ветвление','ИИ анализирует ответ клиента',
        fld('Название','<input id="ne-t" style="'+INP+'" value="'+esc(s.t)+'">')
        +fld('Что проверяет ИИ',ta('ne-sub',s.sub||'')),delI);
      curSave=function(){s.t=val('ne-t');s.sub=val('ne-sub');};
    }
  }
  function openAddPicker(after){
    ndw.querySelector('.dw-panel').innerHTML='<div class="dw-h"><div><div style="font-weight:700">Добавить шаг</div><div style="font-size:12px;color:var(--ink-3)">после шага '+(after+1)+'</div></div><button class="dw-x" data-cx="1" style="margin-left:auto">×</button></div>'
      +'<div class="dw-b">'+ADDT.map(function(a){return '<div class="bk-opt" data-new="'+a[0]+'" data-after="'+after+'"><span class="ic">'+a[2]+'</span><div><div class="t">'+a[1]+'</div></div></div>';}).join('')+'</div>';
    ndw.classList.add('open');
  }
  ndw.addEventListener('click',function(e){
    var nw=e.target.closest('[data-new]');if(nw){var af=+nw.getAttribute('data-after');CUR.steps.splice(af+1,0,newStep(nw.getAttribute('data-new')));renderFlow();openNodeEditor({kind:'step',i:af+1});return;}
    var sv=e.target.closest('[data-save]');if(sv){if(curSave)curSave();renderFlow();ndw.classList.remove('open');return;}
    var dl=e.target.closest('[data-del]');if(dl){CUR.steps.splice(+dl.getAttribute('data-del'),1);renderFlow();ndw.classList.remove('open');return;}
    if(e.target===ndw||e.target.closest('[data-cx]'))ndw.classList.remove('open');
  });
  /* двухуровневый триггер: смена источника перезаполняет события и описание */
  ndw.addEventListener('change',function(e){
    if(e.target.id==='ne-srcgrp'){var gi=+e.target.value;var g=TRGGRP[gi]||TRGGRP[0];
      var ev=document.getElementById('ne-event');if(ev)ev.innerHTML=trgEventOpts(gi,null);
      var bd=document.getElementById('ne-body');if(bd&&g.events[0])bd.value=unmdb(g.events[0][1]);return;}
    if(e.target.id==='ne-event'){var gi2=+val('ne-srcgrp');var g2=TRGGRP[gi2]||TRGGRP[0];var f=g2.events.filter(function(x){return x[0]===e.target.value;})[0];
      var bd2=document.getElementById('ne-body');if(bd2&&f)bd2.value=unmdb(f[1]);return;}
  });
  var sbEl=document.getElementById('scen-build');
  if(sbEl)sbEl.addEventListener('click',function(e){
    if(!CUR)return;
    var a=e.target.closest('[data-add]');if(a){openAddPicker(+a.getAttribute('data-add'));return;}
    var en=e.target.closest('[data-end]');if(en){openNodeEditor({kind:'end'});return;}
    var br=e.target.closest('[data-branch]');if(br){openNodeEditor({kind:'branch',b:br.getAttribute('data-branch')});return;}
    var nd=e.target.closest('[data-ni]');if(nd){openNodeEditor({kind:'step',i:+nd.getAttribute('data-ni')});return;}
  });

  function fmt(n){return (+n).toLocaleString('ru-RU');}
  function pct(a,b){return b?Math.round(a/b*100)+'%':'—';}
  function miniStat(l,v){return '<div style="flex:1"><div style="font-size:11px;color:var(--ink-4)">'+l+'</div><div style="font-size:15px;font-weight:800;margin-top:1px">'+v+'</div></div>';}
  window.scenTab=function(id,el){
    var _lib=document.getElementById('scen-tab-lib');if(_lib)_lib.hidden=(id!=='lib');
    var _hist=document.getElementById('scen-tab-hist');if(_hist)_hist.hidden=(id!=='hist');
    if(el){var p=el.parentNode.querySelectorAll('.subtab');for(var i=0;i<p.length;i++)p[i].classList.remove('on');el.classList.add('on');}
  };

  var libEl=document.getElementById('scen-tab-lib');
  if(libEl){
    elAppend(libEl,'<div class="card" style="margin-top:16px"><div class="card-t">Библиотека сценариев</div><div class="card-s">нажмите на сценарий — откроется в конструкторе; тумблер включает/выключает</div>'
      +'<div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(300px,1fr));gap:12px;margin-top:12px" id="scen-lib">'
      +SCEN.map(function(s,i){return '<div class="card sc-card" data-key="'+i+'" style="border-radius:12px;cursor:pointer"><div style="display:flex;align-items:flex-start;gap:10px"><div style="flex:1"><div style="font-weight:700">'+s[1]+'</div><div style="font-size:12px;color:var(--ink-3);margin-top:4px">'+s[2]+' → '+s[3]+'</div></div><span class="sw2 sc-sw '+(s[4]?'on':'')+'"></span></div>'
        +'<div style="display:flex;gap:8px;margin-top:12px;padding-top:10px;border-top:1px solid var(--line)">'+miniStat('Отправлено',fmt(s[5]))+miniStat('Ответы',fmt(s[6]))+miniStat('Конверсия','<span style="color:var(--brand-600,#1d5bd4)">'+s[7]+'%</span>')+'</div></div>';}).join('')
      +'</div></div>');
    document.getElementById('scen-lib').addEventListener('click',function(e){
      if(e.target.classList.contains('sc-sw')){e.target.classList.toggle('on');return;}
      var c=e.target.closest('.sc-card');if(c)window.openScenario(+c.getAttribute('data-key'));
    });
  }

  /* ---- История отправок ---- */
  var histEl=document.getElementById('scen-tab-hist');
  if(histEl){
    /* дата, сценарий, канал, отправлено, доставлено, прочитано, ответы */
    var HIST_AUTO=[
      ['07.10 · 14:20','Напоминание о тренировке','Макс → Telegram',248,241,205,196],
      ['07.10 · 09:00','Запрос отзыва','Макс → TG → WA',172,166,131,98],
      ['06.10 · 18:30','Доплата по сплиту','в канал участника',64,63,60,58],
      ['06.10 · 12:10','Окончание абонемента','Макс → Telegram',36,34,22,14],
      ['05.10 · 20:00','Брошенная запись','в канал клиента',19,18,15,12],
      ['05.10 · 10:00','Реактивация клиента','в канал клиента',108,101,44,20]
    ];
    /* дата, рассылка, аудитория, канал, отправлено, доставлено, прочитано, ответы */
    var HIST_MAN=[
      ['06.10 · 19:00','Кемп в Сочи — набор','Сегмент «активные»','Макс → Telegram',420,406,298,63],
      ['03.10 · 15:30','−20% на аренду кортов','Вся база','Макс → WhatsApp',1180,1121,642,88],
      ['29.09 · 11:00','Открытие нового зала','Сегмент «район»','Telegram',540,520,301,41]
    ];
    function sum(rows,fromIdx){var t=[0,0,0,0];rows.forEach(function(r){for(var k=0;k<4;k++)t[k]+=r[fromIdx+k];});return t;}
    function statStrip(t){return '<div style="display:grid;grid-template-columns:repeat(4,1fr);gap:10px;margin:14px 0">'
      +'<div class="statc"><div class="l">Отправлено</div><div class="n">'+fmt(t[0])+'</div></div>'
      +'<div class="statc"><div class="l">Доставлено</div><div class="n">'+fmt(t[1])+' <span style="font-size:12px;color:var(--ink-3)">'+pct(t[1],t[0])+'</span></div></div>'
      +'<div class="statc"><div class="l">Прочитано</div><div class="n">'+fmt(t[2])+' <span style="font-size:12px;color:var(--ink-3)">'+pct(t[2],t[0])+'</span></div></div>'
      +'<div class="statc"><div class="l">Ответы · конверсия</div><div class="n">'+fmt(t[3])+' <span style="font-size:12px;color:var(--brand-600,#1d5bd4)">'+pct(t[3],t[0])+'</span></div></div></div>';}
    function renderHist(tab){
      var body;
      if(tab==='man'){
        var t=sum(HIST_MAN,4);
        body=statStrip(t)+'<table class="dgtable"><thead><tr><th>Дата</th><th>Рассылка</th><th>Аудитория</th><th>Канал</th><th>Отпр.</th><th>Доставл.</th><th>Прочит.</th><th>Ответы</th><th>Конв.</th></tr></thead><tbody>'
          +HIST_MAN.map(function(r){return '<tr><td style="color:var(--ink-3);white-space:nowrap">'+r[0]+'</td><td><b>'+r[1]+'</b></td><td>'+r[2]+'</td><td>'+r[3]+'</td><td>'+fmt(r[4])+'</td><td>'+fmt(r[5])+'</td><td>'+fmt(r[6])+'</td><td>'+fmt(r[7])+'</td><td><span class="dg-st st-ok">'+pct(r[7],r[4])+'</span></td></tr>';}).join('')
          +'</tbody></table>';
      } else {
        var ta=sum(HIST_AUTO,3);
        body=statStrip(ta)+'<table class="dgtable"><thead><tr><th>Дата</th><th>Сценарий</th><th>Канал</th><th>Отпр.</th><th>Доставл.</th><th>Прочит.</th><th>Ответы</th><th>Конв.</th></tr></thead><tbody>'
          +HIST_AUTO.map(function(r){return '<tr><td style="color:var(--ink-3);white-space:nowrap">'+r[0]+'</td><td><b>'+r[1]+'</b></td><td>'+r[2]+'</td><td>'+fmt(r[3])+'</td><td>'+fmt(r[4])+'</td><td>'+fmt(r[5])+'</td><td>'+fmt(r[6])+'</td><td><span class="dg-st st-ok">'+pct(r[6],r[3])+'</span></td></tr>';}).join('')
          +'</tbody></table>';
      }
      document.getElementById('hist-body').innerHTML=body;
    }
    window.histTab=function(tab,el){renderHist(tab);if(el){var p=el.parentNode.querySelectorAll('.subtab');for(var i=0;i<p.length;i++)p[i].classList.remove('on');el.classList.add('on');}};
    elAppend(histEl,'<div class="card" style="margin-top:16px"><div class="card-t">История отправок</div><div class="card-s">сколько отправлено, доставлено, прочитано и получило ответ — по каждому запуску</div>'
      +'<div class="subtabs" style="margin-top:12px"><button class="subtab on" onclick="histTab(\'auto\',this)">Автоматические</button><button class="subtab" onclick="histTab(\'man\',this)">Ручные</button></div>'
      +'<div id="hist-body"></div></div>');
    renderHist('auto');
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
