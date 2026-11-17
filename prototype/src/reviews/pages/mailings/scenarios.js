DG.page('mailings/scenarios', function(root){
  var S = window.DGDATA.mailings.scenarios;
  root.querySelector('#scn-list').innerHTML = S.map(function(s, i){
    return '<div class="card" style="cursor:pointer" data-scn="'+i+'">'
      + '<div class="row" style="justify-content:space-between;margin-bottom:8px">'
        + '<b>'+DG.esc(s.name)+'</b>'
        + '<button class="sw'+(s.on?' on':'')+'" data-toggle type="button" onclick="event.stopPropagation()"></button></div>'
      + '<div class="row" style="gap:8px;margin-bottom:10px"><span class="badge off">⚡ '+DG.esc(s.ev)+'</span>'
        + '<span class="badge '+(s.conv>=50?'ok':'warn')+'">конверсия '+s.conv+'%</span></div>'
      + '<div style="font-size:13px;color:var(--ink2)">'+DG.esc(s.desc)+'</div>'
      + '<div style="margin-top:12px"><span style="color:var(--brand);font-size:13px;font-weight:600">Открыть в конструкторе →</span></div>'
      + '</div>';
  }).join('');
  root.querySelector('#scn-list').addEventListener('click', function(e){
    var c=e.target.closest('[data-scn]'); if(c) DG.toast('Открываю сценарий в конструкторе');
  });
  root.querySelector('#scn-new').addEventListener('click', function(){ DG.toast('Новый сценарий: выберите триггер'); });
});
