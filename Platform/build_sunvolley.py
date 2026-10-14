#!/usr/bin/env python3
# Слайс SunVolley: копия текущего прототипа платформы, урезанная под клиента.
# Собирает ДВА артефакта в ../Sunvolley/:
#   sunvolley_cabinet.html — только личный кабинет (внутренний кусок);
#   sunvolley.html         — ОБЪЕДИНЁННЫЙ прототип: сайт-виджет + кабинет в одном файле,
#                            сверху тумблер Сайт/Личный кабинет, две изолированные iframe (srcdoc).
# В общий manifest.json НЕ входит.
import os

OUT = "../Sunvolley/sunvolley_cabinet.html"
SITE = "../Sunvolley/sunvolley_client_pc.html"
COMBINED = "../Sunvolley/sunvolley.html"
HEAD = "src/00-head.html"
# порядок как в общей сборке, но только нужные модули
MODULES = [
    "01-markup.html",        # оболочка приложения + панели (лишние скрываем в boot)
    "10-core.js",            # навигация go(), модалка записи, openBuilder/closeBuilder
    "20-records-card.js",    # ВИДЖЕТ ЗАПИСИ (openBookWidget), оплаты, роли, дровер записи
    "30-journal-clients.js", # расписание + общая база клиентов/сотрудников
    "40-cards-drawers.js",   # дроверы клиента и сотрудника
    "50-fill.js",            # наполнение (замыкает общую IIFE 30+40+50; заполняет Интеграции)
    "80-integrations.js",    # подключения и каналы (интеграции для рассылок)
    "90-records-subtabs.js", # подвкладки Записей (Расписание/Клиенты/Команда/Услуги)
]

