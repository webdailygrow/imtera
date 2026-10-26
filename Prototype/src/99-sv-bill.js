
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
      { key:'rev', tab:'Работа с отзывами', dyn:true, opt:true, /* цена периода считается от выбранного тарифа; есть опция «Данные» */
        optName:'Данные на картах', optHint:'Карточки на Яндекс/2ГИС/Google: редактирование, фото, сбор данных. Отдельная подписка, цена фиксирована по тарифу.',
        unit:'за 1 месяц', active:1, sub:'Базовый (до 29.05.2027)',
        plans:[
          {name:'Стартовый', m:600, d:350, meta:['Количество филиалов: 1','Автоответы на отзывы с ИИ: нет','Удаление негативных отзывов: нет'], feats:['Перехват негативных отзывов','Сбор отзывов в единую ленту','Виджет отзывов на сайт с фото','Уведомления об отзывах в Telegram/Email']},
          {name:'Базовый', m:1300, d:750, cur:'До 29.05.2027', meta:['Количество филиалов: 3','Автоответы на отзывы с ИИ: 50','Удаление негативных отзывов: 10'], feats:['Перехват негативных отзывов','Сбор отзывов в единую ленту','Виджет отзывов на сайт с фото','Уведомления об отзывах в Telegram/Email','Ответы на отзывы для всех площадок','Выгрузка отчётов в Excel/CSV','Автоответы на отзывы с ChatGPT','Удаление негативных отзывов']},
          {name:'Стандартный', m:3600, d:1900, meta:['Количество филиалов: 10','Автоответы на отзывы с ИИ: 200','Удаление негативных отзывов: 30'], feats:['Перехват негативных отзывов','Сбор отзывов в единую ленту','Виджет отзывов на сайт с фото','Уведомления об отзывах в Telegram/Email','Ответы на отзывы для всех площадок','Выгрузка отчётов в Excel/CSV','Автоответы на отзывы с ChatGPT','Удаление негативных отзывов']},
          {name:'Бизнес', m:7200, d:3900, meta:['Количество филиалов: 20','Автоответы на отзывы с ИИ: 500','Удаление негативных отзывов: 100'], feats:['Перехват негативных отзывов','Сбор отзывов в единую ленту','Виджет отзывов на сайт с фото','Уведомления об отзывах в Telegram/Email','Ответы на отзывы для всех площадок','Выгрузка отчётов в Excel/CSV','Автоответы на отзывы с ChatGPT','Удаление негативных отзывов']},
          {name:'Профи', m:11900, d:5900, meta:['Количество филиалов: 30','Автоответы на отзывы с ИИ: 1 000','Удаление негативных отзывов: 200'], feats:['Сбор отзывов в единую ленту','Перехват негативных отзывов','Виджет отзывов на сайт с фото','Скрытие логотипа DailyGrow в виджете','Уведомления об отзывах в Telegram/Email','Ответы на отзывы для всех площадок','Выгрузка отчётов в Excel/CSV','Автоответы на отзывы с ChatGPT','Удаление негативных отзывов','Автоматическая защита от негативных отзывов']},
          {name:'Энтерпрайз', m:29900, d:14900, meta:['Количество филиалов: 50','Автоответы на отзывы с ИИ: 5 000','Удаление негативных отзывов: 400'], feats:['Перехват негативных отзывов','Сбор отзывов в единую ленту','Виджет отзывов на сайт с фото','Уведомления об отзывах в Telegram/Email','Ответы на отзывы для всех площадок','Выгрузка отчётов в Excel/CSV','Автоответы на отзывы с ChatGPT','Удаление негативных отзывов','Анализ отзывов с помощью ИИ','Автоматическая защита от негативных отзывов']}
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

  /* дизайн-система V4 — локальные токены в пределах раздела, чтобы не задеть остальной монолит */
  var billCss=''
    +'#p-bill{--b:#1d5bd4;--b6:#1749ab;--bw:#eff4ff;--bbd:#c7d2fe;--r:14px;--ln:#e8e9ef;--ln2:#eef0f5;--ik:#1a1a2e;--ik2:#374151;--ik3:#6b7280;--ik4:#9ca3af;--sh:0 1px 2px rgba(20,30,60,.04)}'
    +'#p-bill .h1{color:var(--ik)}#p-bill .page-head .sub{color:var(--ik3)}'
    +'#p-bill .subtabs{display:flex;gap:24px;border-bottom:1px solid var(--ln);margin-bottom:22px}'
    +'#p-bill .subtab{border:0;background:transparent;font:inherit;font-weight:600;font-size:14px;color:var(--ik3);padding:0 2px 13px;cursor:pointer;border-bottom:2px solid transparent;margin-bottom:-1px;transition:color .15s}'
    +'#p-bill .subtab:hover{color:var(--ik2)}'
    +'#p-bill .subtab.on{color:var(--b);border-bottom-color:var(--b)}'
    +'#p-bill .bill-wrap{display:grid;grid-template-columns:1fr 310px;gap:22px;align-items:start}'
    +'#p-bill .bill-periods{display:grid;grid-template-columns:repeat(3,1fr);gap:12px;margin-bottom:16px}'
    +'#p-bill .per{border:1px solid var(--ln);border-radius:var(--r);padding:14px 16px;cursor:pointer;background:#fff;position:relative;box-shadow:var(--sh);transition:border-color .15s,box-shadow .15s}'
    +'#p-bill .per:hover{border-color:var(--bbd)}'
    +'#p-bill .per.on{border-color:var(--b);box-shadow:0 0 0 1px var(--b)}'
    +'#p-bill .per .pt{font-size:12.5px;color:var(--ik3);margin-bottom:5px}'
    +'#p-bill .per .pv{font-size:18px;font-weight:800;color:var(--ik);letter-spacing:-.01em}'
    +'#p-bill .per .pu{font-size:12px;color:var(--ik4);font-weight:500}'
    +'#p-bill .per .pd{position:absolute;top:12px;right:13px;font-size:11px;font-weight:700;color:var(--b);background:var(--bw);border:1px solid var(--bbd);border-radius:20px;padding:1px 8px}'
    +'#p-bill .per .dot{position:absolute;top:14px;right:14px;width:16px;height:16px;border-radius:50%;border:2px solid #d1d5db}'
    +'#p-bill .per.on .dot{border-color:var(--b);background:var(--b);box-shadow:inset 0 0 0 3px #fff}'
    /* тумблер опции «Данные на картах» */
    +'#p-bill .dataopt{display:flex;align-items:center;gap:14px;border:1px solid var(--bbd);background:var(--bw);border-radius:var(--r);padding:14px 16px;margin-bottom:16px}'
    +'#p-bill .dataopt .do-ic{width:34px;height:34px;border-radius:9px;background:#fff;border:1px solid var(--bbd);display:flex;align-items:center;justify-content:center;flex:0 0 auto}'
    +'#p-bill .dataopt .do-ic svg{width:18px;height:18px;stroke:var(--b);fill:none;stroke-width:2}'
    +'#p-bill .dataopt .do-m{flex:1}'
    +'#p-bill .dataopt .do-t{font-size:14px;font-weight:700;color:var(--ik)}'
    +'#p-bill .dataopt .do-s{font-size:12px;color:var(--ik3);margin-top:2px}'
    +'#p-bill .sw{flex:0 0 auto;width:42px;height:24px;border-radius:20px;background:#cbd2df;position:relative;cursor:pointer;transition:background .15s;border:0}'
    +'#p-bill .sw::after{content:"";position:absolute;top:2px;left:2px;width:20px;height:20px;border-radius:50%;background:#fff;box-shadow:0 1px 2px rgba(0,0,0,.2);transition:left .15s}'
    +'#p-bill .sw.on{background:var(--b)}#p-bill .sw.on::after{left:20px}'
    +'#p-bill .bill-cards{display:grid;grid-template-columns:repeat(3,1fr);gap:14px}'
    +'#p-bill .tplan{border:1px solid var(--ln);border-radius:var(--r);padding:18px;background:#fff;cursor:pointer;position:relative;box-shadow:var(--sh);transition:border-color .15s,box-shadow .15s;display:flex;flex-direction:column}'
    +'#p-bill .tplan:hover{border-color:var(--bbd)}'
    +'#p-bill .tplan.on{border-color:var(--b);box-shadow:0 0 0 1px var(--b)}'
    +'#p-bill .tplan .tn{font-size:15.5px;font-weight:800;color:var(--ik);margin-bottom:10px;padding-right:22px;letter-spacing:-.01em}'
    +'#p-bill .tplan .cur{display:inline-block;font-size:11px;font-weight:700;color:var(--b);background:var(--bw);border:1px solid var(--bbd);border-radius:20px;padding:2px 9px;margin-bottom:6px}'
    +'#p-bill .tplan .curd{font-size:12px;color:var(--ik3);margin-bottom:12px}'
    +'#p-bill .tplan .meta{font-size:12.5px;color:var(--ik2);font-weight:600;line-height:1.75;margin-bottom:12px;padding-bottom:12px;border-bottom:1px solid var(--ln)}'
    +'#p-bill .tplan .pdot{position:absolute;top:18px;right:17px;width:16px;height:16px;border-radius:50%;border:2px solid #d1d5db}'
    +'#p-bill .tplan.on .pdot{border-color:var(--b);background:var(--b);box-shadow:inset 0 0 0 3px #fff}'
    +'#p-bill .tplan ul{list-style:none;margin:0;padding:0;flex:1}'
    +'#p-bill .tplan li{font-size:12.5px;color:var(--ik2);line-height:1.5;padding-left:20px;position:relative;margin-bottom:5px}'
    +'#p-bill .tplan li::before{content:"";position:absolute;left:0;top:5px;width:13px;height:13px;background:var(--bw);border-radius:50%}'
    +'#p-bill .tplan li::after{content:"";position:absolute;left:4px;top:8px;width:4px;height:7px;border:solid var(--b);border-width:0 2px 2px 0;transform:rotate(45deg)}'
    +'#p-bill .tplan .total{margin-top:14px;padding-top:12px;border-top:1px dashed var(--bbd)}'
    +'#p-bill .tplan .total .dl{display:flex;justify-content:space-between;font-size:12.5px;color:var(--ik2);margin-bottom:3px}'
    +'#p-bill .tplan .total .tt{display:flex;justify-content:space-between;font-size:14px;font-weight:800;color:var(--ik);margin-top:4px}'
    +'#p-bill .bill-side{border:1px solid var(--ln);border-radius:16px;background:#fff;padding:20px;position:sticky;top:68px;box-shadow:var(--sh)}'
    +'#p-bill .bs-mail{font-size:13.5px;color:var(--ik);font-weight:700;padding-bottom:15px;border-bottom:1px solid var(--ln)}'
    +'#p-bill .bs-h{font-size:12px;color:var(--ik4);text-transform:uppercase;letter-spacing:.04em;font-weight:700;margin:16px 0 5px}'
    +'#p-bill .bs-price{font-size:22px;font-weight:800;color:var(--ik);letter-spacing:-.02em}'
    +'#p-bill .bs-price small{font-size:13px;font-weight:600;color:var(--ik3)}'
    +'#p-bill .bs-break{font-size:12.5px;color:var(--ik3);margin-top:6px;line-height:1.7}'
    +'#p-bill .bs-break .r{display:flex;justify-content:space-between}'
    +'#p-bill .bs-pay label{display:flex;align-items:center;gap:9px;font-size:13px;color:var(--ik);margin-top:8px;cursor:pointer}'
    +'#p-bill .bs-pay input{accent-color:var(--b);width:16px;height:16px}'
    +'#p-bill .bs-sub{font-size:12.5px;color:var(--ik3);line-height:1.85}'
    +'#p-bill .bs-sub .cur{color:var(--ik);font-weight:700}'
    +'#p-bill .bs-btn{width:100%;border:0;background:var(--b);color:#fff;font:inherit;font-weight:700;font-size:15px;padding:13px;border-radius:12px;cursor:pointer;margin-top:18px;transition:background .15s}'
    +'#p-bill .bs-btn:hover{background:var(--b6)}'
    +'#p-bill .bs-note{font-size:11.5px;color:var(--ik4);margin-top:11px;line-height:1.5;text-align:center}'
    +'#p-bill .bs-note a{color:var(--b)}'
    +'@media(max-width:1100px){#p-bill .bill-wrap{grid-template-columns:1fr}#p-bill .bill-side{position:static}}'
    +'@media(max-width:720px){#p-bill .bill-cards,#p-bill .bill-periods{grid-template-columns:1fr}}';
  var bst=document.createElement('style');bst.textContent=billCss;document.head.appendChild(bst);

  /* порядок вкладок: Отзывы → Виджеты → Аналитика */
  BILL.products.sort(function(a,b){ var o={rev:0,wa:1,an:2}; return (o[a.key]||0)-(o[b.key]||0); });

  /* состояние: активный продукт + выбранный период/тариф по каждому продукту + опция «Данные» */
  var billState={ pi:0, dataOn:false };
  BILL.products.forEach(function(p){ p._per=0; p._plan=p.active; });
  /* помесячная база выбранного тарифа с учётом опции «Данные» (если включена) */
  function billBase(p){ var pl=p.plans[p._plan]; return (pl.m||0) + (p.opt&&billState.dataOn?(pl.d||0):0); }

  function billRenderTabs(){
    document.getElementById('bill-tabs').innerHTML = BILL.products.map(function(p,i){
      return '<button class="subtab'+(i===billState.pi?' on':'')+'" data-bp="'+i+'">'+p.tab+'</button>';
    }).join('');
  }
  function billRub(n){ return n.toLocaleString('ru-RU')+' ₽'; }
  /* периоды продукта: у динамических — от помесячной цены выбранного тарифа (1мес / 3мес −10% / 1год −20%) */
  function billPeriods(p){
    if(!p.dyn) return p.periods;
    var m=billBase(p);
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
  /* тумблер опции «Данные на картах» — только для продуктов с опцией */
  function billRenderDataOpt(){
    var p=BILL.products[billState.pi], box=document.getElementById('bill-dataopt');
    if(!p.opt){ box.innerHTML=''; return; }
    box.innerHTML =
      '<div class="dataopt"><div class="do-ic"><svg viewBox="0 0 24 24"><path d="M12 21s-7-5.2-7-11a7 7 0 0 1 14 0c0 5.8-7 11-7 11z"/><circle cx="12" cy="10" r="2.5"/></svg></div>'
      +'<div class="do-m"><div class="do-t">+ '+p.optName+'</div><div class="do-s">'+p.optHint+'</div></div>'
      +'<button class="sw'+(billState.dataOn?' on':'')+'" id="bill-opt" type="button" aria-label="Данные на картах"></button></div>';
  }
  function billRenderCards(){
    var p=BILL.products[billState.pi], on=p.opt&&billState.dataOn;
    document.getElementById('bill-cards').innerHTML = p.plans.map(function(pl,i){
      var h='<div class="tplan'+(i===p._plan?' on':'')+'" data-plan="'+i+'"><span class="pdot"></span>';
      h+='<div class="tn">'+pl.name+'</div>';
      if(i===p._plan&&pl.cur){ h+='<div class="cur">Подключён</div><div class="curd">'+pl.cur+'</div>'; }
      if(pl.meta){ h+='<div class="meta">'+pl.meta.join('<br>')+'</div>'; }
      h+='<ul>'+pl.feats.map(function(f){ return '<li>'+f+'</li>'; }).join('')+'</ul>';
      if(on){
        h+='<div class="total"><div class="dl"><span>Работа с отзывами</span><span>'+billRub(pl.m||0)+'</span></div>'
          +'<div class="dl"><span>+ '+p.optName+'</span><span>'+billRub(pl.d||0)+'</span></div>'
          +'<div class="tt"><span>Итого / мес</span><span>'+billRub((pl.m||0)+(pl.d||0))+'</span></div></div>';
      }
      return h+'</div>';
    }).join('');
  }
  function billRenderSide(){
    var p=BILL.products[billState.pi];
    var pr=billPeriods(p)[p._per];
    var pl=p.plans[p._plan], on=p.opt&&billState.dataOn;
    var breakHtml = on
      ? '<div class="bs-break"><div class="r"><span>Работа с отзывами</span><span>'+billRub(pl.m||0)+'</span></div>'
        + '<div class="r"><span>+ '+p.optName+'</span><span>'+billRub(pl.d||0)+'</span></div></div>'
      : '';
    document.getElementById('bill-side').innerHTML =
      '<div class="bs-mail">'+BILL.email+'</div>'
      +'<div class="bs-h">Стоимость тарифа</div><div class="bs-price">'+pr[1]+' <small>'+p.unit+'</small></div>'
      + breakHtml
      +'<div class="bs-h">Способ оплаты</div><div class="bs-pay">'
        +'<label><input type="radio" name="bill-pm" value="card"'+(BILL.method==='card'?' checked':'')+'> Банковской картой</label>'
        +'<label><input type="radio" name="bill-pm" value="invoice"'+(BILL.method==='invoice'?' checked':'')+'> По расчётному счету</label></div>'
      +'<div class="bs-h">Ваша подписка</div><div class="bs-sub">'
        + BILL_SUBS.map(function(s){ return '<div'+(s.key===p.key?' class="cur"':'')+'>'+s.text+'</div>'; }).join('')
        + (on?'<div class="cur">+ '+p.optName+' (по тарифу «'+pl.name+'»)</div>':'')
      +'</div>'
      +'<button class="bs-btn" id="bill-pay">Оплатить</button>'
      +'<div class="bs-note">Нажимая кнопку «Оплатить» вы соглашаетесь с <a href="#">условиями использования</a></div>';
  }
  function billRender(){ billRenderPeriods(); billRenderDataOpt(); billRenderCards(); billRenderSide(); }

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
      if(e.target.id==='bill-opt'){ billState.dataOn=!billState.dataOn; billRenderDataOpt(); billRenderCards(); billRenderPeriods(); billRenderSide(); return; }
      if(e.target.id==='bill-pay'){ alert('Переход к оплате (демо)'); }
    });
    pane.addEventListener('change', function(e){
      if(e.target.name==='bill-pm'){ BILL.method=e.target.value; }
    });
  }
  billInit();
