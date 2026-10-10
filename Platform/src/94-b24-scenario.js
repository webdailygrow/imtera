<script>
/* ===== v26: Сцена-оболочка приложения «Диалоги» (Bitrix24) — отдельный сценарий, отлаживаем отдельно от кабинета ===== */
(function(){
  var LOGO='<svg viewBox="0 0 44 44" aria-hidden="true" style="width:22px;height:22px"><path d="M4 4 L22 22 L4 40 Z" fill="#1a6cc0"/><path d="M18 4 L40 22 L18 40 Z" fill="#3f9be0"/></svg>';
  var st=document.createElement('div');st.className='stage';st.id='st-b24';
  st.innerHTML='<div class="topbar">'
      +'<div class="reglogo">'+LOGO+'<span class="wm">Daily<span class="g">Grow</span></span></div>'
      +'<div class="tb-div"></div>'
      +'<span style="font-size:13px;font-weight:600;color:var(--ink-2);display:flex;align-items:center;gap:7px">📊 Приложение «Диалоги» <span style="font-size:11px;font-weight:700;color:var(--ink-3);background:var(--card-2);border:1px solid var(--line);border-radius:6px;padding:2px 8px">Bitrix24 · отладка</span></span>'
      +'<div class="tb-right"><span class="bal">Отдельный сценарий — после отладки вольём в кабинет</span></div>'
    +'</div>'
    +'<div class="app"><div class="side" id="b24-side"></div><div class="main" id="b24-main"></div></div>';
  document.body.appendChild(st);

  /* локальное переключение разделов внутри сцены Б24 (не трогает кабинет) */
  window.goB24=function(p,el){
    var m=document.getElementById('b24-main');if(!m)return;
    [].forEach.call(m.querySelectorAll('.pane'),function(x){x.classList.remove('on');});
    var t=document.getElementById('p-'+p);if(t)t.classList.add('on');
    [].forEach.call(document.querySelectorAll('#b24-side .snav'),function(x){x.classList.remove('on');});
    if(el)el.classList.add('on');
    window.scrollTo({top:0});
  };
  window.goB24Default=function(){var f=document.querySelector('#b24-side .snav');if(f)goB24(f.getAttribute('data-p'),f);};
})();
</script>
