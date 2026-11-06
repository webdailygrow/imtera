
/* ══════════════════════════════════════════════════════════════════
   DailyGrow — Управление отзывами · Flexbe scripts
   Pattern mirrors reviews_scripts.js from the example to avoid
   Flexbe compatibility issues.
   ══════════════════════════════════════════════════════════════════ */

// ── GLOBAL EMAIL OPEN ─────────────────────────────────────────────────────
function openMail() {
  window.location.href = 'mailto:hello' + '@' + 'dailygrow.ru';
}

// ── Suppress non-critical Flexbe platform errors ──────────────────────────
window.addEventListener('error', function(e) {
  var msg = e.message || '';
  if (msg.indexOf("Cannot read properties of null (reading 'params')") > -1) {
    e.preventDefault(); return true;
  }
}, true);
// ── YANDEX METRIKA GOALS ──────────────────────────────────────────────────
// NOTE: Do NOT define a dummy ym() here — it would prevent the real
// Yandex Metrika counter from initializing via its own loader.
function ymGoal(goalName, callback) {
  var attempts = 0;
  function tryGoal() {
    attempts++;
    try {
      if (typeof ym === 'function') {
        ym(87284012, 'reachGoal', goalName, {}, callback || function(){});
        return;
      }
    } catch(e) { /* Metrika not loaded yet */ }
    if (attempts < 20) { setTimeout(tryGoal, 500); }
    else if (callback) { callback(); }
  }
  tryGoal();
}
setTimeout(function() { ymGoal('page_30sec'); }, 30000);

// ── UTILS ─────────────────────────────────────────────────────────────────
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
  // Don't delete the +7 prefix
  if (pos <= 3) { e.preventDefault(); input.value = '+7'; return; }
  // If char before cursor is a formatting character (space, dash, paren),
  // skip past it and delete the preceding digit instead
  if (pos > 0 && /[\s()\-]/.test(val[pos - 1])) {
    e.preventDefault();
    // Scan backwards past all formatting chars to find the digit
    var i = pos - 1;
    while (i > 0 && /[\s()\-]/.test(val[i])) i--;
    // Delete that digit and reformat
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
      // Place cursor at the position of the deleted digit
      var newPos = Math.max(3, i);
      input.setSelectionRange(newPos, newPos);
    }
  }
}

// ── TYPING UTILITY ────────────────────────────────────────────────────────
function rvTypeText(el, text, speed, cb) {
  if (!el) { if (cb) cb(); return; }
  var i = 0;
  el.textContent = '';
  var t = setInterval(function() {
    if (i < text.length) { el.textContent += text[i++]; }
    else { clearInterval(t); if (cb) setTimeout(cb, 500); }
  }, speed || 28);
}

// ══════════════════════════════════════════════════════════════════════════
// MODAL — exact pattern from dailygrow.ru/bitrix24_max/
// ══════════════════════════════════════════════════════════════════════════
function openSignupModal() {
  var m = document.getElementById('signup-modal');
  if (!m) return;
  ymGoal('form_open');
  m.style.display = 'flex';
  requestAnimationFrame(function() {
    m.style.transition = 'opacity .3s';
    m.style.opacity = '1';
  });
}

function closeSignupModal() {
  var m = document.getElementById('signup-modal');
  if (!m) return;
  m.style.opacity = '0';
  setTimeout(function() {
    m.style.display = 'none';
    m.style.transition = '';
    var name  = document.getElementById('su-name');
    var phone = document.getElementById('su-phone');
    var agree = document.getElementById('su-agree');
    var btn   = document.getElementById('su-submit-btn');
    if (name)  name.value = '';
    if (phone) phone.value = '';
    var emailInp = document.getElementById('su-email');
    if (emailInp) emailInp.value = '';
    if (agree) agree.checked = false;
    if (btn)   { btn.textContent = 'Отправить заявку'; btn.disabled = false; }
  }, 300);
}

