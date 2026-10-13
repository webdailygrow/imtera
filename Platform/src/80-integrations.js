/* ===== v19: Интеграции — вкладка «Подключения» по умолчанию, реальные статусы, +Сайт/Яндекс Метрика ===== */
(function(){
  var intp=document.getElementById('p-int');if(!intp)return;
  var sc=document.getElementById('s-conn');if(!sc)return;
  /* убрать дублирующую карточку «Статус подключений», добавленную ранее */
  [].slice.call(intp.querySelectorAll('.card-t')).forEach(function(t){if(/Статус подключений/.test(t.textContent)){var c=t.closest('.card');if(c)c.parentNode.removeChild(c);}});

  var INTG=[
    {id:'amo',name:'AmoCRM',cat:'CRM',state:'on',was:true,sync:'2 мин назад',ds:'сделки и контакты'},
    {id:'b24',name:'Битрикс24',cat:'CRM',state:'off',was:false,ds:'сделки, задачи, открытые линии'},
    {id:'uk',name:'ЮKassa',cat:'Оплаты',state:'on',was:true,sync:'5 мин назад',ds:'онлайн-оплаты и возвраты'},
    {id:'sbp',name:'СБП',cat:'Оплаты',state:'on',was:true,sync:'5 мин назад',ds:'оплата по QR'},
    {id:'max',name:'Макс',cat:'Канал',state:'on',was:true,sync:'сейчас',ds:'бот и рассылки'},
    {id:'tg',name:'Telegram',cat:'Канал',state:'on',was:true,sync:'сейчас',ds:'бот и рассылки'},
    {id:'wa',name:'WhatsApp',cat:'Канал',state:'err',was:true,ds:'ошибка токена — переподключите'},
    {id:'vk',name:'ВКонтакте',cat:'Канал',state:'off',was:false,ds:'сообщения сообщества'},
    {id:'site',name:'Сайт · виджет записи',cat:'Источник',state:'off',was:false,ds:'форма записи и события на вашем сайте'},
    {id:'ym',name:'Яндекс Метрика',cat:'Аналитика',state:'off',was:false,ds:'цели и источники заявок'}
  ];
  function dot(it){return it.state==='on'?'<span class="dot on"></span>':it.state==='err'?'<span class="dot off"></span>':'<span class="dot" style="background:#c7ccd6"></span>';}
  function row(it){
    var right,status;
    if(it.state==='on'){status='Подключено · синхрон '+(it.sync||'только что');right='<button class="btn2 gh" data-iid="'+it.id+'" data-iact="off">Отключить</button>';}
    else if(it.state==='err'){status='Ошибка подключения — данные сохранены, переподключите';right='<button class="btn2 ol" data-iid="'+it.id+'" data-iact="on">Переподключить</button><button class="btn2 gh" data-iid="'+it.id+'" data-iact="rm" style="margin-left:8px">Убрать</button>';}
    else{status='Не подключено';right='<button class="btn2 ol" data-iid="'+it.id+'" data-iact="on">Подключить</button>';}
    return '<div class="conn-row"><div class="conn-ic">'+it.name[0]+'</div><div class="conn-m"><div class="nm">'+it.name+' <span style="font-weight:400;color:var(--ink-3);font-size:12px">· '+it.cat+'</span></div><div class="ds" style="'+(it.state==='err'?'color:var(--bad)':'')+'">'+dot(it)+status+'</div></div>'+right+'</div>';
  }
  function listCard(title,sub,items,empty){
    return '<div class="card"><div class="card-t">'+title+'</div><div class="card-s">'+sub+'</div>'+(items.length?items.map(row).join(''):'<div style="color:var(--ink-3);font-size:13px;padding:14px 0">'+empty+'</div>')+'</div>';
  }
  function render(){
    var connected=INTG.filter(function(i){return i.state==='on'||i.state==='err';});
    var avail=INTG.filter(function(i){return i.state==='off';});
    var okN=INTG.filter(function(i){return i.state==='on';}).length, errN=INTG.filter(function(i){return i.state==='err';}).length;
    sc.innerHTML='<div class="note" style="margin-bottom:16px">Один набор реквизитов на все модули и сценарии. Активно: <b>'+okN+'</b>'+(errN?' · <b style="color:var(--bad)">ошибок: '+errN+'</b>':'')+'. Подключите один раз — используют AI Запись, Рассылки, Оплата и остальные модули.</div>'
      +listCard('Подключённые','активные интеграции и те, что требуют внимания',connected,'Пока ничего не подключено — выберите ниже.')
      +listCard('Доступные для подключения','подключите, чтобы данные начали накапливаться',avail,'Все доступные интеграции подключены.');
  }
  /* обработчик на document — чтобы список продолжал работать, даже если его перенесли в другой раздел (слайс SunVolley переносит Интеграции в Рассылки) */
  document.addEventListener('click',function(e){
    var b=e.target.closest('[data-iact]');if(!b||!sc.contains(b))return;
    var it=INTG.filter(function(x){return x.id===b.getAttribute('data-iid');})[0];if(!it)return;
    var act=b.getAttribute('data-iact');
    if(act==='on'){it.state='on';it.was=true;it.sync='только что';}
    else if(act==='off'){it.state=it.was?'err':'off';}   /* отключение ранее подключённой → ошибка/требует внимания */
    else if(act==='rm'){it.state='off';it.was=false;}
    render();
  });
  render();
  /* точка расширения: заменить список интеграций (используется слайсами, напр. SunVolley) */
  window.__DG_setIntg=function(list){INTG=list;render();};
  /* сделать «Подключения» первой вкладкой и открывать её по умолчанию при входе в Интеграции */
  var subbar=intp.querySelector('.subtabs');
  var btns=subbar?[].slice.call(subbar.querySelectorAll('.subtab')):[];
  var connBtn=btns.filter(function(b){return /Подключени/.test(b.textContent);})[0];
  if(connBtn&&subbar){subbar.insertBefore(connBtn,subbar.firstChild);}
  function showConn(){try{if(connBtn&&window.sub)sub('conn',connBtn);}catch(_){}}
  showConn();
  if(window.go&&!window.__intHook){var _g=window.go;window.go=function(p,el){_g(p,el);if(p==='int')showConn();};window.__intHook=1;}
})();
</script>