# boot: входим в кабинет, прячем ненужную навигацию, стартуем на Записях,
# переделываем Интеграции (Подключения плиткой + убираем дубли CRM/Каналы).
BOOT = '''<script>
/* SunVolley boot: урезаем кабинет под клиента */
(function(){
  if(window.enterApp)enterApp();
  /* прячем разделы, которые SunVolley не используют.
     «Виджет записи» отдельным пунктом не нужен — он синхронен с разделом Записи. */
  ['dash','mods'].forEach(function(p){
    var b=document.querySelector('.snav[data-p="'+p+'"]');if(b)b.style.display='none';
  });
  /* стартуем на разделе Записи */
  var recNav=document.querySelector('.snav[data-p="rec"]');
  if(window.go&&recNav)go('rec',recNav);

  /* Интеграции: Подключения плиткой + убрать дублирующие вкладки CRM и Каналы */
  var intCss='#s-conn .card{display:flex;flex-wrap:wrap;gap:10px;align-items:stretch}'
    +'#s-conn .card>.card-t,#s-conn .card>.card-s{flex-basis:100%;margin:0}'
    +'#s-conn .card>.card-s{margin-bottom:4px}'
    +'#s-conn .conn-row{flex:1 1 calc(25% - 10px);min-width:185px;flex-direction:column;align-items:flex-start;gap:7px;border:1px solid var(--line);border-radius:12px;padding:12px;margin:0;background:var(--card)}'
    +'#s-conn .conn-row .conn-ic{width:30px;height:30px;font-size:13px}'
    +'#s-conn .conn-row .conn-m{width:100%}'
    +'#s-conn .conn-row .conn-m .nm{font-size:13px}'
    +'#s-conn .conn-row .conn-m .ds{font-size:11.5px}'
    +'#s-conn .conn-row .btn2{align-self:stretch;text-align:center;padding:7px 10px;font-size:12px}';
  var ist=document.createElement('style');ist.textContent=intCss;document.head.appendChild(ist);
  var intp=document.getElementById('p-int');
  if(intp){
    intp.querySelectorAll('.subtabs .subtab').forEach(function(b){
      var oc=b.getAttribute('onclick')||'';
      if(oc.indexOf("'crm'")>-1||oc.indexOf("'chan'")>-1)b.remove();
    });
    ['s-crm','s-chan'].forEach(function(id){var p=document.getElementById(id);if(p)p.remove();});
    var sb=intp.querySelector('.subtabs');if(sb)sb.style.display='none'; /* осталась одна вкладка — прячем бар */
  }

  /* Сотрудники: убрать отдельный раздел и подвкладку «Команда» — доступ живёт только в Настройках */
  var empNav=document.querySelector('.snav[data-p="emp"]');if(empNav)empNav.style.display='none';
  var hideCss=document.createElement('style');
  hideCss.textContent='#p-rec .recsubtab[data-rst="team"]{display:none}';
  document.head.appendChild(hideCss);

  /* левое меню: Клиенты, Интеграции и Оплаты переезжают внутрь разделов — убираем их отдельные пункты */
  ['cli','int','pay','emp'].forEach(function(p){var b=document.querySelector('.snav[data-p="'+p+'"]');if(b)b.style.display='none';});
  /* порядок оставшихся: Записи, Рассылки, Настройки */
  var sp=document.querySelector('.side-sp');
  ['rec','scen','set'].forEach(function(p){var b=document.querySelector('.snav[data-p="'+p+'"]');if(b&&sp)sp.parentNode.insertBefore(b,sp);});

  /* универсальная настройка профиля и доступа (для любого бизнеса, без привязки к SunVolley) */
  function accRow(mail,role,note,del){
    return '<tr><td>'+mail+'</td><td>'+role+'</td><td style="color:var(--ink-2)">'+note+'</td>'
      +'<td style="text-align:right">'+(del?'<button class="acc-del" title="Удалить" style="border:0;background:transparent;cursor:pointer;color:var(--ink-3);font-size:15px">🗑</button>':'')+'</td></tr>';
  }
  var setPane=document.getElementById('p-set');
  if(setPane){
    setPane.innerHTML=''
      +'<div class="page-head"><div><div class="h1">Настройки</div><div class="sub">Профиль, доступ команды и ключ API</div></div></div>'
      +'<div class="grid2">'
        +'<div class="card"><div class="card-t">Профиль</div><div class="card-s">владелец аккаунта</div>'
          +'<label class="field"><span class="lbl">Имя</span><input class="inp" value="Денис Турушев"></label>'
          +'<label class="field"><span class="lbl">Email</span><input class="inp" value="owner@company.ru"></label>'
          +'<label class="field"><span class="lbl">Телефон</span><input class="inp" value="+7 985 ··· 44 55"></label>'
        +'</div>'
        +'<div class="card"><div class="card-t">Компания</div><div class="card-s">общие параметры аккаунта</div>'
          +'<label class="field"><span class="lbl">Название</span><input class="inp" value="Моя компания"></label>'
          +'<label class="field"><span class="lbl">Отрасль</span><input class="inp" placeholder="спорт, услуги, ритейл, клиника…"></label>'
          +'<label class="field"><span class="lbl">Часовой пояс</span><input class="inp" value="МСК (UTC+3)"></label>'
        +'</div>'
      +'</div>'
      +'<div class="card" style="margin-top:16px"><div class="card-t">Настройка доступа</div><div class="card-s">пригласите сотрудников по почте и назначьте роль — одинаково для любого бизнеса</div>'
        +'<table class="dgtable" id="acc-tbl"><thead><tr><th>Почта</th><th>Роль</th><th>Комментарий</th><th></th></tr></thead>'
        +'<tbody id="acc-body">'
          +accRow('owner@company.ru','Владелец','—',false)
          +accRow('manager@company.ru','Администратор','управление и настройки',true)
          +accRow('staff@company.ru','Участник','ресепшн, записи',true)
        +'</tbody>'
        +'<tfoot><tr>'
          +'<td><input class="inp" id="acc-mail" placeholder="Почта" style="max-width:220px"></td>'
          +'<td><select class="inp" id="acc-role" style="max-width:170px"><option>Участник</option><option>Администратор</option><option>Владелец</option></select></td>'
          +'<td><input class="inp" id="acc-note" placeholder="Комментарий" style="max-width:220px"></td>'
          +'<td style="text-align:right"><button class="bn bn-pri" id="acc-add">Добавить</button></td>'
        +'</tr></tfoot></table>'
      +'</div>'
      +'<div class="card" style="margin-top:16px"><div class="card-t">API-ключ</div><div class="card-s">для интеграции по API и вебхуков</div>'
        +'<div id="acc-key" style="display:flex;gap:10px;align-items:center;flex-wrap:wrap;margin-top:4px"><button class="bn bn-sec" id="acc-genkey">Сгенерировать ключ</button></div>'
      +'</div>';
    setPane.addEventListener('click',function(e){
      var del=e.target.closest('.acc-del');if(del){var tr=del.closest('tr');if(tr)tr.remove();return;}
      if(e.target.id==='acc-add'){
        var m=document.getElementById('acc-mail'),r=document.getElementById('acc-role'),n=document.getElementById('acc-note');
        if(m&&m.value.trim()){document.getElementById('acc-body').insertAdjacentHTML('beforeend',accRow(m.value.trim(),r.value,n.value.trim()||'—',true));m.value='';n.value='';}
        return;
      }
      if(e.target.id==='acc-genkey'){
        var k='dg_'+Math.random().toString(36).slice(2,10)+Math.random().toString(36).slice(2,10);
        e.target.insertAdjacentHTML('beforebegin','<code style="font-family:ui-monospace,monospace;background:var(--card-2);border:1px solid var(--line);border-radius:8px;padding:8px 12px;font-size:13px">'+k+'</code>');
        e.target.textContent='Сгенерировать заново';
        return;
      }
    });
  }

  /* Кэмпы отдельной вкладкой не выносим: они заведены как услуга «Кэмп» и как события расписания
     (универсальный ЛК — кэмпы живут рядом с остальными услугами). */

  /* ====== Перенос разделов внутрь (после сборки подвкладок модулем 90, ~30мс) ======
     Клиенты и Оплаты становятся вкладками в «Записи», добавляется «Виджет на сайт»,
     Интеграции переезжают в «Рассылки» и урезаются до нужного набора. */
  function restructure(){
    var pr=document.getElementById('p-rec');
    var bar=pr&&pr.querySelector('.recsubtabs');
    if(!pr||!bar){setTimeout(restructure,40);return;}

    /* убрать линзу «Клиенты» (период) — вместо неё перенесём полную базу */
    var oldCliBtn=bar.querySelector('[data-rst="cli"]');if(oldCliBtn)oldCliBtn.remove();
    var oldCliPane=document.getElementById('recsub-cli');if(oldCliPane)oldCliPane.remove();

    var servBtn=bar.querySelector('[data-rst="serv"]');
    function mkBtn(key,label,before){var b=document.createElement('button');b.className='recsubtab';b.setAttribute('data-rst',key);b.textContent=label;if(before)bar.insertBefore(b,before);else bar.appendChild(b);return b;}
    function mkPane(key){var c=document.createElement('div');c.id='recsub-'+key;c.hidden=true;pr.appendChild(c);return c;}
    /* .pane/.subpane по умолчанию display:none — снимаем класс, чтобы содержимое было видно внутри вкладки, и чтобы go() его не прятал */
    function liberate(node){if(!node)return;node.classList.remove('pane');node.classList.remove('subpane');node.style.display='block';}

    /* дубль-шапка «Записи / Электронный журнал…» прячется — у каждого пункта свой заголовок */
    var recHead=pr.querySelector('.page-head');if(recHead)recHead.style.display='none';
    /* заголовок для «Расписания» (бар был без шапки) */
    var sched=document.getElementById('recsub-sched');
    if(sched&&!sched.querySelector('.page-head')){
      var sh=document.createElement('div');sh.className='page-head';
      sh.innerHTML='<div><div class="h1">Расписание</div><div class="sub">Сетка занятий по дням, сотрудникам и ресурсам. Онлайн-записи попадают сюда автоматически.</div></div>';
      sched.insertBefore(sh,sched.firstChild);
    }

    /* Клиенты — полная база (#p-cli), сразу после «Расписание» */
    mkBtn('clifull','Клиенты',servBtn);
    var cliPane=mkPane('clifull');
    var pcli=document.getElementById('p-cli');if(pcli){liberate(pcli);cliPane.appendChild(pcli);}

    /* Оплаты — перенос страницы #p-pay */
    mkBtn('pay','Оплаты');
    var payPane=mkPane('pay');
    var ppay=document.getElementById('p-pay');if(ppay){liberate(ppay);payPane.appendChild(ppay);}

    /* Виджет — настройки встраиваемого виджета записи (последним пунктом) */
    mkBtn('widget','Виджет');
    var wPane=mkPane('widget');
    wPane.innerHTML=widgetSettingsHTML();

    /* наш переключатель доп-вкладок (стандартные sched/serv гасит обработчик модуля 90) */
    bar.addEventListener('click',function(e){var b=e.target.closest('[data-rst]');if(!b)return;var v=b.getAttribute('data-rst');
      ['clifull','widget','pay'].forEach(function(k){var el=document.getElementById('recsub-'+k);if(el)el.hidden=v!==k;});
    });

    /* ===== Интеграции → в «Рассылки», только нужный набор ===== */
    if(window.__DG_setIntg){
      window.__DG_setIntg([
        {id:'max',name:'Макс',cat:'Канал',state:'on',was:true,sync:'сейчас',ds:'личный аккаунт — запись и рассылки'},
        {id:'tg',name:'Telegram',cat:'Канал',state:'on',was:true,sync:'сейчас',ds:'личный аккаунт — запись и рассылки'},
        {id:'maxbot',name:'Макс Бот',cat:'Бот',state:'on',was:true,sync:'сейчас',ds:'автоответы, подтверждения, напоминания'},
        {id:'tgbot',name:'Telegram Бот',cat:'Бот',state:'off',was:false,ds:'автоответы, подтверждения, напоминания'},
        {id:'ym',name:'Яндекс Метрика',cat:'Аналитика',state:'off',was:false,ds:'цели и источники заявок'},
        {id:'uk',name:'ЮKassa',cat:'Оплаты',state:'on',was:true,sync:'5 мин назад',ds:'онлайн-оплаты и возвраты'},
        {id:'sbp',name:'СБП',cat:'Оплаты',state:'on',was:true,sync:'5 мин назад',ds:'оплата по QR'}
      ]);
    }
    var scenList=document.getElementById('scen-list');
    var scenSub=scenList&&scenList.querySelector('.subtabs');
    var sconn=document.getElementById('s-conn');
    if(scenSub&&sconn){
      liberate(sconn);
      var ib=document.createElement('button');ib.className='subtab';ib.textContent='Интеграции';ib.setAttribute('data-scenint','1');scenSub.appendChild(ib);
      var ip=document.createElement('div');ip.id='scen-tab-int';ip.hidden=true;ip.appendChild(sconn);scenList.appendChild(ip);
      scenSub.addEventListener('click',function(e){var b=e.target.closest('.subtab');if(!b)return;
        var isInt=b.hasAttribute('data-scenint');
        ip.hidden=!isInt;
        [].forEach.call(scenSub.children,function(x){x.classList.remove('on');});b.classList.add('on');
        if(isInt){var l=document.getElementById('scen-tab-lib'),h=document.getElementById('scen-tab-hist');if(l)l.hidden=true;if(h)h.hidden=true;}
      });
    }

    /* ===== Горизонтальные вкладки → раскрывающиеся подменю в левом меню (Записи и Рассылки) ===== */
    if(!document.getElementById('sv-subnav-css')){
      var subCss='.subnav{display:none;flex-direction:column;gap:1px;margin:1px 0 6px}'
        +'.subnav.open{display:flex}'
        +'.subnav a{display:block;padding:8px 12px 8px 44px;font-size:13.5px;color:var(--ink-2);cursor:pointer;border-radius:9px;text-decoration:none;white-space:nowrap}'
        +'.subnav a:hover{background:var(--card-2)}'
        +'.subnav a.on{color:var(--brand-600);background:var(--brand-050);font-weight:600}'
        +'.snav .chev{margin-left:8px;transition:transform .15s;font-size:10px;color:var(--ink-3)}'
        +'.snav.exp .chev{transform:rotate(180deg)}';
      var scst=document.createElement('style');scst.id='sv-subnav-css';scst.textContent=subCss;document.head.appendChild(scst);
    }
    var SUBS=[];
    /* строит подменю под пунктом navP из кнопок горизонтального бара и прячет сам бар */
    function sideSub(navP,barEl){
      if(!barEl)return;
      var nav=document.querySelector('.snav[data-p="'+navP+'"]');
      if(!nav||nav.__subDone)return; nav.__subDone=1;
      var chev=document.createElement('span');chev.className='chev';chev.textContent='▾';nav.appendChild(chev);
      var sub=document.createElement('div');sub.className='subnav';
      [].filter.call(barEl.children,function(b){return getComputedStyle(b).display!=='none';}).forEach(function(b){
        var a=document.createElement('a');a.textContent=b.textContent;if(b.classList.contains('on'))a.classList.add('on');
        a.addEventListener('click',function(e){e.preventDefault();if(window.go)go(navP,nav);sub.classList.add('open');nav.classList.add('exp');b.click();[].forEach.call(sub.children,function(x){x.classList.remove('on');});a.classList.add('on');});
        sub.appendChild(a);
      });
      nav.insertAdjacentElement('afterend',sub);
      barEl.style.display='none';
      SUBS.push({nav:nav,sub:sub});
    }
    sideSub('rec',bar);
    sideSub('scen',scenSub);
    /* один обработчик: клик по пункту меню раскрывает его подменю и сворачивает остальные */
    var side=document.querySelector('.side');
    if(side&&!side.__subHook){side.__subHook=1;side.addEventListener('click',function(e){var n=e.target.closest('.snav');if(!n)return;
      SUBS.forEach(function(en){var mine=en.nav===n;en.sub.classList.toggle('open',mine);en.nav.classList.toggle('exp',mine);});
    });}
    /* по умолчанию мы на «Записях» — раскрываем его подменю */
    SUBS.forEach(function(en){var mine=en.nav===document.querySelector('.snav[data-p="rec"]');en.sub.classList.toggle('open',mine);en.nav.classList.toggle('exp',mine);});
  }
  function widgetSettingsHTML(){
    var SV=['Забронировать корт','Корт с тренером','Тренировка','Кэмп / выезд'];
    return '<div class="page-head"><div><div class="h1">Виджет</div><div class="sub">Встраиваемая на сайт форма записи — оформление, поведение и код для вставки.</div></div></div>'
      +'<div class="card" style="border-left:3px solid var(--brand)"><div class="card-t">Виджет записи на сайт</div>'
      +'<div class="card-s">Это та же запись, что видят клиенты на вкладке «Сайт». Встраивается на ваш сайт одной строкой — данные и оплаты идут в этот кабинет.</div></div>'
      +'<div class="grid2" style="margin-top:14px">'
        +'<div class="card"><div class="card-t">Оформление</div>'
          +'<label class="field"><span class="lbl">Заголовок</span><input class="inp" value="Запись в SunVolley"></label>'
          +'<label class="field"><span class="lbl">Акцентный цвет</span><input class="inp" type="color" value="#f4c21b" style="height:40px;padding:4px"></label>'
          +'<label class="field"><span class="lbl">Тема</span><select class="inp"><option>Тёмная</option><option>Светлая</option><option>Как на сайте</option></select></label>'
          +'<label class="field"><span class="lbl">Язык</span><select class="inp"><option>Русский</option><option>English</option></select></label>'
        +'</div>'
        +'<div class="card"><div class="card-t">Поведение</div>'
          +'<label class="ckl" style="display:flex;margin:2px 0"><input type="checkbox" checked> Авторизация по номеру (Макс/Telegram)</label>'
          +'<label class="ckl" style="display:flex;margin:2px 0"><input type="checkbox" checked> Онлайн-оплата при записи</label>'
          +'<label class="ckl" style="display:flex;margin:2px 0"><input type="checkbox" checked> Показывать свободные места</label>'
          +'<label class="ckl" style="display:flex;margin:2px 0"><input type="checkbox"> Собирать согласие на рассылку</label>'
          +'<div class="card-s" style="margin-top:12px;margin-bottom:6px">Какие направления показывать в виджете</div>'
          +SV.map(function(s){return '<label class="ckl" style="display:flex;margin:2px 0"><input type="checkbox" checked> '+s+'</label>';}).join('')
        +'</div>'
      +'</div>'
      +'<div class="card" style="margin-top:14px"><div class="card-t">Код для вставки</div>'
        +'<div class="card-s" style="margin-bottom:8px">Вставьте перед &lt;/body&gt; на вашем сайте. Либо дайте прямую ссылку на страницу записи.</div>'
        +'<pre style="background:var(--card-2);border:1px solid var(--line);border-radius:9px;padding:12px;font-family:ui-monospace,monospace;font-size:12.5px;overflow:auto;margin:0">&lt;script src=&quot;https://widget.sunvolley.ru/embed.js&quot; data-id=&quot;sv-001&quot; async&gt;&lt;/script&gt;</pre>'
        +'<div style="margin-top:10px;font-size:13px;color:var(--brand)">🌐 Прямая ссылка: sunvolley.ru/book</div>'
        +'<div style="margin-top:14px"><button class="bn bn-pri" onclick="(window.parent!==window&&window.parent.svSwitch)?window.parent.svSwitch(\\'site\\'):0">Открыть виджет</button></div>'
      +'</div>';
  }
  setTimeout(restructure,60);
})();
</script>'''.encode("utf-8")

