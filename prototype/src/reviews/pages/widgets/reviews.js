DG.page('widgets/reviews', function(root){
  // переключатель; locked = залочен (значение фиксировано тарифом), pro = помечаем ярлыком
  function sw(on, locked){ return '<button class="sw'+(on?' on':'')+(locked?' sw-lock':'')+'" '+(locked?'disabled':'data-toggle')+' type="button"></button>'; }
  function row(label, on, opt){ opt=opt||{};
    var tag = opt.pro ? ' <span class="wg-pro">Pro</span>' : '';
    return '<div class="frow" style="padding:9px 0"><div class="lbl"><b style="font-weight:500">'+label+tag+'</b></div>'+sw(on, opt.locked)+'</div>';
  }

  // Внешний вид: логотип в бесплатном убрать нельзя, тёмная тема — Pro
  root.querySelector('#w-look').innerHTML =
      row('Логотип DailyGrow', true, {locked:true, pro:true})
    + row('Тёмная тема', false, {locked:true, pro:true})
    + row('Кнопка «Оставить отзыв»', true)
    + row('Показывать дату', false)
    + row('Schema.org (rich snippet)', true);

  // Площадки: в бесплатном одна площадка. Делаем выбор радио-кнопками, мульти — по Pro.
  var PLATS = [['ya','Яндекс',true],['gis','2ГИС',false],['g','Google',false],['dg','DailyGrow',false],['pd','ПроДокторов',false]];
  root.querySelector('#w-plats').innerHTML =
      PLATS.map(function(p){
        return '<label class="frow wg-radio" style="padding:9px 0;cursor:pointer"><div class="lbl"><b style="font-weight:500">'+p[1]+'</b></div>'
          + '<input type="radio" name="wg-plat" value="'+p[0]+'"'+(p[2]?' checked':'')+'></label>';
      }).join('')
    + '<div class="wg-hint">Несколько площадок в одном виджете — на тарифе <b>Pro</b></div>';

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

  // кнопки апгрейда ведут к тарифам (в прототипе — тост)
  root.querySelectorAll('#wg-upgrade, #wg-upgrade2').forEach(function(b){
    b.addEventListener('click', function(){ DG.toast('Раздел «Тариф и оплата»'); });
  });
});
