<!doctype html>
<html lang="ru">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title>Личный кабинет</title>
<style>
:root{--ink:#1c1c20;--ink2:#4a4a52;--mut:#6b6b73;--line:#e6e6ea;--brand:#2f80ed;--brand050:#eaf1fd;--brand600:#1d5bd4;--gold:#e9b949;--green:#5c7c53;--bg:#f5f6f8}
*{box-sizing:border-box}
body{margin:0;font:15px/1.45 -apple-system,Segoe UI,Roboto,Arial,sans-serif;color:var(--ink);background:var(--bg)}
a{color:var(--brand)}
.hidden{display:none!important}
.muted{color:var(--mut)}
input,select,button{font:inherit}
input,select{border:1px solid var(--line);border-radius:9px;padding:9px 10px;color:var(--ink);background:#fff}
input:disabled{background:#f3f3f5;color:var(--mut)}
label{font-size:13px;color:var(--mut)}
.btn{background:var(--brand);color:#fff;border:0;border-radius:10px;padding:10px 16px;font-weight:600;cursor:pointer}
.btn.dark{background:var(--ink)}
.btn.ghost{background:#f1f1f3;color:var(--ink)}
.btn.ok{background:#2e7d32;color:#fff}.btn.no{background:#c0392b;color:#fff}
.btn.sm{padding:7px 12px;font-size:13px;border-radius:8px}
.card{background:#fff;border:1px solid var(--line);border-radius:14px;padding:18px}
.row{display:flex;gap:10px;align-items:center;flex-wrap:wrap}
.h1{font-size:21px;font-weight:700;margin:0}
.sub{color:var(--mut);font-size:13.5px;margin-top:3px}
.page-head{margin-bottom:16px}
.err{color:#c0392b;font-size:13px;margin-top:8px;min-height:16px}
/* login */
.login{max-width:360px;margin:60px auto}
.login .card>*{width:100%;margin-top:10px}
/* shell */
.shell{display:flex;min-height:100vh}
.side{width:230px;flex:0 0 230px;background:#fff;border-right:1px solid var(--line);display:flex;flex-direction:column;padding:16px 12px}
.brand{display:flex;align-items:center;gap:8px;font-weight:800;font-size:18px;padding:6px 8px 14px}
.brand .dot{width:22px;height:22px;border-radius:7px;background:var(--gold);display:inline-block}
.side-sec{font-size:11px;letter-spacing:.06em;text-transform:uppercase;color:var(--mut);padding:10px 10px 6px;font-weight:700}
.nav{display:flex;align-items:center;gap:10px;padding:10px 11px;border-radius:10px;color:var(--ink2);cursor:pointer;font-weight:600;font-size:14px;text-decoration:none;margin-bottom:2px}
.nav:hover{background:#f3f4f6}
.nav.on{background:var(--brand050);color:var(--brand600)}
.nav .ic{width:18px;text-align:center}
.nav .cnt{margin-left:auto;background:var(--brand);color:#fff;font-size:11px;font-weight:700;border-radius:20px;padding:1px 7px}
.side-foot{margin-top:auto;border-top:1px solid var(--line);padding:12px 8px 2px;font-size:13px;color:var(--mut)}
.side-foot .who{display:block;color:var(--ink2);font-weight:600;margin-bottom:8px}
.main{flex:1;min-width:0;padding:22px 26px;max-width:1180px}
/* calendar top bar */
.cal-top{display:flex;gap:10px;align-items:center;flex-wrap:wrap;margin-bottom:14px}
.cal-nav{display:flex;align-items:center;gap:2px;border:1px solid var(--line);border-radius:10px;background:#fff}
.cal-nav button{border:0;background:none;padding:9px 11px;cursor:pointer;font:inherit;color:var(--ink);font-weight:600}
.cal-nav .cal-label{min-width:150px;text-align:center}
.seg{display:inline-flex;border:1px solid var(--line);border-radius:10px;overflow:hidden;background:#fff}
.seg button{border:0;background:#fff;padding:9px 14px;font-size:13px;font-weight:600;color:var(--mut);cursor:pointer}
.seg button.on{background:var(--brand);color:#fff}
.seg.mode button.on{background:var(--ink)}
/* week */
.wk{display:grid;grid-template-columns:repeat(7,1fr);gap:8px}
.wk-col{background:#fff;border:1px solid var(--line);border-radius:12px;padding:8px;min-height:170px;display:flex;flex-direction:column;gap:6px}
.wk-h{font-size:12px;font-weight:700;color:var(--ink2);text-align:center;padding-bottom:6px;border-bottom:1px solid var(--line)}
.wk-h .wd{color:var(--mut);font-weight:600}
.wk-h.today{color:var(--brand)}.wk-h.today .wd{color:var(--brand)}
.wk-add{margin-top:auto;border:1px dashed var(--line);background:none;border-radius:8px;padding:7px;color:var(--mut);font-size:12px;cursor:pointer}
.wk-add:hover{color:var(--brand);border-color:var(--brand)}
.ev{border-radius:8px;padding:7px 9px;font-size:12px;cursor:pointer;border-left:3px solid #ccc;background:#f6f7f9}
.ev b{font-weight:700}.ev .ev-c{color:var(--ink2);margin-top:2px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.ev.ev-green{background:#eef7f0;border-left-color:#2e7d32}
.ev.ev-amber{background:#fff7e6;border-left-color:#e9a23b}
.ev.ev-grey{background:#f3f3f5;border-left-color:#c9c9cf;opacity:.65}
.ev.ev-train{background:#eef2fb;border-left-color:#2f6fb0}
.ev .ev-k{font-weight:600}
/* month */
.mo-head{display:grid;grid-template-columns:repeat(7,1fr);gap:8px;margin-bottom:6px;font-size:11px;color:var(--mut);text-transform:uppercase}
.mo-head>div{text-align:center}
.mo-grid{display:grid;grid-template-columns:repeat(7,1fr);gap:8px}
.mo-cell{background:#fff;border:1px solid var(--line);border-radius:10px;min-height:94px;padding:8px;cursor:pointer}
.mo-cell:hover{border-color:var(--brand)}
.mo-cell.out{background:repeating-linear-gradient(45deg,#fafafb,#fafafb 6px,#f3f3f5 6px,#f3f3f5 12px);color:var(--mut)}
.mo-n{font-size:13px;font-weight:600}
.mo-cell.today .mo-n{background:var(--brand);color:#fff;border-radius:50%;width:24px;height:24px;display:inline-flex;align-items:center;justify-content:center}
.mo-c{font-size:12px;color:var(--brand);margin-top:8px;font-weight:600}
/* day resource grid */
.day-wrap{overflow-x:auto;background:#fff;border:1px solid var(--line);border-radius:12px}
table.day{border-collapse:collapse;width:100%;min-width:680px}
table.day th{font-size:13px;color:var(--ink2);font-weight:700;padding:10px 8px;border-bottom:1px solid var(--line);text-align:center;white-space:nowrap}
table.day td{border-bottom:1px solid #f0f0f2;border-left:1px solid #f0f0f2;height:56px;vertical-align:top;padding:4px}
.day-t{font-size:12px;color:var(--mut);text-align:right;padding-right:8px!important;border-left:0!important;width:64px;white-space:nowrap}
.day-cell{cursor:pointer}
.day-add{color:#c9c9cf;font-size:16px;display:none}
.day-cell:hover .day-add{display:inline}
.cal-note{color:var(--mut);font-size:12px;padding:16px;text-align:center}
/* slots mode */
.sched{overflow-x:auto}
table.grid{border-collapse:separate;border-spacing:4px}
.grid th{font-size:12px;color:var(--mut);font-weight:600;padding:4px;white-space:nowrap}
.grid td{padding:0}
.cell{width:118px;border:1px solid var(--line);border-radius:9px;padding:6px;text-align:center;background:#fff}
.cell.closed{background:#f3f3f5;border-style:dashed}
.cell.booked{background:#fff7e6;border-color:#f0c35a}
.cell .p{width:72px;text-align:center;padding:5px;margin-bottom:5px}
.cell .st{font-size:12px;border:0;border-radius:7px;padding:5px 8px;cursor:pointer;width:100%}
.cell .st.free{background:#e6f4ea;color:#2e7d32}.cell .st.closed{background:#ececee;color:#6b6b73}
.cell .bk{font-size:11px;color:#b9871a}
.htime{color:var(--mut);font-size:13px;padding-right:8px;text-align:right}
/* tables (clients) */
.tbl{width:100%;border-collapse:collapse;font-size:14px}
.tbl th{text-align:left;font-size:12px;color:var(--mut);font-weight:600;padding:9px 10px;border-bottom:1px solid var(--line)}
.tbl td{padding:11px 10px;border-bottom:1px solid #f0f0f2}
.tbl tr:last-child td{border-bottom:0}
.av{display:inline-flex;width:26px;height:26px;border-radius:50%;background:var(--brand600);color:#fff;align-items:center;justify-content:center;font-size:12px;font-weight:700;margin-right:9px;vertical-align:middle}
.chip{font-size:11px;padding:2px 8px;border-radius:20px;background:#eef0f3;color:var(--mut)}
.chip.tg{background:#e5f3fd;color:#2b9fe0}.chip.max{background:#eae7fd;color:#6b4ee0}
/* services */
.svcrow{display:flex;justify-content:space-between;align-items:center;gap:12px;padding:12px 2px;border-bottom:1px solid var(--line);flex-wrap:wrap}
.svcrow:last-child{border-bottom:0}.svcrow b{color:var(--ink)}
.svc-p{font-weight:700;font-variant-numeric:tabular-nums}
.sub-head{display:flex;align-items:center;gap:10px;margin:0 0 6px}
.card-t{font-weight:700}.card-s{color:var(--mut);font-size:13px;margin:2px 0 10px}
.togg{font-size:12px;padding:4px 10px;border-radius:20px;cursor:pointer;border:1px solid var(--line);background:#fff;color:var(--mut)}
.togg.on{background:#e6f4ea;color:#2e7d32;border-color:#bfe3c8}
/* badges */
.badge{font-size:12px;padding:3px 9px;border-radius:20px;font-weight:600}
.b-new{background:#fff7e6;color:#b45309}.b-confirmed{background:#e6f4ea;color:#2e7d32}.b-cancelled{background:#f3f3f5;color:#9a9aa2}
/* modal */
.modal-bg{position:fixed;inset:0;background:rgba(20,20,24,.5);display:flex;align-items:center;justify-content:center;z-index:50;padding:16px}
.modal{background:#fff;border-radius:16px;padding:22px 24px;width:560px;max-width:100%;max-height:92vh;overflow:auto;position:relative}
.modal-x{position:absolute;top:14px;right:16px;border:0;background:none;font-size:22px;cursor:pointer;color:var(--mut)}
.modal h3{margin:0 0 4px}.modal .ms{color:var(--mut);font-size:13px;margin-bottom:16px}
.fgrid{display:grid;grid-template-columns:1fr 1fr;gap:12px}
.fgrid>div{min-width:0}
.fgrid input,.fgrid select,#ev-status{width:100%}
.ev-foot{display:flex;gap:10px;margin-top:20px;flex-wrap:wrap;align-items:center}
.ev-info-row{display:flex;justify-content:space-between;gap:10px;padding:10px 0;border-bottom:1px solid #f0f0f2;font-size:14px}
.ev-info-row:last-child{border-bottom:0}.ev-info-row span:first-child{color:var(--mut)}
/* игры */
.gday{font-size:13px;font-weight:700;color:var(--ink2);margin:16px 0 8px;text-transform:capitalize}
.gday:first-child{margin-top:0}
.grow{display:flex;align-items:center;gap:14px;padding:12px 14px;border:1px solid var(--line);border-left:3px solid #2e7d32;border-radius:12px;margin-bottom:8px;background:#fff;flex-wrap:wrap}
.grow.train{border-left-color:#2f6fb0}
.grow.cancelled{opacity:.6}
.g-time{font-weight:700;font-size:15px;min-width:104px}
.g-kind{font-size:11px;font-weight:700;color:#2e7d32;background:#eef6f0;border-radius:6px;padding:2px 8px}
.g-kind.train{color:#1d5bd4;background:#eef2fb}
.g-meta{color:var(--mut);font-size:13px}
.g-counts{display:flex;gap:7px;flex-wrap:wrap}
.pill{font-size:12px;font-weight:600;border-radius:20px;padding:2px 10px;background:#eef0f3;color:var(--ink2)}
.pill.main{background:#eaf7ee;color:#2e7d32}.pill.main.full{background:#fdecea;color:#c0392b}
.pill.res{background:#fff7e6;color:#b45309}.pill.pay{background:#e5f3fd;color:#1d7fc0}
.gstatus{font-size:12px;padding:3px 9px;border-radius:20px;font-weight:600}
.gs-open{background:#e6f4ea;color:#2e7d32}.gs-closed{background:#fff7e6;color:#b45309}.gs-cancelled{background:#f3f3f5;color:#9a9aa2}
.gcols{display:grid;grid-template-columns:1fr 1fr;gap:16px;margin-top:4px}
.set-cols{display:grid;grid-template-columns:1fr 1fr;gap:16px;align-items:start}
.integ{display:flex;align-items:center;justify-content:space-between;gap:10px;padding:11px 2px;border-bottom:1px solid #f0f0f2}
.integ:last-child{border-bottom:0}
.integ .in-n{font-weight:600}.integ .in-i{font-size:12px;color:var(--mut);margin-top:2px}
.in-st{font-size:12px;font-weight:600;padding:3px 10px;border-radius:20px}
.in-st.on{background:#e6f4ea;color:#2e7d32}.in-st.off{background:#f3f3f5;color:#9a9aa2}
.gcol-t{font-weight:700;font-size:14px;margin:0 0 6px;display:flex;align-items:center;gap:8px}
.gp{display:flex;align-items:center;gap:9px;padding:9px 0;border-bottom:1px solid #f0f0f2}
.gp:last-child{border-bottom:0}
.gp .nm{font-weight:600;min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.gp .ph{color:var(--mut);font-size:12px}
.gp .sp{flex:1}
.gp-act{display:flex;gap:4px;align-items:center}
.iconbtn{border:1px solid var(--line);background:#fff;border-radius:8px;width:30px;height:30px;cursor:pointer;font-size:14px;color:var(--ink2);line-height:1}
.iconbtn:hover{background:#f3f4f6}
.paidbox{display:inline-flex;align-items:center;gap:5px;font-size:12px;color:var(--mut);cursor:pointer;user-select:none}
.paidbox input{width:15px;height:15px}
.seatpill{font-size:11px;background:#eef0f3;border-radius:20px;padding:1px 7px;color:var(--ink2)}
.gempty{color:var(--mut);font-size:13px;padding:6px 0}
.addp{display:flex;gap:8px;flex-wrap:wrap;align-items:center;margin-top:12px;padding-top:12px;border-top:1px solid var(--line)}
.addp input{padding:7px 9px}
/* чат */
.chat-wrap{display:flex;flex-direction:column;height:60vh;max-height:520px}
.chat-log{flex:1;overflow:auto;padding:4px 2px;display:flex;flex-direction:column;gap:8px;background:#f7f8fa;border:1px solid var(--line);border-radius:12px;padding:12px}
.msg{max-width:78%;padding:8px 12px;border-radius:14px;font-size:14px;line-height:1.35;white-space:pre-wrap;word-break:break-word}
.msg .mt{display:block;font-size:11px;color:var(--mut);margin-top:3px}
.msg.out{align-self:flex-end;background:var(--brand);color:#fff;border-bottom-right-radius:5px}
.msg.out .mt{color:#e3ecfb}
.msg.in{align-self:flex-start;background:#fff;border:1px solid var(--line);border-bottom-left-radius:5px}
.msg.sys{align-self:center;background:#eef0f3;color:var(--mut);font-size:12px;max-width:90%}
.msg.failed{background:#fdecea;color:#c0392b;border:1px solid #f3c7c1}
.chat-empty{color:var(--mut);font-size:13px;text-align:center;margin:auto}
.chat-in{display:flex;gap:8px;margin-top:12px;align-items:flex-end}
.chat-in textarea{flex:1;resize:none;min-height:42px;max-height:120px;border:1px solid var(--line);border-radius:10px;padding:10px}
.chat-note{font-size:12px;color:var(--mut);margin-top:8px}
.chat-note.warn{color:#b45309}
.chatbtn{position:relative}
.chatbtn .unread{position:absolute;top:-6px;right:-6px;background:#c0392b;color:#fff;font-size:10px;font-weight:700;border-radius:20px;padding:0 5px;min-width:16px;height:16px;line-height:16px;text-align:center}
@media(max-width:760px){
  .shell{flex-direction:column}
  .side{width:auto;flex:none;flex-direction:row;flex-wrap:wrap;align-items:center;border-right:0;border-bottom:1px solid var(--line);padding:10px}
  .brand{padding:4px 8px}.side-sec{display:none}.nav{margin:0}.side-foot{margin:0 0 0 auto;border-top:0;padding:0}
  .main{padding:16px}
  .wk{grid-template-columns:1fr}.fgrid{grid-template-columns:1fr}.gcols{grid-template-columns:1fr}.set-cols{grid-template-columns:1fr}
}
[data-nav=courts][hidden]{display:none}
#v-courts .card{margin-top:16px}
#v-courts input:not([type=checkbox]),#v-courts select{padding:9px;border:1px solid var(--line);border-radius:9px;font:inherit}
#v-courts input[type=number]{width:85px}
#v-courts .ct-hours{display:flex;gap:6px;flex-wrap:wrap;margin:8px 0 18px}
#v-courts .ct-hours button{padding:7px 10px;border-radius:8px;background:#e6f7ed;color:#1e6946;font-size:13px}
</style>
<link rel="stylesheet" href="/mini/levels.css"><script src="/mini/levels.js?v=9"></script>
</head>
<body>

<div id="login" class="login">
  <div class="card">
    <div class="muted" style="font-size:13px">Вход для менеджера</div>
    <input id="l_login" placeholder="Логин" autocomplete="username">
    <input id="l_pass" type="password" placeholder="Пароль" autocomplete="current-password">
    <button class="btn dark" id="l_btn" style="margin-top:12px">Войти</button>
    <button class="btn ghost" id="l_reg" style="margin-top:10px">Регистрация</button>
    <div class="err" id="l_err"></div>
  </div>
</div>

<div id="reg" class="login hidden">
  <div class="card">
    <div class="muted" style="font-size:13px">Регистрация менеджера</div>
    <input id="r_login" placeholder="E-mail (логин)" autocomplete="username">
    <input id="r_name" placeholder="Имя" autocomplete="name">
    <input id="r_pass" type="password" placeholder="Пароль (мин. 8 символов)" autocomplete="new-password">
    <button class="btn dark" id="r_btn" style="margin-top:12px">Отправить заявку</button>
    <div class="err" id="r_err"></div>
    <div class="muted" id="r_ok" style="font-size:13px;margin-top:8px"></div>
    <a id="r_back" style="display:inline-block;margin-top:12px;font-size:13px;color:var(--brand);cursor:pointer">← Назад ко входу</a>
  </div>
</div>

<div id="app" class="hidden">
  <div class="shell">
    <aside class="side">
      <nav id="nav">
        <a class="nav on" data-nav="games">Записи</a>
        <a class="nav" data-nav="courts" hidden>Корты</a>
        <a class="nav" data-nav="cli">Клиенты</a>
        <a class="nav" data-nav="set">Настройки</a>
      </nav>
      <div class="side-foot"><span class="who" id="who"></span><button class="btn ghost sm" id="logout">Выйти</button></div>
    </aside>

    <main class="main">
      <!-- ИГРЫ -->
      <section id="v-courts" hidden></section>
      <section id="v-games">
        <div class="page-head"><h1 class="h1">Записи</h1><div class="sub">Запись из мессенджеров и с сайта попадает в состав; «Основа» не больше вместимости, остальные — в «Резерв». Отмечайте оплату — неоплативших можно переводить в резерв.</div></div>
        <div class="cal-top">
          <div class="cal-nav"><button id="g-prev">‹</button><button class="cal-label" id="g-label"></button><button id="g-next">›</button></div>
          <button class="btn ghost sm" id="g-today">Сегодня</button>
          <div class="seg" id="g-views"><button data-gview="grid" class="on">Сетка</button><button data-gview="list">Список</button></div>
          <span style="flex:1"></span>
          <button class="btn" id="g-add">＋ Добавить запись</button>
        </div>
        <div id="g-body"></div>
      </section>

      <!-- КЛИЕНТЫ -->
      <section id="v-cli" hidden>
        <div class="page-head"><h1 class="h1">Клиенты</h1><div class="sub">Кто бронировал площадку. Дедуп по телефону; вход через Telegram или телефон с сайта.</div></div>
        <div class="row" style="margin-bottom:14px"><input id="cli_q" placeholder="Поиск по имени или телефону" style="min-width:260px"><button class="btn ghost sm" id="cli_search">Найти</button></div>
        <label id="mini-policy" hidden><input type="checkbox"> Разрешить игрокам создавать свои игры в этом проекте</label><div class="card"><div id="cli_list"></div></div>
      </section>

      <!-- НАСТРОЙКИ -->
      <section id="v-set" hidden>
        <div class="page-head"><h1 class="h1">Настройки</h1><div class="sub">Справочники проекта и подключённые интеграции.</div></div>
        <details id="projectReport" class="card" hidden style="max-width:640px;margin-bottom:18px" ontoggle="if(this.open)loadReport()"><summary class="card-t" style="cursor:pointer">Статистика проекта</summary><label>Период <select id="reportDays" onchange="loadReport()"><option value="7">7 дней</option><option value="30" selected>30 дней</option><option value="90">90 дней</option></select></label><div id="reportBody" aria-live="polite"></div></details>
        <div class="set-cols">
          <div class="set-col">
            <div class="card">
              <div class="sub-head"><div class="card-t">Интеграции</div></div>
              <div class="card-s">Подключённые каналы. Клик — настроить.</div>
              <div id="integr_list"></div>
            </div>
          </div>
          <div class="set-col">
            <div class="card" style="margin-bottom:14px">
              <div class="sub-head"><div class="card-t">Локации</div></div>
              <div class="card-s">Места оказания услуги. Выбираются при создании записи. Клик по названию — переименовать.</div>
              <div id="venues_list"></div>
              <div style="margin-top:12px"><a id="venue_add" style="font-size:13px;color:var(--brand);cursor:pointer">＋ Добавить локацию</a></div>
            </div>
            <div class="card">
              <div class="sub-head"><div class="card-t">Специалисты</div></div>
              <div class="card-s">Кто оказывает услугу. Выбирается при создании записи. Клик по имени — переименовать.</div>
              <div id="trainers_list"></div>
              <div style="margin-top:12px"><a id="trainer_add" style="font-size:13px;color:var(--brand);cursor:pointer">＋ Добавить специалиста</a></div>
            </div>
          </div>
        </div>
        <div class="card" id="users_card" hidden>
          <div class="sub-head"><div class="card-t">Доступ в кабинет</div></div>
          <div class="card-s">Менеджеры регистрируются сами на экране входа. Вход открывается только после вашего подтверждения.</div>
          <div id="users_list"></div>
        </div>
      </section>
    </main>
  </div>
</div>

<!-- модалка события / добавления записи -->
<div id="ev-modal" class="modal-bg hidden">
  <div class="modal">
    <button class="modal-x" id="ev-x">×</button>
    <h3 id="ev-ttl">Новая запись</h3>
    <div class="ms">Аренда корта. Выберите корт, дату и время, укажите клиента.</div>
    <div id="ev-form">
      <div class="fgrid">
        <div><label>Услуга</label><input value="Аренда корта" disabled></div>
        <div><label>Площадка (корт)</label><select id="ev-court"></select></div>
        <div><label>Дата</label><input type="date" id="ev-date"></div>
        <div><label>Время</label><select id="ev-hour"></select></div>
        <div><label>Имя клиента</label><input id="ev-name" autocomplete="off"></div>
        <div><label>Телефон</label><input id="ev-phone" placeholder="+7…" autocomplete="off"></div>
      </div>
      <div style="margin-top:12px"><label>Статус</label><select id="ev-status"><option value="confirmed">Подтверждена</option><option value="new">Новая (заявка)</option></select></div>
      <div class="err" id="ev-err"></div>
    </div>
    <div id="ev-info" class="hidden"></div>
    <div class="ev-foot" id="ev-actions"></div>
  </div>
</div>

<!-- модалка создания/редактирования игры -->
<div id="g-edit" class="modal-bg hidden">
  <div class="modal">
    <button class="modal-x" id="ge-x">×</button>
    <h3 id="ge-ttl">Новая запись</h3>
    <div class="ms">Запись на дату и время. Вместимость — число мест в основе.</div>
    <div class="fgrid">
      <div><label>Тип</label><select id="ge-kind"><option value="game">Игра</option><option value="training">Тренировка</option><option value="kids">Тренировка (детская)</option></select></div>
      <div><label>Дата</label><input type="date" id="ge-date"></div>
      <div><label>Начало</label><input type="time" style="box-sizing:border-box;min-width:0;width:100%" id="ge-ts"></div>
      <div><label>Конец</label><input type="time" style="box-sizing:border-box;min-width:0;width:100%" id="ge-te"></div>
      <div><label>Локация (площадка)</label><select id="ge-loc"></select></div>
      <div id="ge-tr-wrap" hidden><label>Тренер</label><select id="ge-tr"></select></div>
      <div id="ge-levels" class="skill-picker" style="grid-column:1/3"></div>
      <div><label>Цена, ₽</label><input type="number" id="ge-price" value="0"></div>
      <div><label>Вместимость (основа)</label><input type="number" id="ge-cap" value="12"></div>
      <div><label>Статус</label><select id="ge-status"><option value="open">Открыта</option><option value="closed">Закрыта</option><option value="cancelled">Отменена</option></select></div>
      <div style="grid-column:1/3"><label for="ge-description">Описание</label><textarea id="ge-description" rows="3" maxlength="700" style="width:100%;font:inherit" placeholder="Дополнительная информация для участников"></textarea></div>
      <div style="grid-column:1/3"><label>Название</label><input id="ge-title" placeholder="Напр. «Воскресная Движуха»"></div>
      <div style="grid-column:1/3"><label>Дедлайн записи (необязательно)</label><input type="datetime-local" id="ge-deadline"></div>
    </div>
    <div class="err" id="ge-err"></div>
    <div class="ev-foot" id="ge-actions"></div>
  </div>
</div>

<!-- модалка настроек интеграции -->
<div id="int-modal" class="modal-bg hidden">
  <div class="modal">
    <button class="modal-x" id="int-x">×</button>
    <h3 id="int-ttl">Настройки</h3>
    <div class="ms" id="int-sub"></div>
    <div id="int-tg" class="hidden">
      <div style="margin-bottom:12px"><label>Ссылка на бота</label><input id="int-tg-url" placeholder="https://t.me/your_bot" autocomplete="off"></div>
      <div><label>Токен бота</label><input id="int-tg-token" placeholder="123456:AA..." autocomplete="off"></div>
    </div>
    <div id="int-max" class="hidden">
      <div style="margin-bottom:12px"><label>idInstance</label><input id="int-max-id" placeholder="1101234567" autocomplete="off"></div>
      <div style="margin-bottom:12px"><label>apiTokenInstance</label><input id="int-max-token" placeholder="abcdef0123..." autocomplete="off"></div>
      <div><label>apiUrl (необязательно)</label><input id="int-max-url" placeholder="https://api.green-api.com" autocomplete="off"></div>
    </div>
    <div class="err" id="int-err"></div>
    <div class="ev-foot"><button class="btn ok" id="int-save">Сохранить</button></div>
  </div>
</div>

<!-- модалка составов игры -->
<div id="g-ros" class="modal-bg hidden">
  <div class="modal" style="width:680px">
    <button class="modal-x" id="gr-x">×</button>
    <h3 id="gr-ttl">Составы</h3>
    <div class="ms" id="gr-sub"></div>
    <div id="gr-body"></div>
    <div class="ev-foot" id="gr-actions"></div>
  </div>
</div>

<!-- модалка чата с клиентом -->
<div id="chat-modal" class="modal-bg hidden">
  <div class="modal" style="width:560px">
    <button class="modal-x" id="chat-x">×</button>
    <h3 id="chat-ttl">Чат</h3>
    <div class="ms" id="chat-sub"></div>
    <div class="chat-wrap">
      <div class="chat-log" id="chat-log"></div>
      <div class="chat-in">
        <textarea id="chat-text" placeholder="Сообщение клиенту…"></textarea>
        <button class="btn" id="chat-send">Отправить</button>
      </div>
      <div class="chat-note" id="chat-note"></div>
    </div>
  </div>
</div>

<script>
const API = '../api/admin.php?r=';
async function api(r, opts={}){
  const res = await fetch(API+r, Object.assign({headers:{'Content-Type':'application/json'}}, opts));
  const data = await res.json().catch(()=>({}));
  if(!res.ok) throw (data.error||{message:'Ошибка'});
  return data;
}
const $ = s => document.querySelector(s);
const el = (t,c,h)=>{const e=document.createElement(t);if(c)e.className=c;if(h!=null)e.innerHTML=h;return e;};
const MO=['янв','фев','мар','апр','май','июн','июл','авг','сен','окт','ноя','дек'];
const MONF=['Январь','Февраль','Март','Апрель','Май','Июнь','Июль','Август','Сентябрь','Октябрь','Ноябрь','Декабрь'];
const WDF=['Пн','Вт','Ср','Чт','Пт','Сб','Вс'];
function iso(d){return d.getFullYear()+'-'+String(d.getMonth()+1).padStart(2,'0')+'-'+String(d.getDate()).padStart(2,'0');}
function addDays(d,n){const x=new Date(d);x.setDate(x.getDate()+n);return x;}
function startOfWeek(d){const x=new Date(d);const wd=(x.getDay()+6)%7;x.setDate(x.getDate()-wd);x.setHours(0,0,0,0);return x;}
function fmtDM(d){return d.getDate()+' '+MO[d.getMonth()];}
function fmtDMs(ds){const p=ds.split('-');return (+p[2])+' '+MO[(+p[1])-1];}
const HRS=[16,17,18,19,20,21,22,23];

// ---- auth ----
async function boot(){
  try{ const me = await api('me'); if(me.user){ showApp(me.user); return; } }catch(e){}
  $('#login').classList.remove('hidden'); $('#app').classList.add('hidden');
}
$('#l_btn').onclick = async ()=>{
  $('#l_err').textContent='';
  try{ await api('login',{method:'POST',body:JSON.stringify({login:$('#l_login').value,password:$('#l_pass').value})}); const m=await api('me'); showApp(m.user); }
  catch(e){ $('#l_err').textContent = e.message||'Ошибка входа'; }
};
$('#l_pass').addEventListener('keydown',e=>{if(e.key==='Enter')$('#l_btn').click();});
$('#logout').onclick = async ()=>{ await api('logout',{method:'POST'}); location.reload(); };

// ---- регистрация (заявка, вход после подтверждения) ----
$('#l_reg').onclick = ()=>{ $('#login').classList.add('hidden'); $('#reg').classList.remove('hidden'); $('#r_err').textContent=''; $('#r_ok').textContent=''; };
$('#r_back').onclick = ()=>{ $('#reg').classList.add('hidden'); $('#login').classList.remove('hidden'); };
$('#r_btn').onclick = async ()=>{
  $('#r_err').textContent=''; $('#r_ok').textContent='';
  const login=$('#r_login').value.trim(), name=$('#r_name').value.trim(), password=$('#r_pass').value;
  if(login.length<3){ $('#r_err').textContent='Укажите логин (e-mail)'; return; }
  if(password.length<8){ $('#r_err').textContent='Пароль минимум 8 символов'; return; }
  try{
    const d=await api('register',{method:'POST',body:JSON.stringify({login,name,password})});
    $('#r_login').value=''; $('#r_name').value=''; $('#r_pass').value='';
    $('#r_ok').textContent=d.message||'Заявка отправлена. Дождитесь подтверждения.';
  }catch(e){ $('#r_err').textContent=e.message||'Ошибка'; }
};

let ME=null, PROJECTS=[];
function showApp(user){
  $('#projectReport').hidden=!['admin','superadmin'].includes(user.role);
  $('#projectReport').open=false;
  $('#reportBody').textContent='';
  reportVersion++;
  ME=user;
  $('[data-nav=courts]').hidden=!['admin','superadmin'].includes(user.role);
  $('#login').classList.add('hidden'); $('#reg').classList.add('hidden'); $('#app').classList.remove('hidden');
  const roleRu = {superadmin:'супер-админ', admin:'админ', manager:'менеджер'}[user.role] || user.role;
  $('#who').textContent = user.name+' · '+roleRu+(user.active_project_name?(' · '+user.active_project_name):'');
  loadGames();
}

// ---- left nav ----
document.querySelectorAll('.nav').forEach(n=>n.onclick=()=>{
  document.querySelectorAll('.nav').forEach(x=>x.classList.remove('on')); n.classList.add('on');
  const v=n.dataset.nav;
  $('#v-games').hidden=v!=='games'; $('#v-cli').hidden=v!=='cli'; $('#v-set').hidden=v!=='set';
  $('#v-courts').hidden=v!=='courts';
  if(v==='courts')desk.load();
  if(v==='games')loadGames();
  if(v==='cli')loadClients();
  if(v==='set')loadSettings();
});

// =================== РАСПИСАНИЕ (календарь) ===================
let cur=new Date(), calView='week', calMode='cal', courtFilter='';
let COURTS_CACHE=[]; const EV={};

async function ensureCourts(){ if(!COURTS_CACHE.length){ try{const d=await api('courts');COURTS_CACHE=d.items||[];}catch(e){} }
  const sel=$('#cal-court'); if(sel.children.length<=1){ COURTS_CACHE.forEach(c=>{const o=el('option');o.value=c.id;o.textContent=c.name;sel.appendChild(o);}); } }
async function fetchRange(from,to){ const d=await api('bookings&from='+from+'&to='+to); let items=d.items||[]; items.forEach(b=>EV[b.id]=b); if(courtFilter)items=items.filter(b=>String(b.court_id)===String(courtFilter)); return items; }
function evColor(s){return s==='confirmed'?'ev-green':(s==='new'?'ev-amber':'ev-grey');}
function evCard(b){ return '<div class="ev '+evColor(b.status)+'" data-ev="'+b.id+'"><b>'+String(b.hour).padStart(2,'0')+':00</b> '+b.court+'<div class="ev-c">'+(b.client_name||'—')+'</div></div>'; }

async function renderCal(){
  await ensureCourts();
  if(calMode==='slots'){ renderSlots(); return; }
  if(calView==='week') return renderWeek();
  if(calView==='month') return renderMonth();
  return renderDay();
}
async function renderWeek(){
  const mon=startOfWeek(cur); const days=[...Array(7)].map((_,i)=>addDays(mon,i));
  $('#cal-label').textContent=fmtDM(days[0])+' – '+fmtDM(days[6]);
  const items=await fetchRange(iso(days[0]),iso(days[6]));
  const byDay={}; items.forEach(b=>{(byDay[b.d]=byDay[b.d]||[]).push(b);});
  const today=iso(new Date());
  let h='<div class="wk">';
  days.forEach((d,i)=>{ const ds=iso(d); const list=(byDay[ds]||[]).sort((a,b)=>a.hour-b.hour);
    h+='<div class="wk-col"><div class="wk-h'+(ds===today?' today':'')+'"><span class="wd">'+WDF[i]+'</span> '+d.getDate()+' '+MO[d.getMonth()]+'</div>';
    list.forEach(b=>h+=evCard(b));
    h+='<button class="wk-add" data-add="'+ds+'">＋ событие</button></div>'; });
  h+='</div>'; $('#cal-body').innerHTML=h; bindCal();
}
async function renderMonth(){
  const y=cur.getFullYear(),m=cur.getMonth();
  const start=startOfWeek(new Date(y,m,1)); const end=addDays(start,41);
  $('#cal-label').textContent=MONF[m]+' '+y;
  const items=await fetchRange(iso(start),iso(end));
  const cnt={}; items.forEach(b=>{cnt[b.d]=(cnt[b.d]||0)+1;});
  const today=iso(new Date());
  let h='<div class="mo-head">'+WDF.map(w=>'<div>'+w+'</div>').join('')+'</div><div class="mo-grid">';
  for(let i=0;i<42;i++){ const d=addDays(start,i); const ds=iso(d); const out=d.getMonth()!==m;
    h+='<div class="mo-cell'+(out?' out':'')+(ds===today?' today':'')+'" data-day="'+ds+'"><span class="mo-n">'+d.getDate()+'</span>'+(cnt[ds]?'<div class="mo-c">'+cnt[ds]+' событ.</div>':'')+'</div>'; }
  h+='</div>'; $('#cal-body').innerHTML=h; bindCal();
}
async function renderDay(){
  const ds=iso(cur); const todayS=iso(new Date());
  $('#cal-label').textContent=(ds===todayS?'Сегодня, ':'')+fmtDM(cur);
  const items=await fetchRange(ds,ds);
  let courts=COURTS_CACHE.filter(c=>c.active); if(courtFilter)courts=courts.filter(c=>String(c.id)===String(courtFilter));
  const map={}; items.forEach(b=>{map[b.court_id+'_'+b.hour]=b;});
  if(!courts.length){ $('#cal-body').innerHTML='<div class="card cal-note">Нет активных кортов. Добавьте в разделе «Услуги».</div>'; return; }
  let h='<div class="day-wrap"><table class="day"><thead><tr><th>Время</th>'+courts.map(c=>'<th>'+c.name+'</th>').join('')+'</tr></thead><tbody>';
  HRS.forEach(hr=>{ h+='<tr><td class="day-t">'+hr+':00</td>';
    courts.forEach(c=>{ const b=map[c.id+'_'+hr];
      h+='<td class="day-cell" data-court="'+c.id+'" data-hour="'+hr+'" data-date="'+ds+'">'+(b?evCard(b):'<span class="day-add">＋</span>')+'</td>'; });
    h+='</tr>'; });
  h+='</tbody></table></div>'; $('#cal-body').innerHTML=h; bindCal();
}
function bindCal(){
  $('#cal-body').querySelectorAll('[data-ev]').forEach(e=>e.onclick=(ev)=>{ev.stopPropagation();openEvent(EV[e.dataset.ev]);});
  $('#cal-body').querySelectorAll('[data-add]').forEach(b=>b.onclick=()=>openAdd({date:b.dataset.add}));
  $('#cal-body').querySelectorAll('[data-day]').forEach(c=>c.onclick=()=>{cur=new Date(c.dataset.day+'T00:00:00');setView('day');});
  $('#cal-body').querySelectorAll('.day-cell').forEach(c=>c.onclick=(ev)=>{ if(ev.target.closest('[data-ev]'))return; openAdd({date:c.dataset.date,court_id:c.dataset.court,hour:c.dataset.hour}); });
}
function setView(v){ calView=v; document.querySelectorAll('#cal-views button').forEach(b=>b.classList.toggle('on',b.dataset.view===v)); renderCal(); }
function nav(dir){ if(calView==='week')cur=addDays(cur,7*dir); else if(calView==='month')cur=new Date(cur.getFullYear(),cur.getMonth()+dir,1); else cur=addDays(cur,dir); renderCal(); }
if($('#cal-views')){ // раздел «Расписание» удалён; обработчики вешаем только если он есть
  $('#cal-views').onclick=e=>{const b=e.target.closest('[data-view]');if(b)setView(b.dataset.view);};
  $('#cal-mode').onclick=e=>{const b=e.target.closest('[data-mode]');if(!b)return;calMode=b.dataset.mode;document.querySelectorAll('#cal-mode button').forEach(x=>x.classList.toggle('on',x.dataset.mode===calMode));renderCal();};
  $('#cal-court').onchange=e=>{courtFilter=e.target.value;renderCal();};
  $('#cal-today').onclick=()=>{cur=new Date();renderCal();};
  $('#cal-prev').onclick=()=>{nav(-1);}; $('#cal-next').onclick=()=>{nav(1);};
  $('#cal-add').onclick=()=>openAdd({date:iso(cur)});
}

// ---- слоты и цены (режим ≣) ----
function renderSlots(){
  const ds=iso(cur);
  $('#cal-label').textContent=fmtDM(cur);
  $('#cal-body').innerHTML='<div class="card"><div class="card-s">Цена ₽/час и открытие/закрытие слотов на '+fmtDM(cur)+'. Занятые брони подсвечены.</div><div class="sched"><table class="grid" id="s_grid"></table></div></div>';
  loadSlots(ds);
}
async function loadSlots(date){
  const d = await api('slots&date='+date);
  const booked = new Set(d.booked||[]);
  let h = '<thead><tr><th></th>'+d.courts.map(c=>'<th>'+c.name+'</th>').join('')+'</tr></thead><tbody>';
  d.hours.forEach(hr=>{ h += '<tr><td class="htime">'+hr+':00</td>';
    d.courts.forEach(c=>{ const key=c.id+'_'+hr; const s=d.slots[key]||{price:0,status:'free'}; const isBooked=booked.has(key);
      h += '<td><div class="cell '+(s.status==='closed'?'closed':'')+(isBooked?' booked':'')+'" data-court="'+c.id+'" data-hour="'+hr+'">'
        + '<input class="p" type="number" value="'+(s.price||0)+'" '+(isBooked?'disabled':'')+'>'
        + (isBooked ? '<div class="bk">Бронь</div>' : '<button class="st '+(s.status==='closed'?'closed':'free')+'">'+(s.status==='closed'?'Закрыт':'Открыт')+'</button>')
        + '</div></td>'; });
    h += '</tr>'; });
  h += '</tbody>'; $('#s_grid').innerHTML = h;
  $('#s_grid').querySelectorAll('.cell').forEach(cell=>{ const court=+cell.dataset.court, hour=+cell.dataset.hour;
    const price=cell.querySelector('.p'), st=cell.querySelector('.st');
    if(price) price.onchange=()=>saveSlot(date,court,hour,+price.value, cell.classList.contains('closed')?'closed':'free',cell);
    if(st) st.onclick=()=>{ const next = cell.classList.contains('closed')?'free':'closed'; saveSlot(date,court,hour,+price.value,next,cell); };
  });
}
async function saveSlot(date,court,hour,price,status,cell){
  try{ await api('slots',{method:'POST',body:JSON.stringify({date,court_id:court,hour,price,status})});
    cell.classList.toggle('closed', status==='closed');
    const st=cell.querySelector('.st'); if(st){st.className='st '+(status==='closed'?'closed':'free');st.textContent=status==='closed'?'Закрыт':'Открыт';}
  }catch(e){ alert(e.message||'Ошибка сохранения'); }
}

// ---- модалка события / добавления ----
function fillCourtSel(sel,val){ sel.innerHTML=COURTS_CACHE.filter(c=>c.active).map(c=>'<option value="'+c.id+'">'+c.name+'</option>').join(''); if(val)sel.value=val; }
function fillHourSel(sel,val){ sel.innerHTML=HRS.map(h=>'<option value="'+h+'">'+h+':00</option>').join(''); sel.value=val!=null?val:16; }
function openAdd(pre){
  pre=pre||{};
  $('#ev-ttl').textContent='Новая запись'; $('#ev-err').textContent='';
  $('#ev-form').classList.remove('hidden'); $('#ev-info').classList.add('hidden');
  fillCourtSel($('#ev-court'), pre.court_id);
  $('#ev-date').value = pre.date || iso(cur);
  fillHourSel($('#ev-hour'), pre.hour!=null?+pre.hour:16);
  $('#ev-name').value=''; $('#ev-phone').value=''; $('#ev-status').value='confirmed';
  $('#ev-actions').innerHTML='';
  const save=el('button','btn','Сохранить'); save.onclick=saveNew;
  const cancel=el('button','btn ghost','Отмена'); cancel.onclick=closeEv;
  $('#ev-actions').appendChild(save); $('#ev-actions').appendChild(cancel);
  $('#ev-modal').classList.remove('hidden');
}
async function saveNew(){
  $('#ev-err').textContent='';
  const body={ action:'create', court_id:+$('#ev-court').value, date:$('#ev-date').value, hour:+$('#ev-hour').value,
    name:$('#ev-name').value.trim(), phone:$('#ev-phone').value.trim(), status:$('#ev-status').value };
  if(!body.name || body.phone.replace(/\D/g,'').length<10){ $('#ev-err').textContent='Укажите имя и телефон клиента'; return; }
  try{ await api('bookings',{method:'POST',body:JSON.stringify(body)}); closeEv(); renderCal(); refreshBadge(); }
  catch(e){ $('#ev-err').textContent=e.message||'Ошибка'; }
}
function openEvent(b){
  if(!b)return;
  $('#ev-ttl').textContent='Аренда корта';
  $('#ev-form').classList.add('hidden'); $('#ev-info').classList.remove('hidden');
  const stName={new:'Новая заявка',confirmed:'Подтверждена',cancelled:'Отменена'}[b.status];
  const stCls={new:'b-new',confirmed:'b-confirmed',cancelled:'b-cancelled'}[b.status];
  $('#ev-info').innerHTML=
     '<div class="ev-info-row"><span>Корт</span><b>'+b.court+'</b></div>'
    +'<div class="ev-info-row"><span>Дата и время</span><b>'+fmtDMs(b.d)+' · '+String(b.hour).padStart(2,'0')+':00</b></div>'
    +'<div class="ev-info-row"><span>Клиент</span><b>'+(b.client_name||'—')+'</b></div>'
    +'<div class="ev-info-row"><span>Телефон</span><b>'+(b.client_phone||'—')+'</b></div>'
    +'<div class="ev-info-row"><span>Стоимость</span><b>'+(b.price?b.price+' ₽':'—')+'</b></div>'
    +'<div class="ev-info-row"><span>Статус</span><span class="badge '+stCls+'">'+stName+'</span></div>';
  const A=$('#ev-actions'); A.innerHTML='';
  if(b.status==='new'){ const ok=el('button','btn ok','Подтвердить'); ok.onclick=()=>evAct(b.id,'confirm'); A.appendChild(ok); }
  if(b.status!=='cancelled'){ const no=el('button','btn no','Отменить'); no.onclick=()=>evAct(b.id,'cancel'); A.appendChild(no); }
  const del=el('button','btn ghost','Удалить'); del.onclick=()=>{ if(confirm('Удалить запись без следа?'))evAct(b.id,'delete'); }; A.appendChild(del);
  const sp=el('span'); sp.style.flex='1'; A.appendChild(sp);
  const close=el('button','btn ghost','Закрыть'); close.onclick=closeEv; A.appendChild(close);
  $('#ev-modal').classList.remove('hidden');
}
async function evAct(id,action){ try{ await api('bookings',{method:'POST',body:JSON.stringify({id,action})}); closeEv(); renderCal(); refreshBadge(); }catch(e){ alert(e.message||'Ошибка'); } }
function closeEv(){ $('#ev-modal').classList.add('hidden'); }
$('#ev-x').onclick=closeEv;
$('#ev-modal').onclick=e=>{ if(e.target.id==='ev-modal')closeEv(); };

async function refreshBadge(){ const b=$('#nav-new'); if(!b)return; try{ const d=await api('bookings&status=new'); const n=(d.items||[]).length; if(n){b.textContent=n;b.classList.remove('hidden');}else b.classList.add('hidden'); }catch(e){} }

// =================== КЛИЕНТЫ ===================
$('#cli_search').onclick = loadClients;
$('#cli_q').addEventListener('keydown',e=>{if(e.key==='Enter')loadClients();});
async function loadClients(){
  const q = $('#cli_q').value.trim();
  const d = await api('clients'+(q?('&q='+encodeURIComponent(q)):''));
  const policy=$('#mini-policy input');
  $('#mini-policy').hidden=!d.grant;
  policy.checked=d.player_games;
  policy.onchange=async()=>{
    policy.disabled=true;
    try{await api('mini_role',{method:'POST',headers:{'Content-Type':'application/json','X-Mini-Role':'1'},body:JSON.stringify({pid:d.pid,player_games:policy.checked})})}
    catch(e){policy.checked=!policy.checked;alert(e.message)}
    finally{policy.disabled=false}
  };
  const items=d.items||[];
  if(!items.length){ $('#cli_list').innerHTML='<div class="muted" style="padding:10px">Клиентов пока нет</div>'; return; }
  let h='<table class="tbl"><thead><tr><th>Клиент</th><th>Телефон</th><th>Броней</th><th>Ближайшая</th><th>Источник</th><th>Mini App</th><th>Чат</th></tr></thead><tbody>';
  items.forEach(c=>{ const nx=c.next?('<b>'+c.next.court+'</b> · '+fmtDMs(c.next.d)+' '+String(c.next.hour).padStart(2,'0')+':00'):'<span class="muted">—</span>';
    const badge=c.unread>0?'<span class="unread">'+c.unread+'</span>':'';
    h+='<tr><td><span class="av">'+((c.name||'?')[0]||'?')+'</span><b>'+esc(c.name||'—')+'</b></td>'
      +'<td class="muted">'+(c.phone||'—')+'</td><td>'+c.active+(c.total>c.active?(' <span class="muted">/ '+c.total+'</span>'):'')+'</td>'
      +'<td>'+nx+'</td><td>'+(c.src==='max'?'<span class="chip max">MAX</span>':(c.src==='telegram'?'<span class="chip tg">Telegram</span>':'<span class="chip">Сайт</span>'))+'</td>'
      +'<td>'+(c.tg?'<select data-mini="'+c.id+'" '+(d.grant?'':'disabled')+'>'+['Игрок','Организатор','Админ клуба'].map((v,i)=>'<option value="'+i+'" '+(i===Number(c.mini_role)?'selected':'')+'>'+v+'</option>').join('')+'</select>':'—')+'</td>'
      +'<td><button class="btn ghost sm chatbtn" data-chat="'+c.id+'" data-name="'+esc(c.name||'')+'">✉'+badge+'</button></td></tr>'; });
  h+='</tbody></table>'; $('#cli_list').innerHTML=h;
  $('#cli_list').querySelectorAll('[data-mini]').forEach(sel=>sel.onchange=async()=>{
    const c=items.find(x=>x.id===+sel.dataset.mini);
    if(!confirm(c.name+' · Telegram ID '+c.tg_id+' — назначить роль «'+sel.selectedOptions[0].text+'»?')){sel.value=Number(c.mini_role);return}
    sel.disabled=true;
    try{await api('mini_role',{method:'POST',headers:{'Content-Type':'application/json','X-Mini-Role':'1'},body:JSON.stringify({id:c.id,tg:c.tg_id,level:+sel.value})})}
    catch(e){alert(e.message)}
    await loadClients();
  });
  $('#cli_list').querySelectorAll('[data-chat]').forEach(b=>b.onclick=()=>openChat(+b.dataset.chat,b.dataset.name));
}

// =================== НАСТРОЙКИ (площадки, тренеры, корты) ===================
let VENUES_CACHE=[], TRAINERS_CACHE=[];
let reportVersion=0
async function loadReport(){
 const box=$('#reportBody'),days=Number($('#reportDays').value),version=++reportVersion
 box.textContent='Загружаем статистику…'
 try{
  const result=await api('projectStats&days='+days)
  if(!result.html)throw Error()
  if(version===reportVersion)box.innerHTML=result.html
 }catch(e){if(version===reportVersion)box.textContent='Не удалось загрузить статистику. Выберите период ещё раз.'}
}
function loadSettings(){ loadVenues(); loadTrainers(); loadIntegrations(); loadUsers(); }

// ---- интеграции (статус каналов/сервисов) ----
async function loadIntegrations(){
  const box=$('#integr_list');
  try{
    const d=await api('integrations'); const items=d.items||[];
    box.innerHTML=items.map(it=>
      '<div class="integ" data-key="'+it.key+'" style="cursor:pointer"><span style="min-width:0"><div class="in-n">'+esc(it.name)+'</div><div class="in-i">'+esc(it.info||'')+'</div></span>'
      +'<span class="in-st '+(it.connected?'on':'off')+'">'+(it.connected?'Подключено':'Не подключено')+'</span></div>'
    ).join('');
    box.querySelectorAll('.integ').forEach(r=>r.onclick=()=>openInt(r.getAttribute('data-key')));
  }catch(e){ box.innerHTML='<div class="muted">'+(e.message||'Ошибка')+'</div>'; }
}
let INT_TYPE=null;
async function openInt(type){
  INT_TYPE=type; $('#int-err').textContent='';
  const isTg=type==='telegram';
  $('#int-ttl').textContent=isTg?'Telegram Бот':'Макс';
  $('#int-sub').textContent=isTg?'Ссылка на бота и токен для этого проекта.':'Данные инстанса GREEN-API: idInstance и apiTokenInstance.';
  $('#int-tg').classList.toggle('hidden',!isTg);
  $('#int-max').classList.toggle('hidden',isTg);
  try{
    const d=await api('integration?type='+type);
    if(isTg){ $('#int-tg-url').value=d.bot_url||''; $('#int-tg-token').value=d.bot_token||''; }
    else{ $('#int-max-id').value=d.id_instance||''; $('#int-max-token').value=d.api_token||''; $('#int-max-url').value=d.api_url||''; }
  }catch(e){}
  $('#int-modal').classList.remove('hidden');
}
$('#int-x').onclick=()=>$('#int-modal').classList.add('hidden');
$('#int-modal').onclick=(e)=>{ if(e.target===$('#int-modal'))$('#int-modal').classList.add('hidden'); };
$('#int-save').onclick=async ()=>{
  $('#int-err').textContent='';
  let body={type:INT_TYPE};
  if(INT_TYPE==='telegram'){ body.bot_url=$('#int-tg-url').value.trim(); body.bot_token=$('#int-tg-token').value.trim(); }
  else{ body.id_instance=$('#int-max-id').value.trim(); body.api_token=$('#int-max-token').value.trim(); body.api_url=$('#int-max-url').value.trim(); }
  try{
    const r=await api('integration',{method:'POST',body:JSON.stringify(body)});
    $('#int-modal').classList.add('hidden');
    if(INT_TYPE==='max' && r && r.webhook_registered===false) alert('Сохранено, но вебхук green-api не зарегистрировался — проверь ключи.');
    loadIntegrations();
  }catch(e){ $('#int-err').textContent=e.message||'Ошибка'; }
};

// ---- доступ в кабинет: подтверждение регистраций и проекты (только суперадмин) ----
async function loadUsers(){
  const card=$('#users_card');
  if(!ME || !ME.is_super){ card.hidden=true; return; }
  card.hidden=false;
  if(!PROJECTS.length){ try{ const d=await api('projects'); PROJECTS=d.items||[]; }catch(e){} }
  let items=[];
  try{ const d=await api('users'); items=d.items||[]; }
  catch(e){ $('#users_list').innerHTML='<div class="muted">'+(e.message||'Ошибка')+'</div>'; return; }
  if(!items.length){ $('#users_list').innerHTML='<div class="muted">Пользователей нет</div>'; return; }
  const projOpts=(sel)=>PROJECTS.map(p=>'<option value="'+p.id+'"'+(p.id===sel?' selected':'')+'>'+esc(p.name)+'</option>').join('');
  const box=$('#users_list'); box.innerHTML='';
  items.forEach(u=>{
    const row=el('div','svcrow');
    const left=el('span'); left.style.minWidth='0';
    const pend=u.status==='pending';
    const roleRu={superadmin:'супер-админ',admin:'админ',manager:'менеджер'}[u.role]||u.role;
    left.innerHTML='<b>'+esc(u.name||u.login)+'</b> <span class="muted" style="font-size:12px">'+esc(u.login)+' · '+roleRu+'</span>'
      +(pend?' <span class="badge b-new">ждёт подтверждения</span>':' <span class="badge b-confirmed">'+(u.project_name?esc(u.project_name):'активен')+'</span>');
    const right=el('span','row');
    if(u.id!==ME.id && u.role!=='superadmin'){
      if(pend){
        const psel=el('select'); psel.style.padding='6px'; psel.innerHTML='<option value="">— проект —</option>'+projOpts(0);
        const ok=el('button','btn ok sm','Подтвердить'); ok.onclick=()=>{ if(!psel.value){alert('Выберите проект');return;} userAct(u.id,'approve',{project_id:+psel.value}); };
        const no=el('button','btn no sm','Отклонить'); no.onclick=()=>{ if(confirm('Отклонить заявку «'+(u.name||u.login)+'»?'))userAct(u.id,'reject'); };
        right.appendChild(psel); right.appendChild(ok); right.appendChild(no);
      } else {
        const psel=el('select'); psel.style.padding='6px'; psel.innerHTML=projOpts(u.project_id);
        psel.onchange=()=>userAct(u.id,'setproject',{project_id:+psel.value});
        const bl=el('button','btn ghost sm','Заблокировать'); bl.onclick=()=>{ if(confirm('Закрыть доступ «'+(u.name||u.login)+'»?'))userAct(u.id,'block'); };
        right.appendChild(psel); right.appendChild(bl);
      }
    }
    row.appendChild(left); row.appendChild(right); box.appendChild(row);
  });
}
async function userAct(id,action,extra){ try{ await api('users',{method:'POST',body:JSON.stringify(Object.assign({id,action},extra||{}))}); loadUsers(); }catch(e){ alert(e.message||'Ошибка'); } }

// ---- площадки ----
async function ensureVenues(){ try{const d=await api('venues',{cache:'no-store'});VENUES_CACHE=d.items||[];}catch(e){} return VENUES_CACHE; }
async function loadVenues(){
  const d=await api('venues&all=1'); VENUES_CACHE=(d.items||[]).filter(v=>v.active);
  renderSettingList('#venues_list','venues', d.items||[], 'Локаций нет');
}
// ---- тренеры ----
async function ensureTrainers(){ try{const d=await api('trainers',{cache:'no-store'});TRAINERS_CACHE=d.items||[];}catch(e){} return TRAINERS_CACHE; }
async function loadTrainers(){
  const d=await api('trainers&all=1'); TRAINERS_CACHE=(d.items||[]).filter(t=>t.active);
  renderSettingList('#trainers_list','trainers', d.items||[], 'Специалистов нет');
}
function renderSettingList(sel, res, items, empty){
  const box=$(sel); box.innerHTML='';
  if(!items.length){ box.innerHTML='<div class="muted">'+empty+'</div>'; return; }
  items.forEach(it=>{
    const row=el('div','svcrow');
    const left=el('span'); left.style.minWidth='0';
    left.innerHTML='<b data-rename style="cursor:pointer">'+esc(it.name)+'</b>'+(it.active?'':' <span class="muted" style="font-size:12px">· скрыт</span>');
    const right=el('span','row');
    const tog=el('button','togg'+(it.active?' on':''), it.active?'Активен':'Скрыт');
    tog.onclick=async ()=>{ try{ await api(res,{method:'POST',body:JSON.stringify({action:'toggle',id:it.id})}); invalidateSettings(res); loadSettings(); }catch(e){alert(e.message||'Ошибка');} };
    const del=el('button','iconbtn','✕'); del.title='Удалить';
    del.onclick=async ()=>{ if(!confirm('Удалить «'+it.name+'»? На уже созданных играх это не отразится.'))return;
      try{ await api(res,{method:'POST',body:JSON.stringify({action:'delete',id:it.id})}); invalidateSettings(res); loadSettings(); }catch(e){alert(e.message||'Ошибка');} };
    right.appendChild(tog); right.appendChild(del);
    left.querySelector('[data-rename]').onclick=async ()=>{ const v=prompt('Название:', it.name); if(v===null)return; const nm=v.trim(); if(!nm)return;
      try{ await api(res,{method:'POST',body:JSON.stringify({action:'rename',id:it.id,name:nm})}); invalidateSettings(res); loadSettings(); }catch(e){alert(e.message||'Ошибка');} };
    row.appendChild(left); row.appendChild(right); box.appendChild(row);
  });
}
function invalidateSettings(res){ if(res==='venues')VENUES_CACHE=[]; if(res==='trainers')TRAINERS_CACHE=[]; if(res==='courts')COURTS_CACHE=[]; }
$('#venue_add').onclick=async ()=>{ const v=prompt('Название локации (напр. «Салон на ул.Ленина, 20»):'); if(v===null)return; const nm=v.trim(); if(!nm)return;
  try{ await api('venues',{method:'POST',body:JSON.stringify({action:'add',name:nm})}); VENUES_CACHE=[]; loadVenues(); }catch(e){alert(e.message||'Ошибка');} };
$('#trainer_add').onclick=async ()=>{ const v=prompt('Имя специалиста:'); if(v===null)return; const nm=v.trim(); if(!nm)return;
  try{ await api('trainers',{method:'POST',body:JSON.stringify({action:'add',name:nm})}); TRAINERS_CACHE=[]; loadTrainers(); }catch(e){alert(e.message||'Ошибка');} };

// ---- корты аренды ----
async function loadCourts(){
  const d = await api('courts'); const items=d.items||[]; COURTS_CACHE=items;
  if(!items.length){ $('#courts_list').innerHTML='<div class="muted">Кортов нет</div>'; return; }
  $('#courts_list').innerHTML='';
  items.forEach(c=>{
    const row=el('div','svcrow');
    const left=el('span'); left.style.minWidth='0';
    left.innerHTML='<b data-rename style="cursor:pointer">'+c.name+'</b><div style="font-size:12px;color:var(--mut);margin-top:2px">Корт · будущих броней: '+c.bookings+'</div>';
    const right=el('span','row');
    const price=el('button','btn ghost sm', (c.price?c.price+' ₽/час':'цена ↑')); price.title='Задать цену на все будущие слоты';
    price.onclick=async ()=>{ const v=prompt('Цена за час для «'+c.name+'» (₽), применится ко всем будущим слотам:', c.price||''); if(v===null)return; const n=parseInt(v,10); if(isNaN(n)||n<0){alert('Неверная цена');return;}
      try{ const res=await api('courts',{method:'POST',body:JSON.stringify({action:'setprice',id:c.id,price:n})}); alert('Обновлено слотов: '+res.updated); loadCourts(); }catch(e){alert(e.message||'Ошибка');} };
    const tog=el('button','togg'+(c.active?' on':''), c.active?'Активен':'Скрыт'); tog.title='Показывать корт в виджете на сайте';
    tog.onclick=async ()=>{ try{ await api('courts',{method:'POST',body:JSON.stringify({action:'toggle',id:c.id})}); loadCourts(); }catch(e){alert(e.message||'Ошибка');} };
    right.appendChild(price); right.appendChild(tog);
    left.querySelector('[data-rename]').onclick=async ()=>{ const v=prompt('Название корта:', c.name); if(v===null)return; const nm=v.trim(); if(!nm)return;
      try{ await api('courts',{method:'POST',body:JSON.stringify({action:'rename',id:c.id,name:nm})}); loadCourts(); }catch(e){alert(e.message||'Ошибка');} };
    row.appendChild(left); row.appendChild(right); $('#courts_list').appendChild(row);
  });
}
if($('#court_add')) $('#court_add').onclick=async ()=>{ const v=prompt('Название нового корта:'); if(v===null)return; const nm=v.trim(); if(!nm)return;
  try{ await api('courts',{method:'POST',body:JSON.stringify({action:'add',name:nm})}); COURTS_CACHE=[]; loadCourts(); }catch(e){alert(e.message||'Ошибка');} };

// =================== ИГРЫ ===================
let gWeek=startOfWeek(new Date()), G_CACHE={}, G_ITEMS=[], gView='grid', curG=null;
const WDFULL=['воскресенье','понедельник','вторник','среда','четверг','пятница','суббота'];
function gDayLabel(ds){const d=new Date(ds+'T00:00:00');const w=WDFULL[d.getDay()];return w.charAt(0).toUpperCase()+w.slice(1)+', '+d.getDate()+' '+MONF[d.getMonth()].toLowerCase();}
function kindRu(k,kids){return kids?'Тренировка (детская)':k==='training'?'Тренировка':'Игра';}
let scheduleSeq=0, rosterSeq=0, lastRoster
async function loadGames(quiet=false){
  const seq=++scheduleSeq;
  const from=gWeek, to=addDays(gWeek,6);
  $('#g-label').textContent=fmtDM(from)+' – '+fmtDM(to);
  if(!quiet) $('#g-body').innerHTML='<div class="card cal-note">Загрузка…</div>';
  try{
    const d=await api('games&from='+iso(from)+'&to='+iso(to));
    if(seq!==scheduleSeq)return;
    const items=(d.items||[]).filter(g=>['game','training'].includes(g.kind)); if(quiet&&JSON.stringify(items)===JSON.stringify(G_ITEMS))return; G_CACHE={}; items.forEach(g=>G_CACHE[g.id]=g); G_ITEMS=items;
    renderGames(items);
  }catch(e){ if(quiet||seq!==scheduleSeq)return; $('#g-body').innerHTML='<div class="card cal-note">'+(e.message||'Ошибка')+'</div>'; }
}
function gGridCard(g){
  const cls=g.status==='cancelled'?'ev-grey':(g.kind==='training'?'ev-train':'ev-green');
  const cnt=g.filled+'/'+g.capacity+(g.reserve>0?' +'+g.reserve:'');
  return '<div class="ev '+cls+'" data-gg="'+g.id+'"><b>'+g.time_start+'</b> <span class="ev-k">'+kindRu(g.kind,g.kids)+'</span>'+(g.title?'<b>'+esc(g.title)+'</b>':'')
    +'<div class="ev-c">'+cnt+(g.price?' · '+g.price+'₽':'')+'</div></div>';
}
function renderGamesGrid(byDay){
  const days=[...Array(7)].map((_,i)=>addDays(gWeek,i)), today=iso(new Date());
  let h='<div class="wk">';
  days.forEach((d,i)=>{ const ds=iso(d); const list=(byDay[ds]||[]).sort((a,b)=>a.time_start.localeCompare(b.time_start));
    h+='<div class="wk-col"><div class="wk-h'+(ds===today?' today':'')+'"><span class="wd">'+WDF[i]+'</span> '+d.getDate()+' '+MO[d.getMonth()]+'</div>';
    list.forEach(g=>h+=gGridCard(g));
    h+='<button class="wk-add" data-gadd="'+ds+'">＋</button></div>'; });
  return h+'</div>';
}
function gPills(g){
  const full=g.filled>=g.capacity;
  let h='<span class="pill main'+(full?' full':'')+'">Основа '+g.filled+'/'+g.capacity+'</span>';
  if(g.reserve>0) h+='<span class="pill res">Резерв '+g.reserve+'</span>';
  h+='<span class="pill pay">Оплата '+g.paid_seats+'/'+g.filled+'</span>';
  return h;
}
function gStatusBadge(s){const m={open:['gs-open','Открыта'],closed:['gs-closed','Закрыта'],cancelled:['gs-cancelled','Отменена']}[s]||['gs-open',s];return '<span class="gstatus '+m[0]+'">'+m[1]+'</span>';}
function renderGames(items){
  const byDay={}; items.forEach(g=>{(byDay[g.d]=byDay[g.d]||[]).push(g);});
  if(gView==='grid'){
    $('#g-body').innerHTML=renderGamesGrid(byDay);
    $('#g-body').querySelectorAll('[data-gg]').forEach(c=>c.onclick=()=>openRoster(+c.dataset.gg));
    $('#g-body').querySelectorAll('[data-gadd]').forEach(b=>b.onclick=()=>openGameEdit(null,b.dataset.gadd));
    return;
  }
  if(!items.length){ $('#g-body').innerHTML='<div class="card cal-note">На этот период записей нет. Нажмите «Добавить запись» или листайте ›.</div>'; return; }
  let h='';
  Object.keys(byDay).sort().forEach(ds=>{
    h+='<div class="gday">'+gDayLabel(ds)+'</div>';
    byDay[ds].forEach(g=>{
      h+='<div class="grow'+(g.kind==='training'?' train':'')+(g.status==='cancelled'?' cancelled':'')+'">'
        +'<span class="g-time">'+g.time_start+'–'+g.time_end+'</span>'
        +'<span class="g-kind'+(g.kind==='training'?' train':'')+'">'+kindRu(g.kind,g.kids)+'</span>'+(g.title?'<b>'+esc(g.title)+'</b>':'')
        +'<span class="g-meta">'+(g.price?g.price+' ₽':'—')+(g.location?' · '+esc(g.location):'')+'</span>'
        +'<div class="g-counts">'+gPills(g)+'</div>'
        +'<span class="sp" style="flex:1"></span>'
        +gStatusBadge(g.status)
        +'<button class="btn sm" data-ros="'+g.id+'">Составы</button>'
        +'<button class="iconbtn" data-edit="'+g.id+'" title="Изменить">✎</button>'
        +'</div>';
    });
  });
  $('#g-body').innerHTML=h;
  $('#g-body').querySelectorAll('[data-ros]').forEach(b=>b.onclick=()=>openRoster(+b.dataset.ros));
  $('#g-body').querySelectorAll('[data-edit]').forEach(b=>b.onclick=()=>openGameEdit(G_CACHE[+b.dataset.edit]));
}
function esc(s){return(s==null?'':String(s)).replace(/[<>&"]/g,c=>({'<':'&lt;','>':'&gt;','&':'&amp;','"':'&quot;'}[c]));}
$('#g-prev').onclick=()=>{gWeek=addDays(gWeek,-7);loadGames();};
$('#g-next').onclick=()=>{gWeek=addDays(gWeek,7);loadGames();};
$('#g-today').onclick=()=>{gWeek=startOfWeek(new Date());loadGames();};
$('#g-add').onclick=()=>openGameEdit(null);
$('#g-views').onclick=e=>{const b=e.target.closest('[data-gview]');if(!b)return;gView=b.dataset.gview;document.querySelectorAll('#g-views button').forEach(x=>x.classList.toggle('on',x.dataset.gview===gView));renderGames(G_ITEMS);};

// ---- создание/редактирование игры ----
function fillNameSelect(sel, items, val, placeholder){
  let h=items.map(x=>'<option value="'+esc(x.name)+'">'+esc(x.name)+'</option>').join('');
  if(val && !items.some(x=>x.name===val)) h='<option value="'+esc(val)+'">'+esc(val)+' (удалён)</option>'+h;
  if(!items.length && !val) h='<option value="">'+(placeholder||'— нет —')+'</option>';
  sel.innerHTML=h; sel.value=val||(items[0]?items[0].name:'');
}
function geKindToggle(){ $('#ge-tr-wrap').hidden = $('#ge-kind').value==='game'; }
async function openGameEdit(g,preDate=null){
  $('#ge-err').textContent='';
  $('#ge-ttl').textContent=g?'Изменить запись':'Новая запись';
  const [venues,trainers]=await Promise.all([ensureVenues(),ensureTrainers()]);
  $('#ge-kind').value=g?.kids?'kids':g?g.kind:'training';
  geKindToggle();
  $('#ge-date').value=g?g.d:(preDate||iso(gWeek));
  $('#ge-ts').value=g?g.time_start:'19:00';
  $('#ge-te').value=g?g.time_end:'21:00';
  fillNameSelect($('#ge-loc'), venues, g?(g.location||''):'', '— добавьте площадку в Настройках —');
  fillNameSelect($('#ge-tr'), trainers, g?.kind==='training'?(g.trainer||''):'', '— добавьте тренера в Настройках —');
  mountLevels($('#ge-levels'),g?.level);
  $('#ge-price').value=g?g.price:0;
  $('#ge-cap').value=g?g.capacity:12;
  $('#ge-status').value=g?g.status:'open';
  $('#ge-description').value=g?.description||'';
  $('#ge-title').value=g?.title||(g?.kind==='game'?'Пляжный волейбол':'Тренировка');
  const defaults=trainingDefaults($('#ge-title'),$('#ge-cap'),$('#ge-levels'),$('#ge-tr'),$('#ge-ts'),$('#ge-te'),!!g?.kids,trainers.find(t=>t.id===3)?.name);
  $('#ge-kind').onchange=()=>{
    geKindToggle();
    defaults($('#ge-kind').value==='kids',$('#ge-kind').value!=='game');
  };
  $('#ge-deadline').value=g&&g.reg_deadline?String(g.reg_deadline).replace(' ','T').slice(0,16):'';
  const A=$('#ge-actions'); A.innerHTML='';
  const save=el('button','btn','Сохранить'); save.onclick=()=>saveGame(g?g.id:0); A.appendChild(save);
  if(g){ const del=el('button','btn no','Удалить'); del.onclick=()=>{ if(confirm('Удалить событие вместе со всеми записями?'))gameAct(g.id,'delete'); }; A.appendChild(del); }
  const sp=el('span'); sp.style.flex='1'; A.appendChild(sp);
  const c=el('button','btn ghost','Отмена'); c.onclick=()=>$('#g-edit').classList.add('hidden'); A.appendChild(c);
  $('#g-edit').classList.remove('hidden');
}
async function saveGame(id){
  $('#ge-err').textContent='';
  const body={ action:id?'update':'create', id,
    level:$('#ge-levels').dataset.value,kids:$('#ge-kind').value==='kids',kind:$('#ge-kind').value==='game'?'game':'training', d:$('#ge-date').value, time_start:$('#ge-ts').value, time_end:$('#ge-te').value,
    location:$('#ge-loc').value.trim(), trainer:$('#ge-tr').value.trim(), price:+$('#ge-price').value, capacity:+$('#ge-cap').value,
    status:$('#ge-status').value, title:$('#ge-title').value.trim(), description:$('#ge-description').value.trim(), reg_deadline:$('#ge-deadline').value };
  if(!body.d||!body.time_start||!body.time_end){ $('#ge-err').textContent='Укажите дату и время'; return; }
  try{ await api('games',{method:'POST',body:JSON.stringify(body)}); $('#g-edit').classList.add('hidden'); loadGames(); }
  catch(e){ $('#ge-err').textContent=e.message||'Ошибка'; }
}
async function gameAct(id,action){ try{ await api('games',{method:'POST',body:JSON.stringify({id,action})}); $('#g-edit').classList.add('hidden'); loadGames(); }catch(e){ alert(e.message||'Ошибка'); } }
$('#ge-x').onclick=()=>$('#g-edit').classList.add('hidden');
$('#g-edit').onclick=e=>{ if(e.target.id==='g-edit')$('#g-edit').classList.add('hidden'); };

// ---- составы ----
function canRefreshRoster(id){
  return curG?.id===id&&!$('#g-ros').classList.contains('hidden')&&!$('#gr-body').contains(document.activeElement)
    &&!$('#ap-name')?.value&&!$('#ap-phone')?.value&&$('#ap-seats')?.value==='1'&&$('#ap-where')?.value==='active';
}
function refreshSchedule(){
  if(!ME||document.hidden||$('#app').classList.contains('hidden')||$('#v-games').hidden)return;
  loadGames(true);
  if(curG&&canRefreshRoster(curG.id))openRoster(curG.id,true);
}
setInterval(refreshSchedule,15000);
document.addEventListener('visibilitychange',refreshSchedule);
async function openRoster(id,quiet=false){
  const seq=++rosterSeq;
  try{
    const d=await api('game&id='+id);
    if(seq!==rosterSeq||(quiet&&(!canRefreshRoster(id)||JSON.stringify(d)===lastRoster)))return;
    lastRoster=JSON.stringify(d); curG=d.game;
    $('#gr-ttl').textContent=kindRu(d.game.kind,d.game.kids)+' · '+fmtDMs(d.game.d)+' · '+d.game.time_start+'–'+d.game.time_end;
    $('#gr-sub').innerHTML=(d.game.location?esc(d.game.location)+' · ':'')+(d.game.price?d.game.price+' ₽ · ':'')+'основа '+d.game.filled+'/'+d.game.capacity+', резерв '+d.game.reserve+', оплачено '+d.game.paid_seats
      +'<div style="margin-top:8px;font-size:13px;color:var(--muted,#888)">Команда для чата: <code style="background:rgba(128,128,128,.15);padding:2px 6px;border-radius:5px">/t'+id+'</code> <button class="btn ghost sm" id="gr-copycmd">Копировать</button> <a href="https://t.me/daily_appbot?start=t_'+id+'" target="_blank" style="margin-left:8px">deep-link</a><div style="margin-top:3px;color:var(--muted,#999)">Отправьте команду в чат с ботом — появится карточка с записью.</div></div>';
    renderRoster(d.game, d.main||[], d.reserve||[]);
    const cc=$('#gr-copycmd'); if(cc)cc.onclick=()=>{ navigator.clipboard&&navigator.clipboard.writeText('/t'+id); cc.textContent='Скопировано'; setTimeout(()=>cc.textContent='Копировать',1500); };
    const A=$('#gr-actions'); A.innerHTML='';
    const edit=el('button','btn ghost','Изменить игру'); edit.onclick=()=>{ $('#g-ros').classList.add('hidden'); openGameEdit(curG); }; A.appendChild(edit);
    const sp=el('span'); sp.style.flex='1'; A.appendChild(sp);
    const c=el('button','btn ghost','Закрыть'); c.onclick=()=>$('#g-ros').classList.add('hidden'); A.appendChild(c);
    $('#g-ros').classList.remove('hidden');
  }catch(e){ if(quiet)return; alert(e.message||'Ошибка'); }
}
function pRow(p,inMain){
  return '<div class="gp"><span class="av">'+esc((p.name||'?')[0]||'?')+'</span>'
    +'<span style="min-width:0"><div class="nm">'+esc(p.name||'—')+(p.seats>1?' <span class="seatpill">×'+p.seats+'</span>':'')+'</div>'
    +'<div class="ph">'+(p.phone?esc(p.phone):'—')+(p.tg?' · Telegram':'')+'</div></span>'
    +'<span class="sp"></span>'
    +'<label class="paidbox"><input type="checkbox" data-paid="'+p.id+'"'+(p.paid?' checked':'')+'> оплатил</label>'
    +'<span class="gp-act">'
    + (inMain
        ? '<button class="iconbtn" data-move="'+p.id+'" data-to="reserve" title="В резерв">↓</button>'
        : '<button class="iconbtn" data-move="'+p.id+'" data-to="active" title="В основу">↑</button>')
    + '<button class="iconbtn" data-chat="'+p.client_id+'" data-name="'+esc(p.name||'')+'" title="Написать">✉</button>'
    + '<button class="iconbtn" data-cancel="'+p.id+'" title="Убрать">✕</button>'
    +'</span></div>';
}
function renderRoster(g,main,reserve){
  const full=g.filled>=g.capacity;
  let h='<div class="gcols"><div class="gcol"><div class="gcol-t">Основа <span class="pill main'+(full?' full':'')+'">'+g.filled+'/'+g.capacity+'</span></div>'
    +(main.length?main.map(p=>pRow(p,true)).join(''):'<div class="gempty">Пока никого</div>')+'</div>'
    +'<div class="gcol"><div class="gcol-t">Резерв <span class="pill res">'+g.reserve+'</span></div>'
    +(reserve.length?reserve.map(p=>pRow(p,false)).join(''):'<div class="gempty">Пусто</div>')+'</div></div>'
    +'<div class="addp"><input id="ap-name" placeholder="Имя" style="width:150px"><input id="ap-phone" placeholder="Телефон" style="width:150px"><select id="ap-seats"><option>1</option><option>2</option><option>3</option><option>4</option><option>5</option></select><select id="ap-where"><option value="active">в основу</option><option value="reserve">в резерв</option></select><button class="btn sm" id="ap-add">Добавить участника</button></div>';
  $('#gr-body').innerHTML=h;
  $('#gr-body').querySelectorAll('[data-paid]').forEach(c=>c.onchange=()=>regAct({id:+c.dataset.paid,action:'paid',paid:c.checked?1:0}));
  $('#gr-body').querySelectorAll('[data-move]').forEach(b=>b.onclick=()=>regAct({id:+b.dataset.move,action:b.dataset.to==='reserve'?'to_reserve':'to_active'}));
  $('#gr-body').querySelectorAll('[data-cancel]').forEach(b=>b.onclick=()=>{ if(confirm('Убрать участника из состава?'))regAct({id:+b.dataset.cancel,action:'cancel'}); });
  $('#gr-body').querySelectorAll('[data-chat]').forEach(b=>b.onclick=()=>openChat(+b.dataset.chat,b.dataset.name));
  $('#ap-add').onclick=async ()=>{
    const name=$('#ap-name').value.trim(); if(!name){alert('Укажите имя');return;}
    try{ await api('reg',{method:'POST',body:JSON.stringify({action:'add',game_id:curG.id,name,phone:$('#ap-phone').value.trim(),seats:+$('#ap-seats').value,status:$('#ap-where').value})}); openRoster(curG.id); loadGames(); }
    catch(e){ alert(e.message||'Ошибка'); }
  };
}
async function regAct(body){ try{ await api('reg',{method:'POST',body:JSON.stringify(body)}); openRoster(curG.id); loadGames(); }catch(e){ alert(e.message||'Ошибка'); } }
$('#gr-x').onclick=()=>$('#g-ros').classList.add('hidden');
$('#g-ros').onclick=e=>{ if(e.target.id==='g-ros')$('#g-ros').classList.add('hidden'); };

// =================== ЧАТ С КЛИЕНТОМ ===================
let chatCid=null, chatTimer=null, chatCan=false;
function fmtTime(s){ if(!s)return''; const d=new Date(String(s).replace(' ','T')); if(isNaN(d))return''; const t=d.toLocaleTimeString('ru',{hour:'2-digit',minute:'2-digit'}); const today=new Date(); const sameDay=d.toDateString()===today.toDateString(); return sameDay?t:(d.getDate()+' '+MO[d.getMonth()]+' '+t); }
function openChat(cid, name){
  chatCid=cid; $('#chat-ttl').textContent='Чат · '+(name||'клиент');
  $('#chat-sub').textContent=''; $('#chat-log').innerHTML='<div class="chat-empty">Загрузка…</div>';
  $('#chat-text').value=''; $('#chat-note').textContent='';
  $('#chat-modal').classList.remove('hidden');
  chatLoad();
  clearInterval(chatTimer); chatTimer=setInterval(()=>{ if(!document.hidden)chatLoad(true); }, 10000);
}
async function chatLoad(silent){
  if(!chatCid)return;
  try{
    const d=await api('messages&client_id='+chatCid);
    chatCan=!!d.client.can_message;
    const ch=d.client.channel||'', lbl=d.client.channel_label||'';
    $('#chat-sub').textContent=(d.client.phone||'без телефона')+(lbl?(' · '+lbl):' · нет мессенджера');
    chatRender(d.messages||[]);
    const note=$('#chat-note');
    const off=()=>{$('#chat-send').disabled=true;$('#chat-text').disabled=true;};
    const on=()=>{$('#chat-send').disabled=false;$('#chat-text').disabled=false;};
    if(!ch){ note.className='chat-note warn'; note.textContent='У клиента нет подключённого мессенджера — написать нельзя.'; off(); }
    else if(!chatCan){ note.className='chat-note warn'; note.textContent=ch==='telegram'?'Клиент ещё не открывал бота. Нельзя написать первым — клиент должен нажать «Старт» в боте.':'Нельзя начать диалог с этим клиентом.'; off(); }
    else { note.className='chat-note'; note.textContent='Сообщение уйдёт клиенту в '+lbl+'.'; on(); }
  }catch(e){ if(!silent)$('#chat-log').innerHTML='<div class="chat-empty">'+(e.message||'Ошибка')+'</div>'; }
}
function chatRender(items){
  const log=$('#chat-log');
  if(!items.length){ log.innerHTML='<div class="chat-empty">Сообщений пока нет. Напишите первым — если клиент уже нажал «Старт» в боте.</div>'; return; }
  const near=log.scrollHeight-log.scrollTop-log.clientHeight<60;
  log.innerHTML=items.map(m=>{
    const cls=m.kind==='system'?'sys':(m.direction==='out'?'out':'in')+(m.status==='failed'?' failed':'');
    const meta=fmtTime(m.created_at)+(m.status==='failed'?' · не доставлено':(m.status==='pending'?' · отправка…':''));
    return '<div class="msg '+cls+'">'+esc(m.text)+'<span class="mt">'+meta+'</span></div>';
  }).join('');
  if(near)log.scrollTop=log.scrollHeight;
}
async function chatSend(){
  const t=$('#chat-text').value.trim(); if(!t||!chatCid||!chatCan)return;
  $('#chat-send').disabled=true;
  try{ await api('messages',{method:'POST',body:JSON.stringify({client_id:chatCid,text:t})}); $('#chat-text').value=''; await chatLoad(); }
  catch(e){ alert(e.message||'Не удалось отправить'); }
  finally{ $('#chat-send').disabled=false; }
}
function closeChat(){ clearInterval(chatTimer); chatTimer=null; chatCid=null; $('#chat-modal').classList.add('hidden'); if($('#v-cli')&&!$('#v-cli').hidden)loadClients(); }
$('#chat-send').onclick=chatSend;
$('#chat-text').addEventListener('keydown',e=>{ if(e.key==='Enter'&&(e.ctrlKey||e.metaKey)){e.preventDefault();chatSend();} });
$('#chat-x').onclick=closeChat;
$('#chat-modal').onclick=e=>{ if(e.target.id==='chat-modal')closeChat(); };

boot();
</script>
<script src="/admin/courts.js?v=122201"></script></body>
</html>
