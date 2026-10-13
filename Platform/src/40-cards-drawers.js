  /* ===== карточки Клиента и Сотрудника ===== */
  var cardCss=''
    +'.dwtabs{display:flex;gap:2px;border-bottom:1px solid var(--line);padding:0 14px;overflow:auto}'
    +'.dwtab{border:0;background:none;font:inherit;font-size:12.5px;font-weight:600;color:var(--ink-3);padding:11px 9px;border-bottom:2px solid transparent;cursor:pointer;white-space:nowrap}'
    +'.dwtab.on{color:var(--brand);border-bottom-color:var(--brand)}'
    +'.statg{display:grid;grid-template-columns:1fr 1fr;gap:10px;margin:2px 0 16px}'
    +'.statc{border:1px solid var(--line);border-radius:10px;padding:10px 12px}'
    +'.statc .l{font-size:11px;color:var(--ink-3)}.statc .n{font-size:17px;font-weight:800;margin-top:2px}'
    +'.vrow{display:flex;justify-content:space-between;gap:8px;padding:11px 0;border-bottom:1px solid var(--line);font-size:13px}'
    +'.vrow:last-child{border-bottom:0}.vrow .vs{color:var(--ink-3);font-size:12px}'
    +'.bub{max-width:82%;padding:8px 11px;border-radius:11px;font-size:13px;margin-bottom:8px;line-height:1.4}'
    +'.bub.in{background:#f0f1f5;color:var(--ink)}.bub.out{background:#eff4ff;color:#1a52be;margin-left:auto}'
    +'.prog{height:8px;background:#f0f1f5;border-radius:5px;overflow:hidden;margin-top:6px}.prog i{display:block;height:100%;background:var(--brand);border-radius:5px}'
    +'.svc{display:flex;justify-content:space-between;padding:10px 0;border-bottom:1px solid var(--line);font-size:13px}'
    +'.wkh{display:flex;justify-content:space-between;padding:8px 0;border-bottom:1px solid var(--line);font-size:13px}';
  var cs=document.createElement('style');cs.textContent=cardCss;document.head.appendChild(cs);

  function chClass(t){return /макс/i.test(t)?'cc-max':/tele/i.test(t)?'cc-tg':/whats/i.test(t)?'cc-wa':'cc-max';}
  function drawer(id){var d=document.createElement('div');d.className='dw';d.id=id;d.innerHTML='<div class="dw-panel"></div>';document.body.appendChild(d);d.addEventListener('click',function(e){if(e.target===d||e.target.closest('[data-cx]'))d.classList.remove('open');});return d;}

  /* ----- Клиент ----- */
  var cd=drawer('dw-client'), cliTab='over', cliCur=null;
  var CTABS=[['over','Обзор'],['hist','История'],['subs','Абонементы'],['bills','Счета'],['chat','Чат']];
  cd.addEventListener('click',function(e){
    var t=e.target.closest('[data-ct]');if(t){cliTab=t.getAttribute('data-ct');renderCli();return;}
    if(e.target.closest('[data-book]'))openBookPicker();
  });

  /* ---- записать клиента в событие ---- */
  var bm=drawer('dw-book');
  bm.addEventListener('click',function(e){
    var r=e.target.closest('[data-bev]');
    if(r){var ev=EVENTS.filter(function(x){return x.id===r.getAttribute('data-bev');})[0];
      if(ev){ev.clients.push({name:cliCur[0],phone:cliCur[1],pay:'wait',came:false});regrid();
        bm.querySelector('.dw-panel').innerHTML='<div class="dw-b" style="text-align:center;padding-top:60px"><div style="font-size:40px">✓</div><div style="font-weight:700;margin:10px 0 4px">'+cliCur[0]+' записан</div><div style="font-size:13px;color:var(--ink-3)">'+ev.title+' · '+ev.t+'</div></div>';
        setTimeout(function(){bm.classList.remove('open');},1300);}
    }
  });
  function openBookPicker(){
    var free=EVENTS.filter(function(e){return e.date>=iso(TODAY)&&e.clients.length<e.cap;}).sort(function(a,b){return (a.date+a.t)<(b.date+b.t)?-1:1;});
    var st=function(s){return (STAFF.filter(function(x){return x.id===s;})[0]||{}).n||'';};
    var dl=function(d){var x=new Date(d+'T00:00:00');return x.getDate()+' '+MON[x.getMonth()];};
    bm.querySelector('.dw-panel').innerHTML='<div class="dw-h"><div><div style="font-weight:700">Записать в событие</div><div style="font-size:12px;color:var(--ink-3)">'+cliCur[0]+'</div></div><button class="dw-x" data-cx="1" style="margin-left:auto">×</button></div>'
      +'<div class="dw-b">'+(free.length?free.map(function(e){return '<div class="bk-opt" data-bev="'+e.id+'"><span class="ic">'+e.t.slice(0,2)+'</span><div><div class="t">'+e.title+'</div><div class="d">'+dl(e.date)+' · '+e.t+' · '+st(e.s)+' · свободно '+(e.cap-e.clients.length)+'</div></div></div>';}).join(''):'<div style="color:var(--ink-3);font-size:13px;padding:20px 0;text-align:center">Нет событий со свободными местами</div>')+'</div>';
    bm.classList.add('open');
  }
  function num(n){return n.toLocaleString('ru-RU');}
  function renderCli(){
    var c=cliCur, sold=c[4], visits=Math.max(1,Math.round(sold/1300)), avg=Math.round(sold/visits);
    var body;
    if(cliTab==='over')body='<div class="statg">'
        +'<div class="statc"><div class="l">Всего визитов</div><div class="n">'+visits+'</div></div>'
        +'<div class="statc"><div class="l">Продано</div><div class="n">'+num(sold)+' ₽</div></div>'
        +'<div class="statc"><div class="l">Средний чек</div><div class="n">'+num(avg)+' ₽</div></div>'
        +'<div class="statc"><div class="l">Не пришёл</div><div class="n">2</div></div></div>'
        +'<div class="kv"><span>Категория</span><b>'+c[5]+'</b></div>'
        +'<div class="kv"><span>Абонемент / лояльность</span><b>'+c[6]+'</b></div>'
        +'<div class="kv"><span>Баланс</span><b>0 ₽</b></div>'
        +'<div class="kv"><span>Последний визит</span><b>01.10 · 20:00</b></div>';
    else if(cliTab==='hist')body=[['01.10','Классическая тренировка','Мартынов','1 200 ₽','paid'],['24.09','Аренда корта','Корт Мякинино','1 800 ₽','paid'],['18.09','Детская группа','Орлова','900 ₽','paid'],['10.09','Пляжный волейбол','Пляжка','1 000 ₽','wait']].map(function(v){return '<div class="vrow"><div><div>'+v[1]+'</div><div class="vs">'+v[0]+' · '+v[2]+'</div></div><div style="text-align:right"><div style="font-weight:600">'+v[3]+'</div><div><span class="dg-st '+(v[4]==='paid'?'st-ok':'st-wait')+'">'+(v[4]==='paid'?'Оплачено':'Ждёт')+'</span></div></div></div>';}).join('');
    else if(cliTab==='subs')body='<div class="card" style="margin-bottom:12px"><div style="font-weight:700">'+(c[6]!=='—'?c[6]:'Абонемент · 12 из 24')+'</div><div style="font-size:12px;color:var(--ink-3);margin:4px 0">действует до 10.10.2026</div><div class="prog"><i style="width:50%"></i></div></div>'
        +'<div class="card"><div style="font-weight:700">Карта лояльности</div><div style="font-size:12px;color:var(--ink-3);margin-top:4px">накопительная · баланс 1 359 ₽</div></div>';
    else if(cliTab==='bills')body=[['01.10','Тренировка','1 200 ₽','ЮKassa','paid'],['24.09','Аренда корта','1 800 ₽','СБП','paid'],['10.09','Пляжка','1 000 ₽','ЮKassa','wait']].map(function(v){return '<div class="vrow"><div><div>'+v[1]+'</div><div class="vs">'+v[0]+' · '+v[3]+'</div></div><div style="text-align:right"><div style="font-weight:600">'+v[2]+'</div><div><span class="dg-st '+(v[4]==='paid'?'st-ok':'st-wait')+'">'+(v[4]==='paid'?'Проведён':'Ждёт')+'</span></div></div></div>';}).join('');
    else body='<div class="bub in">Здравствуйте! Подтвердите запись на завтра 19:00.</div><div class="bub out">Да, буду 👍</div><div class="bub in">Записал. До встречи!</div><div style="margin-top:12px;display:flex;gap:8px"><input placeholder="Сообщение в '+c[3]+'…" style="flex:1;padding:9px 11px;border:1px solid var(--line-strong,#d1d5db);border-radius:9px;font:inherit;font-size:13px"><button class="bn bn-pri">→</button></div>';
    cd.querySelector('.dw-panel').innerHTML='<div class="dw-h"><span class="av">'+(c[0][0])+'</span><div><div style="font-weight:700">'+c[0]+'</div><div style="font-size:12px;color:var(--ink-3)">'+c[1]+' · <span class="dg-chip '+c[2]+'">'+c[3]+'</span></div></div><button class="dw-x" data-cx="1">×</button></div>'
      +'<div class="dwtabs">'+CTABS.map(function(t){return '<button class="dwtab '+(cliTab===t[0]?'on':'')+'" data-ct="'+t[0]+'">'+t[1]+'</button>';}).join('')+'</div>'
      +'<div class="dw-b">'+body+'</div>'
      +'<div class="dw-f"><button class="bn bn-pri" data-book="1">Записать в событие</button><button class="bn bn-sec">Сообщение</button><button class="bn bn-gh" style="margin-left:auto">Профиль</button></div>';
  }
  function openClientCard(c){cliCur=c;cliTab='over';renderCli();cd.classList.add('open');}
  document.getElementById('p-cli').addEventListener('click',function(e){
    var ch=e.target.closest('[data-seg]');
    if(ch){cliSeg=ch.getAttribute('data-seg');var tb=document.getElementById('cli-tbl');if(tb)tb.innerHTML=cliTableHTML();var cc=document.getElementById('cli-chips');if(cc)cc.innerHTML=cliChips();return;}
    var sh=e.target.closest('[data-sort]');
    if(sh){var k=sh.getAttribute('data-sort');if(cliSortKey===k){cliSortDir=-cliSortDir;}else{cliSortKey=k;cliSortDir=-1;}var tbs=document.getElementById('cli-tbl');if(tbs)tbs.innerHTML=cliTableHTML();return;}
    var tr=e.target.closest('tbody tr[data-ci]');if(!tr)return;var i=+tr.getAttribute('data-ci');if(CLIENTS[i])openClientCard(CLIENTS[i]);
  });
  (function(){var s=document.createElement('style');s.textContent='.segchip{display:inline-block;font-size:12px;font-weight:600;color:var(--ink-2);border:1px solid var(--line);background:var(--card);border-radius:20px;padding:5px 11px;cursor:pointer}.segchip:hover{border-color:#bcd3f7}.segchip.on{background:var(--brand-050);border-color:#bcd3f7;color:var(--brand-600)}.segchip b{font-weight:800}';document.head.appendChild(s);})();

  /* ----- Сотрудник ----- */
  var sd=drawer('dw-staff'), empTab='prof', empCur=null;
  var ETABS=[['prof','Профиль'],['svc','Услуги'],['sched','Расписание'],['sal','Зарплата'],['acc','Доступ']];
  sd.addEventListener('click',function(e){var t=e.target.closest('[data-st]');if(t){empTab=t.getAttribute('data-st');renderEmp();}});
  function renderEmp(){
    var x=empCur, body, ch=x[5]?'<span class="dg-chip '+x[5]+'">'+(x[5]==='cc-max'?'Макс':'Telegram')+'</span>':'—';
    if(empTab==='prof')body='<div class="kv"><span>Роль</span><b>'+x[1]+'</b></div>'
        +'<div class="kv"><span>Телефон</span><b>+7 999 ···-45-67</b></div>'
        +'<div class="kv"><span>Вход в кабинет</span><b>'+ch+'</b></div>'
        +'<div class="kv"><span>Статус</span><b><span class="dg-st '+x[6]+'">'+(x[6]==='st-ok'?'Активен':'Приглашён')+'</span></b></div>'
        +'<div class="kv"><span>Загрузка / нед.</span><b>'+x[3]+' ч</b></div>';
    else if(empTab==='svc')body=(x[2]==='—'?['—']:x[2].split(',')).map(function(sv,i){return sv.trim()==='—'?'<div style="color:var(--ink-3);font-size:13px">Услуги не назначены</div>':'<div class="svc"><div>'+sv.trim()+'</div><div style="color:var(--ink-2)">'+[1200,1000,900][i%3]+' ₽ · 60 мин</div></div>';}).join('');
    else if(empTab==='sched')body=['Пн','Вт','Ср','Чт','Пт','Сб','Вс'].map(function(d,i){return '<div class="wkh"><div>'+d+'</div><div style="color:var(--ink-2)">'+(i<5?'10:00 — 20:00':i===5?'10:00 — 16:00':'выходной')+'</div></div>';}).join('');
    else if(empTab==='sal')body='<div class="statg"><div class="statc"><div class="l">Схема</div><div class="n" style="font-size:14px">'+x[4]+'</div></div><div class="statc"><div class="l">Начислено за месяц</div><div class="n">84 300 ₽</div></div><div class="statc"><div class="l">Проведено тренировок</div><div class="n">52</div></div><div class="statc"><div class="l">К выплате</div><div class="n" style="color:#16a34a">41 150 ₽</div></div></div><div class="card-s">расчёт по услугам: оклад + % c проведённых занятий. Сверка по журналу.</div>';
    else body='<div class="kv"><span>Роль доступа</span><b>'+(x[1]==='Администратор'?'Администратор':'Тренер')+'</b></div><div class="kv"><span>Разделы</span><b>'+(x[1]==='Администратор'?'Записи, Оплаты, Клиенты':'Записи, свои клиенты')+'</b></div><div class="kv"><span>Вход</span><b>'+ch+' (по телефону)</b></div><div style="margin-top:12px"><a style="font-size:13px;color:var(--brand)">Открыть матрицу прав →</a></div>';
    sd.querySelector('.dw-panel').innerHTML='<div class="dw-h"><span class="av" style="background:#7c3aed;color:#fff">'+initials(x[0])+'</span><div><div style="font-weight:700">'+x[0]+'</div><div style="font-size:12px;color:var(--ink-3)">'+x[1]+'</div></div><button class="dw-x" data-cx="1">×</button></div>'
      +'<div class="dwtabs">'+ETABS.map(function(t){return '<button class="dwtab '+(empTab===t[0]?'on':'')+'" data-st="'+t[0]+'">'+t[1]+'</button>';}).join('')+'</div>'
      +'<div class="dw-b">'+body+'</div>'
      +'<div class="dw-f"><button class="bn bn-pri">Сохранить</button><button class="bn bn-sec">Расписание</button></div>';
  }
  function openStaffCard(x){empCur=x;empTab='prof';renderEmp();sd.classList.add('open');}
  document.getElementById('p-emp').addEventListener('click',function(e){var tr=e.target.closest('tbody tr');if(!tr)return;var i=Array.prototype.indexOf.call(tr.parentNode.children,tr);if(EMP[i])openStaffCard(EMP[i]);});
