DG.page('mailings/feed', function(root){
  var M = window.DGDATA.mailings;
  var ST = {
    draft:['Черновик','#6b7280','#eef0f4'], sched:['Запланирована','#1f6fe0','#eaf2fe'],
    run:['Идёт','#b45309','#fdf3e2'], stopped:['Остановлена','#6b7280','#eef0f4'],
    done:['Завершена','#16a34a','#eaf7ee'], err:['С ошибками','#dc2626','#fbeaea']
  };
  var CH = {'Макс':'#2f80ed','TG':'#229ed9','WA':'#25d366'};
  var state = { type:'all', status:'all' };

  function chans(list){ return list.map(function(c){
    return '<span style="font-size:11px;font-weight:700;color:#fff;background:'+(CH[c]||'#8390a4')+';border-radius:6px;padding:2px 7px;margin-right:4px">'+c+'</span>'; }).join(''); }
  function statusCell(r){
    var s = ST[r.status] || ST.done;
    var chip = '<span class="badge" style="background:'+s[2]+';color:'+s[1]+'">'+s[0]+'</span>';
    if(r.status==='run'){ var p=Math.round(r.sent/r.total*100);
      return chip+'<div style="margin-top:5px;height:5px;max-width:120px;background:var(--line2);border-radius:3px;overflow:hidden"><i style="display:block;height:100%;width:'+p+'%;background:'+s[1]+'"></i></div>'
        +'<div style="font-size:11px;color:var(--ink4);margin-top:2px">'+r.sent+' из '+r.total+'</div>'; }
    return chip;
  }
  function filtered(){
    return M.feed.filter(function(r){
      return (state.type==='all' || r.t===state.type) && (state.status==='all' || r.status===state.status);
    });
  }
  function render(){
    var rows = filtered();
    var sent = rows.reduce(function(a,r){return a+(r.sent||0);},0);
    var deliv = rows.reduce(function(a,r){return a+(r.deliv||0);},0);
    var cr = rows.filter(function(r){return r.sent>0;});
    var conv = cr.length ? Math.round(cr.reduce(function(a,r){return a+r.conv;},0)/cr.length) : 0;
    function tile(v,l){ return '<div class="stat"><div class="stat-val" style="font-size:22px">'+v+'</div><div class="stat-sub">'+l+'</div></div>'; }
    root.querySelector('#ml-metrics').innerHTML = tile(DG.fmt(sent),'Отправлено')+tile(DG.fmt(deliv),'Доставлено')+tile(conv+'%','Средняя конверсия')+tile(rows.length,'Рассылок');
    root.querySelector('#ml-rows').innerHTML = rows.length ? rows.map(function(r){
      return '<tr><td><b>'+DG.esc(r.name)+'</b>'+(r.scen!=='—'?'<div style="color:var(--ink4);font-size:12px">сценарий: '+DG.esc(r.scen)+'</div>':'')+'</td>'
        + '<td><span class="badge off">'+r.t+'</span></td>'
        + '<td style="text-align:left">'+chans(r.chans)+'</td>'
        + '<td>'+r.date+'</td>'
        + '<td>'+(r.sent?DG.fmt(r.sent):'—')+'</td>'
        + '<td>'+(r.deliv?DG.fmt(r.deliv):'—')+'</td>'
        + '<td>'+(r.sent?r.conv+'%':'—')+'</td>'
        + '<td>'+statusCell(r)+'</td>'
        + '<td class="muted" style="white-space:nowrap">✎ ⧉ ▦</td></tr>';
    }).join('') : '<tr><td colspan="9" style="text-align:center;color:var(--ink4);padding:18px">Нет рассылок по фильтрам</td></tr>';
  }

  root.querySelector('#ml-type').addEventListener('click', function(e){
    var b=e.target.closest('[data-f]'); if(!b) return;
    root.querySelectorAll('#ml-type button').forEach(function(x){x.classList.remove('on');});
    b.classList.add('on'); state.type=b.getAttribute('data-f'); render();
  });
  root.querySelector('#ml-status').addEventListener('change', function(e){ state.status=e.target.value; render(); });

  // редактор
  var modal = root.querySelector('#ml-modal');
  root.querySelector('#ml-f-chan').innerHTML = M.channels.map(function(c){return '<option>'+DG.esc(c)+'</option>';}).join('');
  root.querySelector('#ml-f-aud').innerHTML = M.groups.map(function(g){return '<option>'+DG.esc(g)+'</option>';}).join('');
  root.querySelector('#ml-f-vars').innerHTML = M.vars.map(function(v){return '<span class="chip" data-var="'+v[0]+'" style="cursor:pointer">'+v[0]+'</span>';}).join('');
  function openModal(){ modal.hidden=false; }
  function closeModal(){ modal.hidden=true; }
  root.querySelector('#ml-new').addEventListener('click', openModal);
  root.querySelector('#ml-close').addEventListener('click', closeModal);
  root.querySelector('#ml-cancel').addEventListener('click', closeModal);
  modal.addEventListener('click', function(e){ if(e.target===modal) closeModal(); });
  root.querySelector('#ml-f-vars').addEventListener('click', function(e){
    var c=e.target.closest('[data-var]'); if(!c) return;
    var ta=root.querySelector('#ml-f-text'); ta.value += (ta.value && !/\s$/.test(ta.value)?' ':'')+c.getAttribute('data-var'); ta.focus();
  });
  root.querySelector('#ml-send').addEventListener('click', function(){ closeModal(); DG.toast('Рассылка отправлена на подтверждение'); });

  render();
});
