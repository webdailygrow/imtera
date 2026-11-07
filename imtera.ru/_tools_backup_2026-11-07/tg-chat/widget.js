(function() {
    const API_URL = 'https://tools.imtera.ru/tg-chat/telegram_bot.php';
    const STORAGE_KEY = 'tg_chat_user_id';
    const MESSAGES_KEY = 'tg_chat_history';
    const POLLING_INTERVAL = 2000;

    let userId = localStorage.getItem(STORAGE_KEY);
    if (!userId) {
        userId = 'user_' + Date.now() + '_' + Math.random().toString(36).substring(2, 8);
        localStorage.setItem(STORAGE_KEY, userId);
    }

    let messageHistory = [];
    try { messageHistory = JSON.parse(localStorage.getItem(MESSAGES_KEY)) || []; } catch(e) { messageHistory = []; }
    let lastMessageTime = messageHistory.length ? (messageHistory[messageHistory.length - 1].time || 0) : 0;

    const defaults = {
        themeColor: '#2563eb', headerColor: '#0f172a', accentColor: '#2563eb', textColor: '#0f172a', buttonTextColor: '#ffffff',
        position: 'right', offsetX: 20, offsetY: 20, width: 350, height: 500, borderRadius: 18,
        title: 'Чат с менеджером', subtitle: 'Обычно отвечаем быстро', welcomeMessage: 'Здравствуйте! Чем я могу вам помочь?',
        placeholder: 'Введите сообщение...', sendButtonText: 'Отправить'
    };
    let settings = {...defaults};

    const widgetContainer = document.createElement('div');
    widgetContainer.id = 'tg-chat-widget';
    document.body.appendChild(widgetContainer);

    function renderWidget() {
        widgetContainer.innerHTML = `
        <style>
            #tg-chat-widget { position: fixed; bottom: ${settings.offsetY}px; ${settings.position === 'left' ? 'left' : 'right'}: ${settings.offsetX}px; width: ${settings.width}px; height: ${settings.height}px; background: white; border: 1px solid #dbe3ee; border-radius: ${settings.borderRadius}px; box-shadow: 0 12px 30px rgba(15,23,42,0.18); display: flex; flex-direction: column; font-family: Inter, Arial, sans-serif; z-index: 10000; overflow: hidden; transition: height 0.3s ease; color:${settings.textColor}; }
            #tg-chat-header { background: ${settings.headerColor}; color: white; padding: 14px 16px; cursor: pointer; display:flex; justify-content:space-between; align-items:center; gap:10px; }
            .tg-chat-title{font-weight:700;font-size:16px;line-height:1.2}
            .tg-chat-subtitle{font-size:12px;opacity:.8;margin-top:4px}
            #tg-chat-close { background: rgba(255,255,255,.14); border-radius: 10px; width: 32px; height: 32px; display:flex; align-items:center; justify-content:center; }
            #tg-chat-messages { flex-grow: 1; padding: 16px; overflow-y: auto; background: #f8fafc; display: flex; flex-direction: column; gap:10px; }
            .message { padding: 10px 14px; border-radius: 18px; max-width: 82%; word-wrap: break-word; position: relative; line-height:1.35; }
            .message.user { background: ${settings.themeColor}; color: white; align-self: flex-end; margin-left: auto; }
            .message.manager { background: #ffffff; color: ${settings.textColor}; align-self: flex-start; border:1px solid #e5e7eb; }
            .message-time { font-size: 10px; opacity: 0.6; margin-top: 4px; text-align: right; }
            #tg-chat-input-area { display: grid; grid-template-columns: 1fr auto; gap:10px; padding: 12px; border-top: 1px solid #e5e7eb; background: white; }
            #tg-chat-input { width:100%; border: 1px solid #cbd5e1; border-radius: 14px; padding: 10px 14px; outline: none; font-size: 14px; }
            #tg-chat-send { background: ${settings.accentColor}; color: ${settings.buttonTextColor}; border: none; border-radius: 14px; padding: 10px 18px; cursor: pointer; font-weight: bold; }
            #tg-chat-send:disabled { background: #cbd5e1; cursor: not-allowed; }
            @media (max-width: 768px) { #tg-chat-widget { width: min(calc(100vw - 24px), ${settings.width}px); ${settings.position === 'left' ? 'left' : 'right'}: 12px; bottom: 12px; } }
        </style>
        <div id="tg-chat-header">
            <div><div class="tg-chat-title">${escapeHtml(settings.title)}</div><div class="tg-chat-subtitle">${escapeHtml(settings.subtitle)}</div></div>
            <span id="tg-chat-close">🗕</span>
        </div>
        <div id="tg-chat-messages"></div>
        <div id="tg-chat-input-area">
            <input type="text" id="tg-chat-input" placeholder="${escapeHtml(settings.placeholder)}" disabled>
            <button id="tg-chat-send" disabled>${escapeHtml(settings.sendButtonText)}</button>
        </div>`;

        bindElements();
        loadHistoryToUI();
        inputField.disabled = false;
        sendButton.disabled = false;
    }

    let messagesDiv, inputField, sendButton, closeButton, inputArea, isMinimized = false;
    function bindElements() {
        messagesDiv = document.getElementById('tg-chat-messages');
        inputField = document.getElementById('tg-chat-input');
        sendButton = document.getElementById('tg-chat-send');
        closeButton = document.getElementById('tg-chat-close');
        inputArea = document.getElementById('tg-chat-input-area');
        sendButton.addEventListener('click', onSend);
        inputField.addEventListener('keypress', onKeyPress);
        closeButton.addEventListener('click', toggleMinimize);
    }
    function escapeHtml(value){ return String(value ?? '').replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[m])); }
    function formatTime(timestamp) { const date = new Date(timestamp * 1000); return date.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' }); }
    function addMessageToUI(text, sender, timestamp = null) {
        const messageDiv = document.createElement('div'); messageDiv.classList.add('message', sender);
        const textDiv = document.createElement('div'); textDiv.textContent = text; messageDiv.appendChild(textDiv);
        if (timestamp) { const timeDiv = document.createElement('div'); timeDiv.classList.add('message-time'); timeDiv.textContent = formatTime(timestamp); messageDiv.appendChild(timeDiv); }
        messagesDiv.appendChild(messageDiv); messagesDiv.scrollTop = messagesDiv.scrollHeight;
    }
    function loadHistoryToUI() { messagesDiv.innerHTML = ''; if (messageHistory.length === 0) { addMessageToUI(settings.welcomeMessage, 'manager', Math.floor(Date.now()/1000)-10); } else { messageHistory.forEach(msg => addMessageToUI(msg.text, msg.sender, msg.time)); } }
    function saveMessage(text, sender, time = null) { const message = { text, sender, time: time || Math.floor(Date.now()/1000) }; messageHistory.push(message); localStorage.setItem(MESSAGES_KEY, JSON.stringify(messageHistory)); if (message.time > lastMessageTime) lastMessageTime = message.time; }
    function sendMessageToServer(text) {
        inputField.disabled = true; sendButton.disabled = true;
        const formData = new URLSearchParams(); formData.append('action', 'send'); formData.append('userId', userId); formData.append('message', text);
        fetch(API_URL, { method: 'POST', headers: { 'Content-Type': 'application/x-www-form-urlencoded' }, body: formData.toString() })
            .then(res => res.json())
            .then(data => { if (data.status !== 'ok') addMessageToUI('Ошибка отправки. Попробуйте позже.', 'manager', Math.floor(Date.now()/1000)); })
            .catch(() => addMessageToUI('Ошибка сети. Проверьте подключение.', 'manager', Math.floor(Date.now()/1000)))
            .finally(() => { inputField.disabled = false; sendButton.disabled = false; inputField.focus(); });
    }
    function fetchUpdates() {
        fetch(`${API_URL}?action=getUpdates&userId=${encodeURIComponent(userId)}&last=${lastMessageTime}`)
            .then(res => res.ok ? res.json() : Promise.reject())
            .then(data => {
                if (data.status === 'ok' && data.messages?.length) {
                    data.messages.forEach(msg => {
                        const exists = messageHistory.some(m => m.time === msg.time && m.sender === msg.sender && m.text === msg.text);
                        if (!exists && msg.sender === 'manager') { addMessageToUI(msg.text, msg.sender, msg.time); saveMessage(msg.text, msg.sender, msg.time); }
                    });
                }
            }).catch(() => {});
    }
    function onSend() { const text = inputField.value.trim(); if (!text) return; addMessageToUI(text, 'user', Math.floor(Date.now()/1000)); saveMessage(text, 'user'); sendMessageToServer(text); inputField.value=''; }
    function onKeyPress(e) { if (e.key === 'Enter' && !sendButton.disabled) sendButton.click(); }
    function toggleMinimize() {
        if (!isMinimized) { widgetContainer.style.height = '60px'; messagesDiv.style.display = 'none'; inputArea.style.display = 'none'; closeButton.textContent = '🗖'; }
        else { widgetContainer.style.height = `${settings.height}px`; messagesDiv.style.display = 'flex'; inputArea.style.display = 'grid'; closeButton.textContent = '🗕'; messagesDiv.scrollTop = messagesDiv.scrollHeight; }
        isMinimized = !isMinimized;
    }

    function init() {
        renderWidget();
        setInterval(fetchUpdates, POLLING_INTERVAL);
        setTimeout(fetchUpdates, 1000);
    }

    fetch(`${API_URL}?action=getWidgetSettings&t=${Date.now()}`)
        .then(r => r.ok ? r.json() : Promise.reject())
        .then(data => { if (data.status === 'ok' && data.settings) settings = { ...settings, ...data.settings }; })
        .catch(() => {})
        .finally(init);
})();
