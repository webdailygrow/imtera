/* ===== Ядро раздела Отзывов: namespace DG, роутер, общие хелперы ===== */
window.DG = (function(){
  var pages = {}, inited = {};

  // регистрация страницы: init(root) вызывается один раз при первом открытии (ленивый рендер)
  function page(id, init){ pages[id] = init; }

  function go(id){
    var found = false;
    document.querySelectorAll('[data-page]').forEach(function(s){
      var on = s.getAttribute('data-page') === id;
      s.hidden = !on; if(on) found = true;
    });
    if(!found){ return; }
    // подсветка пунктов меню + раскрытие группы
    document.querySelectorAll('[data-go]').forEach(function(a){
      a.classList.toggle('on', a.getAttribute('data-go') === id);
    });
    var active = document.querySelector('[data-go].on');
    if(active){ var g = active.closest('.nav-group'); if(g) g.classList.add('open'); }
    if(!inited[id] && pages[id]){
      inited[id] = true;
      pages[id](document.querySelector('[data-page="'+id+'"]'));
    }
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

  // делегирование: клики по пунктам меню и по кнопкам с data-go
  document.addEventListener('click', function(e){
    var a = e.target.closest('[data-go]');
    if(a){ e.preventDefault(); go(a.getAttribute('data-go')); return; }
    var h = e.target.closest('.nav-head[data-group]');
    if(h){ h.closest('.nav-group').classList.toggle('open'); }
    var sw = e.target.closest('.sw[data-toggle]');
    if(sw){ sw.classList.toggle('on'); }
  });

  function boot(def){
    var id = (location.hash||'').replace('#','') || def;
    if(!document.querySelector('[data-page="'+id+'"]')) id = def;
    go(id);
  }

  return { page:page, go:go, boot:boot, stars:stars, fmt:fmt, money:money, plural:plural, esc:esc, toast:toast };
})();
