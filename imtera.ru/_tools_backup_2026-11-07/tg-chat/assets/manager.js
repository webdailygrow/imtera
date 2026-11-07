(()=>{
  const BASE_PATH = location.pathname.replace(/\/[^/]*$/, '');
  const API_URL = `${BASE_PATH}/telegram_bot.php`;
  const directUserId = new URLSearchParams(location.search).get('user');
  const isIOS = /iPhone|iPad|iPod/i.test(navigator.userAgent) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
  const isSafari = /^((?!chrome|android|crios|fxios|edgios|opios).)*safari/i.test(navigator.userAgent);
  const isStandalone = () => window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true;

  const state = { users: [], filtered: [], currentUserId: null, client: null, messages: [], search: '', filter: 'all', listTimer: null, conversationTimer: null, accessGranted: false };
  const el = {
    usersList: document.getElementById('usersList'), statDialogs: document.getElementById('statDialogs'), statUnread: document.getElementById('statUnread'), statOnline: document.getElementById('statOnline'),
    searchInput: document.getElementById('searchInput'), filterChips: Array.from(document.querySelectorAll('.chip')), emptyState: document.getElementById('emptyState'), chatScreen: document.getElementById('chatScreen'),
    currentTitle: document.getElementById('currentTitle'), currentUserId: document.getElementById('currentUserId'), clientNameInput: document.getElementById('clientNameInput'), clientPhoneInput: document.getElementById('clientPhoneInput'), clientEmailInput: document.getElementById('clientEmailInput'), clientFirstSeen: document.getElementById('clientFirstSeen'),
    messagesContainer: document.getElementById('messagesContainer'), composerForm: document.getElementById('composerForm'), messageInput: document.getElementById('messageInput'), sendButton: document.getElementById('sendButton'),
    requestNameBtn: document.getElementById('requestNameBtn'), requestPhoneBtn: document.getElementById('requestPhoneBtn'), requestEmailBtn: document.getElementById('requestEmailBtn'), copyIdBtn: document.getElementById('copyIdBtn'), saveClientBtn: document.getElementById('saveClientBtn'),
    headerStatus: document.getElementById('headerStatus'), pushBtn: document.getElementById('pushBtn'), toast: document.getElementById('toast'), sidebar: document.getElementById('sidebar'), openSidebarBtn: document.getElementById('openSidebarBtn'), closeSidebarBtn: document.getElementById('closeSidebarBtn'),
    accessGate: document.getElementById('accessGate'), gateTitle: document.getElementById('gateTitle'), gateText: document.getElementById('gateText'), gatePrimaryBtn: document.getElementById('gatePrimaryBtn'), gateSteps: document.getElementById('gateSteps'), gateNote: document.getElementById('gateNote')
  };

  const esc = s => String(s ?? '').replace(/[&<>"']/g, m => ({ '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;' }[m]));
  const shortId = s => s ? `${String(s).slice(0, 10)}…` : '—';
  const showToast = message => {
    el.toast.textContent = message;
    el.toast.classList.add('show');
    clearTimeout(showToast.t);
    showToast.t = setTimeout(() => el.toast.classList.remove('show'), 2600);
  };

  const apiGet = async url => (await fetch(url, { credentials: 'same-origin' })).json();
  const apiPost = async (payload, raw = false) => {
    const body = raw ? JSON.stringify(payload) : new URLSearchParams(payload).toString();
    const headers = raw ? { 'Content-Type': 'application/json' } : { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' };
    return (await fetch(API_URL, { method: 'POST', credentials: 'same-origin', headers, body })).json();
  };

  const initials = user => ((user.displayName || user.name || user.userId || 'U').trim().split(/\s+/).slice(0, 2).map(v => v[0]).join('').toUpperCase());
  const formatDate = ts => {
    if (!ts) return '—';
    const d = new Date(ts);
    return Number.isNaN(d.getTime()) ? '—' : d.toLocaleString('ru-RU', { day: '2-digit', month: '2-digit', hour: '2-digit', minute: '2-digit' });
  };
  const formatTime = ts => {
    if (!ts) return '';
    const d = new Date(ts);
    return Number.isNaN(d.getTime()) ? '' : d.toLocaleTimeString('ru-RU', { hour: '2-digit', minute: '2-digit' });
  };

  function applyFilters() {
    const q = state.search.trim().toLowerCase();
    state.filtered = state.users.filter(u => {
      const text = `${u.userId} ${u.displayName || ''} ${u.phone || ''} ${u.email || ''}`.toLowerCase();
      const bySearch = !q || text.includes(q);
      const byFilter = state.filter === 'all' || (state.filter === 'unread' && u.unread > 0) || (state.filter === 'contacts' && (u.phone || u.email || u.displayName));
      return bySearch && byFilter;
    });
    renderUsers();
  }

  function renderUsers() {
    el.statDialogs.textContent = state.users.length;
    el.statUnread.textContent = state.users.reduce((s, u) => s + (u.unread || 0), 0);
    const fiveMin = Date.now() - 5 * 60 * 1000;
    el.statOnline.textContent = state.users.filter(u => new Date(u.lastTime).getTime() > fiveMin).length;

    if (!state.filtered.length) {
      el.usersList.innerHTML = '<li class="chat-item"><div class="chat-main"><div class="chat-title">Ничего не найдено</div><div class="chat-preview">Измени фильтр или дождись новых сообщений.</div></div></li>';
      return;
    }

    el.usersList.innerHTML = state.filtered.map(user => `
      <li class="chat-item ${state.currentUserId === user.userId ? 'active' : ''}" data-userid="${esc(user.userId)}">
        <div class="avatar">${esc(initials(user))}</div>
        <div class="chat-main">
          <div class="chat-title-row">
            <div class="chat-title">${esc(user.displayName || user.userId)}</div>
            <div class="chat-meta">${esc(formatTime(user.lastTime))}</div>
          </div>
          <div class="chat-id">${esc(shortId(user.userId))}${user.phone ? ' · ' + esc(user.phone) : ''}</div>
          <div class="chat-preview">${esc(user.lastMessage || '')}</div>
        </div>
        ${user.unread > 0 ? `<div class="unread-dot">${Math.min(user.unread, 99)}</div>` : '<div></div>'}
      </li>`).join('');

    el.usersList.querySelectorAll('.chat-item[data-userid]').forEach(node => node.addEventListener('click', () => {
      if (!state.accessGranted) return;
      selectUser(node.dataset.userid);
      el.sidebar.classList.remove('open');
    }));
  }

  async function loadUsers() {
    if (!state.accessGranted) return;
    try {
      const data = await apiGet(`${API_URL}?action=getUsers&t=${Date.now()}`);
      if (data.status === 'ok') {
        state.users = data.users || [];
        applyFilters();
        if (state.currentUserId) {
          const current = state.users.find(u => u.userId === state.currentUserId);
          el.headerStatus.textContent = current?.unread ? `Непрочитано: ${current.unread}` : 'Диалог открыт';
        }
        if (directUserId && !state.currentUserId && state.users.some(u => u.userId === directUserId)) selectUser(directUserId);
      }
    } catch (e) {
      console.error(e);
      el.headerStatus.textContent = 'Ошибка обновления списка';
    }
  }

  async function loadClient(userId) {
    const data = await apiGet(`${API_URL}?action=getClient&userId=${encodeURIComponent(userId)}&t=${Date.now()}`);
    if (data.status === 'ok') {
      state.client = data.client;
      renderClient();
    }
  }

  function renderClient() {
    const c = state.client || {};
    el.currentTitle.textContent = c.name || c.phone || c.email || state.currentUserId || 'Клиент';
    el.currentUserId.textContent = shortId(state.currentUserId);
    el.clientNameInput.value = c.name || '';
    el.clientPhoneInput.value = c.phone || '';
    el.clientEmailInput.value = c.email || '';
    el.clientFirstSeen.textContent = formatDate(c.firstSeen);
    el.requestNameBtn.disabled = !!c.name || !!c.requestedName;
    el.requestPhoneBtn.disabled = !!c.phone || !!c.requestedPhone;
    el.requestEmailBtn.disabled = !!c.email || !!c.requestedEmail;
    el.requestNameBtn.textContent = c.requestedName ? 'Имя уже запрошено' : 'Запросить имя';
    el.requestPhoneBtn.textContent = c.requestedPhone ? 'Телефон уже запрошен' : 'Запросить телефон';
    el.requestEmailBtn.textContent = c.requestedEmail ? 'Email уже запрошен' : 'Запросить email';
  }

  async function loadConversation(userId, preserveScroll = false) {
    const prevBottom = el.messagesContainer.scrollHeight - el.messagesContainer.scrollTop - el.messagesContainer.clientHeight;
    const data = await apiGet(`${API_URL}?action=getConversation&userId=${encodeURIComponent(userId)}&t=${Date.now()}`);
    if (data.status === 'ok') {
      state.messages = data.messages || [];
      el.messagesContainer.innerHTML = state.messages.length
        ? state.messages.map(msg => `<div class="bubble ${msg.sender}"><div>${esc(msg.text)}</div><div class="bubble-time">${esc(formatDate(msg.time))}</div></div>`).join('')
        : '<div class="empty-screen inline-empty"><p>Сообщений пока нет</p></div>';
      if (preserveScroll && prevBottom > 120) {
        el.messagesContainer.scrollTop = el.messagesContainer.scrollHeight - el.messagesContainer.clientHeight - prevBottom;
      } else {
        el.messagesContainer.scrollTop = el.messagesContainer.scrollHeight;
      }
    }
  }

  async function selectUser(userId) {
    if (!state.accessGranted) return;
    state.currentUserId = userId;
    el.emptyState.classList.add('hidden');
    el.chatScreen.classList.remove('hidden');
    el.messageInput.disabled = false;
    el.sendButton.disabled = false;
    renderUsers();
    await Promise.all([loadClient(userId), loadConversation(userId)]);
    startConversationPolling();
    history.replaceState({}, '', `${location.pathname}?user=${encodeURIComponent(userId)}`);
  }

  async function saveClient() {
    if (!state.currentUserId) return;
    const payload = { action: 'updateClientData', userId: state.currentUserId, name: el.clientNameInput.value.trim(), phone: el.clientPhoneInput.value.trim(), email: el.clientEmailInput.value.trim() };
    const data = await apiPost(payload);
    if (data.status === 'ok') {
      state.client = data.client;
      renderClient();
      await loadUsers();
      showToast('Контакт сохранён');
    } else {
      showToast('Не удалось сохранить контакт');
    }
  }

  async function sendMessage() {
    const text = el.messageInput.value.trim();
    if (!text || !state.currentUserId || !state.accessGranted) return;
    el.sendButton.disabled = true;
    try {
      const data = await apiPost({ action: 'sendFromManager', userId: state.currentUserId, message: text });
      if (data.status === 'ok') {
        el.messageInput.value = '';
        el.messageInput.style.height = '48px';
        await loadConversation(state.currentUserId);
        await loadUsers();
      } else {
        showToast('Не удалось отправить сообщение');
      }
    } catch (e) {
      console.error(e);
      showToast('Ошибка сети при отправке');
    } finally {
      el.sendButton.disabled = false;
      el.messageInput.focus();
    }
  }

  async function requestData(type) {
    if (!state.currentUserId) return;
    const data = await apiPost({ action: 'requestData', userId: state.currentUserId, dataType: type });
    if (data.status === 'ok') {
      showToast('Запрос отправлен');
      await Promise.all([loadClient(state.currentUserId), loadConversation(state.currentUserId), loadUsers()]);
    }
  }

  function startListPolling() {
    clearInterval(state.listTimer);
    if (!state.accessGranted) return;
    state.listTimer = setInterval(loadUsers, 3000);
  }

  function startConversationPolling() {
    clearInterval(state.conversationTimer);
    if (!state.accessGranted) return;
    state.conversationTimer = setInterval(async () => {
      if (!state.currentUserId) return;
      await loadConversation(state.currentUserId, true);
      await loadClient(state.currentUserId);
      await loadUsers();
    }, 2000);
  }

  function urlBase64ToUint8Array(base64String) {
    const padding = '='.repeat((4 - base64String.length % 4) % 4);
    const base64 = (base64String + padding).replace(/-/g, '+').replace(/_/g, '/');
    const raw = atob(base64);
    return Uint8Array.from([...raw].map(ch => ch.charCodeAt(0)));
  }

  async function hasPushSubscription() {
    if (!('serviceWorker' in navigator) || !('PushManager' in window)) return false;
    const swReg = await navigator.serviceWorker.register(`${BASE_PATH}/sw.js`);
    const sub = await swReg.pushManager.getSubscription();
    return !!sub && Notification.permission === 'granted';
  }

  function setGateMode(mode) {
    document.body.classList.add('gated');
    el.accessGate.classList.remove('hidden');
    state.accessGranted = false;
    clearInterval(state.listTimer);
    clearInterval(state.conversationTimer);
    el.chatScreen.classList.add('hidden');
    el.emptyState.classList.remove('hidden');
    el.messageInput.disabled = true;
    el.sendButton.disabled = true;

    if (mode === 'ios-browser-other') {
      el.gateTitle.textContent = 'Перейдите в Safari и откройте панель';
      el.gateText.textContent = 'Сейчас панель открыта не в Safari. Скопируйте ссылку, откройте её в Safari, затем добавьте панель на экран Домой и включите уведомления.';
      el.gatePrimaryBtn.textContent = 'Скопировать ссылку';
      el.gateSteps.innerHTML = '<li>Нажмите «Скопировать ссылку».</li><li>Перейдите в Safari и откройте панель.</li><li>Нажмите «Поделиться» → «На экран Домой».</li><li>Откройте приложение с иконки и включите push.</li>';
      el.gateNote.textContent = 'До установки приложения и разрешения уведомлений список диалогов скрыт.';
      return;
    }

    if (mode === 'ios-browser-safari') {
      el.gateTitle.textContent = 'Откройте панель как приложение';
      el.gateText.textContent = 'Вы уже в Safari. Добавьте панель на экран Домой, откройте её с иконки и только после этого включите уведомления.';
      el.gatePrimaryBtn.textContent = 'Скопировать ссылку';
      el.gateSteps.innerHTML = '<li>Нажмите «Скопировать ссылку», если хотите быстро передать или сохранить адрес панели.</li><li>В Safari нажмите «Поделиться».</li><li>Выберите «На экран Домой».</li><li>Откройте приложение с иконки и включите push.</li>';
      el.gateNote.textContent = 'В браузере переписка не открывается. Доступ включается только внутри установленного приложения.';
      return;
    }

    el.gateTitle.textContent = 'Разрешите уведомления';
    el.gateText.textContent = 'Приложение уже установлено. Теперь включите push, чтобы открыть диалоги и получать новые сообщения.';
    el.gatePrimaryBtn.textContent = 'Включить push';
    el.gateSteps.innerHTML = '<li>Нажмите «Включить push».</li><li>Подтвердите разрешение на уведомления.</li><li>После этого панель сразу откроет список диалогов.</li>';
    el.gateNote.textContent = 'Без разрешённых уведомлений диалоги и переписка остаются заблокированы.';
  }

  function unlockApp() {
    state.accessGranted = true;
    document.body.classList.remove('gated');
    el.accessGate.classList.add('hidden');
    el.pushBtn.textContent = 'Push включены';
    loadUsers();
    startListPolling();
    if (state.currentUserId) startConversationPolling();
  }

  async function refreshAccessState() {
    if (isIOS && !isStandalone()) {
      setGateMode(isSafari ? 'ios-browser-safari' : 'ios-browser-other');
      return false;
    }
    const canOpen = await hasPushSubscription();
    if (!canOpen) {
      setGateMode('enable-push');
      return false;
    }
    unlockApp();
    return true;
  }

  async function registerPush() {
    if (!('serviceWorker' in navigator) || !('PushManager' in window)) {
      showToast('Push не поддерживается на этом устройстве');
      return;
    }
    const swReg = await navigator.serviceWorker.register(`${BASE_PATH}/sw.js`);
    const pubRes = await apiGet(`${API_URL}?action=getPushPublicKey&t=${Date.now()}`);
    if (pubRes.status !== 'ok') return showToast('Не удалось получить ключ push');
    const perm = await Notification.requestPermission();
    if (perm !== 'granted') {
      showToast('Разрешение на уведомления не выдано');
      await refreshAccessState();
      return;
    }
    let sub = await swReg.pushManager.getSubscription();
    if (!sub) sub = await swReg.pushManager.subscribe({ userVisibleOnly: true, applicationServerKey: urlBase64ToUint8Array(pubRes.publicKey) });
    const data = await apiPost({ action: 'subscribeManagerPush', subscription: sub.toJSON() }, true);
    if (data.status === 'ok') {
      el.pushBtn.textContent = 'Push включены';
      showToast('Push-уведомления подключены');
      await refreshAccessState();
    } else {
      showToast('Не удалось сохранить подписку');
    }
  }

  async function updatePushState() {
    if (!('serviceWorker' in navigator) || !('PushManager' in window)) {
      el.pushBtn.disabled = true;
      el.pushBtn.textContent = 'Push недоступны';
      return;
    }
    const reg = await navigator.serviceWorker.register(`${BASE_PATH}/sw.js`);
    const sub = await reg.pushManager.getSubscription();
    el.pushBtn.textContent = sub && Notification.permission === 'granted' ? 'Push включены' : 'Включить push';
  }

  async function handleGatePrimary() {
    if (el.gatePrimaryBtn.textContent === 'Включить push') return registerPush();
    try {
      await navigator.clipboard.writeText(location.href);
      showToast('Ссылка скопирована');
    } catch (e) {
      showToast('Не удалось скопировать ссылку');
    }
  }

  function updateOrientationState() {
    const mobile = window.matchMedia('(max-width: 900px)').matches;
    const landscape = window.matchMedia('(orientation: landscape)').matches;
    document.body.classList.toggle('is-landscape', mobile && landscape);
  }

  async function tryLockPortrait() {
    try {
      if (screen.orientation && screen.orientation.lock) await screen.orientation.lock('portrait');
    } catch (e) {}
  }

  el.pushBtn.addEventListener('click', registerPush);
  el.searchInput.addEventListener('input', e => { state.search = e.target.value; applyFilters(); });
  el.filterChips.forEach(btn => btn.addEventListener('click', () => {
    el.filterChips.forEach(b => b.classList.remove('active'));
    btn.classList.add('active');
    state.filter = btn.dataset.filter;
    applyFilters();
  }));
  el.composerForm.addEventListener('submit', e => { e.preventDefault(); sendMessage(); });
  el.messageInput.addEventListener('input', () => {
    el.messageInput.style.height = '48px';
    el.messageInput.style.height = Math.min(el.messageInput.scrollHeight, 160) + 'px';
  });
  el.requestNameBtn.addEventListener('click', () => requestData('name'));
  el.requestPhoneBtn.addEventListener('click', () => requestData('phone'));
  el.requestEmailBtn.addEventListener('click', () => requestData('email'));
  el.copyIdBtn.addEventListener('click', async () => {
    if (!state.currentUserId) return;
    await navigator.clipboard.writeText(state.currentUserId);
    showToast('ID скопирован');
  });
  el.saveClientBtn.addEventListener('click', saveClient);
  el.openSidebarBtn.addEventListener('click', () => el.sidebar.classList.add('open'));
  el.closeSidebarBtn.addEventListener('click', () => el.sidebar.classList.remove('open'));
  el.gatePrimaryBtn.addEventListener('click', handleGatePrimary);
  window.addEventListener('orientationchange', () => { updateOrientationState(); refreshAccessState(); });
  window.addEventListener('resize', updateOrientationState);
  window.addEventListener('focus', () => refreshAccessState());
  document.addEventListener('visibilitychange', () => { if (!document.hidden) { updateOrientationState(); tryLockPortrait(); refreshAccessState(); } });

  updateOrientationState();
  tryLockPortrait();
  updatePushState().catch(console.error);
  refreshAccessState().catch(console.error);
})();
