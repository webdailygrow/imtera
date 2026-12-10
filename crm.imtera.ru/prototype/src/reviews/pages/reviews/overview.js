DG.page('reviews/overview', function(root){
  var D = window.DGDATA, o = D.overview;

  function delta(v, suffix){
    if(v === 0) return '';
    var pos = v > 0;
    return '<span class="stat-delta '+(pos?'pos':'neg')+'">'+(pos?'↑':'↓')+' '+Math.abs(v)+(suffix||'')+'</span>';
  }

  // верхние метрики
  var cards = [
    ['Всего отзывов', DG.fmt(o.total), delta(o.totalDelta,'%'), o.total+' отзывов в DailyGrow'],
    ['Средний рейтинг', o.avg.toFixed(2), delta(o.avgDelta), 'по площадкам'],
    ['Новые отзывы', o.newReviews, delta(o.newDelta,'%'), 'за период'],
    ['Ответы на отзывы', o.answers, '<span class="stat-delta">'+o.answersPct+'%</span>', 'доля отвеченных']
  ].map(function(c){
    return '<div class="stat"><div class="stat-head"><span class="stat-name">'+c[0]+'</span></div>'
      + '<div class="stat-val">'+c[1]+' '+c[2]+'</div><div class="stat-sub">'+c[3]+'</div></div>';
  }).join('');

  // распределение оценок
  var dist = o.dist.map(function(d){
    var col = d.s>=4?'#16a34a':d.s==3?'#f6b01e':'#e5484d';
    return '<div style="display:flex;align-items:center;gap:8px;margin:7px 0;font-size:12px">'
      + '<span style="width:34px;color:var(--ink3)">'+d.s+' ★</span>'
      + '<span style="flex:1;height:8px;background:var(--line2);border-radius:5px;overflow:hidden"><i style="display:block;height:100%;width:'+d.p+'%;background:'+col+';border-radius:5px"></i></span>'
      + '<span style="width:34px;text-align:right;color:var(--ink3)">'+d.p+'%</span></div>';
  }).join('');
  var distCard = '<div class="card"><div class="card-title">Распределение оценок</div>'
    + '<div style="font-size:26px;font-weight:700;text-align:center;margin-bottom:6px">'+o.avg.toFixed(2)+'</div>'
    + '<div style="text-align:center;color:var(--ink4);font-size:12px;margin-bottom:12px">по всем площадкам</div>'+dist+'</div>';

  // площадки
  var plats = o.platforms.map(function(p){
    return '<div style="display:flex;align-items:center;gap:10px;padding:12px 0;border-bottom:1px solid var(--line2)">'
      + '<span style="width:26px;height:26px;border-radius:7px;background:'+p.col+';color:#fff;font-weight:800;display:flex;align-items:center;justify-content:center;font-size:13px">'+p.name[0]+'</span>'
      + '<div style="flex:1"><b>'+p.name+'</b><div style="color:var(--ink4);font-size:12px">'+p.cnt+' отзывов</div></div>'
      + '<b style="font-size:17px">'+p.rating.toFixed(2)+'</b> '+DG.stars(p.rating)+'</div>';
  }).join('');
  var platCard = '<div class="card"><div class="card-title">Площадки</div>'+plats+'</div>';

  // тональность + AI-теги
  var s = o.sentiment;
  var tags = o.aiTags.map(function(t){
    var col = t.tone==='ok'?'#16a34a':t.tone==='warn'?'#f6b01e':t.tone==='bad'?'#e5484d':'#d1d5db';
    return '<div style="display:flex;align-items:center;gap:8px;margin:7px 0;font-size:12.5px">'
      + '<span style="flex:1">'+t.name+'</span>'
      + '<span style="width:90px;height:6px;background:var(--line2);border-radius:5px;overflow:hidden"><i style="display:block;height:100%;width:'+t.pct+'%;background:'+col+'"></i></span>'
      + '<span style="width:36px;text-align:right;color:var(--ink3)">'+t.pct+'%</span></div>';
  }).join('');
  var sentCard = '<div class="card"><div class="card-title">Тональность <span class="badge off">AI</span></div>'
    + '<div class="grid cols3" style="gap:8px;margin-bottom:14px;text-align:center">'
    + '<div style="background:#e6f6ef;border-radius:10px;padding:10px"><div style="font-size:20px;font-weight:800;color:var(--ok)">'+s.pos+'%</div><div style="font-size:11px;color:var(--ink3)">позитив</div></div>'
    + '<div style="background:#fff7e9;border-radius:10px;padding:10px"><div style="font-size:20px;font-weight:800;color:var(--warn)">'+s.neu+'%</div><div style="font-size:11px;color:var(--ink3)">нейтраль</div></div>'
    + '<div style="background:#fdeceb;border-radius:10px;padding:10px"><div style="font-size:20px;font-weight:800;color:var(--bad)">'+s.neg+'%</div><div style="font-size:11px;color:var(--ink3)">негатив</div></div></div>'
    + '<div style="font-size:11px;color:var(--ink4);text-transform:uppercase;letter-spacing:.04em;font-weight:700;margin-bottom:6px">AI теги</div>'+tags+'</div>';

  // филиалы
  var br = D.branches.map(function(b){
    return '<tr><td><b>'+b.name+'</b></td>'
      + '<td>'+(b.rating!=null?b.rating.toFixed(2)+(b.d?' <span class="stat-delta '+(b.d>0?'pos':'neg')+'">'+(b.d>0?'↑':'↓')+' '+Math.abs(b.d)+'</span>':''):'<span class="muted">—</span>')+'</td>'
      + '<td>'+b.total+'</td>'
      + '<td>'+(b.nw?'↑ '+b.nw:'0')+'</td>'
      + '<td>'+(b.ans?b.ans+'%':'<span class="muted">—</span>')+'</td>'
      + '<td>'+(b.ya!=null?b.ya.toFixed(1):'<span class="muted">—</span>')+'</td>'
      + '<td>'+(b.gis!=null?b.gis.toFixed(1):'<span class="muted">—</span>')+'</td></tr>';
  }).join('');
  var brCard = '<div class="card"><div class="card-title-row"><div class="card-title">Филиалы</div><span class="badge off">'+D.branches.length+'</span></div>'
    + '<div style="overflow-x:auto"><table class="tbl"><thead><tr><th>Филиал</th><th>Рейтинг</th><th>Всего</th><th>Новые</th><th>Ответы</th><th>Яндекс</th><th>2ГИС</th></tr></thead><tbody>'+br+'</tbody></table></div></div>';

  // удаление негатива + ссылка на перехват (просила Ирина)
  var r = o.removal;
  var remCard = '<div class="card"><div class="card-title">Удаление негатива <span class="badge off">AI</span></div>'
    + '<div class="grid cols3" style="gap:10px;text-align:center">'
    + '<div><div style="font-size:22px;font-weight:800">'+r.total+'</div><div style="font-size:11px;color:var(--ink3)">всего жалоб</div></div>'
    + '<div><div style="font-size:22px;font-weight:800;color:var(--warn)">'+r.review+'</div><div style="font-size:11px;color:var(--ink3)">на рассмотрении</div></div>'
    + '<div><div style="font-size:22px;font-weight:800;color:var(--ok)">'+r.done+'</div><div style="font-size:11px;color:var(--ink3)">удалено</div></div></div>'
    + '<div style="display:flex;justify-content:space-between;font-size:12px;color:var(--ink3);margin-top:14px;padding-top:12px;border-top:1px solid var(--line2)">'
    + '<span>Конверсия в удаление</span><b style="color:var(--ok)">'+r.conv+'%</b></div>'
    + '<div style="display:flex;justify-content:space-between;font-size:12px;color:var(--ink3);margin-top:6px"><span>Ср. время удаления</span><b>'+r.avgDays+' дней</b></div></div>';

  var interceptCard = '<div class="card"><div class="card-title">Перехват негатива</div>'
    + '<div class="page-sub" style="margin-bottom:12px">Ссылка на форму обратной связи: клиент с низкой оценкой пишет вам в чат, а не на карты.</div>'
    + '<div class="row" style="gap:8px"><input type="text" readonly value="'+D.interceptUrl+'" id="icp-url">'
    + '<button class="btn" id="icp-copy">Копировать</button>'
    + '<a class="btn btn-out" href="'+D.interceptUrl+'" target="_blank" rel="noopener">Открыть</a></div></div>';

  root.querySelector('#ov').innerHTML =
      '<div class="grid cols4" style="margin-bottom:16px">'+cards+'</div>'
    + '<div class="grid cols3" style="margin-bottom:16px">'+distCard+platCard+sentCard+'</div>'
    + '<div class="grid cols2" style="margin-bottom:16px;grid-template-columns:1.6fr 1fr">'+brCard+'<div class="grid" style="gap:16px">'+remCard+interceptCard+'</div></div>';

  var copy = root.querySelector('#icp-copy');
  if(copy) copy.addEventListener('click', function(){
    var i = root.querySelector('#icp-url'); i.select();
    try{ navigator.clipboard.writeText(i.value); }catch(e){}
    DG.toast('Ссылка скопирована');
  });
});
