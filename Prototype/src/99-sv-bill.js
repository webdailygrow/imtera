
  /* ===== Раздел «Тариф и оплата» =====
     Вкладка «Работа с отзывами» — конфигуратор-wizard (локации → возможности → период),
     «Виджет WA и TG» и «Аналитика» — карточки тарифов + период. Данные демо (цены с 01.11.2026).
     Внедрено: конфигуратор, рекомендованный тариф, годовой период по умолчанию, прозрачное итого,
     пробный 14 дней, оплата в один тап, доверие, адаптив. */
  var BILL = {
    email:'tochnosochno@mail.ru',
    phone:'79005250538',
    project:{ num:'3309', name:'Сочно точно' },
    method:'card',
    products:[
      { key:'rev', tab:'Работа с отзывами', mode:'loc', opt:true, rec:2,
        unit:'за 1 месяц', cur:{name:'Базовый', info:'3 филиала', exp:'до 29.05.2027', opts:['Данные на картах']}, active:1,
        optName:'Данные на картах', optHint:'Обновление данных и управление карточкой',
        /* 6 тарифов по числу филиалов (цены с 01.11.2026) */
        tiers:[
          {loc:1,  name:'Стартовый',   m:600,   d:350,   auto:'нет',   del:'нет', img:'tier0.jpg'},
          {loc:3,  name:'Базовый',     m:1300,  d:750,   auto:'50',    del:'10',  img:'tier1.jpg'},
          {loc:10, name:'Стандартный', m:3600,  d:1900,  auto:'200',   del:'30',  img:'tier2.jpg'},
          {loc:20, name:'Бизнес',      m:7200,  d:3900,  auto:'500',   del:'100', img:'tier3.jpg'},
          {loc:30, name:'Профи',       m:11900, d:5900,  auto:'1 000', del:'200', img:'tier4.jpg'},
          {loc:50, name:'Энтерпрайз',  m:29900, d:14900, auto:'5 000', del:'400', img:'tier5.jpg'}
        ],
        feats:[
          {ic:'collect.png',   t:'Сбор отзывов',           d:'Новые отзывы собираются автоматически',          req:0,
            tip:['Автосбор с Яндекс, 2ГИС, Google и др.','Обновление в реальном времени','История по каждой площадке','Фильтры по оценке и площадке']},
          {ic:'intercept.png', t:'Перехват негатива',      d:'Негатив ловится до публикации',                  req:0,
            tip:['Форма оценки до публикации','Негатив уходит в личную работу','Довольных клиентов — на площадки','Уведомление ответственному']},
          {ic:'widget.png',    t:'Виджет на сайт',          d:'Отзывы с фото, конструктор дизайна',             req:0,
            tip:['Отзывы с фото и оценками','Конструктор дизайна','Общий рейтинг по площадкам','Адаптив под мобильные']},
          {ic:'notify.png',    t:'Уведомления',             d:'Новые отзывы в Макс, Telegram или CRM',          req:0,
            tip:['Новый отзыв в Макс / Telegram','Письма на почту','Передача в CRM','Гибкие правила оповещений']},
          {ic:'ai.png',        t:'AI автоответы на отзывы', d:'Моментальные ответы на отзывы',                  req:1, lim:'auto', hl:true,
            tip:['Генерация ответа нейросетью','Учёт тональности и контекста','Тон и шаблоны бренда','Публикация в один клик','Лимит по тарифу']},
          {ic:'delete.png',    t:'Удаление негатива',       d:'Автоматические жалобы на отзывы',                req:1, lim:'del',  hl:true,
            tip:['Автоматические жалобы на площадки','Отслеживание статуса','Сопровождение до удаления','Лимит по тарифу']},
          {ic:'summary.png',   t:'Суммаризация и анализ',   d:'Тональность, AI-теги, сильные и слабые стороны', req:1,
            tip:['Тональность отзывов','AI-теги и темы','Сильные и слабые стороны','Динамика рейтинга','Сравнение филиалов']},
          {ic:'mapdata.png',   t:'Данные на картах',        d:'Обновление данных и управление карточкой',       req:0, opt:true, optk:'data',
            tip:['Адреса, телефоны, часы работы','Управление карточкой организации','Контроль дублей','Фото и описание']},
          {ic:'managed.png',   t:'Ведение под ключ',        d:'Всё настроим и ведём за вас', req:0, opt:true, optk:'mng', pct:1,
            tip:['Персональный специалист','Полная настройка','Ежедневный мониторинг','Ответы и работа с негативом','Ежемесячный отчёт']}
        ]
      },
      { key:'wa', tab:'Виджеты на сайт', mode:'loc', planTiers:true, rec:1,
        unit:'за 1 месяц', cur:{name:'Базовый', exp:'до 06.05.2027'}, active:1,
        tiers:[
          {name:'Бесплатный',  m:0,   w:1,  img:'tier0.jpg'},
          {name:'Базовый',     m:350, w:3,  img:'tier1.jpg'},
          {name:'Стандартный', m:690, w:10, img:'tier2.jpg'}
        ],
        feats:[
          {ic:'reply.png',     t:'Виджет мессенджеров',        d:'Max, Telegram, WhatsApp на сайте',   req:0,
            tip:['Кнопка-виджет на сайте','Каналы Max, Telegram, WhatsApp','Переход в диалог в один клик','Настройка внешнего вида']},
          {ic:'notify.png',    t:'Виджет всплывающего окна',   d:'Popup для привлечения внимания',      req:1,
            tip:['Всплывающее окно (popup)','Настройка триггеров показа','Акции и спецпредложения','A/B-варианты']},
          {ic:'analytics.png', t:'Интеграция с Яндекс Метрикой', d:'Цели и события в Метрике',          req:1,
            tip:['Передача целей и событий','Воронка по виджету','Источники обращений','Отчёты в Метрике']},
          {ic:'summary.png',   t:'Настройка рабочего времени', d:'График показа виджета',               req:2,
            tip:['Расписание показа','Онлайн/оффлайн статус','Автоответ вне графика','Часовой пояс филиала']},
          {ic:'mapdata.png',   t:'Настройка филиалов',         d:'Отдельные виджеты по филиалам',       req:2,
            tip:['Несколько филиалов','Свой виджет для каждого','Разные каналы и контакты','Переключение по геолокации']},
          {ic:'ai.png',        t:'Веб-пуш виджет для сайта',   d:'Push-уведомления посетителям',        req:2,
            tip:['Подписка на веб-пуши','Рассылки и триггеры','Возврат посетителей','Сегменты аудитории']},
          {ic:'mapdata2.png',  t:'Передача лидов в CRM',       d:'Заявки автоматически в CRM',          req:0, opt:true, optk:'crm', fix:2000,
            tip:['Лиды из виджета в CRM','Битрикс24, amoCRM и др.','Сохранение источника','Без потерь обращений']}
        ]},
      { key:'an', tab:'Продвижение', mode:'loc', planTiers:true, rec:1,
        unit:'за 1 месяц', cur:{name:'Базовый', exp:'до 11.03.2027', opts:['Реклама в Яндекс Директ']}, active:0,
        wlabel:'Каналы продвижения',
        tiers:[
          {name:'Базовый',     m:600,  w:2,  img:'tier0.jpg'},
          {name:'Стандартный', m:1200, w:5,  img:'tier1.jpg'},
          {name:'Бизнес',      m:1800, w:10, img:'tier2.jpg'}
        ],
        feats:[
          {ic:'analytics.png', t:'Аналитика рекламы',   d:'Эффективность рекламных каналов', req:0,
            tip:['Все рекламные каналы в одном отчёте','Клики, расходы, конверсии','Стоимость заявки и продажи','Расчёт ДРР']},
          {ic:'summary.png',   t:'Сравнение периодов',  d:'Динамика к прошлому периоду',     req:0,
            tip:['Сравнение с прошлым периодом','Рост и падение по каналам','Тренды и сезонность','Выгрузка графиков']},
          {ic:'reply.png',     t:'Отчёт план-факт',     d:'Контроль плана для руководителя', req:0,
            tip:['План и факт по показателям','Отклонения по каналам','Прогноз выполнения','Готовый отчёт руководителю']},
          {ic:'ai.png',        t:'AI аудит рекламы',    d:'Проверка качества кампаний',      req:1,
            tip:['AI-проверка рекламных кампаний','Ошибки и точки роста','Рекомендации по ставкам','Оценка креативов']},
          {ic:'collect.png',   t:'SEO аудит сайта',     d:'Проверка и история изменений',    req:1,
            tip:['Технический SEO-аудит','История изменений позиций','Ошибки оптимизации','Рекомендации по страницам']},
          {ic:'mapdata.png',   t:'Экспорт данных',      d:'Выгрузка в xls / csv',            req:2,
            tip:['Экспорт в xls и csv','Любые срезы и периоды','Готовые шаблоны отчётов','Автоматическая выгрузка']},
          {ic:'intercept.png', t:'Доступ к API',        d:'Интеграции и выгрузка данных',    req:2,
            tip:['REST API к данным','Интеграции со своими системами','Токены и права доступа','Документация']},
          {ic:'mapdata2.png',  t:'Сквозная аналитика до продаж', d:'От клика до оплаты',     req:0, opt:true, optk:'crm', fix:6400,
            tip:['Связка реклама → заявка → продажа','Данные из CRM и телефонии','Выручка по каналам','Реальный ДРР до денег']},
          {ic:'adyb.png',      t:'Реклама в Яндекс Бизнес', d:'Ведение под ключ',           req:0, opt:true, optk:'adyb', fix:8800,
            tip:['Настройка и ведение профиля','Приоритетное размещение на Картах','Акции и спецпредложения','Отчёт по звонкам и переходам']},
          {ic:'adyd.png',      t:'Реклама в Яндекс Директ', d:'Ведение под ключ',           req:0, opt:true, optk:'adyd', fix:16800,
            tip:['Поиск и РСЯ','Сбор семантики и минус-слов','Ведение ставок и бюджета','Еженедельная оптимизация']},
          {ic:'advk.png',      t:'Реклама в ВКонтакте',     d:'Ведение под ключ',           req:0, opt:true, optk:'advk', fix:16800,
            tip:['Таргет во ВКонтакте','Настройка аудиторий','Креативы и А/B-тесты','Ведение и оптимизация']},
          {ic:'adav.png',      t:'Реклама на Авито',        d:'Ведение под ключ',           req:0, opt:true, optk:'adav', fix:16800,
            tip:['Продвижение объявлений','Оптимизация карточек','Управление ставками','Отчёт по обращениям']},
          {ic:'support2.png',  t:'SEO продвижение сайта',   d:'Рост позиций в поиске',      req:0, opt:true, optk:'adseo', fix:16800,
            tip:['Технический и контентный SEO','Сбор семантики','Ссылочное продвижение','Ежемесячный отчёт по позициям']},
          {ic:'managed.png',   t:'Техническая поддержка сайта', d:'Доработки и сопровождение', req:0, opt:true, optk:'adsup', fix:8800,
            tip:['Правки и доработки сайта','Обновления и безопасность','Резервные копии','Контроль работоспособности']}
        ]}
    ]
  };
  /* периоды слева направо: 1 месяц → 3 месяца → 1 год (годовой выгоднее, выбран по умолчанию) */
  var PERS = [ ['1 месяц',1,0,''], ['3 месяца',3,0.10,'−10%'], ['1 год',12,0.20,'−20%'] ];
  var PER_DEF = 0; /* по умолчанию — 1 месяц */
  var REC_LABEL = { rev:'Выбор сетей', wa:'Оптимально', an:'Оптимально' };

  var billCss=''
    +'#p-bill{--b:#1d5bd4;--b6:#1749ab;--bw:#eff4ff;--bbd:#c7d2fe;--r:16px;--r2:12px;--ln:#e8e9ef;--ln2:#eef0f5;--ik:#1a1a2e;--ik2:#374151;--ik3:#6b7280;--ik4:#9ca3af;--ok:#16a34a;--okbg:#e9f7ef;--okbd:#bfe6cd;--warn:#e8833a;--warnbg:#fdf2e7;--warnbd:#f6d9bd;--sh:0 1px 2px rgba(20,30,60,.04)}'
    +'#p-bill .h1{color:var(--ik)}#p-bill .page-head .sub{color:var(--ik3)}'
    +'#p-bill .subtabs{display:flex;gap:24px;border-bottom:1px solid var(--ln);margin-bottom:20px;flex-wrap:wrap}'
    +'#p-bill .subtab{border:0;background:transparent;font:inherit;font-weight:600;font-size:14px;color:var(--ik3);padding:0 2px 13px;cursor:pointer;border-bottom:2px solid transparent;margin-bottom:-1px;transition:color .15s}'
    +'#p-bill .subtab:hover{color:var(--ik2)}#p-bill .subtab.on{color:var(--b);border-bottom-color:var(--b)}'
    +'#p-bill .bill-wrap{display:grid;grid-template-columns:minmax(0,1fr) 320px;gap:16px;align-items:stretch}'
    +'#p-bill .bill-main{display:flex;flex-direction:column;gap:12px;min-width:0}'
    /* шаги */
    +'#p-bill .bstep{background:#fff;border:1px solid var(--ln);border-radius:var(--r);padding:16px}'
    +'#p-bill .bsh{display:flex;align-items:center;gap:10px;margin-bottom:12px}'
    +'#p-bill .bsn{width:23px;height:23px;flex:0 0 auto;border-radius:50%;background:var(--bw);color:var(--b);font-weight:800;font-size:12px;display:flex;align-items:center;justify-content:center;border:1px solid var(--bbd)}'
    +'#p-bill .bst{font-size:14px;font-weight:800;letter-spacing:-.01em}'
    +'#p-bill .bshint{margin-left:auto;font-size:12px;color:var(--ik4)}'
    /* локации */
    +'#p-bill .locs{display:grid;grid-template-columns:repeat(6,minmax(0,1fr));gap:9px}'
    +'#p-bill .loc{height:48px;border:1px solid var(--ln);background:#fff;border-radius:10px;font:inherit;font-weight:800;font-size:16px;color:var(--ik2);cursor:pointer;display:flex;align-items:center;justify-content:center;flex-direction:column;line-height:1;padding:0 8px;position:relative;transition:.13s}'
    +'#p-bill .loc small{font-size:10px;font-weight:600;color:var(--ik4);margin-top:4px}'
    +'@media(max-width:560px){#p-bill .locs{grid-template-columns:repeat(3,minmax(0,1fr))}}'
    +'#p-bill .loc:hover{border-color:var(--bbd)}'
    +'#p-bill .loc.on{border-color:var(--b);background:var(--bw);color:var(--b);box-shadow:0 0 0 1px var(--b)}#p-bill .loc.on small{color:var(--b)}'
    +'#p-bill .loc .recb{position:absolute;top:-9px;left:50%;transform:translateX(-50%);white-space:nowrap;font-size:9.5px;font-weight:800;color:#fff;background:var(--b);border-radius:20px;padding:1px 7px}'
    +'#p-bill .bsub{font-size:12.5px;color:var(--ik3);margin:-6px 0 13px;line-height:1.4}'
    +'#p-bill .tierline{display:flex;align-items:flex-start;gap:7px;margin-top:12px;font-size:12.5px;color:var(--ik3);line-height:1.4}#p-bill .tierline b{color:var(--ik);font-weight:800}'
    +'#p-bill .tierline .ti-ic{flex:0 0 auto;color:var(--b);margin-top:1px}#p-bill .tierline .ti-ic svg{width:17px;height:17px;display:block}'
    /* матрица возможностей */
    +'#p-bill .feats{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:9px}'
    +'#p-bill .feat{border:1px solid var(--ln);border-radius:var(--r2);padding:12px 13px;background:#fff;position:relative;transition:.13s}'
    +'#p-bill .feat.on{background:#f3f9f5;border-color:var(--okbd)}#p-bill .feat.soon{background:var(--warnbg);border-color:var(--warnbd)}'
    +'#p-bill .feat[data-feat]{cursor:pointer}'
    +'#p-bill .feat.add{background:#fff;border-color:var(--ln)}#p-bill .feat.add:hover{border-color:var(--bbd);background:#fbfcff}'
    /* новая иконка сверху (без подложки) */
    +'#p-bill .fi{width:36px;height:36px;display:block;margin-bottom:8px;object-fit:contain}'
    +'#p-bill .feat .ft{font-size:13px;font-weight:800;color:var(--ik);margin-bottom:2px;letter-spacing:-.015em;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}'
    +'#p-bill .feat .fd{font-size:11.5px;color:var(--ik3);line-height:1.35;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;padding-right:22px}'
    +'#p-bill .fhint{font-size:11px;color:var(--ik4);font-weight:600;margin-top:6px}'
    +'#p-bill .fprice{font-size:12.5px;color:var(--b);font-weight:800;margin-top:6px}'
    /* иконка-подсказка с тултипом */
    +'#p-bill .finfo{position:absolute;bottom:11px;right:11px;width:17px;height:17px;color:var(--ik4);cursor:help;z-index:3}'
    +'#p-bill .finfo:hover{color:var(--b)}#p-bill .finfo svg{width:17px;height:17px;display:block}'
    +'#p-bill .finfo .ftip{position:absolute;bottom:25px;right:-7px;width:232px;background:#1f2430;color:#fff;border-radius:11px;padding:11px 13px;font-size:11.5px;line-height:1.45;font-weight:500;box-shadow:0 10px 28px rgba(16,24,40,.28);opacity:0;visibility:hidden;transform:translateY(5px);transition:.14s;z-index:60;text-align:left}'
    +'#p-bill .finfo:hover .ftip{opacity:1;visibility:visible;transform:none}'
    +'#p-bill .finfo .ftip b{display:block;font-weight:700;font-size:12.5px;margin-bottom:6px}'
    +'#p-bill .finfo .ftip ul{margin:0;padding-left:15px}#p-bill .finfo .ftip li{margin-bottom:3px}'
    +'#p-bill .finfo .ftip::after{content:"";position:absolute;bottom:-5px;right:13px;width:10px;height:10px;background:#1f2430;transform:rotate(45deg)}'
    /* ключевые функции (без яркой рамки) */
    +'#p-bill .fchip{position:absolute;top:12px;right:12px;font-size:10px;font-weight:800;border-radius:20px;padding:2px 9px}'
    +'#p-bill .fchip.ok{background:var(--okbg);color:#15803d;border:1px solid var(--okbd)}#p-bill .fchip.add{background:#f4f6fa;color:var(--ik3);border:1px solid var(--ln)}#p-bill .fchip.soon{background:var(--warnbg);color:#b45309;border:1px solid var(--warnbd)}'
    /* переключатель (iOS) — для карточки «Ведение под ключ» */
    +'#p-bill .sw{position:absolute;top:14px;right:14px;width:46px;height:27px;border-radius:20px;background:#d2d8e2;cursor:pointer;border:0;transition:.15s}'
    +'#p-bill .sw::after{content:"";position:absolute;top:3px;left:3px;width:21px;height:21px;border-radius:50%;background:#fff;box-shadow:0 1px 3px rgba(0,0,0,.25);transition:.15s}'
    +'#p-bill .sw.on{background:var(--b)}#p-bill .sw.on::after{left:22px}'
    /* широкая карточка «Ведение под ключ» */
    +'#p-bill .mng{display:flex;align-items:center;gap:13px;border:1px solid var(--ln);border-radius:var(--r2);padding:13px 14px;background:#fff;position:relative;margin-top:9px;cursor:pointer;transition:.13s}'
    +'#p-bill .mng.on{background:#f3f9f5;border-color:var(--okbd)}#p-bill .mng:hover{border-color:var(--bbd)}'
    +'#p-bill .mng .mphoto{width:38px;height:38px;flex:0 0 auto;object-fit:contain;display:block}'
    +'#p-bill .mng .mhead{flex:1;min-width:0;padding-right:10px}'
    +'#p-bill .mng .ft{font-size:13px;font-weight:800;color:var(--ik);margin-bottom:3px}'
    +'#p-bill .mng .fd{font-size:11.5px;color:var(--ik3);line-height:1.4}'
    +'#p-bill .mng .mprice{font-size:14px;font-weight:800;color:var(--b);white-space:nowrap;margin-left:auto;padding-left:6px}'
    /* период */
    +'#p-bill .pers{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:9px}'
    +'#p-bill .per{border:1px solid var(--ln);background:#fff;border-radius:10px;padding:12px 13px;cursor:pointer;position:relative;transition:.13s}'
    +'#p-bill .per:hover{border-color:var(--bbd)}#p-bill .per.on{border-color:var(--b);background:var(--bw);box-shadow:0 0 0 1px var(--b)}'
    +'#p-bill .per .pt{font-size:12.5px;font-weight:700;color:var(--ik2);margin-bottom:6px;display:flex;align-items:center;gap:7px}'
    +'#p-bill .per .pdisc{font-size:10.5px;font-weight:800;color:#fff;background:var(--b);border-radius:20px;padding:1px 7px}'
    +'#p-bill .per .pv{font-size:17px;font-weight:800;letter-spacing:-.02em}#p-bill .per .pu{font-size:11.5px;color:var(--ik3);font-weight:600}'
    +'#p-bill .per .pold{font-size:11.5px;color:var(--ik4);text-decoration:line-through;margin-top:3px}'
    /* выбор тарифа карточками (Виджет) */
    +'#p-bill .ptiers{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:10px}'
    +'#p-bill .ptier{border:1px solid var(--ln);background:#fff;border-radius:var(--r2);padding:11px 14px;cursor:pointer;position:relative;text-align:left;font:inherit;transition:.13s}'
    +'#p-bill .ptier:hover{border-color:var(--bbd)}#p-bill .ptier.on{border-color:var(--b);background:#fbfcff;box-shadow:0 0 0 1px var(--b)}'
    +'#p-bill .ptier .ptdot{position:absolute;top:12px;right:12px;width:16px;height:16px;border-radius:50%;border:2px solid #d1d5db}'
    +'#p-bill .ptier.on .ptdot{border-color:var(--b);background:var(--b);box-shadow:inset 0 0 0 3px #fff}'
    +'#p-bill .ptier .ptn{font-size:13.5px;font-weight:800;color:var(--ik);margin-bottom:4px;padding-right:22px;letter-spacing:-.01em}'
    +'#p-bill .ptier .ptp{font-size:15px;font-weight:600;color:var(--ik2);letter-spacing:-.01em}#p-bill .ptier .ptp span{font-size:11.5px;font-weight:500;color:var(--ik3)}'
    +'#p-bill .ptier .recb{position:absolute;top:-9px;left:14px;font-size:10px;font-weight:800;color:#fff;background:var(--b);border-radius:20px;padding:2px 9px}'
    /* карточки тарифов (plan-режим) */
    +'#p-bill .tplans{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:10px}'
    +'#p-bill .tplan{border:1px solid var(--ln);border-radius:var(--r2);padding:16px;background:#fff;cursor:pointer;position:relative;transition:.13s;display:flex;flex-direction:column}'
    +'#p-bill .tplan:hover{border-color:var(--bbd)}#p-bill .tplan.on{border-color:var(--b);background:#fbfcff;box-shadow:0 0 0 1px var(--b)}'
    +'#p-bill .tplan .recb{position:absolute;top:-9px;left:16px;font-size:10px;font-weight:800;color:#fff;background:var(--b);border-radius:20px;padding:2px 9px}'
    +'#p-bill .tplan .tplic{width:36px;height:36px;object-fit:contain;display:block;margin-bottom:9px}'
    +'#p-bill .tplan .tn{font-size:14px;font-weight:800;color:var(--ik);margin-bottom:4px;padding-right:22px;letter-spacing:-.01em}'
    +'#p-bill .tplan .tprice{font-size:17px;font-weight:800;color:var(--ik);letter-spacing:-.01em;margin-bottom:11px}#p-bill .tplan .tprice span{font-size:12px;font-weight:600;color:var(--ik3)}'
    +'#p-bill .tplan .pdot{position:absolute;top:15px;right:15px;width:16px;height:16px;border-radius:50%;border:2px solid #d1d5db}'
    +'#p-bill .tplan.on .pdot{border-color:var(--b);background:var(--b);box-shadow:inset 0 0 0 3px #fff}'
    +'#p-bill .tplan .meta{font-size:12px;color:var(--ik2);font-weight:600;margin-bottom:10px;padding-bottom:10px;border-bottom:1px solid var(--ln)}'
    +'#p-bill .tplan ul{list-style:none;margin:0;padding:0;flex:1}'
    +'#p-bill .tplan li{font-size:11.5px;color:var(--ik2);line-height:1.4;padding-left:18px;position:relative;margin-bottom:5px}'
    +'#p-bill .tplan li::before{content:"";position:absolute;left:0;top:4px;width:13px;height:13px;background:var(--bw);border-radius:50%}'
    +'#p-bill .tplan li::after{content:"";position:absolute;left:4px;top:7px;width:4px;height:7px;border:solid var(--b);border-width:0 2px 2px 0;transform:rotate(45deg)}'
    /* ---- правая панель ---- */
    +'#p-bill .bill-proj{margin-bottom:16px}'
    +'#p-bill .bill-proj select{height:38px;min-width:230px;border:1px solid #d1d5db;border-radius:10px;padding:0 38px 0 14px;font:inherit;font-size:14px;font-weight:600;color:var(--ik2);cursor:pointer;appearance:none;-webkit-appearance:none;background:#fff url("data:image/svg+xml;utf8,<svg xmlns=\'http://www.w3.org/2000/svg\' width=\'16\' height=\'16\' fill=\'none\' stroke=\'%236b7280\' stroke-width=\'2\'><path d=\'M4 6l4 4 4-4\'/></svg>") no-repeat right 12px center}'
    +'#p-bill .side{align-self:start;height:fit-content;position:sticky;top:12px;min-width:0;display:flex;flex-direction:column;gap:12px;background:#fff;border:1px solid var(--ln);border-radius:16px;padding:13px;box-shadow:var(--sh)}'
    +'#p-bill .bs-cur{position:relative;border-radius:14px;padding:15px 16px;color:#fff;background:linear-gradient(120deg,#5b7fc7,#6f93d6);box-shadow:0 3px 10px rgba(80,110,170,.18);overflow:hidden}'
    +'#p-bill .bs-cur .cr{display:flex;justify-content:space-between;align-items:center;gap:10px}'
    +'#p-bill .bs-cur .crl{font-size:12px;opacity:.9}'
    +'#p-bill .bs-cur .cbadge{font-size:11px;font-weight:700;background:rgba(255,255,255,.22);color:#fff;border-radius:20px;padding:3px 10px}'
    +'#p-bill .bs-cur .cn{font-size:19px;font-weight:800;margin:6px 0 10px;letter-spacing:-.01em}'
    +'#p-bill .bs-cur .cmeta{display:flex;gap:16px;font-size:12px;font-weight:600}'
    +'#p-bill .bs-cur .cmeta span{display:flex;align-items:center;gap:6px;opacity:.95}'
    +'#p-bill .bs-cur .cmeta svg{width:14px;height:14px}'
    +'#p-bill .order{background:transparent;border:0;border-radius:0;padding:2px 4px 0;box-shadow:none}'
    +'#p-bill .order h3{font-size:14px;font-weight:800;color:var(--ik);margin-bottom:4px;letter-spacing:-.01em}'
    +'#p-bill .orow{display:flex;justify-content:space-between;gap:10px;font-size:13px;padding:7px 0;color:var(--ik3)}#p-bill .orow b{color:var(--ik2);font-weight:500;text-align:right}#p-bill .orow+.orow{border-top:1px solid var(--ln2)}'
    +'#p-bill .orow-opt span{color:var(--ik3)}#p-bill .orow-opt .ov{color:var(--b);font-weight:600;white-space:nowrap}'
    +'#p-bill .osub{font-size:11px;font-weight:800;color:var(--ik4);text-transform:uppercase;letter-spacing:.03em;padding:9px 0 2px;border-top:1px solid var(--ln2);margin-top:1px}'
    +'#p-bill .copts{display:flex;flex-wrap:wrap;gap:6px;margin-top:11px}#p-bill .coch{font-size:11px;font-weight:600;background:rgba(255,255,255,.2);color:#fff;border-radius:20px;padding:3px 10px}'
    +'#p-bill .calc{border-top:1px solid var(--ln);margin-top:4px;padding-top:10px}'
    +'#p-bill .cl{display:flex;justify-content:space-between;font-size:13px;color:var(--ik2);margin-bottom:7px}#p-bill .cl .g{color:var(--ok);font-weight:800}'
    +'#p-bill .total{display:flex;justify-content:space-between;align-items:baseline;gap:10px;background:var(--bw);border-radius:10px;margin-top:8px;padding:10px 13px}'
    +'#p-bill .total .tl{font-size:13.5px;font-weight:500;color:var(--ik2)}#p-bill .total .tr{text-align:right}#p-bill .total .tv{font-size:18px;font-weight:600;color:var(--b);letter-spacing:-.01em;line-height:1.1}#p-bill .total .tpm{font-size:11.5px;color:var(--ik3);font-weight:500;margin-top:1px}'
    +'#p-bill .pay-h{font-size:13px;font-weight:800;color:var(--ik);margin:15px 0 8px}'
    +'#p-bill .pm{display:flex;gap:10px}'
    +'#p-bill .pm button{flex:1;display:flex;align-items:center;justify-content:center;gap:8px;border:1px solid var(--ln);background:#fff;border-radius:11px;padding:12px 10px;font:inherit;font-size:13px;font-weight:700;color:var(--ik2);cursor:pointer;transition:.13s}'
    +'#p-bill .pm button svg{width:18px;height:18px;color:var(--ik3)}'
    +'#p-bill .pm button.on{border-color:var(--b);color:var(--b);background:var(--bw)}#p-bill .pm button.on svg{color:var(--b)}'
    +'#p-bill .paybtn{width:100%;border:0;background:var(--b);color:#fff;font:inherit;font-weight:800;font-size:15px;padding:13px;border-radius:11px;cursor:pointer;margin-top:14px;box-shadow:0 5px 14px rgba(29,91,212,.22);transition:.15s}#p-bill .paybtn:hover{background:var(--b6)}'
    +'#p-bill .bs-offer{display:flex;gap:8px;align-items:flex-start;margin-top:13px;font-size:11.5px;color:var(--ik4);line-height:1.5}'
    +'#p-bill .bs-offer svg{width:15px;height:15px;flex:0 0 auto;margin-top:1px;color:var(--ik4)}#p-bill .bs-offer a{color:var(--b)}'
    +'#p-bill .bs-trust{display:flex;gap:6px;margin-top:16px;padding-top:15px;border-top:1px solid var(--ln2)}'
    +'#p-bill .bs-trust .tr{flex:1;display:flex;flex-direction:column;align-items:center;text-align:center;gap:7px}'
    +'#p-bill .bs-trust .tic{width:34px;height:34px;border-radius:10px;background:var(--bw);display:flex;align-items:center;justify-content:center;color:var(--b)}#p-bill .bs-trust .tic svg{width:18px;height:18px}'
    +'#p-bill .bs-trust .tt{font-size:10.5px;color:var(--ik3);font-weight:600;line-height:1.3}'
    /* автопродление — ссылка под карточкой тарифа */
    +'#p-bill .bs-auto{display:flex;align-items:center;gap:8px;font-size:12px;color:var(--ik3);padding:2px 2px 0}'
    +'#p-bill .bs-auto svg{width:15px;height:15px;color:var(--b);flex:0 0 auto}'
    +'#p-bill .bs-auto .ab{font-weight:700;color:var(--ik2)}'
    +'#p-bill .bs-auto a{color:var(--b);font-weight:600;cursor:pointer;margin-left:auto}'
    /* модальные окна (счёт, автопродление) */
    +'#p-bill .bm-ov{position:fixed;inset:0;background:rgba(17,24,39,.5);display:flex;align-items:flex-start;justify-content:center;padding:34px 16px;z-index:200;overflow:auto}'
    +'#p-bill .bm{background:#fff;border-radius:18px;width:100%;max-width:560px;box-shadow:0 24px 70px rgba(16,24,40,.3);padding:22px 24px 24px;position:relative;animation:bmin .16s ease}'
    +'@keyframes bmin{from{opacity:0;transform:translateY(8px)}to{opacity:1;transform:none}}'
    +'#p-bill .bm-x{position:absolute;top:16px;right:16px;width:30px;height:30px;border:0;background:transparent;color:var(--ik4);font-size:22px;line-height:1;cursor:pointer;border-radius:8px}#p-bill .bm-x:hover{background:var(--ln2);color:var(--ik2)}'
    +'#p-bill .bm-h{font-size:19px;font-weight:800;color:var(--ik);letter-spacing:-.01em;margin:0 30px 8px 0}'
    +'#p-bill .bm-sub{font-size:13px;color:var(--ik3);line-height:1.45;margin-bottom:10px}'
    +'#p-bill .bm-cost{font-size:14px;color:var(--ik2);font-weight:600;padding-bottom:14px;border-bottom:1px solid var(--ln);margin-bottom:16px}#p-bill .bm-cost b{font-size:17px;color:var(--ik);font-weight:800}'
    +'#p-bill .bm-form{display:flex;flex-direction:column;gap:13px}'
    +'#p-bill .bm-row{display:grid;grid-template-columns:1fr 1fr;gap:13px}'
    +'#p-bill .bm-f{display:flex;flex-direction:column;gap:5px}'
    +'#p-bill .bm-f label{font-size:12.5px;font-weight:600;color:var(--ik2)}#p-bill .bm-f label i{color:var(--err,#dc2626);font-style:normal}'
    +'#p-bill .bm-f input,#p-bill .bm-f textarea,#p-bill .bm-f select{border:1px solid var(--ln);border-radius:10px;padding:11px 13px;font:inherit;font-size:13.5px;color:var(--ik);background:#fff;width:100%;box-sizing:border-box}'
    +'#p-bill .bm-f input:focus,#p-bill .bm-f textarea:focus,#p-bill .bm-f select:focus{outline:0;border-color:var(--b);box-shadow:0 0 0 3px rgba(29,91,212,.1)}'
    +'#p-bill .bm-f textarea{resize:vertical;min-height:54px}'
    +'#p-bill .bm-ck{display:flex;align-items:center;gap:8px;font-size:13px;color:var(--ik2);cursor:pointer}#p-bill .bm-ck input{width:16px;height:16px;accent-color:var(--b)}'
    +'#p-bill .bm-tg{display:flex;align-items:center;gap:10px;font-size:13px;color:var(--ik2);cursor:pointer}'
    +'#p-bill .bmsw{position:relative;width:38px;height:22px;border-radius:20px;background:#d2d8e2;flex:0 0 auto;transition:.15s}#p-bill .bmsw::after{content:"";position:absolute;top:3px;left:3px;width:16px;height:16px;border-radius:50%;background:#fff;transition:.15s}#p-bill .bmsw.on{background:var(--b)}#p-bill .bmsw.on::after{left:19px}'
    +'#p-bill .bm-btn{width:100%;border:0;background:var(--b);color:#fff;font:inherit;font-weight:800;font-size:15px;padding:13px;border-radius:11px;cursor:pointer;margin-top:18px;box-shadow:0 5px 14px rgba(29,91,212,.22)}#p-bill .bm-btn:hover{background:var(--b6)}'
    +'#p-bill .bm-note{font-size:12.5px;color:var(--ik3);line-height:1.5;background:var(--bw);border:1px solid var(--bbd);border-radius:12px;padding:12px 14px;margin-bottom:16px}'
    +'#p-bill .bm-sub2{font-size:13px;font-weight:800;color:var(--ik);margin:2px 0 10px}'
    +'#p-bill .arow{display:flex;justify-content:space-between;gap:12px;font-size:13px;padding:9px 0;color:var(--ik3)}#p-bill .arow+.arow{border-top:1px solid var(--ln2)}#p-bill .arow b{color:var(--ik2);font-weight:600;text-align:right}'
    +'@media(max-width:1060px){#p-bill .bill-wrap{grid-template-columns:1fr}#p-bill .side{position:static}}'
    +'@media(max-width:520px){#p-bill .bm-row{grid-template-columns:1fr}}'
    +'@media(max-width:680px){#p-bill .feats,#p-bill .pers,#p-bill .tplans,#p-bill .ptiers{grid-template-columns:minmax(0,1fr)}}';
  var bst=document.createElement('style');bst.textContent=billCss;document.head.appendChild(bst);

  function rub(n){ return n.toLocaleString('ru-RU')+' ₽'; }
  /* состояние */
  var billState={ pi:0, pm:'card', promo:0, promoName:'', auto:{on:true, day:27} };
  BILL.products.forEach(function(p){ p._per=PER_DEF; p._loc=(p.planTiers?(p.active||0):0); p._plan=(p.active||0); p._opts={data:false,mng:false,crm:false}; p._want=[]; });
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
    check:'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M4 12l5 5 11-11"/></svg>',
    renew:'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M20 11a8 8 0 0 0-14-5l-2 2"/><path d="M4 13a8 8 0 0 0 14 5l2-2"/><path d="M4 4v4h4M20 20v-4h-4"/></svg>'
  };

  function P(){ return BILL.products[billState.pi]; }
  /* подходящий тариф = максимум из выбранных локаций и requirement выбранных функций */
  function effTier(p){
    var m=p._loc||0;
    for(var i=0;i<p.feats.length;i++){ var f=p.feats[i]; if(f.soon) continue; var sel=f.opt?p._opts[f.optk]:p._want[i]; if(sel) m=Math.max(m, f.req); }
    return m;
  }
  function sel(p){ return p.mode==='loc' ? p.tiers[effTier(p)] : null; }
  /* цена опции-плитки за месяц для тарифа t. Для pct-опции («Ведение под ключ»)
     берём % от тарифа + цена «Данных на картах», если они выбраны. */
  function optPrice(f,t,p){
    if(f.fix!=null) return f.fix;
    if(f.pct){ var base=t.m + ((p&&p._opts&&p._opts.data)?t.d:0); return Math.round(base*f.pct); }
    return t.d;
  }
  function monthly(p){ /* помесячная база с учётом опций */
    if(p.mode==='loc'){ var t=p.tiers[effTier(p)], add=0; p.feats.forEach(function(f){ if(f.opt && p._opts[f.optk]) add+=optPrice(f,t,p); }); return t.m+add; }
    var pl=p.plans[p._plan]; return (pl&&pl.m!=null)?pl.m:(p.baseM||0);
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
    var step1;
    if(p.planTiers){
      // шаг 1 — выбор тарифа карточками (Бесплатный / Базовый / Стандартный)
      var ptiers = p.tiers.map(function(ti,i){
        return '<button class="ptier'+(i===p._loc?' on':'')+'" data-loc="'+i+'">'+(i===p.rec?'<span class="recb">Популярный</span>':'')
          +'<span class="ptdot"></span><div class="ptn">'+ti.name+'</div>'
          +'<div class="ptp">'+rub(ti.m)+'<span> / мес</span></div></button>';
      }).join('');
      var whint = (t.w!=null) ? '<div class="tierline"><span class="ti-ic">'+SVG.info+'</span><span>'+(p.wlabel||'Доступно виджетов')+': <b>'+t.w+'</b></span></div>' : '';
      step1='<div class="bstep">'+stepHead(1,'Выберите тариф','')+'<div class="ptiers">'+ptiers+'</div>'+whint+'</div>';
    } else {
      var locs = p.tiers.map(function(ti,i){
        return '<button class="loc'+(i===p._loc?' on':'')+'" data-loc="'+i+'">'
          + ti.loc+'<small>'+plural(ti.loc)+'</small></button>';
      }).join('');
      var tierline='<span class="ti-ic">'+SVG.info+'</span><span>Подходящий тариф: «<b>'+(t.band||t.name)+'</b>» · '+t.loc+' '+plural(t.loc)+'</span>';
      step1='<div class="bstep">'+stepHead(1,'Количество филиалов','')+'<div class="bsub">Выберите, для скольких филиалов будет работать сервис</div><div class="locs">'+locs+'</div><div class="tierline">'+tierline+'</div></div>';
    }
    var feats = p.feats.map(function(f,i){
      if(f.soon) return '<div class="feat soon"><span class="fchip soon">Скоро</span><img class="fi" src="'+ICO+f.ic+'" alt=""><div class="ft">'+f.t+'</div><div class="fd">'+f.d+'</div></div>';
      var base = f.req<=p._loc && !f.opt;    // входит в выбранный пакет (платная опция — не автоматически)
      var on   = f.opt ? p._opts[f.optk] : (f.req<=eff);
      var cls = on ? 'feat on' : 'feat add';
      if(f.hl) cls += ' hl';
      var chip = on ? '<span class="fchip ok">Выбрано</span>' : '<span class="fchip add">Добавить</span>';
      var priceline = f.opt ? '<div class="fprice">+ '+rub(optPrice(f,t,p))+' / мес</div>' : '';
      var tip = f.tip ? '<span class="finfo">'+SVG.info+'<span class="ftip"><b>'+f.t+'</b><ul>'+f.tip.map(function(x){return '<li>'+x+'</li>';}).join('')+'</ul></span></span>' : '';
      var attr = base ? '' : ' data-feat="'+i+'"';
      return '<div class="'+cls+'"'+attr+'>'+chip+tip+'<img class="fi" src="'+ICO+f.ic+'" alt=""><div class="ft">'+f.t+'</div><div class="fd">'+f.d+'</div>'+priceline+'</div>';
    }).join('');
    return step1
      + '<div class="bstep">'+stepHead(2,'Возможности тарифа','')+'<div class="feats">'+feats+'</div></div>'
      + '<div class="bstep">'+stepHead(3,'Период оплаты','')+'<div class="pers" id="bill-pers"></div></div>';
  }

  function bodyPlan(p){
    var cards = p.plans.map(function(pl,i){
      var h='<div class="tplan'+(i===p._plan?' on':'')+'" data-plan="'+i+'">'+(i===p.rec?'<span class="recb">'+REC_LABEL[p.key]+'</span>':'')+'<span class="pdot"></span>';
      if(pl.ic) h+='<img class="tplic" src="'+ICO+pl.ic+'" alt="">';
      h+='<div class="tn">'+pl.name+'</div>';
      h+='<div class="tprice">'+(pl.m>0?rub(pl.m)+'<span> / мес</span>':'Бесплатно')+'</div>';
      if(pl.meta) h+='<div class="meta">'+pl.meta+'</div>';
      h+='<ul>'+pl.feats.map(function(f){return '<li>'+f+'</li>';}).join('')+'</ul>';
      return h+'</div>';
    }).join('');
    return '<div class="bstep">'+stepHead(1,'Выберите тариф','')+'<div class="tplans">'+cards+'</div></div>'
      + '<div class="bstep">'+stepHead(2,'Период оплаты','')+'<div class="pers" id="bill-pers"></div></div>';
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
        +((pr[2]&&base>0)?'<div class="pold">'+rub(base)+' / мес</div>':'')+'</div>';
    }).join('');
  }

  /* ---------- правая панель ---------- */
  function renderSide(){
    var p=P(), per=PERS[p._per], months=per[1];
    var tier = p.mode==='loc' ? p.tiers[effTier(p)] : null;
    var name = tier ? (tier.band||tier.name) : p.plans[p._plan].name;
    var baseUnit = tier ? tier.m : (p.plans[p._plan].m!=null ? p.plans[p._plan].m : (p.baseM||0));
    var extraRows = [], extraUnit = 0;
    if(tier) p.feats.forEach(function(f){ if(f.opt && p._opts[f.optk]){ var u=optPrice(f,tier,p); extraUnit+=u; extraRows.push([f.t,u]); } });
    var gross = (baseUnit+extraUnit)*months;
    var discPct = per[2] + billState.promo;
    var discVal = Math.round(gross*discPct);
    var total = gross - discVal;

    var permonth = Math.round(total/months);
    var monthsLbl = monthWord(months);

    // градиентная карточка «Текущий тариф» — фактическая действующая подписка
    var cur = '<div class="bs-cur">'
      + '<div class="cr"><span class="crl">Текущий тариф</span><span class="cbadge">Активен</span></div>'
      + '<div class="cn">'+p.cur.name+'</div>'
      + '<div class="cmeta">'+(p.cur.info?'<span>'+SVG.user+p.cur.info+'</span>':'')+(p.cur.exp?'<span>'+SVG.cal+p.cur.exp+'</span>':'')+'</div>'
      + ((p.cur.opts&&p.cur.opts.length)?'<div class="copts">'+p.cur.opts.map(function(o){return '<span class="coch">'+o+'</span>';}).join('')+'</div>':'')
      + '</div>'
      + (billState.auto.on ? '<div class="bs-auto">'+SVG.renew+'Автопродление: <span class="ab">включено</span><a id="bill-auto">Управление</a></div>' : '');

    // блок стоимости: при периоде без скидки «Стоимость без скидки» не показываем (дублирует Итого)
    var cost = '';
    if(discVal>0){
      cost += '<div class="cl"><span>Стоимость без скидки</span><span>'+rub(gross)+'</span></div>';
      cost += '<div class="cl"><span>Скидка '+Math.round(discPct*100)+'%'+(billState.promo?' (промокод)':'')+'</span><span class="g">− '+rub(discVal)+'</span></div>';
    }

    var fc = tier ? featCount(p) : null;
    // выбранные опции — отдельными строками с ценой
    var optRows = extraRows.map(function(r){ return '<div class="orow orow-opt"><span>'+r[0]+'</span><b class="ov">+ '+rub(r[1])+' / мес</b></div>'; }).join('');

    document.getElementById('bill-side').innerHTML = cur
      + '<div class="order"><h3>Ваш заказ</h3>'
        + '<div class="orow"><span>Тариф</span><b>'+name+'</b></div>'
        + ((tier&&tier.loc!=null)?'<div class="orow"><span>Количество филиалов</span><b>'+tier.loc+'</b></div>':'')
        + (fc?'<div class="orow"><span>Выбранные функции</span><b>'+fc.on+' из '+fc.all+'</b></div>':'')
        + ((tier&&tier.auto!=null)?'<div class="orow"><span>AI-ответы</span><b>'+(tier.auto==='нет'?'нет':tier.auto+' / мес')+'</b></div>':'')
        + ((tier&&tier.del!=null)?'<div class="orow"><span>Удаление негатива</span><b>'+(tier.del==='нет'?'нет':tier.del+' / мес')+'</b></div>':'')
        + (optRows?'<div class="osub">Опции</div>'+optRows:'')
        + '<div class="orow"><span>Период оплаты</span><b>'+monthsLbl+'</b></div>'
        + (cost?'<div class="calc">'+cost+'</div>':'')
        + '<div class="total"><span class="tl">Итого к оплате</span><span class="tr"><div class="tv">'+(total>0?rub(total):'0 ₽')+'</div>'+(total>0&&months>1?'<div class="tpm">'+rub(permonth)+' в месяц</div>':'')+'</span></div>'
        + (total>0 ? '<div class="pay-h">Способ оплаты</div>'
            + '<div class="pm"><button class="'+(billState.pm==='card'?'on':'')+'" data-pm="card">'+SVG.card+'Картой</button><button class="'+(billState.pm==='inv'?'on':'')+'" data-pm="inv">'+SVG.doc+'По счёту</button></div>'
            + '<button class="paybtn" id="bill-pay">'+(billState.pm==='inv'?'Получить счёт':'Оплатить '+rub(total))+'</button>'
            + '<div class="bs-offer"><span>Нажимая кнопку «Оплатить», вы соглашаетесь с <a href="https://dailygrow.ru/oferta.pdf/" target="_blank" rel="noopener">условиями использования</a> сервиса.</span></div>'
          : '<button class="paybtn" id="bill-pay">Начать бесплатно</button>'
            + '<div class="bs-offer"><span>Бесплатный тариф: 1 филиал, виджет и сбор отзывов. В любой момент можно перейти на платный.</span></div>')
      + '</div>';
  }
  /* «12 месяцев» / «3 месяца» / «1 месяц» */
  function monthWord(n){ var a=n%10,b=n%100; var w=(a===1&&b!==11)?'месяц':((a>=2&&a<=4)&&(b<10||b>=20)?'месяца':'месяцев'); return n+' '+w; }

  function renderAll(){ renderTabs(); renderBody(); renderSide(); }

  /* ---------- итог заказа (для модалок) ---------- */
  function calcOrder(p){
    var per=PERS[p._per], months=per[1], base=monthly(p), gross=base*months;
    var discPct=per[2]+billState.promo, total=gross-Math.round(gross*discPct);
    var t=p.mode==='loc'?p.tiers[effTier(p)]:p.plans[p._plan];
    var name=p.mode==='loc'?(t.band||t.name):t.name;
    return { name:name, months:months, total:total };
  }

  /* ---------- модальные окна ---------- */
  function openModal(html){
    var pane=document.getElementById('p-bill'); if(!pane) return;
    closeModal();
    var ov=document.createElement('div'); ov.className='bm-ov'; ov.id='bill-modal';
    ov.innerHTML='<div class="bm"><button class="bm-x" data-mclose aria-label="Закрыть">×</button>'+html+'</div>';
    pane.appendChild(ov);
    ov.addEventListener('click', function(e){ if(e.target===ov || e.target.closest('[data-mclose]')) closeModal(); });
  }
  function closeModal(){ var m=document.getElementById('bill-modal'); if(m) m.remove(); }

  /* модалка «Получить счёт на оплату» (оплата по расчётному счёту) */
  function invoiceModalHtml(p){
    var o=calcOrder(p);
    return '<div class="bm-h">Получить счёт на оплату</div>'
      + '<div class="bm-sub">Сервис DailyGrow «'+p.tab+'» (Проект № '+BILL.project.num+' «'+BILL.project.name+'», тариф «'+o.name+'», срок использования '+monthWord(o.months)+').</div>'
      + '<div class="bm-cost">Стоимость: <b>'+rub(o.total)+'</b></div>'
      + '<div class="bm-form">'
        + '<div class="bm-row"><div class="bm-f"><label>Телефон для связи<i>*</i></label><input type="tel" value="'+BILL.phone+'"></div>'
          + '<div class="bm-f"><label>Электронная почта<i>*</i></label><input type="email" value="'+BILL.email+'"></div></div>'
        + '<div class="bm-f"><label>Название организации<i>*</i></label><input placeholder="Название организации"></div>'
        + '<div class="bm-row"><div class="bm-f"><label>ИНН<i>*</i></label><input placeholder="ИНН" inputmode="numeric"></div>'
          + '<div class="bm-f"><label>КПП<i>*</i></label><input id="bm-kpp" placeholder="КПП" inputmode="numeric"></div></div>'
        + '<label class="bm-ck"><input type="checkbox" id="bm-nokpp">Нет КПП</label>'
        + '<div class="bm-f"><label>Юридический адрес<i>*</i></label><textarea placeholder="Адрес"></textarea></div>'
        + '<div class="bm-f" id="bm-post-wrap" style="display:none"><label>Почтовый адрес<i>*</i></label><textarea placeholder="Адрес"></textarea></div>'
        + '<div class="bm-tg" id="bm-samesame"><div class="bmsw on"></div>Совпадает с юридическим адресом</div>'
      + '</div>'
      + '<button class="bm-btn" data-mclose>Получить счёт</button>';
  }

  /* модалка управления автопродлением */
  function autoModalHtml(p){
    var o=calcOrder(p), a=billState.auto;
    return '<div class="bm-h">Автопродление</div>'
      + '<div class="bm-note">Автопродление по умолчанию включено для всех операций по карте. Списание происходит автоматически на условиях, действующих на дату подключения, даже если цена тарифа выросла.</div>'
      + '<div class="bm-sub2">Текущая подписка</div>'
      + '<div class="arow"><span>Проект</span><b>'+BILL.project.name+'</b></div>'
      + '<div class="arow"><span>Сервис</span><b>'+p.tab+'</b></div>'
      + '<div class="arow"><span>Тариф</span><b>'+o.name+'</b></div>'
      + '<div class="arow"><span>Период</span><b>'+monthWord(o.months)+'</b></div>'
      + '<div class="arow"><span>Сумма пополнения</span><b>'+rub(o.total)+'</b></div>'
      + '<div class="bm-form" style="margin-top:14px">'
        + '<div class="bm-row"><div class="bm-f"><label>Число месяца списания</label><input id="bm-day" type="number" min="1" max="28" value="'+a.day+'"></div>'
          + '<div class="bm-f"><label>&nbsp;</label><div class="bm-tg" id="bm-autotg"><div class="bmsw'+(a.on?' on':'')+'"></div>Автопродление '+(a.on?'включено':'выключено')+'</div></div></div>'
      + '</div>'
      + '<button class="bm-btn" id="bm-autosave">Сохранить</button>';
  }

  var billWired=false;
  function billInit(){
    var pane=document.getElementById('p-bill'); if(!pane||billWired)return; billWired=true;
    renderAll();
    pane.addEventListener('click', function(e){
      var tb=e.target.closest('[data-bp]'); if(tb){ billState.pi=+tb.getAttribute('data-bp'); billState.promo=0; billState.promoName=''; renderAll(); return; }
      var lc=e.target.closest('[data-loc]'); if(lc){ var lp=P(); lp._loc=+lc.getAttribute('data-loc'); if(lp.planTiers && lp._loc===0){ lp._want=[]; lp._opts={data:false,mng:false,crm:false}; } renderBody(); renderSide(); return; }
      if(e.target.closest('.finfo')){ return; } // клик по иконке подсказки не переключает плитку
      var ft=e.target.closest('[data-feat]'); if(ft){ var pp=P(), fi=+ft.getAttribute('data-feat'), ff=pp.feats[fi]; if(ff.opt){ pp._opts[ff.optk]=!pp._opts[ff.optk]; } else { pp._want[fi]=!pp._want[fi]; } renderBody(); renderSide(); return; }
      var pc=e.target.closest('[data-plan]'); if(pc){ P()._plan=+pc.getAttribute('data-plan'); renderBody(); renderSide(); return; }
      var pr=e.target.closest('[data-per]'); if(pr){ P()._per=+pr.getAttribute('data-per'); renderPers(); renderSide(); return; }
      var pm=e.target.closest('[data-pm]'); if(pm){ billState.pm=pm.getAttribute('data-pm'); renderSide(); return; }
      if(e.target.id==='bill-pay'){ if(billState.pm==='inv'){ openModal(invoiceModalHtml(P())); } else { alert('Переход к оплате (демо)'); } return; }
      if(e.target.closest('#bill-auto')){ openModal(autoModalHtml(P())); return; }
      // внутри модалки «счёт»: «Совпадает с юр. адресом» — показываем/прячем почтовый
      var ss=e.target.closest('#bm-samesame'); if(ss){ var sw=ss.querySelector('.bmsw'); sw.classList.toggle('on'); var w=document.getElementById('bm-post-wrap'); if(w) w.style.display=sw.classList.contains('on')?'none':''; return; }
      // «Нет КПП» — блокируем поле КПП
      if(e.target.id==='bm-nokpp'){ var k=document.getElementById('bm-kpp'); if(k){ k.disabled=e.target.checked; if(e.target.checked){ k.value=''; } } return; }
      // автопродление: переключатель в модалке
      var at=e.target.closest('#bm-autotg'); if(at){ var asw=at.querySelector('.bmsw'); asw.classList.toggle('on'); at.lastChild.textContent='Автопродление '+(asw.classList.contains('on')?'включено':'выключено'); return; }
      if(e.target.id==='bm-autosave'){ var sw2=document.querySelector('#bm-autotg .bmsw'), dd=document.getElementById('bm-day'); if(sw2) billState.auto.on=sw2.classList.contains('on'); if(dd){ var dv=parseInt(dd.value,10); if(dv>=1&&dv<=28) billState.auto.day=dv; } closeModal(); renderSide(); return; }
    });
  }
  billInit();
