DG.page('mapdata/photos', function(root){
  var CDN = 'https://cdn.jsdelivr.net/gh/webdailygrow/reviews@main/';
  function pimg(n){ return CDN + (((n-1)%8)+1) + '.webp'; }

  var saveBtn = root.querySelector('#ph-save');
  function markDirty(){ if(saveBtn) saveBtn.style.display=''; }
  if(saveBtn) saveBtn.addEventListener('click', function(){ saveBtn.style.display='none'; DG.toast('Порядок сохранён и отправлен на площадки'); });

  /* ---- Филиал ---- */
  var branches = (window.DGDATA && window.DGDATA.branches) || [{name:'Точно-сочно Высоцкого'}];
  var brSel = root.querySelector('#ph-branch');
  if(brSel) brSel.innerHTML = branches.map(function(b){ return '<option>'+DG.esc(b.name)+'</option>'; }).join('');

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
    container.addEventListener('dragend', function(){ if(dragEl){ dragEl.classList.remove('dragging'); markDirty(); } dragEl=null; });
    container.addEventListener('dragover', function(e){
      e.preventDefault(); if(!dragEl) return;
      var t = e.target.closest(selector);
      if(!t || t===dragEl || t.classList.contains('no-drag')) return;
      var r = t.getBoundingClientRect();
      container.insertBefore(dragEl, (e.clientY - r.top) > r.height/2 ? t.nextSibling : t);
    });
  }

  /* ---- Фотографии: платформы ---- */
  var PH_COUNT = { ya:50, gis:22 };
  var grid = root.querySelector('#ph-grid');
  var curPlat = 'ya';
  function renderGrid(plat){
    curPlat = plat;
    var n = plat==='gis' ? 8 : 12, start = plat==='gis' ? 3 : 1, html='';
    for(var i=0;i<n;i++){
      html += '<div class="ph-tile" draggable="true" style="background-image:url('+pimg(start+i)+')">'
        + '<span class="ph-tile-badge">Опубликовано</span>'
        + '<button class="ph-del" title="Удалить фото">🗑</button></div>';
    }
    if(grid){ grid.innerHTML = html; makeSortable(grid, '.ph-tile'); }
    var title = root.querySelector('#ph-grid-title');
    if(title) title.textContent = 'Фото на '+(plat==='gis'?'2ГИС':'Яндекс')+': '+PH_COUNT[plat];
  }
  renderGrid('ya');
  if(grid){
    grid.addEventListener('click', function(e){
      var del = e.target.closest('.ph-del'); if(!del) return;
      var tile = del.closest('.ph-tile');
      DG.confirm({ title:'Удалить фотографию?', danger:true, okText:'Удалить',
        message:'Фотография будет снята с площадок после модерации. Действие можно отменить только повторной загрузкой.',
        onOk:function(){ tile.remove(); PH_COUNT[curPlat]=Math.max(0,PH_COUNT[curPlat]-1); var t=root.querySelector('#ph-grid-title'); if(t)t.textContent='Фото на '+(curPlat==='gis'?'2ГИС':'Яндекс')+': '+PH_COUNT[curPlat]; DG.toast('Фотография удалена'); } });
    });
  }

  /* ---- топбар: площадки + вкладки + действия ---- */
  var topbar = root.querySelector('#ph-topbar');
  var uploadBtn = root.querySelector('#ph-upload');
  function setTab(id){
    topbar.querySelectorAll('.ph-tab').forEach(function(t){ t.classList.toggle('on', t.getAttribute('data-tab')===id); });
    root.querySelectorAll('.ph-panel').forEach(function(p){ p.hidden = p.getAttribute('data-panel')!==id; });
    topbar.querySelectorAll('.ph-plat').forEach(function(b){ b.style.display = id==='photos' ? '' : 'none'; });
    root.querySelector('.ph-sep').style.display = id==='photos' ? '' : 'none';
    if(uploadBtn) uploadBtn.style.display = (id==='log') ? 'none' : '';
  }
  if(topbar){
    topbar.addEventListener('click', function(e){
      var plat = e.target.closest('.ph-plat');
      if(plat){ topbar.querySelectorAll('.ph-plat').forEach(function(x){ x.classList.toggle('on', x===plat); }); renderGrid(plat.getAttribute('data-plat')); return; }
      var tab = e.target.closest('.ph-tab');
      if(tab){ setTab(tab.getAttribute('data-tab')); }
    });
  }
  if(uploadBtn) uploadBtn.addEventListener('click', function(){ DG.toast('Выберите фото или видео для загрузки на площадки'); });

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

  setTab('photos');
});
