/* ================================================================
   DailyGrow — Демо-виджет отзывов
   Файл: reviews-widget.js  →  вкладка JS/TSX в Flexbe
   ================================================================ */

var C   = 'https://cdn.jsdelivr.net/gh/webdailygrow/reviews@main/';
var ICO = 'https://cdn.jsdelivr.net/gh/webdailygrow/icons@main/';

/* Иконки площадок */
var SRC_ICONS = {
  ya:    ICO + 'ymaps.webp',
  gis:   ICO + '2gis.webp',
  gmap:  ICO + 'gmaps.webp'
};
var SRC_NAMES = { ya:'Яндекс Карты', gis:'2ГИС', gmap:'Google' };

var COLORS = ['#6c47ff','#1a1a2e','#b5451b','#0f6e56','#9b2335','#1d5c8f','#7a5200','#2d3748'];
var SP = 'M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z';

var D = {
  orgId:'175810691116',
  orgName:'Ресторан «Сахалин»',
  widgetId:'w-sakhalin',   /* id виджета для UTM/referral и атрибуции регистраций */
  host:'sakhalin-rest.ru', /* fallback-домен сайта клиента (на проде берётся из location.hostname) */
  rating:4.9,
  reviewCount:5173,
  starDist:[4890,250,22,8,3],
  highlight:'Лучший морепродукт в Москве — уровень токийских ресторанов прямо здесь',
  attributes:[
    {name:'Кухня',    score:4.9},
    {name:'Сервис',   score:4.8},
    {name:'Атмосфера',score:4.9},
    {name:'Цены',     score:4.4}
  ],
  allPhotos:[1,2,3,4,5,6,7,8].map(function(n){return C+n+'.webp'}),
  /* src: 'ya' | 'gis' | 'gmap' */
  reviews:[
    {name:'Алексей Воронов', initial:'А', rating:5, date:'14 мая 2026', src:'ya',
     text:'Рыба удивительной свежести — сашими просто тают во рту. Официант посоветовал отличное японское виски под камчатского краба. Один из лучших ресторанов где я был. Обязательно вернусь с семьёй.',
     photos:[C+'1.webp',C+'2.webp',C+'3.webp']},
    {name:'Мария Соколова',  initial:'М', rating:5, date:'12 мая 2026', src:'gis',
     text:'Отмечали годовщину свадьбы. Столик у окна с видом на набережную. Морской ёж, краб, устрицы — всё безупречно. Сомелье идеально подобрал вино под каждое блюдо.',
     photos:[C+'4.webp',C+'5.webp']},
    {name:'Дмитрий Ким',     initial:'Д', rating:5, date:'10 мая 2026', src:'gmap',
     text:'Уха из камчатского краба — поэзия в тарелке. Порции большие, подача красивая. Персонал внимательный без навязчивости. Лучший обеденный опыт в Москве за последний год.',
     photos:[C+'6.webp']},
    {name:'Елена Быкова',    initial:'Е', rating:5, date:'8 мая 2026',  src:'ya',
     text:'Взяли тартар из гребешка и краба в панцире — невероятно! Интерьер стильный, не шумно. Обязательно вернёмся — хотим попробовать сезонное меню.',
     photos:[C+'7.webp',C+'8.webp']},
    {name:'Сергей Антонов',  initial:'С', rating:5, date:'5 мая 2026',  src:'gis',
     text:'Постоянный гость три года подряд. Сезонное меню меняется — всегда есть что-то новое. Шеф следит за качеством лично. Каждый визит как первый раз.',
     photos:[C+'1.webp',C+'3.webp']},
    {name:'Ольга Петрова',   initial:'О', rating:5, date:'2 мая 2026',  src:'gmap',
     text:'Пришли спонтанно после прогулки по набережной — это стал лучший вечер месяца. Тигровые креветки на гриле и гребешки с трюфельным маслом — просто шедевр.',
     photos:[C+'2.webp']},
    {name:'Иван Кравцов',    initial:'И', rating:5, date:'28 апр 2026', src:'ya',
     text:'Корпоратив на 12 человек прошёл безупречно. Менеджер зала помог с меню, сомелье подобрал вина. Все гости в восторге — уже бронируем снова.',
     photos:[C+'4.webp',C+'6.webp']},
    {name:'Павел Сорокин',   initial:'П', rating:5, date:'24 апр 2026', src:'ya',
     text:'Отличное место, рекомендую.',
     photos:[]},
    {name:'Анна Лебедева',   initial:'А', rating:4, date:'21 апр 2026', src:'gmap',
     text:'Вкусно, но ждали столик минут 20 даже с бронью. В остальном всё на высоте — обслуживание, подача, атмосфера.',
     photos:[]},
    {name:'Виктор Зайцев',   initial:'В', rating:5, date:'18 апр 2026', src:'gis',
     text:'Бываю в «Сахалине» регулярно по работе — вожу сюда партнёров и инвесторов. Ни разу не подвели: кухня стабильно великолепная, винная карта впечатляет даже искушённых гостей, а уровень сервиса такой, что хочется возвращаться. Отдельно отмечу работу хостес и сомелье — чувствуется школа. Для деловых ужинов в центре Москвы это место номер один без преувеличения.',
     photos:[]},
    {name:'Марина Котова',   initial:'М', rating:5, date:'15 апр 2026', src:'ya',
     text:'Прекрасный вечер, спасибо команде!',
     photos:[]}
  ]
};

