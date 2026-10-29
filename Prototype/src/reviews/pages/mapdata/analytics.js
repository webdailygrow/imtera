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
  var PLAT_ICO={ ya:'https://raw.githubusercontent.com/webdailygrow/icons/main/ymaps.webp', gis:'https://raw.githubusercontent.com/webdailygrow/icons/main/2gis.webp', go:'https://raw.githubusercontent.com/webdailygrow/icons/main/gmaps.webp' };

  // ---- Сортировка таблицы филиалов ----
  var sortState={ reviews:{key:null,dir:null}, data:{key:null,dir:null} };
  var REV_KEYS={ avg:function(f){return parseFloat(f.avg);}, total:function(f){return f.total;}, neu:function(f){return f.neu;}, ans:function(f){return f.ans;} };
  var DAT_KEYS={ rating:function(b){return DG.dataScore(b);}, views:function(b){return b.views;}, routes:function(b){return b.routes;}, calls:function(b){return b.calls;}, site:function(b){return b.site;} };
  function sortRows(base, mode){
    var st=sortState[mode]; if(!st.key) return base;
    var acc=(mode==='data'?DAT_KEYS:REV_KEYS)[st.key]; if(!acc) return base;
    return base.slice().sort(function(a,b){ var va=acc(a), vb=acc(b); return st.dir==='asc' ? va-vb : vb-va; });
  }
  function ind(mode,key){ var st=sortState[mode]; var d=(st.key===key)?st.dir:null; return '<span class="sort-ind">'+(d==='desc'?'↓':d==='asc'?'↑':'')+'</span>'; }
  function thS(mode,label,key){ return '<th class="sortable" data-sort="'+key+'">'+label+' '+ind(mode,key)+'</th>'; }

  // Таблица филиалов с переключателем «Отзывы / Данные»
  function renderFilialsReviews(){
    var head='<table><thead><tr>'
      +'<th>Филиал</th>'
      +thS('reviews','Средний рейтинг','avg')+thS('reviews','Всего отзывов','total')
      +thS('reviews','Новые','neu')+thS('reviews','Ответы','ans')
      +'<th><span class="plat-mini"><img src="'+PLAT_ICO.ya+'" alt="">Яндекс</span></th>'
      +'<th><span class="plat-mini"><img src="'+PLAT_ICO.gis+'" alt="">2ГИС</span></th>'
      +'<th><span class="plat-mini"><img src="'+PLAT_ICO.go+'" alt="">Google</span></th>'
      +'</tr></thead><tbody>';
    var body=sortRows(FILIALS,'reviews').map(function(f){
      return '<tr><td class="td-name">'+f.name+'</td>'
        +'<td class="td-rating">'+f.avg+ratingDelta(f.dlt)+'</td>'
        +'<td>'+f.total+'</td>'
        +'<td class="new-up">↑ '+f.neu+'</td>'
        +'<td class="ans-pct" style="color:'+ansColor(f.ans)+'">'+f.ans+'%</td>'
        +platCell(f.ya)+platCell(f.gis)+platCell(f.go)+'</tr>';
    }).join('');
    return head+body+'</tbody></table>';
  }
  // Динамика по филиалам (% изменения за 30 дней) и верификация по площадкам — демо
  var DYN={
    'Дацюк Арена':[6,12,-8,0], 'Дивс':[9,22,4,0], 'Навертели 8 марта':[6,64,12,18],
    'Навертели Высоцкого':[4,30,10,15], 'Навертели Ясная':[-2,8,-5,6], 'Навертели, Сулимова,46':null,
    'Столовая Ремарк':[3,5,-4,0], 'Точно Сочно ТК Докер':[7,18,9,12], 'Точно-сочно 8 марта':[5,10,6,8],
    'Точно-сочно Высоцкого':[6,28,14,22], 'Точно-сочно Ясная':[-3,4,-2,5]
  };
  var VERIF={
    'Дацюк Арена':[1,0], 'Дивс':[0,1], 'Навертели 8 марта':[1,0], 'Навертели Высоцкого':[0,1],
    'Навертели Ясная':[0,0], 'Навертели, Сулимова,46':[0,0], 'Столовая Ремарк':[1,0],
    'Точно Сочно ТК Докер':[1,1], 'Точно-сочно 8 марта':[1,1], 'Точно-сочно Высоцкого':[1,1], 'Точно-сочно Ясная':[0,1]
  };
  function dBadge(pct){ if(pct==null||pct===0) return ''; var up=pct>0; return ' <span class="stat-delta '+(up?'pos':'neg')+'" style="font-size:11px">'+(up?'↑':'↓')+' '+Math.abs(pct)+'%</span>'; }
  function rBadge(d){ if(d==null||d===0) return ''; var up=d>0; return ' <span class="stat-delta '+(up?'pos':'neg')+'" style="font-size:11px">'+(up?'↑':'↓')+' '+Math.abs(d).toFixed(2)+'</span>'; }
  function verifCell(name){
    var v=VERIF[name]||[0,0];
    function ico(src,on,t){ return '<img class="verif-ico'+(on?'':' off')+'" src="'+src+'" alt="'+t+'" title="'+t+(on?': подтверждена':': не подтверждена')+'">'; }
    return '<span class="verif-wrap">'+ico(PLAT_ICO.ya,v[0],'Яндекс')+ico(PLAT_ICO.gis,v[1],'2ГИС')+'</span>';
  }
  function renderFilialsData(){
    var head='<table><thead><tr>'
      +'<th>Филиал</th>'
      +thS('data','Данные','rating')+thS('data','Просмотры','views')+thS('data','Маршруты','routes')
      +thS('data','Звонки','calls')+thS('data','Сайт','site')+'<th>Верификация</th>'
      +'</tr></thead><tbody>';
    var mut='<span class="mut">—</span>';
    var body=sortRows(window.DGDATA.branches,'data').map(function(b){
      var d=DYN[b.name]; var noData=(d==null);
      var sc=DG.dataScore(b), sCol=DG.scoreColor(sc);
      var dataTd='<td><div style="display:flex;align-items:center;gap:8px;min-width:116px"><b style="width:26px;color:'+sCol+'">'+sc+'</b>'
        +'<div style="flex:1;max-width:80px;height:5px;background:#e6e9f2;border-radius:3px;overflow:hidden"><i style="display:block;height:100%;width:'+sc+'%;background:'+sCol+'"></i></div></div></td>';
      return '<tr><td class="td-name"><a class="fil-link" data-fil="'+DG.esc(b.name)+'">'+DG.esc(b.name)+'</a></td>'
        +dataTd
        +'<td>'+(noData?mut:DG.fmt(b.views)+dBadge(d[0]))+'</td>'
        +'<td>'+(noData?mut:b.routes+dBadge(d[1]))+'</td>'
        +'<td>'+(noData?mut:b.calls+dBadge(d[2]))+'</td>'
        +'<td>'+(noData?mut:b.site+dBadge(d[3]))+'</td>'
        +'<td>'+verifCell(b.name)+'</td></tr>';
    }).join('');
    return head+body+'</tbody></table>';
  }
  // Переход на страницу редактирования данных конкретного филиала
  function gotoCard(name){
    if(window.DG && DG.go) DG.go('mapdata/card');
    if(name && window.DGCard && DGCard.selectByName) DGCard.selectByName(name);
  }
  var filTable=root.querySelector('#fil-table'), curMode='reviews';
  function renderFilials(mode){
    if(!filTable) return;
    curMode=mode;
    filTable.innerHTML = mode==='data' ? renderFilialsData() : renderFilialsReviews();
    if(mode==='data') filTable.querySelectorAll('.fil-link').forEach(function(a){
      a.addEventListener('click', function(){ gotoCard(a.getAttribute('data-fil')); });
    });
    // сортировка по клику на заголовок: убывание → возрастание → по умолчанию
    filTable.querySelectorAll('th.sortable').forEach(function(th){
      th.addEventListener('click', function(){
        var key=th.getAttribute('data-sort'), st=sortState[mode];
        if(st.key!==key){ st.key=key; st.dir='desc'; }
        else if(st.dir==='desc'){ st.dir='asc'; }
        else { st.key=null; st.dir=null; }
        renderFilials(mode);
      });
    });
  }
  renderFilials('reviews');
  root.querySelectorAll('#fil-toggle .seg-btn').forEach(function(b){
    b.addEventListener('click', function(){
      root.querySelectorAll('#fil-toggle .seg-btn').forEach(function(x){ x.classList.remove('active'); });
      b.classList.add('active');
      renderFilials(b.getAttribute('data-mode'));
    });
  });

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

  // Виджеты данных карточек — в одном стиле с виджетами отзывов, под ними.
  // Маршруты и звонки объединены в один виджет; «Переходы на сайт» отключены.
  var dataStats = [
    ['Просмотры', '13 322', '<span class="stat-delta pos">↑ 6%</span>', 'на картах за 30 дней', ''],
    ['Данные на картах', '88', '<span class="stat-delta pos">↑ 3</span>', 'качество карточек', ''],
    ['Маршруты и звонки', '512', '<span class="stat-delta pos">↑ 28%</span>', '439 маршрутов · 73 звонка', ''],
    ['Критичных проблем', '2', '<span class="stat-delta pos">↓ 1</span>', 'нажмите, чтобы исправить', 'crit'],
    ['Верификация', '1<span style="color:#9ca3af;font-size:16px">/11</span>', '<span class="stat-delta pos">↑ 1</span>', '10 филиалов без данных', '']
  ].map(function(c){
    var cls = 'stat-card' + (c[4]==='crit' ? ' clickable' : '');
    var attr = c[4]==='crit' ? ' data-act="crit" role="button" tabindex="0"' : '';
    return '<div class="'+cls+'"'+attr+'>'
      + '<div class="stat-head"><span class="stat-name">'+c[0]+'</span></div>'
      + '<div class="stat-val">'+c[1]+(c[2]?' '+c[2]:'')+'</div>'
      + '<div class="stat-sub">'+c[3]+'</div></div>';
  }).join('');
  root.querySelector('#data-stats').innerHTML = dataStats;

  /* ---- Фильтр филиалов с группировкой по городам / регионам ---- */
  // Гео-привязка филиалов (для демонстрации группировки)
  var GEO={
    'Дацюк Арена':['Екатеринбург','Свердловская область'],
    'Дивс':['Верхняя Пышма','Свердловская область'],
    'Навертели 8 марта':['Екатеринбург','Свердловская область'],
    'Навертели Высоцкого':['Екатеринбург','Свердловская область'],
    'Навертели Ясная':['Екатеринбург','Свердловская область'],
    'Навертели, Сулимова,46':['Екатеринбург','Свердловская область'],
    'Столовая Ремарк':['Берёзовский','Свердловская область'],
    'Точно Сочно ТК Докер':['Челябинск','Челябинская область'],
    'Точно-сочно 8 марта':['Екатеринбург','Свердловская область'],
    'Точно-сочно Высоцкого':['Екатеринбург','Свердловская область'],
    'Точно-сочно Ясная':['Екатеринбург','Свердловская область']
  };
  var filSel=root.querySelector('#fil-sel');
  function cityOf(name){ return (GEO[name]||['Екатеринбург'])[0]; }
  // «Все филиалы» всегда сгруппированы по городам
  if(filSel){
    var names = D.branches.map(function(b){ return b.name; });
    var html = '<option value="all">Все филиалы ('+names.length+')</option>';
    var groups = {};
    names.forEach(function(n){ var g=cityOf(n); (groups[g]=groups[g]||[]).push(n); });
    Object.keys(groups).sort(function(a,b){return a.localeCompare(b,'ru');}).forEach(function(g){
      var list=groups[g].sort(function(a,b){return a.localeCompare(b,'ru');});
      html += '<optgroup label="'+g+' ('+list.length+')">';
      html += '<option value="g:'+g+'">Все · '+g+'</option>';
      html += list.map(function(n){ return '<option value="f:'+n+'">'+n+'</option>'; }).join('');
      html += '</optgroup>';
    });
    filSel.innerHTML = html;
  }

  /* ---- Модалка критичных проблем ---- */
  var CRIT=[
    { branch:'Навертели 8 марта', plat:'Яндекс', pk:'ya', problem:'Телефон не совпадает с CRM' },
    { branch:'Точно-сочно 8 марта', plat:'2ГИС', pk:'gis', problem:'Часы работы устарели' }
  ];
  var critModal=root.querySelector('#crit-modal'), critList=root.querySelector('#crit-list');
  if(critList) critList.innerHTML=CRIT.map(function(c,i){
    return '<div class="crit-item">'
      + '<div class="crit-top"><span class="crit-branch">'+DG.esc(c.branch)+'</span>'
      + '<span class="crit-plat"><img class="crit-plat-ico" src="'+PLAT_ICO[c.pk]+'" alt="">'+DG.esc(c.plat)+'</span></div>'
      + '<div class="crit-prob" title="'+DG.esc(c.problem)+'">'+DG.esc(c.problem)+'</div>'
      + '<button class="btn crit-fix" data-fix="'+i+'">Исправить в карточке →</button>'
      + '</div>';
  }).join('');
  function openCrit(){ if(critModal){ critModal.hidden=false; } }
  function closeCrit(){ if(critModal){ critModal.hidden=true; } }
  var critCard=root.querySelector('[data-act="crit"]');
  if(critCard){ critCard.addEventListener('click', openCrit); critCard.addEventListener('keydown', function(e){ if(e.key==='Enter'||e.key===' '){ e.preventDefault(); openCrit(); } }); }
  var critClose=root.querySelector('#crit-close');
  if(critClose) critClose.addEventListener('click', closeCrit);
  if(critModal) critModal.addEventListener('click', function(e){ if(e.target===critModal) closeCrit(); });
  root.querySelectorAll('.crit-fix').forEach(function(btn){
    btn.addEventListener('click', function(){ var c=CRIT[+btn.getAttribute('data-fix')]; closeCrit(); gotoCard(c&&c.branch); });
  });
});
