<script>
/* ===== v24: Аналитика диалогов (B24 messenger-ассистент) — РОП-отчёт в кабинете, тема DailyGrow ===== */
(function(){
  /* ---- стиль (scoped под #p-dlg, нативный CSS-nesting) ---- */
  var css='#p-dlg{'
   +'--accent:#2f80ed;--accent-2:#1f6fe0;--accent-soft:#eaf2fe;'
   +'--surface:#fff;--surface-2:#f6f8fb;--surface-3:#eef1f6;'
   +'--ink:#141b2e;--muted:#48546b;--faint:#8390a4;--border:#e4e8ef;--border-strong:#d6dbe4;'
   +'--good:#1f9d63;--good-soft:#e7f6ee;--warn:#c47d12;--warn-soft:#fdf3e2;--crit:#e0524c;--crit-soft:#fdecec;'
   +'--shadow:0 1px 2px rgba(20,27,46,.06),0 8px 30px rgba(20,27,46,.08);'
   +'color:var(--ink);font-size:14px;'
   +'.mono{font-variant-numeric:tabular-nums}'
   +'h2,h3,h4{margin:0}'
   +'.dlg-sub{display:flex;gap:4px;border-bottom:1px solid var(--border);margin-bottom:18px}'
   +'.dlg-sub button{font-weight:700;font-size:14px;border:0;background:transparent;color:var(--faint);padding:9px 16px;border-radius:9px 9px 0 0;cursor:pointer;border-bottom:2px solid transparent;font-family:inherit}'
   +'.dlg-sub button[aria-selected="true"]{color:var(--accent);border-bottom-color:var(--accent)}'
   +'.dlg-page[hidden]{display:none}'
   +'.filters{display:flex;flex-wrap:wrap;gap:12px;align-items:flex-end;padding:0 0 16px}'
   +'.field{display:flex;flex-direction:column;gap:5px}'
   +'.field label{font-size:11px;font-weight:600;letter-spacing:.05em;text-transform:uppercase;color:var(--faint)}'
   +'.seg{display:inline-flex;background:var(--surface-2);border:1px solid var(--border);border-radius:9px;padding:3px;gap:2px;flex-wrap:wrap}'
   +'.seg button{font-size:13px;font-weight:600;border:0;background:transparent;color:var(--muted);padding:6px 13px;border-radius:6px;cursor:pointer;font-family:inherit}'
   +'.seg button[aria-pressed="true"]{background:var(--surface);color:var(--accent);box-shadow:var(--shadow)}'
   +'.filter-note{font-size:12px;color:var(--faint);margin-left:auto;align-self:center}'
   +'.kpis{display:grid;grid-template-columns:repeat(4,1fr);gap:14px;margin-bottom:16px}'
   +'.kpi{background:var(--surface);border:1px solid var(--border);border-radius:14px;padding:16px 16px 12px;box-shadow:var(--shadow);display:flex;flex-direction:column;gap:2px}'
   +'.kpi .klab{font-size:12px;font-weight:600;color:var(--muted)}'
   +'.kpi .kval{font-weight:800;font-size:28px;letter-spacing:-.02em;line-height:1.1;margin-top:4px}'
   +'.kpi .kfoot{display:flex;align-items:center;justify-content:space-between;margin-top:8px}'
   +'.delta{font-size:12px;font-weight:600}.delta.up{color:var(--good)}.delta.down{color:var(--crit)}'
   +'.legend{display:flex;flex-wrap:wrap;gap:16px;align-items:center;margin:0 2px 16px;font-size:12.5px;color:var(--muted)}'
   +'.legend .lg{display:inline-flex;align-items:center;gap:6px}'
   +'.legend i{width:9px;height:9px;border-radius:50%;display:inline-block}'
   +'.legend i.won{background:var(--good)}.legend i.prog{background:var(--accent)}.legend i.nw{background:var(--faint)}.legend i.lost{background:var(--crit)}'
   +'.dpanel{background:var(--surface);border:1px solid var(--border);border-radius:16px;box-shadow:var(--shadow);margin-bottom:18px;overflow:hidden}'
   +'.panel-h{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:16px 18px;border-bottom:1px solid var(--border)}'
   +'.panel-h h2{font-size:15px;font-weight:700}.panel-h .psub{font-size:12px;color:var(--faint)}'
   +'.chart{padding:14px 18px 18px}'
   +'.crow{display:grid;grid-template-columns:120px 1fr 46px;align-items:center;gap:12px;padding:7px 0}'
   +'.crow .cname{font-size:13px;font-weight:600}'
   +'.ctrack{position:relative;height:26px;background:var(--surface-2);border-radius:7px;overflow:hidden}'
   +'.cfill{position:absolute;inset:0 auto 0 0;border-radius:7px;display:flex;align-items:center;padding-left:10px}'
   +'.cfill span{font-size:11px;font-weight:700;color:#fff}'
   +'.ctick{position:absolute;top:0;bottom:0;width:1px;background:var(--border-strong);opacity:.7}'
   +'.ctick b{position:absolute;top:-16px;left:-6px;font-size:9px;color:var(--faint);font-weight:600}'
   +'.cval{font-weight:600;font-size:13px;text-align:right}'
   +'.grp-h{display:flex;align-items:center;gap:12px;padding:13px 18px;background:var(--surface-2);border-bottom:1px solid var(--border)}'
   +'.grp-h .gtitle{font-weight:700;font-size:14px}.grp-h .gmeta{font-size:12px;color:var(--muted)}'
   +'.grp-h .gdot{width:9px;height:9px;border-radius:3px;flex:none}'
   +'.grp-stat{margin-left:auto;display:flex;gap:18px}'
   +'.grp-stat div{font-size:12px;color:var(--muted)}.grp-stat b{font-weight:600;color:var(--ink);font-size:13px}'
   +'.thead,.mrow{display:grid;grid-template-columns:1.6fr .8fr .9fr .9fr .9fr 1.1fr 22px;gap:10px;align-items:center}'
   +'.thead{padding:9px 18px;border-bottom:1px solid var(--border)}'
   +'.thead span{font-size:10.5px;font-weight:700;letter-spacing:.06em;text-transform:uppercase;color:var(--faint)}'
   +'.thead .r,.mrow .r{text-align:right;justify-self:end}'
   +'.mrow{padding:12px 18px;border-bottom:1px solid var(--border);cursor:pointer}'
   +'.mrow:last-child{border-bottom:0}.mrow:hover{background:var(--surface-2)}'
   +'.mgr{display:flex;align-items:center;gap:11px;min-width:0}'
   +'.dlg-ava{width:34px;height:34px;border-radius:10px;flex:none;display:grid;place-items:center;font-weight:700;font-size:13px;color:#fff}'
   +'.mgr .nm{font-weight:600;font-size:13.5px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}'
   +'.mgr .rl{font-size:11.5px;color:var(--faint)}'
   +'.num{font-weight:600;font-size:13.5px}'
   +'.dpill{display:inline-flex;align-items:center;gap:5px;font-weight:600;font-size:12.5px;padding:3px 9px;border-radius:999px}'
   +'.dpill.g{background:var(--good-soft);color:var(--good)}.dpill.w{background:var(--warn-soft);color:var(--warn)}.dpill.c{background:var(--crit-soft);color:var(--crit)}'
   +'.caret{color:var(--faint);transition:transform .18s;justify-self:center}'
   +'.mrow[aria-expanded="true"] .caret{transform:rotate(90deg);color:var(--accent)}'
   +'.dyn{display:inline-flex;align-items:center;gap:8px;justify-content:flex-end}'
   +'.trend{font-weight:600;font-size:11.5px;white-space:nowrap}'
   +'.trend.up{color:var(--good)}.trend.down{color:var(--crit)}.trend.flat{color:var(--faint)}'
   +'.detail{grid-column:1/-1;overflow:hidden}'
   +'.detail-in{padding:8px 18px 18px 63px;display:grid;grid-template-columns:1.25fr 1fr;gap:22px}'
   +'.dblock h4{font-size:11px;font-weight:700;letter-spacing:.05em;text-transform:uppercase;color:var(--faint);margin:0 0 10px;display:flex;align-items:center;gap:8px}'
   +'.dblock h4 .cap{font-weight:600;color:var(--faint);text-transform:none;letter-spacing:0;font-size:11px}'
   +'.agg{list-style:none;margin:0;padding:0;display:flex;flex-direction:column;gap:9px}'
   +'.agg li{display:grid;grid-template-columns:7px 1fr auto;gap:10px;align-items:start;font-size:13px;line-height:1.4}'
   +'.agg li .dot{width:6px;height:6px;border-radius:2px;background:var(--warn);margin-top:6px}'
   +'.agg li.pos .dot{background:var(--good)}'
   +'.agg li .freq{font-size:11.5px;color:var(--faint);white-space:nowrap;background:var(--surface-2);padding:2px 8px;border-radius:999px}'
   +'.agg.risk li .dot{background:var(--crit)}'
   +'.split{display:flex;gap:6px;margin:4px 0 16px}'
   +'.split .sg{flex:1;background:var(--surface-2);border-radius:8px;padding:9px 11px}'
   +'.split .sg .sv{font-weight:800;font-size:18px}.split .sg .sl{font-size:11px;color:var(--muted)}'
   +'.dblock.full{grid-column:1/-1;margin-top:4px}'
   +'.dlist{display:flex;flex-direction:column;border:1px solid var(--border);border-radius:11px;overflow:hidden;background:var(--surface)}'
   +'.dl-row{padding:11px 13px;border-bottom:1px solid var(--border)}.dl-row:last-child{border-bottom:0}'
   +'.dl-top{display:flex;align-items:center;gap:9px;flex-wrap:wrap}'
   +'.dl-top .dn{font-weight:600;font-size:13px}.dl-top .dtype{font-size:11px;color:var(--faint)}'
   +'.dl-top .dscore{margin-left:auto}'
   +'.dl-reason{font-size:12.5px;color:var(--muted);margin-top:5px;line-height:1.45}'
   +'.dl-chips{display:flex;flex-wrap:wrap;gap:6px;margin-top:8px}'
   +'.ch{font-size:11.5px;font-weight:500;padding:3px 9px;border-radius:7px;display:inline-flex;align-items:center;gap:5px}'
   +'.ch::before{content:"";width:5px;height:5px;border-radius:50%;background:currentColor}'
   +'.ch.pos{color:var(--good);background:var(--good-soft)}.ch.neg{color:var(--warn);background:var(--warn-soft)}.ch.risk{color:var(--crit);background:var(--crit-soft)}'
   +'.agg li.clickable{cursor:pointer;border-radius:8px;padding:3px 6px;margin:-3px -6px}'
   +'.agg li.clickable:hover{background:var(--surface-2)}'
   +'.agg li.active{background:var(--accent-soft)}'
   +'.agg li.active .freq{background:color-mix(in srgb,var(--accent) 16%,transparent);color:var(--accent)}'
   +'.dlbar{display:flex;align-items:center;gap:10px;margin-bottom:9px}'
   +'.dlfilter{display:flex;align-items:center;gap:8px;font-size:12px;color:var(--muted);background:var(--surface-2);border:1px solid var(--border);border-radius:9px;padding:7px 11px;flex:1}'
   +'.dlfilter b{color:var(--ink)}.dlfilter .fcount{color:var(--faint)}.dlfilter .dlreset{margin-left:auto;border:0;background:transparent;color:var(--accent);font-weight:600;cursor:pointer;font-family:inherit;font-size:12px}'
   +'.dlbtn{font-size:12px;font-weight:600;border:1px solid var(--border);background:var(--surface);color:var(--muted);border-radius:8px;padding:7px 11px;cursor:pointer;white-space:nowrap;font-family:inherit}'
   +'.dlbtn:hover{color:var(--accent);border-color:var(--accent)}'
   +'.dl-row.hide{display:none}'
   +'.stat-pill{font-size:11px;font-weight:600;padding:2px 9px;border-radius:6px;display:inline-flex;align-items:center;gap:6px;white-space:nowrap}'
   +'.stat-pill::before{content:"";width:6px;height:6px;border-radius:50%;background:currentColor}'
   +'.st-won{color:var(--good);background:var(--good-soft)}.st-prog{color:var(--accent);background:var(--accent-soft)}.st-new{color:var(--muted);background:var(--surface-3)}.st-lost{color:var(--crit);background:var(--crit-soft)}'
   +'.scard{background:var(--surface);border:1px solid var(--border);border-radius:14px;box-shadow:var(--shadow);margin-bottom:16px}'
   +'.dir-layout{display:grid;grid-template-columns:264px 1fr;gap:16px;align-items:start}'
   +'.dir-side{display:flex;flex-direction:column;gap:4px;background:var(--surface);border:1px solid var(--border);border-radius:14px;padding:8px;box-shadow:var(--shadow)}'
   +'.dir-side .sh2{font-size:10.5px;font-weight:700;letter-spacing:.06em;text-transform:uppercase;color:var(--faint);padding:8px 10px 4px;display:flex;justify-content:space-between}'
   +'.zkitem{display:flex;align-items:center;gap:10px;padding:10px 11px;border-radius:10px;cursor:pointer;border:1px solid transparent}'
   +'.zkitem:hover{background:var(--surface-2)}'
   +'.zkitem[aria-current="true"]{background:var(--accent-soft);border-color:color-mix(in srgb,var(--accent) 25%,transparent)}'
   +'.zkitem .zdot{width:10px;height:10px;border-radius:3px;flex:none}'
   +'.zkitem .znm{font-weight:600;font-size:13.5px}'
   +'.zkitem .zcnt{font-size:11px;color:var(--faint);margin-left:auto}'
   +'.zkitem[aria-current="true"] .znm{color:var(--accent)}'
   +'.dgaddbtn{display:flex;align-items:center;justify-content:center;gap:7px;margin-top:6px;padding:10px;border-radius:10px;border:1px dashed var(--border-strong);background:transparent;color:var(--muted);font-family:inherit;font-weight:600;font-size:13px;cursor:pointer}'
   +'.dgaddbtn:hover{color:var(--accent);border-color:var(--accent)}'
   +'.dir-main{min-width:0}'
   +'.ch2{display:flex;align-items:center;gap:12px;padding:14px 18px;border-bottom:1px solid var(--border)}'
   +'.ch2 .cdot{width:12px;height:12px;border-radius:4px;flex:none;cursor:pointer}'
   +'.ch2 h3{font-size:15px;border:1px solid transparent;border-radius:7px;padding:2px 6px;margin:-2px -6px}'
   +'.ch2 .mini{margin-left:auto;font-size:12px;font-weight:600;border:1px solid var(--border);background:var(--surface);color:var(--muted);border-radius:8px;padding:6px 10px;cursor:pointer}'
   +'.ch2 .mini:hover{color:var(--crit);border-color:var(--crit)}'
   +'.swatches{display:flex;gap:7px;padding:10px 18px;border-bottom:1px solid var(--border);flex-wrap:wrap}'
   +'.swatches .sw2{width:24px;height:24px;border-radius:7px;cursor:pointer;border:2px solid transparent}'
   +'.swatches .sw2[aria-pressed="true"]{border-color:var(--ink)}'
   +'.specbox2{padding:12px 18px;border-bottom:1px solid var(--border);font-size:12.5px;color:var(--muted)}'
   +'.specin{width:100%;font-family:inherit;font-size:12.5px;color:var(--ink);background:var(--surface-2);border:1px solid var(--border);border-radius:8px;padding:8px 10px;margin-top:6px}'
   +'.srow{display:flex;align-items:center;gap:14px;padding:14px 18px;border-bottom:1px solid var(--border)}'
   +'.srow .st2{flex:1}.srow .st2 .t{font-weight:600;font-size:13.5px}.srow .st2 .d{font-size:12px;color:var(--muted);margin-top:2px}'
   +'.sw{width:42px;height:24px;border-radius:999px;background:var(--surface-3);border:1px solid var(--border);position:relative;cursor:pointer;flex:none;transition:.18s}'
   +'.sw::after{content:"";position:absolute;top:2px;left:2px;width:18px;height:18px;border-radius:50%;background:#fff;box-shadow:0 1px 2px rgba(0,0,0,.2);transition:.18s}'
   +'.sw[aria-checked="true"]{background:var(--accent);border-color:var(--accent)}.sw[aria-checked="true"]::after{left:20px}'
   +'.subtabs2{display:flex;gap:4px;padding:12px 18px 0}'
   +'.subtabs2 button{font-weight:700;font-size:13px;border:0;background:transparent;color:var(--muted);padding:8px 14px;border-radius:9px 9px 0 0;cursor:pointer;border-bottom:2px solid transparent;font-family:inherit}'
   +'.subtabs2 button[aria-selected="true"]{color:var(--accent);border-bottom-color:var(--accent)}'
   +'.dbody{padding:16px 18px}'
   +'.dbody label{font-size:11px;font-weight:600;letter-spacing:.05em;text-transform:uppercase;color:var(--faint);display:block;margin-bottom:7px}'
   +'.dbody textarea{width:100%;font-family:ui-monospace,monospace;font-size:12.5px;line-height:1.55;color:var(--ink);background:var(--surface-2);border:1px solid var(--border);border-radius:10px;padding:13px 14px;resize:vertical;min-height:200px}'
   +'.charcnt{float:right;font-weight:600;color:var(--faint);text-transform:none;letter-spacing:0}'
   +'.savebar{display:flex;gap:10px;justify-content:flex-end;padding:14px 18px;background:var(--surface-2);border-top:1px solid var(--border)}'
   +'.savenote{font-size:12px;color:var(--faint);align-self:center;margin-right:auto}'
   +'.dbtn{font-size:13.5px;font-weight:600;border-radius:10px;padding:10px 18px;cursor:pointer;border:1px solid transparent;font-family:inherit}'
   +'.dbtn.primary{background:var(--accent);color:#fff}.dbtn.primary:hover{background:var(--accent-2)}'
   +'.dbtn.ghost{background:transparent;border-color:var(--border);color:var(--muted)}.dbtn.ghost:hover{color:var(--ink);border-color:var(--border-strong)}'
   +'@media(max-width:900px){.kpis{grid-template-columns:repeat(2,1fr)}.thead{display:none}.mrow{grid-template-columns:1fr auto 22px}.mrow .hidem{display:none}.detail-in{grid-template-columns:1fr;padding-left:18px}.dir-layout{grid-template-columns:1fr}}'
   +'}';
  var st=document.createElement('style');st.textContent=css;document.head.appendChild(st);

  /* ---- данные (демо из prototype_otchet) ---- */
  var ZK={avtograf:{name:"Автограф",color:"#2f80ed"},mesto:{name:"Место встречи",color:"#2F6DB3"},uz:{name:"Юго-Западный",color:"#8A5AC2"},endemik:{name:"Эндемик",color:"#B9800C"},osnova:{name:"Основа",color:"#C0603A"},sibiryak:{name:"Сибиряк",color:"#3E8E6E"}};
  var STATUS={"Сделка успешна":"won","Регистрация в ФРС":"won","Оформление договора":"won","Платная бронь":"won","Встреча состоялась":"prog","Встреча назначена":"prog","Переговоры":"prog","Консультация для АН":"prog","Повторное обращение":"prog","Новая":"new","Не выходит на связь":"lost","Пока не актуально":"lost","Не получил ипотеку":"lost","Не устраивает локация":"lost","Не устраивают сроки":"lost","Нецелевой":"lost","Дубль":"lost"};
  var STBUCK={won:"st-won",prog:"st-prog",new:"st-new",lost:"st-lost"};
  var TLAB={client:"клиент",agent:"агент",service:"служебный"};
  var M=[
   {n:"Ольга К.",zk:"avtograf",d:96,s:86,c:19,q:88,deals:18,cl:71,ag:20,sv:9,
    growth:[{t:"pos",x:"Отрабатывает возражение внутри направления, не уводит клиента",n:61},{t:"pos",x:"Заканчивает сообщение конкретным следующим шагом",n:52},{t:"neg",x:"После расчёта не задаёт открытый вопрос — клиент уходит думать",n:22}],
    risks:[{x:"Клиент взял паузу / «думаем»",n:17},{x:"Упоминание конкурента",n:6}],
    dl:[{n:"Алексей К.",t:"client",st:"Оформление договора",s:88,r:"Возражение по цене отработано внутри направления, клиент доведён до брони.",gp:[{type:"pos",x:"Отработал возражение по цене"}],rk:[]},
        {n:"Марина С.",t:"client",st:"Переговоры",s:79,r:"После расчёта не задан вопрос — клиент взял паузу.",gp:[{type:"neg",x:"Нет вопроса после расчёта"}],rk:[{x:"Клиент думает"}]},
        {n:"Ольга Д.",t:"client",st:"Пока не актуально",s:68,r:"Клиент взял паузу, удержания не предложено.",gp:[{type:"neg",x:"Нет удержания"}],rk:[{x:"Пауза клиента"}]}]},
   {n:"Ирина Е.",zk:"avtograf",d:55,s:74,c:12,q:79,deals:7,cl:80,ag:8,sv:12,
    growth:[{t:"pos",x:"Хорошо знает продукт, быстро отправляет расчёты",n:40},{t:"neg",x:"После ответа на вопрос не предлагает следующий шаг",n:29},{t:"neg",x:"Длинные текстовые блоки — тяжело читать в мессенджере",n:24},{t:"neg",x:"На возражении тон становится защитным",n:11}],
    risks:[{x:"Диалог заглох без ответа",n:14},{x:"Возражение по локации",n:5}],
    dl:[{n:"Ирина З.",t:"client",st:"Переговоры",s:72,r:"Развёрнутая презентация длинным блоком и без вопроса в конце.",gp:[{type:"pos",x:"Знание продукта"},{type:"neg",x:"Длинный блок, нет вопроса"}],rk:[]},
        {n:"Дмитрий В.",t:"client",st:"Не выходит на связь",s:61,r:"После ответа не предложен следующий шаг — диалог заглох.",gp:[{type:"neg",x:"Нет следующего шага"}],rk:[{x:"Диалог заглох"}]},
        {n:"Павел Р.",t:"client",st:"Не устраивает локация",s:66,r:"На возражении тон стал защитным вместо отстройки.",gp:[{type:"neg",x:"Защитный тон"}],rk:[{x:"Возражение по локации"}]}]},
   {n:"Елена Щ.",zk:"avtograf",d:114,s:81,c:16,q:84,deals:18,cl:76,ag:11,sv:13,
    growth:[{t:"pos",x:"Чётко ведёт по этапам оформления, один шаг за раз",n:71},{t:"neg",x:"Не всегда фиксирует следующий шаг в конце",n:33}],
    risks:[{x:"Встреча перенесена",n:9}],
    dl:[{n:"Виктор М.",t:"client",st:"Оформление договора",s:86,r:"Чёткое ведение по этапам, один шаг за сообщение.",gp:[{type:"pos",x:"Ведёт по этапам"}],rk:[]},
        {n:"Наталья Б.",t:"client",st:"Встреча назначена",s:80,r:"Возражение отработано, встреча назначена.",gp:[{type:"pos",x:"Назначил встречу"}],rk:[]}]},
   {n:"Ольга В.",zk:"mesto",d:75,s:83,c:21,q:85,deals:16,cl:58,ag:34,sv:8,
    growth:[{t:"pos",x:"Деловой тон с агентами, различает партнёра и клиента",n:48},{t:"neg",x:"С агентами поздно запрашивает документы",n:19}],
    risks:[{x:"Клиент выбирает между ЖК",n:7}],
    dl:[{n:"АН «Этаж» (агент)",t:"agent",st:"Консультация для АН",s:85,r:"Деловой тон, статус клиента агента уточнён.",gp:[{type:"pos",x:"Деловой тон с агентом"}],rk:[]},
        {n:"Роман Ф.",t:"client",st:"Платная бронь",s:88,r:"Клиент доведён до платной брони.",gp:[{type:"pos",x:"Довёл до брони"}],rk:[]}]},
   {n:"Екатерина С.",zk:"mesto",d:179,s:88,c:24,q:90,deals:43,cl:60,ag:32,sv:8,
    growth:[{t:"pos",x:"Всегда заканчивает конкретным следующим шагом",n:150},{t:"pos",x:"Сильная отработка под кладовые и рассрочку",n:121}],
    risks:[{x:"Единичные паузы клиента",n:11}],
    dl:[{n:"Татьяна М.",t:"client",st:"Сделка успешна",s:92,r:"Кладовая + рассрочка, доведено до сделки.",gp:[{type:"pos",x:"Довела до сделки"}],rk:[]},
        {n:"Агент Вера",t:"agent",st:"Оформление договора",s:89,r:"Клиент агента выведен на сделку.",gp:[{type:"pos",x:"Вывела клиента агента"}],rk:[]}]},
   {n:"Вера П.",zk:"uz",d:45,s:84,c:20,q:86,deals:9,cl:63,ag:29,sv:8,
    growth:[{t:"pos",x:"Понятно объясняет сложные термины простыми словами",n:34},{t:"neg",x:"Заваливает вариантами вместо 1–2 под запрос",n:14}],
    risks:[{x:"Технический стопор ЭЦП",n:6}],
    dl:[{n:"Максим Д.",t:"client",st:"Встреча состоялась",s:86,r:"Термины (ЭЦП, вайтбокс) объяснены просто.",gp:[{type:"pos",x:"Объяснил термины"}],rk:[]},
        {n:"Галина П.",t:"client",st:"Переговоры",s:80,r:"Заваливает вариантами вместо 1–2.",gp:[{type:"neg",x:"Много вариантов"}],rk:[]}]},
   {n:"Кристина В.",zk:"endemik",d:52,s:80,c:18,q:83,deals:9,cl:54,ag:22,sv:24,
    growth:[{t:"pos",x:"Спокойно ведёт по доп. условиям банка и записи на сделку",n:37},{t:"neg",x:"Не проясняет мотив (инвестиция/для себя) в начале",n:19}],
    risks:[{x:"Истекает одобрение ипотеки",n:10},{x:"Доп. условия банка",n:8}],
    dl:[{n:"Галина А.",t:"client",st:"Регистрация в ФРС",s:82,r:"Доп. условия банка и запись на сделку проведены спокойно.",gp:[{type:"pos",x:"Ведёт по условиям банка"}],rk:[{x:"Доп. условия банка"}]},
        {n:"Виктор С.",t:"client",st:"Пока не актуально",s:74,r:"Мотив (инвестиция/для себя) не прояснён — аргументы мимо.",gp:[{type:"neg",x:"Мотив не прояснён"}],rk:[]}]},
   {n:"Мария Л.",zk:"osnova",d:45,s:82,c:22,q:85,deals:10,cl:57,ag:35,sv:8,
    growth:[{t:"pos",x:"Держит агента и клиента в курсе на затянувшемся старте",n:33},{t:"neg",x:"Путаницу с документами маткапитала снимает не сразу",n:12}],
    risks:[{x:"Старт продаж сдвинут",n:14},{x:"Истекает одобрение ипотеки",n:7}],
    dl:[{n:"Агент Богданова",t:"agent",st:"Платная бронь",s:85,r:"Клиент выбрал квартиру, платная бронь внесена, ждут старт.",gp:[{type:"pos",x:"Держит в курсе по старту"}],rk:[{x:"Старт сдвинут"}]},
        {n:"Евгения",t:"client",st:"Не получил ипотеку",s:70,r:"ВТБ не одобрил; предложен перебор банков.",gp:[{type:"pos",x:"Перебор банков"}],rk:[{x:"Отказ ВТБ"}]}]},
   {n:"Вардуи С.",zk:"sibiryak",d:24,s:75,c:14,q:78,deals:3,cl:68,ag:24,sv:8,
    growth:[{t:"neg",x:"Возит на показы, не выяснив потребность и критерии",n:14},{t:"neg",x:"На «ещё думаем» не предлагает следующий шаг",n:11}],
    risks:[{x:"Клиент сравнивает варианты",n:9},{x:"Показ без квалификации",n:7}],
    dl:[{n:"Семья М.",t:"client",st:"Пока не актуально",s:72,r:"Показы без выяснения потребности; на «думаем» нет шага.",gp:[{type:"neg",x:"Нет выяснения потребности"}],rk:[{x:"Клиент сравнивает"}]},
        {n:"Олег Т.",t:"client",st:"Не устраивают сроки",s:70,r:"Возражение по срокам, ценность не возвращена.",gp:[{type:"neg",x:"Не вернул ценность"}],rk:[{x:"Возражение по срокам"}]}]}
  ];
  var KEYMAP={"Отрабатывает возражение внутри направления, не уводит клиента":"objection","Отработал возражение по цене":"objection","Заканчивает сообщение конкретным следующим шагом":"next_step","После расчёта не задаёт открытый вопрос — клиент уходит думать":"no_question","Нет вопроса после расчёта":"no_question","Клиент взял паузу / «думаем»":"pause","Клиент думает":"pause","Пауза клиента":"pause","Упоминание конкурента":"competitor","Хорошо знает продукт, быстро отправляет расчёты":"product","Знание продукта":"product","После ответа на вопрос не предлагает следующий шаг":"next_step","Нет следующего шага":"next_step","Длинные текстовые блоки — тяжело читать в мессенджере":"message_quality","Длинный блок, нет вопроса":"message_quality","На возражении тон становится защитным":"tone","Защитный тон":"tone","Диалог заглох без ответа":"stalled","Диалог заглох":"stalled","Возражение по локации":"location","Чётко ведёт по этапам оформления, один шаг за раз":"doc_flow","Ведёт по этапам":"doc_flow","Не всегда фиксирует следующий шаг в конце":"next_step","Назначил встречу":"next_step","Встреча перенесена":"meeting_moved","Деловой тон с агентами, различает партнёра и клиента":"agent_work","Деловой тон с агентом":"agent_work","С агентами поздно запрашивает документы":"agent_docs","Клиент выбирает между ЖК":"competitor","Довёл до брони":"booking","Всегда заканчивает конкретным следующим шагом":"next_step","Довела до сделки":"next_step","Сильная отработка под кладовые и рассрочку":"payment_scheme","Вывела клиента агента":"agent_work","Единичные паузы клиента":"pause","Понятно объясняет сложные термины простыми словами":"terms","Объяснил термины":"terms","Заваливает вариантами вместо 1–2 под запрос":"too_many","Много вариантов":"too_many","Технический стопор ЭЦП":"tech","Спокойно ведёт по доп. условиям банка и записи на сделку":"doc_flow","Ведёт по условиям банка":"doc_flow","Не проясняет мотив (инвестиция/для себя) в начале":"need_discovery","Мотив не прояснён":"need_discovery","Истекает одобрение ипотеки":"mortgage","Доп. условия банка":"bank_terms","Держит агента и клиента в курсе на затянувшемся старте":"response_speed","Держит в курсе по старту":"response_speed","Путаницу с документами маткапитала снимает не сразу":"matcapital","Старт продаж сдвинут":"deadline","Старт сдвинут":"deadline","Перебор банков":"mortgage","Отказ ВТБ":"mortgage","Возит на показы, не выяснив потребность и критерии":"need_discovery","Нет выяснения потребности":"need_discovery","На «ещё думаем» не предлагает следующий шаг":"next_step","Клиент сравнивает варианты":"competitor","Клиент сравнивает":"competitor","Показ без квалификации":"need_discovery","Не вернул ценность":"value_return","Возражение по срокам":"deadline","Нет удержания":"no_hold"};
  M.forEach(function(m){m.growth.forEach(function(g){g.k=KEYMAP[g.x]||"other";});m.risks.forEach(function(r){r.k=KEYMAP[r.x]||"other";});m.dl.forEach(function(d){d.gp.forEach(function(g){g.k=KEYMAP[g.x]||"other";});d.rk.forEach(function(r){r.k=KEYMAP[r.x]||"other";});});});

  var PALETTE=["#2f80ed","#2F6DB3","#8A5AC2","#0E8C8C","#B9800C","#C0603A","#3E8E6E","#B3417A"];
  var SPEC={avtograf:"Бизнес-класс, прямые клиенты.",mesto:"Комфорт-плюс, агентский канал, кладовые, рассрочка/ипотека.",uz:"Скидка vs кэшбэк, опека/доли, инвестор, маткап, агенты.",endemik:"Инвест-отель, мотив инвестиция/проживание.",osnova:"Старт проекта, аккредитация банков, маткапитал, платная бронь.",sibiryak:"Готовые загородные дома под ключ, показы, трейд-ин."};
  var TPL_ASSIST="Ты — ИИ-ассистент менеджера по продажам направления «{НАЗВАНИЕ}».\nОпиши специфику: продукт, условия, схемы оплаты, частые возражения.\nПРАВИЛА: не выдумывать цены/сроки; заканчивать конкретным шагом; один шаг за сообщение; 3 варианта — 3 хода.\nВерни ТОЛЬКО JSON: [{\"text\":\"...\",\"tags\":[\"тег1\"]}, ...]";
  var TPL_ANALYST="Проанализируй диалог менеджера направления «{НАЗВАНИЕ}».\npartnerType client|agent|service; score 0–100; growthPoints до 5 (type pos/neg, text, tag); risks до 5 (text, tag); reason — одно предложение. Тег обязателен.\nВерни JSON: { partnerType, score, growthPoints:[{type,text,tag}], risks:[{text,tag}], reason }";

  /* ---- pane + nav в сцене «Диалоги Б24» ---- */
  var main=document.getElementById('b24-main'), side=document.getElementById('b24-side');
  var pane=document.createElement('div');pane.className='pane';pane.id='p-dlg';
  pane.innerHTML='<div class="page-head"><div><div class="h1">Аналитика диалогов</div><div class="sub">Отчёт для руководителя: качество переписок менеджеров, оценки и точки роста по направлениям (ЖК). Данные из B24-ассистента, обезличено.</div></div></div>'
    +'<div class="dlg-sub"><button data-dp="report" aria-selected="true">Отчёт</button><button data-dp="settings" aria-selected="false">Настройки направлений</button></div>'
    +'<div class="dlg-page" id="dlg-report">'
      +'<div class="filters">'
        +'<div class="field"><label>Период</label><select id="fPeriod"><option value="7">7 дней</option><option value="30" selected>30 дней</option><option value="90">Квартал</option><option value="365">С начала года</option></select></div>'
        +'<div class="field"><label>Профиль</label><select id="fProfile"><option value="all">Все менеджеры</option></select></div>'
        +'<div class="field"><label>Группировка</label><div class="seg" id="fGroup"><button data-g="zk" aria-pressed="true">По направлению</button><button data-g="flat" aria-pressed="false">Общий список</button></div></div>'
        +'<div class="field"><label>Этап сделки</label><div class="seg" id="fStatus"><button data-s="all" aria-pressed="true">Все</button><button data-s="won" aria-pressed="false">Успешно</button><button data-s="prog" aria-pressed="false">В работе</button><button data-s="new" aria-pressed="false">Новая</button><button data-s="lost" aria-pressed="false">Потеряно</button></div></div>'
        +'<span class="filter-note" id="fNote"></span>'
      +'</div>'
      +'<div class="kpis" id="kpis"></div>'
      +'<div class="dpanel"><div class="panel-h"><h2>Средняя оценка по направлениям</h2><span class="psub">шкала 0–100 · порог качества 80</span></div><div class="chart" id="chart"></div></div>'
      +'<div class="legend"><span class="lg"><i class="won"></i>Успешно</span><span class="lg"><i class="prog"></i>В работе</span><span class="lg"><i class="nw"></i>Новая</span><span class="lg"><i class="lost"></i>Потеряно</span><span style="margin-left:auto;font-size:12px;color:var(--faint)">Точки роста/риски — топ по частоте; клик по пункту фильтрует диалоги (работает вместе с фильтром этапа)</span></div>'
      +'<div id="groups"></div>'
    +'</div>'
    +'<div class="dlg-page" id="dlg-settings" hidden><div class="dir-layout"><nav class="dir-side" id="dirSide"></nav><div class="dir-main"><div class="scard" id="dirMain"></div></div></div></div>';
  main.appendChild(pane);

  var navBtn=document.createElement('button');navBtn.className='snav';navBtn.setAttribute('data-p','dlg');
  navBtn.setAttribute('onclick',"goB24('dlg',this)");
  navBtn.innerHTML='<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 3v18h18"/><path d="M7 14l4-4 3 3 5-6"/></svg>Аналитика диалогов';
  side.appendChild(navBtn);

  /* ---- рендер отчёта ---- */
  var $=function(s){return pane.querySelector(s);},$$=function(s){return [].slice.call(pane.querySelectorAll(s));};
  var state={period:"30",profile:"all",group:"zk",status:"all"};
  var periodFactor={7:0.24,30:1,90:2.9,365:9.4};
  function initials(n){var p=n.split(" ");return (p[0][0]+(p[1]?p[1][0]:"")).toUpperCase();}
  function cls(v){return v>=80?"g":v>=65?"w":"c";}
  function scale(v){return Math.round(v*periodFactor[state.period]);}
  function mTrend(s){return Math.round((s-78)/1.6);}
  function visible(){return M.filter(function(m){return state.profile==="all"||m.n===state.profile;});}
  function statusOK(st){return state.status==="all"||(STATUS[st]||"prog")===state.status;}

  function renderKPI(){
    var v=visible();var totD=v.reduce(function(s,m){return s+scale(m.d);},0),totDeals=v.reduce(function(s,m){return s+scale(m.deals);},0);
    var avgS=Math.round(v.reduce(function(s,m){return s+m.s*m.d;},0)/v.reduce(function(s,m){return s+m.d;},0));
    var avgQ=Math.round(v.reduce(function(s,m){return s+m.q*m.d;},0)/v.reduce(function(s,m){return s+m.d;},0));
    var conv=totDeals/totD*100;
    var K=[{l:"Всего диалогов",v:totD.toLocaleString("ru"),d:"+8,4%",up:1},{l:"Средняя оценка",v:avgS,d:"+2,1",up:1},{l:"Конверсия в сделку",v:conv.toFixed(1)+"%",d:"+1,3 п.п.",up:1},{l:"Качество диалогов",v:avgQ+"%",d:"−0,6 п.п.",up:0}];
    $("#kpis").innerHTML=K.map(function(k){return '<div class="kpi"><span class="klab">'+k.l+'</span><span class="kval mono">'+k.v+'</span><div class="kfoot"><span class="delta '+(k.up?'up':'down')+'">'+(k.up?'▲':'▼')+' '+k.d+'</span></div></div>';}).join("");
  }
  function renderChart(){
    var rows=Object.keys(ZK).map(function(k){var z=ZK[k];var ms=M.filter(function(m){return m.zk===k&&(state.profile==="all"||m.n===state.profile);});if(!ms.length)return null;var avg=Math.round(ms.reduce(function(s,m){return s+m.s*m.d;},0)/ms.reduce(function(s,m){return s+m.d;},0));return {name:z.name,color:z.color,avg:avg};}).filter(Boolean).sort(function(a,b){return b.avg-a.avg;});
    $("#chart").innerHTML=rows.map(function(r){return '<div class="crow"><span class="cname">'+r.name+'</span><div class="ctrack"><div class="ctick" style="left:60%"><b>60</b></div><div class="ctick" style="left:80%"><b>80</b></div><div class="cfill" style="width:'+r.avg+'%;background:linear-gradient(90deg,'+r.color+',color-mix(in srgb,'+r.color+' 70%,#fff 12%))"><span>'+r.avg+'</span></div></div><span class="cval">'+r.avg+'</span></div>';}).join("");
  }
  function mrowHTML(m){
    var z=ZK[m.zk],tr=mTrend(m.s),D=scale(m.d);
    var growthTop=m.growth.slice().sort(function(a,b){return b.n-a.n;}).slice(0,5);
    var risksTop=m.risks.slice().sort(function(a,b){return b.n-a.n;}).slice(0,5);
    var dlRows=m.dl.map(function(d){var hide=!statusOK(d.st);return '<div class="dl-row'+(hide?' hide':'')+'" data-keys="'+[].concat(d.gp.map(function(g){return g.k;}),d.rk.map(function(r){return r.k;})).join(' ')+'" data-bucket="'+(STATUS[d.st]||'prog')+'">'
        +'<div class="dl-top"><span class="dn">'+d.n+'</span><span class="dtype">'+TLAB[d.t]+'</span><span class="stat-pill '+(STBUCK[STATUS[d.st]]||'st-prog')+'">'+d.st+'</span><span class="dscore dpill '+cls(d.s)+'">'+d.s+'</span></div>'
        +'<div class="dl-reason">'+d.r+'</div>'
        +'<div class="dl-chips">'+d.gp.map(function(g){return '<span class="ch '+g.type+'">'+g.x+'</span>';}).join("")+d.rk.map(function(r){return '<span class="ch risk">'+r.x+'</span>';}).join("")+'</div></div>';}).join("");
    return '<div class="mrow" role="button" tabindex="0" aria-expanded="false">'
      +'<div class="mgr"><span class="dlg-ava" style="background:linear-gradient(135deg,'+z.color+',color-mix(in srgb,'+z.color+' 65%,#000 8%))">'+initials(m.n)+'</span><span style="min-width:0"><span class="nm">'+m.n+'</span><br><span class="rl">'+z.name+'</span></span></div>'
      +'<span class="num r hidem">'+D+'</span>'
      +'<span class="r"><span class="dpill '+cls(m.s)+'">'+m.s+'</span></span>'
      +'<span class="num r hidem">'+m.c+'%</span>'
      +'<span class="num r hidem">'+m.q+'%</span>'
      +'<span class="r hidem"><span class="dyn"><span class="trend '+(tr>0?'up':tr<0?'down':'flat')+'">'+(tr>0?'▲ +'+tr:tr<0?'▼ '+tr:'— 0')+'</span></span></span>'
      +'<svg class="caret" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M9 6l6 6-6 6"/></svg>'
      +'<div class="detail" hidden><div class="detail-in">'
        +'<div class="dblock"><h4>Точки роста и сильные стороны <span class="cap">· топ по частоте</span></h4><ul class="agg">'+growthTop.map(function(g){return '<li class="'+(g.t==='pos'?'pos':'')+' clickable" role="button" tabindex="0" data-k="'+g.k+'"><span class="dot"></span><span>'+g.x+'</span><span class="freq">в '+g.n+' из '+D+'</span></li>';}).join("")+'</ul></div>'
        +'<div class="dblock"><h4>Частые риски <span class="cap">· топ по частоте</span></h4><ul class="agg risk">'+(risksTop.length?risksTop.map(function(r){return '<li class="clickable" role="button" tabindex="0" data-k="'+r.k+'"><span class="dot"></span><span>'+r.x+'</span><span class="freq">в '+r.n+' из '+D+'</span></li>';}).join(""):'<li><span class="dot" style="background:var(--good)"></span><span>Рисков не зафиксировано</span></li>')+'</ul>'
          +'<h4 style="margin-top:18px">Типы диалогов</h4><div class="split"><div class="sg"><div class="sv mono">'+m.cl+'%</div><div class="sl">клиенты</div></div><div class="sg"><div class="sv mono">'+m.ag+'%</div><div class="sl">агенты</div></div><div class="sg"><div class="sv mono">'+m.sv+'%</div><div class="sl">служебные</div></div></div></div>'
        +'<div class="dblock full"><h4>Разбор оценки по диалогам <span class="cap">· клик по пункту слева фильтрует</span></h4>'
          +'<div class="dlbar"><div class="dlfilter" hidden>Фильтр: <b class="flabel"></b> <span class="fcount"></span> <button class="dlreset">сбросить</button></div><button class="dlbtn" data-dl>⬇ Диалоги (JSON)</button></div>'
          +'<div class="dlist">'+dlRows+'</div></div>'
      +'</div></div></div>';
  }
  function theadHTML(){return '<div class="thead"><span>Менеджер</span><span class="r">Диалогов</span><span class="r">Ср. оценка</span><span class="r">Конверсия</span><span class="r">Качество</span><span class="r">Динамика</span><span></span></div>';}
  function renderGroups(){
    var v=visible(),html="";
    if(state.group==="zk"){
      Object.keys(ZK).forEach(function(k){var z=ZK[k];var ms=v.filter(function(m){return m.zk===k;});if(!ms.length)return;
        var dd=ms.reduce(function(s,m){return s+scale(m.d);},0),de=ms.reduce(function(s,m){return s+scale(m.deals);},0),av=Math.round(ms.reduce(function(s,m){return s+m.s*m.d;},0)/ms.reduce(function(s,m){return s+m.d;},0));
        html+='<div class="dpanel"><div class="grp-h"><span class="gdot" style="background:'+z.color+'"></span><span class="gtitle">'+z.name+'</span><span class="gmeta">'+ms.length+' чел.</span><div class="grp-stat"><div>диалогов <b>'+dd+'</b></div><div>ср. оценка <b>'+av+'</b></div><div>конверсия <b>'+(de/dd*100).toFixed(1)+'%</b></div></div></div>'+theadHTML()+ms.map(mrowHTML).join("")+'</div>';});
    } else {
      var sorted=v.slice().sort(function(a,b){return b.s-a.s;});
      html='<div class="dpanel"><div class="grp-h"><span class="gtitle">Все менеджеры</span><span class="gmeta">'+v.length+' чел. · по оценке</span></div>'+theadHTML()+sorted.map(mrowHTML).join("")+'</div>';
    }
    $("#groups").innerHTML=html;
    $$(".mrow").forEach(function(row){var toggle=function(){var det=row.querySelector(".detail"),open=row.getAttribute("aria-expanded")==="true";row.setAttribute("aria-expanded",String(!open));det.hidden=open;};row.addEventListener("click",function(e){if(e.target.closest(".detail"))return;toggle();});});
  }
  function applyAggFilter(li){
    var detail=li.closest(".detail");if(!detail)return;
    var k=li.dataset.k,active=li.classList.contains("active");
    detail.querySelectorAll(".agg li.active").forEach(function(x){x.classList.remove("active");});
    var banner=detail.querySelector(".dlfilter"),rows=detail.querySelectorAll(".dl-row");
    if(active){rows.forEach(function(r){r.classList.toggle("hide",r.dataset.bucket&&!statusOK2(r));});banner.hidden=true;return;}
    li.classList.add("active");
    var shown=0;rows.forEach(function(r){var has=(r.dataset.keys||"").split(" ").indexOf(k)>=0 && bucketSel(r);r.classList.toggle("hide",!has);if(has)shown++;});
    banner.hidden=false;
    banner.querySelector(".flabel").textContent=li.querySelectorAll("span")[1].textContent;
    banner.querySelector(".fcount").textContent=shown?("показано "+shown):"нет диалогов под этот фильтр + этап";
  }
  function bucketSel(r){return state.status==="all"||r.dataset.bucket===state.status;}
  function statusOK2(r){return bucketSel(r);}
  function clearAggFilter(detail){detail.querySelectorAll(".agg li.active").forEach(function(x){x.classList.remove("active");});detail.querySelectorAll(".dl-row").forEach(function(r){r.classList.toggle("hide",!bucketSel(r));});detail.querySelector(".dlfilter").hidden=true;}
  function renderNote(){var p={7:"7 дней",30:"30 дней",90:"квартал",365:"с начала года"}[state.period];var who=state.profile==="all"?"9 менеджеров · 6 направлений":state.profile;var stx=state.status==="all"?"":" · этап: "+({won:"успешно",prog:"в работе",new:"новая",lost:"потеряно"}[state.status]);$("#fNote").textContent=who+" · период: "+p+stx;}
  function renderReport(){renderKPI();renderChart();renderGroups();renderNote();}

  $("#fProfile").insertAdjacentHTML("beforeend",Object.keys(ZK).map(function(k){var z=ZK[k];return '<optgroup label="'+z.name+'">'+M.filter(function(m){return m.zk===k;}).map(function(m){return '<option value="'+m.n+'">'+m.n+'</option>';}).join("")+'</optgroup>';}).join(""));
  $("#fPeriod").addEventListener("change",function(e){state.period=e.target.value;renderReport();});
  $("#fProfile").addEventListener("change",function(e){state.profile=e.target.value;renderReport();});
  $("#fGroup").addEventListener("click",function(e){var b=e.target.closest("button");if(!b)return;$$("#fGroup button").forEach(function(x){x.setAttribute("aria-pressed",String(x===b));});state.group=b.dataset.g;renderGroups();});
  $("#fStatus").addEventListener("click",function(e){var b=e.target.closest("button");if(!b)return;$$("#fStatus button").forEach(function(x){x.setAttribute("aria-pressed",String(x===b));});state.status=b.dataset.s;renderGroups();renderNote();});
  $("#groups").addEventListener("click",function(e){
    var li=e.target.closest(".agg li.clickable");if(li){e.stopPropagation();applyAggFilter(li);return;}
    var rs=e.target.closest(".dlreset");if(rs){e.stopPropagation();clearAggFilter(rs.closest(".detail"));return;}
    var dl=e.target.closest("[data-dl]");if(dl){e.stopPropagation();var n=dl.closest(".detail").querySelectorAll(".dl-row:not(.hide)").length;dl.textContent="Выгружено "+n+" (JSON, с фильтрами) ✓";setTimeout(function(){if(dl)dl.textContent="⬇ Диалоги (JSON)";},1800);}
  });

  /* ---- Настройки направлений ---- */
  function ls(k,def){try{return JSON.parse(localStorage.getItem(k))||def;}catch(e){return def;}}
  function lsSet(k,v){try{localStorage.setItem(k,JSON.stringify(v));}catch(e){}}
  var DIR=ls("dg_dirs2",null);
  if(!DIR||!Object.keys(DIR).length){DIR={};Object.keys(ZK).forEach(function(k){DIR[k]={name:ZK[k].name,color:ZK[k].color,spec:SPEC[k]||"",cnt:M.filter(function(m){return m.zk===k;}).reduce(function(s,m){return s+m.d;},0)};});}
  var DRAFTS=ls("dg_dir_prompts2",{}), DFLAGS=ls("dg_dir_flags2",{});
  var curDir=Object.keys(DIR)[0], curKind="assistant";
  function esc(s){return String(s).replace(/[&<>"]/g,function(c){return {"&":"&amp;","<":"&lt;",">":"&gt;",'"':"&quot;"}[c];});}
  function sysText(id,kind){var t=kind==="assistant"?TPL_ASSIST:TPL_ANALYST;return t.split("{НАЗВАНИЕ}").join(DIR[id]?DIR[id].name:"направление");}
  function curText(id,kind){return (DRAFTS[id]&&DRAFTS[id][kind]!=null)?DRAFTS[id][kind]:sysText(id,kind);}
  function flags(id){return DFLAGS[id]||{custom:true,def:true,fix:true};}
  function renderDirSide(){
    var ids=Object.keys(DIR);
    $("#dirSide").innerHTML='<div class="sh2"><span>Направления</span><span>'+ids.length+'</span></div>'
      +ids.map(function(id){return '<div class="zkitem" data-k="'+id+'" role="button" tabindex="0" aria-current="'+(id===curDir)+'"><span class="zdot" style="background:'+DIR[id].color+'"></span><span class="znm">'+esc(DIR[id].name)+'</span><span class="zcnt">'+(DIR[id].cnt||0)+'</span></div>';}).join("")
      +'<button class="dgaddbtn" id="addDir"><svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><path d="M12 5v14M5 12h14"/></svg>Добавить направление</button>';
    $$("#dirSide .zkitem").forEach(function(el){el.addEventListener("click",function(){curDir=el.dataset.k;renderDir();});});
    $("#addDir").addEventListener("click",addDir);
  }
  function renderDirMain(){
    if(!curDir||!DIR[curDir]){$("#dirMain").innerHTML='<div class="dbody" style="color:var(--faint);text-align:center;padding:48px">Нет направлений.</div>';return;}
    var d=DIR[curDir],f=flags(curDir);
    $("#dirMain").innerHTML='<div class="ch2"><span class="cdot" id="cDot" title="Сменить цвет" style="background:'+d.color+'"></span><h3 id="cName" contenteditable="true" spellcheck="false">'+esc(d.name)+'</h3><button class="mini" id="delDir">Удалить</button></div>'
      +'<div class="swatches" id="swatches" hidden>'+PALETTE.map(function(c){return '<span class="sw2" data-c="'+c+'" style="background:'+c+'" role="button" tabindex="0" aria-pressed="'+(c===d.color)+'"></span>';}).join("")+'</div>'
      +'<div class="specbox2">Специфика направления:<input class="specin" id="cSpec" value="'+esc(d.spec||"")+'" placeholder="например: комфорт-класс, агентский канал"></div>'
      +'<div class="srow"><div class="st2"><div class="t">Использовать кастомный промт</div><div class="d">иначе применяется системный промт направления</div></div><div class="sw" id="swCustom" role="switch" aria-checked="'+(!!f.custom)+'" tabindex="0"></div></div>'
      +'<div class="srow"><div class="st2"><div class="t">Применять по умолчанию</div><div class="d">для чатов этого направления</div></div><div class="sw" id="swDefault" role="switch" aria-checked="'+(!!f.def)+'" tabindex="0"></div></div>'
      +'<div class="srow"><div class="st2"><div class="t">Исправление ошибок</div><div class="d">исправлять опечатки в подсказках</div></div><div class="sw" id="swFix" role="switch" aria-checked="'+(!!f.fix)+'" tabindex="0"></div></div>'
      +'<div class="subtabs2" id="subtabs2"><button data-k="assistant" aria-selected="'+(curKind==='assistant')+'">Промт ассистента</button><button data-k="analyst" aria-selected="'+(curKind==='analyst')+'">Промт аналитика</button></div>'
      +'<div class="dbody"><label>'+(curKind==='assistant'?'Промт ассистента (подсказки менеджеру)':'Промт аналитика (оценка диалога)')+'<span class="charcnt" id="charCnt"></span></label><textarea id="editor" spellcheck="false"></textarea></div>'
      +'<div class="savebar"><span class="savenote" id="saveNote"></span><button class="dbtn ghost" id="resetDir">Вернуть системный</button><button class="dbtn primary" id="saveDir">Сохранить</button></div>';
    var ed=$("#editor");ed.value=curText(curDir,curKind);ed.addEventListener("input",updateBar);
    $("#subtabs2").addEventListener("click",function(e){var b=e.target.closest("button");if(!b)return;curKind=b.dataset.k;renderDirMain();});
    $("#saveDir").addEventListener("click",function(){DRAFTS[curDir]=DRAFTS[curDir]||{};DRAFTS[curDir][curKind]=ed.value;lsSet("dg_dir_prompts2",DRAFTS);updateBar();});
    $("#resetDir").addEventListener("click",function(){if(DRAFTS[curDir])delete DRAFTS[curDir][curKind];lsSet("dg_dir_prompts2",DRAFTS);ed.value=sysText(curDir,curKind);updateBar();});
    $("#cName").addEventListener("blur",function(){DIR[curDir].name=$("#cName").textContent.trim()||"Без названия";lsSet("dg_dirs2",DIR);renderDirSide();});
    $("#cSpec").addEventListener("change",function(){DIR[curDir].spec=$("#cSpec").value;lsSet("dg_dirs2",DIR);});
    $("#cDot").addEventListener("click",function(){var s=$("#swatches");s.hidden=!s.hidden;});
    $$("#swatches .sw2").forEach(function(s){s.addEventListener("click",function(){DIR[curDir].color=s.dataset.c;lsSet("dg_dirs2",DIR);renderDirSide();renderDirMain();});});
    $("#delDir").addEventListener("click",delDir);
    [["swCustom","custom"],["swDefault","def"],["swFix","fix"]].forEach(function(pair){var sw=$("#"+pair[0]);sw.addEventListener("click",function(){var on=sw.getAttribute("aria-checked")!=="true";sw.setAttribute("aria-checked",String(on));var ff=flags(curDir);ff[pair[1]]=on;DFLAGS[curDir]=ff;lsSet("dg_dir_flags2",DFLAGS);});});
    updateBar();
  }
  function updateBar(){var ed=$("#editor");if(!ed)return;var ch=ed.value!==sysText(curDir,curKind);$("#saveNote").textContent=ch?"Есть несохранённые изменения":"Совпадает с системным промтом";$("#charCnt").textContent=ed.value.length+" символов";}
  function addDir(){var i=1,id;do{id="dir"+(Object.keys(DIR).length+i);i++;}while(DIR[id]);DIR[id]={name:"Новое направление",color:PALETTE[Object.keys(DIR).length%PALETTE.length],spec:"",cnt:0};lsSet("dg_dirs2",DIR);curDir=id;curKind="assistant";renderDir();}
  function delDir(){if(!confirm('Удалить направление «'+DIR[curDir].name+'»?'))return;delete DIR[curDir];delete DRAFTS[curDir];delete DFLAGS[curDir];lsSet("dg_dirs2",DIR);curDir=Object.keys(DIR)[0]||null;renderDir();}
  function renderDir(){renderDirSide();renderDirMain();}

  /* ---- суб-табы ---- */
  pane.querySelector('.dlg-sub').addEventListener('click',function(e){var b=e.target.closest('[data-dp]');if(!b)return;
    pane.querySelectorAll('.dlg-sub button').forEach(function(x){x.setAttribute('aria-selected',String(x===b));});
    $("#dlg-report").hidden=b.dataset.dp!=='report';$("#dlg-settings").hidden=b.dataset.dp!=='settings';});

  renderReport();renderDir();
})();
</script>