with open(HEAD, "rb") as f:
    head = f.read()

parts = []
for name in MODULES:
    with open(os.path.join("src", name), "rb") as f:
        parts.append(f.read())
body = b"\n".join(parts)

doc = (b'<!doctype html><html lang="ru"><head><meta charset="utf-8">'
       b'<meta name="viewport" content="width=device-width,initial-scale=1">\n'
       + head
       + b'\n</head><body>\n'
       + body
       + b'\n'
       + BOOT
       + b'\n</body></html>\n')

os.makedirs(os.path.dirname(OUT), exist_ok=True)
with open(OUT, "wb") as f:
    f.write(doc)
print(f"собрано: {OUT}  ({len(doc)} байт)")

# ---- объединённый прототип: сайт-виджет + кабинет в одном файле ----
with open(SITE, encoding="utf-8") as f:
    site_html = f.read()
cabinet_html = doc.decode("utf-8")

def srcdoc(s):
    # значение атрибута srcdoc в двойных кавычках. Экранируем & И кавычку, иначе
    # сущности внутри кабинета (напр. &lt;/script&gt; в сниппете виджета) при разборе
    # iframe декодируются и ломают разметку (преждевременно закрывают <script>).
    return s.replace("&", "&amp;").replace('"', "&quot;")

wrapper = (
    '<!doctype html><html lang="ru"><head><meta charset="utf-8">'
    '<meta name="viewport" content="width=device-width,initial-scale=1">'
    '<title>SunVolley — прототип</title><style>'
    '*{box-sizing:border-box}html,body{margin:0;height:100%}'
    "body{font:600 13px/1 Inter,system-ui,sans-serif;background:#141b2e}"
    '.svbar{display:flex;align-items:center;gap:8px;height:44px;padding:0 16px;background:#141b2e;color:#fff}'
    '.svbar .t{opacity:.6;margin-right:6px}'
    '.svbar button{border:1px solid rgba(255,255,255,.35);border-radius:8px;padding:7px 15px;font:inherit;cursor:pointer;background:transparent;color:#fff}'
    '.svbar button.on{background:#fff;color:#141b2e;border-color:#fff}'
    '.svview{position:fixed;left:0;right:0;top:44px;bottom:0}'
    '.svview iframe{width:100%;height:100%;border:0;display:block;background:#fff}'
    '.svview iframe.hidden{display:none}'
    '</style></head><body>'
    '<div class="svbar"><span class="t">SunVolley · прототип</span>'
    '<button id="b-site" onclick="svSwitch(\'site\')">Сайт</button>'
    '<button id="b-lk" class="on" onclick="svSwitch(\'lk\')">Личный кабинет</button></div>'
    '<div class="svview">'
    '<iframe id="v-site" class="hidden" srcdoc="' + srcdoc(site_html) + '"></iframe>'
    '<iframe id="v-lk" srcdoc="' + srcdoc(cabinet_html) + '"></iframe>'
    '</div><script>'
    'function svSwitch(w){'
    'document.getElementById("v-site").classList.toggle("hidden",w!=="site");'
    'document.getElementById("v-lk").classList.toggle("hidden",w!=="lk");'
    'document.getElementById("b-site").classList.toggle("on",w==="site");'
    'document.getElementById("b-lk").classList.toggle("on",w==="lk");}'
    'window.svSwitch=svSwitch;'
    '</script></body></html>'
)

with open(COMBINED, "w", encoding="utf-8") as f:
    f.write(wrapper)
print(f"объединено: {COMBINED}  ({len(wrapper)} символов)")