function submitSignup() {
  var name  = (document.getElementById('su-name')  || {value:''}).value.trim();
  var phone = (document.getElementById('su-phone') || {value:''}).value.trim();
  var email = (document.getElementById('su-email') || {value:''}).value.trim();
  var agree = (document.getElementById('su-agree') || {checked:false}).checked;
  if (!name)  { var ni = document.getElementById('su-name');  if (ni) ni.focus(); return; }
  if (!phone) { var pi = document.getElementById('su-phone'); if (pi) pi.focus(); return; }
  if (!email || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) { var ei = document.getElementById('su-email'); if (ei) ei.focus(); return; }
  if (!agree) { alert('Пожалуйста, примите политику конфиденциальности'); return; }

  var btn = document.getElementById('su-submit-btn');
  if (btn) { btn.textContent = 'Отправляем...'; btn.disabled = true; }

  function getUtm(key) {
    try { return new URLSearchParams(window.location.search).get(key) || ''; }
    catch(e) { return ''; }
  }
  var utm_source   = getUtm('utm_source');
  var utm_medium   = getUtm('utm_medium');
  var utm_campaign = getUtm('utm_campaign');
  var utm_content  = getUtm('utm_content');
  var utm_term     = getUtm('utm_term');
  var yclid        = getUtm('yclid');

  var fields = {
    TITLE:              'Заявка на ИИ-отзывы: ' + name,
    NAME:               name,
    PHONE:              [{ VALUE: phone, VALUE_TYPE: 'WORK' }],
    EMAIL:              [{ VALUE: email, VALUE_TYPE: 'WORK' }],
    SOURCE_ID:          'WEB',
    SOURCE_DESCRIPTION: 'Лендинг Отзывы — DailyGrow',
    STATUS_ID:          'NEW',
    ASSIGNED_BY_ID:     621
  };
  if (utm_source)   fields['UF_CRM_1724340450'] = utm_source;
  if (utm_medium)   fields['UF_CRM_1724340474'] = utm_medium;
  if (utm_campaign) fields['UF_CRM_1724340512'] = utm_campaign;
  if (utm_content)  fields['UF_CRM_1724340535'] = utm_content;
  if (utm_term)     fields['UF_CRM_1724340563'] = utm_term;
  if (yclid)        fields['UF_CRM_1724340595'] = yclid;
  fields['UF_CRM_1775922629521'] = window.location.href;

  fetch('https://imtera.bitrix24.ru/rest/1/msjhrpsy3n1vjlt2/crm.lead.add.json', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ fields: fields })
  })
    .then(function(r) { return r.json(); })
    .then(function(res) { console.log('B24 lead created:', res); showSuccessModal(); })
    .catch(function(err) { console.warn('B24 error:', err); showSuccessModal(); });
}

function showSuccessModal() {
  ymGoal('form_submit');
  try { window.dataLayer = window.dataLayer || []; window.dataLayer.push({'event': 'form_submit'}); } catch(e) {}
  var box = document.querySelector('#signup-modal > div');
  if (!box) return;
  box.innerHTML = '<div style="text-align:center;padding:20px 0">' +
    '<div style="font-size:48px;margin-bottom:16px">✅</div>' +
    '<div style="font-size:20px;font-weight:800;color:#111827;margin-bottom:10px">Заявка принята!</div>' +
    '<p style="font-size:14px;color:#6B7280;line-height:1.6;margin-bottom:24px">Свяжемся с вами в ближайшее время и подключим первую площадку.</p>' +
    '<button id="su-success-close" type="button" style="padding:12px 32px;background:linear-gradient(135deg,#7B2FBE,#2563EB);color:#fff;border:none;border-radius:10px;font-family:Geologica,sans-serif;font-size:14px;font-weight:700;cursor:pointer">Закрыть</button>' +
    '</div>';
  setTimeout(function() {
    var closeBtn = document.getElementById('su-success-close');
    if (closeBtn) closeBtn.addEventListener('click', closeSignupModal);
  }, 50);
}

