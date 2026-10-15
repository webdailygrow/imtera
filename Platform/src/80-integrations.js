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
  /* иконки сервисов из репозитория webdailygrow/icons */
  var ICB='https://raw.githubusercontent.com/webdailygrow/icons/main/';
  var ICN={max:'max.webp',tg:'telegram.webp',maxbot:'max.webp',tgbot:'telegram.webp',ym:'metrica.webp',amo:'amocrm.webp',b24:'bitrix24.webp',wa:'whatsapp.webp',vk:'vk.webp',site:'vidget.webp',uk:'gp.webp',sbp:'gp.webp'};
  function ic(it){var f=ICN[it.id];return f?'<img class="conn-ic" src="'+ICB+f+'" alt="" loading="lazy" onerror="this.outerHTML=\'<div class=&quot;conn-ic&quot;>'+it.name[0]+'</div>\'">':'<div class="conn-ic">'+it.name[0]+'</div>';}
  function dot(it){return it.state==='on'?'<span class="dot on"></span>':it.state==='err'?'<span class="dot off"></span>':'<span class="dot" style="background:#c7ccd6"></span>';}
  function tile(it){
    var right,status;
    if(it.state==='on'){status='Подключено';right='<button class="btn2 gh" data-iid="'+it.id+'" data-iact="off">Отключить</button>';}
    else if(it.state==='err'){status='Ошибка — переподключите';right='<button class="btn2 ol" data-iid="'+it.id+'" data-iact="on">Переподключить</button>';}
    else{status='Не подключено';right='<button class="btn2 ol" data-iid="'+it.id+'" data-iact="on">Подключить</button>';}
    return '<div class="conn-tile">'+ic(it)
      +'<div class="conn-m"><div class="nm">'+it.name+'</div><div class="ds" style="font-size:12px;'+(it.state==='err'?'color:var(--bad)':'')+'">'+dot(it)+status+'</div></div>'
      +'<div class="conn-act">'+right+'</div></div>';
  }
  function listCard(title,sub,items,empty){
    return '<div class="card"><div class="card-t">'+title+'</div><div class="card-s" style="margin-bottom:12px">'+sub+'</div>'+(items.length?'<div class="conn-grid">'+items.map(tile).join('')+'</div>':'<div style="color:var(--ink-3);font-size:13px;padding:8px 0">'+empty+'</div>')+'</div>';
  }
  /* стили плотной сетки + плиток */
  if(!document.getElementById('conn-grid-css')){var st=document.createElement('style');st.id='conn-grid-css';
    st.textContent='.conn-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(230px,1fr));gap:10px}'
      +'.conn-tile{display:flex;align-items:center;gap:10px;border:1px solid var(--line);border-radius:12px;padding:10px 12px;background:var(--card)}'
      +'img.conn-ic{width:30px;height:30px;border-radius:8px;object-fit:contain;flex:none;background:var(--card-2)}'
      +'.conn-tile .conn-m{flex:1;min-width:0}.conn-tile .nm{font-weight:600;font-size:13.5px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}'
      +'.conn-tile .conn-act{flex:none}.conn-tile .conn-act .btn2{margin:0}';
    document.head.appendChild(st);}
  function render(){
    var connected=INTG.filter(function(i){return i.state==='on'||i.state==='err';});
    var avail=INTG.filter(function(i){return i.state==='off';});
    sc.innerHTML=listCard('Подключённые','активные интеграции и те, что требуют внимания',connected,'Пока ничего не подключено — выберите ниже.')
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