/* ===== Sunvolley: обрезаем кабинет до модуля «Записи» =====
   Запускается внутри общей boot-обёртки ПОСЛЕ restructure() (он переставляет меню).
   Оставляем только раздел «Записи» (rec) и «Настройки» (set), остальные пункты
   верхнего меню (Отзывы, Виджеты, AI Диалоги, AI Рассылки, Тариф, Дашборд) прячем. */
(function(){
  var KEEP = { rec:1, set:1 };
  function trim(){
    var navs = document.querySelectorAll('.snav');
    if(!navs.length) return;
    navs.forEach(function(b){
      var p = b.getAttribute('data-p');
      if(!KEEP[p]){
        b.style.display = 'none';
        var sub = b.nextElementSibling;
        if(sub && sub.classList && sub.classList.contains('subnav')) sub.style.display = 'none';
      }
    });
  }
  /* restructure() и подменю достраиваются с задержками — применяем несколько раз */
  var n = 0, iv = setInterval(function(){ trim(); if(++n > 14) clearInterval(iv); }, 140);
  /* гарантируем, что открыт раздел «Записи», а не скрытый дашборд */
  setTimeout(function(){
    var rec = document.querySelector('.snav[data-p="rec"]');
    if(rec && window.go){ try{ go('rec', rec); }catch(e){} }
  }, 420);
})();
