
/* ══════════════════════════════════════════════════════════════════
   Imtera — Главная · Flexbe scripts
   ══════════════════════════════════════════════════════════════════ */

// ── Suppress non-critical Flexbe platform errors ──────────────────────────
window.addEventListener('error', function(e) {
  var msg = e.message || '';
  if (msg.indexOf("Cannot read properties of null (reading 'params')") > -1) {
    e.preventDefault(); return true;
  }
}, true);

// ── YANDEX METRIKA GOALS ──────────────────────────────────────────────────
function ymGoal(goalName, callback) {
  var attempts = 0;
  function tryGoal() {
    attempts++;
    try {
      if (typeof ym === 'function') {
        ym(23455888, 'reachGoal', goalName, {}, callback || function(){});
        return;
      }
    } catch(e) {}
    if (attempts < 20) { setTimeout(tryGoal, 500); }
    else if (callback) { callback(); }
  }
  tryGoal();
}
setTimeout(function() { ymGoal('page_30sec'); }, 30000);

// ── АНТИСПАМ: невидимая SmartCaptcha + отправка лида через бэкенд ──────────
var IM_LEAD_ENDPOINT = 'https://app.imtera.ru/api/contact_lead.php';
var IM_B24_WEBHOOK   = 'https://imtera.bitrix24.ru/rest/1/msjhrpsy3n1vjlt2/crm.lead.add.json';

// Выполнить невидимую капчу для контейнера containerId, отдать токен в onToken.
// Если капча не загрузилась/не ответила за 6 сек — отдаём пустой токен (бэкенд fail-open).
function imCaptchaExec(containerId, onToken) {
  var done = false;
  function finish(tok) { if (done) return; done = true; onToken(tok || ''); }
  try {
    var el = document.getElementById(containerId);
    if (!window.smartCaptcha || !el || !window.IM_CAPTCHA_SITEKEY) { finish(''); return; }
    el._imOnToken = finish;
    if (el._imWid === undefined) {
      el._imWid = window.smartCaptcha.render(el, {
        sitekey: window.IM_CAPTCHA_SITEKEY,
        invisible: true,
        hideShield: true,
        callback: function(token) { if (el._imOnToken) el._imOnToken(token); }
      });
    } else {
      window.smartCaptcha.reset(el._imWid);
    }
    window.smartCaptcha.execute(el._imWid);
    setTimeout(function() { finish(''); }, 6000); // страховка от зависания
  } catch (e) { finish(''); }
}

function imGetUtm() {
  var out = {};
  try {
    var q = new URLSearchParams(window.location.search);
    ['utm_source','utm_medium','utm_campaign','utm_content','utm_term'].forEach(function(k) {
      var v = q.get(k); if (v) out[k] = v;
    });
  } catch (e) {}
  return out;
}

// Отправка лида: сначала наш бэкенд (серверная проверка капчи), при ошибке
// настройки/сервера — фолбэк на прямой вебхук Б24, чтобы заявка не потерялась.
// Бот с проваленной капчей получит от бэкенда ok:true и в фолбэк НЕ уйдёт.
function imSendLead(data, onDone) {
  var fired = false;
  function once() { if (fired) return; fired = true; onDone(); }

  function fallbackDirect() {
    var fields = {
      TITLE: 'imtera.ru - заявка - ' + (data.name || 'без имени'),
      NAME: data.name,
      PHONE: [{ VALUE: data.phone, VALUE_TYPE: 'WORK' }],
      SOURCE_ID: 'WEB',
      ASSIGNED_BY_ID: 621,
      COMMENTS: data.comment || '',
      UF_CRM_1775922629521: window.location.href
    };
    var utm = data.utm || {};
    fields.UF_CRM_1724340450 = utm.utm_source || '';
    fields.UF_CRM_1724340474 = utm.utm_medium || '';
    fields.UF_CRM_1724340512 = utm.utm_campaign || '';
    fields.UF_CRM_1724340535 = utm.utm_content || '';
    fields.UF_CRM_1724340563 = utm.utm_term || '';
    fetch(IM_B24_WEBHOOK, {
      method: 'POST', headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ fields: fields })
    }).then(once).catch(once);
  }

  imCaptchaExec(data.captchaContainer || 'im-captcha', function(token) {
    var payload = {
      name: data.name, phone: data.phone, comment: data.comment || '',
      site: data.site || '', utm: data.utm || {}, cap: token,
      hp: data.hp || ''
    };
    fetch(IM_LEAD_ENDPOINT, {
      method: 'POST', headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(payload)
    })
      .then(function(r) { return r.json().catch(function() { return { ok: false }; }); })
      .then(function(j) {
        if (j && j.ok) { once(); }       // лид создан (или бот тихо отсеян)
        else { fallbackDirect(); }       // ошибка настройки/сервера — не теряем заявку
      })
      .catch(function() { fallbackDirect(); });
  });
}

