DG.page('mapdata/analytics', function(root){

  /* ===================== БАЗА: дашборд отзывов (перенос из v4) ===================== */
  // Динамика рейтинга по площадкам
  var CHART_SERIES = [
    { key:'ya',  color:'#ef4444', end:'4.32', data:[4.10,4.12,4.13,4.12,4.15,4.17,4.18,4.20,4.22,4.24,4.26,4.30,4.32] },
    { key:'gis', color:'#22c55e', end:'4.76', data:[4.50,4.52,4.55,4.53,4.57,4.60,4.62,4.61,4.66,4.68,4.70,4.73,4.76] },
    { key:'go',  color:'#3b82f6', end:'4.48', data:[4.30,4.31,4.34,4.33,4.36,4.38,4.40,4.42,4.41,4.44,4.45,4.47,4.48] },
  ];
  var chartVisible = { ya:true, gis:true, go:true };

  function buildTrendChart() {
    var svg = root.querySelector('#trend-chart'); if(!svg) return;
    var W=780, H=240, padL=34, padR=42, padT=18, padB=28;
    var yMin=3.5, yMax=5.0;
    var plotW=W-padL-padR, plotH=H-padT-padB;
    var n=CHART_SERIES[0].data.length;
    var xAt=function(i){ return padL + (plotW*i/(n-1)); };
    var yAt=function(v){ return padT + plotH*(yMax-v)/(yMax-yMin); };
    var html='';
    [3.5,4.0,4.5,5.0].forEach(function(v){
      var y=yAt(v);
      html+='<line x1="'+padL+'" y1="'+y+'" x2="'+(W-padR)+'" y2="'+y+'" stroke="#eef0f3" stroke-width="1"/>';
      html+='<text x="'+(padL-8)+'" y="'+(y+3)+'" text-anchor="end" font-size="10" fill="#c0c0c8">'+v.toFixed(1)+'</text>';
    });
    var xLabels={0:'1 сент.',2:'5 сент.',4:'10 сент.',6:'15 сент.',8:'20 сент.',10:'25 сент.',12:'30 сент.'};
    Object.keys(xLabels).forEach(function(i){
      html+='<text x="'+xAt(+i)+'" y="'+(H-8)+'" text-anchor="middle" font-size="10" fill="#9ca3af">'+xLabels[i]+'</text>';
    });
    CHART_SERIES.forEach(function(s){
      if(!chartVisible[s.key]) return;
      var pts=s.data.map(function(v,i){ return xAt(i)+','+yAt(v); }).join(' ');
      html+='<polyline points="'+pts+'" fill="none" stroke="'+s.color+'" stroke-width="2.5" stroke-linejoin="round" stroke-linecap="round"/>';
      s.data.forEach(function(v,i){
        html+='<circle cx="'+xAt(i)+'" cy="'+yAt(v)+'" r="2.5" fill="#fff" stroke="'+s.color+'" stroke-width="2"/>';
      });
      var ly=yAt(s.data[n-1]);
      html+='<text x="'+(W-padR+6)+'" y="'+(ly+3)+'" font-size="11" font-weight="700" fill="'+s.color+'">'+s.end+'</text>';
    });
    svg.innerHTML=html;
  }

  // Переключение линий графика по легенде
  root.querySelectorAll('.rvd .legend-item[data-line]').forEach(function(el){
    el.addEventListener('click', function(){
      var key=el.getAttribute('data-line');
      chartVisible[key]=!chartVisible[key];
      el.classList.toggle('off', !chartVisible[key]);
      buildTrendChart();
    });
  });

  // Скрытие/показ виджета перехвата
  var stats=root.querySelector('#stat-cards'), icard=root.querySelector('#intercept-card'), ishow=root.querySelector('#intercept-show');
  var hideBtn=root.querySelector('[data-act="hide-intercept"]');
  if(hideBtn) hideBtn.addEventListener('click', function(){ icard.style.display='none'; stats.classList.add('cols4'); ishow.style.display='inline-flex'; });
  if(ishow) ishow.addEventListener('click', function(){ icard.style.display=''; stats.classList.remove('cols4'); ishow.style.display='none'; });

  // AI-теги тональности
  var TAGS=[['качество блюд',87],['персонал',69],['время ожидания',89],['цены',86],['атмосфера',94],['парковка',100],['размер порций',81],['обслуживание',86]];
  var tagsEl=root.querySelector('#tags-body');
  if(tagsEl) tagsEl.innerHTML=TAGS.map(function(t){
    return '<div class="tag-row"><span class="tag-name">'+t[0]+'</span>'
      +'<span class="tag-track"><span class="tag-fill" style="width:'+t[1]+'%"></span></span>'
      +'<span class="tag-pct">'+t[1]+'%</span></div>';
  }).join('');

  // Данные филиалов (по отзывам)
  var FILIALS=[
    { name:'Точно-сочно Высоцкого', total:88, neu:12, avg:'4.50', dlt:'+0.06', ans:92,  ya:['4.6',5], gis:['4.1',4], go:['4.5',3] },
    { name:'Точно-сочно Ясная',     total:72, neu:8,  avg:'4.28', dlt:'+0.03', ans:100, ya:['4.3',3], gis:['4.5',3], go:['4.1',2] },
    { name:'Точно-сочно 8 марта',   total:54, neu:6,  avg:'4.66', dlt:'+0.09', ans:83,  ya:['4.7',3], gis:['4.8',2], go:['4.4',1] },
    { name:'Навертели Высоцкого',   total:41, neu:5,  avg:'4.20', dlt:'-0.04', ans:80,  ya:['4.5',2], gis:['4.1',2], go:['4.0',1] },
    { name:'Навертели Ясная',       total:38, neu:9,  avg:'4.31', dlt:'+0.05', ans:78,  ya:['4.0',4], gis:['4.5',3], go:['4.3',2] },
    { name:'Навертели 8 марта',     total:27, neu:4,  avg:'4.60', dlt:'+0.02', ans:100, ya:['4.9',2], gis:['4.6',1], go:['4.2',1] },
    { name:'Точно Сочно ТК Докер',  total:22, neu:3,  avg:'4.36', dlt:'+0.07', ans:67,  ya:['4.7',1], gis:['4.4',1], go:['4.1',1] },
    { name:'Дацюк Арена',           total:19, neu:2,  avg:'4.21', dlt:'-0.02', ans:50,  ya:['4.5',1], gis:['4.6',1], go:['3.9',0] },
    { name:'Столовая Ремарк',       total:15, neu:1,  avg:'4.07', dlt:'0.00',  ans:100, ya:['4.3',1], gis:['—',0],  go:['4.0',0] },
  ];
  function platCell(p){ return p[0]==='—' ? '<td class="mut">—</td>' : '<td class="plat-cell">'+p[0]+' <small>('+p[1]+')</small></td>'; }
  function ratingDelta(d){ if(d==='0.00') return ''; var up=d.charAt(0)==='+'; return '<span class="rating-delta '+(up?'up':'down')+'">'+(up?'↑':'↓')+' '+d.replace(/^[+-]/,'')+'</span>'; }
  function ansColor(v){ return v>=90?'#16a34a':v>=60?'#d97706':'#dc2626'; }
  var fb=root.querySelector('#filials-body');
  if(fb) fb.innerHTML=FILIALS.map(function(f){
    return '<tr><td class="td-name">'+f.name+'</td>'
      +'<td class="td-rating">'+f.avg+ratingDelta(f.dlt)+'</td>'
      +'<td>'+f.total+'</td>'
      +'<td class="new-up">↑ '+f.neu+'</td>'
      +'<td class="ans-pct" style="color:'+ansColor(f.ans)+'">'+f.ans+'%</td>'
      +platCell(f.ya)+platCell(f.gis)+platCell(f.go)+'</tr>';
  }).join('');

  // Последние отзывы
  var ICONS={ ya:'https://raw.githubusercontent.com/webdailygrow/icons/main/ymaps.webp', gis:'https://raw.githubusercontent.com/webdailygrow/icons/main/2gis.webp', go:'https://raw.githubusercontent.com/webdailygrow/icons/main/gmaps.webp' };
  var REVIEWS=[
    { date:'30.09.2026 14:32', fil:'Точно-сочно Высоцкого', plat:['ya','Яндекс'],  stars:5, text:'Очень вкусно, приятная атмосфера! Обязательно придём ещё.' },
    { date:'30.09.2026 12:10', fil:'Точно-сочно Ясная',     plat:['gis','2ГИС'],   stars:4, text:'Всё понравилось, чисто и быстро обслужили. Спасибо!' },
    { date:'29.09.2026 21:05', fil:'Дацюк Арена',           plat:['go','Google'],  stars:3, text:'Неплохое место, но долго ждали заказа. Надо улучшить скорость обслуживания.' },
    { date:'29.09.2026 18:44', fil:'Навертели 8 марта',     plat:['ya','Яндекс'],  stars:5, text:'Замечательно, всё подробно объяснили. Спасибо персоналу!' },
    { date:'29.09.2026 15:20', fil:'Точно-сочно 8 марта',   plat:['gis','2ГИС'],   stars:5, text:'Порции большие, цены приятные. Заходим сюда всей семьёй.' },
    { date:'29.09.2026 13:07', fil:'Навертели Высоцкого',   plat:['go','Google'],  stars:2, text:'Долго ждали заказ, шаурма остыла. В прошлый раз было лучше.' },
    { date:'28.09.2026 20:41', fil:'Навертели Ясная',       plat:['ya','Яндекс'],  stars:4, text:'Вкусно и сытно, но не хватило парковки рядом. В целом рекомендую.' },
    { date:'28.09.2026 18:55', fil:'Точно Сочно ТК Докер',  plat:['gis','2ГИС'],   stars:5, text:'Отличное место для быстрого перекуса. Персонал приветливый.' },
    { date:'28.09.2026 12:30', fil:'Точно-сочно Высоцкого', plat:['go','Google'],  stars:3, text:'Средне. Меню не всегда совпадает с тем, что готовят по факту.' },
    { date:'27.09.2026 19:12', fil:'Столовая Ремарк',       plat:['ya','Яндекс'],  stars:5, text:'Домашняя кухня, всё свежее. Обедаю здесь каждый день.' },
  ];
  function starsHtml(n){ var s=''; for(var i=1;i<=5;i++){ s+='<svg class="'+(i<=n?'on':'off')+'" viewBox="0 0 24 24" fill="currentColor"><polygon points="12 2 15 9 22 9 17 14 19 21 12 17 5 21 7 14 2 9 9 9"/></svg>'; } return '<span class="stars">'+s+'</span>'; }
  var rb=root.querySelector('#reviews-body');
  if(rb) rb.innerHTML=REVIEWS.map(function(r){
    return '<tr><td class="mut">'+r.date+'</td><td>'+r.fil+'</td>'
      +'<td><span class="plat-mini"><img src="'+ICONS[r.plat[0]]+'" alt="">'+r.plat[1]+'</span></td>'
      +'<td>'+starsHtml(r.stars)+'</td><td class="review-text">'+r.text+'</td></tr>';
  }).join('');

  // Переключение периода/фильтров (в пределах своей группы)
  root.querySelectorAll('.date-btn').forEach(function(b){
    b.addEventListener('click', function(){
      var grp=b.parentElement;
      grp.querySelectorAll('.date-btn').forEach(function(x){ x.classList.remove('active'); });
      b.classList.add('active');
    });
  });

  buildTrendChart();

  /* ===================== ДОПОЛНЕНИЕ: данные на картах ===================== */
  var D = window.DGDATA;
  var anStats = [
    ['Филиалов', '11', 'на 2 площадках'],
    ['Средний балл', '<span style="color:var(--ok)">88</span>', 'качество карточек'],
    ['Критичных проблем', '<span style="color:var(--bad)">2</span>', 'в 2 филиалах'],
    ['Верификация', '1<span style="color:var(--ink4);font-size:16px">/11</span>', '0 без галочки · 10 нет данных']
  ].map(function(c){
    return '<div class="stat"><div class="stat-head"><span class="stat-name">'+c[0]+'</span></div>'
      + '<div class="stat-val">'+c[1]+'</div><div class="stat-sub">'+c[2]+'</div></div>';
  }).join('');
  root.querySelector('#an-stats').innerHTML = anStats;

  var traffic = [
    ['Просмотры','13 322','+6% за 30 дней','pos'],
    ['Маршруты','439','+64% за 30 дней','pos'],
    ['Звонки','73','-4% за 30 дней','neg'],
    ['Переходы на сайт','118','+22% за 30 дней','pos']
  ].map(function(c){
    return '<div><div class="stat-name">'+c[0]+'</div><div style="font-size:24px;font-weight:700;margin:2px 0">'+c[1]+'</div>'
      + '<div class="stat-delta '+c[3]+'">'+(c[3]==='pos'?'▲':'▼')+' '+c[2]+'</div></div>';
  }).join('');
  root.querySelector('#an-traffic').innerHTML = traffic;

  root.querySelector('#an-rows').innerHTML = D.branches.map(function(b){
    var data = b.data!=null ? '<b style="color:var(--ok)">'+b.data+'</b>' : '<span class="muted">—</span>';
    var verif = b.verif ? '<span class="badge ok">есть</span>' : '<span class="muted">—</span>';
    var net = b.views>1000 ? ' <span class="muted" style="font-size:11px">сеть</span>' : '';
    return '<tr><td>'+DG.esc(b.name)+'<div style="color:var(--ink4);font-size:12px">Екатеринбург, '+DG.esc(b.addr)+'</div></td>'
      + '<td>'+data+'</td>'
      + '<td>'+(b.rating!=null?b.rating.toFixed(1)+' ★':'<span class="muted">—</span>')+'</td>'
      + '<td>'+DG.fmt(b.views)+net+'</td>'
      + '<td>'+b.routes+net+'</td>'
      + '<td>'+b.calls+net+'</td>'
      + '<td>'+(b.site||0)+'</td>'
      + '<td>'+verif+'</td></tr>';
  }).join('');
});
