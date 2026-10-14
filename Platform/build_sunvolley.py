#!/usr/bin/env python3
# Слайс SunVolley: копия текущего прототипа платформы, урезанная под клиента.
# Собирает ДВА артефакта в ../Sunvolley/:
#   sunvolley_cabinet.html — только личный кабинет (внутренний кусок);
#   sunvolley.html         — ОБЪЕДИНЁННЫЙ прототип: сайт-виджет + кабинет в одном файле,
#                            сверху тумблер Сайт/Личный кабинет, две изолированные iframe (srcdoc).
# В общий manifest.json НЕ входит.
import os

OUT = "../Sunvolley/sunvolley_cabinet.html"
SITE = "../Sunvolley/sunvolley_client_pc.html"
COMBINED = "../Sunvolley/sunvolley.html"
HEAD = "src/00-head.html"
# порядок как в общей сборке, но только нужные модули
MODULES = [
    "01-markup.html",        # оболочка приложения + панели (лишние скрываем в boot)
    "10-core.js",            # навигация go(), модалка записи, openBuilder/closeBuilder
    "20-records-card.js",    # ВИДЖЕТ ЗАПИСИ (openBookWidget), оплаты, роли, дровер записи
    "30-journal-clients.js", # расписание + общая база клиентов/сотрудников
    "40-cards-drawers.js",   # дроверы клиента и сотрудника
    "50-fill.js",            # наполнение (замыкает общую IIFE 30+40+50; заполняет Интеграции)
    "80-integrations.js",    # подключения и каналы (интеграции для рассылок)
    "90-records-subtabs.js", # подвкладки Записей (Расписание/Клиенты/Команда/Услуги)
]