// ── PHONE MASK ───────────────────────────────────────────────────────────
function phoneMask(input) {
  var raw = input.value.replace(/\D/g, '');
  if (!raw) { input.value = ''; return; }
  if (raw[0] === '7' || raw[0] === '8') raw = raw.slice(1);
  raw = raw.slice(0, 10);
  if (!raw) { input.value = '+7'; return; }
  var out = '+7';
  if (raw.length > 0) out += ' (' + raw.slice(0,3);
  if (raw.length >= 3) out += ') ' + raw.slice(3,6);
  if (raw.length >= 6) out += '-' + raw.slice(6,8);
  if (raw.length >= 8) out += '-' + raw.slice(8,10);
  input.value = out;
}

function phoneKeyDown(e) {
  if (e.key !== 'Backspace') return;
  var input = e.target;
  var pos = input.selectionStart;
  var val = input.value;
  if (pos <= 3) { e.preventDefault(); input.value = '+7'; return; }
  if (pos > 0 && /[\s()\-]/.test(val[pos - 1])) {
    e.preventDefault();
    var i = pos - 1;
    while (i > 0 && /[\s()\-]/.test(val[i])) i--;
    if (i >= 0 && /\d/.test(val[i])) {
      var newVal = val.slice(0, i) + val.slice(i + 1);
      var raw = newVal.replace(/\D/g, '');
      if (raw[0] === '7' || raw[0] === '8') raw = raw.slice(1);
      raw = raw.slice(0, 10);
      if (!raw) { input.value = ''; return; }
      var out = '+7';
      if (raw.length > 0) out += ' (' + raw.slice(0,3);
      if (raw.length >= 3) out += ') ' + raw.slice(3,6);
      if (raw.length >= 6) out += '-' + raw.slice(6,8);
      if (raw.length >= 8) out += '-' + raw.slice(8,10);
      input.value = out;
      var newPos = Math.max(3, i);
      input.setSelectionRange(newPos, newPos);
    }
  }
}

// ── TYPING UTILITY ────────────────────────────────────────────────────────
function imTypeText(el, text, speed, cb) {
  if (!el) { if (cb) cb(); return; }
  var i = 0;
  el.textContent = '';
  var t = setInterval(function() {
    if (i < text.length) { el.textContent += text[i++]; }
    else { clearInterval(t); if (cb) setTimeout(cb, 500); }
  }, speed || 28);
}

// ══════════════════════════════════════════════════════════════════════════
// MODAL
// ══════════════════════════════════════════════════════════════════════════
function openFormModal() {
  var m = document.getElementById('im-modal');
  if (!m) return;
  ymGoal('form_open');
  m.style.display = 'flex';
  requestAnimationFrame(function() {
    m.style.transition = 'opacity .3s';
    m.style.opacity = '1';
  });
}

function closeFormModal() {
  var m = document.getElementById('im-modal');
  if (!m) return;
  m.style.opacity = '0';
  setTimeout(function() {
    m.style.display = 'none';
    m.style.transition = '';
    var fields = ['im-name','im-phone','im-site','im-task'];
    for (var i = 0; i < fields.length; i++) {
      var f = document.getElementById(fields[i]);
      if (f) f.value = '';
    }
    var agree = document.getElementById('im-agree');
    var btn = document.getElementById('im-submit-btn');
    if (agree) agree.checked = false;
    if (btn) { btn.textContent = 'Отправить заявку'; btn.disabled = false; }
  }, 300);
}

