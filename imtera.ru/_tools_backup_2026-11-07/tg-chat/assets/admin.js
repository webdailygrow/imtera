(() => {
  const API_URL = 'https://imtera.ru/tg-chat/telegram_bot.php';
  const ids = ['title','subtitle','welcomeMessage','placeholder','sendButtonText','position','width','height','offsetX','offsetY','borderRadius','headerColor','themeColor','accentColor','textColor','buttonTextColor'];
  const el = Object.fromEntries(ids.map(id => [id, document.getElementById(id)]));
  el.loginCard = document.getElementById('loginCard');
  el.adminGrid = document.getElementById('adminGrid');
  el.passwordInput = document.getElementById('passwordInput');
  el.loginBtn = document.getElementById('loginBtn');
  el.loginHint = document.getElementById('loginHint');
  el.saveBtn = document.getElementById('saveBtn');
  el.copyCodeBtn = document.getElementById('copyCodeBtn');
  el.embedCode = document.getElementById('embedCode');
  el.logoutBtn = document.getElementById('logoutBtn');
  el.toast = document.getElementById('toast');
  el.preview = document.getElementById('widgetPreview');
  el.previewHead = document.getElementById('previewHead');
  el.previewTitle = document.getElementById('previewTitle');
  el.previewSubtitle = document.getElementById('previewSubtitle');
  el.previewWelcome = document.getElementById('previewWelcome');
  el.previewPlaceholder = document.getElementById('previewPlaceholder');
  el.previewButton = document.getElementById('previewButton');
  function toast(text){ el.toast.textContent=text; el.toast.classList.add('show'); clearTimeout(el.toast._t); el.toast._t=setTimeout(()=>el.toast.classList.remove('show'),2200); }
  async function get(url){ const r = await fetch(url,{cache:'no-store'}); return r.json(); }
  async function post(body){ const r = await fetch(API_URL,{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify(body)}); return r.json(); }
  function values(){ return Object.fromEntries(ids.map(id => [id, ['width','height','offsetX','offsetY','borderRadius'].includes(id) ? Number(el[id].value) : el[id].value])); }
  function fill(settings){ ids.forEach(id => { el[id].value = settings[id] ?? ''; }); renderPreview(); }
  function renderPreview(){ const s = values(); el.preview.style.width = `${s.width}px`; el.preview.style.height = `${s.height}px`; el.preview.style.borderRadius = `${s.borderRadius}px`; el.previewHead.style.background = s.headerColor; el.preview.style.color = s.textColor; el.previewTitle.textContent = s.title; el.previewSubtitle.textContent = s.subtitle; el.previewWelcome.textContent = s.welcomeMessage; el.previewWelcome.style.background = s.themeColor + '22'; el.previewWelcome.style.color = s.textColor; el.previewPlaceholder.value = s.placeholder; el.previewButton.textContent = s.sendButtonText; el.previewButton.style.background = s.accentColor; el.previewButton.style.color = s.buttonTextColor; el.embedCode.value = `<script src="https://imtera.ru/tg-chat/widget.js" defer><\/script>`; }
  async function loadSettings(){ const data = await get(`${API_URL}?action=getWidgetSettings&t=${Date.now()}`); if(data.status === 'ok'){ fill(data.settings); } const code = await get(`${API_URL}?action=getEmbedCode&t=${Date.now()}`); if(code.status === 'ok'){ el.embedCode.value = code.code; } }
  async function checkAdmin(){ const data = await get(`${API_URL}?action=getAdminStatus&t=${Date.now()}`); const admin = !!data.isAdmin; el.loginCard.classList.toggle('hidden', admin); el.adminGrid.classList.toggle('hidden', !admin); if(admin){ await loadSettings(); } }
  async function login(){ const data = await post({action:'adminLogin', password:el.passwordInput.value}); if(data.status === 'ok'){ el.loginHint.textContent=''; el.passwordInput.value=''; await checkAdmin(); toast('Вход выполнен'); } else { el.loginHint.textContent='Неверный пароль'; } }
  async function save(){ const data = await post({action:'saveWidgetSettings', ...values()}); if(data.status === 'ok'){ fill(data.settings); toast('Настройки сохранены'); } else if(data.message === 'auth_required'){ toast('Нужно войти заново'); await checkAdmin(); } else { toast('Ошибка сохранения'); } }
  async function logout(){ await post({action:'adminLogout'}); await checkAdmin(); toast('Вы вышли из админки'); }
  ids.forEach(id => el[id].addEventListener('input', renderPreview));
  el.loginBtn.addEventListener('click', login);
  el.passwordInput.addEventListener('keydown', e => { if(e.key === 'Enter') login(); });
  el.saveBtn.addEventListener('click', save);
  el.copyCodeBtn.addEventListener('click', async() => { await navigator.clipboard.writeText(el.embedCode.value); toast('Код вставки скопирован'); });
  el.logoutBtn.addEventListener('click', logout);
  checkAdmin().catch(console.error);
})();
