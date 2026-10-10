/* ===== v18: Дашборд из активных модулей (интерактивный, без иконок) + Настройки вкладками ===== */
(function(){
  /* ---------- ДАШБОРД ---------- */
  var dash=document.getElementById('p-dash');
  if(dash){
    var period=30;
    var DM=[
      {id:'rec',name:'AI Запись',pane:'rec'},
      {id:'scen',name:'AI Рассылки',pane:'scen'},
      {id:'pay',name:'AI Оплата',pane:'pay'},
      {id:'cli',name:'AI Клиенты',pane:'cli'},
      {id:'dialog',name:'AI Диалоги',pane:'dialog'},
      {id:'calls',name:'AI Звонки',pane:'calls'},
      {id:'reviews',name:'AI Отзывы',pane:'reviews'}
    ];
    function active(id){var sw=document.querySelector('.mod-card[data-mod="'+id+'"] .mod-sw');return sw?sw.classList.contains('on'):false;}
    function f(base){var k=period===7?0.25:period===90?2.95:1;return Math.round(base*k);}
    function num(n){return n.toLocaleString('ru-RU');}
    function kpi(label,val,sub,pane){return '<div class="stat" data-gpane="'+pane+'" style="cursor:pointer"><div class="n">'+label+'</div><div class="v">'+val+'</div><div class="s">'+(sub||'')+'</div></div>';}
    function secHead(title,sub,pane){return '<div style="display:flex;align-items:baseline;gap:10px;margin:22px 0 10px"><div style="font-size:16px;font-weight:800">'+title+'</div><div style="font-size:12px;color:var(--ink-3)">'+sub+'</div><span class="dlink" data-gpane="'+pane+'" style="margin-left:auto;font-size:12px;color:var(--brand-600);cursor:pointer;font-weight:600">Открыть раздел →</span></div>';}
    var bars=[42,30,55,38,70,22,16,48,34,58,40,66,30,24];
    function chartHTML(){var mx=Math.max.apply(0,bars);return '<div class="card"><div class="card-t">Отправки по дням</div><div class="card-s">за 2 недели</div><div class="bars">'+bars.map(function(v){return '<div class="bar" style="height:'+Math.round(v/mx*130)+'px"></div>';}).join('')+'</div><div class="bars-lbl">'+['Пн','Вт','Ср','Чт','Пт','Сб','Вс','Пн','Вт','Ср','Чт','Пт','Сб','Вс'].map(function(d){return '<span>'+d+'</span>';}).join('')+'</div></div>';}
    function funnelHTML(){var rows=[['Отправлено',f(8420),100],['Доставлено',f(7830),93],['Ответы',f(4380),52],['Результат',f(1420),17]];return '<div class="card"><div class="card-t">Воронка рассылок</div><div class="card-s">от отправки до результата</div><div class="funnel">'+rows.map(function(r,i){return '<div class="fn"><div class="fl">'+r[0]+'</div><div class="ft"><span style="width:'+r[2]+'%'+(i===3?';background:var(--good)':'')+'"></span></div><div class="fv">'+num(r[1])+'<span class="fp">'+r[2]+'%</span></div></div>';}).join('')+'</div></div>';}
    function modSection(id){
      if(id==='rec')return secHead('AI Запись','записи, выручка, загрузка','rec')
        +'<div class="stats" style="margin-bottom:0">'+kpi('Записей за период',num(f(142)),'лиды и заявки','rec')+kpi('Выручка',num(f(284600))+' ₽','по оплаченным','rec')+kpi('Заполняемость','78%','мест в событиях','rec')+kpi('Новые клиенты',num(f(36)),'из виджета и чатов','cli')+'</div>';
      if(id==='scen')return secHead('AI Рассылки','сообщения и конверсия','scen')
        +'<div class="stats" style="margin-bottom:0">'+kpi('Сообщений отправлено',num(f(8420)),'по всем каналам','scen')+kpi('Доставляемость','93%','Макс 71% · TG 29%','scen')+kpi('Ответы','52%',num(f(4380))+' ответов','scen')+kpi('Активных рассылок','5','работают автономно','scen')+'</div>'
        +'<div class="grid2" style="margin-top:12px">'+chartHTML()+funnelHTML()+'</div>';
      if(id==='pay')return secHead('AI Оплата','онлайн-платежи и возвраты','pay')
        +'<div class="stats" style="margin-bottom:0">'+kpi('Платежей',num(f(142)),'онлайн и на месте','pay')+kpi('Оборот',num(f(284600))+' ₽','зачислено','pay')+kpi('Средний чек',num(2004)+' ₽','по оплаченным','pay')+kpi('Возвратов',num(f(3)),num(f(5400))+' ₽','pay')+'</div>';
      if(id==='cli')return secHead('AI Клиенты','база и сегменты','cli')
        +'<div class="stats" style="margin-bottom:0">'+kpi('Всего клиентов',num(f(482)),'по всем каналам','cli')+kpi('Новые за период',num(f(36)),'из виджета и чатов','cli')+kpi('С абонементом',num(f(118)),'активные пакеты','cli')+kpi('Спящие',num(f(44)),'нет визитов 60+ дней','cli')+'</div>';
      if(id==='dialog')return secHead('AI Диалоги','переписка в одном окне','dialog')
        +'<div class="stats" style="margin-bottom:0">'+kpi('Диалогов',num(f(1240)),'Макс · TG · WA','dialog')+kpi('Среднее время ответа','7 мин','SLA соблюдён','dialog')+kpi('В работе',num(f(18)),'открытые линии','dialog')+kpi('Решено ботом','64%','без оператора','dialog')+'</div>';
      if(id==='calls')return secHead('AI Звонки','телефония и аналитика','calls')
        +'<div class="stats" style="margin-bottom:0">'+kpi('Звонков',num(f(320)),'входящие и исходящие','calls')+kpi('Пропущено',num(f(12)),'→ задача менеджеру','calls')+kpi('Конверсия в запись','22%','звонок → событие','calls')+kpi('Средняя оценка ИИ','4,6','по скрипту разговора','calls')+'</div>';
      if(id==='reviews')return secHead('AI Отзывы','сбор и перехват негатива','reviews')
        +'<div class="stats" style="margin-bottom:0">'+kpi('Запросов отзыва',num(f(1842)),'после визита','reviews')+kpi('Собрано отзывов',num(f(311)),'на площадках','reviews')+kpi('Конверсия','16,9%','запрос → отзыв','reviews')+kpi('Средний рейтинг','4,8 ★','динамика +0,2','reviews')+'</div>';
      return '';
    }
    function modRow(id){
      var d={rec:['AI Запись','Виджет на сайте',num(f(142))+' записей','78% загрузка'],
             scen:['AI Рассылки','Макс · TG · WA',num(f(6420))+' сообщений','8,2%'],
             pay:['AI Оплата','ЮKassa · СБП',num(f(142))+' платежей','99,1% успешных'],
             cli:['AI Клиенты','Единая база',num(f(482))+' клиентов','24% с абонементом'],
             dialog:['AI Диалоги','Макс · TG · WA',num(f(1240))+' диалогов','SLA 7 мин'],
             calls:['AI Звонки','SIP-телефония',num(f(320))+' звонков','22%'],
             reviews:['AI Отзывы','Яндекс · 2ГИС',num(f(1842))+' запросов','16,9%']}[id];
      return '<tr data-gpane="'+id+'" style="cursor:pointer"><td class="td-n">'+d[0]+'</td><td style="color:var(--ink-2)">'+d[1]+'</td><td>'+d[2]+'</td><td style="font-weight:700;color:var(--good)">'+d[3]+'</td><td><span class="dg-st st-ok">Активен</span></td></tr>';
    }
    function render(){
      var on=DM.filter(function(m){return active(m.id);});
      if(!on.length)on=[DM[0]];
      var html='<div class="page-head"><div><div class="h1">Дашборд</div><div class="sub">Сводка по активным модулям за период · '+on.map(function(m){return m.name;}).join(' · ')+'</div></div>'
        +'<div class="vtoggle">'+[7,30,90].map(function(p){return '<button class="'+(period===p?'on':'')+'" data-dp="'+p+'">'+p+' дней</button>';}).join('')+'</div></div>';
      on.forEach(function(m){html+=modSection(m.id);});
      html+='<div class="card" style="margin-top:22px"><div class="card-t">Модули</div><div class="card-s">активность по подключённым продуктам — нажмите строку, чтобы открыть</div>'
        +'<table class="dgtable"><thead><tr><th>Модуль</th><th>Каналы</th><th>Объём за период</th><th>Конверсия</th><th>Статус</th></tr></thead><tbody>'
        +on.map(function(m){return modRow(m.id);}).join('')+'</tbody></table></div>';
      dash.innerHTML=html;
    }
    dash.addEventListener('click',function(e){
      var p=e.target.closest('[data-dp]');if(p){period=+p.getAttribute('data-dp');render();return;}
      var g=e.target.closest('[data-gpane]');if(g){var pane=g.getAttribute('data-gpane');var nv=document.querySelector('.snav[data-p="'+pane+'"]');if(nv&&nv.style.display!=='none'&&window.go){go(pane,nv);}return;}
    });
    render();
    if(window.go&&!window.__dashHook){var _go=window.go;window.go=function(p,el){_go(p,el);if(p==='dash')render();};window.__dashHook=1;}
  }

  /* ---------- НАСТРОЙКИ: вкладки Профиль / Пользователи / Ресурсы ---------- */
  var sp=document.getElementById('p-set');
  if(sp&&!sp.__tabbed){
    sp.__tabbed=1;
    var head=sp.querySelector('.page-head');
    var sub=head&&head.querySelector('.sub');if(sub)sub.textContent='Профиль компании, пользователи и ресурсы';
    [].slice.call(sp.children).forEach(function(n){if(n!==head)n.parentNode.removeChild(n);});
    var emp=document.getElementById('p-emp');if(emp)emp.style.display='none';
    var empNav=[].slice.call(document.querySelectorAll('.snav')).filter(function(b){return /Сотрудники/.test(b.textContent)&&b.getAttribute('data-p')!=='set';})[0];
    if(empNav)empNav.style.display='none';
    var fin='width:100%;padding:11px 13px;border:1px solid var(--line);border-radius:11px;font:inherit;font-size:14px;background:var(--card-2)';
    function field(l,v){return '<div style="margin-bottom:12px"><label class="fl2">'+l+'</label><input value="'+v+'" style="'+fin+'"></div>';}
    function self(l,opts){return '<div style="margin-bottom:12px"><label class="fl2">'+l+'</label><select style="'+fin+'">'+opts.map(function(o){return '<option>'+o+'</option>';}).join('')+'</select></div>';}

    /* ---- Профиль ---- */
    var prof='<div class="grid2">'
      +'<div class="card"><div class="card-t">Компания</div><div class="card-s">данные проекта — подставляются в рассылки и виджет</div>'
        +field('Название','Волейбольная школа SunVolley')
        +field('Сфера','Спортивная школа · аренда кортов')
        +'<div class="row2b">'+'<div>'+self('Город',['Москва','Санкт-Петербург','Казань'])+'</div><div>'+self('Часовой пояс',['UTC+3 · Москва','UTC+5 · Екатеринбург','UTC+7 · Новосибирск'])+'</div></div>'
        +field('Сайт','sunvolley.ru')
      +'</div>'
      +'<div class="card"><div class="card-t">Личный профиль</div><div class="card-s">вход по телефону через бота Макс или Telegram</div>'
        +field('Имя','Денис Тимофеев')
        +field('Телефон','+7 985 ··· 44 55')
        +field('Email','denis4341@gmail.com')
        +'<div class="row2b"><div>'+self('Язык интерфейса',['Русский','English'])+'</div><div>'+self('Роль',['Владелец','Администратор'])+'</div></div>'
      +'</div></div>'
      +'<div class="card"><div class="card-t">Подписка и баланс</div><div class="card-s">оплата по подключённым модулям</div>'
        +'<div class="stats" style="margin-bottom:0"><div class="stat"><div class="n">Тариф</div><div class="v" style="font-size:19px">Бизнес</div><div class="s">до 10 пользователей</div></div>'
        +'<div class="stat"><div class="n">Баланс</div><div class="v" style="font-size:19px">12 450 ₽</div><div class="s">хватит на ~28 дней</div></div>'
        +'<div class="stat"><div class="n">Активных модулей</div><div class="v" style="font-size:19px">2 из 5</div><div class="s">Запись · Рассылки</div></div>'
        +'<div class="stat"><div class="n">Следующее списание</div><div class="v" style="font-size:19px">1 ноября</div><div class="s">автооплата включена</div></div></div>'
      +'</div>'
      +'<div style="margin-top:4px"><button class="bn bn-pri">Сохранить изменения</button></div>';

    /* ---- Пользователи (команда + сотрудники + доступы) ---- */
    var USERS=[
      ['Денис Тимофеев','Владелец','Все разделы','Макс','cc-max','st-ok','—'],
      ['Елена Волкова','Администратор','Записи, клиенты, оплаты, рассылки','Telegram','cc-tg','st-ok','—'],
      ['Мартынов Илья','Тренер','Своё расписание и клиенты','Макс','cc-max','st-ok','Классика, Пляжка'],
      ['Орлова Мария','Тренер','Своё расписание и клиенты','Telegram','cc-tg','st-ok','Детские группы'],
      ['Петров Сергей','Тренер','Своё расписание и клиенты','Макс','cc-max','st-ok','Группы, набор'],
      ['Ольга Смирнова','Администратор','Записи, клиенты','—','','st-wait','приглашение отправлено']
    ];
    var ROLES=[['Владелец','полный доступ, биллинг, удаление данных'],['Администратор','записи, клиенты, оплаты, рассылки, отчёты'],['Тренер','только своё расписание и свои клиенты']];
    var users='<div class="card"><div class="card-t">Роли и доступ</div><div class="card-s">что видит и меняет пользователь. Вход — по телефону через бота Макс или Telegram.</div>'
      +'<div class="grid2" style="gap:12px">'+ROLES.map(function(r){return '<div style="border:1px solid var(--line);border-radius:10px;padding:12px 14px"><div style="font-weight:700">'+r[0]+'</div><div style="font-size:12px;color:var(--ink-3);margin-top:4px">'+r[1]+'</div></div>';}).join('')+'</div></div>'
      +'<div class="card"><div style="display:flex;align-items:center;gap:10px;margin-bottom:6px"><div class="card-t" style="margin:0">Пользователи и сотрудники</div><button class="bn bn-pri" style="margin-left:auto;padding:7px 12px">＋ Пригласить</button></div><div class="card-s">владельцы, администраторы и тренеры — в одном списке</div>'
      +'<table class="dgtable"><thead><tr><th>Пользователь</th><th>Роль</th><th>Доступ</th><th>Услуги</th><th>Вход</th><th>Статус</th></tr></thead><tbody>'
      +USERS.map(function(u){return '<tr><td><span class="miniav" style="background:'+(/Тренер/.test(u[1])?'#7c3aed':'#1d5bd4')+'">'+u[0][0]+'</span><b>'+u[0]+'</b></td><td>'+u[1]+'</td><td style="color:var(--ink-2)">'+u[2]+'</td><td style="color:var(--ink-2)">'+u[6]+'</td><td>'+(u[4]?'<span class="dg-chip '+u[4]+'">'+u[3]+'</span>':'—')+'</td><td><span class="dg-st '+u[5]+'">'+(u[5]==='st-ok'?'Активен':'Приглашён')+'</span></td></tr>';}).join('')
      +'</tbody></table></div>';

    /* ---- Ресурсы + статистика ---- */
    var RES=[
      ['Корт Мякинино','Корт',82,118,212400,'st-ok'],
      ['Зал большой','Зал',64,92,138000,'st-ok'],
      ['Пляжка','Площадка',47,68,74800,'st-ok'],
      ['Корт №2','Корт',0,0,0,'st-wait']
    ];
    var res='<div class="card"><div style="display:flex;align-items:center;gap:10px;margin-bottom:6px"><div class="card-t" style="margin:0">Ресурсы</div><button class="bn bn-pri" style="margin-left:auto;padding:7px 12px">＋ Добавить ресурс</button></div><div class="card-s">площадки, залы и корты — используются в записи и расписании событий</div>'
      +'<table class="dgtable"><thead><tr><th>Ресурс</th><th>Тип</th><th>Загрузка</th><th>Часов занято / 30 дн</th><th>Выручка / 30 дн</th><th>Статус</th></tr></thead><tbody>'
      +RES.map(function(x){return '<tr><td><span class="miniav" style="background:#6b40e6">'+x[0][0]+'</span><b>'+x[0]+'</b></td><td>'+x[1]+'</td><td style="min-width:120px"><div style="display:flex;align-items:center;gap:8px"><div class="prog" style="flex:1;margin:0"><i style="width:'+x[2]+'%"></i></div><span style="font-size:12px;font-weight:600">'+x[2]+'%</span></div></td><td style="font-weight:600">'+x[3]+' ч</td><td style="font-weight:600;font-variant-numeric:tabular-nums">'+x[4].toLocaleString('ru-RU')+' ₽</td><td><span class="dg-st '+x[5]+'">'+(x[5]==='st-ok'?'Активен':'Черновик')+'</span></td></tr>';}).join('')
      +'</tbody></table></div>'
      +'<div class="stats" style="margin-top:4px"><div class="stat"><div class="n">Средняя загрузка</div><div class="v" style="font-size:19px">64%</div><div class="s">по активным ресурсам</div></div>'
      +'<div class="stat"><div class="n">Часов занято</div><div class="v" style="font-size:19px">278 ч</div><div class="s">за 30 дней</div></div>'
      +'<div class="stat"><div class="n">Выручка с ресурсов</div><div class="v" style="font-size:19px">425 200 ₽</div><div class="s">за 30 дней</div></div>'
      +'<div class="stat"><div class="n">Простой</div><div class="v" style="font-size:19px">36%</div><div class="s">потенциал для записи</div></div></div>';

    (function(){var s=document.createElement('style');s.textContent='.stpane{display:none}.stpane.on{display:block}';document.head.appendChild(s);})();
    function mkSec(k,on,html){var d=document.createElement('div');d.className='stpane'+(on?' on':'');d.setAttribute('data-stabpane',k);d.innerHTML=html;return d;}
    var bar=document.createElement('div');bar.className='subtabs';bar.style.marginTop='4px';
    bar.innerHTML=[['prof','Профиль'],['users','Пользователи'],['res','Ресурсы']].map(function(t,i){return '<button class="subtab'+(i===0?' on':'')+'" data-stab="'+t[0]+'">'+t[1]+'</button>';}).join('');
    if(head&&head.nextSibling)sp.insertBefore(bar,head.nextSibling);else sp.appendChild(bar);
    sp.appendChild(mkSec('prof',true,prof));sp.appendChild(mkSec('users',false,users));sp.appendChild(mkSec('res',false,res));
    bar.addEventListener('click',function(e){var b=e.target.closest('[data-stab]');if(!b)return;var k=b.getAttribute('data-stab');bar.querySelectorAll('.subtab').forEach(function(x){x.classList.toggle('on',x===b);});sp.querySelectorAll('[data-stabpane]').forEach(function(x){x.classList.toggle('on',x.getAttribute('data-stabpane')===k);});});
  }
})();