function submitForm() {
  var name = (document.getElementById('im-name') || {value:''}).value.trim();
  var phone = (document.getElementById('im-phone') || {value:''}).value.trim();
  var site = (document.getElementById('im-site') || {value:''}).value.trim();
  var task = (document.getElementById('im-task') || {value:''}).value.trim();
  var agree = (document.getElementById('im-agree') || {checked:false}).checked;
  if (!name) { var ni = document.getElementById('im-name'); if (ni) ni.focus(); return; }
  if (!phone) { var pi = document.getElementById('im-phone'); if (pi) pi.focus(); return; }
  if (!agree) { alert('Пожалуйста, примите политику конфиденциальности'); return; }

  var hp = (document.getElementById('im-hp') || {value:''}).value;

  var btn = document.getElementById('im-submit-btn');
  if (btn) { btn.textContent = 'Отправляем...'; btn.disabled = true; }

  imSendLead({
    name: name,
    phone: phone,
    site: site,
    comment: 'Сайт: ' + (site || 'не указан') + '\nЗадача: ' + (task || 'не указана'),
    utm: imGetUtm(),
    hp: hp,
    captchaContainer: 'im-captcha'
  }, showSuccess);
}

function showSuccess() {
  ymGoal('form_submit');
  if (window.avitoGoal) avitoGoal('lead_form_submit');
  var box = document.querySelector('#im-modal > div');
  if (!box) return;
  box.innerHTML = '<div style="text-align:center;padding:20px 0">' +
    '<div style="font-size:48px;margin-bottom:16px">✅</div>' +
    '<div style="font-size:20px;font-weight:800;color:#0f172a;margin-bottom:10px">Заявка принята!</div>' +
    '<p style="font-size:14px;color:#64748b;line-height:1.6;margin-bottom:24px">Свяжемся в ближайшее время.</p>' +
    '<button id="im-success-close" type="button" style="padding:12px 32px;background:#3b74ff;color:#fff;border:none;border-radius:10px;font-family:Geologica,sans-serif;font-size:14px;font-weight:700;cursor:pointer">Закрыть</button>' +
    '</div>';
  setTimeout(function() {
    var closeBtn = document.getElementById('im-success-close');
    if (closeBtn) closeBtn.addEventListener('click', closeFormModal);
  }, 50);
}

// ── HERO FORM (inline, not modal) ─────────────────────────────────────────
function submitHeroForm() {
  var name = (document.getElementById('hf-name') || {value:''}).value.trim();
  var phone = (document.getElementById('hf-phone') || {value:''}).value.trim();
  var agree = (document.getElementById('hf-agree') || {checked:false}).checked;
  if (!name) { var ni = document.getElementById('hf-name'); if (ni) ni.focus(); return; }
  if (!phone) { var pi = document.getElementById('hf-phone'); if (pi) pi.focus(); return; }
  if (!agree) { alert('Пожалуйста, примите политику конфиденциальности'); return; }

  var site = (document.getElementById('hf-site') || {value:''}).value.trim();
  var hp = (document.getElementById('hf-hp') || {value:''}).value;

  imSendLead({
    name: name,
    phone: phone,
    site: site,
    comment: 'Бесплатный аудит. Сайт: ' + (site || 'не указан'),
    utm: imGetUtm(),
    hp: hp,
    captchaContainer: 'hf-captcha'
  }, function() {
    ymGoal('form_submit');
    if (window.avitoGoal) avitoGoal('lead_form_submit');
    var box = document.getElementById('hero-form-box');
    if (box) box.innerHTML = '<div style="text-align:center;padding:40px 20px">' +
      '<div style="font-size:48px;margin-bottom:14px">✅</div>' +
      '<div style="font-size:18px;font-weight:800;color:#0f172a;margin-bottom:8px">Заявка отправлена!</div>' +
      '<div style="font-size:14px;color:#64748b">Свяжемся в ближайшее время.</div></div>';
  });
}

// ── FAQ TOGGLE ────────────────────────────────────────────────────────────
function imToggleFaq(btn) {
  var item = btn.parentElement;
  var isOpen = item.classList.contains('open');
  var openItems = document.querySelectorAll('.faq-item.open');
  for (var i = 0; i < openItems.length; i++) openItems[i].classList.remove('open');
  if (!isOpen) item.classList.add('open');
}

// ══════════════════════════════════════════════════════════════════════════
// INTERACTIVE DEMO — process showcase
// ══════════════════════════════════════════════════════════════════════════
var imState = {
  tab: 0,
  p0Step: 0, p0Timer: null,
  p1Step: 0, p1Timer: null,
  p2Step: 0, p2Timer: null
};

