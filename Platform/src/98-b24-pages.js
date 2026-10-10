<script>
/* ===== v27: Остальные страницы приложения «Диалоги» (Bitrix24): Профили, Обзор+Обратная связь, Настройки, Поддержка ===== */
(function(){
  var css='#st-b24{'
   +'.pf-av{width:34px;height:34px;border-radius:50%;display:grid;place-items:center;color:#fff;font-weight:700;font-size:12px}'
   +'.msgr{font-size:11px;font-weight:700;padding:3px 9px;border-radius:7px;display:inline-block}'
   +'.msgr.max{background:#eef0ff;color:#5b4ae0}.msgr.wa{background:#e7f8ee;color:#1f9d63}.msgr.tg{background:#e7f2fb;color:#2f80ed}.msgr.bot{background:#f3eaff;color:#8A5AC2}'
   +'.rate{color:#f5a623;font-size:13px;letter-spacing:1px}'
   +'.dist-row{display:grid;grid-template-columns:52px 1fr 80px;align-items:center;gap:10px;margin:6px 0;font-size:12.5px}'
   +'.dist-bar{height:9px;border-radius:5px;background:var(--card-2);overflow:hidden}'
   +'.dist-bar i{display:block;height:100%;border-radius:5px;background:var(--brand)}'
   +'.tpl-card{border:1px solid var(--line);border-radius:12px;padding:14px;margin-bottom:12px;background:var(--card)}'
   +'.tpl-card .th{display:flex;justify-content:space-between;align-items:center;gap:10px;margin-bottom:9px}'
   +'.tpl-txt{font-size:13px;color:var(--ink-2);background:var(--card-2);border:1px solid var(--line);border-radius:9px;padding:10px 12px;line-height:1.5;white-space:pre-wrap}'
   +'.tpl-tag{font-size:11px;font-weight:600;color:var(--ink-3);background:var(--card-2);border:1px solid var(--line);border-radius:6px;padding:3px 9px;display:inline-block;margin-top:9px}'
   +'.frow{display:grid;grid-template-columns:200px 1fr;gap:14px;align-items:start;padding:12px 0;border-bottom:1px solid var(--line)}'
   +'.frow:last-child{border-bottom:0}.frow .fl{font-size:13px;font-weight:600;color:var(--ink-2);padding-top:9px}'
   +'.sup-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:14px}'
   +'.sup-card{border:1px solid var(--line);border-radius:14px;padding:18px;text-align:center;background:var(--card)}'
   +'.sup-ic{width:46px;height:46px;border-radius:12px;display:grid;place-items:center;font-size:22px;margin:0 auto 10px;color:#fff}'
   +'@media(max-width:820px){.sup-grid{grid-template-columns:1fr}.frow{grid-template-columns:1fr}}'
   +'}';
  var s=document.createElement('style');s.textContent=css;document.head.appendChild(s);

  var side=document.getElementById('b24-side'), main=document.getElementById('b24-main');
  if(!side||!main)return;
  function esc(x){return String(x).replace(/[&<>]/g,function(c){return{"&":"&amp;","<":"&lt;",">":"&gt;"}[c];});}
  function pane(id){var p=document.createElement('div');p.className='pane';p.id='p-'+id;main.appendChild(p);return p;}
  function nav(id,label,svg){var b=document.createElement('button');b.className='snav';b.setAttribute('data-p',id);b.setAttribute('onclick',"goB24('"+id+"',this)");b.innerHTML=svg+label;side.appendChild(b);return b;}
  function subtabs(root){root.addEventListener('click',function(e){var t=e.target.closest('.subtab');if(!t)return;var g=t.closest('.pane');[].forEach.call(g.querySelectorAll('.subtab'),function(x){x.classList.toggle('on',x===t);});[].forEach.call(g.querySelectorAll('.subpane'),function(x){x.classList.toggle('on',x.getAttribute('data-st')===t.getAttribute('data-st'));});});}

  var IC={prof:'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/></svg>',
    fb:'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2l3 7h7l-5.5 4 2 7-6.5-4.5L5.5 22l2-7L2 11h7z"/></svg>',
    set:'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>',
    sup:'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>'};

  /* ───────── Профили ───────── */
  var pProf=pane('prof');
  var DIRS=['Автограф','Место встречи','Юго-Западный','Эндемик','Основа','Сибиряк'];
  var PROFILES=[
    ['Ольга К.','#2f80ed','wa','MAX','79247160102','on','Автограф'],
    ['Елена Щ.','#8A5AC2','max','MAX','79246007098','on','Автограф'],
    ['Виктория С.','#0E8C8C','max','MAX','79641264885','on','Юго-Западный'],
    ['Вера П.','#B9800C','max','MAX','79642896421','on','Юго-Западный'],
    ['Мария Л.','#C0603A','max','MAX','79641081511','on','Основа'],
    ['Вардуи С.','#3E8E6E','max','MAX','79642895845','on','Сибиряк'],
    ['Ольга В.','#2F6DB3','max','MAX','79647469476','on','Место встречи'],
    ['Екатерина С.','#B3417A','max','MAX','79641029254','on','Место встречи'],
    ['Мария Т.','#8390a4','','—','79642720184','off','Автограф'],
    ['Za4em_bot','#6b40e6','bot','БОТ MAX','—','on','Автограф']
  ];
  var MLAB={max:'MAX',wa:'WhatsApp',tg:'Telegram',bot:'БОТ MAX'};
  pProf.innerHTML='<div class="page-head"><div><div class="h1">Профили</div><div class="sub">Подключённые аккаунты мессенджеров (MAX / WhatsApp / Telegram). Каждый профиль — канал менеджера с привязанным ИИ-ассистентом направления. Данные обезличены.</div></div>'
    +'<div style="display:flex;gap:8px;flex-wrap:wrap"><button class="btn2 pri">＋ Создать профиль</button><button class="btn2 gh">Инструкция MAX</button><button class="btn2 gh">Инструкция Telegram</button><button class="btn2 gh">Виджет для сайта</button></div></div>'
    +'<div class="card" style="padding:4px 4px 2px"><table><thead><tr><th>Профиль</th><th>Мессенджер</th><th>Телефон / ID</th><th>Статус</th><th>AI ассистент</th><th>Активен до</th><th>Подписка</th></tr></thead><tbody>'
    +PROFILES.map(function(p){var init=p[0].replace('Za4em_bot','Z')[0]+(p[0].split(' ')[1]?p[0].split(' ')[1][0]:'');
      return '<tr><td><div style="display:flex;align-items:center;gap:10px"><span class="pf-av" style="background:linear-gradient(135deg,'+p[1]+',color-mix(in srgb,'+p[1]+' 65%,#000 8%))">'+esc(init.toUpperCase())+'</span><span class="td-n">'+esc(p[0])+'</span></div></td>'
      +'<td>'+(p[2]?'<span class="msgr '+p[2]+'">'+MLAB[p[2]]+'</span>':'<span style="color:var(--ink-3)">—</span>')+'</td>'
      +'<td class="mono">'+esc(p[4])+'</td>'
      +'<td>'+(p[5]==='on'?'<span class="bdg ok">Подключён</span>':'<span class="bdg lost">Не подключён</span>')+'</td>'
      +'<td><select style="padding:7px 32px 7px 10px;font-size:13px">'+DIRS.map(function(d){return '<option'+(d===p[6]?' selected':'')+'>'+d+'</option>';}).join('')+'</select></td>'
      +'<td class="mono">31.12.2026</td><td><button class="btn2 ol" style="padding:6px 12px">Продлить</button></td></tr>';}).join('')
    +'</tbody></table></div>';

  /* ───────── Обзор + Обратная связь ───────── */
  var pFb=pane('feedback');
  var DIST=[[5,22,47],[4,16,34],[3,6,13],[2,2,4],[1,1,2]];
  var REVIEWS=[
    [5,'Клиент А.','Ольга К.','Автограф','Всё отлично, быстро решили вопрос','14.03.2026'],
    [5,'Клиент Б.','Екатерина С.','Место встречи','Лучший менеджер, помогли с ипотекой','12.03.2026'],
    [4,'Клиент В.','Елена Щ.','Автограф','Хорошая работа, спасибо','11.03.2026'],
    [3,'Клиент Г.','Вера П.','Юго-Западный','Нормально, но ждал ответ дольше','10.03.2026'],
    [2,'Клиент Д.','Вардуи С.','Сибиряк','Долго отвечали на показ','08.03.2026'],
    [5,'Клиент Е.','Ольга В.','Место встречи','Очень оперативно, рекомендую','06.03.2026']
  ];
  var stars=function(n){return '★★★★★'.slice(0,n)+'☆☆☆☆☆'.slice(0,5-n);};
  pFb.innerHTML='<div class="page-head"><div><div class="h1">Аналитика · Обратная связь</div><div class="sub">Оценки клиентов после диалога (NPS-рассылки) и сводка по аккаунту. Обезличенная демо-выборка.</div></div></div>'
    +'<div class="subtabs"><button class="subtab on" data-st="ov">Обзор</button><button class="subtab" data-st="fb">Обратная связь</button></div>'
    +'<div class="subpane on" data-st="ov">'
      +'<div class="stats"><div class="stat"><div class="n">Диалогов за 30 дней</div><div class="v">685</div><div class="s">по 9 менеджерам</div></div>'
      +'<div class="stat"><div class="n">Отправлено рассылок</div><div class="v">312</div><div class="s">NPS + уведомления</div></div>'
      +'<div class="stat"><div class="n">Собрано оценок</div><div class="v">47 <span class="chip g">15%</span></div><div class="s">ответов на запрос</div></div>'
      +'<div class="stat"><div class="n">Средний рейтинг</div><div class="v">4.6 <span class="rate">★</span></div><div class="s">из 5.0</div></div></div>'
      +'<div class="card"><div class="card-t">Распределение оценок</div><div class="card-s">47 оценок за период</div>'
      +DIST.map(function(d){return '<div class="dist-row"><span><b>'+d[0]+'</b> <span class="rate">★</span></span><div class="dist-bar"><i style="width:'+d[2]+'%"></i></div><span style="text-align:right;color:var(--ink-3)">'+d[1]+' · '+d[2]+'%</span></div>';}).join('')
      +'</div></div>'
    +'<div class="subpane" data-st="fb">'
      +'<div class="jtools"><div class="fpill">Период: 30 дней ▾</div><div class="fpill">Все сотрудники ▾</div><div class="fpill">Все оценки ▾</div><button class="btn2 gh" style="margin-left:auto">↓ Экспорт XLS</button></div>'
      +'<div class="stats"><div class="stat"><div class="n">Всего оценок</div><div class="v">47</div><div class="s">диалогов с обратной связью</div></div>'
      +'<div class="stat"><div class="n">Позитивных</div><div class="v" style="color:var(--good)">38 <span class="chip g">81%</span></div><div class="s">4★ и 5★</div></div>'
      +'<div class="stat"><div class="n">Негативных</div><div class="v" style="color:var(--bad)">3 <span class="chip w">6%</span></div><div class="s">1★ и 2★</div></div>'
      +'<div class="stat"><div class="n">Нейтральных</div><div class="v" style="color:var(--warn)">6 <span class="chip w">13%</span></div><div class="s">3★</div></div></div>'
      +'<div class="card" style="padding:4px 4px 2px"><table><thead><tr><th>Оценка</th><th>Клиент</th><th>Сотрудник</th><th>Направление</th><th>Отзыв</th><th>Дата</th></tr></thead><tbody>'
      +REVIEWS.map(function(r){return '<tr><td class="rate" style="white-space:nowrap">'+stars(r[0])+'</td><td class="td-n">'+esc(r[1])+'</td><td>'+esc(r[2])+'</td><td>'+esc(r[3])+'</td><td style="color:var(--ink-2)">'+esc(r[4])+'</td><td class="mono">'+esc(r[5])+'</td></tr>';}).join('')
      +'</tbody></table></div></div>';
  subtabs(pFb);

  /* ───────── Настройки ───────── */
  var pSet=pane('setb24');
  var TPLS=[
    ['Екатерина С. · Место встречи','Добрый день!\nЭто Екатерина, ЖК «Место встречи» 👋','Екатерина — Место встречи'],
    ['Кристина В. · Эндемик','Добрый день!\nСпасибо за интерес к концепт-отелю «Эндемик» в историческом центре.','Кристина — Эндемик'],
    ['Елена К. · Юго-Западный','Добрый день!\nЭто Елена, ЖК «Юго-Западный».','Елена — Юго-Западный'],
    ['Елена С. · Основа','Здравствуйте 👋 Это Елена, ЖК «Основа».','Елена — Основа']
  ];
  var TRIGGERS=[
    ['Новая заявка в MAX','on','Уведомление о новых заявках','valevskaya_new_lead','Новая заявка'],
    ['Новая заявка','on','Новая заявка · Елена Щ.','shukina_new_lead','Новая заявка']
  ];
  var ANALYSIS_PROMPT='Проанализируй диалог между менеджером и его собеседником для отчёта по менеджерам.\n\nТЕГИ РОЛЕЙ — ЭТО НАПРАВЛЕНИЕ СООБЩЕНИЯ, А НЕ РЕАЛЬНАЯ РОЛЬ. Определяй partnerType по СОДЕРЖАНИЮ, а не по метке Б24.\n\nСНАЧАЛА ОТСЕКИ ПУСТЫЕ/ОДНОСТОРОННИЕ → {"empty": true, ... }.\n\npartnerType: client | agent | service.\nscore: 0–100 (для service → null, в среднюю не входит).\ngrowthPoints: до 5 (neg, потом pos). risks: до 5. reason: одно предложение-факт.\n\nУЧЁТ ОБРЕЗКИ: при isTruncatedByPeriod не штрафовать за «нет следующего шага».\n\nВерни JSON: { empty, partnerType, score, growthPoints:[{type,text}], risks:[...], reason }';
  pSet.innerHTML='<div class="page-head"><div><div class="h1">Настройки</div><div class="sub">ИИ-ассистент, шаблоны сообщений, рассылки и уведомления по триггеру.</div></div></div>'
    +'<div class="subtabs"><button class="subtab on" data-st="ai">ИИ-ассистент</button><button class="subtab" data-st="tpl">Шаблоны сообщений</button><button class="subtab" data-st="bc">Рассылки</button><button class="subtab" data-st="trg">Уведомления по триггеру</button></div>'
    +'<div class="subpane on" data-st="ai">'
      +'<div class="card"><div class="card-t">Профиль ИИ-ассистента</div><div class="card-s">Пустые поля заменяются автодетектом по диалогу</div>'
        +'<div class="conn-row"><div class="conn-m"><div class="nm">Использовать кастомный промт</div><div class="ds">редактировать вручную; пол менеджера не подставляется</div></div><span class="switch on"></span></div>'
        +'<div class="conn-row"><div class="conn-m"><div class="nm">Применять по умолчанию</div><div class="ds">если к чату не привязан ассистент</div></div><span class="switch"></span></div>'
        +'<div class="conn-row"><div class="conn-m"><div class="nm">Исправление ошибок</div><div class="ds">исправлять опечатки перед отправкой</div></div><span class="switch on"></span></div>'
      +'</div>'
      +'<div class="grid2"><div class="card"><div class="card-t">Промт ассистента</div><div class="card-s">подсказки менеджеру</div><textarea rows="7" style="font-family:ui-monospace,monospace;font-size:12.5px">Ты — ИИ-ассистент менеджера по продажам недвижимости ЖК «Автограф».\nСтиль: тёплый, профессиональный. Обращение на «Вы», по имени.\nЖЁСТКИЕ ПРАВИЛА: всё в чат (не на почту); заканчивать чётким следующим шагом; один призыв на сообщение; не выдумывать цены; возражение отрабатывать внутри направления.</textarea></div>'
      +'<div class="card"><div class="card-t">Промт для анализа (отчёт «Аналитика диалогов»)</div><div class="card-s">если пусто — промт по умолчанию</div><textarea rows="7" style="font-family:ui-monospace,monospace;font-size:12.5px">'+esc(ANALYSIS_PROMPT)+'</textarea></div></div>'
      +'<div style="display:flex;gap:10px;justify-content:flex-end"><button class="btn2 gh">Вернуть системный</button><button class="btn2 pri">Сохранить</button></div>'
    +'</div>'
    +'<div class="subpane" data-st="tpl">'
      +'<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:14px"><div class="card-s" style="margin:0">Готовые шаблоны ответов для быстрой отправки</div><button class="btn2 pri">＋ Добавить шаблон</button></div>'
      +TPLS.map(function(t){return '<div class="tpl-card"><div class="th"><b>'+esc(t[0])+'</b><button class="btn2 gh" style="padding:6px 12px">Сохранить</button></div><div class="tpl-txt">'+esc(t[1])+'</div><span class="tpl-tag">'+esc(t[2])+'</span></div>';}).join('')
    +'</div>'
    +'<div class="subpane" data-st="bc">'
      +'<div class="card"><div class="card-t">Новая рассылка</div>'
      +'<div class="frow"><div class="fl">Название*</div><div><input class="inp" value="Новая рассылка" style="width:100%"></div></div>'
      +'<div class="frow"><div class="fl">Описание</div><div><textarea rows="2" placeholder="Описание"></textarea></div></div>'
      +'<div class="frow"><div class="fl">Включено</div><div><span class="switch"></span></div></div>'
      +'<div class="frow"><div class="fl">trigger_id*</div><div><input class="inp" value="new_trigger" style="width:100%"></div></div>'
      +'<div class="frow"><div class="fl">Текст сообщения</div><div><textarea rows="3" placeholder="Текст сообщения"></textarea></div></div>'
      +'<div class="frow"><div class="fl">Профиль по умолчанию</div><div><select style="width:100%"><option>Выберите менеджера</option></select><div class="side-help" style="margin-top:8px">Если не задан — отправится в существующий диалог с последним сообщением.</div></div></div>'
      +'<div class="frow"><div class="fl">Обратная связь с AI-суммаризацией</div><div><span class="switch"></span></div></div>'
      +'<div style="display:flex;gap:10px;justify-content:flex-start;padding-top:14px"><button class="btn2 gh">Назад</button><button class="btn2 pri">Сохранить</button></div>'
      +'</div></div>'
    +'<div class="subpane" data-st="trg">'
      +'<div style="display:flex;justify-content:flex-end;margin-bottom:12px"><button class="btn2 pri">＋ Создать</button></div>'
      +'<div class="card" style="padding:4px 4px 2px"><table><thead><tr><th>Название</th><th>Включено</th><th>Описание</th><th>trigger_id</th><th>Текст</th></tr></thead><tbody>'
      +TRIGGERS.map(function(t){return '<tr><td class="td-n">'+esc(t[0])+'</td><td><span class="switch '+(t[1]==='on'?'on':'')+'"></span></td><td>'+esc(t[2])+'</td><td class="mono">'+esc(t[3])+'</td><td>'+esc(t[4])+'</td></tr>';}).join('')
      +'</tbody></table></div></div>';
  subtabs(pSet);

  /* ───────── Поддержка ───────── */
  var pSup=pane('support');
  pSup.innerHTML='<div class="page-head"><div><div class="h1">Поддержка</div><div class="sub">Подключим, настроим и ответим на вопросы за 5 минут.</div></div></div>'
    +'<div class="sup-grid">'
    +'<div class="sup-card"><div class="sup-ic" style="background:#7b61ff">M</div><div class="card-t">MAX</div><div class="card-s">Чат поддержки в MAX</div><button class="btn2 ol" style="margin-top:10px">Написать в MAX</button></div>'
    +'<div class="sup-card"><div class="sup-ic" style="background:#29a0e0">✈</div><div class="card-t">Telegram</div><div class="card-s">@dailygrow_bot</div><button class="btn2 ol" style="margin-top:10px">Написать в Telegram</button></div>'
    +'<div class="sup-card"><div class="sup-ic" style="background:#25d366">✆</div><div class="card-t">WhatsApp</div><div class="card-s">Ответим в рабочее время</div><button class="btn2 ol" style="margin-top:10px">Написать в WhatsApp</button></div>'
    +'</div>'
    +'<div class="card" style="margin-top:16px"><div class="card-t">База знаний</div><div class="card-s">Инструкции по настройке интеграции Bitrix24 и мессенджеров</div>'
    +'<div class="conn-row"><div class="conn-ic">📘</div><div class="conn-m"><div class="nm">Подключение Бота MAX по токену</div><div class="ds">пошагово, ~5 минут</div></div><button class="btn2 gh">Открыть</button></div>'
    +'<div class="conn-row"><div class="conn-ic">🔗</div><div class="conn-m"><div class="nm">Привязка сущностей CRM к диалогам</div><div class="ds">лиды, сделки, контакты</div></div><button class="btn2 gh">Открыть</button></div>'
    +'<div class="conn-row"><div class="conn-ic">⚡</div><div class="conn-m"><div class="nm">Триггеры и автоответы</div><div class="ds">уведомления по событиям Б24</div></div><button class="btn2 gh">Открыть</button></div>'
    +'</div>';

  /* ───────── nav + порядок ───────── */
  nav('prof','Профили',IC.prof);
  nav('feedback','Обратная связь',IC.fb);
  nav('setb24','Настройки',IC.set);
  nav('support','Поддержка',IC.sup);
  /* желаемый порядок в сайдбаре сцены Б24 */
  ['dlgs','prof','dlg','feedback','setb24','support'].forEach(function(id){var b=side.querySelector('.snav[data-p="'+id+'"]');if(b)side.appendChild(b);});
  /* переименуем раздел чатов под приложение */
  var chatsNav=side.querySelector('.snav[data-p="dlgs"]');
  if(chatsNav){var tn=[].slice.call(chatsNav.childNodes).filter(function(n){return n.nodeType===3;})[0];if(tn)tn.nodeValue='AI Мессенджер';}
})();
</script>
