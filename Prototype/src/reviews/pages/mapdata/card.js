DG.page('mapdata/card', function(root){
  var days = ['Пн','Вт','Ср','Чт','Пт','Сб','Вс'];
  root.querySelector('#card-hours').innerHTML = days.map(function(d){
    return '<div class="row" style="gap:10px;padding:7px 0;border-bottom:1px solid var(--line2)">'
      + '<span style="width:34px;color:var(--ink3)">'+d+'</span>'
      + '<input type="text" value="08:00" style="width:90px"> <span style="color:var(--ink4)">—</span> <input type="text" value="20:00" style="width:90px">'
      + '</div>';
  }).join('');

  var attrs = [['Парковка',1],['Wi-Fi',0],['Велопарковка',0],['Доставка еды',1],['Еда навынос',1],['Кофе с собой',0],['Можно с собакой',0],['Карты оплаты',1]];
  root.querySelector('#card-attrs').innerHTML = attrs.map(function(a){
    return '<label style="display:flex;align-items:center;gap:6px;cursor:pointer"><input type="checkbox"'+(a[1]?' checked':'')+'> '+a[0]+'</label>';
  }).join('');

  // статус заполнения по площадкам
  var plats = [
    {name:'Яндекс', col:'#e5484d', ok:true, fill:100, rows:[['Название',1],['Адрес',1],['Телефон',1],['Сайт',1],['Часы работы',1],['Рубрики',1],['Фото','50'],['Атрибуты',1],['Верификация','подтверждена']]},
    {name:'2ГИС', col:'#39b54a', ok:false, fill:75, rows:[['Название',1],['Адрес',1],['Телефон',0],['Сайт',0],['Часы работы',1],['Рубрики',1],['Фото','22'],['Атрибуты',1],['Верификация','подтверждена']]}
  ];
  root.querySelector('#card-status').innerHTML = plats.map(function(p){
    var rows = p.rows.map(function(r){
      var v = r[1]===1 ? '<span style="color:var(--ok)">✓</span>'
            : r[1]===0 ? '<span style="color:var(--bad)">✗ нет</span>'
            : '<span style="color:var(--ok)">✓ '+r[1]+'</span>';
      return '<div style="display:flex;justify-content:space-between;padding:6px 0;border-bottom:1px solid var(--line2);font-size:12.5px"><span style="color:var(--ink3)">'+r[0]+'</span>'+v+'</div>';
    }).join('');
    var barCol = p.fill>=90?'var(--ok)':'var(--warn)';
    return '<div class="card"><div class="row" style="justify-content:space-between;margin-bottom:10px">'
      + '<div class="row" style="gap:8px"><span style="width:20px;height:20px;border-radius:5px;background:'+p.col+';color:#fff;font-size:11px;font-weight:800;display:inline-flex;align-items:center;justify-content:center">'+p.name[0]+'</span><b>'+p.name+'</b></div>'
      + (p.ok?'':'<span class="badge bad">Проблемы</span>')+'</div>'
      + rows
      + '<div style="display:flex;justify-content:space-between;margin-top:10px;font-size:12px"><span style="color:var(--ink3)">Заполнение</span><b>'+p.fill+'%</b></div>'
      + '<div style="height:7px;background:var(--line2);border-radius:5px;overflow:hidden;margin-top:4px"><i style="display:block;height:100%;width:'+p.fill+'%;background:'+barCol+'"></i></div></div>';
  }).join('');
});