function imClearTimers() {
  clearTimeout(imState.p0Timer);
  clearTimeout(imState.p1Timer);
  clearTimeout(imState.p2Timer);
}

function imShowTab(idx) {
  idx = parseInt(idx, 10) || 0;
  imClearTimers();
  imState.tab = idx;
  for (var i = 0; i < 3; i++) {
    var tab = document.getElementById('dtab-' + i);
    var panel = document.getElementById('dpanel-' + i);
    if (tab) {
      if (i === idx) tab.classList.add('active');
      else tab.classList.remove('active');
    }
    if (panel) panel.style.display = (i === idx) ? 'block' : 'none';
  }
  if (idx === 0) imStartP0();
  else if (idx === 1) imStartP1();
  else if (idx === 2) imStartP2();
}

// ── PANEL 0: Разработка сайта ─────────────────────────────────────────────
var IM_P0_STEPS = [
  { title:'Бриф и прототип', desc:'Собираем требования → рисуем прототип → согласуем структуру', icon:'📋',
    detail:'Готов интерактивный прототип сайта на 12 страниц. Структура каталога: 3 уровня. Интеграция с 1С — учтена.' },
  { title:'Дизайн и вёрстка', desc:'Утверждаем дизайн → верстаем адаптив → подключаем CMS', icon:'🎨',
    detail:'Дизайн главной и каталога утверждён. Адаптив: 3 брейкпоинта. PageSpeed: 92/100 на мобильных.' },
  { title:'Интеграции и запуск', desc:'1С + CRM + аналитика → тестируем → запускаем', icon:'🚀',
    detail:'Подключены: 1С-Битрикс, Битрикс24, Яндекс Метрика с целями, обратный звонок. Сертификат SSL установлен.' }
];

function imStartP0() {
  clearTimeout(imState.p0Timer);
  imState.p0Step = 0;
  imRenderP0(0);
}

function imRenderP0(step) {
  clearTimeout(imState.p0Timer);
  var s = IM_P0_STEPS[step];

  for (var j = 0; j < 3; j++) {
    var d = document.getElementById('p0dot-' + j);
    if (d) d.style.background = (j === step) ? '#2563EB' : '#e2e8f0';
  }

  var header = document.getElementById('p0-step-title');
  if (header) header.textContent = s.title;

  var desc = document.getElementById('p0-step-desc');
  if (desc) desc.textContent = s.desc;

  var iconEl = document.getElementById('p0-step-icon');
  if (iconEl) iconEl.textContent = s.icon;

  var detail = document.getElementById('p0-detail');
  if (detail) detail.textContent = '';

  var scan = document.getElementById('p0-scan');
  if (scan) {
    scan.style.display = 'block';
    scan.querySelector('div > div').style.animation = 'none';
    setTimeout(function() {
      var bar = scan.querySelector('div > div');
      if (bar) bar.style.animation = 'ai-scan 1.5s ease forwards';
    }, 50);
  }

  imState.p0Timer = setTimeout(function() {
    if (scan) scan.style.display = 'none';
    imTypeText(document.getElementById('p0-detail'), s.detail, 22, function() {
      imState.p0Timer = setTimeout(function() {
        imState.p0Step = (step + 1) % 3;
        imRenderP0(imState.p0Step);
      }, 3000);
    });
  }, 1500);
}

// ── PANEL 1: Реклама ──────────────────────────────────────────────────────
var IM_P1_CHANNELS = [
  { name:'Яндекс Директ', spend:'85 000 ₽', leads:'47', cpl:'1 809 ₽', conv:'3.2%', trend:'▲ +12%', trendColor:'#16a34a',
    insight:'Лучшая кампания: «Строительные материалы Москва». CTR 8.4%, конверсия 4.1%. Рекомендация: увеличить бюджет на 20%.' },
  { name:'ВКонтакте', spend:'42 000 ₽', leads:'23', cpl:'1 826 ₽', conv:'2.1%', trend:'▲ +8%', trendColor:'#16a34a',
    insight:'Ретаргетинг даёт 60% лидов при 30% бюджета. Look-alike аудитория строителей — CPL 1 200 ₽. Масштабируем.' },
  { name:'Авито', spend:'15 000 ₽', leads:'19', cpl:'789 ₽', conv:'5.7%', trend:'▲ +24%', trendColor:'#16a34a',
    insight:'Самый низкий CPL в миксе. Объявления с видео — конверсия x2. Добавляем 5 новых категорий товаров.' }
];

