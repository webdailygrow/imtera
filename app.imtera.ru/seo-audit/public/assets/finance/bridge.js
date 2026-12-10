/* ============================================================
 *  bridge.js — связующий слой между SPA «AI Финансы» и ЛК.
 *  Выполняется ДО app.js: кладёт серверный снимок в localStorage,
 *  затем перехватывает saveLocalData и шлёт изменения на сервер.
 *  Один пользователь ЛК = один снимок (мультиарендность — на уровне аккаунтов ЛК).
 * ============================================================ */
(function () {
    'use strict';

    var BOOT = window.__FIN_BOOTSTRAP__ || {};
    var API  = BOOT.apiBase || '/api/finance.php';
    var KEYS = ['transactions', 'categories', 'projects', 'counterparties', 'accounts', 'users', 'automationRules'];

    var state = {
        version: BOOT.version || 0,
        dirty:   false,
        saving:  false,
        timer:   null
    };

    /* ---- 1. Наполняем localStorage снимком (синхронно, до app.js) ---- */
    function populateLocalStorage(doc) {
        doc = doc || {};
        KEYS.forEach(function (k) {
            var v = doc[k];
            localStorage.setItem(k, JSON.stringify(Array.isArray(v) ? v : (v || [])));
        });
        // список бэкапов в localStorage не используем — он на сервере
        try { localStorage.removeItem('appBackups'); } catch (e) {}
        localStorage.removeItem('isDemoData');
        // критично: без installId app.js в автономном режиме вызовет localStorage.clear()
        if (!localStorage.getItem('installId')) {
            localStorage.setItem('installId', 'lk_srv');
        }
        // AI: серверный прокси (ключ DeepSeek прячется на сервере)
        localStorage.setItem('aiProWorkerUrl', location.origin + API + '?action=ai');
        localStorage.setItem('onboarding_done', '1');
    }
    populateLocalStorage(BOOT.doc || {});

    /* ---- 2. Работа с сервером (кука сессии ЛК уходит автоматически) ---- */
    function apiPost(body) {
        return fetch(API, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(body || {}),
            credentials: 'same-origin'
        }).then(function (r) { return r.json().then(function (j) { return { status: r.status, json: j }; }); });
    }

    function collectDoc() {
        var doc = {};
        KEYS.forEach(function (k) {
            try { doc[k] = JSON.parse(localStorage.getItem(k) || '[]'); }
            catch (e) { doc[k] = []; }
        });
        return doc;
    }

    function setSyncStatus(txt, cls) {
        var el = document.getElementById('finSyncDot');
        if (!el) return;
        el.textContent = txt;
        el.className = 'fin-dot ' + (cls || '');
    }

    function pushNow() {
        if (state.saving) return;
        state.saving = true;
        setSyncStatus('● сохранение…', 'saving');
        apiPost({ action: 'save', base_version: state.version, doc: collectDoc() }).then(function (res) {
            state.saving = false;
            if (res.status === 200 && res.json.ok) {
                state.version = res.json.version;
                state.dirty = false;
                setSyncStatus('● сохранено', 'ok');
            } else if (res.status === 409) {
                setSyncStatus('● конфликт версий', 'err');
                alert('Данные изменены в другом окне или на другом устройстве.\nСтраница перезагрузится с актуальной версией.');
                location.reload();
            } else {
                setSyncStatus('● ошибка', 'err');
                console.warn('save failed', res.json);
            }
        }).catch(function (e) {
            state.saving = false;
            setSyncStatus('● нет связи', 'err');
            console.warn('save error', e);
        });
    }

    function schedulePush() {
        state.dirty = true;
        setSyncStatus('● изменения…', 'pending');
        if (state.timer) clearTimeout(state.timer);
        state.timer = setTimeout(pushNow, 1200);
    }

    /* ---- 3. Перехват сохранения приложения ---- */
    function hookSave() {
        if (typeof window.saveLocalData !== 'function') return false;
        if (window.saveLocalData.__hooked) return true;
        var orig = window.saveLocalData;
        window.saveLocalData = function () {
            var r = orig.apply(this, arguments);
            schedulePush();
            return r;
        };
        window.saveLocalData.__hooked = true;
        return true;
    }

    /* ---- 4. Небольшая панель: статус синхронизации, импорт, выход ---- */
    function buildBar() {
        var css = document.createElement('style');
        css.textContent =
            '.fin-bar{position:fixed;top:0;right:0;z-index:999999;display:flex;align-items:center;gap:10px;' +
            'padding:6px 12px;background:rgba(255,255,255,.96);border-bottom-left-radius:10px;' +
            'box-shadow:0 2px 10px rgba(15,23,42,.12);font:13px -apple-system,Segoe UI,Roboto,sans-serif;color:#1e293b}' +
            '.fin-bar button{font:13px inherit;border:1px solid #e2e8f0;border-radius:7px;' +
            'padding:5px 9px;background:#fff;cursor:pointer;color:#1e293b}' +
            '.fin-bar button:hover{background:#f1f5f9}' +
            '.fin-dot{font-size:12px;color:#94a3b8;white-space:nowrap}' +
            '.fin-dot.ok{color:#10b981}.fin-dot.err{color:#ef4444}' +
            '.fin-dot.saving,.fin-dot.pending{color:#f59e0b}';
        document.head.appendChild(css);

        var bar = document.createElement('div');
        bar.className = 'fin-bar';

        var dot = document.createElement('span');
        dot.id = 'finSyncDot'; dot.className = 'fin-dot'; dot.textContent = '● синхронизировано';

        // Кнопки «Обновить из банка» (теперь на вкладке Импорт) и «В кабинет» (меню ЛК) убраны —
        // в баре остаётся только индикатор синхронизации.
        bar.appendChild(dot);
        document.body.appendChild(bar);
    }

    /* ---- 5. Импорт из JSON-выгрузки (бэкап Б24 или export) ---- */
    function importFromFile() {
        var inp = document.createElement('input');
        inp.type = 'file'; inp.accept = '.json,application/json';
        inp.onchange = function () {
            var f = inp.files[0]; if (!f) return;
            var reader = new FileReader();
            reader.onload = function () {
                var doc;
                try {
                    var parsed = JSON.parse(reader.result);
                    doc = parsed.data || parsed;            // поддержка backup {data:{...}} и export {...}
                } catch (e) { alert('Файл не распознан как JSON'); return; }
                if (!doc.transactions) { alert('В файле не найдены операции (transactions)'); return; }
                var n = (doc.transactions || []).length;
                if (!confirm('Импортировать ' + n + ' операций?\nТекущие данные будут заменены.')) return;
                KEYS.forEach(function (k) {
                    if (doc[k] != null) localStorage.setItem(k, JSON.stringify(doc[k]));
                });
                setSyncStatus('● импорт…', 'saving');
                if (typeof window._applyRestoredData === 'function') {
                    window._applyRestoredData(doc);     // перерисует приложение и вызовет saveLocalData → push
                } else {
                    schedulePush();
                    setTimeout(function () { location.reload(); }, 1500);
                }
            };
            reader.readAsText(f);
        };
        inp.click();
    }

    /* ---- 5b. Синхронизация из Модульбанка (серверный запрос к API банка) ---- */
    function syncFromBank(btn) {
        if (!confirm('Подтянуть операции из Модульбанка за последние 90 дней?\nНовые операции добавятся, дубли пропустятся.')) return;
        if (btn) { btn.disabled = true; btn.textContent = 'Загрузка из банка…'; }
        setSyncStatus('● запрос в банк…', 'saving');
        apiPost({ action: 'modulbank_sync' }).then(function (res) {
            if (btn) { btn.disabled = false; btn.textContent = 'Обновить из банка'; }
            if (res.status === 200 && res.json.ok) {
                var j = res.json;
                setSyncStatus('● готово', 'ok');
                alert('Готово.\nДобавлено операций: ' + j.added +
                      '\nПропущено дублей: ' + j.duplicates +
                      '\nНовых контрагентов: ' + j.new_counterparties +
                      '\nПериод: ' + j.from + ' — ' + j.till +
                      '\n\nСтраница обновится.');
                location.reload();
            } else {
                setSyncStatus('● ошибка банка', 'err');
                var e = res.json && res.json.error ? res.json.error : ('HTTP ' + res.status);
                alert('Не удалось получить данные из банка: ' + e +
                      (e === 'no_token' ? '\nТокен Модульбанка не настроен на сервере.' : ''));
            }
        }).catch(function (e) {
            if (btn) { btn.disabled = false; btn.textContent = 'Обновить из банка'; }
            setSyncStatus('● нет связи', 'err');
            alert('Ошибка связи при запросе к банку.');
            console.warn('modulbank sync error', e);
        });
    }

    // Доступ к синхронизации из приложения (кнопка на вкладке Импорт)
    window.finSyncFromBank = syncFromBank;

    /* ---- 6. Запуск ---- */
    function ready() {
        buildBar();
        var tries = 0;
        (function tryHook() {
            if (hookSave()) return;
            if (tries++ < 50) setTimeout(tryHook, 100);
        })();
        window.addEventListener('pagehide', function () {
            if (state.dirty && !state.saving) {
                try {
                    fetch(API, {
                        method: 'POST', keepalive: true,
                        headers: { 'Content-Type': 'application/json' },
                        credentials: 'same-origin',
                        body: JSON.stringify({ action: 'save', base_version: state.version, doc: collectDoc() })
                    });
                } catch (e) {}
            }
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', ready);
    } else {
        ready();
    }
})();
