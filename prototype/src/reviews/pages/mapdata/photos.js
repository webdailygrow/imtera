DG.page('mapdata/photos', function(root){
  var CDN = 'https://cdn.jsdelivr.net/gh/webdailygrow/reviews@main/';
  function pimg(n){ return CDN + (((n-1)%8)+1) + '.webp'; }

  // Статус синхронизации. Сохранить = в проект (не на площадки), Обновить = отправка на площадки.
  var pending = 3;    // сохранено в проекте, но ещё не отправлено на площадки
  var unsaved = 0;    // правки, не сохранённые даже в проекте
  var lastUpdate = '2 дня назад';
  var syncEl = root.querySelector('#ph-sync');
  function updSync(){
    if(!syncEl) return;
    var s = 'Обновлено '+lastUpdate+' · ждут отправки: <b id="ph-pending">'+pending+'</b>';
    if(unsaved>0) s += ' · <span style="color:var(--warn)">не сохранено: '+unsaved+'</span>';
    syncEl.innerHTML = s;
  }
  function markEdit(){ unsaved++; updSync(); }
  var saveBtn = root.querySelector('#ph-save');
  var updateBtn = root.querySelector('#ph-update');
  if(saveBtn) saveBtn.addEventListener('click', function(){
    if(unsaved===0){ DG.toast('Нет новых изменений для сохранения'); return; }
    pending += unsaved; unsaved = 0; updSync();
    DG.toast('Сохранено в проекте. На площадки пока не отправлено');
  });
  if(updateBtn) updateBtn.addEventListener('click', function(){
    var total = pending + unsaved;
    if(total===0){ DG.toast('Нет изменений для отправки на площадки'); return; }
    pending = 0; unsaved = 0; lastUpdate = 'только что'; updSync();
    DG.toast('Данные отправлены на площадки: '+total);
  });

  /* ---- Филиал: комбобокс с полнотекстовым поиском по названию и адресу ---- */
  var branches = (window.DGDATA && window.DGDATA.branches) || [{name:'Точно-сочно Высоцкого', addr:''}];
  var combo = root.querySelector('#ph-combo');
  var brInput = root.querySelector('#ph-branch-input');
  var brList = root.querySelector('#ph-combo-list');
  var brCur = branches[0];
  function brLabel(b){ return b.name + (b.addr ? ' · Екатеринбург, '+b.addr : ''); }
  function renderBrList(q){
    q = (q||'').toLowerCase().trim();
    var items = branches.filter(function(b){
      if(!q) return true;
      return (b.name+' '+(b.addr||'')).toLowerCase().indexOf(q) >= 0;
    });
    brList.innerHTML = items.length ? items.map(function(b){
      var i = branches.indexOf(b);
      var cls = 'ph-combo-item' + (b===brCur ? ' on' : '');
      return '<div class="'+cls+'" data-i="'+i+'"><div class="ph-combo-nm">'+DG.esc(b.name)+'</div>'
        + (b.addr ? '<div class="ph-combo-ad">Екатеринбург, '+DG.esc(b.addr)+'</div>' : '') + '</div>';
    }).join('') : '<div class="ph-combo-empty">Ничего не найдено</div>';
  }
  function openList(){ renderBrList(brInput.value===brLabel(brCur)?'':brInput.value); brList.hidden=false; combo.classList.add('open'); }
  function closeList(){ brList.hidden=true; combo.classList.remove('open'); }
  function pickBranch(b){ brCur=b; brInput.value=brLabel(b); closeList(); }
  if(combo && brInput && brList){
    brInput.value = brLabel(brCur);
    brInput.addEventListener('focus', function(){ brInput.select(); openList(); });
    brInput.addEventListener('input', function(){ renderBrList(brInput.value); brList.hidden=false; combo.classList.add('open'); });
    brList.addEventListener('mousedown', function(e){
      var it = e.target.closest('.ph-combo-item'); if(!it) return;
      e.preventDefault(); pickBranch(branches[+it.getAttribute('data-i')]);
    });
    brInput.addEventListener('blur', function(){ setTimeout(function(){ if(brInput.value.trim()==='' || !branches.some(function(b){return brLabel(b)===brInput.value;})) brInput.value=brLabel(brCur); closeList(); }, 120); });
    document.addEventListener('click', function(e){ if(combo && !combo.contains(e.target)) closeList(); });
  }

  /* ---- drag-and-drop (перетаскивание для изменения порядка) ---- */
  function makeSortable(container, selector){
    if(!container || container.__sortable) return; container.__sortable = 1;
    var dragEl = null;
    container.addEventListener('dragstart', function(e){
      var t = e.target.closest(selector);
      if(!t || t.classList.contains('no-drag') || e.target.closest('.ph-del')){ e.preventDefault(); return; }
      dragEl = t; t.classList.add('dragging');
      try{ e.dataTransfer.effectAllowed='move'; e.dataTransfer.setData('text/plain',''); }catch(_){}
    });
    container.addEventListener('dragend', function(){ if(dragEl){ dragEl.classList.remove('dragging'); markEdit(); } dragEl=null; });
    container.addEventListener('dragover', function(e){
      e.preventDefault(); if(!dragEl) return;
      var t = e.target.closest(selector);
      if(!t || t===dragEl || t.classList.contains('no-drag')) return;
      var r = t.getBoundingClientRect();
      container.insertBefore(dragEl, (e.clientY - r.top) > r.height/2 ? t.nextSibling : t);
    });
  }

  /* ---- Фотографии и видео: платформы ---- */
  var PH_COUNT = { ya:50, gis:22 };
  var grid = root.querySelector('#ph-grid');
  var curPlat = 'ya';
  var curType = 'all';   // all | photo | video

  // состав медиатеки по площадке: фото + несколько видео
  function mediaOf(plat){
    var items=[], np = plat==='gis' ? 8 : 12, start = plat==='gis' ? 3 : 1;
    for(var i=0;i<np;i++) items.push({type:'photo', n:start+i});
    var nv = plat==='gis' ? 1 : 2;
    for(var j=0;j<nv;j++) items.push({type:'video', n:start+j});
    return items;
  }
  function tileHtml(it){
    var vid = it.type==='video';
    return '<div class="ph-tile'+(vid?' ph-tile-video':'')+'" draggable="true" style="background-image:url('+pimg(it.n)+')">'
      + '<span class="ph-tile-badge">Опубликовано</span>'
      + (vid ? '<span class="ph-tile-type">Видео</span><span class="ph-play">▶</span>' : '')
      + '<button class="ph-del" title="Удалить">🗑</button></div>';
  }
  function updTypeCounts(plat){
    var m = mediaOf(plat);
    var ph = m.filter(function(x){return x.type==='photo';}).length;
    var vd = m.filter(function(x){return x.type==='video';}).length;
    var set=function(id,v){ var e=root.querySelector(id); if(e) e.textContent=v; };
    set('#ph-t-all', ph+vd); set('#ph-t-photo', ph); set('#ph-t-video', vd);
  }
  // общее число медиа на площадке — в самом фильтре площадок
  function setPlatCounts(){
    ['ya','gis'].forEach(function(p){ var e=root.querySelector('#ph-cnt-'+p); if(e) e.textContent = mediaOf(p).length; });
  }
  function renderGrid(plat){
    curPlat = plat;
    var m = mediaOf(plat).filter(function(it){ return curType==='all' || it.type===curType; });
    if(grid){ grid.innerHTML = m.map(tileHtml).join(''); makeSortable(grid, '.ph-tile'); }
    updTypeCounts(plat);
  }
  setPlatCounts();
  // переключатель типа контента: Все / Фото / Видео
  var typeFlt = root.querySelector('#ph-type');
  if(typeFlt) typeFlt.addEventListener('click', function(e){
    var b = e.target.closest('.date-btn'); if(!b) return;
    typeFlt.querySelectorAll('.date-btn').forEach(function(x){ x.classList.remove('active'); });
    b.classList.add('active');
    curType = b.getAttribute('data-type');
    renderGrid(curPlat);
  });
  renderGrid('ya');
  if(grid){
    grid.addEventListener('click', function(e){
      var del = e.target.closest('.ph-del'); if(!del) return;
      var tile = del.closest('.ph-tile');
      var isVideo = tile.classList.contains('ph-tile-video');
      DG.confirm({ title: isVideo?'Удалить видео?':'Удалить фотографию?', danger:true, okText:'Удалить',
        message:'Файл будет снят с площадок после модерации. Действие можно отменить только повторной загрузкой.',
        onOk:function(){ tile.remove();
          // уменьшаем счётчики: общий по площадке и по типу
          var dec=function(id){ var e=root.querySelector(id); if(e) e.textContent=Math.max(0,(+e.textContent||0)-1); };
          dec('#ph-cnt-'+curPlat); dec('#ph-t-all'); dec(isVideo?'#ph-t-video':'#ph-t-photo');
          markEdit(); DG.toast(isVideo?'Видео удалено':'Фотография удалена'); } });
    });
  }

  /* ---- топбар: филиал + площадки + вкладки + действия ---- */
  var topbar = root.querySelector('#ph-topbar');
  var platGrp = root.querySelector('#ph-platgrp');
  function setTab(id){
    topbar.querySelectorAll('.ph-tab').forEach(function(t){ t.classList.toggle('on', t.getAttribute('data-tab')===id); });
    root.querySelectorAll('.ph-panel').forEach(function(p){ p.hidden = p.getAttribute('data-panel')!==id; });
    // площадки — только на вкладке «Фотографии»
    if(platGrp) platGrp.style.display = id==='photos' ? '' : 'none';
  }
  if(topbar){
    topbar.addEventListener('click', function(e){
      var plat = e.target.closest('.ph-platb');
      if(plat){ platGrp.querySelectorAll('.ph-platb').forEach(function(x){ x.classList.toggle('on', x===plat); }); renderGrid(plat.getAttribute('data-plat')); return; }
      var tab = e.target.closest('.ph-tab');
      if(tab){ setTab(tab.getAttribute('data-tab')); }
    });
  }

  /* ---- Истории ---- */
  var STORIES = [
    {t:'Новинки осени', n:1}, {t:'Хорошее место!', n:2}, {t:'Что такое янтык?', n:3},
    {t:'Чир-чир', n:4}, {t:'О нас', n:5}, {t:'Заказ без очереди', n:6}
  ];
  var sg = root.querySelector('#stories-grid');
  if(sg){
    var html = '<div class="ph-story ph-story-new no-drag"><div class="ph-story-plus">+</div><div class="ph-story-cap">Новая история</div></div>';
    html += STORIES.map(function(s){
      return '<div class="ph-story" draggable="true" style="background-image:url('+pimg(s.n)+')">'
        + '<button class="ph-del ph-del-story" title="Удалить историю">🗑</button>'
        + '<div class="ph-story-ttl">'+DG.esc(s.t)+'</div></div>';
    }).join('');
    sg.innerHTML = html;
    makeSortable(sg, '.ph-story');
    sg.addEventListener('click', function(e){
      var del = e.target.closest('.ph-del'); if(!del) return;
      var st = del.closest('.ph-story');
      DG.confirm({ title:'Удалить историю?', danger:true, okText:'Удалить',
        message:'История будет удалена с площадок. Это действие необратимо.',
        onOk:function(){ st.remove(); DG.toast('История удалена'); } });
    });
  }

  /* ---- История изменений ---- */
  var LOG = [
    {st:'На рассмотрении', act:'Добавление фотографии', date:'28.10.2026 · 15:51', who:'otchetimtera', n:5},
    {st:'На рассмотрении', act:'Удаление фотографии', date:'28.10.2026 · 15:50', who:'otchetimtera', n:2},
    {st:'Принято', act:'Изменение часов работы', date:'27.10.2026 · 11:20', who:'dailygrow', n:0},
    {st:'Принято', act:'Добавление фотографии', date:'26.10.2026 · 18:55', who:'dailygrow', n:3}
  ];
  var ll = root.querySelector('#log-list');
  if(ll){
    ll.innerHTML = LOG.map(function(x){
      var cls = x.st==='Принято' ? 'ok' : 'pend';
      var thumb = x.n ? '<span class="log-thumb" style="background-image:url('+pimg(x.n)+')"></span>' : '<span class="log-thumb log-thumb-doc">⟳</span>';
      return '<div class="log-item"><div class="log-left">'+thumb
        + '<div><span class="log-badge '+cls+'">Заявка: '+x.st+'</span>'
        + '<div class="log-act">'+DG.esc(x.act)+'</div></div></div>'
        + '<div class="log-meta"><div>'+x.date+'</div><div class="log-who">'+DG.esc(x.who)+'</div></div></div>';
    }).join('');
  }

  /* ---- Обзор по сети: таблица филиалов с количеством фото/видео на площадках ---- */
  var ovWrap = root.querySelector('#ph-overview');
  var detail = root.querySelector('#ph-detail');
  var ovRows = root.querySelector('#ph-ov-rows');
  var ovSearch = root.querySelector('#ph-ov-search');
  var backBtn = root.querySelector('#ph-back');
  function seedN(s){ var h=5; for(var i=0;i<s.length;i++) h=(h*33+s.charCodeAt(i))%100000; return h; }
  function inits(name){ return name.replace(/[^A-Za-zА-Яа-я0-9 ]/g,'').trim().split(/\s+/).slice(0,2).map(function(w){return w[0];}).join('').toUpperCase(); }
  function mediaCounts(b){ var h=seedN(b.name); return { ya:7+h%60, gis:4+((h>>3)%55) }; }
  function renderOverview(q){
    if(!ovRows) return;
    q = (q||'').toLowerCase().trim();
    var list = branches.filter(function(b){ return !q || (b.name+' '+(b.addr||'')).toLowerCase().indexOf(q)>=0; });
    ovRows.innerHTML = list.length ? list.map(function(b){
      var i=branches.indexOf(b), c=mediaCounts(b);
      return '<tr data-i="'+i+'">'
        + '<td><div class="fbt-br"><span class="fbt-ava">'+DG.esc(inits(b.name))+'</span>'
        +   '<span class="fbt-nm"><b>'+DG.esc(b.name)+'</b><span>'+DG.esc(b.addr?('Екатеринбург, '+b.addr):'')+'</span></span></div></td>'
        + '<td class="c"><span class="fbt-num">'+c.ya+'</span></td>'
        + '<td class="c"><span class="fbt-num">'+c.gis+'</span></td>'
        + '<td class="c"><span class="fbt-dash">—</span></td></tr>';
    }).join('') : '<tr><td colspan="4" style="text-align:center;color:var(--ink4);padding:22px">Ничего не найдено</td></tr>';
  }
  function openDetail(b){
    if(b) pickBranch(b);
    if(ovWrap) ovWrap.hidden=true; if(detail) detail.hidden=false;
    setTab('photos');
    var yb=root.querySelector('.ph-platb[data-plat="ya"]');
    if(yb){ root.querySelectorAll('.ph-platb').forEach(function(x){x.classList.remove('on');}); yb.classList.add('on'); }
    renderGrid('ya');
    window.scrollTo({top:0});
  }
  function showOverview(){ if(detail) detail.hidden=true; if(ovWrap) ovWrap.hidden=false; window.scrollTo({top:0}); }
  if(ovRows) ovRows.addEventListener('click', function(e){ var tr=e.target.closest('tr[data-i]'); if(!tr) return; openDetail(branches[+tr.getAttribute('data-i')]); });
  if(ovSearch) ovSearch.addEventListener('input', function(){ renderOverview(ovSearch.value); });
  if(backBtn) backBtn.addEventListener('click', showOverview);
  renderOverview('');

  setTab('photos');
  updSync();
});