// ══════════════════════════════════════════════════════════════════════════
// PRICING TOGGLE (month / year)
// ══════════════════════════════════════════════════════════════════════════
var RV_PRICES = { month:{basic:'1 200',std:'3 300',biz:'6 600'}, year:{basic:'960',std:'2 640',biz:'5 280'} };
var RV_OLD_P  = { basic:'1 200', std:'3 300', biz:'6 600' };

function setTariff(mode) {
  var bM = document.getElementById('btn-month');
  var bY = document.getElementById('btn-year');
  if (mode === 'month') {
    if (bM) { bM.style.background='linear-gradient(135deg,#7B2FBE,#2563EB)'; bM.style.color='#fff'; bM.style.boxShadow='0 2px 8px rgba(123,47,190,.3)'; bM.style.fontWeight='700'; }
    if (bY) { bY.style.background='transparent'; bY.style.color='#475569'; bY.style.boxShadow='none'; bY.style.fontWeight='600'; }
  } else {
    if (bY) { bY.style.background='linear-gradient(135deg,#7B2FBE,#2563EB)'; bY.style.color='#fff'; bY.style.boxShadow='0 2px 8px rgba(123,47,190,.3)'; bY.style.fontWeight='700'; }
    if (bM) { bM.style.background='transparent'; bM.style.color='#475569'; bM.style.boxShadow='none'; bM.style.fontWeight='600'; }
  }
  var keys = ['basic','std','biz'];
  for (var i = 0; i < keys.length; i++) {
    var k = keys[i];
    var priceEl = document.getElementById('price-' + k);
    if (priceEl) priceEl.innerHTML = RV_PRICES[mode][k] + ' <span>₽/мес</span>';
    var oldEl = document.getElementById('old-' + k);
    if (oldEl) {
      if (mode === 'year') { oldEl.textContent = RV_OLD_P[k] + ' ₽/мес'; oldEl.style.display = 'block'; }
      else { oldEl.style.display = 'none'; }
    }
  }
}

// ══════════════════════════════════════════════════════════════════════════
// FAQ TOGGLE
// ══════════════════════════════════════════════════════════════════════════
function rvToggleFaq(btn) {
  var item = btn.parentElement;
  var isOpen = item.classList.contains('open');
  var openItems = document.querySelectorAll('.faq-item.open');
  for (var i = 0; i < openItems.length; i++) openItems[i].classList.remove('open');
  if (!isOpen) item.classList.add('open');
}

// ══════════════════════════════════════════════════════════════════════════
// FEATURE DEMO STATE
// ══════════════════════════════════════════════════════════════════════════
var rvState = {
  feat: 0,
  p0Step: 0, p0Timer: null,
  p1Idx: 0,  p1Timer: null,
  p2Stage: 0, p2Timer: null,
  p3Step: 0, p3Timer: null,
  p4Idx: 0,  p4Timer: null
};

function rvClearAllTimers() {
  clearTimeout(rvState.p0Timer);
  clearTimeout(rvState.p1Timer);
  clearTimeout(rvState.p2Timer);
  clearTimeout(rvState.p3Timer);
  clearTimeout(rvState.p4Timer);
}

function rvShowFeat(idx) {
  idx = parseInt(idx, 10) || 0;
  rvClearAllTimers();
  rvState.feat = idx;
  for (var i = 0; i < 5; i++) {
    var tab = document.getElementById('ftab-' + i);
    var panel = document.getElementById('fpanel-' + i);
    if (tab) {
      if (i === idx) tab.classList.add('active');
      else tab.classList.remove('active');
    }
    if (panel) panel.style.display = (i === idx) ? 'block' : 'none';
  }
  if (idx === 0) rvStartPanel0();
  else if (idx === 1) rvStartPanel1();
  else if (idx === 2) rvStartPanel2();
  else if (idx === 3) rvStartPanel3();
  else if (idx === 4) rvStartPanel4();
}

// ── PANEL 0: ИИ-ответы — 3-review cycle ──────────────────────────────────
function rvStartPanel0() {
  clearTimeout(rvState.p0Timer);
  rvState.p0Step = 0;
  rvRenderP0(0);
}