function imStartP1() {
  clearTimeout(imState.p1Timer);
  imState.p1Step = 0;
  imRenderP1(0);
}

function imRenderP1(idx) {
  clearTimeout(imState.p1Timer);
  var c = IM_P1_CHANNELS[idx];

  for (var i = 0; i < 3; i++) {
    var row = document.getElementById('p1row-' + i);
    if (row) row.style.background = (i === idx) ? '#eff6ff' : 'transparent';
  }

  function sv(id, v, col) {
    var e = document.getElementById(id);
    if (!e) return;
    e.textContent = v;
    if (col) e.style.color = col;
  }

  sv('p1-ch-name', c.name);
  sv('p1-spend', c.spend);
  sv('p1-leads', c.leads);
  sv('p1-cpl', c.cpl);
  sv('p1-conv', c.conv);
  sv('p1-trend', c.trend, c.trendColor);

  var ins = document.getElementById('p1-insight');
  if (ins) {
    ins.textContent = '';
    imTypeText(ins, c.insight, 20, function() {
      imState.p1Timer = setTimeout(function() {
        imState.p1Step = (idx + 1) % 3;
        imRenderP1(imState.p1Step);
      }, 3000);
    });
  }
}

// ── PANEL 2: Техподдержка ─────────────────────────────────────────────────
var IM_P2_TICKETS = [
  { id:'#1247', title:'Не работает форма обратной связи', priority:'Срочно', prColor:'#dc2626', prBg:'#fef2f2',
    status:'Решено', stColor:'#16a34a', stBg:'#f0fdf4', time:'42 мин',
    reply:'Обнаружен конфликт JS после обновления модуля. Исправлено, тесты пройдены — форма работает корректно.' },
  { id:'#1248', title:'Добавить раздел «Вакансии» на сайт', priority:'Обычный', prColor:'#2563EB', prBg:'#eff6ff',
    status:'В работе', stColor:'#d97706', stBg:'#fffbeb', time:'—',
    reply:'Структура раздела согласована. Вёрстка готова, осталось наполнение — ждём тексты от вас.' },
  { id:'#1249', title:'Обновить цены в каталоге из 1С', priority:'Обычный', prColor:'#2563EB', prBg:'#eff6ff',
    status:'Решено', stColor:'#16a34a', stBg:'#f0fdf4', time:'15 мин',
    reply:'Синхронизация 1С восстановлена. Проблема была в устаревшем токене авторизации. Обновлено 1 247 позиций.' }
];

function imStartP2() {
  clearTimeout(imState.p2Timer);
  imState.p2Step = 0;
  imRenderP2(0);
}

function imRenderP2(idx) {
  clearTimeout(imState.p2Timer);
  var t = IM_P2_TICKETS[idx];

  for (var i = 0; i < 3; i++) {
    var row = document.getElementById('p2row-' + i);
    if (row) row.style.background = (i === idx) ? '#eff6ff' : 'transparent';
  }

  var titleEl = document.getElementById('p2-title');
  var idEl = document.getElementById('p2-id');
  var prEl = document.getElementById('p2-priority');
  var stEl = document.getElementById('p2-status');
  var tmEl = document.getElementById('p2-time');
  var rpEl = document.getElementById('p2-reply');

  if (titleEl) titleEl.textContent = t.title;
  if (idEl) idEl.textContent = t.id;
  if (prEl) { prEl.textContent = t.priority; prEl.style.color = t.prColor; prEl.style.background = t.prBg; }
  if (stEl) { stEl.textContent = t.status; stEl.style.color = t.stColor; stEl.style.background = t.stBg; }
  if (tmEl) tmEl.textContent = t.time;

  if (rpEl) {
    rpEl.textContent = '';
    imTypeText(rpEl, t.reply, 20, function() {
      imState.p2Timer = setTimeout(function() {
        imState.p2Step = (idx + 1) % 3;
        imRenderP2(imState.p2Step);
      }, 3500);
    });
  }
}

