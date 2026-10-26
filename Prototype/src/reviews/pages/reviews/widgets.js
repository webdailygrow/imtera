DG.page('reviews/widgets', function(root){
  function sw(on){ return '<button class="sw'+(on?' on':'')+'" data-toggle type="button"></button>'; }
  function row(label, on){ return '<div class="frow" style="padding:9px 0"><div class="lbl"><b style="font-weight:500">'+label+'</b></div>'+sw(on)+'</div>'; }

  root.querySelector('#w-look').innerHTML =
      row('Логотип DailyGrow', false) + row('Тёмная тема', false) + row('Кнопка «Оставить отзыв»', true)
    + row('Показывать дату', false) + row('Schema.org (rich snippet)', true);
  root.querySelector('#w-plats').innerHTML =
      row('Яндекс', true) + row('2ГИС', true) + row('Google', true) + row('DailyGrow', true) + row('ПроДокторов', false);

  var SRC = { ya:'#e5484d', gis:'#39b54a', g:'#4285f4' };
  var demo = (window.DGDATA.reviews || []).filter(function(r){ return r.st>=5; }).slice(0,6);
  if(demo.length < 3){ demo = window.DGDATA.reviews.slice(0,6); }
  root.querySelector('#w-preview').innerHTML = demo.map(function(r){
    var col = SRC[r.src] || '#888';
    return '<div style="background:var(--panel2);border-radius:12px;padding:14px">'
      + '<div class="stars" style="margin-bottom:6px">★★★★★</div>'
      + '<div class="row" style="gap:7px;margin-bottom:6px"><span style="width:16px;height:16px;border-radius:4px;background:'+col+';color:#fff;font-size:10px;font-weight:800;display:inline-flex;align-items:center;justify-content:center">'+(r.src==='ya'?'Я':r.src==='gis'?'2':'G')+'</span><b>'+DG.esc(r.name)+'</b></div>'
      + '<div style="font-size:13px;color:var(--ink2)">'+DG.esc(r.text.length>110?r.text.slice(0,110)+'…':r.text)+'</div></div>';
  }).join('');

  var c = root.querySelector('#w-copy');
  if(c) c.addEventListener('click', function(){ DG.toast('Код виджета скопирован'); });
});
