<script>
/* ===== v20: Записи — подвкладки. Расписание/Услуги — собственность модуля; Клиенты/Команда — ЛИНЗЫ на общую базу платформы ===== */
(function(){
  var css=''
   +'.recsubtabs{display:flex;gap:4px;border-bottom:1px solid var(--line);margin:4px 0 18px}'
   +'.recsubtab{padding:9px 14px;font-size:13.5px;font-weight:600;color:var(--ink-3);cursor:pointer;border:0;background:none;border-bottom:2px solid transparent;margin-bottom:-1px;font-family:inherit}'
   +'.recsubtab.on{color:var(--brand-600);border-bottom-color:var(--brand)}'
   +'.lens-banner{display:flex;align-items:center;gap:8px;flex-wrap:wrap;background:var(--brand-050);border:1px solid #cfe0fb;border-radius:10px;padding:10px 13px;font-size:12.5px;color:var(--ink-2);margin-bottom:14px}'
   +'.lens-banner b{color:var(--brand-600)}'
   +'.lens-banner a{color:var(--brand);font-weight:600;margin-left:auto;cursor:pointer;text-decoration:none;white-space:nowrap}'
   +'.svcrow{display:flex;justify-content:space-between;align-items:center;padding:11px 2px;border-bottom:1px solid var(--line);font-size:13px}'
   +'.svcrow:last-child{border-bottom:0}.svcrow b{color:var(--ink)}.svcrow .svc-p{font-weight:700;font-variant-numeric:tabular-nums}';
  var st=document.createElement('style');st.textContent=css;document.head.appendChild(st);

  function banner(txt,target,label){return '<div class="lens-banner"><b>Общая база платформы.</b> <span>'+txt+'</span><a data-golink="'+target+'">'+label+' →</a></div>';}

  function renderCli(el){
    /* только клиенты, записанные в выбранном периоде расписания (фильтр времени блока «Записи») */
    var bc=(window.__DG_bookedClients?window.__DG_bookedClients():[]);
    var lbl=(window.__DG_rangeLabel?window.__DG_rangeLabel():'');
    var body=bc.length?bc.map(function(c){
      return '<tr style="cursor:pointer"><td><span class="miniav" style="background:#1d5bd4">'+(c.name[0]||'?')+'</span><b>'+c.name+'</b></td>'
        +'<td style="color:var(--ink-3)">'+(c.phone||'')+'</td>'
        +'<td style="font-weight:600">'+c.n+'</td>'
        +'<td style="color:var(--ink-2)">'+c.when+'</td>'
        +'<td style="color:var(--ink-3)">'+c.service+'</td>'
        +'<td><span class="dg-st" style="background:'+(c.pay==='paid'?'#eaf7ee;color:#16a34a':'#fff7e6;color:#b45309')+'">'+(c.pay==='paid'?'Оплачено':'Ожидает')+'</span></td></tr>';
    }).join(''):'<tr><td colspan="6" style="text-align:center;color:var(--ink-3);padding:22px">В выбранном периоде записей нет</td></tr>';
    var t='<table class="dgtable"><thead><tr><th>Клиент</th><th>Телефон</th><th>Записей</th><th>Ближайшая</th><th>Услуга</th><th>Оплата</th></tr></thead><tbody>'+body+'</tbody></table>';
    el.innerHTML=banner('Показаны только клиенты, записанные в выбранном периоде расписания'+(lbl?' ('+lbl+')':'')+'. Период меняется фильтром День/Неделя/Месяц во вкладке «Расписание». Полная база — отдельно.','cli','Полная база клиентов')
      +'<div class="card">'+t+'</div>';
  }
  window.__DG_cliRefresh=function(){var el=document.getElementById('recsub-cli');if(el&&!el.hidden)renderCli(el);};
  function renderTeam(el){
    var E=window.__DG_EMP||[];
    var rows=E.filter(function(x){return x[2]&&x[2]!=='—';});
    var t='<table class="dgtable"><thead><tr><th>Сотрудник</th><th>Роль</th><th>Услуги</th><th>Загрузка/нед.</th></tr></thead><tbody>'
      +rows.map(function(x){return '<tr><td><span class="miniav" style="background:#7c3aed">'+x[0][0]+'</span><b>'+x[0]+'</b></td><td>'+x[1]+'</td><td style="color:var(--ink-2)">'+x[2]+'</td><td style="font-weight:600">'+x[3]+' ч</td></tr>';}).join('')
      +'</tbody></table>';
    el.innerHTML=banner('Показаны сотрудники, которые ведут запись. Доступы, роли и расчёт ЗП — в общей команде.','set','Команда в Настройках')
      +'<div class="card">'+t+'</div>';
  }
  function renderServ(el){
    var SV=[['Классическая тренировка','1 500 ₽ / чел','trenirovka'],['Пляжный волейбол','900 ₽ / чел','beach'],['Аренда корта','2 400 ₽ / час','arenda'],['Детская группа','700 ₽ / чел','kids'],['Группа · набор','1 100 ₽ / чел','nabor'],['Кэмп / выезд','от 14 000 ₽','camp']];
    function svcRow(s,i){
      return '<div class="svcrow">'
        +'<span style="min-width:0"><b style="cursor:pointer" data-svcedit="'+i+'">'+s[0]+'</b></span>'
        +'<span style="margin-left:auto;display:flex;align-items:center;gap:14px">'
          +'<span class="svc-p" style="min-width:110px;text-align:right">'+s[1]+'</span>'
          +'<button class="svc-gear" data-svcedit="'+i+'" title="Настроить услугу" style="border:0;background:none;cursor:pointer;color:var(--ink-3);font-size:16px;line-height:1;padding:2px">⚙</button>'
        +'</span>'
      +'</div>';
    }
    el.innerHTML='<div class="page-head"><div><div class="h1">Услуги</div><div class="sub">Категории записи, цены и параметры. Ресурсы и расписание доступности.</div></div></div>'
      +'<div class="card"><div class="card-t" style="margin-bottom:2px">Услуги и цены</div><div class="card-s" style="margin-bottom:8px">Нажмите на услугу, чтобы настроить цену, длительность, места и другие параметры. «Показать на сайте» включается в настройках услуги — там же появится прямая ссылка для записи на эту категорию.</div>'
      +SV.map(svcRow).join('')
      +'<div style="margin-top:12px"><a data-svcedit="new" style="font-size:13px;color:var(--brand);cursor:pointer">＋ Добавить услугу</a></div></div>'
      +resCard();
    ensureSvcModal();ensureResModal();
  }

  /* ===== Ресурсы: корты/залы/тренеры как бронируемые ресурсы, связаны с календарём записей ===== */
  var ALL_SVC=['Аренда корта','Классическая тренировка','Пляжный волейбол','Детская группа','Группа · набор','Кэмп / выезд'];
  var TYPEBY={корт:'Корт',зал:'Зал',площадка:'Площадка',выезд:'Выезд',тренер:'Тренер'};
  /* конфиг по ресурсу (id из календаря): какие услуги можно бронировать */
  var RESCFG={court:['Аренда корта','Классическая тренировка','Пляжный волейбол'],hall:['Классическая тренировка','Группа · набор'],beach:['Пляжный волейбол','Аренда корта']};
  function resList(){return (window.__DG_RES||[]);}
  function resCard(){
    var R=resList();
    function row(r){var cnt=(window.__DG_resEvents?window.__DG_resEvents(r.id).length:0);var svc=RESCFG[r.id]||[];
      return '<div class="svcrow"><span style="min-width:0"><b style="cursor:pointer" data-resedit="'+r.id+'">'+r.n+'</b>'
        +'<div style="font-size:12px;color:var(--ink-3);margin-top:2px">'+(TYPEBY[r.r]||r.r)+' · услуг: '+svc.length+' · в расписании: '+cnt+' броней</div></span>'
        +'<span style="margin-left:auto;display:flex;align-items:center;gap:12px">'
          +'<a data-resshow="'+r.id+'" style="font-size:12px;color:var(--brand);cursor:pointer;white-space:nowrap">Открыть в расписании →</a>'
          +'<button class="svc-gear" data-resedit="'+r.id+'" title="Настроить ресурс" style="border:0;background:none;cursor:pointer;color:var(--ink-3);font-size:16px;line-height:1;padding:2px">⚙</button></span></div>';}
    return '<div class="card" style="margin-top:14px"><div class="card-t" style="margin-bottom:2px">Ресурсы — корты, залы, оборудование</div>'
      +'<div class="card-s" style="margin-bottom:8px">Настройте ресурс один раз: график по дням недели и тарифы по времени. Привязанные услуги занимают его время автоматически — запись на тренировку или аренду сразу закрывает слот в расписании для других. «Открыть в расписании» фильтрует календарь по этому ресурсу.</div>'
      +(R.length?R.map(row).join(''):'<div style="color:var(--ink-3);font-size:13px;padding:10px 2px">Ресурсы появятся из календаря записей.</div>')
      +'<div style="margin-top:12px"><a data-resedit="new" style="font-size:13px;color:var(--brand);cursor:pointer">＋ Добавить ресурс</a></div></div>';
  }
  var DAYS=[['пн','Понедельник',1],['вт','Вторник',1],['ср','Среда',1],['чт','Четверг',1],['пт','Пятница',1],['сб','Суббота',0],['вс','Воскресенье',0]];
  var tfin='padding:8px 9px;border:1px solid var(--line);border-radius:7px;font:inherit;font-size:13px;background:var(--card-2)';
  function dayRow(d){var on=d[2];var f=on?'09:00':'08:00',t=on?'22:00':'23:00';
    return '<div style="display:flex;align-items:center;gap:10px;padding:6px 0;border-bottom:1px solid var(--line)">'
      +'<label class="ckl" style="margin:0;min-width:140px"><input type="checkbox"'+(on?' checked':'')+'> '+d[1]+'</label>'
      +'<input type="time" value="'+f+'" style="'+tfin+'"><span style="color:var(--ink-3)">–</span><input type="time" value="'+t+'" style="'+tfin+'"></div>';}
  function tariffRow(cond,from,to,price){
    return '<div class="res-tariff" style="display:flex;align-items:center;gap:8px;margin-bottom:8px">'
      +'<input class="t-cond" value="'+cond+'" placeholder="Будни / Выходные" style="'+tfin+';flex:1;min-width:0">'
      +'<input class="t-from" type="time" value="'+from+'" style="'+tfin+';width:92px">'
      +'<span style="color:var(--ink-3)">–</span>'
      +'<input class="t-to" type="time" value="'+to+'" style="'+tfin+';width:92px">'
      +'<input class="t-price" value="'+price+'" placeholder="₽/ч" style="'+tfin+';width:90px;text-align:right">'
      +'<button type="button" data-tardel="1" title="Удалить" style="border:0;background:none;color:var(--ink-3);cursor:pointer;font-size:17px;line-height:1">×</button></div>';}
  function ensureResModal(){
    if(document.getElementById('m-resedit'))return;
    var fin='width:100%;padding:10px;border:1px solid var(--line);border-radius:9px;font:inherit;font-size:13px;background:var(--card-2)';
    var m=document.createElement('div');m.className='modal-bg';m.id='m-resedit';
    m.innerHTML='<div class="modal" style="width:720px;max-width:100%;max-height:88vh;overflow:auto"><span class="modal-x" data-resclose="1">×</span>'
      +'<h3 id="res-ttl">Настройка ресурса</h3><div class="ms">Ресурс бронируется по времени (корт, зал, тренер). Доступность строится автоматически из графика и записей в календаре.</div>'
      +'<div class="row2b"><div><label class="fl2">Название</label><input id="res-f-name" style="'+fin+'"></div>'
        +'<div><label class="fl2">Тип</label><select id="res-f-type" style="'+fin+'">'+['Корт','Зал','Площадка','Тренер','Оборудование','Выезд'].map(function(o){return '<option>'+o+'</option>';}).join('')+'</select></div></div>'
      +'<label class="fl2" style="margin-top:16px;display:block">График работы по дням</label>'
      +'<div class="card-s" style="margin:2px 0 6px">Снимите галочку — выходной. Время задаёт границы, внутри которых ресурс доступен для записи.</div>'
      +'<div>'+DAYS.map(dayRow).join('')+'</div>'
      +'<label class="fl2" style="margin-top:16px;display:block">Тарифы по времени</label>'
      +'<div class="card-s" style="margin:2px 0 8px">Разные цены для будней/выходных и дневных/вечерних часов. Применяются к аренде и услугам без своей цены.</div>'
      +'<div id="res-tariffs">'+tariffRow('Будни · день','09:00','17:00','1 800')+tariffRow('Будни · вечер','17:00','22:00','2 400')+tariffRow('Выходные','08:00','23:00','2 800')+'</div>'
      +'<div style="margin-top:2px"><a data-taradd="1" style="font-size:12px;color:var(--brand);cursor:pointer">＋ Добавить тариф</a></div>'
      +'<label class="fl2" style="margin-top:16px;display:block">Услуги внутри ресурса</label>'
      +'<div class="card-s" style="margin:2px 0 8px">Отметьте, что можно бронировать на ресурсе. Любая запись на эти услуги автоматически занимает его время.</div>'
      +'<div id="res-f-svc" style="display:flex;flex-direction:column;gap:8px">'+ALL_SVC.map(function(x){return '<label class="ckl" style="margin:0"><input type="checkbox" value="'+x+'"> '+x+'</label>';}).join('')+'</div>'
      +'<div id="res-upcoming-wrap" style="margin-top:16px"><label class="fl2" style="display:block">Ближайшие брони из расписания</label><div id="res-upcoming" style="margin-top:6px"></div></div>'
      +'<div style="display:flex;gap:10px;margin-top:18px"><button class="bn bn-pri" data-resclose="1" style="flex:1">Сохранить</button><button class="bn bn-gh" data-resshow-cur="1">Открыть в расписании</button></div>'
      +'</div>';
    document.body.appendChild(m);
    m.addEventListener('click',function(e){
      if(e.target.closest('[data-taradd]')){e.preventDefault();document.getElementById('res-tariffs').insertAdjacentHTML('beforeend',tariffRow('','09:00','17:00',''));return;}
      var td=e.target.closest('[data-tardel]');if(td){td.closest('.res-tariff').remove();return;}
      if(e.target.closest('[data-resshow-cur]')){e.preventDefault();m.classList.remove('open');if(m.__rid&&m.__rid!=='new'&&window.__DG_showRes)window.__DG_showRes(m.__rid);return;}
      if(e.target===m||e.target.closest('[data-resclose]'))m.classList.remove('open');
    });
  }
  function openResEdit(id){
    ensureResModal();
    var isNew=(id==='new');var r=isNew?null:(resList().filter(function(x){return x.id===id;})[0]);
    var m=document.getElementById('m-resedit');m.__rid=id;
    document.getElementById('res-ttl').textContent=isNew?'Новый ресурс':(r?r.n:'Ресурс');
    document.getElementById('res-f-name').value=r?r.n:'';
    document.getElementById('res-f-type').value=r?(TYPEBY[r.r]||'Корт'):'Корт';
    var svc=(r&&RESCFG[r.id])||[];
    [].forEach.call(document.querySelectorAll('#res-f-svc input'),function(c){c.checked=svc.indexOf(c.value)>-1;});
    var up=document.getElementById('res-upcoming');
    var evs=(!isNew&&window.__DG_resEvents)?window.__DG_resEvents(id):[];
    document.getElementById('res-upcoming-wrap').style.display=isNew?'none':'block';
    up.innerHTML=evs.length?('<div style="border:1px solid var(--line);border-radius:9px;overflow:hidden">'+evs.slice(0,6).map(function(e){return '<div style="display:flex;justify-content:space-between;gap:10px;padding:8px 11px;border-bottom:1px solid var(--line);font-size:13px"><span>'+e.when+' · '+e.title+'</span><span style="color:var(--ink-3)">'+e.cap+'</span></div>';}).join('')+'</div>'):'<div style="color:var(--ink-3);font-size:13px">Пока нет записей на этот ресурс.</div>';
    m.classList.add('open');
  }
  document.addEventListener('click',function(e){var b=e.target.closest('[data-resedit]');if(b){e.preventDefault();openResEdit(b.getAttribute('data-resedit'));return;}
    var sh=e.target.closest('[data-resshow]');if(sh){e.preventDefault();if(window.__DG_showRes)window.__DG_showRes(sh.getAttribute('data-resshow'));}});

  /* ===== модалка редактирования услуги (единый шаблон параметров для любой категории) ===== */
  var SVC_CUR=null;
  function ensureSvcModal(){
    if(document.getElementById('m-svcedit'))return;
    var fin='width:100%;padding:10px;border:1px solid var(--line);border-radius:9px;font:inherit;font-size:13px;background:var(--card-2)';
    var m=document.createElement('div');m.className='modal-bg';m.id='m-svcedit';
    m.innerHTML='<div class="modal"><span class="modal-x" data-svcclose="1">×</span>'
      +'<h3 id="svc-ttl">Настройка услуги</h3><div class="ms">Параметры записи на эту категорию.</div>'
      +'<label class="fl2">Название</label><input id="svc-f-name" style="'+fin+'">'
      +'<div class="row2b" style="margin-top:12px"><div><label class="fl2">Цена</label><input id="svc-f-price" placeholder="напр. 1 500 ₽ / чел" style="'+fin+'"></div>'
        +'<div><label class="fl2">Длительность</label><input id="svc-f-dur" placeholder="напр. 90 мин" style="'+fin+'"></div></div>'
      +'<div class="row2b" style="margin-top:12px"><div><label class="fl2">Мест на слот</label><input id="svc-f-cap" type="number" placeholder="напр. 12" style="'+fin+'"></div>'
        +'<div><label class="fl2">Предоплата / бронь</label><input id="svc-f-prepay" placeholder="напр. 30%" style="'+fin+'"></div></div>'
      +'<div style="margin-top:14px;display:flex;flex-direction:column;gap:9px">'
        +'<label class="ckl" style="margin:0"><input type="checkbox" id="svc-f-abon"> Доступно по абонементу</label>'
        +'<label class="ckl" style="margin:0"><input type="checkbox" id="svc-f-online" checked> Онлайн-оплата при записи</label>'
        +'<label class="ckl" style="margin:0"><input type="checkbox" id="svc-f-site" onchange="document.getElementById(\'svc-pub\').style.display=this.checked?\'block\':\'none\'"> Показать на сайте</label>'
      +'</div>'
      +'<div id="svc-pub" style="display:none;font-size:12px;color:var(--brand);margin-top:10px">🔗 <span id="svc-pub-url">sunvolley.ru/book/</span> '
        +'<button type="button" onclick="var b=this;navigator.clipboard&&navigator.clipboard.writeText(document.getElementById(\'svc-pub-url\').textContent);b.textContent=\'скопировано ✓\';setTimeout(function(){b.textContent=\'копировать\';},1500)" style="border:0;background:none;color:var(--brand);cursor:pointer;font:inherit;font-size:12px;text-decoration:underline">копировать</button></div>'
      +'<div style="margin-top:12px"><label class="fl2">Описание</label><textarea id="svc-f-desc" placeholder="Что входит, условия, что взять с собой" style="'+fin+';min-height:72px"></textarea></div>'
      +'<div style="display:flex;gap:10px;margin-top:18px"><button class="bn bn-pri" data-svcclose="1" style="flex:1">Сохранить</button><button class="bn bn-gh" data-svcclose="1">Отмена</button></div>'
      +'</div>';
    document.body.appendChild(m);
    m.addEventListener('click',function(e){if(e.target===m||e.target.closest('[data-svcclose]'))m.classList.remove('open');});
  }
  function openSvcEdit(idx){
    ensureSvcModal();
    var SV=[['Классическая тренировка','1 500 ₽ / чел','trenirovka'],['Пляжный волейбол','900 ₽ / чел','beach'],['Аренда корта','2 400 ₽ / час','arenda'],['Детская группа','700 ₽ / чел','kids'],['Группа · набор','1 100 ₽ / чел','nabor'],['Кэмп / выезд','от 14 000 ₽','camp']];
    var isNew=(idx==='new');var s=isNew?['', '', '']:(SV[+idx]||['','','']);
    document.getElementById('svc-ttl').textContent=isNew?'Новая услуга':s[0];
    document.getElementById('svc-f-name').value=s[0];
    document.getElementById('svc-f-price').value=s[1];
    document.getElementById('svc-f-dur').value='';
    document.getElementById('svc-f-cap').value='';
    document.getElementById('svc-f-prepay').value='';
    document.getElementById('svc-f-desc').value='';
    document.getElementById('svc-f-site').checked=false;
    document.getElementById('svc-pub-url').textContent='sunvolley.ru/book/'+(s[2]||'new');
    document.getElementById('svc-pub').style.display='none';
    document.getElementById('m-svcedit').classList.add('open');
  }
  document.addEventListener('click',function(e){var b=e.target.closest('[data-svcedit]');if(!b)return;e.preventDefault();openSvcEdit(b.getAttribute('data-svcedit'));});

  document.addEventListener('click',function(e){var a=e.target.closest('[data-golink]');if(!a)return;e.preventDefault();var p=a.getAttribute('data-golink');var nav=document.querySelector('.snav[data-p="'+p+'"]');if(window.go)window.go(p,nav);});

  function build(){
    var rec=document.getElementById('p-rec'); if(!rec||rec.__subt)return; rec.__subt=1;
    var head=rec.querySelector('.page-head');
    var sched=document.createElement('div'); sched.id='recsub-sched';
    [].slice.call(rec.children).forEach(function(k){ if(k!==head) sched.appendChild(k); });
    var bar=document.createElement('div'); bar.className='recsubtabs';
    var TABS=[['sched','Расписание'],['cli','Клиенты'],['team','Команда'],['serv','Услуги']];
    bar.innerHTML=TABS.map(function(t,i){return '<button class="recsubtab'+(i===0?' on':'')+'" data-rst="'+t[0]+'">'+t[1]+'</button>';}).join('');
    if(head){head.insertAdjacentElement('afterend',bar);}else{rec.insertBefore(bar,rec.firstChild);}
    bar.insertAdjacentElement('afterend',sched);
    var cli=document.createElement('div');cli.id='recsub-cli';cli.hidden=true;
    var team=document.createElement('div');team.id='recsub-team';team.hidden=true;
    var serv=document.createElement('div');serv.id='recsub-serv';serv.hidden=true;
    rec.appendChild(cli);rec.appendChild(team);rec.appendChild(serv);
    renderCli(cli);renderTeam(team);renderServ(serv);
    bar.addEventListener('click',function(e){var b=e.target.closest('[data-rst]');if(!b)return;
      [].forEach.call(bar.children,function(x){x.classList.remove('on');});b.classList.add('on');
      var v=b.getAttribute('data-rst');
      sched.hidden=v!=='sched';cli.hidden=v!=='cli';team.hidden=v!=='team';serv.hidden=v!=='serv';
      if(v==='cli')renderCli(cli);if(v==='serv')renderServ(serv);});
  }
  if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',function(){setTimeout(build,30);});
  else setTimeout(build,30);
})();
</script>