function rvGoStep(n) {
  clearTimeout(rvState.p0Timer);
  rvState.p0Step = n;
  rvRenderP0(n);
}

function rvRenderP0(step) {
  clearTimeout(rvState.p0Timer);
  if (typeof RV_P0_REVIEWS === 'undefined') return;
  var r = RV_P0_REVIEWS[step];
  var stars = '';
  for (var i = 0; i < 5; i++) stars += (i < r.stars ? '★' : '<span style="color:#e5e7eb">★</span>');

  var rv = document.getElementById('p0-review');
  if (rv) rv.innerHTML =
    '<div style="display:flex;align-items:center;gap:8px;margin-bottom:5px">' +
      '<div style="width:26px;height:26px;border-radius:50%;background:' + r.bg + ';display:flex;align-items:center;justify-content:center;font-size:10px;font-weight:700;color:#fff">' + r.av + '</div>' +
      '<span style="font-size:12px;font-weight:600;color:#0f172a">' + r.name + '</span>' +
      '<span style="margin-left:auto;font-size:9px;color:#94a3b8">' + r.src + ' · ' + r.date + '</span>' +
      '<span style="font-size:11px;color:#f59e0b">' + stars + '</span>' +
    '</div>' +
    '<div style="font-size:11px;color:#475569;line-height:1.55">' + r.text + '</div>';

  for (var j = 0; j < 3; j++) {
    var d = document.getElementById('p0s' + j);
    if (d) d.style.background = (j === step) ? 'linear-gradient(135deg,#7B2FBE,#2563EB)' : '#e2e8f0';
  }

  var pub = document.getElementById('p0-published');
  if (pub) pub.style.display = 'none';

  // Panel 0 action area — same style as panel 3 (SEO): purple box with AI badge and typing cursor
  var act = document.getElementById('p0-action');
  if (act) act.innerHTML =
    '<div style="display:flex;align-items:center;gap:6px;font-size:10px;color:#7B2FBE;font-weight:600;margin-bottom:6px">' +
      '<svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="#7B2FBE" stroke-width="2.5" class="ai-spin"><path d="M21 12a9 9 0 11-6.219-8.56"/></svg>' +
      'ИИ генерирует ответ…' +
    '</div>' +
    '<div style="background:#f5f0ff;border:1px solid #ddd6fe;border-radius:9px;padding:11px;font-size:11.5px;color:#0f172a;line-height:1.65;min-height:52px">' +
      '<span style="background:linear-gradient(135deg,#7B2FBE,#2563EB);color:#fff;font-size:9px;padding:1px 5px;border-radius:4px;font-weight:700;margin-right:5px">AI</span>' +
      '<span id="p0-typed"></span><span class="typing-cursor"></span>' +
    '</div>';

  rvState.p0Timer = setTimeout(function() {
    rvTypeText(document.getElementById('p0-typed'), r.reply, 26, function() {
      var pub2 = document.getElementById('p0-published');
      var pt = document.getElementById('p0-pub-text');
      if (pub2) pub2.style.display = 'block';
      if (pt) pt.textContent = 'Ответ опубликован на ' + r.platform;
      rvState.p0Timer = setTimeout(function() {
        rvState.p0Step = (step + 1) % 3;
        rvRenderP0(rvState.p0Step);
      }, 2800);
    });
  }, 600);
}

// ── PANEL 1: Тональность ──────────────────────────────────────────────────
function rvStartPanel1() {
  clearTimeout(rvState.p1Timer);
  rvSwitchBranch(0);
}

