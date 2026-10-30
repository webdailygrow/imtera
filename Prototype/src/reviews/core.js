/* ===== Ядро раздела Отзывов: namespace DG, роутер, общие хелперы ===== */
window.DG = (function(){
  var pages = {}, inited = {}, shows = {};

  // регистрация страницы: init(root) вызывается один раз при первом открытии (ленивый рендер)
  function page(id, init){ pages[id] = init; }
  // колбэк «страница показана»: вызывается при КАЖДОМ переходе на страницу (не только первом)
  function onShow(id, fn){ shows[id] = fn; }

  // 3-й уровень меню: подпункты (.nav-child) сворачиваются стрелкой, авто-раскрытие на активном разделе
  function applyKids(p){
    (p.__kids||[]).forEach(function(k){ k.hidden = !p.__expanded; });
    p.classList.toggle('open', !!p.__expanded);
  }
  function updateTree(){
    var list=document.querySelector('.nav-list'); if(!list) return;
    [].slice.call(list.querySelectorAll('.nav-item')).forEach(function(p){
      if(p.classList.contains('nav-child')) return;
      var kids=[], n=p.nextElementSibling;
      while(n && n.classList && n.classList.contains('nav-child')){ kids.push(n); n=n.nextElementSibling; }
      if(!kids.length) return;
      p.__kids = kids; p.classList.add('has-children');
      if(!p.__chev){
        var ch=document.createElement('span'); ch.className='nav-chev'; ch.textContent='▾';
        ch.addEventListener('click', function(e){ e.preventDefault(); e.stopPropagation();
          var gid=p.getAttribute('data-go');
          if(p.classList.contains('on') && gid){ go(gid); }   // уже в разделе (напр. открыт редактор) → вернуться к списку
          else { p.__expanded=!p.__expanded; applyKids(p); }
        });
        p.appendChild(ch); p.__chev=ch;
      }
      var activeHere = p.classList.contains('on') || kids.some(function(k){ return k.classList.contains('on'); });
      if(activeHere) p.__expanded = true;
      else if(p.__expanded===undefined) p.__expanded = false;
      applyKids(p);
    });
  }

  function go(id){
    // не прячем текущую страницу, если такой страницы нет (иначе пустой экран)
    if(!document.querySelector('[data-page="'+id+'"]')) return;
    var found = false;
    document.querySelectorAll('[data-page]').forEach(function(s){
      var on = s.getAttribute('data-page') === id;
      s.hidden = !on; if(on) found = true;
    });
    if(!found){ return; }
    // подсветка пунктов левого меню
    document.querySelectorAll('[data-go]').forEach(function(a){
      a.classList.toggle('on', a.getAttribute('data-go') === id);
    });
    if(!inited[id] && pages[id]){
      inited[id] = true;
      pages[id](document.querySelector('[data-page="'+id+'"]'));
    }
    if(shows[id]) shows[id]();
    updateTree();
    try{ history.replaceState(null,'', '#'+id); }catch(e){}
    document.querySelector('.main').scrollTop = 0;
  }

  // ----- хелперы -----
  function stars(n, size){
    var full = Math.round(n), s = '<span class="stars"'+(size?' style="font-size:'+size+'"':'')+'>';
    for(var i=0;i<5;i++) s += i<full ? '★' : '<span class="e">★</span>';
    return s + '</span>';
  }
  function fmt(n){ return Number(n).toLocaleString('ru-RU'); }
  function money(n){ return fmt(n)+' ₽'; }
  function plural(n, one, few, many){
    var a = Math.abs(n)%100, d = a%10;
    if(a>10&&a<20) return many; if(d==1) return one; if(d>=2&&d<=4) return few; return many;
  }
  function esc(s){ return String(s==null?'':s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;'); }
  function toast(msg){
    var t = document.getElementById('toast');
    if(!t){ t = document.createElement('div'); t.id='toast'; document.body.appendChild(t); }
    t.textContent = msg; t.classList.add('show');
    clearTimeout(toast._t); toast._t = setTimeout(function(){ t.classList.remove('show'); }, 2200);
  }

  // делегирование: клики по пунктам левого меню (страницы внутри раздела)
  document.addEventListener('click', function(e){
    var a = e.target.closest('[data-go]');
    if(a){ e.preventDefault(); go(a.getAttribute('data-go')); return; }
    var sw = e.target.closest('.sw[data-toggle]');
    if(sw){ sw.classList.toggle('on'); }
  });

  // выбор РАЗДЕЛА из выпадающего списка вверху = переход в отдельный файл раздела
  document.addEventListener('change', function(e){
    if(e.target && e.target.id === 'sec-select'){ location.href = e.target.value; }
  });

  function boot(def){
    // embed-режим: раздел встроен в кабинет iframe'ом — прячем свою шапку и левый сайдбар
    // (левое меню показывает кабинет), остаётся только контент страницы.
    if(/[?&]embed=1/.test(location.search)) document.body.classList.add('embed');
    var id = (location.hash||'').replace('#','') || def;
    if(!document.querySelector('[data-page="'+id+'"]')) id = def;
    go(id);
    // Навигация по смене хэша: нужна для file:// — там кабинет не может
    // вызвать DG.go() во фрейме (cross-origin), поэтому меняет только #хэш.
    window.addEventListener('hashchange', function(){
      var h = (location.hash||'').replace('#','');
      if(h && document.querySelector('[data-page="'+h+'"]')) go(h);
    });
  }

  // метрика «Данные» (0–100): балл заполнения карточки филиала на площадках.
  // Берём b.data, если задан; иначе детерминированный демо-скор из признаков филиала.
  function dataScore(b){
    if(!b) return 0;
    if(b.data!=null) return b.data;
    var s = 35 + (b.site>0?12:0) + (b.verif?18:0) + (b.gis!=null?8:0) + Math.min(25, Math.round((b.views||0)/250));
    return Math.max(8, Math.min(100, s));
  }
  function scoreColor(s){ return s>=80?'#16a34a':s>=50?'#d97706':'#dc2626'; }

  // ----- модальные окна -----
  function modal(innerHTML, opts){
    opts = opts || {};
    var ov = document.createElement('div'); ov.className='dg-modal-ov';
    var box = document.createElement('div'); box.className='dg-modal'; if(opts.wide) box.classList.add('wide');
    box.innerHTML = innerHTML; ov.appendChild(box); document.body.appendChild(ov);
    function close(){ ov.remove(); }
    ov.addEventListener('click', function(e){ if(e.target===ov) close(); });
    document.addEventListener('keydown', function esc(e){ if(e.key==='Escape'){ close(); document.removeEventListener('keydown', esc); } });
    return { ov:ov, box:box, close:close };
  }
  function confirmModal(o){
    o = o || {};
    var m = modal(
      '<div class="dg-modal-ttl">'+esc(o.title||'Подтвердите действие')+'</div>'
      + '<div class="dg-modal-msg">'+(o.message||'')+'</div>'
      + '<div class="dg-modal-foot"><button class="btn dg-cancel">Отмена</button>'
      + '<button class="btn '+(o.danger?'dg-danger':'btn-pri')+' dg-ok">'+esc(o.okText||'ОК')+'</button></div>');
    m.box.querySelector('.dg-cancel').addEventListener('click', m.close);
    m.box.querySelector('.dg-ok').addEventListener('click', function(){ m.close(); if(o.onOk) o.onOk(); });
    return m;
  }

  return { page:page, onShow:onShow, go:go, boot:boot, stars:stars, fmt:fmt, money:money, plural:plural, esc:esc, toast:toast, dataScore:dataScore, scoreColor:scoreColor, modal:modal, confirm:confirmModal };
})();