/* ─────────────────────────────
   HELPERS
───────────────────────────── */
function esc(s){return String(s||'').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;')}
function col(i){return COLORS[i%COLORS.length]}

/* UTM/referral: ссылки виджета на DailyGrow несут метку источника —
   домен сайта клиента + id виджета. Даёт SEO-бэклинк и атрибуцию входящих регистраций. */
function dgHost(){
  var h=(typeof location!=='undefined'&&location.hostname&&location.hostname!=='localhost'&&location.hostname!=='127.0.0.1')?location.hostname:(D.host||'');
  return h;
}
function dgLink(path){
  var wid=D.widgetId||'';
  var p={utm_source:dgHost(),utm_medium:'referral',utm_campaign:'reviews_widget',utm_content:wid,ref:wid};
  var qs=[];
  for(var k in p){ if(p[k]) qs.push(k+'='+encodeURIComponent(p[k])); }
  return 'https://dailygrow.ru'+path+(path.indexOf('?')>-1?'&':'?')+qs.join('&');
}

/* Правило округления:
   .0 .1 .2 → round down (0 half stars)
   .3 .4 .5 .6 .7 → half star
   .8 .9 → round up (full star)
   Примеры: 4.0→4, 4.2→4, 4.3→4.5, 4.7→4.5, 4.8→5, 4.9→5 */
function stRound(r){
  var f=Math.floor(r);
  var d=r-f;
  if(d>=0.8) return f+1;       /* округл вверх */
  if(d>=0.3) return f+0.5;     /* полузвезда */
  return f;                    /* округл вниз */
}
function stH(r,big){
  var rounded=stRound(r);
  var f=Math.floor(rounded);
  var h=(rounded-f)===0.5?1:0;
  var e=5-f-h;
  var sz=big?20:13;
  var cl=big?'star':'ms';
  var out='';
  for(var i=0;i<f;i++) out+='<svg class="'+cl+'" width="'+sz+'" height="'+sz+'" viewBox="0 0 24 24"><path d="'+SP+'"/></svg>';
  if(h) out+='<svg class="'+cl+' h" width="'+sz+'" height="'+sz+'" viewBox="0 0 24 24"><path d="'+SP+'"/></svg>';
  for(var j=0;j<e;j++) out+='<svg class="'+cl+' e" width="'+sz+'" height="'+sz+'" viewBox="0 0 24 24"><path d="'+SP+'"/></svg>';
  return out;
}

function srcIcon(src,sz){
  sz=sz||16;
  var url=SRC_ICONS[src]||SRC_ICONS.ya;
  var nm=SRC_NAMES[src]||'';
  return '<img src="'+esc(url)+'" width="'+sz+'" height="'+sz+'" alt="'+esc(nm)+'" style="border-radius:4px;flex-shrink:0">';
}

/* ─────────────────────────────
   MODAL (фото-карусель + отзыв / полный текст)
───────────────────────────── */
var modalPhotos=[];    /* все фото для карусели (URL) */
var modalPhotoMap=[];  /* [{url, ri}] — для синхронизации с отзывом */
var modalPhotoIdx=0;   /* текущий индекс */

function buildPhotoMap(){
  var pm=[];
  D.reviews.forEach(function(r,ri){
    (r.photos||[]).forEach(function(url){pm.push({url:url,ri:ri});});
  });
  D.allPhotos.forEach(function(url){
    if(!pm.some(function(p){return p.url===url;})) pm.push({url:url,ri:-1});
  });
  return pm;
}

function openReviewModal(photoUrl, reviewIdx, allPhotos){
  var modal=document.getElementById('rw-modal');
  var body=document.getElementById('rw-modal-body');
  if(!modal||!body) return;

  /* Строим photoMap: сначала фото текущего отзыва, потом остальные */
  var pm=buildPhotoMap();
  var thisPm=[], otherPm=[];
  pm.forEach(function(p){
    if(reviewIdx!==undefined && reviewIdx>=0 && p.ri===reviewIdx){
      thisPm.push(p);
    } else {
      otherPm.push(p);
    }
  });
  /* Если reviewIdx не задан — просто весь список */
  var orderedPm=(reviewIdx!==undefined && reviewIdx>=0)
    ? thisPm.concat(otherPm)
    : pm;

  modalPhotoMap=orderedPm;
  modalPhotos=orderedPm.map(function(p){return p.url;});

  if(photoUrl){
    var found=orderedPm.findIndex(function(p){return p.url===photoUrl;});
    modalPhotoIdx=found>=0?found:0;
  } else {
    modalPhotoIdx=0;
  }

  var ri=(modalPhotoMap[modalPhotoIdx]||{}).ri;
  renderModalContent(ri>=0?ri:undefined);
  modal.classList.add('open');
  try{document.body.style.overflow='hidden';}catch(e){}
}

function renderModalContent(reviewIdx){
  var body=document.getElementById('rw-modal-body');
  if(!body) return;
  /* Всегда берём ri из photoMap текущего фото */
  var autoRi=(modalPhotoMap[modalPhotoIdx]||{}).ri;
  var finalRi=(autoRi!==undefined && autoRi>=0)?autoRi:(reviewIdx!==undefined?reviewIdx:-1);
  var r=finalRi>=0?D.reviews[finalRi]:null;
  var html='';

  /* Карусель фото */
  if(modalPhotos.length){
    var cur=modalPhotos[modalPhotoIdx];
    var curMap=modalPhotoMap[modalPhotoIdx]||{};
    /* Считаем сколько фото принадлежит текущему отзыву */
    var groupSize=modalPhotoMap.filter(function(p){return p.ri===curMap.ri;}).length;
    var posInGroup=modalPhotoMap.slice(0,modalPhotoIdx+1).filter(function(p){return p.ri===curMap.ri;}).length;
    var showCounter=modalPhotos.length>1;
    html+='<div class="rw-car-wrap">'
      +(modalPhotos.length>1?'<button class="rw-car-arr rw-car-prev" aria-label="Назад">&#8249;</button>':'')
      +'<div class="rw-car-img-wrap"><img class="rw-car-img" src="'+esc(cur)+'" alt=""></div>'
      +(modalPhotos.length>1?'<button class="rw-car-arr rw-car-next" aria-label="Вперёд">&#8250;</button>':'')
      +(showCounter?'<div class="rw-car-counter">'+(modalPhotoIdx+1)+' / '+modalPhotos.length+'</div>':'')
    +'</div>';
    /* Точки: показываем только фото текущей группы (отзыва) */
    if(groupSize>1){
      html+='<div class="rw-car-dots">';
      var gStart=modalPhotoMap.findIndex(function(p){return p.ri===curMap.ri;});
      for(var gi=gStart;gi<gStart+groupSize;gi++){
        html+='<button class="rw-car-dot'+(gi===modalPhotoIdx?' active':'')+'" data-ci="'+gi+'"></button>';
      }
      html+='</div>';
    }
  }

  /* Карточка отзыва */
  if(r){
    var ini=(r.initial||(r.name||'А').charAt(0)).toUpperCase();
    var ri=finalRi>=0?finalRi:D.reviews.indexOf(r);
    html+='<div style="display:flex;align-items:center;gap:10px;margin:14px 0 8px">'
      +'<div style="width:38px;height:38px;border-radius:50%;background:'+col(ri)+';display:flex;align-items:center;justify-content:center;font-family:var(--ff);font-size:13px;font-weight:900;color:#fff;flex-shrink:0">'+esc(ini)+'</div>'
      +'<div>'
        +'<div style="font-size:14px;font-weight:700;color:var(--ink)">'+esc(r.name||'Аноним')+'</div>'
        +'<div style="display:flex;align-items:center;gap:5px;margin-top:2px">'+srcIcon(r.src,13)+'<span style="font-size:11px;color:var(--ink3)">'+esc(r.date||'')+'</span></div>'
      +'</div>'
    +'</div>';
    html+='<div style="margin-bottom:8px">'+stH(r.rating||5,false)+'</div>';
    html+='<div style="font-size:14px;color:var(--ink2);line-height:1.7">'+esc(r.text||'')+'</div>';
  } else if(!modalPhotos.length){
    html='<div style="padding:20px;text-align:center;color:var(--ink3)">Нет данных</div>';
  }

  body.innerHTML=html;
}

function closeModal(){
  var modal=document.getElementById('rw-modal');
  if(modal) modal.classList.remove('open');
  try{document.body.style.overflow='';}catch(e){}
}

/* ─────────────────────────────
   SIDEBAR
───────────────────────────── */
function sidebar(d){
  var rnum=parseFloat(d.rating).toFixed(1);
  var cnt=Number(d.reviewCount).toLocaleString('ru-RU');
  var total=d.starDist.reduce(function(a,b){return a+b},0);

  var bars='';
  [5,4,3,2,1].forEach(function(star,i){
    var pct=Math.round(d.starDist[i]/total*100);
    bars+='<div class="star-bar-row">'
      +'<span class="star-bar-num">'+star+'</span>'
      +'<svg width="10" height="10" viewBox="0 0 24 24" style="fill:var(--gold);flex-shrink:0;display:block"><path d="'+SP+'"/></svg>'
      +'<div class="star-bar-track"><div class="star-bar-fill" data-pct="'+pct+'"></div></div>'
      +'<span class="star-bar-cnt">'+d.starDist[i].toLocaleString('ru-RU')+'</span>'
    +'</div>';
  });

  /* Рейтинг в венке из двух изогнутых лавровых ветвей (SVG) */
  var wreath='<div class="sb-rating-wreath">'
    +'<img class="wreath-leaf left" src="'+ICO+'lv.webp" alt="" aria-hidden="true">'
    +'<img class="wreath-leaf right" src="'+ICO+'rv.webp" alt="" aria-hidden="true">'
    +'<div class="sb-num-wrap">'
      +'<div class="sb-num">'+rnum+'</div>'
      +'<div class="sb-stars">'+stH(parseFloat(rnum),true)+'</div>'
      +'<div class="sb-total">'+cnt+' отзывов</div>'
    +'</div>'
  +'</div>';

  /* Логотипы площадок + награды в одной строке.
     hasAwards — флаг из админки (есть ли награды у компании). */
  var hasAwards = true; /* демо: награды включены */
  var awardsHTML = hasAwards
    ? '<div class="sb-src-awards">'
        +'<img class="sb-award-icon" src="'+ICO+'gp.webp" alt="Хорошее место Яндекса" title="Хорошее место Яндекса">'
        +'<img class="sb-award-icon" src="'+ICO+'p2.webp" alt="Премия 2ГИС" title="Премия 2ГИС">'
      +'</div>'
    : '';
  var sourceStack='<div class="sb-src-row'+(hasAwards?' has-awards':'')+'">'
    +'<div class="sb-src-stack">'
      +'<div class="sb-src-chip"><img src="'+esc(SRC_ICONS.ya)+'" alt="Яндекс Карты" width="26" height="26"></div>'
      +'<div class="sb-src-chip"><img src="'+esc(SRC_ICONS.gis)+'" alt="2ГИС" width="26" height="26"></div>'
      +'<div class="sb-src-chip"><img src="'+esc(SRC_ICONS.gmap)+'" alt="Google" width="26" height="26"></div>'
    +'</div>'
    +awardsHTML
  +'</div>';



  return '<div class="sidebar">'
    +'<div class="sb-rating-big">'
      +wreath
      +'<div class="sb-org" style="margin-top:6px">'+esc(d.orgName)+'</div>'
      +sourceStack
    +'</div>'
    +'<hr class="sb-divider">'
    +'<div class="star-bars">'+bars+'</div>'
    +'<hr class="sb-divider">'
    +'<a class="sb-btn" href="https://yandex.ru/maps/org/'+esc(d.orgId)+'/reviews/" target="_blank">Оставить отзыв</a>'
  +'</div>';
}

/* ─────────────────────────────
   SOURCE ROW (шапка)
───────────────────────────── */
function srcRow(){
  /* Порядок: Все → Яндекс → 2ГИС → Google. По умолчанию «Все» активен. */
  var sources=[
    {key:'ya',   label:'Яндекс', score:'4.9', cnt:'5 173'},
    {key:'gis',  label:'2ГИС',   score:'4.8', cnt:'312'},
    {key:'gmap', label:'Google', score:'4.7', cnt:'843'}
  ];
  var out='<div class="src-row">'
    +'<div class="src-badge src-badge-all active" data-src-filter="all">'
      +'<span class="sb-name" style="font-weight:700">Все</span>'
    +'</div>';
  sources.forEach(function(s){
    out+='<div class="src-badge" data-src-filter="'+s.key+'">'
      +'<img class="sb-logo" src="'+esc(SRC_ICONS[s.key])+'" alt="'+esc(s.label)+'">'
      +'<span class="sb-name">'+esc(s.label)+'</span>'
      +'<span class="sb-score" style="font-weight:500">'+s.score+'</span>'
      +'<span class="sb-cnt">'+s.cnt+'</span>'
    +'</div>';
  });
  return out+'</div>';
}

/* ─────────────────────────────
   HIGHLIGHT
───────────────────────────── */
var HL_QUOTES = [
  'Лучший морепродукт в Москве — уровень токийских ресторанов прямо здесь',
  'Каждое блюдо — как отдельное произведение: сашими тают во рту, а устрицы просто идеальны',
  'Атмосфера набережной, безупречный сервис и краб в панцире — вечер, который хочется повторить',
  'Сомелье, живая рыба, виды на Москву-реку — сюда возвращаешься снова и снова'
];
var HL_IDX = Math.floor(Math.random() * HL_QUOTES.length);

function hlBlock(d){
  var quote = HL_QUOTES[HL_IDX];
  return '<div class="hl">'
    +'<div><div class="hl-lbl">ИИ выбрал лучшую цитату</div><div class="hl-txt">'+esc(quote)+'</div></div>'
  +'</div>';
}

/* ─────────────────────────────
   FOOTER
───────────────────────────── */
function footer(d){
  return '<div class="wfoot">'
    +'<a class="wfoot-dg" href="'+dgLink('/reviews_widget/')+'" target="_blank" rel="noopener">Сделано в DailyGrow</a>'
    +'<a class="wfoot-link" href="https://yandex.ru/maps/org/'+esc(d.orgId)+'/reviews/" target="_blank">Все отзывы →</a>'
  +'</div>';
}

/* ─────────────────────────────
   GALLERY (фото лента — клик открывает модалку с отзывом)
───────────────────────────── */
function galleryStrip(d, srcFilter){
  /* Фильтруем отзывы по площадке */
  var filteredReviews = srcFilter
    ? d.reviews.filter(function(r){return r.src===srcFilter;})
    : d.reviews;

  /* Строим photoMap только из отзывов текущего фильтра */
  var photoMap=[];
  filteredReviews.forEach(function(r,_){
    var ri=d.reviews.indexOf(r);
    (r.photos||[]).forEach(function(url){
      photoMap.push({url:url,ri:ri});
    });
  });

  /* Если нет фильтра — добавляем фото без отзыва */
  if(!srcFilter){
    d.allPhotos.forEach(function(url){
      var already=photoMap.some(function(p){return p.url===url;});
      if(!already) photoMap.push({url:url,ri:-1});
    });
  }

  if(!photoMap.length) return '';

  /* Фото-галерея без заголовка */
  var out='<div style="padding:18px 24px">'
    +'<div style="display:flex;gap:8px;overflow-x:auto;scrollbar-width:none">';

  photoMap.slice(0,12).forEach(function(p,idx){
    var isLast=idx===11&&photoMap.length>12;
    out+='<div class="gal-photo-trig" data-photo="'+esc(p.url)+'" data-ri="'+p.ri
      +'" style="width:128px;height:128px;border-radius:14px;flex-shrink:0;overflow:hidden;cursor:zoom-in;position:relative;background:#f0ece6">'
      +'<img src="'+esc(p.url)+'" style="width:100%;height:100%;object-fit:cover;display:block" alt="" loading="lazy">'
      +(isLast?'<div style="position:absolute;inset:0;background:rgba(14,13,11,.55);display:flex;align-items:center;justify-content:center;font-family:var(--ff);font-size:16px;font-weight:900;color:#fff">+'+(photoMap.length-12)+'</div>':'')
    +'</div>';
  });
  return out+'</div></div>';
}

/* ─────────────────────────────
   ATTRS
───────────────────────────── */
function attrsBlock(d){
  var out='<div style="display:flex;gap:8px;flex-wrap:wrap;padding:14px 24px 0">';
  d.attributes.forEach(function(a){
    var pct=Math.min(100,Math.round(a.score/5*100));
    out+='<div style="flex:1;min-width:100px;background:#fafaf8;border:1px solid var(--brd);border-radius:12px;padding:12px 14px">'
      +'<div style="font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:var(--ink3);margin-bottom:4px">'+esc(a.name)+'</div>'
      +'<div style="font-family:var(--ff);font-size:20px;font-weight:900;color:var(--ink);line-height:1">'+a.score.toFixed(1)+'</div>'
      +'<div style="height:3px;background:var(--brd);border-radius:2px;margin-top:7px;overflow:hidden"><div class="attr-fill" data-pct="'+pct+'" style="height:100%;border-radius:2px;background:linear-gradient(90deg,var(--gold),var(--purple));width:0%;transition:width .9s ease"></div></div>'
    +'</div>';
  });
  return out+'</div>';
}

/* ─────────────────────────────
   VIEW GRID
───────────────────────────── */
var currentSrcFilter = null; /* null = все */

function renderCards(d, srcFilter){
  var reviews = srcFilter
    ? d.reviews.filter(function(r){return r.src===srcFilter;})
    : d.reviews;

  /* По умолчанию (все) — только 6; при фильтре — все отзывы платформы */
  if(!srcFilter) reviews = reviews.slice(0, 6);

  if(!reviews.length){
    return '';
  }

  var cards='<div class="cards-grid">';
  reviews.forEach(function(r,i){
    var realIdx = d.reviews.indexOf(r);
    var ini=(r.initial||(r.name||'А').charAt(0)).toUpperCase();
    /* Обрезаем текст — «Смотреть полностью» открывает модалку */
    var shortText = r.text.length>120 ? r.text.slice(0,120)+'…' : r.text;
    var hasMore   = r.text.length>120;

    cards+='<div class="card">'
      +'<div class="card-hd">'
        +'<div class="av" style="background:'+col(realIdx)+'">'+esc(ini)+'</div>'
        +'<div style="min-width:0">'
          +'<div class="card-nm">'+esc(r.name||'Аноним')+'</div>'
          +'<div class="card-src">'+srcIcon(r.src,12)+'<span>'+esc(r.date||'')+'</span></div>'
        +'</div>'
      +'</div>'
      +'<div class="mstars">'+stH(r.rating||5,false)+'</div>'
      +'<div class="card-txt">'+esc(shortText)+'</div>'
      +(hasMore
        ?'<button class="card-more-btn" data-ri="'+realIdx+'">смотреть полностью</button>'
        :'')
    +'</div>';
  });
  /* Дополняем до 6 пустыми белыми карточками — виджет не меняет размер */
  var minCards = 6;
  var need = minCards - reviews.length;
  for(var k=0;k<need;k++){
    cards+='<div class="card card-empty"></div>';
  }
  cards+='</div>';
  return cards;
}

function viewGrid(d){
  return hlBlock(d)
    +srcRow()
    +'<div class="main-layout">'
      +sidebar(d)
      +'<div class="content-area">'
        +'<div id="grid-gallery-wrap">'+galleryStrip(d,null)+'</div>'
        +'<div class="grid-sep"></div>'
        +'<div id="grid-cards-wrap">'+renderCards(d,null)+'</div>'
      +'</div>'
    +'</div>'
    +footer(d);
}

/* ─────────────────────────────
   VIEW LIST
───────────────────────────── */
function renderListRows(d, srcFilter){
  var reviews = srcFilter
    ? d.reviews.filter(function(r){return r.src===srcFilter;})
    : d.reviews;

  if(!reviews.length){
    return '<div class="cards-list"></div>';
  }

  var rows='<div class="cards-list">';
  reviews.forEach(function(r){
    var realIdx=d.reviews.indexOf(r);
    var ini=(r.initial||(r.name||'А').charAt(0)).toUpperCase();
    /* Длинный текст обрезаем, «смотреть полностью» раскрывает блок */
    var full=r.text||'';
    var isLong=full.length>160;
    var shortTxt=isLong?full.slice(0,160)+'…':full;

    rows+='<div class="card-row">'
      +'<div class="av" style="background:'+col(realIdx)+'">'+esc(ini)+'</div>'
      +'<div class="cr-body">'
        +'<div class="cr-top">'
          +'<span class="cr-nm">'+esc(r.name||'Аноним')+'</span>'
          +'<div class="mstars">'+stH(r.rating||5,false)+'</div>'
          +'<div class="cr-dt">'+srcIcon(r.src,11)+'<span>'+esc(r.date||'')+'</span></div>'
        +'</div>'
        +'<div class="cr-txt" data-full="'+esc(full)+'" data-short="'+esc(shortTxt)+'">'+esc(isLong?shortTxt:full)+'</div>'
        +(isLong?'<button class="cr-more" data-expanded="0">смотреть полностью</button>':'')
        +(r.photos&&r.photos.length
          ?'<div class="cr-photos">'+r.photos.slice(0,4).map(function(u){
              return '<img class="rph gal-photo-trig" data-photo="'+esc(u)+'" data-ri="'+realIdx+'" src="'+esc(u)+'" alt="" loading="lazy">';
            }).join('')+'</div>'
          :'')
      +'</div>'
    +'</div>';
  });
  return rows+'</div>';
}

function viewList(d){
  return hlBlock(d)+srcRow()
    +'<div class="main-layout">'+sidebar(d)
    +'<div class="content-area"><div id="list-rows-wrap">'+renderListRows(d,null)+'</div></div></div>'
    +footer(d);
}

/* ─────────────────────────────
   VIEW CAROUSEL
───────────────────────────── */
function viewCarousel(d){
  var cards='<div class="car-track" id="car-track">';
  d.reviews.forEach(function(r,i){
    var ini=(r.initial||(r.name||'А').charAt(0)).toUpperCase();
    cards+='<div class="c-card">'
      +'<div class="c-hd"><div class="av" style="background:'+col(i)+'">'+esc(ini)+'</div>'
      +'<div><div class="c-nm">'+esc(r.name||'Аноним')+'</div>'
      +'<div class="c-src">'+srcIcon(r.src,11)+'<span class="c-dt">'+esc(r.date||'')+'</span></div></div></div>'
      +'<div class="mstars">'+stH(r.rating||5,false)+'</div>'
      +'<div class="c-txt">'+esc(r.text||'')+'</div>'
    +'</div>';
  });
  cards+='</div>';
  var dots='<div class="car-nav"><div style="display:flex;gap:8px;align-items:center">'
    +'<button class="car-arr" id="car-prev"><svg viewBox="0 0 24 24"><polyline points="15 18 9 12 15 6"/></svg></button>'
    +'<button class="car-arr" id="car-next"><svg viewBox="0 0 24 24"><polyline points="9 18 15 12 9 6"/></svg></button>'
    +'</div><div class="car-dots" id="car-dots">';
  d.reviews.forEach(function(_,i){dots+='<button class="car-dot'+(i===0?' active':'')+'" data-idx="'+i+'"></button>';});
  dots+='</div></div>';
  return hlBlock(d)+srcRow()
    +'<div class="main-layout">'+sidebar(d)
    +'<div class="content-area"><div class="car-wrap">'+cards+dots+'</div></div></div>'
    +footer(d);
}

/* ─────────────────────────────
   VIEW FAB
───────────────────────────── */
function viewFab(d){
  var r0=d.reviews[0];
  return '<div class="fab-demo">'
    +'<div class="fab-desc">'
      +'<h3>Плавающая кнопка виджета</h3>'
      +'<p>Закреплённая кнопка в углу сайта. При клике открывается полный виджет с отзывами, рейтингом и возможностью оставить отзыв.</p>'
      +'<ul>'
        +'<li>Показ отзывов по заданному рейтингу</li>'
        +'<li>Закрепление важных отзывов в начале</li>'
        +'<li>Исключение отдельных отзывов</li>'
        +'<li>Кастомный цвет и позиция</li>'
      +'</ul>'
    +'</div>'
    +'<div class="fab-popup">'
      +'<div class="fp-head"><span class="fp-title">Отзывы</span><button class="fp-close">×</button></div>'
      +'<div class="fp-rating">'
        +'<div class="fp-big">'+parseFloat(d.rating).toFixed(1)+'</div>'
        +'<div class="fp-stars">'+stH(d.rating,false)+'</div>'
        +'<div class="fp-cnt">'+Number(d.reviewCount).toLocaleString('ru-RU')+' отзывов</div>'
      +'</div>'
      +(r0?'<div class="fp-mini-card"><div class="fp-mini-av" style="background:'+col(0)+'">'+(r0.initial||'А')+'</div><div><div class="fp-mini-nm">'+esc(r0.name)+'</div><div class="fp-mini-txt">'+esc(r0.text)+'</div></div></div>':'')
      +'<div class="fp-cta"><a class="fp-cta-btn" href="https://yandex.ru/maps/org/'+esc(d.orgId)+'/reviews/" target="_blank">Все отзывы →</a></div>'
    +'</div>'
    +'<div class="fab-btn">'
      +'<div class="fab-btn-icon"><svg viewBox="0 0 24 24"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg></div>'
      +'<div class="fab-btn-text"><span class="fab-btn-top">Отзывы</span><span class="fab-btn-bot">'+parseFloat(d.rating).toFixed(1)+' · '+Number(d.reviewCount).toLocaleString('ru-RU')+'</span></div>'
    +'</div>'
  +'</div>';
}

/* ─────────────────────────────
   VIEW NEGATIVE
───────────────────────────── */
function viewNegative(){
  var SP2=SP;
  function nfStar(fill){return'<svg class="nf-star'+(fill==='lo'?' lo':fill==='e'?' e':'')+'" viewBox="0 0 24 24"><path d="'+SP2+'"/></svg>';}
  var goodForm='<div class="neg-form">'
    +'<div class="neg-form-title">Оставьте отзыв</div>'
    +'<div class="nf-stars">'+nfStar('full')+nfStar('full')+nfStar('full')+nfStar('full')+nfStar('full')+'</div>'
    +'<div class="nf-label">Выберите площадку</div>'
    +'<div class="nf-platform-list">'
      +'<div class="nf-platform"><img src="'+esc(SRC_ICONS.ya)+'" width="14" height="14" alt="Яндекс"><span>Яндекс Карты</span><svg class="nf-ext" viewBox="0 0 24 24" fill="none" stroke-width="2"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/></svg></div>'
      +'<div class="nf-platform"><img src="'+esc(SRC_ICONS.gis)+'" width="14" height="14" alt="2ГИС"><span>2ГИС</span><svg class="nf-ext" viewBox="0 0 24 24" fill="none" stroke-width="2"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/></svg></div>'
      +'<div class="nf-platform"><img src="'+esc(SRC_ICONS.gmap)+'" width="14" height="14" alt="Google"><span>Google</span><svg class="nf-ext" viewBox="0 0 24 24" fill="none" stroke-width="2"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/></svg></div>'
    +'</div>'
  +'</div>';
  var badForm='<div class="neg-form low">'
    +'<div class="neg-form-title">Что можно улучшить?</div>'
    +'<div class="nf-stars">'+nfStar('lo')+nfStar('lo')+nfStar('e')+nfStar('e')+nfStar('e')+'</div>'
    +'<div class="nf-label">Ваш комментарий</div>'
    +'<textarea class="nf-input" rows="2" placeholder="Расскажите подробнее..."></textarea>'
    +'<button class="nf-cta send">Отправить в отдел качества</button>'
  +'</div>';
  return '<div class="neg-demo">'
    +'<div class="neg-left">'
      +'<h3>Перехватчик негатива</h3>'
      +'<p>Клиент оставляет оценку — и в зависимости от рейтинга видит разный сценарий.</p>'
      +'<div class="neg-steps">'
        +'<div class="neg-step"><div class="neg-step-num">1</div><div class="neg-step-txt"><b>Клиент ставит оценку</b> — через QR-код, SMS или форму на сайте</div></div>'
        +'<div class="neg-step"><div class="neg-step-num">2</div><div class="neg-step-txt"><b>Высокая оценка (4–5 звёзд)</b> → предлагаем опубликовать на площадках</div></div>'
        +'<div class="neg-step"><div class="neg-step-num">3</div><div class="neg-step-txt"><b>Низкая оценка (1–3 звезды)</b> → форма обратной связи, уведомление менеджеру</div></div>'
        +'<div class="neg-step"><div class="neg-step-num">4</div><div class="neg-step-txt"><b>Рейтинг растёт</b>, негатив обрабатывается приватно</div></div>'
      +'</div>'
    +'</div>'
    +'<div class="neg-right">'+goodForm+badForm+'</div>'
  +'</div>';
}

/* ─────────────────────────────
   VIEW COLLECT
───────────────────────────── */
function viewCollect(){
  var channels=[
    {bg:'#fff3e0',stroke:'#f59e0b',icon:'<path d="M12 2C8.13 2 5 5.13 5 9c0 5.25 7 13 7 13s7-7.75 7-13c0-3.87-3.13-7-7-7zm0 9.5c-1.38 0-2.5-1.12-2.5-2.5s1.12-2.5 2.5-2.5 2.5 1.12 2.5 2.5-1.12 2.5-2.5 2.5z"/>',title:'QR-код',sub:'На чеке, визитке, столике — клиент сканирует и оставляет отзыв'},
    {bg:'#e8f5e9',stroke:'#22c55e',icon:'<path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07A19.5 19.5 0 0 1 4.14 12a19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 3.05 1.1h3a2 2 0 0 1 2 1.72c.127.96.361 1.903.7 2.81a2 2 0 0 1-.45 2.11L7.09 8.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0 1 21 16h1"/>',title:'SMS / WhatsApp / Telegram',sub:'Автоматическая рассылка через час после визита или покупки'},
    {bg:'#e8eaf6',stroke:'#6c47ff',icon:'<path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/>',title:'Email после покупки',sub:'Триггерное письмо «Как вам понравилось?» с прямой ссылкой'},
    {bg:'#fce4ec',stroke:'#e11d48',icon:'<rect x="2" y="3" width="20" height="14" rx="2" ry="2"/><line x1="8" y1="21" x2="16" y2="21"/><line x1="12" y1="17" x2="12" y2="21"/>',title:'Форма на сайте',sub:'Встроенная форма сбора на странице «Спасибо за покупку»'},
  ];
  var chs='';
  channels.forEach(function(c){
    chs+='<div class="collect-ch">'
      +'<div class="collect-ch-icon" style="background:'+c.bg+'"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="'+c.stroke+'" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">'+c.icon+'</svg></div>'
      +'<div><div class="collect-ch-title">'+c.title+'</div><div class="collect-ch-sub">'+c.sub+'</div></div>'
    +'</div>';
  });
  var qrSvg='<svg width="96" height="96" viewBox="0 0 96 96" fill="none">'
    +'<rect width="96" height="96" fill="white"/>'
    +'<rect x="8" y="8" width="32" height="32" rx="3" fill="#1a1a2e"/><rect x="12" y="12" width="24" height="24" rx="2" fill="white"/><rect x="16" y="16" width="16" height="16" rx="1" fill="#1a1a2e"/>'
    +'<rect x="56" y="8" width="32" height="32" rx="3" fill="#1a1a2e"/><rect x="60" y="12" width="24" height="24" rx="2" fill="white"/><rect x="64" y="16" width="16" height="16" rx="1" fill="#1a1a2e"/>'
    +'<rect x="8" y="56" width="32" height="32" rx="3" fill="#1a1a2e"/><rect x="12" y="60" width="24" height="24" rx="2" fill="white"/><rect x="16" y="64" width="16" height="16" rx="1" fill="#1a1a2e"/>'
    +'<rect x="56" y="56" width="6" height="6" fill="#1a1a2e"/><rect x="66" y="56" width="6" height="6" fill="#1a1a2e"/><rect x="76" y="56" width="12" height="6" fill="#1a1a2e"/>'
    +'<rect x="56" y="66" width="12" height="6" fill="#1a1a2e"/><rect x="72" y="66" width="6" height="6" fill="#1a1a2e"/>'
    +'<rect x="56" y="76" width="6" height="12" fill="#1a1a2e"/><rect x="66" y="76" width="12" height="6" fill="#1a1a2e"/><rect x="82" y="76" width="6" height="12" fill="#1a1a2e"/>'
    +'</svg>';
  return '<div class="collect-demo">'
    +'<div class="collect-left">'
      +'<h3>Сбор отзывов</h3>'
      +'<p>Автоматически просите клиентов оставить отзыв сразу после визита. Больше отзывов → выше рейтинг → больше клиентов.</p>'
      +'<div class="collect-channels">'+chs+'</div>'
    +'</div>'
    +'<div class="collect-right">'
      +'<div class="qr-card"><div class="qr-title">QR-код для вашего заведения</div><div class="qr-box">'+qrSvg+'</div><div class="qr-sub">Распечатайте и разместите<br>на столике или у кассы</div></div>'
      +'<div class="sms-card"><div class="sms-title">Автосообщение после визита</div><div class="sms-bubble"><div class="sms-bubble-txt">Алексей, благодарим за визит! Оставьте отзыв — это займёт 1 минуту:</div><span class="sms-bubble-link">→ dailygrow.ru/r/'+esc(D.widgetId||'')+'</span></div><div class="sms-meta">Доставлено · сейчас</div><button class="sms-btn">Настроить рассылку</button></div>'
    +'</div>'
  +'</div>';
}

/* ─────────────────────────────
   RENDER
───────────────────────────── */
var currentView='grid';
function render(view){
  currentView=view;
  currentSrcFilter=null;
  var html='';
  if(view==='grid')          html=viewGrid(D);
  else if(view==='list')     html=viewList(D);
  else if(view==='carousel') html=viewCarousel(D);
  else if(view==='fab')      html=viewFab(D);
  else if(view==='negative') html=viewNegative();
  else if(view==='collect')  html=viewCollect();
  document.getElementById('shell').innerHTML=html;
  setTimeout(function(){
    document.querySelectorAll('.attr-fill,.star-bar-fill').forEach(function(el){
      el.style.width=el.getAttribute('data-pct')+'%';
    });
  },100);
  if(view==='carousel'){
    var track=document.getElementById('car-track');
    var prev=document.getElementById('car-prev');
    var next=document.getElementById('car-next');
    if(prev&&next&&track){
      prev.addEventListener('click',function(){
        var w=track.querySelector('.c-card');
        track.scrollBy({left:-(w?w.offsetWidth+1:320),behavior:'smooth'});
      });
      next.addEventListener('click',function(){
        var w=track.querySelector('.c-card');
        track.scrollBy({left:(w?w.offsetWidth+1:320),behavior:'smooth'});
      });
    }
  }
}

/* ─────────────────────────────
   EVENTS
───────────────────────────── */
document.addEventListener('click',function(e){

  /* Вкладки видов */
  var vt=e.target.closest('[data-view]');
  if(vt){
    document.querySelectorAll('.vtab').forEach(function(t){t.classList.remove('active');});
    vt.classList.add('active');
    render(vt.getAttribute('data-view'));
    return;
  }

  /* Фильтр по площадке (src-badge) — работает в Сетке и Списке */
  var sb=e.target.closest('[data-src-filter]');
  if(sb){
    var key=sb.getAttribute('data-src-filter');
    if(key==='all'){
      currentSrcFilter=null;
    } else {
      currentSrcFilter=(currentSrcFilter===key)?null:key;
    }
    var activeKey=currentSrcFilter||'all';
    document.querySelectorAll('[data-src-filter]').forEach(function(b){
      var isActive=b.getAttribute('data-src-filter')===activeKey;
      b.classList.toggle('active',isActive);
      if(b.getAttribute('data-src-filter')==='all'){
        b.classList.toggle('src-badge-all',isActive);
      }
    });
    /* Сетка */
    var wrap=document.getElementById('grid-cards-wrap');
    if(wrap){
      var gallWrap=document.getElementById('grid-gallery-wrap');
      if(gallWrap) gallWrap.innerHTML=galleryStrip(D,currentSrcFilter);
      wrap.innerHTML=renderCards(D,currentSrcFilter);
    }
    /* Список */
    var listWrap=document.getElementById('list-rows-wrap');
    if(listWrap){
      listWrap.innerHTML=renderListRows(D,currentSrcFilter);
    }
    return;
  }

  /* Карусель — точки */
  var dot=e.target.closest('.car-dot');
  if(dot){
    var idx=parseInt(dot.getAttribute('data-idx'));
    var track=document.getElementById('car-track');
    if(track){
      var cards=track.querySelectorAll('.c-card');
      if(cards[idx]) track.scrollTo({left:cards[idx].offsetLeft,behavior:'smooth'});
    }
    document.querySelectorAll('.car-dot').forEach(function(d){d.classList.remove('active');});
    dot.classList.add('active');
    return;
  }

  /* Смотреть полностью (сетка → модалка) */
  var mb=e.target.closest('.card-more-btn');
  if(mb){
    var ri=parseInt(mb.getAttribute('data-ri'));
    openReviewModal(null, ri);
    return;
  }

  /* Смотреть полностью (список → раскрытие текста inline) */
  var crMore=e.target.closest('.cr-more');
  if(crMore){
    var body=crMore.closest('.cr-body');
    var txtEl=body?body.querySelector('.cr-txt'):null;
    if(txtEl){
      var expanded=crMore.getAttribute('data-expanded')==='1';
      if(expanded){
        txtEl.textContent=txtEl.getAttribute('data-short');
        crMore.textContent='смотреть полностью';
        crMore.setAttribute('data-expanded','0');
      } else {
        txtEl.textContent=txtEl.getAttribute('data-full');
        crMore.textContent='свернуть';
        crMore.setAttribute('data-expanded','1');
      }
    }
    return;
  }

  /* Фото галереи → модалка с каруселью */
  var gp=e.target.closest('.gal-photo-trig');
  if(gp){
    var photo=gp.getAttribute('data-photo');
    var ri2=parseInt(gp.getAttribute('data-ri'));
    var pm=buildPhotoMap();
    var allUrls=pm.map(function(p){return p.url;});
    openReviewModal(photo, ri2>=0?ri2:undefined, allUrls);
    return;
  }

  /* Закрытие модалки */
  if(e.target && (e.target.id==='rw-modal'||e.target.id==='rw-modal-close')) closeModal();

  /* Карусель в модалке — стрелки */
  var carPrev=e.target.closest('.rw-car-prev');
  if(carPrev){
    modalPhotoIdx=(modalPhotoIdx-1+modalPhotos.length)%modalPhotos.length;
    renderModalContent();
    return;
  }
  var carNext=e.target.closest('.rw-car-next');
  if(carNext){
    modalPhotoIdx=(modalPhotoIdx+1)%modalPhotos.length;
    renderModalContent();
    return;
  }
  var carDot=e.target.closest('.rw-car-dot');
  if(carDot){
    modalPhotoIdx=parseInt(carDot.getAttribute('data-ci'));
    renderModalContent();
    return;
  }
});

/* Карусель — синхронизация точек при скролле */
document.addEventListener('scroll',function(){
  if(currentView!=='carousel')return;
  var track=document.getElementById('car-track');
  if(!track)return;
  var cards=track.querySelectorAll('.c-card');
  var idx=0,minD=Infinity;
  cards.forEach(function(c,i){var d=Math.abs(c.offsetLeft-track.scrollLeft);if(d<minD){minD=d;idx=i;}});
  document.querySelectorAll('.car-dot').forEach(function(d,i){d.classList.toggle('active',i===idx);});
},true);

document.addEventListener('keydown',function(e){
  var modal=document.getElementById('rw-modal');
  var modalOpen=modal && modal.classList.contains('open');
  if(e.key==='Escape'){closeModal();return;}
  /* Листание фото стрелками клавиатуры в открытой модалке */
  if(modalOpen && modalPhotos.length>1){
    if(e.key==='ArrowLeft'){
      modalPhotoIdx=(modalPhotoIdx-1+modalPhotos.length)%modalPhotos.length;
      renderModalContent();
      e.preventDefault();
    } else if(e.key==='ArrowRight'){
      modalPhotoIdx=(modalPhotoIdx+1)%modalPhotos.length;
      renderModalContent();
      e.preventDefault();
    }
  }
});

/* ── Яндекс Метрика ── */
function ym_goal(target){
  try{if(typeof ym==='function')ym(87284012,'reachGoal',target);}catch(e){}
}
document.addEventListener('click',function(e){
  var el=e.target.closest('a, button');
  if(!el)return;
  var href=el.getAttribute('href')||'';
  if(href.indexOf('app.daily-grow.com/register')!==-1){ym_goal('link_open');}
});

/* ── Инициализация ── */
window.addEventListener('load',function(){
  if(document.getElementById('shell')){render('grid');}
});