function rvSwitchBranch(idx) {
  clearTimeout(rvState.p1Timer);
  rvState.p1Idx = idx;
  if (typeof RV_P1_BRANCHES === 'undefined') return;
  var b = RV_P1_BRANCHES[idx];

  for (var i = 0; i < 3; i++) {
    var bb = document.getElementById('bb' + i);
    if (!bb) continue;
    if (i === idx) {
      bb.style.background = '#f5f0ff';
      bb.style.color = '#7B2FBE';
      bb.style.borderColor = '#c4b5fd';
    } else {
      bb.style.background = '#fff';
      bb.style.color = '#475569';
      bb.style.borderColor = '#e2e8f0';
    }
  }

  var scan = document.getElementById('p1-scan');
  var ct = document.getElementById('p1-content');
  var st = document.getElementById('p1-scan-text');
  if (scan) scan.style.display = 'block';
  if (ct) ct.style.opacity = '0.3';
  if (st) st.textContent = 'Анализирую ' + b.count + ' отзывов · ' + b.label + '…';

  rvState.p1Timer = setTimeout(function() {
    if (scan) scan.style.display = 'none';
    if (ct) ct.style.opacity = '1';
    function sv(id, val) { var e = document.getElementById(id); if (e) e.textContent = val; }
    sv('p1-pos', b.pos + '%'); sv('p1-neu', b.neu + '%'); sv('p1-neg', b.neg + '%');

    var bars = { atm:b.atm, kuh:b.kuh, per:b.per, sko:b.sko, cen:b.cen };
    for (var k in bars) {
      if (!bars.hasOwnProperty(k)) continue;
      var bar = document.getElementById('t-' + k);
      var lbl = document.getElementById('tp-' + k);
      if (bar) {
        bar.style.width = '0';
        (function(bk, bv) {
          setTimeout(function() {
            var br = document.getElementById('t-' + bk);
            if (br) br.style.width = bv + '%';
          }, 100);
        })(k, bars[k]);
      }
      if (lbl) lbl.textContent = bars[k] + '%';
    }

    var ins = document.getElementById('p1-insight-text');
    if (ins) ins.innerHTML = b.insight;

    rvState.p1Timer = setTimeout(function() {
      rvSwitchBranch((rvState.p1Idx + 1) % 3);
    }, 4000);
  }, 1200);
}

// ── PANEL 2: Автожалобы ───────────────────────────────────────────────────
function rvStartPanel2() {
  clearTimeout(rvState.p2Timer);
  rvState.p2Stage = 0;
  rvShowComplaintStage(0);
  rvState.p2Timer = setTimeout(rvAdvanceComplaint, 2200);
}

function rvAdvanceComplaint() {
  clearTimeout(rvState.p2Timer);
  var cur = rvState.p2Stage;
  var next = cur + 1;
  if (next > 2) {
    // Restart cycle
    rvState.p2Stage = 0;
    rvShowComplaintStage(0);
    rvState.p2Timer = setTimeout(rvAdvanceComplaint, 3000);
    return;
  }
  rvState.p2Stage = next;
  rvShowComplaintStage(next);
  if (next < 2) {
    rvState.p2Timer = setTimeout(rvAdvanceComplaint, next === 1 ? 2500 : 3000);
  } else {
    // Stage 3 shown — pause then cycle back
    rvState.p2Timer = setTimeout(rvAdvanceComplaint, 4000);
  }
}

function rvShowComplaintStage(s) {
  var labels = (typeof RV_P2_STAGE_LABELS !== 'undefined')
    ? RV_P2_STAGE_LABELS
    : ['Обнаружение подозрительного отзыва','Жалоба сформирована','Отправлено — ждём решения модераторов'];
  var lbl = document.getElementById('p2-stage-label');
  if (lbl) { lbl.textContent = 'Этап ' + (s+1) + ' из 3 — ' + labels[s]; lbl.dataset.stage = s; }
  for (var i = 1; i <= 3; i++) {
    var el = document.getElementById('p2-stage' + i);
    if (el) el.style.display = (i === (s+1)) ? 'block' : 'none';
  }
  for (var j = 0; j < 3; j++) {
    var d = document.getElementById('p2dot' + j);
    if (d) d.style.background = (j <= s) ? 'linear-gradient(135deg,#7B2FBE,#2563EB)' : '#e2e8f0';
  }
}

// ── PANEL 3: SEO ──────────────────────────────────────────────────────────
function rvStartPanel3() {
  clearTimeout(rvState.p3Timer);
  rvState.p3Step = 0;
  rvRunSeoStep();
}

