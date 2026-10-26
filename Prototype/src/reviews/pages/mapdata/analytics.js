DG.page('mapdata/analytics', function(root){
  var D = window.DGDATA;
  // сводные метрики сети (демо, по скрину прода)
  var stats = [
    ['Филиалов', '11', 'на 2 площадках', ''],
    ['Средний балл', '<span style="color:var(--ok)">88</span>', 'качество карточек', ''],
    ['Критичных проблем', '<span style="color:var(--bad)">2</span>', 'в 2 филиалах', ''],
    ['Верификация', '1<span style="color:var(--ink4);font-size:16px">/11</span>', '0 без галочки · 10 нет данных', '']
  ].map(function(c){
    return '<div class="stat"><div class="stat-head"><span class="stat-name">'+c[0]+'</span></div>'
      + '<div class="stat-val">'+c[1]+'</div><div class="stat-sub">'+c[2]+'</div></div>';
  }).join('');
  root.querySelector('#an-stats').innerHTML = stats;

  var traffic = [
    ['Просмотры','13 322','+6% за 30 дней','pos'],
    ['Маршруты','439','+64% за 30 дней','pos'],
    ['Звонки','73','-4% за 30 дней','neg'],
    ['Переходы на сайт','118','+22% за 30 дней','pos']
  ].map(function(c){
    return '<div><div class="stat-name">'+c[0]+'</div><div style="font-size:24px;font-weight:700;margin:2px 0">'+c[1]+'</div>'
      + '<div class="stat-delta '+c[3]+'">'+(c[3]==='pos'?'▲':'▼')+' '+c[2]+'</div></div>';
  }).join('');
  root.querySelector('#an-traffic').innerHTML = traffic;

  root.querySelector('#an-rows').innerHTML = D.branches.map(function(b){
    var data = b.data!=null ? '<b style="color:var(--ok)">'+b.data+'</b>' : '<span class="muted">—</span>';
    var verif = b.verif ? '<span class="badge ok">есть</span>' : '<span class="muted">—</span>';
    var net = b.views>1000 ? ' <span class="muted" style="font-size:11px">сеть</span>' : '';
    return '<tr><td>'+DG.esc(b.name)+'<div style="color:var(--ink4);font-size:12px">Екатеринбург, '+DG.esc(b.addr)+'</div></td>'
      + '<td>'+data+'</td>'
      + '<td>'+(b.rating!=null?b.rating.toFixed(1)+' ★':'<span class="muted">—</span>')+'</td>'
      + '<td>'+DG.fmt(b.views)+net+'</td>'
      + '<td>'+b.routes+net+'</td>'
      + '<td>'+b.calls+net+'</td>'
      + '<td>'+(b.site||0)+'</td>'
      + '<td>'+verif+'</td></tr>';
  }).join('');
});
