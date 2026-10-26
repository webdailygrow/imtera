
  /* ===== Раздел «Тариф и оплата» =====
     Три продукта-вкладки, у каждого свои периоды и тарифы.
     Данные взяты со скриншотов боевого ЛК (текущие цены). */
  var BILL = {
    email:'otchetimtera@gmail.com',
    method:'card', /* card | invoice */
    /* активные подписки (строки правой панели); cur-продукт выделяется жирным */
    products:[
      { key:'wa', tab:'Виджет WA и TG',
        periods:[['1 месяц','300 ₽','/ мес',''],['3 месяца','270 ₽','/ мес','-10%'],['1 год','240 ₽','/ мес','-20%']],
        unit:'за 1 месяц', active:1, sub:'Базовый (до 06.05.2027)',
        plans:[
          {name:'Бесплатный', feats:['1 виджет','Каналы (Max, Telegram, WhatsApp)']},
          {name:'Базовый', cur:'До 06.05.2027', feats:['3 виджета','Каналы (Max, Telegram, WhatsApp)','Виджет всплывающего окна','Интеграция с Яндекс Метрикой','Гибкая настройка рабочего времени','Скрытие логотипа DailyGrow']},
          {name:'Стандартный', feats:['5 виджетов','Каналы (Max, Telegram, WhatsApp)','Виджет всплывающего окна','Интеграция с Яндекс Метрикой','Гибкая настройка рабочего времени','Всплывающее окно (popup) для сайта','Виджет веб-пуш для сайта','Скрытие логотипа DailyGrow']},
          {name:'Битрикс24 — Сквозная аналитика', feats:['10 виджетов','Каналы (Max, Telegram, WhatsApp)','Виджет всплывающего окна','Интеграция с Яндекс Метрикой','Гибкая настройка рабочего времени','Всплывающее окно (popup) для сайта','Виджет веб-пуш для сайта','Скрытие логотипа DailyGrow','Передача лидов в CRM','Сквозная аналитика']}
        ]},
      { key:'rev', tab:'Работа с отзывами', dyn:true, /* цена периода считается от выбранного тарифа */
        unit:'за 1 месяц', active:1, sub:'Базовый (до 29.05.2027)',
        plans:[
          {name:'Стартовый', m:600, meta:['Количество филиалов: 1','Автоответы на отзывы с ИИ: нет','Удаление негативных отзывов: нет'], feats:['Перехват негативных отзывов','Сбор отзывов в единую ленту','Виджет отзывов на сайт с фото','Уведомления об отзывах в Telegram/Email']},
          {name:'Базовый', m:1300, cur:'До 29.05.2027', meta:['Количество филиалов: 3','Автоответы на отзывы с ИИ: 50','Удаление негативных отзывов: 10'], feats:['Перехват негативных отзывов','Сбор отзывов в единую ленту','Виджет отзывов на сайт с фото','Уведомления об отзывах в Telegram/Email','Ответы на отзывы для всех площадок','Выгрузка отчётов в Excel/CSV','Автоответы на отзывы с ChatGPT','Удаление негативных отзывов']},
          {name:'Стандартный', m:3600, meta:['Количество филиалов: 10','Автоответы на отзывы с ИИ: 200','Удаление негативных отзывов: 30'], feats:['Перехват негативных отзывов','Сбор отзывов в единую ленту','Виджет отзывов на сайт с фото','Уведомления об отзывах в Telegram/Email','Ответы на отзывы для всех площадок','Выгрузка отчётов в Excel/CSV','Автоответы на отзывы с ChatGPT','Удаление негативных отзывов']},
          {name:'Бизнес', m:7200, meta:['Количество филиалов: 20','Автоответы на отзывы с ИИ: 500','Удаление негативных отзывов: 100'], feats:['Перехват негативных отзывов','Сбор отзывов в единую ленту','Виджет отзывов на сайт с фото','Уведомления об отзывах в Telegram/Email','Ответы на отзывы для всех площадок','Выгрузка отчётов в Excel/CSV','Автоответы на отзывы с ChatGPT','Удаление негативных отзывов']},
          {name:'Профи', m:11900, meta:['Количество филиалов: 30','Автоответы на отзывы с ИИ: 1 000','Удаление негативных отзывов: 200'], feats:['Сбор отзывов в единую ленту','Перехват негативных отзывов','Виджет отзывов на сайт с фото','Скрытие логотипа DailyGrow в виджете','Уведомления об отзывах в Telegram/Email','Ответы на отзывы для всех площадок','Выгрузка отчётов в Excel/CSV','Автоответы на отзывы с ChatGPT','Удаление негативных отзывов','Автоматическая защита от негативных отзывов']},
          {name:'Энтерпрайз', m:29900, meta:['Количество филиалов: 50','Автоответы на отзывы с ИИ: 5 000','Удаление негативных отзывов: 400'], feats:['Перехват негативных отзывов','Сбор отзывов в единую ленту','Виджет отзывов на сайт с фото','Уведомления об отзывах в Telegram/Email','Ответы на отзывы для всех площадок','Выгрузка отчётов в Excel/CSV','Автоответы на отзывы с ChatGPT','Удаление негативных отзывов','Анализ отзывов с помощью ИИ','Автоматическая защита от негативных отзывов']}
        ]},
      { key:'an', tab:'Аналитика и аудит',
        periods:[['1 месяц','600 ₽','/ мес',''],['3 месяца','540 ₽','/ мес','-10%'],['1 год','480 ₽','/ мес','-20%']],
        unit:'за 1 месяц', active:0, sub:'Базовый (до 11.03.2027)',
        plans:[
          {name:'Базовый', cur:'До 11.03.2027', meta:['Визитов на сайт в месяц: 10 000'], feats:['Аналитика по рекламным каналам','Сравнение с прошлым периодом','Аналитика до продаж (расчёт ДРР)','Отчёт план-факт для руководителя','Аудит качества рекламных кампаний','SEO-Аудит с историей изменений','Экспорт данных в xls/csv','Доступ к API и интеграциям']},
          {name:'Стандартный', meta:['Визитов на сайт в месяц: 50 000'], feats:['Аналитика по рекламным каналам','Сравнение с прошлым периодом','Аналитика до продаж (расчёт ДРР)','Отчёт план-факт для руководителя','Аудит качества рекламных кампаний','SEO-Аудит с историей изменений','Экспорт данных в xls/csv','Доступ к API и интеграциям']},
          {name:'Сквозная аналитика', meta:['Визитов на сайт в месяц: 100 000'], feats:['Сквозная аналитика до продаж','Аналитика по рекламным каналам','Сравнение с прошлым периодом','Аналитика до продаж (расчёт ДРР)','Отчёт план-факт для руководителя','Аудит качества рекламных кампаний','SEO-Аудит с историей изменений','Экспорт данных в xls/csv','Доступ к API и интеграциям']}
        ]}
    ]
  };
  /* строки «Ваша подписка» (порядок как в боевом ЛК) */
  var BILL_SUBS = [
    {key:'an',  text:'Аналитика и аудит - Базовый (до 11.03.2027)'},
    {key:'wa',  text:'Виджет WA и TG - Базовый (до 06.05.2027)'},
    {key:'rev', text:'Работа с отзывами - Базовый (до 29.05.2027)'}
  ];

  var billCss=''
    +'#p-bill .subtabs{display:flex;gap:22px;border-bottom:1px solid var(--line);margin-bottom:20px}'
    +'#p-bill .subtab{border:0;background:transparent;font:inherit;font-weight:600;font-size:14px;color:var(--ink-2);padding:0 2px 12px;cursor:pointer;border-bottom:2px solid transparent;margin-bottom:-1px}'
    +'#p-bill .subtab.on{color:var(--brand);border-bottom-color:var(--brand)}'
    +'#p-bill .bill-wrap{display:grid;grid-template-columns:1fr 300px;gap:20px;align-items:start}'
    +'#p-bill .bill-periods{display:grid;grid-template-columns:repeat(3,1fr);gap:14px;margin-bottom:16px}'
    +'#p-bill .per{border:1px solid var(--line);border-radius:12px;padding:13px 15px;cursor:pointer;background:var(--card);position:relative}'
    +'#p-bill .per.on{border-color:var(--brand);box-shadow:0 0 0 1px var(--brand) inset}'
    +'#p-bill .per .pt{font-size:12.5px;color:var(--ink-2);margin-bottom:4px}'
    +'#p-bill .per .pv{font-size:17px;font-weight:800;color:var(--ink)}'
    +'#p-bill .per .pu{font-size:12px;color:var(--ink-3);font-weight:500}'
    +'#p-bill .per .pd{position:absolute;top:11px;right:12px;font-size:11px;font-weight:700;color:#fff;background:var(--brand);border-radius:6px;padding:1px 7px}'
    +'#p-bill .per .dot{position:absolute;top:13px;right:13px;width:11px;height:11px;border-radius:50%;border:2px solid var(--line)}'
    +'#p-bill .per.on .dot{border-color:var(--brand);background:var(--brand);box-shadow:inset 0 0 0 2px #fff}'
    +'#p-bill .bill-cards{display:grid;grid-template-columns:repeat(3,1fr);gap:14px}'
    +'#p-bill .tplan{border:1px solid var(--line);border-radius:12px;padding:16px;background:var(--card);cursor:pointer;position:relative}'
    +'#p-bill .tplan.on{border-color:var(--brand);box-shadow:0 0 0 1px var(--brand) inset}'
    +'#p-bill .tplan .tn{font-size:15px;font-weight:700;color:var(--ink);margin-bottom:8px;padding-right:18px}'
    +'#p-bill .tplan .cur{font-size:12.5px;font-weight:700;color:var(--brand);margin-bottom:2px}'
    +'#p-bill .tplan .curd{font-size:12px;color:var(--ink-3);margin-bottom:10px}'
    +'#p-bill .tplan .meta{font-size:12.5px;color:var(--ink-2);font-weight:600;line-height:1.7;margin-bottom:10px}'
    +'#p-bill .tplan .pdot{position:absolute;top:16px;right:15px;width:11px;height:11px;border-radius:50%;border:2px solid var(--line)}'
    +'#p-bill .tplan.on .pdot{border-color:var(--brand);background:var(--brand);box-shadow:inset 0 0 0 2px #fff}'
    +'#p-bill .tplan ul{list-style:none;margin:0;padding:0}'
    +'#p-bill .tplan li{font-size:12.5px;color:var(--ink-2);line-height:1.55;padding-left:18px;position:relative;margin-bottom:3px}'
    +'#p-bill .tplan li::before{content:"✓";position:absolute;left:0;color:var(--brand);font-weight:700}'
    +'#p-bill .tplan li.hi{color:var(--ink);font-weight:600}'
    +'#p-bill .bill-side{border:1px solid var(--line);border-radius:14px;background:var(--card);padding:18px;position:sticky;top:68px}'
    +'#p-bill .bs-mail{font-size:13.5px;color:var(--ink);font-weight:600;padding-bottom:14px;border-bottom:1px solid var(--line)}'
    +'#p-bill .bs-h{font-size:12.5px;color:var(--ink-3);margin:14px 0 4px}'
    +'#p-bill .bs-price{font-size:16px;font-weight:800;color:var(--ink)}'
    +'#p-bill .bs-pay label{display:flex;align-items:center;gap:8px;font-size:13px;color:var(--ink);margin-top:7px;cursor:pointer}'
    +'#p-bill .bs-pay input{accent-color:var(--brand)}'
    +'#p-bill .bs-sub{font-size:12.5px;color:var(--ink-2);line-height:1.8}'
    +'#p-bill .bs-sub .cur{color:var(--ink);font-weight:700}'
    +'#p-bill .bs-btn{width:100%;border:0;background:var(--brand);color:#fff;font:inherit;font-weight:700;font-size:14.5px;padding:12px;border-radius:11px;cursor:pointer;margin-top:16px}'
    +'#p-bill .bs-btn:hover{background:var(--brand-600)}'
    +'#p-bill .bs-note{font-size:11.5px;color:var(--ink-3);margin-top:10px;line-height:1.5}'
    +'#p-bill .bs-note a{color:var(--brand)}'
    +'@media(max-width:1100px){#p-bill .bill-wrap{grid-template-columns:1fr}#p-bill .bill-side{position:static}}'
    +'@media(max-width:720px){#p-bill .bill-cards,#p-bill .bill-periods{grid-template-columns:1fr}}';
  var bst=document.createElement('style');bst.textContent=billCss;document.head.appendChild(bst);

  /* состояние: активный продукт + выбранный период/тариф по каждому продукту */
  var billState={ pi:0 };
  BILL.products.forEach(function(p){ p._per=0; p._plan=p.active; });

  function billRenderTabs(){
    document.getElementById('bill-tabs').innerHTML = BILL.products.map(function(p,i){
      return '<button class="subtab'+(i===billState.pi?' on':'')+'" data-bp="'+i+'">'+p.tab+'</button>';
    }).join('');
  }
  function billRub(n){ return n.toLocaleString('ru-RU')+' ₽'; }
  /* периоды продукта: у динамических — от помесячной цены выбранного тарифа (1мес / 3мес −10% / 1год −20%) */
  function billPeriods(p){
    if(!p.dyn) return p.periods;
    var m=p.plans[p._plan].m||0;
    return [
      ['1 месяц', billRub(m), '/ мес', ''],
      ['3 месяца', billRub(Math.round(m*0.9)), '/ мес', '-10%'],
      ['1 год', billRub(Math.round(m*0.8)), '/ мес', '-20%']
    ];
  }
  function billRenderPeriods(){
    var p=BILL.products[billState.pi];
    document.getElementById('bill-periods').innerHTML = billPeriods(p).map(function(pr,i){
      return '<div class="per'+(i===p._per?' on':'')+'" data-per="'+i+'">'
        + (pr[3]?'<span class="pd">'+pr[3]+'</span>':'<span class="dot"></span>')
        + '<div class="pt">'+pr[0]+'</div>'
        + '<div><span class="pv">'+pr[1]+'</span> <span class="pu">'+pr[2]+'</span></div></div>';
    }).join('');
  }
  function billRenderCards(){
    var p=BILL.products[billState.pi];
    document.getElementById('bill-cards').innerHTML = p.plans.map(function(pl,i){
      var h='<div class="tplan'+(i===p._plan?' on':'')+'" data-plan="'+i+'"><span class="pdot"></span>';
      h+='<div class="tn">'+pl.name+'</div>';
      if(i===p._plan&&pl.cur){ h+='<div class="cur">Подключён</div><div class="curd">'+pl.cur+'</div>'; }
      if(pl.meta){ h+='<div class="meta">'+pl.meta.join('<br>')+'</div>'; }
      h+='<ul>'+pl.feats.map(function(f){ return '<li>'+f+'</li>'; }).join('')+'</ul>';
      return h+'</div>';
    }).join('');
  }
  function billRenderSide(){
    var p=BILL.products[billState.pi];
    var pr=billPeriods(p)[p._per];
    document.getElementById('bill-side').innerHTML =
      '<div class="bs-mail">'+BILL.email+'</div>'
      +'<div class="bs-h">Стоимость тарифа</div><div class="bs-price">'+pr[1]+' '+p.unit+'</div>'
      +'<div class="bs-h">Способ оплаты</div><div class="bs-pay">'
        +'<label><input type="radio" name="bill-pm" value="card"'+(BILL.method==='card'?' checked':'')+'> Банковской картой</label>'
        +'<label><input type="radio" name="bill-pm" value="invoice"'+(BILL.method==='invoice'?' checked':'')+'> По расчётному счету</label></div>'
      +'<div class="bs-h">Ваша подписка</div><div class="bs-sub">'
        + BILL_SUBS.map(function(s){ return '<div'+(s.key===p.key?' class="cur"':'')+'>'+s.text+'</div>'; }).join('')
      +'</div>'
      +'<button class="bs-btn" id="bill-pay">Оплатить</button>'
      +'<div class="bs-note">Нажимая кнопку «Оплатить» вы соглашаетесь с <a href="#">условиями использования</a></div>';
  }
  function billRender(){ billRenderPeriods(); billRenderCards(); billRenderSide(); }

  var billWired=false;
  function billInit(){
    var pane=document.getElementById('p-bill'); if(!pane||billWired)return; billWired=true;
    billRenderTabs(); billRender();
    pane.addEventListener('click', function(e){
      var t=e.target.closest('[data-bp]');
      if(t){ billState.pi=+t.getAttribute('data-bp'); billRenderTabs(); billRender(); return; }
      var pr=e.target.closest('[data-per]');
      if(pr){ BILL.products[billState.pi]._per=+pr.getAttribute('data-per'); billRenderPeriods(); billRenderSide(); return; }
      var pl=e.target.closest('[data-plan]');
      if(pl){ var pp=BILL.products[billState.pi]; pp._plan=+pl.getAttribute('data-plan'); billRenderCards(); if(pp.dyn){ billRenderPeriods(); billRenderSide(); } return; }
      if(e.target.id==='bill-pay'){ alert('Переход к оплате (демо)'); }
    });
    pane.addEventListener('change', function(e){
      if(e.target.name==='bill-pm'){ BILL.method=e.target.value; }
    });
  }
  billInit();
