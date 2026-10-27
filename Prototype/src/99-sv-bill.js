
  /* ===== Раздел «Тариф и оплата» =====
     Вкладка «Работа с отзывами» — конфигуратор-wizard (локации → возможности → период),
     «Виджет WA и TG» и «Аналитика» — карточки тарифов + период. Данные демо (цены с 01.11.2026).
     Внедрено: конфигуратор, рекомендованный тариф, годовой период по умолчанию, прозрачное итого,
     пробный 14 дней, оплата в один тап, доверие, адаптив. */
  var BILL = {
    email:'otchetimtera@gmail.com',
    method:'card',
    products:[
      { key:'rev', tab:'Работа с отзывами', mode:'loc', opt:true, rec:2,
        unit:'за 1 месяц', cur:{name:'Базовый', info:'3 филиала', exp:'до 29.05.2027'}, active:1,
        optName:'Данные на картах', optHint:'Обновление данных и управление карточкой',
        tiers:[
          {loc:1,  name:'Стартовый',   m:600,   d:350,   auto:'нет',   del:'нет'},
          {loc:3,  name:'Базовый',     m:1300,  d:750,   auto:'50',    del:'10'},
          {loc:10, name:'Стандартный', m:3600,  d:1900,  auto:'200',   del:'30'},
          {loc:20, name:'Бизнес',      m:7200,  d:3900,  auto:'500',   del:'100'},
          {loc:30, name:'Профи',       m:11900, d:5900,  auto:'1 000', del:'200'},
          {loc:50, name:'Энтерпрайз',  m:29900, d:14900, auto:'5 000', del:'400'}
        ],
        feats:[
          {ic:'📝', t:'Сбор отзывов',           d:'Новые отзывы собираются автоматически',          req:0},
          {ic:'🛡️', t:'Перехват негатива',      d:'Негатив ловится до публикации',                  req:0},
          {ic:'🧩', t:'Виджет на сайт',          d:'Отзывы с фото, конструктор дизайна',             req:0},
          {ic:'🔔', t:'Уведомления',             d:'Новые отзывы в Макс/Telegram/CRM',               req:0},
          {ic:'💬', t:'Ответы на отзывы',        d:'Отвечайте из ЛК на всех площадках',              req:1},
          {ic:'🤖', t:'AI автоответы на отзывы', d:'Моментальные ответы на отзывы',                  req:1, lim:'auto', hl:true},
          {ic:'🗑️', t:'Удаление негатива',       d:'Автоматические жалобы на отзывы',                req:1, lim:'del',  hl:true},
          {ic:'📊', t:'Суммаризация и анализ',   d:'Тональность, AI-теги, сильные и слабые стороны', req:1},
          {ic:'📍', t:'Данные на картах',        d:'Обновление данных и управление карточкой',       req:0, opt:true, optk:'data'},
          {ic:'🧑‍💼', t:'Ведение под ключ',       d:'Наш специалист всё настраивает и ведёт — вы контролируете результат', req:0, opt:true, optk:'mng', pct:1}
        ]},
      { key:'wa', tab:'Виджет WA и TG', mode:'plan', rec:2, baseM:300,
        unit:'за 1 месяц', cur:{name:'Базовый', exp:'до 06.05.2027'}, active:1,
        plans:[
          {name:'Бесплатный', feats:['1 виджет','Каналы (Max, Telegram, WhatsApp)']},
          {name:'Базовый', feats:['3 виджета','Каналы (Max, Telegram, WhatsApp)','Виджет всплывающего окна','Интеграция с Яндекс Метрикой','Гибкая настройка рабочего времени','Скрытие логотипа DailyGrow']},
          {name:'Стандартный', feats:['5 виджетов','Каналы (Max, Telegram, WhatsApp)','Виджет всплывающего окна','Интеграция с Яндекс Метрикой','Гибкая настройка рабочего времени','Всплывающее окно (popup) для сайта','Виджет веб-пуш для сайта','Скрытие логотипа DailyGrow']},
          {name:'Битрикс24 — Сквозная аналитика', feats:['10 виджетов','Каналы (Max, Telegram, WhatsApp)','Виджет всплывающего окна','Интеграция с Яндекс Метрикой','Гибкая настройка рабочего времени','Всплывающее окно (popup) для сайта','Виджет веб-пуш для сайта','Скрытие логотипа DailyGrow','Передача лидов в CRM','Сквозная аналитика']}
        ]},
      { key:'an', tab:'Аналитика и аудит', mode:'plan', rec:1, baseM:600,
        unit:'за 1 месяц', cur:{name:'Базовый', exp:'до 11.03.2027'}, active:0,
        plans:[
          {name:'Базовый', meta:'Визитов в месяц: 10 000', feats:['Аналитика по рекламным каналам','Сравнение с прошлым периодом','Аналитика до продаж (расчёт ДРР)','Отчёт план-факт для руководителя','Аудит качества рекламных кампаний','SEO-Аудит с историей изменений','Экспорт данных в xls/csv','Доступ к API и интеграциям']},
          {name:'Стандартный', meta:'Визитов в месяц: 50 000', feats:['Аналитика по рекламным каналам','Сравнение с прошлым периодом','Аналитика до продаж (расчёт ДРР)','Отчёт план-факт для руководителя','Аудит качества рекламных кампаний','SEO-Аудит с историей изменений','Экспорт данных в xls/csv','Доступ к API и интеграциям']},
          {name:'Сквозная аналитика', meta:'Визитов в месяц: 100 000', feats:['Сквозная аналитика до продаж','Аналитика по рекламным каналам','Сравнение с прошлым периодом','Аналитика до продаж (расчёт ДРР)','Отчёт план-факт для руководителя','Аудит качества рекламных кампаний','SEO-Аудит с историей изменений','Экспорт данных в xls/csv','Доступ к API и интеграциям']}
        ]}
    ]
  };
  /* периоды: годовой по умолчанию (idx 0), затем 3 месяца, затем 1 месяц */
  var PERS = [ ['1 год',12,0.20,'−20%'], ['3 месяца',3,0.10,'−10%'], ['1 месяц',1,0,''] ];
  var REC_LABEL = { rev:'Выбор сетей', wa:'Оптимально', an:'Оптимально' };

  var billCss=''
    +'#p-bill{--b:#1d5bd4;--b6:#1749ab;--bw:#eff4ff;--bbd:#c7d2fe;--r:16px;--r2:12px;--ln:#e8e9ef;--ln2:#eef0f5;--ik:#1a1a2e;--ik2:#374151;--ik3:#6b7280;--ik4:#9ca3af;--ok:#16a34a;--okbg:#e9f7ef;--okbd:#bfe6cd;--warn:#e8833a;--warnbg:#fdf2e7;--warnbd:#f6d9bd;--sh:0 1px 2px rgba(20,30,60,.04)}'
    +'#p-bill .h1{color:var(--ik)}#p-bill .page-head .sub{color:var(--ik3)}'
    +'#p-bill .subtabs{display:flex;gap:24px;border-bottom:1px solid var(--ln);margin-bottom:20px;flex-wrap:wrap}'
    +'#p-bill .subtab{border:0;background:transparent;font:inherit;font-weight:600;font-size:14px;color:var(--ik3);padding:0 2px 13px;cursor:pointer;border-bottom:2px solid transparent;margin-bottom:-1px;transition:color .15s}'
    +'#p-bill .subtab:hover{color:var(--ik2)}#p-bill .subtab.on{color:var(--b);border-bottom-color:var(--b)}'
    +'#p-bill .bill-wrap{display:grid;grid-template-columns:1fr 340px;gap:20px;align-items:stretch}'
    +'#p-bill .bill-main{display:flex;flex-direction:column;gap:14px}'
    /* шаги */
    +'#p-bill .bstep{background:#fff;border:1px solid var(--ln);border-radius:var(--r);padding:20px;box-shadow:var(--sh)}'
    +'#p-bill .bsh{display:flex;align-items:center;gap:12px;margin-bottom:15px}'
    +'#p-bill .bsn{width:27px;height:27px;flex:0 0 auto;border-radius:50%;background:var(--bw);color:var(--b);font-weight:800;font-size:13px;display:flex;align-items:center;justify-content:center;border:1px solid var(--bbd)}'
    +'#p-bill .bst{font-size:16px;font-weight:800;letter-spacing:-.01em}'
    +'#p-bill .bshint{margin-left:auto;font-size:12px;color:var(--ik4)}'
    /* локации */
    +'#p-bill .locs{display:flex;flex-wrap:wrap;gap:10px}'
    +'#p-bill .loc{min-width:54px;height:48px;border:1px solid var(--ln);background:#fff;border-radius:var(--r2);font:inherit;font-weight:700;font-size:15px;color:var(--ik2);cursor:pointer;display:flex;align-items:center;justify-content:center;flex-direction:column;line-height:1;padding:0 12px;position:relative;transition:.13s}'
    +'#p-bill .loc small{font-size:10px;font-weight:600;color:var(--ik4);margin-top:3px}'
    +'#p-bill .loc:hover{border-color:var(--bbd)}'
    +'#p-bill .loc.on{border-color:var(--b);background:var(--bw);color:var(--b);box-shadow:0 0 0 1px var(--b)}#p-bill .loc.on small{color:var(--b)}'
    +'#p-bill .loc .recb{position:absolute;top:-9px;left:50%;transform:translateX(-50%);white-space:nowrap;font-size:9.5px;font-weight:800;color:#fff;background:var(--b);border-radius:20px;padding:1px 7px}'
    +'#p-bill .tierline{margin-top:13px;font-size:13px;color:var(--ik3)}#p-bill .tierline b{color:var(--ik)}'
    /* матрица возможностей */
    +'#p-bill .feats{display:grid;grid-template-columns:repeat(3,1fr);gap:12px}'
    +'#p-bill .feat{border:1px solid var(--ln);border-radius:var(--r2);padding:14px;background:#fafbfc;position:relative;transition:.13s}'
    +'#p-bill .feat.on{background:var(--okbg);border-color:var(--okbd)}#p-bill .feat.soon{background:var(--warnbg);border-color:var(--warnbd)}'
    +'#p-bill .feat[data-feat]{cursor:pointer}'
    +'#p-bill .feat.add{background:#fff;border-style:dashed;border-color:var(--bbd)}#p-bill .feat.add:hover{background:var(--bw)}'
    +'#p-bill .fchip.add{background:var(--bw);color:var(--b);border:1px solid var(--bbd)}'
    +'#p-bill .fhint{font-size:11px;color:var(--b);font-weight:700;margin-top:6px}'
    +'#p-bill .flim{font-size:11.5px;color:var(--ik2);font-weight:700;margin-top:6px;background:#fff;border:1px solid var(--ln);border-radius:7px;padding:2px 8px;display:inline-block}'
    +'#p-bill .fprice{font-size:12.5px;color:var(--b);font-weight:800;margin-top:6px}'
    /* ключевые функции — отличаются лимитом по тарифу, выделяем */
    +'#p-bill .feat.hl{border-color:var(--bbd);background:#fff;box-shadow:0 0 0 1px var(--bbd) inset}'
    +'#p-bill .feat.hl.on{background:var(--okbg);border-color:var(--okbd);box-shadow:0 0 0 1px var(--okbd) inset}'
    +'#p-bill .feat.hl::before{content:"⚡ Лимит зависит от тарифа";position:absolute;left:14px;bottom:-9px;font-size:9.5px;font-weight:800;color:var(--b);background:#fff;border:1px solid var(--bbd);border-radius:20px;padding:1px 8px;white-space:nowrap}'
    +'#p-bill .feat.hl .flim{color:var(--b);border-color:var(--bbd);background:var(--bw)}'
    +'#p-bill .tierup{display:block;margin-top:5px;font-size:12px;color:var(--warn);font-weight:600}'
    +'#p-bill .feat .fi{font-size:19px;margin-bottom:8px;display:block}'
    +'#p-bill .feat .ft{font-size:13.5px;font-weight:700;color:var(--ik);margin-bottom:3px}'
    +'#p-bill .feat .fd{font-size:11.5px;color:var(--ik3);line-height:1.4}'
    +'#p-bill .feat.locked .ft,#p-bill .feat.locked .fd{color:var(--ik4)}#p-bill .feat.locked .fi{filter:grayscale(1);opacity:.5}'
    +'#p-bill .fchip{position:absolute;top:12px;right:12px;font-size:10.5px;font-weight:700;border-radius:20px;padding:2px 9px}'
    +'#p-bill .fchip.ok{background:var(--ok);color:#fff}#p-bill .fchip.lock{background:#e9ebf0;color:var(--ik3)}#p-bill .fchip.soon{background:var(--warn);color:#fff}'
    /* опция «Данные» */
    +'#p-bill .optrow{display:flex;align-items:center;gap:14px;border:1px solid var(--bbd);background:var(--bw);border-radius:var(--r2);padding:14px 16px;margin-top:14px}'
    +'#p-bill .optrow .oi{width:36px;height:36px;border-radius:10px;background:#fff;border:1px solid var(--bbd);display:flex;align-items:center;justify-content:center;flex:0 0 auto}'
    +'#p-bill .optrow .oi svg{width:19px;height:19px;stroke:var(--b);fill:none;stroke-width:2}'
    +'#p-bill .optrow .om{flex:1}#p-bill .optrow .ot{font-size:14px;font-weight:700}#p-bill .optrow .os{font-size:12px;color:var(--ik3);margin-top:2px}'
    +'#p-bill .optrow .op{font-size:14px;font-weight:800;color:var(--b);margin-right:4px;white-space:nowrap}'
    +'#p-bill .sw{flex:0 0 auto;width:44px;height:26px;border-radius:20px;background:#cbd2df;position:relative;cursor:pointer;border:0;transition:.15s}'
    +'#p-bill .sw::after{content:"";position:absolute;top:3px;left:3px;width:20px;height:20px;border-radius:50%;background:#fff;box-shadow:0 1px 2px rgba(0,0,0,.2);transition:.15s}'
    +'#p-bill .sw.on{background:var(--b)}#p-bill .sw.on::after{left:21px}'
    /* период */
    +'#p-bill .pers{display:grid;grid-template-columns:repeat(3,1fr);gap:12px}'
    +'#p-bill .per{border:1px solid var(--ln);background:#fff;border-radius:var(--r2);padding:15px 16px;cursor:pointer;position:relative;transition:.13s}'
    +'#p-bill .per:hover{border-color:var(--bbd)}#p-bill .per.on{border-color:var(--b);background:var(--bw);box-shadow:0 0 0 1px var(--b)}'
    +'#p-bill .per .pt{font-size:13px;font-weight:700;color:var(--ik2);margin-bottom:8px;display:flex;align-items:center;gap:8px}'
    +'#p-bill .per .pdisc{font-size:11px;font-weight:800;color:#fff;background:var(--b);border-radius:20px;padding:1px 8px}'
    +'#p-bill .per .pv{font-size:19px;font-weight:800;letter-spacing:-.02em}#p-bill .per .pu{font-size:12px;color:var(--ik3);font-weight:600}'
    +'#p-bill .per .pold{font-size:12px;color:var(--ik4);text-decoration:line-through;margin-top:3px}'
    /* карточки тарифов (plan-режим) */
    +'#p-bill .tplans{display:grid;grid-template-columns:repeat(3,1fr);gap:12px}'
    +'#p-bill .tplan{border:1px solid var(--ln);border-radius:var(--r2);padding:16px;background:#fff;cursor:pointer;position:relative;box-shadow:var(--sh);transition:.13s;display:flex;flex-direction:column}'
    +'#p-bill .tplan:hover{border-color:var(--bbd)}#p-bill .tplan.on{border-color:var(--b);box-shadow:0 0 0 1px var(--b)}'
    +'#p-bill .tplan .recb{position:absolute;top:-9px;left:16px;font-size:10px;font-weight:800;color:#fff;background:var(--b);border-radius:20px;padding:2px 9px}'
    +'#p-bill .tplan .tn{font-size:15px;font-weight:800;color:var(--ik);margin-bottom:8px;padding-right:20px;letter-spacing:-.01em}'
    +'#p-bill .tplan .pdot{position:absolute;top:16px;right:15px;width:16px;height:16px;border-radius:50%;border:2px solid #d1d5db}'
    +'#p-bill .tplan.on .pdot{border-color:var(--b);background:var(--b);box-shadow:inset 0 0 0 3px #fff}'
    +'#p-bill .tplan .meta{font-size:12.5px;color:var(--ik2);font-weight:600;margin-bottom:10px;padding-bottom:10px;border-bottom:1px solid var(--ln)}'
    +'#p-bill .tplan ul{list-style:none;margin:0;padding:0;flex:1}'
    +'#p-bill .tplan li{font-size:12px;color:var(--ik2);line-height:1.45;padding-left:19px;position:relative;margin-bottom:5px}'
    +'#p-bill .tplan li::before{content:"";position:absolute;left:0;top:4px;width:13px;height:13px;background:var(--bw);border-radius:50%}'
    +'#p-bill .tplan li::after{content:"";position:absolute;left:4px;top:7px;width:4px;height:7px;border:solid var(--b);border-width:0 2px 2px 0;transform:rotate(45deg)}'
    /* ---- правая панель ---- */
    +'#p-bill .bill-proj{margin-bottom:16px}'
    +'#p-bill .bill-proj select{height:38px;min-width:230px;border:1px solid #d1d5db;border-radius:10px;padding:0 38px 0 14px;font:inherit;font-size:14px;font-weight:600;color:var(--ik2);cursor:pointer;appearance:none;-webkit-appearance:none;background:#fff url("data:image/svg+xml;utf8,<svg xmlns=\'http://www.w3.org/2000/svg\' width=\'16\' height=\'16\' fill=\'none\' stroke=\'%236b7280\' stroke-width=\'2\'><path d=\'M4 6l4 4 4-4\'/></svg>") no-repeat right 12px center}'
    +'#p-bill .side{align-self:stretch;display:flex;flex-direction:column;gap:14px;background:#fff;border:1px solid var(--ln);border-radius:18px;padding:14px;box-shadow:var(--sh)}'
    +'#p-bill .bs-cur{border-radius:14px;padding:17px 19px;color:#fff;background:linear-gradient(120deg,#1d5bd4,#3f7ae6);box-shadow:0 8px 24px rgba(29,91,212,.25);overflow:hidden}'
    +'#p-bill .bs-cur .cr{display:flex;justify-content:space-between;align-items:baseline;font-size:12px;opacity:.9}'
    +'#p-bill .bs-cur .cn{font-size:21px;font-weight:800;margin:4px 0;letter-spacing:-.01em}'
    +'#p-bill .bs-cur .cb{display:flex;justify-content:space-between;font-size:12px;opacity:.9}'
    +'#p-bill .order{background:transparent;border:0;border-radius:0;padding:0 5px 4px;box-shadow:none}'
    +'#p-bill .order h3{font-size:12px;font-weight:700;color:var(--ik3);text-transform:uppercase;letter-spacing:.04em;margin-bottom:11px}'
    +'#p-bill .orow{display:flex;justify-content:space-between;font-size:13.5px;padding:7px 0;color:var(--ik2)}#p-bill .orow b{color:var(--ik);font-weight:700}#p-bill .orow+.orow{border-top:1px solid var(--ln2)}'
    +'#p-bill .promo{display:flex;gap:8px;margin:13px 0}'
    +'#p-bill .promo input{flex:1;border:1px solid var(--ln);background:#fafbfc;border-radius:10px;padding:10px 12px;font:inherit;font-size:13px;color:var(--ik)}#p-bill .promo input:focus{outline:none;border-color:var(--b);background:#fff}'
    +'#p-bill .promo button{width:40px;flex:0 0 auto;background:var(--bw);color:var(--b);border:1px solid var(--bbd);border-radius:10px;font-size:16px;cursor:pointer}'
    +'#p-bill .calc{border-top:1px solid var(--ln);padding-top:12px}'
    +'#p-bill .cl{display:flex;justify-content:space-between;font-size:13px;color:var(--ik2);margin-bottom:6px}#p-bill .cl .g{color:var(--ok);font-weight:700}'
    +'#p-bill .total{display:flex;justify-content:space-between;align-items:baseline;border-top:1px solid var(--ln);margin-top:6px;padding-top:12px}'
    +'#p-bill .total .tl{font-size:16px;font-weight:800}#p-bill .total .tv{font-size:23px;font-weight:800;color:var(--b);letter-spacing:-.02em}'
    +'#p-bill .allin{font-size:11px;color:var(--ik4);margin-top:7px;line-height:1.45}'
    +'#p-bill .bs-trial{display:flex;gap:9px;align-items:flex-start;background:var(--okbg);border:1px solid var(--okbd);border-radius:11px;padding:11px 13px;margin-top:14px;font-size:12px;color:#146c3a;line-height:1.4}'
    +'#p-bill .bs-trial b{color:#0f5a30}'
    +'#p-bill .pay-h{font-size:12px;font-weight:700;color:var(--ik3);text-transform:uppercase;letter-spacing:.04em;margin:15px 0 8px}'
    +'#p-bill .pm{display:flex;gap:8px}'
    +'#p-bill .pm button{flex:1;border:1px solid var(--ln);background:#fff;border-radius:10px;padding:10px;font:inherit;font-size:13px;font-weight:600;color:var(--ik2);cursor:pointer}'
    +'#p-bill .pm button.on{border-color:var(--b);color:var(--b);background:var(--bw);font-weight:700}'
    +'#p-bill .bs-exp{display:flex;flex-wrap:wrap;gap:6px;margin-top:9px}'
    +'#p-bill .bs-exp span{font-size:10.5px;font-weight:600;color:var(--ik3);background:#f4f6fa;border:1px solid var(--ln2);border-radius:7px;padding:3px 8px}'
    +'#p-bill .paybtn{width:100%;border:0;background:var(--b);color:#fff;font:inherit;font-weight:800;font-size:15px;padding:13px;border-radius:12px;cursor:pointer;margin-top:15px;transition:.15s}#p-bill .paybtn:hover{background:var(--b6)}'
    +'#p-bill .trybtn{display:block;width:100%;text-align:center;background:none;border:0;color:var(--b);font:inherit;font-weight:700;font-size:13px;cursor:pointer;margin-top:9px}'
    +'#p-bill .reassure{font-size:11px;color:var(--ik4);text-align:center;margin-top:9px;line-height:1.5}'
    +'#p-bill .bs-offer{margin-top:12px;padding-top:12px;border-top:1px solid var(--ln2);font-size:11px;color:var(--ik4);text-align:center;line-height:1.5}'
    +'#p-bill .bs-offer a{color:var(--b)}'
    +'@media(max-width:1060px){#p-bill .bill-wrap{grid-template-columns:1fr}#p-bill .side{position:static}}'
    +'@media(max-width:680px){#p-bill .feats,#p-bill .pers,#p-bill .tplans{grid-template-columns:1fr}}';
  var bst=document.createElement('style');bst.textContent=billCss;document.head.appendChild(bst);

  function rub(n){ return n.toLocaleString('ru-RU')+' ₽'; }
  /* состояние */
  var billState={ pi:0, pm:'card', promo:0, promoName:'' };
  BILL.products.forEach(function(p){ p._per=0; p._loc=(p.active||0); p._plan=(p.active||0); p._opts={data:false,mng:false}; p._want=[]; });

  function P(){ return BILL.products[billState.pi]; }
  /* подходящий тариф = максимум из выбранных локаций и requirement выбранных функций */
  function effTier(p){
    var m=p._loc||0;
    for(var i=0;i<p.feats.length;i++){ var f=p.feats[i]; if(f.soon) continue; var sel=f.opt?p._opts[f.optk]:p._want[i]; if(sel) m=Math.max(m, f.req); }
    return m;
  }
  function sel(p){ return p.mode==='loc' ? p.tiers[effTier(p)] : null; }
  /* цена опции-плитки за месяц для тарифа t */
  function optPrice(f,t){ return f.pct ? Math.round(t.m*f.pct) : t.d; }
  function monthly(p){ /* помесячная база с учётом опций */
    if(p.mode==='loc'){ var t=p.tiers[effTier(p)], add=0; p.feats.forEach(function(f){ if(f.opt && p._opts[f.optk]) add+=optPrice(f,t); }); return t.m+add; }
    return p.baseM||0;
  }

  function renderTabs(){
    document.getElementById('bill-tabs').innerHTML = BILL.products.map(function(p,i){
      return '<button class="subtab'+(i===billState.pi?' on':'')+'" data-bp="'+i+'">'+p.tab+'</button>';
    }).join('');
  }

  /* ---------- левая часть ---------- */
  function stepHead(n,t,hint){ return '<div class="bsh"><div class="bsn">'+n+'</div><div class="bst">'+t+'</div><div class="bshint">'+hint+'</div></div>'; }

  function bodyLoc(p){
    var eff=effTier(p), t=p.tiers[eff];
    var locs = p.tiers.map(function(ti,i){
      return '<button class="loc'+(i===p._loc?' on':'')+'" data-loc="'+i+'">'
        + ti.loc+'<small>'+(ti.loc===1?'филиал':'филиалов')+'</small></button>';
    }).join('');
    var tierline='Тариф: <b>'+t.name+'</b> · '+t.loc+' '+(t.loc===1?'филиал':'филиалов')+' · автоответы ИИ: <b>'+t.auto+'</b> · удаление негатива: <b>'+t.del+'</b> / мес';
    var feats = p.feats.map(function(f,i){
      if(f.soon) return '<div class="feat soon"><span class="fchip soon">Скоро</span><span class="fi">'+f.ic+'</span><div class="ft">'+f.t+'</div><div class="fd">'+f.d+'</div></div>';
      var base = f.req<=p._loc && !f.opt;    // входит в выбранный пакет филиалов (платная опция — не автоматически)
      var on   = f.opt ? p._opts[f.optk] : (f.req<=eff);
      var cls = base ? 'feat on' : (on ? 'feat on sel' : 'feat add');
      if(f.hl) cls += ' hl';
      var chip = base ? '<span class="fchip ok">Включён</span>'
               : on   ? '<span class="fchip ok">Выбрано</span>'
                      : '<span class="fchip add">+ Добавить</span>';
      var limline = (f.lim && on) ? '<div class="flim">до '+t[f.lim]+' / мес</div>' : '';
      var priceline = f.opt ? '<div class="fprice">+ '+rub(optPrice(f,t))+' / мес</div>' : '';
      var hint = (f.req>eff) ? '<div class="fhint">↑ тариф «'+p.tiers[f.req].name+'»</div>' : '';
      var attr = base ? '' : ' data-feat="'+i+'"';
      return '<div class="'+cls+'"'+attr+'>'+chip+'<span class="fi">'+f.ic+'</span><div class="ft">'+f.t+'</div><div class="fd">'+f.d+'</div>'+limline+priceline+hint+'</div>';
    }).join('');
    return '<div class="bstep">'+stepHead(1,'Количество филиалов','')+'<div class="locs">'+locs+'</div><div class="tierline">'+tierline+'</div></div>'
      + '<div class="bstep">'+stepHead(2,'Возможности тарифа','Отметьте нужные — подберём тариф')+'<div class="feats">'+feats+'</div></div>'
      + '<div class="bstep">'+stepHead(3,'Период оплаты','Чем дольше — тем выгоднее')+'<div class="pers" id="bill-pers"></div></div>';
  }

  function bodyPlan(p){
    var cards = p.plans.map(function(pl,i){
      var h='<div class="tplan'+(i===p._plan?' on':'')+'" data-plan="'+i+'">'+(i===p.rec?'<span class="recb">'+REC_LABEL[p.key]+'</span>':'')+'<span class="pdot"></span>';
      h+='<div class="tn">'+pl.name+'</div>';
      if(pl.meta) h+='<div class="meta">'+pl.meta+'</div>';
      h+='<ul>'+pl.feats.map(function(f){return '<li>'+f+'</li>';}).join('')+'</ul>';
      return h+'</div>';
    }).join('');
    return '<div class="bstep">'+stepHead(1,'Выберите тариф','Что входит в ваш тариф')+'<div class="tplans">'+cards+'</div></div>'
      + '<div class="bstep">'+stepHead(2,'Период оплаты','Чем дольше — тем выгоднее')+'<div class="pers" id="bill-pers"></div></div>';
  }

  function renderBody(){
    var p=P();
    document.getElementById('bill-main').innerHTML = p.mode==='loc' ? bodyLoc(p) : bodyPlan(p);
    renderPers();
  }
  function renderPers(){
    var p=P(), base=monthly(p), el=document.getElementById('bill-pers'); if(!el)return;
    el.innerHTML = PERS.map(function(pr,i){
      var eff=Math.round(base*(1-pr[2]));
      return '<div class="per'+(i===p._per?' on':'')+'" data-per="'+i+'">'
        +'<div class="pt">'+pr[0]+(pr[3]?'<span class="pdisc">'+pr[3]+'</span>':'')+'</div>'
        +'<div><span class="pv">'+rub(eff)+'</span> <span class="pu">в месяц</span></div>'
        +(pr[2]?'<div class="pold">'+rub(base)+' / мес</div>':'')+'</div>';
    }).join('');
  }

  /* ---------- правая панель ---------- */
  function renderSide(){
    var p=P(), per=PERS[p._per], months=per[1];
    var tier = p.mode==='loc' ? p.tiers[effTier(p)] : null;
    var name = tier ? tier.name : p.plans[p._plan].name;
    var baseUnit = tier ? tier.m : (p.baseM||0);
    var extraRows = [], extraUnit = 0;
    if(tier) p.feats.forEach(function(f){ if(f.opt && p._opts[f.optk]){ var u=optPrice(f,tier); extraUnit+=u; extraRows.push([f.t,u]); } });
    var gross = (baseUnit+extraUnit)*months;
    var discPct = per[2] + billState.promo;
    var discVal = Math.round(gross*discPct);
    var total = gross - discVal;

    var cur = '<div class="bs-cur"><div class="cr"><span>Текущий тариф</span><span>'+p.cur.exp+'</span></div>'
      +'<div class="cn">'+p.cur.name+'</div><div class="cb"><span>Активен</span><span>'+(p.cur.info||'')+'</span></div></div>';

    var calc = '<div class="cl"><span>'+name+(tier?', '+tier.loc+' фил.':'')+' × '+per[0]+'</span><span>'+rub(baseUnit*months)+'</span></div>';
    extraRows.forEach(function(r){ calc += '<div class="cl"><span>+ '+r[0]+' × '+per[0]+'</span><span>'+rub(r[1]*months)+'</span></div>'; });
    if(discVal>0) calc += '<div class="cl"><span>Скидка '+Math.round(discPct*100)+'%'+(billState.promo?' (промокод)':'')+'</span><span class="g">− '+rub(discVal)+'</span></div>';

    document.getElementById('bill-side').innerHTML = cur
      + '<div class="order"><h3>Выбранный тариф</h3>'
        + '<div class="orow"><span>Тариф</span><b>'+name+'</b></div>'
        + (tier?'<div class="orow"><span>Пакет филиалов</span><b>'+tier.loc+' фил.</b></div>':'')
        + '<div class="orow"><span>Период</span><b>'+per[0]+'</b></div>'
        + '<div class="calc" style="margin-top:13px">'+calc+'</div>'
        + '<div class="total"><span class="tl">Итого</span><span class="tv">'+rub(total)+'</span></div>'
        + '<div class="pay-h">Способ оплаты</div>'
        + '<div class="pm"><button class="'+(billState.pm==='card'?'on':'')+'" data-pm="card">Карта или СБП</button><button class="'+(billState.pm==='inv'?'on':'')+'" data-pm="inv">По счёту</button></div>'
        + '<button class="paybtn" id="bill-pay">Оплатить '+rub(total)+'</button>'
        + '<div class="bs-offer">Нажимая кнопку «Оплатить» вы соглашаетесь с <a href="https://dailygrow.ru/oferta.pdf/" target="_blank" rel="noopener">условиями использования</a></div>'
      + '</div>';
  }

  function renderAll(){ renderTabs(); renderBody(); renderSide(); }

  var billWired=false;
  function billInit(){
    var pane=document.getElementById('p-bill'); if(!pane||billWired)return; billWired=true;
    renderAll();
    pane.addEventListener('click', function(e){
      var tb=e.target.closest('[data-bp]'); if(tb){ billState.pi=+tb.getAttribute('data-bp'); billState.promo=0; billState.promoName=''; renderAll(); return; }
      var lc=e.target.closest('[data-loc]'); if(lc){ P()._loc=+lc.getAttribute('data-loc'); renderBody(); renderSide(); return; }
      var ft=e.target.closest('[data-feat]'); if(ft){ var pp=P(), fi=+ft.getAttribute('data-feat'), ff=pp.feats[fi]; if(ff.opt){ pp._opts[ff.optk]=!pp._opts[ff.optk]; } else { pp._want[fi]=!pp._want[fi]; } renderBody(); renderSide(); return; }
      var pc=e.target.closest('[data-plan]'); if(pc){ P()._plan=+pc.getAttribute('data-plan'); renderBody(); renderSide(); return; }
      var pr=e.target.closest('[data-per]'); if(pr){ P()._per=+pr.getAttribute('data-per'); renderPers(); renderSide(); return; }
      var pm=e.target.closest('[data-pm]'); if(pm){ billState.pm=pm.getAttribute('data-pm'); renderSide(); return; }
      if(e.target.id==='bill-pay'){ alert('Переход к оплате (демо)'); return; }
    });
  }
  billInit();
