/* ===== v15: модули → разделы с вкладками, активация добавляет пункт меню ===== */
(function(){
  var modsPane=document.getElementById('p-mods');
  if(!modsPane)return;
  var tiles=modsPane.querySelector('.tiles');
  var side=document.querySelector('.side'), sp=document.querySelector('.side-sp'), main=document.querySelector('.main');

  function tgl(label,on,sub){return '<div class="vrow"><div><div style="font-weight:600">'+label+'</div>'+(sub?'<div style="font-size:12px;color:var(--ink-3)">'+sub+'</div>':'')+'</div><span class="sw2 mtsw '+(on?'on':'')+'"></span></div>';}
  function fld(label,ph,val){return '<label class="fl2" style="margin-top:12px;display:block">'+label+'</label><input value="'+(val||'')+'" placeholder="'+ph+'" style="width:100%;padding:10px;border:1px solid var(--line);border-radius:9px;font:inherit;font-size:13px">';}
  function card(title,sub,inner){return '<div class="card"><div class="card-t">'+title+'</div>'+(sub?'<div class="card-s">'+sub+'</div>':'')+inner+'</div>';}

  var MODS=[
    {id:'rec',name:'AI Запись',desc:'Виджет записи на сайт, расписание, ресурсы, онлайн-оплата',on:true,navP:'rec'},
    {id:'scen',name:'AI Рассылки',desc:'Запрос отзыва, день рождения, ручные рассылки',on:true,navP:'scen'},
    {id:'pay',name:'AI Оплата',desc:'Онлайн-оплаты, СБП, возвраты и сверка платежей',on:true,navP:'pay'},
    {id:'cli',name:'AI Клиенты',desc:'Единая база, сегменты, абонементы и лояльность',on:true,navP:'cli'},
    {id:'dialog',name:'AI Диалоги',desc:'Переписка Макс / Telegram / WhatsApp / ВК внутри ЛК — как в Битрикс24',on:false,tabs:[
      ['Каналы',card('Каналы связи','один номер на канал — все переписки в одном окне',tgl('Макс',1,'основной номер')+tgl('Telegram',1)+tgl('WhatsApp',0,'требует подключения')+tgl('ВКонтакте',0))],
      ['Открытые линии',card('Распределение обращений','',tgl('Равномерно между операторами',1)+tgl('По навыкам (выбирает ИИ)',0)+tgl('Нераспределённые — в общую очередь',1))],
      ['Автоответы ИИ',card('ИИ-ассистент','отвечает на типовые вопросы по базе знаний',tgl('Отвечать автоматически',1)+fld('База знаний','ссылка или текст'))],
      ['Быстрые ответы',card('Шаблоны','вставка в один клик',tgl('«Здравствуйте! Чем помочь?»',1)+tgl('«Актуальное расписание…»',1)+tgl('«Реквизиты для оплаты…»',1))]
    ]},
    {id:'calls',name:'AI Звонки',desc:'Телефония и речевая аналитика ИИ внутри ЛК — как в Битрикс24',on:false,tabs:[
      ['Телефония',card('Подключение','',tgl('SIP-телефония',1)+fld('Номер','+7 ...','+7 495 000-00-00'))],
      ['Запись разговоров',card('Запись','',tgl('Записывать все звонки',1,'хранение 90 дней')+tgl('Транскрибация в текст',1))],
      ['Речевая аналитика ИИ',card('Анализ ИИ','оценка каждого звонка',tgl('Оценка по скрипту',1)+tgl('Тональность и причина обращения',1)+tgl('Подсветка стоп-слов',1))],
      ['Скрипты',card('Скрипт разговора','чеклист для менеджера',tgl('Приветствие по стандарту',1)+tgl('Предложение записи',1)+tgl('Работа с возражениями',0))],
      ['Отчёты',card('Отчёты','',tgl('Пропущенные → задача',1)+tgl('Конверсия звонок→запись',1))]
    ]},
    {id:'reviews',name:'AI Отзывы',desc:'Сбор отзывов и перехват негатива внутри ЛК — как в Битрикс24',on:false,tabs:[
      ['Площадки',card('Площадки отзывов','',tgl('Яндекс Карты',1)+tgl('2ГИС',1)+tgl('Google',0)+tgl('Flamp',0))],
      ['Запрос отзыва',card('Запрос','после визита клиента',tgl('Отправлять автоматически',1)+fld('Задержка','2 часа','2 часа')+fld('Текст сообщения','@Имя, оцените визит…'))],
      ['Перехват негатива',card('Негатив','',tgl('Оценка ≤ 4 — увести в чат',1,'не публикуем, уведомляем администратора')+tgl('5★ — предложить ссылку на площадку',1))],
      ['Аналитика',card('Аналитика','',tgl('Средний рейтинг и динамика',1)+tgl('Доля 5★, доля перехватов',1))]
    ]}
  ];

  function navByP(p){return document.querySelector('.snav[data-p="'+p+'"]');}
  function mkPane(m){
    var s=document.createElement('section');s.className='pane';s.id='p-'+m.id;
    s.innerHTML='<div class="page-head"><div><div class="h1">'+m.name+'</div><div class="sub">'+m.desc+'</div></div><span class="dg-st st-ok">Модуль активен</span></div>'
      +'<div class="dwtabs" style="margin:0 0 16px">'+m.tabs.map(function(t,i){return '<button class="dwtab '+(i===0?'on':'')+'" data-mt="'+i+'">'+t[0]+'</button>';}).join('')+'</div>'
      +'<div id="mb-'+m.id+'">'+m.tabs[0][1]+'</div>';
    main.appendChild(s);
    s.addEventListener('click',function(e){
      var tb=e.target.closest('[data-mt]');if(tb){var i=+tb.getAttribute('data-mt');s.querySelectorAll('[data-mt]').forEach(function(x){x.classList.remove('on');});tb.classList.add('on');document.getElementById('mb-'+m.id).innerHTML=m.tabs[i][1];return;}
      if(e.target.classList.contains('mtsw'))e.target.classList.toggle('on');
    });
    return s;
  }
  function mkNav(m){
    var b=document.createElement('button');b.className='snav';b.setAttribute('data-p',m.id);
    b.onclick=function(){go(m.id,b);};
    b.innerHTML='<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="14" rx="2"/><path d="M8 20h8"/></svg>'+m.name;
    var ref=navByP('scen');ref=ref?ref.nextSibling:sp;side.insertBefore(b,ref);return b;
  }

  function setModule(m,on){
    m.on=on;
    if(m.navP){var nv=navByP(m.navP);if(nv)nv.style.display=on?'':'none';}
    else{
      if(on){if(!m._pane)m._pane=mkPane(m);if(!m._nav)m._nav=mkNav(m);m._nav.style.display='';}
      else{if(m._nav)m._nav.style.display='none';if(m._pane&&m._pane.classList.contains('on')){go('mods',navByP('mods'));}}
    }
  }

  /* value banner */
  var ph=modsPane.querySelector('.page-head');
  var note=document.createElement('div');note.className='card';note.style.margin='0 0 16px';
  note.innerHTML='<div class="card-t">Собирайте данные — ИИ улучшает процессы</div><div class="card-s" style="line-height:1.5">Включайте только нужные модули: кому-то достаточно звонков с интеграцией в Битрикс24, кому-то — всё + запись. Главная ценность не в интеграциях, диалогах или отзывах по отдельности, а в <b>накопленных данных</b>: чем дольше вы с DailyGrow, тем точнее прогнозы и результат ИИ — он учится на вашей истории и постоянно улучшает процессы.</div>';
  if(ph)ph.parentNode.insertBefore(note,ph.nextSibling);

  /* render module cards */
  tiles.innerHTML=MODS.map(function(m){return '<div class="card mod-card" data-mod="'+m.id+'" style="margin:0"><div style="display:flex;gap:10px;align-items:flex-start"><div style="flex:1"><div style="font-weight:700">'+m.name+'</div><div style="font-size:12px;color:var(--ink-3);margin-top:3px">'+m.desc+'</div></div><span class="switch mod-sw '+(m.on?'on':'')+'"></span></div></div>';}).join('');
  tiles.addEventListener('click',function(e){
    var card=e.target.closest('.mod-card');if(!card)return;
    var m=MODS.filter(function(x){return x.id===card.getAttribute('data-mod');})[0];if(!m)return;
    var sw=card.querySelector('.mod-sw');var now=!sw.classList.contains('on');
    sw.classList.toggle('on',now);setModule(m,now);
  });

  /* init states (hide off modules' existing nav; new modules stay uncreated until on) */
  MODS.forEach(function(m){if(m.navP){var nv=navByP(m.navP);if(nv)nv.style.display=m.on?'':'none';}else if(m.on){setModule(m,true);}});
})();
