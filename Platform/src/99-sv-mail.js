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
  /* объединённая лента: ручные рассылки (mailIdx → MAIL) + автосценарии (история отправок) */
  var MFEED=[
    {t:'Ручная',name:'Знакомство с мастером',scen:'—',chans:['Макс','TG'],date:'08.10 10:00',ago:7,sent:412,deliv:402,conv:19,status:'done',mailIdx:0},
    {t:'Ручная',name:'Акции октября',scen:'—',chans:['Макс','TG'],date:'сегодня',ago:0,sent:64,deliv:60,conv:8,status:'run',mailIdx:1},
    {t:'Ручная',name:'Клиентский день 05.10',scen:'—',chans:['Макс'],date:'05.10 12:00',ago:10,sent:0,deliv:0,conv:0,status:'sched',mailIdx:2},
    {t:'Ручная',name:'−20% на аренду кортов',scen:'—',chans:['Макс','WA'],date:'03.10 15:30',ago:12,sent:1121,deliv:1080,conv:11,status:'err',mailIdx:5},
    {t:'Авто',name:'Напоминание о тренировке',scen:'Напоминание о тренировке',chans:['Макс','TG'],date:'07.10 14:20',ago:8,sent:248,deliv:241,conv:79,status:'done'},
    {t:'Авто',name:'Запрос отзыва после визита',scen:'Запрос отзыва после визита',chans:['Макс','TG','WA'],date:'07.10 09:00',ago:8,sent:172,deliv:166,conv:57,status:'done'},
    {t:'Авто',name:'Окончание абонемента',scen:'Окончание абонемента',chans:['Макс','TG'],date:'06.10 12:10',ago:9,sent:36,deliv:34,conv:39,status:'done'},
    {t:'Авто',name:'Брошенная запись',scen:'Брошенная запись',chans:['Макс'],date:'05.10 20:00',ago:10,sent:19,deliv:18,conv:63,status:'done'},
    {t:'Авто',name:'Реактивация клиента',scen:'Реактивация клиента',chans:['Макс','TG'],date:'05.10 10:00',ago:10,sent:108,deliv:101,conv:20,status:'done'}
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
  function mailMetrics(rows){
    var sent=rows.reduce(function(a,r){return a+(r.sent||0);},0);
    var deliv=rows.reduce(function(a,r){return a+(r.deliv||0);},0);
    var cr=rows.filter(function(r){return r.sent>0;});
    var conv=cr.length?Math.round(cr.reduce(function(a,r){return a+r.conv;},0)/cr.length):0;
    function tile(v,l){return '<div style="flex:1;min-width:120px;border:1px solid var(--line);border-radius:12px;padding:12px 14px;background:var(--card-2)"><div style="font-size:20px;font-weight:800">'+v+'</div><div style="font-size:12px;color:var(--ink-3);margin-top:2px">'+l+'</div></div>';}
    return tile(sent.toLocaleString('ru-RU'),'Отправлено')+tile(deliv.toLocaleString('ru-RU'),'Доставлено')+tile(conv+'%','Средняя конверсия')+tile(rows.length,'Рассылок');
  }
  function feedStatus(r){var s=MST[r.status]||MST.done;return '<span class="dg-st" style="background:'+s[2]+';color:'+s[1]+'">'+s[0]+'</span>';}
  function mailRowsHTML(rows){
    if(!rows.length)return '<tr><td colspan="7" style="color:var(--ink-3);padding:18px;text-align:center">Нет рассылок по выбранным фильтрам</td></tr>';
    return rows.map(function(r){
      var nameCell=r.mailIdx!=null?'<b style="cursor:pointer" data-mailedit="'+r.mailIdx+'">'+r.name+'</b>':'<b>'+r.name+'</b>';
      var typeChip='<span style="font-size:11px;font-weight:700;border-radius:6px;padding:2px 7px;'+(r.t==='Авто'?'background:#eef3fe;color:#1f6fe0':'background:#f0f1f5;color:#6b7280')+'">'+r.t+'</span>';
      var act=r.mailIdx!=null?'<a data-mailprev="'+r.mailIdx+'" style="color:var(--brand);cursor:pointer;margin-right:10px">Предпросмотр</a><a data-mailedit="'+r.mailIdx+'" style="color:var(--brand);cursor:pointer">Изменить</a>':'<span style="color:var(--ink-3);font-size:12px">по сценарию</span>';
      return '<tr><td>'+nameCell+(r.scen!=='—'?'<div style="font-size:12px;color:var(--ink-3)">'+r.scen+'</div>':'')+'</td>'
        +'<td>'+typeChip+'</td>'
        +'<td style="white-space:nowrap">'+r.chans.map(chCh).join('')+'</td>'
        +'<td style="color:var(--ink-3);white-space:nowrap">'+r.date+'</td>'
        +'<td style="white-space:nowrap">'+(r.sent||0).toLocaleString('ru-RU')+' / '+(r.deliv||0).toLocaleString('ru-RU')+'</td>'
        +'<td style="white-space:nowrap">'+feedStatus(r)+(r.sent>0?' <span style="font-size:12px;color:var(--ink-3)">'+r.conv+'%</span>':'')+'</td>'
        +'<td style="white-space:nowrap">'+act+'</td></tr>';
    }).join('');
  }
  function mailFilter(){
    var ty=(document.getElementById('mf-type')||{}).value||'Все';
    var sc=(document.getElementById('mf-scen')||{}).value||'Все';
    var pl=(document.getElementById('mf-plat')||{}).value||'Все';
    var dt=(document.getElementById('mf-date')||{}).value||'Всё время';
    var platMap={'Макс':'Макс','Telegram':'TG','WhatsApp':'WA'};
    var maxAgo=dt==='Сегодня'?0:dt==='7 дней'?7:dt==='30 дней'?30:9999;
    return MFEED.filter(function(r){
      if(ty!=='Все'&&r.t!==ty)return false;
      if(sc!=='Все'&&r.scen!==sc)return false;
      if(pl!=='Все'&&r.chans.indexOf(platMap[pl])<0)return false;
      if(r.ago>maxAgo)return false;
      return true;
    });
  }
  function applyMailFilter(){
    var rows=mailFilter();
    var mb=document.getElementById('mail-tbody');if(mb)mb.innerHTML=mailRowsHTML(rows);
    var mm=document.getElementById('mail-metrics');if(mm)mm.innerHTML=mailMetrics(rows);
  }
  window.__DG_applyMailFilter=applyMailFilter;
  function mailListHTML(){
    var scens=MFEED.filter(function(r){return r.t==='Авто';}).map(function(r){return r.scen;}).filter(function(v,i,a){return a.indexOf(v)===i;});
    function sel(id,label,opts){return '<label style="display:flex;flex-direction:column;gap:3px;font-size:12px;color:var(--ink-3)">'+label+'<select class="inp" id="'+id+'" style="min-width:140px;padding:7px 9px;font-size:13px">'+opts.map(function(o){return '<option>'+o+'</option>';}).join('')+'</select></label>';}
    return '<div class="page-head"><div><div class="h1">Рассылки</div><div class="sub">Ручные рассылки и автосценарии в одном списке — статус, метрики и фильтры.</div></div></div>'
      +'<div id="mail-filters" style="display:flex;flex-wrap:wrap;gap:12px;align-items:flex-end;margin-bottom:14px">'
        +sel('mf-type','Тип',['Все','Ручная','Авто'])
        +sel('mf-scen','Сценарий',['Все'].concat(scens))
        +sel('mf-plat','Площадка',['Все','Макс','Telegram','WhatsApp'])
        +sel('mf-date','Период',['Всё время','Сегодня','7 дней','30 дней'])
        +'<button class="bn bn-pri" data-mailnew="1" style="margin-left:auto">＋ Добавить рассылку</button>'
      +'</div>'
      +'<div id="mail-metrics" style="display:flex;flex-wrap:wrap;gap:10px;margin-bottom:14px">'+mailMetrics(MFEED)+'</div>'
      +'<div class="card">'
        +'<table class="dgtable"><thead><tr><th>Рассылка</th><th>Тип</th><th>Каналы</th><th>Дата</th><th>Отпр./дост.</th><th>Статус</th><th></th></tr></thead>'
        +'<tbody id="mail-tbody">'+mailRowsHTML(MFEED)+'</tbody></table>'
      +'</div>';
  }
  function ensureMailModals(){
    if(document.getElementById('m-mailprev'))return;
    var fin='width:100%;padding:10px;border:1px solid var(--line);border-radius:9px;font:inherit;font-size:13px;background:var(--card-2)';
    if(!document.getElementById('me-days-css')){var dcss=document.createElement('style');dcss.id='me-days-css';dcss.textContent='.me-days>summary::-webkit-details-marker{display:none}.me-days>summary::marker{content:""}';document.head.appendChild(dcss);}
    if(!document.getElementById('me-editor-css')){var ecss=document.createElement('style');ecss.id='me-editor-css';ecss.textContent=
       '#m-mailedit .me-card{border:1px solid var(--line);border-radius:14px;padding:14px 16px;background:var(--card)}'
      +'#m-mailedit .me-card+.me-card{margin-top:12px}'
      +'#m-mailedit .me-cardh{display:flex;align-items:center;gap:8px;font-weight:700;font-size:14px;margin-bottom:10px}'
      +'#m-mailedit .me-tile{display:flex;align-items:center;gap:8px;border:1px solid var(--line);border-radius:12px;padding:10px 12px;cursor:pointer;font-size:13px;background:var(--card);margin:0}'
      +'#m-mailedit .me-tile:has(input:checked){border-color:var(--brand);background:var(--brand-050);box-shadow:inset 0 0 0 1px var(--brand)}'
      +'#m-mailedit .me-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(130px,1fr));gap:10px;margin-top:6px}'
      +'#m-mailedit .me-drop{border:1.5px dashed var(--line);border-radius:12px;padding:20px;text-align:center;color:var(--ink-3);font-size:13px;cursor:pointer;background:var(--card-2)}'
      +'#m-mailedit .me-wrap{position:relative}'
      +'#m-mailedit .me-cnt{position:absolute;right:12px;bottom:10px;font-size:12px;color:var(--ink-3);pointer-events:none}'
      +'#m-mailedit .lbl{display:block;font-weight:600;font-size:13px;margin-bottom:4px}';
      document.head.appendChild(ecss);}
    /* предпросмотр */
    var pv=document.createElement('div');pv.className='modal-bg';pv.id='m-mailprev';
    pv.innerHTML='<div class="modal"><span class="modal-x" data-mailclose="1">×</span><h3 id="mp-ttl">Предпросмотр</h3><div class="ms" id="mp-sub"></div><div id="mp-body"></div>'
      +'<div style="display:flex;gap:10px;margin-top:16px"><button class="bn bn-gh" data-mailclose="1">Закрыть</button></div></div>';
    document.body.appendChild(pv);
    pv.addEventListener('click',function(e){if(e.target===pv||e.target.closest('[data-mailclose]'))pv.classList.remove('open');});
    /* редактор ручной рассылки — компоновка по макету: слева контент, справа карточки настроек */
    var daysDropdown='<details class="me-days" style="position:relative"><summary id="me-days-sum" style="list-style:none;cursor:pointer;border:1px solid var(--line);border-radius:8px;padding:6px 10px;font-size:13px;background:var(--card-2);white-space:nowrap">Будни ▾</summary>'
        +'<div style="position:absolute;left:0;z-index:5;margin-top:4px;background:var(--card);border:1px solid var(--line);border-radius:10px;padding:8px 10px;box-shadow:0 8px 24px rgba(20,27,46,.14)">'
        +['Пн','Вт','Ср','Чт','Пт','Сб','Вс'].map(function(dw,i){return '<label class="ckl" style="display:flex;margin:3px 0;font-size:12px"><input type="checkbox" class="me-day"'+(i<5?' checked':'')+'> '+dw+'</label>';}).join('')
      +'</div></details>';
    var form=''
      +'<label class="lbl">Название рассылки</label>'
      +'<div class="me-wrap" style="margin-bottom:14px"><input class="inp" id="me-desc" style="padding-right:64px"><span class="me-cnt" id="me-desc-cnt" style="bottom:auto;top:11px">0/100</span></div>'
      +'<label class="lbl">Текст сообщения</label>'
      +'<div class="me-wrap" style="margin-bottom:6px"><textarea class="inp" id="me-tgtext" placeholder="Введите текст сообщения…" style="min-height:150px;padding-bottom:28px"></textarea>'
        +'<div style="position:absolute;left:10px;bottom:9px;display:flex;gap:12px;color:var(--ink-3);font-size:14px;pointer-events:none">😊 {} 🔗</div>'
        +'<span class="me-cnt" id="me-tgtext-cnt">0/4000</span></div>'
      +'<div class="card-s" style="margin-bottom:14px">Переменные: {имя}, {город}, {ссылка_записи} — подставятся из карточки клиента.</div>'
      +'<label class="lbl">Фото (необязательно)</label>'
      +'<div class="me-drop" style="margin-bottom:16px">Перетащите фото сюда или нажмите для загрузки<div style="font-size:11px;margin-top:4px">JPG, PNG до 10 МБ</div></div>'
      +'<label class="lbl">Каналы</label><div class="card-s" style="margin-bottom:2px">Выберите, через какие каналы отправлять рассылку</div>'
      +'<div id="me-chans" class="me-grid">'+[['Макс','acc'],['Telegram','acc'],['Макс Бот','bot'],['Telegram Бот','bot']].map(function(c){return '<label class="me-tile"><input type="checkbox" class="me-ch" data-chtype="'+c[1]+'"'+(c[0]==='Макс'?' checked':'')+'> '+c[0]+'</label>';}).join('')+'</div>'
      +'<div class="card-s" style="margin:8px 0 16px">Боты шлют быстро и без лимитов. Обычные аккаунты (Макс, Telegram) — медленнее, с окном и скоростью справа.</div>'
      +'<label class="lbl">Аудитория</label><div class="card-s" style="margin-bottom:2px">Кому отправить рассылку</div>'
      +'<div id="me-groups" class="me-grid">'+MGROUPS.map(function(g){return '<label class="me-tile"><input type="checkbox"'+(g==='Вся база'?' checked':'')+'> '+g+'</label>';}).join('')+'</div>';
    var previewCol=''
      +'<div class="me-card"><div class="me-cardh">Предпросмотр <a style="margin-left:auto;font-size:12px;color:var(--brand);font-weight:600;cursor:pointer">Как будет выглядеть →</a></div>'
        +'<div style="border:1px solid var(--line);border-radius:14px;padding:12px;background:var(--card-2)"><div id="me-pv-text" style="font-size:13px;line-height:1.5;white-space:pre-wrap;color:var(--ink);min-height:40px"></div></div>'
        +'<div id="me-reach" class="note" style="margin-top:12px"></div>'
      +'</div>'
      +'<div class="me-card"><div class="me-cardh">Когда отправить</div>'
        +'<label class="ckl" style="display:flex;align-items:flex-start;gap:8px;margin:0"><input type="radio" name="me-when" id="me-when-now" checked style="margin-top:3px"><span>Отправить сейчас<div style="font-size:12px;color:var(--ink-3);font-weight:400">Рассылка начнётся в ближайшее время</div></span></label>'
        +'<label class="ckl" style="display:flex;align-items:flex-start;gap:8px;margin:10px 0 0"><input type="radio" name="me-when" id="me-when-plan" style="margin-top:3px"><span>Запланировать<div style="font-size:12px;color:var(--ink-3);font-weight:400">Выберите дату и время для отправки</div></span></label>'
        +'<input class="inp" type="datetime-local" id="me-when-dt" style="margin-top:8px;padding:6px 8px;font-size:12px;width:100%;display:none">'
      +'</div>'
      +'<div class="me-card" id="me-acc-settings"><div class="me-cardh">Параметры отправки</div>'
        +'<div style="display:flex;flex-wrap:wrap;gap:14px">'
          +'<div><div style="font-size:12px;color:var(--ink-3);margin-bottom:4px">Время отправки</div><span style="display:flex;align-items:center;gap:4px"><input class="inp" type="time" value="10:00" style="width:88px;padding:5px 6px;font-size:12px"><span style="color:var(--ink-3)">—</span><input class="inp" type="time" value="18:00" style="width:88px;padding:5px 6px;font-size:12px"></span></div>'
          +'<div><div style="font-size:12px;color:var(--ink-3);margin-bottom:4px">Дни отправки</div>'+daysDropdown+'</div>'
          +'<div><div style="font-size:12px;color:var(--ink-3);margin-bottom:4px">Скорость отправки</div><span style="display:flex;align-items:center;gap:4px"><input class="inp" type="number" value="5" min="1" style="width:52px;padding:5px 6px;font-size:12px"><span style="color:var(--ink-3)">—</span><input class="inp" type="number" value="10" min="1" style="width:52px;padding:5px 6px;font-size:12px"><span style="font-size:12px;color:var(--ink-3)">/ч</span></span></div>'
        +'</div>'
        +'<div id="me-hints" style="font-size:12px;color:var(--ink-3);margin-top:12px"></div>'
      +'</div>';
    var footer='<div style="display:flex;gap:10px;justify-content:flex-end;flex-wrap:wrap;margin-top:16px;padding-top:14px;border-top:1px solid var(--line)">'
      +'<button class="bn bn-gh" data-mailclose="1">Отправить тест себе</button>'
      +'<button class="bn bn-gh" data-mailclose="1">Сохранить черновик</button>'
      +'<button class="bn bn-pri" data-mailsend="1">✈ Отправить сейчас</button>'
      +'</div>';
    var ed=document.createElement('div');ed.className='modal-bg';ed.id='m-mailedit';
    ed.innerHTML='<div class="modal" style="width:1040px;max-width:100%;max-height:92vh;overflow:auto"><span class="modal-x" data-mailclose="1">×</span>'
      +'<h3 id="me-ttl">Новая рассылка</h3><div class="ms">Настройте текст, каналы, аудиторию и время отправки</div>'
      +'<div style="display:flex;gap:18px;flex-wrap:wrap;align-items:flex-start;margin-top:8px">'
        +'<div style="flex:1 1 440px;min-width:320px">'+form+'</div>'
        +'<div style="flex:1 1 300px;min-width:280px;max-width:380px">'+previewCol+'</div>'
      +'</div>'+footer+'</div>';
    document.body.appendChild(ed);
    function meRefresh(){
      var txt=(document.getElementById('me-tgtext')||{}).value||'';
      /* счётчики символов */
      var dcEl=document.getElementById('me-desc-cnt'),dvEl=document.getElementById('me-desc');if(dcEl&&dvEl)dcEl.textContent=dvEl.value.length+'/100';
      var tcEl=document.getElementById('me-tgtext-cnt');if(tcEl)tcEl.textContent=txt.length+'/4000';
      /* окно/скорость показываем только если выбран обычный аккаунт (не бот) */
      var accOn=false;[].forEach.call(document.querySelectorAll('#me-chans .me-ch'),function(c){if(c.checked&&c.getAttribute('data-chtype')==='acc')accOn=true;});
      var accBox=document.getElementById('me-acc-settings');if(accBox)accBox.style.display=accOn?'':'none';
      /* подпись дней по выбранным чекбоксам */
      var dsum=document.getElementById('me-days-sum');
      if(dsum){var dn=[].filter.call(document.querySelectorAll('.me-day'),function(c){return c.checked;}).length;
        dsum.textContent=(dn===7?'Все дни':dn===5?'Будни':dn===0?'Не выбрано':dn+' дн.')+' ▾';}
      /* дата/время показываем только при «Запланировать» */
      var plan=document.getElementById('me-when-plan'),dt=document.getElementById('me-when-dt');
      if(dt&&plan)dt.style.display=plan.checked?'block':'none';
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
      if(e.target.closest('[data-mailsend]')){openMailConfirm();return;}
      if(e.target===ed||e.target.closest('[data-mailclose]'))ed.classList.remove('open');
    });
    /* подтверждение отправки */
    var cf=document.createElement('div');cf.className='modal-bg';cf.id='m-mailconfirm';
    cf.innerHTML='<div class="modal" style="max-width:420px"><span class="modal-x" data-cfclose="1">×</span>'
      +'<h3>Отправить рассылку?</h3><div class="ms" id="mc-sub"></div>'
      +'<div class="card-s" style="margin:12px 0">Сообщение уйдёт выбранной аудитории прямо сейчас. Отменить отправку будет нельзя.</div>'
      +'<div style="display:flex;gap:10px;margin-top:8px"><button class="bn bn-pri" data-cfok="1" style="flex:1;justify-content:center">Да, отправить</button><button class="bn bn-gh" data-cfclose="1" style="flex:1;justify-content:center">Отмена</button></div></div>';
    document.body.appendChild(cf);
    cf.addEventListener('click',function(e){
      if(e.target.closest('[data-cfok]')){cf.classList.remove('open');ed.classList.remove('open');return;}
      if(e.target===cf||e.target.closest('[data-cfclose]'))cf.classList.remove('open');
    });
    function openMailConfirm(){
      var gp=document.getElementById('me-groups');var total=0;var names=[];
      var MREACH=[2362,540,180,96,320,48,12];
      if(gp){[].forEach.call(gp.querySelectorAll('input[type=checkbox]'),function(c,i){if(c.checked){total+=MREACH[i]||0;names.push(c.parentNode.textContent.trim());}});}
      var chans=[];[].forEach.call(document.querySelectorAll('#me-chans .me-ch'),function(c){if(c.checked)chans.push(c.parentNode.textContent.trim());});
      var sub=document.getElementById('mc-sub');
      if(sub)sub.innerHTML='Каналы: <b>'+(chans.join(', ')||'—')+'</b><br>Кому: <b>'+(names.join(', ')||'не выбрано')+'</b><br>Охват: <b>≈ '+total.toLocaleString('ru-RU')+'</b> получателей';
      cf.classList.add('open');
    }
  }
  function openMailPreview(i){ensureMailModals();var m=MAIL[i];
    document.getElementById('mp-ttl').textContent=m.name;
    document.getElementById('mp-sub').textContent=m.bot+' · '+m.aud+' · '+m.ch.join(' / ');
    var photo=m.photo?'<div style="height:120px;border-radius:10px;background:linear-gradient(135deg,#dbe6fb,#eef3fe);display:flex;align-items:center;justify-content:center;color:#9bb4e8;font-size:28px;margin-bottom:10px">🖼</div>':'';
    document.getElementById('mp-body').innerHTML='<div style="border:1px solid var(--line);border-radius:12px;padding:14px;background:var(--card-2)">'+photo+'<div style="font-size:13.5px;line-height:1.5;white-space:pre-wrap">'+(m.text||'<span style=\'color:var(--ink-3)\'>Текст ещё не задан</span>')+'</div></div>'
      +'<div style="font-size:12px;color:var(--ink-3);margin-top:10px">Каналы: '+m.ch.map(chCh).join('')+' · отправка: '+m.when+'</div>';
    document.getElementById('m-mailprev').classList.add('open');
  }
  function openMailEdit(idx){ensureMailModals();var isNew=(idx==='new');var m=isNew?null:MAIL[+idx];
    document.getElementById('me-ttl').textContent=isNew?'Новая рассылка':('Рассылка: '+m.name);
    var dv=document.getElementById('me-desc');if(dv)dv.value=m?m.desc:('Новая рассылка '+new Date().toLocaleDateString('ru-RU'));
    var tt=document.getElementById('me-tgtext');if(tt)tt.value=m?m.text:'';
    var mt=document.getElementById('me-mstext');if(mt)mt.value=m?m.text:'';
    var ed=document.getElementById('m-mailedit');
    if(ed.__refresh)ed.__refresh();
    ed.classList.add('open');
  }
  document.addEventListener('click',function(e){
    var pv=e.target.closest('[data-mailprev]');if(pv){e.preventDefault();openMailPreview(+pv.getAttribute('data-mailprev'));return;}
    var me=e.target.closest('[data-mailedit]');if(me){e.preventDefault();openMailEdit(me.getAttribute('data-mailedit'));return;}
    if(e.target.closest('[data-mailnew]')){e.preventDefault();openMailEdit('new');}
  });
  document.addEventListener('change',function(e){if(e.target.closest&&e.target.closest('#mail-filters'))applyMailFilter();});
