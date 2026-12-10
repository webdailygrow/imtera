DG.page('mapdata/card', function(root){
  var branches = (window.DGDATA && window.DGDATA.branches) || [];
  var listView = root.querySelector('#card-list-view');
  var editView = root.querySelector('#card-edit-view');
  var phTitle  = root.querySelector('#card-ph-title');

  /* ---------- список/редактор ---------- */
  function showList(){ if(listView)listView.hidden=false; if(editView)editView.hidden=true; if(phTitle)phTitle.textContent='Данные карточки'; }
  function showEdit(){ if(listView)listView.hidden=true; if(editView)editView.hidden=false; }
  function initials(name){ return (name||'?').replace(/[«»"]/g,'').trim().slice(0,2).toUpperCase(); }

  var orgBody = root.querySelector('#org-rows');
  /* динамика/верификация по филиалам — те же демо-значения, что в таблице дашборда (Аналитика) */
  var PLAT_ICO={ ya:'https://raw.githubusercontent.com/webdailygrow/icons/main/ymaps.webp', gis:'https://raw.githubusercontent.com/webdailygrow/icons/main/2gis.webp' };
  var DYN={ 'Дацюк Арена':[6,12,-8,0],'Дивс':[9,22,4,0],'Навертели 8 марта':[6,64,12,18],'Навертели Высоцкого':[4,30,10,15],'Навертели Ясная':[-2,8,-5,6],'Навертели, Сулимова,46':null,'Столовая Ремарк':[3,5,-4,0],'Точно Сочно ТК Докер':[7,18,9,12],'Точно-сочно 8 марта':[5,10,6,8],'Точно-сочно Высоцкого':[6,28,14,22],'Точно-сочно Ясная':[-3,4,-2,5] };
  var VERIF={ 'Дацюк Арена':[1,0],'Дивс':[0,1],'Навертели 8 марта':[1,0],'Навертели Высоцкого':[0,1],'Навертели Ясная':[0,0],'Навертели, Сулимова,46':[0,0],'Столовая Ремарк':[1,0],'Точно Сочно ТК Докер':[1,1],'Точно-сочно 8 марта':[1,1],'Точно-сочно Высоцкого':[1,1],'Точно-сочно Ясная':[0,1] };
  function dBadge(p){ if(p==null||p===0) return ''; var up=p>0; return ' <span class="stat-delta '+(up?'pos':'neg')+'" style="font-size:11px">'+(up?'↑':'↓')+' '+Math.abs(p)+'%</span>'; }
  function verifCell(name){
    var v=VERIF[name]||[0,0];
    function ico(src,on,t,plat){ return '<img class="verif-ico'+(on?'':' off')+'" data-navplat="'+plat+'" src="'+src+'" alt="'+t+'" title="Открыть '+t+(on?' · подтверждена':'')+'">'; }
    return '<span class="verif-wrap">'+ico(PLAT_ICO.ya,v[0],'Яндекс','ya')+ico(PLAT_ICO.gis,v[1],'2ГИС','gis')+'</span>';
  }
  function dataTd(b){
    var s=DG.dataScore(b), d=DYN[b.name];
    var delta='';
    if(d!=null){ var p=Math.round(d[0]/4); if(p){ var up=p>0; delta=' <span class="stat-delta '+(up?'pos':'neg')+'" style="font-size:11px">'+(up?'↑':'↓')+' '+Math.abs(p)+'</span>'; } }
    return '<td><b style="color:var(--ink)">'+s+'</b>'+delta+'</td>';
  }
  function photosOf(b){ return Math.max(3, Math.round((b.views||0)/180)); }
  function newPhotos(b){ return (b.nw||0)>5?2:((b.nw||0)>0?1:0); }
  function prodCount(b){ return 12 + ((b.views||0)%41); }
  function prodDelta(b){ var p=((b.views||0)%4)+1; return ' <span class="stat-delta pos" style="font-size:11px">↑ '+p+'</span>'; }

  /* сортировка списка по столбцам (как в дашборде) */
  // по умолчанию — сортировка по верификации по возрастанию (сначала без верификации)
  var sortState={ key:'verif', dir:1 };
  function sortVal(b,key){
    switch(key){
      case 'data':   return DG.dataScore(b);
      case 'rating': return b.rating!=null?b.rating:-1;
      case 'photos': return photosOf(b);
      case 'products': return prodCount(b);
      case 'views':  return b.views||0;
      case 'routes': return b.routes||0;
      case 'calls':  return b.calls||0;
      case 'site':   return b.site||0;
      case 'verif':  var v=VERIF[b.name]||[0,0]; return v[0]+v[1];
      default:       return 0;
    }
  }
  function renderOrgRows(q){
    if(!orgBody) return;
    q = (q||'').toLowerCase().trim();
    var mut='<span class="mut">—</span>';
    var rows = branches.map(function(b,i){ return {b:b,i:i}; }).filter(function(x){
      return !q || (x.b.name+' '+x.b.addr).toLowerCase().indexOf(q)>=0;
    });
    if(sortState.key){
      rows.sort(function(a,c){ return (sortVal(a.b,sortState.key)-sortVal(c.b,sortState.key))*sortState.dir; });
    }
    orgBody.innerHTML = rows.length ? rows.map(function(x){
      var b=x.b, d=DYN[b.name], noData=(d==null);
      var rating = b.rating!=null ? '<b>'+b.rating.toFixed(1)+'</b> <span class="mut">('+(b.total||0)+')</span>' : mut;
      var ph = photosOf(b), phNew=newPhotos(b);
      var photoCell = ph + (phNew?' <span class="ph-new">+'+phNew+'</span>':'');
      return '<tr class="org-row" data-i="'+x.i+'">'
        + '<td><div class="org-name"><span class="org-logo">'+initials(b.name)+'</span>'
        +   '<div><div class="org-nm">'+DG.esc(b.name)+'</div><div class="org-ad">Екатеринбург, '+DG.esc(b.addr)+'</div></div></div></td>'
        + dataTd(b)
        + '<td class="cell-link" data-nav="reviews" title="Открыть отзывы">'+rating+'</td>'
        + '<td class="cell-link" data-nav="photos" title="Открыть фото">'+photoCell+'</td>'
        + '<td class="cell-link" data-nav="products" title="Открыть товары и услуги">'+prodCount(b)+prodDelta(b)+'</td>'
        + '<td>'+(noData?mut:DG.fmt(b.views)+dBadge(d[0]))+'</td>'
        + '<td>'+(noData?mut:b.routes+dBadge(d[1]))+'</td>'
        + '<td>'+(noData?mut:b.calls+dBadge(d[2]))+'</td>'
        + '<td>'+(noData?mut:b.site+dBadge(d[3]))+'</td>'
        + '<td>'+verifCell(b.name)+'</td></tr>';
    }).join('') : '<tr><td colspan="10" style="text-align:center;color:var(--ink4);padding:28px">Ничего не найдено</td></tr>';
    orgBody.querySelectorAll('.org-row').forEach(function(tr){
      tr.addEventListener('click', function(e){
        var navp=e.target.closest('[data-navplat]');
        if(navp){ openEditor(+tr.getAttribute('data-i'), navp.getAttribute('data-navplat')); return; }
        var nav=e.target.closest('[data-nav]');
        if(nav){ var t=nav.getAttribute('data-nav'); if(t==='photos'){ DG.go('mapdata/photos'); } else if(t==='products'){ DG.go('mapdata/products'); } else { DG.go('reviews/list'); } return; }
        openEditor(+tr.getAttribute('data-i'));
      });
    });
  }
  var orgSearch = root.querySelector('#org-search');
  if(orgSearch) orgSearch.addEventListener('input', function(){ renderOrgRows(orgSearch.value); });
  var orgHead = root.querySelector('#org-head');
  if(orgHead){
    orgHead.querySelectorAll('th.th-sort').forEach(function(th){
      th.addEventListener('click', function(){
        var key=th.getAttribute('data-sort');
        if(sortState.key===key){ sortState.dir=-sortState.dir; }
        else { sortState.key=key; sortState.dir=-1; }
        orgHead.querySelectorAll('th.th-sort').forEach(function(t){ t.classList.remove('asc','desc'); });
        th.classList.add(sortState.dir>0?'asc':'desc');
        renderOrgRows(orgSearch?orgSearch.value:'');
      });
    });
    // отразить сортировку по умолчанию (верификация, по возрастанию)
    if(sortState.key){
      var defTh=orgHead.querySelector('th.th-sort[data-sort="'+sortState.key+'"]');
      if(defTh) defTh.classList.add(sortState.dir>0?'asc':'desc');
    }
  }
  renderOrgRows('');

  /* ---------- редактор: данные филиалов для селектора ---------- */
  var editorBranches = branches.map(function(b){
    return { name:b.name, phone:'+7 (343) '+(100+(b.total||0)%900)+'-'+(10+(b.nw||0)%89)+'-'+(10+(b.ans||0)%89),
             address:'Екатеринбург, '+b.addr, desc:'Кафе домашней кухни.', score:DG.dataScore(b) };
  });
  window.__ddcBranches = editorBranches;

  var sel = root.querySelector('#editor-branch');
  if(sel){
    sel.innerHTML = editorBranches.map(function(b,i){
      return '<option value="'+i+'">'+DG.esc(b.name)+' — балл '+b.score+'</option>';
    }).join('');
  }

  function openEditor(i, plat){
    showEdit();
    if(sel){ sel.value = String(i); }
    if(window.setEditorBranch) window.setEditorBranch(i);
    if(plat && plat!=='ya'){
      var idx = plat==='gis'?1:2;
      var tab=document.querySelectorAll('.ddc .plat-tabs .plat-tab')[idx];
      if(tab && window.setPlat) window.setPlat(tab);
    }
  }
  var backBtn = root.querySelector('#card-back');
  if(backBtn) backBtn.addEventListener('click', showList);
  window.DGCard = { selectByName:function(name){ var i=branches.map(function(b){return b.name;}).indexOf(name); if(i>=0) openEditor(i); } };
  showList();
  // клик по пункту меню «Данные» всегда возвращает к списку филиалов
  DG.onShow('mapdata/card', showList);

  // клик по карточке площадки справа переключает левый редактор на эту площадку
  var pstatWrap = root.querySelector('.ddc .platform-status');
  if(pstatWrap){
    pstatWrap.addEventListener('click', function(e){
      var c=e.target.closest('.pstat-card[data-plat]'); if(!c) return;
      var plat=c.getAttribute('data-plat');
      var idx = plat==='ya'?0:(plat==='gis'?1:2);
      var tab=document.querySelectorAll('.ddc .plat-tabs .plat-tab')[idx];
      if(tab && window.setPlat) window.setPlat(tab);
    });
  }

  /* ===== JS редактора (перенос 1:1 из dailygrow_data.html) ===== */
  var GENERATED_DESC = 'Кафе домашней кухни рядом с центром. Готовим из свежих продуктов, бизнес-ланчи, выпечка и кофе навынос. Быстрое обслуживание и уютный зал. Доставка и еда навынос. Работаем каждый день.';

  /* ---------- площадки: своя версия карточки на Яндекс / 2ГИС / Google ---------- */
  var PLAT='ya';
  var CONFIRM_REASON={
    ya:'Яндекс требует подтверждать данные раз в 3 месяца кнопкой «Данные актуальны». Нажмём за вас.',
    gis:'2ГИС просит подтвердить: данные не проверялись больше 3 месяцев. Нажмём кнопку «Данные верны» за вас.',
    go:'Google просит подтвердить актуальность данных карточки.'
  };
  // демо-профиль: где Яндекс только для просмотра (аккаунт dailygrowteam не добавлен)
  // и где площадка просит подтвердить актуальность
  var BRANCH_META={
    'Столовая Ремарк':        { yaLock:true, confirm:{gis:true} },
    'Навертели, Сулимова,46': { yaLock:true },
    'Дацюк Арена':            { yaLock:true },
    'Навертели Высоцкого':    { confirm:{gis:true} },
    'Точно-сочно Высоцкого':  { confirm:{gis:true} }
  };
  var confirmed={};
  function platValues(b, plat){
    var slug='tochnosochno.ru';
    if(plat==='gis') return { name:b.name+', гриль-маркет', site:'https://'+slug, addr:b.address, cats:['Быстрое питание','Доставка еды'], rubric:'2ГИС' };
    if(plat==='go')  return { name:b.name, site:'https://'+slug, addr:b.address, cats:['Fast food restaurant','Cafe'], rubric:'Google' };
    return { name:b.name, site:'http://'+slug, addr:b.address, cats:['Быстрое питание','Кафе'], rubric:'Яндекс' };
  }
  function curBranch(){ return editorBranches[+(sel?sel.value:0)]||editorBranches[0]; }
  function setLeftDisabled(on){
    var left=document.getElementById('ed-left'); if(!left) return;
    left.style.opacity = on?'.6':'';
    left.querySelectorAll('input,textarea,button,select').forEach(function(el){ el.disabled=on; });
  }
  function highlightPstat(plat){
    document.querySelectorAll('.ddc .pstat-card[data-plat]').forEach(function(c){
      var on=c.getAttribute('data-plat')===plat;
      c.style.outline = on?'2px solid var(--accent)':'';
      c.style.outlineOffset = on?'1px':'';
    });
  }
  function applyPlatform(plat){
    PLAT=plat; var b=curBranch(); if(!b) return;
    var meta=BRANCH_META[b.name]||{}, v=platValues(b, plat);
    var set=function(id,val){ var el=document.getElementById(id); if(el) el.value=val; };
    set('ed-name', v.name); set('ed-site', v.site); set('ed-address', v.addr);
    var cl=document.getElementById('cat-list');
    if(cl) cl.innerHTML=v.cats.map(function(c){ return '<div class="cat-chip">'+DG.esc(c)+' <span class="cat-chip-del" onclick="removeChip(this)">×</span></div>'; }).join('');
    // Яндекс — только просмотр, если нет доступа
    var locked=(plat==='ya' && !!meta.yaLock);
    var lock=document.getElementById('ya-lock'); if(lock) lock.style.display=locked?'flex':'none';
    setLeftDisabled(locked);
    // кнопка «Подтвердить актуальность» — только если площадка сама просит
    var cb=document.getElementById('confirm-actual');
    if(cb){
      var needs = !!(meta.confirm && meta.confirm[plat]) && !confirmed[b.name+'|'+plat];
      cb.style.display = needs?'inline-flex':'none';
      if(needs){ cb.disabled=false; cb.title=CONFIRM_REASON[plat]; }
    }
    highlightPstat(plat);
  }
  window.confirmActuality = function(btn){
    var b=curBranch(); confirmed[b.name+'|'+PLAT]=true; btn.disabled=true;
    btn.innerHTML='✓ Актуальность подтверждена';
    setTimeout(function(){ btn.style.display='none'; btn.disabled=false; }, 1500);
  };
  window.setEditorBranch = function(idx){
    var b = editorBranches[+idx]; if(!b) return;
    var set=function(id,v){ var el=document.getElementById(id); if(el) el.value=v; };
    set('ed-phone', b.phone);
    var dt=document.getElementById('desc-text'); if(dt){ dt.value=b.desc; window.updateDescCounter&&window.updateDescCounter(); }
    // сброс на вкладку Яндекс
    document.querySelectorAll('.ddc .plat-tabs .plat-tab').forEach(function(t,i){ t.classList.toggle('active', i===0); });
    applyPlatform('ya');
    var res=document.getElementById('pub-result');
    if(res){ res.style.display='none'; res.innerHTML=''; }
  };
  window.setPlat = function(el){
    el.closest('.plat-tabs').querySelectorAll('.plat-tab').forEach(function(t){ t.classList.remove('active'); });
    el.classList.add('active');
    var plat = el.querySelector('.plat-dot-ya')?'ya':(el.querySelector('.plat-dot-2g')?'gis':'go');
    applyPlatform(plat);
  };
  window.genDescription = function(){
    var regen=document.getElementById('desc-regen'), skel=document.getElementById('desc-skel'),
        text=document.getElementById('desc-text'), hint=document.getElementById('desc-keywords-hint');
    regen.disabled=true; text.style.display='none'; hint.style.display='none'; skel.style.display='flex';
    setTimeout(function(){ skel.style.display='none'; text.style.display='block'; text.value=GENERATED_DESC;
      hint.style.display='block'; window.updateDescCounter(); regen.disabled=false; }, 1600);
  };
  window.updateDescCounter = function(){
    var t=document.getElementById('desc-text'); if(!t) return;
    document.getElementById('desc-counter').textContent = t.value.length + ' из 250 симв. (Яндекс)';
  };
  window.addCat = function(name, btnId){
    var btn=document.getElementById(btnId); if(!btn||btn.classList.contains('added')) return;
    btn.textContent='✓ Добавлено'; btn.classList.add('added');
    var chip=document.createElement('div'); chip.className='cat-chip';
    chip.innerHTML=DG.esc(name)+' <span class="cat-chip-del" onclick="removeChip(this)">×</span>';
    document.getElementById('cat-list').appendChild(chip);
  };
  window.removeChip = function(el){ el.closest('.cat-chip').remove(); };
  function addChip(listId, name){
    var l=document.getElementById(listId); if(!l) return;
    var c=document.createElement('div'); c.className='cat-chip';
    c.innerHTML=DG.esc(name)+' <span class="cat-chip-del" onclick="removeChip(this)">×</span>';
    l.appendChild(c);
  }
  window.addAttrSug = function(name, btnId){
    var b=document.getElementById(btnId);
    if(b && !b.classList.contains('added')){ b.textContent='✓ Добавлено'; b.classList.add('added'); }
    addChip('attr-list', name);
  };
  window.addAttrFromSel = function(sel){ if(!sel.value) return; addChip('attr-list', sel.value); sel.selectedIndex=0; };
  window.addCatFromSel  = function(sel){ if(!sel.value) return; addChip('cat-list',  sel.value); sel.selectedIndex=0; };
  window.saveDraft = function(){
    var r=document.getElementById('pub-result'); r.style.display='block';
    r.innerHTML='<div style="display:flex;align-items:center;gap:8px;background:var(--green-bg);border:1px solid #BBF7D0;border-radius:8px;padding:10px 14px;font-size:13px;color:var(--green-t)"><div class="pub-dot ok"></div>Черновик сохранён в DailyGrow. Изменения не отправлены на площадки — нажмите «Опубликовать», когда будете готовы.</div>';
  };
  window.publishCard = function(){
    var r=document.getElementById('pub-result'); r.style.display='block';
    var name=(document.getElementById('ed-name')||{}).value||'', desc=(document.getElementById('desc-text')||{}).value||'';
    var cats=document.querySelectorAll('#cat-list .cat-chip').length;
    var rows=[['Описание','Кафе домашней кухни на 8 Марта.',(desc.length>60?desc.slice(0,60)+'…':desc)||'—'],
              ['Категории','Кафе','Кафе'+(cats>1?' +'+(cats-1):'')]];
    var diff=rows.filter(function(x){return x[1]!==x[2];});
    var diffHtml=diff.length?diff.map(function(x){
      return '<div style="display:grid;grid-template-columns:90px 1fr auto 1fr;gap:8px;align-items:center;padding:7px 0;border-top:1px solid var(--border-in);font-size:12.5px">'
        +'<span style="color:var(--t3)">'+x[0]+'</span><span style="color:var(--t3);text-decoration:line-through">'+DG.esc(x[1])+'</span>'
        +'<span style="color:var(--accent)">→</span><span style="color:var(--t);font-weight:600">'+DG.esc(x[2])+'</span></div>';
    }).join(''):'<div style="padding:8px 0;font-size:12.5px;color:var(--t3)">Изменений в данных нет.</div>';
    r.innerHTML='<div style="border:1px solid var(--accent-bg2);background:var(--card);border-radius:10px;padding:14px 16px">'
      +'<div style="display:flex;align-items:center;gap:8px;margin-bottom:4px"><span style="font-size:15px">🔵</span><strong style="font-size:13.5px">Проверьте изменения перед публикацией</strong></div>'
      +'<div style="font-size:12px;color:var(--t2);margin-bottom:6px">Отправляется на <b>Яндекс</b>, <b>2ГИС</b>, <b>Google</b> для этого филиала.</div>'+diffHtml
      +'<div style="display:flex;align-items:center;gap:10px;margin-top:12px;padding-top:12px;border-top:1px solid var(--border-in)">'
      +'<label style="display:flex;align-items:center;gap:7px;font-size:12.5px;color:var(--t2);cursor:pointer"><input type="checkbox" id="pub-all"> Применить ко всем филиалам сети (11)</label>'
      +'<span style="margin-left:auto"></span><button class="btn btn-sm btn-ghost" onclick="cancelPublish()">Отмена</button>'
      +'<button class="btn btn-sm btn-primary" onclick="doPublish()">Подтвердить и опубликовать</button></div></div>';
  };
  window.cancelPublish = function(){ var r=document.getElementById('pub-result'); r.style.display='none'; r.innerHTML=''; };
  window.doPublish = function(){
    var r=document.getElementById('pub-result'); var all=(document.getElementById('pub-all')||{}).checked;
    var scope=all?'всех 11 филиалов':'этого филиала';
    r.innerHTML='<div style="display:flex;align-items:center;gap:8px;background:var(--amber-bg);border:1px solid #FDE68A;border-radius:8px;padding:10px 14px;font-size:13px;color:var(--amber-t)"><div class="pub-dot publishing"></div>Отправка изменений '+scope+' на Яндекс Карты и Google Maps… (2ГИС — инструкция ниже)</div>';
    setTimeout(function(){ r.innerHTML='<div style="display:flex;align-items:center;gap:8px;background:var(--green-bg);border:1px solid #BBF7D0;border-radius:8px;padding:10px 14px;font-size:13px;color:var(--green-t)"><div class="pub-dot ok"></div>Изменения для '+scope+' отправлены на проверку. Яндекс применит за 24 ч, Google — за 1–3 дня.</div>'; }, 2000);
  };
  window.refreshSync = function(btn){
    var ago=document.getElementById('sync-ago'), dot=btn.parentNode.querySelector('.pub-dot'), orig=btn.innerHTML;
    btn.disabled=true; if(dot){ dot.classList.remove('ok'); dot.classList.add('publishing'); }
    btn.innerHTML='<svg width="12" height="12" fill="none" viewBox="0 0 12 12"><path d="M10 6a4 4 0 11-1.2-2.8M10 1.5V4H7.5" stroke="currentColor" stroke-width="1.2" stroke-linecap="round" stroke-linejoin="round"/></svg> Синхронизация…';
    setTimeout(function(){ if(dot){ dot.classList.remove('publishing'); dot.classList.add('ok'); } if(ago)ago.textContent='только что'; btn.innerHTML=orig; btn.disabled=false; }, 1600);
  };
  window.togglePromptBlock = function(blockId, btn){
    var block=document.getElementById(blockId); var vis=block.classList.toggle('visible');
    btn.textContent = vis ? 'Скрыть промпт' : 'Показать промпт';
  };
});
