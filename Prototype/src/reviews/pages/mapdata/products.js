DG.page('mapdata/products', function(root){
  var A='https://avatars.mds.yandex.net/get-sprav-products/';
  // демо-прайс (обезличенные позиции меню, единый на все площадки)
  var PRODUCTS=[
    {cat:'Чебурек', name:'ЧЕБУРЕК "XL" КРЫМСКИЙ (говядина, овощи, сыр)', price:350, pop:false, img:A+'11530991/2a000001a186e731a6bf29f0d044bf7bd3c1/orig', desc:'Большой чебурек с насыщенным вкусом, начинка из говяжьего фарша, перетертых томатов, запечённого перца, сыра, зелени, специй. 250 гр.'},
    {cat:'Чебурек', name:'ЧЕБУРЕК "XL" СУПЕРСЫРНЫЙ (горгонзола, сулугуни, моцарелла)', price:350, pop:false, img:A+'5234963/2a000001a186e759b2e19596a37759673139/orig', desc:'Большой чебурек с начинкой из трёх сортов сыра: горгонзола, сулугуни, моцарелла. Нежная, со сливочным вкусом. 250 гр.'},
    {cat:'Чебурек', name:'ЧЕБУРЕК "XL" ТОМ ЯМ (креветки, грибы, курица, соус том ям)', price:350, pop:false, img:A+'5234963/2a000001a186e7787e816a8063ee3f6f7111/orig', desc:'Большой чебурек с острой и ароматной начинкой из креветок, грибов, курицы и соуса том ям. 250 гр.'},
    {cat:'Чебурек', name:'ЧЕБУРЕК "XL" ЯЛТИНСКИЙ (курица, грибы, сливки)', price:350, pop:false, img:A+'10118156/2a000001a186e792d534fce7dd5f4c496c1a/orig', desc:'Большой чебурек с начинкой из курицы, грибов, сыра и сливочного соуса. 250 гр.'},
    {cat:'Чебурек', name:'Чебурек со шпинатом и сыром', price:270, pop:false, img:A+'11530991/2a000001a186e7b3136d2e8a16d0fada951d/orig', desc:'Тонкое хрустящее тесто, сочная начинка из сыра сулугуни, шпината, лука со специями и зеленью. 120 гр.'},
    {cat:'Чебурек', name:'Чебурек с картофелем и сыром', price:180, pop:false, img:A+'19861719/2a000001a186e7d7909421685e3944a0da19/orig', desc:'Нежный чебурек с начинкой из толчёного картофеля, сыра сулугуни и укропа. Обжаривается во фритюре. 140 гр.'},
    {cat:'Чебурек', name:'Чир-Чир с сыром, томатами и базиликом', price:210, pop:false, img:A+'5280674/2a000001a18793b9fc5da350f0259b01fcd8/orig', desc:'Чир-чир с сыром сулугуни и томатами по традиционному караимскому рецепту, заострённой формы. 125 гр.'},
    {cat:'Чебурек', name:'Чир-чир с капустой и яйцом', price:180, pop:false, img:A+'10118156/2a000001a18793dde590246d3ea3f1b87e74/orig', desc:'Чир-чир с капустой и яйцом по традиционному караимскому рецепту, в виде треугольника. 140 гр.'},
    {cat:'Чебурек', name:'Чир-Чир с бараниной', price:270, pop:false, img:A+'21065090/2a000001a18793fb2bea3f77b47c755c1624/orig', desc:'Начинка из бараньего фарша с бульоном, репчатым луком, кинзой, перцем чили и солью. 140 гр.'},
    {cat:'Чебурек', name:'Чир Чир с сыром и томатами', price:150, pop:true, img:A+'9685839/2a0000018a94a04e8124325619e06c9861c6/orig', desc:'Тесто бездрожжевое, сулугуни, томаты, базилик.'},
    {cat:'Чебурек', name:'Чир Чир с говядиной', price:160, pop:true, img:A+'5236693/2a0000018a8f19f839daf3da3942668ef1e1/orig', desc:'Тесто бездрожжевое, говядина, лук, зелень, специи.'},
    {cat:'Чебурек', name:'Чебурек с брусникой', price:150, pop:true, img:A+'5236693/2a0000018a8f14f2f333e884eccfdb98c5c0/orig', desc:'Тесто бездрожжевое, брусника, сахар, травы.'},
    {cat:'Пирожки', name:'Кибинай с куриным бедром', price:140, pop:false, img:A+'9685839/2a0000018ab4325f47caf66124ed31ec5256/orig', desc:'Тесто бездрожжевое, куриное бедро, масло сливочное, растительное, яйцо, специи.'},
    {cat:'Пирожки', name:'Кибинай с говядиной', price:150, pop:false, img:A+'9495815/2a0000018ab430bcf7377d7a436fd727ac99/orig', desc:'Тесто бездрожжевое, говядина, масло сливочное, масло растительное, яйцо, специи.'},
    {cat:'Суп', name:'Суп томатный', price:220, pop:true, img:A+'9685839/2a0000018a8f163468012ae44bf122740fb7/orig', desc:'Томаты, перец болгарский, морковь, лук, базилик, оливковое масло, тыквенные семечки, специи.'},
    {cat:'Суп', name:'Суп куриный с лапшой', price:195, pop:true, img:A+'9685839/2a0000018a94934ee2cebb92fafbfaebfaec/orig', desc:'Куриный бульон, куриное филе, лапша, зелень, специи.'},
    {cat:'Напитки', name:'Минеральная вода Крым', price:120, pop:false, img:A+'9854027/2a0000018a94928569503550b23ffd2e627c/orig', desc:'Минеральная вода сильногазированная.'},
    {cat:'Напитки', name:'Лимонад Крыма', price:150, pop:true, img:A+'9854027/2a0000018a948bb322aeee522221e2d4ac08/orig', desc:'Газированный напиток.'}
  ];

  var body   = root.querySelector('#prod-rows');
  var catSel = root.querySelector('#prod-cat');
  var popChk = root.querySelector('#prod-pop');
  var addBtn = root.querySelector('#prod-add');
  var saveBtn= root.querySelector('#prod-save');
  function showSave(){ if(saveBtn) saveBtn.style.display=''; }
  if(saveBtn) saveBtn.addEventListener('click', function(){ saveBtn.style.display='none'; DG.toast('Порядок сохранён и отправлен на площадки'); });

  var CAT_EMOJI={ 'Чебурек':'🥟', 'Пирожки':'🥧', 'Суп':'🍲', 'Напитки':'🥤' };
  function uniqCats(){ var a=[]; PRODUCTS.forEach(function(p){ if(a.indexOf(p.cat)<0)a.push(p.cat); }); return a; }
  function fillFilter(){ if(!catSel)return; var cur=catSel.value||'Все товары';
    var cats=['Все товары'].concat(uniqCats());
    if(cats.indexOf(cur)<0)cur='Все товары';
    catSel.innerHTML=cats.map(function(c){return '<option'+(c===cur?' selected':'')+'>'+DG.esc(c)+'</option>';}).join(''); }
  function thumb(p){ return '<span class="prod-thumb">'+(CAT_EMOJI[p.cat]||'🍽')+'</span>'; }

  function render(){
    fillFilter();
    var c = catSel ? catSel.value : 'Все товары';
    var pop = popChk ? popChk.checked : false;
    var list = PRODUCTS.map(function(p,i){ return {p:p,i:i}; }).filter(function(x){ return (c==='Все товары'||x.p.cat===c) && (!pop||x.p.pop); });
    body.innerHTML = list.length ? list.map(function(x){
      var p=x.p, d = p.desc.length>90 ? p.desc.slice(0,90)+'…' : p.desc;
      return '<tr class="prod-row" draggable="true" data-i="'+x.i+'">'
        + '<td data-f="name"><div class="prod-name"><span class="prod-drag" title="Перетащите, чтобы изменить порядок">⠿</span>'+thumb(p)+'<span class="prod-nm">'+DG.esc(p.name)+(p.pop?' <span class="prod-pop">★</span>':'')+'</span></div></td>'
        + '<td data-f="price" class="prod-ed"><b>'+DG.fmt(p.price)+' ₽</b></td>'
        + '<td data-f="cat" class="prod-ed"><span class="prod-cat">'+DG.esc(p.cat)+'</span></td>'
        + '<td data-f="desc" class="prod-ed prod-desc">'+DG.esc(d)+'</td>'
        + '<td class="prod-del" data-del title="Удалить">🗑</td></tr>';
    }).join('') : '<tr><td colspan="5" style="text-align:center;color:var(--ink4);padding:28px">Нет товаров в выбранной категории</td></tr>';
  }

  // быстрое редактирование прямо в таблице
  function startEdit(cell, i){
    if(cell.__editing) return; var p=PRODUCTS[i]; if(!p) return; var f=cell.getAttribute('data-f'); cell.__editing=true;
    var el;
    if(f==='cat'){
      el=document.createElement('select'); el.className='form-input';
      el.innerHTML=uniqCats().map(function(c){ return '<option'+(c===p.cat?' selected':'')+'>'+DG.esc(c)+'</option>'; }).join('');
    } else {
      el=document.createElement('input'); el.className='form-input'; el.type=(f==='price')?'number':'text';
      el.value=(f==='price')?p.price:(f==='name'?p.name:p.desc);
    }
    cell.innerHTML=''; cell.appendChild(el); el.focus(); if(el.select)el.select();
    function commit(){
      if(f==='price') p.price=Math.max(0,parseInt(el.value,10)||0);
      else if(f==='cat') p.cat=el.value;
      else if(f==='name') p.name=el.value.trim()||p.name;
      else p.desc=el.value.trim()||p.desc;
      cell.__editing=false; render();
    }
    el.addEventListener('blur', commit);
    el.addEventListener('keydown', function(e){ if(e.key==='Enter'){ e.preventDefault(); el.blur(); } else if(e.key==='Escape'){ cell.__editing=false; render(); } });
    if(f==='cat') el.addEventListener('change', function(){ el.blur(); });
  }

  // перетаскивание строк для изменения порядка (ручка ⠿)
  var dragRow=null;
  body.addEventListener('dragstart', function(e){
    var tr=e.target.closest('tr');
    // тащим всю строку, кроме интерактивных элементов (поля ввода, удаление)
    if(!tr || e.target.closest('input,select,textarea,[data-del]')){ e.preventDefault(); return; }
    dragRow=tr; tr.classList.add('dragging');
    try{ e.dataTransfer.effectAllowed='move'; e.dataTransfer.setData('text/plain',''); }catch(_){}
  });
  body.addEventListener('dragend', function(){ if(dragRow){ dragRow.classList.remove('dragging'); applyRowOrder(); } dragRow=null; });
  body.addEventListener('dragover', function(e){
    e.preventDefault(); if(!dragRow) return;
    var tr=e.target.closest('tr'); if(!tr || tr===dragRow) return;
    var rc=tr.getBoundingClientRect();
    body.insertBefore(dragRow, (e.clientY - rc.top) > rc.height/2 ? tr.nextSibling : tr);
  });
  function applyRowOrder(){
    var order=[].slice.call(body.querySelectorAll('tr[data-i]')).map(function(tr){ return +tr.getAttribute('data-i'); });
    if(!order.length) return;
    var shown=order.map(function(i){ return PRODUCTS[i]; });
    var hidden=PRODUCTS.filter(function(p,i){ return order.indexOf(i)<0; });
    PRODUCTS = shown.concat(hidden);
    showSave(); render();
  }

  body.addEventListener('click', function(e){
    if(e.target.closest('.prod-drag')) return;
    var del=e.target.closest('[data-del]');
    if(del){ var tr=del.closest('tr'); var i=+tr.getAttribute('data-i'); var nm=PRODUCTS[i]?PRODUCTS[i].name:'';
      DG.confirm({ title:'Удалить товар?', danger:true, okText:'Удалить', message:'«'+DG.esc(nm)+'» будет удалён из прайса на всех площадках.',
        onOk:function(){ PRODUCTS.splice(i,1); render(); DG.toast('Товар удалён'); } }); return; }
    var cell=e.target.closest('[data-f]'); if(!cell||cell.__editing) return;
    startEdit(cell, +cell.closest('tr').getAttribute('data-i'));
  });

  // добавить товар — модалка
  if(addBtn) addBtn.addEventListener('click', function(){
    var opts=uniqCats().map(function(c){ return '<option>'+DG.esc(c)+'</option>'; }).join('');
    var m=DG.modal('<div class="dg-modal-ttl">Добавить товар</div>'
      +'<div class="dg-field"><label>Название</label><input id="np-name" class="form-input" type="text" placeholder="Например, Чебурек с сыром"></div>'
      +'<div class="dg-grid2"><div class="dg-field"><label>Цена, ₽</label><input id="np-price" class="form-input" type="number" value="200"></div>'
      +'<div class="dg-field"><label>Категория</label><select id="np-cat" class="form-input">'+opts+'</select></div></div>'
      +'<div class="dg-field"><label>Описание</label><textarea id="np-desc" class="form-textarea" placeholder="Короткое описание"></textarea></div>'
      +'<label class="attr-lbl" style="gap:7px;margin-bottom:14px"><input type="checkbox" id="np-pop"> Популярный товар</label>'
      +'<div class="dg-modal-foot"><button class="btn dg-cancel">Отмена</button><button class="btn btn-pri dg-ok">Добавить</button></div>');
    m.box.querySelector('.dg-cancel').onclick=m.close;
    m.box.querySelector('.dg-ok').onclick=function(){
      var name=m.box.querySelector('#np-name').value.trim(); if(!name){ m.box.querySelector('#np-name').focus(); return; }
      PRODUCTS.unshift({ cat:m.box.querySelector('#np-cat').value, name:name,
        price:Math.max(0,parseInt(m.box.querySelector('#np-price').value,10)||0),
        pop:m.box.querySelector('#np-pop').checked, desc:m.box.querySelector('#np-desc').value.trim()||'—' });
      m.close(); render(); DG.toast('Товар добавлен');
    };
    m.box.querySelector('#np-name').focus();
  });

  if(catSel) catSel.addEventListener('change', render);
  if(popChk) popChk.addEventListener('change', render);
  render();

  /* ---- Обзор по сети: таблица филиалов с количеством товаров/услуг на площадках ---- */
  var branches = (window.DGDATA && window.DGDATA.branches) || [];
  var ovWrap = root.querySelector('#prod-overview');
  var detail = root.querySelector('#prod-detail');
  var ovRows = root.querySelector('#prod-ov-rows');
  var ovSearch = root.querySelector('#prod-ov-search');
  var backBtn = root.querySelector('#prod-back');
  var curEl = root.querySelector('#prod-cur');
  function seedN(s){ var h=5; for(var i=0;i<s.length;i++) h=(h*33+s.charCodeAt(i))%100000; return h; }
  function inits(name){ return name.replace(/[^A-Za-zА-Яа-я0-9 ]/g,'').trim().split(/\s+/).slice(0,2).map(function(w){return w[0];}).join('').toUpperCase(); }
  // единый каталог отдаётся на площадки, у филиалов небольшой разброс позиций
  function catCounts(b){ var base=PRODUCTS.length, h=seedN(b.name); return { ya:base-(h%4), gis:Math.max(0,base-5-((h>>3)%4)) }; }
  function renderOverview(q){
    if(!ovRows) return;
    q = (q||'').toLowerCase().trim();
    var list = branches.filter(function(b){ return !q || (b.name+' '+(b.addr||'')).toLowerCase().indexOf(q)>=0; });
    ovRows.innerHTML = list.length ? list.map(function(b){
      var i=branches.indexOf(b), c=catCounts(b);
      return '<tr data-i="'+i+'">'
        + '<td><div class="fbt-br"><span class="fbt-ava">'+DG.esc(inits(b.name))+'</span>'
        +   '<span class="fbt-nm"><b>'+DG.esc(b.name)+'</b><span>'+DG.esc(b.addr?('Екатеринбург, '+b.addr):'')+'</span></span></div></td>'
        + '<td class="c"><span class="fbt-num">'+c.ya+'</span></td>'
        + '<td class="c"><span class="fbt-num">'+c.gis+'</span></td>'
        + '<td class="c"><span class="fbt-dash">—</span></td></tr>';
    }).join('') : '<tr><td colspan="4" style="text-align:center;color:var(--ink4);padding:22px">Ничего не найдено</td></tr>';
  }
  function openDetail(b){
    if(curEl && b) curEl.textContent = b.name + (b.addr?(' · Екатеринбург, '+b.addr):'');
    if(ovWrap) ovWrap.hidden=true; if(detail) detail.hidden=false;
    window.scrollTo({top:0});
  }
  function showOverview(){ if(detail) detail.hidden=true; if(ovWrap) ovWrap.hidden=false; window.scrollTo({top:0}); }
  if(ovRows) ovRows.addEventListener('click', function(e){ var tr=e.target.closest('tr[data-i]'); if(!tr) return; openDetail(branches[+tr.getAttribute('data-i')]); });
  if(ovSearch) ovSearch.addEventListener('input', function(){ renderOverview(ovSearch.value); });
  if(backBtn) backBtn.addEventListener('click', showOverview);
  renderOverview('');
});
