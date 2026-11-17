DG.page('reviews/list', function(root){
  var ICO = {
    ya:'https://raw.githubusercontent.com/webdailygrow/icons/main/ymaps.webp',
    gis:'https://raw.githubusercontent.com/webdailygrow/icons/main/2gis.webp',
    go:'https://raw.githubusercontent.com/webdailygrow/icons/main/gmaps.webp'
  };
  var PIN = { ya:'#e5484d', gis:'#39b54a', go:'#4285f4' };
  function pin(src){ var c=PIN[src]||'#9ca3af'; return '<svg class="rv-pin" width="15" height="15" viewBox="0 0 24 24" fill="'+c+'"><path d="M12 2a7 7 0 0 0-7 7c0 5 7 13 7 13s7-8 7-13a7 7 0 0 0-7-7zm0 9.5A2.5 2.5 0 1 1 12 6a2.5 2.5 0 0 1 0 5.5z"/></svg>'; }
  function stars(n){ var s=''; for(var i=1;i<=5;i++) s+='<span class="rv-star'+(i<=n?' on':'')+'">★</span>'; return '<span class="rv-stars">'+s+'</span>'; }
  function avatar(a){
    if(a && a.inc) return '<span class="rv-ava rv-ava-inc">✦</span>';
    if(a && a.img) return '<span class="rv-ava" style="background-image:url('+a.img+')"></span>';
    var nm=(a&&a.name)||'?'; return '<span class="rv-ava rv-ava-txt">'+nm.replace(/[^A-Za-zА-Яа-яЁё ]/g,'').trim().slice(0,1).toUpperCase()+'</span>';
  }
  var branches = (window.DGDATA && window.DGDATA.branches) || [];
  var brSel = root.querySelector('#rv-branch');
  if(brSel) brSel.innerHTML = '<option>Все</option>' + branches.map(function(b){ return '<option>'+DG.esc(b.name)+'</option>'; }).join('');

  /* ================= Лента отзывов ================= */
  var FEED = [
    { date:'01.11.2026, 18:40', branch:'Навертели Высоцкого', src:'gis', name:'Igor Shuvaev', st:5,
      text:'Вкусно и быстро 😋',
      answer:'Игорь, приветствуем! 😊 Огромное спасибо за отзыв — очень круто, что у нас получилось и вкусно, и быстро! 🍽 Ждём вас снова за вашими любимыми блюдами. ❤\n\nС заботой, команда Навертели Высоцкого.',
      answerDate:'01.11.2026, 13:00:30' },
    { date:'01.11.2026, 11:45', branch:'Навертели Высоцкого', src:'ya', name:'Руссо Туристо', avatarTxt:'Р', st:5,
      text:'Баланс вкуса и сытости достигнут парой допов в шаву. Спасибо! 😊', tone:'pos', tags:['качество блюд','размер порций'],
      answer:'Приветствуем, Руссо! Спасибо за отзыв и высокую оценку 😊 Очень рады, что пара допов идеально дополнила шаву и помогла достичь того самого баланса вкуса и сытости! Возвращайтесь снова, будем радовать вас новыми сочетаниями ❤\n\nС заботой, команда Навертели Высоцкого.',
      answerDate:'01.11.2026, 21:00:44' },
    { date:'01.11.2026, 11:43', branch:'Навертели Высоцкого', src:'ya', name:'Инкогнито 6051', inc:true, st:5 },
    { date:'31.10.2026, 16:11', branch:'Навертели Ясная', src:'ya', name:'Степан Цалко', st:5,
      text:'Отличная шаурма, мужчина на кассе очень приятный создал все условия', tone:'pos', tags:['качество блюд','персонал · вежливость и отношение'],
      answer:'Степан, огромное спасибо за отзыв и высокую оценку! 😊 Очень рады, что шаурма пришлась по вкусу, а наш кассир создал все условия для комфортного визита — ему особенно приятно! 🍽 Заходите снова, всегда будем рады вас видеть! С заботой, команда Навертели Ясная.',
      answerDate:'01.11.2026, 08:02:53' },
    { date:'29.10.2026, 20:18', branch:'Навертели, Сулимова,46', src:'gis', name:'Вера Кравчук', st:5,
      text:'Помогаем бизнесу усиливать репутацию в Яндекс и 2ГИС.\n\n2ГИС — 50 отзывов: 3 700 ₽\nЯндекс — 50 отзывов: 4 400 ₽\n100 отзывов — от 6 000 ₽\n\nПонятные условия\nПостепенная работа\nСопровождение до результата' }
  ];

  function answerBlock(r){
    return '<div class="rv-answer">'
      + '<div class="rv-answer-h"><span class="rv-answer-t">⚙ Ответ от имени компании</span>'
      + '<span class="rv-answer-d">Ответ опубликован '+r.answerDate+'</span>'
      + '<span class="rv-answer-act"><button class="rv-ic" title="Редактировать">✎</button><button class="rv-ic" title="Удалить">🗑</button></span></div>'
      + '<div class="rv-answer-b">'+DG.esc(r.answer).replace(/\n/g,'<br>')+'</div></div>';
  }
  function tagRow(r){
    if(!r.tone && (!r.tags||!r.tags.length)) return '';
    var t = r.tone==='pos'?'<span class="badge ok">позитивный</span>':r.tone==='neg'?'<span class="badge bad">негативный</span>':'';
    var tags = (r.tags||[]).map(function(x){ return '<span class="rv-tag">'+DG.esc(x)+'</span>'; }).join('');
    return '<div class="rv-tagrow">'+t+tags+'</div>';
  }
  function feedCard(r){
    return '<div class="rv-card">'
      + '<div class="rv-card-top"><span class="rv-date">'+r.date+'</span>'
      +   '<a class="rv-branch">'+DG.esc(r.branch)+'</a>'+pin(r.src)
      +   '<span class="spacer"></span>'
      +   '<button class="rv-ic rv-fav" title="В избранное">☆</button>'
      +   '<button class="rv-ic" title="Информация об отзыве">ⓘ</button>'
      +   stars(r.st)+'</div>'
      + '<div class="rv-author">'+avatar(r)+'<b>'+DG.esc(r.name)+'</b></div>'
      + (r.text ? '<div class="rv-text">'+DG.esc(r.text).replace(/\n/g,'<br>')+'</div>' : '')
      + tagRow(r)
      + (r.answer ? answerBlock(r) : '')
      + '<div class="rv-tagadd"><input type="text" placeholder="Добавить тег"></div>'
      + '</div>';
  }
  root.querySelector('#rv-feed').innerHTML = FEED.map(feedCard).join('');

  /* ================= Правая сводка ================= */
  var DIST = [
    {s:5,p:64.55,c:865,col:'#22c55e'}, {s:4,p:5.37,c:72,col:'#f0a6a6'},
    {s:3,p:5,c:67,col:'#f0a6a6'}, {s:2,p:5.9,c:79,col:'#ee9090'}, {s:1,p:19.18,c:257,col:'#e5484d'}
  ];
  var distHtml = DIST.map(function(d){
    return '<div class="rv-dist"><span class="rv-dist-s">'+d.s+'<i class="rv-ms">★</i></span>'
      + '<span class="rv-dist-track"><i style="width:'+d.p+'%;background:'+d.col+'"></i><em>'+d.p+' %</em></span>'
      + '<span class="rv-dist-c">'+d.c+'</span></div>';
  }).join('');
  var rateCard = '<div class="card rv-rate">'
    + '<div class="rv-rate-big">3.89 '+stars(3)+'</div>'
    + '<div class="rv-rate-sub">Отзывов: 1 120</div>'
    + '<div class="rv-dists">'+distHtml+'</div>'
    + '<div class="rv-plats">'
    +   '<div class="rv-platrow"><img src="'+ICO.ya+'" alt="">Яндекс.Карты<span class="spacer"></span><b>4</b> <i class="rv-ms on">★</i></div>'
    +   '<div class="rv-platrow"><img src="'+ICO.gis+'" alt="">2ГИС<span class="spacer"></span><b>3.77</b> <i class="rv-ms on">★</i></div>'
    + '</div>'
    + '<div class="rv-line"><span>Отзывы с ответами</span><b>988</b></div>'
    + '<div class="rv-line"><span>Отзывы без ответов</span><b>132</b></div>'
    + '<div class="rv-auto">'
    +   '<div class="rv-auto-h">Автоответов за период<br><span>01.11 - 30.11</span></div>'
    +   '<div class="rv-line"><span>Выполнено:</span><b>3</b></div>'
    +   '<div class="rv-line"><span>Осталось:</span><b>497</b></div>'
    +   '<div class="rv-line"><span>Дневной лимит:</span><input class="rv-limit" type="text" value="7"></div>'
    + '</div></div>';

  var TAGS = [['качество блюд',86],['персонал',69],['время ожидания',86],['цены',82],['атмосфера',94],['парковка',100],['размер порций',79],['обслуживание',81]];
  var tagsHtml = TAGS.map(function(t){
    return '<div class="rv-aitag"><span class="rv-aitag-n">'+t[0]+'</span>'
      + '<span class="rv-aitag-tr"><i style="width:'+t[1]+'%"></i></span><span class="rv-aitag-p">'+t[1]+'%</span></div>';
  }).join('');
  var toneCard = '<div class="card">'
    + '<div class="card-title">Тональность <span class="badge off">AI</span></div>'
    + '<div class="rv-tone">'
    +   '<div class="rv-tone-t pos"><div class="rv-tone-v">79%</div><div class="rv-tone-l">позитив</div></div>'
    +   '<div class="rv-tone-t neu"><div class="rv-tone-v">2%</div><div class="rv-tone-l">нейтраль</div></div>'
    +   '<div class="rv-tone-t neg"><div class="rv-tone-v">19%</div><div class="rv-tone-l">негатив</div></div></div>'
    + '<div class="rv-aititle">AI ТЕГИ</div>'+tagsHtml
    + '<div class="rv-note warn">⚠️ <b>комплектация заказа — 0% позитива</b> самая слабая тема: посмотрите отзывы по ней, там копится недовольство</div></div>';

  var RM = [['35','Всего жалоб',''],['5','На рассмотрении','neu'],['12','Удалено','pos'],['0','Отклонено',''],['18','Истёк срок',''],['0','Ошибка отправки','neg']];
  var rmTiles = RM.map(function(x){ return '<div class="rv-rm-t '+x[2]+'"><div class="rv-rm-v">'+x[0]+'</div><div class="rv-rm-l">'+x[1]+'</div></div>'; }).join('');
  var rmCard = '<div class="card">'
    + '<div class="card-title">Удаление негатива <span class="badge off">AI</span></div>'
    + '<div class="rv-rm">'+rmTiles+'</div>'
    + '<div class="rv-line"><span>Конверсия в удаление</span><b style="color:var(--ok)">100%</b></div>'
    + '<div class="rv-conv"><i style="width:100%"></i></div>'
    + '<div class="rv-line"><span>Ср. время удаления</span><b>5.3 дней</b></div>'
    + '<div class="rv-line"><span>Ожидают жалобы</span><span class="rv-warn">26 подозр. / 339 негатив</span></div>'
    + '<div class="rv-aititle">ТОП ПРИЧИН</div>'
    + '<div class="rv-reasonbar"><span>Отзыв без конкретики</span><i style="width:100%"></i><b>15</b></div>'
    + '<div class="rv-reasonbar"><span>Факт посещения не подтверждён</span><i style="width:14%"></i><b>2</b></div>'
    + '<div class="rv-reasonbar"><span>Содержание противоречит фактам</span><i style="width:8%"></i><b>1</b></div>'
    + '<button class="btn btn-out rv-gotorm" style="width:100%;margin-top:12px;justify-content:center">Перейти к жалобам →</button></div>';

  root.querySelector('#rv-aside').innerHTML = rateCard + toneCard + rmCard;

  /* ================= Удаление негатива: фильтры + жалобы ================= */
  var STATUS = [['Все','376',1],['Можно пожаловаться','339',0],['Подозрительные','26',0],['На рассмотрении','5',0],['Удалённые','14',0],['Без результата','18',0]];
  root.querySelector('#rv-status').innerHTML = STATUS.map(function(x,i){ return '<button class="rv-chip'+(x[2]?' on':'')+'">'+x[0]+' <b>'+x[1]+'</b></button>'; }).join('');
  var REASON = ['Все','Новый аккаунт без истории','Содержание противоречит фактам','Отзыв без конкретики','Вымогательство','Признак накрутки','Факт посещения не подтверждён','Спам или реклама','Упоминание конкурентов'];
  root.querySelector('#rv-reason').innerHTML = REASON.map(function(x,i){ return '<button class="rv-chip'+(i===0?' on':'')+'">'+x+'</button>'; }).join('');

  var COMPLAINTS = [
    { date:'25.10.2026, 03:28', branch:'Навертели 8 марта', src:'ya', name:'Дима Кудрин', avatarTxt:'Д', st:1,
      text:'Редко пишу отзывы, но щас не мог не написать\nНоминант на самую хреновую шаурму в мире (в моей жизни - точно)\nНе шаурма, а лаваш с соусом, который брызжет во все стороны.',
      tone:'neg', tags:['качество блюд'], reasons:['Отзыв без конкретики'], susp:60,
      deleted:'29.10.2026',
      complaintStatus:'Жалоба удовлетворена', sentAt:'27.10.2026, 11:38:19',
      complaint:'Прошу рассмотреть отзыв автора Димы Кудрина от 25.10.2026 с оценкой 1★ на предмет нарушения правил публикации отзывов.\n\n1) Факт нарушения со ссылкой на правила площадки.\nОтзыв содержит утверждения, которые не могут быть проверены и не подтверждаются фактами взаимодействия автора с организацией в описанном формате. Пункт 2 правил требует, чтобы сведения в отзыве были точными. Пункт 1 правил указывает, что отзыв должен описывать личный опыт автора.\n\n2) Доказательства из текста отзыва.\nВ тексте отсутствуют сведения о дате и времени посещения, адресе точки, номере заказа, составе приобретённого продукта. Автор использует оценочные формулировки без подтверждающих деталей.\n\n3) Просьба удалить отзыв.\nНа основании изложенного прошу удалить отзыв Димы Кудрина от 25.10.2026 как не соответствующий пунктам 1, 2 и 6 правил публикации отзывов.' },
    { date:'24.10.2026, 19:02', branch:'Точно-сочно Высоцкого', src:'ya', name:'user_38291', avatarTxt:'U', st:1,
      text:'Ужасное место, грубый персонал, никогда не вернусь. Конкуренты на Серпуховской гораздо лучше.',
      tone:'neg', reasons:['Новый аккаунт без истории','Упоминание конкурентов','Признак накрутки'], susp:85,
      pending:true },
    { date:'22.10.2026, 14:08', branch:'Точно-сочно Ясная', src:'gis', name:'Belulrol P.', avatarTxt:'B', st:1,
      text:'Отдайте деньги или напишу во все инстанции. Жду до завтра, иначе везде оставлю плохие отзывы.',
      tone:'neg', reasons:['Вымогательство'], susp:72, pending:true }
  ];
  function complaintCard(r){
    var head = '<div class="rv-card-top"><span class="rv-date">'+r.date+'</span>'
      + '<a class="rv-branch">'+DG.esc(r.branch)+'</a>'+pin(r.src)
      + (r.deleted ? '<span class="rv-deleted">✓ Отзыв удалён '+r.deleted+'</span>' : '')
      + '<span class="spacer"></span><button class="rv-ic rv-fav">☆</button><button class="rv-ic">ⓘ</button>'+stars(r.st)+'</div>';
    var meta = '<div class="rv-author">'+avatar(r)+'<b>'+DG.esc(r.name)+'</b></div>'
      + '<div class="rv-text">'+DG.esc(r.text).replace(/\n/g,'<br>')+'</div>';
    var chips = '<div class="rv-tagrow">'+(r.tone==='neg'?'<span class="badge bad">негативный</span>':'')
      + (r.tags||[]).map(function(x){return '<span class="rv-tag">'+DG.esc(x)+'</span>';}).join('')
      + (r.reasons||[]).map(function(x){return '<span class="rv-reasontag">• '+DG.esc(x)+'</span>';}).join('')
      + (r.susp?'<span class="rv-susp">Подозрительный '+r.susp+'%</span>':'')+'</div>';
    var block;
    if(r.complaint){
      block = '<div class="rv-complaint">'
        + '<div class="rv-complaint-h"><span class="rv-complaint-t">⚙ Жалоба на отзыв</span>'
        + '<span class="badge ok">'+r.complaintStatus+'</span>'
        + '<span class="rv-answer-d">Отправлена '+r.sentAt+'</span></div>'
        + '<div class="rv-complaint-b">'+DG.esc(r.complaint).replace(/\n/g,'<br>')+'</div></div>'
        + '<div class="rv-tagadd"><input type="text" placeholder="Добавить тег"><button class="btn btn-pri">Ответить</button></div>';
    } else {
      block = '<button class="rv-mkcomplaint">Сформировать жалобу в '+({ya:'Яндекс',gis:'2ГИС',go:'Google'}[r.src]||'площадку')+' →</button>';
    }
    return '<div class="rv-card">'+head+meta+chips+block+'</div>';
  }
  root.querySelector('#rv-complaints').innerHTML = COMPLAINTS.map(complaintCard).join('');

  /* ================= Переключение вкладок и фильтров ================= */
  var viewAll = root.querySelector('#rv-view-all'), viewRm = root.querySelector('#rv-view-removal');
  function setView(v){
    root.querySelectorAll('.rv-tab').forEach(function(t){ t.classList.toggle('on', t.getAttribute('data-view')===v); });
    viewAll.hidden = v!=='all'; viewRm.hidden = v!=='removal';
  }
  root.querySelectorAll('.rv-tab').forEach(function(t){ t.addEventListener('click', function(){ setView(t.getAttribute('data-view')); }); });
  var goRm = root.querySelector('.rv-gotorm'); if(goRm) goRm.addEventListener('click', function(){ setView('removal'); root.scrollIntoView&&root.scrollIntoView(); });

  // площадки-переключатели (визуальный фильтр)
  root.querySelectorAll('.rv-src').forEach(function(b){ b.addEventListener('click', function(){ b.classList.toggle('on'); }); });
  // чипы статуса/причины — один активный в ряду
  function chipRow(sel){ root.querySelectorAll(sel+' .rv-chip').forEach(function(c){ c.addEventListener('click', function(){ root.querySelectorAll(sel+' .rv-chip').forEach(function(x){x.classList.remove('on');}); c.classList.add('on'); }); }); }
  chipRow('#rv-status'); chipRow('#rv-reason');

  // действия: ответить / жалоба / избранное
  root.addEventListener('click', function(e){
    var fav = e.target.closest('.rv-fav'); if(fav){ fav.classList.toggle('on'); fav.textContent = fav.classList.contains('on')?'★':'☆'; return; }
    if(e.target.closest('.rv-tagadd .btn-pri')){ DG.toast('Ответ отправлен на публикацию'); return; }
    if(e.target.closest('.rv-mkcomplaint')){ DG.toast('Жалоба сформирована и поставлена в очередь на отправку'); return; }
  });
});