// ══════════════════════════════════════════════════════════════════════════
// FLEXBE ANCHOR FIX
// ══════════════════════════════════════════════════════════════════════════
document.addEventListener('click', function(e) {
  var a = e.target.closest ? e.target.closest('a[href^="#"]') : null;
  if (!a) return;
  var id = a.getAttribute('href').slice(1);
  if (!id) return;
  var target = document.getElementById(id);
  if (!target) return;
  e.preventDefault();
  e.stopImmediatePropagation();
  target.scrollIntoView({ behavior: 'smooth', block: 'start' });
}, true);

// ── LINK_OPEN: Метрика goal on registration clicks ───────────────────────
document.addEventListener('click', function(e) {
  var el = e.target.closest('a, button');
  if (!el) return;
  var href    = el.getAttribute('href')    || '';
  var onclick = el.getAttribute('onclick') || '';
  var isRegister = href.indexOf('app.daily-grow.com/register') !== -1
                || onclick.indexOf('app.daily-grow.com/register') !== -1;
  if (isRegister) { ymGoal('link_open'); }
});

// ══════════════════════════════════════════════════════════════════════════
// ALL EVENT BINDINGS via window.load
// ══════════════════════════════════════════════════════════════════════════
window.addEventListener('load', function() {

  function bind(id, evt, fn) {
    var el = document.getElementById(id);
    if (el) el.addEventListener(evt, fn);
  }

  // ── MODAL open buttons ──
  var modalBtns = ['nav-cta-btn','hero-cta-btn','cta-main-btn'];
  for (var i = 0; i < modalBtns.length; i++) {
    bind(modalBtns[i], 'click', openFormModal);
  }

  // ── MODAL close / submit ──
  bind('im-close-btn', 'click', closeFormModal);
  bind('im-submit-btn', 'click', submitForm);
  bind('im-phone', 'input', function() { phoneMask(this); });
  bind('im-phone', 'keydown', function(e) { phoneKeyDown(e); });
  // Модалку закрываем только по крестику (клик по фону и Escape не закрывают).

  // ── HERO FORM ──
  bind('hf-phone', 'input', function() { phoneMask(this); });
  bind('hf-phone', 'keydown', function(e) { phoneKeyDown(e); });
  bind('hf-submit', 'click', submitHeroForm);

  // ── CLICK DELEGATION — demo tabs ──
  document.addEventListener('click', function(e) {
    if (!e.target) return;
    if (e.target.id === 'im-success-close') { closeFormModal(); return; }

    var node = e.target;
    for (var d = 0; d < 6 && node && node.tagName !== 'BODY'; d++) {
      if (node.getAttribute) {
        var tab = node.getAttribute('data-tab');
        if (tab !== null && tab !== undefined) { imShowTab(tab); return; }
        var p1r = node.getAttribute('data-p1');
        if (p1r !== null) { imRenderP1(parseInt(p1r, 10)); return; }
        var p2r = node.getAttribute('data-p2');
        if (p2r !== null) { imRenderP2(parseInt(p2r, 10)); return; }
      }
      node = node.parentNode;
    }
  });

  // ── SCROLL REVEAL ──
  document.body.classList.add('js-ready');
  var revEls = document.querySelectorAll('.reveal');
  for (var ri = 0; ri < revEls.length; ri++) {
    new IntersectionObserver(function(entries) {
      entries.forEach(function(e) { if (e.isIntersecting) e.target.classList.add('visible'); });
    }, { threshold: 0.08 }).observe(revEls[ri]);
  }
  setTimeout(function() {
    var hidden = document.querySelectorAll('.reveal:not(.visible)');
    for (var hi = 0; hi < hidden.length; hi++) {
      var rect = hidden[hi].getBoundingClientRect();
      if (rect.top < window.innerHeight) hidden[hi].classList.add('visible');
    }
  }, 300);

  // ── NAV SCROLL CLASS ──
  window.addEventListener('scroll', function() {
    var nav = document.querySelector('nav');
    if (nav) {
      if (window.scrollY > 20) nav.classList.add('scrolled');
      else nav.classList.remove('scrolled');
    }
  }, { passive: true });

  // ── DEMO INIT ──
  imShowTab(0);
});

