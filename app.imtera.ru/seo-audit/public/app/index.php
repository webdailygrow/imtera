<?php
// Личный кабинет SEO Audit AI: вход (Telegram + email magic-link), запуск аудита, история.
// На сервере: app/ внутри docroot, lib/ рядом в docroot
require_once __DIR__ . '/../lib/auth.php';
require_once __DIR__ . '/../lib/limits.php';
$cfg = app_config();
$user = auth_current_user();

// Уведомление о статусе входа (?login=expired|telegram_failed)
$login_msg = '';
if (isset($_GET['login'])) {
    if ($_GET['login'] === 'expired') $login_msg = 'Ссылка для входа устарела или уже использована. Запросите новую.';
    elseif ($_GET['login'] === 'telegram_failed') $login_msg = 'Не удалось войти через Telegram. Попробуйте ещё раз.';
    elseif ($_GET['login'] === 'yandex_failed') $login_msg = 'Не удалось войти через Яндекс. Попробуйте ещё раз.';
    elseif ($_GET['login'] === 'closed') $login_msg = 'Регистрация закрыта. Доступ только для сотрудников, обратитесь к администратору.';
}

// История аудитов пользователя
$history = array();
if ($user) {
    $st = db()->prepare('SELECT id, url, domain, score, err_count, warn_count, ok_count, created_at FROM audits WHERE user_id = ? ORDER BY id DESC LIMIT 30');
    $st->execute(array($user['id']));
    $history = $st->fetchAll();
}
$ai_allowed = plan_allows_ai_fix($user);
$plan = $user ? $user['plan'] : 'free';
?><!doctype html>
<html lang="ru">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>Личный кабинет — Imtera</title>
<link rel="icon" href="/favicon.ico">
<link rel="icon" type="image/png" sizes="32x32" href="/assets/favicon-32.png">
<link rel="apple-touch-icon" href="/assets/favicon-180.png">
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Manrope:wght@500;600;700;800&family=IBM+Plex+Mono:wght@500;600&display=swap">
<link rel="stylesheet" href="/assets/styles.css?v=121">
<script>
// Применяем сохранённую тему до отрисовки, чтобы не было мигания
(function(){try{var t=localStorage.getItem('sa_theme');if(t)document.documentElement.setAttribute('data-theme',t);}catch(e){}})();
</script>
</head>
<body>
<header class="top"><div class="wrap row">
  <a class="brand" href="/" aria-label="Imtera"><img class="brand-logo logo-on-dark" src="/assets/logo-on-dark.webp" alt="Imtera" height="22"><img class="brand-logo logo-on-light" src="/assets/logo-on-light.webp" alt="Imtera" height="22"></a>
  <nav class="nav">
    <?php if ($user): ?>
      <?php if (is_admin_user($user)): ?><a href="/app/crm.php" class="nav-a">Клиенты</a><a href="/app/stats.php" class="nav-a">Аналитика</a><a href="/app/seo-kpi.php" class="nav-a">KPI SEO</a><a href="/app/direct-kpi.php" class="nav-a">KPI Директ</a><?php endif; ?>
      <a href="/app/kb.php" class="nav-a">База знаний</a>
      <?php if (is_admin_user($user)): ?><a href="/app/finance.php" class="nav-a">Финансы</a><?php endif; ?>
      <span class="muted"><?= htmlspecialchars($user['name'] ?: $user['email'] ?: 'Аккаунт') ?></span>
      <a href="#" id="logout" class="btn btn-ghost">Выйти</a>
    <?php else: ?>
      <a href="/" class="nav-a">На главную</a>
    <?php endif; ?>
  </nav>
</div></header>

<main class="wrap" style="padding-block:32px">
<?php if (!$user): ?>
  <!-- ЭКРАН ВХОДА -->
  <div style="max-width:460px;margin:0 auto">
    <h1 style="font-size:28px;font-weight:800">Вход в личный кабинет</h1>
    <p class="muted" style="margin-top:8px">Войдите, чтобы делать аудиты, получать AI-исправления и хранить историю.</p>
    <?php if ($login_msg): ?><div class="notice err"><?= htmlspecialchars($login_msg) ?></div><?php endif; ?>

    <div class="card" style="margin-top:18px">
      <a href="<?= htmlspecialchars($cfg['APP_URL']) ?>/api/auth/yandex/start.php" class="btn" style="width:100%;display:flex;align-items:center;justify-content:center;gap:10px;background:#fc3f1d;color:#fff;font-weight:700">
        <span style="font-weight:900;font-size:17px">Я</span> Войти через Яндекс
      </a>
      <div style="display:flex;align-items:center;gap:12px;margin:18px 0;color:var(--ink-soft);font-size:13px">
        <span style="flex:1;height:1px;background:var(--line)"></span>или по почте<span style="flex:1;height:1px;background:var(--line)"></span>
      </div>

      <form id="mform">
        <label class="muted" style="font-size:13px">E-mail</label>
        <input class="input" id="email" type="email" placeholder="you@company.ru" style="margin-top:6px" required>
        <button class="btn btn-primary" type="submit" id="msend" style="width:100%;margin-top:12px">Получить ссылку для входа</button>
      </form>
      <div id="mnote"></div>
      <p class="muted" style="font-size:12.5px;margin-top:12px">Пришлём ссылку на вход, она действует 15 минут. Пароль не нужен.</p>
    </div>
  </div>

<?php else: ?>
  <!-- ДАШБОРД: проекты + аудит -->
  <nav id="crumbs" class="crumbs"></nav>
  <div id="projLanding">
    <div class="dash-head">
      <h1 style="font-size:26px;font-weight:800">Проекты</h1>
      <div class="proj-tools">
        <input id="projSearch" class="proj-search" type="text" placeholder="Поиск по названию или домену" autocomplete="off">
        <button id="newProj" class="btn btn-ghost">+ Новый проект</button>
        <button id="projRefresh" class="btn btn-ghost">Обновить</button>
      </div>
    </div>
    <div id="projBar" class="proj-bar" style="margin-top:14px"><div class="muted">Загружаю проекты…</div></div>
  </div>
  <div id="projPanel"></div>

  <!-- Форма проверки и история переносятся JS-ом во вкладки проекта (Страница / История).
       Вне выбранного проекта остаются здесь. -->
  <div id="pageCheckCard" class="card" style="margin-top:16px;display:none">
    <div style="font-weight:700;margin-bottom:10px" id="auditFormTitle">Проверить страницу</div>
    <div class="aud-mode" id="auditMode">
      <button type="button" class="aud-mode-b on" data-mode="page">Одна страница</button>
      <button type="button" class="aud-mode-b" data-mode="site">Весь сайт</button>
    </div>
    <form class="checkform" id="f">
      <label class="field">
        <input id="url" class="mono" placeholder="https://site.ru" autocomplete="off"></label>
      <button class="btn btn-primary" id="go" type="submit">Проверить</button>
    </form>
    <div class="hint" id="auditHint">Тариф <b><?= htmlspecialchars($plan) ?></b><?= $ai_allowed ? ', AI-исправления включены' : ' — AI-исправления на Pro' ?>.</div>
  </div>
  <div id="result" class="results-sec" style="display:none"></div>

  <div id="histWrap" style="margin-top:28px;display:none">
    <h2 id="histTitle" style="font-size:20px;font-weight:800">История аудитов</h2>
    <div id="history" style="margin-top:12px"><p class="muted">Выберите проект или проверьте новый сайт.</p></div>
    <div id="histReport" style="margin-top:16px"></div>
  </div>
  <!-- Парковка для перенесённых во вкладки блоков (чтобы пересборка панели их не удаляла) -->
  <div id="extPark" style="display:none"></div>
<?php endif; ?>
</main>

<script src="/assets/report.js?v=7"></script>
<script>
var AI_ALLOWED = <?= $ai_allowed ? 'true' : 'false' ?>;

// ── Переключатель темы (тёмная/светлая), сохраняем выбор ──
(function(){
  var btn=document.getElementById('themeToggle');
  if(!btn) return;
  function cur(){ return document.documentElement.getAttribute('data-theme')==='light'?'light':'dark'; }
  function paint(){ btn.textContent = cur()==='light' ? '🌙' : '☀️'; }
  paint();
  btn.addEventListener('click',function(){
    var next = cur()==='light' ? 'dark' : 'light';
    document.documentElement.setAttribute('data-theme', next);
    try{ localStorage.setItem('sa_theme', next); }catch(e){}
    paint();
  });
})();

// ── Вход по почте ──
var mform=document.getElementById('mform');
if(mform){
  mform.addEventListener('submit',function(e){
    e.preventDefault();
    var email=document.getElementById('email').value.trim();
    var btn=document.getElementById('msend'), note=document.getElementById('mnote');
    btn.disabled=true; var old=btn.textContent; btn.innerHTML='<span class="spinner"></span> Отправляю…';
    fetch('/api/auth/request.php',{method:'POST',headers:{'Content-Type':'application/json'},credentials:'include',
      body:JSON.stringify({email:email})})
      .then(function(r){return r.json();})
      .then(function(d){
        btn.disabled=false; btn.textContent=old;
        note.innerHTML = d.ok
          ? '<div class="notice ok">Письмо отправлено на '+email+'. Откройте ссылку из него.</div>'
          : '<div class="notice err">'+(d.error||'Не удалось отправить')+'</div>';
      })
      .catch(function(){ btn.disabled=false; btn.textContent=old; note.innerHTML='<div class="notice err">Ошибка сети</div>'; });
  });
}

// ── Выход ──
var logout=document.getElementById('logout');
if(logout){ logout.addEventListener('click',function(e){e.preventDefault();
  fetch('/api/auth/logout.php',{method:'POST',credentials:'include'}).then(function(){location.href='/';}); }); }

function esc(s){return (s==null?'':String(s)).replace(/[&<>"]/g,function(c){return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c];});}
function scColor(v){return v<50?'var(--bad)':v<75?'var(--warn)':'var(--good)';}
var CURRENT_PROJECT=null;
// Состояние фильтров активного проекта
var CUR={pid:null, period:'30', from:null, to:null, domains:[], allDomains:[], integrations:null, project:null, region:'225'};
// Справочник городов России → код региона Яндекса (lr). Нужен для автоподстановки кода по названию.
var CITY_CODES={"москва":213,"санкт-петербург":2,"абакан":1095,"анадырь":11458,"архангельск":20,"астрахань":37,"барнаул":197,"белгород":4,"биробиджан":11393,"благовещенск":77,"брянск":191,"владивосток":75,"владикавказ":33,"владимир":192,"волгоград":38,"вологда":21,"воронеж":193,"горно-алтайск":11319,"грозный":1106,"екатеринбург":54,"иваново":5,"ижевск":44,"иркутск":63,"йошкар-ола":41,"казань":43,"калининград":22,"калуга":6,"кемерово":64,"киров":46,"кострома":7,"краснодар":35,"красноярск":62,"курган":53,"курск":8,"кызыл":11333,"липецк":9,"магадан":79,"махачкала":28,"майкоп":1093,"мурманск":23,"нальчик":30,"нижний новгород":47,"новосибирск":65,"омск":66,"оренбург":48,"орел":10,"пенза":49,"пермь":50,"петрозаводск":18,"петропавловск-камчатский":78,"псков":25,"ростов-на-дону":39,"рязань":11,"салехард":58,"самара":51,"саранск":42,"саратов":194,"севастополь":959,"смоленск":12,"ставрополь":36,"симферополь":146,"сыктывкар":19,"тамбов":13,"тверь":14,"томск":67,"тула":15,"тюмень":55,"ульяновск":195,"улан-удэ":198,"уфа":172,"хабаровск":76,"ханты-мансийск":57,"чебоксары":45,"челябинск":56,"черкесск":1104,"чита":68,"элиста":1094,"южно-сахалинск":80,"ярославль":16,"якутск":74,"балашиха":10716,"домодедово":10725,"коломна":10734,"красногорск":10735,"королёв":20728,"королев":20728,"люберцы":10738,"мытищи":10740,"ногинск":10742,"одинцово":10743,"орехово-зуево":10745,"подольск":10747,"раменское":10750,"сергиев посад":10752,"серпухов":10754,"химки":10758};
// Базовый список в выпадашке (часто используемые). Коды сверены по справочнику Яндекса.
var REGIONS=[['225','Россия'],['213','Москва'],['1','Москва и область'],['2','Санкт-Петербург'],['10174','Санкт-Петербург и область'],
  ['65','Новосибирск'],['54','Екатеринбург'],['43','Казань'],['47','Нижний Новгород'],['56','Челябинск'],['51','Самара'],
  ['66','Омск'],['39','Ростов-на-Дону'],['172','Уфа'],['62','Красноярск'],['193','Воронеж'],['50','Пермь'],['38','Волгоград'],
  ['35','Краснодар'],['194','Саратов'],['55','Тюмень'],['44','Ижевск'],['46','Киров']];
// Пользовательские города (код региона Яндекса + название), хранятся в браузере
function baseHasCode(code){ return REGIONS.some(function(r){return String(r[0])===String(code);}); }
function customRegions(){ try{ var a=JSON.parse(localStorage.getItem('pos_custom_regions')||'[]'); return Array.isArray(a)?a:[]; }catch(e){ return []; } }
// Чистим сохранённые города: убираем дубли по коду и те, что уже есть в базовом списке
function pruneCustomRegions(){
  var a=customRegions(), seen={}, out=[];
  a.forEach(function(r){ var code=String(r[0]); if(!code||seen[code]||baseHasCode(code)) return; seen[code]=1; out.push([code, r[1]]); });
  try{ localStorage.setItem('pos_custom_regions',JSON.stringify(out)); }catch(e){}
  return out;
}
function saveCustomRegion(code,name){
  code=String(code);
  if(baseHasCode(code)) return; // уже есть в базовом списке — не дублируем
  var a=customRegions();
  if(!a.some(function(r){return String(r[0])===code;})){ a.push([code,name]); try{ localStorage.setItem('pos_custom_regions',JSON.stringify(a)); }catch(e){} }
}
function allRegions(){
  var raw=REGIONS.concat(customRegions()), seen={}, list=[];
  raw.forEach(function(r){ var code=String(r[0]); if(seen[code]) return; seen[code]=1; list.push([code, r[1]]); });
  // Гарантируем, что текущий регион есть в списке (иначе селект не выберет его)
  if(CUR.region && !seen[String(CUR.region)]){
    var nm=null; for(var k in CITY_CODES){ if(String(CITY_CODES[k])===String(CUR.region)){ nm=k.charAt(0).toUpperCase()+k.slice(1); break; } }
    list.push([String(CUR.region), nm||('Регион '+CUR.region)]);
  }
  return list;
}
function regionOptions(){
  var opts=allRegions().map(function(r){ return '<option value="'+r[0]+'"'+(String(CUR.region)===String(r[0])?' selected':'')+'>'+esc(r[1])+'</option>'; }).join('');
  return opts+'<option value="__addcity__">＋ Добавить город…</option>'; // пункт внизу списка
}
// Список городов для автодополнения (datalist)
function cityDatalist(){ var names=Object.keys(CITY_CODES).map(function(k){return k.charAt(0).toUpperCase()+k.slice(1);}).sort(); return names.map(function(n){return '<option value="'+esc(n)+'">';}).join(''); }
// Иконка статуса: зелёная галочка = ок, серая = нет связи/токен отвалился
function statusCheck(ok){ return '<span class="st-check'+(ok?' on':'')+'" title="'+(ok?'Подключено':'Нет связи')+'">✓</span>'; }
// Процент изменения и бейдж со стрелкой (invert=true — рост это плохо, напр. отказы)
function pctChange(cur,prev){ if(prev==null||prev===0||cur==null) return null; return Math.round((cur-prev)/prev*1000)/10; }
function deltaBadge(cur,prev,invert){
  var p=pctChange(cur,prev); if(p===null) return '<span class="ksub-muted">к пред. периоду</span>';
  if(p===0) return '<span class="dlt zero">→ 0%</span>';
  var up=p>0, good=invert?!up:up;
  return '<span class="dlt '+(good?'good':'bad')+'">'+(up?'▲':'▼')+' '+Math.abs(p)+'%</span>';
}

// ── Открытие отчёта из истории ──
function openReport(id){
  var box=document.getElementById('histReport');
  box.innerHTML='<div class="muted">Загружаю отчёт…</div>';
  box.scrollIntoView({behavior:'smooth',block:'nearest'});
  fetch('/api/report.php?id='+id,{credentials:'include'})
    .then(function(r){return r.json();})
    .then(function(d){
      if(d && d.ok){ window.SA.renderReport(box,d,{aiFixAllowed:AI_ALLOWED,pageUrl:d.url}); }
      else box.innerHTML='<div class="notice err">'+((d&&d.error)||'Не удалось загрузить')+'</div>';
    })
    .catch(function(){ box.innerHTML='<div class="notice err">Ошибка сети</div>'; });
}

// ── Список проектов (чипы) ──
// ── Таблица проектов (как в Метрике): название, домен, площадки, визиты, заявки, конверсия, динамика ──
var PROJ_ROWS=[];                               // данные строк (пополняются метриками асинхронно)
var PROJ_SORT={key:'manual',dir:1};             // по умолчанию — ручной порядок (перетаскивание), сохранённый на сервере
var PROJ_DRAG_TS=0;                             // метка времени последнего перетаскивания (чтобы не открыть проект по клику после drop)
var PROJ_FILTER='';                             // строка поиска по названию/домену
var PROJ_METRICS_DONE=false;                    // все метрики подгружены (чтобы один раз авто-пересортировать)
var PROJ_METRICS_FRESH=false;                   // форс свежих метрик (кнопка «Обновить»)
var PROJ_PERIOD='30';                           // таблица проектов всегда за последние 30 дней

// Мини-спарклайн по ряду визитов (inline SVG, в цвет бренда)
function sparkline(vals){
  if(!vals||!vals.length) return '<span class="muted" style="font-size:12px">—</span>';
  var w=96,h=26,pad=2,n=vals.length,max=Math.max.apply(null,vals),min=Math.min.apply(null,vals);
  var rng=(max-min)||1, stepX=(n>1)?(w-pad*2)/(n-1):0;
  var pts=vals.map(function(v,i){ var x=pad+stepX*i, y=h-pad-((v-min)/rng)*(h-pad*2); return x.toFixed(1)+','+y.toFixed(1); });
  var last=vals[n-1], lx=pad+stepX*(n-1), ly=h-pad-((last-min)/rng)*(h-pad*2);
  return '<svg class="spark" viewBox="0 0 '+w+' '+h+'" width="'+w+'" height="'+h+'" preserveAspectRatio="none">'+
    '<polyline points="'+pts.join(' ')+'" fill="none" stroke-width="1.6" stroke-linejoin="round" stroke-linecap="round"/>'+
    '<circle cx="'+lx.toFixed(1)+'" cy="'+ly.toFixed(1)+'" r="2.1"/></svg>';
}
// Абсолютная динамика (для счётных показателей, напр. ТОП-10): стрелка + разница
function deltaAbsHtml(cur,prev){
  if(cur==null||prev==null) return '';
  var d=cur-prev; if(d===0) return '';
  var up=d>0, col=up?'var(--good)':'var(--bad)';
  return '<span class="pr-delta" style="color:'+col+'">'+(up?'▲ +':'▼ ')+Math.abs(d)+'</span>';
}
// Дельта в процентах к прошлому периоду (стрелка вверх/вниз)
function deltaHtml(cur,prev){
  if(cur==null||prev==null||prev===0) return '';
  var pct=Math.round((cur-prev)/prev*100);
  if(pct===0) return '';
  var up=pct>0, col=up?'var(--good)':'var(--bad)';
  return '<span class="pr-delta" style="color:'+col+'">'+(up?'▲':'▼')+' '+Math.abs(pct)+'%</span>';
}
function projPlatforms(p){
  var d='';
  d+='<img class="int-dot-ico'+(+p.has_metrika?'':' off')+'" src="/assets/metrica.webp?v=1" alt="Метрика" title="Метрика">';
  d+='<img class="int-dot-ico'+(+p.has_webmaster?'':' off')+'" src="/assets/webm.webp?v=1" alt="Вебмастер" title="Вебмастер">';
  d+='<img class="int-dot-ico'+(+p.has_direct?'':' off')+'" src="/assets/ydirect.webp?v=1" alt="Директ" title="Директ">';
  return d;
}
function projCellsMetrics(p){
  // Ячейки по состоянию загрузки. Визиты/заявки/конверсия — по Метрике; «В поиске» — по Вебмастеру; «ТОП-10» — по позициям.
  var mLoad=(+p.has_metrika && p._loading), wLoad=(+p.has_webmaster && p._loading);
  var v,l,c,is,t;
  if(!+p.has_metrika){ v=l=c='<span class="muted">—</span>'; }
  else if(mLoad){ v='<span class="pr-skel"></span>'; l='<span class="pr-skel"></span>'; c='<span class="pr-skel"></span>'; }
  else if(p._err){ v='<span class="muted" title="Нет доступа к Метрике">н/д</span>'; l='<span class="muted">н/д</span>'; c='<span class="muted">н/д</span>'; }
  else {
    v=(p.visits!=null)?('<b>'+nf(p.visits)+'</b>'+deltaHtml(p.visits,p.prevVisits)):'—';
    l=p.hasGoals?((p.leads!=null)?('<b>'+nf(p.leads)+'</b>'+deltaHtml(p.leads,p.prevLeads)):'0'):'<span class="muted" title="Цель-заявка не выбрана в проекте">цель не задана</span>';
    c=(p.conv!=null)?('<b>'+String(p.conv).replace('.',',')+'%</b>'):'—';
  }
  if(!+p.has_webmaster) is='<span class="muted">—</span>';
  else if(wLoad) is='<span class="pr-skel"></span>';
  else is=(p.inSearch!=null)?('<b>'+nf(p.inSearch)+'</b>'):'<span class="muted">—</span>';
  // ТОП-10 (Яндекс): число запросов в топ-10 + динамика за 30 дней
  if(p._loading) t='<span class="pr-skel"></span>';
  else if(p.top10!=null) t='<b>'+nf(p.top10)+'</b>'+deltaAbsHtml(p.top10,p.top10prev);
  else t='<span class="muted" title="Позиции не отслеживаются в проекте">—</span>';
  return {v:v,l:l,c:c,is:is,t:t};
}
// Точка доступности сайта: зелёная — отвечает, красная — нет, серая — проверяется
function projDot(p){
  var cls=(p.up===true)?'up':(p.up===false?'down':'wait');
  var ttl=(p.up===true)?'Сайт доступен':(p.up===false?'Сайт недоступен':'Проверяется…');
  return '<span class="pr-dot '+cls+'" title="'+ttl+'"></span>';
}
function projRowHtml(p){
  var m=projCellsMetrics(p);
  var sc;
  if(p.last_score!=null){
    var prelimP=(p.score_src==='crawl');
    sc='<span class="pr-sc'+(prelimP?' prelim':'')+'" style="color:'+scColor(p.last_score)+'"'+(prelimP?' title="Предварительная оценка по обходу. Нажмите «Проверить сайт» для полного аудита."':'')+'>'+p.last_score+(prelimP?'<span class="pg-prelim-dot">*</span>':'')+'</span>';
  } else { sc='<span class="muted">—</span>'; }
  return '<tr class="proj-row'+(+p.id===+CURRENT_PROJECT?' active':'')+'" data-id="'+p.id+'">'+
    '<td class="l pr-proj"><div class="pr-name-row"><span class="pr-grip" title="Перетащите, чтобы изменить порядок">⠿</span>'+projDot(p)+'<span class="pr-name">'+esc(p.name||p.domain)+'</span></div>'+
      '<div class="pr-dom">'+(p.domain?esc(p.domain):'<span class="muted">адрес не задан</span>')+'</div></td>'+
    '<td class="l"><span class="proj-ints">'+projPlatforms(p)+'</span></td>'+
    '<td class="l pr-visits">'+m.v+'</td>'+
    '<td class="l pr-leads">'+m.l+'</td>'+
    '<td class="l pr-conv">'+m.c+'</td>'+
    '<td class="l pr-top">'+m.t+'</td>'+
    '<td class="l pr-insearch">'+m.is+'</td>'+
    '<td class="l pr-score">'+sc+'</td></tr>';
}
function projSortVal(p,key){
  if(key==='name') return (p.name||p.domain||'').toLowerCase();
  if(key==='domain') return (p.domain||'').toLowerCase();
  if(key==='score') return (p.last_score!=null?+p.last_score:-1);
  var v=p[key]; return (v==null)?-1:+v; // visits/leads/conv/inSearch: пустые — вниз
}
function projFiltered(){
  var q=(PROJ_FILTER||'').trim().toLowerCase();
  var rows=PROJ_ROWS.slice();
  if(q) rows=rows.filter(function(p){ return (String(p.name||'').toLowerCase().indexOf(q)>=0) || (String(p.domain||'').toLowerCase().indexOf(q)>=0); });
  if(PROJ_SORT.key==='manual') return rows; // ручной порядок — как в PROJ_ROWS
  var k=PROJ_SORT.key, dir=PROJ_SORT.dir;
  rows.sort(function(a,b){ var va=projSortVal(a,k), vb=projSortVal(b,k); if(va<vb) return -1*dir; if(va>vb) return 1*dir; return 0; });
  return rows;
}
function renderProjTable(){
  var host=document.getElementById('projTableHost'); if(!host) return;
  var rows=projFiltered();
  function hd(key,label,cls){
    var on=(PROJ_SORT.key===key), arr=on?(PROJ_SORT.dir<0?' ▾':' ▴'):'';
    return '<th class="'+(cls||'')+(on?' sorted':'')+'" data-sort="'+key+'">'+label+arr+'</th>';
  }
  var canDrag=(PROJ_SORT.key==='manual' && !(PROJ_FILTER||'').trim());
  var body = rows.length ? rows.map(projRowHtml).join('')
    : '<tr><td colspan="8" class="l muted" style="padding:18px 14px">Ничего не найдено</td></tr>';
  var html='<div class="ptbl-wrap"><table class="ptbl'+(canDrag?' can-drag':'')+'"><thead><tr>'+
    hd('name','Проект','l')+
    '<th class="l">Площадки</th>'+
    hd('visits','Визиты','l')+hd('leads','Заявки','l')+hd('conv','Конверсия','l')+
    hd('top10','ТОП-10','l')+hd('inSearch','В поиске','l')+hd('score','Балл','l')+
    '</tr></thead><tbody>'+body+'</tbody></table></div>';
  host.innerHTML=html;
  host.querySelectorAll('.proj-row').forEach(function(tr){
    tr.addEventListener('click',function(){
      if(Date.now()-PROJ_DRAG_TS<300) return; // только что перетаскивали — не открываем проект
      selectProject(+tr.getAttribute('data-id'));
    });
  });
  host.querySelectorAll('th[data-sort]').forEach(function(th){
    th.addEventListener('click',function(){
      var key=th.getAttribute('data-sort');
      if(PROJ_SORT.key===key){ if(key==='manual') return; PROJ_SORT.dir*=-1; }
      else { PROJ_SORT.key=key; PROJ_SORT.dir=(key==='name'||key==='domain')?1:-1; }
      renderProjTable();
    });
  });
  if(canDrag) wireProjDnd(host);
}
// Ближайшая строка ниже курсора (вертикальный DnD)
function projRowAfter(tbody,y){
  var els=Array.prototype.slice.call(tbody.querySelectorAll('.proj-row:not(.row-dragging)'));
  var res=null, closest=-Infinity;
  els.forEach(function(el){ var b=el.getBoundingClientRect(); var off=y-b.top-b.height/2; if(off<0 && off>closest){ closest=off; res=el; } });
  return res;
}
// Перетаскивание строк: меняем порядок, сохраняем на сервере, запоминаем как ручной
function wireProjDnd(host){
  var tbody=host.querySelector('tbody'); if(!tbody) return;
  host.querySelectorAll('.proj-row').forEach(function(tr){
    tr.setAttribute('draggable','true');
    tr.addEventListener('dragstart',function(e){ tr.classList.add('row-dragging'); PROJ_DRAG_TS=Date.now(); if(e.dataTransfer){ e.dataTransfer.effectAllowed='move'; try{ e.dataTransfer.setData('text/plain', tr.getAttribute('data-id')); }catch(_){} } });
    tr.addEventListener('dragend',function(){ tr.classList.remove('row-dragging'); PROJ_DRAG_TS=Date.now(); });
  });
  tbody.addEventListener('dragover',function(e){
    var dragging=tbody.querySelector('.row-dragging'); if(!dragging) return;
    e.preventDefault(); if(e.dataTransfer) e.dataTransfer.dropEffect='move';
    var after=projRowAfter(tbody, e.clientY);
    if(after==null) tbody.appendChild(dragging); else tbody.insertBefore(dragging, after);
  });
  tbody.addEventListener('drop',function(e){ e.preventDefault(); commitProjOrder(tbody); });
}
// Зафиксировать новый порядок из DOM в PROJ_ROWS и на сервере
function commitProjOrder(tbody){
  var ids=Array.prototype.map.call(tbody.querySelectorAll('.proj-row'),function(tr){ return +tr.getAttribute('data-id'); });
  var map={}; PROJ_ROWS.forEach(function(p){ map[p.id]=p; });
  var reordered=ids.map(function(id){ return map[id]; }).filter(Boolean);
  if(reordered.length===PROJ_ROWS.length) PROJ_ROWS=reordered;
  PROJ_SORT={key:'manual',dir:1};
  PROJ_DRAG_TS=Date.now();
  fetch('/api/projects.php',{method:'POST',headers:{'Content-Type':'application/json'},credentials:'include',
    body:JSON.stringify({action:'reorder',ids:ids})}).catch(function(){});
  renderProjTable();
}
// Обновить только ячейки одной строки (без пересборки таблицы — без мерцания и потери сортировки/фокуса поиска)
function updateProjRow(p){
  var host=document.getElementById('projTableHost'); if(!host) return;
  var tr=host.querySelector('.proj-row[data-id="'+p.id+'"]'); if(!tr) return;
  var m=projCellsMetrics(p);
  var cv=tr.querySelector('.pr-visits'), cl=tr.querySelector('.pr-leads'), cc=tr.querySelector('.pr-conv'), ct=tr.querySelector('.pr-top'), ci=tr.querySelector('.pr-insearch');
  if(cv) cv.innerHTML=m.v; if(cl) cl.innerHTML=m.l; if(cc) cc.innerHTML=m.c; if(ct) ct.innerHTML=m.t; if(ci) ci.innerHTML=m.is;
  var dot=tr.querySelector('.pr-dot'); if(dot){ dot.outerHTML=projDot(p); }
}
// Прогрессивно подгружаем метрики по каждому проекту с Метрикой или Вебмастером (не более 4 параллельно)
function loadProjMetrics(){
  var queue=PROJ_ROWS.slice(); // все проекты: даже без интеграций нужна точка доступности сайта
  var period=PROJ_PERIOD;
  var fresh=PROJ_METRICS_FRESH; PROJ_METRICS_FRESH=false; // одноразовый форс свежих данных по кнопке «Обновить»
  var active=0, i=0, done=0, total=queue.length;
  if(!total){ PROJ_METRICS_DONE=true; return; }
  function next(){
    while(active<4 && i<queue.length){
      var p=queue[i++]; active++;
      (function(p){
        fetch('/api/project_metrics.php?project='+p.id+'&period='+encodeURIComponent(period)+(fresh?'&fresh=1':''),{credentials:'include'})
          .then(function(r){return r.json();})
          .then(function(d){
            p._loading=false;
            if(d&&d.ok){
              if(d.status==='ok'){ p.visits=d.visits; p.leads=d.leads; p.conv=d.conv; p.prevVisits=d.prevVisits; p.prevLeads=d.prevLeads; p.series=d.series; p.hasGoals=d.hasGoals; }
              else if(+p.has_metrika){ p._err=true; }
              if(d.inSearch!=null) p.inSearch=d.inSearch;
              if(d.up!==undefined) p.up=d.up;
              if(d.top10!==undefined) p.top10=d.top10; if(d.top10prev!==undefined) p.top10prev=d.top10prev;
            } else { if(+p.has_metrika) p._err=true; }
          })
          .catch(function(){ p._loading=false; if(+p.has_metrika) p._err=true; })
          .then(function(){ updateProjRow(p); active--; done++; if(done>=total){ PROJ_METRICS_DONE=true; renderProjTable(); } else next(); });
      })(p);
    }
  }
  next();
}
function loadProjects(selectId){
  fetch('/api/projects.php',{credentials:'include'})
    .then(function(r){return r.json();})
    .then(function(d){
      var bar=document.getElementById('projBar');
      if(!d.ok){ bar.innerHTML='<div class="notice err">'+esc(d.error||'Не удалось загрузить проекты')+'</div>'; return; }
      if(!d.projects||!d.projects.length){ bar.innerHTML='<div class="muted">Пока нет проектов. Проверьте первый сайт ниже — проект создастся автоматически.</div>'; return; }
      // Готовим данные строк; метрики пока пустые (подгрузятся асинхронно)
      PROJ_ROWS=d.projects.map(function(p){ p._loading=true; p._err=false; p.visits=null; p.leads=null; p.conv=null; p.inSearch=null; p.up=null; p.top10=null; p.top10prev=null; return p; });
      PROJ_METRICS_DONE=false;
      // Поиск/кнопки живут в статичной шапке; тут только хост таблицы (перерисовывается при сортировке/фильтре)
      bar.innerHTML='<div id="projTableHost"></div>';
      renderProjTable();
      loadProjMetrics();
      if(!selectId) renderCrumbs(null);
      // Выбираем проект, только если он есть в списке (сохранённый мог быть удалён)
      if(selectId && d.projects.some(function(p){return +p.id===+selectId;})) selectProject(+selectId);
    })
    .catch(function(){ document.getElementById('projBar').innerHTML='<div class="notice err">Ошибка сети при загрузке проектов</div>'; });
}

// ── Хлебные крошки ──
function renderCrumbs(project){
  var c=document.getElementById('crumbs'); if(!c) return;
  if(project){
    c.innerHTML='<a href="/app/" class="cr-link" id="crHome">Проекты</a><span class="cr-sep">/</span><span class="cr-cur">'+esc(project.name||project.domain)+'</span>';
    var h=document.getElementById('crHome');
    if(h) h.addEventListener('click',function(e){ e.preventDefault(); showLanding(true); });
  } else {
    c.innerHTML='<span class="cr-cur">Проекты</span>';
  }
}
// ── Возврат к таблице проектов (отдельный «экран») ──
function showLanding(push){
  CURRENT_PROJECT=null; CUR.pid=null;
  var pp=document.getElementById('projPanel');
  if(pp){ parkExternals(); pp.innerHTML=''; } // форму проверки и историю паркуем (снова скроются)
  var lp=document.getElementById('projLanding'); if(lp) lp.style.display='';
  document.querySelectorAll('.proj-row').forEach(function(r){ r.classList.remove('active'); });
  renderCrumbs(null);
  if(push!==false){ try{ history.pushState({},'','/app/'); }catch(e){} }
  window.scrollTo(0,0);
}

// ── Детали проекта: отдельный «экран» с аналитикой + историей ──
function selectProject(id, push){
  CURRENT_PROJECT=id; CUR.pid=id; PG_SORT=null; BLK_LOADED={}; BUILD_LOADED=false;
  try{ localStorage.setItem('last_project', id); }catch(e){}
  var lp=document.getElementById('projLanding'); if(lp) lp.style.display='none'; // прячем таблицу — это отдельная страница
  if(push!==false){ try{ history.pushState({proj:id},'','/app/?project='+id); }catch(e){} }
  window.scrollTo(0,0);
  var panel=document.getElementById('projPanel');
  parkExternals(); // убираем форму проверки и историю в парковку, чтобы innerHTML их не уничтожил
  panel.innerHTML='<div class="card" style="margin-top:14px"><div class="muted">Загружаю проект…</div></div>';
  fetch('/api/projects.php?id='+id,{credentials:'include'})
    .then(function(r){return r.json();})
    .then(function(d){
      if(!d.ok){ panel.innerHTML='<div class="notice err">'+(d.error||'Ошибка')+'</div>'; return; }
      CUR.integrations=d.integrations; CUR.project=d.project;
      CUR.domains=(d.integrations.metrika&&d.integrations.metrika.savedDomains)||[];
      CUR.goals=(d.integrations.metrika&&d.integrations.metrika.savedGoals)||[]; CUR.goalsAvail=[];
      CUR.source=fltGet('flt_source')||(d.integrations.metrika&&d.integrations.metrika.savedSource)||'seo';
      // Период/даты сохраняются между проектами (домены и цели — свои у каждого проекта)
      CUR.allDomains=[]; CUR.period=fltGet('flt_period')||'30'; CUR.from=fltGet('flt_from')||null; CUR.to=fltGet('flt_to')||null;
      var dTitle=d.project.domain||d.project.name||'';
      document.getElementById('histTitle').textContent='История проекта · '+dTitle;
      document.getElementById('auditFormTitle').textContent=d.project.domain?('Проверить страницу '+d.project.domain):'Проверить страницу';
      renderCrumbs(d.project);
      panel.innerHTML=projPanelHtml(d);
      wirePanel();
      renderHistory(d.history);
      if(d.integrations.metrika.linked || d.integrations.webmaster.linked) loadAnalytics();
      wireWordstat(); wireAdvisor(); wirePositions(); wireAiVisibility(); wireAdsSubnav(); wireTabs();
    });
}

// ── Wordstat: спрос и точки роста ──
function nf(n){ return (n==null)?'—':Number(n).toLocaleString('ru-RU'); }

// Привязка поля ввода фразы и кнопки анализа сайта
function wireWordstat(){
  var go=document.getElementById('wsGo'), inp=document.getElementById('wsPhrase'), site=document.getElementById('wsSite');
  if(go) go.addEventListener('click',function(){ if(inp&&inp.value.trim()) loadWordstatPhrase(inp.value.trim()); });
  if(inp) inp.addEventListener('keydown',function(e){ if(e.key==='Enter'&&inp.value.trim()) loadWordstatPhrase(inp.value.trim()); });
  if(site) site.addEventListener('click',loadWordstatSite);
}

// ── Система вкладок: переключение + ленивая загрузка + перетаскивание + запоминание ──
var BLK_LOADED={};
var BLK_LOADERS={ ai:loadTasks, ws:loadWordstat, pos:loadPositions, aivis:loadAiVisibility, stat:loadTraffic, art:loadArticles, camp:loadDirect, tovar:loadProducts }; // pages грузится отдельно
// Перенос статичных блоков (форма проверки, история) в парковку — чтобы пересборка панели их не удалила.
function parkExternals(){
  var park=document.getElementById('extPark'); if(!park) return;
  ['pageCheckCard','result','histWrap'].forEach(function(id){
    var el=document.getElementById(id); if(el && el.parentNode!==park) park.appendChild(el);
  });
}
// Монтируем перенесённые блоки в соответствующие вкладки.
function mountExternals(){
  var pc=document.getElementById('slotPageCheck');
  if(pc){ var f=document.getElementById('pageCheckCard'), r=document.getElementById('result');
    if(f){ pc.appendChild(f); f.style.display=''; } if(r){ pc.appendChild(r); r.style.display=''; } }
  var hs=document.getElementById('slotHist');
  if(hs){ var hw=document.getElementById('histWrap'); if(hw){ hs.appendChild(hw); hw.style.display=''; } }
}
function tabActivate(id, save){
  var tabs=document.getElementById('projTabs'); if(!tabs) return;
  tabs.querySelectorAll('.tab-btn').forEach(function(b){ b.classList.toggle('active', b.getAttribute('data-tab')===id); });
  tabs.querySelectorAll('.tabpanel').forEach(function(p){ p.classList.toggle('active', p.getAttribute('data-tab')===id); });
  if(save!==false){ try{ localStorage.setItem('tab_active_'+CUR.pid, id); }catch(e){} }
  if(BLK_LOADERS[id] && !BLK_LOADED[id]){ BLK_LOADED[id]=true; BLK_LOADERS[id](); } // ленивая загрузка
}
function wireTabs(){
  var nav=document.getElementById('tabNav'); if(!nav) return;
  mountExternals();
  applyTabOrder(nav);
  // Клик по вкладке
  nav.querySelectorAll('.tab-btn').forEach(function(btn){
    btn.addEventListener('click',function(){ tabActivate(btn.getAttribute('data-tab')); });
    // Перетаскивание порядка вкладок
    btn.addEventListener('dragstart',function(){ btn.classList.add('dragging'); btn.setAttribute('draggable','true'); });
    btn.addEventListener('dragend',function(){ btn.classList.remove('dragging'); saveTabOrder(nav); });
    btn.setAttribute('draggable','true');
  });
  nav.addEventListener('dragover',function(e){
    var dragging=nav.querySelector('.tab-btn.dragging'); if(!dragging) return;
    e.preventDefault();
    var after=tabAfter(nav, e.clientX);
    if(after==null) nav.appendChild(dragging); else nav.insertBefore(dragging, after);
  });
  // Активная вкладка: сохранённая для этого проекта или первая
  var act=null; try{ act=localStorage.getItem('tab_active_'+CUR.pid); }catch(e){}
  if(!act || !nav.querySelector('.tab-btn[data-tab="'+act+'"]')) act=nav.querySelector('.tab-btn').getAttribute('data-tab');
  tabActivate(act,false);
}
// Ближайшая вкладка справа от курсора (горизонтальный DnD)
function tabAfter(nav,x){
  var els=Array.prototype.slice.call(nav.querySelectorAll('.tab-btn:not(.dragging)'));
  var res=null, closest=-Infinity;
  els.forEach(function(el){ var b=el.getBoundingClientRect(); var off=x-b.left-b.width/2; if(off<0 && off>closest){ closest=off; res=el; } });
  return res;
}
function saveTabOrder(nav){
  var ids=Array.prototype.map.call(nav.querySelectorAll('.tab-btn'),function(b){return b.getAttribute('data-tab');});
  try{ localStorage.setItem('tab_order', JSON.stringify(ids)); }catch(e){}
}
function applyTabOrder(nav){
  var order=[]; try{ order=JSON.parse(localStorage.getItem('tab_order')||'[]'); }catch(e){}
  if(!order.length) return;
  order.forEach(function(id){ var el=nav.querySelector('.tab-btn[data-tab="'+id+'"]'); if(el) nav.appendChild(el); });
}

// ── Кнопка «Аудит» во вкладке «Задачи» (обход сайта + сборка задач) ──
function wireAdvisor(){
  var b=document.getElementById('tasksAudit'); if(b) b.addEventListener('click',tasksAudit);
  var a=document.getElementById('tasksArchBtn'); if(a) a.addEventListener('click',tasksLoadArchive);
}
// ── Память проекта: разметка «хорошо/плохо/исключить» по всем разделам (самообучение) ──
var KN_MAP={};            // ключ kind+'\u0001'+value → verdict
var KN_LOADED_PID=null;   // для какого проекта загружена память
var KN_WIRED=false;       // делегированный обработчик кликов навешен один раз
function knKey(kind,value){ return kind+'\u0001'+value; }
function knGet(kind,value){ return KN_MAP[knKey(kind,value)]||''; }
// Загрузить память проекта и выполнить cb (один запрос на проект)
function knEnsure(cb){
  if(KN_LOADED_PID===CUR.pid){ if(cb) cb(); return; }
  fetch('/api/knowledge.php?project='+CUR.pid,{credentials:'include'})
    .then(function(r){return r.json();})
    .then(function(d){ KN_MAP={}; if(d&&d.ok&&d.items){ d.items.forEach(function(it){ KN_MAP[knKey(it.kind,it.kval)]=it.verdict; }); } KN_LOADED_PID=CUR.pid; if(cb) cb(); })
    .catch(function(){ KN_LOADED_PID=CUR.pid; if(cb) cb(); });
}
// Линейные иконки разметки (без эмодзи): палец вверх/вниз (контур), нейтраль (тире), крестик-удаление.
function knIco(v){
  if(v==='good'||v==='bad'){
    var rot=(v==='bad')?' style="transform:rotate(180deg)"':'';
    return '<svg viewBox="0 0 24 24" width="14" height="14"'+rot+' fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M7 10v10H4V10z"/><path d="M7 10l4.5-7c1 0 2 .8 2 2v3.5H19c1.1 0 1.9 1 1.7 2.1l-1.3 6.4c-.2 1-1 1.5-2 1.5H7"/></svg>';
  }
  if(v==='neutral') return '<svg viewBox="0 0 24 24" width="13" height="13" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M6 12h12"/></svg>';
  return '<svg viewBox="0 0 24 24" width="13" height="13" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M6 6l12 12M18 6L6 18"/></svg>';
}
// Внутренность кнопок разметки. После оценки «хорошо/плохо» сворачиваем до одной
// выбранной иконки (клик по ней снимает оценку и снова раскрывает три кнопки).
function knInner(kind,value){
  // Остался только крестик удаления. Оценки «хорошо/плохо» убраны — система учится фоном
  // от действий пользователя (что удалил, что оставил). Удаление = пометка excluded.
  var cur=knGet(kind,value);
  return '<button type="button" class="kn-btn'+(cur==='excluded'?' on kn-excluded':'')+'" data-v="excluded" title="Удалить" aria-label="Удалить">'+knIco('excluded')+'</button>';
}
// HTML блока разметки (обёртка + кнопки). data-* читает делегированный обработчик.
function knBtns(kind,value,section){
  return '<span class="kn" data-kind="'+esc(kind)+'" data-value="'+esc(value)+'" data-section="'+esc(section||'')+'">'+knInner(kind,value)+'</span>';
}
// Делегированный клик по кнопкам разметки (один на всю страницу)
function knWire(){
  if(KN_WIRED) return; KN_WIRED=true;
  document.addEventListener('click',function(e){
    var btn=e.target.closest?e.target.closest('.kn-btn'):null; if(!btn) return;
    var wrap=btn.closest('.kn'); if(!wrap) return;
    e.preventDefault(); e.stopPropagation();
    var kind=wrap.getAttribute('data-kind'), value=wrap.getAttribute('data-value'),
        section=wrap.getAttribute('data-section'), v=btn.getAttribute('data-v');
    var same=(knGet(kind,value)===v);
    var action=same?'unmark':'mark';
    // Оптимистично обновляем состояние
    if(same){ delete KN_MAP[knKey(kind,value)]; } else { KN_MAP[knKey(kind,value)]=v; }
    // «Исключить» — прячем строку/чип из вида (undo не нужен, строка скрыта)
    if(!same && v==='excluded'){ var row=wrap.closest('.ws-tr,.pos-row,.kn-row'); if(row) row.style.display='none'; }
    else { wrap.innerHTML=knInner(kind,value); } // сворачиваем/разворачиваем разметку
    fetch('/api/knowledge.php',{method:'POST',headers:{'Content-Type':'application/json'},credentials:'include',
      body:JSON.stringify({project:CUR.pid,action:action,kind:kind,value:value,verdict:v,section:section})}).catch(function(){});
  });
}
function loadAdvisor(){
  var box=document.getElementById('aiBox'); if(!box) return;
  BLK_LOADED.ai=true;
  fetch('/api/ai_advisor.php?project='+CUR.pid,{credentials:'include'})
    .then(function(r){return r.json();})
    .then(function(d){ if(!d.ok){ box.innerHTML='<div class="notice err">'+esc(d.error||'Ошибка')+'</div>'; return; } knEnsure(function(){ renderAdvisor(d.memory); knWire(); }); })
    .catch(function(){ box.innerHTML='<div class="notice err">Ошибка сети</div>'; });
}
function runAdvisor(){
  var box=document.getElementById('aiBox'), b=document.getElementById('aiRun'); if(!box) return;
  box.innerHTML='<div class="muted" style="font-size:13px">ИИ анализирует проект: запросы, страницы, заявки, историю… это займёт до минуты.</div>';
  if(b){ b.disabled=true; b.textContent='Анализирую…'; }
  fetch('/api/ai_advisor.php',{method:'POST',headers:{'Content-Type':'application/json'},credentials:'include',
    body:JSON.stringify({project:CUR.pid,action:'run'})})
    .then(function(r){return r.json();})
    .then(function(d){ if(b){ b.disabled=false; b.textContent='Обновить анализ'; }
      if(!d.ok){ box.innerHTML='<div class="notice err">'+esc(d.error==='no_ai_key'?'ИИ-ключ не настроен':(d.error||'Ошибка'))+'</div>'; return; }
      renderAdvisor(d.memory);
      if(document.getElementById('wsBox')) loadWordstat(); // релевантность Wordstat обновилась
    })
    .catch(function(){ if(b){ b.disabled=false; b.textContent='Обновить анализ'; } box.innerHTML='<div class="notice err">Ошибка сети</div>'; });
}
// Панель «Мои оценки»: все пометки проекта с возможностью отредактировать/снять.
// Строим из KN_MAP (там все пометки, включая исключённые).
function knManagerHtml(){
  var keys=Object.keys(KN_MAP); if(!keys.length) return '';
  var kindLabels={keyword:'Запросы',phrase:'Фразы и идеи',advice:'Советы',insight:'Стороны проекта',minus:'Минус-слова',position:'Позиции'};
  var groups={};
  keys.forEach(function(k){ var i=k.indexOf('\u0001'); var kind=k.slice(0,i), val=k.slice(i+1); (groups[kind]=groups[kind]||[]).push(val); });
  var h='<details class="kn-mgr"><summary>Исключённые: '+keys.length+' — посмотреть и вернуть</summary><div class="kn-mgr-body">';
  Object.keys(groups).forEach(function(kind){
    h+='<div class="kn-mgr-grp"><div class="kn-mgr-h">'+esc(kindLabels[kind]||kind)+'</div>';
    groups[kind].forEach(function(val){
      h+='<div class="kn-mrow"><span class="kn-mval" title="'+esc(val)+'">'+esc(val)+'</span>'+knBtns(kind,val,'manager')+'</div>';
    });
    h+='</div>';
  });
  h+='<div class="muted" style="font-size:11px;margin-top:6px">Это запросы и фразы, которые вы удалили (✕). Клик по крестику возвращает их в работу. Система учитывает удаления при подборе семантики.</div>';
  h+='</div></details>';
  return h;
}
function renderAdvisor(mem){
  var box=document.getElementById('aiBox'); if(!box) return;
  if(!mem){ box.innerHTML=knManagerHtml()+'<div class="muted" style="font-size:13px">ИИ ещё не анализировал проект. Нажмите «Обновить анализ» — он изучит запросы, страницы, заявки и историю, запомнит сильные и слабые стороны и подскажет следующие шаги.</div>'; return; }
  var h=knManagerHtml();
  if(mem.summary) h+='<div class="ai-summary">'+esc(mem.summary)+'</div>';
  if(mem.advice&&mem.advice.length){
    h+='<div class="ai-sub">Что сделать дальше</div><ol class="ai-steps">'+mem.advice.map(function(a){return '<li>'+esc(a)+'</li>';}).join('')+'</ol>';
  }
  h+='<div class="ai-sw">';
  if(mem.strengths&&mem.strengths.length) h+='<div class="ai-col"><div class="ai-sub ai-good">Сильные стороны</div><ul>'+mem.strengths.map(function(s){return '<li>'+esc(s)+'</li>';}).join('')+'</ul></div>';
  if(mem.weaknesses&&mem.weaknesses.length) h+='<div class="ai-col"><div class="ai-sub ai-bad">Слабые стороны</div><ul>'+mem.weaknesses.map(function(s){return '<li>'+esc(s)+'</li>';}).join('')+'</ul></div>';
  h+='</div>';
  if(mem.recommended_queries&&mem.recommended_queries.length){
    h+='<div class="ai-sub">Релевантные запросы для роста</div><div class="ws-chips">'+
      mem.recommended_queries.map(function(q){return '<span class="kn-row"><button type="button" class="ws-chip ai-chip" data-p="'+esc(q.phrase)+'" title="'+esc(q.why||'')+'">'+esc(q.phrase)+'</button>'+knBtns('phrase',q.phrase,'ai')+'</span>';}).join('')+'</div>';
  }
  if(mem.updatedAt) h+='<div class="ai-upd muted">Обновлено: '+esc((mem.updatedAt||'').replace('T',' ').slice(0,16))+'</div>';
  box.innerHTML=h;
  box.querySelectorAll('.ai-chip').forEach(function(c){ c.addEventListener('click',function(){
    var p=c.getAttribute('data-p'); tabActivate('ws'); var inp=document.getElementById('wsPhrase'); if(inp) inp.value=p;
    loadWordstatPhrase(p);
  }); });
}

// ── AI-видимость: упоминания бренда в ответах нейросети ──
function wireAiVisibility(){
  var b=document.getElementById('aivRun'); if(b) b.addEventListener('click',runAiVisibility);
}
function loadAiVisibility(){
  var box=document.getElementById('aivBox'); if(!box) return;
  BLK_LOADED.aivis=true;
  fetch('/api/ai_visibility.php?project='+CUR.pid,{credentials:'include'})
    .then(function(r){return r.json();})
    .then(function(d){ if(!d.ok){ box.innerHTML='<div class="notice err">'+esc(d.error||'Ошибка')+'</div>'; return; } renderAiVisibility(d.data); })
    .catch(function(){ box.innerHTML='<div class="notice err">Ошибка сети</div>'; });
}
function runAiVisibility(){
  var box=document.getElementById('aivBox'), b=document.getElementById('aivRun'); if(!box) return;
  box.innerHTML='<div class="muted" style="font-size:13px">Спрашиваю нейросеть по вашим запросам и ищу упоминания бренда… это займёт до минуты.</div>';
  if(b){ b.disabled=true; b.textContent='Проверяю…'; }
  fetch('/api/ai_visibility.php',{method:'POST',headers:{'Content-Type':'application/json'},credentials:'include',
    body:JSON.stringify({project:CUR.pid,action:'run'})})
    .then(function(r){return r.json();})
    .then(function(d){ if(b){ b.disabled=false; b.textContent='Проверить видимость'; }
      if(!d.ok){
        var msg=d.error==='no_queries'?'Сначала добавьте запросы во вкладке «Позиции» (ИИ-подбор или импорт).':(d.error==='no_ai_key'?'ИИ-ключ не настроен.':(d.error||'Ошибка'));
        box.innerHTML='<div class="notice err">'+esc(msg)+'</div>'; return;
      }
      renderAiVisibility(d.data);
    })
    .catch(function(){ if(b){ b.disabled=false; b.textContent='Проверить видимость'; } box.innerHTML='<div class="notice err">Ошибка сети</div>'; });
}
function renderAiVisibility(data){
  var box=document.getElementById('aivBox'); if(!box) return;
  if(!data||!data.total){ box.innerHTML='<div class="muted" style="font-size:13px">Пока нет данных. Нажмите «Проверить видимость» — проверим до 10 отслеживаемых запросов.</div>'; return; }
  var pct=data.total?Math.round(data.visible/data.total*100):0;
  var h='<div class="aiv-sum"><div class="aiv-big">'+data.visible+' / '+data.total+'</div>'+
    '<div class="aiv-lbl">запросов, где ИИ рекомендует ваш сайт ('+pct+'%)'+(data.avgRank!=null?' · среднее место в списке: '+data.avgRank:'')+'</div></div>';
  h+='<div class="aiv-tbl"><div class="aiv-row aiv-head"><span>Запрос</span><span>ИИ рекомендует</span><span>Место</span></div>';
  data.items.forEach(function(it){
    var badge=it.mentioned?'<span class="dlt good">да</span>':'<span class="dlt bad">нет</span>';
    h+='<div class="aiv-row"><span class="aiv-q" title="'+esc(it.excerpt||'')+'">'+esc(it.query)+'</span>'+
       '<span>'+badge+'</span><span>'+(it.rank!=null?('#'+it.rank):'—')+'</span></div>';
  });
  h+='</div>';
  if(data.items[0]&&data.items[0].checked) h+='<div class="ai-upd muted">Последняя проверка: '+esc((data.items[0].checked||'').replace('T',' ').slice(0,16))+'</div>';
  box.innerHTML=h;
}

// ── Реклама: Яндекс.Директ (чтение + ИИ-разбор) ──
var CAMP_OV=null, CAMP_SERIES=[], CAMP_SORT=null;
// Бейдж динамики к прошлому периоду. goodUp: рост — это хорошо (зелёный). Для расхода goodUp=null (нейтрально).
function campPct(cur,prev,goodUp){
  cur=+cur||0; prev=+prev||0;
  if(prev===0 && cur===0) return '';
  if(prev===0) return '<span class="dlt good">новое</span>';
  var d=cur-prev, p=Math.round(d/prev*100);
  if(p===0) return '<span class="dlt zero">0%</span>';
  var up=p>0, arrow=up?'▲':'▼', txt=arrow+' '+Math.abs(p)+'%';
  var cls='zero';
  if(goodUp===null){ cls='muted'; }            // нейтрально (расход)
  else if(goodUp){ cls=up?'good':'bad'; }        // рост — хорошо
  else { cls=up?'bad':'good'; }                  // рост — плохо
  return '<span class="dlt '+cls+'">'+txt+'</span>';
}
// Число дней текущего фильтра периода — единое для дашборда и «Рекламы»
function periodDays(){
  if(CUR.period==='custom' && CUR.from && CUR.to){
    var d=Math.round((new Date(CUR.to)-new Date(CUR.from))/86400000)+1;
    return Math.max(1, Math.min(365, d));
  }
  if(CUR.period==='today'||CUR.period==='yesterday') return 1;
  return parseInt(CUR.period,10)||30;
}
// Диапазон дат текущего фильтра как {from,to} (yyyy-mm-dd) — единый для дашборда и «Рекламы»
function periodRange(){
  function ymd(d){ var p=function(n){return (n<10?'0':'')+n;}; return d.getFullYear()+'-'+p(d.getMonth()+1)+'-'+p(d.getDate()); }
  var now=new Date();
  if(CUR.period==='custom' && CUR.from && CUR.to) return {from:CUR.from,to:CUR.to};
  if(CUR.period==='today') return {from:ymd(now),to:ymd(now)};
  if(CUR.period==='yesterday'){ var y=new Date(now); y.setDate(y.getDate()-1); return {from:ymd(y),to:ymd(y)}; }
  var n=parseInt(CUR.period,10)||30, f=new Date(now); f.setDate(f.getDate()-(n-1));
  return {from:ymd(f),to:ymd(now)};
}
// Перезагрузка вкладок, зависящих от периода (сейчас — «Реклама»), при смене общего фильтра дат
// Перезагрузка вкладок, зависящих от верхних фильтров (период/цели): Статистика и Реклама.
function reloadPeriodTabs(){
  if(BLK_LOADED && BLK_LOADED.stat) loadTraffic();
  if(BLK_LOADED && BLK_LOADED.camp) loadDirect(); // период берёт из CUR.period, заявки — по выбранным целям
  if(BLK_LOADED && BLK_LOADED.tovar) loadProducts(); // продажи по товарам зависят от периода
  if(BLK_LOADED && BLK_LOADED.pos) loadPositions(); // позиции: динамика Топ-N за выбранный период
}
// ── Вкладка «Статистика»: разбивка трафика по источникам из Метрики ──
function loadTraffic(){
  var box=document.getElementById('statBox'); if(!box) return;
  BLK_LOADED.stat=true;
  var rg=periodRange();
  var dom=CUR.domains.length?CUR.domains.join(','):'all';
  fetch('/api/traffic.php?project='+CUR.pid+'&period='+encodeURIComponent(CUR.period||'30')+'&from='+rg.from+'&to='+rg.to+'&grp='+ST_GRP+'&domain='+encodeURIComponent(dom),{credentials:'include'})
    .then(function(r){return r.json();})
    .then(function(d){
      if(!d.ok){ box.innerHTML='<div class="notice err">'+esc(d.error||'Ошибка')+'</div>'; return; }
      if(!d.linked){ box.innerHTML='<div class="muted" style="font-size:13px">Подключите Яндекс Метрику к проекту (кнопка настроек вверху), чтобы видеть источники трафика.</div>'; return; }
      if(d.error==='reconnect'){ box.innerHTML='<div class="notice warn">Доступ к Метрике истёк. Переподключите в настройках проекта.</div>'; return; }
      renderTraffic(d.traffic, d.daily);
    })
    .catch(function(){ box.innerHTML='<div class="notice err">Ошибка сети</div>'; });
}
// ── График динамики визитов: группировка, мультилинии по каналам, выбор галочками ──
var ST_GRP=(function(){ try{ return localStorage.getItem('st_grp')||'day'; }catch(e){ return 'day'; } })();
var ST_CHART_HIDDEN=(function(){ try{ return localStorage.getItem('st_chart_hidden')==='1'; }catch(e){ return false; } })();
// Сортировка таблицы «Статистика»: столбец + направление. По умолчанию — визиты по убыванию.
var ST_SORT=(function(){ try{ var v=localStorage.getItem('st_sort'); if(v) return JSON.parse(v); }catch(e){} return {col:'visits',dir:-1}; })();
var ST_T=null, ST_DAILY_SAVE=null; // последние данные — для пересортировки без перезапроса
var ST_DAILY={dates:[],total:[],sources:{}};
var ST_GROUPS=[];           // текущие каналы (для цветов и чекбоксов)
var ST_COLORS={};           // название канала → цвет
var ST_PAL=['#2563eb','#059669','#d97706','#dc2626','#0891b2','#db2777','#65a30d','#9333ea'];
var ST_TOTAL_COLOR='#7c3aed';
// Выбранные на графике каналы. Пусто = по умолчанию показываем Итого (без галочки в таблице)
var ST_SEL=(function(){ try{ var s=JSON.parse(localStorage.getItem('st_sel')||'null'); if(s&&typeof s==='object'){ var ks=Object.keys(s); if(ks.length===1&&ks[0]==='__total__') return {}; return s; } return {}; }catch(e){ return {}; } })();
// Форматирование метки точки под группировку
function stFmtDate(s, grp, full){
  s=''+(s||'');
  if(grp==='hour'){ var m=s.match(/(\d{4})-(\d{2})-(\d{2})[ T](\d{2})/); if(m) return full?(m[3]+'.'+m[2]+' '+m[4]+':00'):(m[4]+':00'); }
  var d=s.slice(0,10).split('-'); if(d.length===3){ var dm=d[2]+'.'+d[1]; return full?(dm+'.'+d[0]):dm; }
  return s;
}
// Все доступные серии (Итого + каналы) с цветами
function stAllSeries(){
  var out=[{key:'__total__',label:'Итого',color:ST_TOTAL_COLOR,data:ST_DAILY.total||[]}];
  (ST_GROUPS||[]).forEach(function(g){ out.push({key:g.name,label:trName(g.name),color:ST_COLORS[g.name]||'#888',data:(ST_DAILY.sources&&ST_DAILY.sources[g.name])||[]}); });
  return out;
}
function stSelectedSeries(){ var sel=stAllSeries().filter(function(s){ return ST_SEL[s.key]; }); return sel.length?sel:[stAllSeries()[0]]; }
// Шапка графика: заголовок-итог + переключатель группировки + кнопка скрыть/показать
function stChartHead(){
  var gs=[['hour','Часы'],['day','Дни'],['week','Недели']];
  var sw=gs.map(function(g){ return '<button type="button" class="st-grp-b'+(ST_GRP===g[0]?' on':'')+'" data-grp="'+g[0]+'">'+g[1]+'</button>'; }).join('');
  var ctrls=ST_CHART_HIDDEN?'':('<div class="st-grp-sw">'+sw+'</div>'); // переключатель прячем при скрытом графике
  return '<div class="st-chart-head">'+
    '<div class="st-ch-ctrls">'+ctrls+
    '<button type="button" class="st-ch-toggle" id="stChToggle">'+(ST_CHART_HIDDEN?'Показать график':'Скрыть график')+'</button></div></div>';
}
// SVG-график: острые ломаные линии выбранных каналов + мягкая сетка
function stChartSvg(){
  var dates=ST_DAILY.dates||[], sel=stSelectedSeries();
  if(dates.length<2) return '<div class="muted" style="font-size:12.5px;padding:8px 0">Недостаточно данных для графика за этот период.</div>';
  if(!sel.length) return '<div class="muted" style="font-size:12.5px;padding:8px 0">Отметьте канал галочкой в таблице, чтобы показать его на графике.</div>';
  var W=760,H=200,l=8,r=8,tp=12,bt=26, pw=W-l-r, ph=H-tp-bt, n=dates.length, mx=1;
  sel.forEach(function(s){ (s.data||[]).forEach(function(v){ if(v>mx) mx=v; }); });
  var X=function(i){ return l+(n<=1?0:i/(n-1)*pw); };
  var Y=function(v){ return tp+(1-v/mx)*ph; };
  var grid='';
  [0,0.5,1].forEach(function(f){ var y=tp+(1-f)*ph; grid+='<line x1="'+l+'" y1="'+y.toFixed(1)+'" x2="'+(W-r)+'" y2="'+y.toFixed(1)+'" class="st-ch-grid"/>'; });
  var gradCol=(sel.length===1)?sel[0].color:ST_TOTAL_COLOR, paths='';
  sel.forEach(function(s){
    var d=''; for(var i=0;i<n;i++){ var v=(s.data&&s.data[i])||0; d+=(i?' L ':'M ')+X(i).toFixed(1)+' '+Y(v).toFixed(1); }
    if(sel.length===1) paths+='<path d="'+d+' L '+X(n-1).toFixed(1)+' '+(tp+ph)+' L '+X(0).toFixed(1)+' '+(tp+ph)+' Z" fill="url(#stGrad)"/>';
    paths+='<path d="'+d+'" fill="none" stroke="'+s.color+'" stroke-width="2" stroke-linejoin="round" stroke-linecap="round"/>';
  });
  var ticks='', steps=Math.min(4,n-1);
  for(var k=0;k<=steps;k++){ var i=Math.round(k/steps*(n-1)); ticks+='<text x="'+X(i).toFixed(1)+'" y="'+(H-7)+'" class="st-ch-x" text-anchor="'+(k===0?'start':(k===steps?'end':'middle'))+'">'+esc(stFmtDate(dates[i],ST_GRP,false))+'</text>'; }
  return '<div class="st-chart-wrap"><div class="st-ch-tip" id="stChTip" style="display:none"></div>'+
    '<svg class="st-chart" viewBox="0 0 '+W+' '+H+'" preserveAspectRatio="none" xmlns="http://www.w3.org/2000/svg">'+
    '<defs><linearGradient id="stGrad" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="'+gradCol+'" stop-opacity="0.2"/><stop offset="1" stop-color="'+gradCol+'" stop-opacity="0"/></linearGradient></defs>'+
    grid+paths+
    '<line id="stChVL" x1="0" y1="'+tp+'" x2="0" y2="'+(tp+ph)+'" stroke="var(--ink-soft)" stroke-width="1" stroke-dasharray="3 3" style="display:none"/>'+
    ticks+
    '</svg></div>';
}
function stChart(){ return '<div id="stChartBox">'+stChartHead()+(ST_CHART_HIDDEN?'':stChartSvg())+'</div>'; }
// Перерисовать только график (при смене набора каналов/скрытии)
function stRerenderChart(){
  var box=document.getElementById('statBox'); var cb=document.getElementById('stChartBox'); if(!cb) return;
  cb.innerHTML=stChartHead()+(ST_CHART_HIDDEN?'':stChartSvg());
  stChartBind(box);
}
// Навешивание обработчиков графика
function stChartBind(box){
  box.querySelectorAll('.st-grp-b').forEach(function(b){ b.addEventListener('click',function(){
    var g=b.getAttribute('data-grp'); if(g===ST_GRP) return; ST_GRP=g;
    try{ localStorage.setItem('st_grp',g); }catch(e){}
    loadTraffic(); // перезапрос с новой группировкой (график пересчитается и отмасштабируется)
  }); });
  var tg=box.querySelector('#stChToggle');
  if(tg) tg.addEventListener('click',function(){
    ST_CHART_HIDDEN=!ST_CHART_HIDDEN;
    try{ localStorage.setItem('st_chart_hidden', ST_CHART_HIDDEN?'1':'0'); }catch(e){}
    stRerenderChart();
  });
  if(ST_CHART_HIDDEN) return;
  stChartHover(box);
}
// Наведение: вертикаль + подсказка со значениями всех выбранных каналов
function stChartHover(box){
  var sel=stSelectedSeries(), dates=ST_DAILY.dates||[];
  if(dates.length<2 || !sel.length) return;
  var svg=box.querySelector('.st-chart'); if(!svg) return;
  var tip=box.querySelector('#stChTip'), vl=box.querySelector('#stChVL');
  var W=760,l=8,r=8,pw=W-l-r, n=dates.length;
  var X=function(i){ return l+i/(n-1)*pw; };
  svg.addEventListener('mousemove',function(e){
    var rc=svg.getBoundingClientRect();
    var vx=(e.clientX-rc.left)/rc.width*W;
    var i=Math.max(0,Math.min(n-1,Math.round((vx-l)/pw*(n-1))));
    var x=X(i);
    vl.setAttribute('x1',x); vl.setAttribute('x2',x); vl.style.display='';
    var rows=sel.map(function(s){ return '<span class="st-tipdot" style="background:'+s.color+'"></span>'+esc(s.label)+': <b>'+nf((s.data&&s.data[i])||0)+'</b>'; }).join('<br>');
    tip.innerHTML='<div class="muted" style="margin-bottom:3px">'+esc(stFmtDate(dates[i],ST_GRP,true))+'</div>'+rows;
    tip.style.display='block';
    var px=(x/W)*rc.width; tip.style.left=Math.max(0,Math.min(rc.width-160,px-75))+'px';
  });
  svg.addEventListener('mouseleave',function(){ tip.style.display='none'; vl.style.display='none'; });
}
// Чекбокс канала (нейтральный, малозаметный)
function stChk(key){ return '<input type="checkbox" class="st-chk" data-k="'+esc(key)+'"'+(ST_SEL[key]?' checked':'')+'>'; }
// Дельта к прошлому периоду (вместо доли): зелёный рост, красный спад
function stDelta(cur, prev){
  var cls='st-pill', txt;
  if(prev==null){ cls+=' st-pz'; txt='—'; }
  else if(prev===0){ if(cur>0){ cls+=' st-pos'; txt='нов.'; } else { cls+=' st-pz'; txt='—'; } }
  else { var dd=Math.round((cur-prev)/prev*100); if(dd>0){ cls+=' st-pos'; txt='+'+dd+' %'; } else if(dd<0){ cls+=' st-neg'; txt=dd+' %'; } else { cls+=' st-pz'; txt='0 %'; } }
  return '<span class="st-vis"><span class="'+cls+'" title="к прошлому периоду">'+txt+'</span><b class="st-vnum">'+nf(cur)+'</b></span>';
}
// Число визитов без дельты (для подысточников)
function stNum(v){ return '<span class="st-vis"><b class="st-vnum">'+nf(v)+'</b></span>'; }
function stCR(conv,vis){ var cr=vis?(conv/vis*100):null; return '<span class="st-cr">'+(cr!=null?cr.toFixed(2)+'%':'—')+'</span>'; }
// Универсальная ячейка метрики: плашка-дельта к прошлому периоду + значение (своим форматтером).
function stCell(cur, prev, fmt, goodUp){
  fmt=fmt||nf; if(goodUp==null) goodUp=true;
  var cls='st-pill', txt;
  if(prev==null){ cls+=' st-pz'; txt='—'; }
  else if(+prev===0){ if(+cur>0){ cls+=(goodUp?' st-pos':' st-neg'); txt='нов.'; } else { cls+=' st-pz'; txt='—'; } }
  else { var dd=Math.round((cur-prev)/prev*100);
    if(dd>0){ cls+=(goodUp?' st-pos':' st-neg'); txt='+'+dd+' %'; }
    else if(dd<0){ cls+=(goodUp?' st-neg':' st-pos'); txt=dd+' %'; }
    else { cls+=' st-pz'; txt='0 %'; } }
  // Подсказка при наведении — количественные данные прошлого и текущего периода
  var tip=(prev==null)?'Нет данных за прошлый период':('Прошлый период: '+fmt(prev)+' · текущий: '+fmt(cur));
  return '<span class="st-vis"><span class="'+cls+'" title="'+esc(tip)+'">'+txt+'</span><b class="st-vnum">'+fmt(cur)+'</b></span>';
}
// Ячейка метрики: с дельтой — только если это активный (выбранный) столбец, иначе просто значение.
function stMetric(cur, prev, fmt, goodUp, active){
  fmt=fmt||nf;
  return active ? stCell(cur,prev,fmt,goodUp) : '<span class="st-vis"><b class="st-vnum">'+fmt(cur)+'</b></span>';
}
// Сортировка групп по выбранному столбцу (name/visits/conv/cr/revenue)
function stSortGroups(groups){
  var col=ST_SORT.col, dir=ST_SORT.dir;
  var val=function(g){
    if(col==='name') return null;
    if(col==='cr') return g.visits?((g.conv||0)/g.visits):0;
    if(col==='conv') return g.conv||0;
    if(col==='revenue') return g.revenue||0;
    if(col==='bounce') return g.bounce!=null?g.bounce:-1;
    return g.visits||0;
  };
  var arr=groups.slice();
  arr.sort(function(a,b){
    if(col==='name') return dir*String(trName(a.name)).localeCompare(String(trName(b.name)),'ru');
    return dir*((val(a)||0)-(val(b)||0));
  });
  return arr;
}
// Перевод названий источников Метрики (приходят на английском) на русский
var TR_SRC={
  'direct traffic':'Прямые заходы',
  'search engine traffic':'Переходы из поисковых систем',
  'link traffic':'Переходы по ссылкам на сайтах',
  'internal traffic':'Внутренние переходы',
  'social network traffic':'Переходы из социальных сетей',
  'ad traffic':'Переходы по рекламе',
  'cached page traffic':'Переходы из сохранённых копий',
  'recommendation system traffic':'Переходы из рекомендательных систем',
  'messenger traffic':'Переходы из мессенджеров',
  'qr code traffic':'Переходы по QR-коду',
  'undefined traffic':'Неопределённый источник'
};
var TR_ENG={
  'yandex':'Яндекс','google':'Google','mail.ru':'Mail.ru','bing':'Bing',
  'duckduckgo':'DuckDuckGo','yahoo':'Yahoo','rambler':'Рамблер',
  'vkontakte':'ВКонтакте','odnoklassniki':'Одноклассники','telegram':'Telegram',
  'whatsapp':'WhatsApp','youtube':'YouTube','yandex maps':'Яндекс Карты',
  'yandex.maps':'Яндекс Карты','2gis':'2ГИС','yandex direct':'Яндекс Директ',
  'yandex.direct':'Яндекс Директ','google maps':'Google Карты'
};
function trName(n){ if(n==null) return '—'; var k=(''+n).trim().toLowerCase(); return TR_SRC[k]||TR_ENG[k]||n; }
// Иконка источника по исходному (английскому) названию из репозитория webdailygrow/icons
function trIco(n){
  var k=(''+(n||'')).toLowerCase();
  var m=[['реклам|ad traffic|директ|ydirect|yandex direct|yandex\\.direct','ydirect'],
         ['поисковых|search engine|вебмастер','webm'],
         ['вконтакте|vkontakte|соцсет|social','vk'],
         ['мессендж|messenger|telegram|телеграм','telegram'],
         ['whatsapp|ватсап','whatsapp'],
         ['2гис|2gis','2gis'],
         ['яндекс карты|яндекс\\.карты|yandex maps|yandex\\.maps','ymaps'],
         ['google maps|google карты|google\\.maps','gmaps']];
  for(var i=0;i<m.length;i++){ if(new RegExp(m[i][0]).test(k)) return '<img class="st-ico" src="/assets/src/'+m[i][1]+'.webp?v=1" alt="">'; }
  return '';
}
function renderTraffic(t, daily){
  var box=document.getElementById('statBox'); if(!box) return;
  if(t){ ST_T=t; ST_DAILY_SAVE=daily; } else { t=ST_T; daily=ST_DAILY_SAVE; } // пересортировка без запроса
  var groups=(t&&t.groups)||[], totalV=(t&&t.totalVisits)||0, hasGoals=!!(t&&t.hasGoals);
  if(!groups.length){ box.innerHTML='<div class="muted" style="font-size:13px">Нет данных за выбранный период.</div>'; return; }
  var hasRev=!!(t&&t.hasRevenue), totalRev=(t&&t.totalRevenue)||0;
  function rub(x){ return nf(Math.round(x||0))+' ₽'; } // форматирование дохода
  function pct(x){ return x!=null?(x).toFixed(2)+'%':'—'; }
  function brf(x){ return x!=null?(x).toFixed(1)+'%':'—'; } // отказы, %
  var totalConv=0; groups.forEach(function(g){ totalConv+=(g.conv||0); });
  var prevTotal=(t&&t.prevTotal!=null)?t.prevTotal:null;
  var prevTotalConv=(t&&t.prevTotalConv!=null)?t.prevTotalConv:null;
  var prevTotalRev=(t&&t.prevTotalRevenue!=null)?t.prevTotalRevenue:null;
  var totalBounce=(t&&t.totalBounce!=null)?t.totalBounce:null;
  var prevTotalBounce=(t&&t.prevTotalBounce!=null)?t.prevTotalBounce:null;
  // Данные графика + цвета каналов (цвет по имени — стабилен при пересортировке)
  ST_DAILY=(daily&&daily.dates)?daily:{dates:[],total:[],sources:{}};
  ST_GROUPS=groups; ST_COLORS={};
  groups.forEach(function(g,gi){ ST_COLORS[g.name]=ST_PAL[gi%ST_PAL.length]; });
  // Сортировка строк по выбранному столбцу
  var sorted=stSortGroups(groups);
  // Заголовок со стрелками сортировки
  function thc(col,lbl){ var a=(ST_SORT.col===col)?(ST_SORT.dir>0?' ▲':' ▼'):''; return '<span class="st-th" data-col="'+col+'">'+lbl+a+'</span>'; }
  var h=stChart();
  h+='<div class="st-tbl'+(hasGoals?'':' st-ng')+(hasRev?' st-rev':'')+'">';
  h+='<div class="st-row st-head">'+thc('name','Канал')+thc('visits','Визиты')+(hasGoals?(thc('conv','Заявки')+thc('cr','Конверсия')):'')+(hasRev?thc('revenue','Доход'):'')+thc('bounce','Отказы')+'</div>';
  var totCr=totalV?(totalConv/totalV*100):null, prevTotCr=(prevTotal&&prevTotalConv!=null)?(prevTotalConv/prevTotal*100):null;
  // Дельту к прошлому периоду показываем только у выбранного столбца
  var aV=(ST_SORT.col==='visits'), aC=(ST_SORT.col==='conv'), aCr=(ST_SORT.col==='cr'), aR=(ST_SORT.col==='revenue'), aB=(ST_SORT.col==='bounce');
  h+='<div class="st-row st-total"><span class="st-name">'+stChk('__total__')+'<span class="st-caret st-caret-empty"></span><span class="st-ico-sp"></span>Итого</span>'+stMetric(totalV,prevTotal,nf,true,aV)+(hasGoals?(stMetric(totalConv,prevTotalConv,nf,true,aC)+stMetric(totCr,prevTotCr,pct,true,aCr)):'')+(hasRev?stMetric(totalRev,prevTotalRev,rub,true,aR):'')+'<span class="st-brc">'+stMetric(totalBounce,prevTotalBounce,brf,false,aB)+'</span></div>';
  sorted.forEach(function(g){
    var gi=groups.indexOf(g);
    // Реальные подысточники (без заглушки «—»): если их нет — группу не раскрываем
    var kids=(g.children||[]).filter(function(c){ return c.name && c.name!=='—'; });
    var exp=kids.length>0;
    var caret='<span class="st-caret'+(exp?'':' st-caret-empty')+'">'+(exp?'+':'')+'</span>';
    var ico=trIco(g.name)||'<span class="st-ico-sp"></span>';
    var cr=g.visits?(g.conv||0)/g.visits*100:null, pcr=g.prev?((g.prevConv||0)/g.prev*100):null;
    h+='<div class="st-row '+(exp?'st-grp':'st-flat')+'" data-g="'+gi+'"><span class="st-name">'+stChk(g.name)+caret+ico+esc(trName(g.name))+'</span>'+stMetric(g.visits,(g.prev!=null?g.prev:null),nf,true,aV)+(hasGoals?(stMetric(g.conv||0,(g.prevConv!=null?g.prevConv:null),nf,true,aC)+stMetric(cr,pcr,pct,true,aCr)):'')+(hasRev?stMetric(g.revenue||0,(g.prevRev!=null?g.prevRev:null),rub,true,aR):'')+'<span class="st-brc">'+stMetric((g.bounce!=null?g.bounce:null),(g.prevBounce!=null?g.prevBounce:null),brf,false,aB)+'</span></div>';
    if(exp) kids.forEach(function(c){
      h+='<div class="st-row st-sub" data-grp="'+gi+'" style="display:none"><span class="st-name st-subname">'+trIco(c.name)+esc(trName(c.name))+'</span>'+stNum(c.visits)+(hasGoals?('<span class="st-cn">'+nf(c.conv||0)+'</span>'+stCR(c.conv,c.visits)):'')+(hasRev?('<span class="st-rev-c">'+rub(c.revenue)+'</span>'):'')+'<span class="st-br-c">'+(c.bounce!=null?brf(c.bounce):'—')+'</span></div>';
    });
  });
  h+='</div>';
  box.innerHTML=h;
  // Клик по заголовку → сортировка по столбцу (повторный клик — смена направления)
  box.querySelectorAll('.st-th').forEach(function(th){ th.addEventListener('click',function(){
    var col=th.getAttribute('data-col');
    if(ST_SORT.col===col){ ST_SORT.dir=-ST_SORT.dir; } else { ST_SORT.col=col; ST_SORT.dir=(col==='name')?1:-1; }
    try{ localStorage.setItem('st_sort',JSON.stringify(ST_SORT)); }catch(e){}
    renderTraffic(); // пересортировка на сохранённых данных
  }); });
  // Раскрытие групп (клик по строке, но не по чекбоксу)
  box.querySelectorAll('.st-grp').forEach(function(row){ row.addEventListener('click',function(){
    var gi=row.getAttribute('data-g'); var open=row.classList.toggle('open');
    var car=row.querySelector('.st-caret'); if(car) car.textContent=open?'−':'+';
    box.querySelectorAll('.st-sub[data-grp="'+gi+'"]').forEach(function(s){ s.style.display=open?'':'none'; });
  }); });
  // Галочки каналов → показ на графике
  box.querySelectorAll('.st-chk').forEach(function(c){
    c.addEventListener('click',function(e){ e.stopPropagation(); });
    c.addEventListener('change',function(){ var k=c.getAttribute('data-k'); if(c.checked) ST_SEL[k]=1; else delete ST_SEL[k]; try{ localStorage.setItem('st_sel',JSON.stringify(ST_SEL)); }catch(e){} stRerenderChart(); });
  });
  stChartBind(box);
}
// ── Вкладка «Товары»: продажи по товарам из Битрикс24 ──
var PROD_D=null;                                   // последний ответ products.php (для пересортировки без запроса)
var PROD_SUB='tovar';                              // активная подвкладка: tovar | feed
var PROD_SORT=(function(){ try{ var v=localStorage.getItem('prod_sort'); if(v) return JSON.parse(v); }catch(e){} return {col:'amount',dir:-1}; })();
var PROD_OPEN={};                                  // раскрытые категории
var PROD_COV_LOADED=false;                          // покрытие фида грузим один раз
function prodRub(x){ return nf(Math.round(x||0))+' ₽'; }
// Значение строки/категории по столбцу (для сортировки)
function prodVal(o,col){
  if(col==='name') return null;
  if(col==='deals') return o.deals||0;
  if(col==='qty') return o.qty||0;
  if(col==='avg') return (o.deals?((o.amount||0)/o.deals):0);
  return o.amount||0; // amount по умолчанию
}
function loadProducts(sync){
  var box=document.getElementById('tovarBox'); if(!box) return;
  BLK_LOADED.tovar=true;
  var rg=periodRange();
  box.innerHTML='<div class="muted" style="font-size:13px">'+(sync?'Собираю заказы из Битрикс24 (может занять до минуты)…':'Загружаю…')+'</div>';
  var url='/api/products.php?project='+CUR.pid+'&period='+encodeURIComponent(CUR.period||'30')+'&from='+rg.from+'&to='+rg.to+(sync?'&sync=1':'');
  fetch(url,{credentials:'include'}).then(function(r){return r.json();}).then(function(d){
    if(!d||!d.ok){ box.innerHTML='<div class="notice err">Ошибка: '+esc((d&&d.error)||'нет данных')+'</div>'; return; }
    if(d.linked===false){ box.innerHTML='<div class="muted" style="font-size:13px">Битрикс24 не подключён к этому проекту.</div>'; return; }
    PROD_D=d; PROD_COV_LOADED=false; PROD_GEO=null; PROD_GEO_LOADED=false; renderProducts();
  }).catch(function(){ box.innerHTML='<div class="notice err">Ошибка сети</div>'; });
}
// Каркас вкладки: шапка + подвкладки Товары/Фид + контент активной подвкладки
function renderProducts(){
  var box=document.getElementById('tovarBox'); if(!box||!PROD_D) return; var d=PROD_D;
  var h='<div class="tab-actions" style="margin:0 0 10px;display:flex;gap:10px;align-items:center;justify-content:space-between;flex-wrap:wrap">'+
     '<span class="muted" style="font-size:12px">'+(d.lastSync?('последний сбор: '+esc(d.lastSync)+(d.syncInfo?(' · '+esc(d.syncInfo)):'')+' · обновляется автоматически раз в сутки'):'ещё не собиралось')+'</span>'+
     '<button class="btn btn-primary mini" id="tovarSync" type="button">Обновить из Б24</button></div>';
  h+='<div class="subnav" id="prodSub">'+
     '<button type="button" class="subtab'+(PROD_SUB==='tovar'?' on':'')+'" data-sub="tovar">Товары</button>'+
     '<button type="button" class="subtab'+(PROD_SUB==='feed'?' on':'')+'" data-sub="feed">Фид</button>'+
     '<button type="button" class="subtab'+(PROD_SUB==='geo'?' on':'')+'" data-sub="geo">Гео</button></div>';
  h+='<div id="prodPane"></div>';
  box.innerHTML=h;
  var b=document.getElementById('tovarSync'); if(b) b.addEventListener('click',function(){ loadProducts(true); });
  var sn=document.getElementById('prodSub');
  if(sn) sn.addEventListener('click',function(e){ var t=e.target.closest('.subtab'); if(!t) return; PROD_SUB=t.getAttribute('data-sub'); renderProducts(); });
  if(PROD_SUB==='feed') renderProdFeed();
  else if(PROD_SUB==='geo') renderProdGeo();
  else renderProdList();
}
// Подвкладка «Товары»: группировка по категориям + сортировка + сравнение с прошлым периодом
function renderProdList(){
  var pane=document.getElementById('prodPane'); if(!pane) return;
  var cats=(PROD_D&&PROD_D.categories)||[], t=(PROD_D&&PROD_D.totals)||{}, dirLinked=!!(PROD_D&&PROD_D.directLinked);
  if(!cats.length){ pane.innerHTML='<div class="muted" style="font-size:13px">Нет данных за период. Нажмите «Обновить из Б24», чтобы собрать заказы.</div>'; return; }
  var GT='grid-template-columns:2fr 70px 78px 148px 100px 58px 96px';
  var col=PROD_SORT.col, dir=PROD_SORT.dir;
  var aD=(col==='deals'), aQ=(col==='qty'), aA=(col==='amount');
  function arrow(c){ return (col===c)?(dir>0?' ▲':' ▼'):''; }
  function thc(c,lbl){ return '<span class="camp-th" data-col="'+c+'">'+lbl+arrow(c)+'</span>'; }
  function cmp(a,b){ if(col==='name') return dir*String(a.name||'').localeCompare(String(b.name||''),'ru'); return dir*((prodVal(a,col)||0)-(prodVal(b,col)||0)); }
  // Ячейка «Директ» по категории: да/нет + бюджет за период в подсказке
  function dirCell(c){
    if(!dirLinked) return '<span class="st-vis"><span class="pf-no" title="Яндекс Директ не подключён к проекту">—</span></span>';
    var on=(c.directSpend||0)>0;
    var tip=on?('Бюджет Директа за период по категории «'+c.name+'»: '+prodRub(c.directSpend)):('Нет расхода Директа по категории «'+c.name+'» за период');
    return '<span class="st-vis"><span class="'+(on?'pf-yes':'pf-no')+'" title="'+esc(tip)+'">'+(on?'да':'нет')+'</span></span>';
  }
  var sorted=cats.slice().sort(cmp);
  var h='<div class="camp-tbl prod-tbl">';
  h+='<div class="camp-row camp-head" style="'+GT+'"><span class="camp-th" data-col="name" style="text-align:left">Категория / товар'+arrow('name')+'</span>'+thc('deals','Сделок')+thc('qty','Кол-во')+thc('amount','Выручка')+thc('avg','Ср. чек')+'<span>Фид</span><span>Директ</span></div>';
  // Итог по всем категориям
  h+='<div class="camp-row camp-total" style="'+GT+'"><span class="camp-name" style="text-align:left">Итого <span class="muted">('+nf(t.products||0)+' товаров)</span></span>'+
     stMetric(t.deals||0,null,nf,true,false)+stMetric(t.qty||0,null,function(x){return nf(Math.round(x));},true,aQ)+stMetric(t.amount||0,t.prevAmount,prodRub,true,aA)+
     '<span class="st-vis"><b class="st-vnum">'+(t.deals?prodRub((t.amount||0)/t.deals):'—')+'</b></span><span></span><span></span></div>';
  sorted.forEach(function(c){
    var key='c_'+c.name, open=!!PROD_OPEN[key];
    var avg=c.deals?prodRub(c.amount/c.deals):'—';
    var share=(t.amount>0)?Math.round(c.amount/t.amount*100):0;
    h+='<div class="camp-row prod-cat" data-cat="'+esc(c.name)+'" style="'+GT+';cursor:pointer">'+
       '<span class="camp-name" style="text-align:left;font-weight:700"><span class="prod-caret">'+(open?'▾':'▸')+'</span> '+esc(c.name)+' <span class="muted" style="font-weight:400" title="позиций '+nf(c.products)+' · доля в выручке '+share+'%">('+nf(c.products)+' / '+share+'%)</span></span>'+
       stMetric(c.deals,null,nf,true,false)+stMetric(c.qty,c.prevQty,function(x){return nf(Math.round(x));},true,aQ)+stMetric(c.amount,c.prevAmount,prodRub,true,aA)+
       '<span class="st-vis"><b class="st-vnum">'+avg+'</b></span><span></span>'+dirCell(c)+'</div>';
    if(open){
      var items=c.items.slice().sort(cmp);
      items.forEach(function(r){
        var ravg=r.deals?prodRub(r.amount/r.deals):'—';
        var fid=r.inFeed
          ? '<span class="st-vis"><a class="pf-yes" href="'+esc(r.feedUrl||'#')+'" target="_blank" rel="noopener" title="В фиде: '+esc(r.feedCat||'да')+' — открыть в каталоге">да</a></span>'
          : '<span class="st-vis"><span class="pf-no" title="Товар не представлен в товарном фиде Директа">нет</span></span>';
        h+='<div class="camp-row prod-item" style="'+GT+'"><span class="camp-name" style="text-align:left;padding-left:20px" title="'+esc(r.name)+'">'+esc(r.name||('#'+r.product_id))+'</span>'+
           stMetric(r.deals,r.prevDeals,nf,true,aD)+stMetric(r.qty,r.prevQty,function(x){return nf(Math.round(x));},true,aQ)+stMetric(r.amount,r.prevAmount,prodRub,true,aA)+
           '<span class="st-vis"><b class="st-vnum">'+ravg+'</b></span>'+fid+dirCell(c)+'</div>';
      });
    }
  });
  h+='</div>';
  pane.innerHTML=h;
  // Сортировка по клику на заголовок
  pane.querySelectorAll('.camp-th[data-col]').forEach(function(th){
    th.style.cursor='pointer';
    th.addEventListener('click',function(){
      var c=th.getAttribute('data-col');
      if(PROD_SORT.col===c){ PROD_SORT.dir=-PROD_SORT.dir; } else { PROD_SORT.col=c; PROD_SORT.dir=(c==='name')?1:-1; }
      try{ localStorage.setItem('prod_sort',JSON.stringify(PROD_SORT)); }catch(e){}
      renderProdList();
    });
  });
  // Раскрытие/сворачивание категории
  pane.querySelectorAll('.prod-cat').forEach(function(row){
    row.addEventListener('click',function(){ var k='c_'+row.getAttribute('data-cat'); PROD_OPEN[k]=!PROD_OPEN[k]; renderProdList(); });
  });
}
// Подвкладка «Фид»: покрытие товарного фида Директа
function renderProdFeed(){
  var pane=document.getElementById('prodPane'); if(!pane) return;
  pane.innerHTML='<div id="tovarCov"></div>';
  loadCoverage();
}
// Подвкладка «Гео»: продажи по регионам контрагентов (из адресов сделок Б24)
var PROD_GEO=null, PROD_GEO_LOADED=false;
var GEO_SORT=(function(){ try{ var v=localStorage.getItem('geo_sort'); if(v) return JSON.parse(v); }catch(e){} return {col:'amount',dir:-1}; })();
function renderProdGeo(){
  var pane=document.getElementById('prodPane'); if(!pane) return;
  if(PROD_GEO){ drawGeo(); } else { pane.innerHTML='<div class="muted" style="font-size:13px">Загружаю регионы…</div>'; if(!PROD_GEO_LOADED) loadGeo(false); }
}
function loadGeo(sync){
  var pane=document.getElementById('prodPane'); if(pane) pane.innerHTML='<div class="muted" style="font-size:13px">'+(sync?'Собираю адреса сделок из Битрикс24 (может занять до минуты)…':'Загружаю регионы…')+'</div>';
  var rg=periodRange();
  var url='/api/geo.php?project='+CUR.pid+'&period='+encodeURIComponent(CUR.period||'30')+'&from='+rg.from+'&to='+rg.to+(sync?'&sync=1':'');
  fetch(url,{credentials:'include'}).then(function(r){return r.json();}).then(function(d){
    PROD_GEO_LOADED=true;
    if(!d||!d.ok){ if(pane) pane.innerHTML='<div class="notice err">Ошибка: '+esc((d&&d.error)||'нет данных')+'</div>'; return; }
    if(d.linked===false){ if(pane) pane.innerHTML='<div class="muted" style="font-size:13px">Битрикс24 не подключён к этому проекту.</div>'; return; }
    PROD_GEO=d; if(PROD_SUB==='geo') drawGeo();
  }).catch(function(){ if(pane) pane.innerHTML='<div class="notice err">Ошибка сети</div>'; });
}
function drawGeo(){
  var pane=document.getElementById('prodPane'); if(!pane||!PROD_GEO) return; var d=PROD_GEO;
  var rows=d.rows||[], t=d.totals||{};
  var GT='grid-template-columns:minmax(0,2fr) 72px minmax(0,1fr) 84px';
  var h='<div class="tab-actions" style="margin:0 0 8px;display:flex;justify-content:flex-end">'+
        '<button class="btn mini" id="geoSync" type="button">Обновить регионы</button></div>';
  if(!rows.length){ h+='<div class="muted" style="font-size:13px">Нет данных за период. Нажмите «Обновить регионы», чтобы собрать адреса сделок.</div>'; pane.innerHTML=h;
    var gb0=document.getElementById('geoSync'); if(gb0) gb0.addEventListener('click',function(){ loadGeo(true); }); return; }
  var col=GEO_SORT.col, dir=GEO_SORT.dir;
  function arrow(c){ return (col===c)?(dir>0?' ▲':' ▼'):''; }
  function gval(r,c){ if(c==='region') return null; if(c==='deals') return r.deals||0; return r.amount||0; } // доля == выручка
  function gcmp(a,b){ if(col==='region') return dir*String(a.region||'').localeCompare(String(b.region||''),'ru'); return dir*((gval(a,col)||0)-(gval(b,col)||0)); }
  var sorted=rows.slice().sort(gcmp);
  h+='<div class="geo-tbl">';
  h+='<div class="geo-row geo-head" style="'+GT+'"><span class="geo-th" data-col="region">Регион'+arrow('region')+'</span><span class="geo-th" data-col="deals">Сделок'+arrow('deals')+'</span><span class="geo-th" data-col="amount">Выручка'+arrow('amount')+'</span><span class="geo-th" data-col="share">Доля'+arrow('share')+'</span></div>';
  h+='<div class="geo-row geo-total" style="'+GT+'"><span>Итого <span class="muted">('+nf(rows.length)+' регионов)</span></span>'+
     '<span>'+nf(t.deals||0)+'</span><span>'+prodRub(t.amount)+'</span><span>100%</span></div>';
  sorted.forEach(function(r){
    var share=(t.amount>0)?Math.round(r.amount/t.amount*100):0;
    h+='<div class="geo-row" style="'+GT+'"><span style="overflow:hidden;text-overflow:ellipsis;white-space:nowrap" title="'+esc(r.region)+'">'+esc(r.region)+'</span>'+
       '<span>'+nf(r.deals)+'</span><span>'+prodRub(r.amount)+'</span>'+
       '<span class="geo-share"><span class="geo-bar" style="width:'+Math.max(4,share)+'%"></span>'+share+'%</span></div>';
  });
  h+='</div>';
  pane.innerHTML=h;
  var gb=document.getElementById('geoSync'); if(gb) gb.addEventListener('click',function(){ loadGeo(true); });
  pane.querySelectorAll('.geo-th[data-col]').forEach(function(th){
    th.addEventListener('click',function(){
      var c=th.getAttribute('data-col'); var sc=(c==='share')?'amount':c; // доля сортируется как выручка
      if(GEO_SORT.col===sc){ GEO_SORT.dir=-GEO_SORT.dir; } else { GEO_SORT.col=sc; GEO_SORT.dir=(sc==='region')?1:-1; }
      try{ localStorage.setItem('geo_sort',JSON.stringify(GEO_SORT)); }catch(e){}
      drawGeo();
    });
  });
}
// Покрытие фида Директа продажами Б24: что продаётся, но не в фиде
function loadCoverage(){
  var box=document.getElementById('tovarCov'); if(!box) return;
  var rg=periodRange();
  box.innerHTML='<div class="muted" style="font-size:12.5px">Считаю покрытие фида…</div>';
  fetch('/api/feed_coverage.php?project='+CUR.pid+'&period='+encodeURIComponent(CUR.period||'90')+'&from='+rg.from+'&to='+rg.to,{credentials:'include'})
    .then(function(r){return r.json();}).then(function(d){
      if(!d||!d.ok){ box.innerHTML='<div class="muted" style="font-size:12px">Покрытие фида недоступно: '+esc((d&&d.error)||'ошибка')+'</div>'; return; }
      if(d.linked===false){ box.innerHTML='<div class="muted" style="font-size:12px">Фид Директа для проекта не задан.</div>'; return; }
      renderCoverage(d);
    }).catch(function(){ box.innerHTML=''; });
}
function renderCoverage(d){
  var box=document.getElementById('tovarCov'); if(!box) return;
  function rub(x){ return nf(Math.round(x||0))+' ₽'; }
  var cov=(d.coveragePct!=null)?d.coveragePct:null;
  var h='<div class="card" style="padding:14px 16px;margin-bottom:12px">';
  h+='<div style="display:flex;flex-wrap:wrap;gap:16px;align-items:baseline">'+
     '<div><span class="muted" style="font-size:12px">Покрытие фида</span><div style="font-size:22px;font-weight:800">'+(cov!=null?cov+'%':'—')+'</div></div>'+
     '<div class="muted" style="font-size:12.5px;line-height:1.5">доля выручки проданных товаров, представленных в товарном фиде Директа.<br>Офферов в фиде: '+nf(d.feedOffers||0)+' · покрыто '+rub(d.coveredRev)+' из '+rub(d.totalRev)+'</div></div>';
  var gaps=d.gaps||[];
  if(gaps.length){
    h+='<div style="margin-top:12px"><b style="font-size:14px">Продаётся, но нет в фиде</b> <span class="muted" style="font-size:12px">— кандидаты добавить в фид/товарную кампанию</span></div>';
    var GT='grid-template-columns:1.4fr 120px 80px 2fr';
    h+='<div class="camp-tbl" style="margin-top:6px"><div class="camp-row camp-head" style="'+GT+'"><span style="text-align:left">Семейство</span><span>Выручка</span><span>Сделок</span><span style="text-align:left">Примеры</span></div>';
    gaps.slice(0,20).forEach(function(g){
      h+='<div class="camp-row" style="'+GT+'"><span class="camp-name" style="text-align:left;font-weight:700">'+esc(g.key)+'</span>'+campCell(rub(g.amount),'')+campCell(nf(g.deals),'')+'<span style="text-align:left;font-size:12px;color:var(--ink-soft);overflow:hidden;text-overflow:ellipsis;white-space:nowrap" title="'+esc((g.items||[]).join(' · '))+'">'+esc((g.items||[]).slice(0,2).join(' · '))+'</span></div>';
    });
    h+='</div>';
  } else {
    h+='<div class="muted" style="font-size:12.5px;margin-top:10px">Все продаваемые товары так или иначе представлены в фиде.</div>';
  }
  h+='</div>';
  box.innerHTML=h;
}
// Возвращает ВИДИМЫЙ #campBox (на странице элемент может оказаться в нескольких экземплярах —
// getElementById берёт первый, иногда скрытый; пишем в тот, что реально виден пользователю).
function campBoxEl(){
  var all=document.querySelectorAll('#campBox');
  for(var i=0;i<all.length;i++){ if(all[i].offsetParent!==null) return all[i]; }
  return all.length ? all[all.length-1] : null;
}
function loadDirect(){
  var box=campBoxEl(); if(!box) return;
  box.innerHTML='<div class="muted" style="font-size:13px">Загружаю данные Директа…</div>';
  BLK_LOADED.camp=true;
  campLoadStates();
  var arch=(CAMP_STATES.indexOf('archived')>=0)?'&archived=1':'';
  var rg=periodRange();
  fetch('/api/ychannel.php?project='+CUR.pid+'&days='+periodDays()+'&from='+rg.from+'&to='+rg.to+arch,{credentials:'include'})
    .then(function(r){return r.json();})
    .then(function(d){
      if(!d.ok){ box.innerHTML='<div class="notice err">'+esc(d.error||'Ошибка')+'</div>'; return; }
      if(!d.linked){
        box.innerHTML='<div class="muted" style="font-size:13px;margin-bottom:12px">Подключите Яндекс.Директ, чтобы видеть кампании и статистику. Мы запросим доступ только на чтение — деньги не трогаем.</div>'+
          '<a class="btn btn-primary mini" href="/api/yandex/connect.php?project='+CUR.pid+'&provider=yandex_direct">Подключить Директ</a>';
        return;
      }
      if(d.error){
        var badge = d.sandbox ? '<div class="muted" style="font-size:12px;margin-bottom:6px">Режим: песочница (Sandbox)</div>' : '';
        var hint, cls='err';
        if(d.error==='reconnect'){
          cls='warn'; hint='Доступ к Директу истёк (токен Яндекса больше недействителен). Переподключите, чтобы снова видеть статистику.';
        } else if(d.error==='api_58'){
          hint = d.sandbox
            ? 'Песочница подключена, но тестовый аккаунт ещё не создан. Зайдите под тем же Яндексом на страницу песочницы Директа (direct.yandex.ru → раздел для разработчиков → «Песочница»), создайте пару тестовых кампаний — и они появятся здесь.'
            : 'Токен получен, но у приложения нет одобренного доступа к API Директа. Подайте заявку: Настройки → «Доступ к API» → «Получить доступ». После одобрения статистика появится автоматически.';
        } else if(d.error.indexOf('http_401')>=0||d.error.indexOf('http_403')>=0){
          hint = 'Токен без нужных прав. Переподключите Директ (кнопка ниже), чтобы выдать новый токен со scope direct:api.';
        } else {
          hint = 'Директ вернул ошибку: '+esc(d.error)+(d.message?(' — '+esc(d.message)):'');
        }
        box.innerHTML=badge+'<div class="notice '+cls+'" style="margin-bottom:12px">'+hint+'</div>'+
          '<a class="btn btn-primary mini" href="/api/yandex/connect.php?project='+CUR.pid+'&provider=yandex_direct">Переподключить Директ</a>';
        return;
      }
      CAMP_SERIES=d.series||[];
      try { renderDirect(d.overview); }
      catch(e){ box.innerHTML='<div class="notice err">Не удалось отрисовать рекламу: '+esc((e&&e.message)||String(e))+'</div>'; }
    })
    .catch(function(){ box.innerHTML='<div class="notice err">Ошибка сети</div>'; });
}
function moneyRu(v){ return Number(v||0).toLocaleString('ru-RU',{maximumFractionDigits:0}); }
// Дата YYYY-MM-DD → «28 августа 2026»
function fmtRuDate(s){ if(!s) return ''; var M=['января','февраля','марта','апреля','мая','июня','июля','августа','сентября','октября','ноября','декабря']; var p=String(s).split('-'); if(p.length<3) return s; return parseInt(p[2],10)+' '+M[parseInt(p[1],10)-1]+' '+p[0]; }
// Показатели графика (ключ, подпись, цвет). cr — конверсия (заявки/клики).
var CAMP_METRICS=[{k:'cost',n:'Расход',c:'#3b82f6'},{k:'impr',n:'Показы',c:'#8b5cf6'},{k:'clicks',n:'Клики',c:'#f59e0b'},{k:'conv',n:'Заявки',c:'#22c55e'},{k:'cr',n:'Конверсия',c:'#06b6d4'}];
var CAMP_CHART_ON=['cost','conv'];   // включённые линии
var CAMP_CHART_MODE='auto';          // auto|day|week|month
var CAMP_CHART_VIS=true;             // показывать ли график (запоминается на проект)
function campChartVisLoad(){ try{ CAMP_CHART_VIS=(localStorage.getItem('ads_chart_vis_'+CUR.pid)!=='0'); }catch(e){ CAMP_CHART_VIS=true; } }
function campChartVisSave(){ try{ localStorage.setItem('ads_chart_vis_'+CUR.pid, CAMP_CHART_VIS?'1':'0'); }catch(e){} }
function campChartLoad(){ try{ var s=localStorage.getItem('ads_chart_on_'+CUR.pid); if(s){ var a=JSON.parse(s); if(a&&a.length) CAMP_CHART_ON=a; } var m=localStorage.getItem('ads_chart_mode_'+CUR.pid); if(m) CAMP_CHART_MODE=m; }catch(e){} }
function campChartSave(){ try{ localStorage.setItem('ads_chart_on_'+CUR.pid, JSON.stringify(CAMP_CHART_ON)); localStorage.setItem('ads_chart_mode_'+CUR.pid, CAMP_CHART_MODE); }catch(e){} }
function campAutoMode(){ var d=periodDays(); return d<=14?'day':(d<=90?'week':'month'); }
function campEffMode(){ return CAMP_CHART_MODE==='auto'?campAutoMode():CAMP_CHART_MODE; }
// Группировка дневного ряда в дни/недели/месяцы
function campGroupSeries(series,mode){
  function pad(n){return (n<10?'0':'')+n;}
  var MON=['янв','фев','мар','апр','май','июн','июл','авг','сен','окт','ноя','дек'];
  if(mode==='day'){ return series.map(function(p){ return {label:(p.date||'').slice(5).replace('-','.'),cost:p.cost||0,impr:p.impr||0,clicks:p.clicks||0,conv:p.conv||0}; }); }
  var map={}, order=[];
  series.forEach(function(p){
    var d=new Date(p.date), key,label;
    if(mode==='week'){ var dow=(d.getDay()+6)%7; var m=new Date(d); m.setDate(d.getDate()-dow); key=m.toISOString().slice(0,10); label=pad(m.getDate())+'.'+pad(m.getMonth()+1); }
    else { key=d.getFullYear()+'-'+pad(d.getMonth()+1); label=MON[d.getMonth()]+' '+String(d.getFullYear()).slice(2); }
    if(!map[key]){ map[key]={label:label,cost:0,impr:0,clicks:0,conv:0}; order.push(key); }
    map[key].cost+=p.cost||0; map[key].impr+=p.impr||0; map[key].clicks+=p.clicks||0; map[key].conv+=p.conv||0;
  });
  return order.map(function(k){ return map[k]; });
}
var CAMP_CHART_GEO=null; // геометрия для тултипа
// Формат значения показателя
function campFmt(k,v){ if(k==='cost') return moneyRu(v)+'₽'; if(k==='cr') return (Math.round(v*10)/10)+'%'; return moneyRu(v); }
// «Красивый» потолок оси
function campNice(m){ if(m<=0) return 1; var p=Math.pow(10,Math.floor(Math.log10(m))); var f=m/p; var s=f<=1?1:f<=2?2:f<=5?5:10; return s*p; }
// Сглаженный путь (Catmull-Rom → кубические Безье)
function campSmooth(pts){
  if(pts.length<3) return 'M'+pts.map(function(p){return p[0]+','+p[1];}).join(' L');
  var d='M'+pts[0][0]+','+pts[0][1];
  for(var i=0;i<pts.length-1;i++){
    var p0=pts[i-1]||pts[i], p1=pts[i], p2=pts[i+1], p3=pts[i+2]||p2;
    var c1x=p1[0]+(p2[0]-p0[0])/6, c1y=p1[1]+(p2[1]-p0[1])/6;
    var c2x=p2[0]-(p3[0]-p1[0])/6, c2y=p2[1]-(p3[1]-p1[1])/6;
    d+=' C'+c1x.toFixed(1)+','+c1y.toFixed(1)+' '+c2x.toFixed(1)+','+c2y.toFixed(1)+' '+p2[0]+','+p2[1];
  }
  return d;
}
// Внутренность графика. Один показатель → ось в реальных значениях (авто-масштаб),
// несколько → нормировка каждой линии к своему максимуму (ось 0–100%). Линии сглажены.
function campChartInner(){
  var raw=CAMP_SERIES||[];
  var mode=campEffMode();
  var data=campGroupSeries(raw,mode);
  // Не скрываем график: если точек мало — берём более мелкую группировку (дни)
  if(data.length<2 && raw.length>=2){ mode='day'; data=campGroupSeries(raw,'day'); }
  // Совсем нет данных — рисуем пустой каркас с подписью (график всё равно виден)
  if(!data.length){ data=[{label:'—',cost:0,impr:0,clicks:0,conv:0},{label:'—',cost:0,impr:0,clicks:0,conv:0}]; }
  data.forEach(function(p){ p.cr=p.clicks?(p.conv/p.clicks*100):0; });
  var n=data.length;
  var enabled=CAMP_METRICS.filter(function(mt){ return CAMP_CHART_ON.indexOf(mt.k)>=0; });
  if(!enabled.length){ enabled=CAMP_METRICS.filter(function(mt){ return mt.k==='clicks'; }); } // по умолчанию — клики
  var single=(enabled.length===1)?enabled[0]:null;
  var W=720,H=200,padL=(single?54:40),padR=14,padT=14,padB=30, iw=W-padL-padR, ih=H-padT-padB;
  function x(i){ return padL + (n===1?iw/2:iw*i/(n-1)); }
  function yAbs(v,mx){ return padT + ih - ih*(mx?v/mx:0); }
  var grid='', axMax=1;
  if(single){ var m0=0; data.forEach(function(p){ m0=Math.max(m0,p[single.k]||0); }); axMax=campNice(m0);
    [0,0.5,1].forEach(function(f){ var val=axMax*f, yy=yAbs(val,axMax).toFixed(1);
      grid+='<line x1="'+padL+'" y1="'+yy+'" x2="'+(W-padR)+'" y2="'+yy+'" stroke="var(--line)" stroke-opacity="'+(f===0?0.9:0.35)+'"/>'+
            '<text x="'+(padL-6)+'" y="'+(yAbs(val,axMax)+3.5)+'" class="pc-ax" text-anchor="end">'+campFmt(single.k,val)+'</text>'; });
  } else {
    [0,0.5,1].forEach(function(f){ var yy=(padT+ih-ih*f).toFixed(1);
      grid+='<line x1="'+padL+'" y1="'+yy+'" x2="'+(W-padR)+'" y2="'+yy+'" stroke="var(--line)" stroke-opacity="'+(f===0?0.9:0.35)+'"/>'+
            '<text x="'+(padL-6)+'" y="'+(padT+ih-ih*f+3.5)+'" class="pc-ax" text-anchor="end">'+(f*100)+'%</text>'; });
  }
  var body='';
  enabled.forEach(function(mt){
    var mx=0; data.forEach(function(p){ mx=Math.max(mx,p[mt.k]||0); }); if(mx<=0) mx=1;
    var denom=single?axMax:mx;
    var pts=data.map(function(p,i){ return [ +x(i).toFixed(1), +yAbs(p[mt.k]||0,denom).toFixed(1) ]; });
    if(single){ // область под линией
      var area='M'+pts[0][0]+','+yAbs(0,1).toFixed(1)+' '+campSmooth(pts).slice(1)+' L'+pts[n-1][0]+','+yAbs(0,1).toFixed(1)+' Z';
      body+='<path d="'+area+'" fill="'+mt.c+'" fill-opacity="0.10" stroke="none"/>';
    }
    body+='<path d="'+campSmooth(pts)+'" fill="none" stroke="'+mt.c+'" stroke-width="2.4" stroke-linejoin="round" stroke-linecap="round"/>';
    if(n<=31){ body+=pts.map(function(p){ return '<circle cx="'+p[0]+'" cy="'+p[1]+'" r="2.4" fill="'+mt.c+'"/>'; }).join(''); }
  });
  var step=Math.max(1,Math.ceil(n/8)), xlab='';
  for(var i=0;i<n;i+=step){ var anc=(i===0)?'start':((i>=n-step)?'end':'middle'); xlab+='<text x="'+x(i).toFixed(1)+'" y="'+(H-8)+'" class="pc-ax" text-anchor="'+anc+'">'+esc(data[i].label)+'</text>'; }
  // Невидимая вертикаль под курсор + маркер
  var hover='<line id="campHoverLine" x1="0" y1="'+padT+'" x2="0" y2="'+(padT+ih)+'" stroke="var(--ink-soft)" stroke-opacity="0.35" style="display:none"/>';
  // Сохраняем геометрию для тултипа
  CAMP_CHART_GEO={data:data, xs:data.map(function(p,i){return x(i);}), W:W,H:H,padT:padT,ih:ih, enabled:enabled.map(function(m){return m.k;})};
  var chips=CAMP_METRICS.map(function(mt){ var on=CAMP_CHART_ON.indexOf(mt.k)>=0;
    return '<button type="button" class="camp-chip'+(on?'':' off')+'" data-k="'+mt.k+'"><i style="background:'+mt.c+'"></i>'+mt.n+'</button>'; }).join('');
  var modeLbl={day:'по дням',week:'по неделям',month:'по месяцам'}[mode];
  var note=single?('Ось — реальные значения: '+esc(single.n)+'.'):'Несколько показателей: каждая линия нормирована к своему максимуму (ось 0–100%).';
  return '<div class="pos-chart" style="position:relative">'+
    '<div class="pc-legend" style="justify-content:space-between"><div class="camp-chips">'+chips+'</div>'+
      '<button type="button" class="btn btn-ghost mini" id="campModeBtn" title="Группировка">'+modeLbl+(CAMP_CHART_MODE==='auto'?' (авто)':'')+'</button></div>'+
    '<svg id="campSvg" viewBox="0 0 '+W+' '+H+'" width="100%" preserveAspectRatio="xMidYMid meet" style="overflow:visible">'+
      '<defs><clipPath id="campClip"><rect x="'+padL+'" y="'+(padT-2)+'" width="'+iw+'" height="'+(ih+2)+'"/></clipPath></defs>'+
      grid+hover+'<g clip-path="url(#campClip)">'+body+'</g>'+xlab+'</svg>'+
    '<div id="campTip" class="camp-tip" style="display:none"></div>'+
    '<div class="muted" style="font-size:11px;margin-top:2px">'+note+'</div></div>';
}
// Перерисовка графика и навешивание кликов на чипы/режим
function campRenderChart(){ var w=document.getElementById('campChartWrap'); if(!w) return; w.innerHTML=campChartInner(); wireAdsChart(); }
function wireAdsChart(){
  var w=document.getElementById('campChartWrap'); if(!w) return;
  w.querySelectorAll('.camp-chip').forEach(function(ch){ ch.addEventListener('click',function(){
    var k=ch.getAttribute('data-k'), i=CAMP_CHART_ON.indexOf(k);
    if(i>=0){ CAMP_CHART_ON.splice(i,1); } else CAMP_CHART_ON.push(k); // можно снять все — тогда график по кликам
    campChartSave(); campRenderChart();
  }); });
  var mb=document.getElementById('campModeBtn'); if(mb) mb.addEventListener('click',function(){
    var seq=['auto','day','week','month']; CAMP_CHART_MODE=seq[(seq.indexOf(CAMP_CHART_MODE)+1)%seq.length];
    campChartSave(); campRenderChart();
  });
  // Тултип при наведении на график
  var svg=document.getElementById('campSvg'), tip=document.getElementById('campTip'), vline=document.getElementById('campHoverLine');
  if(svg && tip && CAMP_CHART_GEO){
    var G=CAMP_CHART_GEO;
    var move=function(ev){
      var r=svg.getBoundingClientRect(); var sx=(ev.clientX-r.left)/r.width*G.W;
      // ближайшая точка
      var bi=0,bd=1e9; for(var i=0;i<G.xs.length;i++){ var d=Math.abs(G.xs[i]-sx); if(d<bd){bd=d;bi=i;} }
      var p=G.data[bi];
      var rows=G.enabled.map(function(k){ var mt=CAMP_METRICS.filter(function(m){return m.k===k;})[0];
        return '<div class="camp-tip-r"><i style="background:'+mt.c+'"></i>'+mt.n+': <b>'+campFmt(k,p[k]||0)+'</b></div>'; }).join('');
      tip.innerHTML='<div class="camp-tip-h">'+esc(p.label)+'</div>'+rows;
      tip.style.display='block';
      // позиция тултипа относительно wrap
      var px=G.xs[bi]/G.W*r.width; var left=Math.min(Math.max(px, 8), r.width-8);
      tip.style.left=left+'px'; tip.style.top='30px';
      if(vline){ vline.setAttribute('x1',G.xs[bi]); vline.setAttribute('x2',G.xs[bi]); vline.style.display='block'; }
    };
    svg.addEventListener('mousemove',move);
    svg.addEventListener('mouseleave',function(){ tip.style.display='none'; if(vline) vline.style.display='none'; });
  }
}
function renderDirect(ov){
  var box=campBoxEl(); if(!box) return;
  // Защита от пустого/неполного ответа API — вместо пустоты показываем понятное сообщение.
  if(!ov || typeof ov!=='object'){ box.innerHTML='<div class="muted" style="font-size:13px">Нет данных по рекламе (пустой ответ API).</div>'; return; }
  if(!ov.items) ov.items=[];
  // Имя подключённого аккаунта Директа показываем в модалке «Настройки проекта».
  try{ var sda=document.querySelector('.set-direct-acc'); if(sda){ var _at = ov.account ? (' · '+ov.account) : ''; if(ov.balance!=null){ _at += ' ('+moneyRu(Math.round(ov.balance))+' ₽'+(ov.balanceDays!=null?(', ~'+ov.balanceDays+' дн.'):'')+')'; } sda.textContent=_at; } }catch(e){}
  CAMP_OV=ov;
  campLoadStates(); campChartLoad(); campChartVisLoad();
  var t=ov.totals||{};
  // Шапка блока: слева аккаунт/период, справа настройки + кнопка «Обновить»
  var onChk=CAMP_STATES.indexOf('on')>=0?' checked':'', stChk=CAMP_STATES.indexOf('stopped')>=0?' checked':'';
  // Аккаунт и ссылки «сменить/отключить» перенесены в модалку «Настройки проекта» (строка Директа).
  // Период убран из блока — он задаётся верхним фильтром. Оставляем место под предупреждение.
  // Баланс счёта и примерная оценка «на сколько ещё хватит» при текущем расходе
  var balHtml = (ov.balance!=null)
    ? ('Баланс аккаунта: <b>'+moneyRu(Math.round(ov.balance))+' ₽</b>'+(ov.balanceDays!=null?(' <span style="opacity:.75">(хватит ~'+ov.balanceDays+' дн. при текущем расходе)</span>'):''))
    : '';
  var h='<div class="camp-top"><div class="camp-note muted" style="font-size:12.5px">'+
    balHtml+
    (ov.statsError?(balHtml?'<br>':'')+'<span style="color:var(--warn)">статистика недоступна ('+esc(ov.statsError)+')</span>':'')+'</div>'+
    '<div class="camp-actions">'+
      '<div class="an-dd" id="campSetDD"><button type="button" class="btn btn-ghost mini an-dd-btn" id="campSetBtn" title="Какие кампании показывать">Статусы ▾</button>'+
        '<div class="an-dd-menu" id="campSetMenu" style="display:none">'+
          '<label class="an-dd-item"><input type="checkbox" value="on"'+onChk+'> Активные</label>'+
          '<label class="an-dd-item"><input type="checkbox" value="stopped"'+stChk+'> Остановленные</label>'+
          '<label class="an-dd-item"><input type="checkbox" value="archived"'+(CAMP_STATES.indexOf('archived')>=0?' checked':'')+'> Архивные</label>'+
          '<label class="an-dd-item" style="border-top:1px solid var(--line);margin-top:4px;padding-top:6px"><input type="checkbox" id="campHideEmpty"'+(CAMP_HIDE_EMPTY?' checked':'')+'> Скрыть без данных</label>'+
          '<div class="muted" style="font-size:11px;padding:4px 6px">Применяется к таблице статистики</div>'+
        '</div></div>'+
      '<div class="an-dd" id="campAccDD"><button type="button" class="btn btn-ghost mini an-dd-btn" id="campAccBtn" title="Выбрать аккаунт Директа (для аккаунтов организации/eLama через Client-Login)">Аккаунт ▾</button>'+
        '<div class="an-dd-menu" id="campAccMenu" style="display:none;min-width:240px"><div class="muted" style="font-size:11px;padding:6px">Загрузка…</div></div></div>'+
      '<button class="btn btn-ghost mini" id="campRefresh" type="button" title="Обновить данные и собрать историю">Обновить</button>'+
    '</div></div>';
  // Виджеты KPI убраны — итоги есть в строке «Итого» таблицы.
  // График пока отключён — нужен только аудит-обзор (результат и ключевые параметры).
  if(!ov.items.length){ h+='<div class="muted" style="font-size:13px;margin-top:12px">Кампаний не найдено'+(ov.account?(' в аккаунте <b>'+esc(ov.account)+'</b>.'):'.')+' Если ваши кампании в другом аккаунте Яндекса — переподключите Директ под нужным логином (кнопка ниже).</div>'+
    '<a class="btn btn-ghost mini" style="margin-top:10px" href="/api/yandex/connect.php?project='+CUR.pid+'&provider=yandex_direct">Переподключить Директ</a>'; box.innerHTML=h; wireAdsCollect(); campWireAccount();
    return; }
  // Таблица кампаний (сортируемая, со сравнением с прошлым периодом)
  h+='<div id="campTblWrap">'+campTableHtml(ov.items)+'</div><div id="campDetail" style="margin-top:14px"></div>';
  box.innerHTML=h;
  // «Отключить Директ» в шапке блока (сменить аккаунт — обычная ссылка на connect.php)
  var dul=box.querySelector('.unlink[data-prov="yandex_direct"]');
  if(dul) dul.addEventListener('click',function(e){ e.preventDefault();
    if(!confirm('Отключить Директ от проекта? Токен и привязка удалятся, данные аудитов не затронутся.')) return;
    fetch('/api/yandex/disconnect.php',{method:'POST',headers:{'Content-Type':'application/json'},credentials:'include',
      body:JSON.stringify({project:CUR.pid,provider:'yandex_direct'})})
      .then(function(r){return r.json();}).then(function(){ loadDirect(); });
  });
  wireAdsTable();
  wireAdsCollect();
  campWireSettings();
  campWireAccount();
}
// Выбор аккаунта Директа: свой (по токену) или клиентский аккаунт организации/агентства (Client-Login).
// Нужно для аккаунтов eLama: OAuth идёт под представителем (porg-...), а данные берутся по логину клиента (e-...).
function campWireAccount(){
  var btn=document.getElementById('campAccBtn'), menu=document.getElementById('campAccMenu'); if(!btn||!menu) return;
  var loaded=false;
  btn.addEventListener('click',function(e){ e.stopPropagation();
    var vis=menu.style.display!=='none';
    document.querySelectorAll('.an-dd-menu').forEach(function(m){ m.style.display='none'; });
    menu.style.display=vis?'none':'block';
    if(!vis && !loaded){ loaded=true; campLoadAccList(menu); }
  });
  menu.addEventListener('click',function(e){ e.stopPropagation(); });
  document.addEventListener('click',function(){ menu.style.display='none'; });
}
function campLoadAccList(menu){
  fetch('/api/ychannel.php?project='+CUR.pid+'&accounts=1',{credentials:'include'})
    .then(function(r){return r.json();}).then(function(d){
      if(!d||!d.ok){ menu.innerHTML='<div class="muted" style="font-size:11px;padding:6px">Не удалось загрузить аккаунты</div>'; return; }
      var acc=d.accounts||[], cur=d.current||'';
      var selfs=acc.filter(function(a){ return a.self; });
      var clients=acc.filter(function(a){ return !a.self; });
      var selfTxt=selfs.length?(' — '+selfs.map(function(a){return esc(a.login);}).join(', ')):'';
      var html='<label class="an-dd-item"><input type="radio" name="dacc" value=""'+(cur===''?' checked':'')+'> Свой аккаунт (по токену)'+selfTxt+'</label>';
      clients.forEach(function(a){
        html+='<label class="an-dd-item"><input type="radio" name="dacc" value="'+esc(a.login)+'"'+(cur===a.login?' checked':'')+'> '+esc(a.login)+' <span class="muted" style="font-size:11px">клиент</span></label>';
      });
      if(!clients.length){ html+='<div class="muted" style="font-size:11px;padding:6px;border-top:1px solid var(--line);margin-top:4px">Список клиентов недоступен'+(d.agencyError?(' ('+esc(d.agencyError)+')'):'')+'. Это нормально для аккаунтов eLama/организации — укажите логин клиента вручную ниже.</div>'; }
      // Ручной ввод логина клиента: для аккаунтов eLama (e-...) и организаций (porg-...),
      // которые не перечисляются через agencyclients. Проверяем доступ и сохраняем.
      var manualVal = (cur && !clients.some(function(a){return a.login===cur;})) ? cur : '';
      html+='<div style="border-top:1px solid var(--line);margin-top:4px;padding:6px">'+
        '<div class="muted" style="font-size:11px;margin-bottom:4px">Логин аккаунта Директа (напр. porg-xxxxxx), если им управляете как представитель:</div>'+
        '<div style="display:flex;gap:6px"><input id="campAccManual" type="text" value="'+esc(manualVal)+'" placeholder="e-XXXXXXXX" style="flex:1;min-width:0;padding:5px 7px;border:1px solid var(--line);border-radius:6px;font-size:12px;background:var(--card);color:inherit">'+
        '<button id="campAccApply" class="btn btn-primary mini" type="button">Проверить</button></div>'+
        '<div id="campAccMsg" class="muted" style="font-size:11px;margin-top:5px"></div></div>';
      menu.innerHTML=html;
      menu.querySelectorAll('input[name=dacc]').forEach(function(inp){ inp.addEventListener('change',function(){ campSaveAccount(inp.value); }); });
      var ap=document.getElementById('campAccApply'); if(ap) ap.addEventListener('click',campProbeAccount);
      var mi=document.getElementById('campAccManual'); if(mi) mi.addEventListener('keydown',function(e){ if(e.key==='Enter'){ e.preventDefault(); campProbeAccount(); } });
    }).catch(function(){ menu.innerHTML='<div class="muted" style="font-size:11px;padding:6px">Ошибка сети</div>'; });
}
// Проверить доступ к введённому логину клиента и, если API пускает, сохранить его для проекта.
function campProbeAccount(){
  var inp=document.getElementById('campAccManual'), msg=document.getElementById('campAccMsg'), btn=document.getElementById('campAccApply');
  if(!inp) return;
  var login=inp.value.trim();
  if(!login){ if(msg){ msg.style.color=''; msg.textContent='Впишите логин клиента'; } return; }
  if(msg){ msg.style.color=''; msg.textContent='Проверяю доступ…'; } if(btn) btn.disabled=true;
  fetch('/api/ychannel.php?project='+CUR.pid+'&probe='+encodeURIComponent(login),{credentials:'include'})
    .then(function(r){return r.json();}).then(function(d){
      if(btn) btn.disabled=false;
      if(d&&d.ok){ if(msg){ msg.style.color='var(--good,#3bbd6a)'; msg.textContent='Доступ есть: '+(d.login||login)+(d.currency?(' · '+d.currency):'')+'. Сохраняю…'; } campSaveAccount(d.login||login); }
      else { var e=d?((d.error||'')+(d.message?(' — '+d.message):'')):'ошибка';
        var hint = (d&&d.error&&(d.error==='api_58'||d.error==='api_54')) ? ' Токен otchetimtera не имеет доступа к этому аккаунту по API. Нужно, чтобы в eLama/организации включили API-доступ к аккаунту для вашего Яндекс ID.' : '';
        if(msg){ msg.style.color='#e5484d'; msg.textContent='Нет доступа: '+e+'.'+hint; } }
    }).catch(function(){ if(btn) btn.disabled=false; if(msg){ msg.style.color='#e5484d'; msg.textContent='Ошибка сети'; } });
}
function campSaveAccount(login){
  fetch('/api/ychannel.php',{method:'POST',headers:{'Content-Type':'application/json'},credentials:'include',
    body:JSON.stringify({project:CUR.pid,action:'set_account',login:login})})
    .then(function(r){return r.json();}).then(function(){ var m=document.getElementById('campAccMenu'); if(m) m.style.display='none'; loadDirect(); });
}
// Меню выбора статусов кампаний (активные/остановленные)
function campWireSettings(){
  var btn=document.getElementById('campSetBtn'), menu=document.getElementById('campSetMenu'); if(!btn||!menu) return;
  btn.addEventListener('click',function(e){ e.stopPropagation(); menu.style.display=(menu.style.display==='none'?'block':'none'); });
  document.addEventListener('click',function(){ menu.style.display='none'; });
  menu.addEventListener('click',function(e){ e.stopPropagation(); });
  menu.querySelectorAll('input[type=checkbox]').forEach(function(ch){ ch.addEventListener('change',function(){
    var he=document.getElementById('campHideEmpty'); CAMP_HIDE_EMPTY=!!(he&&he.checked);
    var sel=Array.prototype.map.call(menu.querySelectorAll('input:checked'),function(c){return c.value;})
      .filter(function(v){ return v==='on'||v==='stopped'||v==='archived'; });
    if(!sel.length) sel=['on','stopped']; // не даём выбрать пусто
    var hadArch=(CAMP_STATES.indexOf('archived')>=0), nowArch=(sel.indexOf('archived')>=0);
    CAMP_STATES=sel; campSaveStates();
    // Архивные тянутся отдельным запросом к серверу — если их включили/выключили, перезагружаем данные
    if(hadArch!==nowArch) loadDirect(); else renderDirect(CAMP_OV);
  }); });
}
// Заголовки таблицы: ключ сортировки → подпись
var CAMP_COLS=[['name','Кампания'],['cost','Расход'],['impressions','Показы'],['clicks','Клики'],['ctr','CTR'],['cpc','CPC'],['conversions','Заявки'],['cr','CR'],['cpa','CPA'],['bounce','Отказы']];
// Выбранные статусы кампаний для отображения/анализа: 'on' — активные, 'stopped' — остановленные
var CAMP_STATES=['on','stopped'], CAMP_HIDE_EMPTY=false;
function campLoadStates(){ try{ var v=localStorage.getItem('ads_states_'+CUR.pid); if(v){ var a=JSON.parse(v); if(a&&a.length) CAMP_STATES=a; } CAMP_HIDE_EMPTY=localStorage.getItem('ads_hide_empty_'+CUR.pid)==='1'; }catch(e){} }
function campSaveStates(){ try{ localStorage.setItem('ads_states_'+CUR.pid, JSON.stringify(CAMP_STATES)); localStorage.setItem('ads_hide_empty_'+CUR.pid, CAMP_HIDE_EMPTY?'1':'0'); }catch(e){} }
// Категория статуса кампании: активная (ON) или остановленная (всё остальное, кроме архива)
function campStateCat(state){ return state==='ON'?'on':(state==='ARCHIVED'?'archived':'stopped'); }
function campVisibleItems(items){ return (items||[]).filter(function(c){
  if(CAMP_STATES.indexOf(campStateCat(c.state))<0) return false;
  if(CAMP_HIDE_EMPTY && !(+c.cost||0) && !(+c.impressions||0) && !(+c.clicks||0)) return false; // без данных
  return true;
}); }
// Статус кампании как в Директе: тип иконки + цвет + подпись (наведение — подсказка).
function campStatusInfo(c){
  var s=c.state||'', st=c.status||'';
  if(s==='ARCHIVED') return {t:'В архиве',c:'#9aa0a6',k:'archive'};
  if(st==='DRAFT') return {t:'Черновик',c:'#9aa0a6',k:'draft'};
  if(st==='MODERATION') return {t:'На модерации',c:'#e0a400',k:'clock'};
  if(st==='REJECTED') return {t:'Отклонена',c:'#d05050',k:'reject'};
  if(s==='SUSPENDED'||s==='OFF') return {t:'Остановлена',c:'#c0824a',k:'pause'};
  if(s==='ENDED') return {t:'Завершена',c:'#9aa0a6',k:'stop'};
  if(s==='ON') return {t:'Идут показы',c:'#22a565',k:'play'};
  return {t:(st||s||'—'),c:'#9aa0a6',k:'stop'};
}
// SVG-иконка статуса (12x12), красится в si.c
function campStatusIcon(si){
  var C=si.c, g;
  switch(si.k){
    case 'play':   g='<path d="M3 2.5 L9.5 6 L3 9.5 Z" fill="'+C+'"/>'; break;
    case 'pause':  g='<rect x="3" y="2.5" width="2.2" height="7" rx=".5" fill="'+C+'"/><rect x="6.8" y="2.5" width="2.2" height="7" rx=".5" fill="'+C+'"/>'; break;
    case 'clock':  g='<circle cx="6" cy="6" r="4.3" fill="none" stroke="'+C+'" stroke-width="1.3"/><path d="M6 3.6 V6 L7.8 7.1" fill="none" stroke="'+C+'" stroke-width="1.3" stroke-linecap="round"/>'; break;
    case 'reject': g='<circle cx="6" cy="6" r="4.6" fill="'+C+'"/><path d="M4.3 4.3 L7.7 7.7 M7.7 4.3 L4.3 7.7" stroke="#fff" stroke-width="1.3" stroke-linecap="round"/>'; break;
    case 'archive':g='<rect x="1.4" y="2.2" width="9.2" height="2.3" rx=".6" fill="'+C+'"/><rect x="2.2" y="4.6" width="7.6" height="4.8" rx="1" fill="'+C+'"/><rect x="4.6" y="6.1" width="2.8" height="1" rx=".5" fill="#fff"/>'; break;
    case 'draft':  g='<path d="M8.4 2 L10 3.6 L4.6 9 L2.8 9.4 L3.2 7.6 Z" fill="'+C+'"/>'; break;
    default:       g='<rect x="2.6" y="2.6" width="6.8" height="6.8" rx="1.4" fill="'+C+'"/>'; // stop
  }
  return '<span class="camp-st" title="'+esc(si.t)+'"><svg viewBox="0 0 12 12" width="12" height="12">'+g+'</svg></span>';
}
// HTML таблицы кампаний с учётом сортировки и фильтра статусов
function campTableHtml(items){
  var arr=campVisibleItems(items);
  if(CAMP_SORT){
    var k=CAMP_SORT.col, dir=CAMP_SORT.dir;
    var crv=function(x){ return x.clicks?((x.conversions||0)/x.clicks*100):0; };
    arr.sort(function(a,b){
      if(k==='name'){ return dir*String(a.name||'').localeCompare(String(b.name||''),'ru'); }
      var va=(k==='cr')?crv(a):a[k], vb=(k==='cr')?crv(b):b[k];
      va=(va==null?-1:+va); vb=(vb==null?-1:+vb);
      return dir*(va-vb);
    });
  } else {
    // По умолчанию: сначала запущенные (идут показы), затем остановленные, затем прочие;
    // внутри группы — по убыванию расхода.
    var srank=function(c){ return c.state==='ON'?0:((c.state==='SUSPENDED'||c.state==='OFF')?1:2); };
    arr.sort(function(a,b){ var ra=srank(a),rb=srank(b); if(ra!==rb) return ra-rb; return (+b.cost||0)-(+a.cost||0); });
  }
  function th(col,lbl){
    var a=(CAMP_SORT&&CAMP_SORT.col===col)?(CAMP_SORT.dir>0?' ▲':' ▼'):'';
    var al=(col==='name')?' style="text-align:left"':'';
    return '<span class="camp-th" data-col="'+col+'"'+al+'>'+lbl+a+'</span>';
  }
  var hasRev=!!(CAMP_OV&&CAMP_OV.hasRevenue); // показываем «Доход» только при ecommerce
  var COLS=CAMP_COLS.concat(hasRev?[['revenue','Доход']]:[]);
  var head='<div class="camp-row camp-head">'+COLS.map(function(c){return th(c[0],c[1]);}).join('')+'</div>';
  // Итоговая строка по видимым кампаниям — первой
  var T={cost:0,impr:0,clicks:0,conv:0,rev:0,bounced:0};
  arr.forEach(function(c){ T.cost+=(+c.cost||0); T.impr+=(+c.impressions||0); T.clicks+=(+c.clicks||0); T.conv+=(+c.conversions||0); T.rev+=(+c.revenue||0); T.bounced+=((+c.clicks||0)*(+c.bounce||0)/100); });
  var tctr=T.impr?(T.clicks/T.impr*100):0, tcpc=T.clicks?(T.cost/T.clicks):0, tcr=T.clicks?(T.conv/T.clicks*100):0, tcpa=T.conv?(T.cost/T.conv):null, tbr=T.clicks?(T.bounced/T.clicks*100):null;
  var totalRow='<div class="camp-row camp-total"><span class="camp-name" style="text-align:left">Итого <span class="muted">('+arr.length+')</span></span>'+
     campCell(moneyRu(T.cost)+'₽','')+campCell(moneyRu(T.impr),'')+campCell(moneyRu(T.clicks),'')+
     campCell(tctr.toFixed(2)+'%','')+campCell(tcpc.toFixed(2)+'₽','')+campCell(moneyRu(T.conv),'')+
     campCell(tcr.toFixed(1)+'%','')+campCell(tcpa!=null?(moneyRu(tcpa)+'₽'):'—','')+
     campCell(tbr!=null?(tbr.toFixed(1)+'%'):'—','')+
     (hasRev?campCell(moneyRu(Math.round(T.rev))+'₽',''):'')+'</div>';
  var rows=arr.map(function(c){
    var p=c.prev||{};
    var cr=c.clicks?((c.conversions||0)/c.clicks*100):null;
    var crP=p.clicks?((p.conversions||0)/p.clicks*100):null;
    var si=campStatusInfo(c);
    return '<div class="camp-row camp-crow" data-cid="'+esc(c.id)+'" data-cname="'+esc(c.name)+'" style="cursor:pointer">'+
       '<span class="camp-name" style="text-align:left" title="'+esc(c.name)+'">▸ '+campStatusIcon(si)+' '+esc(c.name)+'</span>'+
       campCell(moneyRu(c.cost)+'₽',campPct(c.cost,p.cost,null))+
       campCell(moneyRu(c.impressions),'')+
       campCell(moneyRu(c.clicks),campPct(c.clicks,p.clicks,true))+
       campCell((c.ctr||0)+'%','')+
       campCell((c.cpc||0)+'₽','')+
       campCell(moneyRu(c.conversions),campPct(c.conversions,p.conversions,true))+
       campCell(cr!=null?(cr.toFixed(1)+'%'):'—',(crP!=null&&cr!=null)?campPct(cr,crP,true):'')+
       campCell(c.cpa!=null?(moneyRu(c.cpa)+'₽'):'—','')+
       campCell(c.bounce!=null?(c.bounce.toFixed(1)+'%'):'—',(p.bounce!=null&&c.bounce!=null)?campPct(c.bounce,p.bounce,false):'')+
       (hasRev?campCell((+c.revenue)?moneyRu(Math.round(c.revenue))+'₽':'—',''):'')+'</div>';
  }).join('');
  return '<div class="camp-tbl'+(hasRev?' camp-rev':'')+'">'+head+totalRow+rows+'</div>';
}
// Ячейка с показателем: значение сверху, динамика снизу (пустая строка резервируется — всё на одной линии)
function campCell(val,delta){ return '<span class="camp-cell"><span class="cv">'+val+'</span><span class="cd">'+(delta||'')+'</span></span>'; }
// Навешиваем клики: сортировка по заголовкам + открытие кампании
function wireAdsTable(){
  var wrap=document.getElementById('campTblWrap'); if(!wrap) return;
  wrap.querySelectorAll('.camp-th').forEach(function(thEl){ thEl.addEventListener('click',function(){
    var col=thEl.getAttribute('data-col');
    if(CAMP_SORT && CAMP_SORT.col===col){ CAMP_SORT.dir=-CAMP_SORT.dir; }
    else { CAMP_SORT={col:col, dir:(col==='name'?1:-1)}; } // числа — сначала по убыванию, имя — по возрастанию
    wrap.innerHTML=campTableHtml((CAMP_OV&&CAMP_OV.items)||[]);
    wireAdsTable();
  }); });
  wrap.querySelectorAll('.camp-crow').forEach(function(row){ row.addEventListener('click',function(e){
    toggleCampaign(row); // раскрыть/свернуть группы и объявления (статистика)
  }); });
}
// Кнопка «Обновить историю» — разовый сбор за 30 дней (иначе история копится кроном)
function wireAdsCollect(){
  var cb=document.getElementById('campRefresh'); if(!cb) return;
  cb.addEventListener('click',function(){
    cb.disabled=true; cb.textContent='Обновляю…';
    // Собираем историю за месяц, затем перезагружаем весь блок (свежие цифры + график)
    fetch('/api/ychannel.php',{method:'POST',headers:{'Content-Type':'application/json'},credentials:'include',
      body:JSON.stringify({project:CUR.pid,action:'collect'})})
      .then(function(r){return r.json();})
      .then(function(d){
        if(!d.ok){ cb.disabled=false; cb.textContent='Обновить'; alert('Не удалось обновить: '+(d.error||'')+(d.message?(' — '+d.message):'')); return; }
        CAMP_DETAIL={}; CAMP_DETAIL_ERR={}; // сбрасываем кэш групп/объявлений — раскроются свежими
        loadDirect(); // перечитает обзор и историю
      })
      .catch(function(){ cb.disabled=false; cb.textContent='Обновить'; alert('Ошибка сети при обновлении'); });
  });
}
// ── Инлайновое раскрытие кампании: группы и объявления прямо в таблице ──
var CAMP_DETAIL={}, CAMP_DETAIL_ERR={}; // кэш деталей и ошибок статистики по cid
function campCaret(el,ch){ var n=el.querySelector('.camp-name'); if(n) n.innerHTML=n.innerHTML.replace(/^[▸▾]/,ch); }
// 8 ячеек статистики (расход,показы,клики,CTR,CPC,заявки,CR,CPA) для строк групп/объявлений
function statCells(s){ s=s||{}; var cr=s.clicks?((s.conv||0)/s.clicks*100):null;
  var hasRev=!!(CAMP_OV&&CAMP_OV.hasRevenue); // доход есть только на уровне кампании — у групп/объявлений прочерк
  return campCell(moneyRu(s.cost||0)+'₽','')+campCell(moneyRu(s.impr||0),'')+campCell(moneyRu(s.clicks||0),'')+campCell((s.ctr||0)+'%','')+campCell((s.cpc||0)+'₽','')+campCell(s.conv!=null?moneyRu(s.conv):'—','')+campCell(cr!=null?(cr.toFixed(1)+'%'):'—','')+campCell(s.cpa!=null?(moneyRu(s.cpa)+'₽'):'—','')+campCell('—','')+(hasRev?campCell('—',''):''); }
// Удалить все вставленные под кампанию строки (группы/объявления/тулбар)
function collapseCampaign(cid){
  document.querySelectorAll('.camp-child[data-parent="'+cssEsc(cid)+'"]').forEach(function(el){ el.remove(); });
}
function cssEsc(s){ return String(s).replace(/"/g,'\\"'); }
function toggleCampaign(row){
  var cid=row.getAttribute('data-cid'), cname=row.getAttribute('data-cname');
  if(row.classList.contains('exp')){ row.classList.remove('exp'); campCaret(row,'▸'); collapseCampaign(cid); return; }
  row.classList.add('exp'); campCaret(row,'▾');
  // временная строка-загрузка
  row.insertAdjacentHTML('afterend','<div class="camp-child camp-loading" data-parent="'+esc(cid)+'"><span class="muted" style="font-size:12.5px;padding:8px 0;display:block">Загружаю группы и объявления…</span></div>');
  var done=function(groups){
    collapseCampaign(cid); // убрать загрузку
    var html='';
    // слим-строка: подсказка + возможная ошибка статистики (кнопка ИИ теперь в строке кампании)
    html+='<div class="camp-child camp-toolrow" data-parent="'+esc(cid)+'"><span class="muted" style="font-size:11px">клик по группе раскроет объявления</span>'+
      (CAMP_DETAIL_ERR[cid]?(' <span style="font-size:11px;color:var(--warn)">статистика групп/объявлений недоступна: '+esc(CAMP_DETAIL_ERR[cid])+'</span>'):'')+'</div>';
    if(!groups.length){
      html+='<div class="camp-child" data-parent="'+esc(cid)+'"><span class="muted" style="font-size:12.5px;padding:6px 0;display:block">В кампании пока нет групп/объявлений.</span></div>';
    } else {
      // Сортируем группы по расходу (по убыванию) — с данными наверх
      var gs=groups.slice().sort(function(a,b){ return ((b.stats&&b.stats.cost)||0)-((a.stats&&a.stats.cost)||0); });
      gs.forEach(function(g){
        html+='<div class="camp-row camp-child camp-grow" data-parent="'+esc(cid)+'" data-gid="'+esc(g.id)+'" style="cursor:pointer">'+
          '<span class="camp-name" style="text-align:left;padding-left:18px" title="'+esc(g.name)+'">▸ '+esc(g.name)+' <span class="muted">('+g.ads.length+')</span></span>'+
          statCells(g.stats)+'</div>';
      });
    }
    row.insertAdjacentHTML('afterend',html);
    // навесить обработчики на группы и кнопку рекомендаций
    document.querySelectorAll('.camp-grow[data-parent="'+cssEsc(cid)+'"]').forEach(function(gr){
      gr.addEventListener('click',function(){ toggleGroup(cid, gr); });
    });
    var rb=document.querySelector('.camp-rec-btn[data-cid="'+cssEsc(cid)+'"]');
    if(rb) rb.addEventListener('click',function(){ recommendCampaign(cid,cname,rb); });
  };
  if(CAMP_DETAIL[cid]){ done(CAMP_DETAIL[cid]); return; }
  fetch('/api/ychannel.php?project='+CUR.pid+'&item='+encodeURIComponent(cid)+'&days='+periodDays(),{credentials:'include'})
    .then(function(r){return r.json();})
    .then(function(d){
      if(!d.ok){ collapseCampaign(cid); row.insertAdjacentHTML('afterend','<div class="camp-child" data-parent="'+esc(cid)+'"><span class="notice err" style="display:block;margin:6px 0">'+esc(d.error||'Ошибка')+(d.message?(' — '+esc(d.message)):'')+'</span></div>'); return; }
      CAMP_DETAIL[cid]=d.groups||[]; CAMP_DETAIL_ERR[cid]=d.statsError?(d.statsError+(d.statsErrorMsg?(' — '+d.statsErrorMsg):'')):null; done(CAMP_DETAIL[cid]);
    })
    .catch(function(){ collapseCampaign(cid); row.insertAdjacentHTML('afterend','<div class="camp-child" data-parent="'+esc(cid)+'"><span class="notice err" style="display:block;margin:6px 0">Ошибка сети при загрузке кампании</span></div>'); });
}
// Раскрытие/сворачивание объявлений внутри группы
function toggleGroup(cid, grow){
  var gid=grow.getAttribute('data-gid');
  if(grow.classList.contains('exp')){ grow.classList.remove('exp'); campCaret(grow,'▸');
    document.querySelectorAll('.camp-arow[data-parent="'+cssEsc(cid)+'"][data-gid="'+cssEsc(gid)+'"]').forEach(function(el){ el.remove(); });
    return; }
  grow.classList.add('exp'); campCaret(grow,'▾');
  var groups=CAMP_DETAIL[cid]||[]; var g=null;
  groups.forEach(function(x){ if(String(x.id)===String(gid)) g=x; });
  if(!g) return;
  // Только активные объявления, сортировка по расходу (по убыванию)
  var ads=(g.ads||[]).filter(function(a){ return a.state==='ON'; });
  if(!ads.length) ads=g.ads||[]; // если активных нет — показываем все, чтобы не пусто
  ads=ads.slice().sort(function(a,b){ return ((b.stats&&b.stats.cost)||0)-((a.stats&&a.stats.cost)||0); });
  var html='';
  if(!ads.length){ html='<div class="camp-row camp-child camp-arow" data-parent="'+esc(cid)+'" data-gid="'+esc(gid)+'"><span class="camp-name" style="text-align:left;padding-left:34px"><span class="muted">объявлений нет</span></span>'+statCells({})+'</div>'; }
  ads.forEach(function(a){
    var ttl=(a.title||'(без заголовка)')+(a.title2?(' — '+a.title2):'');
    var tip=ttl+(a.text?(' | '+a.text):'')+(a.href?(' | '+a.href):'');
    html+='<div class="camp-row camp-child camp-arow" data-parent="'+esc(cid)+'" data-gid="'+esc(gid)+'">'+
      '<span class="camp-name" style="text-align:left;padding-left:34px" title="'+esc(tip)+'">'+esc(ttl)+(a.href?(' <a href="'+esc(a.href)+'" target="_blank" rel="noopener" class="camp-ad-l" onclick="event.stopPropagation()">↗</a>'):'')+'</span>'+
      statCells(a.stats)+'</div>';
  });
  grow.insertAdjacentHTML('afterend',html);
}
// Этап 1 управления Директом: ИИ-рекомендации по ставкам/семантике (только чтение, применяете вручную)
function recommendCampaign(cid, cname, b){
  var out=document.getElementById('campDetail'); if(!out) return;
  out.innerHTML='<div class="camp-detail-h"><b>'+esc(cname)+'</b> — рекомендации</div><div class="muted" style="font-size:13px;margin-top:6px">ИИ анализирует ключевые фразы за 30 дней…</div>';
  out.scrollIntoView({behavior:'smooth',block:'nearest'});
  if(b){ b.disabled=true; b.textContent='Анализирую…'; }
  fetch('/api/ychannel.php',{method:'POST',headers:{'Content-Type':'application/json'},credentials:'include',
    body:JSON.stringify({project:CUR.pid,action:'recommend',item:cid,name:cname})})
    .then(function(r){ return r.text().then(function(t){ return {status:r.status,text:t}; }); })
    .then(function(res){ if(b){ b.disabled=false; b.textContent='Рекомендации по ставкам и семантике'; }
      var d; try{ d=JSON.parse(res.text); }catch(e){
        out.innerHTML='<div class="notice err">Сервер вернул не JSON (HTTP '+res.status+'):<br><span class="mono" style="font-size:11px">'+esc((res.text||'').slice(0,400))+'</span></div>'; return;
      }
      if(!d.ok){ out.innerHTML='<div class="notice err">'+esc(d.error==='no_ai_key'?'ИИ-ключ не настроен':(d.error||'Ошибка'))+(d.message?(' — '+esc(d.message)):'')+'</div>'; return; }
      var h='<div class="camp-detail-h"><b>'+esc(cname)+'</b> — рекомендации</div>';
      if(d.statsError){ h+='<div class="muted" style="font-size:12px;margin:8px 0;color:var(--warn)">Статистика по фразам недоступна ('+esc(d.statsError)+') — рекомендации по текущим ставкам.</div>'; }
      // Таблица ключей: фраза, ставка, расход, конверсии, CPA
      var kws=d.keywords||[];
      if(kws.length){
        h+='<div class="camp-tbl" style="margin-top:10px"><div class="camp-row camp-head" style="grid-template-columns:2fr 70px 80px 60px 70px"><span>Фраза</span><span>Ставка</span><span>Расход</span><span>Конв.</span><span>CPA</span></div>';
        kws.slice(0,40).forEach(function(k){
          h+='<div class="camp-row" style="grid-template-columns:2fr 70px 80px 60px 70px"><span style="text-align:left" title="'+esc(k.keyword)+'">'+esc(k.keyword)+'</span>'+
             '<span>'+(k.bid!=null?moneyRu(k.bid)+'₽':'—')+'</span><span>'+moneyRu(k.cost)+'₽</span>'+
             '<span>'+moneyRu(k.conversions)+'</span><span>'+(k.cpa!=null?(moneyRu(k.cpa)+'₽'):'—')+'</span></div>';
        });
        h+='</div>';
      }
      h+='<div class="ai-summary" style="white-space:pre-wrap;margin-top:12px;text-align:left">'+esc(d.recommendations||'')+'</div>'+
         '<div class="muted" style="font-size:11.5px;margin-top:8px">Это рекомендации без изменений в кабинете — правки применяете вручную. Автоприменение с подтверждением добавим на следующем этапе.</div>';
      out.innerHTML=h;
    })
    .catch(function(){ if(b){ b.disabled=false; b.textContent='Рекомендации по ставкам и семантике'; } out.innerHTML='<div class="notice err">Ошибка сети (запрос не дошёл)</div>'; });
}
function analyzeDirect(){
  var b=document.getElementById('campAnalyze'), out=document.getElementById('campAi'); if(!out) return;
  out.innerHTML='<div class="muted" style="font-size:13px">ИИ анализирует кампании…</div>';
  if(b){ b.disabled=true; b.textContent='Анализирую…'; }
  // Компактный обзор — только поля, нужные ИИ (чтобы не упереться в лимит размера запроса)
  var ov=CAMP_OV||{}, compact={from:ov.from,to:ov.to,totals:ov.totals||{},items:campVisibleItems(ov.items).map(function(c){
    return {name:c.name,impressions:c.impressions,clicks:c.clicks,ctr:c.ctr,cost:c.cost,cpc:c.cpc,conversions:c.conversions,cpa:c.cpa};
  })};
  fetch('/api/ychannel.php',{method:'POST',headers:{'Content-Type':'application/json'},credentials:'include',
    body:JSON.stringify({project:CUR.pid,action:'analyze',overview:compact})})
    .then(function(r){ return r.text().then(function(t){ return {status:r.status, text:t}; }); })
    .then(function(res){ if(b){ b.disabled=false; b.textContent='ИИ-разбор кампаний'; }
      var d; try{ d=JSON.parse(res.text); }catch(e){
        out.innerHTML='<div class="notice err">Сервер вернул не JSON (HTTP '+res.status+'):<br><span class="mono" style="font-size:11px">'+esc((res.text||'').slice(0,400))+'</span></div>'; return;
      }
      if(!d.ok){ out.innerHTML='<div class="notice err">'+esc(d.error==='no_ai_key'?'ИИ-ключ не настроен':(d.error||'Ошибка'))+(d.message?(' — '+esc(d.message)):'')+'</div>'; return; }
      out.innerHTML='<div class="ai-summary" style="white-space:pre-wrap">'+esc(d.analysis)+'</div>';
    })
    .catch(function(){ if(b){ b.disabled=false; b.textContent='ИИ-разбор кампаний'; } out.innerHTML='<div class="notice err">Ошибка сети (запрос не дошёл)</div>'; });
}

// ── Позиции в Яндексе ──
var POS_DATA=[], POS_SUMMARY={cur:{},prev:{}}, POS_FILTER=null, POS_SERIES=[], POS_MATRIX={dates:[],rows:[]};
function wirePositions(){
  pruneCustomRegions(); // убираем накопившиеся дубли городов из хранилища
  var chk=document.getElementById('posCheck'); if(chk) chk.addEventListener('click',checkAllPositions);
  var imp=document.getElementById('posImport'); if(imp) imp.addEventListener('click',importPositions);
  var ais=document.getElementById('posAi'); if(ais) ais.addEventListener('click',aiSuggestPositions);
  var reg=document.getElementById('posRegion');
  if(reg) reg.addEventListener('change',function(){
    if(reg.value==='__addcity__'){ reg.value=CUR.region; var cf=document.getElementById('posCityForm'); if(cf){ cf.style.display='flex'; var n=document.getElementById('posCityName'); if(n) n.focus(); } return; }
    setPosRegion(reg.value);
  });
  var ab=document.getElementById('posAddBtn'), ai=document.getElementById('posAdd');
  if(ab) ab.addEventListener('click',function(){ if(ai&&ai.value.trim()) addPosQuery(ai.value.trim()); });
  if(ai) ai.addEventListener('keydown',function(e){ if(e.key==='Enter'&&ai.value.trim()) addPosQuery(ai.value.trim()); });
  // Форма добавления города (открывается из пункта «＋ Добавить город…» в списке)
  var cf=document.getElementById('posCityForm');
  var cc=document.getElementById('posCityCancel'); if(cc&&cf) cc.addEventListener('click',function(){ cf.style.display='none'; });
  var ca=document.getElementById('posCityAdd'); if(ca) ca.addEventListener('click',addPosCity);
  var cn=document.getElementById('posCityName'); if(cn) cn.addEventListener('keydown',function(e){ if(e.key==='Enter') addPosCity(); });
  // «Список»: массовое добавление запросов
  var bb=document.getElementById('posBulkBtn'), bw=document.getElementById('posBulkWrap');
  if(bb&&bw) bb.addEventListener('click',function(){ bw.style.display=(bw.style.display==='none')?'block':'none'; var t=document.getElementById('posBulk'); if(bw.style.display!=='none'&&t) t.focus(); });
  var bc=document.getElementById('posBulkCancel'); if(bc&&bw) bc.addEventListener('click',function(){ bw.style.display='none'; });
  var ba=document.getElementById('posBulkAdd'); if(ba) ba.addEventListener('click',addPosBulk);
}
// Добавить город по названию: код региона Яндекса подтягивается автоматически из справочника
function addPosCity(){
  var n=document.getElementById('posCityName');
  var name=(n&&n.value||'').trim();
  if(!name){ alert('Введите название города.'); return; }
  var code=CITY_CODES[name.toLowerCase()];
  if(!code){ alert('Не нашли город «'+name+'» в справочнике Яндекса. Проверьте название (выбирайте из подсказок).'); return; }
  var nice=name.charAt(0).toUpperCase()+name.slice(1).toLowerCase();
  saveCustomRegion(code,nice);
  CUR.region=String(code);
  var sel=document.getElementById('posRegion'); if(sel){ sel.innerHTML=regionOptions(); sel.value=String(code); }
  var cf=document.getElementById('posCityForm'); if(cf) cf.style.display='none';
  if(n) n.value='';
  setPosRegion(String(code)); // сохраняем регион проекта и пересобираем позиции
}
// Массовое добавление запросов (по строкам или через запятую)
function addPosBulk(){
  var t=document.getElementById('posBulk'); if(!t) return;
  var parts=(t.value||'').split(/[\n,]+/).map(function(s){return s.trim();}).filter(Boolean);
  // Убираем дубликаты (без учёта регистра)
  var seen={}, qs=[]; parts.forEach(function(q){ var k=q.toLowerCase(); if(!seen[k]){ seen[k]=1; qs.push(q); } });
  if(!qs.length){ alert('Введите хотя бы один запрос.'); return; }
  var ba=document.getElementById('posBulkAdd'); if(ba){ ba.disabled=true; ba.textContent='Добавляю…'; }
  fetch('/api/positions.php',{method:'POST',headers:{'Content-Type':'application/json'},credentials:'include',
    body:JSON.stringify({project:CUR.pid,action:'add',queries:qs})})
    .then(function(r){return r.json();}).then(function(d){
      if(ba){ ba.disabled=false; ba.textContent='Добавить список'; }
      if(!d.ok){ alert(d.error||'Ошибка'); return; }
      t.value=''; var bw=document.getElementById('posBulkWrap'); if(bw) bw.style.display='none';
      POS_FILTER=null; loadPositions();
    })
    .catch(function(){ if(ba){ ba.disabled=false; ba.textContent='Добавить список'; } alert('Ошибка сети'); });
}
// Синхронизируем селект региона с текущим состоянием
function syncPosRegion(){ var reg=document.getElementById('posRegion'); if(reg&&CUR.region) reg.value=CUR.region; }
function loadPositions(){
  var box=document.getElementById('posBox'); if(!box) return;
  BLK_LOADED.pos=true;
  var rg=periodRange(); // диапазон из общего фильтра дат вверху страницы
  fetch('/api/positions.php?project='+CUR.pid+'&from='+rg.from+'&to='+rg.to,{credentials:'include'})
    .then(function(r){return r.json();})
    .then(function(d){ if(!d.ok){ box.innerHTML='<div class="notice err">'+esc(d.error||'Ошибка')+'</div>'; return; }
      if(d.region){ CUR.region=d.region; syncPosRegion(); } POS_MATRIX=d.matrix||{dates:[],rows:[]}; knEnsure(function(){ renderPositions(d.items,d.summary); knWire(); posFreqFill(0); }); })
    .catch(function(){ box.innerHTML='<div class="notice err">Ошибка сети</div>'; });
}
// Смена региона съёма: сохраняем и перезагружаем (история по новому региону начнётся заново)
function setPosRegion(region){
  CUR.region=region;
  fetch('/api/positions.php',{method:'POST',headers:{'Content-Type':'application/json'},credentials:'include',
    body:JSON.stringify({project:CUR.pid,action:'set_region',region:region})})
    .then(function(r){return r.json();})
    .then(function(d){ if(!d.ok){ alert(d.error||'Ошибка'); return; }
      if(d.region){ CUR.region=d.region; syncPosRegion(); } POS_FILTER=null; loadPositions(); });
}
function posDelta(cur,prev){
  if(cur==null && prev==null) return '';
  if(cur==null) return '<span class="dlt bad">выпал</span>';
  if(prev==null) return '<span class="dlt zero">new</span>';
  var diff=prev-cur;
  if(diff===0) return '<span class="dlt zero">0</span>';
  return diff>0?'<span class="dlt good">▲ '+diff+'</span>':'<span class="dlt bad">▼ '+(-diff)+'</span>';
}
function posSpark(arr){
  if(!arr||!arr.length) return '';
  return '<span class="pos-spark-w">'+arr.map(function(p){
    if(p==null) return '<i style="height:3px;opacity:.3"></i>';
    var hh=Math.max(3, Math.round((101-Math.min(p,100))/101*22));
    return '<i style="height:'+hh+'px" title="'+p+'"></i>';
  }).join('')+'</span>';
}
// График динамики: линии Топ-3/10/50/100 по датам съёма за выбранный период (компактный SVG)
function posChart(series){
  if(!series||series.length<2) return '';
  var W=680,H=170,padL=28,padR=12,padT=14,padB=24, iw=W-padL-padR, ih=H-padT-padB;
  var n=series.length;
  var keys=[['t100','Топ-100','var(--ink-soft)'],['t50','Топ-50','var(--warn)'],['t10','Топ-10','var(--brand)'],['t3','Топ-3','var(--good)']];
  var maxV=1; series.forEach(function(p){ keys.forEach(function(k){ maxV=Math.max(maxV,p[k[0]]||0); }); });
  function x(i){ return padL + (n===1?iw/2:iw*i/(n-1)); }
  function y(v){ return padT + ih - ih*(v/maxV); }
  function line(key,color){
    var pts=series.map(function(p,i){ return x(i).toFixed(1)+','+y(p[key]||0).toFixed(1); }).join(' ');
    var dots=series.map(function(p,i){ return '<circle cx="'+x(i).toFixed(1)+'" cy="'+y(p[key]||0).toFixed(1)+'" r="2.4" fill="'+color+'"/>'; }).join('');
    return '<polyline fill="none" stroke="'+color+'" stroke-width="2" points="'+pts+'"/>'+dots;
  }
  // Горизонтальные засечки (0 и max)
  var grid='<line x1="'+padL+'" y1="'+y(0)+'" x2="'+(W-padR)+'" y2="'+y(0)+'" stroke="var(--line)"/>'+
           '<line x1="'+padL+'" y1="'+y(maxV)+'" x2="'+(W-padR)+'" y2="'+y(maxV)+'" stroke="var(--line)" stroke-dasharray="3 3"/>'+
           '<text x="2" y="'+(y(maxV)+4)+'" class="pc-ax">'+maxV+'</text>'+
           '<text x="2" y="'+(y(0)+4)+'" class="pc-ax">0</text>';
  var d1=(series[0].date||'').slice(5), d2=(series[n-1].date||'').slice(5);
  var xlab='<text x="'+padL+'" y="'+(H-6)+'" class="pc-ax">'+esc(d1)+'</text>'+
           '<text x="'+(W-padR)+'" y="'+(H-6)+'" class="pc-ax" text-anchor="end">'+esc(d2)+'</text>';
  var lines=keys.map(function(k){ return line(k[0],k[2]); }).join('');
  var legend=keys.slice().reverse().map(function(k){ return '<span class="pc-l"><i style="background:'+k[2]+'"></i>'+k[1]+'</span>'; }).join('');
  return '<div class="pos-chart"><div class="pc-legend">'+legend+'</div>'+
    '<svg viewBox="0 0 '+W+' '+H+'" width="100%" preserveAspectRatio="xMidYMid meet">'+grid+lines+xlab+'</svg></div>';
}
// Бейдж динамики бакета относительно прошлого периода (больше — лучше).
// Нет данных за прошлый период или без изменений — прочерк.
function posCntBadge(cur,prev){
  cur=cur||0;
  if(prev==null) return '<div class="ksub"><span class="dlt zero">—</span></div>';
  var d=cur-prev;
  if(d===0) return '<div class="ksub"><span class="dlt zero">—</span></div>';
  return '<div class="ksub">'+(d>0?'<span class="dlt good">▲ '+d+'</span>':'<span class="dlt bad">▼ '+(-d)+'</span>')+'</div>';
}
// Бейдж изменения в процентах к прошлому периоду (для визитов/заявок). goodUp=true: рост — хорошо.
function posPctBadge(cur,prev,goodUp){
  cur=cur||0;
  if(prev==null) return '<div class="ksub"><span class="dlt zero">—</span></div>';
  if(prev===0 && cur===0) return '<div class="ksub"><span class="dlt zero">—</span></div>';
  if(prev===0) return '<div class="ksub"><span class="dlt '+(goodUp?'good':'bad')+'">▲ new</span></div>';
  var pct=Math.round((cur-prev)/prev*1000)/10;
  if(pct===0) return '<div class="ksub"><span class="dlt zero">—</span></div>';
  var up=pct>0, good=goodUp?up:!up;
  return '<div class="ksub"><span class="dlt '+(good?'good':'bad')+'">'+(up?'▲ ':'▼ ')+Math.abs(pct)+'%</span></div>';
}
function renderPositions(items,summary,series){
  // Данные сохраняем между перерисовками: аргументы приходят только при обновлении с сервера,
  // а клики по KPI/«показать все» вызывают renderPositions() без аргументов.
  if(items!==undefined) POS_DATA=items||[]; if(summary) POS_SUMMARY=summary; if(series!==undefined) POS_SERIES=series||[];
  var box=document.getElementById('posBox'); if(!box) return;
  var s=POS_SUMMARY||{cur:{},prev:{}}, cur=s.cur||{}, prev=s.prev||{}, srch=s.search||null;
  var h='';
  // KPI: Визиты из поиска, Заявки из поиска (по всему сайту, из Метрики за выбранный период),
  // затем Топ-3 и Топ-10 (по отслеживаемым запросам, кликабельные — фильтр таблицы).
  var bucketDefs=[['top3','Топ-3','t3'],['top10','Топ-10','t10']];
  var kpis='';
  // Визиты из поиска
  kpis+='<div class="pos-kpi pos-kpi-stat"><div class="klbl">Визиты из поиска</div><div class="kval">'+
        (srch&&srch.visits!=null?nf(srch.visits):'—')+'</div>'+
        (srch?posPctBadge(srch.visits,srch.visitsPrev,true):'')+'</div>';
  // Заявки из поиска
  kpis+='<div class="pos-kpi pos-kpi-stat"><div class="klbl">Заявки из поиска</div><div class="kval">'+
        (srch&&srch.leads!=null?nf(srch.leads):'—')+'</div>'+
        (srch&&srch.leads!=null?posPctBadge(srch.leads,srch.leadsPrev,true):'<div class="ksub"><span class="dlt zero">—</span></div>')+'</div>';
  // Топ-3 / Топ-10
  kpis+=bucketDefs.map(function(x){
    var act=POS_FILTER===x[0]?' active':'';
    return '<div class="pos-kpi'+act+'" data-f="'+x[0]+'"><div class="klbl">'+x[1]+'</div><div class="kval">'+(cur[x[2]]||0)+'</div>'+posCntBadge(cur[x[2]],prev[x[2]])+'</div>';
  }).join('');
  h+='<div class="pos-kpis">'+kpis+'</div>';

  if(!POS_DATA.length){
    h+='<div class="muted" style="font-size:13px;margin-top:10px">Нет отслеживаемых запросов. Нажмите «✦ ИИ-подбор» или «Импорт из Вебмастера», затем «Проверить позиции».</div>';
    box.innerHTML=h; wirePosKpis(); return;
  }

  if(POS_FILTER){
    // Детальная таблица как в Топвизоре: дата, запрос, позиция, ссылка
    var lim={top3:3,top10:10,top50:50,top100:100}[POS_FILTER];
    var rows=POS_DATA.filter(function(it){ return it.pos!=null && it.pos<=lim; }).sort(function(a,b){return a.pos-b.pos;});
    h+='<div class="pos-note muted">Запросы в '+({top3:'Топ-3',top10:'Топ-10',top50:'Топ-50',top100:'Топ-100'}[POS_FILTER])+' · <a href="#" id="posClear">показать все</a></div>';
    h+='<div class="pos-dtbl"><div class="pos-drow pos-head"><span>Дата</span><span>Запрос</span><span>Позиция</span><span>Ссылка</span></div>';
    if(!rows.length) h+='<div class="muted" style="font-size:13px;padding:8px 0">Пока нет запросов в этой группе.</div>';
    rows.forEach(function(it){
      h+='<div class="pos-drow"><span>'+esc((it.checked||'').slice(0,10))+'</span><span class="pos-q" title="'+esc(it.query)+'">'+esc(it.query)+'</span>'+
         '<span class="pos-val">'+it.pos+'</span><span class="pos-q">'+(it.url?'<a href="'+esc(it.url)+'" target="_blank" rel="noopener" class="pos-link mono">'+esc(it.url)+' ↗</a>':'—')+'</span></div>';
    });
    h+='</div>';
  } else {
    // Матрица: строки — запросы, столбцы — даты съёмов (новые слева), как в Топвизоре
    var M=POS_MATRIX||{dates:[],rows:[]};
    if(!M.dates||!M.dates.length){
      h+='<div class="muted" style="font-size:13px;margin-top:10px">Ещё нет съёмов позиций. Нажмите «Проверить позиции», чтобы снять первый срез.</div>';
    } else {
      var dcols=M.dates.map(function(d){ return '<th>'+esc(posDate(d))+'</th>'; }).join('');
      h+='<div class="pos-mx-wrap"><table class="pos-mx"><thead><tr><th class="q">Запрос</th>'+dcols+'<th class="act"></th></tr></thead><tbody>';
      M.rows.forEach(function(row){
        if(knGet('keyword',row.query)==='excluded') return;
        var cells=row.cells.map(function(c){
          if(c.pos==null) return '<td class="c"><span class="pv muted">—</span><span class="pd"></span></td>';
          var dl='<span class="pd"></span>';
          if(c.delta!=null && c.delta!==0){ dl='<span class="pd '+(c.delta>0?'mup':'mdn')+'">'+(c.delta>0?'▲':'▼')+Math.abs(c.delta)+'</span>'; }
          return '<td class="c"><span class="pv">'+c.pos+'</span>'+dl+'</td>';
        }).join('');
        var pagePath=posUrlPath(row.url);
        var pageHtml=row.url?'<a class="pos-page mono" href="'+esc(row.url)+'" target="_blank" rel="noopener" title="'+esc(row.url)+'">'+esc(pagePath)+'</a>':'';
        var freqHtml=(row.freq!=null)?'<span class="pos-freq" title="Показов в месяц по Вордстату (регион съёма)">'+nf(row.freq)+'/мес</span>'
                      :'<span class="pos-freq pos-freq-wait" data-q="'+esc(row.query)+'" title="Частота по Вордстату загружается">…</span>';
        h+='<tr><td class="q"><div class="qwrap"><span class="qmeta"><span class="pos-q" title="'+esc(row.query)+'">'+esc(row.query)+'</span>'+pageHtml+freqHtml+'</span>'+
           '<span class="pos-acts"><button class="pos-check-one" type="button" data-q="'+esc(row.query)+'" title="Снять позицию по этому запросу">⟳</button>'+
           '<button class="pos-rm-q" type="button" data-q="'+esc(row.query)+'" title="Убрать запрос из отслеживания">✕</button></span></div></td>'+
           cells+'<td class="act"></td></tr>';
      });
      h+='</tbody></table></div>';
    }
  }
  box.innerHTML=h;
  wirePosKpis();
  var clr=document.getElementById('posClear'); if(clr) clr.addEventListener('click',function(e){ e.preventDefault(); POS_FILTER=null; renderPositions(); });
  box.querySelectorAll('.pos-rm').forEach(function(x){ x.addEventListener('click',function(){ var i=+x.getAttribute('data-i'); if(POS_DATA[i]) removePosQuery(POS_DATA[i].query); }); });
  box.querySelectorAll('.pos-rm-q').forEach(function(b){ b.addEventListener('click',function(e){ e.stopPropagation(); var q=b.getAttribute('data-q'); if(q) removePosQuery(q); }); });
  box.querySelectorAll('.pos-check-one').forEach(function(b){ b.addEventListener('click',function(e){ e.stopPropagation(); var q=b.getAttribute('data-q'); if(q) checkOnePosition(q,b); }); });
}
// Дата съёма ГГГГ-ММ-ДД → ДД.ММ.ГГ
function posDate(d){ if(!d) return ''; var p=(''+d).split('-'); return p.length===3?(p[2]+'.'+p[1]+'.'+p[0].slice(2)):d; }
// Путь страницы из полного URL (для показа рядом с запросом). «/» для главной.
function posUrlPath(u){ if(!u) return ''; try{ var a=new URL(u); var p=(a.pathname||'/'); try{p=decodeURIComponent(p);}catch(e){} return p||'/'; }catch(e){ return u; } }
// Снять позицию по одному запросу (синхронно через Яндекс.Поиск), затем обновить таблицу
function checkOnePosition(q,btn){
  if(btn){ btn.disabled=true; btn.classList.add('spin'); }
  fetch('/api/positions.php',{method:'POST',headers:{'Content-Type':'application/json'},credentials:'include',
    body:JSON.stringify({project:CUR.pid,action:'check',query:q})})
    .then(function(r){return r.json();}).then(function(d){
      if(!d.ok){ if(btn){btn.disabled=false;btn.classList.remove('spin');} alert(d.error==='not_configured'?'Поиск по API не настроен в проекте.':(d.error||'Не удалось снять позицию.')); return; }
      // Перечитываем список с учётом выбранного периода (позиции, матрица, счётчики топов)
      loadPositions();
    })
    .catch(function(){ if(btn){btn.disabled=false;btn.classList.remove('spin');} alert('Ошибка сети.'); });
}
// Догрузка частот Вордстата (спрос) по запросам батчами — только недостающие (остальное из кэша).
// Вызывается после отрисовки; обновляет пустые бейджи «…» прямо в DOM, не перерисовывая таблицу.
function posFreqFill(offset){
  var box=document.getElementById('posBox'); if(!box) return;
  // Есть ли вообще что догружать
  if(!box.querySelector('.pos-freq-wait')) return;
  fetch('/api/positions.php',{method:'POST',headers:{'Content-Type':'application/json'},credentials:'include',
    body:JSON.stringify({project:CUR.pid,action:'freq_fill',offset:offset,limit:8})})
    .then(function(r){return r.json();})
    .then(function(d){
      if(!d.ok){ return; }
      var map=d.freq||{};
      Object.keys(map).forEach(function(q){
        box.querySelectorAll('.pos-freq-wait').forEach(function(sp){
          if(sp.getAttribute('data-q')===q){
            var v=map[q];
            if(v==null){ sp.textContent='н/д'; sp.classList.remove('pos-freq-wait'); }
            else { sp.textContent=nf(v)+'/мес'; sp.classList.remove('pos-freq-wait'); }
          }
        });
      });
      if(d.next!=null) posFreqFill(d.next);
    })
    .catch(function(){});
}
function wirePosKpis(){
  document.querySelectorAll('.pos-kpi[data-f]').forEach(function(c){ c.addEventListener('click',function(){
    var f=c.getAttribute('data-f'); POS_FILTER=(POS_FILTER===f)?null:f; renderPositions();
  }); });
}
function aiSuggestPositions(){
  var b=document.getElementById('posAi'); if(b){b.disabled=true;b.textContent='Подбираю…';}
  fetch('/api/positions.php',{method:'POST',headers:{'Content-Type':'application/json'},credentials:'include',
    body:JSON.stringify({project:CUR.pid,action:'ai_suggest'})})
    .then(function(r){return r.json();}).then(function(d){ if(b){b.disabled=false;b.textContent='✦ ИИ-подбор';}
      if(!d.ok){ alert(d.error||'Ошибка'); return; } POS_FILTER=null; loadPositions();
      if(!d.added) alert(d.note==='no_webmaster'?'Нужен привязанный Вебмастер, чтобы понять, по каким запросам сайт уже виден.':'Новых релевантных запросов не найдено (возможно, уже добавлены).');
      else alert('ИИ добавил запросов: '+d.added+'. Нажмите «Проверить позиции».');
    })
    .catch(function(){ if(b){b.disabled=false;b.textContent='✦ ИИ-подбор';} });
}
function addPosQuery(q){
  var ai=document.getElementById('posAdd'); if(ai) ai.value='';
  fetch('/api/positions.php',{method:'POST',headers:{'Content-Type':'application/json'},credentials:'include',
    body:JSON.stringify({project:CUR.pid,action:'add',queries:[q]})})
    .then(function(r){return r.json();}).then(function(d){ if(d.ok){ POS_FILTER=null; loadPositions(); } });
}
function removePosQuery(q){
  fetch('/api/positions.php',{method:'POST',headers:{'Content-Type':'application/json'},credentials:'include',
    body:JSON.stringify({project:CUR.pid,action:'remove',query:q})})
    .then(function(r){return r.json();}).then(function(d){ if(d.ok) loadPositions(); });
}
// Импорт из Вебмастера: сначала тянем список запросов, показываем модалку с выбором,
// по подтверждению добавляем только отмеченные.
function importPositions(){
  var b=document.getElementById('posImport'); if(b){b.disabled=true;b.textContent='Загружаю…';}
  fetch('/api/positions.php',{method:'POST',headers:{'Content-Type':'application/json'},credentials:'include',
    body:JSON.stringify({project:CUR.pid,action:'wm_candidates',limit:100})})
    .then(function(r){return r.json();}).then(function(d){ if(b){b.disabled=false;b.textContent='Импорт из Вебмастера';}
      if(!d.ok){ alert(wmErrText(d.error)); return; }
      if(!d.candidates||!d.candidates.length){ alert('Вебмастер не вернул поисковых запросов за период (возможно, у сайта ещё нет показов в поиске).'); return; }
      openWmModal(d.candidates);
    })
    .catch(function(){ if(b){b.disabled=false;b.textContent='Импорт из Вебмастера';} alert('Ошибка сети.'); });
}
// Человекочитаемые тексты ошибок Вебмастера
function wmErrText(e){
  if(e==='not_linked') return 'Сайт из Вебмастера не привязан к проекту. Подключите Вебмастер в настройках проекта.';
  if(e==='reconnect') return 'Доступ к Вебмастеру истёк — переподключите его в настройках проекта.';
  if(e==='no_user'||/403/.test(e||'')) return 'Приложению Яндекс OAuth не выдан доступ к Вебмастеру. Нужно включить права «Яндекс.Вебмастер» (hostinfo, verify) и переподключить.';
  return 'Не удалось получить запросы из Вебмастера'+(e?(' ('+e+')'):'')+'.';
}
// Модалка выбора запросов для импорта
function openWmModal(cand){
  var ov=document.getElementById('wmModal'); if(ov) ov.remove();
  ov=document.createElement('div'); ov.id='wmModal'; ov.className='pm-ov';
  var rows=cand.map(function(c,i){
    var dis=c.tracked?' disabled':'';
    var meta=[]; if(c.shows!=null) meta.push(nf(c.shows)+' показов'); if(c.clicks!=null) meta.push(nf(c.clicks)+' кликов');
    return '<label class="pm-row'+(c.tracked?' pm-row-off':'')+'">'+
      '<input type="checkbox" class="pm-cb" data-q="'+esc(c.query)+'"'+(c.tracked?'':' checked')+dis+'>'+
      '<span class="pm-q">'+esc(c.query)+(c.tracked?' <span class="muted" style="font-size:11px">(уже добавлен)</span>':'')+'</span>'+
      '<span class="pm-meta">'+meta.join(' · ')+'</span></label>';
  }).join('');
  ov.innerHTML='<div class="pm-box">'+
    '<div class="pm-hdr"><b>Запросы из Вебмастера</b>'+
      '<button type="button" class="pm-x" id="wmX">×</button></div>'+
    '<div class="pm-tools"><label class="pm-all"><input type="checkbox" id="wmAll" checked> Выбрать все</label>'+
      '<span class="muted" id="wmCnt" style="font-size:12px"></span></div>'+
    '<div class="pm-list" id="wmList">'+rows+'</div>'+
    '<div class="pm-foot"><button type="button" class="btn btn-ghost mini" id="wmCancel">Отмена</button>'+
      '<button type="button" class="btn btn-primary mini" id="wmOk">Добавить выбранные</button></div>'+
    '</div>';
  document.body.appendChild(ov);
  function upd(){ var n=ov.querySelectorAll('.pm-cb:checked:not([disabled])').length; var c=document.getElementById('wmCnt'); if(c) c.textContent='Выбрано: '+n; }
  function close(){ ov.remove(); }
  ov.addEventListener('click',function(e){ if(e.target===ov) close(); });
  document.getElementById('wmX').addEventListener('click',close);
  document.getElementById('wmCancel').addEventListener('click',close);
  document.getElementById('wmAll').addEventListener('change',function(){ var on=this.checked;
    ov.querySelectorAll('.pm-cb:not([disabled])').forEach(function(cb){ cb.checked=on; }); upd(); });
  ov.querySelectorAll('.pm-cb').forEach(function(cb){ cb.addEventListener('change',upd); });
  document.getElementById('wmOk').addEventListener('click',function(){
    var qs=[]; ov.querySelectorAll('.pm-cb:checked:not([disabled])').forEach(function(cb){ qs.push(cb.getAttribute('data-q')); });
    if(!qs.length){ alert('Отметьте хотя бы один запрос.'); return; }
    var btn=this; btn.disabled=true; btn.textContent='Добавляю…';
    fetch('/api/positions.php',{method:'POST',headers:{'Content-Type':'application/json'},credentials:'include',
      body:JSON.stringify({project:CUR.pid,action:'add',queries:qs})})
      .then(function(r){return r.json();}).then(function(d){
        if(!d.ok){ btn.disabled=false; btn.textContent='Добавить выбранные'; alert(d.error||'Ошибка'); return; }
        close(); POS_FILTER=null; loadPositions();
      })
      .catch(function(){ btn.disabled=false; btn.textContent='Добавить выбранные'; alert('Ошибка сети.'); });
  });
  upd();
}
// Групповой съём: синхронно обновляем ВСЕ запросы батчами (по offset), с прогрессом
function checkAllPositions(){
  if(!POS_DATA.length){ alert('Сначала добавьте запросы.'); return; }
  var btn=document.getElementById('posCheck'); if(btn){btn.disabled=true;btn.textContent='Проверяю…';}
  var BATCH=6, totalFailed=0;
  function batch(offset){
    fetch('/api/positions.php',{method:'POST',headers:{'Content-Type':'application/json'},credentials:'include',
      body:JSON.stringify({project:CUR.pid,action:'check_all',offset:offset,limit:BATCH})})
      .then(function(r){return r.json();})
      .then(function(d){
        if(!d.ok){ if(btn){btn.disabled=false;btn.textContent='Проверить позиции';} alert(d.error||'Ошибка'); return; }
        if(d.note==='not_configured'){ if(btn){btn.disabled=false;btn.textContent='Проверить позиции';} alert('Поиск по API не настроен в проекте.'); return; }
        totalFailed+=(d.failed||0);
        var done=Math.min((d.offset||0)+BATCH, d.total||0);
        if(btn) btn.textContent='Проверяю '+done+'/'+(d.total||0)+'…';
        if(d.next!=null){ batch(d.next); return; }
        if(btn){ btn.disabled=false; btn.textContent='Проверить позиции'; }
        loadPositions(); // перечитываем с учётом выбранного периода
        if(totalFailed>0) alert('Не удалось снять '+totalFailed+' запрос(ов) из-за лимитов Яндекса. Нажмите «Проверить позиции» ещё раз через минуту, чтобы дособрать.');
      })
      .catch(function(){ if(btn){ btn.disabled=false; btn.textContent='Проверить позиции'; } alert('Ошибка сети.'); });
  }
  batch(0);
}
function pollPositions(attempt){
  var btn=document.getElementById('posCheck');
  fetch('/api/positions.php',{method:'POST',headers:{'Content-Type':'application/json'},credentials:'include',
    body:JSON.stringify({project:CUR.pid,action:'poll'})})
    .then(function(r){return r.json();})
    .then(function(d){
      if(d.ok && d.pending>0 && attempt<12){
        if(btn) btn.textContent='Собираю ('+d.pending+' в очереди)…';
        setTimeout(function(){ pollPositions(attempt+1); }, 10000);
      } else {
        if(btn){ btn.disabled=false; btn.textContent='Проверить позиции'; }
        loadPositions(); // перечитываем с учётом выбранного периода
        if(d.ok && d.pending>0) alert('Часть запросов ещё обрабатывается Яндексом — позиции появятся позже сами (ночной крон дособерёт).');
      }
    })
    .catch(function(){ if(btn){ btn.disabled=false; btn.textContent='Проверить позиции'; } });
}

// Анализ всего сайта: запросы из Метрики+Вебмастера, их спрос и рекомендации для расширения
function loadWordstatSite(){
  var box=document.getElementById('wsBox'); if(!box) return;
  box.innerHTML='<div class="muted" style="font-size:13px">Анализирую запросы сайта и подбираю идеи… это может занять до минуты.</div>';
  fetch('/api/wordstat.php?project='+CUR.pid+'&mode=site',{credentials:'include'})
    .then(function(r){return r.json();})
    .then(function(d){
      if(d && d.enabled===false){ box.innerHTML='<div class="muted" style="font-size:13px">Wordstat пока не подключён.</div>'; return; }
      if(!d.ok){ box.innerHTML='<div class="notice err">'+esc(d.error||'Ошибка')+'</div>'; return; }
      knEnsure(function(){ renderWordstatSite(d); knWire(); });
    })
    .catch(function(){ box.innerHTML='<div class="notice err">Ошибка сети</div>'; });
}

function renderWordstatSite(d){
  var box=document.getElementById('wsBox'); if(!box) return;
  var base=d.base||[], expand=d.expand||[];
  var h='<div class="ws-back"><a href="#" id="wsBack" class="muted">← к запросам сайта</a></div>';
  if(!base.length && !expand.length){ box.innerHTML='<div class="muted" style="font-size:13px">Недостаточно данных: подключите Метрику/Вебмастер к проекту.</div>'; return; }
  // Рекомендации для расширения (новые запросы по теме, которых у сайта ещё нет)
  if(expand.length){
    var exp=expand.filter(function(a){ return !wsHidden(a.phrase, ''); });
    if(exp.length){
      h+='<div class="ws-sub">Запросы для расширения сайта <span class="muted" style="font-weight:400;text-transform:none">— спрос есть, страниц под них у вас пока нет; × убирает похожие</span></div>';
      h+='<div class="ws-sug-list">'+exp.map(function(a){
        return '<div class="ws-sug-row kn-row"><span class="ws-sug-q" data-p="'+esc(a.phrase)+'" title="'+esc(a.phrase)+'">'+esc(a.phrase)+'</span>'+
          '<span class="ws-sug-f">'+nf(a.count)+'</span>'+knBtns('phrase',a.phrase,'wordstat')+'</div>';
      }).join('')+'</div>';
    }
  }
  // Текущие запросы сайта со спросом
  if(base.length){
    h+='<div class="ws-sub">Запросы сайта <span class="muted" style="font-weight:400;text-transform:none">М — Метрика, В — Вебмастер</span></div>';
    h+='<div class="ws-tbl"><div class="ws-tr ws-th"><span>Запрос</span><span>Спрос/мес</span><span>Показы</span><span>Клики</span></div>';
    base.forEach(function(it){
      var src=it.source==='metrika'?'<span class="ws-src">М</span>':'<span class="ws-src">В</span>';
      h+='<div class="ws-tr"><span class="ws-q" title="'+esc(it.query)+'">'+src+esc(it.query)+'</span>'+
         '<span class="ws-f">'+nf(it.freq)+'</span><span>'+nf(it.shows)+'</span><span>'+nf(it.clicks)+'</span></div>';
    });
    h+='</div>';
  }
  box.innerHTML=h;
  var back=document.getElementById('wsBack'); if(back) back.addEventListener('click',function(e){ e.preventDefault(); loadWordstat(); });
  box.querySelectorAll('.ws-sug-q').forEach(function(c){ c.addEventListener('click',function(){ var p=c.getAttribute('data-p'); var inp=document.getElementById('wsPhrase'); if(inp) inp.value=p; loadWordstatPhrase(p); }); });
}

// Обогащение запросов Вебмастера частотой Wordstat
function loadWordstat(){
  var box=document.getElementById('wsBox'); if(!box) return;
  BLK_LOADED.ws=true;
  fetch('/api/wordstat.php?project='+CUR.pid,{credentials:'include'})
    .then(function(r){return r.json();})
    .then(function(d){
      if(d && d.enabled===false){ box.innerHTML='<div class="muted" style="font-size:13px">Wordstat пока не подключён. Введите фразу выше — покажем спрос, когда добавим API-ключ.</div>'; return; }
      if(!d.ok){ box.innerHTML='<div class="notice err">'+esc(d.error||'Ошибка')+'</div>'; return; }
      knEnsure(function(){ renderWordstatMatch(d.items||[]); knWire(); });
    })
    .catch(function(){ box.innerHTML='<div class="notice err">Ошибка сети</div>'; });
}

// Таблица: запрос → спрос(Wordstat) / показы / клики. Точка роста = высокий спрос при низких кликах.
function renderWordstatMatch(items){
  var box=document.getElementById('wsBox'); if(!box) return;
  if(!items.length){ box.innerHTML='<div class="muted" style="font-size:13px">Нет запросов из Вебмастера для сопоставления. Введите фразу выше, чтобы проверить спрос вручную.</div>'; return; }
  items.sort(function(a,b){ return (b.freq||0)-(a.freq||0); });
  var h='<div class="ws-hint muted">Запросы, по которым сайт уже показывается, и их спрос в Wordstat. '+
        '<span class="ws-grow-dot"></span> — точка роста: спрос есть, а кликов мало.</div>';
  h+='<div class="ws-tbl"><div class="ws-tr ws-th"><span>Запрос</span><span>Спрос/мес</span><span>Показы</span><span>Клики</span></div>';
  items.forEach(function(it){
    var grow = (it.freq!=null && it.freq>=500 && (it.clicks==null || it.clicks<10));
    if(knGet('keyword',it.query)==='excluded') return; // исключённые не показываем
    h+='<div class="ws-tr'+(grow?' ws-grow':'')+'">'+
       '<span class="ws-q" title="'+esc(it.query)+'">'+(grow?'<span class="ws-grow-dot"></span>':'')+esc(it.query)+knBtns('keyword',it.query,'wordstat')+artBtn(it.query)+'</span>'+
       '<span class="ws-f">'+nf(it.freq)+'</span>'+
       '<span>'+nf(it.shows)+'</span>'+
       '<span>'+nf(it.clicks)+'</span></div>';
  });
  h+='</div>';
  box.innerHTML=h;
  artWire(box);
}
// Кнопка «Написать статью» у запроса
function artBtn(q){ return '<button type="button" class="ws-art" data-q="'+esc(q)+'" title="Написать SEO-статью по запросу">✎ статья</button>'; }
function artWire(box){ box.querySelectorAll('.ws-art').forEach(function(b){ b.addEventListener('click',function(e){ e.stopPropagation(); artFromKeyword(b.getAttribute('data-q')); }); }); }

// ── Память удалённых подсказок Wordstat (kind 'phrase' → excluded) ──
function wsNorm(s){ return String(s||'').toLowerCase().replace(/ё/g,'е').replace(/[^a-zа-я0-9 ]/gi,' ').replace(/\s+/g,' ').trim(); }
function wsToks(s){ return wsNorm(s).split(' ').filter(function(w){ return w.length>=4; }); }
// Список исключённых фраз проекта (из общей памяти KN_MAP)
function wsExcluded(){ var out=[]; Object.keys(KN_MAP).forEach(function(k){ if(KN_MAP[k]==='excluded'){ var i=k.indexOf('\u0001'); if(k.slice(0,i)==='phrase') out.push(k.slice(i+1)); } }); return out; }
// Прятать ли подсказку: если она удалена или похожа на удалённую (общее значимое слово,
// которого нет в базовой фразе — напр. удалили «персен отзывы», прячем «персен отзывы реальные»,
// но «амоксиклав отзывы» остаётся).
function wsHidden(phrase, base){
  if(knGet('phrase',phrase)==='excluded') return true;
  var exs=wsExcluded(); if(!exs.length) return false;
  var np=wsNorm(phrase), baseT={}; wsToks(base).forEach(function(t){ baseT[t]=1; });
  var cand=wsToks(phrase);
  for(var i=0;i<exs.length;i++){
    if(wsNorm(exs[i])===np) return true;
    var exT=wsToks(exs[i]);
    for(var a=0;a<cand.length;a++){ if(baseT[cand[a]]) continue;
      for(var b=0;b<exT.length;b++){ if(cand[a]===exT[b]) return true; } }
  }
  return false;
}

// Спрос по конкретной фразе: общая частота, динамика по месяцам, похожие запросы
function loadWordstatPhrase(phrase){
  var box=document.getElementById('wsBox'); if(!box) return;
  box.innerHTML='<div class="muted" style="font-size:13px">Считаю спрос по «'+esc(phrase)+'»…</div>';
  fetch('/api/wordstat.php?project='+CUR.pid+'&phrase='+encodeURIComponent(phrase),{credentials:'include'})
    .then(function(r){return r.json();})
    .then(function(d){
      if(d && d.enabled===false){ box.innerHTML='<div class="muted" style="font-size:13px">Wordstat пока не подключён (нет API-ключа).</div>'; return; }
      if(!d.ok){ box.innerHTML='<div class="notice err">'+esc(d.error||'Ошибка')+'</div>'; return; }
      knEnsure(function(){ renderWordstatPhrase(d); knWire(); });
    })
    .catch(function(){ box.innerHTML='<div class="notice err">Ошибка сети</div>'; });
}

function renderWordstatPhrase(d){
  var box=document.getElementById('wsBox'); if(!box) return;
  var top=d.top||{}, dyn=d.dynamics||[];
  var h='<div class="ws-back"><a href="#" id="wsBack" class="muted">← к запросам сайта</a></div>';
  if(d.mode==='page' && d.pageUrl){
    h+='<div class="ws-total" style="font-size:13px;margin-bottom:6px">Идеи для расширения страницы <a href="'+esc(d.pageUrl)+'" target="_blank" rel="noopener" class="mono">'+esc(d.pageUrl)+' ↗</a><br>тема: «'+esc(d.phrase)+'»</div>';
  }
  h+='<div class="ws-total">Спрос по «'+esc(d.phrase)+'»: <b>'+nf(top.total)+'</b> <span class="muted">показов/мес</span> '+artBtn(d.phrase)+'</div>';
  // Мини-график динамики по месяцам
  if(dyn.length){
    var mx=Math.max.apply(null, dyn.map(function(p){return p.count||0;}))||1;
    h+='<div class="ws-dyn">'+dyn.map(function(p){
      var hh=Math.max(4, Math.round((p.count/mx)*46));
      return '<span class="ws-bar" title="'+esc(p.date)+': '+nf(p.count)+'"><i style="height:'+hh+'px"></i><em>'+esc((p.date||'').slice(5))+'</em></span>';
    }).join('')+'</div>';
  }
  // Похожие запросы — что ещё ищут по теме (вектор развития). Список с иконкой удаления;
  // удалённые и похожие на них больше не показываем (память проекта).
  if(top.associations && top.associations.length){
    var assoc=top.associations.slice(0,30).filter(function(a){ return !wsHidden(a.phrase, d.phrase); }).slice(0,20);
    if(assoc.length){
      h+='<div class="ws-sub">Ещё ищут по теме <span class="muted" style="font-weight:400;text-transform:none">— нажмите на запрос, чтобы проверить спрос; × убирает похожие из подсказок</span></div>';
      h+='<div class="ws-sug-list">'+assoc.map(function(a){
        return '<div class="ws-sug-row kn-row"><span class="ws-sug-q" data-p="'+esc(a.phrase)+'" title="'+esc(a.phrase)+'">'+esc(a.phrase)+'</span>'+
          '<span class="ws-sug-f">'+nf(a.count)+'</span>'+knBtns('phrase',a.phrase,'wordstat')+'</div>';
      }).join('')+'</div>';
    }
  }
  // Запросы, содержащие фразу (тоже прячем удалённые/похожие)
  if(top.results && top.results.length){
    var res=top.results.filter(function(rr){ return !wsHidden(rr.phrase, d.phrase); }).slice(0,25);
    if(res.length){
      h+='<div class="ws-sub">Запросы с этой фразой</div><div class="ws-sug-list">'+
        res.map(function(rr){return '<div class="ws-sug-row kn-row"><span class="ws-sug-q" data-p="'+esc(rr.phrase)+'" title="'+esc(rr.phrase)+'">'+esc(rr.phrase)+'</span><span class="ws-sug-f">'+nf(rr.count)+'</span>'+knBtns('phrase',rr.phrase,'wordstat')+'</div>';}).join('')+'</div>';
    }
  }
  box.innerHTML=h;
  var back=document.getElementById('wsBack'); if(back) back.addEventListener('click',function(e){ e.preventDefault(); loadWordstat(); });
  box.querySelectorAll('.ws-sug-q').forEach(function(c){ c.addEventListener('click',function(){ var p=c.getAttribute('data-p'); var inp=document.getElementById('wsPhrase'); if(inp) inp.value=p; loadWordstatPhrase(p); }); });
  artWire(box);
}

// ── Вкладка «Статьи»: генерация SEO-статей (DeepSeek) и ревью черновиков ──
var ART_STATUS={draft:'Черновик', ready:'К публикации', published:'Опубликовано'};
var ART_CUR=null;
// Сгенерировать статью по ключу: переключаемся на вкладку и показываем прогресс
function artFromKeyword(kw){
  if(!kw) return;
  BLK_LOADED.art=true; tabActivate('art'); // флаг до переключения — чтобы не запустилась загрузка списка поверх прогресса
  var box=document.getElementById('artBox'); if(box) box.innerHTML='<div class="muted" style="font-size:13px">DeepSeek пишет статью по «'+esc(kw)+'»… Это занимает 20–40 секунд.</div>';
  fetch('/api/articles.php',{method:'POST',headers:{'Content-Type':'application/json'},credentials:'include',
    body:JSON.stringify({project:CUR.pid,action:'generate',keyword:kw})})
    .then(function(r){return r.json();})
    .then(function(d){
      if(!d.ok){ if(box){ box.innerHTML='<div class="notice err">'+esc(d.error==='no_ai_key'?'Не настроен ключ DeepSeek':(d.error||'Ошибка'))+'</div><div style="margin-top:10px"><a href="#" id="artBack2" class="muted">← к списку статей</a></div>'; var b2=document.getElementById('artBack2'); if(b2) b2.addEventListener('click',function(e){e.preventDefault();loadArticles();}); } return; }
      renderArticleView(d.article);
    })
    .catch(function(){ if(box) box.innerHTML='<div class="notice err">Ошибка сети</div>'; });
}
// Список статей проекта
function loadArticles(){
  var box=document.getElementById('artBox'); if(!box) return;
  BLK_LOADED.art=true;
  box.innerHTML='<div class="muted" style="font-size:13px">Загружаю…</div>';
  fetch('/api/articles.php?project='+CUR.pid,{credentials:'include'})
    .then(function(r){return r.json();})
    .then(function(d){ if(!d.ok){ box.innerHTML='<div class="notice err">'+esc(d.error||'Ошибка')+'</div>'; return; } renderArticlesList(d.articles||[]); })
    .catch(function(){ box.innerHTML='<div class="notice err">Ошибка сети</div>'; });
}
function artPill(s){ return '<span class="art-pill art-'+s+'">'+(ART_STATUS[s]||s)+'</span>'; }
function renderArticlesList(items){
  var box=document.getElementById('artBox'); if(!box) return;
  if(!items.length){ box.innerHTML='<div class="muted" style="font-size:13px">Пока нет статей. Откройте вкладку «Wordstat» и нажмите «✎ статья» у нужного запроса.</div>'; return; }
  var h='<div class="art-tbl"><div class="art-tr art-th"><span>Статья</span><span>Запрос</span><span>Статус</span><span>Обновлена</span><span></span></div>';
  items.forEach(function(a){
    h+='<div class="art-tr" data-id="'+a.id+'">'+
       '<span class="art-title">'+esc(a.title||'(без заголовка)')+'</span>'+
       '<span class="muted" title="'+esc(a.keyword)+'">'+esc(a.keyword)+'</span>'+
       '<span>'+artPill(a.status)+'</span>'+
       '<span class="muted">'+esc((a.updated_at||'').replace('T',' ').slice(0,16))+'</span>'+
       '<span class="art-row-act"><button type="button" class="btn btn-ghost mini art-open" data-id="'+a.id+'">Открыть</button>'+
       '<button type="button" class="art-del" data-id="'+a.id+'" title="Удалить">✕</button></span></div>';
  });
  h+='</div>';
  box.innerHTML=h;
  box.querySelectorAll('.art-open').forEach(function(b){ b.addEventListener('click',function(){ openArticle(+b.getAttribute('data-id')); }); });
  box.querySelectorAll('.art-del').forEach(function(b){ b.addEventListener('click',function(){ artDelete(+b.getAttribute('data-id')); }); });
}
function openArticle(id){
  var box=document.getElementById('artBox'); if(box) box.innerHTML='<div class="muted" style="font-size:13px">Загружаю…</div>';
  fetch('/api/articles.php?project='+CUR.pid+'&id='+id,{credentials:'include'})
    .then(function(r){return r.json();})
    .then(function(d){ if(!d.ok){ box.innerHTML='<div class="notice err">'+esc(d.error||'Ошибка')+'</div>'; return; } renderArticleView(d.article); })
    .catch(function(){ box.innerHTML='<div class="notice err">Ошибка сети</div>'; });
}
function renderArticleView(a){
  var box=document.getElementById('artBox'); if(!box) return;
  ART_CUR=a;
  var statusSel='<select id="artStatus" class="an-select">'+['draft','ready','published'].map(function(s){return '<option value="'+s+'"'+(a.status===s?' selected':'')+'>'+ART_STATUS[s]+'</option>';}).join('')+'</select>';
  var h='<div class="ws-back"><a href="#" id="artBack" class="muted">← к списку статей</a></div>';
  h+='<div class="muted" style="font-size:12.5px;margin-bottom:4px">Запрос: «'+esc(a.keyword||'')+'»</div>';
  if(a.topic_warn) h+='<div class="notice warn" style="margin-bottom:10px">Похоже, статья отклонилась от запроса «'+esc(a.keyword||'')+'». Проверьте текст и при необходимости перегенерируйте или поправьте вручную.</div>';
  // Блок перегенерации по уточнениям
  h+='<div class="art-regen"><label class="art-lbl" style="margin-top:0">Уточнения и правки (перегенерация)</label>'+
     '<textarea id="artRegen" class="art-inp" rows="3" placeholder="Что изменить: тон, акценты, добавить или убрать разделы, важные факты, нужные ссылки. Тема запроса «'+esc(a.keyword||'')+'» сохранится. Можно оставить пустым — просто перепишет заново."></textarea>'+
     '<div style="margin-top:8px"><button type="button" class="btn btn-primary mini" id="artRegenBtn">Перегенерировать по уточнениям</button> <span class="muted" id="artRegenMsg" style="font-size:12.5px;margin-left:8px"></span></div></div>';
  h+='<div class="art-edit">';
  h+='<label class="art-lbl">Заголовок (H1)</label><input type="text" id="artTitle" class="art-inp" value="'+esc(a.title||'')+'">';
  h+='<label class="art-lbl">URL (slug)</label><input type="text" id="artSlug" class="art-inp" value="'+esc(a.slug||'')+'">';
  h+='<div class="art-statusrow"><label class="art-lbl" style="margin:0">Статус</label>'+statusSel+'</div>';
  h+='<label class="art-lbl">Meta title</label><input type="text" id="artMTitle" class="art-inp" value="'+esc(a.meta_title||'')+'" maxlength="70">';
  h+='<label class="art-lbl">Meta description</label><textarea id="artMDesc" class="art-inp" rows="2" maxlength="180">'+esc(a.meta_desc||'')+'</textarea>';
  h+='<label class="art-lbl">Тело статьи (HTML)</label><textarea id="artBody" class="art-inp art-code" rows="14">'+esc(a.body_html||'')+'</textarea>';
  h+='<label class="art-lbl">Промт для картинки (ChatGPT/DALL-E)</label><textarea id="artImg" class="art-inp" rows="3">'+esc(a.img_prompt||'')+'</textarea>';
  h+='<div class="art-actions">'+
     '<button type="button" class="btn btn-primary mini" id="artSave">Сохранить</button>'+
     '<button type="button" class="btn btn-ghost mini" id="artCopyHtml">Скопировать HTML</button>'+
     '<button type="button" class="btn btn-ghost mini" id="artCopyLd">Скопировать микроразметку</button>'+
     '<button type="button" class="btn btn-ghost mini" id="artCopyImg">Скопировать промт картинки</button>'+
     '<span class="muted art-saved" id="artSaved"></span></div>';
  h+='</div>';
  h+='<div class="art-prev-h">Предпросмотр</div><div class="art-prev"><h1>'+esc(a.title||'')+'</h1>'+(a.body_html||'')+'</div>';
  h+='<div class="muted" style="font-size:12px;margin-top:10px">Публикация в Flexbe: отметьте статус «К публикации» и дайте команду опубликовать готовые. Микроразметка Article+FAQ собрана автоматически.</div>';
  box.innerHTML=h;
  document.getElementById('artBack').addEventListener('click',function(e){ e.preventDefault(); loadArticles(); });
  document.getElementById('artSave').addEventListener('click',artSave);
  var regenBtn=document.getElementById('artRegenBtn');
  if(regenBtn) regenBtn.addEventListener('click',function(){
    if(!ART_CUR) return;
    var instr=val('artRegen'), btn=this, msg=document.getElementById('artRegenMsg');
    btn.disabled=true; var old=btn.textContent; btn.textContent='Перегенерирую…';
    if(msg) msg.textContent='DeepSeek переписывает статью, 20-40 секунд…';
    fetch('/api/articles.php',{method:'POST',headers:{'Content-Type':'application/json'},credentials:'include',
      body:JSON.stringify({project:CUR.pid,action:'regenerate',id:ART_CUR.id,instructions:instr})})
      .then(function(r){return r.json();})
      .then(function(d){
        if(!d.ok){ btn.disabled=false; btn.textContent=old; if(msg) msg.textContent=(d.error==='no_ai_key'?'Не настроен ключ DeepSeek':(d.error||'Ошибка')); return; }
        renderArticleView(d.article); // перерисуем черновик с новым текстом
      })
      .catch(function(){ btn.disabled=false; btn.textContent=old; if(msg) msg.textContent='Ошибка сети'; });
  });
  document.getElementById('artCopyHtml').addEventListener('click',function(){ artCopy(document.getElementById('artBody').value, this); });
  document.getElementById('artCopyLd').addEventListener('click',function(){ artCopy('<script type="application/ld+json">\\n'+(ART_CUR.schema_jsonld||'')+'\\n<\\/script>', this); });
  document.getElementById('artCopyImg').addEventListener('click',function(){ artCopy(document.getElementById('artImg').value, this); });
}
function artSave(){
  if(!ART_CUR) return;
  var fields={ title:val('artTitle'), slug:val('artSlug'), status:val('artStatus'),
    meta_title:val('artMTitle'), meta_desc:val('artMDesc'), body_html:val('artBody'), img_prompt:val('artImg') };
  var s=document.getElementById('artSaved'); if(s) s.textContent='Сохраняю…';
  fetch('/api/articles.php',{method:'POST',headers:{'Content-Type':'application/json'},credentials:'include',
    body:JSON.stringify({project:CUR.pid,action:'update',id:ART_CUR.id,fields:fields})})
    .then(function(r){return r.json();})
    .then(function(d){ if(d.ok){ ART_CUR=d.article; if(s) s.textContent='Сохранено'; setTimeout(function(){ if(s) s.textContent=''; },2000); } else if(s) s.textContent='Ошибка'; })
    .catch(function(){ if(s) s.textContent='Ошибка сети'; });
}
function artDelete(id){
  if(!confirm('Удалить статью безвозвратно?')) return;
  fetch('/api/articles.php',{method:'POST',headers:{'Content-Type':'application/json'},credentials:'include',
    body:JSON.stringify({project:CUR.pid,action:'delete',id:id})})
    .then(function(r){return r.json();}).then(function(){ loadArticles(); }).catch(function(){ loadArticles(); });
}
function val(id){ var el=document.getElementById(id); return el?el.value:''; }
function artCopy(text, btn){
  var done=function(){ var t=btn.textContent; btn.textContent='Скопировано'; setTimeout(function(){ btn.textContent=t; },1500); };
  if(navigator.clipboard && navigator.clipboard.writeText){ navigator.clipboard.writeText(text).then(done).catch(function(){ artCopyFallback(text); done(); }); }
  else { artCopyFallback(text); done(); }
}
function artCopyFallback(text){ var ta=document.createElement('textarea'); ta.value=text; document.body.appendChild(ta); ta.select(); try{ document.execCommand('copy'); }catch(e){} document.body.removeChild(ta); }

// ── Вкладка «Обход сайта»: аккуратный обход всех страниц по списку из Метрики ──
var CRAWL_RUN=false, CRAWL_CID=null;
function loadCrawl(){
  var box=document.getElementById('crawlBox'); if(!box) return;
  BLK_LOADED.crawl=true;
  fetch('/api/crawl.php?project='+CUR.pid,{credentials:'include'})
    .then(function(r){return r.json();})
    .then(function(d){ if(!d.ok){ box.innerHTML='<div class="notice err">'+esc(d.error||'Ошибка')+'</div>'; return; } renderCrawl(d); })
    .catch(function(){ box.innerHTML='<div class="notice err">Ошибка сети</div>'; });
}
function crawlProgHtml(done,total){
  var pct=total>0?Math.round(done/total*100):0;
  return '<div class="crawl-prog"><div class="crawl-bar"><i style="width:'+pct+'%"></i></div>'+
    '<div class="muted" style="font-size:12.5px;margin-top:5px">Обойдено '+done+' из '+total+' ('+pct+'%)</div></div>';
}
function crawlSummaryHtml(s){
  if(!s) return '';
  function cell(label,val,bad){ return '<div class="crawl-kpi'+(bad&&val>0?' bad':'')+'"><div class="crawl-kpi-v">'+val+'</div><div class="crawl-kpi-l">'+label+'</div></div>'; }
  var h='<div class="crawl-sum">'+
    cell('Обойдено',s.crawled,false)+cell('Отвечают',s.ok,false)+cell('Битые',s.broken,true)+
    cell('Без Title',s.noTitle,true)+cell('Без Description',s.noDesc,true)+cell('noindex',s.noindex,true)+
    cell('Дубли Title',s.dupTitles,true)+cell('Мало текста',s.thin,true)+cell('Без H1',s.noH1,true)+cell('Много H1',s.multiH1,true)+
    '</div>';
  if(s.brokenList&&s.brokenList.length){
    h+='<div class="ws-sub">Битые страницы</div><div class="ws-sug-list">'+
      s.brokenList.map(function(b){return '<div class="ws-sug-row"><span class="ws-sug-q" title="'+esc(b.url)+'">'+esc(b.url)+'</span><span class="ws-sug-f">код '+b.status+'</span></div>';}).join('')+'</div>';
  }
  return h;
}
function renderCrawl(d){
  var box=document.getElementById('crawlBox'); if(!box) return;
  if(!d.linked){ box.innerHTML='<div class="muted" style="font-size:13px">Для обхода нужна подключённая Яндекс Метрика — из неё берётся список страниц сайта.</div>'; return; }
  var lt=d.latest||{}, running=(lt.exists&&lt.status==='running'&&lt.done<lt.total);
  var h='<div class="ws-hint muted" style="margin-bottom:10px">Берём список реальных страниц сайта из Метрики (только ваш домен, без меток и параметров) и аккуратно обходим их с паузой между запросами. Проверяем: ответ страницы, Title/Description, H1, объём текста, noindex, дубли. Обход идёт порциями, можно остановить в любой момент.</div>';
  h+='<label class="crawl-toggle"><input type="checkbox" id="crawlEnable"'+(d.enabled?' checked':'')+'> <b>Включить полный обход сайта</b></label>';
  if(d.enabled){
    h+='<div class="crawl-opts"><label class="muted" style="font-size:13px">Брать страницы с просмотрами от <input type="number" id="crawlMinPv" value="'+(d.min_pv||2)+'" min="1" max="1000" style="width:74px"> за последний год</label></div>';
    h+='<div class="row-actions" style="margin-top:12px" id="crawlActions">';
    if(running){
      h+='<button class="btn btn-primary mini" id="crawlResume" type="button">Продолжить обход</button>';
    } else {
      h+='<button class="btn btn-primary mini" id="crawlStart" type="button">'+(lt.exists?'Запустить заново':'Запустить обход')+'</button>';
    }
    h+='<button class="btn btn-ghost mini" id="crawlStop" type="button" style="display:none">Остановить</button>';
    h+='<span class="muted" id="crawlMsg" style="font-size:12.5px;margin-left:8px"></span></div>';
    h+='<div id="crawlProg" style="margin-top:12px">'+(lt.exists?crawlProgHtml(lt.done,lt.total):'')+'</div>';
    h+='<div id="crawlSummary" style="margin-top:14px">'+((lt.summary&&lt.done>0)?crawlSummaryHtml(lt.summary):'')+'</div>';
  }
  box.innerHTML=h;
  var en=document.getElementById('crawlEnable');
  if(en) en.addEventListener('change',function(){ crawlToggle(en.checked); });
  var st=document.getElementById('crawlStart'); if(st) st.addEventListener('click',crawlStart);
  var rs=document.getElementById('crawlResume'); if(rs) rs.addEventListener('click',function(){ CRAWL_CID=lt.crawl_id; crawlBeginLoop(); });
  var sp=document.getElementById('crawlStop'); if(sp) sp.addEventListener('click',function(){ CRAWL_RUN=false; });
}
function crawlToggle(enabled){
  var mp=document.getElementById('crawlMinPv');
  fetch('/api/crawl.php',{method:'POST',headers:{'Content-Type':'application/json'},credentials:'include',
    body:JSON.stringify({project:CUR.pid,action:'toggle',enabled:enabled,min_pv:mp?+mp.value:undefined})})
    .then(function(r){return r.json();}).then(function(){ loadCrawl(); }).catch(function(){ loadCrawl(); });
}
function crawlStart(){
  var msg=document.getElementById('crawlMsg'), btn=document.getElementById('crawlStart');
  var mp=document.getElementById('crawlMinPv');
  if(btn){ btn.disabled=true; }
  if(msg) msg.textContent='Собираю список страниц из Метрики…';
  // сначала сохраняем порог, потом стартуем
  fetch('/api/crawl.php',{method:'POST',headers:{'Content-Type':'application/json'},credentials:'include',
    body:JSON.stringify({project:CUR.pid,action:'toggle',enabled:true,min_pv:mp?+mp.value:undefined})})
    .then(function(){ return fetch('/api/crawl.php',{method:'POST',headers:{'Content-Type':'application/json'},credentials:'include',
      body:JSON.stringify({project:CUR.pid,action:'start'})}); })
    .then(function(r){return r.json();})
    .then(function(d){
      if(btn) btn.disabled=false;
      if(!d.ok){ if(msg) msg.textContent=(d.error==='no_pages'?'В Метрике не нашлось страниц под порогом — снизьте порог просмотров.':(d.error==='disabled'?'Сначала включите обход.':(d.error||'Ошибка'))); return; }
      CRAWL_CID=d.crawl_id;
      var prog=document.getElementById('crawlProg'); if(prog) prog.innerHTML=crawlProgHtml(0,d.total);
      if(msg) msg.textContent='Нашёл '+d.total+' страниц'+(d.raw_total?(' (всего вариантов URL в Метрике: '+d.raw_total+')'):'')+'. Обхожу…';
      var sum=document.getElementById('crawlSummary'); if(sum) sum.innerHTML='';
      crawlBeginLoop();
    })
    .catch(function(){ if(btn) btn.disabled=false; if(msg) msg.textContent='Ошибка сети'; });
}
function crawlBeginLoop(){
  CRAWL_RUN=true;
  var start=document.getElementById('crawlStart'), resume=document.getElementById('crawlResume'), stop=document.getElementById('crawlStop');
  if(start) start.style.display='none'; if(resume) resume.style.display='none'; if(stop) stop.style.display='';
  crawlStep();
}
function crawlStep(){
  if(!CRAWL_RUN||!CRAWL_CID){ return; }
  fetch('/api/crawl.php',{method:'POST',headers:{'Content-Type':'application/json'},credentials:'include',
    body:JSON.stringify({project:CUR.pid,action:'step',crawl_id:CRAWL_CID,batch:20})})
    .then(function(r){return r.json();})
    .then(function(d){
      if(!d.ok){ CRAWL_RUN=false; var m=document.getElementById('crawlMsg'); if(m) m.textContent=d.error||'Ошибка обхода'; return; }
      var prog=document.getElementById('crawlProg'); if(prog) prog.innerHTML=crawlProgHtml(d.done,d.total);
      if(d.finished){ CRAWL_RUN=false; var m2=document.getElementById('crawlMsg'); if(m2) m2.textContent='Готово. Обойдено '+d.done+' страниц. Задачи обновлены во вкладке «Задачи».';
        // автоматически пересобираем задачи из свежего обхода
        fetch('/api/tasks.php',{method:'POST',headers:{'Content-Type':'application/json'},credentials:'include',body:JSON.stringify({project:CUR.pid,action:'generate'})}).catch(function(){});
        loadCrawl(); return; }
      if(CRAWL_RUN) setTimeout(crawlStep, 300); // небольшая пауза между батчами
    })
    .catch(function(){ CRAWL_RUN=false; var m=document.getElementById('crawlMsg'); if(m) m.textContent='Ошибка сети, обход приостановлен. Нажмите «Продолжить».'; loadCrawl(); });
}

// ── Вкладка «Задачи»: канбан правок по страницам (из обхода, правила без ИИ) ──
var TASK_COLS=[['plan','План'],['doing','В работе'],['done','Выполнено']];
var TASK_PRIO=['', 'Критично', 'Средне', 'Низкий'];
var FLEXBE_ON=false; // подключён ли Flexbe к текущему проекту (для кнопки «Применить»)
function loadTasks(){
  var box=document.getElementById('tasksBox'); if(!box) return;
  BLK_LOADED.ai=true;
  fetch('/api/tasks.php?project='+CUR.pid,{credentials:'include'})
    .then(function(r){return r.json();})
    .then(function(d){ if(!d.ok){ box.innerHTML='<div class="notice err">'+esc(d.error||'Ошибка')+'</div>'; return; } FLEXBE_ON=!!d.flexbe; renderTasks(d.board); })
    .catch(function(){ box.innerHTML='<div class="notice err">Ошибка сети</div>'; });
}
// ── Аудит: обход всех страниц по Метрике + сборка задач (в одной кнопке) ──
var AUDIT_RUN=false, AUDIT_CID=null;
function tasksAuditProg(done,total,note){
  var el=document.getElementById('tasksAuditBar'); if(!el) return;
  var pct=total>0?Math.round(done/total*100):0;
  el.innerHTML='<div class="crawl-bar"><i style="width:'+pct+'%"></i></div>'+
    '<div class="muted" style="font-size:12.5px;margin-top:5px">'+esc(note||('Аудит: обойдено '+done+' из '+total+' ('+pct+'%)'))+'</div>';
}
function tasksAudit(){
  var box=document.getElementById('tasksBox'), b=document.getElementById('tasksAudit');
  if(AUDIT_RUN){ AUDIT_RUN=false; if(b) b.textContent='Аудит'; return; } // повторный клик — стоп
  if(b){ b.textContent='Остановить'; }
  if(box) box.innerHTML='<div id="tasksAuditBar" class="crawl-prog" style="max-width:520px;margin-bottom:14px"></div><div id="tasksKanbanHost"></div>';
  tasksAuditProg(0,0,'Собираю список страниц из Метрики…');
  // Включаем обход (на случай если выключен) и стартуем
  fetch('/api/crawl.php',{method:'POST',headers:{'Content-Type':'application/json'},credentials:'include',
    body:JSON.stringify({project:CUR.pid,action:'toggle',enabled:true})})
    .then(function(){ return fetch('/api/crawl.php',{method:'POST',headers:{'Content-Type':'application/json'},credentials:'include',
      body:JSON.stringify({project:CUR.pid,action:'start'})}); })
    .then(function(r){return r.json();})
    .then(function(d){
      if(!d.ok){ if(b) b.textContent='Аудит';
        var msg=(d.error==='metrika_not_linked')?'Для аудита подключите Яндекс Метрику - из неё берётся список страниц.':(d.error==='no_pages'?'В Метрике не нашлось страниц сайта.':(d.error==='no_domain'?'У проекта не задан адрес сайта.':(d.error||'Ошибка')));
        if(box) box.innerHTML='<div class="notice err">'+esc(msg)+'</div>'; return; }
      AUDIT_CID=d.crawl_id; AUDIT_RUN=true;
      tasksAuditProg(0,d.total,'Нашёл '+d.total+' страниц. Обхожу…');
      tasksAuditStep();
    })
    .catch(function(){ if(b) b.textContent='Аудит'; if(box) box.innerHTML='<div class="notice err">Ошибка сети</div>'; });
}
function tasksAuditStep(){
  if(!AUDIT_RUN||!AUDIT_CID){ var b=document.getElementById('tasksAudit'); if(b) b.textContent='Аудит'; return; }
  fetch('/api/crawl.php',{method:'POST',headers:{'Content-Type':'application/json'},credentials:'include',
    body:JSON.stringify({project:CUR.pid,action:'step',crawl_id:AUDIT_CID,batch:20})})
    .then(function(r){return r.json();})
    .then(function(d){
      if(!d.ok){ AUDIT_RUN=false; var b=document.getElementById('tasksAudit'); if(b) b.textContent='Аудит'; return; }
      tasksAuditProg(d.done,d.total);
      if(d.finished){ AUDIT_RUN=false; var b2=document.getElementById('tasksAudit'); if(b2) b2.textContent='Аудит';
        tasksAuditProg(d.done,d.total,'Готово: '+d.done+' страниц. Собираю задачи…');
        fetch('/api/tasks.php',{method:'POST',headers:{'Content-Type':'application/json'},credentials:'include',body:JSON.stringify({project:CUR.pid,action:'generate'})})
          .then(function(r){return r.json();}).then(function(){ loadTasks(); });
        return; }
      if(AUDIT_RUN) setTimeout(tasksAuditStep, 300);
    })
    .catch(function(){ AUDIT_RUN=false; var b=document.getElementById('tasksAudit'); if(b) b.textContent='Аудит'; });
}
// Как исправить — описание по типу задачи (для модалки)
var TASK_HELP={
  'broken':'Страница вернула ошибку и недоступна для поисковика. Если страница удалена - настройте 301-редирект на близкую по смыслу или закройте её от индексации. Если должна работать - почините на стороне сайта.',
  'noindex':'В коде страницы стоит запрет индексации (meta robots noindex). Если страница должна быть в поиске - уберите noindex в настройках страницы или шаблона.',
  'no-title':'У страницы нет тега Title. Задайте уникальный заголовок на 50-60 символов с ключевым запросом этой страницы.',
  'dup-title':'Title повторяет другую страницу. Поисковику трудно их различить. Сделайте уникальный заголовок под смысл именно этой страницы - добавьте уточнение (раздел, город, выгоду).',
  'no-h1':'На странице нет заголовка H1. Добавьте один H1, который отражает тему страницы (обычно совпадает по смыслу с Title).',
  'no-desc':'Нет мета-описания (description). Добавьте описание на 120-160 символов: суть страницы + призыв. Оно влияет на кликабельность в выдаче.',
  'multi-h1':'На странице несколько H1. Оставьте один главный заголовок, остальные замените на H2/H3 по структуре.',
  'thin':'Мало текста - странице трудно ранжироваться. Добавьте полезное содержание (от 300-500 слов): опишите услугу или тему, ответьте на вопросы пользователя.'
};
var TASK_MAP={};
function taskCardHtml(t){
  var pr=+t.priority||2;
  var warn=(t.recheck==='failed' && t.status==='done')?'<span class="task-flag" title="Перепроверил - проблема ещё на странице">!</span>':'';
  var host=''; try{ host=esc(t.url.replace(/^https?:\/\//,'')); }catch(e){ host=esc(t.url||''); }
  return '<div class="task-card prio'+pr+'" draggable="true" data-id="'+t.id+'">'+
    '<div class="task-title">'+esc(t.title)+warn+'</div>'+
    '<div class="task-url">'+host+'</div></div>';
}
function renderTasks(board){
  var host=document.getElementById('tasksKanbanHost')||document.getElementById('tasksBox'); if(!host) return;
  var cols=board.columns||{};
  TASK_MAP={};
  var total=0; TASK_COLS.forEach(function(c){ (cols[c[0]]||[]).forEach(function(t){ TASK_MAP[t.id]=t; total++; }); });
  if(!total){ host.innerHTML='<div class="muted" style="font-size:13px">Задач пока нет. Нажмите «Аудит» - система аккуратно обойдёт все страницы сайта (список берём из Метрики) и соберёт задачи по найденным проблемам.</div>'; return; }
  var h='<div class="ws-hint muted" style="margin-bottom:10px">Клик по карточке - что нужно сделать. Перетаскивание в «Выполнено» запускает автоперепроверку: исправлено - задача уедет в Архив с датой, нет - останется с пометкой.</div>';
  h+='<div class="kanban">';
  TASK_COLS.forEach(function(c){
    var list=cols[c[0]]||[];
    h+='<div class="kan-col" data-col="'+c[0]+'"><div class="kan-h">'+c[1]+' <span class="kan-cnt">'+list.length+'</span></div>'+
       '<div class="kan-body" data-col="'+c[0]+'">'+list.map(taskCardHtml).join('')+'</div></div>';
  });
  h+='</div>';
  host.innerHTML=h;
  wireKanban(host);
  // Обновляем счётчик на кнопке «Архив»
  var ab=document.getElementById('tasksArchBtn'); if(ab) ab.textContent='Архив'+(board.archived>0?' ('+board.archived+')':'');
}
// Иконка-метка типа проблемы для архива
var TASK_TYPE_RU={'broken':'Битая страница','noindex':'Закрыта от индексации','no-title':'Нет Title','dup-title':'Дубль Title','no-h1':'Нет H1','multi-h1':'Несколько H1','no-desc':'Нет Description','thin':'Мало текста'};
function tasksLoadArchive(){
  var host=document.getElementById('tasksKanbanHost')||document.getElementById('tasksBox'); if(!host) return;
  host.innerHTML='<div class="muted" style="font-size:13px">Загружаю архив…</div>';
  fetch('/api/tasks.php?project='+CUR.pid+'&view=archive',{credentials:'include'})
    .then(function(r){return r.json();})
    .then(function(d){
      if(!d.ok){ host.innerHTML='<div class="notice err">'+esc(d.error||'Ошибка')+'</div>'; return; }
      var items=d.items||[];
      var h='<div class="ws-hint muted" style="margin-bottom:10px">Завершённые задачи (исправлены и проверены). <a href="#" id="tasksBackBoard">← к доске</a></div>';
      if(!items.length){ h+='<div class="muted" style="font-size:13px">В архиве пока пусто.</div>'; }
      else {
        h+='<div class="arch-list">'+items.map(function(t){
          var dt=t.closed_at?esc(String(t.closed_at).slice(0,10)):'';
          var ty=TASK_TYPE_RU[t.type]||t.type;
          return '<div class="arch-row"><span class="arch-dt">'+dt+'</span>'+
            '<span class="arch-ty">'+esc(ty)+'</span>'+
            '<a class="arch-url" href="'+esc(t.url)+'" target="_blank" rel="noopener">'+esc(t.url)+' ↗</a></div>';
        }).join('')+'</div>';
      }
      host.innerHTML=h;
      var bk=document.getElementById('tasksBackBoard'); if(bk) bk.addEventListener('click',function(e){ e.preventDefault(); loadTasks(); });
    })
    .catch(function(){ host.innerHTML='<div class="notice err">Ошибка сети</div>'; });
}
function wireKanban(box){
  var dragId=null, moved=false;
  box.querySelectorAll('.task-card').forEach(function(card){
    card.addEventListener('dragstart',function(e){ dragId=card.getAttribute('data-id'); moved=true; card.classList.add('dragging'); try{ e.dataTransfer.setData('text/plain',dragId); e.dataTransfer.effectAllowed='move'; }catch(x){} });
    card.addEventListener('dragend',function(){ card.classList.remove('dragging'); setTimeout(function(){ moved=false; },50); });
    card.addEventListener('click',function(){ if(moved) return; var t=TASK_MAP[card.getAttribute('data-id')]; if(t) taskOpenModal(t); });
  });
  box.querySelectorAll('.kan-body').forEach(function(zone){
    zone.addEventListener('dragover',function(e){ e.preventDefault(); zone.classList.add('over'); });
    zone.addEventListener('dragleave',function(){ zone.classList.remove('over'); });
    zone.addEventListener('drop',function(e){ e.preventDefault(); zone.classList.remove('over');
      var id=dragId||(e.dataTransfer&&e.dataTransfer.getData('text/plain')); if(!id) return;
      taskMove(id, zone.getAttribute('data-col'), zone);
    });
  });
}
// Короткое описание проблемы (левая колонка таблицы)
var TASK_PROBLEM={
  'broken':'Страница недоступна (ошибка ответа) - поисковик её не индексирует.',
  'noindex':'Стоит запрет индексации (noindex) - страница не попадёт в поиск.',
  'no-title':'У страницы нет тега Title.',
  'dup-title':'Title совпадает с другой страницей - поисковику трудно их различить.',
  'no-h1':'На странице нет заголовка H1.',
  'no-desc':'Нет мета-описания (description).',
  'multi-h1':'На странице несколько заголовков H1.',
  'thin':'Мало текста - странице трудно ранжироваться.'
};
var TASK_AI_FIX={'no-title':1,'dup-title':1,'no-desc':1,'no-h1':1,'multi-h1':1,'thin':1};
// Какие типы можно применить на сайте через Flexbe и в какое мета-поле
var TASK_APPLY_FIELD={'no-title':'title','dup-title':'title','no-desc':'description','noindex':'noindex'};
// Первая строка варианта ИИ как значение для поля (убираем нумерацию/кавычки)
function taskFirstLine(s){ var ln=(String(s||'').split('\n')); for(var i=0;i<ln.length;i++){ var t=ln[i].replace(/^\s*\d+[\.\)]\s*/,'').replace(/^\s*[-*]\s*/,'').replace(/^["«»]+|["«»]+$/g,'').trim(); if(t) return t; } return ''; }
// Модалка-таблица: проблема / решение + кнопка «Исправить» (DeepSeek)
function taskOpenModal(t){
  var pr=+t.priority||2;
  var problem=TASK_PROBLEM[t.type]||'';
  var help=TASK_HELP[t.type]||'';
  // Для дубля Title показываем конкретную страницу-двойник
  if(t.type==='dup-title' && t.detail2){
    var ph=''; try{ ph=esc(t.detail2.replace(/^https?:\/\//,'')); }catch(e){ ph=esc(t.detail2); }
    problem+='<div class="tm-dup">Совпадает со страницей: <a href="'+esc(t.detail2)+'" target="_blank" rel="noopener">'+ph+' ↗</a></div>';
  }
  var old=document.getElementById('taskModal'); if(old) old.parentNode.removeChild(old);
  var m=document.createElement('div');
  m.id='taskModal'; m.className='sa-modal'; m.style.display='flex';
  // Модалка только для информации: вся известная картина по проблеме, без кнопок (кроме крестика).
  var isDup=(t.type==='dup-title');
  m.innerHTML='<div class="sa-modal-card" style="max-width:640px">'+
    '<button type="button" class="sa-modal-x" data-close>×</button>'+
    '<div class="tm-prio p'+pr+'">'+esc(TASK_PRIO[pr]||'')+'</div>'+
    '<a class="tm-url" href="'+esc(t.url)+'" target="_blank" rel="noopener">'+esc(t.url)+' ↗</a>'+
    '<table class="tm-table"><thead><tr><th>Проблема</th><th>Решение</th></tr></thead>'+
      '<tbody><tr><td>'+problem+'</td><td>'+esc(help)+'</td></tr></tbody></table>'+
    (isDup ? '<div id="tmAnalyze" style="margin-top:12px"></div>' : '')+
    '</div>';
  m.addEventListener('click',function(e){ if(e.target===m||(e.target.hasAttribute&&e.target.hasAttribute('data-close'))) m.parentNode.removeChild(m); });
  document.body.appendChild(m);
  // Для дубля Title сразу подгружаем всю информацию (статусы страниц, двойники, вердикт)
  if(isDup) taskAnalyze(t);
}
// ── Информация по проблеме дубля Title (только чтение) ──
function fxBadge(x){
  if(x.fxStatus==='published') return '<span class="fx-b pub">опубликована</span>';
  if(x.fxStatus==='drafted')   return '<span class="fx-b draft">черновик</span>';
  if(x.fxStatus==='removed'||x.fxStatus==='deleted') return '<span class="fx-b draft">снята с публикации</span>';
  return '<span class="fx-b na">статус неизвестен</span>';
}
function anPagePath(u){ return esc(u||''); } // полный адрес со схемой
function taskAnalyze(t){
  var box=document.getElementById('tmAnalyze'); if(!box) return;
  var q=document.getElementById('tmQuick'); if(q) q.style.display='none';
  box.innerHTML='<div class="muted" style="font-size:13px">Собираю данные по страницам, статусы беру из Flexbe…</div>';
  fetch('/api/tasks.php',{method:'POST',headers:{'Content-Type':'application/json'},credentials:'include',
    body:JSON.stringify({project:CUR.pid,action:'analyze',id:t.id})})
  .then(function(r){return r.json();})
  .then(function(d){
    if(!d.ok){ var em={only_dup:'Разбор доступен только для дубля Title',not_found:'Задача не найдена'}; box.innerHTML='<div class="notice err">'+esc(em[d.error]||d.error||'Ошибка')+'</div>'; return; }
    renderAnalysis(t,d,box);
  })
  .catch(function(){ box.innerHTML='<div class="notice err">Ошибка сети</div>'; });
}
function renderAnalysis(t,d,box){
  var v=d.verdict||{};
  // Вердикт показываем, только если он содержателен (не показываем «не удалось определить»)
  var h=(v.text && v.code!=='unknown') ? ('<div class="an-verdict v-'+esc(v.code||'')+'">'+esc(v.text)+'</div>') : '';
  // Бейдж/статус страницы: редирект показываем отдельно (это не ошибка)
  function anState(x){
    if(x.redirect) return '<span class="fx-b redir">редирект</span> <span class="muted">→ '+esc(x.redirect)+'</span>';
    var http=(x.httpStatus?(' <span class="muted">(ответ сервера '+x.httpStatus+')</span>'):'');
    return fxBadge(x)+(x.isCopy?' <span class="fx-b copy">похоже на копию</span>':'')+http;
  }
  // Карточка текущей страницы
  var cur=d.current||{};
  h+='<div class="an-card an-cur"><div class="an-role">Эта страница</div>'+
     '<a class="an-link" href="'+esc(cur.url)+'" target="_blank" rel="noopener">'+anPagePath(cur.url)+' ↗</a> '+anState(cur)+
     (cur.redirect?'':'<div class="an-title">Title: '+esc(cur.title||'(пусто)')+(cur.fromMeta===false?' <span class="muted">(из имени страницы, meta Title не задан)</span>':'')+'</div>')+'</div>';
  // Двойники
  if((d.dups||[]).length){
    h+='<div class="an-role" style="margin-top:12px">Страницы с таким же Title ('+d.dups.length+')</div>';
    d.dups.forEach(function(x){
      h+='<div class="an-card"><a class="an-link" href="'+esc(x.url)+'" target="_blank" rel="noopener">'+anPagePath(x.url)+' ↗</a> '+anState(x)+
         (x.redirect?'':'<div class="an-title">Title: '+esc(x.title||'(пусто)')+'</div>')+'</div>';
    });
  }
  if(!d.flexbe){
    h+='<div class="muted" style="font-size:12px;margin-top:10px">Flexbe не подключён - статусы страниц недоступны, показаны данные последнего обхода. Подключите Flexbe в настройках проекта, чтобы видеть, опубликована страница или это черновик.</div>';
  }
  box.innerHTML=h;
}
function anBtn(label,cls){ return '<button type="button" class="btn '+(cls||'btn-ghost')+' mini">'+label+'</button>'; }
function wireAnActs(t, el, x, isCur){
  if(!el) return;
  var h='<span class="an-msg muted"></span>';
  // Набор действий зависит от роли и статуса
  var btns=[];
  if(isCur){
    btns.push(['title','Сделать Title уникальным','btn-primary']);
    btns.push(['noindex','Скрыть из индекса']);
  } else {
    btns.push(['redirect','301 на основную','btn-primary']);
    btns.push(['title','Задать свой Title']);
    btns.push(['noindex','Скрыть из индекса']);
    if(x.fxStatus==='published') btns.push(['unpublish','Снять с публикации']);
    btns.push(['delete','Удалить страницу']);
  }
  var row=btns.map(function(b){ return '<button type="button" class="btn '+(b[2]||'btn-ghost')+' mini" data-op="'+b[0]+'">'+b[1]+'</button>'; }).join(' ');
  el.innerHTML='<div class="an-btns">'+row+'</div><div class="an-edit"></div><div class="an-msg-wrap"><span class="an-msg muted"></span></div>';
  var msg=el.querySelector('.an-msg');
  el.querySelectorAll('[data-op]').forEach(function(btn){
    btn.addEventListener('click',function(){
      var op=btn.getAttribute('data-op');
      if(op==='title'){ anTitleEditor(t, el, x, isCur); return; }
      // Остальные - с подтверждением
      var texts={noindex:'Скрыть страницу из поиска (noindex)?',unpublish:'Снять страницу с публикации (станет черновиком)?',delete:'Удалить страницу безвозвратно?',redirect:'Поставить 301-редирект с этой страницы на основную?'};
      anConfirm(el, texts[op]||'Применить действие?', function(){
        anResolve(t, op, x.url, '', msg);
      });
    });
  });
}
function anTitleEditor(t, el, x, isCur){
  var wrap=el.querySelector('.an-edit'); if(!wrap) return;
  if(wrap.getAttribute('data-open')==='1'){ wrap.innerHTML=''; wrap.removeAttribute('data-open'); return; }
  wrap.setAttribute('data-open','1');
  var aiBtn=isCur?'<button type="button" class="btn btn-ghost mini" data-ai>Исправить (ИИ)</button>':'';
  wrap.innerHTML='<input type="text" class="input an-ti" maxlength="200" placeholder="Новый Title для этой страницы" value="'+esc(x.metaTitle||'')+'">'+
    '<div style="margin-top:6px">'+aiBtn+' <button type="button" class="btn btn-primary mini" data-save>Применить к странице</button></div>';
  var inp=wrap.querySelector('.an-ti'), msg=el.querySelector('.an-msg');
  var ai=wrap.querySelector('[data-ai]'); if(ai) ai.addEventListener('click',function(){ anAiTitle(t, inp, ai); });
  wrap.querySelector('[data-save]').addEventListener('click',function(){
    var val=inp.value.trim(); if(!val){ if(msg) msg.textContent='Впишите Title'; return; }
    anResolve(t, 'set_title', x.url, val, msg);
  });
}
function anAiTitle(t, inp, btn){
  var old=btn.textContent; btn.disabled=true; btn.textContent='ИИ готовит…';
  fetch('/api/tasks.php',{method:'POST',headers:{'Content-Type':'application/json'},credentials:'include',
    body:JSON.stringify({project:CUR.pid,action:'fix',id:t.id})})
  .then(function(r){return r.json();}).then(function(d){ btn.disabled=false; btn.textContent=old;
    if(d.ok && d.suggestion){ var fl=taskFirstLine(d.suggestion); if(fl) inp.value=fl; }
  }).catch(function(){ btn.disabled=false; btn.textContent=old; });
}
function anConfirm(el, text, onYes){
  var old=el.querySelector('.an-confirm'); if(old) old.remove();
  var bar=document.createElement('div'); bar.className='an-confirm';
  bar.innerHTML='<span>'+esc(text)+'</span> <button type="button" class="btn btn-primary mini" data-yes>Да, применить</button> <button type="button" class="btn btn-ghost mini" data-no>Отмена</button>';
  bar.querySelector('[data-yes]').addEventListener('click',function(){ bar.remove(); onYes(); });
  bar.querySelector('[data-no]').addEventListener('click',function(){ bar.remove(); });
  el.appendChild(bar);
}
function anResolve(t, op, url, value, msg){
  if(msg) msg.textContent='Применяю…';
  fetch('/api/tasks.php',{method:'POST',headers:{'Content-Type':'application/json'},credentials:'include',
    body:JSON.stringify({project:CUR.pid,action:'resolve',id:t.id,op:op,url:url,value:value||''})})
  .then(function(r){return r.json();}).then(function(d){
    if(!d.ok){ var em={flexbe_not_connected:'Flexbe не подключён',page_not_found:'Страница не найдена в Flexbe',empty_value:'Впишите значение',update_failed:'Flexbe отклонил правку',status_failed:'Не удалось сменить статус',delete_failed:'Не удалось удалить',redirect_failed:'Не удалось создать редирект',same_page:'Это одна и та же страница'}; if(msg) msg.textContent=(em[d.error]||d.error||'Ошибка'); return; }
    if(msg) msg.textContent=d.done?'Готово, задача закрыта ✓':'Применено.';
    if(d.board) renderTasks(d.board);
    if(d.done) setTimeout(function(){ var mm=document.getElementById('taskModal'); if(mm&&mm.parentNode) mm.parentNode.removeChild(mm); }, 1100);
  }).catch(function(){ if(msg) msg.textContent='Ошибка сети'; });
}
// Применить правку на сайте через Flexbe
function taskApply(t, field, btn){
  var msg=document.getElementById('tmApplyMsg');
  var value=''; if(field!=='noindex'){ var v=document.getElementById('tmApplyVal'); value=v?v.value.trim():''; if(!value){ if(msg) msg.textContent='Впишите значение'; return; } }
  if(btn){ btn.disabled=true; var old=btn.textContent; btn.textContent='Применяю…'; }
  if(msg) msg.textContent='';
  fetch('/api/tasks.php',{method:'POST',headers:{'Content-Type':'application/json'},credentials:'include',
    body:JSON.stringify({project:CUR.pid,action:'apply',id:t.id,field:field,value:value})})
    .then(function(r){return r.json();})
    .then(function(d){ if(btn){ btn.disabled=false; btn.textContent=old; }
      if(!d.ok){ var em={flexbe_not_connected:'Flexbe не подключён',page_not_found:'Страница не найдена в Flexbe (проверьте адрес)',update_failed:'Flexbe отклонил запись',empty_value:'Пустое значение'}; if(msg) msg.textContent=(em[d.error]||d.error||'Ошибка'); return; }
      if(msg) msg.textContent=d.fixed?'Применено, проблема закрыта ✓':'Применено. Перепроверка покажет результат.';
      renderTasks(d.board);
      setTimeout(function(){ var mm=document.getElementById('taskModal'); if(mm&&mm.parentNode) mm.parentNode.removeChild(mm); }, d.fixed?900:1500);
    })
    .catch(function(){ if(btn){ btn.disabled=false; btn.textContent=old; } if(msg) msg.textContent='Ошибка сети'; });
}
// Запросить у DeepSeek вариант исправления и показать в модалке
function taskFix(t, btn){
  var box=document.getElementById('tmFix'); if(!box) return;
  if(btn){ btn.disabled=true; btn.textContent='ИИ готовит…'; }
  box.style.display=''; box.innerHTML='<div class="muted" style="font-size:13px">ИИ анализирует страницу и готовит вариант, 10-20 секунд…</div>';
  fetch('/api/tasks.php',{method:'POST',headers:{'Content-Type':'application/json'},credentials:'include',
    body:JSON.stringify({project:CUR.pid,action:'fix',id:t.id})})
    .then(function(r){return r.json();})
    .then(function(d){ if(btn){ btn.disabled=false; btn.textContent='Переделать вариант'; }
      if(!d.ok){ var em={no_ai_key:'Не настроен ключ DeepSeek',manual_only:'Этот тип правится вручную, без ИИ',page_unavailable:'Страница сейчас недоступна',ai_failed:'ИИ не ответил, попробуйте ещё раз'}; box.innerHTML='<div class="notice err">'+esc(em[d.error]||d.error||'Ошибка')+'</div>'; return; }
      box.innerHTML='<div class="tm-fix-h">Вариант исправления от ИИ <button type="button" class="btn btn-ghost mini" id="tmFixCopy">Скопировать</button></div><pre class="tm-fix-body">'+esc(d.suggestion)+'</pre>';
      var cp=document.getElementById('tmFixCopy'); if(cp) cp.addEventListener('click',function(){ artCopy(d.suggestion, cp); });
      // Подставляем первый вариант в поле «Применить» (Title/Description)
      var av=document.getElementById('tmApplyVal'); if(av && !av.value){ var fl=taskFirstLine(d.suggestion); if(fl) av.value=fl; }
    })
    .catch(function(){ if(btn){ btn.disabled=false; btn.textContent='Исправить (ИИ подготовит)'; } box.innerHTML='<div class="notice err">Ошибка сети</div>'; });
}
function taskMove(id, status, zone){
  // Визуальная подсказка при переносе в «Выполнено» (идёт перепроверка страницы)
  if(status==='done' && zone){ var ld=document.createElement('div'); ld.className='muted'; ld.style.cssText='font-size:12px;padding:6px'; ld.textContent='Перепроверяю страницу…'; zone.appendChild(ld); }
  fetch('/api/tasks.php',{method:'POST',headers:{'Content-Type':'application/json'},credentials:'include',
    body:JSON.stringify({project:CUR.pid,action:'move',id:+id,status:status})})
    .then(function(r){return r.json();})
    .then(function(d){ if(!d.ok){ loadTasks(); return; } renderTasks(d.board); })
    .catch(function(){ loadTasks(); });
}

// Разметка объединённой панели аналитики
// ── Под-навигация вкладки «Реклама»: Кампании | Новая кампания (ИИ) ──
var BUILD_LOADED=false;
function wireAdsSubnav(){
  var nav=document.querySelector('.camp-subnav'); if(!nav) return;
  nav.querySelectorAll('.camp-subtab').forEach(function(btn){
    btn.addEventListener('click',function(){
      var sub=btn.getAttribute('data-sub');
      nav.querySelectorAll('.camp-subtab').forEach(function(b){ b.classList.toggle('active', b===btn); });
      var ov=document.getElementById('campOverview'), bd=document.getElementById('campBuild');
      if(ov) ov.style.display=(sub==='overview')?'':'none';
      if(bd) bd.style.display=(sub==='build')?'':'none';
      if(sub==='build'){
        // Клик по «Новая кампания (ИИ)» (не через шестерёнку) — начинаем НОВУЮ кампанию с пустым брифом
        if(!BUILD._gear){ BUILD.createNew=true; BUILD.editCi=null; BUILD_FOCUS_CID=null; BUILD.platform='search'; }
        if(!BUILD_LOADED){ BUILD_LOADED=true; loadBuilder(); }
        else renderBuilder();
      }
    });
  });
}

// Открыть кампанию из обзора СРАЗУ в отдельном окне редактирования (по её Direct-ID сопоставляем с черновиком)
var BUILD_FOCUS_CID=null;
function openBuilderForCampaign(cid){
  // Запоминаем целевую кампанию по Direct-ID. Сопоставление с индексом черновика делаем В renderBuilder,
  // уже ПОСЛЕ загрузки черновика (иначе при первом клике draft ещё пуст и editCi не выставится → откроется список/новая).
  BUILD_FOCUS_CID=String(cid||'');
  BUILD.createNew=false; // это РЕДАКТИРОВАНИЕ существующей кампании, не создание новой
  BUILD.editCi=null;
  // Открываем панель билдера БЕЗ флага createNew (гвард _gear не даст сбросить в режим создания)
  BUILD._gear=true;
  var sub=document.querySelector('.camp-subtab[data-sub="build"]'); if(sub) sub.click();
  BUILD._gear=false;
  // Если билдер уже был загружен — click выше уже вызвал renderBuilder (там и сработает фокус). Иначе загрузка сама отрисует.
}
// Сопоставить BUILD_FOCUS_CID с кампанией черновика и открыть её в окне редактирования. Возвращает true, если нашли.
function drApplyFocus(){
  if(!BUILD_FOCUS_CID || BUILD.createNew) return false;
  var idx=-1; (BUILD.draft&&BUILD.draft.campaigns||[]).forEach(function(c,i){ if(c.deployed&&String(c.deployed.id)===String(BUILD_FOCUS_CID)) idx=i; });
  if(idx>=0){ BUILD.editCi=idx; BUILD.platform=(BUILD.draft.campaigns[idx].type==='rsya')?'rsya':'search'; }
  BUILD_FOCUS_CID=null; // фокус одноразовый
  return idx>=0;
}
// Фокус в списке (после загрузки) — заглушка: фокусировка теперь через editCi
function drFocusList(){ BUILD_FOCUS_CID=null; }
// Открыть список черновиков (билдер в режиме списка, без создания новой)
function openDrafts(){
  BUILD.createNew=false; BUILD.editCi=null;
  BUILD._gear=true;
  var sub=document.querySelector('.camp-subtab[data-sub="build"]'); if(sub) sub.click();
  BUILD._gear=false;
  if(BUILD_LOADED && typeof renderBuilder==='function') renderBuilder();
}
// ── Билдер кампаний Директа. Этап 1: бриф (сбор вводных для ИИ-генерации) ──
var BUILD={goals:[], data:null, draft:null, aiKey:false, wordstat:false, domain:'', utmDefault:'', platform:'search', createNew:false, editCi:null, _gear:false};
function loadBuilder(){
  var box=document.getElementById('buildBox'); if(!box) return;
  fetch('/api/ychannel.php?project='+CUR.pid+'&brief=1',{credentials:'include'})
    .then(function(r){return r.json();})
    .then(function(d){ if(!d.ok){ box.innerHTML='<div class="notice err">'+esc(d.error||'Ошибка')+'</div>'; return; }
      BUILD.goals=d.goalsAvail||[]; BUILD.data=d.brief||null; BUILD.draft=d.draft||null;
      BUILD.aiKey=!!d.aiKey; BUILD.wordstat=!!d.wordstat; BUILD.domain=d.domain||''; BUILD.utmDefault=d.utmDefault||'';
      renderBuilder(); })
    .catch(function(){ box.innerHTML='<div class="notice err">Ошибка сети</div>'; });
}
function bfField(label,inner){ return '<div class="bf-fld"><label class="bf-lbl">'+esc(label)+'</label>'+inner+'</div>'; }
function bfGoalLabel(ids){
  if(!ids||!ids.length) return 'Выберите цели';
  var names=BUILD.goals.filter(function(g){return ids.indexOf(g.id)>=0;}).map(function(g){return g.name;});
  if(names.length<=2) return esc(names.join(', '));
  return esc(names.slice(0,2).join(', '))+' +'+(names.length-2);
}
function renderBuilder(){
  var box=document.getElementById('buildBox'); if(!box) return;
  // Если пришли по шестерёнке из списка кампаний — открыть нужную кампанию по её Direct-ID (после загрузки черновика)
  drApplyFocus();
  // Режим создания новой кампании: бриф пустой, развёрнут, генерация ДОБАВЛЯЕТ кампанию к списку
  var isNew=!!BUILD.createNew;
  var b=isNew?{}:(BUILD.data||{}), t=b.types||{search:true,rsya:false}, h='';
  if(isNew) h+='<div class="bf-newbanner">Новая кампания: заполните бриф (можно «✦ Заполнить по сайту») и нажмите «Собрать черновик». Кампания добавится к списку, существующие не тронутся.</div>';
  // Бриф можно свернуть, чтобы не занимал место
  var bfCol=false; try{ bfCol=(!isNew)&&localStorage.getItem('bf_collapsed')==='1'; }catch(e){}
  h+='<div class="bf-head" id="bfHead"><b>Бриф кампании</b>'+
     '<span class="muted" style="font-weight:400;font-size:12px">вводные для ИИ-генерации</span>'+
     '<button type="button" class="bf-collapse" id="bfToggle">'+(bfCol?'развернуть ▸':'свернуть ▾')+'</button></div>';
  h+='<div id="bfBody"'+(bfCol?' style="display:none"':'')+'>';
  if(BUILD.aiKey) h+='<div class="row-actions" style="margin-bottom:14px"><button class="btn btn-ghost mini" id="bfAssist" type="button">✦ Заполнить по сайту (ИИ)</button><span class="muted" id="bfAssistNote" style="font-size:12px;margin-left:8px"></span></div>';
  h+='<div class="bf-form">';
  h+=bfField('Продукт или услуга','<textarea id="bfProduct" class="bf-inp" rows="2" placeholder="Что рекламируем">'+esc(b.product||'')+'</textarea>');
  h+=bfField('Посадочные страницы','<textarea id="bfLanding" class="bf-inp" rows="2" placeholder="URL по одному в строке">'+esc(b.landing||'')+'</textarea>');
  h+='<div class="bf-row2">'+bfField('Гео','<input id="bfGeo" class="bf-inp" value="'+esc(b.geo||'')+'" placeholder="Россия / Москва">')+bfField('Язык','<input id="bfLang" class="bf-inp" value="'+esc(b.lang||'ru')+'">')+'</div>';
  var goalsField;
  if(BUILD.goals.length){
    var menu=BUILD.goals.map(function(g){var on=(b.goals||[]).indexOf(g.id)>=0; return '<label class="an-dd-item"><input type="checkbox" class="bfGoal" value="'+g.id+'"'+(on?' checked':'')+'> '+esc(g.name)+'</label>';}).join('');
    goalsField='<div class="an-dd bf-goaldd" id="bfGoalDD"><button type="button" class="an-select an-dd-btn" id="bfGoalBtn">'+bfGoalLabel(b.goals||[])+'</button>'+
      '<div class="an-dd-menu" id="bfGoalMenu" style="display:none">'+menu+'</div></div>';
  } else goalsField='<div class="muted" style="font-size:12px">Подключите Метрику и выберите цели во вкладке аналитики, чтобы отметить конверсию-заявку.</div>';
  h+=bfField('Цель-конверсия (заявка)',goalsField);
  // Стратегия (цель кампании) — как в Директе, одна на кампанию
  var curGoal=b.goal||'conv_pay';
  var goalOpts=Object.keys(GOAL_LABELS).map(function(k){return '<option value="'+k+'"'+(curGoal===k?' selected':'')+'>'+esc(GOAL_LABELS[k])+'</option>';}).join('');
  h+=bfField('Стратегия (цель кампании)','<select id="bfGoal" class="bf-inp an-select">'+goalOpts+'</select>');
  h+='<div class="bf-row3">'+bfField('CPA цель, ₽','<input id="bfCpa" class="bf-inp" type="number" min="0" value="'+(b.cpa!=null?b.cpa:'')+'">')+bfField('Бюджет в день, ₽','<input id="bfDaily" class="bf-inp" type="number" min="0" value="'+(b.daily!=null?b.daily:'')+'">')+bfField('Потолок на тест, ₽','<input id="bfCap" class="bf-inp" type="number" min="0" value="'+(b.cap!=null?b.cap:'')+'">')+'</div>';
  h+=bfField('УТП и преимущества','<textarea id="bfUtp" class="bf-inp" rows="3" placeholder="По пунктам, по одному в строке">'+esc(b.utp||'')+'</textarea>');
  h+=bfField('Что писать нельзя (стоп-слова бренда)','<textarea id="bfStop" class="bf-inp" rows="2" placeholder="Слова и обещания, которые нельзя использовать">'+esc(b.stop||'')+'</textarea>');
  var btyp=(t.rsya&&!t.search)?'rsya':'search';
  h+=bfField('Тип кампании (одна площадка на кампанию)',
     '<div class="bf-seg" id="bfTypeSeg">'+
       '<label class="bf-seg-o'+(btyp==='search'?' on':'')+'"><input type="radio" name="bfType" value="search"'+(btyp==='search'?' checked':'')+'> Поиск</label>'+
       '<label class="bf-seg-o'+(btyp==='rsya'?' on':'')+'"><input type="radio" name="bfType" value="rsya"'+(btyp==='rsya'?' checked':'')+'> РСЯ</label>'+
     '</div>');
  // UTM-шаблон: подставляется во все ссылки объявлений при заливке. Макросы {campaign_id},{ad_id},{keyword} заполняет Директ.
  var utmInner='<div class="bf-utm-row"><textarea id="bfUtm" class="bf-inp" rows="2" placeholder="'+esc(BUILD.utmDefault||'')+'">'+esc(b.utm||'')+'</textarea>';
  if(BUILD.aiKey) utmInner+='<button type="button" class="btn btn-ghost mini" id="bfUtmAi">✦ Заполнить (ИИ)</button>';
  utmInner+='</div><div class="muted" style="font-size:11px;margin-top:3px">Пусто = стандартная разметка Яндекса. Макросы {campaign_id}, {ad_id}, {keyword} подставит сам Директ.</div>';
  h+=bfField('UTM-метка (шаблон для всех ссылок)',utmInner);
  h+='</div>';
  h+='<div class="row-actions" style="margin-top:16px"><button class="btn btn-primary mini" id="bfSave" type="button">Сохранить бриф</button><span class="muted" id="bfSaved" style="font-size:12px;margin-left:10px">'+(b.updated_at?('Сохранён: '+esc((b.updated_at||'').replace('T',' ').slice(0,16))):'')+'</span></div>';
  h+='</div>'; // /bfBody
  // ── Этап 2: черновик структуры ──
  h+='<div class="bf-sep"></div>';
  h+='<div class="tab-head" style="margin-bottom:8px"><b>Черновик кампании <span class="muted" style="font-weight:400;font-size:12.5px">структура для проверки</span></b>'+
     '<div class="tab-actions"><button class="btn btn-ghost mini" id="bfGen" type="button">'+((BUILD.draft&&!isNew)?'Пересобрать черновик (ИИ)':'✦ Собрать черновик (ИИ)')+'</button>'+
     '<button class="btn btn-primary mini" id="bfSaveAll" type="button" title="Сохранить бриф и черновик у нас (в Директ ничего не отправляется)">Сохранить</button>'+
     '<span class="muted" id="bfSavedAll" style="font-size:12px;margin-left:8px"></span></div></div>';
  if(!BUILD.wordstat) h+='<div class="ws-hint muted" style="margin-bottom:8px">Wordstat не настроен — ИИ подберёт семантику сам, без частотностей.</div>';
  h+='<div id="draftBox"></div>';
  box.innerHTML=h;
  renderDraft();
  wireBuilder();
}
// Лимиты символов Директа (для счётчиков и maxlength)
var DR_LIM={title:56,title2:30,text:81,quick:30,display:20};
// Цели (стратегии) кампании — как в Директе. Ключ пишем в бриф (b.goal), задаётся один раз на кампанию.
var GOAL_LABELS={
  conv_pay:'Максимум конверсий (оплата за конверсии)',
  conv_clicks:'Максимум конверсий (оплата за клики)',
  clicks:'Максимум кликов',
  manual:'Ручное управление ставками'
};
// Чип минус-слова (одно в строке, с крестиком)
function drMinusChip(m){ return '<span class="dr-mn" data-m="'+esc(m)+'">'+esc(m)+'<button type="button" class="dr-mn-x" title="Убрать">×</button></span>'; }
// Перенести широкие минус-слова кампании в группы (чтобы редактировались в блоке «Ключи») — один раз.
function drNormalizeMinus(c){
  if(c && c.minus_words && c.minus_words.length && c.groups && c.groups.length){
    c.groups.forEach(function(g){ var set={}; (g.minus_words||[]).forEach(function(m){set[(m||'').toLowerCase()]=1;});
      c.minus_words.forEach(function(m){ var lc=(m||'').toLowerCase(); if(m&&!set[lc]){ (g.minus_words=g.minus_words||[]).push(m); set[lc]=1; } }); });
    c.minus_words=[];
  }
}
// HTML одной группы (ключи/минусы двумя колонками, объявления)
function drGroupHtml(g,gi,ct){
  var nk=(g.keywords||[]).length;
  var gStale=(ct==='rsya')&&(g.ads||[]).some(function(a){return a.image_stale;});
  var h='<div class="dr-grp" data-gi="'+gi+'" data-did="'+(g.direct_id||'')+'">';
  h+='<div class="dr-grp-h">'+(gStale?'<span class="dr-grp-warn" title="В группе есть объявления с непринятой картинкой">⚠</span>':'')+
     '<input class="dr-in dr-gname" data-f="name" value="'+esc(g.name)+'">'+
     '<button type="button" class="dr-kw-toggle">Ключи ('+nk+')</button>'+
     '<button type="button" class="dr-city-ico dr-city" title="Разбить по городам: ИИ создаст группу на каждый город из запросов и впишет город в объявления">'+
       '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 21s-6-5.686-6-10a6 6 0 0 1 12 0c0 4.314-6 10-6 10z"></path><circle cx="12" cy="11" r="2"></circle></svg>'+
       '<span>По городам</span></button></div>';
  // Панель ключей: 2 колонки — слева список фраз (по одному в строку), справа подбор. Минус-слова теперь на уровне кампании.
  h+='<div class="dr-kw-panel" style="display:none">';
  h+='<div class="dr-kw2"><div class="dr-kw2-l"><div class="dr-kw-col-h">Ключевые фразы</div>'+
     '<div class="dr-kws dr-list">'+(g.keywords||[]).map(function(k){return drKwChip(k);}).join('')+'</div>'+
     '<div class="dr-kw-add"><input type="text" class="ws-input dr-kw-inp" placeholder="Добавить фразу и Enter"></div></div>'+
     '<div class="dr-kw2-r"><div class="dr-kw-col-h">Подбор <button type="button" class="dr-kw-load">Подобрать</button></div><div class="dr-sug"></div></div></div>';
  h+='</div>';
  if((g.ads||[]).length) h+='<div class="dr-camp-head"><span>Заголовок</span><span>Текст</span><span>Ссылка</span></div>';
  (g.ads||[]).forEach(function(a,ai){ h+=drAdEditor(a,ai,ct==='rsya'); });
  h+='<div class="dr-add-row"><button type="button" class="dr-add-btn dr-add-ad">+ объявление</button>'+
     '<button type="button" class="dr-add-btn dr-ai-ad">✦ Объявление (ИИ)</button></div>';
  h+='</div>';
  return h;
}
// HTML карточки кампании (редактор одной кампании, изолированно)
function drCampaignHtml(c,ci){
  var ct=c.type||'search';
  var depl=(c.deployed&&c.deployed.id)?
    ('<a class="dr-deployed" href="https://direct.yandex.ru/dna/grid/campaigns?cid='+c.deployed.id+'" target="_blank" rel="noopener" title="Открыть в Директе">✓ ID '+c.deployed.id+'</a>'+
     '<button class="btn btn-ghost mini dr-import" data-ci="'+ci+'" type="button" title="Загрузить актуальную структуру кампании из Директа в черновик (подтянуть ручные правки из кабинета)">Загрузить из Директа</button>'+
     '<button class="btn btn-primary mini dr-sync" data-ci="'+ci+'" type="button" title="Пересобрать кампанию в Директе из черновика">Обновить в Директе</button>'):
    ('<button class="btn btn-primary mini dr-deploy" data-ci="'+ci+'" type="button">Залить в Директ</button>');
  var h='<div class="dr-camp" data-ci="'+ci+'" data-type="'+ct+'">';
  h+='<div class="dr-camp-h" data-did="'+((c.deployed&&c.deployed.id)||'')+'"><input class="dr-in dr-cname" data-f="name" value="'+esc(c.name)+'"><span class="dr-badge">'+(ct==='rsya'?'РСЯ':'Поиск')+'</span><span style="flex:1"></span>'+depl+'</div>';
  // Баннер: объявления, у которых картинку не принял Директ — надо перезагрузить. Кнопка прыгает к следующему.
  var staleN=0; (c.groups||[]).forEach(function(g){ (g.ads||[]).forEach(function(a){ if(a.image_stale) staleN++; }); });
  if(staleN>0) h+='<div class="dr-stale-bar">⚠ Картинку не принял Директ у '+staleN+' объявлений — перезагрузите. '+
     '<button type="button" class="dr-stale-jump" data-ci="'+ci+'">Показать →</button></div>';
  // Стратегия задаётся в брифе (одна на кампанию) — здесь только напоминание, без редактируемого поля
  var _bd=BUILD.data||{};
  h+='<div class="dr-strat-note muted">Стратегия из брифа: '+esc(GOAL_LABELS[_bd.goal]||'Максимум конверсий')+
     ' · CPA '+((c.cpa!=null?c.cpa:_bd.cpa)||'—')+'₽ · бюджет '+((c.daily!=null?c.daily:_bd.daily)||'—')+'₽/день</div>';
  // Минус-слова на всю кампанию (компактный сворачиваемый блок: слева слова, справа подбор)
  var nm=(c.minus_words||[]).length;
  h+='<div class="dr-cmw"><div class="dr-cmw-head"><span class="dr-kw-col-h" style="margin:0">Минус-слова кампании ('+nm+')</span>'+
     '<span style="flex:1"></span>'+
     '<button type="button" class="dr-kw-load dr-cminus-load">Подобрать</button>'+
     '<button type="button" class="dr-cmw-toggle">развернуть ▸</button></div>'+
     '<div class="dr-cmw-body" style="display:none"><div class="dr-kw2">'+
       '<div class="dr-kw2-l"><div class="dr-cminuses dr-chips">'+(c.minus_words||[]).map(function(m){return drMinusChip(m);}).join('')+'</div>'+
       '<div class="dr-kw-add"><input type="text" class="ws-input dr-cminus-inp" placeholder="Добавить минус-слово"></div></div>'+
       '<div class="dr-kw2-r"><div class="dr-cminus-sug"></div></div></div></div></div>';
  (c.groups||[]).forEach(function(g,gi){ h+=drGroupHtml(g,gi,ct); });
  h+='<div class="dr-add-row"><button type="button" class="dr-add-btn dr-add-grp">+ группа</button>'+
     '<button type="button" class="dr-add-btn dr-ai-grp">✦ Группа (ИИ)</button></div>';
  h+='</div>';
  return h;
}
// Компактная строка кампании в списке
function drCampRow(c,ci){
  var ng=(c.groups||[]).length, nk=0; (c.groups||[]).forEach(function(g){nk+=(g.keywords||[]).length;});
  var h='<div class="dr-crow" data-ci="'+ci+'">';
  h+='<span class="dr-crow-name">'+esc(c.name)+'</span>';
  h+='<span class="dr-crow-meta">'+ng+' групп · '+nk+' фраз</span>';
  if(c.deployed&&c.deployed.id) h+='<a class="dr-deployed" href="https://direct.yandex.ru/dna/grid/campaigns?cid='+c.deployed.id+'" target="_blank" rel="noopener">✓ ID '+c.deployed.id+'</a>';
  h+='<span style="flex:1"></span>';
  h+='<button class="btn btn-ghost mini dr-edit" data-ci="'+ci+'" type="button">Редактировать</button>';
  h+=(c.deployed&&c.deployed.id)?('<button class="btn btn-primary mini dr-sync" data-ci="'+ci+'" type="button">Обновить</button>'):('<button class="btn btn-primary mini dr-deploy" data-ci="'+ci+'" type="button">Залить</button>');
  h+='<button class="btn btn-ghost mini dr-del" data-ci="'+ci+'" type="button" title="Удалить черновик кампании">Удалить</button>';
  h+='</div>';
  return h;
}
// Удалить кампанию из черновика (Директ не трогаем)
function drDeleteCampaign(ci){
  var c=BUILD.draft&&BUILD.draft.campaigns[ci]; if(!c) return;
  var warn=(c.deployed&&c.deployed.id)?('\n\nВнимание: кампания залита в Директ (ID '+c.deployed.id+'). Удаление уберёт её только из черновика — в кабинете Директа она останется.'):'';
  if(!confirm('Удалить черновик кампании «'+(c.name||'')+'»?'+warn)) return;
  BUILD.draft.campaigns.splice(ci,1);
  fetch('/api/ychannel.php',{method:'POST',headers:{'Content-Type':'application/json'},credentials:'include',
    body:JSON.stringify({project:CUR.pid,action:'draft_save',draft:BUILD.draft})})
    .then(function(r){return r.json();})
    .then(function(d){ if(d.ok&&d.draft) BUILD.draft=d.draft; BUILD.editCi=null; renderDraft(); })
    .catch(function(){ renderDraft(); });
}
function drEditCampaign(ci){ if(!BUILD.draft||!BUILD.draft.campaigns[ci]) return; BUILD.editCi=ci; renderDraft(); }
function drBackToList(){ BUILD.editCi=null; renderDraft(); }
// Редактор черновика: список кампаний (по площадке) / отдельное окно редактирования одной кампании.
function renderDraft(){
  var box=document.getElementById('draftBox'); if(!box) return;
  var dr=BUILD.draft;
  // Режим создания новой кампании — существующие скрыты
  if(BUILD.createNew){
    box.innerHTML='<div class="muted" style="font-size:13px">Заполните бриф выше и нажмите «Собрать черновик (ИИ)» — новая кампания появится здесь. Существующие кампании скрыты и не тронутся.</div>';
    wireDraft(box); return;
  }
  if(!dr||!dr.campaigns||!dr.campaigns.length){
    box.innerHTML='<div class="muted" style="font-size:13px">Черновика пока нет. Заполните и сохраните бриф, затем нажмите «Собрать черновик» — ИИ соберёт семантику, разложит по группам и напишет объявления. Ничего в Директ не записывается.</div>';
    wireDraft(box); return;
  }
  // Отдельное окно редактирования одной кампании (Поиск и РСЯ не смешиваются)
  if(BUILD.editCi!=null && dr.campaigns[BUILD.editCi]){
    var ci=BUILD.editCi, c=dr.campaigns[ci];
    var h='<div class="dr-edit-top"><button class="btn btn-ghost mini dr-back" type="button">← К списку кампаний</button>'+
      '<span class="dr-badge" style="margin-left:8px">'+((c.type==='rsya')?'РСЯ':'Поиск')+'</span>'+
      '<span style="flex:1"></span>'+
      '<span class="muted dr-save-msg" style="font-size:12px;margin-left:10px"></span></div>';
    h+=drCampaignHtml(c,ci);
    h+='<div class="ws-hint muted" style="margin-top:10px">Правки запоминаются в память проекта: убранные фразы больше не предложим, добавленные получат приоритет. Кнопка «Сохранить» вверху пишет черновик у нас; «Залить»/«Обновить в Директе» — в кабинет.</div>';
    box.innerHTML=h; wireDraft(box);
    var cel=box.querySelector('.dr-camp'); if(cel) cel.scrollIntoView({block:'nearest'});
    return;
  }
  // Список кампаний выбранной площадки
  var pf=(BUILD.platform==='rsya')?'rsya':'search';
  var cntS=dr.campaigns.filter(function(c){return (c.type||'search')!=='rsya';}).length;
  var cntR=dr.campaigns.filter(function(c){return (c.type||'search')==='rsya';}).length;
  var h='<div class="dr-plat-bar">'+
     '<button type="button" class="dr-plat'+(pf==='search'?' on':'')+'" data-pf="search">Поиск ('+cntS+')</button>'+
     '<button type="button" class="dr-plat'+(pf==='rsya'?' on':'')+'" data-pf="rsya">РСЯ ('+cntR+')</button>'+
     '</div>';
  h+='<div class="row-actions" style="margin-bottom:10px;align-items:center">'+
     '<button class="btn btn-ghost mini dr-add-camp" type="button">+ Кампания '+(pf==='rsya'?'РСЯ':'Поиск')+'</button>'+
     '<span class="muted" style="font-size:12px;margin-left:10px">'+(dr.updated_at?('Собран: '+esc((dr.updated_at||'').replace('T',' ').slice(0,16))):'')+'</span></div>';
  var shown=0;
  dr.campaigns.forEach(function(c,ci){ if((c.type||'search')!==pf) return; shown++; h+=drCampRow(c,ci); });
  if(!shown) h+='<div class="muted" style="font-size:13px;padding:8px 0">Нет кампаний '+(pf==='rsya'?'РСЯ':'на Поиске')+'. Нажмите «+ Кампания» или соберите через «Новая кампания (ИИ)».</div>';
  box.innerHTML=h; wireDraft(box);
  drFocusList();
}
// Словарь городов: канон → список основ (ловят склонения). Для разбивки гео-групп.
var CITY_DICT=[
  ['Москва',['москв']],['Санкт-Петербург',['петербург','спб','питер']],['Новосибирск',['новосибирск']],
  ['Екатеринбург',['екатеринбург']],['Казань',['казан']],['Нижний Новгород',['нижн','новгород']],
  ['Челябинск',['челябинск']],['Красноярск',['красноярск']],['Самара',['самар']],['Уфа',['уф']],
  ['Ростов-на-Дону',['ростов']],['Краснодар',['краснодар']],['Омск',['омск']],['Воронеж',['воронеж']],
  ['Пермь',['перм']],['Волгоград',['волгоград']],['Саратов',['саратов']],['Тюмень',['тюмен']],
  ['Тольятти',['тольятти']],['Ижевск',['ижевск']],['Барнаул',['барнаул']],['Иркутск',['иркутск']],
  ['Хабаровск',['хабаровск']],['Владивосток',['владивосток']],['Ярославль',['ярославл']],['Махачкала',['махачкал']]
];
function detectCity(phrase){
  var p=(phrase||'').toLowerCase();
  for(var i=0;i<CITY_DICT.length;i++){ var stems=CITY_DICT[i][1];
    for(var j=0;j<stems.length;j++){ if(p.indexOf(stems[j])>=0) return CITY_DICT[i][0]; }
  }
  return null;
}
function jsClip(s,max){ s=(s||'').trim(); return s.length<=max?s:s.slice(0,max).replace(/\s+\S*$/,''); }
function subCityAd(a,city){
  var lo=city.toLowerCase();
  var rep=function(s){ return (s||'').replace(/\{Город\}/g,city).replace(/\{город\}/g,lo); };
  return { title:jsClip(rep(a.title),DR_LIM.title), title2:jsClip(rep(a.title2),DR_LIM.title2),
    text:jsClip(rep(a.text),DR_LIM.text), quick:(a.quick||[]).map(function(q){return jsClip(rep(q),DR_LIM.quick);}),
    url:a.url, display:a.display };
}
// Размножить группу по городам из её запросов
function drSplitByCity(ci,gi){
  // Забираем текущее состояние из DOM, чтобы несохранённые правки не потерялись
  var cur=collectDraft(); if(cur&&cur.campaigns&&cur.campaigns.length) BUILD.draft={campaigns:cur.campaigns, updated_at:(BUILD.draft||{}).updated_at};
  var g=BUILD.draft.campaigns[ci].groups[gi];
  var buckets={}, order=[], base=[];
  (g.keywords||[]).forEach(function(k){
    var city=detectCity(k.phrase);
    if(city){ if(!buckets[city]){buckets[city]=[];order.push(city);} buckets[city].push(k); }
    else base.push(k);
  });
  if(!order.length){ alert('В запросах группы не нашлось городов из справочника.'); return; }
  var hasTok=(g.ads||[]).some(function(a){ return /\{Город\}/i.test((a.title||'')+(a.title2||'')+(a.text||'')+((a.quick||[]).join(''))); });
  if(!hasTok && !confirm('В объявлениях нет метки {Город}. Всё равно разбить по городам? Город подставится только там, где вставите {Город}.')) return;
  var newGroups=[];
  if(base.length) newGroups.push({name:g.name, keywords:base, ads:g.ads});
  order.forEach(function(city){ newGroups.push({ name:g.name+' — '+city, keywords:buckets[city], ads:(g.ads||[]).map(function(a){return subCityAd(a,city);}) }); });
  var arr=BUILD.draft.campaigns[ci].groups;
  Array.prototype.splice.apply(arr,[gi,1].concat(newGroups));
  renderDraft();
}
// Подбор ключей из статистики (Wordstat + Метрика + Директ)
function drSuggest(grp,btn){
  var seed=drGV(grp,'.dr-gname'); var first=grp.querySelector('.dr-kws .dr-kw');
  if(first&&first.getAttribute('data-kw')) seed=first.getAttribute('data-kw');
  var existing=[]; grp.querySelectorAll('.dr-kws .dr-kw').forEach(function(c){var p=c.getAttribute('data-kw'); if(p)existing.push(p);});
  var box=grp.querySelector('.dr-sug'); if(box) box.innerHTML='<span class="muted" style="font-size:12px">Подбираю…</span>';
  if(btn){btn.disabled=true;btn.textContent='…';}
  fetch('/api/ychannel.php',{method:'POST',headers:{'Content-Type':'application/json'},credentials:'include',
    body:JSON.stringify({project:CUR.pid,action:'kw_suggest',seed:seed,existing:existing,sources:['wordstat','metrika','direct']})})
    .then(function(r){return r.json();})
    .then(function(d){ if(btn){btn.disabled=false;btn.textContent='Подобрать';}
      if(!d.ok||!d.items||!d.items.length){ if(box) box.innerHTML='<span class="muted" style="font-size:12px">Ничего не нашлось.</span>'; return; }
      var srcLbl={wordstat:'W',metrika:'М',direct:'Д'};
      box.innerHTML=d.items.map(function(it){
        return '<div class="dr-sug-row"><button type="button" class="dr-sug-add" data-p="'+esc(it.phrase)+'" data-f="'+(it.freq||'')+'">+</button>'+
          '<span class="dr-sug-p"'+(it.good?' style="color:var(--good)"':'')+'>'+esc(it.phrase)+'</span>'+
          '<span class="dr-sug-src" title="'+esc(it.source)+'">'+(srcLbl[it.source]||'?')+'</span>'+
          (it.freq?('<span class="dr-sug-f">'+nf(it.freq)+'</span>'):'')+
          '<button type="button" class="dr-sug-x" data-p="'+esc(it.phrase)+'" title="Не предлагать (в память)">×</button></div>';
      }).join('');
    })
    .catch(function(){ if(btn){btn.disabled=false;btn.textContent='Подобрать';} if(box) box.innerHTML='<span class="muted" style="font-size:12px">Ошибка сети</span>'; });
}
// Забрать текущее состояние из DOM в модель (перед добавлением элементов)
function drSyncModel(){ var cur=collectDraft(); if(cur&&cur.campaigns) BUILD.draft={campaigns:cur.campaigns, updated_at:(BUILD.draft||{}).updated_at}; }
function drBlankAd(){ return {title:'',title2:'',text:'',quick:[],url:(BUILD.data&&(BUILD.data.landing||'').split('\n')[0])||'',display:''}; }
function drBlankGroup(){ return {name:'Новая группа',keywords:[],ads:[drBlankAd()],minus_words:[]}; }
function drAddCampaign(){ drSyncModel(); var tp=(BUILD.platform==='rsya')?'rsya':'search'; var b=BUILD.data||{};
  if(!BUILD.draft) BUILD.draft={campaigns:[]};
  BUILD.draft.campaigns.push({name:(tp==='rsya'?'Новая кампания РСЯ':'Новая кампания'),type:tp,strategy:'',
    daily:(b.daily||null),cpa:(b.cpa||null),minus_words:[],groups:[drBlankGroup()]});
  BUILD.editCi=BUILD.draft.campaigns.length-1; renderDraft(); } // сразу открываем редактор новой кампании
function drAddGroup(ci){ drSyncModel(); if(BUILD.draft.campaigns[ci]) { BUILD.draft.campaigns[ci].groups.push(drBlankGroup()); renderDraft(); } }
function drAddAd(ci,gi){ drSyncModel(); if(BUILD.draft.campaigns[ci]&&BUILD.draft.campaigns[ci].groups[gi]){ BUILD.draft.campaigns[ci].groups[gi].ads.push(drBlankAd()); renderDraft(); } }
// Подбор минус-слов кампании (нерелевантные запросы из Метрики/Директа). cw — блок .dr-cmw
function drSuggestMinus(cw,btn){
  var cEl=cw.closest('.dr-camp'); var existing=[];
  if(cEl) cEl.querySelectorAll('.dr-kws .dr-kw').forEach(function(c){var p=c.getAttribute('data-kw'); if(p)existing.push(p);});
  cw.querySelectorAll('.dr-cminuses .dr-mn').forEach(function(m){var w=m.getAttribute('data-m'); if(w)existing.push(w);});
  var box=cw.querySelector('.dr-cminus-sug'); if(box) box.innerHTML='<span class="muted" style="font-size:12px">Подбираю…</span>';
  if(btn){btn.disabled=true;btn.textContent='…';}
  fetch('/api/ychannel.php',{method:'POST',headers:{'Content-Type':'application/json'},credentials:'include',
    body:JSON.stringify({project:CUR.pid,action:'kw_suggest',mode:'minus',existing:existing})})
    .then(function(r){return r.json();})
    .then(function(d){ if(btn){btn.disabled=false;btn.textContent='Подобрать';}
      if(!d.ok||!d.items||!d.items.length){ if(box) box.innerHTML='<span class="muted" style="font-size:12px">Нецелевых фраз не нашлось.</span>'; return; }
      var srcLbl={metrika:'М',direct:'Д'};
      box.innerHTML=d.items.map(function(it){
        return '<div class="dr-sug-row"><button type="button" class="dr-cminus-add" data-p="'+esc(it.phrase)+'" title="В минус-слова">+</button>'+
          '<span class="dr-sug-p">'+esc(it.phrase)+'</span>'+
          '<span class="dr-sug-src">'+(srcLbl[it.source]||'?')+'</span>'+
          '<button type="button" class="dr-minus-x" data-p="'+esc(it.phrase)+'" title="Не предлагать">×</button></div>';
      }).join('');
    })
    .catch(function(){ if(btn){btn.disabled=false;btn.textContent='Подобрать';} if(box) box.innerHTML='<span class="muted" style="font-size:12px">Ошибка сети</span>'; });
}
// Синхронизировать залитую кампанию с Директом (полная сверка)
// Отчёт о пересборке в человекочитаемый текст
function drSyncReport(r){
  return 'Кампания пересобрана в Директе.\nГрупп: '+(r.groups||0)+' · фраз: '+(r.keywords||0)+' · объявлений: '+(r.ads||0)+
    (r.deleted_groups?('\nСтарых групп заменено: '+r.deleted_groups):'')+
    ((r.warnings&&r.warnings.length)?('\n\nПредупреждения:\n- '+r.warnings.slice(0,10).join('\n- ')):'');
}
// «Обновить в Директе» = чистая ПЕРЕСБОРКА: кампанию (ID/бюджет/стратегию) сохраняем, а группы/фразы/объявления
// заливаем заново из черновика. Так надёжнее хрупкой сверки (после правок direct_id разъезжаются).
function drSync(ci,btn){
  var cur=collectDraft(); var camp=cur.campaigns[ci]; if(!camp) return;
  var ng=(camp.groups||[]).length, nk=0, na=0;
  (camp.groups||[]).forEach(function(g){ nk+=(g.keywords||[]).length; na+=(g.ads||[]).length; });
  if(!confirm('Обновить кампанию «'+camp.name+'» в Директе?\n\nКампания пересобирается заново из черновика ('+ng+' групп · '+nk+' фраз · '+na+' объявлений). ID кампании, бюджет и стратегия сохраняются. Статистика по группам и объявлениям начнётся заново. Действие меняет реальную кампанию.')) return;
  if(btn){btn.disabled=true;btn.textContent='Сохраняю…';}
  fetch('/api/ychannel.php',{method:'POST',headers:{'Content-Type':'application/json'},credentials:'include',
    body:JSON.stringify({project:CUR.pid,action:'draft_save',draft:cur})})
    .then(function(r){return r.json();})
    .then(function(d){ if(!d.ok) throw new Error(d.error||'save'); if(btn) btn.textContent='Пересобираю в Директе…';
      return fetch('/api/ychannel.php',{method:'POST',headers:{'Content-Type':'application/json'},credentials:'include',
        body:JSON.stringify({project:CUR.pid,action:'draft_redeploy',index:ci})}).then(function(r){return r.json();});
    })
    .then(function(d){ if(btn){btn.disabled=false;btn.textContent='Обновить в Директе';}
      if(!d.ok){ alert('Не удалось: '+(d.message||d.error)); return; }
      if(d.draft){ BUILD.draft=d.draft; renderDraft(); }
      alert(drSyncReport(d.report||{}));
    })
    .catch(function(){ if(btn){btn.disabled=false;btn.textContent='Обновить в Директе';} alert('Ошибка сети'); });
}
// Обратная синхронизация: загрузить структуру кампании ИЗ Директа в наш черновик (подтянуть ручные правки)
function drImport(ci,btn){
  var camp=(BUILD.draft&&BUILD.draft.campaigns[ci]); if(!camp) return;
  if(!confirm('Загрузить кампанию «'+(camp.name||'')+'» из Директа?\n\nГруппы, фразы и тексты объявлений в черновике будут заменены на то, что сейчас в кабинете Директа (подтянутся ручные правки). Несохранённые локальные изменения этой кампании потеряются. Минус-слова групп и быстрые ссылки при загрузке не переносятся.')) return;
  if(btn){btn.disabled=true;btn.textContent='Загружаю…';}
  fetch('/api/ychannel.php',{method:'POST',headers:{'Content-Type':'application/json'},credentials:'include',
    body:JSON.stringify({project:CUR.pid,action:'draft_import',index:ci})})
    .then(function(r){return r.json();})
    .then(function(d){ if(btn){btn.disabled=false;btn.textContent='Загрузить из Директа';}
      if(!d.ok){ alert('Не удалось: '+(d.message||d.error)); return; }
      if(d.draft){ BUILD.draft=d.draft; renderDraft(); }
      var r=d.report||{};
      alert('Загружено из Директа.\nГрупп: '+(r.groups||0)+' · фраз: '+(r.keywords||0)+' · объявлений: '+(r.ads||0));
    })
    .catch(function(){ if(btn){btn.disabled=false;btn.textContent='Загрузить из Директа';} alert('Ошибка сети'); });
}
// Залить кампанию в Директ: сначала сохраняем черновик, затем создаём кампанию на паузе
function drDeploy(ci,btn){
  var cur=collectDraft(); var camp=cur.campaigns[ci]; if(!camp){ return; }
  var ng=camp.groups.length, nk=0, na=0, tok=false;
  camp.groups.forEach(function(g){nk+=g.keywords.length; na+=g.ads.length;
    (g.ads||[]).forEach(function(a){ if(/\{Город\}/i.test((a.title||'')+(a.title2||'')+(a.text||''))) tok=true; }); });
  if(!ng){ alert('В кампании нет групп.'); return; }
  var msg='Залить кампанию «'+camp.name+'» в Яндекс.Директ?\n\n'+
    ng+' групп · '+nk+' фраз · '+na+' объявлений\n'+
    'Бюджет: '+(camp.daily||'не задан')+' ₽/день\n\n'+
    'Кампания создаётся НА ПАУЗЕ (черновик). Автозапуска нет — запустите вручную в Директе после проверки и модерации.';
  if(tok) msg+='\n\n⚠ В объявлениях остался {Город} — сначала лучше нажать «По городам». Иначе метка будет удалена из заголовков.';
  if(!confirm(msg)) return;
  if(btn){ btn.disabled=true; btn.textContent='Сохраняю…'; }
  // 1) сохранить черновик целиком
  fetch('/api/ychannel.php',{method:'POST',headers:{'Content-Type':'application/json'},credentials:'include',
    body:JSON.stringify({project:CUR.pid,action:'draft_save',draft:cur})})
    .then(function(r){return r.json();})
    .then(function(d){ if(!d.ok) throw new Error(d.error||'save'); BUILD.draft=d.draft;
      if(btn){ btn.textContent='Заливаю в Директ…'; }
      // 2) залить кампанию по индексу
      return fetch('/api/ychannel.php',{method:'POST',headers:{'Content-Type':'application/json'},credentials:'include',
        body:JSON.stringify({project:CUR.pid,action:'draft_deploy',index:ci})}).then(function(r){return r.json();});
    })
    .then(function(d){
      if(!d.ok){
        if(btn){ btn.disabled=false; btn.textContent='Залить в Директ'; }
        alert('Не удалось залить: '+(d.message||d.error||'ошибка')); return;
      }
      var rep=d.report||{};
      BUILD.draft.campaigns[ci].deployed={id:rep.campaign_id,groups:rep.groups,keywords:rep.keywords,ads:rep.ads,at:new Date().toISOString()};
      var txt='Кампания создана в Директе на паузе.\nID '+rep.campaign_id+'\nГрупп: '+rep.groups+' · фраз: '+rep.keywords+' · объявлений: '+rep.ads;
      if(rep.warnings&&rep.warnings.length) txt+='\n\nПредупреждения:\n- '+rep.warnings.slice(0,10).join('\n- ');
      alert(txt);
      renderDraft();
    })
    .catch(function(){ if(btn){ btn.disabled=false; btn.textContent='Залить в Директ'; } alert('Ошибка сети при заливке.'); });
}
// Тихо пометить фразу в память проекта (без обновления KN_MAP — раздел build)
function knMarkSilent(kind,value,verdict){
  if(!value) return;
  fetch('/api/knowledge.php',{method:'POST',headers:{'Content-Type':'application/json'},credentials:'include',
    body:JSON.stringify({project:CUR.pid,action:'mark',kind:kind,value:value,verdict:verdict,section:'build'})}).catch(function(){});
}
function drKwChip(k){
  var ph=(typeof k==='string')?k:(k.phrase||''); var fr=(k&&k.freq)?k.freq:null; var did=(k&&k.direct_id)?k.direct_id:'';
  return '<span class="dr-kw" data-kw="'+esc(ph)+'"'+(fr?(' data-freq="'+fr+'"'):'')+(did?(' data-did="'+did+'"'):'')+'>'+esc(ph)+(fr?('<i>'+nf(fr)+'</i>'):'')+'<button type="button" class="dr-kw-x" title="Убрать фразу">×</button></span>';
}
function drCnt(cur,max){ return '<span class="dr-cnt'+(cur>max?' over':'')+'">'+cur+'/'+max+'</span>'; }
function drAdSumUrl(a){ return (a.display||'') || ((a.url||'').replace(/^https?:\/\//,'').replace(/\/$/,'').slice(0,28)); }
function drAdEditor(a,ai,isRsya){
  var q=a.quick||[];
  var h='<div class="dr-ad" data-ai="'+ai+'" data-did="'+(a.direct_id||'')+'">';
  // Компактная строка-сводка (клик — раскрыть/свернуть редактор). Для РСЯ показываем значок ошибки картинки.
  var sumWarn=(isRsya&&a.image_stale)?'<span class="dr-sum-warn" title="Картинку не принял Директ — перезагрузите">⚠</span>':
              ((isRsya&&!a.image_hash)?'<span class="dr-sum-warn muted2" title="Нет картинки для РСЯ">🖼</span>':'');
  h+='<div class="dr-ad-sum'+((isRsya&&a.image_stale)?' has-warn':'')+'"><span class="dr-ad-caret">▸</span>'+sumWarn+
     '<span class="dr-sum-t">'+esc(a.title||'(без заголовка)')+'</span>'+
     '<span class="dr-sum-x">'+esc(a.text||'')+'</span>'+
     '<span class="dr-sum-u">'+esc(drAdSumUrl(a))+'</span></div>';
  h+='<div class="dr-ad-edit" style="display:none">';
  h+='<div class="dr-ad-head"><b class="muted" style="font-size:11.5px">Объявление '+(ai+1)+(isRsya?' · РСЯ':' · Поиск')+'</b>'+
     '<button type="button" class="btn btn-ghost mini dr-regen">✦ Перегенерировать</button></div>';
  // РСЯ: изображение — главный элемент, показываем первым. В сетях решает картинка.
  if(isRsya){
    var stale=!!a.image_stale;                 // прежняя картинка не принята Директом — нужно перезагрузить
    var hasImg=!!a.image_hash && !stale;
    var prev=a.image_url||'';
    var stateTxt=stale?'⚠ загрузите заново (не принята Директом)':(hasImg?'✓ загружена':'нет картинки');
    var stateCls=stale?' stale':(hasImg?' ok':'');
    h+='<div class="dr-img'+(stale?' stale':'')+'">'+
       '<div class="dr-img-h"><span>Изображение (обязательно для РСЯ)</span> '+
         '<button type="button" class="btn btn-ghost mini dr-img-prompt">✦ Промт (ИИ)</button>'+
         '<button type="button" class="dr-img-copy" title="Скопировать промт">'+
           '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="9" y="9" width="13" height="13" rx="2"></rect><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"></path></svg>'+
         '</button></div>'+
       '<textarea class="dr-in dr-img-ptxt" rows="2" placeholder="Промт для генерации картинки (нарисуйте в ChatGPT, затем загрузите файл)">'+esc(a.image_prompt||'')+'</textarea>'+
       '<div class="dr-img-row">'+
         '<input type="hidden" class="dr-img-hash" value="'+esc(a.image_hash||'')+'">'+
         '<input type="hidden" class="dr-img-url" value="'+esc(prev)+'">'+
         '<input type="hidden" class="dr-img-stale" value="'+(stale?'1':'')+'">'+
         '<label class="btn btn-ghost mini dr-img-uplbl">'+(stale?'Перезагрузить картинку':'Загрузить картинку')+'<input type="file" accept="image/*" class="dr-img-file" style="display:none"></label>'+
         '<span class="dr-img-state'+stateCls+'">'+stateTxt+'</span>'+
         '<img class="dr-img-prev"'+(prev?(' src="'+esc(prev)+'"'):' style="display:none"')+' alt="превью">'+
       '</div>'+
       '<div class="muted" style="font-size:11px">Без текста и логотипов на картинке, 1:1 (от 450×450) или 16:9. Загрузка сразу отправляет картинку в аккаунт Директа.</div>'+
       '</div>';
  }
  h+='<label class="dr-fl"><span>Заголовок 1 '+drCnt((a.title||'').length,DR_LIM.title)+'</span><input class="dr-in dr-af dr-cf" data-f="title" maxlength="'+DR_LIM.title+'" value="'+esc(a.title||'')+'"></label>';
  h+='<label class="dr-fl"><span>Заголовок 2 '+drCnt((a.title2||'').length,DR_LIM.title2)+'</span><input class="dr-in dr-af dr-cf" data-f="title2" maxlength="'+DR_LIM.title2+'" value="'+esc(a.title2||'')+'"></label>';
  h+='<label class="dr-fl"><span>Текст '+drCnt((a.text||'').length,DR_LIM.text)+'</span><textarea class="dr-in dr-af dr-cf" data-f="text" maxlength="'+DR_LIM.text+'" rows="2">'+esc(a.text||'')+'</textarea></label>';
  h+='<div class="dr-fl"><span>Быстрые ссылки</span><div class="dr-quicks">';
  for(var i=0;i<4;i++){ h+='<input class="dr-in dr-quick" maxlength="'+DR_LIM.quick+'" placeholder="Ссылка '+(i+1)+'" value="'+esc(q[i]||'')+'">'; }
  h+='</div></div>';
  // Поиск: отображаемый путь релевантен; в РСЯ его нет — показываем только URL.
  if(isRsya){
    h+='<label class="dr-fl"><span>Ссылка (URL)</span><input class="dr-in dr-af" data-f="url" value="'+esc(a.url||'')+'"></label>';
  } else {
    h+='<div class="dr-meta-row">'+
       '<label class="dr-fl"><span>Ссылка (URL)</span><input class="dr-in dr-af" data-f="url" value="'+esc(a.url||'')+'"></label>'+
       '<label class="dr-fl dr-fl-s"><span>Отображаемый путь '+drCnt((a.display||'').length,DR_LIM.display)+'</span><input class="dr-in dr-af dr-cf" data-f="display" maxlength="'+DR_LIM.display+'" value="'+esc(a.display||'')+'"></label>'+
       '</div>';
  }
  h+='</div>'; // /dr-ad-edit
  h+='</div>'; // /dr-ad
  return h;
}
// Обновить компактную сводку объявления по значениям полей
function drRefreshAdSummary(ad){
  var t=drGV(ad,'input[data-f="title"]'), x=drGV(ad,'[data-f="text"]');
  var disp=drGV(ad,'input[data-f="display"]'), url=drGV(ad,'input[data-f="url"]');
  var u=disp||url.replace(/^https?:\/\//,'').replace(/\/$/,'').slice(0,28);
  var st=ad.querySelector('.dr-sum-t'), sx=ad.querySelector('.dr-sum-x'), su=ad.querySelector('.dr-sum-u');
  if(st) st.textContent=t||'(без заголовка)'; if(sx) sx.textContent=x; if(su) su.textContent=u;
}
function drGV(scope,sel){ var e=scope.querySelector(sel); return e?e.value:''; }
function drSV(scope,sel,v){ var e=scope.querySelector(sel); if(e) e.value=(v==null?'':v); }
function drSplit(s){ return (s||'').split(/[,\n;]+/).map(function(x){return x.trim();}).filter(Boolean); }
// Собрать одну кампанию из её DOM-элемента (tmpl — исходные данные для сохранения type/бюджета/deployed)
function collectCampaignEl(cEl,tmpl){
  tmpl=tmpl||{};
  // Минус-слова кампании (отдельный блок). Если блока нет в DOM — берём из модели.
  var cmw=cEl.querySelector('.dr-cminuses'), cminus;
  if(cmw){ cminus=[]; cmw.querySelectorAll('.dr-mn').forEach(function(m){var w=m.getAttribute('data-m'); if(w)cminus.push(w);}); }
  else cminus=tmpl.minus_words||[];
  var camp={ name:drGV(cEl,'.dr-cname'), type:tmpl.type||cEl.getAttribute('data-type')||'search',
    strategy:(tmpl.strategy||''),
    daily:(tmpl.daily!=null?tmpl.daily:''), cpa:(tmpl.cpa!=null?tmpl.cpa:''),
    minus_words:cminus, groups:[] };
  if(tmpl.deployed) camp.deployed=tmpl.deployed;
  cEl.querySelectorAll('.dr-grp').forEach(function(gEl){
    var gdid=gEl.getAttribute('data-did');
    var grp={ name:drGV(gEl,'.dr-gname'), keywords:[], ads:[], minus_words:[] };
    if(gdid) grp.direct_id=+gdid;
    gEl.querySelectorAll('.dr-kws .dr-kw').forEach(function(ch){
      var ph=ch.getAttribute('data-kw'); var fr=ch.getAttribute('data-freq'); var did=ch.getAttribute('data-did');
      if(ph){ var kw={phrase:ph, freq:fr?+fr:null}; if(did) kw.direct_id=+did; grp.keywords.push(kw); }
    });
    gEl.querySelectorAll('.dr-ad').forEach(function(aEl){
      var quick=[]; aEl.querySelectorAll('.dr-quick').forEach(function(qi){ if(qi.value.trim()) quick.push(qi.value.trim()); });
      var adid=aEl.getAttribute('data-did');
      var ad={ title:drGV(aEl,'input[data-f="title"]'), title2:drGV(aEl,'input[data-f="title2"]'),
        text:drGV(aEl,'[data-f="text"]'), quick:quick, url:drGV(aEl,'input[data-f="url"]'), display:drGV(aEl,'input[data-f="display"]') };
      if(adid) ad.direct_id=+adid;
      var ih=aEl.querySelector('.dr-img-hash'); if(ih&&ih.value) ad.image_hash=ih.value;
      var iu=aEl.querySelector('.dr-img-url'); if(iu&&iu.value) ad.image_url=iu.value; // лёгкое превью (миниатюра) для показа и будущего A/B
      var isl=aEl.querySelector('.dr-img-stale'); if(isl&&isl.value==='1'&&!(ih&&ih.value)) ad.image_stale=true; // «перезагрузить» (пока нет нового хэша)
      var ip=aEl.querySelector('.dr-img-ptxt'); if(ip&&ip.value.trim()) ad.image_prompt=ip.value.trim();
      grp.ads.push(ad);
    });
    camp.groups.push(grp);
  });
  return camp;
}
// Собрать весь черновик: берём клон модели и обновляем те кампании, что сейчас в DOM (по data-ci).
function collectDraft(){
  var base=JSON.parse(JSON.stringify(BUILD.draft||{campaigns:[]}));
  if(!base.campaigns) base.campaigns=[];
  document.querySelectorAll('#draftBox .dr-camp').forEach(function(cEl){
    var ci=+cEl.getAttribute('data-ci'); base.campaigns[ci]=collectCampaignEl(cEl, base.campaigns[ci]||{});
  });
  return base;
}
function wireDraft(box){
  box=box||document.getElementById('draftBox'); if(!box) return;
  if(box._wired) return; box._wired=true; // делегированные обработчики вешаем один раз на #draftBox
  // Список: открыть кампанию в отдельном окне редактирования
  box.addEventListener('click',function(e){
    var b=e.target.closest && e.target.closest('.dr-edit'); if(!b) return;
    drEditCampaign(+b.getAttribute('data-ci'));
  });
  // Вернуться к списку кампаний
  box.addEventListener('click',function(e){
    var b=e.target.closest && e.target.closest('.dr-back'); if(!b) return;
    drBackToList();
  });
  // Удалить черновик кампании из списка
  box.addEventListener('click',function(e){
    var b=e.target.closest && e.target.closest('.dr-del'); if(!b) return;
    drDeleteCampaign(+b.getAttribute('data-ci'));
  });
  // Сохранить изменения (в отдельном окне редактирования)
  box.addEventListener('click',function(e){
    var b=e.target.closest && e.target.closest('.dr-save-btn'); if(!b) return;
    b.disabled=true; b.textContent='Сохраняю…';
    var msg=box.querySelector('.dr-save-msg');
    fetch('/api/ychannel.php',{method:'POST',headers:{'Content-Type':'application/json'},credentials:'include',
      body:JSON.stringify({project:CUR.pid,action:'draft_save',draft:collectDraft()})})
      .then(function(r){return r.json();})
      .then(function(d){ b.disabled=false; b.textContent='Сохранить изменения';
        if(!d.ok){ if(msg) msg.textContent='Ошибка: '+esc(d.error||''); return; }
        BUILD.draft=d.draft; if(msg) msg.textContent='Сохранено'; })
      .catch(function(){ b.disabled=false; b.textContent='Сохранить изменения'; });
  });
  // Живые счётчики символов
  box.addEventListener('input',function(e){
    var el=e.target; if(!el.classList||!el.classList.contains('dr-cf')) return;
    var lab=el.closest('label'); if(!lab) return; var cnt=lab.querySelector('.dr-cnt'); if(!cnt) return;
    var max=+el.getAttribute('maxlength')||0, cur=(el.value||'').length;
    cnt.textContent=cur+'/'+max; cnt.classList.toggle('over',cur>max);
  });
  // Удалить фразу (+ запомнить как исключённую)
  box.addEventListener('click',function(e){
    var x=e.target.closest && e.target.closest('.dr-kw-x'); if(!x) return;
    var chip=x.closest('.dr-kw'); if(!chip) return;
    var grp=chip.closest('.dr-grp');
    knMarkSilent('keyword', chip.getAttribute('data-kw'), 'excluded');
    chip.remove();
    if(grp){ var tg=grp.querySelector('.dr-kw-toggle'); if(tg) tg.textContent='Ключи ('+grp.querySelectorAll('.dr-kws .dr-kw').length+')'; }
  });
  // Добавить фразу по Enter (+ запомнить как приоритетную)
  box.addEventListener('keydown',function(e){
    var inp=e.target; if(!inp.classList) return;
    if(inp.classList.contains('dr-kw-inp')){
      if(e.key!=='Enter') return; e.preventDefault();
      var v=inp.value.trim(); if(!v) return;
      var grp=inp.closest('.dr-grp'); var kws=grp&&grp.querySelector('.dr-kws');
      if(kws){ var tmp=document.createElement('div'); tmp.innerHTML=drKwChip(v); kws.appendChild(tmp.firstChild); }
      knMarkSilent('keyword', v, 'good'); inp.value='';
      if(grp){ var tg=grp.querySelector('.dr-kw-toggle'); if(tg) tg.textContent='Ключи ('+grp.querySelectorAll('.dr-kws .dr-kw').length+')'; }
      return;
    }
    if(inp.classList.contains('dr-cminus-inp')){
      if(e.key!=='Enter') return; e.preventDefault();
      var mv=inp.value.trim(); if(!mv) return;
      var cw=inp.closest('.dr-cmw'); var mns=cw&&cw.querySelector('.dr-cminuses');
      if(mns){ var t2=document.createElement('div'); t2.innerHTML=drMinusChip(mv); mns.appendChild(t2.firstChild); }
      knMarkSilent('minus', mv, 'good'); inp.value='';
      return;
    }
  });
  // Удалить минус-слово (+ в память как исключённое)
  box.addEventListener('click',function(e){
    var x=e.target.closest && e.target.closest('.dr-mn-x'); if(!x) return;
    var chip=x.closest('.dr-mn'); if(!chip) return;
    knMarkSilent('minus', chip.getAttribute('data-m'), 'excluded');
    chip.remove();
  });
  // Разбить группу по городам через ИИ (сервер пишет объявления с городом в тексте)
  box.addEventListener('click',function(e){
    var b=e.target.closest && e.target.closest('.dr-city'); if(!b) return;
    var cEl=b.closest('.dr-camp'), gEl=b.closest('.dr-grp');
    var ci=+cEl.getAttribute('data-ci'), gi=+gEl.getAttribute('data-gi');
    b.disabled=true; b.classList.add('busy');
    var cur=collectDraft();
    fetch('/api/ychannel.php',{method:'POST',headers:{'Content-Type':'application/json'},credentials:'include',
      body:JSON.stringify({project:CUR.pid,action:'draft_city_ai',draft:cur,ci:ci,gi:gi})})
      .then(function(r){return r.json();})
      .then(function(d){ b.disabled=false; b.classList.remove('busy');
        if(!d.ok){ alert(d.error==='no_cities'?(d.message||'В запросах группы не нашлось городов.'):('Не удалось: '+(d.message||d.error))); return; }
        BUILD.draft=d.draft; renderDraft();
      })
      .catch(function(){ b.disabled=false; b.classList.remove('busy'); alert('Ошибка сети'); });
  });
  // Залить кампанию в Директ (Этап 4)
  box.addEventListener('click',function(e){
    var b=e.target.closest && e.target.closest('.dr-deploy'); if(!b) return;
    drDeploy(+b.getAttribute('data-ci'), b);
  });
  // Обновить (синхронизировать) залитую кампанию
  box.addEventListener('click',function(e){
    var b=e.target.closest && e.target.closest('.dr-sync'); if(!b) return;
    drSync(+b.getAttribute('data-ci'), b);
  });
  // Загрузить структуру кампании ИЗ Директа в черновик (обратная синхронизация)
  box.addEventListener('click',function(e){
    var b=e.target.closest && e.target.closest('.dr-import'); if(!b) return;
    drImport(+b.getAttribute('data-ci'), b);
  });
  // Перейти к следующему объявлению с непринятой картинкой (циклично), раскрыв его редактор
  box.addEventListener('click',function(e){
    var b=e.target.closest && e.target.closest('.dr-stale-jump'); if(!b) return;
    var sums=box.querySelectorAll('.dr-ad-sum.has-warn'); if(!sums.length) return;
    var idx=(+b.getAttribute('data-idx')||0); if(idx>=sums.length) idx=0;
    var sum=sums[idx]; var ad=sum.closest('.dr-ad'); var ed=ad&&ad.querySelector('.dr-ad-edit'); var car=sum.querySelector('.dr-ad-caret');
    if(ed&&ed.style.display==='none'){ ed.style.display=''; if(car) car.textContent='▾'; }
    sum.scrollIntoView({block:'center',behavior:'smooth'});
    b.setAttribute('data-idx', idx+1);
  });
  // Добавление кампании/группы/объявления
  box.addEventListener('click',function(e){
    if(e.target.closest && e.target.closest('.dr-add-camp')){ drAddCampaign(); return; }
    var ag=e.target.closest && e.target.closest('.dr-add-grp');
    if(ag){ drAddGroup(+ag.closest('.dr-camp').getAttribute('data-ci')); return; }
    var aa=e.target.closest && e.target.closest('.dr-add-ad');
    if(aa){ var gEl=aa.closest('.dr-grp'); drAddAd(+aa.closest('.dr-camp').getAttribute('data-ci'), +gEl.getAttribute('data-gi')); return; }
  });
  // Переключатель площадок (Поиск / РСЯ) в списке
  box.addEventListener('click',function(e){
    var b=e.target.closest && e.target.closest('.dr-plat'); if(!b) return;
    BUILD.platform=b.getAttribute('data-pf')||'search'; BUILD.editCi=null; renderDraft();
  });
  // РСЯ: промт картинки (ИИ)
  box.addEventListener('click',function(e){
    var b=e.target.closest && e.target.closest('.dr-img-prompt'); if(!b) return;
    var aEl=b.closest('.dr-ad'), gEl=b.closest('.dr-grp');
    var gname=drGV(gEl,'.dr-gname'), title=drGV(aEl,'input[data-f="title"]');
    var ta=aEl.querySelector('.dr-img-ptxt');
    b.disabled=true; b.textContent='ИИ думает…';
    fetch('/api/ychannel.php',{method:'POST',headers:{'Content-Type':'application/json'},credentials:'include',
      body:JSON.stringify({project:CUR.pid,action:'img_prompt',group:gname,title:title})})
      .then(function(r){return r.json();})
      .then(function(d){ b.disabled=false; b.textContent='✦ Промт (ИИ)';
        if(!d.ok){ alert('Не удалось: '+(d.message||d.error||'')); return; }
        if(ta) ta.value=d.prompt||''; })
      .catch(function(){ b.disabled=false; b.textContent='✦ Промт (ИИ)'; alert('Ошибка сети'); });
  });
  // РСЯ: скопировать промт картинки в буфер обмена
  box.addEventListener('click',function(e){
    var b=e.target.closest && e.target.closest('.dr-img-copy'); if(!b) return;
    var aEl=b.closest('.dr-ad'); var ta=aEl.querySelector('.dr-img-ptxt'); var txt=ta?ta.value:'';
    if(!txt.trim()){ return; }
    var done=function(){ b.classList.add('ok'); setTimeout(function(){ b.classList.remove('ok'); },1200); };
    if(navigator.clipboard&&navigator.clipboard.writeText){ navigator.clipboard.writeText(txt).then(done,function(){ if(ta){ta.select();document.execCommand('copy');} done(); }); }
    else if(ta){ ta.select(); document.execCommand('copy'); done(); }
  });
  // Уменьшить картинку до миниатюры (для превью и будущего A/B) — не грузим в БД оригинал
  function drThumb(dataUrl,cb){
    var img=new Image();
    img.onload=function(){ var max=256, w=img.width, hgt=img.height; var s=Math.min(1,max/Math.max(w,hgt));
      var c=document.createElement('canvas'); c.width=Math.round(w*s); c.height=Math.round(hgt*s);
      try{ c.getContext('2d').drawImage(img,0,0,c.width,c.height); cb(c.toDataURL('image/jpeg',0.8)); }catch(err){ cb(''); } };
    img.onerror=function(){ cb(''); };
    img.src=dataUrl;
  }
  // РСЯ: загрузка картинки в аккаунт Директа + локальное превью
  box.addEventListener('change',function(e){
    var f=e.target; if(!f.classList||!f.classList.contains('dr-img-file')) return;
    var file=f.files&&f.files[0]; if(!file) return;
    var aEl=f.closest('.dr-ad'); var state=aEl.querySelector('.dr-img-state'), hash=aEl.querySelector('.dr-img-hash');
    var urlInp=aEl.querySelector('.dr-img-url'), prevImg=aEl.querySelector('.dr-img-prev'), staleInp=aEl.querySelector('.dr-img-stale');
    if(file.size>10*1024*1024){ if(state) state.textContent='файл больше 10 МБ'; return; }
    if(state){ state.textContent='загружаю…'; state.classList.remove('ok'); state.classList.remove('stale'); }
    var fr=new FileReader();
    fr.onload=function(){
      // Сразу показываем превью и сохраняем миниатюру
      drThumb(fr.result,function(thumb){ if(thumb){ if(prevImg){ prevImg.src=thumb; prevImg.style.display=''; } if(urlInp) urlInp.value=thumb; } });
      fetch('/api/ychannel.php',{method:'POST',headers:{'Content-Type':'application/json'},credentials:'include',
        body:JSON.stringify({project:CUR.pid,action:'img_upload',image:fr.result,name:file.name})})
        .then(function(r){return r.json();})
        .then(function(d){ if(!d.ok){ if(state) state.textContent='ошибка: '+(d.message||d.error||''); return; }
          if(hash) hash.value=d.hash||''; if(staleInp) staleInp.value=''; // новая картинка — флаг «перезагрузить» снят
          var imgBox=aEl.querySelector('.dr-img'); if(imgBox) imgBox.classList.remove('stale');
          if(state){ state.textContent='✓ загружена'; state.classList.add('ok'); } })
        .catch(function(){ if(state) state.textContent='ошибка сети'; });
    };
    fr.readAsDataURL(file);
  });
  // Показать/скрыть панель ключей группы
  box.addEventListener('click',function(e){
    var b=e.target.closest && e.target.closest('.dr-kw-toggle'); if(!b) return;
    var grp=b.closest('.dr-grp'), p=grp.querySelector('.dr-kw-panel');
    if(p){ var open=p.style.display!=='none'; p.style.display=open?'none':''; b.classList.toggle('active',!open); }
  });
  // Подобрать ключи из статистики (кнопки минус-слов обрабатываются отдельно ниже)
  box.addEventListener('click',function(e){
    var b=e.target.closest && e.target.closest('.dr-kw-load'); if(!b) return;
    if(b.classList.contains('dr-minus-load')||b.classList.contains('dr-cminus-load')) return;
    var grp=b.closest('.dr-grp'); drSuggest(grp,b);
  });
  // Добавить подобранную фразу в группу
  box.addEventListener('click',function(e){
    var s=e.target.closest && e.target.closest('.dr-sug-add'); if(!s) return;
    var grp=s.closest('.dr-grp'), kws=grp.querySelector('.dr-kws');
    var ph=s.getAttribute('data-p'), fr=s.getAttribute('data-f');
    if(kws&&ph){ var tmp=document.createElement('div'); tmp.innerHTML=drKwChip({phrase:ph,freq:fr?+fr:null}); kws.appendChild(tmp.firstChild); knMarkSilent('keyword',ph,'good'); }
    var chip=s.closest('.dr-sug-row'); if(chip) chip.remove();
    var tg=grp.querySelector('.dr-kw-toggle'); if(tg){ var n=grp.querySelectorAll('.dr-kws .dr-kw').length; tg.textContent='Ключи ('+n+')'; }
  });
  // Отклонить подобранную фразу — записать в память как исключённую (не предлагать)
  box.addEventListener('click',function(e){
    var s=e.target.closest && e.target.closest('.dr-sug-x'); if(!s) return;
    knMarkSilent('keyword', s.getAttribute('data-p'), 'excluded');
    var row=s.closest('.dr-sug-row'); if(row) row.remove();
  });
  // Свернуть/развернуть блок минус-слов кампании
  box.addEventListener('click',function(e){
    var b=e.target.closest && e.target.closest('.dr-cmw-toggle'); if(!b) return;
    var cmw=b.closest('.dr-cmw'), body=cmw&&cmw.querySelector('.dr-cmw-body');
    if(body){ var hide=body.style.display!=='none'; body.style.display=hide?'none':''; b.textContent=hide?'развернуть ▸':'свернуть ▾'; }
  });
  // Подобрать минус-слова кампании (нерелевантные фразы из Метрики/Директа) — раскрываем блок
  box.addEventListener('click',function(e){
    var b=e.target.closest && e.target.closest('.dr-cminus-load'); if(!b) return;
    var cmw=b.closest('.dr-cmw'), body=cmw&&cmw.querySelector('.dr-cmw-body'), tg=cmw&&cmw.querySelector('.dr-cmw-toggle');
    if(body&&body.style.display==='none'){ body.style.display=''; if(tg) tg.textContent='свернуть ▾'; }
    drSuggestMinus(cmw, b);
  });
  // Добавить подобранное минус-слово чипом в блок кампании
  box.addEventListener('click',function(e){
    var s=e.target.closest && e.target.closest('.dr-cminus-add'); if(!s) return;
    var cw=s.closest('.dr-cmw'), mns=cw&&cw.querySelector('.dr-cminuses'), ph=s.getAttribute('data-p');
    if(mns&&ph){ var tmp=document.createElement('div'); tmp.innerHTML=drMinusChip(ph); mns.appendChild(tmp.firstChild); knMarkSilent('minus',ph,'good'); }
    var row=s.closest('.dr-sug-row'); if(row) row.remove();
  });
  // ИИ-генерация: новое объявление в группу
  box.addEventListener('click',function(e){
    var b=e.target.closest && e.target.closest('.dr-ai-ad'); if(!b) return;
    var gEl=b.closest('.dr-grp'), cEl=b.closest('.dr-camp');
    var kws=[]; gEl.querySelectorAll('.dr-kws .dr-kw').forEach(function(ch){var p=ch.getAttribute('data-kw'); if(p)kws.push(p);});
    var gname=drGV(gEl,'.dr-gname');
    b.disabled=true; b.textContent='ИИ пишет…';
    fetch('/api/ychannel.php',{method:'POST',headers:{'Content-Type':'application/json'},credentials:'include',
      body:JSON.stringify({project:CUR.pid,action:'draft_regen_ad',group:gname,keywords:kws})})
      .then(function(r){return r.json();})
      .then(function(d){ b.disabled=false; b.textContent='✦ Объявление (ИИ)';
        if(!d.ok){ alert('Не удалось: '+(d.message||d.error||'')); return; }
        drSyncModel(); var ci=+cEl.getAttribute('data-ci'), gi=+gEl.getAttribute('data-gi');
        if(BUILD.draft.campaigns[ci]&&BUILD.draft.campaigns[ci].groups[gi]){ BUILD.draft.campaigns[ci].groups[gi].ads.push(d.ad); renderDraft(); }
      })
      .catch(function(){ b.disabled=false; b.textContent='✦ Объявление (ИИ)'; alert('Ошибка сети'); });
  });
  // ИИ-генерация: новая группа (кластер) в кампанию
  box.addEventListener('click',function(e){
    var b=e.target.closest && e.target.closest('.dr-ai-grp'); if(!b) return;
    var cEl=b.closest('.dr-camp'); var ci=+cEl.getAttribute('data-ci');
    var ctype=cEl.getAttribute('data-type')||'search';
    var names=[]; cEl.querySelectorAll('.dr-gname').forEach(function(n){ if(n.value) names.push(n.value); });
    b.disabled=true; b.textContent='ИИ собирает…';
    fetch('/api/ychannel.php',{method:'POST',headers:{'Content-Type':'application/json'},credentials:'include',
      body:JSON.stringify({project:CUR.pid,action:'draft_gen_group',ctype:ctype,names:names})})
      .then(function(r){return r.json();})
      .then(function(d){ b.disabled=false; b.textContent='✦ Группа (ИИ)';
        if(!d.ok){ alert('Не удалось: '+(d.message||d.error||'')); return; }
        drSyncModel(); if(BUILD.draft.campaigns[ci]){ BUILD.draft.campaigns[ci].groups.push(d.group); renderDraft(); }
      })
      .catch(function(){ b.disabled=false; b.textContent='✦ Группа (ИИ)'; alert('Ошибка сети'); });
  });
  // Отклонить подобранное минус-слово (в память, не предлагать)
  box.addEventListener('click',function(e){
    var s=e.target.closest && e.target.closest('.dr-minus-x'); if(!s) return;
    knMarkSilent('minus', s.getAttribute('data-p'), 'excluded');
    var row=s.closest('.dr-sug-row'); if(row) row.remove();
  });
  // Раскрыть/свернуть объявление
  box.addEventListener('click',function(e){
    var s=e.target.closest && e.target.closest('.dr-ad-sum'); if(!s) return;
    var ad=s.closest('.dr-ad'), ed=ad.querySelector('.dr-ad-edit'), car=s.querySelector('.dr-ad-caret');
    var open=ed.style.display!=='none';
    if(open){ ed.style.display='none'; if(car) car.textContent='▸'; drRefreshAdSummary(ad); }
    else { ed.style.display=''; if(car) car.textContent='▾'; }
  });
  // Перегенерировать объявление
  box.addEventListener('click',function(e){
    var b=e.target.closest && e.target.closest('.dr-regen'); if(!b) return;
    var aEl=b.closest('.dr-ad'), gEl=b.closest('.dr-grp');
    var kws=[]; gEl.querySelectorAll('.dr-kws .dr-kw').forEach(function(ch){var p=ch.getAttribute('data-kw'); if(p)kws.push(p);});
    var gname=drGV(gEl,'.dr-gname'), avoid=drGV(aEl,'input[data-f="title"]');
    b.disabled=true; b.textContent='ИИ пишет…';
    fetch('/api/ychannel.php',{method:'POST',headers:{'Content-Type':'application/json'},credentials:'include',
      body:JSON.stringify({project:CUR.pid,action:'draft_regen_ad',group:gname,keywords:kws,avoid:avoid})})
      .then(function(r){return r.json();})
      .then(function(d){ b.disabled=false; b.textContent='✦ Перегенерировать';
        if(!d.ok){ b.textContent='Ошибка, ещё раз'; return; }
        var a=d.ad;
        drSV(aEl,'input[data-f="title"]',a.title); drSV(aEl,'input[data-f="title2"]',a.title2);
        drSV(aEl,'[data-f="text"]',a.text); drSV(aEl,'input[data-f="url"]',a.url); drSV(aEl,'input[data-f="display"]',a.display);
        var qi=aEl.querySelectorAll('.dr-quick'); for(var i=0;i<qi.length;i++){ qi[i].value=(a.quick&&a.quick[i])||''; }
        // обновить счётчики
        aEl.querySelectorAll('.dr-cf').forEach(function(el){ var lab=el.closest('label'); if(!lab)return; var cnt=lab.querySelector('.dr-cnt'); if(!cnt)return;
          var max=+el.getAttribute('maxlength')||0; cnt.textContent=(el.value||'').length+'/'+max; cnt.classList.toggle('over',(el.value||'').length>max); });
      })
      .catch(function(){ b.disabled=false; b.textContent='Ошибка сети'; });
  });
}
function bfCollect(){
  var g=[]; document.querySelectorAll('.bfGoal:checked').forEach(function(c){g.push(+c.value);});
  var val=function(id){var e=document.getElementById(id);return e?e.value:'';};
  var chk=function(id){var e=document.getElementById(id);return !!(e&&e.checked);};
  var typ=(document.querySelector('input[name="bfType"]:checked')||{}).value||'search';
  return { product:val('bfProduct'), landing:val('bfLanding'), geo:val('bfGeo'), lang:val('bfLang')||'ru',
    goals:g, goal:val('bfGoal')||'conv_pay', cpa:val('bfCpa'), daily:val('bfDaily'), cap:val('bfCap'), utp:val('bfUtp'), stop:val('bfStop'),
    utm:val('bfUtm'),
    types:{ search:typ==='search', rsya:typ==='rsya' } };
}
function wireBuilder(){
  // Выпадашка целей (множественный выбор)
  var gb=document.getElementById('bfGoalBtn'), gm=document.getElementById('bfGoalMenu');
  if(gb&&gm){
    gb.addEventListener('click',function(e){ e.stopPropagation(); gm.style.display=(gm.style.display==='none'?'block':'none'); });
    document.addEventListener('click',function(){ gm.style.display='none'; });
    gm.addEventListener('click',function(e){ e.stopPropagation(); });
    gm.addEventListener('change',function(){
      var ids=Array.prototype.map.call(gm.querySelectorAll('.bfGoal:checked'),function(c){return +c.value;});
      gb.textContent=bfGoalLabel(ids);
    });
  }
  // Сворачивание брифа
  var bt=document.getElementById('bfToggle'), bb=document.getElementById('bfBody');
  if(bt&&bb) bt.addEventListener('click',function(){
    var hide=bb.style.display!=='none'; bb.style.display=hide?'none':'';
    bt.textContent=hide?'развернуть ▸':'свернуть ▾';
    try{ localStorage.setItem('bf_collapsed',hide?'1':'0'); }catch(e){}
  });
  // Сегмент-переключатель типа кампании (Поиск/РСЯ, только один)
  var seg=document.getElementById('bfTypeSeg');
  if(seg) seg.addEventListener('change',function(){
    seg.querySelectorAll('.bf-seg-o').forEach(function(o){ var r=o.querySelector('input'); o.classList.toggle('on', r&&r.checked); });
  });
  // UTM: заполнить шаблон через ИИ
  var ua=document.getElementById('bfUtmAi');
  if(ua) ua.addEventListener('click',function(){
    ua.disabled=true; ua.textContent='ИИ подбирает…';
    fetch('/api/ychannel.php',{method:'POST',headers:{'Content-Type':'application/json'},credentials:'include',
      body:JSON.stringify({project:CUR.pid,action:'utm_assist'})})
      .then(function(r){return r.json();})
      .then(function(d){ ua.disabled=false; ua.textContent='✦ Заполнить (ИИ)';
        var f=document.getElementById('bfUtm'); if(d.ok&&f) f.value=d.utm||''; })
      .catch(function(){ ua.disabled=false; ua.textContent='✦ Заполнить (ИИ)'; });
  });
  var save=document.getElementById('bfSave');
  if(save) save.addEventListener('click',function(){
    save.disabled=true; save.textContent='Сохраняю…';
    fetch('/api/ychannel.php',{method:'POST',headers:{'Content-Type':'application/json'},credentials:'include',
      body:JSON.stringify({project:CUR.pid,action:'brief_save',brief:bfCollect()})})
      .then(function(r){return r.json();})
      .then(function(d){ save.disabled=false; save.textContent='Сохранить бриф'; var n=document.getElementById('bfSaved');
        if(!d.ok){ if(n) n.textContent='Ошибка: '+esc(d.error||''); return; }
        BUILD.data=d.brief; if(n) n.textContent='Сохранён только что'; })
      .catch(function(){ save.disabled=false; save.textContent='Сохранить бриф'; });
  });
  // Общая кнопка «Сохранить»: пишет и бриф, и черновик на нашей стороне. В Директ ничего не отправляется.
  var saveAll=document.getElementById('bfSaveAll');
  if(saveAll) saveAll.addEventListener('click',function(){
    saveAll.disabled=true; saveAll.textContent='Сохраняю…'; var n=document.getElementById('bfSavedAll'); if(n) n.textContent='';
    fetch('/api/ychannel.php',{method:'POST',headers:{'Content-Type':'application/json'},credentials:'include',
      body:JSON.stringify({project:CUR.pid,action:'brief_save',brief:bfCollect()})})
      .then(function(r){return r.json();})
      .then(function(d){ if(!d.ok) throw new Error(d.error||'brief'); BUILD.data=d.brief;
        // Черновик сохраняем только если он есть (собран)
        if(BUILD.draft&&BUILD.draft.campaigns&&BUILD.draft.campaigns.length){
          return fetch('/api/ychannel.php',{method:'POST',headers:{'Content-Type':'application/json'},credentials:'include',
            body:JSON.stringify({project:CUR.pid,action:'draft_save',draft:collectDraft()})}).then(function(r){return r.json();});
        }
        return {ok:true, draft:BUILD.draft};
      })
      .then(function(d){ saveAll.disabled=false; saveAll.textContent='Сохранить';
        if(d&&d.ok&&d.draft){ BUILD.draft=d.draft; renderDraft(); }
        if(n) n.textContent='Сохранено'; })
      .catch(function(){ saveAll.disabled=false; saveAll.textContent='Сохранить'; if(n) n.textContent='Ошибка сохранения'; });
  });
  var as=document.getElementById('bfAssist');
  if(as) as.addEventListener('click',function(){
    as.disabled=true; as.textContent='ИИ изучает сайт…';
    var note=document.getElementById('bfAssistNote'); if(note) note.textContent='';
    var landing=((document.getElementById('bfLanding')||{}).value||'').split('\n')[0];
    fetch('/api/ychannel.php',{method:'POST',headers:{'Content-Type':'application/json'},credentials:'include',
      body:JSON.stringify({project:CUR.pid,action:'brief_assist',landing:landing})})
      .then(function(r){return r.json();})
      .then(function(d){ as.disabled=false; as.textContent='✦ Заполнить по сайту (ИИ)';
        if(!d.ok){ if(note) note.textContent='Не получилось: '+esc(d.error==='no_ai_key'?'ИИ-ключ не настроен':(d.error||'ошибка')); return; }
        var s=d.suggest||{}, set=function(id,v){var e=document.getElementById(id); if(e&&v) e.value=v;};
        set('bfProduct',s.product); set('bfUtp',s.utp); set('bfGeo',s.geo); set('bfStop',s.stop);
        if(document.getElementById('bfSearch')) document.getElementById('bfSearch').checked=!!(s.types&&s.types.search);
        if(document.getElementById('bfRsya')) document.getElementById('bfRsya').checked=!!(s.types&&s.types.rsya);
        if(note) note.textContent='Черновик заполнен — проверьте и сохраните.';
      })
      .catch(function(){ as.disabled=false; as.textContent='✦ Заполнить по сайту (ИИ)'; if(note) note.textContent='Ошибка сети'; });
  });
  var gen=document.getElementById('bfGen');
  if(gen) gen.addEventListener('click',function(){
    var dbox=document.getElementById('draftBox');
    var wasNew=!!BUILD.createNew;
    gen.disabled=true; gen.textContent='ИИ собирает структуру…';
    if(dbox) dbox.innerHTML='<div class="muted" style="font-size:13px">ИИ подбирает семантику через Wordstat, кластеризует по группам и пишет объявления. Это может занять до минуты.</div>';
    fetch('/api/ychannel.php',{method:'POST',headers:{'Content-Type':'application/json'},credentials:'include',
      body:JSON.stringify({project:CUR.pid,action:'draft_generate',append:wasNew})})
      .then(function(r){return r.json();})
      .then(function(d){ gen.disabled=false;
        if(!d.ok){
          var msg=d.error==='no_brief'?'Сначала заполните и сохраните бриф.':(d.error==='no_ai_key'?'ИИ-ключ не настроен':(d.message||d.error||'Ошибка'));
          if(dbox) dbox.innerHTML='<div class="notice err">'+esc(msg)+'</div>';
          gen.textContent=(BUILD.draft&&!wasNew)?'Пересобрать черновик (ИИ)':'✦ Собрать черновик (ИИ)'; return;
        }
        BUILD.draft=d.draft; BUILD.createNew=false; gen.textContent='Пересобрать черновик (ИИ)';
        // Новую кампанию сразу открываем в отдельном окне редактирования
        if(wasNew && d.draft && d.draft.campaigns && d.draft.campaigns.length){
          var li=d.draft.campaigns.length-1; BUILD.platform=(d.draft.campaigns[li].type==='rsya')?'rsya':'search'; BUILD.editCi=li; renderBuilder();
        }
        else { BUILD.editCi=null; renderBuilder(); }
      })
      .catch(function(){ gen.disabled=false; gen.textContent=(BUILD.draft&&!wasNew)?'Пересобрать черновик (ИИ)':'✦ Собрать черновик (ИИ)';
        if(dbox) dbox.innerHTML='<div class="notice err">Ошибка сети</div>'; });
  });
}

// Модалка «Настройки проекта»: интеграции (подключить/сменить/отключить) + удаление проекта.
// Переиспользует классы data-picker/relink/unlink/proj-del — их навешивает wirePanel.
function projSettingsHtml(pid, mi, wi, di, pr, fx){
  pr=pr||{}; fx=fx||{};
  function chanRow(label, prov, st, changeTxt, hasPicker){
    var right, status;
    if(!st.connected){
      right='<a class="btn btn-primary mini" href="/api/yandex/connect.php?project='+pid+'&provider='+prov+'">Подключить</a>'; status='не подключено';
    } else if(hasPicker && !st.linked){
      right='<div class="set-picker" data-picker="'+prov+'"><div class="muted" style="font-size:13px">Загружаю…</div></div>'; status='выберите объект';
    } else {
      var change=(prov==='yandex_direct')
        ? '<a class="relink" href="/api/yandex/connect.php?project='+pid+'&provider=yandex_direct">сменить аккаунт</a>'
        : '<a href="#" class="relink" data-prov="'+prov+'">'+changeTxt+'</a>';
      right=change+' · <a href="#" class="unlink" data-prov="'+prov+'">отключить</a>'; status='подключено';
    }
    // Показ выбранного объекта (счётчик/сайт) + место под предупреждение об ошибке/несовпадении
    var obj='';
    if(st.connected && st.linked && st.ext_id){
      var objTxt=(prov==='yandex_metrika')?('Счётчик '+esc(st.ext_id)):esc(st.ext_id);
      obj='<div class="set-obj" data-objprov="'+prov+'" data-extid="'+esc(st.ext_id)+'">'+objTxt+'</div>'+
          '<div class="set-warn" data-warnprov="'+prov+'" style="display:none"></div>';
    }
    // Для Директа показываем имя подключённого аккаунта (заполняется из обзора при загрузке вкладки «Реклама»).
    var acc=(prov==='yandex_direct' && st.connected)?'<span class="set-direct-acc muted" style="font-size:12px"></span>':'';
    return '<div class="set-row"><div class="set-chan">'+esc(label)+' <span class="muted" style="font-size:12px">'+status+'</span>'+acc+obj+'</div>'+
      '<div class="set-act">'+right+'<div class="relink-box"></div></div></div>';
  }
  return '<div id="projSettings" class="sa-modal" style="display:none"><div class="sa-modal-card" style="max-width:580px">'+
    '<button type="button" class="sa-modal-x" data-close>×</button>'+
    '<div class="sa-modal-h">Настройки проекта</div>'+
    '<div class="set-sect"><div class="set-sh">Проект</div>'+
      '<div class="set-field"><label class="set-lbl">Название</label>'+
        '<div class="set-inline"><input type="text" id="setProjName" class="input" value="'+esc(pr.name||'')+'" placeholder="Название проекта" maxlength="190">'+
        '<button class="btn btn-primary mini" id="setProjNameSave" type="button">Сохранить</button></div></div>'+
      '<div class="set-field"><label class="set-lbl">Адрес сайта</label>'+
        '<div class="set-inline"><input type="text" id="setProjDomain" class="input" value="'+esc(pr.domain||'')+'" placeholder="например, site.ru (или site.рф)">'+
        '<button class="btn btn-ghost mini" id="setProjDomainSave" type="button">Сохранить</button></div>'+
        '<div class="muted" style="font-size:12px;margin-top:4px">Подтягивается автоматически при подключении Метрики или Вебмастера. Нужен для проверки позиций и доступности сайта.</div></div>'+
    '</div>'+
    '<div class="set-sect"><div class="set-sh">Интеграции</div>'+
      chanRow('Яндекс Метрика','yandex_metrika',mi,'изменить счётчик',true)+
      chanRow('Яндекс Вебмастер','yandex_webmaster',wi,'изменить сайт',true)+
      chanRow('Яндекс Директ','yandex_direct',di,'',false)+
      (fx.connected
        ? '<div class="set-row"><div class="set-chan">Flexbe <span class="muted" style="font-size:12px">подключено'+(fx.siteId?(' · сайт '+fx.siteId):'')+'</span></div>'+
            '<div class="set-act"><a href="#" class="fx-unlink">отключить</a></div></div>'
        : '<div class="set-field"><label class="set-lbl">Flexbe — правки SEO прямо на сайте</label>'+
            '<div class="set-inline"><input type="password" id="fxKey" class="input" placeholder="API-ключ Flexbe (scope сайта)" autocomplete="off">'+
            '<button class="btn btn-primary mini" id="fxConnect" type="button">Подключить</button></div>'+
            '<div class="muted" style="font-size:12px;margin-top:4px">Ключ: в кабинете Flexbe → Настройки → API. Нужен ключ уровня сайта. Хранится только у нас, на сайт пишем Title/Description и снимаем noindex по кнопке «Применить» в задачах.</div>'+
            '<div class="muted fx-msg" id="fxMsg" style="font-size:12px;margin-top:4px"></div></div>')+
    '</div>'+
    '<div class="set-sect"><div class="set-sh">Опасная зона</div>'+
      '<button class="btn btn-ghost mini proj-del" data-id="'+pid+'" type="button">Удалить проект</button>'+
      '<div class="muted" style="font-size:12px;margin-top:6px">Удалятся привязки каналов и проект. История аудитов сохранится.</div>'+
    '</div></div></div>';
}
function projPanelHtml(d){
  var mi=d.integrations.metrika, wi=d.integrations.webmaster, di=(d.integrations.direct||{connected:false,linked:false}), pid=d.project.id;
  var h='<div class="card an-panel"><div class="an-head">';
  // Заголовок + провайдеры со статус-галочкой и переподключением (иконки)
  // Фильтры: домен + период (+ произвольная дата) — выводим слева
  h+='<div class="an-filters">';
  h+='<div class="an-dd" id="anDomainDD"><button type="button" class="an-select an-dd-btn" id="anDomBtn">Все домены</button>'+
     '<div class="an-dd-menu" id="anDomMenu" style="display:none"></div></div>';
  if(mi.linked) h+='<div class="an-dd" id="anGoalDD"><button type="button" class="an-select an-dd-btn" id="anGoalBtn">Заявки</button>'+
     '<div class="an-dd-menu" id="anGoalMenu" style="display:none"></div></div>';
  if(mi.linked){
    var src=[['seo','Поиск (SEO)'],['all','Весь трафик'],['direct','Прямые'],['ad','Реклама']];
    h+='<select id="anSource" class="an-select" title="Источник трафика">'+src.map(function(s){return '<option value="'+s[0]+'"'+(CUR.source===s[0]?' selected':'')+'>'+s[1]+'</option>';}).join('')+'</select>';
  }
  var per=[['today','Сегодня'],['yesterday','Вчера'],['7','7 дней'],['30','30 дней'],['90','90 дней'],['365','365 дней'],['custom','Произвольный']];
  h+='<select id="anPeriod" class="an-select">'+per.map(function(p){return '<option value="'+p[0]+'"'+(CUR.period===p[0]?' selected':'')+'>'+p[1]+'</option>';}).join('')+'</select>';
  h+='<span id="anCustom" class="an-custom" style="display:none"><input type="date" id="anFrom" class="an-date"><input type="date" id="anTo" class="an-date"><button class="btn btn-primary mini" id="anApply" type="button">Ок</button></span>';
  h+='<a class="btn btn-ghost mini" href="/app/report.php?project='+pid+'" target="_blank" rel="noopener" title="Скачать PDF-отчёт по проекту">Отчёт (PDF)</a>';
  h+='<button class="proj-set-ico" id="projSetBtn" type="button" title="Настройки проекта" aria-label="Настройки проекта">'+
     '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="3"></circle><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"></path></svg></button>';
  h+='</div>'; // /an-filters
  // Заголовок + провайдеры (статус-галочка/переподключение) — выводим справа
  h+='<div class="an-title"><b>Аналитика проекта</b>'+
       '<a class="an-prov" data-prov="metrika" title="Яндекс Метрика — нажмите, чтобы подключить/переподключить" href="/api/yandex/connect.php?project='+pid+'&provider=yandex_metrika"><img class="int-ico'+(mi.linked?'':' off')+'" src="/assets/metrica.webp?v=1" alt="Метрика"></a>'+
       '<a class="an-prov" data-prov="webmaster" title="Яндекс Вебмастер — нажмите, чтобы подключить/переподключить" href="/api/yandex/connect.php?project='+pid+'&provider=yandex_webmaster"><img class="int-ico'+(wi.linked?'':' off')+'" src="/assets/webm.webp?v=1" alt="Вебмастер"></a>'+
       '<a class="an-prov" data-prov="direct" title="Яндекс Директ — нажмите, чтобы подключить/переподключить" href="/api/yandex/connect.php?project='+pid+'&provider=yandex_direct"><img class="int-ico'+(di.linked?'':' off')+'" src="/assets/ydirect.webp?v=1" alt="Директ"></a>'+
       '<span class="an-prov" title="Flexbe — интеграция в разработке (правки SEO прямо на сайте)"><img class="int-ico off" src="/assets/flexbe.webp?v=1" alt="Flexbe"></span>'+
       '<span id="anUpdated" class="an-updated" title=""></span></div>';
  h+='</div>'; // /an-head
  // Тело
  h+='<div id="anBody">';
  if(mi.linked || wi.linked){
    h+='<div id="anMetrika" class="kpi-row" style="margin-top:20px"></div>';
  }
  var missing='';
  if(!mi.connected) missing+='<a class="btn btn-primary mini" href="/api/yandex/connect.php?project='+pid+'&provider=yandex_metrika">Подключить Метрику</a>';
  if(!wi.connected) missing+='<a class="btn btn-primary mini" href="/api/yandex/connect.php?project='+pid+'&provider=yandex_webmaster">Подключить Вебмастер</a>';
  if(missing) h+='<div class="row-actions" style="margin-top:12px">'+missing+'</div>';
  h+='</div>'; // /anBody
  // ── Модалка «Настройки проекта»: интеграции (подключение/смена/отключение) + удаление ──
  h+=projSettingsHtml(pid, mi, wi, di, d.project, d.integrations.flexbe);
  h+='</div>'; // /an-panel
  // Вкладки проекта (перетаскиваемые, состояние запоминается): Страница, Позиции, ИИ-советы, Wordstat, История
  var seed=(d.project.domain||'').split('.')[0];
  // Определение вкладок: id + подпись. Порядок по умолчанию; реальный порядок применяется в wireTabs().
  var TABDEFS=[['pages','Аудиты'],['pos','Позиции'],['ai','Задачи'],['ws','Wordstat'],['art','Статьи'],['aivis','AI-видимость'],['stat','Статистика'],['camp','Реклама'],['tovar','Товары']];
  h+='<div id="projTabs" style="margin-top:16px">';
  // Полоса вкладок
  h+='<div class="tabnav" id="tabNav">'+TABDEFS.map(function(t){
    return '<button type="button" class="tab-btn" data-tab="'+t[0]+'" draggable="false">'+esc(t[1])+'</button>';
  }).join('')+'</div>';
  // Панели
  h+='<div class="tabpanels">';

  // ── Страница: форма «Проверить страницу» (переносится JS) + таблица страниц ──
  h+='<section class="tabpanel card" data-tab="pages">';
  h+='<div id="slotPageCheck"></div>';
  if(mi.linked){
    h+='<div class="tab-sec"><div class="int-h" style="margin-top:6px"><b><img class="int-ico" src="/assets/metrica.webp?v=1" alt="">Страницы по визитам</b>'+
       '<span class="muted" style="font-size:12.5px;margin-left:8px">топ-50, главная первой</span></div>'+
       '<div id="pagesBox"><div class="muted" style="font-size:13px">Загружаю страницы…</div></div></div>';
  }
  h+='</section>';

  // ── Позиции в Яндексе ──
  h+='<section class="tabpanel card" data-tab="pos">'+
    '<div class="tab-head"><b>Позиции в Яндексе</b>'+
      '<div class="tab-actions">'+
       '<select id="posRegion" class="an-select" title="Регион съёма позиций">'+regionOptions()+'</select>'+
       '<button class="btn btn-ghost mini" id="posAi" type="button">✦ ИИ-подбор</button>'+
       '<button class="btn btn-ghost mini" id="posImport" type="button">Импорт из Вебмастера</button>'+
       '<button class="btn btn-primary mini" id="posCheck" type="button">Проверить позиции</button></div></div>'+
    '<div id="posCityForm" class="pos-cityform" style="display:none">'+
       '<input type="text" id="posCityName" class="ws-input" list="cityList" placeholder="Начните вводить город, напр. Иркутск">'+
       '<datalist id="cityList">'+cityDatalist()+'</datalist>'+
       '<button class="btn btn-primary mini" id="posCityAdd" type="button">Добавить</button>'+
       '<button class="btn btn-ghost mini" id="posCityCancel" type="button">Отмена</button>'+
     '</div>'+
    '<div class="ws-search"><input type="text" id="posAdd" class="ws-input" placeholder="Добавить запрос для отслеживания"><button class="btn btn-ghost mini" id="posAddBtn" type="button">Добавить</button><button class="btn btn-ghost mini" id="posBulkBtn" type="button">Список</button></div>'+
    '<div id="posBulkWrap" style="display:none;margin-bottom:10px">'+
       '<textarea id="posBulk" class="ws-input" rows="5" style="width:100%;resize:vertical" placeholder="Запросы списком: по одному в строке или через запятую"></textarea>'+
       '<div class="row-actions" style="margin-top:6px"><button class="btn btn-primary mini" id="posBulkAdd" type="button">Добавить список</button><button class="btn btn-ghost mini" id="posBulkCancel" type="button">Отмена</button></div>'+
     '</div>'+
    '<div id="posBox"><div class="muted" style="font-size:13px">Загружаю…</div></div>'+
    '</section>';

  // ── ИИ-советы ──
  h+='<section class="tabpanel card" data-tab="ai">'+
    '<div class="tab-head"><b>Задачи</b>'+
      '<div class="tab-actions"><button class="btn btn-ghost mini" id="tasksArchBtn" type="button">Архив</button><button class="btn btn-primary mini" id="tasksAudit" type="button">Аудит</button></div></div>'+
    '<div id="tasksBox"><div class="muted" style="font-size:13px">Загружаю…</div></div>'+
    '</section>';

  // ── Wordstat: спрос и точки роста ──
  h+='<section class="tabpanel card" data-tab="ws">'+
    '<div class="tab-head"><b>Спрос и точки роста <span class="muted" style="font-weight:400;font-size:12.5px">Wordstat</span></b>'+
      '<div class="tab-actions"><button class="btn btn-ghost mini" id="wsSite" type="button">Анализ всего сайта</button></div></div>'+
    '<div class="ws-search"><input type="text" id="wsPhrase" class="ws-input" placeholder="Фраза или адрес страницы, напр. «'+esc(seed)+'» или https://'+esc(d.project.domain)+'/reviews_widget/"><button class="btn btn-primary mini" id="wsGo" type="button">Проверить спрос</button></div>'+
    '<div class="ws-hint muted" style="margin-bottom:10px">Введите ключевую фразу — покажем спрос и идеи. Или вставьте адрес страницы — подберём запросы для её расширения.</div>'+
    '<div id="wsBox"><div class="muted" style="font-size:13px">Загружаю спрос по запросам…</div></div>'+
    '</section>';

  // ── Статьи: генерация SEO-статей по запросам (DeepSeek), черновики → ревью ──
  h+='<section class="tabpanel card" data-tab="art">'+
    '<div class="tab-head"><b>Статьи <span class="muted" style="font-weight:400;font-size:12.5px">SEO-статьи под запросы</span></b></div>'+
    '<div class="ws-hint muted" style="margin-bottom:10px">Нажмите «Написать статью» у запроса во вкладке Wordstat — DeepSeek подготовит черновик с мета-тегами, микроразметкой, перелинковкой и CTA. Здесь вы его проверяете и правите перед публикацией.</div>'+
    '<div id="artBox"><div class="muted" style="font-size:13px">Загружаю…</div></div>'+
    '</section>';

  // ── AI-видимость: знает ли ИИ бренд по ключевым запросам ──
  h+='<section class="tabpanel card" data-tab="aivis">'+
    '<div class="tab-head"><b>AI-видимость <span class="muted" style="font-weight:400;font-size:12.5px">упоминания бренда в ответах ИИ</span></b>'+
      '<div class="tab-actions"><button class="btn btn-primary mini" id="aivRun" type="button">Проверить видимость</button></div></div>'+
    '<div class="ws-hint muted" style="margin-bottom:10px">Проверяем по отслеживаемым запросам (из вкладки «Позиции»), рекомендует ли нейросеть ваш сайт. Показывает, насколько бренд «на слуху» у ИИ.</div>'+
    '<div id="aivBox"><div class="muted" style="font-size:13px">Загружаю…</div></div>'+
    '</section>';

  // ── Статистика: разбивка трафика по источникам (Метрика) ──
  h+='<section class="tabpanel card" data-tab="stat">'+
    '<div class="tab-head"><b>Статистика</b></div>'+
    '<div id="statBox"><div class="muted" style="font-size:13px">Загружаю…</div></div>'+
    '</section>';

  // ── Реклама: Яндекс.Директ (только просмотр результата и ключевых параметров) ──
  // Конструктор/создание кампаний и график пока отключены — нужен только аудит-обзор.
  h+='<section class="tabpanel card" data-tab="camp">'+
    '<div class="tab-head"><b>Реклама</b></div>'+
    '<div id="campBox"><div class="muted" style="font-size:13px">Загружаю…</div></div>'+
    '</section>';

  // ── Товары: продажи по товарам из Битрикс24 (read-only) ──
  h+='<section class="tabpanel card" data-tab="tovar">'+
    '<div class="tab-head"><b>Товары</b><span class="muted" style="font-size:12.5px;margin-left:8px">продажи по заказам Битрикс24 за период</span></div>'+
    '<div id="tovarBox"><div class="muted" style="font-size:13px">Загружаю…</div></div>'+
    '</section>';

  h+='</div></div>'; // /tabpanels /projTabs
  return h;
}

// Обновление статус-галочек по ответу аналитики
function updateStatus(d){
  // Иконка цветная, если данные подключены и приходят; серая — если нет
  var m=document.querySelector('.an-prov[data-prov="metrika"] .int-ico');
  var w=document.querySelector('.an-prov[data-prov="webmaster"] .int-ico');
  if(m) m.classList.toggle('off', !(d.metrika&&d.metrika.status==='ok'));
  if(w) w.classList.toggle('off', !(d.webmaster&&d.webmaster.status==='ok'));
}

// Одна KPI-карточка
function kcard(lbl,val,sub){ return '<div class="kcard"><div class="klbl">'+lbl+'</div><div class="kval">'+val+'</div><div class="ksub">'+(sub||'')+'</div></div>'; }
// Бейдж «год к году» (тот же отрезок год назад), добавляется к карточке рядом с MoM
function yoyBadge(cur,prev,invert){
  var p=pctChange(cur,prev); if(p===null) return '';
  var cls,txt;
  if(p===0){ cls='zero'; txt='→ 0%'; } else { var up=p>0, good=invert?!up:up; cls=good?'good':'bad'; txt=(up?'▲':'▼')+' '+Math.abs(p)+'%'; }
  return '<span class="dlt '+cls+'" style="margin-left:7px" title="к тому же периоду год назад">г/г '+txt+'</span>';
}

// Единая панель KPI: Метрика + Вебмастер, одинаковые карточки (2 ряда по 4)
function renderKpis(m,w){
  var box=document.getElementById('anMetrika'); if(!box) return;
  var cards=[];
  var mok=m&&m.status==='ok'; var c=(mok&&m.current)||{}, p=(mok&&m.prev)||{}, y=(mok&&m.yoy)||{};
  if(mok){
    cards.push(kcard('Визиты', nf(c.visits), deltaBadge(c.visits,p.visits,false)+yoyBadge(c.visits,y.visits,false)));
    cards.push(kcard('Посетители', nf(c.users), deltaBadge(c.users,p.users,false)+yoyBadge(c.users,y.users,false)));
    if(c.conversions!=null){
      cards.push(kcard('Заявки', nf(c.conversions), deltaBadge(c.conversions,p.conversions,false)+yoyBadge(c.conversions,y.conversions,false)));
      cards.push(kcard('Конверсия', c.convRate!=null?c.convRate+'%':'—', deltaBadge(c.convRate,p.convRate,false)+yoyBadge(c.convRate,y.convRate,false)));
    }
    cards.push(kcard('Отказы', c.bounceRate!=null?c.bounceRate+'%':'—', deltaBadge(c.bounceRate,p.bounceRate,true)+yoyBadge(c.bounceRate,y.bounceRate,true)));
    cards.push(kcard('Глубина', c.pageDepth!=null?c.pageDepth:'—', deltaBadge(c.pageDepth,p.pageDepth,false)+yoyBadge(c.pageDepth,y.pageDepth,false)));
  }
  var wok=w&&w.status==='ok';
  if(wok){
    cards.push(kcard('ИКС', w.sqi!=null?nf(w.sqi):'—', '<span class="ksub-muted">индекс качества</span>'));
    cards.push(kcard('В поиске', w.indexed!=null?nf(w.indexed):'—', '<span class="ksub-muted">страниц</span>'));
  }
  // Доступ истёк — предлагаем переподключить (а не показываем «нет данных»)
  var recon=[];
  if(m&&m.status==='reconnect') recon.push(['Метрику','yandex_metrika']);
  if(w&&w.status==='reconnect') recon.push(['Вебмастер','yandex_webmaster']);
  if(recon.length && !cards.length){
    box.innerHTML='<div class="notice warn" style="grid-column:1/-1">Доступ к '+recon.map(function(r){return r[0];}).join(' и ')+' истёк (токен Яндекса больше недействителен). Переподключите, чтобы снова видеть данные.<div style="margin-top:8px">'+
      recon.map(function(r){return '<a class="btn btn-primary mini" style="margin-right:8px" href="/api/yandex/connect.php?project='+CUR.pid+'&provider='+r[1]+'">Переподключить '+r[0]+'</a>';}).join('')+'</div></div>';
    return;
  }
  if(!cards.length){
    var err=(m&&m.error)?' ('+esc(m.error)+')':'';
    box.innerHTML='<div class="muted" style="grid-column:1/-1;font-size:13px">Нет данных'+err+'</div>'; return;
  }
  box.innerHTML=cards.join('');
}

// Ключ кэша аналитики (проект+период+домены). Исторические данные не меняются — кэшируем в sessionStorage.
// Сохранение универсальных фильтров (период/даты/источник) между переключениями проектов
function fltGet(k){ try{ return localStorage.getItem(k)||''; }catch(e){ return ''; } }
function fltSet(k,v){ try{ if(v==null||v==='') localStorage.removeItem(k); else localStorage.setItem(k,v); }catch(e){} }
function anCacheKey(){
  return 'an_'+CUR.pid+'_'+CUR.period+'_'+(CUR.from||'')+'_'+(CUR.to||'')+'_'+CUR.domains.slice().sort().join(',')+'_g'+(CUR.goals||[]).slice().sort().join(',')+'_s'+(CUR.source||'seo');
}
// Метка выбранных доменов на кнопке
function domainLabel(){
  var all=CUR.allDomains||[];
  if(!CUR.domains.length || (all.length && CUR.domains.length===all.length)) return 'Все домены';
  if(CUR.domains.length===1) return CUR.domains[0];
  return CUR.domains.length+' домена';
}
// Меню мультивыбора доменов (чекбоксы)
function renderDomainMenu(){
  var menu=document.getElementById('anDomMenu'); if(!menu) return;
  var all=CUR.allDomains||[];
  var btn=document.getElementById('anDomBtn'); if(btn) btn.textContent=domainLabel();
  if(all.length<2){ menu.innerHTML='<div class="muted" style="font-size:12.5px;padding:4px 6px">Один домен</div>'; return; }
  menu.innerHTML=all.map(function(h){
    var on=!CUR.domains.length || CUR.domains.indexOf(h)!==-1;
    return '<label class="an-dd-item"><input type="checkbox" value="'+esc(h)+'"'+(on?' checked':'')+'> '+esc(h)+'</label>';
  }).join('')+'<button type="button" class="btn btn-primary mini an-dd-apply">Применить</button>';
  menu.querySelector('.an-dd-apply').addEventListener('click',function(){
    var chk=Array.prototype.map.call(menu.querySelectorAll('input:checked'),function(c){return c.value;});
    // если выбрали всё или ничего — считаем «все домены» (пустой массив)
    CUR.domains=(chk.length===0||chk.length===all.length)?[]:chk;
    menu.style.display='none';
    fetch('/api/yandex/domains.php',{method:'POST',headers:{'Content-Type':'application/json'},credentials:'include',
      body:JSON.stringify({project:CUR.pid,domains:CUR.domains})})
      .then(function(){ loadAnalytics(true); reloadPeriodTabs(); })
      .catch(function(){ loadAnalytics(true); reloadPeriodTabs(); });
  });
}
// Метка выбранных целей на кнопке «Заявки»
function goalsLabel(){
  var av=CUR.goalsAvail||[], sel=CUR.goals||[];
  if(!av.length) return 'Заявки';
  if(!sel.length) return 'Заявки: не выбраны';
  if(sel.length===1){ var g=av.filter(function(x){return x.id===sel[0];})[0]; return g?g.name:'1 заявка'; }
  return 'Заявки: '+sel.length;
}
// Меню мультивыбора целей (заявок)
function renderGoalsMenu(){
  var menu=document.getElementById('anGoalMenu'); if(!menu) return;
  var btn=document.getElementById('anGoalBtn'); if(btn) btn.textContent=goalsLabel();
  var av=CUR.goalsAvail||[];
  if(!av.length){ menu.innerHTML='<div class="muted" style="font-size:12.5px;padding:4px 6px">В счётчике нет целей</div>'; return; }
  menu.innerHTML=av.map(function(g){
    var on=(CUR.goals||[]).indexOf(g.id)!==-1;
    return '<label class="an-dd-item"><input type="checkbox" value="'+g.id+'"'+(on?' checked':'')+'> '+esc(g.name)+'</label>';
  }).join('')+'<button type="button" class="btn btn-primary mini an-goal-apply">Применить</button>';
  menu.querySelector('.an-goal-apply').addEventListener('click',function(){
    var chk=Array.prototype.map.call(menu.querySelectorAll('input:checked'),function(c){return +c.value;});
    CUR.goals=chk;
    if(btn) btn.textContent=goalsLabel();
    menu.style.display='none';
    // Сначала сохраняем цели, затем грузим аналитику — иначе гонка: аналитика прочитает старые цели
    fetch('/api/yandex/goals.php',{method:'POST',headers:{'Content-Type':'application/json'},credentials:'include',
      body:JSON.stringify({project:CUR.pid,goals:CUR.goals})})
      .then(function(){ loadAnalytics(true); reloadPeriodTabs(); })
      .catch(function(){ loadAnalytics(true); reloadPeriodTabs(); });
  });
}
// Отрисовка данных аналитики (из кэша или сети)
function applyAnalytics(d){
  updateStatus(d);
  if(d.domains && d.domains.length){ CUR.allDomains=d.domains; renderDomainMenu(); }
  if(d.goalsAvail){ CUR.goalsAvail=d.goalsAvail; }
  if(d.goalsSel){ CUR.goals=d.goalsSel; }
  if(d.sourceSel){ CUR.source=d.sourceSel; var ss=document.getElementById('anSource'); if(ss) ss.value=d.sourceSel; }
  renderGoalsMenu();
  renderKpis(d.metrika, d.webmaster);
  renderPages(d.pages||[]);
}
// Относительное время последнего обновления (серверное время МСК)
function anFmtAgo(ts){
  if(!ts) return '';
  var d; if(typeof ts==='number') d=new Date(ts); else d=new Date((''+ts).replace(' ','T')+'+03:00');
  if(isNaN(d.getTime())) return '';
  var s=Math.max(0,Math.floor((Date.now()-d.getTime())/1000));
  if(s<60) return 'только что';
  if(s<3600) return Math.floor(s/60)+' мин назад';
  if(s<86400) return Math.floor(s/3600)+' ч назад';
  return d.toLocaleDateString('ru-RU');
}
function anSetUpdated(ts){ var el=document.getElementById('anUpdated'); if(!el) return; el.classList.remove('sync'); el.textContent=ts?('Обновлено '+anFmtAgo(ts)):''; el.title=ts?('Данные от '+ts):''; }
function anSetSyncing(on){ var el=document.getElementById('anUpdated'); if(on&&el){ el.classList.add('sync'); el.textContent='Обновляется…'; el.title=''; } }
// Живой запрос к Яндексу: обновляет данные и серверный кэш; primary=true — это первичная отрисовка
function anLiveFetch(qs,key,primary){
  var mb=document.getElementById('anMetrika');
  anSetSyncing(true);
  fetch('/api/analytics.php?'+qs,{credentials:'include'})
    .then(function(r){return r.json();})
    .then(function(d){
      anSetSyncing(false);
      if(!d.ok){ if(primary && mb) mb.innerHTML='<div class="notice err" style="grid-column:1/-1">'+esc(d.error||'Ошибка')+'</div>'; anSetUpdated(null); return; }
      try{ sessionStorage.setItem(key, JSON.stringify({t:Date.now(), d:d})); }catch(e){}
      applyAnalytics(d); anSetUpdated(d.cached_at||Date.now());
    })
    .catch(function(){ anSetSyncing(false); if(primary && mb) mb.innerHTML='<div class="notice err" style="grid-column:1/-1">Ошибка сети</div>'; });
}
// Загрузка аналитики: кэш-first (мгновенно), затем фоновое обновление свежими данными
function loadAnalytics(force){
  var mb=document.getElementById('anMetrika');
  var key=anCacheKey();
  var dom=CUR.domains.length?CUR.domains.join(','):'all';
  var qs='project='+CUR.pid+'&period='+CUR.period+'&domain='+encodeURIComponent(dom)+'&source='+(CUR.source||'seo');
  if(CUR.period==='custom' && CUR.from && CUR.to) qs+='&from='+CUR.from+'&to='+CUR.to;
  // Смена фильтров — всегда живой запрос (кэш вернул бы старый выбор целей)
  if(force){ try{ sessionStorage.removeItem(key); }catch(e){}
    if(mb) mb.innerHTML='<div class="muted" style="grid-column:1/-1;font-size:13px">Загружаю…</div>';
    anLiveFetch(qs,key,true); return;
  }
  // L1: свежий кэш этой сессии (мгновенно) + фоновое обновление
  try{ var c=sessionStorage.getItem(key); if(c){ var o=JSON.parse(c); if(Date.now()-o.t<600000){ applyAnalytics(o.d); anSetUpdated(o.d.cached_at||o.t); anLiveFetch(qs,key,false); return; } } }catch(e){}
  // L2: серверный кэш (быстрый холодный старт после входа) + фоновое обновление
  if(mb) mb.innerHTML='<div class="muted" style="grid-column:1/-1;font-size:13px">Загружаю…</div>';
  fetch('/api/analytics.php?'+qs+'&mode=cache',{credentials:'include'})
    .then(function(r){return r.json();})
    .then(function(d){
      if(d && d.ok && !d.cache_miss){ try{ sessionStorage.setItem(key,JSON.stringify({t:Date.now(),d:d})); }catch(e){} applyAnalytics(d); anSetUpdated(d.cached_at); anLiveFetch(qs,key,false); }
      else anLiveFetch(qs,key,true);
    })
    .catch(function(){ anLiveFetch(qs,key,true); });
}

// Конверсия строкой: заявки / визиты * 100
function crateStr(conv,visits){ if(conv==null) return '—'; return (visits>0?(Math.round(conv/visits*1000)/10):0)+'%'; }

// Строка одной страницы. childKey=ключ группы (для сворачивания) или null.
function pageRowHtml(p,childKey){
  // Оценка: полная (по кнопке «Проверить») обычная, предварительная (по обходу) бледнее и с подсказкой
  var sc;
  if(p.score!=null){
    var prelim=(p.score_src==='crawl');
    sc='<span class="pg-score'+(prelim?' prelim':'')+'" style="color:'+scColor(p.score)+'"'+(prelim?' title="Предварительная оценка по обходу. Нажмите «Проверить» для полного аудита."':'')+'>'+p.score+(prelim?'<span class="pg-prelim-dot">*</span>':'')+'</span>';
  } else {
    sc='<span class="muted">—</span>';
  }
  var cls='pg-row'+(childKey?' pg-child':''); var dg=childKey?' data-grp="'+esc(childKey)+'"':''; var st=childKey?' style="display:none"':'';
  var isHome=/^https?:\/\/[^\/]+\/?$/.test(p.url);
  var home=(isHome&&!childKey)?'<span class="pg-home">главная</span> ':'';
  return '<div class="'+cls+'" data-url="'+esc(p.url)+'"'+dg+st+'>'+
      '<div class="pg-url mono" title="'+esc(p.url)+'">'+home+esc(p.url)+' <a class="pg-open" href="'+esc(p.url)+'" target="_blank" rel="noopener" title="Открыть страницу">↗</a></div>'+
      '<div class="pg-visits">'+p.visits+'</div>'+
      (PG_CONV?'<div class="pg-conv">'+(p.conv!=null?p.conv:'—')+'</div><div class="pg-crate">'+crateStr(p.conv,p.visits)+'</div>':'')+
      '<div class="pg-sc">'+sc+'</div>'+
      '<div class="pg-act"><button class="btn btn-primary mini pg-check" type="button">Проверить</button></div>'+
    '</div>'+
    '<div class="pg-report'+(childKey?' pg-child':'')+'"'+dg+' style="display:none"><div class="pg-report-box"></div></div>';
}

// Состояние сортировки таблицы страниц: null = группировка по разделам; иначе {col,dir}
var PG_DATA=[], PG_SORT=null, PG_CONV=false;

// Заголовок таблицы со стрелками сортировки
function pgHead(){
  function th(col,label){
    var a=(PG_SORT&&PG_SORT.col===col)?(PG_SORT.dir>0?' ▲':' ▼'):'';
    return '<div class="pg-th" data-col="'+col+'">'+label+a+'</div>';
  }
  return '<div class="pg-row pg-head">'+th('url','Страница')+th('visits','Визиты')+
    (PG_CONV?th('conv','Заявки')+th('crate','Конверсия'):'')+th('score','Оценка')+'<div></div></div>';
}

// Таблица страниц. По умолчанию — группировка по разделу (/baza_znaniy/); при сортировке — плоский список.
function renderPages(pages){
  if(pages) PG_DATA=pages;
  var box=document.getElementById('pagesBox'); if(!box) return;
  if(!PG_DATA.length){ box.innerHTML='<div class="muted" style="font-size:13px">Нет данных по страницам за период.</div>'; return; }
  PG_CONV=!!(CUR.goals && CUR.goals.length);
  function hostOf(u){ try{return new URL(u).host.replace(/^www\./,'');}catch(e){return '';} }
  function firstSeg(u){ try{var p=new URL(u).pathname.replace(/^\/+/,'');return p.split('/')[0]||'';}catch(e){return '';} }

  var html='<div class="pg-table'+(PG_CONV?' pg-conv-on':'')+'">'+pgHead();
  if(PG_SORT){
    // Плоский отсортированный список (без группировки)
    var arr=PG_DATA.slice();
    var c=PG_SORT.col, d=PG_SORT.dir;
    arr.sort(function(a,b){
      var va,vb;
      if(c==='url'){ va=(a.url||'').toLowerCase(); vb=(b.url||'').toLowerCase(); return va<vb?-d:(va>vb?d:0); }
      if(c==='visits'){ va=a.visits||0; vb=b.visits||0; }
      else if(c==='conv'){ va=a.conv==null?-1:a.conv; vb=b.conv==null?-1:b.conv; }
      else if(c==='crate'){ va=(a.visits>0&&a.conv!=null)?a.conv/a.visits:-1; vb=(b.visits>0&&b.conv!=null)?b.conv/b.visits:-1; }
      else { va=a.score==null?-1:a.score; vb=b.score==null?-1:b.score; }
      return (va-vb)*d;
    });
    arr.forEach(function(p){ html+=pageRowHtml(p, null); });
  } else {
    // Группировка по первому сегменту пути; корневые страницы — отдельными строками
    var order=[], gmap={};
    PG_DATA.forEach(function(p){
      var seg=firstSeg(p.url);
      if(seg===''){ order.push({single:p}); return; }
      var key=hostOf(p.url)+'/'+seg;
      if(!gmap[key]){ gmap[key]={key:key,label:'/'+seg+'/',pages:[],visits:0,conv:0}; order.push({group:gmap[key]}); }
      gmap[key].pages.push(p); gmap[key].visits+=p.visits; gmap[key].conv+=(p.conv||0);
    });
    order.forEach(function(o){
      if(o.single){ html+=pageRowHtml(o.single, null); }
      else if(o.group.pages.length===1){ html+=pageRowHtml(o.group.pages[0], null); }
      else {
        var gr=o.group;
        html+='<div class="pg-grp" data-key="'+esc(gr.key)+'"><div class="pg-url mono pg-gtoggle"><span class="pg-caret">▶</span> '+esc(gr.label)+' <span class="muted" style="font-weight:400">'+gr.pages.length+' стр.</span></div>'+
          '<div class="pg-visits">'+gr.visits+'</div>'+
          (PG_CONV?'<div class="pg-conv">'+gr.conv+'</div><div class="pg-crate">'+crateStr(gr.conv,gr.visits)+'</div>':'')+'<div class="pg-sc"></div><div class="pg-act"></div></div>';
        gr.pages.forEach(function(p){ html+=pageRowHtml(p, gr.key); });
      }
    });
  }
  html+='</div>';
  box.innerHTML=html;
  // Клик по заголовку: сорт desc → asc → снять (вернуть группировку)
  box.querySelectorAll('.pg-th').forEach(function(th){
    th.addEventListener('click',function(){
      var col=th.getAttribute('data-col');
      if(!PG_SORT||PG_SORT.col!==col){ PG_SORT={col:col,dir:-1}; }
      else if(PG_SORT.dir===-1){ PG_SORT.dir=1; }
      else { PG_SORT=null; }
      renderPages();
    });
  });
  // Сворачивание/раскрытие групп
  box.querySelectorAll('.pg-grp').forEach(function(g){
    g.addEventListener('click',function(){
      var key=g.getAttribute('data-key'); var open=g.classList.toggle('open');
      var car=g.querySelector('.pg-caret'); if(car) car.textContent=open?'▼':'▶';
      box.querySelectorAll('.pg-row[data-grp="'+key+'"]').forEach(function(el){ el.style.display=open?'':'none'; });
      if(!open){ box.querySelectorAll('.pg-report[data-grp="'+key+'"]').forEach(function(r){ r.style.display='none'; }); }
    });
  });
  // Аудит по каждой странице
  box.querySelectorAll('.pg-row[data-url]').forEach(function(row){
    var btn=row.querySelector('.pg-check'); if(!btn) return;
    var rep=row.nextElementSibling;
    btn.addEventListener('click',function(){
      if(rep.getAttribute('data-loaded')==='1'){
        var open=rep.style.display!=='none';
        rep.style.display=open?'none':'block'; btn.textContent=open?'Раскрыть':'Свернуть'; return;
      }
      var url=row.getAttribute('data-url');
      btn.disabled=true; btn.innerHTML='<span class="spinner"></span>';
      fetch('/api/audit.php',{method:'POST',headers:{'Content-Type':'application/json'},credentials:'include',
        body:JSON.stringify({url:url})})
        .then(function(r){return r.json();})
        .then(function(data){
          btn.disabled=false;
          if(!data||!data.ok){ btn.textContent='Проверить'; alert((data&&data.error)||'Не удалось проверить'); return; }
          row.querySelector('.pg-sc').innerHTML='<span class="pg-score" style="color:'+scColor(data.score)+'">'+data.score+'</span>';
          // Отчёт готовим заранее, но не раскрываем — только проставляем оценку, раскрытие по клику
          window.SA.renderReport(rep.querySelector('.pg-report-box'),data,{aiFixAllowed:AI_ALLOWED,pageUrl:url});
          rep.style.display='none'; rep.setAttribute('data-loaded','1'); btn.textContent='Раскрыть';
        })
        .catch(function(){ btn.disabled=false; btn.textContent='Проверить'; });
    });
  });
}

// Проверка выбранных объектов в настройках: показать название счётчика/сайта и предупредить
// об ошибке доступа или несовпадении с доменом проекта (через уже существующий options.php).
function settingsSetWarn(el,msg){ if(el){ el.textContent=msg; el.style.display=''; } }
function settingsHideWarn(el){ if(el){ el.style.display='none'; el.textContent=''; } }
function settingsResolveObjects(pid){
  var dom=(CUR.project&&CUR.project.domain)||'';
  function norm(s){ return String(s||'').toLowerCase().replace(/^https?:\/\//,'').replace(/^www\./,'').replace(/\/.*$/,'').trim(); }
  ['yandex_metrika','yandex_webmaster'].forEach(function(prov){
    var objEl=document.querySelector('.set-obj[data-objprov="'+prov+'"]'); if(!objEl) return;
    var ext=objEl.getAttribute('data-extid');
    var warnEl=document.querySelector('.set-warn[data-warnprov="'+prov+'"]');
    var changeTxt=(prov==='yandex_metrika')?'изменить счётчик':'изменить сайт';
    fetch('/api/yandex/options.php?project='+pid+'&provider='+prov,{credentials:'include'})
      .then(function(r){return r.json();})
      .then(function(d){
        if(!d||!d.ok||!d.options||!d.options.length){ settingsSetWarn(warnEl,'Ошибка подключения: доступ истёк. Нажмите «'+changeTxt+'» или переподключите канал.'); return; }
        var found=null; for(var i=0;i<d.options.length;i++){ if(String(d.options[i].id)===String(ext)){ found=d.options[i]; break; } }
        if(found){
          objEl.innerHTML=esc(found.name)+(found.site?' <span class="muted">— '+esc(found.site)+'</span>':'');
          settingsHideWarn(warnEl); // предупреждение о несовпадении домена убрано по просьбе пользователя
        } else {
          settingsSetWarn(warnEl,'Привязан объект, которого нет в этом аккаунте (ID '+esc(ext)+'). Выберите нужный через «'+changeTxt+'».');
        }
      })
      .catch(function(){ settingsSetWarn(warnEl,'Не удалось проверить подключение (ошибка сети).'); });
  });
}
// Загрузка одного пикера счётчика/сайта в контейнер box (провайдер — в data-picker)
function loadPicker(box, pid){
  var provider=box.getAttribute('data-picker');
  var provName0=(provider==='yandex_webmaster')?'Вебмастер':(provider==='yandex_metrika'?'Метрику':'канал');
  box.innerHTML='<div class="muted" style="font-size:13px">'+(provider==='yandex_webmaster'?'Загружаю сайты…':'Загружаю счётчики…')+'</div>';
  // Таймаут на случай, если шлюз/API подвиснут — чтобы не висеть на «Загружаю…» вечно
  var ctrl=(window.AbortController)?new AbortController():null;
  var killer=setTimeout(function(){ if(ctrl) ctrl.abort(); },45000);
  // Кнопки восстановления при сбое (повтор + переподключение)
  function failBox(msg){
    box.innerHTML='<div class="muted" style="font-size:12.5px;margin-bottom:8px">'+esc(msg)+'</div>'+
      '<div class="row-actions"><button class="btn btn-ghost mini" type="button" data-retry>Повторить</button>'+
      '<a class="btn btn-primary mini" href="/api/yandex/connect.php?project='+pid+'&provider='+provider+'">Переподключить '+provName0+'</a></div>';
    var rb=box.querySelector('[data-retry]'); if(rb) rb.addEventListener('click',function(){ loadPicker(box,pid); });
  }
  fetch('/api/yandex/options.php?project='+pid+'&provider='+provider,{credentials:'include',signal:ctrl?ctrl.signal:undefined})
    .then(function(r){ clearTimeout(killer);
      return r.text().then(function(t){ var d; try{ d=JSON.parse(t); }catch(e){ d=null; }
        return {status:r.status, d:d}; });
    })
    .then(function(res){
      var d=res.d;
      // Сервер вернул не JSON (500/504 от PHP или шлюза) — показываем понятную ошибку, а не пустой спиннер
      if(!d){ failBox('Сервер не ответил корректно (код '+res.status+'). Это бывает, если Яндекс отвечает медленно. Нажмите «Повторить» или переподключите '+provName0+'.'); return; }
      if(!d.ok||!d.options||!d.options.length){
        var err=(d.error||'');
        // Сетевая недоступность хоста API (напр. хостинг блокирует исходящие) — это не про доступ пользователя
        if(/unreachable|timed|conn/i.test(err)){
          var pn=(provider==='yandex_webmaster')?'Вебмастера':(provider==='yandex_metrika'?'Метрики':'канала');
          box.innerHTML='<div class="muted" style="font-size:12.5px;margin-bottom:8px">Сервер временно не может связаться с API '+pn+' (сетевое ограничение на стороне хостинга). Переподключение не поможет, разбираемся. Нажмите «Повторить» позже.</div>'+
            '<button class="btn btn-ghost mini" type="button" data-retry2>Повторить</button>';
          var rb2=box.querySelector('[data-retry2]'); if(rb2) rb2.addEventListener('click',function(){ loadPicker(box,pid); });
          return;
        }
        // Ошибки доступа (нет нужного разрешения в токене / доступ истёк) — предлагаем переподключить
        var isAuth=/401|403|user_|no_user|token|invalid|grant/i.test(err);
        var provName=(provider==='yandex_webmaster')?'Вебмастер':(provider==='yandex_metrika'?'Метрику':'канал');
        // 403 по Вебмастеру почти всегда означает, что у OAuth-приложения не включён доступ к Вебмастеру
        var noScope=(provider==='yandex_webmaster')&&/403|no_user/.test(err);
        if(isAuth){
          var note=noScope
            ? 'Приложению Яндекс OAuth не выдан доступ к Вебмастеру, поэтому список сайтов не загрузить. Нужно один раз включить доступ «Яндекс.Вебмастер» в настройках приложения на oauth.yandex.ru (права hostinfo и verify), затем переподключить. Доступ к самому аккаунту тут ни при чём.'
            : 'Нет доступа к '+provName+' в текущем токене (возможно, при подключении не выдали разрешение на '+provName+' или доступ истёк).';
          box.innerHTML='<div class="muted" style="font-size:12.5px;margin-bottom:8px">'+note+'</div>'+
            '<a class="btn btn-primary mini" href="/api/yandex/connect.php?project='+pid+'&provider='+provider+'">Переподключить '+provName+'</a>';
        } else {
          box.innerHTML='<div class="muted" style="font-size:13px">Ничего не найдено'+(err?' ('+esc(err)+')':'')+'.</div>';
        }
        return;
      }
      // Нормализуем домен (убираем протокол, www, слеши) для сопоставления с сайтом проекта
      function norm(s){ return String(s||'').toLowerCase().replace(/^https?:\/\//,'').replace(/^www\./,'').replace(/\/.*$/,'').trim(); }
      var sug=norm(d.suggest);
      // Ищем вариант, совпадающий с доменом проекта, чтобы предвыбрать именно его
      var match=null;
      for(var i=0;i<d.options.length;i++){ if(sug && norm(d.options[i].name)===sug){ match=String(d.options[i].id); break; } }
      var what=(provider==='yandex_webmaster')?'сайт':'счётчик';
      var hint=sug?'<div class="muted" style="font-size:12px;margin-bottom:6px">Сайт проекта: <b>'+esc(sug)+'</b> — проверьте, что выбран он.</div>':'';
      // Список с полнотекстовым поиском (по названию, адресу сайта и номеру счётчика)
      var listHtml=d.options.map(function(o){
        var sel=(match!==null&&String(o.id)===match)?' sel':'';
        var sdata=((o.name||'')+' '+(o.site||'')+' '+o.id).toLowerCase();
        // Адрес сайта: у Метрики это site счётчика, у Вебмастера — адрес хоста (name)
        var addr=(provider==='yandex_metrika')?(o.site||''):(o.name||'');
        return '<div class="pick-opt'+sel+'" data-id="'+esc(o.id)+'" data-addr="'+esc(addr)+'" data-s="'+esc(sdata)+'">'+
          '<span class="pick-opt-name">'+esc(o.name)+'</span>'+
          (o.site?'<span class="pick-opt-site muted"> — '+esc(o.site)+'</span>':'')+'</div>';
      }).join('');
      var phText=(provider==='yandex_webmaster')?'Поиск: название или адрес сайта':'Поиск: название, адрес или номер счётчика';
      box.innerHTML=hint+
        '<div class="pick">'+
          '<input class="pick-search input" type="text" placeholder="'+phText+'" autocomplete="off">'+
          '<div class="pick-list">'+listHtml+'</div>'+
          '<div class="pick-empty muted" style="display:none;font-size:12.5px;padding:8px 10px">Ничего не найдено</div>'+
        '</div>'+
        '<div class="row-actions" style="margin-top:8px"><button class="btn btn-primary mini" type="button" data-link>Привязать</button></div>';
      var listEl=box.querySelector('.pick-list'), searchEl=box.querySelector('.pick-search'), emptyEl=box.querySelector('.pick-empty');
      var pre=listEl.querySelector('.pick-opt.sel'); if(pre) pre.scrollIntoView({block:'nearest'});
      if(searchEl) setTimeout(function(){ try{ searchEl.focus(); }catch(e){} },50); // автофокус на поле поиска
      searchEl.addEventListener('input',function(){
        var q=searchEl.value.trim().toLowerCase(), vis=0;
        listEl.querySelectorAll('.pick-opt').forEach(function(op){
          var show=(!q || op.getAttribute('data-s').indexOf(q)>=0);
          op.style.display=show?'':'none'; if(show) vis++;
        });
        if(emptyEl) emptyEl.style.display=vis?'none':'block';
      });
      listEl.addEventListener('click',function(e){
        var op=e.target.closest('.pick-opt'); if(!op) return;
        listEl.querySelectorAll('.pick-opt.sel').forEach(function(x){ x.classList.remove('sel'); });
        op.classList.add('sel');
      });
      box.querySelector('[data-link]').addEventListener('click',function(){
        var selOpt=listEl.querySelector('.pick-opt.sel');
        if(!selOpt){ var vis=listEl.querySelectorAll('.pick-opt'); for(var j=0;j<vis.length;j++){ if(vis[j].style.display!=='none'){ selOpt=vis[j]; break; } } }
        if(!selOpt){ alert('Выберите '+what); return; }
        var ext=selOpt.getAttribute('data-id');
        var addr=selOpt.getAttribute('data-addr')||'';
        fetch('/api/yandex/link.php',{method:'POST',headers:{'Content-Type':'application/json'},credentials:'include',
          body:JSON.stringify({project:pid,provider:provider,ext_id:ext,addr:addr})})
          .then(function(r){return r.json();}).then(function(){ selectProject(pid); });
      });
    })
    .catch(function(e){ clearTimeout(killer);
      var aborted=(e&&e.name==='AbortError');
      failBox(aborted?('Яндекс не ответил за 45 секунд (возможно, перегружен API Вебмастера). Нажмите «Повторить».'):'Ошибка сети при загрузке. Проверьте соединение и нажмите «Повторить».');
    });
}
// Привязка пикеров счётчика/сайта, фильтров и удаления проекта
function wirePanel(){
  var pid=CUR.pid;
  // Открытие/закрытие модалки «Настройки проекта»
  var setBtn=document.getElementById('projSetBtn'), setModal=document.getElementById('projSettings');
  if(setBtn&&setModal){
    setBtn.addEventListener('click',function(){ setModal.style.display='flex'; settingsResolveObjects(pid); });
    setModal.addEventListener('click',function(e){ if(e.target===setModal||(e.target.hasAttribute&&e.target.hasAttribute('data-close'))) setModal.style.display='none'; });
  }
  // Сохранение названия проекта (произвольное)
  var nmSave=document.getElementById('setProjNameSave'), nmInp=document.getElementById('setProjName');
  if(nmSave&&nmInp){ nmSave.addEventListener('click',function(){
    var v=nmInp.value.trim(); if(!v){ alert('Введите название'); return; }
    nmSave.disabled=true;
    fetch('/api/projects.php',{method:'POST',headers:{'Content-Type':'application/json'},credentials:'include',
      body:JSON.stringify({action:'rename',id:pid,name:v})})
      .then(function(r){return r.json();}).then(function(d){ nmSave.disabled=false;
        if(d.ok){ if(CUR.project) CUR.project.name=v; renderCrumbs(CUR.project); loadProjects(); nmSave.textContent='Сохранено'; setTimeout(function(){nmSave.textContent='Сохранить';},1500); }
        else alert(d.error||'Ошибка'); })
      .catch(function(){ nmSave.disabled=false; alert('Ошибка сети'); });
  }); }
  // Подключение Flexbe по API-ключу
  var fxBtn=document.getElementById('fxConnect'), fxKey=document.getElementById('fxKey'), fxMsg=document.getElementById('fxMsg');
  if(fxBtn&&fxKey){ fxBtn.addEventListener('click',function(){
    var k=fxKey.value.trim(); if(!k){ if(fxMsg) fxMsg.textContent='Введите API-ключ'; return; }
    fxBtn.disabled=true; var old=fxBtn.textContent; fxBtn.textContent='Проверяю…'; if(fxMsg) fxMsg.textContent='';
    fetch('/api/flexbe.php',{method:'POST',headers:{'Content-Type':'application/json'},credentials:'include',
      body:JSON.stringify({project:pid,action:'connect',key:k})})
      .then(function(r){return r.json();}).then(function(d){ fxBtn.disabled=false; fxBtn.textContent=old;
        if(!d.ok){ var em={invalid_key:'Ключ неверный или отозван',need_site_scope:'Нужен ключ уровня сайта (scope site), а не аккаунта',empty_key:'Введите ключ'}; if(fxMsg) fxMsg.textContent=(em[d.error]||('Ошибка: '+(d.error||'')) ); return; }
        selectProject(pid); // перерисуем настройки с подключённым Flexbe
      })
      .catch(function(){ fxBtn.disabled=false; fxBtn.textContent=old; if(fxMsg) fxMsg.textContent='Ошибка сети'; });
  }); }
  var fxUnlink=document.querySelector('.fx-unlink');
  if(fxUnlink){ fxUnlink.addEventListener('click',function(e){ e.preventDefault();
    if(!confirm('Отключить Flexbe от проекта? Ключ удалится.')) return;
    fetch('/api/flexbe.php',{method:'POST',headers:{'Content-Type':'application/json'},credentials:'include',
      body:JSON.stringify({project:pid,action:'disconnect'})})
      .then(function(r){return r.json();}).then(function(){ selectProject(pid); });
  }); }
  // Сохранение адреса сайта (вручную; обычно подтягивается из Метрики/Вебмастера)
  var dmSave=document.getElementById('setProjDomainSave'), dmInp=document.getElementById('setProjDomain');
  if(dmSave&&dmInp){ dmSave.addEventListener('click',function(){
    dmSave.disabled=true;
    fetch('/api/projects.php',{method:'POST',headers:{'Content-Type':'application/json'},credentials:'include',
      body:JSON.stringify({action:'set_domain',id:pid,domain:dmInp.value.trim()})})
      .then(function(r){return r.json();}).then(function(d){ dmSave.disabled=false;
        if(d.ok){ if(CUR.project) CUR.project.domain=d.domain||''; dmInp.value=d.domain||''; loadProjects(); dmSave.textContent='Сохранено'; setTimeout(function(){dmSave.textContent='Сохранить';},1500); }
        else alert(d.error==='domain_taken'?'Такой адрес уже привязан к другому проекту.':(d.error||'Ошибка')); })
      .catch(function(){ dmSave.disabled=false; alert('Ошибка сети'); });
  }); }
  document.querySelectorAll('[data-picker]').forEach(function(box){ loadPicker(box, pid); });
  // «Изменить» у уже привязанных Метрики/Вебмастера — раскрывает пикер без повторной авторизации
  document.querySelectorAll('.relink').forEach(function(a){
    a.addEventListener('click',function(e){ e.preventDefault();
      var wrap=a.parentNode.querySelector('.relink-box'); if(!wrap) return;
      if(wrap.getAttribute('data-open')==='1'){ wrap.innerHTML=''; wrap.removeAttribute('data-open'); return; }
      wrap.setAttribute('data-picker', a.getAttribute('data-prov')); wrap.setAttribute('data-open','1');
      loadPicker(wrap, pid);
    });
  });
  // «Отключить» интеграцию (Метрика/Вебмастер/Директ) — удаляет привязку
  document.querySelectorAll('.unlink').forEach(function(a){
    a.addEventListener('click',function(e){ e.preventDefault();
      var prov=a.getAttribute('data-prov');
      var name=prov==='yandex_metrika'?'Метрику':(prov==='yandex_webmaster'?'Вебмастер':'Директ');
      if(!confirm('Отключить '+name+' от проекта? Токен и привязка удалятся, данные аудитов не затронутся.')) return;
      fetch('/api/yandex/disconnect.php',{method:'POST',headers:{'Content-Type':'application/json'},credentials:'include',
        body:JSON.stringify({project:pid,provider:prov})})
        .then(function(r){return r.json();}).then(function(){ selectProject(pid); });
    });
  });
  // Удаление проекта
  var del=document.querySelector('.proj-del');
  if(del){ del.addEventListener('click',function(){
    if(!confirm('Удалить проект и все его привязки? Историю аудитов это не затронет.')) return;
    fetch('/api/projects.php',{method:'POST',headers:{'Content-Type':'application/json'},credentials:'include',
      body:JSON.stringify({action:'delete',id:pid})})
      .then(function(r){return r.json();}).then(function(){
        document.getElementById('histTitle').textContent='История аудитов';
        document.getElementById('history').innerHTML='<p class="muted">Выберите проект или проверьте новый сайт.</p>';
        showLanding(true); // возвращаемся к таблице проектов
        loadProjects();
      });
  }); }
  // Фильтр по домену — выпадающий мультивыбор
  var domBtn=document.getElementById('anDomBtn'), domMenu=document.getElementById('anDomMenu');
  if(domBtn && domMenu){
    domBtn.addEventListener('click',function(e){ e.stopPropagation(); domMenu.style.display=(domMenu.style.display==='none')?'block':'none'; });
    document.addEventListener('click',function(e){ if(!e.target.closest('#anDomainDD')) domMenu.style.display='none'; });
  }
  // Фильтр по целям (заявкам) — выпадающий мультивыбор
  var goalBtn=document.getElementById('anGoalBtn'), goalMenu=document.getElementById('anGoalMenu');
  if(goalBtn && goalMenu){
    goalBtn.addEventListener('click',function(e){ e.stopPropagation(); goalMenu.style.display=(goalMenu.style.display==='none')?'block':'none'; });
    document.addEventListener('click',function(e){ if(!e.target.closest('#anGoalDD')) goalMenu.style.display='none'; });
  }
  // Фильтр по источнику трафика
  var selS=document.getElementById('anSource');
  if(selS){ selS.addEventListener('change',function(){
    CUR.source=selS.value; fltSet('flt_source',CUR.source);
    // Сначала сохраняем источник, потом грузим — иначе аналитика прочитает старое значение из meta
    fetch('/api/yandex/source.php',{method:'POST',headers:{'Content-Type':'application/json'},credentials:'include',
      body:JSON.stringify({project:CUR.pid,source:CUR.source})})
      .then(function(){ loadAnalytics(true); reloadPeriodTabs(); })
      .catch(function(){ loadAnalytics(true); reloadPeriodTabs(); });
  }); }
  // Фильтр по периоду
  var selP=document.getElementById('anPeriod'), cust=document.getElementById('anCustom');
  if(selP){ selP.addEventListener('change',function(){
    CUR.period=selP.value; fltSet('flt_period',CUR.period);
    if(cust) cust.style.display=(selP.value==='custom')?'inline-flex':'none';
    if(selP.value!=='custom'){ loadAnalytics(); reloadPeriodTabs(); }
  }); }
  var ap=document.getElementById('anApply');
  if(ap){ ap.addEventListener('click',function(){
    CUR.from=document.getElementById('anFrom').value; CUR.to=document.getElementById('anTo').value;
    if(CUR.from && CUR.to){ fltSet('flt_period','custom'); fltSet('flt_from',CUR.from); fltSet('flt_to',CUR.to); loadAnalytics(); reloadPeriodTabs(); } else alert('Укажите обе даты');
  }); }
}

function renderHistory(hist){
  var box=document.getElementById('history');
  if(!hist||!hist.length){ box.innerHTML='<p class="muted">В проекте пока нет аудитов.</p>'; return; }
  box.className='hist';
  box.innerHTML=hist.map(function(h){
    return '<div class="h" data-id="'+h.id+'"><span class="sc" style="color:'+scColor(h.score)+'">'+(h.score||0)+'</span>'+
      '<div style="flex:1"><div class="mono" style="font-weight:700;font-size:14px">'+esc(h.url)+'</div>'+
      '<div class="muted" style="font-size:12.5px">'+(h.err_count||0)+' ошибок · '+(h.warn_count||0)+' предупреждений · '+esc(h.created_at)+'</div></div>'+
      '<span class="muted" style="font-size:13px">Открыть</span></div>';
  }).join('');
  box.querySelectorAll('.h').forEach(function(row){ row.addEventListener('click',function(){ openReport(row.getAttribute('data-id')); }); });
}

// ── Новый проект вручную ──
var newProj=document.getElementById('newProj');
if(newProj){ newProj.addEventListener('click',function(){
  var nm=prompt('Название проекта (как вам удобно). Адрес сайта подтянется из Метрики или Вебмастера при подключении.'); if(!nm||!nm.trim()) return;
  fetch('/api/projects.php',{method:'POST',headers:{'Content-Type':'application/json'},credentials:'include',
    body:JSON.stringify({action:'create',name:nm.trim()})})
    .then(function(r){return r.json();}).then(function(d){ if(d.ok) loadProjects(d.project_id); });
}); }

// Поиск по проектам (статичное поле в шапке) + кнопка «Обновить»
var projSearchEl=document.getElementById('projSearch');
if(projSearchEl){ projSearchEl.addEventListener('input',function(){ PROJ_FILTER=projSearchEl.value; renderProjTable(); }); }
var projRefreshEl=document.getElementById('projRefresh');
if(projRefreshEl){ projRefreshEl.addEventListener('click',function(){
  projRefreshEl.disabled=true; var old=projRefreshEl.textContent; projRefreshEl.textContent='Обновляю…';
  PROJ_METRICS_FRESH=true; // форсим свежие метрики при ручном обновлении
  loadProjects();
  setTimeout(function(){ projRefreshEl.disabled=false; projRefreshEl.textContent=old; },1200);
}); }

// ── Режим аудита: одна страница / весь сайт ──
var AUDIT_MODE='page';
(function(){
  var box=document.getElementById('auditMode'); if(!box) return;
  try{ AUDIT_MODE=localStorage.getItem('audit_mode')==='site'?'site':'page'; }catch(e){}
  function paint(){
    box.querySelectorAll('.aud-mode-b').forEach(function(b){ b.classList.toggle('on', b.getAttribute('data-mode')===AUDIT_MODE); });
    var t=document.getElementById('auditFormTitle'), inp=document.getElementById('url'), hint=document.getElementById('auditHint');
    if(AUDIT_MODE==='site'){
      if(t) t.textContent='Аудит всего сайта';
      if(inp) inp.placeholder='https://site.ru — обойдём до 30 страниц';
      if(hint) hint.innerHTML='Обход без Метрики и Вебмастера: техничка, дубли мета, битые ссылки, короткий контент + сводка от ИИ.';
    } else {
      if(t) t.textContent='Проверить страницу';
      if(inp) inp.placeholder='https://site.ru';
      if(hint) hint.innerHTML='Тариф <b><?= htmlspecialchars($plan) ?></b><?= $ai_allowed ? ", AI-исправления включены" : " — AI-исправления на Pro" ?>.';
    }
  }
  box.querySelectorAll('.aud-mode-b').forEach(function(b){
    b.addEventListener('click',function(){ AUDIT_MODE=b.getAttribute('data-mode'); try{localStorage.setItem('audit_mode',AUDIT_MODE);}catch(e){} paint(); });
  });
  paint();
})();

// ── Запуск аудита в ЛК ──
var f=document.getElementById('f');
if(f){
  var input=document.getElementById('url'), go=document.getElementById('go'), out=document.getElementById('result');
  window.SA.bindUrlField(input);
  f.addEventListener('submit',function(e){
    e.preventDefault();
    var url=window.SA.normUrl(input.value); if(!url) return;
    go.disabled=true; var old=go.textContent;

    if(AUDIT_MODE==='site'){
      go.innerHTML='<span class="spinner"></span> Обход сайта…';
      out.innerHTML='<div class="muted">Обхожу сайт, собираю страницы и готовлю отчёт. Это может занять 1-1,5 минуты, не закрывайте вкладку…</div>';
      fetch('/api/site_audit.php',{method:'POST',headers:{'Content-Type':'application/json'},credentials:'include',
        body:JSON.stringify({url:url,maxPages:30})})
        .then(function(r){return r.json().then(function(d){return {status:r.status,d:d};});})
        .then(function(res){
          go.disabled=false; go.textContent=old;
          if(res.status===429||(res.d&&res.d.limit)){ out.innerHTML='<div class="notice err">'+(res.d.error||'Лимит исчерпан')+'</div>'; return; }
          if(!res.d||!res.d.ok){ out.innerHTML='<div class="notice err">'+((res.d&&res.d.error)||'Не удалось обойти сайт')+'</div>'; return; }
          renderSiteReport(out,res.d);
          if(CURRENT_PROJECT) selectProject(CURRENT_PROJECT,false); // обновляем историю/балл проекта (без перезагрузки таблицы)
        })
        .catch(function(){ go.disabled=false; go.textContent=old; out.innerHTML='<div class="notice err">Ошибка сети или таймаут. Попробуйте ещё раз.</div>'; });
      return;
    }

    go.innerHTML='<span class="spinner"></span> Анализ…';
    out.innerHTML='<div class="muted">Проверяю страницу по 40+ факторам…</div>';
    fetch('/api/audit.php',{method:'POST',headers:{'Content-Type':'application/json'},credentials:'include',
      body:JSON.stringify({url:url})})
      .then(function(r){return r.json().then(function(d){return {status:r.status,d:d};});})
      .then(function(res){
        go.disabled=false; go.textContent=old;
        if(res.status===429||(res.d&&res.d.limit)){ out.innerHTML='<div class="notice err">'+(res.d.error||'Лимит исчерпан')+'</div>'; return; }
        window.SA.renderReport(out,res.d,{aiFixAllowed:AI_ALLOWED,pageUrl:url});
        if(CURRENT_PROJECT) selectProject(CURRENT_PROJECT,false); // обновляем историю/балл проекта (без перезагрузки таблицы)
      })
      .catch(function(){ go.disabled=false; go.textContent=old; out.innerHTML='<div class="notice err">Ошибка сети</div>'; });
  });
}

// ── Рендер отчёта по обходу сайта ──
// ── Инфографика (повторяет серверную презентацию) ──
function vizGauge(val,target){
  val=Math.max(0,val||0);
  function pt(ms){var a=Math.PI*(1-Math.min(ms,3000)/3000);return [100+90*Math.cos(a),110-90*Math.sin(a)];}
  function arc(a,b,col){var a1=Math.PI*(1-a/3000),a2=Math.PI*(1-b/3000);
    var x1=100+90*Math.cos(a1),y1=110-90*Math.sin(a1),x2=100+90*Math.cos(a2),y2=110-90*Math.sin(a2);
    return '<path d="M '+x1.toFixed(1)+' '+y1.toFixed(1)+' A 90 90 0 0 1 '+x2.toFixed(1)+' '+y2.toFixed(1)+'" stroke="'+col+'" stroke-width="15" fill="none" stroke-linecap="round"/>';}
  var p=pt(val);
  return '<div style="text-align:center;margin:6px 0"><svg viewBox="0 0 200 135" width="200" height="135" xmlns="http://www.w3.org/2000/svg">'+
    arc(0,800,'#6f9b7f')+arc(820,2000,'#c2a265')+arc(2020,3000,'#bd6a60')+
    '<line x1="100" y1="110" x2="'+p[0].toFixed(1)+'" y2="'+p[1].toFixed(1)+'" stroke="#9aa6b2" stroke-width="4" stroke-linecap="round"/>'+
    '<circle cx="100" cy="110" r="6.5" fill="#9aa6b2"/>'+
    '<text x="100" y="80" text-anchor="middle" font-size="25" font-weight="800" fill="#d58a82">'+(val/1000).toFixed(1).replace('.',',')+'</text>'+
    '<text x="100" y="98" text-anchor="middle" font-size="11" fill="#8b94a0">секунды</text></svg></div>';
}
function vizRatio(num,den){
  den=Math.max(1,den||1); num=Math.min(den,Math.max(0,num||0));
  var w=16,g=3,cells='';
  for(var i=0;i<den;i++){ cells+='<rect x="'+(i*(w+g))+'" y="0" width="'+w+'" height="26" rx="3" fill="'+(i<num?'#c2695f':'#6f9b7f')+'"/>'; }
  return '<div class="sa-viz"><svg viewBox="0 0 '+(den*(w+g))+' 26" width="100%" height="30" preserveAspectRatio="xMidYMid meet" xmlns="http://www.w3.org/2000/svg">'+cells+'</svg></div>';
}
function siteViz(it){
  if(!it.viz) return '';
  if(it.viz.type==='gauge') return vizGauge(it.viz.val,it.viz.target);
  if(it.viz.type==='ratio') return vizRatio(it.viz.num,it.viz.den);
  return '';
}
// Карточка проблемы (критичная или улучшение)
function siteItemCard(it,critical){
  var cnt=(it.num!=null&&it.den!=null)?'<span class="sa-cnt">'+it.num+' из '+it.den+'</span>':'';
  var body='';
  if(it.simple){
    body+='<div class="sa-p"><b>Что это значит.</b> '+esc(it.simple.means)+'</div>';
    body+='<div class="sa-p"><b>Почему важно.</b> '+esc(it.simple.why)+'</div>';
    body+='<div class="sa-do"><b>Что сделать:</b> '+esc(it.simple.do)+'</div>';
  } else {
    body+='<div class="sa-p">'+esc(it.desc||'')+'</div>';
    if(it.fix&&it.fix.desc) body+='<div class="sa-do"><b>Что сделать:</b> '+esc(it.fix.desc)+'</div>';
  }
  var code=(it.fix&&it.fix.code)?'<details class="sa-fix"><summary>Код для вставки</summary><pre class="sa-code">'+esc(it.fix.code)+'</pre></details>':'';
  var val=it.val?'<details class="sa-fix"><summary>Показать адреса</summary><pre class="sa-val">'+esc(it.val)+'</pre></details>':'';
  return '<div class="sa-card '+(critical?'crit':'impr')+'">'+
    (critical?'<span class="sa-tag">Срочно</span>':'')+
    '<div class="sa-ct">'+esc(it.title)+' '+cnt+'</div>'+
    siteViz(it)+body+code+val+'</div>';
}
// Пройденная проверка (компактно)
function siteOkRow(it){
  return '<div class="sa-okrow"><span class="sa-badge good">✓</span><span>'+esc(it.title)+'</span></div>';
}
function renderSiteReport(box,d){
  var all=(d.site||[]).concat(d.cross||[]);
  var crit=all.filter(function(i){return i.status==='err';});
  var impr=all.filter(function(i){return i.status==='warn';});
  var oks=all.filter(function(i){return i.status==='ok'||i.status==='info';});
  var h='';

  // Шапка: домен, платформа, кнопка выгрузки (без общей оценки)
  var plat=(d.platform&&d.platform.name)?'<span class="sa-pill">'+esc(d.platform.name)+'</span>':'';
  var dl=d.auditId?'<a class="btn btn-primary mini" href="/api/site_report.php?id='+d.auditId+'" target="_blank">Выгрузить отчёт для клиента</a>':'';
  h+='<div class="sa-head card"><div class="sa-head-meta"><div><span class="sa-dom mono">'+esc(d.domain)+'</span> '+plat+'</div>'+
     '<div class="muted" style="font-size:13px;margin-top:4px">Обойдено страниц: <b>'+d.pagesCrawled+'</b> · '+esc(d.scanTime)+'</div></div>'+
     '<div class="sa-head-actions">'+dl+'</div></div>';

  // Карта важности
  h+='<div class="sa-sum"><div class="sa-sbox crit"><div class="n">'+crit.length+'</div><div class="t">'+(crit.length?'критичных':'критичных нет')+'</div></div>'+
     '<div class="sa-sbox impr"><div class="n">'+impr.length+'</div><div class="t">улучшить</div></div></div>';

  if(crit.length){
    h+='<div class="sa-sec-h"><span class="sa-dot" style="background:#c2695f"></span>Критично исправить</div>';
    h+=crit.map(function(i){return siteItemCard(i,true);}).join('');
  }
  if(impr.length){
    h+='<div class="sa-sec-h"><span class="sa-dot" style="background:#c2a265"></span>Рекомендуем улучшить</div>';
    h+=impr.map(function(i){return siteItemCard(i,false);}).join('');
  }

  if(d.aiReport){
    h+='<div class="sa-sec-h"><span class="sa-dot" style="background:#6f8aa3"></span>Сводный план</div>';
    h+='<div class="card"><pre class="sa-report">'+esc(d.aiReport)+'</pre></div>';
  }

  // Пройденные — свёрнуто
  if(oks.length){
    h+='<details class="sa-okwrap"><summary>Пройдено проверок: '+oks.length+'</summary><div class="sa-oklist">'+oks.map(siteOkRow).join('')+'</div></details>';
  }

  // Техническая детализация (таблица страниц) — свёрнуто, для специалиста
  var pr=(d.pages||[]).map(function(p){
    var st=p.broken?'<span class="bad">'+p.status+'</span>':'<span class="good">'+p.status+'</span>';
    return '<tr'+(p.broken?' class="sa-brk"':'')+'><td class="mono sa-u">'+esc(p.url)+'</td>'+
      '<td>'+st+'</td><td>'+esc(p.title||'—')+'</td><td>'+(p.titleLen||0)+'</td>'+
      '<td>'+(p.h1count||0)+'</td><td>'+(p.descLen||0)+'</td><td>'+(p.words||0)+'</td></tr>';
  }).join('');
  h+='<details class="sa-okwrap"><summary>Техническая детализация: '+d.pagesCrawled+' страниц</summary>'+
     '<div class="sa-tbl-wrap"><table class="sa-tbl"><thead><tr><th>URL</th><th>Код</th><th>Title</th><th>Tt</th><th>H1</th><th>Dsc</th><th>Слов</th></tr></thead><tbody>'+pr+'</tbody></table></div></details>';

  box.innerHTML=h;
  box.scrollIntoView({behavior:'smooth',block:'nearest'});
}

// ── Инициализация: загрузка проектов; авто-возврат после OAuth Яндекса ──
(function(){
  var params=new URLSearchParams(location.search);
  var pid=params.get('project');
  // По умолчанию проект не выбираем — показываем только таблицу. Выбор только по явному ?project (например, возврат после OAuth).
  loadProjects(pid?+pid:null);
  if(params.get('connected')){
    // после подключения покажем шаг выбора счётчика/хоста (selectProject уже подтянет picker)
    history.replaceState(null,'','/app/');
  }
  if(params.get('yandex')){ alert('Яндекс: '+params.get('yandex')); history.replaceState(null,'','/app/'); }
})();
// Кнопки назад/вперёд браузера: переключаем экран таблица/проект без новой записи в историю
window.addEventListener('popstate',function(){
  var pid=new URLSearchParams(location.search).get('project');
  if(pid) selectProject(+pid,false); else showLanding(false);
});
</script>
</body>
</html>
