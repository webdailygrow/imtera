DG.page('dialogs/managers', function(root){
  var D = window.DGDIALOGS;
  var cur = D.managers[0].id;

  function scoreCls(s){ return s>=70 ? 'hi' : s>=50 ? 'mid' : 'low'; }
  function delta(v){ if(v===0||v==null) return '<span class="dlg-d flat">0</span>';
    var up=v>0; return '<span class="dlg-d '+(up?'up':'down')+'">'+(up?'▲ +':'▼ ')+v+'</span>'; }
  function gLabel(t){ return D.growthTags[t]||t; }
  function rLabel(t){ return D.riskTags[t]||t; }
  function partner(t){ return t==='client'?'клиент':t==='agent'?'партнёр':'служебный'; }

  function M(){ return D.managers.filter(function(m){return m.id===cur;})[0]; }

  // плитки менеджеров
  function renderTiles(){
    root.querySelector('#dlg-mtiles').innerHTML = D.managers.map(function(m){
      return '<button class="dlg-mtile'+(m.id===cur?' on':'')+'" data-man="'+m.id+'">'
        + '<span class="dlg-ava">'+m.ini+'</span>'
        + '<span class="dlg-mtile-t"><b>'+DG.esc(m.name)+'</b><span>'+DG.esc(m.dir)+'</span></span>'
        + '<span class="score '+scoreCls(m.score)+'">'+m.score+'</span></button>';
    }).join('');
  }

  // профиль
  function renderProfile(){
    var m = M();
    var strengths = m.strengths.map(function(s){
      return '<li class="g">'+DG.esc(gLabel(s.tag))+'<span class="dlg-pct">'+s.pct+'%</span></li>';
    }).join('') || '<li class="muted">Нет выраженных сильных сторон</li>';
    var growth = m.growth.map(function(g){
      var lbl = g.type==='r' ? rLabel(g.tag) : gLabel(g.tag);
      return '<li class="'+g.type+'">'+DG.esc(lbl)+'<span class="dlg-pct">'+g.pct+'%</span></li>';
    }).join('');
    root.querySelector('#dlg-pane-profile').innerHTML =
      '<div class="card dlg-report">'
      + '<div class="dlg-rhead"><span class="dlg-ava lg">'+m.ini+'</span>'
      +   '<div class="dlg-rwho"><div class="nm">'+DG.esc(m.name)+'</div><div class="ro">'+DG.esc(m.dir)+'</div></div>'
      +   '<div class="dlg-rmets">'
      +     '<div class="met"><div class="v">'+m.dialogs+'</div><div class="n">диалогов</div></div>'
      +     '<div class="met"><span class="score '+scoreCls(m.score)+'">'+m.score+'</span><div class="n">ср. оценка</div></div>'
      +     '<div class="met"><div class="v">'+m.conversion+'%</div><div class="n">конверсия</div></div>'
      +     '<div class="met"><div class="v">'+m.deals+' <span class="dlg-prev">(было '+m.dealsPrev+')</span></div><div class="n">сделок</div></div>'
      +     '<div class="met"><div class="v">'+delta(m.trend)+'</div><div class="n">динамика</div></div>'
      +   '</div></div>'
      + '<div class="dlg-rcols">'
      +   '<div class="dlg-rcol"><h4>Сильные стороны</h4><ul class="dlg-pts">'+strengths+'</ul></div>'
      +   '<div class="dlg-rcol"><h4>Зоны роста · Риски</h4><ul class="dlg-pts">'+growth+'</ul></div>'
      + '</div>'
      + '<div class="dlg-summ">'
      +   '<div class="sbox keep"><h5>Что продолжать</h5><p>'+DG.esc(m.keep)+'</p></div>'
      +   '<div class="sbox improve"><h5>Что улучшить</h5><p>'+DG.esc(m.improve)+'</p></div>'
      + '</div>'
      + '<div class="dlg-cmp"><b>На фоне направления:</b> '+DG.esc(m.compare)+'</div>'
      + '</div>';
  }

  // карточки диалогов (эталон/антипример)
  function dlgCards(list, kind){
    if(!list || !list.length) return '<div class="card muted" style="text-align:center">Нет диалогов за период</div>';
    return list.map(function(d){
      return '<div class="dlg-dcard '+kind+'">'
        + '<div class="dlg-dc-h"><span class="score '+scoreCls(d.score)+'">'+d.score+'</span>'
        +   '<span class="dlg-dc-type">'+partner(d.type)+'</span></div>'
        + '<p>'+DG.esc(d.text)+'</p>'
        + '<a class="dlg-b24" href="#" onclick="return false">Открыть в Б24 →</a>'
        + '</div>';
    }).join('');
  }
  function renderBest(){ var m=M();
    root.querySelector('#dlg-pane-best').innerHTML =
      '<div class="dlg-lead"><b>Эталон: лучшие диалоги.</b> Образцы, где менеджер ведёт клиента по этапам и фиксирует итог.</div>'+dlgCards(m.best,'best'); }
  function renderBad(){ var m=M();
    root.querySelector('#dlg-pane-bad').innerHTML =
      '<div class="dlg-lead"><b>Антипримеры: так нельзя.</b> Материал для работы над ошибками — частый провал в том, что на вопрос клиента нет следующего шага.</div>'+dlgCards(m.bad,'bad'); }

  function renderAll(){ renderTiles(); renderProfile(); renderBest(); renderBad(); }
  renderAll();

  // выбор менеджера
  root.querySelector('#dlg-mtiles').addEventListener('click', function(e){
    var b = e.target.closest('[data-man]'); if(!b) return;
    cur = b.getAttribute('data-man'); renderAll();
  });

  // вкладки
  root.querySelectorAll('.dlg-tab').forEach(function(t){
    t.addEventListener('click', function(){
      root.querySelectorAll('.dlg-tab').forEach(function(x){x.classList.remove('on');}); t.classList.add('on');
      ['profile','best','bad'].forEach(function(p){
        root.querySelector('#dlg-pane-'+p).hidden = (p!==t.getAttribute('data-pane'));
      });
    });
  });

  // PDF
  var pdf = root.querySelector('#dlg-pdf');
  if(pdf) pdf.addEventListener('click', function(){ DG.toast('Экспорт отчёта в PDF'); });

  // внешний вызов: открыть конкретного менеджера (из дашборда)
  window.DGManagers = { open: function(id){
    if(D.managers.some(function(m){return m.id===id;})){ cur=id; renderAll();
      root.querySelectorAll('.dlg-tab').forEach(function(x,i){x.classList.toggle('on',i===0);});
      root.querySelector('#dlg-pane-profile').hidden=false;
      root.querySelector('#dlg-pane-best').hidden=true;
      root.querySelector('#dlg-pane-bad').hidden=true;
    }
  }};
});