function rvRunSeoStep() {
  if (typeof RV_P3_SEO === 'undefined') return;
  var r = RV_P3_SEO[rvState.p3Step % 3];

  var rv = document.getElementById('p3-review');
  if (rv) rv.innerHTML =
    '<div style="display:flex;align-items:center;gap:7px;margin-bottom:5px">' +
      '<div style="width:24px;height:24px;border-radius:50%;background:' + r.bg + ';display:flex;align-items:center;justify-content:center;font-size:10px;font-weight:700;color:#fff">' + r.av + '</div>' +
      '<span style="font-size:11px;font-weight:600;color:#0f172a">' + r.name + '</span>' +
      '<span style="margin-left:auto;font-size:11px;color:#f59e0b">' + r.stars + '</span>' +
    '</div>' +
    '<div style="font-size:11px;color:#475569;line-height:1.5">' + r.text + '</div>';

  var pub = document.getElementById('p3-published');
  if (pub) pub.style.display = 'none';

  var tp = document.getElementById('seo-typed-p3');
  if (tp) tp.textContent = '';

  var ci = document.getElementById('p3-cycle-label');
  if (ci) ci.textContent = 'Отзыв ' + (rvState.p3Step % 3 + 1) + ' из 3';

  rvState.p3Timer = setTimeout(function() {
    rvTypeText(document.getElementById('seo-typed-p3'), r.reply, 26, function() {
      var pub2 = document.getElementById('p3-published');
      if (pub2) pub2.style.display = 'flex';
      var pt = document.getElementById('p3-pub-text');
      if (pt) pt.textContent = 'Ответ опубликован на ' + r.platform;
      rvState.p3Timer = setTimeout(function() {
        rvState.p3Step = (rvState.p3Step + 1) % 3;
        rvRunSeoStep();
      }, 2500);
    });
  }, 600);
}

// ── PANEL 4: Аналитика ────────────────────────────────────────────────────
function rvStartPanel4() {
  clearTimeout(rvState.p4Timer);
  rvState.p4Idx = 0;
  rvShowBranch(0);
}

function rvShowBranch(idx) {
  clearTimeout(rvState.p4Timer);
  rvState.p4Idx = idx;
  if (typeof RV_P4_BRANCHES === 'undefined') return;
  var b = RV_P4_BRANCHES[idx];

  for (var i = 0; i < 4; i++) {
    var row = document.getElementById('p4row' + i);
    if (row) row.style.background = (i === idx) ? '#f5f0ff' : 'transparent';
    var dot = document.getElementById('p4dot' + i);
    if (dot) dot.style.background = (i === idx) ? 'linear-gradient(135deg,#7B2FBE,#2563EB)' : '#e2e8f0';
  }
  function sv(id, v, col) {
    var e = document.getElementById(id);
    if (!e) return;
    e.textContent = v;
    if (col) e.style.color = col;
  }
  sv('p4-name', b.name);
  sv('p4-rating', b.rating, b.ratingColor);
  sv('p4-delta', b.delta, b.deltaColor);
  sv('p4-visits', b.visits);
  sv('p4-reviews', b.reviews);
  sv('p4-coverage', b.coverage);
  var ins = document.getElementById('p4-insight');
  if (ins) ins.innerHTML = b.insight;

  rvState.p4Timer = setTimeout(function() {
    rvState.p4Idx = (rvState.p4Idx + 1) % 4;
    rvShowBranch(rvState.p4Idx);
  }, 3500);
}

// ══════════════════════════════════════════════════════════════════════════
// FLEXBE ANCHOR FIX — stops Flexbe intercepting in-page hash links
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

