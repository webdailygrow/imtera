DG.page('dialogs/dashboard', function(root){
  var D = window.DGDIALOGS;
  // класс цвета оценки: низкая/средняя/высокая
  function scoreCls(s){ return s>=70 ? 'hi' : s>=50 ? 'mid' : 'low'; }
  // дельта со стрелкой
  function delta(v, suffix){ if(v===0||v==null) return '<span class="dlg-d flat">0</span>';
    var up=v>0; return '<span class="dlg-d '+(up?'up':'down')+'">'+(up?'▲ +':'▼ ')+v+(suffix||'')+'</span>'; }
  function gLabel(t){ return D.growthTags[t]||t; }
  function rLabel(t){ return D.riskTags[t]||t; }

  // KPI
  var k = D.kpi;
  root.querySelector('#dlg-kpi').innerHTML = [
    ['Диалогов', k.dialogs, delta(k.dialogsDelta)],
    ['Средняя оценка', k.score, delta(k.scoreDelta)],
    ['Конверсия', k.conversion+'%', delta(k.conversionDelta,'%')],
    ['Сделок', k.deals, '<span class="dlg-d-sub">было '+k.dealsPrev+'</span>']
  ].map(function(x){
    return '<div class="dlg-kpi"><div class="dlg-kpi-v">'+x[1]+'</div><div class="dlg-kpi-l">'+x[0]+'</div><div class="dlg-kpi-x">'+x[2]+'</div></div>';
  }).join('');

  // Направления
  root.querySelector('#dlg-dirs').innerHTML = D.directions.map(function(d){
    return '<div class="card dlg-dir" style="border-top:3px solid '+d.color+'">'
      + '<div class="dlg-dir-n">'+DG.esc(d.name)+'</div>'
      + '<div class="dlg-dir-row"><span class="score '+scoreCls(d.score)+'">'+d.score+'</span>'+delta(d.scoreDelta)+'</div>'
      + '<div class="dlg-dir-mets"><span><b>'+d.dialogs+'</b> диалогов</span><span><b>'+d.conversion+'%</b> конверсия</span><span><b>'+d.deals+'</b> сделок</span><span><b>'+d.managers+'</b> менедж.</span></div>'
      + '</div>';
  }).join('');

  // Рейтинг менеджеров (сортируем по оценке)
  var mans = D.managers.slice().sort(function(a,b){ return b.score-a.score; });
  var rows = mans.map(function(m){
    return '<tr data-man="'+m.id+'">'
      + '<td><div class="dlg-mname"><span class="dlg-ava">'+m.ini+'</span>'+DG.esc(m.name)+'</div></td>'
      + '<td class="dlg-dim">'+DG.esc(m.dir)+'</td>'
      + '<td class="n">'+m.dialogs+'</td>'
      + '<td class="n"><span class="score '+scoreCls(m.score)+'">'+m.score+'</span></td>'
      + '<td class="n">'+m.conversion+'%</td>'
      + '<td class="n">'+m.deals+'</td>'
      + '<td class="n">'+delta(m.trend)+'</td></tr>';
  }).join('');
  root.querySelector('#dlg-rank').innerHTML =
    '<thead><tr><th>Менеджер</th><th>Направление</th><th class="n">Диал.</th><th class="n">Оценка</th><th class="n">Конв.</th><th class="n">Сделки</th><th class="n">Динамика</th></tr></thead><tbody>'+rows+'</tbody>';
  // клик по строке -> отчёт менеджера
  root.querySelector('#dlg-rank').addEventListener('click', function(e){
    var tr = e.target.closest('tr[data-man]'); if(!tr) return;
    DG.go('dialogs/managers');
    if(window.DGManagers) window.DGManagers.open(tr.getAttribute('data-man'));
  });

  // Топ точек роста / рисков
  function bars(arr, labelFn, cls){
    var max = Math.max.apply(null, arr.map(function(x){return x.pct;}));
    return arr.map(function(x){
      return '<div class="dlg-bar"><span class="dlg-bar-l">'+DG.esc(labelFn(x.tag))+'</span>'
        + '<span class="dlg-bar-tr"><i class="'+cls+'" style="width:'+Math.round(x.pct/max*100)+'%"></i></span>'
        + '<span class="dlg-bar-p">'+x.pct+'%</span></div>';
    }).join('');
  }
  root.querySelector('#dlg-top-growth').innerHTML = bars(D.topGrowth, gLabel, 'g');
  root.querySelector('#dlg-top-risks').innerHTML = bars(D.topRisks, rLabel, 'r');
});
