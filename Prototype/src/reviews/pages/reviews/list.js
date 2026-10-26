DG.page('reviews/list', function(root){
  var D = window.DGDATA, o = D.overview;
  var SRC = { ya:{l:'Я',c:'#e5484d',n:'Яндекс.Карты'}, gis:{l:'2',c:'#39b54a',n:'2ГИС'}, g:{l:'G',c:'#4285f4',n:'Google'} };

  // лента отзывов
  var feed = D.reviews.map(function(r){
    var s = SRC[r.src];
    var tags = r.tags.map(function(t){ return '<span class="chip" style="font-size:11.5px">'+DG.esc(t)+'</span>'; }).join(' ');
    var tone = r.tone==='pos' ? '<span class="badge ok">позитивный</span>' : r.tone==='neg' ? '<span class="badge bad">негативный</span>' : '<span class="badge off">нейтральный</span>';
    var answer = r.answer ? ('<div style="background:#eef7f0;border:1px solid #cfe8d6;border-radius:10px;padding:12px 14px;margin-top:12px;font-size:13px">'
        + '<div style="font-weight:700;color:var(--ok);margin-bottom:4px">⚙ Ответ от имени компании <span style="color:var(--ink4);font-weight:400">· опубликован '+r.answerDate+'</span></div>'
        + DG.esc(r.answer)+'</div>')
      : ('<div class="row" style="margin-top:12px;gap:8px"><input type="text" placeholder="Напишите ответ…"><button class="btn btn-pri" data-answer>Ответить</button></div>');
    return '<div class="card" style="margin-bottom:14px">'
      + '<div style="display:flex;align-items:center;gap:8px;margin-bottom:10px">'
        + '<b style="color:var(--brand)">'+DG.esc(r.branch)+'</b>'
        + '<span style="width:18px;height:18px;border-radius:5px;background:'+s.c+';color:#fff;font-size:10px;font-weight:800;display:inline-flex;align-items:center;justify-content:center">'+s.l+'</span>'
        + '<span class="spacer"></span><span style="color:var(--ink4);font-size:12px">'+r.date+'</span>'
        + '<span style="margin-left:8px">'+DG.stars(r.st)+'</span></div>'
      + '<div style="display:flex;align-items:center;gap:10px;margin-bottom:8px"><b>'+DG.esc(r.name)+'</b></div>'
      + '<div style="font-size:14px;color:var(--ink2)">'+DG.esc(r.text)+'</div>'
      + '<div style="margin-top:10px;display:flex;gap:6px;flex-wrap:wrap">'+tone+' '+tags+'</div>'
      + answer + '</div>';
  }).join('');
  root.querySelector('#rv-feed').innerHTML = feed;

  // правая сводка
  var dist = o.dist.map(function(d){
    var col = d.s>=4?'#16a34a':d.s==3?'#f6b01e':'#e5484d';
    return '<div style="display:flex;align-items:center;gap:6px;margin:5px 0;font-size:12px"><span style="width:28px">'+d.s+' ★</span>'
      + '<span style="flex:1;height:7px;background:var(--line2);border-radius:5px;overflow:hidden"><i style="display:block;height:100%;width:'+d.p+'%;background:'+col+'"></i></span>'
      + '<span style="width:30px;text-align:right;color:var(--ink3)">'+d.p+'%</span></div>';
  }).join('');
  var plats = o.platforms.map(function(p){
    return '<div style="display:flex;align-items:center;gap:8px;padding:8px 0;border-bottom:1px solid var(--line2)">'
      + '<span style="width:20px;height:20px;border-radius:5px;background:'+p.col+';color:#fff;font-size:11px;font-weight:800;display:inline-flex;align-items:center;justify-content:center">'+p.name[0]+'</span>'
      + '<span style="flex:1">'+p.name+'</span><b>'+p.rating.toFixed(2)+'</b> <span class="stars">★</span></div>';
  }).join('');
  var summary = '<div class="card"><div style="font-size:30px;font-weight:800">'+o.avg.toFixed(2)+' '+DG.stars(o.avg,'18px')+'</div>'
    + '<div style="color:var(--ink4);font-size:12px;margin:4px 0 12px">Отзывов: '+DG.fmt(o.total)+'</div>'+dist
    + '<div style="margin-top:12px">'+plats+'</div></div>';
  var s = o.sentiment;
  var sent = '<div class="card"><div class="card-title">Тональность <span class="badge off">AI</span></div>'
    + '<div class="grid cols3" style="gap:8px;text-align:center">'
    + '<div style="background:#e6f6ef;border-radius:10px;padding:10px"><div style="font-size:18px;font-weight:800;color:var(--ok)">'+s.pos+'%</div><div style="font-size:11px;color:var(--ink3)">позитив</div></div>'
    + '<div style="background:#fff7e9;border-radius:10px;padding:10px"><div style="font-size:18px;font-weight:800;color:var(--warn)">'+s.neu+'%</div><div style="font-size:11px;color:var(--ink3)">нейтраль</div></div>'
    + '<div style="background:#fdeceb;border-radius:10px;padding:10px"><div style="font-size:18px;font-weight:800;color:var(--bad)">'+s.neg+'%</div><div style="font-size:11px;color:var(--ink3)">негатив</div></div></div></div>';
  root.querySelector('#rv-aside').innerHTML = summary + sent;

  root.querySelector('#rv-feed').addEventListener('click', function(e){
    if(e.target.closest('[data-answer]')) DG.toast('Ответ отправлен на публикацию');
  });
});
