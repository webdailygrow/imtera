DG.page('mapdata/branches', function(root){
  var D = window.DGDATA;
  root.querySelector('#br-count').textContent = D.branches.length + ' филиалов';
  root.querySelector('#br-rows').innerHTML = D.branches.map(function(b){
    var ya = '<span title="Яндекс" style="display:inline-block;width:12px;height:12px;border-radius:50%;background:#e5484d"></span>';
    var gis = b.gis!=null
      ? '<span title="2ГИС" style="display:inline-block;width:12px;height:12px;border-radius:50%;background:#39b54a;margin-left:5px"></span>'
      : '<span title="2ГИС не подключён" style="display:inline-block;width:12px;height:12px;border-radius:50%;background:#dfe3ec;margin-left:5px"></span>';
    var verif = b.verif ? '<span class="badge ok">подтверждена</span>' : '<span class="muted">—</span>';
    return '<tr><td>'+DG.esc(b.addr)+'<div style="color:var(--ink4);font-size:12px">'+DG.esc(b.name)+'</div></td>'
      + '<td style="text-align:left">'+ya+gis+'</td><td>'+verif+'</td></tr>';
  }).join('');
  var exp = root.querySelector('#exp-json');
  if(exp) exp.addEventListener('click', function(){ DG.toast('Готовим JSON по '+D.branches.length+' филиалам…'); });
});
