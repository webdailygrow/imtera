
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
          {loc:1,  name:'Стартовый',   m:600,   d:350,   auto:'нет',   del:'нет', img:'tier0.jpg'},
          {loc:3,  name:'Базовый',     m:1300,  d:750,   auto:'50',    del:'10',  img:'tier1.jpg'},
          {loc:10, name:'Стандартный', m:3600,  d:1900,  auto:'200',   del:'30',  img:'tier2.jpg'},
          {loc:20, name:'Бизнес',      m:7200,  d:3900,  auto:'500',   del:'100', img:'tier3.jpg'},
          {loc:30, name:'Профи',       m:11900, d:5900,  auto:'1 000', del:'200', img:'tier4.jpg'},
          {loc:50, name:'Энтерпрайз',  m:29900, d:14900, auto:'5 000', del:'400', img:'tier5.jpg'}
        ],
        feats:[
          {ic:'collect.png',   t:'Сбор отзывов',           d:'Новые отзывы собираются автоматически со всех площадок',    req:0},
          {ic:'intercept.png', t:'Перехват негатива',      d:'Негативные отзывы попадают в работу до публикации',        req:0},
          {ic:'widget.png',    t:'Виджет на сайт',          d:'Отзывы с фото, конструктор дизайна и гибкая настройка',     req:0},
          {ic:'notify.png',    t:'Уведомления',             d:'Новые отзывы в Telegram, на почту и в CRM',                req:0},
          {ic:'reply.png',     t:'Ответы на отзывы',        d:'Работа с отзывами из единого интерфейса',                  req:1},
          {ic:'ai.png',        t:'AI автоответы на отзывы', d:'Моментальные ответы на отзывы',                            req:1, lim:'auto', hl:true},
          {ic:'delete.png',    t:'Удаление негатива',       d:'Автоматические жалобы на отзывы и сопровождение до удаления', req:1, lim:'del',  hl:true},
          {ic:'summary.png',   t:'Суммаризация и анализ',   d:'Тональность, AI-теги, сильные и слабые стороны',           req:1},
          {ic:'mapdata.png',   t:'Данные на картах',        d:'Обновление информации о филиалах и управление карточкой',   req:0, opt:true, optk:'data'}
        ],
        managed:{ photo:'managed.jpg', t:'Ведение под ключ', d:'Наш специалист всё настраивает и ведёт — вы контролируете результат',
          list:['Полная настройка','Ежедневный мониторинг','Ответы и работа с негативом','Ежемесячный отчёт'], pct:1 }
      },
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
  /* периоды слева направо: 1 месяц → 3 месяца → 1 год (годовой выгоднее, выбран по умолчанию) */
  var PERS = [ ['1 месяц',1,0,''], ['3 месяца',3,0.10,'−10%'], ['1 год',12,0.20,'−20%'] ];
  var PER_DEF = 2; /* индекс годового — по умолчанию */
  var REC_LABEL = { rev:'Выбор сетей', wa:'Оптимально', an:'Оптимально' };

  var billCss=''
    +'#p-bill{--b:#1d5bd4;--b6:#1749ab;--bw:#eff4ff;--bbd:#c7d2fe;--r:16px;--r2:12px;--ln:#e8e9ef;--ln2:#eef0f5;--ik:#1a1a2e;--ik2:#374151;--ik3:#6b7280;--ik4:#9ca3af;--ok:#16a34a;--okbg:#e9f7ef;--okbd:#bfe6cd;--warn:#e8833a;--warnbg:#fdf2e7;--warnbd:#f6d9bd;--sh:0 1px 2px rgba(20,30,60,.04)}'
    +'#p-bill .h1{color:var(--ik)}#p-bill .page-head .sub{color:var(--ik3)}'
    +'#p-bill .subtabs{display:flex;gap:24px;border-bottom:1px solid var(--ln);margin-bottom:20px;flex-wrap:wrap}'
    +'#p-bill .subtab{border:0;background:transparent;font:inherit;font-weight:600;font-size:14px;color:var(--ik3);padding:0 2px 13px;cursor:pointer;border-bottom:2px solid transparent;margin-bottom:-1px;transition:color .15s}'
    +'#p-bill .subtab:hover{color:var(--ik2)}#p-bill .subtab.on{color:var(--b);border-bottom-color:var(--b)}'
    +'#p-bill .bill-wrap{display:grid;grid-template-columns:minmax(0,1fr) 340px;gap:20px;align-items:stretch}'
    +'#p-bill .bill-main{display:flex;flex-direction:column;gap:14px}'
    /* шаги */
    +'#p-bill .bstep{background:#fff;border:1px solid var(--ln);border-radius:var(--r);padding:20px;box-shadow:var(--sh)}'
    +'#p-bill .bsh{display:flex;align-items:center;gap:12px;margin-bottom:15px}'
    +'#p-bill .bsn{width:27px;height:27px;flex:0 0 auto;border-radius:50%;background:var(--bw);color:var(--b);font-weight:800;font-size:13px;display:flex;align-items:center;justify-content:center;border:1px solid var(--bbd)}'
    +'#p-bill .bst{font-size:16px;font-weight:800;letter-spacing:-.01em}'
    +'#p-bill .bshint{margin-left:auto;font-size:12px;color:var(--ik4)}'
    /* локации */
    +'#p-bill .locs{display:grid;grid-template-columns:repeat(6,1fr);gap:12px}'
    +'#p-bill .loc{height:62px;border:1px solid var(--ln);background:#fff;border-radius:var(--r2);font:inherit;font-weight:800;font-size:19px;color:var(--ik2);cursor:pointer;display:flex;align-items:center;justify-content:center;flex-direction:column;line-height:1;padding:0 10px;position:relative;transition:.13s}'
    +'#p-bill .loc small{font-size:11px;font-weight:600;color:var(--ik4);margin-top:5px}'
    +'@media(max-width:560px){#p-bill .locs{grid-template-columns:repeat(3,1fr)}}'
    +'#p-bill .loc:hover{border-color:var(--bbd)}'
    +'#p-bill .loc.on{border-color:var(--b);background:var(--bw);color:var(--b);box-shadow:0 0 0 1px var(--b)}#p-bill .loc.on small{color:var(--b)}'
    +'#p-bill .loc .recb{position:absolute;top:-9px;left:50%;transform:translateX(-50%);white-space:nowrap;font-size:9.5px;font-weight:800;color:#fff;background:var(--b);border-radius:20px;padding:1px 7px}'
    +'#p-bill .bsub{font-size:13px;color:var(--ik3);margin:-8px 0 15px;line-height:1.45}'
    +'#p-bill .tierline{display:flex;align-items:center;gap:9px;margin-top:14px;font-size:13px;color:var(--ik2);background:var(--bw);border:1px solid var(--bbd);border-radius:11px;padding:11px 14px;line-height:1.4}#p-bill .tierline b{color:var(--ik);font-weight:800}'
    +'#p-bill .tierline .ti-ic{flex:0 0 auto;color:var(--b)}#p-bill .tierline .ti-ic svg{width:17px;height:17px;display:block}'
    /* матрица возможностей */
    +'#p-bill .feats{display:grid;grid-template-columns:repeat(3,1fr);gap:12px}'
    +'#p-bill .feat{display:flex;gap:13px;border:1px solid var(--ln);border-radius:var(--r2);padding:16px;background:#fff;position:relative;transition:.13s}'
    +'#p-bill .feat.on{background:#f3f9f5;border-color:var(--okbd)}#p-bill .feat.soon{background:var(--warnbg);border-color:var(--warnbd)}'
    +'#p-bill .feat[data-feat]{cursor:pointer}'
    +'#p-bill .feat.add{background:#fff;border-color:var(--ln)}#p-bill .feat.add:hover{border-color:var(--bbd);background:#fbfcff}'
    /* иконка-плитка */
    +'#p-bill .fic{width:50px;height:50px;flex:0 0 auto;border-radius:13px;background:var(--bw);display:flex;align-items:center;justify-content:center;overflow:hidden}'
    +'#p-bill .fic img{width:42px;height:42px;object-fit:contain;display:block}'
    +'#p-bill .feat.on .fic{background:#e7f5ec}'
    +'#p-bill .fbody{flex:1;min-width:0}'
    +'#p-bill .feat .ft{font-size:14px;font-weight:800;color:var(--ik);margin-bottom:4px;letter-spacing:-.01em;padding-right:84px;min-height:19px}'
    +'#p-bill .feat .fd{font-size:12px;color:var(--ik3);line-height:1.4}'
    +'#p-bill .fhint{font-size:11px;color:var(--b);font-weight:700;margin-top:7px}'
    +'#p-bill .flim{font-size:11.5px;color:var(--ik2);font-weight:800;margin-top:8px;background:#fff;border:1px solid var(--ln);border-radius:7px;padding:3px 9px;display:inline-block}'
    +'#p-bill .fprice{font-size:13.5px;color:var(--b);font-weight:800;margin-top:9px}'
    /* ключевые функции — лимит зависит от тарифа */
    +'#p-bill .feat.hl{border-color:var(--bbd)}#p-bill .feat.hl .fic{background:var(--bw)}'
    +'#p-bill .feat.hl .flim{color:var(--b);border-color:var(--bbd);background:var(--bw)}'
    +'#p-bill .fchip{position:absolute;top:14px;right:14px;font-size:10.5px;font-weight:800;border-radius:20px;padding:3px 10px}'
    +'#p-bill .fchip.ok{background:var(--ok);color:#fff}#p-bill .fchip.add{background:var(--bw);color:var(--b);border:1px solid var(--bbd)}#p-bill .fchip.soon{background:var(--warn);color:#fff}'
    /* переключатель (iOS) */
    +'#p-bill .sw{position:absolute;top:14px;right:14px;width:46px;height:27px;border-radius:20px;background:#d2d8e2;cursor:pointer;border:0;transition:.15s}'
    +'#p-bill .sw::after{content:"";position:absolute;top:3px;left:3px;width:21px;height:21px;border-radius:50%;background:#fff;box-shadow:0 1px 3px rgba(0,0,0,.25);transition:.15s}'
    +'#p-bill .sw.on{background:var(--b)}#p-bill .sw.on::after{left:22px}'
    /* широкая карточка «Ведение под ключ» */
    +'#p-bill .mng{display:flex;align-items:center;gap:18px;border:1px solid var(--ln);border-radius:var(--r2);padding:16px 18px;background:#fff;position:relative;margin-top:2px;cursor:pointer;transition:.13s}'
    +'#p-bill .mng.on{background:#f3f9f5;border-color:var(--okbd)}#p-bill .mng:hover{border-color:var(--bbd)}'
    +'#p-bill .mng .mphoto{width:54px;height:54px;flex:0 0 auto;border-radius:14px;overflow:hidden;box-shadow:var(--sh)}'
    +'#p-bill .mng .mphoto img{width:100%;height:100%;object-fit:cover;display:block}'
    +'#p-bill .mng .mhead{flex:0 0 32%;min-width:0}'
    +'#p-bill .mng .ft{font-size:15px;font-weight:800;color:var(--ik);margin-bottom:4px}'
    +'#p-bill .mng .fd{font-size:12px;color:var(--ik3);line-height:1.4}'
    +'#p-bill .mng .mlist{flex:1;display:grid;grid-template-columns:1fr 1fr;gap:6px 18px;margin:0;padding:0;list-style:none}'
    +'#p-bill .mng .mlist li{display:flex;align-items:center;gap:8px;font-size:12.5px;color:var(--ik2);font-weight:600}'
    +'#p-bill .mng .mlist li svg{width:16px;height:16px;flex:0 0 auto;color:var(--b)}'
    +'#p-bill .mng .mprice{font-size:15px;font-weight:800;color:var(--b);white-space:nowrap;margin-left:auto}'
    +'#p-bill .mng .sw{position:static;margin-left:4px}'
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
    +'#p-bill .bs-cur{position:relative;border-radius:16px;padding:18px 20px;min-height:132px;color:#fff;background:linear-gradient(120deg,#1a56cc,#2f6fe0);box-shadow:0 10px 26px rgba(29,91,212,.28);overflow:hidden}'
    +'#p-bill .bs-cur .cimg{position:absolute;right:-6px;bottom:-4px;width:150px;height:auto;opacity:.95;pointer-events:none;mix-blend-mode:screen}'
    +'#p-bill .bs-cur .cr{display:flex;justify-content:space-between;align-items:center;gap:10px}'
    +'#p-bill .bs-cur .crl{font-size:12px;opacity:.92}'
    +'#p-bill .bs-cur .cbadge{font-size:11px;font-weight:800;background:#1fbf6b;color:#fff;border-radius:20px;padding:3px 10px}'
    +'#p-bill .bs-cur .cn{font-size:24px;font-weight:800;margin:7px 0 12px;letter-spacing:-.01em}'
    +'#p-bill .bs-cur .cmeta{display:flex;gap:16px;font-size:12.5px;font-weight:600}'
    +'#p-bill .bs-cur .cmeta span{display:flex;align-items:center;gap:6px;opacity:.95}'
    +'#p-bill .bs-cur .cmeta svg{width:15px;height:15px}'
    +'#p-bill .order{background:transparent;border:0;border-radius:0;padding:2px 4px 0;box-shadow:none}'
    +'#p-bill .order h3{font-size:15px;font-weight:800;color:var(--ik);margin-bottom:6px;letter-spacing:-.01em}'
    +'#p-bill .orow{display:flex;justify-content:space-between;font-size:13.5px;padding:9px 0;color:var(--ik3)}#p-bill .orow b{color:var(--ik);font-weight:800}#p-bill .orow+.orow{border-top:1px solid var(--ln2)}'
    +'#p-bill .calc{border-top:1px solid var(--ln);margin-top:4px;padding-top:12px}'
    +'#p-bill .cl{display:flex;justify-content:space-between;font-size:13.5px;color:var(--ik2);margin-bottom:8px}#p-bill .cl .g{color:var(--ok);font-weight:800}'
    +'#p-bill .total{display:flex;justify-content:space-between;align-items:center;background:var(--bw);border-radius:12px;margin-top:8px;padding:13px 15px}'
    +'#p-bill .total .tl{font-size:16px;font-weight:800;color:var(--ik)}#p-bill .total .tr{text-align:right}#p-bill .total .tv{font-size:24px;font-weight:800;color:var(--b);letter-spacing:-.02em;line-height:1.1}#p-bill .total .tpm{font-size:12px;color:var(--ik3);font-weight:600;margin-top:2px}'
    +'#p-bill .pay-h{font-size:14px;font-weight:800;color:var(--ik);margin:18px 0 9px}'
    +'#p-bill .pm{display:flex;gap:10px}'
    +'#p-bill .pm button{flex:1;display:flex;align-items:center;justify-content:center;gap:8px;border:1px solid var(--ln);background:#fff;border-radius:11px;padding:12px 10px;font:inherit;font-size:13px;font-weight:700;color:var(--ik2);cursor:pointer;transition:.13s}'
    +'#p-bill .pm button svg{width:18px;height:18px;color:var(--ik3)}'
    +'#p-bill .pm button.on{border-color:var(--b);color:var(--b);background:var(--bw)}#p-bill .pm button.on svg{color:var(--b)}'
    +'#p-bill .paybtn{width:100%;border:0;background:var(--b);color:#fff;font:inherit;font-weight:800;font-size:16px;padding:15px;border-radius:12px;cursor:pointer;margin-top:16px;box-shadow:0 6px 16px rgba(29,91,212,.25);transition:.15s}#p-bill .paybtn:hover{background:var(--b6)}'
    +'#p-bill .bs-offer{display:flex;gap:8px;align-items:flex-start;margin-top:13px;font-size:11.5px;color:var(--ik4);line-height:1.5}'
    +'#p-bill .bs-offer svg{width:15px;height:15px;flex:0 0 auto;margin-top:1px;color:var(--ik4)}#p-bill .bs-offer a{color:var(--b)}'
    +'#p-bill .bs-trust{display:flex;gap:6px;margin-top:16px;padding-top:15px;border-top:1px solid var(--ln2)}'
    +'#p-bill .bs-trust .tr{flex:1;display:flex;flex-direction:column;align-items:center;text-align:center;gap:7px}'
    +'#p-bill .bs-trust .tic{width:34px;height:34px;border-radius:10px;background:var(--bw);display:flex;align-items:center;justify-content:center;color:var(--b)}#p-bill .bs-trust .tic svg{width:18px;height:18px}'
    +'#p-bill .bs-trust .tt{font-size:10.5px;color:var(--ik3);font-weight:600;line-height:1.3}'
    +'@media(max-width:1060px){#p-bill .bill-wrap{grid-template-columns:1fr}#p-bill .side{position:static}}'
    +'@media(max-width:680px){#p-bill .feats,#p-bill .pers,#p-bill .tplans{grid-template-columns:1fr}}';
  var bst=document.createElement('style');bst.textContent=billCss;document.head.appendChild(bst);

  function rub(n){ return n.toLocaleString('ru-RU')+' ₽'; }
  /* состояние */
  var billState={ pi:0, pm:'card', promo:0, promoName:'' };
  BILL.products.forEach(function(p){ p._per=PER_DEF; p._loc=(p.active||0); p._plan=(p.active||0); p._opts={data:false,mng:false}; p._want=[]; });
  var ICO='assets/bill/icons/', IMG='assets/bill/images/';
  /* мелкие линейные иконки для правой панели и способов оплаты */
  var SVG={
    card:'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="2" y="5" width="20" height="14" rx="2.5"/><path d="M2 10h20"/></svg>',
    doc:'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M6 2h8l4 4v16H6z"/><path d="M14 2v4h4"/><path d="M9 13h6M9 17h6"/></svg>',
    lock:'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="4" y="10" width="16" height="11" rx="2.5"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/></svg>',
    shield:'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M12 3l7 3v5c0 5-3.5 8.5-7 10-3.5-1.5-7-5-7-10V6z"/><path d="M9 12l2 2 4-4"/></svg>',
    clock:'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>',
    support:'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M4 13v-1a8 8 0 0 1 16 0v1"/><rect x="2.5" y="13" width="4" height="7" rx="2"/><rect x="17.5" y="13" width="4" height="7" rx="2"/><path d="M20 20a4 4 0 0 1-4 3h-2"/></svg>',
    info:'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8h.01"/></svg>',
    user:'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 3.5-6 8-6s8 2 8 6"/></svg>',
    cal:'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="5" width="18" height="16" rx="2.5"/><path d="M3 9h18M8 3v4M16 3v4"/></svg>',
    check:'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M4 12l5 5 11-11"/></svg>'
  };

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
    if(p.mode==='loc'){ var t=p.tiers[effTier(p)], add=0; p.feats.forEach(function(f){ if(f.opt && p._opts[f.optk]) add+=optPrice(f,t); }); if(p.managed && p._opts.mng) add+=Math.round(t.m*p.managed.pct); return t.m+add; }
    return p.baseM||0;
  }
  /* сколько функций из сетки включено/выбрано (для «N из M») */
  function featCount(p){ var eff=effTier(p), on=0; p.feats.forEach(function(f,i){ if(f.soon) return; var s=f.opt?p._opts[f.optk]:(f.req<=eff); if(s) on++; }); return {on:on, all:p.feats.filter(function(f){return !f.soon;}).length}; }

  function renderTabs(){
    document.getElementById('bill-tabs').innerHTML = BILL.products.map(function(p,i){
      return '<button class="subtab'+(i===billState.pi?' on':'')+'" data-bp="'+i+'">'+p.tab+'</button>';
    }).join('');
  }

  /* ---------- левая часть ---------- */
  function stepHead(n,t,hint){ return '<div class="bsh"><div class="bsn">'+n+'</div><div class="bst">'+t+'</div><div class="bshint">'+hint+'</div></div>'; }

  function plural(n){ var a=n%10,b=n%100; if(a===1&&b!==11)return 'филиал'; if(a>=2&&a<=4&&(b<10||b>=20))return 'филиала'; return 'филиалов'; }
  function bodyLoc(p){
    var eff=effTier(p), t=p.tiers[eff];
    var locs = p.tiers.map(function(ti,i){
      return '<button class="loc'+(i===p._loc?' on':'')+'" data-loc="'+i+'">'
        + ti.loc+'<small>'+plural(ti.loc)+'</small></button>';
    }).join('');
    var tierline='<span class="ti-ic">'+SVG.info+'</span>Тариф «<b>'+t.name+'</b>» · '+t.loc+' '+plural(t.loc)+' · ИИ-ответы: <b>'+t.auto+'</b> / мес · Удаление негатива: <b>'+t.del+'</b> / мес';
    var feats = p.feats.map(function(f,i){
      if(f.soon) return '<div class="feat soon"><span class="fchip soon">Скоро</span><div class="fic"><img src="'+ICO+f.ic+'" alt=""></div><div class="fbody"><div class="ft">'+f.t+'</div><div class="fd">'+f.d+'</div></div></div>';
      var base = f.req<=p._loc && !f.opt;    // входит в выбранный пакет филиалов (платная опция — не автоматически)
      var on   = f.opt ? p._opts[f.optk] : (f.req<=eff);
      var cls = base ? 'feat on' : (on ? 'feat on sel' : 'feat add');
      if(f.hl) cls += ' hl';
      var right;
      if(f.opt) right = '<button class="sw'+(on?' on':'')+'" aria-label="переключить"></button>';
      else right = base ? '<span class="fchip ok">Включено</span>'
               : on   ? '<span class="fchip ok">Выбрано</span>'
                      : '<span class="fchip add">+ Добавить</span>';
      var limline = (f.lim && on) ? '<div class="flim">до '+t[f.lim]+' / мес</div>' : '';
      var priceline = f.opt ? '<div class="fprice">+ '+rub(optPrice(f,t))+' / мес</div>' : '';
      var hint = (f.req>eff) ? '<div class="fhint">↑ тариф «'+p.tiers[f.req].name+'»</div>' : '';
      var attr = base ? '' : ' data-feat="'+i+'"';
      return '<div class="'+cls+'"'+attr+'><div class="fic"><img src="'+ICO+f.ic+'" alt=""></div><div class="fbody"><div class="ft">'+f.t+'</div><div class="fd">'+f.d+'</div>'+limline+priceline+hint+'</div>'+right+'</div>';
    }).join('');
    var mng='';
    if(p.managed){
      var mon=p._opts.mng, mp=Math.round(t.m*p.managed.pct);
      var list=p.managed.list.map(function(x){return '<li>'+SVG.check+x+'</li>';}).join('');
      mng='<div class="mng'+(mon?' on':'')+'" data-mng="1">'
        +'<div class="mphoto"><img src="'+IMG+p.managed.photo+'" alt=""></div>'
        +'<div class="mhead"><div class="ft">'+p.managed.t+'</div><div class="fd">'+p.managed.d+'</div></div>'
        +'<ul class="mlist">'+list+'</ul>'
        +'<div class="mprice">+ '+rub(mp)+' / мес</div>'
        +'<button class="sw'+(mon?' on':'')+'" aria-label="переключить"></button></div>';
    }
    return '<div class="bstep">'+stepHead(1,'Количество филиалов','')+'<div class="bsub">Выберите, для скольких филиалов будет работать сервис</div><div class="locs">'+locs+'</div><div class="tierline">'+tierline+'</div></div>'
      + '<div class="bstep">'+stepHead(2,'Возможности тарифа','Отметьте нужные — подберём тариф')+'<div class="bsub">Все основные инструменты для работы с отзывами входят в тариф. Вы можете добавить дополнительные опции.</div><div class="feats">'+feats+'</div>'+mng+'</div>'
      + '<div class="bstep">'+stepHead(3,'Период оплаты','Чем дольше срок — тем выгоднее')+'<div class="pers" id="bill-pers"></div></div>';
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
    if(tier && p.managed && p._opts.mng){ var mu=Math.round(tier.m*p.managed.pct); extraUnit+=mu; extraRows.push([p.managed.t,mu]); }
    var gross = (baseUnit+extraUnit)*months;
    var discPct = per[2] + billState.promo;
    var discVal = Math.round(gross*discPct);
    var total = gross - discVal;

    var permonth = Math.round(total/months);
    var monthsLbl = monthWord(months);

    // градиентная карточка «Текущий тариф» с иллюстрацией здания по тарифу
    var cur = '<div class="bs-cur">'
      + (tier&&tier.img?'<img class="cimg" src="'+IMG+tier.img+'" alt="">':'')
      + '<div class="cr"><span class="crl">Текущий тариф</span><span class="cbadge">Активен</span></div>'
      + '<div class="cn">'+name+'</div>'
      + '<div class="cmeta">'+(tier?'<span>'+SVG.user+tier.loc+' '+plural(tier.loc)+'</span>':'')+'<span>'+SVG.cal+monthsLbl+'</span></div>'
      + '</div>';

    // блок стоимости
    var cost = '<div class="cl"><span>Стоимость без скидки</span><span>'+rub(gross)+'</span></div>';
    if(discVal>0) cost += '<div class="cl"><span>Скидка '+Math.round(discPct*100)+'%'+(billState.promo?' (промокод)':'')+'</span><span class="g">− '+rub(discVal)+'</span></div>';

    var fc = tier ? featCount(p) : null;

    document.getElementById('bill-side').innerHTML = cur
      + '<div class="order"><h3>Ваш заказ</h3>'
        + '<div class="orow"><span>Тариф</span><b>'+name+'</b></div>'
        + (tier?'<div class="orow"><span>Количество филиалов</span><b>'+tier.loc+'</b></div>':'')
        + (fc?'<div class="orow"><span>Выбранные функции</span><b>'+fc.on+' из '+fc.all+'</b></div>':'')
        + '<div class="orow"><span>Период оплаты</span><b>'+monthsLbl+'</b></div>'
        + '<div class="calc">'+cost+'</div>'
        + '<div class="total"><span class="tl">Итого к оплате</span><span class="tr"><div class="tv">'+rub(total)+'</div><div class="tpm">'+rub(permonth)+' в месяц</div></span></div>'
        + '<div class="pay-h">Способ оплаты</div>'
        + '<div class="pm"><button class="'+(billState.pm==='card'?'on':'')+'" data-pm="card">'+SVG.card+'Карта или СБП</button><button class="'+(billState.pm==='inv'?'on':'')+'" data-pm="inv">'+SVG.doc+'По счёту</button></div>'
        + '<button class="paybtn" id="bill-pay">Оплатить '+rub(total)+'</button>'
        + '<div class="bs-offer">'+SVG.lock+'<span>Нажимая кнопку «Оплатить», вы соглашаетесь с <a href="https://dailygrow.ru/oferta.pdf/" target="_blank" rel="noopener">условиями использования</a> сервиса.</span></div>'
        + '<div class="bs-trust">'
          + '<div class="tr"><div class="tic">'+SVG.shield+'</div><div class="tt">Безопасная оплата</div></div>'
          + '<div class="tr"><div class="tic">'+SVG.clock+'</div><div class="tt">Моментальное подключение</div></div>'
          + '<div class="tr"><div class="tic">'+SVG.support+'</div><div class="tt">Поддержка на всех этапах</div></div>'
        + '</div>'
      + '</div>';
  }
  /* «12 месяцев» / «3 месяца» / «1 месяц» */
  function monthWord(n){ var a=n%10,b=n%100; var w=(a===1&&b!==11)?'месяц':((a>=2&&a<=4)&&(b<10||b>=20)?'месяца':'месяцев'); return n+' '+w; }

  function renderAll(){ renderTabs(); renderBody(); renderSide(); }

  var billWired=false;
  function billInit(){
    var pane=document.getElementById('p-bill'); if(!pane||billWired)return; billWired=true;
    renderAll();
    pane.addEventListener('click', function(e){
      var tb=e.target.closest('[data-bp]'); if(tb){ billState.pi=+tb.getAttribute('data-bp'); billState.promo=0; billState.promoName=''; renderAll(); return; }
      var lc=e.target.closest('[data-loc]'); if(lc){ P()._loc=+lc.getAttribute('data-loc'); renderBody(); renderSide(); return; }
      var ft=e.target.closest('[data-feat]'); if(ft){ var pp=P(), fi=+ft.getAttribute('data-feat'), ff=pp.feats[fi]; if(ff.opt){ pp._opts[ff.optk]=!pp._opts[ff.optk]; } else { pp._want[fi]=!pp._want[fi]; } renderBody(); renderSide(); return; }
      var mg=e.target.closest('[data-mng]'); if(mg){ var pm2=P(); pm2._opts.mng=!pm2._opts.mng; renderBody(); renderSide(); return; }
      var pc=e.target.closest('[data-plan]'); if(pc){ P()._plan=+pc.getAttribute('data-plan'); renderBody(); renderSide(); return; }
      var pr=e.target.closest('[data-per]'); if(pr){ P()._per=+pr.getAttribute('data-per'); renderPers(); renderSide(); return; }
      var pm=e.target.closest('[data-pm]'); if(pm){ billState.pm=pm.getAttribute('data-pm'); renderSide(); return; }
      if(e.target.id==='bill-pay'){ alert('Переход к оплате (демо)'); return; }
    });
  }
  billInit();
