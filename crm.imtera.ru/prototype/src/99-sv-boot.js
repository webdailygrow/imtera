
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
  /* порядок оставшихся: Записи, Отзывы, Рассылки, Настройки, Тариф и оплата */
  var sp=document.querySelector('.side-sp');
  ['rec','reviews-ext','scen','set','bill'].forEach(function(p){var b=document.querySelector('.snav[data-p="'+p+'"]');if(b&&sp)sp.parentNode.insertBefore(b,sp);});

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
        {id:'moidok',name:'Мои Документы',cat:'CRM',state:'on',was:true,sync:'сейчас',ds:'клиенты, заявки, туры, оплаты и бонусы — источник данных для автоворонок'},
        {id:'max',name:'Макс',cat:'Канал',state:'on',was:true,sync:'сейчас',ds:'личный аккаунт — запись и рассылки'},
        {id:'tg',name:'Telegram',cat:'Канал',state:'on',was:true,sync:'сейчас',ds:'личный аккаунт — запись и рассылки'},
        {id:'maxbot',name:'Макс Бот',cat:'Бот',state:'on',was:true,sync:'сейчас',ds:'автоответы, подтверждения, напоминания'},
        {id:'tgbot',name:'Telegram Бот',cat:'Бот',state:'off',was:false,ds:'автоответы, подтверждения, напоминания'},
        {id:'ym',name:'Яндекс Метрика',cat:'Аналитика',state:'off',was:false,ds:'цели и источники заявок'},
        {id:'uk',name:'ЮKassa',cat:'Оплаты',state:'on',was:true,sync:'5 мин назад',ds:'онлайн-оплаты и возвраты'},
        {id:'sbp',name:'СБП',cat:'Оплаты',state:'on',was:true,sync:'5 мин назад',ds:'оплата по QR'}
      ]);
    }
    /* ===== Мои Документы (CRM турбизнеса): модалка подключения ===== */
    (function(){
      if(document.getElementById('m-moidok'))return;
      var mb=document.createElement('div');mb.className='modal-bg';mb.id='m-moidok';
      function offices(){return [['tmn-center','Тюмень — Центр'],['tmn-voynovka','Тюмень — Войновка'],['tmn-online','Онлайн-офис']].map(function(o,i){return '<label class="ckl" style="display:flex;margin:3px 0"><input type="checkbox"'+(i<2?' checked':'')+'> '+o[1]+'</label>';}).join('');}
      function syncs(){return [['Клиенты (туристы)',1],['Сегменты (группы)',1],['Заявки (preorder)',1],['Туры / заказы',1],['Оплаты и остатки',1],['Бонусные карты',0]].map(function(s){return '<label class="ckl" style="display:flex;margin:3px 0"><input type="checkbox"'+(s[1]?' checked':'')+'> '+s[0]+'</label>';}).join('');}
      mb.innerHTML='<div class="modal" style="width:620px;max-width:100%;max-height:92vh;overflow:auto"><span class="modal-x" data-mdclose="1">×</span>'
        +'<h3>Подключение «Мои Документы»</h3><div class="ms">CRM турбизнеса — источник данных для автоворонок в Макс и Telegram. Вебхуков нет, данные забираются опросом по API.</div>'
        +'<div class="card" style="margin-top:14px"><div class="card-t">Доступ к API</div>'
          +'<label class="field"><span class="lbl">Поддомен аккаунта</span><div style="display:flex;align-items:center;gap:6px"><input class="inp" id="md-sub" value="more-tmn" style="max-width:200px"><span style="color:var(--ink-3)">.moidokumenti.ru</span></div></label>'
          +'<label class="field"><span class="lbl">API-ключ</span><input class="inp" id="md-key" type="password" placeholder="вставьте ключ доступа к API" autocomplete="off"></label>'
          +'<div style="display:flex;gap:10px;align-items:center;margin-top:4px"><button class="bn bn-sec" data-mdtest="1">Проверить подключение</button><span id="md-teststatus" style="font-size:12.5px;color:var(--ink-3)"></span></div>'
        +'</div>'
        +'<div class="card" style="margin-top:12px"><div class="card-t">Проекты (офисы)</div><div class="card-s">какие офисы из CRM подключить</div><div id="md-offices" style="margin-top:6px">'+offices()+'</div></div>'
        +'<div class="grid2" style="margin-top:12px">'
          +'<div class="card"><div class="card-t">Что синхронизировать</div><div style="margin-top:6px">'+syncs()+'</div></div>'
          +'<div class="card"><div class="card-t">Опрос и согласия</div>'
            +'<label class="field"><span class="lbl">Частота опроса</span><select class="inp"><option>Каждую минуту</option><option selected>Каждые 5 минут</option><option>Каждые 15 минут</option></select></label>'
            +'<label class="ckl" style="display:flex;margin:6px 0"><input type="checkbox" checked> Слать только клиентам с согласием на рассылку</label>'
            +'<label class="ckl" style="display:flex;margin:3px 0"><input type="checkbox" checked> Учитывать стоп-лист и отписки</label>'
          +'</div>'
        +'</div>'
        +'<div style="display:flex;gap:10px;justify-content:flex-end;margin-top:16px"><button class="bn bn-gh" data-mdclose="1">Отмена</button><button class="bn bn-pri" data-mdsave="1">Сохранить и подключить</button></div>'
      +'</div>';
      document.body.appendChild(mb);
      function toast(msg){var t=document.createElement('div');t.style.cssText='position:fixed;left:50%;bottom:28px;transform:translateX(-50%);z-index:99999;background:var(--ink);color:#fff;padding:11px 18px;border-radius:12px;font-size:13.5px;font-weight:600;box-shadow:0 8px 28px rgba(20,27,46,.28)';t.textContent=msg;document.body.appendChild(t);setTimeout(function(){t.remove();},2200);}
      mb.addEventListener('click',function(e){
        if(e.target.closest('[data-mdtest]')){var k=(document.getElementById('md-key')||{}).value||'';var st=document.getElementById('md-teststatus');st.textContent=k?'✅ Подключение успешно — найдено 3 проекта, 2 487 клиентов':'⚠️ Введите API-ключ';st.style.color=k?'#16a34a':'#b45309';return;}
        if(e.target.closest('[data-mdsave]')){mb.classList.remove('open');toast('✅ «Мои Документы» подключены — данные пойдут в автоворонки');return;}
        if(e.target===mb||e.target.closest('[data-mdclose]'))mb.classList.remove('open');
      });
      /* открываем модалку при клике «Подключить/Переподключить» у Мои Документы */
      document.addEventListener('click',function(e){var b=e.target.closest('[data-iid="moidok"][data-iact="on"]');if(b){mb.classList.add('open');}});
    })();
    var scenList=document.getElementById('scen-list');
    var scenSub=scenList&&scenList.querySelector('.subtabs');
    if(scenSub){
      var customPanes={};
      /* «История отправок» удалена — метрики и история теперь внутри вкладки «Рассылки» */
      [].slice.call(scenSub.querySelectorAll('.subtab')).forEach(function(b){if(/Истори/.test(b.textContent))b.remove();});
      var histEl=document.getElementById('scen-tab-hist');if(histEl)histEl.remove();
      /* «Рассылки» — список рассылок (как в реальном сервисе), первым пунктом */
      var mailBtn=document.createElement('button');mailBtn.className='subtab';mailBtn.textContent='Рассылки';mailBtn.setAttribute('data-scentab','mail');
      scenSub.insertBefore(mailBtn,scenSub.firstChild);
      var mailPane=document.createElement('div');mailPane.id='scen-tab-mail';mailPane.hidden=true;mailPane.innerHTML=mailListHTML();scenList.appendChild(mailPane);
      customPanes.mail=mailPane;
      ensureMailModals();
      /* «Клиенты» — объединённая база Записей и CRM «Мои Документы» (дедуп по телефону) */
      (function(){
        /* строка: имя, телефон, каналы[], сегмент(ключ), активность(текст), согласие, источник(rec|crm|both), дней с активности */
        var CLI=[
          ['Анна Петрова','+7 926 ···-45-67',['Макс','TG'],'vip','сегодня',1,'both',0],
          ['Игорь Смирнов','+7 912 ···-11-02',['TG'],'active','2 дня назад',1,'rec',2],
          ['Мария Кузнецова','+7 905 ···-78-34',['Макс'],'tour','неделю назад',1,'crm',7],
          ['Дмитрий Орлов','+7 999 ···-20-55',['Макс'],'active','вчера',1,'rec',1],
          ['Елена Васильева','+7 903 ···-66-14',['TG'],'lost','2 мес назад',0,'crm',60],
          ['Сергей Попов','+7 927 ···-09-88',['Макс'],'new','сегодня',1,'crm',0],
          ['Ольга Новикова','+7 916 ···-33-71',['Макс','TG'],'vip','3 дня назад',1,'both',3],
          ['Павел Морозов','+7 901 ···-47-20',['Макс'],'lost','3 мес назад',0,'rec',90]
        ];
        /* сегменты Рассылок = редактируемый список правил (данные CRM). key держим стабильным для привязки демо-строк. */
        var SEG=[
          {key:'vip',name:'VIP',metric:'paid',op:'>=',val:50000},
          {key:'active',name:'Активные',metric:'actdays',op:'<=',val:30},
          {key:'lost',name:'Спящие 60+',metric:'actdays',op:'>',val:60},
          {key:'tour',name:'С покупкой',metric:'orders',op:'>=',val:1},
          {key:'new',name:'Новые',metric:'regdays',op:'<=',val:7}
        ];
        /* универсальные метрики — не привязаны к нише; подтягиваются по API из CRM
           (маппинг на сущности конкретной CRM задаётся в настройках интеграции) */
        var MMETRICS=[['paid','Сумма покупок','₽'],['orders','Количество заказов','шт.'],['actdays','Дней без активности','дн.'],['regdays','Дней в базе','дн.'],['avg','Средний чек','₽'],['leads','Количество обращений','шт.'],['bonus','Бонусных баллов','б.']];
        var OPS=['>=','>','<=','<','=='];
        var OPLAB={'>=':'не меньше','>':'больше','<=':'не больше','<':'меньше','==':'равно'};
        var SEG_PAL=['#fbbf24;color:#92400e','#bbf7d0;color:#166534','#fecaca;color:#991b1b','#bae6fd;color:#075985','#e5e7eb;color:#374151','#f5d0fe;color:#86198f','#ddd6fe;color:#5b21b6'];
        var SRC=[{key:'all',name:'Все источники'},{key:'rec',name:'Записи'},{key:'crm',name:'CRM'},{key:'both',name:'Совпадения'}];
        function chCli(c){var col={'Макс':'#2f80ed','TG':'#229ed9'}[c]||'#8390a4';return '<span style="display:inline-block;font-size:11px;font-weight:700;color:#fff;background:'+col+';border-radius:6px;padding:2px 7px;margin-right:4px">'+c+'</span>';}
        function srcBadge(s){var m={rec:['Записи','#6b7280'],crm:['CRM','#2f80ed'],both:['Записи + CRM','#16a34a']}[s];return '<span style="font-size:11px;font-weight:700;color:'+m[1]+';background:'+m[1]+'1a;border-radius:6px;padding:2px 7px;white-space:nowrap">'+m[0]+'</span>';}
        function segList(){return [{key:'all',name:'Все'}].concat(SEG);}
        function segLab(k){for(var i=0;i<SEG.length;i++)if(SEG[i].key===k)return SEG[i].name;return k;}
        function inSrc(c,k){return k==='all'?true:k==='rec'?(c[6]==='rec'||c[6]==='both'):k==='crm'?(c[6]==='crm'||c[6]==='both'):c[6]==='both';}
        function segCount(k){return CLI.filter(function(c){return k==='all'?true:c[3]===k;}).length;}
        function srcCount(k){return CLI.filter(function(c){return inSrc(c,k);}).length;}
        function rowHTML(c){return '<tr><td><b>'+c[0]+'</b></td><td style="color:var(--ink-2);white-space:nowrap">'+c[1]+'</td><td style="white-space:nowrap">'+c[2].map(chCli).join('')+'</td><td style="color:var(--ink-2)">'+segLab(c[3])+'</td><td style="white-space:nowrap">'+srcBadge(c[6])+'</td><td style="color:var(--ink-3);white-space:nowrap">'+c[4]+'</td><td style="white-space:nowrap">'+(c[5]?'<span style="color:#16a34a">✓ есть</span>':'<span style="color:var(--ink-3)">—</span>')+'</td></tr>';}
        function dateSel(){var O=[[0,'Любая'],[7,'7 дней'],[30,'30 дней'],[90,'90 дней']];return '<select id="cli-date" class="inp" style="padding:7px 10px;font-size:13px;max-width:150px">'+O.map(function(o){return '<option value="'+o[0]+'"'+(curDate===o[0]?' selected':'')+'>'+o[1]+'</option>';}).join('')+'</select>';}
        function consentSel(){var O=[['all','Все'],['yes','Есть'],['no','Нет']];return '<select id="cli-consent" class="inp" style="padding:7px 10px;font-size:13px;max-width:130px">'+O.map(function(o){return '<option value="'+o[0]+'"'+(curConsent===o[0]?' selected':'')+'>'+o[1]+'</option>';}).join('')+'</select>';}
        function segSel(){return '<select id="cli-seg" class="inp" style="padding:7px 10px;font-size:13px;max-width:210px">'+segList().map(function(s){return '<option value="'+s.key+'"'+(curSeg===s.key?' selected':'')+'>'+s.name+' ('+segCount(s.key)+')</option>';}).join('')+'</select>';}
        function srcSel(){return '<select id="cli-src" class="inp" style="padding:7px 10px;font-size:13px;max-width:190px">'+SRC.map(function(s){return '<option value="'+s.key+'"'+(curSrc===s.key?' selected':'')+'>'+s.name+' ('+srcCount(s.key)+')</option>';}).join('')+'</select>';}
        var curSeg='all', curSrc='all', curDate=0, curConsent='all';
        var html='<div class="page-head"><div><div class="h1">Клиенты</div></div><div style="display:flex;gap:8px"><button class="bn bn-sec" data-cli-settings2="1">⚙ Автосегменты</button><button class="bn bn-sec" data-cli-sync="1">⟳ Обновить из CRM</button><button class="bn bn-pri" data-cli-add="1">＋ Добавить клиента</button></div></div>'
          +'<div class="card" style="margin-bottom:16px"><input id="cli-search" type="text" placeholder="Поиск по имени или телефону…" style="width:100%;padding:10px 12px;border:1px solid var(--line);border-radius:9px;font:inherit;font-size:13px">'
            +'<div style="margin-top:12px;display:flex;align-items:center;gap:14px;flex-wrap:wrap"><span style="display:flex;align-items:center;gap:6px;font-size:12px;color:var(--ink-3)">Сегмент:'+segSel()+'</span><span style="display:flex;align-items:center;gap:6px;font-size:12px;color:var(--ink-3)">Источник:'+srcSel()+'</span><span style="display:flex;align-items:center;gap:6px;font-size:12px;color:var(--ink-3)">Активность:'+dateSel()+'</span><span style="display:flex;align-items:center;gap:6px;font-size:12px;color:var(--ink-3)">Согласие:'+consentSel()+'</span></div></div>'
          +'<div class="card"><table class="dgtable"><thead><tr><th>Имя</th><th>Телефон</th><th>Каналы</th><th>Сегмент</th><th>Источник</th><th>Активность</th><th>Согласие</th></tr></thead><tbody id="cli-tbody"></tbody></table><div id="cli-empty" style="display:none;color:var(--ink-3);font-size:13px;padding:16px;text-align:center">Никого не нашли — измените фильтры или запрос.</div></div>';
        var cp=document.createElement('div');cp.id='scen-tab-clients';cp.hidden=true;cp.innerHTML=html;scenList.appendChild(cp);
        var cb=document.createElement('button');cb.className='subtab';cb.textContent='Клиенты';cb.setAttribute('data-scentab','clients');
        mailBtn.insertAdjacentElement('afterend',cb);
        customPanes.clients=cp;
        function cliRender(){
          var q=((cp.querySelector('#cli-search')||{}).value||'').trim().toLowerCase();
          var list=CLI.filter(function(c){
            if(curSeg!=='all'&&c[3]!==curSeg)return false;
            if(!inSrc(c,curSrc))return false;
            if(curDate&&c[7]>curDate)return false;
            if(curConsent==='yes'&&!c[5])return false;
            if(curConsent==='no'&&c[5])return false;
            if(q&&(c[0]+' '+c[1]).toLowerCase().indexOf(q)<0)return false;
            return true;
          });
          var tb=cp.querySelector('#cli-tbody');if(tb)tb.innerHTML=list.map(rowHTML).join('');
          var em=cp.querySelector('#cli-empty');if(em)em.style.display=list.length?'none':'block';
        }
        cp.addEventListener('click',function(e){
          if(e.target.closest('[data-cli-settings2]')){openMailSeg();return;}
          if(e.target.closest('[data-cli-sync]')){if(typeof mailToast==='function')mailToast('База обновлена из CRM «Мои Документы»');return;}
          if(e.target.closest('[data-cli-add]')){if(typeof mailToast==='function')mailToast('Добавление клиента вручную — в прототипе данные приходят из CRM/Записей');return;}
        });
        cp.addEventListener('input',function(e){if(e.target.id==='cli-search')cliRender();});
        cp.addEventListener('change',function(e){
          if(e.target.id==='cli-seg'){curSeg=e.target.value;cliRender();}
          if(e.target.id==='cli-src'){curSrc=e.target.value;cliRender();}
          if(e.target.id==='cli-date'){curDate=+e.target.value;cliRender();}
          if(e.target.id==='cli-consent'){curConsent=e.target.value;cliRender();}
        });
        cliRender();
        /* модалка «Автосегменты» — редактор сегментов Рассылок (добавить / изменить / удалить) */
        var msm=document.createElement('div');msm.className='em';msm.id='m-segset-mail';document.body.appendChild(msm);
        function msRow(s){s=s||{key:'',name:'',metric:'actdays',op:'<=',val:0};
          var mo=MMETRICS.map(function(m){return '<option value="'+m[0]+'"'+(s.metric===m[0]?' selected':'')+'>'+m[1]+'</option>';}).join('');
          var oo=OPS.map(function(o){return '<option value="'+o+'"'+(s.op===o?' selected':'')+'>'+OPLAB[o]+'</option>';}).join('');
          return '<div class="seg-row" data-key="'+(s.key||'')+'" style="display:flex;align-items:center;gap:8px;margin:7px 0">'
            +'<input class="inp sg-name" value="'+s.name+'" placeholder="Название" style="flex:1;min-width:100px;padding:7px 10px;font-size:13px">'
            +'<select class="inp sg-metric" style="width:150px;padding:7px 8px;font-size:13px">'+mo+'</select>'
            +'<select class="inp sg-op" style="width:120px;padding:7px 8px;font-size:13px">'+oo+'</select>'
            +'<input class="inp sg-val" type="number" value="'+s.val+'" style="width:90px;padding:7px 10px;font-size:13px;text-align:right">'
            +'<button class="sg-del" title="Удалить" style="border:0;background:none;color:var(--ink-3);font-size:18px;cursor:pointer;width:22px;flex:0 0 22px">×</button></div>';}
        function msHTML(){return '<div class="em-card" style="width:720px;max-width:94vw"><div class="em-h">Автосегменты · Рассылки<button data-msx="1" style="margin-left:auto;border:0;background:none;font-size:20px;cursor:pointer;color:var(--ink-3)">×</button></div>'
          +'<div class="em-b">'
          +'<div style="font-size:12px;color:var(--ink-3);margin-bottom:8px">Метрики универсальные (подходят любому бизнесу) и подтягиваются по API из CRM «Мои Документы»; как они ложатся на сущности конкретной CRM — задаётся в настройках интеграции. У модуля «Записи» — свои сегменты (события записей). При объединении баз берём максимум активности из обоих источников.</div>'
          +'<div style="display:flex;gap:8px;font-size:11px;color:var(--ink-3);margin-bottom:2px"><span style="flex:1;min-width:100px">Сегмент</span><span style="width:150px">Метрика</span><span style="width:120px">Условие</span><span style="width:90px;text-align:right">Порог</span><span style="width:22px"></span></div>'
          +'<div id="msg-rows">'+SEG.map(msRow).join('')+'</div>'
          +'<button class="bn bn-gh" data-msgadd="1" style="margin-top:6px">＋ Добавить сегмент</button>'
          +'</div>'
          +'<div class="em-f"><button class="bn bn-pri" data-mssave="1">Сохранить</button><button class="bn bn-sec" data-msx="1" style="margin-left:auto">Отмена</button></div></div>';}
        msm.innerHTML=msHTML();
        function openMailSeg(){msm.innerHTML=msHTML();msm.classList.add('open');}
        msm.addEventListener('click',function(e){
          if(e.target===msm||e.target.closest('[data-msx]')){msm.classList.remove('open');return;}
          if(e.target.closest('[data-msgadd]')){var box=document.getElementById('msg-rows');if(box)box.insertAdjacentHTML('beforeend',msRow());return;}
          var del=e.target.closest('.sg-del');if(del){var row=del.closest('.seg-row');if(row)row.remove();return;}
          if(e.target.closest('[data-mssave]')){
            var list=[];
            [].forEach.call(msm.querySelectorAll('#msg-rows .seg-row'),function(row,i){
              var nm=(row.querySelector('.sg-name').value||'').trim();if(!nm)return;
              list.push({key:row.getAttribute('data-key')||('seg'+i),name:nm,metric:row.querySelector('.sg-metric').value,op:row.querySelector('.sg-op').value,val:+row.querySelector('.sg-val').value||0});
            });
            SEG=list; curSeg='all';
            var cc=cp.querySelector('#cli-seg');if(cc)cc.outerHTML=segSel();
            cliRender();
            msm.classList.remove('open');if(typeof mailToast==='function')mailToast('Сегменты сохранены');
          }
        });
      })();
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
        +'.snav.exp .chev{transform:rotate(180deg)}'
        /* мобильный: подменю — нижний «лист» над баром (бар с z=90 перекрывает нижнюю зону) */
        +'@media(max-width:900px){'
        +'.side .subnav.open{position:fixed;left:0;right:0;bottom:0;z-index:85;display:flex;'
        +'background:var(--card);box-shadow:0 -12px 30px rgba(0,0,0,.16);border-radius:16px 16px 0 0;'
        +'padding:12px 10px calc(74px + env(safe-area-inset-bottom,0px));max-height:70vh;overflow:auto;gap:2px}'
        +'.side .subnav a{padding:13px 16px;font-size:14.5px;border-radius:11px}'
        +'.side .subnav .subgrp{padding:10px 16px 4px}'
        +'}';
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
        a.addEventListener('click',function(e){e.preventDefault();if(window.go)go(navP,nav);sub.classList.add('open');nav.classList.add('exp');b.click();[].forEach.call(document.querySelectorAll('.subnav a.on'),function(x){x.classList.remove('on');});a.classList.add('on');});
        sub.appendChild(a);
      });
      nav.insertAdjacentElement('afterend',sub);
      barEl.style.display='none';
      SUBS.push({nav:nav,sub:sub});
    }
    sideSub('rec',bar);
    sideSub('scen',scenSub);

    /* ===== «Отзывы»: раздел v4 встроен в кабинет iframe'ом (embed), левое меню кабинета
       остаётся на месте и раскрывается подменю со страницами Отзывов/Данных ===== */
    (function(){
      var revNav=document.querySelector('.snav[data-p="reviews-ext"]');
      var main=document.querySelector('.main');
      if(!revNav||!main||revNav.__revDone)return; revNav.__revDone=1;
      if(!document.getElementById('rev-embed-css')){
        var css='.main:has(#p-reviews-ext.on){padding:0;max-width:none}'
          +'#rev-frame{display:block;width:100%;height:calc(100vh - 52px);border:0}'
          +'.subnav .subgrp{padding:8px 12px 3px 20px;font-size:10.5px;font-weight:700;letter-spacing:.04em;text-transform:uppercase;color:var(--ink-3)}'
          +'.subnav .emb-chev{position:absolute;right:8px;top:50%;transform:translateY(-50%);width:22px;height:22px;display:inline-flex;align-items:center;justify-content:center;font-size:9px;opacity:.55;border-radius:5px;cursor:pointer;transition:transform .15s,background .12s}'
          +'.subnav .emb-chev:hover{background:rgba(0,0,0,.06);opacity:1}'
          +'.subnav a.emb-parent.open .emb-chev{transform:translateY(-50%) rotate(180deg)}'
          +'@media(max-width:900px){#rev-frame{height:calc(100vh - 52px - 58px)}}';
        var st=document.createElement('style');st.id='rev-embed-css';st.textContent=css;document.head.appendChild(st);
      }
      /* панель с iframe (грузим сразу, embed-режим прячет шапку/сайдбар самого раздела) */
      var pane=document.createElement('div');pane.className='pane';pane.id='p-reviews-ext';
      var frame=document.createElement('iframe');frame.id='rev-frame';frame.title='Отзывы';
      frame.src='prototype_reviews.html?embed=1#mapdata/analytics';
      pane.appendChild(frame);main.appendChild(pane);
      var want='mapdata/analytics';
      frame.addEventListener('load',function(){try{if(want&&frame.contentWindow.DG)frame.contentWindow.DG.go(want);}catch(e){}});
      function revGo(pid){want=pid;
        try{var w=frame.contentWindow;if(w&&w.DG&&w.DG.go){w.DG.go(pid);return;}}catch(e){}
        frame.src='prototype_reviews.html?embed=1#'+pid;
      }
      /* подменю: группы Отзывы / Данные */
      var GROUPS=[
        {t:'',items:[['mapdata/analytics','Аналитика'],['reviews/list','Отзывы'],['','Данные'],['mapdata/card','Филиалы',1],['mapdata/photos','Фото и видео',1],['mapdata/products','Товары и услуги',1],['mapdata/bulk','Массовая загрузка',1],['reviews/notifications','Уведомления'],['reviews/form','Настройки']]}
      ];
      var chev=document.createElement('span');chev.className='chev';chev.textContent='▾';revNav.appendChild(chev);
      var sub=document.createElement('div');sub.className='subnav';var links=[];
      // 3-й уровень: подпункты (it[2]) сворачиваются стрелкой, авто-раскрытие на активном разделе
      function applyKids(p){ p.__kids.forEach(function(k){k.style.display=p.__expanded?'':'none';}); p.classList.toggle('open',!!p.__expanded); }
      function updateTree(){
        links.forEach(function(p){
          if(!p.__kids)return;
          var childActive=p.__kids.some(function(k){return k.classList.contains('on');});
          if(childActive)p.__expanded=true; else if(p.__expanded===undefined)p.__expanded=p.classList.contains('on');
          applyKids(p);
        });
      }
      GROUPS.forEach(function(g){
        if(g.t){var h=document.createElement('div');h.className='subgrp';h.textContent=g.t;sub.appendChild(h);}
        g.items.forEach(function(it){
          var a=document.createElement('a');a.textContent=it[1];a.__child=!!it[2];a.__pid=it[0];
          if(it[2]){a.style.paddingLeft='60px';a.style.fontSize='13px';}
          if(it[0]===want)a.classList.add('on');
          a.addEventListener('click',function(e){e.preventDefault();
            if(window.go)go('reviews-ext',revNav);
            sub.classList.add('open');revNav.classList.add('exp');
            if(a.__kids && !a.__pid){
              /* «Данные» — это группа без своей страницы: раскрываем и выбираем первый подпункт (Филиалы) */
              a.__expanded=true;applyKids(a);
              var first=a.__kids[0];
              links.forEach(function(x){x.classList.remove('on');});first.classList.add('on');
              revGo(first.__pid);
            } else {
              revGo(it[0]);
              links.forEach(function(x){x.classList.remove('on');});a.classList.add('on');
              if(a.__kids){a.__expanded=true;applyKids(a);}
            }
            updateTree();
          });
          links.push(a);sub.appendChild(a);
        });
      });
      // связать родителей с их подпунктами + кликабельная стрелка
      links.forEach(function(a,idx){
        if(a.__child)return;
        var kids=[]; for(var j=idx+1;j<links.length&&links[j].__child;j++)kids.push(links[j]);
        if(kids.length){a.__kids=kids;a.classList.add('emb-parent');a.style.position='relative';
          var ch=document.createElement('span');ch.className='emb-chev';ch.textContent='▾';
          ch.addEventListener('click',function(e){e.preventDefault();e.stopPropagation();a.__expanded=!a.__expanded;applyKids(a);});
          a.appendChild(ch);
        }
      });
      updateTree();
      revNav.insertAdjacentElement('afterend',sub);
      SUBS.push({nav:revNav,sub:sub});
    })();

    /* ===== Раздел «Виджеты»: отдельный пункт меню, грузит prototype_widgets.html в iframe.
       Собран по образцу Отзывов — встраиваемые на сайт клиента виджеты (отзывы, мессенджеры). ===== */
    (function(){
      var refNav=document.querySelector('.snav[data-p="reviews-ext"]');
      var main=document.querySelector('.main');
      if(!refNav||!main||document.querySelector('.snav[data-p="widgets-ext"]'))return;
      /* пункт меню клонируем с Отзывов, меняем id, иконку и подпись */
      var wNav=refNav.cloneNode(true);
      wNav.setAttribute('data-p','widgets-ext');
      wNav.className='snav';wNav.__revDone=0;
      wNav.setAttribute('onclick',"go('widgets-ext',this)");
      wNav.innerHTML='<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><path d="M17.5 14v7M14 17.5h7"/></svg>Виджеты';
      /* вставляем после подменю Отзывов, чтобы кнопка не разрывала пару «пункт + его подменю» */
      var revSub=refNav.nextElementSibling;
      (revSub&&revSub.classList.contains('subnav')?revSub:refNav).insertAdjacentElement('afterend',wNav);

      var st=document.createElement('style');
      st.textContent='.main:has(#p-widgets-ext.on){padding:0;max-width:none}'
        +'#wg-frame{display:block;width:100%;height:calc(100vh - 52px);border:0}'
        +'@media(max-width:900px){#wg-frame{height:calc(100vh - 52px - 58px)}}';
      document.head.appendChild(st);

      var pane=document.createElement('div');pane.className='pane';pane.id='p-widgets-ext';
      var frame=document.createElement('iframe');frame.id='wg-frame';frame.title='Виджеты';
      var DEF='widgets/reviews';
      frame.src='prototype_widgets.html?embed=1#'+DEF;
      pane.appendChild(frame);main.appendChild(pane);
      var want=DEF;
      frame.addEventListener('load',function(){try{if(want&&frame.contentWindow.DG)frame.contentWindow.DG.go(want);}catch(e){}});
      function wGo(pid){want=pid;
        try{var w=frame.contentWindow;if(w&&w.DG&&w.DG.go){w.DG.go(pid);return;}}catch(e){}
        frame.src='prototype_widgets.html?embed=1#'+pid;
      }
      var ITEMS=[['widgets/reviews','Виджет отзывов'],['widgets/messengers','Виджет мессенджеров']];
      var chev=document.createElement('span');chev.className='chev';chev.textContent='▾';wNav.appendChild(chev);
      var sub=document.createElement('div');sub.className='subnav';var links=[];
      ITEMS.forEach(function(it){
        var a=document.createElement('a');a.textContent=it[1];a.__pid=it[0];
        if(it[0]===want)a.classList.add('on');
        a.addEventListener('click',function(e){e.preventDefault();
          if(window.go)go('widgets-ext',wNav);
          sub.classList.add('open');wNav.classList.add('exp');
          wGo(it[0]);
          links.forEach(function(x){x.classList.remove('on');});a.classList.add('on');
        });
        links.push(a);sub.appendChild(a);
      });
      wNav.insertAdjacentElement('afterend',sub);
      SUBS.push({nav:wNav,sub:sub});
    })();

    /* ===== Раздел «AI Диалоги»: отдельный пункт меню, грузит prototype_dialogs.html в iframe.
       Анализ переписок менеджеров: дашборд, отчёты, лента диалогов с подсказками. ===== */
    (function(){
      var refNav=document.querySelector('.snav[data-p="widgets-ext"]') || document.querySelector('.snav[data-p="reviews-ext"]');
      var main=document.querySelector('.main');
      if(!refNav||!main||document.querySelector('.snav[data-p="dialogs-ext"]'))return;
      var dNav=refNav.cloneNode(true);
      dNav.setAttribute('data-p','dialogs-ext');
      dNav.className='snav';dNav.__revDone=0;
      dNav.setAttribute('onclick',"go('dialogs-ext',this)");
      dNav.innerHTML='<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 11.5a8.4 8.4 0 0 1-8.5 8.5 8.6 8.6 0 0 1-4-1L3 20l1-5a8.4 8.4 0 0 1-1-4 8.5 8.5 0 0 1 17 0z"/></svg>AI Диалоги';
      /* вставляем после подменю Виджетов, чтобы кнопка не разрывала пару «пункт + его подменю» */
      var wSub=refNav.nextElementSibling;
      (wSub&&wSub.classList.contains('subnav')?wSub:refNav).insertAdjacentElement('afterend',dNav);

      var st=document.createElement('style');
      st.textContent='.main:has(#p-dialogs-ext.on){padding:0;max-width:none}'
        +'#dlg-frame{display:block;width:100%;height:calc(100vh - 52px);border:0}'
        +'@media(max-width:900px){#dlg-frame{height:calc(100vh - 52px - 58px)}}';
      document.head.appendChild(st);

      var pane=document.createElement('div');pane.className='pane';pane.id='p-dialogs-ext';
      var frame=document.createElement('iframe');frame.id='dlg-frame';frame.title='AI Диалоги';
      var DEF='dialogs/feed';
      frame.src='prototype_dialogs.html?embed=1#'+DEF;
      pane.appendChild(frame);main.appendChild(pane);
      var want=DEF;
      frame.addEventListener('load',function(){try{if(want&&frame.contentWindow.DG)frame.contentWindow.DG.go(want);}catch(e){}});
      function dGo(pid){want=pid;
        try{var w=frame.contentWindow;if(w&&w.DG&&w.DG.go){w.DG.go(pid);return;}}catch(e){}
        frame.src='prototype_dialogs.html?embed=1#'+pid;
      }
      var ITEMS=[['dialogs/feed','Диалоги'],['dialogs/dashboard','Дашборд'],['dialogs/managers','Менеджеры'],['dialogs/directions','Направления']];
      var chev=document.createElement('span');chev.className='chev';chev.textContent='▾';dNav.appendChild(chev);
      var sub=document.createElement('div');sub.className='subnav';var links=[];
      ITEMS.forEach(function(it){
        var a=document.createElement('a');a.textContent=it[1];a.__pid=it[0];
        if(it[0]===want)a.classList.add('on');
        a.addEventListener('click',function(e){e.preventDefault();
          if(window.go)go('dialogs-ext',dNav);
          sub.classList.add('open');dNav.classList.add('exp');
          dGo(it[0]);
          links.forEach(function(x){x.classList.remove('on');});a.classList.add('on');
        });
        links.push(a);sub.appendChild(a);
      });
      dNav.insertAdjacentElement('afterend',sub);
      SUBS.push({nav:dNav,sub:sub});
    })();

    /* один обработчик: клик по пункту меню раскрывает его подменю и сворачивает остальные */
    var side=document.querySelector('.side');
    if(side&&!side.__subHook){side.__subHook=1;side.addEventListener('click',function(e){var n=e.target.closest('.snav');if(!n)return;
      var en=SUBS.filter(function(x){return x.nav===n;})[0];if(!en)return; /* пункт без подменю — ничего не сворачиваем */
      var willOpen=!en.sub.classList.contains('open');   /* клик по пункту с подменю = переключение */
      en.sub.classList.toggle('open',willOpen);en.nav.classList.toggle('exp',willOpen);
    });}
    /* по умолчанию все подменю свёрнуты */
    SUBS.forEach(function(en){en.sub.classList.remove('open');en.nav.classList.remove('exp');});
    /* мобильный: выбор пункта подменю закрывает «лист», чтобы вернуться к контенту */
    if(side&&!side.__subClose){side.__subClose=1;side.addEventListener('click',function(e){
      if(e.target.closest('.subnav a') && window.matchMedia('(max-width:900px)').matches){
        SUBS.forEach(function(en){en.sub.classList.remove('open');en.nav.classList.remove('exp');});
      }
    });}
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
        +'<div style="margin-top:14px"><button class="bn bn-pri" onclick="(window.parent!==window&&window.parent.svSwitch)?window.parent.svSwitch(\'site\'):0">Открыть виджет</button></div>'
      +'</div>';
  }
  
