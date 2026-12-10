DG.page('reviews/notifications', function(root){
  var lists = [
    {title:'Рассылка #1', neg:'менее 4★', email:'tochnosochno@mail.ru'},
    {title:'Новая рассылка', neg:'менее 5★', email:'irinastarunimtera@gmail.com'}
  ];
  function toggle(on){ return '<button class="sw'+(on?' on':'')+'" data-toggle type="button"></button>'; }
  function block(label, on, extra){
    return '<div class="frow"><div class="lbl"><b>'+label+'</b></div>'+toggle(on)+'</div>'
      + (extra||'');
  }
  root.querySelector('#ntf-lists').innerHTML = lists.map(function(l){
    return '<div class="card"><div class="row" style="justify-content:space-between;margin-bottom:8px"><b>'+l.title+'</b><button class="btn" style="padding:5px 12px">Удалить</button></div>'
      + '<div style="font-size:11px;color:var(--ink4);text-transform:uppercase;letter-spacing:.04em;font-weight:700;margin:6px 0">Уведомления</div>'
      + block('Положительные отзывы', true)
      + block('Отрицательные отзывы', true, '<div style="padding:8px 0"><input type="text" value="'+l.neg+'"></div>')
      + block('Перехваченные отзывы', true)
      + block('Оценки без текста', true)
      + block('Еженедельная статистика', true)
      + block('Изменение рейтинга', true)
      + '<div style="font-size:11px;color:var(--ink4);text-transform:uppercase;letter-spacing:.04em;font-weight:700;margin:10px 0 2px">Филиалы</div>'
      + block('Все филиалы', true)
      + '<div style="font-size:11px;color:var(--ink4);text-transform:uppercase;letter-spacing:.04em;font-weight:700;margin:10px 0 6px">Получатели</div>'
      + '<div class="row" style="justify-content:space-between;font-size:13px;margin-bottom:8px"><span>'+l.email+'</span><span class="chip">вручную</span></div>'
      + '<div class="row" style="gap:8px"><input type="text" placeholder="Добавить любой email"><button class="btn btn-pri">Добавить</button></div>'
      + '</div>';
  }).join('');
});