# boot: входим в кабинет, прячем ненужную навигацию, стартуем на Записях,
# переделываем Интеграции (Подключения плиткой + убираем дубли CRM/Каналы).
BOOT = '''<script>
/* SunVolley boot: урезаем кабинет под клиента */
(function(){
  if(window.enterApp)enterApp();
  /* прячем разделы, которые SunVolley не используют.
     «Виджет записи» отдельным пунктом не нужен — он синхронен с разделом Записи. */
  ['dash','mods'].forEach(function(p){
    var b=document.querySelector('.snav[data-p="'+p+'"]');if(b)b.style.display='none';
  });
  /* стартуем на разделе Записи */
  var recNav=document.querySelector('.snav[data-p="rec"]');
  if(window.go&&recNav)go('rec',recNav);

  /* Интеграции: Подключения плиткой + убрать дублирующие вкладки CRM и Каналы */
  var intCss='#s-conn .card{display:flex;flex-wrap:wrap;gap:10px;align-items:stretch}'
    +'#s-conn .card>.card-t,#s-conn .card>.card-s{flex-basis:100%;margin:0}'
    +'#s-conn .card>.card-s{margin-bottom:4px}'
    +'#s-conn .conn-row{flex:1 1 calc(25% - 10px);min-width:185px;flex-direction:column;align-items:flex-start;gap:7px;border:1px solid var(--line);border-radius:12px;padding:12px;margin:0;background:var(--card)}'
    +'#s-conn .conn-row .conn-ic{width:30px;height:30px;font-size:13px}'
    +'#s-conn .conn-row .conn-m{width:100%}'
    +'#s-conn .conn-row .conn-m .nm{font-size:13px}'
    +'#s-conn .conn-row .conn-m .ds{font-size:11.5px}'
    +'#s-conn .conn-row .btn2{align-self:stretch;text-align:center;padding:7px 10px;font-size:12px}';
  var ist=document.createElement('style');ist.textContent=intCss;document.head.appendChild(ist);
  var intp=document.getElementById('p-int');
  if(intp){
    intp.querySelectorAll('.subtabs .subtab').forEach(function(b){
      var oc=b.getAttribute('onclick')||'';
      if(oc.indexOf("'crm'")>-1||oc.indexOf("'chan'")>-1)b.remove();
    });
    ['s-crm','s-chan'].forEach(function(id){var p=document.getElementById(id);if(p)p.remove();});
    var sb=intp.querySelector('.subtabs');if(sb)sb.style.display='none'; /* осталась одна вкладка — прячем бар */
  }

  /* Сотрудники: убрать отдельный раздел и подвкладку «Команда» — доступ живёт только в Настройках */
  var empNav=document.querySelector('.snav[data-p="emp"]');if(empNav)empNav.style.display='none';
  var hideCss=document.createElement('style');
  hideCss.textContent='#p-rec .recsubtab[data-rst="team"]{display:none}';
  document.head.appendChild(hideCss);

  /* левое меню: Клиенты, Интеграции и Оплаты переезжают внутрь разделов — убираем их отдельные пункты */
  ['cli','int','pay','emp'].forEach(function(p){var b=document.querySelector('.snav[data-p="'+p+'"]');if(b)b.style.display='none';});
  /* порядок оставшихся: Записи, Рассылки, Настройки */
  var sp=document.querySelector('.side-sp');
  ['rec','scen','set'].forEach(function(p){var b=document.querySelector('.snav[data-p="'+p+'"]');if(b&&sp)sp.parentNode.insertBefore(b,sp);});

  /* универсальная настройка профиля и доступа (для любого бизнеса, без привязки к SunVolley) */
  function accRow(mail,role,note,del){
    return '<tr><td>'+mail+'</td><td>'+role+'</td><td style="color:var(--ink-2)">'+note+'</td>'
      +'<td style="text-align:right">'+(del?'<button class="acc-del" title="Удалить" style="border:0;background:transparent;cursor:pointer;color:var(--ink-3);font-size:15px">🗑</button>':'')+'</td></tr>';
  }
  var setPane=document.getElementById('p-set');
  if(setPane){
    setPane.innerHTML=''
      +'<div class="page-head"><div><div class="h1">Настройки</div><div class="sub">Профиль, доступ команды и ключ API</div></div></div>'
      +'<div class="grid2">'
        +'<div class="card"><div class="card-t">Профиль</div><div class="card-s">владелец аккаунта</div>'
          +'<label class="field"><span class="lbl">Имя</span><input class="inp" value="Денис Турушев"></label>'
          +'<label class="field"><span class="lbl">Email</span><input class="inp" value="owner@company.ru"></label>'
          +'<label class="field"><span class="lbl">Телефон</span><input class="inp" value="+7 985 ··· 44 55"></label>'
        +'</div>'
        +'<div class="card"><div class="card-t">Компания</div><div class="card-s">общие параметры аккаунта</div>'
          +'<label class="field"><span class="lbl">Название</span><input class="inp" value="Моя компания"></label>'
          +'<label class="field"><span class="lbl">Отрасль</span><input class="inp" placeholder="спорт, услуги, ритейл, клиника…"></label>'
          +'<label class="field"><span class="lbl">Часовой пояс</span><input class="inp" value="МСК (UTC+3)"></label>'
        +'</div>'
      +'</div>'
      +'<div class="card" style="margin-top:16px"><div class="card-t">Настройка доступа</div><div class="card-s">пригласите сотрудников по почте и назначьте роль — одинаково для любого бизнеса</div>'
        +'<table class="dgtable" id="acc-tbl"><thead><tr><th>Почта</th><th>Роль</th><th>Комментарий</th><th></th></tr></thead>'
        +'<tbody id="acc-body">'
          +accRow('owner@company.ru','Владелец','—',false)
          +accRow('manager@company.ru','Администратор','управление и настройки',true)
          +accRow('staff@company.ru','Участник','ресепшн, записи',true)
        +'</tbody>'
        +'<tfoot><tr>'
          +'<td><input class="inp" id="acc-mail" placeholder="Почта" style="max-width:220px"></td>'
          +'<td><select class="inp" id="acc-role" style="max-width:170px"><option>Участник</option><option>Администратор</option><option>Владелец</option></select></td>'
          +'<td><input class="inp" id="acc-note" placeholder="Комментарий" style="max-width:220px"></td>'
          +'<td style="text-align:right"><button class="bn bn-pri" id="acc-add">Добавить</button></td>'
        +'</tr></tfoot></table>'
      +'</div>'
      +'<div class="card" style="margin-top:16px"><div class="card-t">API-ключ</div><div class="card-s">для интеграции по API и вебхуков</div>'
        +'<div id="acc-key" style="display:flex;gap:10px;align-items:center;flex-wrap:wrap;margin-top:4px"><button class="bn bn-sec" id="acc-genkey">Сгенерировать ключ</button></div>'
      +'</div>';
    setPane.addEventListener('click',function(e){
      var del=e.target.closest('.acc-del');if(del){var tr=del.closest('tr');if(tr)tr.remove();return;}
      if(e.target.id==='acc-add'){
        var m=document.getElementById('acc-mail'),r=document.getElementById('acc-role'),n=document.getElementById('acc-note');
        if(m&&m.value.trim()){document.getElementById('acc-body').insertAdjacentHTML('beforeend',accRow(m.value.trim(),r.value,n.value.trim()||'—',true));m.value='';n.value='';}
        return;
      }
      if(e.target.id==='acc-genkey'){
        var k='dg_'+Math.random().toString(36).slice(2,10)+Math.random().toString(36).slice(2,10);
        e.target.insertAdjacentHTML('beforebegin','<code style="font-family:ui-monospace,monospace;background:var(--card-2);border:1px solid var(--line);border-radius:8px;padding:8px 12px;font-size:13px">'+k+'</code>');
        e.target.textContent='Сгенерировать заново';
        return;
      }
    });
  }

  /* Кэмпы отдельной вкладкой не выносим: они заведены как услуга «Кэмп» и как события расписания
     (универсальный ЛК — кэмпы живут рядом с остальными услугами). */

  /* ====== Перенос разделов внутрь (после сборки подвкладок модулем 90, ~30мс) ======
     Клиенты и Оплаты становятся вкладками в «Записи», добавляется «Виджет на сайт»,
     Интеграции переезжают в «Рассылки» и урезаются до нужного набора. */
  function restructure(){
    var pr=document.getElementById('p-rec');
    var bar=pr&&pr.querySelector('.recsubtabs');
    if(!pr||!bar){setTimeout(restructure,40);return;}

    /* убрать линзу «Клиенты» (период) — вместо неё перенесём полную базу */
    var oldCliBtn=bar.querySelector('[data-rst="cli"]');if(oldCliBtn)oldCliBtn.remove();
    var oldCliPane=document.getElementById('recsub-cli');if(oldCliPane)oldCliPane.remove();

    var servBtn=bar.querySelector('[data-rst="serv"]');
    function mkBtn(key,label,before){var b=document.createElement('button');b.className='recsubtab';b.setAttribute('data-rst',key);b.textContent=label;if(before)bar.insertBefore(b,before);else bar.appendChild(b);return b;}
    function mkPane(key){var c=document.createElement('div');c.id='recsub-'+key;c.hidden=true;pr.appendChild(c);return c;}
    /* .pane/.subpane по умолчанию display:none — снимаем класс, чтобы содержимое было видно внутри вкладки, и чтобы go() его не прятал */
    function liberate(node){if(!node)return;node.classList.remove('pane');node.classList.remove('subpane');node.style.display='block';}

    /* дубль-шапка «Записи / Электронный журнал…» прячется — у каждого пункта свой заголовок */
    var recHead=pr.querySelector('.page-head');if(recHead)recHead.style.display='none';
    /* заголовок для «Расписания» (бар был без шапки) */
    var sched=document.getElementById('recsub-sched');
    if(sched&&!sched.querySelector('.page-head')){
      var sh=document.createElement('div');sh.className='page-head';
      sh.innerHTML='<div><div class="h1">Расписание</div><div class="sub">Сетка занятий по дням, сотрудникам и ресурсам. Онлайн-записи попадают сюда автоматически.</div></div>';
      sched.insertBefore(sh,sched.firstChild);
    }

    /* Клиенты — полная база (#p-cli), сразу после «Расписание» */
    mkBtn('clifull','Клиенты',servBtn);
    var cliPane=mkPane('clifull');
    var pcli=document.getElementById('p-cli');if(pcli){liberate(pcli);cliPane.appendChild(pcli);}

    /* Оплаты — перенос страницы #p-pay */
    mkBtn('pay','Оплаты');
    var payPane=mkPane('pay');
    var ppay=document.getElementById('p-pay');if(ppay){liberate(ppay);payPane.appendChild(ppay);}

    /* Виджет — настройки встраиваемого виджета записи (последним пунктом) */
    mkBtn('widget','Виджет');
    var wPane=mkPane('widget');
    wPane.innerHTML=widgetSettingsHTML();

    /* наш переключатель доп-вкладок (стандартные sched/serv гасит обработчик модуля 90) */
    bar.addEventListener('click',function(e){var b=e.target.closest('[data-rst]');if(!b)return;var v=b.getAttribute('data-rst');
      ['clifull','widget','pay'].forEach(function(k){var el=document.getElementById('recsub-'+k);if(el)el.hidden=v!==k;});
    });

    /* ===== Интеграции → в «Рассылки», только нужный набор ===== */
    if(window.__DG_setIntg){
      window.__DG_setIntg([
        {id:'max',name:'Макс',cat:'Канал',state:'on',was:true,sync:'сейчас',ds:'личный аккаунт — запись и рассылки'},
        {id:'tg',name:'Telegram',cat:'Канал',state:'on',was:true,sync:'сейчас',ds:'личный аккаунт — запись и рассылки'},
        {id:'maxbot',name:'Макс Бот',cat:'Бот',state:'on',was:true,sync:'сейчас',ds:'автоответы, подтверждения, напоминания'},
        {id:'tgbot',name:'Telegram Бот',cat:'Бот',state:'off',was:false,ds:'автоответы, подтверждения, напоминания'},
        {id:'ym',name:'Яндекс Метрика',cat:'Аналитика',state:'off',was:false,ds:'цели и источники заявок'},
        {id:'uk',name:'ЮKassa',cat:'Оплаты',state:'on',was:true,sync:'5 мин назад',ds:'онлайн-оплаты и возвраты'},
        {id:'sbp',name:'СБП',cat:'Оплаты',state:'on',was:true,sync:'5 мин назад',ds:'оплата по QR'}
      ]);
    }
    var scenList=document.getElementById('scen-list');
    var scenSub=scenList&&scenList.querySelector('.subtabs');
    if(scenSub){
      var customPanes={};
      /* «Рассылки» — список рассылок (как в реальном сервисе), первым пунктом */
      var mailBtn=document.createElement('button');mailBtn.className='subtab';mailBtn.textContent='Рассылки';mailBtn.setAttribute('data-scentab','mail');
      scenSub.insertBefore(mailBtn,scenSub.firstChild);
      var mailPane=document.createElement('div');mailPane.id='scen-tab-mail';mailPane.hidden=true;mailPane.innerHTML=mailListHTML();scenList.appendChild(mailPane);
      customPanes.mail=mailPane;
      ensureMailModals();
      /* «Интеграции» — перенос блока подключений */
      var sconn=document.getElementById('s-conn');
      if(sconn){
        liberate(sconn);
        var ib=document.createElement('button');ib.className='subtab';ib.textContent='Интеграции';ib.setAttribute('data-scentab','int');scenSub.appendChild(ib);
        var ip=document.createElement('div');ip.id='scen-tab-int';ip.hidden=true;ip.appendChild(sconn);scenList.appendChild(ip);
        customPanes.int=ip;
      }
      /* общий переключатель: кастомные панели (mail/int) + родные (lib/hist через scenTab) */
      scenSub.addEventListener('click',function(e){var b=e.target.closest('.subtab');if(!b)return;
        var key=b.getAttribute('data-scentab');
        Object.keys(customPanes).forEach(function(k){customPanes[k].hidden=(k!==key);});
        if(key){var l=document.getElementById('scen-tab-lib'),h=document.getElementById('scen-tab-hist');if(l)l.hidden=true;if(h)h.hidden=true;}
        [].forEach.call(scenSub.children,function(x){x.classList.remove('on');});b.classList.add('on');
      });
      /* по умолчанию показываем «Рассылки» */
      [].forEach.call(scenSub.children,function(x){x.classList.remove('on');});mailBtn.classList.add('on');
      var l0=document.getElementById('scen-tab-lib');if(l0)l0.hidden=true;
      var h0=document.getElementById('scen-tab-hist');if(h0)h0.hidden=true;
      mailPane.hidden=false;
      /* убрать дубль общего заголовка «AI Рассылки»: у каждой вкладки свой заголовок.
         Кнопку «Создать сценарий» переносим в начало вкладки «Сценарии». */
      var scenHead=scenList.querySelector('.page-head');
      if(scenHead){
        var createBtn=scenHead.querySelector('button,.btn2');
        if(l0&&createBtn){var hd=document.createElement('div');hd.className='page-head';hd.innerHTML='<div><div class="h1">Сценарии</div><div class="sub">Автоворонки: событие → действие. Нажмите сценарий, чтобы открыть в конструкторе.</div></div>';hd.appendChild(createBtn);l0.insertBefore(hd,l0.firstChild);}
        scenHead.style.display='none';
      }
    }

    /* ===== Горизонтальные вкладки → раскрывающиеся подменю в левом меню (Записи и Рассылки) ===== */
    if(!document.getElementById('sv-subnav-css')){
      var subCss='.subnav{display:none;flex-direction:column;gap:1px;margin:1px 0 6px}'
        +'.subnav.open{display:flex}'
        +'.subnav a{display:block;padding:8px 12px 8px 44px;font-size:13.5px;color:var(--ink-2);cursor:pointer;border-radius:9px;text-decoration:none;white-space:nowrap}'
        +'.subnav a:hover{background:var(--card-2)}'
        +'.subnav a.on{color:var(--brand-600);background:var(--brand-050);font-weight:600}'
        +'.snav .chev{margin-left:8px;transition:transform .15s;font-size:10px;color:var(--ink-3)}'
        +'.snav.exp .chev{transform:rotate(180deg)}';
      var scst=document.createElement('style');scst.id='sv-subnav-css';scst.textContent=subCss;document.head.appendChild(scst);
    }
    var SUBS=[];
    /* строит подменю под пунктом navP из кнопок горизонтального бара и прячет сам бар */
    function sideSub(navP,barEl){
      if(!barEl)return;
      var nav=document.querySelector('.snav[data-p="'+navP+'"]');
      if(!nav||nav.__subDone)return; nav.__subDone=1;
      var chev=document.createElement('span');chev.className='chev';chev.textContent='▾';nav.appendChild(chev);
      var sub=document.createElement('div');sub.className='subnav';
      [].filter.call(barEl.children,function(b){return getComputedStyle(b).display!=='none';}).forEach(function(b){
        var a=document.createElement('a');a.textContent=b.textContent;if(b.classList.contains('on'))a.classList.add('on');
        a.addEventListener('click',function(e){e.preventDefault();if(window.go)go(navP,nav);sub.classList.add('open');nav.classList.add('exp');b.click();[].forEach.call(sub.children,function(x){x.classList.remove('on');});a.classList.add('on');});
        sub.appendChild(a);
      });
      nav.insertAdjacentElement('afterend',sub);
      barEl.style.display='none';
      SUBS.push({nav:nav,sub:sub});
    }
    sideSub('rec',bar);
    sideSub('scen',scenSub);
    /* один обработчик: клик по пункту меню раскрывает его подменю и сворачивает остальные */
    var side=document.querySelector('.side');
    if(side&&!side.__subHook){side.__subHook=1;side.addEventListener('click',function(e){var n=e.target.closest('.snav');if(!n)return;
      var en=SUBS.filter(function(x){return x.nav===n;})[0];if(!en)return; /* пункт без подменю — ничего не сворачиваем */
      var willOpen=!en.sub.classList.contains('open');   /* клик по пункту с подменю = переключение */
      en.sub.classList.toggle('open',willOpen);en.nav.classList.toggle('exp',willOpen);
    });}
    /* по умолчанию все подменю свёрнуты */
    SUBS.forEach(function(en){en.sub.classList.remove('open');en.nav.classList.remove('exp');});
  }
  function widgetSettingsHTML(){
    var SV=['Забронировать корт','Корт с тренером','Тренировка','Кэмп / выезд'];
    return '<div class="page-head"><div><div class="h1">Виджет</div><div class="sub">Встраиваемая на сайт форма записи — оформление, поведение и код для вставки.</div></div></div>'
      +'<div class="card" style="border-left:3px solid var(--brand)"><div class="card-t">Виджет записи на сайт</div>'
      +'<div class="card-s">Это та же запись, что видят клиенты на вкладке «Сайт». Встраивается на ваш сайт одной строкой — данные и оплаты идут в этот кабинет.</div></div>'
      +'<div class="grid2" style="margin-top:14px">'
        +'<div class="card"><div class="card-t">Оформление</div>'
          +'<label class="field"><span class="lbl">Заголовок</span><input class="inp" value="Запись в SunVolley"></label>'
          +'<label class="field"><span class="lbl">Акцентный цвет</span><input class="inp" type="color" value="#f4c21b" style="height:40px;padding:4px"></label>'
          +'<label class="field"><span class="lbl">Тема</span><select class="inp"><option>Тёмная</option><option>Светлая</option><option>Как на сайте</option></select></label>'
          +'<label class="field"><span class="lbl">Язык</span><select class="inp"><option>Русский</option><option>English</option></select></label>'
        +'</div>'
        +'<div class="card"><div class="card-t">Поведение</div>'
          +'<label class="ckl" style="display:flex;margin:2px 0"><input type="checkbox" checked> Авторизация по номеру (Макс/Telegram)</label>'
          +'<label class="ckl" style="display:flex;margin:2px 0"><input type="checkbox" checked> Онлайн-оплата при записи</label>'
          +'<label class="ckl" style="display:flex;margin:2px 0"><input type="checkbox" checked> Показывать свободные места</label>'
          +'<label class="ckl" style="display:flex;margin:2px 0"><input type="checkbox"> Собирать согласие на рассылку</label>'
          +'<div class="card-s" style="margin-top:12px;margin-bottom:6px">Какие направления показывать в виджете</div>'
          +SV.map(function(s){return '<label class="ckl" style="display:flex;margin:2px 0"><input type="checkbox" checked> '+s+'</label>';}).join('')
        +'</div>'
      +'</div>'
      +'<div class="card" style="margin-top:14px"><div class="card-t">Код для вставки</div>'
        +'<div class="card-s" style="margin-bottom:8px">Вставьте перед &lt;/body&gt; на вашем сайте. Либо дайте прямую ссылку на страницу записи.</div>'
        +'<pre style="background:var(--card-2);border:1px solid var(--line);border-radius:9px;padding:12px;font-family:ui-monospace,monospace;font-size:12.5px;overflow:auto;margin:0">&lt;script src=&quot;https://widget.sunvolley.ru/embed.js&quot; data-id=&quot;sv-001&quot; async&gt;&lt;/script&gt;</pre>'
        +'<div style="margin-top:10px;font-size:13px;color:var(--brand)">🌐 Прямая ссылка: sunvolley.ru/book</div>'
        +'<div style="margin-top:14px"><button class="bn bn-pri" onclick="(window.parent!==window&&window.parent.svSwitch)?window.parent.svSwitch(\\'site\\'):0">Открыть виджет</button></div>'
      +'</div>';
  }
  /* ===== Раздел «Рассылки»: список + предпросмотр + редактор (7 вкладок) ===== */
  var MST={draft:['Черновик','#6b7280','#f0f1f5'],sched:['Запланирована','#1f6fe0','#eaf2fe'],run:['Идёт','#b45309','#fdf3e2'],done:['Завершена','#16a34a','#eaf7ee'],err:['С ошибками','#dc2626','#fbeaea']};
  var MAIL=[
    {name:'Знакомство с мастером',desc:'Приветствие новым клиентам',bot:'frangi_bot',ch:['Макс','TG'],aud:'Новые клиенты',status:'done',sent:412,when:'сегодня 10:00',photo:true,text:'Здравствуйте! 🌿 Хотим познакомить вас с нашим мастером и подарить 30 минут массажа за запись через бот.'},
    {name:'Акции октября',desc:'Сезонные предложения',bot:'frangi_bot',ch:['Макс','TG'],aud:'Вся база',status:'run',sent:64,total:376,when:'идёт',photo:false,text:'Здравствуйте! Как насчёт того, чтобы порадовать себя этой осенью? Собрали для вас лучшие предложения месяца.'},
    {name:'Клиентский день 05.10',desc:'День открытых дверей',bot:'frangi_bot',ch:['Макс'],aud:'Активные',status:'sched',when:'05.10 · 12:00',photo:true,text:'В эту субботу особенный день: подарки, розыгрыши и приятные цены. Ждём вас!'},
    {name:'Напоминание о тренировке',desc:'Автонапоминание за сутки',bot:'sv_bot',ch:['Макс','TG','WA'],aud:'Запись завтра',status:'done',sent:248,when:'ежедневно',photo:false,text:'Напоминаем о вашей тренировке завтра. До встречи на корте!'},
    {name:'Реактивация клиента',desc:'Давно не заходил',bot:'sv_bot',ch:['Макс','TG'],aud:'Спящие 60+',status:'draft',when:'черновик',photo:false,text:''},
    {name:'−20% на аренду кортов',desc:'Разовая акция',bot:'sv_bot',ch:['Макс','WA'],aud:'Вся база',status:'err',sent:1121,total:1180,when:'03.10 · 15:30',photo:false,text:'Только до конца недели: −20% на аренду кортов. Успейте забронировать время!'}
  ];
  var MBOTS=['frangi_bot','sv_bot'];
  var MACC=['Франжипани - Макс (79265594849)','SunVolley - Telegram','SunVolley - WhatsApp (Green-API)'];
  var MGROUPS=['Вся база','Активные','Новички','VIP','Спящие 60+','Запись завтра','День рождения'];
  var MVARS=[['{имя}','Анна'],['{телефон}','+7 926 ···-45-67'],['{город}','Тюмень'],['{баланс}','2 400 ₽'],['{последний_визит}','12 дней назад'],['{ссылка_записи}','sunvolley.ru/book']];
  var MCHAN=['SunVolley · анонсы','Клуб SunVolley','Акции и розыгрыши'];
  var MDAYS=['Понедельник','Вторник','Среда','Четверг','Пятница','Суббота','Воскресенье'];
  function chCh(c){var col={'Макс':'#2f80ed','TG':'#229ed9','WA':'#25d366'}[c]||'#8390a4';return '<span style="display:inline-block;font-size:11px;font-weight:700;color:#fff;background:'+col+';border-radius:6px;padding:2px 7px;margin-right:4px">'+c+'</span>';}
  function mailStatus(m){var s=MST[m.status];var chip='<span class="dg-st" style="background:'+s[2]+';color:'+s[1]+'">'+s[0]+'</span>';
    if(m.status==='run'){var p=Math.round(m.sent/m.total*100);return chip+'<div style="margin-top:5px;height:5px;background:var(--line);border-radius:3px;overflow:hidden;max-width:130px"><div style="height:100%;width:'+p+'%;background:'+s[1]+'"></div></div><div style="font-size:11px;color:var(--ink-3);margin-top:3px">'+m.sent+' из '+m.total+' · '+p+'%</div>';}
    if(m.status==='done')return chip+'<div style="font-size:11px;color:var(--ink-3);margin-top:3px">'+(m.sent||0)+' отправлено</div>';
    if(m.status==='err')return chip+'<div style="font-size:11px;color:var(--ink-3);margin-top:3px">'+(m.sent||0)+' из '+(m.total||0)+'</div>';
    return chip;}
  function mailListHTML(){
    return '<div class="page-head"><div><div class="h1">Рассылки</div><div class="sub">Список рассылок по ботам и каналам (Макс, Telegram, WhatsApp). Статус и прогресс по каждой.</div></div><button class="bn bn-pri" data-mailnew="1">＋ Добавить рассылку</button></div>'
      +'<div class="card"><table class="dgtable"><thead><tr><th>Рассылка</th><th>Бот</th><th>Каналы</th><th>Аудитория</th><th>Статус</th><th>Отправка</th><th>Действия</th></tr></thead><tbody>'
      +MAIL.map(function(m,i){return '<tr><td><b style="cursor:pointer" data-mailedit="'+i+'">'+m.name+'</b><div style="font-size:12px;color:var(--ink-3)">'+m.desc+'</div></td>'
        +'<td style="color:var(--ink-2);white-space:nowrap">'+m.bot+'</td>'
        +'<td style="white-space:nowrap">'+m.ch.map(chCh).join('')+'</td>'
        +'<td style="color:var(--ink-2)">'+m.aud+'</td>'
        +'<td>'+mailStatus(m)+'</td>'
        +'<td style="color:var(--ink-3);white-space:nowrap">'+m.when+'</td>'
        +'<td style="white-space:nowrap"><a data-mailprev="'+i+'" style="color:var(--brand);cursor:pointer;margin-right:12px">Предпросмотр</a><a data-mailedit="'+i+'" style="color:var(--brand);cursor:pointer">Редактировать</a></td></tr>';}).join('')
      +'</tbody></table></div>';
  }
  function ensureMailModals(){
    if(document.getElementById('m-mailprev'))return;
    var fin='width:100%;padding:10px;border:1px solid var(--line);border-radius:9px;font:inherit;font-size:13px;background:var(--card-2)';
    /* предпросмотр */
    var pv=document.createElement('div');pv.className='modal-bg';pv.id='m-mailprev';
    pv.innerHTML='<div class="modal"><span class="modal-x" data-mailclose="1">×</span><h3 id="mp-ttl">Предпросмотр</h3><div class="ms" id="mp-sub"></div><div id="mp-body"></div>'
      +'<div style="display:flex;gap:10px;margin-top:16px"><button class="bn bn-gh" data-mailclose="1">Закрыть</button></div></div>';
    document.body.appendChild(pv);
    pv.addEventListener('click',function(e){if(e.target===pv||e.target.closest('[data-mailclose]'))pv.classList.remove('open');});
    /* редактор ручной рассылки — минимум: текст, каналы, кому, когда */
    var form='<label class="field"><span class="lbl">Название (для себя)</span><input class="inp" id="me-desc"></label>'
      +'<label class="field"><span class="lbl">Текст сообщения</span><textarea class="inp" id="me-tgtext" style="min-height:130px"></textarea></label>'
      +'<div class="card-s" style="margin:-6px 0 12px">Переменные: {имя}, {город}, {ссылка_записи} — подставятся из карточки клиента.</div>'
      +'<label class="field"><span class="lbl">Фото (необязательно)</span><div style="display:flex;gap:8px;align-items:center"><span style="font-size:12px;color:var(--ink-3)">не выбрано</span><button class="bn bn-gh" type="button">Загрузить</button></div></label>'
      +'<div class="field"><span class="lbl">Каналы</span><div style="display:flex;flex-wrap:wrap;gap:14px;margin-top:4px">'+['Макс','Telegram','WhatsApp'].map(function(c){return '<label class="ckl" style="margin:0"><input type="checkbox"'+(c!=='WhatsApp'?' checked':'')+'> '+c+'</label>';}).join('')+'</div></div>'
      +'<div class="field"><span class="lbl">Кому отправить</span><div id="me-groups" style="display:flex;flex-wrap:wrap;gap:12px;margin-top:4px">'+MGROUPS.map(function(g){return '<label class="ckl" style="margin:0"><input type="checkbox"'+(g==='Вся база'?' checked':'')+'> '+g+'</label>';}).join('')+'</div></div>'
      +'<div class="field"><span class="lbl">Когда отправить</span><div style="display:flex;flex-direction:column;gap:7px;margin-top:4px">'
        +'<label class="ckl" style="margin:0"><input type="radio" name="me-when" checked> Отправить сейчас</label>'
        +'<label class="ckl" style="margin:0"><input type="radio" name="me-when"> Запланировать</label>'
        +'<input class="inp" type="datetime-local" style="max-width:260px">'
      +'</div></div>';
    /* правая колонка: живой предпросмотр + охват + подсказки + запуск (self-serve) */
    var previewCol='<div style="position:sticky;top:0">'
      +'<div style="font-size:11px;font-weight:700;color:var(--ink-4);text-transform:uppercase;letter-spacing:.4px;margin-bottom:8px">Предпросмотр</div>'
      +'<div style="border:1px solid var(--line);border-radius:16px;padding:12px;background:var(--card-2)"><div id="me-pv-text" style="font-size:13px;line-height:1.5;white-space:pre-wrap;color:var(--ink);min-height:40px"></div></div>'
      +'<div id="me-reach" class="note" style="margin-top:12px"></div>'
      +'<div id="me-hints" style="font-size:12px;color:var(--ink-3);margin-top:10px"></div>'
      +'<div style="display:flex;flex-direction:column;gap:8px;margin-top:14px">'
        +'<button class="bn bn-pri" data-mailclose="1" style="justify-content:center">Отправить сейчас</button>'
        +'<button class="bn bn-sec" data-mailclose="1" style="justify-content:center">Запланировать</button>'
        +'<button class="bn bn-gh" data-mailclose="1" style="justify-content:center">Сохранить черновик</button>'
        +'<button class="bn bn-gh" data-mailclose="1" style="justify-content:center">Отправить тест себе</button>'
      +'</div></div>';
    var ed=document.createElement('div');ed.className='modal-bg';ed.id='m-mailedit';
    ed.innerHTML='<div class="modal" style="width:900px;max-width:100%;max-height:92vh;overflow:auto"><span class="modal-x" data-mailclose="1">×</span>'
      +'<h3 id="me-ttl">Рассылка</h3><div class="ms">Текст, кому и когда — и отправляйте. Справа живой предпросмотр и охват.</div>'
      +'<div style="display:flex;gap:18px;flex-wrap:wrap;align-items:flex-start">'
        +'<div style="flex:1 1 360px;min-width:300px">'+form+'</div>'
        +'<div style="flex:1 1 260px;min-width:250px;max-width:320px">'+previewCol+'</div>'
      +'</div></div>';
    document.body.appendChild(ed);
    function meRefresh(){
      var txt=(document.getElementById('me-tgtext')||{}).value||'';
      var pv=document.getElementById('me-pv-text');if(pv)pv.innerHTML=txt?txt.replace(/</g,'&lt;'):'<span style="color:var(--ink-3)">Начните вводить текст…</span>';
      var MREACH=[2362,540,180,96,320,48,12];
      var gp=document.getElementById('me-groups');var total=0,any=false;
      if(gp){[].forEach.call(gp.querySelectorAll('input[type=checkbox]'),function(c,i){if(c.checked){any=true;total+=MREACH[i]||0;}});}
      var r=document.getElementById('me-reach');if(r)r.innerHTML=any?('👥 Охват: <b>≈ '+total.toLocaleString('ru-RU')+'</b> получателей'):'👥 Выберите, кому отправить';
      var h=document.getElementById('me-hints');if(h){var len=txt.length;var tips=[];
        tips.push((len>0&&len<900?'✅':'⚠️')+' Длина текста: '+len+' симв.'+(len>900?' (лучше короче)':''));
        tips.push('🕒 Лучшее время отправки: будни 11:00–13:00');
        if(/!!!|срочно|бесплатно|скидк/i.test(txt))tips.push('⚠️ Есть слова, похожие на спам — доставляемость может снизиться');
        h.innerHTML=tips.map(function(t){return '<div style="margin:3px 0">'+t+'</div>';}).join('');}
    }
    ed.__refresh=meRefresh;
    ed.addEventListener('input',meRefresh);
    ed.addEventListener('change',meRefresh);
    ed.addEventListener('click',function(e){
      var sw=e.target.closest('.sw2');if(sw){sw.classList.toggle('on');return;}
      var tb=e.target.closest('[data-metab]');if(tb){var i=tb.getAttribute('data-metab');[].forEach.call(ed.querySelectorAll('[data-metab]'),function(x){x.classList.remove('on');});tb.classList.add('on');[].forEach.call(ed.querySelectorAll('[data-mepane]'),function(p){p.hidden=p.getAttribute('data-mepane')!==i;});return;}
      if(e.target===ed||e.target.closest('[data-mailclose]'))ed.classList.remove('open');
    });
  }
  function openMailPreview(i){ensureMailModals();var m=MAIL[i];
    document.getElementById('mp-ttl').textContent=m.name;
    document.getElementById('mp-sub').textContent=m.bot+' · '+m.aud+' · '+m.ch.join(' / ');
    var photo=m.photo?'<div style="height:120px;border-radius:10px;background:linear-gradient(135deg,#dbe6fb,#eef3fe);display:flex;align-items:center;justify-content:center;color:#9bb4e8;font-size:28px;margin-bottom:10px">🖼</div>':'';
    document.getElementById('mp-body').innerHTML='<div style="border:1px solid var(--line);border-radius:12px;padding:14px;background:var(--card-2)">'+photo+'<div style="font-size:13.5px;line-height:1.5;white-space:pre-wrap">'+(m.text||'<span style=\\'color:var(--ink-3)\\'>Текст ещё не задан</span>')+'</div></div>'
      +'<div style="font-size:12px;color:var(--ink-3);margin-top:10px">Каналы: '+m.ch.map(chCh).join('')+' · отправка: '+m.when+'</div>';
    document.getElementById('m-mailprev').classList.add('open');
  }
  function openMailEdit(idx){ensureMailModals();var isNew=(idx==='new');var m=isNew?null:MAIL[+idx];
    document.getElementById('me-ttl').textContent=isNew?'Новая рассылка':('Рассылка: '+m.name);
    var dv=document.getElementById('me-desc');if(dv)dv.value=m?m.desc:'';
    var tt=document.getElementById('me-tgtext');if(tt)tt.value=m?m.text:'';
    var mt=document.getElementById('me-mstext');if(mt)mt.value=m?m.text:'';
    /* на первую вкладку */
    var ed=document.getElementById('m-mailedit');[].forEach.call(ed.querySelectorAll('[data-metab]'),function(x,i){x.classList.toggle('on',i===0);});[].forEach.call(ed.querySelectorAll('[data-mepane]'),function(p){p.hidden=p.getAttribute('data-mepane')!=='0';});
    if(ed.__refresh)ed.__refresh();
    ed.classList.add('open');
  }
  document.addEventListener('click',function(e){
    var pv=e.target.closest('[data-mailprev]');if(pv){e.preventDefault();openMailPreview(+pv.getAttribute('data-mailprev'));return;}
    var me=e.target.closest('[data-mailedit]');if(me){e.preventDefault();openMailEdit(me.getAttribute('data-mailedit'));return;}
    if(e.target.closest('[data-mailnew]')){e.preventDefault();openMailEdit('new');}
  });

  setTimeout(restructure,60);
})();
</script>'''.encode("utf-8")