// ══════════════════════════════════════════════════════════════════════════
// ПЕРЕКЛЮЧАТЕЛЬ ТЕМЫ (тёмная по умолчанию, выбор хранится в localStorage)
// ══════════════════════════════════════════════════════════════════════════
function imSetTheme(theme) {
  var root = document.documentElement;
  if (theme === 'light') root.setAttribute('data-theme', 'light');
  else root.removeAttribute('data-theme'); // отсутствие атрибута = тёмная
  try { localStorage.setItem('imtera-theme', theme); } catch (e) {}
}
function imToggleTheme() {
  var isLight = document.documentElement.getAttribute('data-theme') === 'light';
  imSetTheme(isLight ? 'dark' : 'light');
}
// Переключатель темы убран — сайт всегда в светлой теме.

// ══════════════════════════════════════════════════════════════════════════
// Global exports
// ══════════════════════════════════════════════════════════════════════════
window.imSetTheme       = imSetTheme;
window.imToggleTheme    = imToggleTheme;
window.openFormModal    = openFormModal;
window.closeFormModal   = closeFormModal;
window.submitForm       = submitForm;
window.submitHeroForm   = submitHeroForm;
window.phoneMask        = phoneMask;
window.phoneKeyDown     = phoneKeyDown;
window.imToggleFaq      = imToggleFaq;
window.imShowTab        = imShowTab;

// ══════════════════════════════════════════════════════════════════════════
// HERO: слово в заголовке — случайное при каждом обновлении страницы
// ══════════════════════════════════════════════════════════════════════════
(function () {
  var el = document.getElementById('hero-word');
  if (!el) return;
  var words = ['результат', 'прибыль', 'продажи', 'заявки', 'рост', 'трафик'];
  el.textContent = words[Math.floor(Math.random() * words.length)];
})();

// ══════════════════════════════════════════════════════════════════════════
// HERO: демо «старый сайт → AI пишет код → новый сайт + заявки»
// ══════════════════════════════════════════════════════════════════════════
(function () {
  var ph = document.getElementById('hero-demo');
  if (!ph) return;
  var code = document.getElementById('code-body');
  var toast = document.getElementById('demo-toast');
  var countEl = document.getElementById('leads-count');
  var reduce = matchMedia('(prefers-reduced-motion:reduce)').matches;
  var codeLines = [
    'const site = rebuild({',
    "  stack: 'Astro + AI',",
    "  speed: '0.6s',",
    '  seo: true,',
    '  leads: x3',
    '});'
  ];
  var timers = [];
  function after(ms, fn) { timers.push(setTimeout(fn, ms)); }

  function typeCode(lines) {
    code.textContent = '';
    var li = 0, ci = 0;
    (function t() {
      if (li >= lines.length) return;
      var ln = lines[li];
      code.textContent += ln.charAt(ci); ci++;
      if (ci > ln.length) { code.textContent += '\n'; li++; ci = 0; timers.push(setTimeout(t, 110)); }
      else timers.push(setTimeout(t, 20 + Math.random() * 32));
    })();
  }
  function countTo(n, ms) {
    var start = performance.now();
    (function f(now) {
      var p = Math.min(1, (now - start) / ms);
      countEl.textContent = Math.round(n * (1 - Math.pow(1 - p, 3)));
      if (p < 1) requestAnimationFrame(f);
    })(start);
  }
  function reset() {
    timers.forEach(clearTimeout); timers = [];
    ph.className = 'phone';
    code.textContent = '';
    toast.classList.remove('show');
    countEl.textContent = '0';
  }
  function run() {
    reset();
    after(1400, function () { ph.classList.add('state-ai'); });                 // нейросети подключаются
    after(2100, function () { ph.classList.add('state-code'); typeCode(codeLines); }); // AI пишет код
    after(5000, function () { ph.classList.remove('state-code'); });            // код исчезает
    after(5400, function () { ph.classList.add('state-new'); });                // новый сайт появляется
    after(5900, function () { countTo(48, 1200); });                            // заявки растут
    after(6300, function () { toast.classList.add('show'); });                  // тост
    after(9900, run);                                                           // цикл
  }

  if (reduce) { ph.classList.add('state-ai', 'state-new'); countEl.textContent = '48'; return; }

  var started = false;
  var io = new IntersectionObserver(function (entries) {
    entries.forEach(function (e) {
      if (e.isIntersecting && !started) { started = true; run(); io.disconnect(); }
    });
  }, { threshold: 0.3 });
  io.observe(ph);
})();
