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

  function banner(txt,target,label){return '<div class="lens-banner">🔗 <b>Общая база платформы.</b> <span>'+txt+'</span><a data-golink="'+target+'">'+label+' →</a></div>';}

  function renderCli(el){
    var C=window.__DG_CLIENTS||[], TG=window.__DG_CTAGC||{};
    var rows=C.map(function(c,i){return {c:c,i:i};}).filter(function(o){return o.c[7]!=='lead';});
    var near=['Сегодня 18:00','Завтра 10:30','Ср 19:00','Пт 12:00'];
    var t='<table class="dgtable"><thead><tr><th>Клиент</th><th>Канал</th><th>Записей</th><th>Категория</th><th>Ближайшая запись</th></tr></thead><tbody>'
      +rows.map(function(o){var c=o.c;var n=((o.i*7)%4)+1;return '<tr style="cursor:pointer"><td><span class="miniav" style="background:#1d5bd4">'+c[0][0]+'</span><b>'+c[0]+'</b><div style="font-size:12px;color:var(--ink-3);margin-left:36px">'+c[1]+'</div></td><td><span class="dg-chip '+c[2]+'">'+c[3]+'</span></td><td style="font-weight:600">'+n+'</td><td><span class="tag" style="background:'+(TG[c[5]]||'#e5e7eb;color:#374151')+'">'+c[5]+'</span></td><td style="color:var(--ink-2)">'+near[o.i%4]+'</td></tr>';}).join('')
      +'</tbody></table>';
    el.innerHTML=banner('Показаны клиенты с записями. Карточки, сегменты и лояльность — одна база на все модули.','cli','Полная база клиентов')
      +'<div class="card">'+t+'</div>';
  }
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
      return '<div class="svcrow" style="align-items:flex-start">'
        +'<span style="min-width:0"><b style="cursor:pointer" data-svcedit="'+i+'">'+s[0]+'</b>'
          +'<div class="svc-pub-link" style="display:none;font-size:12px;color:var(--brand);margin-top:4px">🔗 sunvolley.ru/book/'+s[2]+' '
            +'<button class="svc-copy" onclick="var b=this;navigator.clipboard&&navigator.clipboard.writeText(\'sunvolley.ru/book/'+s[2]+'\');b.textContent=\'скопировано ✓\';setTimeout(function(){b.textContent=\'копировать\';},1500)" style="border:0;background:none;color:var(--brand);cursor:pointer;font:inherit;font-size:12px;text-decoration:underline">копировать</button>'
          +'</div>'
        +'</span>'
        +'<span style="margin-left:auto;display:flex;align-items:center;gap:14px">'
          +'<label style="display:flex;align-items:center;gap:7px;font-size:12px;color:var(--ink-3);cursor:pointer;white-space:nowrap"><span class="sw2" onclick="var on=this.classList.toggle(\'on\');this.closest(\'.svcrow\').querySelector(\'.svc-pub-link\').style.display=on?\'block\':\'none\'"></span>Показать на сайте</label>'
          +'<span class="svc-p" style="min-width:110px;text-align:right">'+s[1]+'</span>'
          +'<button class="svc-gear" data-svcedit="'+i+'" title="Настроить услугу" style="border:0;background:none;cursor:pointer;color:var(--ink-3);font-size:16px;line-height:1;padding:2px">⚙</button>'
        +'</span>'
      +'</div>';
    }
    el.innerHTML='<div class="card"><div class="card-t" style="margin-bottom:2px">Услуги и цены</div><div class="card-s" style="margin-bottom:8px">Нажмите на услугу, чтобы настроить цену, длительность, места и другие параметры. Включите «Показать на сайте» — появится прямая ссылка для записи именно на эту категорию.</div>'
      +SV.map(svcRow).join('')
      +'<div style="margin-top:12px"><a data-svcedit="new" style="font-size:13px;color:var(--brand);cursor:pointer">＋ Добавить услугу</a></div></div>';
    ensureSvcModal();
  }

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
        +'<label class="ckl" style="margin:0"><input type="checkbox" id="svc-f-site"> Показать на сайте</label>'
      +'</div>'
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
      sched.hidden=v!=='sched';cli.hidden=v!=='cli';team.hidden=v!=='team';serv.hidden=v!=='serv';});
  }
  if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',function(){setTimeout(build,30);});
  else setTimeout(build,30);
})();
</script>