with open(HEAD, "rb") as f:
    head = f.read()

parts = []
for name in MODULES:
    with open(os.path.join("src", name), "rb") as f:
        parts.append(f.read())
body = b"\n".join(parts)

doc = (b'<!doctype html><html lang="ru"><head><meta charset="utf-8">'
       b'<meta name="viewport" content="width=device-width,initial-scale=1">\n'
       + head
       + b'\n</head><body>\n'
       + body
       + b'\n'
       + BOOT
       + b'\n</body></html>\n')

os.makedirs(os.path.dirname(OUT), exist_ok=True)
with open(OUT, "wb") as f:
    f.write(doc)
print(f"собрано: {OUT}  ({len(doc)} байт)")

# ---- объединённый прототип: сайт-виджет + кабинет в одном файле ----
with open(SITE, encoding="utf-8") as f:
    site_html = f.read()
cabinet_html = doc.decode("utf-8")

def srcdoc(s):
    # значение атрибута srcdoc в двойных кавычках. Экранируем & И кавычку, иначе
    # сущности внутри кабинета (напр. &lt;/script&gt; в сниппете виджета) при разборе
    # iframe декодируются и ломают разметку (преждевременно закрывают <script>).
    return s.replace("&", "&amp;").replace('"', "&quot;")

wrapper = (
    '<!doctype html><html lang="ru"><head><meta charset="utf-8">'
    '<meta name="viewport" content="width=device-width,initial-scale=1">'
    '<title>SunVolley — прототип</title><style>'
    '*{box-sizing:border-box}html,body{margin:0;height:100%}'
    "body{font:600 13px/1 Inter,system-ui,sans-serif;background:#141b2e}"
    '.svbar{display:flex;align-items:center;gap:8px;height:44px;padding:0 16px;background:#141b2e;color:#fff}'
    '.svbar .t{opacity:.6;margin-right:6px}'
    '.svbar button{border:1px solid rgba(255,255,255,.35);border-radius:8px;padding:7px 15px;font:inherit;cursor:pointer;background:transparent;color:#fff}'
    '.svbar button.on{background:#fff;color:#141b2e;border-color:#fff}'
    '.svview{position:fixed;left:0;right:0;top:44px;bottom:0}'
    '.svview iframe{width:100%;height:100%;border:0;display:block;background:#fff}'
    '.svview iframe.hidden{display:none}'
    '</style></head><body>'
    '<div class="svbar"><span class="t">SunVolley · прототип</span>'
    '<button id="b-site" onclick="svSwitch(\'site\')">Сайт</button>'
    '<button id="b-lk" class="on" onclick="svSwitch(\'lk\')">Личный кабинет</button></div>'
    '<div class="svview">'
    '<iframe id="v-site" class="hidden" srcdoc="' + srcdoc(site_html) + '"></iframe>'
    '<iframe id="v-lk" srcdoc="' + srcdoc(cabinet_html) + '"></iframe>'
    '</div><script>'
    'function svSwitch(w){'
    'document.getElementById("v-site").classList.toggle("hidden",w!=="site");'
    'document.getElementById("v-lk").classList.toggle("hidden",w!=="lk");'
    'document.getElementById("b-site").classList.toggle("on",w==="site");'
    'document.getElementById("b-lk").classList.toggle("on",w==="lk");}'
    'window.svSwitch=svSwitch;'
    '</script></body></html>'
)

with open(COMBINED, "w", encoding="utf-8") as f:
    f.write(wrapper)
print(f"объединено: {COMBINED}  ({len(wrapper)} символов)")
