DG.page('dialogs/directions', function(root){
  var D = window.DGDIALOGS;
  var dirNames = D.directions.map(function(d){return d.name;});

  function sel(cur){
    return '<select class="group-sel">'+dirNames.map(function(n){
      return '<option'+(n===cur?' selected':'')+'>'+DG.esc(n)+'</option>';
    }).join('')+'</select>';
  }
  function sw(on){ return '<button class="sw'+(on?' on':'')+'" data-toggle type="button"></button>'; }

  var rows = D.managers.map(function(m){
    return '<tr>'
      + '<td><div class="dlg-mname"><span class="dlg-ava">'+m.ini+'</span>'+DG.esc(m.name)+'</div></td>'
      + '<td>'+sel(m.dir)+'</td>'
      + '<td>Ассистент «'+DG.esc(m.dir)+'»</td>'
      + '<td style="text-align:center">'+sw(true)+'</td></tr>';
  }).join('');

  root.querySelector('#dlg-dir-table').innerHTML =
    '<thead><tr><th>Менеджер</th><th>Направление</th><th>Профиль ассистента</th><th class="n">В отчёте</th></tr></thead><tbody>'+rows+'</tbody>';

  root.querySelector('#dlg-dir-table').addEventListener('click', function(e){
    var t=e.target.closest('[data-toggle]'); if(t) t.classList.toggle('on');
  });
});
