DG.page('mapdata/card', function(root){
  var branches = (window.DGDATA && window.DGDATA.branches) || [];
  var picker = root.querySelector('#fil-picker');
  var addrInput = root.querySelector('#card-addr');
  var listView = root.querySelector('#card-list-view');
  var editView = root.querySelector('#card-edit-view');
  var phTitle = root.querySelector('#card-ph-title');
  function shortAddr(a){ return a && a.length>28 ? a.slice(0,27)+'…' : (a||''); }

  /* ---------- Список филиалов (как «Организации» в Яндекс Бизнес) ---------- */
  function showList(){
    if(listView) listView.hidden=false;
    if(editView) editView.hidden=true;
    if(phTitle) phTitle.textContent='Данные карточки';
  }
  function showEdit(){
    if(listView) listView.hidden=true;
    if(editView) editView.hidden=false;
  }
  function initials(name){ return (name||'?').replace(/[«»"]/g,'').trim().slice(0,2).toUpperCase(); }
  var orgBody = root.querySelector('#org-rows');
  function statusBadge(){ return '<span class="org-badge ok">Работает</span>'; }
  function dataIcon(ok){ return ok
    ? '<span class="org-ic on" title="Данные заполнены"><svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><polyline points="20 6 9 17 4 12"/></svg></span>'
    : '<span class="org-ic off" title="Нет данных"><svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><polyline points="20 6 9 17 4 12"/></svg></span>'; }
  function promoIcon(on){ return '<span class="org-ic '+(on?'promo':'off')+'" title="'+(on?'Продвигается':'Без продвижения')+'"><svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><line x1="7" y1="17" x2="17" y2="7"/><polyline points="8 7 17 7 17 16"/></svg></span>'; }
  function renderOrgRows(q){
    if(!orgBody) return;
    q = (q||'').toLowerCase().trim();
    var rows = branches.map(function(b,i){ return {b:b,i:i}; }).filter(function(x){
      if(!q) return true;
      return (x.b.name+' '+x.b.addr).toLowerCase().indexOf(q)>=0;
    });
    orgBody.innerHTML = rows.length ? rows.map(function(x){
      var b=x.b;
      var rating = b.rating!=null ? '<b>'+b.rating.toFixed(1)+'</b> <span class="mut">('+b.total+')</span>' : '<span class="mut">—</span>';
      var promo = b.site>0;
      return '<tr class="org-row" data-i="'+x.i+'">'
        + '<td><div class="org-name"><span class="org-logo">'+initials(b.name)+'</span>'
        +   '<div><div class="org-nm">'+DG.esc(b.name)+'</div><div class="org-ad">Екатеринбург, '+DG.esc(b.addr)+'</div></div></div></td>'
        + '<td>★ '+rating+'</td>'
        + '<td>'+dataIcon(b.data!=null || b.verif)+'</td>'
        + '<td>'+promoIcon(promo)+'</td>'
        + '<td>'+statusBadge()+'</td></tr>';
    }).join('') : '<tr><td colspan="5" style="text-align:center;color:var(--ink4);padding:28px">Ничего не найдено</td></tr>';
    orgBody.querySelectorAll('.org-row').forEach(function(tr){
      tr.addEventListener('click', function(){ openEditor(+tr.getAttribute('data-i')); });
    });
  }
  var orgSearch = root.querySelector('#org-search');
  if(orgSearch) orgSearch.addEventListener('input', function(){ renderOrgRows(orgSearch.value); });
  renderOrgRows('');

  /* ---------- Плитки-переключатель в редакторе ---------- */
  function selectTile(t, scroll){
    if(!t || !picker) return;
    picker.querySelectorAll('.fil-tile').forEach(function(x){ x.classList.remove('active'); });
    t.classList.add('active');
    var b = branches[+t.getAttribute('data-i')];
    if(b && addrInput) addrInput.value = 'Екатеринбург, '+b.addr;
    if(scroll) t.scrollIntoView({block:'nearest', inline:'center'});
  }
  if(picker){
    picker.innerHTML = branches.map(function(b,i){
      return '<button class="fil-tile" data-i="'+i+'">'
        + '<span class="fil-tile-name">'+DG.esc(b.name)+'</span>'
        + '<span class="fil-tile-addr">'+DG.esc(shortAddr(b.addr))+'</span></button>';
    }).join('');
    picker.querySelectorAll('.fil-tile').forEach(function(t){
      t.addEventListener('click', function(){ selectTile(t, false); });
    });
  }
  function openEditor(i){
    showEdit();
    selectTile(picker && picker.querySelector('.fil-tile[data-i="'+i+'"]'), true);
  }
  var backBtn = root.querySelector('#card-back');
  if(backBtn) backBtn.addEventListener('click', showList);

  // Внешний вызов: открыть редактор конкретного филиала (из таблицы «Данные» / модалки)
  window.DGCard = {
    selectByName: function(name){
      var i = branches.map(function(b){return b.name;}).indexOf(name);
      if(i<0) return;
      openEditor(i);
    }
  };
  showList();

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