// ══════════════════════════════════════════════════════════════════════════
// ALL EVENT BINDINGS via window.load
// ══════════════════════════════════════════════════════════════════════════
window.addEventListener('load', function() {

  function bind(id, evt, fn) {
    var el = document.getElementById(id);
    if (el) el.addEventListener(evt, fn);
  }

  // ── MODAL open buttons ──
  var modalBtns = [
    'nav-cta-btn',
    'hero-cta-btn',
    'cta-main-btn',
    'feat1-cta-btn','feat2-cta-btn','feat3-cta-btn','seo-cta-btn',
    'plan-btn-basic','plan-btn-std','plan-btn-biz','plan-btn-enterprise'
  ];
  for (var i = 0; i < modalBtns.length; i++) {
    bind(modalBtns[i], 'click', openSignupModal);
  }

  // ── MODAL close / submit ──
  bind('su-close-btn',  'click', closeSignupModal);
  bind('su-submit-btn', 'click', submitSignup);
  bind('su-phone', 'input', function() { phoneMask(this); });
  bind('su-phone', 'keydown', function(e) { phoneKeyDown(e); });
  bind('signup-modal', 'click', function(e) {
    if (e.target === this) closeSignupModal();
  });
  document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') closeSignupModal();
  });

  // ── PRICING TOGGLE ──
  bind('btn-month', 'click', function() { setTariff('month'); });
  bind('btn-year',  'click', function() { setTariff('year'); });
  setTariff('month');

  // ── CLICK DELEGATION — feat tabs, P0 steps, P1 branches, P4 rows, P2 buttons ──
  document.addEventListener('click', function(e) {
    if (!e.target) return;
    if (e.target.id === 'su-success-close') { closeSignupModal(); return; }

    // Walk up DOM looking for data-feat / data-step / data-branch / data-idx
    var node = e.target;
    for (var d = 0; d < 6 && node && node.tagName !== 'BODY'; d++) {
      if (node.getAttribute) {
        var feat = node.getAttribute('data-feat');
        if (feat !== null && feat !== undefined) { rvShowFeat(feat); return; }
        var step = node.getAttribute('data-step');
        if (step !== null && step !== undefined && node.classList && node.classList.contains('p0-step')) {
          rvGoStep(parseInt(step, 10)); return;
        }
        var br = node.getAttribute('data-branch');
        if (br !== null && br !== undefined && node.classList && node.classList.contains('branch-btn')) {
          rvSwitchBranch(parseInt(br, 10)); return;
        }
        var idx = node.getAttribute('data-idx');
        if (idx !== null && idx !== undefined && node.classList && node.classList.contains('p4row')) {
          rvShowBranch(parseInt(idx, 10)); return;
        }
      }
      node = node.parentNode;
    }

    // P2 advance buttons
    if (e.target.id === 'p2-advance-btn' || e.target.id === 'p2-advance-btn-2') {
      rvAdvanceComplaint();
    }
  });

  // ── FOOTER EMAIL binding removed — email link no longer in footer ──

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

  // ── FEATURE DEMO INIT — wait for data to be available ──
  (function tryDemo(n) {
    if (typeof RV_P0_REVIEWS === 'undefined'
     || typeof RV_P1_BRANCHES === 'undefined'
     || typeof RV_P3_SEO === 'undefined'
     || typeof RV_P4_BRANCHES === 'undefined') {
      if (n < 50) setTimeout(function() { tryDemo(n + 1); }, 100);
      return;
    }
    rvShowFeat(0);
  })(0);

  // ── HERO REVIEW CARDS — shown immediately, no staggered animation ──

});

// ══════════════════════════════════════════════════════════════════════════
// Global exports — Flexbe sometimes scopes things unpredictably
// ══════════════════════════════════════════════════════════════════════════
window.openMail           = openMail;
window.openSignupModal    = openSignupModal;
window.closeSignupModal   = closeSignupModal;
window.submitSignup       = submitSignup;
window.phoneMask          = phoneMask;
window.phoneKeyDown       = phoneKeyDown;
window.setTariff          = setTariff;
window.rvToggleFaq        = rvToggleFaq;
window.rvShowFeat         = rvShowFeat;
window.rvGoStep           = rvGoStep;
window.rvSwitchBranch     = rvSwitchBranch;
window.rvAdvanceComplaint = rvAdvanceComplaint;
window.rvShowBranch       = rvShowBranch;
