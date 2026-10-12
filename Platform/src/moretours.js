<script>
/* ===== Слайс «Море Туров» — рассылки турагентства в кабинете DailyGrow =====
   Изолированный прототип для отладки до написания ТЗ. В общий manifest НЕ добавлен.
   Движок рассылок — dailyteam.ru (.251). Каналы — боты Макс/ТГ + аккаунты через Green-API.
   Источник данных — CRM «Мои документы» (more-tmn.moidokumenti.ru).
   Все данные ОБЕЗЛИЧЕНЫ. Реальных ключей/токенов в прототипе нет. */
(function(){
  /* ---- стиль, scoped под #p-mt ---- */
  var css='#p-mt{'
   +'--accent:#2f80ed;--accent-2:#1f6fe0;--accent-soft:#eaf2fe;'
   +'--surface:#fff;--surface-2:#f6f8fb;--surface-3:#eef1f6;'
   +'--ink:#141b2e;--muted:#48546b;--faint:#8390a4;--border:#e4e8ef;--border-strong:#d6dbe4;'
   +'--good:#1f9d63;--good-soft:#e7f6ee;--warn:#c47d12;--warn-soft:#fdf3e2;--crit:#e0524c;--crit-soft:#fdecec;'
   +'--shadow:0 1px 2px rgba(20,27,46,.06),0 8px 30px rgba(20,27,46,.08);'
   +'color:var(--ink);font-size:14px;max-width:1120px;margin:0 auto;padding:26px 22px 60px;'
   +'.mono{font-variant-numeric:tabular-nums}'
   +'h1,h2,h3,h4{margin:0}'
   +'.mt-head{display:flex;align-items:center;gap:13px;margin-bottom:6px}'
   +'.mt-logo{width:40px;height:40px;border-radius:12px;background:linear-gradient(135deg,#2f80ed,#1a6cc0);display:grid;place-items:center;color:#fff;font-weight:800;font-size:18px;flex:none}'
   +'.mt-head h1{font-size:21px;font-weight:800}'
   +'.mt-head .sub{font-size:12.5px;color:var(--faint)}'
   +'.mt-sub{display:flex;gap:4px;border-bottom:1px solid var(--border);margin:18px 0 20px}'
   +'.mt-sub button{font-weight:700;font-size:14px;border:0;background:transparent;color:var(--faint);padding:9px 16px;border-radius:9px 9px 0 0;cursor:pointer;border-bottom:2px solid transparent;font-family:inherit}'
   +'.mt-sub button[aria-selected="true"]{color:var(--accent);border-bottom-color:var(--accent)}'
   +'.mt-page[hidden]{display:none}'
   +'.kpis{display:grid;grid-template-columns:repeat(4,1fr);gap:14px;margin-bottom:20px}'
   +'.kpi{background:var(--surface);border:1px solid var(--border);border-radius:14px;padding:15px 16px 12px;box-shadow:var(--shadow)}'
   +'.kpi .klab{font-size:12px;font-weight:600;color:var(--muted)}'
   +'.kpi .kval{font-weight:800;font-size:27px;letter-spacing:-.02em;line-height:1.1;margin-top:5px}'
   +'.kpi .kfoot{font-size:12px;font-weight:600;margin-top:7px}.kpi .up{color:var(--good)}.kpi .dn{color:var(--crit)}'
   +'.cards{display:grid;grid-template-columns:repeat(3,1fr);gap:16px}'
   +'.scn{background:var(--surface);border:1px solid var(--border);border-radius:16px;box-shadow:var(--shadow);overflow:hidden;cursor:pointer;transition:border-color .15s,box-shadow .15s}'
   +'.scn:hover{border-color:color-mix(in srgb,var(--accent) 45%,transparent);box-shadow:0 2px 6px rgba(20,27,46,.08),0 14px 36px rgba(20,27,46,.1)}'
   +'.scn-top{display:flex;align-items:center;gap:11px;padding:16px 16px 12px}'
   +'.scn-ico{width:38px;height:38px;border-radius:11px;display:grid;place-items:center;flex:none;font-size:19px}'
   +'.scn-ico.rev{background:var(--warn-soft)}.scn-ico.book{background:var(--accent-soft)}.scn-ico.bday{background:var(--good-soft)}'
   +'.scn h3{font-size:15px;font-weight:700}.scn .st{font-size:11.5px;font-weight:600;color:var(--good);display:flex;align-items:center;gap:5px}'
   +'.scn .st::before{content:"";width:6px;height:6px;border-radius:50%;background:var(--good)}'
   +'.scn .st.off{color:var(--faint)}.scn .st.off::before{background:var(--faint)}'
   +'.scn-desc{padding:0 16px 12px;font-size:12.5px;color:var(--muted);line-height:1.5}'
   +'.scn-trg{padding:10px 16px;background:var(--surface-2);border-top:1px solid var(--border);font-size:12px;color:var(--muted);display:flex;align-items:center;gap:7px}'
   +'.scn-trg b{color:var(--ink);font-weight:600}'
   +'.scn-foot{display:flex;gap:18px;padding:12px 16px;border-top:1px solid var(--border)}'
   +'.scn-foot div{font-size:11.5px;color:var(--faint)}.scn-foot b{display:block;font-size:16px;font-weight:700;color:var(--ink);margin-top:2px}'
   +'.chip{display:inline-flex;align-items:center;gap:5px;font-size:11px;font-weight:600;padding:3px 9px;border-radius:999px;background:var(--surface-3);color:var(--muted)}'
   /* конструктор */
   +'.bld{background:var(--surface);border:1px solid var(--border);border-radius:16px;box-shadow:var(--shadow);overflow:hidden}'
   +'.bld-h{display:flex;align-items:center;gap:12px;padding:15px 18px;border-bottom:1px solid var(--border)}'
   +'.bld-h h2{font-size:16px;font-weight:700}.bld-h .back{border:1px solid var(--border);background:var(--surface);border-radius:9px;padding:6px 11px;font-size:13px;font-weight:600;color:var(--muted);cursor:pointer;font-family:inherit}'
   +'.bld-h .back:hover{color:var(--accent);border-color:var(--accent)}'
   +'.flow{padding:20px 22px;display:flex;flex-direction:column;align-items:center;gap:0}'
   +'.node{width:100%;max-width:560px;background:var(--surface);border:1px solid var(--border);border-radius:13px;box-shadow:var(--shadow);overflow:hidden}'
   +'.node-h{display:flex;align-items:center;gap:9px;padding:11px 14px;font-size:11px;font-weight:700;letter-spacing:.05em;text-transform:uppercase;color:var(--faint);border-bottom:1px solid var(--border)}'
   +'.node-h .ni{width:22px;height:22px;border-radius:7px;display:grid;place-items:center;flex:none;color:#fff;font-size:12px}'
   +'.node-h .ni.trg{background:var(--warn)}.node-h .ni.ch{background:var(--accent)}.node-h .ni.ai{background:var(--violet,#6b40e6)}.node-h .ni.br{background:var(--crit)}.node-h .ni.end{background:var(--good)}'
   +'.node-b{padding:13px 15px;font-size:13px;line-height:1.5}'
   +'.node-b .lbl{font-size:11px;font-weight:600;color:var(--faint);text-transform:uppercase;letter-spacing:.04em;margin-bottom:4px}'
   +'.node-b .val{font-weight:600}.node-b .mut{color:var(--muted)}'
   +'.casc{display:flex;flex-direction:column;gap:7px;margin-top:4px}'
   +'.casc .step{display:flex;align-items:center;gap:9px;padding:8px 10px;background:var(--surface-2);border:1px solid var(--border);border-radius:9px}'
   +'.casc .num{width:19px;height:19px;border-radius:50%;background:var(--accent);color:#fff;font-size:11px;font-weight:700;display:grid;place-items:center;flex:none}'
   +'.casc .chn{font-weight:600;font-size:12.5px}.casc .via{font-size:11px;color:var(--faint);margin-left:auto}'
   +'.msg{background:var(--surface-2);border:1px dashed var(--border-strong);border-radius:10px;padding:11px 13px;font-size:12.5px;color:var(--ink);line-height:1.55;margin-top:4px;white-space:pre-wrap}'
   +'.msg .var{background:var(--accent-soft);color:var(--accent-2);font-weight:600;padding:0 4px;border-radius:4px}'
   +'.conn{width:2px;height:22px;background:var(--border-strong)}'
   +'.branch{display:flex;gap:16px;width:100%;max-width:560px;justify-content:space-between}'
   +'.branch .arm{flex:1;display:flex;flex-direction:column;align-items:center}'
   +'.armlab{font-size:11px;font-weight:700;padding:3px 10px;border-radius:999px;margin-bottom:0}'
   +'.armlab.ok{background:var(--good-soft);color:var(--good)}.armlab.no{background:var(--crit-soft);color:var(--crit)}'
   /* таблицы */
   +'.panel{background:var(--surface);border:1px solid var(--border);border-radius:16px;box-shadow:var(--shadow);overflow:hidden}'
   +'.panel-h{display:flex;align-items:center;justify-content:space-between;padding:15px 18px;border-bottom:1px solid var(--border)}'
   +'.panel-h h2{font-size:15px;font-weight:700}.panel-h .ps{font-size:12px;color:var(--faint)}'
   +'.thd,.trw{display:grid;grid-template-columns:1.4fr 1.3fr 1fr 1fr .9fr;gap:12px;align-items:center;padding:11px 18px}'
   +'.thd{border-bottom:1px solid var(--border)}.thd span{font-size:10.5px;font-weight:700;letter-spacing:.05em;text-transform:uppercase;color:var(--faint)}'
   +'.trw{border-bottom:1px solid var(--border);font-size:13px}.trw:last-child{border-bottom:0}'
   +'.trw .who{font-weight:600}.trw .via{color:var(--muted);display:flex;align-items:center;gap:6px}'
   +'.dot{width:7px;height:7px;border-radius:50%;flex:none;display:inline-block}'
   +'.dot.max{background:#8A5AC2}.dot.tg{background:#2f80ed}.dot.wa{background:#1f9d63}'
   +'.badge{font-size:11.5px;font-weight:600;padding:3px 9px;border-radius:7px;display:inline-flex;align-items:center;gap:5px;white-space:nowrap}'
   +'.badge.deliv{background:var(--accent-soft);color:var(--accent-2)}.badge.read{background:var(--good-soft);color:var(--good)}.badge.reply{background:var(--warn-soft);color:var(--warn)}.badge.err{background:var(--crit-soft);color:var(--crit)}'
   /* входящие */
   +'.inbox{display:flex;flex-direction:column;gap:12px}'
   +'.inrow{background:var(--surface);border:1px solid var(--border);border-radius:14px;box-shadow:var(--shadow);padding:14px 16px}'
   +'.in-top{display:flex;align-items:center;gap:10px;flex-wrap:wrap}'
   +'.in-top .nm{font-weight:700;font-size:14px}.in-top .mta{font-size:11.5px;color:var(--faint)}'
   +'.tag{font-size:11px;font-weight:600;padding:3px 9px;border-radius:999px}'
   +'.tag.rev5{background:var(--good-soft);color:var(--good)}.tag.neg{background:var(--crit-soft);color:var(--crit)}.tag.book{background:var(--accent-soft);color:var(--accent-2)}.tag.q{background:var(--warn-soft);color:var(--warn)}'
   +'.in-msg{font-size:13px;color:var(--ink);line-height:1.5;margin:9px 0 11px;background:var(--surface-2);border-radius:10px;padding:10px 12px}'
   +'.in-act{display:flex;gap:9px}'
   +'.btn{font-size:13px;font-weight:600;border-radius:9px;padding:8px 14px;cursor:pointer;border:1px solid transparent;font-family:inherit}'
   +'.btn.pri{background:var(--accent);color:#fff}.btn.pri:hover{background:var(--accent-2)}'
   +'.btn.gh{background:var(--surface);border-color:var(--border);color:var(--muted)}.btn.gh:hover{color:var(--ink);border-color:var(--border-strong)}'
   /* интеграции */
   +'.intg{display:grid;grid-template-columns:repeat(auto-fill,minmax(320px,1fr));gap:16px}'
   +'.icard{background:var(--surface);border:1px solid var(--border);border-radius:14px;box-shadow:var(--shadow);padding:16px}'
   +'.ic-top{display:flex;align-items:center;gap:11px;margin-bottom:10px}'
   +'.ic-ico{width:38px;height:38px;border-radius:11px;display:grid;place-items:center;flex:none;font-weight:800;color:#fff;font-size:13px}'
   +'.ic-top h3{font-size:14.5px;font-weight:700}.ic-top .src{font-size:11.5px;color:var(--faint)}'
   +'.ic-st{margin-left:auto;font-size:11.5px;font-weight:600;padding:3px 9px;border-radius:999px}'
   +'.ic-st.on{background:var(--good-soft);color:var(--good)}.ic-st.warn{background:var(--warn-soft);color:var(--warn)}'
   +'.ic-rows{display:flex;flex-direction:column;gap:7px;margin-top:4px}'
   +'.ic-rows .r{display:flex;justify-content:space-between;font-size:12.5px;padding:6px 0;border-bottom:1px solid var(--border)}'
   +'.ic-rows .r:last-child{border-bottom:0}.ic-rows .r .k{color:var(--muted)}.ic-rows .r .v{font-weight:600}'
   +'.mask{font-family:ui-monospace,monospace;color:var(--faint);background:var(--surface-2);padding:1px 7px;border-radius:6px;font-size:12px}'
   +'.note{font-size:12px;color:var(--faint);margin-top:14px;line-height:1.5;padding:12px 14px;background:var(--surface-2);border-radius:10px;border:1px dashed var(--border-strong)}'
   +'@media(max-width:860px){.kpis{grid-template-columns:repeat(2,1fr)}.cards{grid-template-columns:1fr}.thd,.trw{grid-template-columns:1.2fr 1fr .9fr;gap:8px}.thd .hidem,.trw .hidem{display:none}}'
   +'}';
  var st=document.createElement('style');st.textContent=css;document.head.appendChild(st);

  /* ---- демо-данные (обезличено) ---- */
  var SCN=[
    {id:"review",ico:"rev",emoji:"⭐",title:"Запрос отзыва после тура",on:true,
     desc:"Через 3 дня после возвращения просим туриста оценить поездку и оставить отзыв. Негатив уходит менеджеру.",
     trigger:"CRM «Мои документы»: тур завершён + 3 дня",
     sent:214,reply:148,result:"97 отзывов",
     flow:[
       {k:"trg",t:"Триггер",src:"CRM «Мои документы»",detail:"Событие <b>«тур завершён»</b> (дата возвращения), задержка <b>+3 дня</b>"},
       {k:"ch",t:"Каналы (каскад)",casc:[["Макс","бот"],["Телеграм","бот"],["WhatsApp","аккаунт · Green-API"]]},
       {k:"ai",t:"ИИ-сообщение",msg:"Здравствуйте, {Имя}! Как прошёл отдых в {Направление}? Будем благодарны за короткий отзыв 🙏 Оцените поездку от 1 до 5."},
       {k:"br",t:"Ветвление по ответу",branch:true},
       {k:"end",t:"Завершить",detail:"Отзыв 4–5: благодарность + просьба оставить на картах. Оценка 1–3: передать менеджеру во «Входящие»."}
     ]},
    {id:"booking",ico:"book",emoji:"🏝",title:"Раннее бронирование",on:true,
     desc:"Через полгода после поездки предлагаем выбрать направление заранее по спеццене раннего бронирования.",
     trigger:"CRM: дата возвращения + 180 дней",
     sent:96,reply:41,result:"12 заявок",
     flow:[
       {k:"trg",t:"Триггер",src:"CRM «Мои документы»",detail:"Дата возвращения <b>+180 дней</b>"},
       {k:"ch",t:"Каналы (каскад)",casc:[["Макс","бот"],["Телеграм","бот"],["WhatsApp","аккаунт · Green-API"]]},
       {k:"ai",t:"ИИ-сообщение",msg:"{Имя}, уже думали, куда поедете следующим летом? При раннем бронировании сейчас — спеццена и выбор лучших дат. Подобрать варианты под ваш прошлый запрос?"},
       {k:"br",t:"Ветвление по ответу",branch:true},
       {k:"end",t:"Завершить",detail:"Проявил интерес: заявка во «Входящие» на подбор. Отказ: пометка «вернуться через год»."}
     ]},
    {id:"bday",ico:"bday",emoji:"🎂",title:"Поздравление с днём рождения",on:true,
     desc:"В день рождения поздравляем туриста и дарим бонус или персональное предложение на следующий тур.",
     trigger:"CRM: дата рождения, в день (10:00)",
     sent:58,reply:33,result:"промокод HB-2026",
     flow:[
       {k:"trg",t:"Триггер",src:"CRM «Мои документы»",detail:"Дата рождения клиента, в день рождения, <b>10:00</b>"},
       {k:"ch",t:"Каналы (каскад)",casc:[["Макс","бот"],["Телеграм","бот"],["WhatsApp","аккаунт · Green-API"]]},
       {k:"ai",t:"ИИ-сообщение",msg:"{Имя}, с днём рождения! 🎉 В подарок — промокод {Промокод} на скидку к следующему туру. Действует 60 дней. Хорошего настроения!"},
       {k:"end",t:"Завершить",detail:"Отметить выдачу бонуса в CRM. Ответ туриста — во «Входящие»."}
     ]}
  ];
  var HIST=[
    {who:"Турист #4821",scn:"Запрос отзыва",chn:"max",st:"read",date:"сегодня, 11:40"},
    {who:"Турист #4815",scn:"Запрос отзыва",chn:"tg",st:"reply",date:"сегодня, 10:12"},
    {who:"Турист #4790",scn:"Раннее бронирование",chn:"wa",st:"deliv",date:"вчера, 18:05"},
    {who:"Турист #4772",scn:"День рождения",chn:"max",st:"reply",date:"вчера, 10:00"},
    {who:"Турист #4768",scn:"Запрос отзыва",chn:"tg",st:"deliv",date:"вчера, 09:22"},
    {who:"Турист #4751",scn:"Раннее бронирование",chn:"wa",st:"err",date:"2 дня назад"},
    {who:"Турист #4740",scn:"День рождения",chn:"tg",st:"read",date:"3 дня назад"}
  ];
  var INBOX=[
    {nm:"Турист #4815",tag:"rev5",tlab:"Отзыв 5★",scn:"Запрос отзыва · Макс",msg:"Всё супер, отель и трансфер на высоте! Спасибо менеджеру Анне, помогла с выбором дат."},
    {nm:"Турист #4772",tag:"book",tlab:"Интерес к бронированию",scn:"День рождения · Макс",msg:"О, спасибо за промокод! Как раз думали про Турцию в июне. Пришлите варианты, пожалуйста."},
    {nm:"Турист #4790",tag:"q",tlab:"Вопрос",scn:"Раннее бронирование · WhatsApp",msg:"А раннее бронирование распространяется на туры в ОАЭ? И можно ли в рассрочку?"},
    {nm:"Турист #4802",tag:"neg",tlab:"Негатив → в работу",scn:"Запрос отзыва · Телеграм",msg:"Отдых испортил трансфер — ждали автобус 2 часа в аэропорту. Оценка 2."}
  ];
  var INTG=[
    {ico:"CRM",bg:"#C0603A",name:"CRM «Мои документы»",src:"more-tmn.moidokumenti.ru",st:"on",stl:"Подключено",
     rows:[["Доступ","по API-ключу"],["Ключ",'<span class="mask">••••••••••••••••</span>'],["Тянем","клиенты, туры, даты возврата, ДР"],["Синхронизация","каждые 30 мин"]]},
    {ico:"GA",bg:"#1f9d63",name:"Green-API",src:"green-api.com · шлюз аккаунтов",st:"on",stl:"3 инстанса",
     rows:[["WhatsApp","аккаунт · авторизован"],["Телеграм","аккаунт · авторизован"],["Макс","аккаунт · авторизован"],["Токены",'<span class="mask">скрыты</span>']]},
    {ico:"Б",bg:"#8A5AC2",name:"Боты Макс и Телеграм",src:"официальные Bot API",st:"on",stl:"2 бота",
     rows:[["Макс-бот","@more_tmn_bot"],["Телеграм-бот","@moretours_bot"],["Назначение","первичная доставка (каскад)"],["Токены",'<span class="mask">скрыты</span>']]},
    {ico:"DT",bg:"#2f80ed",name:"Движок рассылок DailyGrow",src:"dailyteam.ru · сервер .251",st:"on",stl:"Активен",
     rows:[["Сценарии","3 активных"],["ИИ","DeepSeek · по промту направления"],["Логика каскада","бот → бот → аккаунт"],["Лимиты","под контролем anti-spam"]]}
  ];

  /* ---- монтирование ---- */
  var root=document.createElement('div');root.id='p-mt';
  root.innerHTML=
    '<div class="mt-head"><div class="mt-logo">МТ</div><div><h1>Море Туров — Рассылки</h1>'
    +'<div class="sub">Автоматические рассылки турагентства: отзывы, раннее бронирование, дни рождения. Данные из CRM «Мои документы», каналы Макс / Телеграм / WhatsApp. Прототип, обезличено.</div></div></div>'
    +'<div class="mt-sub">'
      +'<button data-p="scn" aria-selected="true">Сценарии</button>'
      +'<button data-p="hist" aria-selected="false">История отправок</button>'
      +'<button data-p="inbox" aria-selected="false">Входящие</button>'
      +'<button data-p="intg" aria-selected="false">Интеграции</button>'
    +'</div>'
    +'<div class="mt-page" id="pg-scn"></div>'
    +'<div class="mt-page" id="pg-hist" hidden></div>'
    +'<div class="mt-page" id="pg-inbox" hidden></div>'
    +'<div class="mt-page" id="pg-intg" hidden></div>';
  document.body.appendChild(root);
  var $=function(s){return root.querySelector(s);};

  /* ---- Сценарии: список карточек ---- */
  function renderScnList(){
    var kpi='<div class="kpis">'
      +'<div class="kpi"><div class="klab">Отправлено за 30 дней</div><div class="kval mono">368</div><div class="kfoot up">▲ +14% к прошлому месяцу</div></div>'
      +'<div class="kpi"><div class="klab">Доставлено</div><div class="kval mono">94%</div><div class="kfoot up">▲ каскад добивает через WhatsApp</div></div>'
      +'<div class="kpi"><div class="klab">Ответили</div><div class="kval mono">222</div><div class="kfoot up">▲ 60% открытых → ответ</div></div>'
      +'<div class="kpi"><div class="klab">Отзывов собрано</div><div class="kval mono">97</div><div class="kfoot up">▲ +22 за месяц</div></div>'
    +'</div>';
    var cards='<div class="cards">'+SCN.map(function(s){
      return '<div class="scn" data-scn="'+s.id+'">'
        +'<div class="scn-top"><div class="scn-ico '+s.ico+'">'+s.emoji+'</div><div><h3>'+s.title+'</h3><div class="st'+(s.on?'':' off')+'">'+(s.on?'Активен':'Выключен')+'</div></div></div>'
        +'<div class="scn-desc">'+s.desc+'</div>'
        +'<div class="scn-trg">⚡ <b>'+s.trigger+'</b></div>'
        +'<div class="scn-foot"><div>Отправлено<b class="mono">'+s.sent+'</b></div><div>Ответы<b class="mono">'+s.reply+'</b></div><div>Результат<b style="font-size:12.5px">'+s.result+'</b></div></div>'
      +'</div>';
    }).join('')+'</div>';
    $("#pg-scn").innerHTML=kpi+cards;
    root.querySelectorAll(".scn").forEach(function(c){c.addEventListener("click",function(){renderBuilder(c.dataset.scn);});});
  }

  /* ---- Сценарий: конструктор узлов ---- */
  function nodeHTML(n){
    var body='';
    if(n.src!=null||n.detail){body='<div class="lbl">'+(n.src?'Источник':'')+'</div>'+(n.src?'<div class="val">'+n.src+'</div>':'')+(n.detail?'<div class="mut" style="margin-top:6px">'+n.detail+'</div>':'');}
    if(n.casc){body='<div class="lbl">Пробуем по очереди, пока не доставим</div><div class="casc">'+n.casc.map(function(c,i){return '<div class="step"><span class="num">'+(i+1)+'</span><span class="chn">'+c[0]+'</span><span class="via">'+c[1]+'</span></div>';}).join('')+'</div>';}
    if(n.msg){var m=n.msg.replace(/\{([^}]+)\}/g,'<span class="var">{$1}</span>');body='<div class="lbl">Текст (ИИ подставляет переменные и адаптирует тон)</div><div class="msg">'+m+'</div>';}
    if(n.branch){body='<div class="mut">Если турист ответил — разбор ответа ИИ и маршрут: позитив завершает сценарий, вопрос/негатив уходит во «Входящие» менеджеру.</div>';}
    return '<div class="node"><div class="node-h"><span class="ni '+n.k+'">'+({trg:"⚡",ch:"✉",ai:"✨",br:"⇄",end:"✓"}[n.k])+'</span>'+n.t+'</div><div class="node-b">'+body+'</div></div>';
  }
  function renderBuilder(id){
    var s=SCN.filter(function(x){return x.id===id;})[0];if(!s)return;
    var flow='<div class="flow">';
    s.flow.forEach(function(n,i){
      flow+=nodeHTML(n);
      if(n.branch){
        flow+='<div class="conn"></div><div class="branch"><div class="arm"><span class="armlab ok">позитив</span><div class="conn"></div></div><div class="arm"><span class="armlab no">вопрос / негатив</span><div class="conn"></div></div></div>';
      } else if(i<s.flow.length-1){flow+='<div class="conn"></div>';}
    });
    flow+='</div>';
    $("#pg-scn").innerHTML='<div class="bld"><div class="bld-h"><button class="back" id="bBack">← К сценариям</button><h3 style="font-size:16px;font-weight:700">'+s.title+'</h3><span class="chip" style="margin-left:auto">'+(s.on?'Активен':'Выключен')+'</span></div>'+flow+'</div>'
      +'<div class="note">В прототипе узлы показаны статично для согласования логики. В реализации каждый узел редактируется (триггер и задержка, порядок каналов, текст с переменными из CRM, условия ветвления). Переменные берутся из CRM «Мои документы»: {Имя}, {Направление}, {ДатаВозврата}, {ДатаРождения}, {Промокод}.</div>';
    $("#bBack").addEventListener("click",renderScnList);
  }

  /* ---- История отправок ---- */
  function chnDot(c){return '<span class="dot '+c+'"></span>'+({max:"Макс",tg:"Телеграм",wa:"WhatsApp"}[c]);}
  function renderHist(){
    var badge={deliv:["deliv","Доставлено"],read:["read","Прочитано"],reply:["reply","Ответ"],err:["err","Ошибка"]};
    $("#pg-hist").innerHTML='<div class="panel"><div class="panel-h"><h2>История отправок</h2><span class="ps">последние 30 дней · обезличено</span></div>'
      +'<div class="thd"><span>Турист</span><span>Сценарий</span><span class="hidem">Канал</span><span>Статус</span><span class="hidem">Когда</span></div>'
      +HIST.map(function(h){var b=badge[h.st];return '<div class="trw"><span class="who">'+h.who+'</span><span>'+h.scn+'</span><span class="via hidem">'+chnDot(h.chn)+'</span><span><span class="badge '+b[0]+'">'+b[1]+'</span></span><span class="hidem" style="color:var(--faint)">'+h.date+'</span></div>';}).join('')
      +'</div>';
  }

  /* ---- Входящие (то, что обрабатывает менеджер) ---- */
  function renderInbox(){
    $("#pg-inbox").innerHTML='<div class="panel-h" style="border:0;padding:0 2px 14px"><h2 style="font-size:15px">Входящие — ответы туристов</h2><span class="ps">рассылки работают сами, здесь менеджер обрабатывает ответы и заявки</span></div>'
      +'<div class="inbox">'+INBOX.map(function(r){
        return '<div class="inrow"><div class="in-top"><span class="nm">'+r.nm+'</span><span class="tag '+r.tag+'">'+r.tlab+'</span><span class="mta">'+r.scn+'</span></div>'
          +'<div class="in-msg">'+r.msg+'</div>'
          +'<div class="in-act"><button class="btn pri">Взять в работу</button><button class="btn gh">Открыть диалог</button></div></div>';
      }).join('')+'</div>';
  }

  /* ---- Интеграции ---- */
  function renderIntg(){
    $("#pg-intg").innerHTML='<div class="intg">'+INTG.map(function(i){
      return '<div class="icard"><div class="ic-top"><div class="ic-ico" style="background:'+i.bg+'">'+i.ico+'</div><div><h3>'+i.name+'</h3><div class="src">'+i.src+'</div></div><span class="ic-st '+i.st+'">'+i.stl+'</span></div>'
        +'<div class="ic-rows">'+i.rows.map(function(r){return '<div class="r"><span class="k">'+r[0]+'</span><span class="v">'+r[1]+'</span></div>';}).join('')+'</div></div>';
    }).join('')+'</div>'
    +'<div class="note">Все ключи и токены в прототипе скрыты и обезличены. Боевой API-ключ CRM и токены ботов/Green-API хранятся на сервере рассылок (.251), в прототип и в git не попадают.</div>';
  }

  /* ---- суб-табы ---- */
  $(".mt-sub").addEventListener("click",function(e){var b=e.target.closest("[data-p]");if(!b)return;
    root.querySelectorAll(".mt-sub button").forEach(function(x){x.setAttribute("aria-selected",String(x===b));});
    ["scn","hist","inbox","intg"].forEach(function(p){$("#pg-"+p).hidden=(p!==b.dataset.p);});
  });

  renderScnList();renderHist();renderInbox();renderIntg();
})();
</script>
