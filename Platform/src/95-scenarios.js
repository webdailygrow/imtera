<script>
/* ===== v21: Переключатель сценариев (демо-хром) + сценарий «Регистрация» (по факту app.daily-grow.com) ===== */
(function(){
  var css=''
  /* --- scenario switcher (демо-хром сверху) --- */
  +'.scenbar{position:fixed;top:10px;left:50%;transform:translateX(-50%);z-index:150;display:flex;gap:4px;background:rgba(255,255,255,.92);backdrop-filter:blur(8px);border:1px solid var(--line);border-radius:12px;padding:4px;box-shadow:var(--shadow)}'
  +'.scenbar .sb-lbl{font-size:11px;font-weight:700;color:var(--ink-3);align-self:center;padding:0 6px 0 8px;letter-spacing:.02em}'
  +'.scenbar button{font:inherit;font-size:12.5px;font-weight:600;border:0;background:transparent;color:var(--ink-2);padding:7px 13px;border-radius:9px;cursor:pointer;white-space:nowrap}'
  +'.scenbar button.on{background:var(--brand);color:#fff}'
  +'@media(max-width:620px){.scenbar{top:6px;padding:3px}.scenbar .sb-lbl{display:none}.scenbar button{padding:6px 9px;font-size:11.5px}}'
  /* --- registration stage --- */
  +'#st-reg{min-height:100vh;background:var(--bg)}'
  +'.rg-wrap{max-width:640px;margin:0 auto;padding:70px 16px 40px}'
  +'.rg-wrap.wide{max-width:1240px}'
  +'.rg-steps{display:flex;gap:6px;justify-content:center;flex-wrap:wrap;margin-bottom:22px}'
  +'.rg-steps button{font:inherit;font-size:12px;font-weight:600;border:1px solid var(--line);background:var(--card);color:var(--ink-2);padding:7px 12px;border-radius:20px;cursor:pointer}'
  +'.rg-steps button.on{background:var(--ink);color:#fff;border-color:var(--ink)}'
  +'.rg-logo{display:flex;align-items:center;justify-content:center;gap:9px;margin:4px 0 22px}'
  +'.rg-logo svg{width:30px;height:30px}'
  +'.rg-wm{font-weight:800;font-size:25px;letter-spacing:-.01em;color:#1f2733}'
  +'.rg-card{background:var(--card);border:1px solid var(--line);border-radius:16px;box-shadow:var(--shadow);padding:30px;max-width:440px;margin:0 auto}'
  +'.rg-h{font-size:19px;font-weight:800;text-align:center;margin-bottom:22px;color:#1f2733}'
  +'.rg-l{display:block;font-size:12.5px;font-weight:600;color:var(--ink-2);margin:16px 0 6px}'
  +'.rg-inp{width:100%;border:1px solid var(--line);background:var(--card-2);border-radius:11px;padding:12px 14px;font:inherit;font-size:14px;color:var(--ink)}'
  +'.rg-inp:focus{outline:none;border-color:var(--brand);background:#fff}'
  +'.rg-inp.fill{background:var(--brand-050);border-color:#bcd3f7}'
  +'.rg-hint{font-size:11.5px;color:var(--ink-3);margin:6px 2px 0;line-height:1.45}'
  +'.rg-prow{display:flex;gap:8px}'
  +'.rg-code{flex:0 0 auto;border:1px solid var(--line);background:var(--card-2);border-radius:11px;padding:12px;font:inherit;font-size:14px;color:var(--ink);cursor:pointer;white-space:nowrap}'
  +'.rg-pw{position:relative}.rg-pw .rg-inp{padding-right:42px}'
  +'.rg-eye{position:absolute;right:10px;top:50%;transform:translateY(-50%);border:0;background:transparent;font-size:16px;cursor:pointer;opacity:.45;padding:4px}'
  +'.rg-links{display:flex;justify-content:space-between;margin:10px 2px 0;font-size:12.5px}'
  +'.rg-links a{color:var(--ink-3);font-weight:600;cursor:pointer;text-decoration:none}'
  +'.rg-btn{width:100%;border:0;background:var(--brand);color:#fff;font:inherit;font-weight:700;font-size:15px;padding:13px;border-radius:12px;cursor:pointer;margin-top:18px}'
  +'.rg-btn.out{background:#fff;color:var(--brand);border:1.5px solid var(--brand)}'
  +'.rg-btn.ghost{background:var(--card-2);color:var(--ink-3);cursor:default}'
  +'.rg-btn.elama{display:flex;align-items:center;justify-content:center;gap:10px;margin-top:12px}'
  +'.rg-btn.elama .ei{width:26px;height:26px;border-radius:7px;background:#fff;display:grid;place-items:center;color:var(--brand);font-weight:800;font-size:14px}'
  +'.rg-chk{display:flex;gap:9px;align-items:flex-start;margin-top:14px;font-size:11.5px;color:var(--ink-2);line-height:1.45}'
  +'.rg-chk input{margin-top:2px}.rg-chk a{color:var(--brand);font-weight:600;text-decoration:none}'
  +'.rg-foot{text-align:center;margin-top:20px;font-size:13px;color:var(--ink-2)}.rg-foot a{color:var(--brand);font-weight:600;cursor:pointer;text-decoration:none}'
  /* confirm */
  +'.rg-confirm{max-width:440px;margin:0 auto;text-align:center;background:var(--card);border:1px solid var(--line);border-radius:16px;box-shadow:var(--shadow);padding:30px 30px}'
  +'.rg-confirm .ch{font-size:20px;font-weight:800;margin-bottom:12px;line-height:1.3;color:#1f2733}'
  +'.rg-confirm p{color:var(--ink-2);font-size:13.5px;line-height:1.55;margin:0 auto;max-width:36ch}'
  +'.rg-confirm .em{color:var(--ink);font-weight:700}'
  +'.rg-confirm .spam{color:var(--ink-3);font-size:12.5px;margin-top:20px}'
  /* letter */
  +'.rg-mailmeta{max-width:520px;margin:0 auto 10px;font-size:12.5px;color:var(--ink-3);display:flex;gap:8px;align-items:center}'
  +'.rg-mailmeta .dg{width:30px;height:30px;border-radius:50%;background:#2f6fed;color:#fff;display:grid;place-items:center;font-weight:700;font-size:11px}'
  +'.rg-letter{max-width:520px;margin:0 auto;background:var(--card);border:1px solid var(--line);border-radius:14px;box-shadow:var(--shadow);padding:28px 30px 26px}'
  +'.rg-letter .lh{font-size:22px;font-weight:800;margin:14px 0 12px;color:#1f2733}'
  +'.rg-letter p{font-size:13.5px;color:var(--ink-2);line-height:1.6;margin:0 0 14px}'
  +'.rg-letter .lbtn{display:inline-block;background:var(--brand);color:#fff;font-weight:700;font-size:14px;padding:13px 22px;border-radius:10px;text-decoration:none;margin:2px 0 16px}'
  +'.rg-letter .lurl{word-break:break-all;color:var(--brand-600);font-size:12.5px;text-decoration:none}'
  +'.rg-letter .lrow{display:flex;align-items:center;gap:9px;font-size:13px;color:var(--brand-600);margin-top:11px}'
  +'.rg-letter .lrow .ic{width:20px;height:20px;border-radius:5px;display:grid;place-items:center;font-size:12px}'
  +'.rg-letter hr{border:0;border-top:1px solid var(--line);margin:22px 0 16px}'
  +'.rg-letter .fine{font-size:11.5px;color:var(--ink-3);line-height:1.6;margin:0 0 6px}'
  /* onboarding cabinet */
  +'.rg-ob{max-width:1180px;margin:0 auto;background:var(--card);border:1px solid var(--line);border-radius:16px;box-shadow:var(--shadow);overflow:hidden;display:grid;grid-template-columns:230px 1fr;min-height:640px}'
  +'.rg-obside{border-right:1px solid var(--line);display:flex;flex-direction:column;padding:16px 12px}'
  +'.rg-obnav{display:flex;flex-direction:column;gap:2px;margin-top:10px}'
  +'.rg-obnav button{text-align:left;font:inherit;font-size:14px;font-weight:600;color:var(--ink-2);border:0;background:transparent;padding:11px 14px;border-radius:10px;cursor:pointer}'
  +'.rg-obnav button:hover{background:var(--card-2)}'
  +'.rg-obhelp{margin-top:auto;background:#eef3fd;border-radius:14px;padding:16px}'
  +'.rg-obhelp .ht{font-weight:700;font-size:13px;margin-bottom:4px}.rg-obhelp .hb{font-size:12px;color:var(--ink-2);line-height:1.45}'
  +'.rg-obhelp button{margin-top:12px;width:100%;font:inherit;font-size:12.5px;font-weight:700;border:1.5px solid #bcd3f7;background:var(--card);color:var(--brand);border-radius:9px;padding:10px;cursor:pointer}'
  +'.rg-obmain{background:#f4f7fb;padding:20px 28px 40px;position:relative}'
  +'.rg-obtop{display:flex;align-items:center;gap:14px;margin-bottom:20px}'
  +'.rg-proj{border:1px solid var(--line);background:var(--card);border-radius:10px;padding:9px 14px;font-size:13px;font-weight:600;color:var(--ink-2);display:flex;justify-content:space-between;gap:30px;min-width:200px}'
  +'.rg-obtop .sp{flex:1}'
  +'.rg-obtop .usr{font-size:12px;color:var(--ink-3);text-align:right;line-height:1.3}'
  +'.rg-obtop .ic{color:var(--ink-3);font-size:15px}'
  +'.rg-obhead{display:flex;justify-content:space-between;align-items:flex-start;gap:16px;margin-bottom:20px}'
  +'.rg-obhead .wt{font-size:26px;font-weight:800;letter-spacing:-.02em;color:#1f2733}'
  +'.rg-obhead .wd{font-size:14px;color:var(--ink-2);margin-top:8px;max-width:56ch;line-height:1.5}'
  +'.rg-skip{flex:0 0 auto;font:inherit;font-size:12.5px;font-weight:500;color:var(--ink-3);border:1px solid var(--line);background:var(--card);border-radius:8px;padding:8px 13px;cursor:pointer;white-space:nowrap}'
  +'.rg-obsteps{background:var(--card);border:1px solid var(--line);border-radius:16px;box-shadow:var(--shadow);padding:4px 22px;max-width:840px}'
  +'.rg-obstep{display:flex;gap:16px;padding:20px 0;border-bottom:1px solid var(--line)}.rg-obstep:last-of-type{border-bottom:0}'
  +'.rg-obnum{flex:0 0 32px;height:32px;border-radius:50%;background:var(--card-2);color:var(--ink-3);font-weight:700;display:grid;place-items:center;font-size:14px}'
  +'.rg-obstep.act .rg-obnum{background:var(--brand);color:#fff}'
  +'.rg-obc .st{font-weight:800;font-size:16px;display:flex;gap:10px;align-items:center;flex-wrap:wrap;color:#1f2733}'
  +'.rg-obc .st b{color:var(--brand)}'
  +'.rg-badge{font-size:11px;font-weight:600;color:var(--ink-3);background:var(--card-2);padding:3px 9px;border-radius:20px}'
  +'.rg-obc .sd{font-size:13px;color:var(--ink-2);margin:6px 0 12px;line-height:1.5}'
  +'.rg-obbtn{font:inherit;font-size:13px;font-weight:700;border:1.5px solid var(--brand);background:var(--card);color:var(--brand);border-radius:10px;padding:10px 16px;cursor:pointer}'
  +'.rg-fab{position:absolute;right:26px;bottom:26px;width:50px;height:50px;border-radius:50%;background:#29a0e0;color:#fff;display:grid;place-items:center;font-size:20px;box-shadow:0 8px 20px rgba(41,160,224,.4);cursor:pointer;border:0}'
  +'@media(max-width:820px){.rg-ob{grid-template-columns:1fr}.rg-obside{flex-direction:row;flex-wrap:wrap;border-right:0;border-bottom:1px solid var(--line)}.rg-obhelp{display:none}}'
  /* support modal */
  +'.rg-modal{position:fixed;inset:0;background:rgba(20,27,46,.45);display:none;align-items:center;justify-content:center;padding:16px;z-index:220}'
  +'.rg-modal.open{display:flex}'
  +'.rg-mcard{background:var(--card);border-radius:16px;box-shadow:0 20px 60px rgba(20,27,46,.3);width:540px;max-width:100%;overflow:hidden}'
  +'.rg-mh{font-size:18px;font-weight:800;padding:20px 24px 4px;display:flex;justify-content:space-between;align-items:center}'
  +'.rg-mx{border:0;background:transparent;font-size:22px;color:var(--ink-3);cursor:pointer;line-height:1}'
  +'.rg-mp{font-size:13px;color:var(--ink-2);padding:0 24px 8px;line-height:1.5}'
  +'.rg-mbody{display:grid;grid-template-columns:1fr 180px;gap:16px;padding:14px 24px 20px}'
  +'@media(max-width:540px){.rg-mbody{grid-template-columns:1fr}}'
  +'.rg-mlist{display:flex;flex-direction:column;gap:6px}'
  +'.rg-mlist button{display:flex;align-items:center;gap:11px;font:inherit;font-size:14px;font-weight:600;color:var(--ink);border:1px solid transparent;background:transparent;padding:12px;border-radius:10px;cursor:pointer}'
  +'.rg-mlist button:hover{background:var(--card-2)}.rg-mlist button.on{background:var(--good-bg)}'
  +'.rg-mlist .mi{width:22px;height:22px;border-radius:6px;display:grid;place-items:center;font-size:12px;color:#fff}'
  +'.rg-qr{display:grid;place-items:center;gap:8px}'
  +'.rg-qr .ph{width:150px;height:150px;border:1px solid var(--line);border-radius:10px;display:grid;place-items:center;color:var(--ink-3);font-size:11px;text-align:center;background:var(--card-2)}';
  var st=document.createElement('style');st.textContent=css;document.head.appendChild(st);

  var LOGO='<svg viewBox="0 0 44 44" aria-hidden="true"><path d="M4 4 L22 22 L4 40 Z" fill="#1a6cc0"/><path d="M18 4 L40 22 L18 40 Z" fill="#3f9be0"/></svg>';
  function logo(){return '<div class="rg-logo">'+LOGO+'<span class="rg-wm">Daily Grow</span></div>';}

  /* ---- экраны сценария регистрации ---- */
  function scrLogin(){return logo()
    +'<div class="rg-card">'
    +'<div class="rg-h">Вход в Daily Grow</div>'
    +'<input class="rg-inp fill" type="email" value="otchetimtera@gmail.com">'
    +'<div class="rg-pw" style="margin-top:12px"><input class="rg-inp" type="password" placeholder="Пароль*"><button class="rg-eye" data-eye>👁</button></div>'
    +'<div class="rg-links"><a data-step="1">Зарегистрироваться</a><a>Забыли пароль?</a></div>'
    +'<button class="rg-btn out">Войти</button>'
    +'<button class="rg-btn elama"><span class="ei">e</span>Войти через eLama</button>'
    +'</div>';}

  function scrRegister(){return logo()
    +'<div class="rg-card">'
    +'<div class="rg-h">Регистрация</div>'
    +'<label class="rg-l">Электронная почта</label>'
    +'<input class="rg-inp" type="email" placeholder="you@company.ru">'
    +'<div class="rg-hint">Почта — ваш логин. На неё придёт ссылка для активации аккаунта.</div>'
    +'<label class="rg-l">Телефон</label>'
    +'<div class="rg-prow"><button class="rg-code" type="button">+7 ▾</button><input class="rg-inp" type="tel" placeholder="000 000-00-00"></div>'
    +'<div class="rg-hint">Не звоним, телефон нужен для важных уведомлений и восстановления доступа.</div>'
    +'<label class="rg-l">Пароль</label>'
    +'<div class="rg-pw"><input class="rg-inp" type="password" placeholder="Минимум 8 символов"><button class="rg-eye" data-eye>👁</button></div>'
    +'<button class="rg-btn">Зарегистрироваться</button>'
    +'<div class="rg-chk"><input type="checkbox" checked><span>Соглашаюсь с <a>условиями использования</a>, <a>обработкой персональных данных</a> и <a>политикой конфиденциальности</a></span></div>'
    +'<div class="rg-chk"><input type="checkbox"><span>Согласен получать полезности и рекламные рассылки</span></div>'
    +'</div>'
    +'<p class="rg-foot">Уже есть аккаунт? <a data-step="0">Войти</a></p>';}

  function scrConfirm(){return logo()
    +'<div class="rg-confirm">'
    +'<div class="ch">Подтвердите почту, чтобы завершить регистрацию</div>'
    +'<p>Мы отправили письмо на <span class="em">dailygrowteam@yandex.ru</span>. Откройте его и перейдите по ссылке — так вы подтвердите адрес и активируете аккаунт.</p>'
    +'<p class="spam">Не пришло письмо? Проверьте папку «Спам» — или отправьте его ещё раз.</p>'
    +'<button class="rg-btn ghost" data-resend disabled>Отправить ещё раз можно через 24 сек</button>'
    +'</div>'
    +'<p class="rg-foot">Указали не ту почту? <a data-step="1">Выйти</a></p>';}

  function scrLetter(){return '<div class="rg-mailmeta"><span class="dg">DG</span><b style="color:var(--ink)">Daily Grow</b> &lt;noreply@daily-grow.com&gt; · Подтвердите почту — DailyGrow</div>'
    +'<div class="rg-letter">'
    +logo().replace('rg-logo','rg-logo" style="justify-content:flex-start;margin-left:0')
    +'<div class="lh">Подтвердите почту</div>'
    +'<p>Здравствуйте! Остался один шаг — подтвердите адрес, чтобы завершить создание аккаунта в DailyGrow.</p>'
    +'<a class="lbtn" data-step="5">Подтвердить почту</a>'
    +'<p style="margin-bottom:6px">Если кнопка не открывается — скопируйте ссылку в адресную строку браузера:</p>'
    +'<a class="lurl">https://app.daily-grow.com/verify-email/4093/28828498c8735fb0aa5ede1e653d033c33a85538?expires=1791658332&signature=cf68d0332504b2e66b8841d69beb84a11c8c29ed53a09edfde77c349f01a7c66</a>'
    +'<p style="margin-top:16px">Нужна помощь с настройкой? Мы на связи.</p>'
    +'<div class="lrow"><span class="ic" style="background:#efeaff">🟣</span><a class="lurl">Написать в поддержку MAX</a></div>'
    +'<div class="lrow"><span class="ic" style="background:#eaf4fb">✈️</span><a class="lurl">Написать в поддержку Telegram</a></div>'
    +'<div class="lrow"><span class="ic" style="background:var(--card-2)">📘</span><a class="lurl">Инструкции по настройке</a></div>'
    +'<hr><p class="fine">Ссылка действительна 60 минут.</p>'
    +'<p class="fine">Если вы не регистрировались в DailyGrow — просто проигнорируйте это письмо.</p>'
    +'</div>';}

  function scrOnboard(){
    var items=['Отзывы','Виджеты','Аналитика','Реклама','Настройки','Тариф и оплата','База знаний'];
    var steps=[
      ['Начните работать с отзывами','~ 10 минут','Подключите ваши площадки: Яндекс, 2ГИС, Google, ПроДокторов и другие.','Подключить площадки →',true,true],
      ['Подключите виджеты на сайт','~ 5 минут','Конверсия сайта растёт на 30% — клиенты первыми пишут в MAX и Telegram.','Получить код виджета',false,false],
      ['Подключите аналитику рекламы','~ 10 минут','Соберите все данные о рекламе и отзывах в одном отчёте.','Подключить рекламу',false,false],
      ['Пригласите команду','~ 3 минуты','Добавьте сотрудников и настройте права доступа.','Добавить сотрудника',false,false]
    ];
    return '<div class="rg-ob">'
     +'<aside class="rg-obside">'+logo().replace('margin:4px 0 22px','margin:6px 4px 10px').replace('justify-content:center','justify-content:flex-start')
       +'<nav class="rg-obnav">'+items.map(function(x){return '<button type="button">'+x+'</button>';}).join('')+'</nav>'
       +'<div class="rg-obhelp"><div class="ht">Нужна помощь?</div><div class="hb">Подключим, настроим и ответим на вопросы за 5 минут.</div><button type="button" data-support>Поддержка</button></div>'
     +'</aside>'
     +'<main class="rg-obmain">'
       +'<div class="rg-obtop"><span class="ic">▣</span><div class="rg-proj"><span>Новый проект</span><span>▾</span></div><div class="sp"></div><div class="usr"><b style="color:var(--ink-2)">dailygrowteam</b><br>Баланс: 0 ₽</div><span class="ic">💬</span><span class="ic">❔</span><span class="ic">🔔</span><span class="ic">⚙️</span><span class="ic">⎋</span></div>'
       +'<div class="rg-obhead"><div><div class="wt">Добро пожаловать в DailyGrow! 👋</div><div class="wd">Давайте настроим ваш аккаунт. Это займёт всего несколько минут, и вы начнёте получать отзывы и заявки.</div></div><button class="rg-skip">Пропустить настройку</button></div>'
       +'<div class="rg-obsteps">'+steps.map(function(s,i){return '<div class="rg-obstep'+(s[4]?' act':'')+'"><div class="rg-obnum">'+(i+1)+'</div><div class="rg-obc"><div class="st">'+(s[5]?'<b>'+s[0]+'</b>':s[0])+' <span class="rg-badge">'+s[1]+'</span></div><div class="sd">'+s[2]+'</div><button class="rg-obbtn">'+s[3]+'</button></div></div>';}).join('')+'</div>'
       +'<button class="rg-fab" data-support>✈</button>'
     +'</main>'
    +'</div>';}

  var STEPS=[
    {t:'Вход',             f:scrLogin,   w:false},
    {t:'Регистрация',      f:scrRegister,w:false},
    {t:'Подтверждение',    f:scrConfirm, w:false},
    {t:'Письмо',           f:scrLetter,  w:false},
    {t:'Кабинет · онбординг', f:scrOnboard, w:true}
  ];
  var cur=0, timer=null;

  /* DOM: сцена регистрации */
  var reg=document.createElement('div');reg.className='stage';reg.id='st-reg';
  reg.innerHTML='<div class="rg-wrap"><div class="rg-steps" id="rg-nav"></div><div id="rg-screen"></div></div>'
    +'<div class="rg-modal" id="rg-sup"><div class="rg-mcard"><div class="rg-mh">Напишите в нашу поддержку <button class="rg-mx" data-supclose>×</button></div><div class="rg-mp">Мы на связи и отвечаем быстро. Перейдите в чат по ссылке или QR-коду:</div><div class="rg-mbody"><div class="rg-mlist" id="rg-suplist"><button data-ch="max" class="on"><span class="mi" style="background:#7b61ff">M</span> MAX</button><button data-ch="tg"><span class="mi" style="background:#29a0e0">✈</span> Telegram</button><button data-ch="wa"><span class="mi" style="background:#25d366">✆</span> WhatsApp</button></div><div class="rg-qr"><a class="lurl" id="rg-suplink" style="font-size:11.5px;color:var(--brand-600);word-break:break-all;text-align:center"></a><div class="ph" id="rg-supqr">QR-код</div></div></div></div></div>';
  document.body.appendChild(reg);

  var SUP={max:'https://max.ru/dailygrow_support',tg:'https://t.me/dailygrow_bot',wa:'https://wa.me/79000000000'};

  function renderReg(){
    document.getElementById('rg-screen').innerHTML=STEPS[cur].f();
    var wrap=document.querySelector('#st-reg .rg-wrap');if(wrap)wrap.classList.toggle('wide',!!STEPS[cur].w);
    document.querySelectorAll('#rg-nav button').forEach(function(b,i){b.classList.toggle('on',i===cur);});
    if(timer){clearInterval(timer);timer=null;}
    var eye=document.querySelectorAll('#rg-screen [data-eye]');
    eye.forEach(function(e){e.onclick=function(){var p=e.previousElementSibling;p.type=p.type==='password'?'text':'password';e.style.opacity=p.type==='text'?'.85':'.45';};});
    var rs=document.querySelector('#rg-screen [data-resend]');
    if(rs){var left=24;var tick=function(){if(left<=0){clearInterval(timer);timer=null;rs.classList.remove('ghost');rs.disabled=false;rs.textContent='Отправить письмо ещё раз';}else{rs.textContent='Отправить ещё раз можно через '+left+' сек';left--;}};tick();timer=setInterval(tick,1000);rs.onclick=function(){if(!rs.disabled){left=24;rs.classList.add('ghost');rs.disabled=true;clearInterval(timer);timer=setInterval(tick,1000);tick();}};}
    document.querySelectorAll('#rg-screen [data-support]').forEach(function(b){b.onclick=openSup;});
  }
  function openSup(){document.getElementById('rg-sup').classList.add('open');selCh('max');}
  function selCh(ch){document.querySelectorAll('#rg-suplist button').forEach(function(b){b.classList.toggle('on',b.dataset.ch===ch);});var l=document.getElementById('rg-suplink');l.textContent=SUP[ch];document.getElementById('rg-supqr').textContent='QR → '+ch.toUpperCase();}
  reg.addEventListener('click',function(e){
    var s=e.target.closest('[data-step]');if(s){cur=+s.getAttribute('data-step');renderReg();return;}
    var c=e.target.closest('#rg-suplist button');if(c){selCh(c.dataset.ch);return;}
    if(e.target.closest('[data-supclose]')||e.target.id==='rg-sup'){document.getElementById('rg-sup').classList.remove('open');}
  });

  var nav=document.getElementById('rg-nav');
  nav.innerHTML=STEPS.map(function(s,i){return '<button data-goto="'+i+'">'+(i+1)+'. '+s.t+'</button>';}).join('');
  nav.addEventListener('click',function(e){var b=e.target.closest('[data-goto]');if(b){cur=+b.getAttribute('data-goto');renderReg();}});

  /* ---- переключатель сценариев ---- */
  var SCEN=[['app','Кабинет'],['reg','Регистрация'],['pay','Оплата'],['b24','Диалоги Б24']];
  var bar=document.createElement('div');bar.className='scenbar';
  bar.innerHTML='<span class="sb-lbl">Сценарий</span>'+SCEN.map(function(s){return '<button data-scen="'+s[0]+'">'+s[1]+'</button>';}).join('');
  document.body.appendChild(bar);

  function showScen(id){
    document.getElementById('st-auth').classList.remove('on');
    document.getElementById('st-app').classList.toggle('on',id==='app');
    reg.classList.toggle('on',id==='reg');
    var b24=document.getElementById('st-b24');if(b24)b24.classList.toggle('on',id==='b24');
    document.querySelectorAll('.scenbar [data-scen]').forEach(function(b){b.classList.toggle('on',b.getAttribute('data-scen')===id);});
    if(id==='reg'){cur=0;renderReg();}
    if(id==='b24'&&window.goB24Default){goB24Default();}
    if(id==='pay'){alert('Сценарий «Оплата» — в разработке. Добавим следующим.');return;}
    window.scrollTo({top:0});
  }
  bar.addEventListener('click',function(e){var b=e.target.closest('[data-scen]');if(b)showScen(b.getAttribute('data-scen'));});

  /* по умолчанию — Кабинет (дашборд) */
  showScen('app');
  var dash=document.querySelector('.snav[data-p="dash"]');if(dash&&window.go){go('dash',dash);}
})();
</script>
