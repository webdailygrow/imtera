// Битрикс24 API Configuration

// ── Высота iframe (адаптивная) ──
// Контент вкладки скроллится внутри себя, а окно приложения занимает видимую область браузера.
// Высоту окна берём из BX24.getScrollSize() — это размеры области портала Битрикс24.
// Благодаря фиксированной высоте окна 100vh внутри iframe предсказуема,
// панели (position:fixed) стоят на одном месте, страница Б24 не прокручивается.
const APP_HEIGHT_MIN = 620;
const APP_HEIGHT_FALLBACK = 1010;
let _appHeight = APP_HEIGHT_FALLBACK;

function _calcAppHeight() {
    let h = 0;
    // Размер видимой области портала Б24
    try {
        if (typeof BX24 !== 'undefined' && BX24.getScrollSize) {
            const s = BX24.getScrollSize();
            if (s && s.scrollHeight) h = s.scrollHeight;
        }
    } catch(_) {}
    // Запасной вариант: размер окна (работает, если приложение открыто вне iframe)
    if (!h) { try { h = window.innerHeight || 0; } catch(_) {} }
    if (!h) h = APP_HEIGHT_FALLBACK;
    return Math.max(APP_HEIGHT_MIN, Math.round(h));
}

function _fitIframe(delay) {
    if (typeof BX24 === 'undefined') return;
    setTimeout(() => {
        try {
            _appHeight = _calcAppHeight();
            if (BX24.resizeWindow) BX24.resizeWindow(document.documentElement.scrollWidth || 1000, _appHeight);
        } catch(_) {}
    }, delay || 300);
}

// Пересчёт при изменении размеров окна браузера
window.addEventListener('resize', function() {
    clearTimeout(window._resizeFitTimer);
    window._resizeFitTimer = setTimeout(() => _fitIframe(0), 200);
});
let BX24; // было = null: в автономном режиме ЛК null проходил typeof-проверки и валил инициализацию; undefined отсекается корректно
let currentUser = null;
let currentUserId = null; // ID текущего пользователя
let smartProcessId = null;

// Data storage
let transactions = [];
let categories = [];
let projects = [];

// ── AI PRO helpers (defined early — used throughout the app) ─────────────────
function aiProIsConnected() {
    const worker = localStorage.getItem('aiProWorkerUrl') || '';
    return worker.startsWith('http');
}
function aiProGetEndpoint() {
    const worker = localStorage.getItem('aiProWorkerUrl') || '';
    if (worker.startsWith('http')) return { type: 'worker', url: worker };
    return null;
}
function aiShowProModal() {
    const modal = document.getElementById('aiProModal');
    if (!modal) return;
    const connected = aiProIsConnected();
    const disconnectedEl = document.getElementById('aiProModalDisconnected');
    const connectedEl = document.getElementById('aiProModalConnected');
    const inp = document.getElementById('aiProWorkerInput');
    const savedUrl = localStorage.getItem('aiProWorkerUrl') || '';
    if (inp) inp.value = savedUrl;
    if (disconnectedEl) disconnectedEl.style.display = connected ? 'none' : 'block';
    if (connectedEl)    connectedEl.style.display    = connected ? 'block' : 'none';
    const lbl = document.getElementById('aiProWorkerLabel');
    if (lbl && savedUrl) lbl.textContent = savedUrl.length > 60 ? savedUrl.slice(0,57)+'...' : savedUrl;
    openModal('aiProModal');
}
function aiProConnect() {
    const inp = document.getElementById('aiProWorkerInput');
    const url = inp ? inp.value.trim() : '';
    if (!url || !url.startsWith('http')) { showAlert('Введите корректный URL Worker', 'error'); return; }
    localStorage.setItem('aiProWorkerUrl', url);
    document.getElementById('aiProModal').classList.remove('active');
    if (typeof _aiDashTipsLoaded !== 'undefined') _aiDashTipsLoaded = false;
    if (typeof _aiAnalyticsLoaded !== 'undefined') _aiAnalyticsLoaded = false;
    if (typeof aiRefreshDashTips === 'function') aiRefreshDashTips();
    if (typeof aiUpdateProStatus === 'function') aiUpdateProStatus();
    showAlert('✅ AI PRO подключён!', 'success');
}
function aiProDisconnect() {
    if (!confirm('Отключить AI PRO?')) return;
    localStorage.removeItem('aiProWorkerUrl');
    document.getElementById('aiProModal').classList.remove('active');
    if (typeof _aiDashTipsLoaded !== 'undefined') _aiDashTipsLoaded = false;
    if (typeof _aiAnalyticsLoaded !== 'undefined') _aiAnalyticsLoaded = false;
    if (typeof aiRefreshDashTips === 'function') aiRefreshDashTips();
    if (typeof aiUpdateProStatus === 'function') aiUpdateProStatus();
}

// ── Fuzzy match with transliteration (RU↔EN) ─────────────────────────────────
// Used by all dropdowns: category, project, counterparty
const _translit = {
    'а':'a','б':'b','в':'v','г':'g','д':'d','е':'e','ё':'yo','ж':'zh','з':'z',
    'и':'i','й':'j','к':'k','л':'l','м':'m','н':'n','о':'o','п':'p','р':'r',
    'с':'s','т':'t','у':'u','ф':'f','х':'h','ц':'ts','ч':'ch','ш':'sh','щ':'sch',
    'ъ':'','ы':'y','ь':'','э':'e','ю':'yu','я':'ya'
};
const _kbRuEn = 'йцукенгшщзхъфывапролджэячсмитьбю';
const _kbEnRu = 'qwertyuiop[]asdfghjkl;\'zxcvbnm,.';

const _phoneticRuEn = [
    ['дейли','daily'],['дэйли','daily'],['гроу','grow'],['боут','boat'],
    ['аут','out'],['ин','in'],['грю','gro'],['сейл','sale'],['тим','team'],
    ['маркет','market'],['сервис','service'],['девелоп','develop'],
    ['продакт','product'],['менеджер','manager'],['манеджер','manager'],
    ['ей','ai'],['ай','ai'],['ой','oi'],['ею','eu'],
];

function _applyPhonetic(q) {
    let t = q;
    for (const [ru, en] of _phoneticRuEn) {
        t = t.split(ru).join(en);
    }
    return t;
}

function _projectFuzzyMatch(name, query) {
    if (!query) return true;
    const n = name.toLowerCase();
    const q = query.toLowerCase();
    if (n.includes(q)) return true;
    const qPhonetic = _applyPhonetic(q);
    if (n.includes(qPhonetic)) return true;
    const qTranslit = qPhonetic.split('').map(c => _translit[c] || c).join('');
    if (n.includes(qTranslit)) return true;
    const qTranslit2 = q.split('').map(c => c === 'й' ? 'y' : (_translit[c] || c)).join('');
    if (n.includes(qTranslit2)) return true;
    const qLayout = q.split('').map(c => {
        const idx = _kbRuEn.indexOf(c);
        return idx >= 0 ? _kbEnRu[idx] : c;
    }).join('');
    if (n.includes(qLayout)) return true;
    const qLayoutRev = q.split('').map(c => {
        const idx = _kbEnRu.indexOf(c);
        return idx >= 0 ? _kbRuEn[idx] : c;
    }).join('');
    if (n.toLowerCase().includes(qLayoutRev)) return true;
    const words = q.split(/\s+/).filter(w => w.length >= 2);
    for (const word of words) {
        const wt = _applyPhonetic(word).split('').map(c => _translit[c] || c).join('');
        if (wt.length >= 2 && n.includes(wt)) return true;
        const wt2 = word.split('').map(c => c === 'й' ? 'y' : (_translit[c] || c)).join('');
        if (wt2.length >= 2 && n.includes(wt2)) return true;
    }
    return false;
}

let counterparties = [];
let accounts = [];
let users = []; // Пользователи с правами доступа
let automationRules = []; // Правила автоматизации

// Sorting state for projects analytics
let projectsSortColumn = 'income';  // По умолчанию по выручке
let projectsSortDirection = 'desc';


// Initialize Bitrix24 integration
document.addEventListener('DOMContentLoaded', function() {
    try {
        // Инициализация обработчиков вкладок
        document.querySelectorAll('.tab').forEach(button => {
            button.addEventListener('click', function() {
                const tabName = this.getAttribute('data-tab');
                switchTab(tabName, this);
            });
        });
        
        initBitrix24();
        
        // Загружаем данные и ТОЛЬКО ПОСЛЕ загрузки рендерим интерфейс
        if (!window._datePickersInited) { window._datePickersInited = true; initDatePickers(); }
    loadLocalData(function() {
            try {
                // Этот callback вызовется после загрузки данных из BX24
                aiUpdateProStatus(); // обновляем статус AI PRO
                initCurrentUser();
                initCategories();
                setupCategoryAutocomplete();
                
                // Рендерим интерфейс с актуальными данными
                renderDashboard();
                renderTransactions();
                renderCategoriesLists();
                renderProjectsList();
                renderCounterpartiesList();
                renderAccountsList();
                updateFilters();

                // Скрываем индикатор загрузки
                const loadingOverlay = document.getElementById('loadingOverlay');
                if (loadingOverlay) {
                    loadingOverlay.style.display = 'none';
                }

                // Подгоняем высоту iframe под контент
                _fitIframe(500);

                // Показываем онбординг при первом запуске
                checkAndShowOnboarding();

                // Исправляем старые данные бэкапов + авто-бэкап раз в день
                setTimeout(() => { _migrateBackupStorage(); createDailyBackupIfNeeded(); }, 2000);
                
            } catch (error) {
                console.error('Ошибка инициализации интерфейса:', error);
                // Скрываем индикатор даже при ошибке
                const loadingOverlay = document.getElementById('loadingOverlay');
                if (loadingOverlay) {
                    loadingOverlay.style.display = 'none';
                }
            }
        });
    } catch (error) {
        console.error('Ошибка инициализации приложения:', error);
    }
});

// Bitrix24 Integration
function initBitrix24() {
    // Проверяем доступность BX24 глобально
    if (typeof window.BX24 !== 'undefined' && window.BX24) {
        
        BX24 = window.BX24;
        
        // Функция безопасной инициализации
        const safeInit = () => {
            // Дополнительная проверка что BX24.init доступен
            if (typeof BX24.init === 'function') {
                try {
                    BX24.init(function() {
                        
                        // Проверяем первую установку и очищаем если нужно
                        checkFirstInstallAndClear();
                        
                        getCurrentUser();
                        loadSmartProcesses();
                    });
                } catch (error) {
                    console.error('Ошибка инициализации BX24:', error);
                    // Пробуем еще раз через 100мс
                    setTimeout(safeInit, 100);
                }
            } else {
                setTimeout(safeInit, 100);
            }
        };
        
        // Если BX24 уже готов - инициализируем сразу, иначе ждем
        if (typeof BX24.isReady !== 'undefined' && !BX24.isReady()) {
            setTimeout(safeInit, 200);
        } else {
            safeInit();
        }
    } else {
        
        // Проверяем первую установку и очищаем если нужно
        checkFirstInstallAndClear();
    }
}

// Проверка первой установки и очистка данных
function checkFirstInstallAndClear() {
    const installId = 'install_' + Date.now();
    
    // Проверяем был ли уже инициализирован этот экземпляр приложения
    // (BX24 объявлена как null — проверяем на непустоту, иначе в автономном режиме ЛК падаем на null.appOption)
    if (typeof BX24 !== 'undefined' && BX24 && BX24.appOption) {
        BX24.appOption.get('installId', function(savedInstallId) {
            if (!savedInstallId) {
                // Первая установка - очищаем всё
                
                // Очищаем localStorage полностью
                localStorage.clear();
                
                // Сбрасываем массивы в памяти
                transactions = [];
                categories = [];
                projects = [];
                // Сбрасываем онбординг при переустановке
                localStorage.removeItem(_getObKey());
                localStorage.removeItem('obAnswers_' + ((typeof BX24 !== 'undefined' && BX24.getDomain) ? BX24.getDomain() : 'local'));
                
                // Очищаем хранилище Битрикс24
                BX24.appOption.set('transactions', '[]', function() {
                });
                BX24.appOption.set('categories', '[]', function() {
                });
                BX24.appOption.set('projects', '[]', function() {
                });
                
                // Сохраняем ID установки
                BX24.appOption.set('installId', installId, function() {
                });
                
            } else {
            }
        });
    } else {
        // Автономный режим - очищаем только если нет данных
        if (!localStorage.getItem('installId')) {
            localStorage.clear();
            transactions = [];
            categories = [];
            projects = [];
            localStorage.setItem('installId', installId);
        }
    }
}

function getCurrentUser() {
    if (typeof BX24 === 'undefined' || !BX24.isInit || !BX24.isInit()) return;
    
    BX24.callMethod('user.current', {}, function(result) {
        if (result.error()) {
            console.error('Ошибка получения пользователя:', result.error());
        } else {
            currentUser = result.data();
        }
    });
}

function loadSmartProcesses() {
    if (typeof BX24 === 'undefined' || !BX24.isInit || !BX24.isInit()) return;
    
    BX24.callMethod('crm.type.list', {}, function(result) {
        if (result.error()) {
            console.error('Ошибка загрузки смарт-процессов:', result.error());
        } else {
            const types = result.data().types || [];
            const select = document.getElementById('smartProcessSelect');
            
            if (!select) return;
            
            // Очищаем список
            select.innerHTML = '<option value="">Выберите смарт-процесс</option>';
            
            types.forEach(type => {
                const option = document.createElement('option');
                option.value = type.id;
                option.textContent = type.title;
                select.appendChild(option);
                
                // Автоматически выбираем процесс "Финансы" если есть
                if (type.title === 'Финансовые операции' || type.entityTypeId === 'DYNAMIC_FINANCE') {
                    smartProcessId = type.id;
                    select.value = type.id;
                    // НЕ загружаем данные автоматически - пользователь сам импортирует
                    // loadTransactionsFromBitrix();
                }
            });
            
        }
    });
}

function createSmartProcess() {
    if (typeof BX24 === 'undefined' || !BX24.isInit || !BX24.isInit()) {
        showAlert('Функция доступна только при работе с Битрикс24. Откройте приложение через портал Битрикс24.', 'error');
        return;
    }
    
    showAlert('Создание смарт-процесса...', 'success');
    
    const params = {
        title: 'Финансовые операции',
        name: 'FINANCE',
        isCategoriesEnabled: 'Y',
        isStagesEnabled: 'Y',
        isBeginCloseDatesEnabled: 'Y',
        isClientEnabled: 'Y'
    };
    
    BX24.callMethod('crm.type.add', params, function(result) {
        if (result.error()) {
            showAlert('Ошибка создания смарт-процесса: ' + result.error(), 'error');
            console.error('Детали ошибки:', result.error());
        } else {
            smartProcessId = result.data().type.id;
            showAlert('Смарт-процесс успешно создан!', 'success');
            createCustomFields();
            loadSmartProcesses();
        }
    });
}

function createCustomFields() {
    if (!BX24 || !smartProcessId) return;
    
    const fields = [
        {
            FIELD_NAME: 'UF_AMOUNT',
            USER_TYPE_ID: 'double',
            LABEL: 'Сумма',
            MANDATORY: 'Y'
        },
        {
            FIELD_NAME: 'UF_TRANSACTION_TYPE',
            USER_TYPE_ID: 'enumeration',
            LABEL: 'Тип операции',
            LIST: [
                {VALUE: 'Доход', DEF: 'N'},
                {VALUE: 'Расход', DEF: 'Y'}
            ]
        },
        {
            FIELD_NAME: 'UF_CATEGORY',
            USER_TYPE_ID: 'string',
            LABEL: 'Статья'
        },
        {
            FIELD_NAME: 'UF_PROJECT',
            USER_TYPE_ID: 'string',
            LABEL: 'Проект'
        },
        {
            FIELD_NAME: 'UF_COUNTERPARTY',
            USER_TYPE_ID: 'string',
            LABEL: 'Контрагент'
        },
        {
            FIELD_NAME: 'UF_INN',
            USER_TYPE_ID: 'string',
            LABEL: 'ИНН'
        },
        {
            FIELD_NAME: 'UF_CURRENCY',
            USER_TYPE_ID: 'string',
            LABEL: 'Валюта'
        }
    ];
    
    fields.forEach(field => {
        BX24.callMethod('crm.item.userfield.add', {
            entityTypeId: smartProcessId,
            fields: field
        }, function(result) {
            if (result.error()) {
                console.error('Ошибка создания поля:', result.error());
            }
        });
    });
}

function loadTransactionsFromBitrix() {
    if (typeof BX24 === 'undefined' || !BX24.isInit || !BX24.isInit() || !smartProcessId) return;
    
    
    BX24.callMethod('crm.item.list', {
        entityTypeId: smartProcessId,
        select: ['*', 'UF_*']
    }, function(result) {
        if (result.error()) {
            console.error('Ошибка загрузки операций:', result.error());
        } else {
            const items = result.data().items || [];
            transactions = items.map(item => ({
                id: item.id,
                date: item.createdTime ? item.createdTime.split('T')[0] : new Date().toISOString().split('T')[0],
                description: item.title || 'Операция',
                amount: parseFloat(item.ufAmount) || 0,
                type: item.ufTransactionType === 'Доход' ? 'income' : 'expense',
                category: item.ufCategory || '',
                project: item.ufProject || '',
                counterparty: item.ufCounterparty || '',
                inn: item.ufInn || '',
                currency: item.ufCurrency || 'RUR'
            }));
            
            
            saveLocalData();
            renderDashboard();
            renderTransactions();
        }
    });
}

function saveTransactionToBitrix(transaction) {
    if (typeof BX24 === 'undefined' || !BX24.isInit || !BX24.isInit() || !smartProcessId) {
        // Сохраняем локально если нет подключения к Битрикс24
        saveLocalData();
        return;
    }
    
    const fields = {
        title: transaction.description,
        ufAmount: transaction.amount,
        ufTransactionType: transaction.type === 'income' ? 'Доход' : 'Расход',
        ufCategory: transaction.category,
        ufProject: transaction.project,
        ufCounterparty: transaction.counterparty,
        ufInn: transaction.inn,
        ufCurrency: transaction.currency
    };
    
    if (transaction.id) {
        // Update existing
        BX24.callMethod('crm.item.update', {
            entityTypeId: smartProcessId,
            id: transaction.id,
            fields: fields
        }, function(result) {
            if (result.error()) {
                console.error('Ошибка обновления:', result.error());
                showAlert('Ошибка обновления: ' + result.error(), 'error');
            } else {
                showAlert('Операция успешно обновлена', 'success');
            }
        });
    } else {
        // Create new
        BX24.callMethod('crm.item.add', {
            entityTypeId: smartProcessId,
            fields: fields
        }, function(result) {
            if (result.error()) {
                console.error('Ошибка создания:', result.error());
                showAlert('Ошибка создания: ' + result.error(), 'error');
            } else {
                transaction.id = result.data().item.id;
                showAlert('Операция успешно создана', 'success');
                saveLocalData();
            }
        });
    }
}

function syncWithBitrix() {
    if (typeof BX24 === 'undefined' || !BX24.isInit || !BX24.isInit()) {
        showAlert('Функция доступна только при работе с Битрикс24. Откройте приложение через портал.', 'error');
        return;
    }
    
    // Синхронизируем все локальные операции с Битрикс24
    transactions.forEach(transaction => {
        if (!transaction.id) {
            saveTransactionToBitrix(transaction);
        }
    });
    
    showAlert('Синхронизация запущена', 'success');
}

function testConnection() {
    if (typeof BX24 === 'undefined' || !BX24.isInit || !BX24.isInit()) {
        showAlert('❌ Битрикс24 API не подключен. Откройте приложение через портал Битрикс24.', 'error');
        return;
    }
    
    BX24.callMethod('app.info', {}, function(result) {
        if (result.error()) {
            showAlert('Ошибка подключения: ' + result.error(), 'error');
        } else {
            const info = result.data();
            showAlert('✅ Подключение успешно! Домен: ' + BX24.getDomain(), 'success');
        }
    });
}

// Local storage functions
function saveLocalData(onSaved) {

    // Сохраняем в localStorage с обработкой quota
    const _now = new Date().toISOString();
    const _doSave = () => {
        localStorage.setItem('transactions', JSON.stringify(transactions));
        localStorage.setItem('categories', JSON.stringify(categories));
        localStorage.setItem('projects', JSON.stringify(projects));
        localStorage.setItem('counterparties', JSON.stringify(counterparties));
        localStorage.setItem('accounts', JSON.stringify(accounts));
        localStorage.setItem('users', JSON.stringify(users));
        localStorage.setItem('automationRules', JSON.stringify(automationRules));
        localStorage.setItem('lastUpdate', _now);
    };

    try {
        _doSave();
    } catch(e) {
        if (e.name === 'QuotaExceededError') {
            // Освобождаем место за счёт бэкапов
            console.warn('Quota exceeded — урезаем бэкапы');
            try {
                const all = JSON.parse(localStorage.getItem('appBackups') || '[]');
                // Оставляем только 3 последних ручных бэкапа
                const trimmed = all.filter(b => b.type !== 'auto').slice(0, 3);
                localStorage.setItem('appBackups', JSON.stringify(trimmed));
                _doSave(); // повторная попытка
            } catch(e2) {
                try { localStorage.removeItem('appBackups'); _doSave(); }
                catch(e3) { console.error('Не удалось сохранить даже после очистки:', e3); }
            }
        } else { throw e; }
    }

    // Вызываем callback сразу после localStorage — не ждём BX24 Disk
    if (typeof onSaved === 'function') onSaved();

    // Если BX24 доступен, сохраняем в Disk (облачное хранилище)
    if (typeof BX24 !== 'undefined' && BX24.callMethod) {
        
        const appData = {
            transactions: transactions,
            categories: categories,
            projects: projects,
            counterparties: counterparties,
            accounts: accounts,
            users: users,
            automationRules: automationRules,
            lastUpdate: _now,
            updatedBy: currentUserId || 'unknown'
        };
        
        const dataString = JSON.stringify(appData);
        
        // Проверяем размер (лимит ~10MB для Disk)
        if (dataString.length > 10000000) {
            showAlert('Предупреждение: объем данных превышает лимит синхронизации', 'warning');
            return;
        }
        
        // Сохраняем в корневую папку приложения на Disk
        const fileName = 'finance_app_data.json';
        const fileContent = btoa(unescape(encodeURIComponent(dataString))); // Кодируем в base64
        
        
        // Получаем папку хранения приложения
        BX24.callMethod('disk.storage.getlist', {}, function(storageResult) {
            if (storageResult.error()) {
                console.error('❌ Ошибка получения хранилища Disk:', storageResult.error());
                return;
            }
            
            const storages = storageResult.data();
            
            // Ищем хранилище приложения или общее
            let appStorage = storages.find(s => s.ENTITY_TYPE === 'app') || storages[0];
            
            if (!appStorage) {
                console.error('❌ Хранилище Disk не найдено');
                return;
            }
            
            
            // Ищем существующий файл
            BX24.callMethod('disk.folder.getchildren', {
                id: appStorage.ROOT_OBJECT_ID
            }, function(folderResult) {
                if (folderResult.error()) {
                    console.error('❌ Ошибка чтения папки:', folderResult.error());
                    return;
                }
                
                const items = folderResult.data();
                const existingFile = items.find(item => item.NAME === fileName);
                
                if (existingFile) {
                    
                    // Обновляем файл
                    BX24.callMethod('disk.file.uploadversion', {
                        id: existingFile.ID,
                        fileContent: fileContent,
                        generateUniqueName: false
                    }, function(updateResult) {
                        if (updateResult.error()) {
                            console.error('❌ Ошибка обновления файла:', updateResult.error());
                        } else {
                        }
                    });
                } else {
                    
                    // Создаем новый файл
                    BX24.callMethod('disk.folder.uploadfile', {
                        id: appStorage.ROOT_OBJECT_ID,
                        data: {
                            NAME: fileName
                        },
                        fileContent: fileContent
                    }, function(createResult) {
                        if (createResult.error()) {
                            console.error('❌ Ошибка создания файла:', createResult.error());
                        } else {
                        }
                    });
                }
            });
        });
    } else {
    }
}

// Восстанавливает splitChildren из parentId ссылок и снимает isSplit если детей нет
function _repairSplitChildren() {
    const parentById = {};
    transactions.forEach(t => { if (t.isSplit) { parentById[t.id] = t; t.splitChildren = []; } });
    transactions.forEach(t => {
        if (t.parentId) {
            const p = parentById[t.parentId] ||
                Object.values(parentById).find(p => String(p.id) === String(t.parentId));
            if (p) { if (!p.splitChildren.includes(t.id)) p.splitChildren.push(t.id); t.parentId = p.id; }
        }
    });
    transactions.forEach(t => {
        if (t.isSplit && (!t.splitChildren || t.splitChildren.length === 0)) {
            t.isSplit = false; delete t.splitChildren;
        }
    });
}

function loadLocalData(callback) {
    
    // Флаг завершения загрузки
    let loadingComplete = false;
    
    // Сначала загружаем из localStorage (синхронно) - это fallback
    const savedTransactions = localStorage.getItem('transactions');
    const savedCategories = localStorage.getItem('categories');
    const savedProjects = localStorage.getItem('projects');
    const savedCounterparties = localStorage.getItem('counterparties');
    const savedAccounts = localStorage.getItem('accounts');
    const savedUsers = localStorage.getItem('users');
    const savedAutomationRules = localStorage.getItem('automationRules');
    
    let hasLocalData = false;
    
    if (savedTransactions) {
        transactions = JSON.parse(savedTransactions);
        // Миграция: исправляем float ID (от Date.now() + Math.random()) → integer
        let needsMigration = false;
        const idMap = {};
        transactions.forEach(function(t) {
            if (!Number.isInteger(t.id)) {
                const newId = Math.round(t.id) || (Date.now() + Math.floor(Math.random() * 9999));
                idMap[t.id] = newId;
                t.id = newId;
                needsMigration = true;
            }
        });
        if (needsMigration) {
            // Обновляем parentId и splitChildren ссылки
            transactions.forEach(function(t) {
                if (t.parentId && idMap[t.parentId]) t.parentId = idMap[t.parentId];
                if (t.splitChildren) {
                    t.splitChildren = t.splitChildren.map(function(cid) {
                        return idMap[cid] !== undefined ? idMap[cid] : cid;
                    });
                }
            });
        }
        migrateDates();
        recalculatePlannedStatus();
        _repairSplitChildren();
        hasLocalData = true;
    }
    if (savedCategories) {
        categories = JSON.parse(savedCategories);
        hasLocalData = true;
    }
    if (savedProjects) {
        projects = JSON.parse(savedProjects);
        hasLocalData = true;
    }
    if (savedCounterparties) {
        counterparties = JSON.parse(savedCounterparties);
        hasLocalData = true;
    }
    if (savedAccounts) {
        accounts = JSON.parse(savedAccounts);
        hasLocalData = true;
    }
    if (savedUsers) {
        users = JSON.parse(savedUsers);
        hasLocalData = true;
    }
    if (savedAutomationRules) {
        automationRules = JSON.parse(savedAutomationRules);
    }
    
    // Если есть локальные данные - показываем их сразу (быстрый старт)
    if (hasLocalData) {
        _migrateBackupStorage(); // исправляем старый лимит бэкапов синхронно
        loadingComplete = true;
        if (callback) callback();
    }
    
    // Таймаут на случай если BX24 не отвечает (например, первая загрузка)
    const loadingTimeout = setTimeout(function() {
        if (!loadingComplete) {
            loadingComplete = true;
            if (callback) callback();
        }
    }, 2000); // 2 секунды максимум (было 3)
    
    // Если BX24 доступен, загружаем данные оттуда (ПРИОРИТЕТ)
    if (typeof BX24 !== 'undefined' && BX24.callMethod) {
        
        const fileName = 'finance_app_data.json';
        
        
        // Получаем папку хранения приложения
        BX24.callMethod('disk.storage.getlist', {}, function(storageResult) {
            if (storageResult.error()) {
                console.error('❌ Ошибка получения хранилища Disk:', storageResult.error());
                clearTimeout(loadingTimeout);
                
                if (!loadingComplete) {
                    loadingComplete = true;
                    if (callback) callback();
                }
                return;
            }
            
            const storages = storageResult.data();
            
            let appStorage = storages.find(s => s.ENTITY_TYPE === 'app') || storages[0];
            
            if (!appStorage) {
                console.error('❌ Хранилище Disk не найдено');
                clearTimeout(loadingTimeout);
                
                if (!loadingComplete) {
                    loadingComplete = true;
                    if (callback) callback();
                }
                return;
            }
            
            
            // Ищем файл с данными
            BX24.callMethod('disk.folder.getchildren', {
                id: appStorage.ROOT_OBJECT_ID
            }, function(folderResult) {
                if (folderResult.error()) {
                    console.error('❌ Ошибка чтения папки:', folderResult.error());
                    clearTimeout(loadingTimeout);
                    
                    if (!loadingComplete) {
                        loadingComplete = true;
                        if (callback) callback();
                    }
                    return;
                }
                
                const items = folderResult.data();
                const dataFile = items.find(item => item.NAME === fileName);
                
                if (!dataFile) {
                    
                    // Создаем демо-данные при первой установке
                    createDemoData();
                    
                    clearTimeout(loadingTimeout);
                    
                    if (!loadingComplete) {
                        loadingComplete = true;
                        if (callback) callback();
                    }
                    return;
                }
                
                
                // Загружаем содержимое файла
                BX24.callMethod('disk.file.get', {
                    id: dataFile.ID
                }, function(fileResult) {
                    try {
                        if (fileResult.error()) {
                            console.error('❌ Ошибка загрузки файла:', fileResult.error());
                            clearTimeout(loadingTimeout);
                            
                            if (!loadingComplete) {
                                loadingComplete = true;
                                if (callback) callback();
                            }
                            return;
                        }
                        
                        const file = fileResult.data();
                        
                        // Загружаем содержимое файла через URL
                        fetch(file.DOWNLOAD_URL)
                            .then(response => response.text())
                            .then(dataString => {
                                
                                const appData = JSON.parse(dataString);
                                
                                let hasNewData = false;
                                
                                // Загружаем из Disk только если версия СТРОГО новее чем в localStorage
                                const diskTime = appData.lastUpdate ? new Date(appData.lastUpdate).getTime() : 0;
                                const localTimeStr = localStorage.getItem('lastUpdate');
                                const localTime = localTimeStr ? new Date(localTimeStr).getTime() : 0;
                                
                                if (diskTime > localTime) {
                                    // Disk версия новее — загружаем из неё
                                    if (appData.transactions) {
                                        transactions = appData.transactions;
                                        migrateDates();
                                        recalculatePlannedStatus();
                                        _repairSplitChildren();
                                        localStorage.setItem('transactions', JSON.stringify(transactions));
                                        hasNewData = true;
                                    }
                                } else {
                                    // localStorage актуален (равен или новее Disk)
                                    const localTx = localStorage.getItem('transactions');
                                    if (localTx) { transactions = JSON.parse(localTx); migrateDates(); _repairSplitChildren(); }
                                    hasNewData = true;
                                }
                                if (appData.categories) {
                                    categories = appData.categories;
                                    localStorage.setItem('categories', JSON.stringify(categories));
                                    hasNewData = true;
                                }
                                if (appData.projects) {
                                    projects = appData.projects;
                                    localStorage.setItem('projects', JSON.stringify(projects));
                                    hasNewData = true;
                                }
                                if (appData.counterparties) {
                                    counterparties = appData.counterparties;
                                    localStorage.setItem('counterparties', JSON.stringify(counterparties));
                                    hasNewData = true;
                                }
                                if (appData.accounts) {
                                    accounts = appData.accounts;
                                    localStorage.setItem('accounts', JSON.stringify(accounts));
                                    hasNewData = true;
                                }
                                if (appData.users) {
                                    users = appData.users;
                                    localStorage.setItem('users', JSON.stringify(users));
                                    if (appData.automationRules) {
                                        automationRules = appData.automationRules;
                                        localStorage.setItem('automationRules', JSON.stringify(automationRules));
                                    }
                                    hasNewData = true;
                                }
                                
                                // Отмена таймаута
                                clearTimeout(loadingTimeout);
                                
                                // Если это была первая загрузка
                                if (!loadingComplete) {
                                    loadingComplete = true;
                                    
                                    renderDashboard();
                                    renderTransactions();
                                    updateFilters();
                                    renderUsersList();
                                    
                                    
                                    if (callback) callback();
                                } else if (hasNewData) {
                                    
                                    renderDashboard();
                                    renderTransactions();
                                    updateFilters();
                                    renderUsersList();
                                }
                            })
                            .catch(error => {
                                console.error('❌ Ошибка загрузки содержимого файла:', error);
                                clearTimeout(loadingTimeout);
                                
                                if (!loadingComplete) {
                                    loadingComplete = true;
                                    if (callback) callback();
                                }
                            });
                        
                    } catch (error) {
                        console.error('❌ Ошибка обработки данных:', error);
                        clearTimeout(loadingTimeout);
                        
                        if (!loadingComplete) {
                            loadingComplete = true;
                            if (callback) callback();
                        }
                    }
                });
            });
        });
    } else {
        // Если BX24 недоступен
        clearTimeout(loadingTimeout);
        
        if (!loadingComplete) {
            loadingComplete = true;
            if (callback) callback();
        }
    }
}
// Миграция дат DD.MM.YYYY → YYYY-MM-DD для всех транзакций
function migrateDates() {
    let count = 0;
    transactions.forEach(function(t) {
        const fix = function(d) {
            if (!d) return d;
            const m = String(d).match(/^(\d{2})\.(\d{2})\.(\d{4})$/);
            if (m) { count++; return m[3] + '-' + m[2] + '-' + m[1]; }
            return d;
        };
        t.date = fix(t.date);
        if (t.accrualDate) t.accrualDate = fix(t.accrualDate);
    });
    if (count > 0) localStorage.setItem('transactions', JSON.stringify(transactions));
}

// Ручной запуск миграции из кнопки в настройках
function runManualMigration() {
    const before = transactions.filter(t => /^\d{2}\.\d{2}\.\d{4}$/.test(t.date || '')).length;
    migrateDates();
    recalculatePlannedStatus();
    saveLocalData();
    renderTransactions();
    renderDashboard();
    if (before > 0) {
        showAlert('✅ Исправлено дат: ' + before + '. Операции теперь отображаются.', 'success');
    } else {
        showAlert('Даты уже в правильном формате (' + transactions.length + ' операций)', 'success');
    }
}

// Функция пересчёта статуса isPlanned для всех транзакций
// Вызывается после загрузки данных, т.к. дата "сегодня" могла измениться
function recalculatePlannedStatus() {
    const today = new Date();
    today.setHours(0, 0, 0, 0);

    transactions.forEach(t => {
        // Пересчитываем только если isPlanned не задано явно (undefined)
        // Если пользователь установил isPlanned = true или false вручную — не трогаем
        if (t.isPlanned === undefined) {
            const transactionDate = new Date(t.date);
            transactionDate.setHours(0, 0, 0, 0);
            t.isPlanned = transactionDate > today;
        }
    });
}

// UI Functions
function switchTab(tabName, buttonElement) {

    // Hide all tabs
    document.querySelectorAll('.tab-content').forEach(tab => {
        tab.classList.remove('active');
    });

    // Remove active class from all tab buttons
    document.querySelectorAll('.tab').forEach(button => {
        button.classList.remove('active');
    });

    // Show selected tab
    const tabContent = document.getElementById(tabName);
    if (tabContent) {
        tabContent.classList.add('active');
    }

    // Mark button as active
    if (buttonElement) {
        buttonElement.classList.add('active');
    }

    // Подгоняем высоту iframe после рендера контента
    _fitIframe(150);
    _fitIframe(600);

    // Render content based on tab — синхронизируем период перед рендером
    switch(tabName) {
        case 'dashboard':
            renderDashboard();
            break;
        case 'transactions':
            renderTransactions();
            break;
        case 'analytics':
            renderAnalytics();
            break;
        case 'ai_analytics':
            renderAiAnalyticsPage();
            break;
        case 'reports':
            initReportsFilters();
            applySessionPeriodToReports();
            renderProfitLossReport();
            break;
        case 'settings':
            renderCategoriesLists();
            renderProjectsList();
            renderCounterpartiesList();
            renderAccountsList();
            renderUsersList();
            renderAutomationRules();

            break;


    }
}


// Проверяем, исключена ли операция из P&L (статья помечена "Не учитывать в P&L")
function _isExcludedFromPL(transaction) {
    if (!transaction.category) return false;
    const cat = categories.find(c => c.name === transaction.category && c.type === transaction.type);
    if (!cat) {
        // Fallback: find by name only
        const catAny = categories.find(c => c.name === transaction.category);
        return catAny ? !!catAny.excludeFromPL : false;
    }
    return !!cat.excludeFromPL;
}
function renderDashboard() {
    // Получаем выбранный счет, проект и статус из фильтров
    const selectedAccount = document.getElementById('dashboardAccountFilter') ? 
        document.getElementById('dashboardAccountFilter').value : 'all';
    const selectedProject = document.getElementById('dashboardProjectFilter') ? 
        document.getElementById('dashboardProjectFilter').value : 'all';
    const selectedStatus = document.getElementById('dashboardStatusFilter') ? 
        document.getElementById('dashboardStatusFilter').value : 'all';
    
    // Получаем диапазон дат для фильтрации
    const { dateFrom, dateTo } = getDashboardDateRange();
    
    // Фильтруем транзакции по выбранному счету, проекту, статусу и периоду
    // Исключаем родителя разбитой операции (isSplit=true) — дочерние части несут реальные суммы
    let filteredTransactions = transactions.filter(t => !t.isSplit);
    
    // ✅ Применяем фильтрацию по правам доступа СРАЗУ
    filteredTransactions = filterTransactionsByPermissions(filteredTransactions);
    
    // Фильтр по периоду — строковое сравнение YYYY-MM-DD, без Date объектов
    const toDateStr = function(v) {
        if (!v) return '';
        if (typeof v === 'string') return v.slice(0, 10);
        // Date объект — используем локальную дату, НЕ toISOString (UTC баг в UTC+3)
        return v.getFullYear() + '-' + String(v.getMonth()+1).padStart(2,'0') + '-' + String(v.getDate()).padStart(2,'0');
    };
    const dateFromStr = toDateStr(dateFrom);
    const dateToStr   = toDateStr(dateTo);
    filteredTransactions = filteredTransactions.filter(t => {
        const d = (t.date || '').slice(0, 10);
        return d >= dateFromStr && d <= dateToStr;
    });
    
    if (selectedAccount !== 'all') {
        filteredTransactions = filteredTransactions.filter(t => 
            (t.account || 'Основной счет') === selectedAccount
        );
    }
    if (selectedProject !== 'all') {
        filteredTransactions = filteredTransactions.filter(t => 
            (t.project || '') === selectedProject
        );
    }
    if (selectedStatus === 'planned') {
        filteredTransactions = filteredTransactions.filter(t => t.isPlanned === true);
    } else if (selectedStatus === 'actual') {
        filteredTransactions = filteredTransactions.filter(t => t.isPlanned === false || t.isPlanned === undefined);
    }
    
    const income = filteredTransactions.filter(t => t.type === 'income' && !_isExcludedFromPL(t)).reduce((sum, t) => sum + t.amount, 0);
    const expense = filteredTransactions.filter(t => t.type === 'expense' && !_isExcludedFromPL(t)).reduce((sum, t) => sum + t.amount, 0);
    const netProfit = income - expense;
    
    // Расчет рентабельности: (Прибыль / Доходы) * 100
    // Если доходов нет, но есть расходы - рентабельность отрицательная 100%
    let profitability = 0;
    if (income > 0) {
        profitability = (netProfit / income) * 100;
    } else if (expense > 0) {
        profitability = -100;
    }
    
    // Подсчет денег по счетам - С учетом прав доступа
    // Исключаем родителя разбитой операции (isSplit=true)
    const accountBalances = {};
    let actualTransactionsOnly = transactions.filter(t => 
        (t.isPlanned === false || t.isPlanned === undefined) && !t.isSplit
    );
    // ✅ Применяем фильтрацию по правам
    actualTransactionsOnly = filterTransactionsByPermissions(actualTransactionsOnly);
    
    // Инициализируем балансы начальными остатками
    accounts.forEach(acc => {
        accountBalances[acc.name] = acc.initialBalance || 0;
    });
    
    const _knownAccountNames = new Set(accounts.map(a => a.name));

    actualTransactionsOnly.forEach(t => {
        if (t.type === 'transfer') {
            // Для перевода: только если счёт есть в справочнике
            const fromAccount = t.fromAccount;
            const toAccount = t.toAccount;
            if (fromAccount && _knownAccountNames.has(fromAccount)) {
                if (!accountBalances[fromAccount]) accountBalances[fromAccount] = 0;
                accountBalances[fromAccount] -= t.amount;
            }
            if (toAccount && _knownAccountNames.has(toAccount)) {
                if (!accountBalances[toAccount]) accountBalances[toAccount] = 0;
                accountBalances[toAccount] += t.amount;
            }
        } else {
            // Обычные операции — только если счёт есть в справочнике
            const account = t.account;
            if (!account || !_knownAccountNames.has(account)) return;
            if (!accountBalances[account]) accountBalances[account] = 0;
            if (t.type === 'income') {
                accountBalances[account] += t.amount;
            } else {
                accountBalances[account] -= t.amount;
            }
        }
    });
    
    // Деньги бизнеса ВСЕГДА показываем реальный остаток по всем счетам (без учета фильтра)
    const totalMoney = Object.values(accountBalances).reduce((sum, val) => sum + val, 0);
    
    document.getElementById('totalIncome').textContent = formatCurrency(income);
    document.getElementById('totalExpense').textContent = formatCurrency(expense);
    
    const netProfitEl = document.getElementById('netProfit');
    if (netProfitEl) {
        netProfitEl.textContent = formatCurrency(netProfit);
    }
    
    const profitabilityEl = document.getElementById('profitability');
    if (profitabilityEl) {
        const profitText = profitability.toFixed(1) + '%';
        profitabilityEl.textContent = profitText;
        // Меняем цвет в зависимости от рентабельности
        if (profitability > 0) {
            profitabilityEl.style.color = '#10b981';
        } else if (profitability < 0) {
            profitabilityEl.style.color = '#ef4444';
        } else {
            profitabilityEl.style.color = '#64748b';
        }
    }
    
    const totalMoneyEl = document.getElementById('totalMoney');
    if (totalMoneyEl) {
        totalMoneyEl.textContent = formatCurrency(totalMoney);
    }
    
    // Обновляем список счетов в фильтре
    updateAccountFilter(accountBalances);
    
    // Обновляем список проектов в фильтре
    updateDashboardProjectFilter();
    
    // Отображение разбивки по счетам
    const accountsDiv = document.getElementById('accountsBreakdown');
    // Обновляем визуальное состояние карточки "Деньги бизнеса"
    const totalCard = document.getElementById('totalMoneyCard');
    if (totalCard) {
        if (selectedAccount === 'all') {
            totalCard.style.opacity = '1';
            totalCard.style.boxShadow = '0 0 0 3px rgba(255,255,255,0.4), 0 2px 8px rgba(0,0,0,0.15)';
        } else {
            totalCard.style.opacity = '0.6';
            totalCard.style.boxShadow = '0 2px 4px rgba(0,0,0,0.1)';
        }
    }
    if (accountsDiv) {
        accountsDiv.innerHTML = '';
        if (Object.keys(accountBalances).length > 0) {
            Object.entries(accountBalances).forEach(([account, balance]) => {
                const accountCard = document.createElement('div');
                const isSelected = selectedAccount === account;
                accountCard.style.cssText = `background: ${isSelected ? '#e0e7ff' : '#f8fafc'}; padding: 15px; border-radius: 8px; border-left: 4px solid ${isSelected ? '#667eea' : '#cbd5e1'}; cursor: pointer; transition: all 0.2s;`;
                accountCard.onclick = () => {
                    document.getElementById('dashboardAccountFilter').value = account;
                    filterDashboardByAccount();
                };
                accountCard.onmouseover = () => {
                    if (!isSelected) accountCard.style.background = '#f1f5f9';
                };
                accountCard.onmouseout = () => {
                    if (!isSelected) accountCard.style.background = '#f8fafc';
                };
                accountCard.innerHTML = `
                    <div style="font-size: 13px; color: #64748b; margin-bottom: 5px;">${account}</div>
                    <div style="font-size: 20px; font-weight: 700; color: ${balance >= 0 ? '#10b981' : '#ef4444'};">${formatCurrency(balance)}</div>
                `;
                accountsDiv.appendChild(accountCard);
            });
        } else {
            accountsDiv.innerHTML = '<div style="color: #94a3b8; text-align: center; padding: 20px;">Нет данных по счетам</div>';
        }
    }
    
    updateChartPeriod();
    
    // Безопасный вызов функций рендеринга виджетов
    try {
        renderCategoryChart();
    } catch (e) {
        console.error('Error rendering category chart:', e);
    }
    
    try {
        renderIncomeChart();
    } catch (e) {
        console.error('Error rendering income chart:', e);
    }
    // Show AI tips panel if worker is configured
    setTimeout(aiShowDashTips, 500);
}

// Обновление списка счетов в фильтре
function updateAccountFilter(accountBalances) {
    const filterSelect = document.getElementById('dashboardAccountFilter');
    if (!filterSelect) return;
    
    const currentValue = filterSelect.value;
    filterSelect.innerHTML = '<option value="all">Все счета</option>';
    
    Object.keys(accountBalances).sort().forEach(account => {
        const option = document.createElement('option');
        option.value = account;
        option.textContent = account;
        filterSelect.appendChild(option);
    });
    
    // Восстанавливаем выбранное значение
    if (currentValue && (currentValue === 'all' || accountBalances[currentValue])) {
        filterSelect.value = currentValue;
    }
}

// Функция обновления фильтра проектов на дашборде
function updateDashboardProjectFilter() {
    const filterSelect = document.getElementById('dashboardProjectFilter');
    if (!filterSelect) return;
    
    const currentValue = filterSelect.value;
    filterSelect.innerHTML = '<option value="all">Все проекты</option>';
    
    // Только проекты из справочника
    const registryProjects = projects
        .map(p => typeof p === 'string' ? p : p.name)
        .filter(Boolean)
        .sort((a, b) => a.localeCompare(b, 'ru'));
    
    registryProjects.forEach(project => {
        const option = document.createElement('option');
        option.value = project;
        option.textContent = project;
        filterSelect.appendChild(option);
    });
    
    if (currentValue && (currentValue === 'all' || registryProjects.includes(currentValue))) {
        filterSelect.value = currentValue;
    }
}

// Функция фильтрации дашборда по счету
function setDashboardAccountAll() {
    const filter = document.getElementById('dashboardAccountFilter');
    if (filter) { filter.value = 'all'; filterDashboardByAccount(); }
}

function filterDashboardByAccount() {
    renderDashboard();
}

function updateChartPeriod() {
    const { dateFrom, dateTo } = getDashboardDateRange();
    const fr = typeof dateFrom === 'string' ? new Date(dateFrom) : dateFrom;
    const to = typeof dateTo   === 'string' ? new Date(dateTo)   : dateTo;
    const diffDays = Math.ceil(Math.abs(to - fr) / 86400000);
    const groupBy = diffDays <= 30 ? 'day' : (diffDays <= 90 ? 'week' : 'month');

    // Update label
    const lbl = document.getElementById('chartGroupLabel');
    if (lbl) lbl.textContent = groupBy === 'day' ? 'по дням' : groupBy === 'week' ? 'по неделям' : 'по месяцам';

    renderMonthlyChart(groupBy);
}

// ── Chart metrics config (per guideline) ──────────────────────
var _CM = {
    balance:  { lbl: 'Баланс',  col: '#667eea', type: 'line', yAxis: 'yBalance' },
    income:   { lbl: 'Доходы',  col: '#22c55e', type: 'bar',  yAxis: 'yCnt' },
    expense:  { lbl: 'Расходы', col: '#ef4444', type: 'bar',  yAxis: 'yCnt' },
};
var _activeMetrics = ['balance'];

function _toggleChartMetric(key) {
    const idx = _activeMetrics.indexOf(key);
    if (idx === -1) {
        _activeMetrics.push(key);
    } else if (_activeMetrics.length > 1) {
        _activeMetrics.splice(idx, 1);
    }
    _renderChartChips();
    updateChartPeriod();
}

function _renderChartChips() {
    const bar = document.getElementById('chartMetricChips');
    if (!bar) return;
    bar.innerHTML = Object.entries(_CM).map(([key, m]) => {
        const on = _activeMetrics.includes(key);
        const bg = on ? (m.col + '22') : 'transparent';
        const border = on ? m.col : '#e2e8f0';
        const color  = on ? m.col : '#94a3b8';
        return `<button onclick="_toggleChartMetric('${key}')"
            style="padding:4px 12px; border:1px solid ${border}; border-radius:20px; background:${bg};
                   color:${color}; font-size:12px; font-weight:500; cursor:pointer; transition:all 0.15s;">
            ${m.lbl}
        </button>`;
    }).join('');
}

function renderMonthlyChart(groupBy = 'day') {
    _renderChartChips();

    const ctx = document.getElementById('monthlyChart');
    if (!ctx) return;

    const selectedAccount = document.getElementById('dashboardAccountFilter') ?
        document.getElementById('dashboardAccountFilter').value : 'all';

    const { dateFrom, dateTo } = getDashboardDateRange();
    const startDate = typeof dateFrom === 'string' ? new Date(dateFrom) : dateFrom;
    const endDate   = typeof dateTo   === 'string' ? new Date(dateTo)   : dateTo;

    // ── Build period buckets ──────────────────────────────────
    const buckets = {};
    let cur = new Date(startDate);
    while (cur <= endDate) {
        let key;
        if (groupBy === 'day') {
            key = cur.toISOString().split('T')[0];
            cur.setDate(cur.getDate() + 1);
        } else if (groupBy === 'week') {
            const ws = new Date(cur);
            ws.setDate(cur.getDate() - cur.getDay() + 1); // Mon
            key = ws.toISOString().split('T')[0];
            cur.setDate(cur.getDate() + 7);
        } else {
            key = cur.toISOString().substring(0, 7);
            cur.setMonth(cur.getMonth() + 1);
        }
        if (!buckets[key]) buckets[key] = { inc: 0, exp: 0 };
    }
    const labels = Object.keys(buckets).sort();

    // ── Bucket key for a date string ─────────────────────────
    function bucketKey(dateStr) {
        if (groupBy === 'day') return dateStr.slice(0, 10);
        if (groupBy === 'week') {
            const d = new Date(dateStr);
            d.setDate(d.getDate() - d.getDay() + 1);
            return d.toISOString().split('T')[0];
        }
        return dateStr.slice(0, 7);
    }

    // ── Fill inc/exp per bucket ───────────────────────────────
    const _chartStatus = document.getElementById('dashboardStatusFilter') ?
        document.getElementById('dashboardStatusFilter').value : 'all';

    transactions.filter(t => {
        if (t.isSplit) return false;
        if (_chartStatus === 'actual'  &&  t.isPlanned) return false;
        if (_chartStatus === 'planned' && !t.isPlanned) return false;
        // 'all' — включаем и фактические и плановые
        const d = (t.date || '').slice(0, 10);
        const f = typeof dateFrom === 'string' ? dateFrom.slice(0,10) : '';
        const to2 = typeof dateTo === 'string' ? dateTo.slice(0,10) : '';
        if (f && d < f) return false;
        if (to2 && d > to2) return false;
        // For transfers: only include when filtering by specific account
        if (t.type === 'transfer') {
            if (selectedAccount === 'all') return false; // skip transfers in "all accounts" view
            return t.fromAccount === selectedAccount || t.toAccount === selectedAccount;
        }
        if (selectedAccount !== 'all' && (t.account || '') !== selectedAccount) return false;
        return true;
    }).forEach(t => {
        const k = bucketKey(t.date);
        if (!buckets[k]) return;
        if (t.type === 'income')  buckets[k].inc += t.amount;
        else if (t.type === 'expense') buckets[k].exp += t.amount;
        else if (t.type === 'transfer') {
            // Count as expense if money leaves this account, income if arrives
            if (t.fromAccount === selectedAccount) buckets[k].exp += t.amount;
            if (t.toAccount   === selectedAccount) buckets[k].inc += t.amount;
        }
    });

    // ── Cumulative balance (initialBalance + running sum) ────
    let initBal = 0;
    if (selectedAccount === 'all') {
        accounts.forEach(a => { initBal += (a.initialBalance || 0); });
    } else {
        const acc = accounts.find(a => a.name === selectedAccount);
        if (acc) initBal = acc.initialBalance || 0;
    }

    // Add transactions BEFORE startDate to seed balance (including transfers for specific account)
    transactions.filter(t => {
        if (t.isSplit || t.isPlanned) return false;
        const d = (t.date || '').slice(0, 10);
        const f = typeof dateFrom === 'string' ? dateFrom.slice(0,10) : '';
        if (!f || d >= f) return false;
        if (selectedAccount !== 'all') {
            // For transfers, check fromAccount/toAccount; for others check account field
            if (t.type === 'transfer') {
                return t.fromAccount === selectedAccount || t.toAccount === selectedAccount;
            }
            return (t.account || '') === selectedAccount;
        }
        return true;
    }).forEach(t => {
        if (t.type === 'income')  initBal += t.amount;
        else if (t.type === 'expense') initBal -= t.amount;
        else if (t.type === 'transfer' && selectedAccount !== 'all') {
            if (t.fromAccount === selectedAccount) initBal -= t.amount;
            if (t.toAccount   === selectedAccount) initBal += t.amount;
        }
    });

    let running = initBal;
    const balanceData = labels.map(k => {
        running += buckets[k].inc - buckets[k].exp;
        return running;
    });
    const incData = labels.map(k => buckets[k].inc);
    const expData = labels.map(k => buckets[k].exp);

    // ── Format labels ─────────────────────────────────────────
    const fmtLabels = labels.map(l => {
        const d = new Date(l);
        if (groupBy === 'day')   return d.toLocaleDateString('ru-RU', { day: 'numeric', month: 'short' });
        if (groupBy === 'week')  return d.toLocaleDateString('ru-RU', { day: 'numeric', month: 'short' });
        return d.toLocaleDateString('ru-RU', { month: 'short', year: 'numeric' });
    });

    // ── Auto canvas height based on data ──────────────────────
    const pointCount = labels.length;

    // Проверяем есть ли вообще данные
    const hasAnyData = labels.some(k => (buckets[k]?.inc || 0) + (buckets[k]?.exp || 0) > 0);

    // Удаляем старую заглушку если есть
    const oldPlaceholder = ctx.parentElement.querySelector('.chart-empty-placeholder');
    if (oldPlaceholder) oldPlaceholder.remove();

    if (!hasAnyData) {
        // Нет данных — скрываем canvas, показываем заглушку, не раздуваем высоту
        ctx.style.display = 'none';
        ctx.style.height = '0';
        ctx.parentElement.style.height = 'auto';
        const placeholder = document.createElement('div');
        placeholder.className = 'chart-empty-placeholder';
        placeholder.style.cssText = 'height:120px; display:flex; align-items:center; justify-content:center; color:#94a3b8; font-size:14px;';
        placeholder.textContent = 'Нет данных за выбранный период';
        ctx.parentElement.appendChild(placeholder);
        if (window.monthlyChartInstance) { try { window.monthlyChartInstance.destroy(); } catch(_) {} window.monthlyChartInstance = null; }
        return;
    }

    // Есть данные — показываем canvas
    ctx.style.display = 'block';
    const minH = 220, maxH = 380;
    const h = Math.min(maxH, Math.max(minH, pointCount * (groupBy === 'day' ? 8 : groupBy === 'week' ? 14 : 22)));
    ctx.style.height = h + 'px';
    ctx.parentElement.style.height = h + 'px';

    // ── Destroy old ───────────────────────────────────────────
    if (typeof Chart !== 'undefined' && Chart.getChart) {
        try { const e = Chart.getChart(ctx); if (e) e.destroy(); } catch(_) {}
    }
    if (window.monthlyChartInstance) { try { window.monthlyChartInstance.destroy(); } catch(_) {} window.monthlyChartInstance = null; }

    // ── Build datasets ────────────────────────────────────────
    const datasets = [];

    if (_activeMetrics.includes('income')) {
        datasets.push({
            label: 'Доходы', data: incData,
            type: 'bar', yAxisID: 'yCnt',
            backgroundColor: '#22c55e33', borderColor: '#22c55e',
            borderWidth: 1.5, borderRadius: 3,
        });
    }
    if (_activeMetrics.includes('expense')) {
        datasets.push({
            label: 'Расходы', data: expData,
            type: 'bar', yAxisID: 'yCnt',
            backgroundColor: '#ef444433', borderColor: '#ef4444',
            borderWidth: 1.5, borderRadius: 3,
        });
    }
    if (_activeMetrics.includes('balance')) {
        datasets.push({
            label: 'Баланс', data: balanceData,
            type: 'line', yAxisID: 'yBalance',
            borderColor: '#667eea',
            backgroundColor: function(ctx2) {
                const chart = ctx2.chart;
                const { ctx: c, chartArea } = chart;
                if (!chartArea) return 'transparent';
                const g = c.createLinearGradient(0, chartArea.top, 0, chartArea.bottom);
                g.addColorStop(0, 'rgba(102,126,234,0.18)');
                g.addColorStop(1, 'rgba(102,126,234,0.01)');
                return g;
            },
            fill: true, tension: 0.35,
            borderWidth: 2.5,
            pointRadius: pointCount <= 60 ? 3 : 0,
            pointHoverRadius: 5,
            pointBackgroundColor: ctx3 => {
                if (!ctx3.parsed) return '#667eea';
                return ctx3.parsed.y >= 0 ? '#22c55e' : '#ef4444';
            },
            pointBorderColor: '#fff', pointBorderWidth: 1.5,
        });
    }

    // ── Scale visibility ──────────────────────────────────────
    const hasCnt     = _activeMetrics.includes('income') || _activeMetrics.includes('expense');
    const hasBalance = _activeMetrics.includes('balance');

    const fmtY = v => {
        const abs = Math.abs(v);
        if (abs >= 1e6) return (v/1e6).toFixed(1) + ' млн ₽';
        if (abs >= 1e3) return (v/1e3).toFixed(0) + ' тыс ₽';
        return v + ' ₽';
    };

    window.monthlyChartInstance = new Chart(ctx, {
        type: 'bar',
        data: { labels: fmtLabels, datasets },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: { mode: 'index', intersect: false },
            animation: { duration: 300 },
            plugins: {
                legend: { display: false },
                tooltip: {
                    callbacks: {
                        label: c => `${c.dataset.label}: ${formatCurrency(c.parsed.y)}`
                    }
                }
            },
            scales: {
                x: {
                    grid: { display: false },
                    ticks: {
                        maxRotation: 45, minRotation: 0,
                        font: { size: 11 },
                        maxTicksLimit: Math.min(pointCount, groupBy === 'day' ? 16 : groupBy === 'week' ? 14 : 12),
                        autoSkip: true,
                    }
                },
                yBalance: {
                    display: hasBalance,
                    position: 'left',
                    ticks: { callback: fmtY, font: { size: 11 }, color: '#667eea' },
                    grid: {
                        color: ctx2 => ctx2.tick.value === 0 ? 'rgba(0,0,0,0.15)' : 'rgba(0,0,0,0.05)',
                        lineWidth: ctx2 => ctx2.tick.value === 0 ? 1.5 : 1,
                    }
                },
                yCnt: {
                    display: hasCnt,
                    position: hasBalance ? 'right' : 'left',
                    ticks: { callback: fmtY, font: { size: 11 } },
                    grid: { display: !hasBalance },
                }
            }
        }
    });
}




function renderCategoryChart() {
    const ctx = document.getElementById('categoryChart');
    if (!ctx) return;
    
    // Убеждаемся что canvas виден в начале
    ctx.style.display = 'block';
    
    // Получаем выбранный счет и статус из фильтров
    const selectedAccount = document.getElementById('dashboardAccountFilter') ? 
        document.getElementById('dashboardAccountFilter').value : 'all';
    const selectedStatus = document.getElementById('dashboardStatusFilter') ? 
        document.getElementById('dashboardStatusFilter').value : 'all';
    
    // Получаем диапазон дат для фильтрации
    const { dateFrom, dateTo } = getDashboardDateRange();
    
    // Фильтруем транзакции по периоду, счету и статусу
    let filteredTransactions = transactions.filter(t => !t.isSplit);
    
    // Фильтр по периоду
    filteredTransactions = filteredTransactions.filter(t => {
        const d = (t.date || '').slice(0, 10);
        const dateFromStr2 = typeof dateFrom === 'string' ? dateFrom.slice(0,10) : (dateFrom ? (dateFrom.getFullYear()+'-'+String(dateFrom.getMonth()+1).padStart(2,'0')+'-'+String(dateFrom.getDate()).padStart(2,'0')) : '');
        const dateToStr2   = typeof dateTo   === 'string' ? dateTo.slice(0,10)   : (dateTo   ? (dateTo.getFullYear()  +'-'+String(dateTo.getMonth()+1).padStart(2,'0')  +'-'+String(dateTo.getDate()).padStart(2,'0'))   : '');
        if (!dateFromStr2 || !dateToStr2) return true;
        return d >= dateFromStr2 && d <= dateToStr2;
    });
    
    if (selectedAccount !== 'all') {
        filteredTransactions = filteredTransactions.filter(t => 
            (t.account || 'Основной счет') === selectedAccount
        );
    }
    if (selectedStatus === 'planned') {
        filteredTransactions = filteredTransactions.filter(t => t.isPlanned === true);
    } else if (selectedStatus === 'actual') {
        filteredTransactions = filteredTransactions.filter(t => t.isPlanned === false || t.isPlanned === undefined);
    }
    
    // Группируем расходы по статьям
    const categoryData = {};
    filteredTransactions.filter(t => t.type === 'expense' && t.category).forEach(t => {
        categoryData[t.category] = (categoryData[t.category] || 0) + t.amount;
    });
    
    const sortedCategories = Object.entries(categoryData)
        .sort((a, b) => b[1] - a[1])
        .slice(0, 10);
    
    // Считаем общую сумму для процентов (всех расходов, не только топ-10)
    const totalExpense = Object.values(categoryData).reduce((s, v) => s + v, 0);
    
    // Уничтожаем старый график если есть
    if (typeof Chart !== "undefined" && Chart.getChart) {
        try { var _ec = Chart.getChart(document.getElementById("categoryChart")); if (_ec) _ec.destroy(); } catch(e) {}
    }
    if (window.categoryChartInstance) { try { window.categoryChartInstance.destroy(); } catch(e) {} window.categoryChartInstance = null; }
    
    // Если нет данных, скрываем canvas
    if (sortedCategories.length === 0) {
        ctx.style.display = 'none';
        const parent = ctx.parentElement;
        let noDataEl = parent.querySelector('.no-data-message');
        if (!noDataEl) {
            noDataEl = document.createElement('div');
            noDataEl.className = 'no-data-message';
            noDataEl.style.cssText = 'display: flex; align-items: center; justify-content: center; height: 350px; color: #94a3b8;';
            noDataEl.textContent = 'Нет данных';
            parent.appendChild(noDataEl);
        }
        return;
    }
    
    // Показываем canvas и удаляем сообщение
    ctx.style.display = 'block';
    const parent = ctx.parentElement;
    const noDataEl = parent.querySelector('.no-data-message');
    if (noDataEl) noDataEl.remove();
    
    // Находим максимальное значение
    const maxValue = Math.max(...sortedCategories.map(c => c[1]));
    
    // Умное определение шага
    let stepSize;
    if (maxValue < 1000) {
        stepSize = Math.ceil(maxValue / 5 / 10) * 10;
    } else if (maxValue < 10000) {
        stepSize = Math.ceil(maxValue / 5 / 100) * 100;
    } else if (maxValue < 100000) {
        stepSize = Math.ceil(maxValue / 5 / 1000) * 1000;
    } else {
        stepSize = Math.ceil(maxValue / 5 / 10000) * 10000;
    }
    
    window.categoryChartInstance = new Chart(ctx, {
        type: 'bar',
        data: {
            labels: sortedCategories.map(c => {
                const pct = totalExpense > 0 ? Math.round(c[1] / totalExpense * 100) : 0;
                return `${c[0]} (${pct}%)`;
            }),
            datasets: [{
                label: 'Сумма расходов',
                data: sortedCategories.map(c => c[1]),
                backgroundColor: 'rgba(102, 126, 234, 0.6)',
                borderColor: '#667eea',
                borderWidth: 1
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: true,
            aspectRatio: 2,
            indexAxis: 'y',
            plugins: {
                legend: {
                    display: false
                },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            return formatCurrency(context.parsed.x);
                        }
                    }
                }
            },
            scales: {
                x: {
                    beginAtZero: true,
                    ticks: {
                        stepSize: stepSize,
                        callback: function(value) {
                            if (value >= 1000000) {
                                return (value / 1000000).toFixed(1) + ' млн ₽';
                            } else if (value >= 1000) {
                                return (value / 1000).toFixed(0) + ' тыс ₽';
                            } else {
                                return value + ' ₽';
                            }
                        },
                        font: {
                            size: 11
                        }
                    },
                    grid: {
                        color: 'rgba(0, 0, 0, 0.05)'
                    }
                },
                y: {
                    ticks: {
                        font: {
                            size: 11
                        }
                    }
                }
            }
        }
    });
}

function renderIncomeChart() {
    const ctx = document.getElementById('incomeChart');
    if (!ctx) return;
    
    // Убеждаемся что canvas виден в начале
    ctx.style.display = 'block';
    
    // Получаем выбранный счет и статус из фильтров
    const selectedAccount = document.getElementById('dashboardAccountFilter') ? 
        document.getElementById('dashboardAccountFilter').value : 'all';
    const selectedStatus = document.getElementById('dashboardStatusFilter') ? 
        document.getElementById('dashboardStatusFilter').value : 'all';
    
    // Получаем диапазон дат для фильтрации
    const { dateFrom, dateTo } = getDashboardDateRange();
    
    // Фильтруем транзакции по периоду, счету и статусу
    let filteredTransactions = transactions.filter(t => !t.isSplit);
    
    // Фильтр по периоду
    filteredTransactions = filteredTransactions.filter(t => {
        const d = (t.date || '').slice(0, 10);
        const dateFromStr2 = typeof dateFrom === 'string' ? dateFrom.slice(0,10) : (dateFrom ? (dateFrom.getFullYear()+'-'+String(dateFrom.getMonth()+1).padStart(2,'0')+'-'+String(dateFrom.getDate()).padStart(2,'0')) : '');
        const dateToStr2   = typeof dateTo   === 'string' ? dateTo.slice(0,10)   : (dateTo   ? (dateTo.getFullYear()  +'-'+String(dateTo.getMonth()+1).padStart(2,'0')  +'-'+String(dateTo.getDate()).padStart(2,'0'))   : '');
        if (!dateFromStr2 || !dateToStr2) return true;
        return d >= dateFromStr2 && d <= dateToStr2;
    });
    
    if (selectedAccount !== 'all') {
        filteredTransactions = filteredTransactions.filter(t => 
            (t.account || 'Основной счет') === selectedAccount
        );
    }
    if (selectedStatus === 'planned') {
        filteredTransactions = filteredTransactions.filter(t => t.isPlanned === true);
    } else if (selectedStatus === 'actual') {
        filteredTransactions = filteredTransactions.filter(t => t.isPlanned === false || t.isPlanned === undefined);
    }
    
    // Группируем доходы по статьям
    const categoryData = {};
    filteredTransactions.filter(t => t.type === 'income' && t.category).forEach(t => {
        categoryData[t.category] = (categoryData[t.category] || 0) + t.amount;
    });
    
    const sortedCategories = Object.entries(categoryData)
        .sort((a, b) => b[1] - a[1])
        .slice(0, 10);
    
    // Считаем общую сумму для процентов
    const totalIncome = Object.values(categoryData).reduce((s, v) => s + v, 0);
    
    // Уничтожаем старый график если есть
    if (typeof Chart !== "undefined" && Chart.getChart) {
        try { var _ec = Chart.getChart(document.getElementById("incomeChart")); if (_ec) _ec.destroy(); } catch(e) {}
    }
    if (window.incomeChartInstance) { try { window.incomeChartInstance.destroy(); } catch(e) {} window.incomeChartInstance = null; }
    
    // Если нет данных, скрываем canvas
    if (sortedCategories.length === 0) {
        ctx.style.display = 'none';
        const parent = ctx.parentElement;
        let noDataEl = parent.querySelector('.no-data-message');
        if (!noDataEl) {
            noDataEl = document.createElement('div');
            noDataEl.className = 'no-data-message';
            noDataEl.style.cssText = 'display: flex; align-items: center; justify-content: center; height: 350px; color: #94a3b8;';
            noDataEl.textContent = 'Нет данных';
            parent.appendChild(noDataEl);
        }
        return;
    }
    
    // Показываем canvas и удаляем сообщение
    ctx.style.display = 'block';
    const parent = ctx.parentElement;
    const noDataEl = parent.querySelector('.no-data-message');
    if (noDataEl) noDataEl.remove();
    
    // Находим максимальное значение
    const maxValue = Math.max(...sortedCategories.map(c => c[1]));
    
    // Умное определение шага
    let stepSize;
    if (maxValue < 1000) {
        stepSize = Math.ceil(maxValue / 5 / 10) * 10;
    } else if (maxValue < 10000) {
        stepSize = Math.ceil(maxValue / 5 / 100) * 100;
    } else if (maxValue < 100000) {
        stepSize = Math.ceil(maxValue / 5 / 1000) * 1000;
    } else {
        stepSize = Math.ceil(maxValue / 5 / 10000) * 10000;
    }
    
    window.incomeChartInstance = new Chart(ctx, {
        type: 'bar',
        data: {
            labels: sortedCategories.map(c => {
                const pct = totalIncome > 0 ? Math.round(c[1] / totalIncome * 100) : 0;
                return `${c[0]} (${pct}%)`;
            }),
            datasets: [{
                label: 'Сумма доходов',
                data: sortedCategories.map(c => c[1]),
                backgroundColor: 'rgba(16, 185, 129, 0.6)',
                borderColor: '#10b981',
                borderWidth: 1
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: true,
            aspectRatio: 2,
            indexAxis: 'y',
            plugins: {
                legend: {
                    display: false
                },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            return formatCurrency(context.parsed.x);
                        }
                    }
                }
            },
            scales: {
                x: {
                    beginAtZero: true,
                    ticks: {
                        stepSize: stepSize,
                        callback: function(value) {
                            if (value >= 1000000) {
                                return (value / 1000000).toFixed(1) + ' млн ₽';
                            } else if (value >= 1000) {
                                return (value / 1000).toFixed(0) + ' тыс ₽';
                            } else {
                                return value + ' ₽';
                            }
                        },
                        font: {
                            size: 11
                        }
                    }
                },
                y: {
                    ticks: {
                        font: {
                            size: 11
                        }
                    }
                }
            }
        }
    });
}

// ── Массовый выбор и удаление ────────────────────────────────────────────────

let selectedTransactionIds = new Set();

function onRowCheckboxChange() {
    selectedTransactionIds.clear();
    document.querySelectorAll('.row-checkbox:checked').forEach(function(cb) {
        selectedTransactionIds.add(Number(cb.dataset.id));
    });
    updateBulkActionsBar();
}

function toggleSelectAll(checked) {
    document.querySelectorAll('.row-checkbox').forEach(function(cb) {
        cb.checked = checked;
    });
    selectedTransactionIds.clear();
    if (checked) {
        document.querySelectorAll('.row-checkbox').forEach(function(cb) {
            selectedTransactionIds.add(Number(cb.dataset.id));
        });
    }
    updateBulkActionsBar();
}

function clearSelection() {
    selectedTransactionIds.clear();
    document.querySelectorAll('.row-checkbox').forEach(function(cb) { cb.checked = false; });
    const selectAll = document.getElementById('selectAllCheckbox');
    if (selectAll) selectAll.checked = false;
    updateBulkActionsBar();
}

function updateBulkActionsBar() {
    const bar = document.getElementById('bulkActionsBar');
    const countEl = document.getElementById('bulkSelectedCount');
    const selectAll = document.getElementById('selectAllCheckbox');
    const count = selectedTransactionIds.size;
    if (bar) bar.style.display = count > 0 ? 'flex' : 'none';
    
    // Count + sums
    let income = 0, expense = 0;
    selectedTransactionIds.forEach(function(id) {
        const t = transactions.find(function(t) { return t.id === id; });
        if (!t || t.isSplit) return; // skip split parents (their children carry the amounts)
        if (t.type === 'income')  income  += t.amount || 0;
        if (t.type === 'expense') expense += t.amount || 0;
    });
    const net = income - expense;
    
    if (countEl) countEl.textContent = count + ' выбрано';
    const incEl  = document.getElementById('bulkIncomeSum');
    const expEl  = document.getElementById('bulkExpenseSum');
    const netEl  = document.getElementById('bulkNetSum');
    const fmt = function(n) { return n.toLocaleString('ru-RU', {minimumFractionDigits:0, maximumFractionDigits:2}) + ' ₽'; };
    if (incEl)  incEl.textContent  = fmt(income);
    if (expEl)  expEl.textContent  = fmt(expense);
    if (netEl) {
        netEl.textContent = (net >= 0 ? '+' : '') + fmt(net);
        netEl.style.color = net >= 0 ? '#16a34a' : '#dc2626';
    }
    
    if (selectAll) {
        const total = document.querySelectorAll('.row-checkbox').length;
        selectAll.checked = total > 0 && count === total;
        selectAll.indeterminate = count > 0 && count < total;
    }
}

function deleteSelectedTransactions() {
    const count = selectedTransactionIds.size;
    if (count === 0) return;
    if (!confirm('Удалить ' + count + ' операций?')) return;
    
    // Удаляем выбранные и их дочерние
    const toDelete = new Set(selectedTransactionIds);
    transactions.forEach(function(t) {
        if (toDelete.has(t.id) && t.splitChildren) {
            t.splitChildren.forEach(function(cid) { toDelete.add(cid); });
        }
        if (t.parentId && toDelete.has(t.parentId)) toDelete.add(t.id);
    });
    
    transactions = transactions.filter(function(t) { return !toDelete.has(t.id); });
    selectedTransactionIds.clear();
    
    saveLocalData();
    renderTransactions();
    renderDashboard();
    updateBulkActionsBar();
    showAlert('Удалено ' + count + ' операций', 'success');
}

// ─────────────────────────────────────────────────────────────────────────────

function renderTransactions() {
    const tbody = document.getElementById('transactionsBody');
    if (!tbody) {
        return;
    }
    
    tbody.innerHTML = '';
    // Сбрасываем выделение при перерисовке
    selectedTransactionIds.clear();
    updateBulkActionsBar();
    
    // Получаем значения фильтров
    const searchTerm = document.getElementById('searchFilter') ? 
        document.getElementById('searchFilter').value.toLowerCase() : '';
    const statusFilter = document.getElementById('statusFilter') ? 
        document.getElementById('statusFilter').value : 'all'; // По умолчанию "Все операции"
    const typeFilter = document.getElementById('typeFilter') ? 
        document.getElementById('typeFilter').value : '';
    const projectFilter = document.getElementById('projectFilter') ? 
        document.getElementById('projectFilter').value : '';
    const categoryFilter = document.getElementById('categoryFilter') ? 
        document.getElementById('categoryFilter').value : '';
    
    // Получаем диапазон дат
    const dateRange = getDateRange();
    
    // Фильтруем транзакции
    let filtered = [...transactions];
    
    // Фильтр по дате — строковое сравнение YYYY-MM-DD (без timezone проблем)
    if (dateRange) {
        const _drFrom = ((dateRange.start || dateRange.dateFrom) || '').slice(0, 10);
        const _drTo   = ((dateRange.end   || dateRange.dateTo)   || '').slice(0, 10);
        if (_drFrom && _drTo) {
            filtered = filtered.filter(t => {
                const d = (t.date || '').slice(0, 10);
                return d >= _drFrom && d <= _drTo;
            });
        }
    }
    
    // Фильтр по поиску — включая дочерние части разбитых операций
    if (searchTerm) {
        const matchesTx = t =>
            (t.description  && t.description.toLowerCase().includes(searchTerm)) ||
            (t.counterparty && t.counterparty.toLowerCase().includes(searchTerm)) ||
            (t.category     && t.category.toLowerCase().includes(searchTerm))     ||
            (t.project      && t.project.toLowerCase().includes(searchTerm));

        filtered = filtered.filter(t => {
            if (matchesTx(t)) return true;
            // Для разбитых операций — ищем в дочерних
            if (t.isSplit && t.splitChildren && t.splitChildren.length > 0) {
                return t.splitChildren.some(cid => {
                    const child = transactions.find(x => x.id === cid);
                    return child && matchesTx(child);
                });
            }
            return false;
        });
    }
    
    // Фильтр по статусу (плановые/фактические)
    if (statusFilter === 'planned') {
        filtered = filtered.filter(t => {
            if (t.isPlanned === true) return true;
            // Показываем разбитую операцию-контейнер если хотя бы одна её часть плановая
            if (t.isSplit && t.splitChildren && t.splitChildren.length > 0) {
                return t.splitChildren.some(cid => {
                    const child = transactions.find(x => x.id == cid);
                    return child && child.isPlanned === true;
                });
            }
            return false;
        });
    } else if (statusFilter === 'actual') {
        filtered = filtered.filter(t => {
            if (t.isPlanned === false || t.isPlanned === undefined) return true;
            // Показываем разбитую операцию-контейнер если хотя бы одна часть фактическая
            if (t.isSplit && t.splitChildren && t.splitChildren.length > 0) {
                return t.splitChildren.some(cid => {
                    const child = transactions.find(x => x.id == cid);
                    return child && (child.isPlanned === false || child.isPlanned === undefined);
                });
            }
            return false;
        });
    }
    
    // Остальные фильтры
    const accountFilter = document.getElementById('accountFilter') ?
        document.getElementById('accountFilter').value : '';

    if (typeFilter) filtered = filtered.filter(t => t.type === typeFilter);
    if (projectFilter) filtered = filtered.filter(t => t.project === projectFilter);
    if (categoryFilter) filtered = filtered.filter(t => t.category === categoryFilter);
    if (accountFilter) filtered = filtered.filter(t => (t.account || 'Основной счет') === accountFilter);
    
    // Исключаем дочерние операции из основного списка - они будут показаны внутри родительских
    // Only hide split-children whose parent still exists in transactions
    const parentIdSet = new Set(transactions.filter(t => t.isSplit).map(t => t.id));
    filtered = filtered.filter(t => !t.parentId || !parentIdSet.has(t.parentId));
    
    if (filtered.length === 0) {
        tbody.innerHTML = '<tr><td colspan="9" class="empty-state">Нет операций</td></tr>';
        return;
    }
    
    // ✅ Применяем фильтрацию по правам доступа
    filtered = filterTransactionsByPermissions(filtered);
    
    const sorted = filtered.sort((a, b) => new Date(b.date) - new Date(a.date));

    // Lazy load: показываем первые 100 операций, остальные по кнопке
    const TX_PAGE_SIZE = 100;
    window._txSortedAll = sorted;
    window._txRenderedCount = 0;
    _renderTxBatch(tbody, sorted, 0, TX_PAGE_SIZE);
}
function _renderTxBatch(tbody, sorted, from, count) {
    const end = Math.min(from + count, sorted.length);
    // Удаляем старую кнопку "Показать ещё"
    const oldBtn = document.getElementById('txLoadMoreBtn');
    if (oldBtn) oldBtn.remove();

    for (let _idx = from; _idx < end; _idx++) {
    const transaction = sorted[_idx];
        // Определяем отображаемый счет и тип
        let accountDisplay = transaction.account || 'Основной счет';
        let typeDisplay = 'Расход';
        let typeBadge = 'expense';
        
        if (transaction.type === 'income') {
            typeDisplay = 'Доход';
            typeBadge = 'income';
        } else if (transaction.type === 'transfer') {
            typeDisplay = 'Перевод';
            typeBadge = 'transfer';
            accountDisplay = `${transaction.fromAccount} → ${transaction.toAccount}`;
        }
        
        // Проверяем, нужно ли показывать иконку подтверждения
        const today = new Date();
        today.setHours(0, 0, 0, 0);
        const transactionDate = new Date(transaction.date);
        transactionDate.setHours(0, 0, 0, 0);
        
        // Показываем иконку часов если операция плановая И дата наступила/прошла
        const showConfirmButton = transaction.isPlanned && transactionDate <= today;
        
        // Определяем цвет суммы по типу операции
        let amountColor = '#64748b'; // По умолчанию серый
        if (transaction.type === 'income') {
            amountColor = '#059669'; // Зеленый (приглушенный)
        } else if (transaction.type === 'expense') {
            amountColor = '#dc2626'; // Красный (приглушенный)
        } else if (transaction.type === 'transfer') {
            amountColor = '#3b82f6'; // Синий (приглушенный)
        }
        
        const splitCount = (transaction.isSplit && transaction.splitChildren) ? transaction.splitChildren.length : 0;
        const splitBadge = splitCount > 0
            ? `<span id="split-toggle-${transaction.id}" onclick="toggleSplitChildren(${transaction.id}); event.stopPropagation();"
                    title="Нажмите чтобы раскрыть/скрыть части" 
                    style="display:inline-flex;align-items:center;gap:3px;background:#f1f5f9;color:#64748b;border:1px solid #e2e8f0;border-radius:4px;padding:1px 7px;font-size:11px;font-weight:500;cursor:pointer;margin-left:6px;">
                ▶ ${splitCount} части
              </span>`
            : '';
        
        // Для разбитых операций: вычисляем сводку по статье/проекту/контрагенту из дочерних
        let displayCategory = transaction.category || '-';
        let displayProject = transaction.project || '-';
        let displayCounterparty = transaction.counterparty || '-';
        if (transaction.isSplit && transaction.splitChildren && transaction.splitChildren.length > 0) {
            const children = transaction.splitChildren.map(cid => transactions.find(t => t.id == cid)).filter(Boolean);
                // Статья
                const uniqueCategories = [...new Set(children.map(c => c.category || '').filter(Boolean))];
                if (uniqueCategories.length === 1) {
                    displayCategory = uniqueCategories[0];
                } else if (uniqueCategories.length > 1) {
                    displayCategory = `${uniqueCategories.length} статьи`;
                }
                // Проект
                const uniqueProjects = [...new Set(children.map(c => c.project || '').filter(Boolean))];
                if (uniqueProjects.length === 1) {
                    displayProject = uniqueProjects[0];
                } else if (uniqueProjects.length > 1) {
                    const n = uniqueProjects.length;
                    const plural = (n % 10 === 1 && n % 100 !== 11) ? 'проект' : (n % 10 >= 2 && n % 10 <= 4 && (n % 100 < 10 || n % 100 >= 20)) ? 'проекта' : 'проектов';
                    displayProject = `${n} ${plural}`;
                } else {
                    displayProject = transaction.project || '-';
                }
                // Контрагент
                const uniqueCounterparties = [...new Set(children.map(c => c.counterparty || '').filter(Boolean))];
                if (uniqueCounterparties.length === 1) {
                    displayCounterparty = uniqueCounterparties[0];
                } else if (uniqueCounterparties.length > 1) {
                    displayCounterparty = `${uniqueCounterparties.length} контрагента`;
                } else {
                    displayCounterparty = transaction.counterparty || '-';
                }
        }

        const row = document.createElement('tr');
        row.dataset.id = transaction.id;
        row.className = 'tx-row';
        row.style.cursor = 'pointer';
        // Click on row = edit (but not on checkbox cell, action buttons, or split-toggle)
        row.addEventListener('click', function(e) {
            if (e.target.closest('.tx-actions') || e.target.closest('input[type="checkbox"]')) return;
            if (e.target.id && e.target.id.startsWith('split-toggle-')) return;
            // Всегда открываем обычное редактирование операции
            editTransaction(transaction.id);
        });
        // Определяем отображаемую дату начисления
        // Для разбитых операций — берём из дочерних если все одинаковые
        let displayAccrualDate = transaction.accrualDate;
        if (transaction.isSplit && transaction.splitChildren && transaction.splitChildren.length > 0) {
            const children = transaction.splitChildren.map(cid => transactions.find(t => t.id == cid)).filter(Boolean);
            const childAccrualDates = [...new Set(children.map(c => c.accrualDate || c.date).filter(Boolean))];
            if (childAccrualDates.length === 1) {
                displayAccrualDate = childAccrualDates[0];
            }
        }
        const showAccrualDate = displayAccrualDate && displayAccrualDate !== transaction.date;

        row.innerHTML = `
            <td style="width:36px;" onclick="event.stopPropagation()"><input type="checkbox" class="row-checkbox" data-id="${transaction.id}" onchange="onRowCheckboxChange()" style="cursor:pointer; width:16px; height:16px;"></td>
            <td style="white-space:nowrap;">
                ${formatDate(transaction.date)}
                ${transaction.isPlanned ? `<span onclick="event.stopPropagation(); confirmTransaction(${transaction.id})" style="color:#f59e0b;margin-left:5px;font-size:13px;cursor:pointer;" title="Плановая — нажмите чтобы подтвердить как фактическую">⏱️</span>` : ''}
                ${transaction.recurringId ? '<span style="color:#cbd5e1;margin-left:3px;font-size:11px;opacity:0.7;" title="Повторяющаяся операция">↻</span>' : ''}
            </td>
            <td style="white-space:nowrap; color:${showAccrualDate ? '#667eea' : '#94a3b8'}; font-size:12px;">
                ${showAccrualDate ? formatDate(displayAccrualDate) : '—'}
            </td>
            <td style="color: ${amountColor};">${formatCurrency(transaction.amount)}${splitBadge}</td>
            <td class="tx-col-description">
                <div style="font-weight: normal; color: #1e293b;">${displayCategory}</div>
                ${transaction.description ? `<div style="font-size: 12px; color: #64748b; margin-top: 2px;">${transaction.description}</div>` : ''}
            </td>
            <td>${displayProject}</td>
            <td>${displayCounterparty}</td>
            <td>
                <div style="position:relative; display:flex; align-items:center; justify-content:space-between; gap:6px;">
                    <span>${accountDisplay}</span>
                    <div class="tx-actions" onclick="event.stopPropagation()">
                        ${showConfirmButton ? `<button class="tx-action-btn tx-confirm-btn" onclick="confirmTransaction(${transaction.id})" title="Подтвердить">✅</button>` : ''}
                        <button class="tx-action-btn" onclick="copyTransaction(${transaction.id})" title="Копировать операцию" style="color:#64748b;">
                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="9" y="9" width="13" height="13" rx="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/></svg>
                        </button>
                        <button class="tx-action-btn tx-delete-btn" onclick="deleteTransaction(${transaction.id})" title="Удалить">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>
                        </button>
                    </div>
                </div>
            </td>
        `;
        tbody.appendChild(row);
        
        // Если операция разбита, добавляем дочерние строки (СКРЫТЫЕ по умолчанию)
        if (transaction.isSplit && transaction.splitChildren) {
            transaction.splitChildren.forEach(childId => {
                const childTransaction = transactions.find(t => t.id == childId);
                if (!childTransaction) return;

                const childRow = document.createElement('tr');
                childRow.className = `split-child split-child-${transaction.id}`;
                childRow.style.fontSize = '13px';
                childRow.style.display = 'none';
                childRow.style.cursor = 'pointer';
                childRow.title = 'Нажмите чтобы редактировать разбивку';
                childRow.addEventListener('click', function(e) {
                    if (e.target.closest('input')) return;
                    editTransaction(transaction.id);
                    setTimeout(() => openSplitTransactionModal(), 50);
                });
                childRow.addEventListener('mouseenter', function() { childRow.style.background = '#fef9c3'; });
                childRow.addEventListener('mouseleave', function() { childRow.style.background = ''; });
                const sameProject = (childTransaction.project || '-') === (transaction.project || '-');
                const sameCounterparty = (childTransaction.counterparty || '-') === (transaction.counterparty || '-');
                const sameAccount = (childTransaction.account || 'Основной счет') === accountDisplay;
                
                childRow.innerHTML = `
                    <td></td>
                    <td style="padding-left: 8px; color: #64748b;">↳ ${new Date(childTransaction.date).toLocaleDateString('ru-RU')}</td>
                    <td style="font-size:12px; color:#94a3b8;">${childTransaction.accrualDate && childTransaction.accrualDate !== childTransaction.date ? formatDate(childTransaction.accrualDate) : '—'}</td>
                    <td style="color: #1e293b;">${formatCurrency(childTransaction.amount)}</td>
                    <td>
                        <div style="font-weight: normal;">${childTransaction.category || '-'}</div>
                        ${childTransaction.description ? `<div style="font-size: 11px; color: #64748b; margin-top: 2px;">${childTransaction.description}</div>` : ''}
                    </td>
                    <td style="color: ${sameProject ? '#cbd5e1' : 'inherit'};">${sameProject ? '″' : (childTransaction.project || '-')}</td>
                    <td style="color: ${sameCounterparty ? '#cbd5e1' : 'inherit'};">${sameCounterparty ? '″' : (childTransaction.counterparty || '-')}</td>
                    <td style="color: ${sameAccount ? '#cbd5e1' : 'inherit'};">${sameAccount ? '″' : (childTransaction.account || 'Основной счет')}</td>
                `;
                tbody.appendChild(childRow);
            });
        }
    }
    window._txRenderedCount = end;

    // Кнопка "Показать ещё" если есть ещё операции
    if (end < sorted.length) {
        const remaining = sorted.length - end;
        const btnRow = document.createElement('tr');
        btnRow.id = 'txLoadMoreBtn';
        btnRow.innerHTML = `<td colspan="9" style="text-align:center; padding:14px;">
            <button onclick="_renderTxBatch(document.getElementById('transactionsBody'), window._txSortedAll, window._txRenderedCount, 100)"
                style="padding:8px 24px; border:1px solid #e2e8f0; border-radius:8px; background:white; color:#475569; font-size:13px; font-weight:500; cursor:pointer;">
                Показать ещё ${Math.min(remaining, 100)} из ${remaining} операций
            </button>
        </td>`;
        tbody.appendChild(btnRow);
    }
    _fitIframe(300);
}
// Функция для раскрытия/скрытия дочерних операций
function toggleSplitChildren(parentId) {
    const childRows = document.querySelectorAll(`.split-child-${parentId}`);
    const toggleBtn = document.getElementById(`split-toggle-${parentId}`);
    const count = childRows.length;
    
    const isHidden = childRows.length > 0 && childRows[0].style.display === 'none';
    childRows.forEach(row => {
        row.style.display = isHidden ? 'table-row' : 'none';
    });
    if (toggleBtn) {
        toggleBtn.innerHTML = isHidden ? `▼ ${count} части` : `▶ ${count} части`;
        toggleBtn.style.background = '#f1f5f9';
        toggleBtn.style.color = '#64748b';
    }
}

function renderAnalytics() {
    renderProjectsAnalyticsTable();
    renderProjectsIncomeChart();  // Добавлен вызов круговой диаграммы доходов
    renderProjectsChart();
    renderCategoriesTable();
    renderCategoriesDoughnutCharts();
    renderCounterpartiesTable();
}

function renderProjectsChart() {
    const ctx = document.getElementById('projectsChart');
    if (!ctx) return;
    
    const projectData = {};
    const _expParentIds = new Set(transactions.filter(t => t.isSplit).map(t => t.id));
    transactions.filter(t => t.type === 'expense' && t.project && !t.isSplit && !(t.parentId && !_expParentIds.has(t.parentId))).forEach(t => {
        projectData[t.project] = (projectData[t.project] || 0) + t.amount;
    });
    
    // Сортируем и берем топ-10
    const sortedProjects = Object.entries(projectData)
        .sort((a, b) => b[1] - a[1])
        .slice(0, 10);
    
    const top10Data = Object.fromEntries(sortedProjects);
    
    // Если нет данных
    if (Object.keys(top10Data).length === 0) {
        ctx.style.display = 'none';
        const parent = ctx.parentElement;
        let noDataEl = parent.querySelector('.no-data-message');
        if (!noDataEl) {
            noDataEl = document.createElement('div');
            noDataEl.className = 'no-data-message';
            noDataEl.style.cssText = 'display: flex; align-items: center; justify-content: center; height: 400px; color: #94a3b8; font-size: 16px;';
            noDataEl.textContent = 'Нет данных по расходам';
            parent.appendChild(noDataEl);
        }
        return;
    }
    
    // Показываем canvas
    ctx.style.display = 'block';
    const parent = ctx.parentElement;
    const noDataEl = parent.querySelector('.no-data-message');
    if (noDataEl) noDataEl.remove();
    
    // Уничтожаем старый график если есть
    if (typeof Chart !== "undefined" && Chart.getChart) {
        try { var _ec = Chart.getChart(document.getElementById("projectsChart")); if (_ec) _ec.destroy(); } catch(e) {}
    }
    if (window.projectsChartInstance) { try { window.projectsChartInstance.destroy(); } catch(e) {} window.projectsChartInstance = null; }
    
    window.projectsChartInstance = new Chart(ctx, {
        type: 'doughnut',  // Пустая внутри
        data: {
            labels: Object.keys(top10Data),
            datasets: [{
                data: Object.values(top10Data),
                backgroundColor: [
                    '#fca5a5', '#f87171', '#fb923c', '#fdba74',
                    '#fcd34d', '#fbbf24', '#f59e0b', '#d97706'
                ],
                borderWidth: 2,
                borderColor: '#ffffff'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            cutout: '50%',  // Размер пустого пространства внутри
            plugins: {
                legend: {
                    position: 'right',
                    labels: {
                        padding: 15,
                        font: {
                            size: 12
                        },
                        generateLabels: function(chart) {
                            const data = chart.data;
                            const total = data.datasets[0].data.reduce((a, b) => a + b, 0);
                            // Сортируем по убыванию суммы
                            const sorted = data.labels.map((label, i) => ({
                                label: label,
                                value: data.datasets[0].data[i],
                                color: data.datasets[0].backgroundColor[i],
                                index: i
                            })).sort((a, b) => b.value - a.value);
                            
                            return sorted.map(item => {
                                const percentage = ((item.value / total) * 100).toFixed(1);
                                return {
                                    text: `${item.label}: ${formatCurrency(item.value)} (${percentage}%)`,
                                    fillStyle: item.color,
                                    hidden: false,
                                    index: item.index
                                };
                            });
                        }
                    }
                },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            const label = context.label || '';
                            const value = formatCurrency(context.parsed);
                            const total = context.dataset.data.reduce((a, b) => a + b, 0);
                            const percentage = ((context.parsed / total) * 100).toFixed(1);
                            return label + ': ' + value + ' (' + percentage + '%)';
                        }
                    }
                }
            }
        }
    });
}

function renderProjectsIncomeChart() {
    const ctx = document.getElementById('projectsIncomeChart');
    if (!ctx) return;
    
    const projectData = {};
    const _incParentIds = new Set(transactions.filter(t => t.isSplit).map(t => t.id));
    transactions.filter(t => t.type === 'income' && t.project && !t.isSplit && !(t.parentId && !_incParentIds.has(t.parentId))).forEach(t => {
        projectData[t.project] = (projectData[t.project] || 0) + t.amount;
    });
    
    // Сортируем и берем топ-10
    const sortedProjects = Object.entries(projectData)
        .sort((a, b) => b[1] - a[1])
        .slice(0, 10);
    
    const top10Data = Object.fromEntries(sortedProjects);
    
    // Если нет данных
    if (Object.keys(top10Data).length === 0) {
        ctx.style.display = 'none';
        const parent = ctx.parentElement;
        let noDataEl = parent.querySelector('.no-data-message');
        if (!noDataEl) {
            noDataEl = document.createElement('div');
            noDataEl.className = 'no-data-message';
            noDataEl.style.cssText = 'color: #94a3b8; font-size: 16px;';
            noDataEl.textContent = 'Нет данных по доходам';
            parent.appendChild(noDataEl);
        }
        return;
    }
    
    // Показываем canvas
    ctx.style.display = 'block';
    const parent = ctx.parentElement;
    const noDataEl = parent.querySelector('.no-data-message');
    if (noDataEl) noDataEl.remove();
    
    // Уничтожаем старый график если есть
    if (typeof Chart !== "undefined" && Chart.getChart) {
        try { var _ec = Chart.getChart(document.getElementById("projectsIncomeChart")); if (_ec) _ec.destroy(); } catch(e) {}
    }
    if (window.projectsIncomeChartInstance) { try { window.projectsIncomeChartInstance.destroy(); } catch(e) {} window.projectsIncomeChartInstance = null; }
    
    window.projectsIncomeChartInstance = new Chart(ctx, {
        type: 'doughnut',  // Изменено на doughnut для единообразия
        data: {
            labels: Object.keys(top10Data),
            datasets: [{
                data: Object.values(top10Data),
                backgroundColor: [
                    '#10b981', '#059669', '#34d399', '#6ee7b7',
                    '#a7f3d0', '#14b8a6', '#2dd4bf', '#5eead4'
                ],
                borderWidth: 2,
                borderColor: '#ffffff'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            cutout: '50%',  // Размер пустого пространства внутри
            plugins: {
                legend: {
                    position: 'right',
                    labels: {
                        padding: 15,
                        font: {
                            size: 12
                        },
                        generateLabels: function(chart) {
                            const data = chart.data;
                            const total = data.datasets[0].data.reduce((a, b) => a + b, 0);
                            // Сортируем по убыванию суммы
                            const sorted = data.labels.map((label, i) => ({
                                label: label,
                                value: data.datasets[0].data[i],
                                color: data.datasets[0].backgroundColor[i],
                                index: i
                            })).sort((a, b) => b.value - a.value);
                            
                            return sorted.map(item => {
                                const percentage = ((item.value / total) * 100).toFixed(1);
                                return {
                                    text: `${item.label}: ${formatCurrency(item.value)} (${percentage}%)`,
                                    fillStyle: item.color,
                                    hidden: false,
                                    index: item.index
                                };
                            });
                        }
                    }
                },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            const label = context.label || '';
                            const value = formatCurrency(context.parsed);
                            const total = context.dataset.data.reduce((a, b) => a + b, 0);
                            const percentage = ((context.parsed / total) * 100).toFixed(1);
                            return label + ': ' + value + ' (' + percentage + '%)';
                        }
                    }
                }
            }
        }
    });
}

function renderCategoriesTable() {
    const tbody = document.getElementById('categoriesBody');
    if (!tbody) return;
    
    const categoryStats = {};
    // Вспомогательный фильтр для аналитики:
    // - Исключаем родительские разбитые (isSplit=true) — это просто контейнеры
    // - Исключаем осиротевшие дочерние (родитель удалён)
    // - Включаем дочерние с живым родителем и обычные операции
    const parentIds = new Set(transactions.filter(t => t.isSplit).map(t => t.id));
    const _catStatus = document.getElementById('categoriesStatusFilter') ? document.getElementById('categoriesStatusFilter').value : 'actual';
    const analyticsTransactions = transactions.filter(t => {
        if (t.isSplit) return false;  // Исключаем родительские контейнеры
        if (t.parentId && !parentIds.has(t.parentId)) return false; // Осиротевшие дочерние
        if (_catStatus === 'actual' && t.isPlanned) return false;
        return true;
    });
    analyticsTransactions.forEach(t => {
        if (!t.category) return;
        if (!categoryStats[t.category]) {
            categoryStats[t.category] = { count: 0, total: 0 };
        }
        categoryStats[t.category].count++;
        categoryStats[t.category].total += t.amount;
    });
    
    tbody.innerHTML = '';
    // Сортируем по убыванию общей суммы
    const sorted = Object.entries(categoryStats).sort((a, b) => b[1].total - a[1].total);
    
    // Разделяем на топ-10 и остальные
    const top10 = sorted.slice(0, 10);
    const rest = sorted.slice(10);
    
    // Рендерим топ-10
    top10.forEach(([category, stats]) => {
        const row = document.createElement('tr');
        row.style.cursor = 'pointer';
        row.title = 'Нажмите для детального отчёта';
        row.innerHTML = `
            <td style="color:#667eea;font-weight:500;">${category} <span style="font-size:11px;opacity:0.6;">→</span></td>
            <td>${stats.count}</td>
            <td>${formatCurrency(stats.total)}</td>
            <td>${formatCurrency(stats.total / stats.count)}</td>
        `;
        row.onclick = () => openCategoryReport(category);
        tbody.appendChild(row);
    });
    
    // Если есть остальные статьи, добавляем раскрывающийся список
    if (rest.length > 0) {
        const expandRow = document.createElement('tr');
        expandRow.id = 'categoriesExpandRow';
        expandRow.style.cursor = 'pointer';
        expandRow.style.background = '#f8fafc';
        expandRow.innerHTML = `
            <td colspan="4" style="text-align: center; padding: 12px; color: #667eea; font-weight: 500;">
                <span id="categoriesExpandIcon">▼</span> Показать еще ${rest.length} статей
            </td>
        `;
        expandRow.onclick = () => toggleCategoriesExpand();
        tbody.appendChild(expandRow);
        
        // Скрытые строки
        rest.forEach(([category, stats]) => {
            const row = document.createElement('tr');
            row.className = 'categories-hidden-row';
            row.style.display = 'none';
            row.style.cursor = 'pointer';
            row.title = 'Нажмите для детального отчёта';
            row.innerHTML = `
                <td style="color:#667eea;font-weight:500;">${category} <span style="font-size:11px;opacity:0.6;">→</span></td>
                <td>${stats.count}</td>
                <td>${formatCurrency(stats.total)}</td>
                <td>${formatCurrency(stats.total / stats.count)}</td>
            `;
            row.onclick = () => openCategoryReport(category);
            tbody.appendChild(row);
        });
    }
}

function toggleCategoriesExpand() {
    const hiddenRows = document.querySelectorAll('.categories-hidden-row');
    const expandIcon = document.getElementById('categoriesExpandIcon');
    const expandRow = document.getElementById('categoriesExpandRow');
    
    const isHidden = hiddenRows[0].style.display === 'none';
    hiddenRows.forEach(row => {
        row.style.display = isHidden ? 'table-row' : 'none';
    });
    
    if (isHidden) {
        expandIcon.textContent = '▲';
        expandRow.querySelector('td').innerHTML = `<span id="categoriesExpandIcon">▲</span> Скрыть`;
    } else {
        expandIcon.textContent = '▼';
        const count = hiddenRows.length;
        expandRow.querySelector('td').innerHTML = `<span id="categoriesExpandIcon">▼</span> Показать еще ${count} статей`;
    }
}

// ====== ДЕТАЛЬНЫЙ ОТЧЁТ ПО СТАТЬЕ ======
let currentReportCategory = null;


function renderCategoriesDoughnutCharts() {
    const parentIds = new Set(transactions.filter(t => t.isSplit).map(t => t.id));
    const _catStatus2 = document.getElementById('categoriesStatusFilter') ? document.getElementById('categoriesStatusFilter').value : 'actual';
    const valid = transactions.filter(t => {
        if (t.isSplit) return false;
        if (t.parentId && !parentIds.has(t.parentId)) return false;
        if (_catStatus2 === 'actual' && t.isPlanned) return false;
        return true;
    });

    const expData = {}, incData = {};
    valid.forEach(t => {
        if (!t.category) return;
        if (t.type === 'expense') expData[t.category] = (expData[t.category] || 0) + t.amount;
        else if (t.type === 'income') incData[t.category] = (incData[t.category] || 0) + t.amount;
    });

    _renderCatDonut('categoriesExpenseChart', 'catExpChartInst', expData, 'Нет расходов по статьям',
        ['#fca5a5','#f87171','#fb923c','#fdba74','#fcd34d','#fbbf24','#f59e0b','#d97706','#ef4444','#dc2626']);
    _renderCatDonut('categoriesIncomeChart', 'catIncChartInst', incData, 'Нет доходов по статьям',
        ['#6ee7b7','#34d399','#10b981','#059669','#a7f3d0','#14b8a6','#2dd4bf','#5eead4','#4ade80','#22c55e']);
}

function _renderCatDonut(canvasId, instKey, data, emptyMsg, colors) {
    const ctx = document.getElementById(canvasId);
    if (!ctx) return;
    if (typeof Chart !== 'undefined' && Chart.getChart) {
        try { const ec = Chart.getChart(ctx); if (ec) ec.destroy(); } catch(e) {}
    }
    if (window[instKey]) { try { window[instKey].destroy(); } catch(e) {} window[instKey] = null; }

    const sorted = Object.entries(data).sort((a, b) => b[1] - a[1]).slice(0, 10);
    if (sorted.length === 0) {
        ctx.style.display = 'none';
        let nd = ctx.parentElement.querySelector('.no-data-msg');
        if (!nd) { nd = document.createElement('div'); nd.className = 'no-data-msg'; nd.style.cssText = 'position:absolute;top:50%;left:50%;transform:translate(-50%,-50%);color:#94a3b8;font-size:14px;text-align:center;'; ctx.parentElement.appendChild(nd); }
        nd.textContent = emptyMsg;
        return;
    }
    ctx.style.display = 'block';
    const nd = ctx.parentElement.querySelector('.no-data-msg');
    if (nd) nd.remove();

    const total = sorted.reduce((s, [, v]) => s + v, 0);
    window[instKey] = new Chart(ctx, {
        type: 'doughnut',
        data: {
            labels: sorted.map(([k]) => k),
            datasets: [{ data: sorted.map(([, v]) => v), backgroundColor: colors, borderWidth: 2, borderColor: '#fff' }]
        },
        options: {
            responsive: true, maintainAspectRatio: false, cutout: '50%',
            plugins: {
                legend: {
                    position: 'right',
                    labels: {
                        padding: 10, font: { size: 11 },
                        generateLabels: function(chart) {
                            const d = chart.data;
                            const tot = d.datasets[0].data.reduce((a, b) => a + b, 0);
                            return d.labels.map((lbl, i) => ({
                                text: lbl + ': ' + formatCurrency(d.datasets[0].data[i]) + ' (' + (tot > 0 ? ((d.datasets[0].data[i]/tot)*100).toFixed(1) : 0) + '%)',
                                fillStyle: d.datasets[0].backgroundColor[i],
                                strokeStyle: '#fff', lineWidth: 2, index: i
                            }));
                        }
                    }
                },
                tooltip: {
                    callbacks: {
                        label: function(ctx2) {
                            if (!ctx2.parsed || ctx2.parsed === undefined) return '';
                            const pct = total > 0 ? ((ctx2.parsed / total) * 100).toFixed(1) : 0;
                            return ' ' + ctx2.label + ': ' + formatCurrency(ctx2.parsed) + ' (' + pct + '%)';
                        }
                    }
                }
            }
        }
    });
}

function openCategoryReport(categoryName) {
    currentReportCategory = categoryName;
    document.querySelectorAll('.tab-content').forEach(tab => tab.classList.remove('active'));
    document.getElementById('categoryReport').classList.add('active');
    document.getElementById('categoryReportTitle').textContent = `🎯 ${categoryName}`;
    renderCategoryReport();
}

function closeCategoryReport() {
    currentReportCategory = null;
    document.querySelectorAll('.tab-content').forEach(tab => tab.classList.remove('active'));
    document.getElementById('analytics').classList.add('active');
    // Переключаемся на вкладку Статьи
    document.querySelectorAll('[data-analytics-tab]').forEach(btn => btn.classList.remove('active'));
    const catBtn = document.querySelector('[data-analytics-tab="categories"]');
    if (catBtn) {
        catBtn.classList.add('active');
        switchAnalyticsTab('categories', catBtn);
    }
}

function renderCategoryReport() {
    if (!currentReportCategory) return;
    const statusFilter = document.getElementById('categoryReportStatusFilter') ? document.getElementById('categoryReportStatusFilter').value : 'all';

    const parentIds = new Set(transactions.filter(t => t.isSplit).map(t => t.id));
    let catTransactions = transactions.filter(t => {
        if (t.isSplit) return false;
        if (t.parentId && !parentIds.has(t.parentId)) return false;
        return (t.category || '') === currentReportCategory;
    });

    if (statusFilter === 'planned') catTransactions = catTransactions.filter(t => t.isPlanned === true);
    else if (statusFilter === 'actual') catTransactions = catTransactions.filter(t => !t.isPlanned);

    const incomeT = catTransactions.filter(t => t.type === 'income');
    const expenseT = catTransactions.filter(t => t.type === 'expense');
    const totalIncome = incomeT.reduce((s, t) => s + t.amount, 0);
    const totalExpense = expenseT.reduce((s, t) => s + t.amount, 0);
    const profit = totalIncome - totalExpense;

    document.getElementById('categoryReportIncome').textContent = formatCurrency(totalIncome);
    document.getElementById('categoryReportExpense').textContent = formatCurrency(totalExpense);
    document.getElementById('categoryReportProfit').textContent = formatCurrency(profit);
    document.getElementById('categoryReportCount').textContent = catTransactions.length;

    // Круговая диаграмма — по проектам
    renderCategoryDoughnutChart(catTransactions);

    // Таблица операций
    const tbody = document.getElementById('categoryReportTransactionsBody');
    tbody.innerHTML = '';
    if (catTransactions.length === 0) {
        tbody.innerHTML = '<tr><td colspan="6" style="text-align:center;color:#94a3b8;">Нет операций</td></tr>';
        return;
    }
    const sorted = [...catTransactions].sort((a, b) => new Date(b.date) - new Date(a.date));
    sorted.forEach(t => {
        const tr = document.createElement('tr');
        const sign = t.type === 'income' ? '+' : '-';
        const color = t.type === 'income' ? '#10b981' : '#ef4444';
        tr.innerHTML = `
            <td>${t.date || ''}</td>
            <td>${t.description || ''}</td>
            <td>${t.project || '—'}</td>
            <td>${t.account || '—'}</td>
            <td style="color:${color};font-weight:600;">${sign}${formatCurrency(t.amount)}</td>
            <td>${t.isPlanned ? '📋 План' : '✅ Факт'}</td>
        `;
        tbody.appendChild(tr);
    });
}

function renderCategoryDoughnutChart(catTransactions) {
    const ctx = document.getElementById('categoryReportChart');
    if (!ctx) return;

    // Строим данные по проектам для расходов и доходов
    const expData = {};
    const incData = {};
    catTransactions.forEach(t => {
        const key = t.project || 'Без проекта';
        if (t.type === 'expense') expData[key] = (expData[key] || 0) + t.amount;
        else incData[key] = (incData[key] || 0) + t.amount;
    });

    // Берём расходы если есть, иначе доходы
    const data = Object.keys(expData).length > 0 ? expData : incData;
    const label = Object.keys(expData).length > 0 ? 'Расходы по проектам' : 'Доходы по проектам';

    if (typeof Chart !== 'undefined' && Chart.getChart) {
        try { const ec = Chart.getChart(ctx); if (ec) ec.destroy(); } catch(e) {}
    }
    if (window.categoryReportChartInstance) {
        try { window.categoryReportChartInstance.destroy(); } catch(e) {}
        window.categoryReportChartInstance = null;
    }

    if (Object.keys(data).length === 0) {
        ctx.style.display = 'none';
        return;
    }
    ctx.style.display = 'block';

    const sorted = Object.entries(data).sort((a, b) => b[1] - a[1]).slice(0, 10);
    const total = sorted.reduce((s, [, v]) => s + v, 0);
    const colors = ['#fca5a5','#f87171','#fb923c','#fdba74','#fcd34d','#fbbf24','#10b981','#34d399','#667eea','#a78bfa'];

    window.categoryReportChartInstance = new Chart(ctx, {
        type: 'doughnut',
        data: {
            labels: sorted.map(([k]) => k),
            datasets: [{
                data: sorted.map(([, v]) => v),
                backgroundColor: colors,
                borderWidth: 2,
                borderColor: '#ffffff'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            cutout: '50%',
            plugins: {
                legend: {
                    position: 'right',
                    labels: {
                        padding: 12,
                        font: { size: 12 },
                        generateLabels: function(chart) {
                            const d = chart.data;
                            const tot = d.datasets[0].data.reduce((a, b) => a + b, 0);
                            return d.labels.map((lbl, i) => ({
                                text: `${lbl}: ${formatCurrency(d.datasets[0].data[i])} (${tot > 0 ? ((d.datasets[0].data[i]/tot)*100).toFixed(1) : 0}%)`,
                                fillStyle: d.datasets[0].backgroundColor[i],
                                strokeStyle: '#fff',
                                lineWidth: 2,
                                index: i
                            }));
                        }
                    }
                },
                title: { display: true, text: label, font: { size: 14 } },
                tooltip: {
                    callbacks: {
                        label: ctx2 => {
                            if (!ctx2.parsed || ctx2.parsed === undefined) return '';
                            const pct = total > 0 ? ((ctx2.parsed / total) * 100).toFixed(1) : 0;
                            return ` ${ctx2.label}: ${formatCurrency(ctx2.parsed)} (${pct}%)`;
                        }
                    }
                }
            }
        }
    });
}

function renderCounterpartiesTable() {
    const tbody = document.getElementById('counterpartiesBody');
    if (!tbody) return;
    
    const counterpartyStats = {};
    // Вспомогательный фильтр для аналитики:
    // - Исключаем родительские разбитые (isSplit=true) — это просто контейнеры
    // - Исключаем осиротевшие дочерние (родитель удалён)
    // - Включаем дочерние с живым родителем и обычные операции
    const parentIds = new Set(transactions.filter(t => t.isSplit).map(t => t.id));
    const analyticsTransactions = transactions.filter(t => {
        if (t.isSplit) return false;  // Исключаем родительские контейнеры
        if (t.parentId && !parentIds.has(t.parentId)) return false; // Осиротевшие дочерние
        return true;
    });
    analyticsTransactions.forEach(t => {
        if (!t.counterparty) return;
        if (!counterpartyStats[t.counterparty]) {
            counterpartyStats[t.counterparty] = { count: 0, total: 0, inn: t.inn };
        }
        counterpartyStats[t.counterparty].count++;
        counterpartyStats[t.counterparty].total += t.amount;
    });
    
    tbody.innerHTML = '';
    
    // Сортируем по убыванию общей суммы
    const sorted = Object.entries(counterpartyStats).sort((a, b) => b[1].total - a[1].total);
    
    // Разделяем на топ-10 и остальные
    const top10 = sorted.slice(0, 10);
    const rest = sorted.slice(10);
    
    // Рендерим топ-10
    top10.forEach(([counterparty, stats]) => {
        const row = document.createElement('tr');
        row.style.cursor = 'pointer';
        row.onclick = () => openCounterpartyReport(counterparty);
        row.innerHTML = `
            <td style="font-weight: 500; color: #667eea;">${counterparty}</td>
            <td>${stats.inn || '-'}</td>
            <td>${stats.count}</td>
            <td>${formatCurrency(stats.total)}</td>
        `;
        tbody.appendChild(row);
    });
    
    // Если есть остальные контрагенты, добавляем раскрывающийся список
    if (rest.length > 0) {
        const expandRow = document.createElement('tr');
        expandRow.id = 'counterpartiesExpandRow';
        expandRow.style.cursor = 'pointer';
        expandRow.style.background = '#f8fafc';
        expandRow.innerHTML = `
            <td colspan="4" style="text-align: center; padding: 12px; color: #667eea; font-weight: 500;">
                <span id="counterpartiesExpandIcon">▼</span> Показать еще ${rest.length} контрагентов
            </td>
        `;
        expandRow.onclick = () => toggleCounterpartiesExpand();
        tbody.appendChild(expandRow);
        
        // Скрытые строки
        rest.forEach(([counterparty, stats]) => {
            const row = document.createElement('tr');
            row.className = 'counterparties-hidden-row';
            row.style.display = 'none';
            row.style.cursor = 'pointer';
            row.onclick = () => openCounterpartyReport(counterparty);
            row.innerHTML = `
                <td style="font-weight: 500; color: #667eea;">${counterparty}</td>
                <td>${stats.inn || '-'}</td>
                <td>${stats.count}</td>
                <td>${formatCurrency(stats.total)}</td>
            `;
            tbody.appendChild(row);
        });
    }
}

function toggleCounterpartiesExpand() {
    const hiddenRows = document.querySelectorAll('.counterparties-hidden-row');
    const expandIcon = document.getElementById('counterpartiesExpandIcon');
    const expandRow = document.getElementById('counterpartiesExpandRow');
    
    const isHidden = hiddenRows[0].style.display === 'none';
    hiddenRows.forEach(row => {
        row.style.display = isHidden ? 'table-row' : 'none';
    });
    
    if (isHidden) {
        expandIcon.textContent = '▲';
        expandRow.querySelector('td').innerHTML = `<span id="counterpartiesExpandIcon">▲</span> Скрыть`;
    } else {
        expandIcon.textContent = '▼';
        const count = hiddenRows.length;
        expandRow.querySelector('td').innerHTML = `<span id="counterpartiesExpandIcon">▼</span> Показать еще ${count} контрагентов`;
    }
}

function updateFilters() {
    initCategories();
    
    // Update project filter — только проекты из справочника (удалённые проекты не показываем)
    const projectFilter = document.getElementById('projectFilter');
    if (projectFilter) {
        const currentProj = projectFilter.value;
        // Берём проекты из справочника (отсортированные)
        const registryProjects = projects
            .map(p => typeof p === 'string' ? p : p.name)
            .filter(Boolean)
            .sort((a, b) => a.localeCompare(b, 'ru'));
        projectFilter.innerHTML = '<option value="">Все проекты</option>';
        registryProjects.forEach(project => {
            projectFilter.innerHTML += `<option value="${project}">${project}</option>`;
        });
        // Восстанавливаем выбранное значение если оно ещё в справочнике
        if (currentProj && registryProjects.includes(currentProj)) {
            projectFilter.value = currentProj;
        }
    }
    
    // Update category filter
    const categoryFilter = document.getElementById('categoryFilter');
    if (categoryFilter) {
        const currentCat = categoryFilter.value;
        const uniqueCategories = [...new Set(transactions.map(t => t.category).filter(Boolean))];
        categoryFilter.innerHTML = '<option value="">Все статьи</option>';
        uniqueCategories.forEach(category => {
            categoryFilter.innerHTML += `<option value="${category}">${category}</option>`;
        });
        if (currentCat) categoryFilter.value = currentCat;
    }

    // Update account filter in transactions tab
    const accountFilter = document.getElementById('accountFilter');
    if (accountFilter) {
        const currentAcc = accountFilter.value;
        accountFilter.innerHTML = '<option value="">Все счета</option>';
        accounts.forEach(acc => {
            accountFilter.innerHTML += `<option value="${acc.name}">${acc.name}</option>`;
        });
        if (currentAcc) accountFilter.value = currentAcc;
    }
    
    // Update transaction category autocomplete (автодополнение уже настроено через datalist)
    updateCategorySuggestions();
    
    // Обновляем datalist для проекта и контрагента (input[list=...])
    updateProjectsList();
    updateCounterpartiesList();
    
    // Update transaction account select
    updateAccountsSelect();
}

// updateCounterpartiesSelect removed - use updateCounterpartiesList (datalist) instead

// Функция для получения диапазона дат

// ── Date Picker Component ─────────────────────────────────────────────────────

// State: current active preset per picker
const dpState = {
    dash:   { preset: 'current_month', from: '', to: '' },
    tx:     { preset: 'current_year', from: '', to: '' },
    report: { preset: 'current_year',  from: '', to: '' }
};

// Preset → { from, to } date strings (YYYY-MM-DD)
function dpPresetDates(preset) {
    const now = new Date();
    // ВАЖНО: используем локальную дату, не UTC (toISOString даёт UTC и режет день в UTC+3)
    const iso = d => d.getFullYear() + '-' + String(d.getMonth()+1).padStart(2,'0') + '-' + String(d.getDate()).padStart(2,'0');
    const ymd = (y,m,d) => `${y}-${String(m).padStart(2,'0')}-${String(d).padStart(2,'0')}`;
    
    const y = now.getFullYear(), mo = now.getMonth(); // mo = 0-based
    
    // Day-of-week helpers (Mon=0)
    const dow = (now.getDay() + 6) % 7;
    const weekStart = new Date(now); weekStart.setDate(now.getDate() - dow);
    const weekEnd   = new Date(weekStart); weekEnd.setDate(weekStart.getDate() + 6);
    
    const lastWeekStart = new Date(weekStart); lastWeekStart.setDate(weekStart.getDate() - 7);
    const lastWeekEnd   = new Date(weekStart); lastWeekEnd.setDate(weekStart.getDate() - 1);
    
    const qtr = Math.floor(mo / 3);
    const qFrom = ymd(y, qtr*3+1, 1);
    const qTo   = iso(new Date(y, qtr*3+3, 0));
    
    const lqtr = qtr - 1 < 0 ? 3 : qtr - 1;
    const lqy  = qtr - 1 < 0 ? y - 1 : y;
    const lqFrom = ymd(lqy, lqtr*3+1, 1);
    const lqTo   = iso(new Date(lqy, lqtr*3+3, 0));
    
    const today = iso(now);
    const p7s = new Date(now); p7s.setDate(now.getDate() - 7);
    const p30s = new Date(now); p30s.setDate(now.getDate() - 30);
    
    const map = {
        today:           { from: today,        to: today },
        yesterday:       { from: iso(new Date(now.getFullYear(), mo, now.getDate()-1)),
                           to:   iso(new Date(now.getFullYear(), mo, now.getDate()-1)) },
        week:            { from: iso(p7s),      to: today },
        month30:         { from: iso(p30s),     to: today },
        current_week:    { from: iso(weekStart), to: iso(weekEnd) },
        last_week:       { from: iso(lastWeekStart), to: iso(lastWeekEnd) },
        current_month:   { from: ymd(y, mo+1, 1), to: iso(new Date(y, mo+1, 0)) },
        last_month:      { from: ymd(mo===0?y-1:y, mo===0?12:mo, 1),
                           to:   iso(new Date(y, mo, 0)) },
        current_quarter: { from: qFrom, to: qTo },
        last_quarter:    { from: lqFrom, to: lqTo },
        current_year:    { from: ymd(y, 1, 1), to: ymd(y, 12, 31) },
        last_year:       { from: ymd(y-1, 1, 1), to: ymd(y-1, 12, 31) },
        all:             { from: '2020-01-01', to: ymd(y+1, 12, 31) }
    };
    return map[preset] || null;
}

const dpLabels = {
    today: 'Сегодня', yesterday: 'Вчера', week: 'Сегодня ± 7 дней',
    month30: 'Сегодня ± 30 дней', current_week: 'Текущая неделя',
    current_month: 'Текущий месяц', current_quarter: 'Текущий квартал',
    current_year: 'Текущий год', last_week: 'Прошлая неделя',
    last_month: 'Прошлый месяц', last_quarter: 'Прошлый квартал',
    last_year: 'Прошлый год', all: 'Все время'
};

function dpFormatLabel(preset, from, to) {
    if (preset && dpLabels[preset]) return dpLabels[preset];
    if (from && to) {
        const fmt = s => s.split('-').reverse().join('.');
        return fmt(from) + ' — ' + fmt(to);
    }
    return 'Выберите период';
}

function toggleDatePicker(id) {
    const drop = document.getElementById(id + 'DatePickerDropdown');
    const btn  = document.getElementById(id + 'DatePickerBtn');
    const isOpen = drop.classList.contains('dp-open');
    // Close all
    document.querySelectorAll('.date-picker-dropdown.dp-open').forEach(function(d) {
        d.classList.remove('dp-open');
    });
    document.querySelectorAll('.date-picker-btn.dp-open').forEach(function(b) {
        b.classList.remove('dp-open');
    });
    if (!isOpen) {
        drop.classList.add('dp-open');
        btn.classList.add('dp-open');
        // Sync date inputs
        const st = dpState[id];
        const fromEl = document.getElementById(id === 'dash' ? 'dashboardDateFrom' : 'dateFrom');
        const toEl   = document.getElementById(id === 'dash' ? 'dashboardDateTo'   : 'dateTo');
        if (fromEl) fromEl.value = st.from;
        if (toEl)   toEl.value   = st.to;
    }
}

// Close picker when clicking outside
document.addEventListener('click', function(e) {
    if (!e.target.closest('.date-picker-wrap')) {
        document.querySelectorAll('.date-picker-dropdown.dp-open').forEach(function(d) {
            d.classList.remove('dp-open');
        });
        document.querySelectorAll('.date-picker-btn.dp-open').forEach(function(b) {
            b.classList.remove('dp-open');
        });
    }
});

function dpSetActiveBtn(id, preset) {
    // Remove active from all presets for this picker
    const drop = document.getElementById(id + 'DatePickerDropdown');
    if (!drop) return;
    drop.querySelectorAll('.dp-preset').forEach(function(b) { b.classList.remove('dp-active'); });
    if (preset) {
        const btn = document.getElementById(id + '-preset-' + preset);
        if (btn) btn.classList.add('dp-active');
    }
}

// Map sessionPeriod.range keys → dpPreset keys
const sessionToDpPreset = {
    currentMonth: 'current_month', currentQuarter: 'current_quarter',
    currentYear: 'current_year', lastMonth: 'last_month', last30: 'month30',
    last7: 'week', custom: null
};
const dpToSessionRange = {
    current_month: 'currentMonth', current_quarter: 'currentQuarter',
    current_year: 'currentYear', last_month: 'lastMonth', month30: 'last30',
    week: 'last7', today: 'custom', yesterday: 'custom', current_week: 'custom',
    last_week: 'custom', last_quarter: 'custom', last_year: 'lastYear',
    all: 'custom'
};

function dpApply(id) {
    const st = dpState[id];
    if (id === 'dash') {
        // Sync to hidden select and custom date inputs
        const sel = document.getElementById('dashboardPeriodFilter');
        const dfEl = document.getElementById('dashboardDateFrom');
        const dtEl = document.getElementById('dashboardDateTo');
        if (dfEl) dfEl.value = st.from;
        if (dtEl) dtEl.value = st.to;
        if (sel) {
            sel.value = st.preset || 'custom';
        }
        // Update sessionPeriod
        sessionPeriod.range = (st.preset && dpToSessionRange[st.preset]) || 'custom';
        sessionPeriod.dateFrom = st.from;
        sessionPeriod.dateTo   = st.to;
        filterDashboard();
    } else if (id === 'report') {
        const dfEl = document.getElementById('reportDateFrom');
        const dtEl = document.getElementById('reportDateTo');
        if (dfEl) dfEl.value = st.from;
        if (dtEl) dtEl.value = st.to;
        renderProfitLossReport();
    } else {
        const sel  = document.getElementById('dateRangeFilter');
        const dfEl = document.getElementById('dateFrom');
        const dtEl = document.getElementById('dateTo');
        if (dfEl) dfEl.value = st.from;
        if (dtEl) dtEl.value = st.to;
        if (sel) sel.value = (st.preset && dpToSessionRange[st.preset]) || 'custom';
        sessionPeriod.range    = (st.preset && dpToSessionRange[st.preset]) || 'custom';
        sessionPeriod.dateFrom = st.from;
        sessionPeriod.dateTo   = st.to;
        filterTransactions();
    }
    // Update label
    const labelEl = document.getElementById(id + 'DatePickerLabel');
    if (labelEl) labelEl.textContent = dpFormatLabel(st.preset, st.from, st.to);
}

function selectDpPreset(id, preset) {
    const dates = dpPresetDates(preset);
    if (!dates) return;
    dpState[id].preset = preset;
    dpState[id].from   = dates.from;
    dpState[id].to     = dates.to;
    // Update date inputs in dropdown
    const fromEl = document.getElementById(id === 'dash' ? 'dashboardDateFrom' : 'dateFrom');
    const toEl   = document.getElementById(id === 'dash' ? 'dashboardDateTo'   : 'dateTo');
    if (fromEl) fromEl.value = dates.from;
    if (toEl)   toEl.value   = dates.to;
    dpSetActiveBtn(id, preset);
    dpApply(id);
    // Close dropdown
    const drop = document.getElementById(id + 'DatePickerDropdown');
    const btn  = document.getElementById(id + 'DatePickerBtn');
    if (drop) drop.classList.remove('dp-open');
    if (btn)  btn.classList.remove('dp-open');
}

function onDpDateChange(id) {
    const fromId = id === 'dash' ? 'dashboardDateFrom' : (id === 'report' ? 'reportDateFrom' : 'dateFrom');
    const toId   = id === 'dash' ? 'dashboardDateTo'   : (id === 'report' ? 'reportDateTo'   : 'dateTo');
    const fromEl = document.getElementById(fromId);
    const toEl   = document.getElementById(toId);
    const from = fromEl ? fromEl.value : '';
    const to   = toEl   ? toEl.value   : '';
    if (!from || !to) return;
    dpState[id].preset = null; // custom dates - no preset
    dpState[id].from   = from;
    dpState[id].to     = to;
    dpSetActiveBtn(id, null);
    dpApply(id);
}

// Override getDateRange to use dpState
// Override getDashboardDateRange to use dpState  
function getDpDateRange(id) {
    const st = dpState[id];
    if (!st.from || !st.to) {
        const dates = dpPresetDates('current_year');
        st.from = dates.from; st.to = dates.to; st.preset = 'current_year';
    }
    // Возвращаем строки YYYY-MM-DD — без Date объектов, без проблем с timezone
    return { start: st.from, end: st.to, dateFrom: st.from, dateTo: st.to };
}

// Initialize pickers on app load
function initDatePickers() {
    selectDpPreset('dash',   'month30');   // По умолчанию показываем последние 30 дней
    selectDpPreset('tx',     'month30');   // По умолчанию показываем последние 30 дней
    selectDpPreset('report', 'current_year');
}

// ─────────────────────────────────────────────────────────────────────────────
function getDateRange() {
    // Use dpState for date range (date picker component)
    return getDpDateRange('tx');
    // eslint-disable-next-line no-unreachable
    const dateRangeFilter = document.getElementById('dateRangeFilter');
    if (!dateRangeFilter) return null;
    
    const today = new Date();
    today.setHours(0, 0, 0, 0);
    
    // Дата для конца диапазона: сегодня + 1 год (для плановых операций)
    const futureEnd = new Date(today);
    futureEnd.setFullYear(futureEnd.getFullYear() + 1);
    futureEnd.setHours(23, 59, 59, 999);
    
    const range = dateRangeFilter.value;
    let start, end;
    
    switch(range) {
        case 'last7':
            start = new Date(today);
            start.setDate(start.getDate() - 7);
            end = futureEnd; // Включаем будущие операции
            break;
        case 'last30':
            start = new Date(today);
            start.setDate(start.getDate() - 30);
            end = futureEnd; // Включаем будущие операции
            break;
        case 'currentMonth':
            start = new Date(today.getFullYear(), today.getMonth(), 1);
            end = futureEnd; // Включаем будущие операции
            break;
        case 'currentQuarter':
            const quarter = Math.floor(today.getMonth() / 3);
            start = new Date(today.getFullYear(), quarter * 3, 1);
            end = futureEnd; // Включаем будущие операции
            break;
        case 'currentYear':
            start = new Date(today.getFullYear(), 0, 1);
            end = futureEnd; // Включаем будущие операции
            break;
        case 'lastMonth': {
            const lm = new Date(today.getFullYear(), today.getMonth() - 1, 1);
            const lmEnd = new Date(today.getFullYear(), today.getMonth(), 0);
            lmEnd.setHours(23, 59, 59, 999);
            start = lm;
            end = lmEnd;
            break;
        }
        case 'custom': {
            // Читаем даты из sessionPeriod (надёжнее чем из DOM после закрытия модалки)
            const cfrom = sessionPeriod.dateFrom || (document.getElementById('dateFrom') && document.getElementById('dateFrom').value);
            const cto   = sessionPeriod.dateTo   || (document.getElementById('dateTo')   && document.getElementById('dateTo').value);
            if (!cfrom || !cto) return null;
            start = new Date(cfrom);
            end   = new Date(cto);
            start.setHours(0, 0, 0, 0);
            end.setHours(23, 59, 59, 999);
            break;
        }
        default:
            return null;
    }
    
    return { start, end };
}

// Обработчик изменения типа диапазона дат
function handleDateRangeChange() {
    const dateRangeFilter = document.getElementById('dateRangeFilter');
    const txCustomDates = document.getElementById('txCustomDates');
    
    if (dateRangeFilter && dateRangeFilter.value === 'custom') {
        // Показываем inline поля дат
        if (txCustomDates) txCustomDates.style.display = 'flex';
        const today = new Date();
        const dfEl = document.getElementById('dateFrom');
        const dtEl = document.getElementById('dateTo');
        if (dfEl && !dfEl.value) {
            dfEl.value = sessionPeriod.dateFrom || new Date(today.getFullYear(), today.getMonth(), 1).toISOString().split('T')[0];
        }
        if (dtEl && !dtEl.value) {
            dtEl.value = sessionPeriod.dateTo || today.toISOString().split('T')[0];
        }
        // Применяем сразу если даты уже заполнены
        if (dfEl && dfEl.value && dtEl && dtEl.value) {
            saveTransactionsPeriod();
            filterTransactions();
        }
    } else {
        if (txCustomDates) txCustomDates.style.display = 'none';
        saveTransactionsPeriod();
        filterTransactions();
    }
}

function applyCustomDateRange() {
    saveTransactionsPeriod();
    filterTransactions();
}

function filterTransactions() {
    // Просто вызываем renderTransactions, которая уже учитывает все фильтры
    renderTransactions();
}

function resetAllTransactionFilters() {
    const sf = document.getElementById('statusFilter');
    const tf = document.getElementById('typeFilter');
    const pf = document.getElementById('projectFilter');
    const cf = document.getElementById('categoryFilter');
    const af = document.getElementById('accountFilter');
    const sr = document.getElementById('searchFilter');
    if (sf) sf.value = 'all';
    if (tf) tf.value = '';
    if (pf) pf.value = '';
    if (cf) cf.value = '';
    if (af) af.value = '';
    if (sr) sr.value = '';
    selectDpPreset('tx', 'all');
    renderTransactions();
}

// Transaction CRUD
function openAddTransaction(type = 'expense') {
    const today = new Date().toISOString().split('T')[0];
    document.getElementById('transactionDate').value = today;
    document.getElementById('transactionAccrualDate').value = ''; // Пусто, будет = дате операции
    document.getElementById('transactionType').value = type;
    
    // Обновляем заголовок
    updateTransactionModalTitle(type, false);
    
    document.getElementById('transactionDescription').value = '';
    document.getElementById('transactionAmount').value = '';
    document.getElementById('transactionCurrency').value = 'RUR';
    document.getElementById('transactionCategory').value = '';
    document.getElementById('transactionProject').value = '';
    document.getElementById('transactionCounterparty').value = '';
    
    const accountField = document.getElementById('transactionAccount');
    if (accountField) accountField.value = '';
    
    // Инициализация полей перевода
    const transferFrom = document.getElementById('transferFromAccount');
    const transferTo = document.getElementById('transferToAccount');
    if (transferFrom) transferFrom.value = '';
    if (transferTo) transferTo.value = '';
    
    // Показываем обычные поля, скрываем поля перевода
    handleTransactionTypeChange();
    
    // Обновляем автодополнение категорий для текущего типа
    updateCategorySuggestions();
    updateFilters();
    
    // Настраиваем форматирование суммы
    setupAmountFormatting();
    
    // Обновляем списки счетов для перевода
    updateTransferAccountsSelect();
    
    // Удаляем editId чтобы показать что это новая операция
    document.getElementById('transactionModal').dataset.editId = '';
    // Hide delete button for new transactions
    const _delBtn = document.getElementById('deleteTransactionBtn');
    if (_delBtn) _delBtn.style.display = 'none';
    // Show AI suggest button for new transactions (no auto-suggest)
    aiSuggestCheckModal(null);
    
    // Показываем кнопку "Разбить" для доходов и расходов
    const splitBtn = document.getElementById('splitTransactionBtn');
    if (splitBtn) {
        splitBtn.style.display = 'inline-block';
    }

    // Чекбокс план/факт — по умолчанию снят (фактическая)
    const plannedCb = document.getElementById('transactionIsPlanned');
    if (plannedCb) plannedCb.checked = false;

    openModal('transactionModal');
    // Deferred smart sort — runs after modal paint, doesn't block open
    requestAnimationFrame(() => setTimeout(_aiApplySmartSort, 0));
}

// Функция обновления заголовка модального окна
function updateTransactionModalTitle(type, isEdit) {
    const title = document.getElementById('transactionModalTitle');
    if (!title) return;
    
    if (isEdit) {
        // При редактировании
        if (type === 'income') {
            title.textContent = 'Операция прихода';
        } else if (type === 'expense') {
            title.textContent = 'Операция расхода';
        } else if (type === 'transfer') {
            title.textContent = 'Операция перевода';
        }
    } else {
        // При добавлении новой
        if (type === 'income') {
            title.textContent = 'Добавить операцию прихода';
        } else if (type === 'expense') {
            title.textContent = 'Добавить операцию расхода';
        } else if (type === 'transfer') {
            title.textContent = 'Добавить перевод';
        }
    }
}

// Функция переключения полей при изменении типа операции
function handleTransactionTypeChange() {
    const type = document.getElementById('transactionType').value;
    const regularFields = document.getElementById('regularTransactionFields');
    const transferFields = document.getElementById('transferFields');
    
    // Обновляем заголовок при изменении типа
    const editId = document.getElementById('transactionModal').dataset.editId;
    updateTransactionModalTitle(type, !!editId);
    
    // Скрываем/показываем поле даты начисления
    const accrualDateField = document.getElementById('transactionAccrualDate');
    if (accrualDateField) {
        if (type === 'transfer') {
            // Для переводов скрываем дату начисления и устанавливаем её равной дате операции
            accrualDateField.disabled = true;
            accrualDateField.value = document.getElementById('transactionDate').value;
            accrualDateField.style.opacity = '0.5';
        } else {
            // Для доходов/расходов показываем
            accrualDateField.disabled = false;
            accrualDateField.style.opacity = '1';
        }
    }
    
    if (type === 'transfer') {
        regularFields.style.display = 'none';
        transferFields.style.display = 'block';
        // Синхронизируем дату перевода из основного поля даты (из выписки)
        const mainDate = document.getElementById('transactionDate').value;
        const transferDateField = document.getElementById('transferDate');
        if (transferDateField && mainDate) {
            transferDateField.value = mainDate;
        }
        // Обновляем списки счетов и предзаполняем "со счёта" из текущего счёта операции
        const prevFrom = document.getElementById('transferFromAccount') ? document.getElementById('transferFromAccount').value : '';
        const prevTo   = document.getElementById('transferToAccount')   ? document.getElementById('transferToAccount').value   : '';
        updateTransferAccountsSelect();
        // Если поле "со счёта" пустое — подставляем счёт из редактируемой операции
        const fromSel = document.getElementById('transferFromAccount');
        const toSel   = document.getElementById('transferToAccount');
        if (fromSel && !fromSel.value) {
            // Пробуем взять из поля счёта обычной операции
            const accField = document.getElementById('transactionAccount');
            if (accField && accField.value) {
                fromSel.value = accField.value;
            } else if (prevFrom) {
                fromSel.value = prevFrom;
            }
        }
        if (toSel && !toSel.value && prevTo) {
            toSel.value = prevTo;
        }
    } else {
        regularFields.style.display = 'block';
        transferFields.style.display = 'none';
        
        // Обновляем список категорий для нового типа
        updateCategorySuggestions();
        
        // Очищаем поле категории если выбранная категория не подходит для нового типа
        const categoryInput = document.getElementById('transactionCategory');
        if (categoryInput && categoryInput.value) {
            // Find category matching BOTH name and current type
            const exactMatch = categories.find(c => c.name === categoryInput.value && c.type === type);
            const anyMatch   = categories.find(c => c.name === categoryInput.value);
            // Only clear if a category with this name exists but NONE of them match current type
            if (anyMatch && !exactMatch) {
                categoryInput.value = ''; // Очищаем только если нет версии нужного типа
            }
        }
    }
}

// Обновление списков счетов для перевода
function updateTransferAccountsSelect() {
    const fromSelect = document.getElementById('transferFromAccount');
    const toSelect = document.getElementById('transferToAccount');
    
    if (!fromSelect || !toSelect) return;
    
    const currentFrom = fromSelect.value;
    const currentTo = toSelect.value;
    
    fromSelect.innerHTML = '<option value="">Выберите счет</option>';
    toSelect.innerHTML = '<option value="">Выберите счет</option>';
    
    accounts.forEach(acc => {
        fromSelect.innerHTML += `<option value="${acc.name}">${acc.name} (${acc.legalEntity})</option>`;
        toSelect.innerHTML += `<option value="${acc.name}">${acc.name} (${acc.legalEntity})</option>`;
    });
    
    if (currentFrom) fromSelect.value = currentFrom;
    if (currentTo) toSelect.value = currentTo;
}


// Delete transaction directly from edit modal
function deleteTransactionFromModal() {
    const modal = document.getElementById('transactionModal');
    const editId = modal.dataset.editId;
    if (!editId) return;
    closeModal('transactionModal');
    deleteTransaction(Number(editId) || editId);
}

// Show animated notice when new entities are auto-added to directories
function showNewEntitiesNotice(entities) {
    if (!entities || !entities.length) return;

    // Remove existing notice if any
    const existing = document.getElementById('newEntitiesNotice');
    if (existing) existing.remove();

    const notice = document.createElement('div');
    notice.id = 'newEntitiesNotice';
    notice.style.cssText = `
        position: fixed;
        bottom: 24px;
        left: 50%;
        transform: translateX(-50%) translateY(20px);
        background: #1e293b;
        color: white;
        border-radius: 12px;
        padding: 14px 20px;
        box-shadow: 0 8px 24px rgba(0,0,0,0.25);
        z-index: 99999;
        font-family: inherit;
        font-size: 13px;
        max-width: 420px;
        opacity: 0;
        transition: all 0.3s cubic-bezier(0.34, 1.56, 0.64, 1);
        pointer-events: none;
    `;

    const rows = entities.map(e => `
        <div style="display:flex; align-items:center; gap:8px; padding:3px 0;">
            <span style="font-size:14px;">${e.icon}</span>
            <span style="color:#94a3b8; font-size:12px;">${e.label}:</span>
            <span style="color:#a5f3fc; font-weight:500;">${e.value}</span>
            <span style="margin-left:auto; color:#4ade80; font-size:11px; font-weight:600;">+ добавлен</span>
        </div>
    `).join('');

    notice.innerHTML = `
        <div style="display:flex; align-items:center; gap:8px; margin-bottom:${entities.length > 1 ? 8 : 0}px;">
            <span style="font-size:15px;">✦</span>
            <span style="font-weight:600; color:white;">Добавлено в справочники</span>
        </div>
        ${entities.length > 1 ? `<div style="border-top:1px solid rgba(255,255,255,0.1); padding-top:8px;">${rows}</div>` : `<div style="color:#94a3b8; margin-top:4px;">${entities[0].icon} ${entities[0].label}: <span style="color:#a5f3fc; font-weight:500;">${entities[0].value}</span> <span style="color:#4ade80; font-weight:600; font-size:11px; margin-left:4px;">+ добавлен</span></div>`}
    `;

    document.body.appendChild(notice);

    // Animate in
    requestAnimationFrame(() => {
        requestAnimationFrame(() => {
            notice.style.opacity = '1';
            notice.style.transform = 'translateX(-50%) translateY(0)';
        });
    });

    // Auto-dismiss after 3.5s
    setTimeout(() => {
        notice.style.opacity = '0';
        notice.style.transform = 'translateX(-50%) translateY(10px)';
        setTimeout(() => notice.remove(), 350);
    }, 3500);
}

function saveTransaction() {
    const modal = document.getElementById('transactionModal');
    const editId = modal.dataset.editId;
    const type = document.getElementById('transactionType').value;
    
    // Получаем ИНН контрагента (если это input с datalist, берем значение напрямую)
    const counterpartyInput = document.getElementById('transactionCounterparty');
    const counterpartyValue = counterpartyInput ? counterpartyInput.value.trim() : '';
    
    // Ищем ИНН в массиве контрагентов
    let inn = '';
    if (counterpartyValue) {
        const foundCounterparty = counterparties.find(cp => cp.name === counterpartyValue);
        if (foundCounterparty) {
            inn = foundCounterparty.inn || '';
        }
    }
    
    let transactionData;
    const _newEntities = []; // Новые сущности добавленные при сохранении

    if (type === 'transfer') {
        // Обработка перевода
        const fromAccount = document.getElementById('transferFromAccount').value;
        const toAccount = document.getElementById('transferToAccount').value;
        
        if (!fromAccount || !toAccount) {
            showAlert('Выберите счета для перевода', 'error');
            return;
        }
        
        if (fromAccount === toAccount) {
            showAlert('Счета должны быть различными', 'error');
            return;
        }
        
        const transactionDate = document.getElementById('transactionDate').value;
        const description = document.getElementById('transferDescription') ? 
            document.getElementById('transferDescription').value : 
            document.getElementById('transactionDescription').value;
        
        transactionData = {
            date: transactionDate,
            accrualDate: transactionDate,
            description: description || 'Перевод между счетами',
            amount: parseFormattedAmount(document.getElementById('transactionAmount').value),
            type: 'transfer',
            currency: document.getElementById('transactionCurrency').value || 'RUR',
            fromAccount: fromAccount,
            toAccount: toAccount,
            category: 'Перевод',
            project: '',
            counterparty: '',
            inn: '',
            account: fromAccount
        };
    } else {
        // Обычная операция
        const transactionDate = document.getElementById('transactionDate').value;
        
        // Проверяем checkbox даты начисления
        const enableAccrualDate = document.getElementById('enableAccrualDate');
        const accrualDate = (enableAccrualDate && enableAccrualDate.checked) ?
            (document.getElementById('transactionAccrualDate').value || transactionDate) :
            transactionDate;
        
        // Получаем значения из полей (теперь это input с datalist)
        const categoryValue = document.getElementById('transactionCategory') ? 
            document.getElementById('transactionCategory').value.trim() : '';
        const projectValue = document.getElementById('transactionProject') ? 
            document.getElementById('transactionProject').value.trim() : '';
        
        // ✅ АВТОМАТИЧЕСКОЕ ДОБАВЛЕНИЕ В СПРАВОЧНИКИ (без confirm)
        
        // 1. Проверяем и добавляем категорию
        if (categoryValue && !categories.find(c => c.name === categoryValue && c.type === type)) {
            categories.push({
                name: categoryValue,
                type: type,
                group: type === 'income' ? 'Прочие доходы' : 'Прочие расходы'
            });
            _newEntities.push({ label: type === 'income' ? 'Статья доходов' : 'Статья расходов', value: categoryValue, icon: '🏷️' });
        }
        
        // 2. Проверяем и добавляем проект
        if (projectValue) {
            const _pNorm = projectValue.trim().toLowerCase();
            const _pExists = projects.some(p => (typeof p === 'string' ? p : p.name).trim().toLowerCase() === _pNorm);
            if (!_pExists) {
                projects.push(projectValue);
                _newEntities.push({ label: 'Проект', value: projectValue, icon: '📁' });
            }
        }
        
        // 3. Проверяем и добавляем контрагента
        if (counterpartyValue && !counterparties.find(cp => cp.name === counterpartyValue)) {
            counterparties.push({
                name: counterpartyValue,
                inn: inn || '',
                kpp: ''
            });
            _newEntities.push({ label: 'Контрагент', value: counterpartyValue, icon: '🏢' });
        }
        
        transactionData = {
            date: transactionDate,
            accrualDate: accrualDate,
            description: document.getElementById('transactionDescription').value || '',
            amount: parseFormattedAmount(document.getElementById('transactionAmount').value),
            type: type,
            currency: document.getElementById('transactionCurrency').value || 'RUR',
            category: categoryValue,
            project: projectValue,
            counterparty: counterpartyValue,
            inn: inn,
            account: document.getElementById('transactionAccount').value
        };

        // Обязательный выбор счёта
        if (!transactionData.account) {
            showAlert('Выберите счёт для операции', 'error');
            const accEl = document.getElementById('transactionAccount');
            if (accEl) { accEl.style.borderColor = '#ef4444'; setTimeout(() => accEl.style.borderColor = '', 2000); }
            return;
        }
    }
    
    if (!transactionData.amount || isNaN(transactionData.amount)) {
        showAlert('Укажите сумму операции', 'error');
        return;
    }
    
    // Определяем плановость
    const plannedCheckbox = document.getElementById('transactionIsPlanned');
    const manualPlanned = plannedCheckbox ? plannedCheckbox.checked : null;

    const today = new Date();
    today.setHours(0, 0, 0, 0);
    const transactionDate = new Date(transactionData.date);
    transactionDate.setHours(0, 0, 0, 0);

    // Если пользователь явно выставил чекбокс — используем его значение
    // Иначе — дата в будущем = плановая
    if (manualPlanned !== null) {
        transactionData.isPlanned = manualPlanned;
    } else {
        transactionData.isPlanned = transactionDate > today;
    }
    
    if (editId) {
        // Редактирование существующей транзакции
        const index = transactions.findIndex(t => t.id == editId);
        if (index !== -1) {
            const oldTransaction = transactions[index];

            // isPlanned уже определён через manualPlanned выше — больше не переопределяем

            if (type === 'transfer') {
                if (oldTransaction.project && !transactionData.project) {
                    transactionData.project = oldTransaction.project;
                }
                if (oldTransaction.counterparty && !transactionData.counterparty) {
                    transactionData.counterparty = oldTransaction.counterparty;
                }
                if (oldTransaction.inn && !transactionData.inn) {
                    transactionData.inn = oldTransaction.inn;
                }
                if (oldTransaction.category && transactionData.category === 'Перевод' && oldTransaction.category !== 'Перевод') {
                    transactionData.category = oldTransaction.category;
                }
            }
            
            transactions[index] = {
                ...transactions[index],
                ...transactionData
            };
            // Stamp with user info (update)
            stampTransaction(transactions[index], false);
            
            // Если включено повторение — создаём плановые копии
            const enableRecurringEdit = document.getElementById('enableRecurring');
            if (enableRecurringEdit && enableRecurringEdit.checked) {
                createRecurringTransactions(transactions[index]);
            }
            
            showAlert('Операция обновлена', 'success');
            if (_newEntities.length > 0) setTimeout(() => showNewEntitiesNotice(_newEntities), 400);
        }
        delete modal.dataset.editId;
    } else {
        // Добавление новой транзакции
        const transaction = {
            id: Date.now(),
            ...transactionData
        };
        
        // Применяем правила автоматизации к новой операции
        applyAutomationRulesToTransaction(transaction);
        // Stamp with user info
        stampTransaction(transaction, true);
        // Mark that real data exists - clear demo flag
        localStorage.removeItem('isDemoData');
        transactions.push(transaction);
        
        // Проверяем checkbox повторения
        const enableRecurring = document.getElementById('enableRecurring');
        if (enableRecurring && enableRecurring.checked) {
            createRecurringTransactions(transaction);
        }
        
        if (transaction.isPlanned) {
            const statusFilter = document.getElementById('statusFilter');
            if (statusFilter) {
                statusFilter.value = 'all';
            }
        }
        
        showAlert('Операция успешно добавлена', 'success');
        if (_newEntities.length > 0) setTimeout(() => showNewEntitiesNotice(_newEntities), 400);
    }
    
    saveLocalData();
    closeModal('transactionModal');
    
    if (currentReportProject) {
        renderProjectReport();
    }
    // Немедленно обновляем список операций и дашборд
    renderTransactions();
    renderDashboard();
    updateFilters();

    // Прокручиваем к обновлённой/новой операции и подсвечиваем её
    if (editId) {
        requestAnimationFrame(() => {
            const row = document.querySelector(`tr[data-id="${editId}"]`);
            if (row) {
                row.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                row.style.transition = 'background 0s';
                row.style.background = '#eef2ff';
                setTimeout(() => {
                    row.style.transition = 'background 1.2s ease';
                    row.style.background = '';
                }, 50);
            }
        });
    } else {
        // Новая операция — прокрутить в начало списка
        requestAnimationFrame(() => {
            const tbody = document.getElementById('transactionsBody');
            if (tbody && tbody.firstChild) {
                tbody.firstChild.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                const row = tbody.firstChild;
                row.style.transition = 'background 0s';
                row.style.background = '#f0fdf4';
                setTimeout(() => {
                    row.style.transition = 'background 1.2s ease';
                    row.style.background = '';
                }, 50);
            }
        });
    }
}
    

function editTransaction(id) {
    const transaction = transactions.find(t => t.id === id);
    if (!transaction) return;
    
    // Fill form with transaction data - СНАЧАЛА заполняем ВСЕ поля
    document.getElementById('transactionDate').value = transaction.date;
    document.getElementById('transactionAccrualDate').value = transaction.accrualDate || transaction.date;
    document.getElementById('transactionType').value = transaction.type;
    
    // Обновляем заголовок
    updateTransactionModalTitle(transaction.type, true);
    
    document.getElementById('transactionDescription').value = transaction.description || '';
    
    // Форматируем сумму с разделителями
    const amountParts = transaction.amount.toString().split('.');
    const integerPart = amountParts[0].replace(/\B(?=(\d{3})+(?!\d))/g, ' ');
    const formattedAmount = amountParts[1] !== undefined ? integerPart + '.' + amountParts[1] : integerPart;
    document.getElementById('transactionAmount').value = formattedAmount;
    
    document.getElementById('transactionCurrency').value = transaction.currency || 'RUR';
    
    // Заполняем общие поля для всех типов ПЕРЕД переключением видимости
    document.getElementById('transactionCategory').value = transaction.category || '';
    document.getElementById('transactionProject').value = transaction.project || '';
    document.getElementById('transactionCounterparty').value = transaction.counterparty || '';
    
    // Обработка полей в зависимости от типа операции
    if (transaction.type === 'transfer') {
        // Для перевода заполняем поля счетов
        const transferFromField = document.getElementById('transferFromAccount');
        const transferToField = document.getElementById('transferToAccount');
        if (transferFromField) transferFromField.value = transaction.fromAccount || '';
        if (transferToField) transferToField.value = transaction.toAccount || '';
        
        // ПОСЛЕ заполнения всех полей переключаем видимость
        handleTransactionTypeChange();
        updateTransferAccountsSelect();
    } else {
        // Для обычных операций заполняем поле счета
        const accountField = document.getElementById('transactionAccount');
        if (accountField) accountField.value = transaction.account || '';
        
        // ПОСЛЕ заполнения всех полей переключаем видимость
        handleTransactionTypeChange();
    }
    
    // Обновляем автодополнение для текущего типа
    updateCategorySuggestions();
    updateProjectsList();
    updateCounterpartiesList();
    updateFilters();
    
    // Настраиваем форматирование суммы
    setupAmountFormatting();
    
    // Store id for update
    document.getElementById('transactionModal').dataset.editId = id;
    // Show delete button in edit mode
    const delBtn = document.getElementById('deleteTransactionBtn');
    if (delBtn) delBtn.style.display = 'inline-flex';
    // Show AI suggest button and auto-suggest if enabled
    aiSuggestCheckModal(transaction);
    
    // Показываем кнопку "Разбить" только при редактировании и если не перевод
    const splitBtn = document.getElementById('splitTransactionBtn');
    if (splitBtn && transaction.type !== 'transfer') {
        splitBtn.style.display = 'inline-block';
    }

    // Выставляем чекбокс план/факт из данных операции
    const plannedCb = document.getElementById('transactionIsPlanned');
    if (plannedCb) plannedCb.checked = !!transaction.isPlanned;

    openModal('transactionModal');
}

function copyTransaction(id) {
    const original = transactions.find(t => t.id === id);
    if (!original) return;

    const today = new Date().toISOString().split('T')[0];
    const newId = Date.now();

    // Копируем основную операцию
    const copy = Object.assign({}, original, {
        id: newId,
        date: today,
        accrualDate: original.accrualDate ? today : today,
        isPlanned: false,
        parentId: undefined,
        recurringId: undefined,
        matchedFromImport: undefined,
        docNum: undefined,
        splitChildren: undefined,
        isSplit: false
    });

    // Если операция разбита — копируем дочерние
    if (original.isSplit && original.splitChildren && original.splitChildren.length > 0) {
        const newChildIds = [];
        original.splitChildren.forEach(childId => {
            const child = transactions.find(t => t.id === childId);
            if (!child) return;
            const newChildId = Date.now() + Math.floor(Math.random() * 10000) + newChildIds.length + 1;
            const childCopy = Object.assign({}, child, {
                id: newChildId,
                date: today,
                accrualDate: child.accrualDate ? today : today,
                parentId: newId,
                isPlanned: false,
                recurringId: undefined,
                matchedFromImport: undefined,
                docNum: undefined
            });
            transactions.push(childCopy);
            newChildIds.push(newChildId);
        });
        copy.isSplit = true;
        copy.splitChildren = newChildIds;
    }

    transactions.push(copy);
    saveLocalData();
    renderTransactions();

    // Открываем окно редактирования новой копии
    editTransaction(newId);
}

function deleteTransaction(id) {
    if (!confirm('Удалить эту операцию?')) return;
    
    // Удаляем саму операцию и все её дочерние (разбитые части)
    transactions = transactions.filter(t => t.id !== id && t.parentId !== id);
    saveLocalData();
    renderDashboard();
    renderTransactions();
    
    // Если мы на странице отчета по проекту, обновляем и его
    if (currentReportProject) {
        renderProjectReport();
    }
    
    showAlert('Операция удалена', 'success');
}

// Подтверждение плановой операции (переводв фактическую)
function confirmTransaction(id) {
    const transaction = transactions.find(t => t.id === id);
    if (!transaction) return;
    if (!confirm(`Подтвердить операцию как фактическую?\n\n${transaction.counterparty || ''} ${transaction.amount ? formatCurrency(transaction.amount) : ''}\nДата: ${transaction.date || ''}\n\nПлановая станет фактической.`)) return;
    transaction.isPlanned = false;
    saveLocalData();
    renderDashboard();
    renderTransactions();
    updateFilters();
    showAlert('✅ Операция подтверждена как фактическая', 'success');
}

// File import
async function handleFileUpload(event) {
    const file = event.target.files[0];
    if (!file) return;
    
    showAlert('Импорт файла...', 'success');
    
    // В реальном приложении здесь будет парсинг Excel файла
    // Для демо используем заглушку
    setTimeout(() => {
        showAlert('Импорт завершен! Добавлено операций: ' + transactions.length, 'success');
        renderDashboard();
        renderTransactions();
    }, 1000);
}

function confirmImport() {
    showAlert('Данные импортированы!', 'success');
    document.getElementById('importPreview').style.display = 'none';
}

// Utility functions
function formatCurrency(amount) {
    return new Intl.NumberFormat('ru-RU', {
        style: 'currency',
        currency: 'RUB',
        minimumFractionDigits: 2,
        maximumFractionDigits: 2
    }).format(amount);
}

function formatDate(dateString) {
    const date = new Date(dateString);
    return date.toLocaleDateString('ru-RU');
}

// Запоминаем Y последнего клика: точка клика всегда находится в видимой области экрана,
// поэтому служит ориентиром для позиционирования панели (родительское окно кросс-доменное)
document.addEventListener('mousedown', function(e) {
    if (e.target && e.target.closest && e.target.closest('.modal')) return;
    window._lastClickPageY = e.pageY || 0;
}, true);

function openModal(modalId) {
    const modal = document.getElementById(modalId);
    if (modal) {
        // Добавляем overlay если его нет
        if (!modal.querySelector('.modal-overlay')) {
            const overlay = document.createElement('div');
            overlay.className = 'modal-overlay';
            overlay.onclick = () => closeModal(modalId);
            modal.insertBefore(overlay, modal.firstChild);
        }
        modal.classList.add('active');
        const content = modal.querySelector('.modal-content');
        if (content) content.scrollTop = 0;
    }
}

function closeModal(modalId) {
    document.getElementById(modalId).classList.remove('active');
    ['splitGlobalDd','categoryDropdown','projectDropdown','counterpartyDropdown'].forEach(id => {
        const el = document.getElementById(id);
        if (el) el.style.display = 'none';
    });
}

function showAlert(message, type) {
    // Удаляем существующие toast
    const existingToasts = document.querySelectorAll('.toast');
    existingToasts.forEach(toast => toast.remove());
    
    // Создаем toast
    const toast = document.createElement('div');
    toast.className = `toast ${type}`;
    
    // Добавляем иконку
    const icon = document.createElement('span');
    icon.textContent = type === 'success' ? '✓' : '✕';
    icon.style.fontSize = '20px';
    icon.style.fontWeight = 'bold';
    
    // Добавляем текст
    const text = document.createElement('span');
    text.textContent = message;
    
    toast.appendChild(icon);
    toast.appendChild(text);
    
    document.body.appendChild(toast);
    
    // Удаляем toast через 3 секунды
    setTimeout(() => {
        toast.style.animation = 'slideOut 0.3s ease-out';
        setTimeout(() => toast.remove(), 300);
    }, 3000);
}

// Data management functions
function exportData() {
    const data = {
        transactions: transactions,
        categories: categories,
        projects: projects,
        exportDate: new Date().toISOString(),
        version: '5.0'
    };
    
    const json = JSON.stringify(data, null, 2);
    const blob = new Blob([json], { type: 'application/json' });
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = `finance-export-${new Date().toISOString().split('T')[0]}.json`;
    document.body.appendChild(a);
    a.click();
    document.body.removeChild(a);
    URL.revokeObjectURL(url);
    
    showAlert('✅ Данные экспортированы', 'success');
}

// Clear only transactions (keeps categories, projects, accounts)
function clearAllTransactions() {
    const count = transactions.length;
    if (count === 0) { showAlert('Нет операций для удаления', 'info'); return; }
    if (!confirm('Удалить все ' + count + ' операций?\n\nКатегории, проекты и счета будут сохранены.\nЭто действие нельзя отменить.')) return;
    transactions = [];
    localStorage.removeItem('isDemoData');
    saveLocalData();
    renderTransactions();
    renderDashboard();
    renderAnalytics();
    updateFilters();
    showAlert('Удалено ' + count + ' операций', 'success');
}


function clearAllData() {
    if (!confirm('Удалить ВСЕ данные? Это действие нельзя отменить!')) return;
    if (!confirm('Вы уверены? Все операции, категории и проекты будут удалены!')) return;
    
    transactions = [];
    categories = [];
    projects = [];
    
    saveLocalData();
    renderDashboard();
    renderTransactions();
    renderAnalytics();
    updateFilters();
    
    showAlert('Все данные удалены', 'success');
}

// ── Очистка операций импорта (Настройки → Данные) ───────────────────────────

function initCleanupSettings() {
    const sel = document.getElementById('cleanupAccount');
    if (!sel) return;
    // Заполняем список счетов
    sel.innerHTML = '<option value="">— Все счета —</option>';
    accounts.forEach(function(a) {
        const opt = document.createElement('option');
        opt.value = a.name;
        opt.textContent = a.name + (a.legalEntity ? ' (' + a.legalEntity + ')' : '');
        sel.appendChild(opt);
    });
    // Ставим даты по умолчанию: начало текущего года — сегодня
    const now = new Date();
    const df = document.getElementById('cleanupFrom');
    const dt = document.getElementById('cleanupTo');
    if (df && !df.value) df.value = now.getFullYear() + '-01-01';
    if (dt && !dt.value) dt.value = now.toISOString().split('T')[0];
}

function getCleanupFilter() {
    const accountName = (document.getElementById('cleanupAccount') || {}).value || '';
    const fromVal     = (document.getElementById('cleanupFrom')   || {}).value || '';
    const toVal       = (document.getElementById('cleanupTo')     || {}).value || '';
    return { accountName, fromVal, toVal };
}

function matchesCleanupFilter(t, f) {
    if (f.accountName && (t.account || '') !== f.accountName) return false;
    if (f.fromVal && t.date < f.fromVal) return false;
    if (f.toVal   && t.date > f.toVal)   return false;
    return true;
}

function previewCleanup() {
    const f = getCleanupFilter();
    const toDelete = transactions.filter(function(t) { return matchesCleanupFilter(t, f); });
    const preview  = document.getElementById('cleanupPreview');
    if (!preview) return;
    
    if (toDelete.length === 0) {
        preview.style.display = 'block';
        preview.innerHTML = '✅ Операций по заданным параметрам не найдено.';
        return;
    }
    
    // Группируем по счёту
    const byAccount = {};
    toDelete.forEach(function(t) {
        const acc = t.account || '(без счёта)';
        if (!byAccount[acc]) byAccount[acc] = { count: 0, income: 0, expense: 0 };
        byAccount[acc].count++;
        if (t.type === 'income')  byAccount[acc].income  += t.amount;
        if (t.type === 'expense') byAccount[acc].expense += t.amount;
    });
    
    let html = '<strong>Будет удалено ' + toDelete.length + ' операций:</strong><br>';
    Object.entries(byAccount).forEach(function(entry) {
        const acc = entry[0], s = entry[1];
        html += '<div style="margin-top:6px; padding:6px; background:#f8fafc; border-radius:4px;">';
        html += '<b>' + acc + '</b>: ' + s.count + ' операций';
        if (s.income > 0)  html += ' | Доход: '  + s.income.toLocaleString('ru-RU')  + ' ₽';
        if (s.expense > 0) html += ' | Расход: ' + s.expense.toLocaleString('ru-RU') + ' ₽';
        html += '</div>';
    });
    preview.style.display = 'block';
    preview.innerHTML = html;
}

function cleanupImportedTransactions() {
    const f = getCleanupFilter();
    if (!f.fromVal || !f.toVal) {
        showAlert('Укажите период очистки', 'warning');
        return;
    }
    
    const toDelete = transactions.filter(function(t) { return matchesCleanupFilter(t, f); });
    if (toDelete.length === 0) {
        showAlert('Операций по заданным параметрам не найдено', 'info');
        return;
    }
    
    const accountLabel = f.accountName || 'всем счетам';
    const msg = 'Удалить ' + toDelete.length + ' операций по ' + accountLabel + 
                ' за период ' + f.fromVal + ' — ' + f.toVal + '?';
    if (!confirm(msg)) return;
    
    const deleteIds = new Set(toDelete.map(function(t) { return t.id; }));
    // Также удаляем дочерние разбитых операций
    transactions.forEach(function(t) {
        if (deleteIds.has(t.id) && t.splitChildren) {
            t.splitChildren.forEach(function(cid) { deleteIds.add(cid); });
        }
    });
    
    const before = transactions.length;
    transactions = transactions.filter(function(t) { return !deleteIds.has(t.id); });
    const removed = before - transactions.length;
    
    // Скрываем предпросмотр
    const preview = document.getElementById('cleanupPreview');
    if (preview) preview.style.display = 'none';
    
    saveLocalData();
    renderTransactions();
    renderDashboard();
    showAlert('Удалено ' + removed + ' операций', 'success');
}

// ─────────────────────────────────────────────────────────────────────────────

function resetApplication() {
    if (!confirm('🔄 СБРОС ДЛЯ НОВОЙ УСТАНОВКИ\n\nЭто полностью очистит все данные из:\n- Локального хранилища\n- Хранилища Битрикс24\n- Памяти приложения\n\nВыполнять ТОЛЬКО после переустановки!\n\nПродолжить?')) {
        return;
    }
    
    
    // Очищаем localStorage полностью
    localStorage.clear();
    
    // Сбрасываем массивы в памяти
    transactions = [];
    categories = [];
    projects = [];
    counterparties = [];
    users = [];
    // Обнуляем начальные остатки счетов (но сами счета оставляем)
    accounts = accounts.map(acc => ({ ...acc, initialBalance: 0 }));
    // Сохраняем счета с нулевыми балансами обратно в localStorage
    localStorage.setItem('accounts', JSON.stringify(accounts));
    localStorage.setItem('counterparties', JSON.stringify([]));
    localStorage.setItem('transactions', JSON.stringify([]));
    
    // Очищаем хранилище Битрикс24 если подключено
    if (typeof BX24 !== 'undefined' && BX24.appOption) {
        BX24.appOption.set('transactions', '[]', function() {
        });
        BX24.appOption.set('categories', '[]', function() {
        });
        BX24.appOption.set('projects', '[]', function() {
        });
        BX24.appOption.set('installId', '', function() {
        });
        BX24.appOption.set('accounts', JSON.stringify(accounts), function() {
        });
    }
    
    // Уничтожаем графики чтобы они не показывали старые данные
    if (window.projectsChartInstance) { window.projectsChartInstance.destroy(); window.projectsChartInstance = null; }
    if (window.projectsIncomeChartInstance) { window.projectsIncomeChartInstance.destroy(); window.projectsIncomeChartInstance = null; }
    if (window.catExpChartInst) { try { window.catExpChartInst.destroy(); } catch(e){} window.catExpChartInst = null; }
    if (window.catIncChartInst) { try { window.catIncChartInst.destroy(); } catch(e){} window.catIncChartInst = null; }
    if (window.categoriesChartInstance) { window.categoriesChartInstance.destroy(); window.categoriesChartInstance = null; }
    if (window.counterpartiesChartInstance) { window.counterpartiesChartInstance.destroy(); window.counterpartiesChartInstance = null; }
    
    // Перезагружаем интерфейс
    renderDashboard();
    renderTransactions();
    renderAnalytics();
    updateFilters();
    
    showAlert('✅ Приложение полностью сброшено! Перезагрузите страницу.', 'success');
    
    
    // Показываем рекомендацию перезагрузить
    setTimeout(() => {
        if (confirm('Для применения всех изменений рекомендуется перезагрузить страницу.\n\nПерезагрузить сейчас?')) {
            window.location.reload();
        }
    }, 2000);
}

// Categories and Projects management
function renderProjectsList() {
    const container = document.getElementById('projectsList');
    if (!container) return;
    
    projects.forEach((p, i) => {
        if (typeof p !== 'string' && p.bx24) {
        }
    });
    
    if (projects.length === 0) {
        container.innerHTML = '<div style="color: #94a3b8; padding: 20px; text-align: center;">Нет проектов</div>';
        return;
    }
    
    // Группируем проекты по направлению
    const grouped = {};
    const ungrouped = [];
    
    projects.forEach((project, index) => {
        // Поддержка старого формата (строки) и нового (объекты)
        if (typeof project === 'string') {
            ungrouped.push({ index, name: project, direction: '', description: '' });
        } else if (project.direction) {
            if (!grouped[project.direction]) {
                grouped[project.direction] = [];
            }
            grouped[project.direction].push({ index, ...project });
        } else {
            ungrouped.push({ index, ...project });
        }
    });
    
    let html = '';
    
    // Сначала выводим проекты без направления
    if (ungrouped.length > 0) {
        ungrouped.forEach(project => {
            const bx24Link = project.bx24 ? getBx24EntityLink(project.bx24) : '';
            const bx24Badge = project.bx24 ? getBx24EntityBadge(project.bx24) : '';
            html += `
                <div style="display: flex; justify-content: space-between; align-items: center; padding: 12px; background: #f8fafc; border-radius: 6px; margin-bottom: 10px; border-left: 4px solid #667eea;">
                    <div style="flex: 1;">
                        <div style="display: flex; align-items: center; gap: 8px;">
                            <span style="font-weight: 500;">${project.name}</span>
                            ${bx24Badge}
                        </div>
                        ${project.description ? `<div style="font-size: 12px; color: #64748b; margin-top: 4px;">${project.description}</div>` : ''}
                        ${bx24Link ? `<div style="margin-top: 6px;">${bx24Link}</div>` : ''}
                    </div>
                    <div>
                        <button onclick="openEditProject(${project.index})" class="btn-icon-edit" title="Редактировать"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg></button>
                        <button onclick="deleteProject(${project.index})" class="btn-icon-delete" title="Удалить"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg></button>
                    </div>
                </div>
            `;
        });
    }
    
    // Затем выводим сгруппированные проекты
    Object.keys(grouped).sort().forEach(direction => {
        html += `
            <div style="margin-top: 20px; margin-bottom: 10px;">
                <div style="font-weight: 600; color: #667eea; padding: 8px 0; border-bottom: 2px solid #667eea;">${direction}</div>
            </div>
        `;
        
        grouped[direction].forEach(project => {
            const bx24Link = project.bx24 ? getBx24EntityLink(project.bx24) : '';
            const bx24Badge = project.bx24 ? getBx24EntityBadge(project.bx24) : '';
            html += `
                <div style="display: flex; justify-content: space-between; align-items: center; padding: 12px; background: #f8fafc; border-radius: 6px; margin-bottom: 10px; margin-left: 20px; border-left: 4px solid #667eea;">
                    <div style="flex: 1;">
                        <div style="display: flex; align-items: center; gap: 8px;">
                            <span style="font-weight: 500;">${project.name}</span>
                            ${bx24Badge}
                        </div>
                        ${project.description ? `<div style="font-size: 12px; color: #64748b; margin-top: 4px;">${project.description}</div>` : ''}
                        ${bx24Link ? `<div style="margin-top: 6px;">${bx24Link}</div>` : ''}
                    </div>
                    <div>
                        <button onclick="openEditProject(${project.index})" class="btn-icon-edit" title="Редактировать"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg></button>
                        <button onclick="deleteProject(${project.index})" class="btn-icon-delete" title="Удалить"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg></button>
                    </div>
                </div>
            `;
        });
    });
    
    container.innerHTML = html;
}

// Получить бейдж сущности Битрикс24
function getBx24EntityBadge(bx24Data) {
    if (!bx24Data || bx24Data.type !== 'deal') return '';
    
    return `<span style="font-size: 11px; padding: 2px 8px; background: #e0e7ff; color: #4338ca; border-radius: 12px; font-weight: 500;">💼 CRM</span>`;
}

// Получить HTML ссылки на сущность Битрикс24
function getBx24EntityLink(bx24Data) {
    if (!bx24Data || bx24Data.type !== 'deal' || !bx24Data.id) return '';
    
    const domain = typeof BX24 !== 'undefined' && BX24.getDomain ? BX24.getDomain() : '';
    if (!domain) return `<span style="font-size: 11px; color: #667eea;">💼 ${bx24Data.title || 'Сделка'}</span>`;
    
    const url = `https://${domain}/crm/deal/details/${bx24Data.id}/`;
    
    return `<a href="${url}" target="_blank" style="font-size: 11px; color: #667eea; text-decoration: none; display: inline-flex; align-items: center; gap: 4px;">
        💼 ${bx24Data.title || 'Сделка #' + bx24Data.id}
        <span style="font-size: 10px;">↗</span>
    </a>`;
}

function openAddProject() {
    document.getElementById('projectName').value = '';
    document.getElementById('projectDirection').value = '';
    document.getElementById('projectDescription').value = '';
    document.getElementById('projectEditIndex').value = '';
    document.getElementById('projectLinkToBx24').checked = false;
    document.getElementById('projectEntityType').value = 'deal';
    document.getElementById('projectEntityId').value = '';
    document.getElementById('projectEntityTitle').value = '';
    document.getElementById('bx24EntityFields').style.display = 'none';
    document.getElementById('selectedEntityInfo').style.display = 'none';
    document.getElementById('selectedEntityName').textContent = '';
    document.getElementById('selectedEntityLink').innerHTML = '';
    document.getElementById('projectModalTitle').textContent = 'Добавить проект';
    openModal('projectModal');
}

function openEditProject(index) {
    const project = projects[index];
    
    // Поддержка старого формата (строки)
    if (typeof project === 'string') {
        document.getElementById('projectName').value = project;
        document.getElementById('projectDirection').value = '';
        document.getElementById('projectDescription').value = '';
        document.getElementById('projectLinkToBx24').checked = false;
        document.getElementById('bx24EntityFields').style.display = 'none';
        document.getElementById('selectedEntityInfo').style.display = 'none';
    } else {
        document.getElementById('projectName').value = project.name || '';
        document.getElementById('projectDirection').value = project.direction || '';
        document.getElementById('projectDescription').value = project.description || '';
        
        // Загружаем данные BX24 если есть
        if (project.bx24) {
            document.getElementById('projectLinkToBx24').checked = true;
            document.getElementById('projectEntityType').value = project.bx24.type || 'deal';
            document.getElementById('projectEntityId').value = project.bx24.id || '';
            document.getElementById('projectEntityTitle').value = project.bx24.title || '';
            document.getElementById('bx24EntityFields').style.display = 'block';
            
            if (project.bx24.title || project.bx24.id) {
                document.getElementById('selectedEntityName').textContent = project.bx24.title || 'Сделка #' + project.bx24.id;
                
                // Создаем ссылку на сделку
                const domain = typeof BX24 !== 'undefined' && BX24.getDomain ? BX24.getDomain() : '';
                if (domain && project.bx24.id) {
                    const url = `https://${domain}/crm/deal/details/${project.bx24.id}/`;
                    document.getElementById('selectedEntityLink').innerHTML = `
                        <a href="${url}" target="_blank" style="color: #667eea; text-decoration: none; font-size: 12px; display: inline-flex; align-items: center; gap: 4px;">
                            Открыть в CRM <span style="font-size: 10px;">↗</span>
                        </a>
                    `;
                } else {
                    document.getElementById('selectedEntityLink').innerHTML = '';
                }
                
                document.getElementById('selectedEntityInfo').style.display = 'block';
            }
        } else {
            document.getElementById('projectLinkToBx24').checked = false;
            document.getElementById('bx24EntityFields').style.display = 'none';
            document.getElementById('selectedEntityInfo').style.display = 'none';
        }
    }
    
    document.getElementById('projectEditIndex').value = index;
    document.getElementById('projectModalTitle').textContent = 'Редактировать проект';
    openModal('projectModal');
}

function saveProject() {
    const name = document.getElementById('projectName').value.trim();
    const direction = document.getElementById('projectDirection').value.trim();
    const description = document.getElementById('projectDescription').value.trim();
    const editIndex = document.getElementById('projectEditIndex').value;
    
    // Данные связи с Битрикс24
    const linkToBx24 = document.getElementById('projectLinkToBx24').checked;
    const entityId = document.getElementById('projectEntityId').value;
    const entityTitle = document.getElementById('projectEntityTitle').value;
    
    
    if (!name) {
        showAlert('Введите название проекта', 'error');
        return;
    }
    
    const projectData = {
        name: name,
        direction: direction,
        description: description
    };
    
    // Добавляем данные связи с BX24 если выбрано (всегда используем тип 'deal')
    if (linkToBx24 && entityId) {
        projectData.bx24 = {
            type: 'deal',
            id: entityId,
            title: entityTitle
        };
    } else {
        if (linkToBx24 && !entityId) {
            console.error('❌ ОШИБКА: Галочка стоит, но сделка не выбрана!');
            showAlert('Пожалуйста, выберите сделку из Битрикс24', 'error');
            return;
        }
    }
    
    if (editIndex !== '') {
        // Редактирование
        const oldProject = projects[parseInt(editIndex)];
        const oldName = typeof oldProject === 'string' ? oldProject : oldProject.name;
        
        projects[parseInt(editIndex)] = projectData;
        
        // Обновляем название в транзакциях
        transactions.forEach(t => {
            if (t.project === oldName) {
                t.project = name;
            }
        });
        
        showAlert('Проект обновлен', 'success');
    } else {
        // Добавление
        projects.push(projectData);
        showAlert('Проект добавлен', 'success');
    }
    
    saveLocalData();
    closeModal('projectModal');
    renderProjectsList();
    updateFilters();
    updateDashboardProjectFilter();
}

function deleteProject(index) {
    const project = projects[index];
    const projectName = typeof project === 'string' ? project : project.name;
    
    if (!confirm(`Удалить проект "${projectName}"?\n\nВ операциях он останется, но будет удален из списка.`)) return;
    
    projects.splice(index, 1);
    saveLocalData();
    renderProjectsList();
    updateFilters();
    updateDashboardProjectFilter();
    showAlert('Проект удален', 'success');
}

// Counterparties management
function renderCounterpartiesList() {
    const container = document.getElementById('counterpartiesList');
    if (!container) return;
    
    counterparties.forEach((cp, i) => {
        if (cp.bx24) {
        }
    });
    
    if (counterparties.length === 0) {
        container.innerHTML = '<div style="color: #94a3b8; padding: 20px; text-align: center;">Нет контрагентов</div>';
        return;
    }
    
    container.innerHTML = counterparties.map((cp, index) => {
        // Получаем бейдж и ссылку для BX24
        const bx24Badge = cp.bx24 ? getCounterpartyBx24Badge(cp.bx24) : '';
        const bx24Link = cp.bx24 ? getCounterpartyBx24Link(cp.bx24) : '';
        
        return `
            <div style="display: flex; justify-content: space-between; align-items: center; padding: 12px; background: #f8fafc; border-radius: 6px; margin-bottom: 10px; border-left: 4px solid #667eea;">
                <div style="flex: 1;">
                    <div style="display: flex; align-items: center; gap: 8px;">
                        <span style="font-weight: 500;">${cp.name}</span>
                        ${bx24Badge}
                    </div>
                    ${cp.inn ? `<div style="font-size: 12px; color: #64748b;">ИНН: ${cp.inn}</div>` : ''}
                    ${bx24Link ? `<div style="margin-top: 6px;">${bx24Link}</div>` : ''}
                </div>
                <div>
                    <button onclick="editCounterparty(${index})" class="btn-icon-edit" title="Редактировать"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg></button>
                    <button onclick="deleteCounterparty(${index})" class="btn-icon-delete" title="Удалить"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg></button>
                </div>
            </div>
        `;
    }).join('');
}

// Получить бейдж для контрагента BX24
function getCounterpartyBx24Badge(bx24Data) {
    if (!bx24Data || !bx24Data.type) return '';
    
    const icon = bx24Data.type === 'contact' ? '👤' : '🏢';
    const label = bx24Data.type === 'contact' ? 'Контакт' : 'Компания';
    
    return `<span style="font-size: 11px; padding: 2px 8px; background: #e0e7ff; color: #4338ca; border-radius: 12px; font-weight: 500;">${icon} ${label}</span>`;
}

// Получить ссылку для контрагента BX24
function getCounterpartyBx24Link(bx24Data) {
    if (!bx24Data || !bx24Data.type || !bx24Data.id) return '';
    
    const domain = typeof BX24 !== 'undefined' && BX24.getDomain ? BX24.getDomain() : '';
    if (!domain) {
        const icon = bx24Data.type === 'contact' ? '👤' : '🏢';
        return `<span style="font-size: 11px; color: #667eea;">${icon} ${bx24Data.title || (bx24Data.type === 'contact' ? 'Контакт' : 'Компания')}</span>`;
    }
    
    const urlPath = bx24Data.type === 'contact' ? 'contact' : 'company';
    const url = `https://${domain}/crm/${urlPath}/details/${bx24Data.id}/`;
    const icon = bx24Data.type === 'contact' ? '👤' : '🏢';
    
    return `<a href="${url}" target="_blank" style="font-size: 11px; color: #667eea; text-decoration: none; display: inline-flex; align-items: center; gap: 4px;">
        ${icon} ${bx24Data.title || (bx24Data.type === 'contact' ? 'Контакт #' : 'Компания #') + bx24Data.id}
        <span style="font-size: 10px;">↗</span>
    </a>`;
}

function openAddCounterparty() {
    document.getElementById('counterpartyName').value = '';
    document.getElementById('counterpartyINN').value = '';
    document.getElementById('counterpartyEditIndex').value = '';
    document.getElementById('counterpartyLinkToBx24').checked = false;
    document.getElementById('counterpartyEntityType').value = '';
    document.getElementById('counterpartyEntityId').value = '';
    document.getElementById('counterpartyEntityTitle').value = '';
    document.getElementById('counterpartyBx24Fields').style.display = 'none';
    document.getElementById('counterpartySelectedEntityInfo').style.display = 'none';
    document.getElementById('counterpartySelectedEntityName').textContent = '';
    document.getElementById('counterpartySelectedEntityLink').innerHTML = '';
    document.getElementById('counterpartySelectBtn').disabled = true;
    document.getElementById('counterpartyModalTitle').textContent = 'Добавить контрагента';
    openModal('counterpartyModal');
}

function editCounterparty(index) {
    const currentCounterparty = counterparties[index];
    
    document.getElementById('counterpartyName').value = currentCounterparty.name;
    document.getElementById('counterpartyINN').value = currentCounterparty.inn || '';
    document.getElementById('counterpartyEditIndex').value = index;
    
    // Загружаем данные BX24 если есть
    if (currentCounterparty.bx24) {
        document.getElementById('counterpartyLinkToBx24').checked = true;
        document.getElementById('counterpartyEntityType').value = currentCounterparty.bx24.type || '';
        document.getElementById('counterpartyEntityId').value = currentCounterparty.bx24.id || '';
        document.getElementById('counterpartyEntityTitle').value = currentCounterparty.bx24.title || '';
        document.getElementById('counterpartyBx24Fields').style.display = 'block';
        
        // Обновляем кнопку выбора
        updateCounterpartySelectButton();
        
        if (currentCounterparty.bx24.title || currentCounterparty.bx24.id) {
            const typeLabel = currentCounterparty.bx24.type === 'contact' ? '👤 Привязанный контакт:' : '🏢 Привязанная компания:';
            document.getElementById('counterpartyEntityTypeLabel').textContent = typeLabel;
            document.getElementById('counterpartySelectedEntityName').textContent = currentCounterparty.bx24.title || (currentCounterparty.bx24.type === 'contact' ? 'Контакт #' : 'Компания #') + currentCounterparty.bx24.id;
            
            // Создаем ссылку
            const domain = typeof BX24 !== 'undefined' && BX24.getDomain ? BX24.getDomain() : '';
            if (domain && currentCounterparty.bx24.id) {
                const urlPath = currentCounterparty.bx24.type === 'contact' ? 'contact' : 'company';
                const url = `https://${domain}/crm/${urlPath}/details/${currentCounterparty.bx24.id}/`;
                document.getElementById('counterpartySelectedEntityLink').innerHTML = `
                    <a href="${url}" target="_blank" style="color: #667eea; text-decoration: none; font-size: 12px; display: inline-flex; align-items: center; gap: 4px;">
                        Открыть в CRM <span style="font-size: 10px;">↗</span>
                    </a>
                `;
            }
            
            document.getElementById('counterpartySelectedEntityInfo').style.display = 'block';
        }
    } else {
        document.getElementById('counterpartyLinkToBx24').checked = false;
        document.getElementById('counterpartyBx24Fields').style.display = 'none';
        document.getElementById('counterpartySelectedEntityInfo').style.display = 'none';
    }
    
    document.getElementById('counterpartyModalTitle').textContent = 'Редактировать контрагента';
    openModal('counterpartyModal');
}

function saveCounterparty() {
    const name = document.getElementById('counterpartyName').value.trim();
    const inn = document.getElementById('counterpartyINN').value.trim();
    const editIndex = document.getElementById('counterpartyEditIndex').value;
    
    // Данные связи с Битрикс24
    const linkToBx24 = document.getElementById('counterpartyLinkToBx24').checked;
    const entityType = document.getElementById('counterpartyEntityType').value;
    const entityId = document.getElementById('counterpartyEntityId').value;
    const entityTitle = document.getElementById('counterpartyEntityTitle').value;
    
    
    if (!name) {
        showAlert('Введите название контрагента', 'error');
        return;
    }
    
    const counterpartyData = {
        name: name,
        inn: inn
    };
    
    // Добавляем данные связи с BX24 если выбрано
    if (linkToBx24 && entityType && entityId) {
        counterpartyData.bx24 = {
            type: entityType,
            id: entityId,
            title: entityTitle
        };
    } else {
        if (linkToBx24 && (!entityType || !entityId)) {
            console.error('❌ ОШИБКА: Галочка стоит, но данные не заполнены!');
            showAlert('Пожалуйста, выберите тип и элемент из Битрикс24', 'error');
            return;
        }
    }
    
    if (editIndex !== '') {
        // Редактирование
        const oldName = counterparties[parseInt(editIndex)].name;
        
        // Обновляем название в транзакциях
        transactions.forEach(t => {
            if (t.counterparty === oldName) {
                t.counterparty = name;
                if (inn) t.inn = inn;
            }
        });
        
        counterparties[parseInt(editIndex)] = counterpartyData;
        
        showAlert('Контрагент обновлен', 'success');
    } else {
        // Добавление
        counterparties.push(counterpartyData);
        showAlert('Контрагент добавлен', 'success');
    }
    
    saveLocalData();
    renderCounterpartiesList();
    updateCounterpartiesSelect();
    closeModal('counterpartyModal');
}

function deleteCounterparty(index) {
    const counterpartyName = counterparties[index].name;
    if (!confirm(`Удалить контрагента "${counterpartyName}"?\n\nВ операциях он останется, но будет удален из списка.`)) return;
    
    counterparties.splice(index, 1);
    saveLocalData();
    renderCounterpartiesList();
    updateCounterpartiesSelect();
    showAlert('Контрагент удален', 'success');
}

// Accounts management
function renderAccountsList() {
    const container = document.getElementById('accountsList');
    if (!container) return;
    
    if (accounts.length === 0) {
        container.innerHTML = '<div style="color: #94a3b8; padding: 20px; text-align: center;">Нет счетов</div>';
        return;
    }
    
    // Рассчитываем реальный баланс для каждого счета
    const accountBalances = {};
    accounts.forEach(acc => {
        accountBalances[acc.name] = acc.initialBalance || 0;
    });
    
    // Добавляем фактические операции (ИСКЛЮЧАЕМ дочерние разбивки чтобы не дублировать суммы)
    const actualTransactions = transactions.filter(t => (t.isPlanned === false || t.isPlanned === undefined) && !t.isSplit);
    actualTransactions.forEach(t => {
        if (t.type === 'transfer') {
            const fromAccount = t.fromAccount;
            const toAccount = t.toAccount;
            if (fromAccount && accountBalances[fromAccount] !== undefined) accountBalances[fromAccount] -= t.amount;
            if (toAccount && accountBalances[toAccount] !== undefined) accountBalances[toAccount] += t.amount;
        } else {
            const account = t.account;
            if (account && accountBalances[account] !== undefined) {
                if (t.type === 'income') {
                    accountBalances[account] += t.amount;
                } else {
                    accountBalances[account] -= t.amount;
                }
            }
        }
    });
    
    container.innerHTML = accounts.map((acc, index) => {
        const balance = accountBalances[acc.name] || 0;
        const formattedBalance = formatCurrency(balance);
        const balanceColor = balance >= 0 ? '#10b981' : '#ef4444';
        
        return `
            <div style="display: flex; justify-content: space-between; align-items: center; padding: 12px; background: #f8fafc; border-radius: 6px; margin-bottom: 10px; border-left: 4px solid ${balanceColor};">
                <div>
                    <div style="font-weight: 500;">${acc.name}</div>
                    <div style="font-size: 12px; color: #64748b;">
                        ${acc.legalEntity || acc.type || ""} • <span style="font-weight: 600; color: ${balanceColor};">${formattedBalance}</span>
                        ${acc.bank ? ` • ${acc.bank}` : ''}
                    </div>
                </div>
                <div>
                    <button onclick="editAccount(${index})" class="btn-icon-edit" title="Редактировать"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg></button>
                    <button onclick="deleteAccount(${index})" class="btn-icon-delete" title="Удалить"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg></button>
                </div>
            </div>
        `;
    }).join('');
}

function openAddAccount() {
    document.getElementById('accountName').value = '';
    document.getElementById('accountLegalEntity').value = '';
    document.getElementById('accountCurrency').value = 'RUB';
    document.getElementById('accountBank').value = '';
    document.getElementById('accountBIC').value = '';
    document.getElementById('accountCorrAccount').value = '';
    document.getElementById('accountNumber').value = '';
    document.getElementById('accountInitialBalance').value = '';
    document.getElementById('accountEditIndex').value = '';
    document.getElementById('accountModalTitle').textContent = 'Добавить счет';
    openModal('accountModal');
}

function editAccount(index) {
    const account = accounts[index];
    document.getElementById('accountName').value = account.name;
    document.getElementById('accountLegalEntity').value = account.legalEntity;
    document.getElementById('accountCurrency').value = account.currency;
    document.getElementById('accountBank').value = account.bank || '';
    document.getElementById('accountBIC').value = account.bic || '';
    document.getElementById('accountCorrAccount').value = account.corrAccount || '';
    document.getElementById('accountNumber').value = account.number || '';
    document.getElementById('accountInitialBalance').value = account.initialBalance ? 
        Number(account.initialBalance).toLocaleString('ru-RU', {minimumFractionDigits: 2, maximumFractionDigits: 2}).replace(',', '.') : '';
    document.getElementById('accountEditIndex').value = index;
    document.getElementById('accountModalTitle').textContent = 'Редактировать счет';
    openModal('accountModal');
}

function formatInitialBalanceInput(input) {
    let value = input.value;
    const cursor = input.selectionStart;
    const oldLen = value.length;

    // Заменяем запятую на точку
    value = value.replace(',', '.');

    // Оставляем только цифры и одну точку
    const parts = value.replace(/[^0-9.]/g, '').split('.');
    let intPart = parts[0].replace(/^0+/, '') || '0';
    const decPart = parts.length > 1 ? parts.slice(1).join('').slice(0, 2) : null;

    if (intPart === '') { input.value = ''; return; }

    // Форматируем целую часть с пробелами
    const intFormatted = intPart.replace(/\B(?=(\d{3})+(?!\d))/g, ' ');
    input.value = decPart !== null ? intFormatted + '.' + decPart : intFormatted;

    // Восстанавливаем курсор
    const diff = input.value.length - oldLen;
    input.setSelectionRange(cursor + diff, cursor + diff);
}

function saveAccount() {
    const name = document.getElementById('accountName').value.trim();
    const legalEntity = document.getElementById('accountLegalEntity').value.trim();
    const currency = document.getElementById('accountCurrency').value;
    const bank = document.getElementById('accountBank').value.trim();
    const bic = document.getElementById('accountBIC').value.trim();
    const corrAccount = document.getElementById('accountCorrAccount').value.trim();
    const number = document.getElementById('accountNumber').value.trim();
    const initialBalanceStr = document.getElementById('accountInitialBalance').value.trim();
    const editIndex = document.getElementById('accountEditIndex').value;
    
    if (!name || !legalEntity || !currency) {
        showAlert('Заполните обязательные поля (Название, Юр.лицо, Валюта)', 'error');
        return;
    }
    
    const initialBalance = parseFloat(initialBalanceStr.replace(/\s/g, '').replace(',', '.')) || 0;
    
    const account = {
        name: name,
        legalEntity: legalEntity,
        currency: currency,
        bank: bank,
        bic: bic,
        corrAccount: corrAccount,
        number: number,
        initialBalance: initialBalance
    };
    
    if (editIndex !== '') {
        // Редактирование
        const oldName = accounts[parseInt(editIndex)].name;
        accounts[parseInt(editIndex)] = account;
        
        // Обновляем название в транзакциях
        transactions.forEach(t => {
            if (t.account === oldName) {
                t.account = name;
            }
        });
        
        showAlert('Счет обновлен', 'success');
    } else {
        // Добавление
        accounts.push(account);
        showAlert('Счет добавлен', 'success');
    }
    
    saveLocalData();
    renderAccountsList();
    closeModal('accountModal');
}

function deleteAccount(index) {
    const accountName = accounts[index].name;
    if (!confirm(`Удалить счет "${accountName}"?\n\nВ операциях он останется, но будет удален из списка.`)) return;
    
    accounts.splice(index, 1);
    saveLocalData();
    renderAccountsList();
    renderDashboard();
    updateFilters();
    showAlert('Счет удален', 'success');
}

function openAddCategory() {
    const name = prompt('Введите название статьи:');
    if (name && name.trim()) {
        categories.push(name.trim());
        saveLocalData();
        updateFilters();
        showAlert('Статья добавлена', 'success');
    }
}

function openAddProject() {
    const name = prompt('Введите название проекта:');
    if (name && name.trim()) {
        projects.push(name.trim());
        saveLocalData();
        updateFilters();
        showAlert('Проект добавлен', 'success');
    }
}
// Структура данных для категорий
// categories теперь будет массив объектов:
// { name: string, type: 'income'|'expense', group: string }

// Инициализация структуры категорий при первой загрузке
function initCategories() {
    if (!Array.isArray(categories)) {
        categories = [];
        return;
    }
    
    if (categories.length === 0) {
        return; // Пустой массив - это нормально
    }
    
    // Проверяем формат первого элемента
    if (typeof categories[0] === 'string') {
        // Миграция старых данных (простые строки) в новый формат
        const oldCategories = [...categories];
        categories = oldCategories.map(name => ({
            name: name,
            type: 'expense', // По умолчанию все старые - расходы
            group: ''
        }));
        saveLocalData();
    }
}

// Открыть модальное окно добавления/редактирования категории
function openAddCategoryModal(type, index = null) {
    initCategories();
    
    document.getElementById('categoryType').value = type;
    document.getElementById('categoryEditIndex').value = index !== null ? index : '';
    
    if (index !== null) {
        const category = categories[index];
        document.getElementById('categoryName').value = category.name;
        document.getElementById('categoryGroup').value = category.group || '';
        document.getElementById('categoryExcludeFromPL').checked = !!category.excludeFromPL;
        document.getElementById('categoryModalTitle').textContent = 'Редактировать статью';
    } else {
        document.getElementById('categoryName').value = '';
        document.getElementById('categoryGroup').value = '';
        document.getElementById('categoryExcludeFromPL').checked = false;
        document.getElementById('categoryModalTitle').textContent = 'Добавить статью';
    }
    
    updateGroupSuggestions();
    openModal('categoryModal');
}

// Обновить подсказки групп
function updateGroupSuggestions() {
    const groups = [...new Set(categories.map(c => c.group).filter(g => g))];
    const datalist = document.getElementById('groupSuggestions');
    if (!datalist) return;
    datalist.innerHTML = groups.map(g => `<option value="${g}">`).join('');
}

// Сохранить категорию
function saveCategory() {
    initCategories();
    
    const name = document.getElementById('categoryName').value.trim();
    const group = document.getElementById('categoryGroup').value.trim();
    const type = document.getElementById('categoryType').value;
    const editIndex = document.getElementById('categoryEditIndex').value;
    
    
    if (!name) {
        showAlert('Введите название статьи', 'error');
        return;
    }
    
    const category = {
        name: name,
        type: type,
        group: group,
        excludeFromPL: document.getElementById('categoryExcludeFromPL').checked || false
    };
    
    
    if (editIndex !== '') {
        // Редактирование
        categories[parseInt(editIndex)] = category;
    } else {
        // Добавление
        categories.push(category);
    }
    
    
    saveLocalData();
    renderCategoriesLists();
    updateCategorySuggestions();
    closeModal('categoryModal');
    
    showAlert('Статья сохранена', 'success');
}

// Удалить категорию
function deleteCategory(index) {
    initCategories();
    
    const category = categories[index];
    if (!confirm(`Удалить статью "${category.name}"?`)) return;
    
    categories.splice(index, 1);
    saveLocalData();
    renderCategoriesLists();
    updateCategorySuggestions();
    
    showAlert('Статья удалена', 'success');
}

// Отрисовка списков категорий (доходы и расходы отдельно)
function renderCategoriesLists() {
    initCategories();
    
    const incomeCategories = categories.filter(c => c.type === 'income');
    const expenseCategories = categories.filter(c => c.type === 'expense');
    
    // Группируем категории
    const renderGroupedList = (cats, containerId, type) => {
        const container = document.getElementById(containerId);
        if (!container) return;
        
        if (cats.length === 0) {
            container.innerHTML = '<div style="color: #94a3b8; padding: 20px; text-align: center;">Нет статей</div>';
            return;
        }
        
        // Группируем
        const grouped = {};
        const noGroup = [];
        
        cats.forEach((cat, originalIndex) => {
            // Находим реальный индекс в общем массиве
            const realIndex = categories.findIndex(c => c === cat);
            
            if (cat.group) {
                if (!grouped[cat.group]) grouped[cat.group] = [];
                grouped[cat.group].push({ ...cat, index: realIndex });
            } else {
                noGroup.push({ ...cat, index: realIndex });
            }
        });
        
        let html = '';
        
        // Сначала категории без группы
        if (noGroup.length > 0) {
            html += noGroup.map(cat => `
                <div style="display: flex; justify-content: space-between; align-items: center; padding: 12px 16px; background: white; border: 1px solid #e2e8f0; border-radius: 8px; margin-bottom: 8px; transition: all 0.2s;">
                    <span style="font-weight: 500; color: #2c3e50;">${cat.name}</span>
                    <div style="display: flex; gap: 8px;">
                        <button onclick="openAddCategoryModal('${type}', ${cat.index})" class="btn-icon-edit" title="Редактировать">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
                                <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>
                            </svg>
                        </button>
                        <button onclick="deleteCategory(${cat.index})" class="btn-icon-delete" title="Удалить">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <polyline points="3 6 5 6 21 6"></polyline>
                                <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path>
                            </svg>
                        </button>
                    </div>
                </div>
            `).join('');
        }
        
        // Затем сгруппированные
        Object.keys(grouped).sort().forEach(groupName => {
            html += `
                <div style="margin-top: 15px; margin-bottom: 10px;">
                    <div style="font-weight: 600; color: #64748b; font-size: 13px; margin-bottom: 8px; text-transform: uppercase;">${groupName}</div>
                    ${grouped[groupName].map(cat => `
                        <div style="display: flex; justify-content: space-between; align-items: center; padding: 12px 16px; background: white; border: 1px solid #e2e8f0; border-radius: 8px; margin-bottom: 8px; margin-left: 15px; transition: all 0.2s;">
                            <span style="font-weight: 500; color: #2c3e50;">${cat.name}</span>
                            <div style="display: flex; gap: 8px;">
                                <button onclick="openAddCategoryModal('${type}', ${cat.index})" class="btn-icon-edit" title="Редактировать">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
                                        <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>
                                    </svg>
                                </button>
                                <button onclick="deleteCategory(${cat.index})" class="btn-icon-delete" title="Удалить">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <polyline points="3 6 5 6 21 6"></polyline>
                                        <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path>
                                    </svg>
                                </button>
                            </div>
                        </div>
                    `).join('')}
                </div>
            `;
        });
        
        container.innerHTML = html;
    };
    
    renderGroupedList(incomeCategories, 'incomeCategoriesList', 'income');
    renderGroupedList(expenseCategories, 'expenseCategoriesList', 'expense');
}

// Обновить автодополнение для поля статьи в форме транзакции
// Pre-built frequency index for fast smart sorting (rebuilt once per modal open)
let _aiFreqIndex = null;

function _aiBuildFreqIndex(type) {
    // Single pass over transactions to build all needed maps
    const catByDesc = {}, catByCp = {}, catFreq = {};
    const projByDesc = {}, projByCp = {}, projFreq = {};
    const actual = transactions.filter(t => !t.isSplit && !t.isPlanned && t.type === type);
    actual.forEach(t => {
        const d15 = aiCategNorm(t.description || '').slice(0, 15);
        const cp12 = aiCategNorm(t.counterparty || '').slice(0, 12);
        if (t.category) {
            catFreq[t.category] = (catFreq[t.category] || 0) + 1;
            if (d15) { catByDesc[d15] = catByDesc[d15] || {}; catByDesc[d15][t.category] = (catByDesc[d15][t.category]||0)+1; }
            if (cp12) { catByCp[cp12] = catByCp[cp12] || {}; catByCp[cp12][t.category] = (catByCp[cp12][t.category]||0)+1; }
        }
        if (t.project) {
            projFreq[t.project] = (projFreq[t.project] || 0) + 1;
            if (d15) { projByDesc[d15] = projByDesc[d15] || {}; projByDesc[d15][t.project] = (projByDesc[d15][t.project]||0)+1; }
            if (cp12) { projByCp[cp12] = projByCp[cp12] || {}; projByCp[cp12][t.project] = (projByCp[cp12][t.project]||0)+1; }
        }
    });
    return { catByDesc, catByCp, catFreq, projByDesc, projByCp, projFreq };
}

function _aiSmartScoreFast(value, desc, counterparty, idx, forProject) {
    const norm = aiCategNorm(desc || '');
    const d15  = norm.slice(0, 15);
    const cp12 = aiCategNorm(counterparty || '').slice(0, 12);
    let score = 0;

    // 1. Learned pairs — disabled (AI categorization removed)
    // if (learned[norm] ...) score += 100;
    // (no-op)

    // 2. Pre-built index lookups (O(1) each)
    if (forProject) {
        if (d15 && idx.projByDesc[d15]?.[value]) score += idx.projByDesc[d15][value] * 12;
        if (cp12 && idx.projByCp[cp12]?.[value]) score += idx.projByCp[cp12][value] * 8;
        score += Math.min((idx.projFreq[value] || 0) * 0.5, 10);
    } else {
        if (d15 && idx.catByDesc[d15]?.[value]) score += idx.catByDesc[d15][value] * 12;
        if (cp12 && idx.catByCp[cp12]?.[value]) score += idx.catByCp[cp12][value] * 8;
        score += Math.min((idx.catFreq[value] || 0) * 0.5, 10);
    }
    return score;
}

function updateCategorySuggestions() {
    initCategories();
    // If dropdown is visible, refresh it
    const dd = document.getElementById('categoryDropdown');
    const input = document.getElementById('transactionCategory');
    if (dd && dd.style.display !== 'none' && input && document.activeElement === input) {
        filterCategoryDropdown();
    }
}


// Позиционирует fixed-дропдаун под input (escape overflow:auto в модале)
function _positionDropdown(dd, input) {
    const rect = input.getBoundingClientRect();
    dd.style.left  = rect.left + 'px';
    dd.style.top   = (rect.bottom + 2) + 'px';
    dd.style.width = rect.width + 'px';
}
function _getCategoryNames() {
    const typeSelect = document.getElementById('transactionType');
    const currentType = typeSelect ? typeSelect.value : 'expense';
    initCategories();
    return categories.filter(c => c.type === currentType).map(c => c.name);
}

function showCategoryDropdown() {
    filterCategoryDropdown(true);
}

function hideCategoryDropdown() {
    const dd = document.getElementById('categoryDropdown');
    if (dd) dd.style.display = 'none';
}

function filterCategoryDropdown(forceShow) {
    const dd = document.getElementById('categoryDropdown');
    const input = document.getElementById('transactionCategory');
    if (!dd || !input) return;
    _positionDropdown(dd, input);
    const query = (input.value || '').trim();
    const names = _getCategoryNames();
    const filtered = query ? names.filter(n => _projectFuzzyMatch(n, query)) : names;
    if (filtered.length === 0) { dd.style.display = 'none'; return; }
    dd.innerHTML = filtered.map(n => `
        <div onmousedown="event.preventDefault(); selectCategoryFromDropdown('${n.replace(/\\/g,'\\\\').replace(/'/g,"&#39;").replace(/"/g,'&quot;')}')"
             style="padding:9px 14px; cursor:pointer; font-size:13px; color:#1e293b; border-bottom:1px solid #f1f5f9;"
             onmouseover="this.style.background='#f0f9ff'"
             onmouseout="this.style.background='white'">${n}</div>
    `).join('');
    dd.style.display = 'block';
}

function selectCategoryFromDropdown(name) {
    const input = document.getElementById('transactionCategory');
    if (input) { input.value = name; checkIfNewEntity('category'); }
    hideCategoryDropdown();
}

// Обновлять подсказки при изменении типа операции
function setupCategoryAutocomplete() {
    const typeSelect = document.getElementById('transactionType');
    if (typeSelect) {
        typeSelect.addEventListener('change', updateCategorySuggestions);
    }
}

// Форматирование суммы в поле ввода
function setupAmountFormatting() {
    const amountInput = document.getElementById('transactionAmount');
    if (!amountInput) return;
    
    amountInput.addEventListener('input', function(e) {
        let value = e.target.value.replace(/[^\d.]/g, ''); // Убираем все кроме цифр и точки
        
        // Разбиваем на целую и дробную части
        let parts = value.split('.');
        let integerPart = parts[0];
        let decimalPart = parts[1];
        
        // Форматируем целую часть с разделителями тысяч
        integerPart = integerPart.replace(/\B(?=(\d{3})+(?!\d))/g, ' ');
        
        // Ограничиваем дробную часть двумя знаками
        if (decimalPart !== undefined) {
            decimalPart = decimalPart.substring(0, 2);
            e.target.value = integerPart + '.' + decimalPart;
        } else {
            e.target.value = integerPart;
        }
        
        // Сохраняем позицию курсора
        let cursorPosition = e.target.selectionStart;
        e.target.setSelectionRange(cursorPosition, cursorPosition);
    });
}

// Функция для получения числового значения из отформатированной строки
function parseFormattedAmount(formattedValue) {
    return parseFloat(formattedValue.replace(/\s/g, '')) || 0;
}

// Быстрое добавление операций
function openQuickTransaction(type) {
    openAddTransaction();
    
    document.getElementById('transactionType').value = type;
    
    if (type === 'transfer') {
        document.getElementById('transactionDescription').value = 'Перевод между счетами';
        handleTransactionTypeChange(); // Переключаем на поля перевода
    } else {
        updateCategorySuggestions();
    }
}

// Обновление списка счетов в форме операции
function updateAccountsSelect() {
    const accountSelect = document.getElementById('transactionAccount');
    if (!accountSelect) return;
    
    const currentValue = accountSelect.value;
    accountSelect.innerHTML = '<option value="">Выберите счет</option>';
    
    accounts.forEach(acc => {
        accountSelect.innerHTML += `<option value="${acc.name}">${acc.name}</option>`;
    });
    
    if (currentValue) accountSelect.value = currentValue;
}

// Рендеринг таблицы проектов на вкладке аналитика
function renderProjectsAnalyticsTable(sortBy = null) {
    const tbody = document.getElementById('projectsAnalyticsBody');
    if (!tbody) return;
    
    // Если передан столбец сортировки, обновляем глобальную переменную
    if (sortBy) {
        if (projectsSortColumn === sortBy) {
            // Меняем направление сортировки
            projectsSortDirection = projectsSortDirection === 'asc' ? 'desc' : 'asc';
        } else {
            projectsSortColumn = sortBy;
            projectsSortDirection = 'desc';
        }
    }
    
    tbody.innerHTML = '';
    
    // Получаем фильтр по статусу
    const statusFilter = document.getElementById('projectsAnalyticsStatusFilter') ? 
        document.getElementById('projectsAnalyticsStatusFilter').value : 'actual';
    
    // Фильтруем транзакции по статусу
    let filteredTransactions = transactions;
    if (statusFilter === 'planned') {
        filteredTransactions = transactions.filter(t => t.isPlanned === true);
    } else if (statusFilter === 'actual') {
        filteredTransactions = transactions.filter(t => t.isPlanned === false || t.isPlanned === undefined);
    }
    
    // Собираем данные по проектам
    const projectsData = {};
    
    // Исключаем родительские (isSplit) и осиротевшие дочерние
    const _parentIds = new Set(filteredTransactions.filter(t => t.isSplit).map(t => t.id));
    filteredTransactions = filteredTransactions.filter(t => {
        if (t.isSplit) return false;
        if (t.parentId && !_parentIds.has(t.parentId)) return false;
        return true;
    });

    filteredTransactions.forEach(t => {
        const project = t.project || 'Без проекта';
        if (!projectsData[project]) {
            projectsData[project] = {
                income: 0,
                expense: 0
            };
        }
        
        if (t.type === 'income') {
            projectsData[project].income += t.amount;
        } else {
            projectsData[project].expense += t.amount;
        }
    });
    
    if (Object.keys(projectsData).length === 0) {
        tbody.innerHTML = '<tr><td colspan="5" style="text-align: center; color: #94a3b8;">Нет данных</td></tr>';
        return;
    }
    
    // Сортируем по выбранному столбцу
    const sorted = Object.entries(projectsData).sort((a, b) => {
        let valueA, valueB;
        
        switch(projectsSortColumn) {
            case 'income':
                valueA = a[1].income;
                valueB = b[1].income;
                break;
            case 'expense':
                valueA = a[1].expense;
                valueB = b[1].expense;
                break;
            case 'profit':
                valueA = a[1].income - a[1].expense;
                valueB = b[1].income - b[1].expense;
                break;
            case 'profitability':
                valueA = a[1].income > 0 ? ((a[1].income - a[1].expense) / a[1].income) * 100 : (a[1].expense > 0 ? -100 : 0);
                valueB = b[1].income > 0 ? ((b[1].income - b[1].expense) / b[1].income) * 100 : (b[1].expense > 0 ? -100 : 0);
                break;
            default:
                valueA = a[1].income;
                valueB = b[1].income;
        }
        
        return projectsSortDirection === 'desc' ? valueB - valueA : valueA - valueB;
    });
    
    // Разделяем на топ-10 и остальные
    const top10 = sorted.slice(0, 10);
    const rest = sorted.slice(10);
    
    // Рендерим топ-10
    top10.forEach(([project, data]) => {
        const profit = data.income - data.expense;
        // Рентабельность: (Прибыль / Доходы) * 100
        let profitability = 0;
        if (data.income > 0) {
            profitability = (profit / data.income) * 100;
        } else if (data.expense > 0) {
            profitability = -100;
        }
        
        const row = document.createElement('tr');
        row.style.cursor = 'pointer';
        row.onclick = () => openProjectReport(project);
        row.innerHTML = `
            <td style="font-weight: 500; color: #667eea;">${project}</td>
            <td style="color: #10b981;">${formatCurrency(data.income)}</td>
            <td style="color: #ef4444;">${formatCurrency(data.expense)}</td>
            <td style="font-weight: 600; color: ${profit >= 0 ? '#10b981' : '#ef4444'};">${formatCurrency(profit)}</td>
            <td style="font-weight: 600; color: ${profitability >= 0 ? '#10b981' : '#ef4444'};">${profitability.toFixed(1)}%</td>
        `;
        tbody.appendChild(row);
    });
    
    // Если есть остальные проекты, добавляем раскрывающийся список
    if (rest.length > 0) {
        const expandRow = document.createElement('tr');
        expandRow.id = 'projectsExpandRow';
        expandRow.style.cursor = 'pointer';
        expandRow.style.background = '#f8fafc';
        expandRow.innerHTML = `
            <td colspan="5" style="text-align: center; padding: 12px; color: #667eea; font-weight: 500;">
                <span id="projectsExpandIcon">▼</span> Показать еще ${rest.length} проектов
            </td>
        `;
        expandRow.onclick = () => toggleProjectsExpand();
        tbody.appendChild(expandRow);
        
        // Скрытые строки
        rest.forEach(([project, data]) => {
            const profit = data.income - data.expense;
            let profitability = 0;
            if (data.income > 0) {
                profitability = (profit / data.income) * 100;
            } else if (data.expense > 0) {
                profitability = -100;
            }
            
            const row = document.createElement('tr');
            row.className = 'projects-hidden-row';
            row.style.display = 'none';
            row.style.cursor = 'pointer';
            row.onclick = () => openProjectReport(project);
            row.innerHTML = `
                <td style="font-weight: 500; color: #667eea;">${project}</td>
                <td style="color: #10b981;">${formatCurrency(data.income)}</td>
                <td style="color: #ef4444;">${formatCurrency(data.expense)}</td>
                <td style="font-weight: 600; color: ${profit >= 0 ? '#10b981' : '#ef4444'};">${formatCurrency(profit)}</td>
                <td style="font-weight: 600; color: ${profitability >= 0 ? '#10b981' : '#ef4444'};">${profitability.toFixed(1)}%</td>
            `;
            tbody.appendChild(row);
        });
    }
}

function toggleProjectsExpand() {
    const hiddenRows = document.querySelectorAll('.projects-hidden-row');
    const expandIcon = document.getElementById('projectsExpandIcon');
    const expandRow = document.getElementById('projectsExpandRow');
    
    const isHidden = hiddenRows[0].style.display === 'none';
    hiddenRows.forEach(row => {
        row.style.display = isHidden ? 'table-row' : 'none';
    });
    
    if (isHidden) {
        expandIcon.textContent = '▲';
        expandRow.querySelector('td').innerHTML = `<span id="projectsExpandIcon">▲</span> Скрыть`;
    } else {
        expandIcon.textContent = '▼';
        const count = hiddenRows.length;
        expandRow.querySelector('td').innerHTML = `<span id="projectsExpandIcon">▼</span> Показать еще ${count} проектов`;
    }
}

// Функции для работы с сущностями Битрикс24
function toggleBx24EntityFields() {
    const checkbox = document.getElementById('projectLinkToBx24');
    const fields = document.getElementById('bx24EntityFields');
    fields.style.display = checkbox.checked ? 'block' : 'none';
    
    if (!checkbox.checked) {
        document.getElementById('projectEntityType').value = '';
        document.getElementById('projectEntityId').value = '';
        document.getElementById('projectEntityTitle').value = '';
        document.getElementById('selectedEntityInfo').style.display = 'none';
    }
}

// Функции для контрагентов BX24
function toggleCounterpartyBx24Fields() {
    const checkbox = document.getElementById('counterpartyLinkToBx24');
    const fields = document.getElementById('counterpartyBx24Fields');
    fields.style.display = checkbox.checked ? 'block' : 'none';
    
    if (!checkbox.checked) {
        document.getElementById('counterpartyEntityType').value = '';
        document.getElementById('counterpartyEntityId').value = '';
        document.getElementById('counterpartyEntityTitle').value = '';
        document.getElementById('counterpartySelectedEntityInfo').style.display = 'none';
        document.getElementById('counterpartySelectBtn').disabled = true;
    }
}

function updateCounterpartySelectButton() {
    const entityType = document.getElementById('counterpartyEntityType').value;
    const selectBtn = document.getElementById('counterpartySelectBtn');
    selectBtn.disabled = !entityType;
}

function selectCounterpartyBx24Entity() {
    
    const entityType = document.getElementById('counterpartyEntityType').value;
    
    if (!entityType) {
        showAlert('Сначала выберите тип (Контакт или Компания)', 'error');
        return;
    }
    
    if (typeof BX24 === 'undefined') {
        console.error('BX24 не определен');
        showAlert('BX24 API недоступен', 'error');
        return;
    }
    
    if (!BX24.selectCRM) {
        console.error('BX24.selectCRM не доступен');
        showAlert('Функция выбора CRM недоступна', 'error');
        return;
    }
    
    
    // Открываем окно выбора контакта или компании
    BX24.selectCRM({
        entityType: [entityType],
        multiple: false
    }, function(result) {
        
        if (!result) {
            return;
        }
        
        // Проверяем разные форматы ответа
        let selected = null;
        
        if (result[entityType] && Array.isArray(result[entityType]) && result[entityType].length > 0) {
            selected = result[entityType][0];
        } else if (result[entityType] && typeof result[entityType] === 'object' && !Array.isArray(result[entityType])) {
            if (result[entityType]["0"] || result[entityType][0]) {
                selected = result[entityType]["0"] || result[entityType][0];
            } else {
                selected = result[entityType];
            }
        } else if (result.id) {
            selected = result;
        } else {
            console.error('Неизвестный формат результата:', result);
            showAlert('Не удалось получить данные', 'error');
            return;
        }
        
        
        // Нормализуем поля
        let itemId = selected.id || selected.ID || selected.Id;
        const itemTitle = selected.title || selected.TITLE || selected.Title || selected.name || selected.NAME || selected.Name;
        
        // Обрабатываем ID в формате "C_123" или "CO_456"
        if (itemId && typeof itemId === 'string' && itemId.includes('_')) {
            const parts = itemId.split('_');
            const numericId = parts[parts.length - 1];
            itemId = numericId;
        }
        
        if (!itemId) {
            console.error('Не удалось найти ID. Все ключи объекта:', Object.keys(selected));
            showAlert('Не удалось получить ID', 'error');
            return;
        }
        
        
        // Сохраняем данные
        document.getElementById('counterpartyEntityId').value = itemId;
        document.getElementById('counterpartyEntityTitle').value = itemTitle || '';
        
        
        // Показываем информацию
        const typeLabel = entityType === 'contact' ? '👤 Привязанный контакт:' : '🏢 Привязанная компания:';
        const displayName = itemTitle || (entityType === 'contact' ? 'Контакт #' : 'Компания #') + itemId;
        
        document.getElementById('counterpartyEntityTypeLabel').textContent = typeLabel;
        document.getElementById('counterpartySelectedEntityName').textContent = displayName;
        
        // Создаем ссылку
        const domain = BX24.getDomain ? BX24.getDomain() : '';
        if (domain && itemId) {
            const urlPath = entityType === 'contact' ? 'contact' : 'company';
            const url = `https://${domain}/crm/${urlPath}/details/${itemId}/`;
            document.getElementById('counterpartySelectedEntityLink').innerHTML = `
                <a href="${url}" target="_blank" style="color: #667eea; text-decoration: none; font-size: 12px; display: inline-flex; align-items: center; gap: 4px;">
                    Открыть в CRM <span style="font-size: 10px;">↗</span>
                </a>
            `;
        }
        
        document.getElementById('counterpartySelectedEntityInfo').style.display = 'block';
        
        const typeName = entityType === 'contact' ? 'Контакт' : 'Компания';
        showAlert(`${typeName} выбран`, 'success');
    });
}

function selectBx24Entity() {
    
    if (typeof BX24 === 'undefined') {
        console.error('BX24 не определен');
        showAlert('BX24 API недоступен', 'error');
        return;
    }
    
    if (!BX24.selectCRM) {
        console.error('BX24.selectCRM не доступен');
        showAlert('Функция выбора CRM недоступна', 'error');
        return;
    }
    
    
    // Всегда работаем со сделками
    const crmType = 'deal';
    
    // Открываем окно выбора сделки
    BX24.selectCRM({
        entityType: [crmType],
        multiple: false
    }, function(result) {
        
        if (!result) {
            return;
        }
        
        // Проверяем разные форматы ответа
        let selected = null;
        
        if (result[crmType] && Array.isArray(result[crmType]) && result[crmType].length > 0) {
            // Формат 1: {deal: [{id: ..., title: ...}]} - массив
            selected = result[crmType][0];
        } else if (result[crmType] && typeof result[crmType] === 'object' && !Array.isArray(result[crmType])) {
            // Формат 2: {deal: {id: ..., title: ...}} - объект напрямую
            // Проверяем, не является ли это объектом с ключом "0" (псевдо-массив)
            if (result[crmType]["0"] || result[crmType][0]) {
                selected = result[crmType]["0"] || result[crmType][0];
            } else {
                selected = result[crmType];
            }
        } else if (result.deal && Array.isArray(result.deal) && result.deal.length > 0) {
            // Формат 3: альтернативное имя поля
            selected = result.deal[0];
        } else if (result.deal && typeof result.deal === 'object' && !Array.isArray(result.deal)) {
            // Формат 4: {deal: {id: ..., title: ...}} - объект
            // Проверяем, не является ли это объектом с ключом "0" (псевдо-массив)
            if (result.deal["0"] || result.deal[0]) {
                selected = result.deal["0"] || result.deal[0];
            } else {
                selected = result.deal;
            }
        } else if (result.id) {
            // Формат 5: {id: ..., title: ...} - результат напрямую
            selected = result;
        } else {
            console.error('Неизвестный формат результата:', result);
            showAlert('Не удалось получить данные сделки', 'error');
            return;
        }
        
        if (!selected || !selected.id) {
            console.error('Не удалось извлечь данные сделки из:', selected);
            
            // Попробуем альтернативные поля
            const possibleId = selected ? (selected.id || selected.ID || selected.Id) : null;
            const possibleTitle = selected ? (selected.title || selected.TITLE || selected.Title || selected.name || selected.NAME || selected.Name) : null;
            
            if (possibleId) {
                selected.id = possibleId;
                if (possibleTitle) {
                    selected.title = possibleTitle;
                }
            } else {
                showAlert('Не удалось получить ID сделки', 'error');
                return;
            }
        }
        
        
        // Нормализуем поля (поддержка разных регистров)
        let dealId = selected.id || selected.ID || selected.Id;
        const dealTitle = selected.title || selected.TITLE || selected.Title || selected.name || selected.NAME || selected.Name;
        
        // Обрабатываем ID в формате "D_2605" или "DEAL_2605"
        if (dealId && typeof dealId === 'string') {
            // Если ID содержит префикс типа "D_", "DEAL_", "C_" и т.д.
            if (dealId.includes('_')) {
                const parts = dealId.split('_');
                const numericId = parts[parts.length - 1]; // Берем последнюю часть после "_"
                dealId = numericId;
            }
        }
        
        if (!dealId) {
            console.error('Не удалось найти ID сделки. Все ключи объекта:', Object.keys(selected));
            showAlert('Не удалось получить ID сделки', 'error');
            return;
        }
        
        
        // Сохраняем данные
        document.getElementById('projectEntityType').value = 'deal';
        document.getElementById('projectEntityId').value = dealId;
        document.getElementById('projectEntityTitle').value = dealTitle || '';
        
        
        // Показываем информацию о выбранной сделке
        const displayName = dealTitle || 'Сделка #' + dealId;
        document.getElementById('selectedEntityName').textContent = displayName;
        
        // Создаем ссылку на сделку
        const domain = BX24.getDomain ? BX24.getDomain() : '';
        if (domain && dealId) {
            const url = `https://${domain}/crm/deal/details/${dealId}/`;
            document.getElementById('selectedEntityLink').innerHTML = `
                <a href="${url}" target="_blank" style="color: #667eea; text-decoration: none; font-size: 12px; display: inline-flex; align-items: center; gap: 4px;">
                    Открыть в CRM <span style="font-size: 10px;">↗</span>
                </a>
            `;
        }
        
        document.getElementById('selectedEntityInfo').style.display = 'block';
        
        showAlert('Сделка выбрана', 'success');
    });
}

// Функции для отчета по проекту
let currentReportProject = null;
let projectShowAll = false;

function openProjectReport(projectName) {
    currentReportProject = projectName;
    projectShowAll = false;
    
    // Скрываем все вкладки
    document.querySelectorAll('.tab-content').forEach(tab => {
        tab.classList.remove('active');
    });
    
    // Показываем вкладку отчета
    document.getElementById('projectReport').classList.add('active');
    
    // Устанавливаем заголовок
    document.getElementById('projectReportTitle').textContent = `📊 ${projectName}`;
    
    // Рендерим отчет
    renderProjectReport();
}

function closeProjectReport() {
    currentReportProject = null;
    projectShowAll = false;
    
    // Возвращаемся к аналитике
    document.querySelectorAll('.tab-content').forEach(tab => {
        tab.classList.remove('active');
    });
    document.getElementById('analytics').classList.add('active');
    
    // Обновляем активную вкладку в меню
    document.querySelectorAll('.tab').forEach(button => {
        button.classList.remove('active');
    });
    const analyticsTabBtn = document.querySelector('[data-tab="analytics"]');
    if (analyticsTabBtn) analyticsTabBtn.classList.add('active');
}

// Функции для отчета по контрагенту
let currentReportCounterparty = null;
let counterpartyShowAll = false;
let reportGroupBy = 'categories'; // 'categories' или 'projects'
let reportMethod = 'accrual'; // 'accrual' (начисления) или 'cash' (кассовый)

// ── Синхронизация периода между вкладками ──────────────────────────────────
// Хранит последний выбранный период в рамках сессии
const sessionPeriod = {
    range: 'currentMonth',   // значение select (currentMonth / custom / etc.)
    dateFrom: '',            // для custom
    dateTo: '',
};

function getSessionPeriodDates() {
    const today = new Date();
    today.setHours(0, 0, 0, 0);
    const future = new Date(today);
    future.setFullYear(future.getFullYear() + 1);
    future.setHours(23, 59, 59, 999);

    switch (sessionPeriod.range) {
        case 'last7': {
            const s = new Date(today); s.setDate(s.getDate() - 7);
            return { start: s, end: future };
        }
        case 'last30': {
            const s = new Date(today); s.setDate(s.getDate() - 30);
            return { start: s, end: future };
        }
        case 'currentMonth':
            return { start: new Date(today.getFullYear(), today.getMonth(), 1), end: future };
        case 'currentQuarter': {
            const q = Math.floor(today.getMonth() / 3);
            return { start: new Date(today.getFullYear(), q * 3, 1), end: future };
        }
        case 'currentYear':
            return { start: new Date(today.getFullYear(), 0, 1), end: future };
        case 'last_month': {
            const s = new Date(today.getFullYear(), today.getMonth() - 1, 1);
            const e = new Date(today.getFullYear(), today.getMonth(), 0); e.setHours(23,59,59,999);
            return { start: s, end: e };
        }
        case 'last_quarter': {
            const q = Math.floor(today.getMonth() / 3);
            const s = new Date(today.getFullYear(), (q - 1) * 3, 1);
            const e = new Date(today.getFullYear(), q * 3, 0); e.setHours(23,59,59,999);
            return { start: s, end: e };
        }
        case 'last_year': {
            const s = new Date(today.getFullYear() - 1, 0, 1);
            const e = new Date(today.getFullYear() - 1, 11, 31); e.setHours(23,59,59,999);
            return { start: s, end: e };
        }
        case 'current_month':
            return { start: new Date(today.getFullYear(), today.getMonth(), 1), end: future };
        case 'current_quarter': {
            const q = Math.floor(today.getMonth() / 3);
            return { start: new Date(today.getFullYear(), q * 3, 1), end: future };
        }
        case 'current_year':
            return { start: new Date(today.getFullYear(), 0, 1), end: future };
        case 'custom': {
            if (!sessionPeriod.dateFrom || !sessionPeriod.dateTo) return null;
            const s = new Date(sessionPeriod.dateFrom); s.setHours(0,0,0,0);
            const e = new Date(sessionPeriod.dateTo); e.setHours(23,59,59,999);
            return { start: s, end: e };
        }
        default:
            return { start: new Date(today.getFullYear(), today.getMonth(), 1), end: future };
    }
}

// Сохранить период из фильтра операций (dateRangeFilter)
function saveTransactionsPeriod() {
    const sel = document.getElementById('dateRangeFilter');
    if (!sel) return;
    sessionPeriod.range = sel.value;
    if (sel.value === 'custom') {
        sessionPeriod.dateFrom = document.getElementById('dateFrom')?.value || '';
        sessionPeriod.dateTo   = document.getElementById('dateTo')?.value   || '';
    }
}

// Применить sessionPeriod к фильтру операций
function applySessionPeriodToTransactions() {
    const sel = document.getElementById('dateRangeFilter');
    if (!sel) return;
    // Маппинг dashboard-стиля на transactions-стиль
    const map = {
        current_month: 'currentMonth', current_quarter: 'currentQuarter',
        current_year: 'currentYear',   last_month: 'last30',
        last_quarter: 'currentQuarter', last_year: 'currentYear',
    };
    const mapped = map[sessionPeriod.range] || sessionPeriod.range;
    // Если такой option есть — выбираем
    const opt = [...sel.options].find(o => o.value === mapped);
    sel.value = opt ? mapped : 'currentMonth';
    if (sel.value === 'custom' && sessionPeriod.dateFrom) {
        const df = document.getElementById('dateFrom');
        const dt = document.getElementById('dateTo');
        if (df) df.value = sessionPeriod.dateFrom;
        if (dt) dt.value = sessionPeriod.dateTo;
        const txCustomDates = document.getElementById('txCustomDates');
        if (txCustomDates) txCustomDates.style.display = 'flex';
    }
}

// Применить sessionPeriod к дашборду (dashboardPeriodFilter)
function applySessionPeriodToDashboard() {
    const sel = document.getElementById('dashboardPeriodFilter');
    if (!sel) return;
    const map = {
        currentMonth: 'current_month', currentQuarter: 'current_quarter',
        currentYear: 'current_year',   lastMonth: 'last_month', last30: 'last_month',
        last7: 'last_month',
    };
    const mapped = map[sessionPeriod.range] || sessionPeriod.range;
    const opt = [...sel.options].find(o => o.value === mapped);
    sel.value = opt ? mapped : 'current_month';
    if (sel.value === 'custom' && sessionPeriod.dateFrom) {
        const df = document.getElementById('dashboardDateFrom');
        const dt = document.getElementById('dashboardDateTo');
        if (df) { df.value = sessionPeriod.dateFrom; }
        if (dt) { dt.value = sessionPeriod.dateTo; }
        const cd = document.getElementById('dashboardCustomDates');
        if (cd) cd.style.display = 'flex';
    }
}

// Применить sessionPeriod к аналитике (reportDateFrom/To в разделе Отчёты)
function applySessionPeriodToReports() {
    const dates = getSessionPeriodDates();
    if (!dates) return;
    const df = document.getElementById('reportDateFrom');
    const dt = document.getElementById('reportDateTo');
    if (df) df.value = dates.start.toISOString().split('T')[0];
    if (dt) dt.value = dates.end.toISOString().split('T')[0];
}
// ────────────────────────────────────────────────────────────────────────────

let reportSortedMonths = []; // Массив месяцев для текущего отчета
let reportFilteredTransactions = []; // Отфильтрованные транзакции

function openCounterpartyReport(counterpartyName) {
    currentReportCounterparty = counterpartyName;
    counterpartyShowAll = false;
    
    // Показываем страницу отчета
    document.querySelectorAll('.tab-content').forEach(tab => {
        tab.classList.remove('active');
    });
    document.getElementById('counterpartyReport').classList.add('active');
    
    // Устанавливаем название
    document.getElementById('counterpartyReportTitle').textContent = counterpartyName;
    
    // Сбрасываем фильтр на фактические
    document.getElementById('counterpartyReportStatusFilter').value = 'actual';
    
    // Рендерим отчет
    renderCounterpartyReport();
}

function closeCounterpartyReport() {
    currentReportCounterparty = null;
    counterpartyShowAll = false;
    
    // Возвращаемся к аналитике
    document.querySelectorAll('.tab-content').forEach(tab => {
        tab.classList.remove('active');
    });
    document.getElementById('analytics').classList.add('active');
    
    // Обновляем активную вкладку в меню
    document.querySelectorAll('.tab').forEach(button => {
        button.classList.remove('active');
    });
    const analyticsTabBtn2 = document.querySelector('[data-tab="analytics"]');
    if (analyticsTabBtn2) analyticsTabBtn2.classList.add('active');
}

function renderCounterpartyReport() {
    if (!currentReportCounterparty) return;
    
    const statusFilter = document.getElementById('counterpartyReportStatusFilter').value;
    
    // Находим контрагента для получения данных о CRM
    const counterpartyData = counterparties.find(cp => {
        if (typeof cp === 'string') return cp === currentReportCounterparty;
        return cp.name === currentReportCounterparty;
    });
    
    // Отображаем компактную ссылку на CRM рядом с названием
    const crmLinkSpan = document.getElementById('counterpartyReportCrmLink');
    if (counterpartyData && counterpartyData.bx24) {
        const domain = typeof BX24 !== 'undefined' && BX24.getDomain ? BX24.getDomain() : '';
        if (domain && counterpartyData.bx24.id) {
            const urlPath = counterpartyData.bx24.type === 'contact' ? 'contact' : 'company';
            const url = `https://${domain}/crm/${urlPath}/details/${counterpartyData.bx24.id}/`;
            const icon = counterpartyData.bx24.type === 'contact' ? '👤' : '🏢';
            crmLinkSpan.innerHTML = `
                <a href="${url}" target="_blank" style="color: #667eea; text-decoration: none; font-size: 13px; display: inline-flex; align-items: center; gap: 4px; padding: 4px 10px; background: #f0f9ff; border-radius: 6px; border: 1px solid #bfdbfe;">
                    ${icon} CRM <span style="font-size: 10px;">↗</span>
                </a>
            `;
            crmLinkSpan.style.display = 'inline-block';
        } else {
            crmLinkSpan.style.display = 'none';
        }
    } else {
        crmLinkSpan.style.display = 'none';
    }
    
    // Фильтруем транзакции по контрагенту
    const _cpParentIds = new Set(transactions.filter(t => t.isSplit).map(t => t.id));
    let counterpartyTransactions = transactions.filter(t =>
        t.counterparty === currentReportCounterparty &&
        !t.isSplit &&
        !(t.parentId && !_cpParentIds.has(t.parentId))
    );
    
    // Применяем фильтр по статусу
    if (statusFilter === 'planned') {
        counterpartyTransactions = counterpartyTransactions.filter(t => t.isPlanned === true);
    } else if (statusFilter === 'actual') {
        counterpartyTransactions = counterpartyTransactions.filter(t => t.isPlanned === false || t.isPlanned === undefined);
    }
    
    // Разделяем на доходы и расходы
    const incomeTransactions = counterpartyTransactions.filter(t => t.type === 'income');
    const expenseTransactions = counterpartyTransactions.filter(t => t.type === 'expense');
    
    // Считаем итоги
    const totalIncome = incomeTransactions.reduce((sum, t) => sum + t.amount, 0);
    const totalExpense = expenseTransactions.reduce((sum, t) => sum + t.amount, 0);
    const balance = totalIncome - totalExpense;
    
    // Обновляем карточки сводки
    document.getElementById('counterpartyReportIncome').textContent = formatCurrency(totalIncome);
    document.getElementById('counterpartyReportExpense').textContent = formatCurrency(totalExpense);
    document.getElementById('counterpartyReportBalance').textContent = formatCurrency(balance);
    
    // Рендерим таблицу операций с ограничением
    renderCounterpartyTransactionsTable(counterpartyTransactions);
}

function renderCounterpartyTransactionsTable(counterpartyTransactions) {
    const tbody = document.getElementById('counterpartyReportTransactionsBody');
    tbody.innerHTML = '';
    
    if (counterpartyTransactions.length === 0) {
        tbody.innerHTML = '<tr><td colspan="8" style="text-align: center; color: #94a3b8;">Нет операций</td></tr>';
        document.getElementById('counterpartyShowMoreContainer').style.display = 'none';
        return;
    }
    
    // Сортируем по дате (новые сверху)
    const sortedTransactions = counterpartyTransactions.sort((a, b) => new Date(b.date) - new Date(a.date));
    
    // Определяем какие транзакции показывать
    const displayLimit = 10;
    const transactionsToShow = counterpartyShowAll ? sortedTransactions : sortedTransactions.slice(0, displayLimit);
    
    // Функция обрезки текста
    const truncate = (text, maxLength = 30) => {
        if (!text || text === '-') return text;
        return text.length > maxLength ? text.substring(0, maxLength) + '...' : text;
    };
    
    transactionsToShow.forEach(t => {
        const isIncome = t.type === 'income';
        // Удалена иконка
        const typeText = isIncome ? 'Доход' : 'Расход';
        const amountColor = isIncome ? '#10b981' : '#ef4444';
        
        const row = document.createElement('tr');
        row.innerHTML = `
            <td style="white-space: nowrap;">${new Date(t.date).toLocaleDateString('ru-RU')}</td>
            <td style="white-space: nowrap;"><span style="color: ${amountColor};">${typeText}</span></td>
            <td title="${t.description || ''}" style="max-width: 200px;">${truncate(t.description)}</td>
            <td title="${t.project || ''}" style="max-width: 150px;">${truncate(t.project, 20)}</td>
            <td title="${t.category || ''}" style="max-width: 120px;">${truncate(t.category, 15)}</td>
            <td title="${t.account || ''}" style="max-width: 100px;">${truncate(t.account, 12)}</td>
            <td style="color: ${amountColor}; font-weight: 600; white-space: nowrap;">${formatCurrency(t.amount)}</td>
            <td style="white-space: nowrap;">
                <button class="icon-btn" onclick="editTransaction(${t.id})" title="Редактировать"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg></button>
                <button class="icon-btn" onclick="deleteTransaction(${t.id})" title="Удалить"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg></button>
            </td>
        `;
        tbody.appendChild(row);
    });
    
    // Показываем/скрываем кнопку "Показать все"
    if (sortedTransactions.length > displayLimit) {
        document.getElementById('counterpartyShowMoreContainer').style.display = 'block';
        document.getElementById('counterpartyShowMoreBtn').textContent = 
            counterpartyShowAll ? 'Показать только последние 10' : `Показать все операции (${sortedTransactions.length})`;
    } else {
        document.getElementById('counterpartyShowMoreContainer').style.display = 'none';
    }
}

function toggleCounterpartyShowAll() {
    counterpartyShowAll = !counterpartyShowAll;
    renderCounterpartyReport();
}

function renderProjectReport() {
    if (!currentReportProject) return;
    
    const statusFilter = document.getElementById('projectReportStatusFilter').value;
    
    // Находим проект для получения данных о сделке
    const projectData = projects.find(p => {
        if (typeof p === 'string') return p === currentReportProject;
        return p.name === currentReportProject;
    });
    
    // Отображаем компактную ссылку на сделку рядом с названием
    const dealLinkSpan = document.getElementById('projectReportDealLink');
    if (projectData && projectData.bx24 && projectData.bx24.type === 'deal') {
        const domain = typeof BX24 !== 'undefined' && BX24.getDomain ? BX24.getDomain() : '';
        if (domain && projectData.bx24.id) {
            const url = `https://${domain}/crm/deal/details/${projectData.bx24.id}/`;
            dealLinkSpan.innerHTML = `
                <a href="${url}" target="_blank" style="color: #667eea; text-decoration: none; font-size: 13px; display: inline-flex; align-items: center; gap: 4px; padding: 4px 10px; background: #f0f9ff; border-radius: 6px; border: 1px solid #bfdbfe;">
                    💼 CRM <span style="font-size: 10px;">↗</span>
                </a>
            `;
            dealLinkSpan.style.display = 'inline-block';
        } else {
            dealLinkSpan.style.display = 'none';
        }
    } else {
        dealLinkSpan.style.display = 'none';
    }
    
    // Фильтруем транзакции по проекту
    const _prjParentIds = new Set(transactions.filter(t => t.isSplit).map(t => t.id));
    const NO_PROJECT_LABEL = 'Без проекта';
    let projectTransactions = transactions.filter(t => {
        if (t.isSplit) return false;
        if (t.parentId && !_prjParentIds.has(t.parentId)) return false;
        if (currentReportProject === NO_PROJECT_LABEL) return !t.project || t.project === '';
        return t.project === currentReportProject;
    });
    
    // Применяем фильтр по статусу
    if (statusFilter === 'planned') {
        projectTransactions = projectTransactions.filter(t => t.isPlanned === true);
    } else if (statusFilter === 'actual') {
        projectTransactions = projectTransactions.filter(t => t.isPlanned === false || t.isPlanned === undefined);
    }
    
    // Разделяем на доходы и расходы
    const incomeTransactions = projectTransactions.filter(t => t.type === 'income');
    const expenseTransactions = projectTransactions.filter(t => t.type === 'expense');
    
    // Считаем итоги
    const totalIncome = incomeTransactions.reduce((sum, t) => sum + t.amount, 0);
    const totalExpense = expenseTransactions.reduce((sum, t) => sum + t.amount, 0);
    const profit = totalIncome - totalExpense;
    const profitability = totalIncome > 0 ? ((profit / totalIncome) * 100) : 0;
    
    // Обновляем карточки сводки
    document.getElementById('projectReportIncome').textContent = formatCurrency(totalIncome);
    document.getElementById('projectReportExpense').textContent = formatCurrency(totalExpense);
    document.getElementById('projectReportProfit').textContent = formatCurrency(profit);
    document.getElementById('projectReportProfitability').textContent = profitability.toFixed(1) + '%';
    
    // Рендерим объединенную таблицу статей с аналитикой
    renderCategoriesAnalyticsTable(incomeTransactions, expenseTransactions, totalIncome, totalExpense, profitability);
    
    // Рендерим объединенную таблицу всех операций
    renderProjectTransactionsTable(projectTransactions);
}

// Функция для рендеринга объединенной таблицы операций
function renderProjectTransactionsTable(projectTransactions) {
    const tbody = document.getElementById('projectReportTransactionsBody');
    tbody.innerHTML = '';
    
    if (projectTransactions.length === 0) {
        tbody.innerHTML = '<tr><td colspan="8" style="text-align: center; color: #94a3b8;">Нет операций</td></tr>';
        document.getElementById('projectShowMoreContainer').style.display = 'none';
        return;
    }
    
    // Сортируем по дате (новые сверху)
    const sortedTransactions = projectTransactions.sort((a, b) => new Date(b.date) - new Date(a.date));
    
    // Определяем какие транзакции показывать
    const displayLimit = 10;
    const transactionsToShow = projectShowAll ? sortedTransactions : sortedTransactions.slice(0, displayLimit);
    
    // Функция обрезки текста
    const truncate = (text, maxLength = 30) => {
        if (!text || text === '-') return text;
        return text.length > maxLength ? text.substring(0, maxLength) + '...' : text;
    };
    
    transactionsToShow.forEach(t => {
        const isIncome = t.type === 'income';
        // Удалена иконка
        const typeText = isIncome ? 'Доход' : 'Расход';
        const amountColor = isIncome ? '#10b981' : '#ef4444';
        
        const row = document.createElement('tr');
        row.innerHTML = `
            <td style="white-space: nowrap;">${new Date(t.date).toLocaleDateString('ru-RU')}</td>
            <td style="white-space: nowrap;"><span style="color: ${amountColor};">${typeText}</span></td>
            <td title="${t.description || ''}" style="max-width: 200px;">${truncate(t.description)}</td>
            <td title="${t.counterparty || ''}" style="max-width: 150px;">${truncate(t.counterparty, 20)}</td>
            <td title="${t.category || ''}" style="max-width: 120px;">${truncate(t.category, 15)}</td>
            <td title="${t.account || ''}" style="max-width: 100px;">${truncate(t.account, 12)}</td>
            <td style="color: ${amountColor}; font-weight: 600; white-space: nowrap;">${formatCurrency(t.amount)}</td>
            <td style="white-space: nowrap;">
                <button class="icon-btn" onclick="editTransaction(${t.id})" title="Редактировать"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg></button>
                <button class="icon-btn" onclick="deleteTransaction(${t.id})" title="Удалить"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg></button>
            </td>
        `;
        tbody.appendChild(row);
    });
    
    // Показываем/скрываем кнопку "Показать все"
    if (sortedTransactions.length > displayLimit) {
        document.getElementById('projectShowMoreContainer').style.display = 'block';
        document.getElementById('projectShowMoreBtn').textContent = 
            projectShowAll ? 'Показать только последние 10' : `Показать все операции (${sortedTransactions.length})`;
    } else {
        document.getElementById('projectShowMoreContainer').style.display = 'none';
    }
}

function toggleProjectShowAll() {
    projectShowAll = !projectShowAll;
    renderProjectReport();
}

// Функция для рендеринга объединенной таблицы статей с аналитикой
function renderCategoriesAnalyticsTable(incomeTransactions, expenseTransactions, totalIncome, totalExpense, projectProfitability) {
    const tbody = document.getElementById('projectReportCategoriesBody');
    tbody.innerHTML = '';
    
    // Группируем доходы по статьям с датами
    const incomeCategories = {};
    incomeTransactions.forEach(t => {
        const category = t.category || 'Без статьи';
        if (!incomeCategories[category]) {
            incomeCategories[category] = {
                amount: 0,
                dates: []
            };
        }
        incomeCategories[category].amount += t.amount;
        incomeCategories[category].dates.push(new Date(t.date));
    });
    
    // Группируем расходы по статьям с датами
    const expenseCategories = {};
    expenseTransactions.forEach(t => {
        const category = t.category || 'Без статьи';
        if (!expenseCategories[category]) {
            expenseCategories[category] = {
                amount: 0,
                dates: []
            };
        }
        expenseCategories[category].amount += t.amount;
        expenseCategories[category].dates.push(new Date(t.date));
    });
    
    // Функция расчета времени работы
    function calculateWorkTime(dates) {
        if (dates.length === 0) return { months: 0, text: '-' };
        
        const sortedDates = dates.sort((a, b) => a - b);
        const firstDate = sortedDates[0];
        const lastDate = sortedDates[sortedDates.length - 1];
        
        const diffTime = Math.abs(lastDate - firstDate);
        const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24));
        const months = Math.round(diffDays / 30);
        
        if (months === 0) return { months: 1, text: '< 1 месяца' };
        if (months < 12) return { months, text: `${months} мес.` };
        
        const years = Math.floor(months / 12);
        const remainingMonths = months % 12;
        if (remainingMonths === 0) {
            return { months, text: `${years} ${years === 1 ? 'год' : years < 5 ? 'года' : 'лет'}` };
        }
        return { months, text: `${years} г. ${remainingMonths} м.` };
    }
    
    // Рендерим доходы
    if (Object.keys(incomeCategories).length > 0) {
        Object.entries(incomeCategories)
            .sort((a, b) => b[1].amount - a[1].amount)
            .forEach(([category, data]) => {
                const workTime = calculateWorkTime(data.dates);
                const avgPerMonth = workTime.months > 0 ? data.amount / workTime.months : data.amount;
                const percentOfTotal = totalIncome > 0 ? ((data.amount / totalIncome) * 100) : 0;
                
                const row = document.createElement('tr');
                row.innerHTML = `
                    <td style="color: #10b981; font-weight: 500;">${category}</td>
                    <td style="color: #10b981; font-weight: 600;">${formatCurrency(data.amount)}</td>
                    <td style="color: #10b981; font-weight: 500;">${percentOfTotal.toFixed(1)}%</td>
                    <td>${formatCurrency(avgPerMonth)}</td>
                    <td>${workTime.text}</td>
                `;
                tbody.appendChild(row);
            });
    }
    
    // Добавляем разделитель
    if (Object.keys(incomeCategories).length > 0 && Object.keys(expenseCategories).length > 0) {
        const separatorRow = document.createElement('tr');
        separatorRow.innerHTML = '<td colspan="5" style="background: #e2e8f0; height: 2px; padding: 0;"></td>';
        tbody.appendChild(separatorRow);
    }
    
    // Рендерим расходы
    if (Object.keys(expenseCategories).length > 0) {
        Object.entries(expenseCategories)
            .sort((a, b) => b[1].amount - a[1].amount)
            .forEach(([category, data]) => {
                const workTime = calculateWorkTime(data.dates);
                const avgPerMonth = workTime.months > 0 ? data.amount / workTime.months : data.amount;
                const percentOfTotal = totalExpense > 0 ? ((data.amount / totalExpense) * 100) : 0;
                
                const row = document.createElement('tr');
                row.innerHTML = `
                    <td style="color: #ef4444; font-weight: 500;">${category}</td>
                    <td style="color: #ef4444; font-weight: 600;">${formatCurrency(data.amount)}</td>
                    <td style="color: #ef4444; font-weight: 500;">${percentOfTotal.toFixed(1)}%</td>
                    <td>${formatCurrency(avgPerMonth)}</td>
                    <td>${workTime.text}</td>
                `;
                tbody.appendChild(row);
            });
    }
    
    // Добавляем разделитель перед чистой прибылью
    if ((Object.keys(incomeCategories).length > 0 || Object.keys(expenseCategories).length > 0)) {
        const separatorRow = document.createElement('tr');
        separatorRow.innerHTML = '<td colspan="5" style="background: #e2e8f0; height: 2px; padding: 0;"></td>';
        tbody.appendChild(separatorRow);
        
        // Рассчитываем чистую прибыль
        const profit = totalIncome - totalExpense;
        
        // Собираем все даты из всех транзакций для расчета времени работы
        const allDates = [];
        Object.values(incomeCategories).forEach(cat => allDates.push(...cat.dates));
        Object.values(expenseCategories).forEach(cat => allDates.push(...cat.dates));
        
        const workTime = calculateWorkTime(allDates);
        const avgProfitPerMonth = workTime.months > 0 ? profit / workTime.months : profit;
        
        const profitRow = document.createElement('tr');
        profitRow.innerHTML = `
            <td style="color: #1e293b; font-weight: 500;">✅ Чистая прибыль</td>
            <td style="color: #1e293b; font-weight: 600;">${formatCurrency(profit)}</td>
            <td style="color: #1e293b; font-weight: 500;">${projectProfitability.toFixed(1)}%</td>
            <td>${formatCurrency(avgProfitPerMonth)}</td>
            <td>${workTime.text}</td>
        `;
        tbody.appendChild(profitRow);
    }
    
    // Если нет данных
    if (Object.keys(incomeCategories).length === 0 && Object.keys(expenseCategories).length === 0) {
        tbody.innerHTML = '<tr><td colspan="5" style="text-align: center; color: #94a3b8;">Нет данных</td></tr>';
    }
}

// Обновленная функция фильтрации дашборда
// Debounce таймер для фильтра дашборда
let dashboardFilterTimeout = null;

function applyDashboardCustomDate() {
    // Сохраняем даты из дашборда в sessionPeriod
    const dfEl = document.getElementById('dashboardDateFrom');
    const dtEl = document.getElementById('dashboardDateTo');
    if (!dfEl || !dtEl || !dfEl.value || !dtEl.value) {
        showAlert('Укажите обе даты', 'warning');
        return;
    }
    sessionPeriod.range = 'custom';
    sessionPeriod.dateFrom = dfEl.value;
    sessionPeriod.dateTo   = dtEl.value;
    filterDashboard();
}

function filterDashboard() {
    // Отменяем предыдущий вызов
    if (dashboardFilterTimeout) {
        clearTimeout(dashboardFilterTimeout);
    }
    
    // Откладываем рендеринг на 300ms
    dashboardFilterTimeout = setTimeout(() => {
        renderDashboard();
    }, 300);
}

// Функция обработки изменения периода
function handleDashboardPeriodChange() {
    // Сохраняем период в sessionPeriod
    const _dsel = document.getElementById('dashboardPeriodFilter');
    if (_dsel) { sessionPeriod.range = _dsel.value; sessionPeriod.dateFrom = ''; sessionPeriod.dateTo = ''; }
    const period = document.getElementById('dashboardPeriodFilter').value;
    const customDatesDiv = document.getElementById('dashboardCustomDates');
    
    if (period === 'custom') {
        customDatesDiv.style.display = 'flex';
        const now = new Date();
        const dfEl3 = document.getElementById('dashboardDateFrom');
        const dtEl3 = document.getElementById('dashboardDateTo');
        if (dfEl3 && !dfEl3.value) dfEl3.value = sessionPeriod.dateFrom || new Date(now.getFullYear(), now.getMonth(), 1).toISOString().split('T')[0];
        if (dtEl3 && !dtEl3.value) dtEl3.value = sessionPeriod.dateTo   || new Date(now.getFullYear(), now.getMonth() + 1, 0).toISOString().split('T')[0];
        // Применяем сразу если даты уже заполнены
        if (dfEl3 && dfEl3.value && dtEl3 && dtEl3.value) filterDashboard();
        return;
    } else {
        // Скрываем поля с датами
        customDatesDiv.style.display = 'none';
    }
    
    filterDashboard();
}

// Функция получения диапазона дат для периода
function getDashboardDateRange() {
    // Use dpState for date range (date picker component)
    const r = getDpDateRange('dash');
    return { dateFrom: r.dateFrom, dateTo: r.dateTo };
    // eslint-disable-next-line no-unreachable
    const periodFilterEl = document.getElementById('dashboardPeriodFilter');
    const period = periodFilterEl ? periodFilterEl.value : 'current_month';
    const now = new Date();
    let dateFrom, dateTo;
    
    switch(period) {
        case 'current_month':
            dateFrom = new Date(now.getFullYear(), now.getMonth(), 1);
            dateTo = new Date(now.getFullYear(), now.getMonth() + 1, 0);
            dateFrom.setHours(0, 0, 0, 0);
            dateTo.setHours(23, 59, 59, 999);
            break;
            
        case 'current_quarter':
            const currentQuarter = Math.floor(now.getMonth() / 3);
            dateFrom = new Date(now.getFullYear(), currentQuarter * 3, 1);
            dateTo = new Date(now.getFullYear(), (currentQuarter + 1) * 3, 0);
            break;
            
        case 'current_year':
            dateFrom = new Date(now.getFullYear(), 0, 1);
            dateTo = new Date(now.getFullYear(), 11, 31);
            dateFrom.setHours(0, 0, 0, 0);
            dateTo.setHours(23, 59, 59, 999);
            break;
            
        case 'last_month':
            dateFrom = new Date(now.getFullYear(), now.getMonth() - 1, 1);
            dateTo = new Date(now.getFullYear(), now.getMonth(), 0);
            dateFrom.setHours(0, 0, 0, 0);
            dateTo.setHours(23, 59, 59, 999);
            break;
            
        case 'last_quarter':
            const lastQuarter = Math.floor(now.getMonth() / 3) - 1;
            const quarterYear = lastQuarter < 0 ? now.getFullYear() - 1 : now.getFullYear();
            const quarterMonth = lastQuarter < 0 ? 3 : lastQuarter;
            dateFrom = new Date(quarterYear, quarterMonth * 3, 1);
            dateTo = new Date(quarterYear, (quarterMonth + 1) * 3, 0);
            break;
            
        case 'last_year':
            dateFrom = new Date(now.getFullYear() - 1, 0, 1);
            dateTo = new Date(now.getFullYear() - 1, 11, 31);
            break;
            
        case 'custom': {
            const dfEl2 = document.getElementById('dashboardDateFrom');
            const dtEl2 = document.getElementById('dashboardDateTo');
            // Читаем из sessionPeriod если поля пустые (после переключения вкладок)
            const dFromVal = (dfEl2 && dfEl2.value) || sessionPeriod.dateFrom;
            const dToVal   = (dtEl2 && dtEl2.value) || sessionPeriod.dateTo;
            dateFrom = dFromVal ? new Date(dFromVal) : new Date(now.getFullYear(), now.getMonth(), 1);
            dateTo   = dToVal   ? new Date(dToVal)   : new Date(now.getFullYear(), now.getMonth() + 1, 0);
            break;
        }
            
        default:
            // По умолчанию текущий месяц
            dateFrom = new Date(now.getFullYear(), now.getMonth(), 1);
            dateTo = new Date(now.getFullYear(), now.getMonth() + 1, 0);
    }
    
    return { dateFrom, dateTo };
}

// ============================================
// ОТЧЕТЫ - Прибыли и убытки
// ============================================

function initReportsFilters() {
    // Устанавливаем даты по умолчанию (с начала года до сегодня)
    const now = new Date();
    
    // Создаем дату 1 января текущего года в UTC
    const year = now.getFullYear();
    const yearStartISO = `${year}-01-01`;
    
    // Текущая дата в формате YYYY-MM-DD
    const currentDateISO = now.toISOString().split('T')[0];
    
    document.getElementById('reportDateFrom').value = yearStartISO;
    document.getElementById('reportDateTo').value = currentDateISO;
    // Sync to dpState
    if (dpState['report']) { dpState['report'].from = yearStartISO; dpState['report'].to = currentDateISO; }
    
    // Заполняем список счетов
    const accountSelect = document.getElementById('reportAccount');
    accountSelect.innerHTML = '<option value="">Все счета</option>';
    accounts.forEach(account => {
        const option = document.createElement('option');
        const accountName = typeof account === 'string' ? account : account.name;
        option.value = accountName;
        option.textContent = accountName;
        accountSelect.appendChild(option);
    });
    
    // Заполняем список проектов
    const projectSelect = document.getElementById('reportProject');
    projectSelect.innerHTML = '<option value="">Все проекты</option>';
    projects.forEach(project => {
        const option = document.createElement('option');
        const projectName = typeof project === 'string' ? project : project.name;
        option.value = projectName;
        option.textContent = projectName;
        projectSelect.appendChild(option);
    });
}

function switchReportGroupBy(mode) {
    reportGroupBy = mode;
    
    // Обновляем кнопки
    const categoriesBtn = document.getElementById('reportGroupByCategories');
    const projectsBtn = document.getElementById('reportGroupByProjects');
    
    if (mode === 'categories') {
        categoriesBtn.style.background = '#667eea';
        categoriesBtn.style.color = 'white';
        projectsBtn.style.background = 'transparent';
        projectsBtn.style.color = '#64748b';
    } else {
        projectsBtn.style.background = '#667eea';
        projectsBtn.style.color = 'white';
        categoriesBtn.style.background = 'transparent';
        categoriesBtn.style.color = '#64748b';
    }
    
    // Перерисовываем отчет
    renderProfitLossReport();
}

function switchReportMethod(method) {
    reportMethod = method;
    
    // Обновляем кнопки
    const accrualBtn = document.getElementById('reportMethodAccrual');
    const cashBtn = document.getElementById('reportMethodCash');
    
    if (method === 'accrual') {
        accrualBtn.style.background = '#667eea';
        accrualBtn.style.color = 'white';
        cashBtn.style.background = 'transparent';
        cashBtn.style.color = '#64748b';
    } else {
        cashBtn.style.background = '#667eea';
        cashBtn.style.color = 'white';
        accrualBtn.style.background = 'transparent';
        accrualBtn.style.color = '#64748b';
    }
    
    // Перерисовываем отчет
    renderProfitLossReport();
}

function renderProfitLossReport() {
    // Use dpState if available, fallback to DOM
    const dateFrom = (dpState['report'] && dpState['report'].from) || document.getElementById('reportDateFrom').value;
    const dateTo   = (dpState['report'] && dpState['report'].to)   || document.getElementById('reportDateTo').value;
    const accountFilter = document.getElementById('reportAccount').value;
    const projectFilter = document.getElementById('reportProject').value;
    
    // Фильтруем транзакции
    // Собираем ID живых родительских разбитых операций
    const _reportParentIds = new Set(transactions.filter(t => t.isSplit).map(t => t.id));
    reportFilteredTransactions = transactions.filter(t => {
        if (t.isSplit) return false; // Исключаем родительские контейнеры
        if (t.parentId && !_reportParentIds.has(t.parentId)) return false; // Осиротевшие дочерние
        const _repStatus = document.getElementById('reportStatusFilter') ? document.getElementById('reportStatusFilter').value : 'actual';
        if (_repStatus === 'actual' && t.isPlanned) return false; // Только фактические
        if (_repStatus === 'planned' && !t.isPlanned) return false; // Только плановые
        if (t.type === 'transfer') return false; // Не показываем переводы в отчетах
        if (_isExcludedFromPL(t)) return false;  // Исключаем статьи вне P&L (вывод денег и т.д.)
        
        // Используем строковое сравнение дат — без Date() чтобы избежать timezone сдвига
        // Для метода начисления используем accrualDate (для плановых она = date)
        const _dateForFilter = (reportMethod === 'accrual') ? (t.accrualDate || t.date) : t.date;
        const tDateStr = (_dateForFilter || '').slice(0, 10);
        const fromStr = dateFrom ? (typeof dateFrom === 'string' ? dateFrom.slice(0,10) : dateFrom.toISOString().slice(0,10)) : '1900-01-01';
        const toStr   = dateTo   ? (typeof dateTo   === 'string' ? dateTo.slice(0,10)   : dateTo.toISOString().slice(0,10))   : '2100-12-31';
        
        if (tDateStr < fromStr || tDateStr > toStr) return false;
        if (accountFilter && t.account !== accountFilter) return false;
        if (projectFilter && t.project !== projectFilter) return false;
        
        return true;
    });
    
    // Вызываем соответствующий рендеринг в зависимости от режима
    if (reportGroupBy === 'categories') {
        renderProfitLossByCategories(reportFilteredTransactions);
    } else {
        renderProfitLossByProjects(reportFilteredTransactions);
    }
}

function renderProfitLossByCategories(filteredTransactions) {
    // Группируем по месяцам и категориям
    const monthlyData = {};
    const categoryData = { income: {}, expense: {} };
    
    filteredTransactions.forEach(t => {
        // Используем дату начисления для метода начисления, иначе дату операции
        const dateToUse = reportMethod === 'accrual' ? (t.accrualDate || t.date) : t.date;
        // Берём месяц напрямую из строки — без Date() чтобы избежать timezone сдвига
        const monthKey = (dateToUse || t.date || '').slice(0, 7);
        if (!monthKey || monthKey.length < 7) return; // пропускаем невалидные даты
        
        if (!monthlyData[monthKey]) {
            monthlyData[monthKey] = {
                income: 0,
                expense: 0,
                incomeCategories: {},
                expenseCategories: {}
            };
        }
        
        const category = t.category || 'Без категории';
        
        if (t.type === 'income') {
            monthlyData[monthKey].income += t.amount;
            if (!monthlyData[monthKey].incomeCategories[category]) {
                monthlyData[monthKey].incomeCategories[category] = 0;
            }
            monthlyData[monthKey].incomeCategories[category] += t.amount;
            
            // Для общей категории
            if (!categoryData.income[category]) {
                categoryData.income[category] = {};
            }
            if (!categoryData.income[category][monthKey]) {
                categoryData.income[category][monthKey] = 0;
            }
            categoryData.income[category][monthKey] += t.amount;
        } else {
            monthlyData[monthKey].expense += t.amount;
            if (!monthlyData[monthKey].expenseCategories[category]) {
                monthlyData[monthKey].expenseCategories[category] = 0;
            }
            monthlyData[monthKey].expenseCategories[category] += t.amount;
            
            // Для общей категории
            if (!categoryData.expense[category]) {
                categoryData.expense[category] = {};
            }
            if (!categoryData.expense[category][monthKey]) {
                categoryData.expense[category][monthKey] = 0;
            }
            categoryData.expense[category][monthKey] += t.amount;
        }
    });
    
    // Сортируем месяцы
    reportSortedMonths = Object.keys(monthlyData).sort();
    
    // Рендерим заголовки месяцев
    const headerRow = document.getElementById('reportMonthHeaders');
    // Добавляем заголовки месяцев к существующим заголовкам
    const monthHeaders = reportSortedMonths.map(month => {
        const [year, monthNum] = month.split('-');
        const monthNames = ['Янв', 'Фев', 'Мар', 'Апр', 'Май', 'Июн', 'Июл', 'Авг', 'Сен', 'Окт', 'Ноя', 'Дек'];
        return `<th style="text-align: right; white-space: nowrap; padding: 12px 16px;">${monthNames[parseInt(monthNum) - 1]} ${year}</th>`;
    }).join('');
    
    // Удаляем старые месяцы, если они есть
    const existingMonths = headerRow.querySelectorAll('th:nth-child(n+3)');
    existingMonths.forEach(th => th.remove());
    
    // Добавляем новые месяцы
    headerRow.insertAdjacentHTML('beforeend', monthHeaders);
    
    // Подготовка данных для строк
    const revenue = reportSortedMonths.map(m => monthlyData[m].income);
    const expenses = reportSortedMonths.map(m => monthlyData[m].expense);
    const profit = revenue.map((r, i) => r - expenses[i]);
    const profitability = revenue.map((r, i) => r > 0 ? ((r - expenses[i]) / r * 100) : 0);
    
    // Группируем категории по группам
    const groupedIncomeCategories = {};
    const groupedExpenseCategories = {};
    
    Object.keys(categoryData.income).forEach(categoryName => {
        // Ищем категорию по имени и типу (могут быть дубли с одним именем но разным типом)
        const categoryObj = categories.find(c => c.name === categoryName && c.type === 'income')
                         || categories.find(c => c.name === categoryName);
        const groupName = categoryObj && categoryObj.group ? categoryObj.group : 'Без группы';
        
        if (!groupedIncomeCategories[groupName]) {
            groupedIncomeCategories[groupName] = {};
        }
        groupedIncomeCategories[groupName][categoryName] = categoryData.income[categoryName];
    });
    
    Object.keys(categoryData.expense).forEach(categoryName => {
        // Ищем категорию по имени и типу (могут быть дубли с одним именем но разным типом)
        const categoryObj = categories.find(c => c.name === categoryName && c.type === 'expense')
                         || categories.find(c => c.name === categoryName);
        const groupName = categoryObj && categoryObj.group ? categoryObj.group : 'Без группы';
        
        if (!groupedExpenseCategories[groupName]) {
            groupedExpenseCategories[groupName] = {};
        }
        groupedExpenseCategories[groupName][categoryName] = categoryData.expense[categoryName];
    });
    
    // Рендерим таблицу
    const tbody = document.getElementById('reportProfitLossBody');
    tbody.innerHTML = '';
    
    let rowId = 0;
    
    // Строка выручки (раскрывающаяся)
    const revenueRow = createExpandableRow('Выручка', revenue, '#10b981', rowId++);
    tbody.appendChild(revenueRow);
    
    // Детализация по группам доходов
    // Сортируем группы по убыванию суммы
    const sortedIncomeGroups = Object.keys(groupedIncomeCategories).sort((a, b) => {
        const sumA = reportSortedMonths.reduce((sum, m) => 
            sum + Object.values(groupedIncomeCategories[a]).reduce((s, catData) => s + (catData[m] || 0), 0), 0);
        const sumB = reportSortedMonths.reduce((sum, m) => 
            sum + Object.values(groupedIncomeCategories[b]).reduce((s, catData) => s + (catData[m] || 0), 0), 0);
        return sumB - sumA; // По убыванию
    });
    
    sortedIncomeGroups.forEach(groupName => {
        const groupId = rowId++;
        const groupCategories = groupedIncomeCategories[groupName];
        const groupValues = reportSortedMonths.map(m => 
            Object.values(groupCategories).reduce((sum, catData) => sum + (catData[m] || 0), 0)
        );
        
        // Строка группы — передаём txType='income' для фильтрации в модале
        const groupRow = createExpandableRow(groupName, groupValues, '#10b981', groupId, 1, 'income');
        groupRow.classList.add('revenue-detail');
        groupRow.style.display = 'none';
        tbody.appendChild(groupRow);
        
        // Строки категорий в группе - сортируем по убыванию суммы
        const sortedCategories = Object.keys(groupCategories).sort((a, b) => {
            const sumA = reportSortedMonths.reduce((sum, m) => sum + (groupCategories[a][m] || 0), 0);
            const sumB = reportSortedMonths.reduce((sum, m) => sum + (groupCategories[b][m] || 0), 0);
            return sumB - sumA; // По убыванию
        });
        
        sortedCategories.forEach(categoryName => {
            const categoryValues = reportSortedMonths.map(m => groupCategories[categoryName][m] || 0);
            const categoryRow = createReportRow(categoryName, categoryValues, '#10b981', false, 2, 'income');
            categoryRow.classList.add('revenue-detail');
            categoryRow.classList.add(`revenue-group-${groupId}`);
            categoryRow.style.display = 'none';
            tbody.appendChild(categoryRow);
        });
    });
    
    // Строка расходов (раскрывающаяся)
    const expensesRow = createExpandableRow('Расходы', expenses, '#ef4444', rowId++);
    tbody.appendChild(expensesRow);
    
    // Детализация по группам расходов
    // Сортируем группы по убыванию суммы
    const sortedExpenseGroups = Object.keys(groupedExpenseCategories).sort((a, b) => {
        const sumA = reportSortedMonths.reduce((sum, m) => 
            sum + Object.values(groupedExpenseCategories[a]).reduce((s, catData) => s + (catData[m] || 0), 0), 0);
        const sumB = reportSortedMonths.reduce((sum, m) => 
            sum + Object.values(groupedExpenseCategories[b]).reduce((s, catData) => s + (catData[m] || 0), 0), 0);
        return sumB - sumA; // По убыванию
    });
    
    sortedExpenseGroups.forEach(groupName => {
        const groupId = rowId++;
        const groupCategories = groupedExpenseCategories[groupName];
        const groupValues = reportSortedMonths.map(m => 
            Object.values(groupCategories).reduce((sum, catData) => sum + (catData[m] || 0), 0)
        );
        
        // Строка группы — передаём txType='expense' для фильтрации в модале
        const groupRow = createExpandableRow(groupName, groupValues, '#ef4444', groupId, 1, 'expense');
        groupRow.classList.add('expense-detail');
        groupRow.style.display = 'none';
        tbody.appendChild(groupRow);
        
        // Строки категорий в группе - сортируем по убыванию суммы
        const sortedCategories = Object.keys(groupCategories).sort((a, b) => {
            const sumA = reportSortedMonths.reduce((sum, m) => sum + (groupCategories[a][m] || 0), 0);
            const sumB = reportSortedMonths.reduce((sum, m) => sum + (groupCategories[b][m] || 0), 0);
            return sumB - sumA; // По убыванию
        });
        
        sortedCategories.forEach(categoryName => {
            const categoryValues = reportSortedMonths.map(m => groupCategories[categoryName][m] || 0);
            const categoryRow = createReportRow(categoryName, categoryValues, '#ef4444', false, 2, 'expense');
            categoryRow.classList.add('expense-detail');
            categoryRow.classList.add(`expense-group-${groupId}`);
            categoryRow.style.display = 'none';
            tbody.appendChild(categoryRow);
        });
    });
    
    // Разделитель
    const separatorRow = document.createElement('tr');
    separatorRow.innerHTML = `<td colspan="${reportSortedMonths.length + 2}" style="background: #e2e8f0; height: 2px; padding: 0;"></td>`;
    tbody.appendChild(separatorRow);
    
    // Строка прибыли с условным цветом
    const profitRow = createProfitRow('Прибыль', profit);
    tbody.appendChild(profitRow);
    
    // Строка рентабельности
    const profitabilityRow = createReportRow('Рентабельность', profitability, '#8b5cf6', true, 0);
    tbody.appendChild(profitabilityRow);
}

function renderProfitLossByProjects(filteredTransactions) {
    // Группируем по месяцам и проектам
    const monthlyData = {};
    const projectData = { income: {}, expense: {} };
    
    filteredTransactions.forEach(t => {
        // Используем дату начисления для метода начисления, иначе дату операции
        const dateToUse = reportMethod === 'accrual' ? (t.accrualDate || t.date) : t.date;
        // Берём месяц напрямую из строки — без Date() чтобы избежать timezone сдвига
        const monthKey = (dateToUse || t.date || '').slice(0, 7);
        if (!monthKey || monthKey.length < 7) return; // пропускаем невалидные даты
        
        if (!monthlyData[monthKey]) {
            monthlyData[monthKey] = {
                income: 0,
                expense: 0
            };
        }
        
        const projectName = t.project || 'Без проекта';
        
        if (t.type === 'income') {
            monthlyData[monthKey].income += t.amount;
            
            if (!projectData.income[projectName]) {
                projectData.income[projectName] = {};
            }
            if (!projectData.income[projectName][monthKey]) {
                projectData.income[projectName][monthKey] = 0;
            }
            projectData.income[projectName][monthKey] += t.amount;
        } else {
            monthlyData[monthKey].expense += t.amount;
            
            if (!projectData.expense[projectName]) {
                projectData.expense[projectName] = {};
            }
            if (!projectData.expense[projectName][monthKey]) {
                projectData.expense[projectName][monthKey] = 0;
            }
            projectData.expense[projectName][monthKey] += t.amount;
        }
    });
    
    // Сортируем месяцы
    reportSortedMonths = Object.keys(monthlyData).sort();
    
    // Рендерим заголовки месяцев
    const headerRow = document.getElementById('reportMonthHeaders');
    const monthHeaders = reportSortedMonths.map(month => {
        const [year, monthNum] = month.split('-');
        const monthNames = ['Янв', 'Фев', 'Мар', 'Апр', 'Май', 'Июн', 'Июл', 'Авг', 'Сен', 'Окт', 'Ноя', 'Дек'];
        return `<th style="text-align: right; white-space: nowrap; padding: 12px 16px;">${monthNames[parseInt(monthNum) - 1]} ${year}</th>`;
    }).join('');
    
    const existingMonths = headerRow.querySelectorAll('th:nth-child(n+3)');
    existingMonths.forEach(th => th.remove());
    headerRow.insertAdjacentHTML('beforeend', monthHeaders);
    
    // Подготовка данных для строк
    const revenue = reportSortedMonths.map(m => monthlyData[m].income);
    const expenses = reportSortedMonths.map(m => monthlyData[m].expense);
    const profit = revenue.map((r, i) => r - expenses[i]);
    const profitability = revenue.map((r, i) => r > 0 ? ((r - expenses[i]) / r * 100) : 0);
    
    // Рендерим таблицу
    const tbody = document.getElementById('reportProfitLossBody');
    tbody.innerHTML = '';
    
    let rowId = 0;
    
    // Строка выручки
    const revenueRow = createExpandableRow('Выручка', revenue, '#10b981', rowId++);
    tbody.appendChild(revenueRow);
    
    // Проекты доходов - сортируем по убыванию
    const sortedIncomeProjects = Object.keys(projectData.income).sort((a, b) => {
        const sumA = reportSortedMonths.reduce((sum, m) => sum + (projectData.income[a][m] || 0), 0);
        const sumB = reportSortedMonths.reduce((sum, m) => sum + (projectData.income[b][m] || 0), 0);
        return sumB - sumA;
    });
    
    sortedIncomeProjects.forEach(projectName => {
        const projectValues = reportSortedMonths.map(m => projectData.income[projectName][m] || 0);
        const projectRow = createReportRow(projectName, projectValues, '#10b981', false, 1);
        projectRow.classList.add('revenue-detail');
        projectRow.style.display = 'none';
        tbody.appendChild(projectRow);
    });
    
    // Строка расходов
    const expensesRow = createExpandableRow('Расходы', expenses, '#ef4444', rowId++);
    tbody.appendChild(expensesRow);
    
    // Проекты расходов - сортируем по убыванию
    const sortedExpenseProjects = Object.keys(projectData.expense).sort((a, b) => {
        const sumA = reportSortedMonths.reduce((sum, m) => sum + (projectData.expense[a][m] || 0), 0);
        const sumB = reportSortedMonths.reduce((sum, m) => sum + (projectData.expense[b][m] || 0), 0);
        return sumB - sumA;
    });
    
    sortedExpenseProjects.forEach(projectName => {
        const projectValues = reportSortedMonths.map(m => projectData.expense[projectName][m] || 0);
        const projectRow = createReportRow(projectName, projectValues, '#ef4444', false, 1);
        projectRow.classList.add('expense-detail');
        projectRow.style.display = 'none';
        tbody.appendChild(projectRow);
    });
    
    // Разделитель
    const separatorRow = document.createElement('tr');
    separatorRow.innerHTML = `<td colspan="${reportSortedMonths.length + 2}" style="background: #e2e8f0; height: 2px; padding: 0;"></td>`;
    tbody.appendChild(separatorRow);
    
    // Строка прибыли
    const profitRow = createProfitRow('Прибыль', profit);
    tbody.appendChild(profitRow);
    
    // Строка рентабельности
    const profitabilityRow = createReportRow('Рентабельность', profitability, '#8b5cf6', true, 0);
    tbody.appendChild(profitabilityRow);
}

function createProfitRow(label, data) {
    const row = document.createElement('tr');
    
    // Колонка показателя
    const labelCell = document.createElement('td');
    labelCell.style.fontWeight = '600';
    labelCell.style.color = '#1e293b'; // Черный
    labelCell.style.paddingLeft = '12px';
    labelCell.style.minWidth = '200px';
    labelCell.style.position = 'sticky';
    labelCell.style.left = '0';
    labelCell.style.background = '#ffffff';
    labelCell.style.zIndex = '1';
    labelCell.textContent = label;
    row.appendChild(labelCell);
    
    // Колонка тренда
    // Определяем преобладающий цвет по среднему значению
    const avgProfit = data.reduce((sum, val) => sum + val, 0) / data.length;
    const trendColor = avgProfit >= 0 ? '#059669' : '#dc2626'; // Приглушенный зеленый/красный
    
    const trendCell = document.createElement('td');
    trendCell.style.minWidth = '150px';
    trendCell.style.position = 'sticky';
    trendCell.style.left = '200px';
    trendCell.style.background = '#ffffff';
    trendCell.style.zIndex = '1';
    trendCell.innerHTML = createSparkline(data, trendColor);
    row.appendChild(trendCell);
    
    // Колонки с данными
    data.forEach((value, index) => {
        const cell = document.createElement('td');
        cell.style.textAlign = 'right';
        // Цвет в зависимости от знака
        cell.style.color = value >= 0 ? '#059669' : '#dc2626'; // Приглушенный зеленый/красный
        cell.style.fontWeight = '600';
        cell.style.whiteSpace = 'nowrap';
        cell.style.padding = '12px 16px';
        cell.style.cursor = 'pointer';
        cell.textContent = formatCurrency(value);
        
        // Добавляем обработчик клика
        if (value !== 0) {
            cell.onclick = () => openReportTransactionsModal(label, index, value >= 0 ? '#059669' : '#dc2626', 0);
            cell.style.textDecoration = 'underline';
            cell.title = 'Показать операции';
        }
        
        row.appendChild(cell);
    });
    
    return row;
}

function createExpandableRow(label, data, color, rowId, level = 0, txType = null) {
    const row = document.createElement('tr');
    row.style.cursor = 'pointer';
    row.onclick = () => toggleReportDetails(rowId);
    
    // Колонка показателя с иконкой
    const labelCell = document.createElement('td');
    labelCell.style.fontWeight = level === 0 ? '600' : '500';
    labelCell.style.color = '#1e293b'; // Всегда черный
    labelCell.style.paddingLeft = `${level * 20 + 12}px`;
    labelCell.style.minWidth = '200px';
    labelCell.style.position = 'sticky';
    labelCell.style.left = '0';
    labelCell.style.background = level === 0 ? '#ffffff' : '#f8fafc';
    labelCell.style.zIndex = '1';
    labelCell.innerHTML = `<span id="report-icon-${rowId}">▶</span> ${label}`;
    row.appendChild(labelCell);
    
    // Колонка тренда
    const trendCell = document.createElement('td');
    trendCell.style.minWidth = '150px';
    trendCell.style.position = 'sticky';
    trendCell.style.left = '200px';
    trendCell.style.background = level === 0 ? '#ffffff' : '#f8fafc';
    trendCell.style.zIndex = '1';
    trendCell.innerHTML = createSparkline(data, color);
    row.appendChild(trendCell);
    
    // Колонки с данными
    data.forEach((value, index) => {
        const cell = document.createElement('td');
        cell.style.textAlign = 'right';
        cell.style.color = '#1e293b';
        cell.style.fontWeight = level === 0 ? '600' : '400';
        cell.style.whiteSpace = 'nowrap';
        cell.style.padding = '12px 16px';
        cell.style.cursor = 'pointer';
        cell.textContent = formatCurrency(value);
        
        // Добавляем обработчик клика для ячеек с данными
        if (value !== 0) {
            cell.onclick = (e) => {
                e.stopPropagation(); // Останавливаем всплытие, чтобы не раскрыть строку
                openReportTransactionsModal(label, index, color, level, txType);
            };
            cell.style.textDecoration = 'underline';
            cell.title = 'Показать операции';
        }
        
        row.appendChild(cell);
    });
    
    return row;
}

function toggleReportDetails(rowId) {
    const icon = document.getElementById(`report-icon-${rowId}`);
    if (!icon) return;
    
    const isExpanded = icon.textContent === '▼';
    
    // Определяем какие строки нужно показать/скрыть
    let targetRows;
    
    // Проверяем является ли это строка верхнего уровня (Выручка/Расходы)
    const parentRow = icon.closest('tr');
    const isTopLevel = !parentRow.classList.contains('revenue-detail') && !parentRow.classList.contains('expense-detail');
    
    if (isTopLevel) {
        // Для выручки/расходов показываем дочерние элементы
        const classPrefix = parentRow.textContent.includes('Выручка') ? 'revenue' : 'expense';
        targetRows = document.querySelectorAll(`.${classPrefix}-detail`);
        
        // В режиме проектов просто показываем/скрываем все строки
        if (reportGroupBy === 'projects') {
            Array.from(targetRows).forEach(row => {
                row.style.display = isExpanded ? 'none' : 'table-row';
            });
        } else {
            // В режиме категорий: скрываем категории, показываем только группы
            const allCategories = Array.from(targetRows).filter(row => {
                return row.style.paddingLeft && parseInt(row.querySelector('td').style.paddingLeft) > 32;
            });
            allCategories.forEach(row => row.style.display = 'none');
            
            // Показываем/скрываем только группы
            const groups = Array.from(targetRows).filter(row => {
                const firstCell = row.querySelector('td');
                return firstCell && firstCell.innerHTML.includes('report-icon-');
            });
            groups.forEach(row => {
                row.style.display = isExpanded ? 'none' : 'table-row';
                // Сбрасываем иконки групп
                const groupIcon = row.querySelector('[id^="report-icon-"]');
                if (groupIcon) groupIcon.textContent = '▶';
            });
        }
    } else {
        // Для групп показываем категории внутри группы
        const groupClasses = Array.from(parentRow.classList).find(c => 
            c.includes('revenue-group-') || c.includes('expense-group-')
        );
        
        if (groupClasses) {
            // Это строка группы, показываем категории
            const className = groupClasses.replace('revenue-detail', '').replace('expense-detail', '').trim();
            targetRows = document.querySelectorAll(`.${className}`);
        } else {
            // Определяем по классам
            const classPrefix = parentRow.classList.contains('revenue-detail') ? 'revenue-group-' : 'expense-group-';
            targetRows = document.querySelectorAll(`[class*="${classPrefix}${rowId}"]`);
        }
        
        if (targetRows.length === 0) {
            // Пробуем найти через все строки после текущей
            let nextRow = parentRow.nextElementSibling;
            targetRows = [];
            while (nextRow && nextRow.querySelector('td') && 
                   parseInt(nextRow.querySelector('td').style.paddingLeft) > parseInt(parentRow.querySelector('td').style.paddingLeft)) {
                targetRows.push(nextRow);
                nextRow = nextRow.nextElementSibling;
            }
        }
        
        Array.from(targetRows).forEach(row => {
            row.style.display = isExpanded ? 'none' : 'table-row';
        });
    }
    
    icon.textContent = isExpanded ? '▶' : '▼';
}

function createReportRow(label, data, color, isPercentage = false, level = 0, txType = null) {
    const row = document.createElement('tr');
    
    // Колонка показателя
    const labelCell = document.createElement('td');
    labelCell.style.fontWeight = level === 0 ? '600' : '500';
    labelCell.style.color = level === 0 ? color : '#1e293b';
    labelCell.style.paddingLeft = `${level * 20 + 12}px`;
    labelCell.style.minWidth = '200px';
    labelCell.style.position = 'sticky';
    labelCell.style.left = '0';
    labelCell.style.background = level === 0 ? '#ffffff' : '#f8fafc';
    labelCell.style.zIndex = '1';
    labelCell.textContent = label;
    row.appendChild(labelCell);
    
    // Колонка тренда (мини-график)
    const trendCell = document.createElement('td');
    trendCell.style.minWidth = '150px';
    trendCell.style.position = 'sticky';
    trendCell.style.left = '200px';
    trendCell.style.background = level === 0 ? '#ffffff' : '#f8fafc';
    trendCell.style.zIndex = '1';
    trendCell.innerHTML = createSparkline(data, color);
    row.appendChild(trendCell);
    
    // Колонки с данными по месяцам
    data.forEach((value, index) => {
        const cell = document.createElement('td');
        cell.style.textAlign = 'right';
        cell.style.color = '#1e293b'; // Черный цвет для всех данных
        cell.style.fontWeight = level === 0 ? '600' : '400';
        cell.style.whiteSpace = 'nowrap';
        cell.style.padding = '12px 16px';
        cell.style.cursor = 'pointer';
        cell.textContent = isPercentage ? `${value.toFixed(1)}%` : formatCurrency(value);
        
        // Добавляем обработчик клика (если не процент и не нулевое значение)
        if (!isPercentage && value !== 0) {
            cell.onclick = () => openReportTransactionsModal(label, index, color, level, txType);
            cell.style.textDecoration = 'underline';
            cell.title = 'Показать операции';
        }
        
        row.appendChild(cell);
    });
    
    return row;
}

function createSparkline(data, color) {
    if (data.length === 0) return '<div style="height: 30px;"></div>';
    
    const width = 120;
    const height = 30;
    const padding = 2;
    
    const max = Math.max(...data, 0);
    const min = Math.min(...data, 0);
    const range = max - min || 1;
    
    // Создаем точки для линии
    const points = data.map((value, index) => {
        const x = padding + (index / (data.length - 1 || 1)) * (width - padding * 2);
        const y = height - padding - ((value - min) / range) * (height - padding * 2);
        return `${x},${y}`;
    }).join(' ');
    
    return `
        <svg width="${width}" height="${height}" style="display: block;">
            <polyline 
                points="${points}" 
                fill="none" 
                stroke="${color}" 
                stroke-width="2" 
                stroke-linecap="round" 
                stroke-linejoin="round"
                opacity="0.8"
            />
        </svg>
    `;
}

// Функция открытия модального окна с операциями отчета
function openReportTransactionsModal(label, monthIndex, color, level, txType) {
    if (reportSortedMonths.length === 0 || !reportFilteredTransactions) return;
    
    const monthKey = reportSortedMonths[monthIndex];
    const [year, monthNum] = monthKey.split('-');
    const monthNames = ['Январь', 'Февраль', 'Март', 'Апрель', 'Май', 'Июнь', 
                       'Июль', 'Август', 'Сентябрь', 'Октябрь', 'Ноябрь', 'Декабрь'];
    const monthName = `${monthNames[parseInt(monthNum) - 1]} ${year}`;
    
    // Фильтруем транзакции по месяцу и показателю
    let modalTransactions = reportFilteredTransactions.filter(t => {
        // Используем правильную дату в зависимости от метода учета
        const dateToUse = reportMethod === 'accrual' ? (t.accrualDate || t.date) : t.date;
        // Берём месяц из строки напрямую — без Date() чтобы избежать timezone сдвига
        const tMonthKey = (dateToUse || '').slice(0, 7);
        
        if (tMonthKey !== monthKey) return false;
        
        // Фильтруем в зависимости от показателя
        if (reportGroupBy === 'categories') {
            // Режим по категориям
            if (label === 'Выручка') {
                return t.type === 'income';
            } else if (label === 'Расходы') {
                return t.type === 'expense';
            } else if (label === 'Прибыль') {
                return true; // Все операции
            } else if (level === 1) {
                // Это группа категорий — фильтруем по типу операции если передан
                if (txType && t.type !== txType) return false;
                if (label === 'Без группы') {
                    if (!t.category) return true;
                    const catObj = categories.find(c => c.name === t.category);
                    if (!catObj) return true;
                    return !catObj.group || catObj.group === '' || catObj.group === 'Без группы';
                }
                // Если передан txType — ищем категорию с правильным типом
                if (txType) {
                    return categories.some(c => c.group === label && c.name === t.category && c.type === txType);
                }
                return categories.some(c => c.group === label && c.name === t.category);
            } else {
                // Это конкретная категория — фильтруем по типу если передан
                if (txType && t.type !== txType) return false;
                if (label === 'Без категории') {
                    return !t.category || t.category === '';
                }
                return t.category === label;
            }
        } else {
            // Режим по проектам
            if (label === 'Выручка') {
                return t.type === 'income';
            } else if (label === 'Расходы') {
                return t.type === 'expense';
            } else if (label === 'Прибыль') {
                return true; // Все операции
            } else {
                // Это конкретный проект
                const projectName = label === 'Без проекта' ? '' : label;
                return (t.project || 'Без проекта') === label;
            }
        }
    });
    
    // Сортируем по дате
    modalTransactions.sort((a, b) => new Date(b.date) - new Date(a.date));
    
    // Устанавливаем заголовок
    document.getElementById('reportTransactionsModalTitle').textContent = `${label} - ${monthName} (${modalTransactions.length} операций)`;
    
    // Рендерим операции
    const tbody = document.getElementById('reportTransactionsModalBody');
    tbody.innerHTML = '';
    
    if (modalTransactions.length === 0) {
        tbody.innerHTML = '<tr><td colspan="9" style="text-align: center; color: #94a3b8;">Нет операций</td></tr>';
    } else {
        modalTransactions.forEach(t => {
            const isIncome = t.type === 'income';
            // Удалена иконка
            const typeText = isIncome ? 'Доход' : 'Расход';
            const amountColor = isIncome ? '#10b981' : '#ef4444';
            
            const row = document.createElement('tr');
            row.innerHTML = `
                <td>${new Date(t.date).toLocaleDateString('ru-RU')}</td>
                <td><span style="color: ${amountColor};">${typeText}</span></td>
                <td>${t.description || '-'}</td>
                <td>${t.counterparty || '-'}</td>
                <td>${t.project || '-'}</td>
                <td>${t.category || '-'}</td>
                <td>${t.account || '-'}</td>
                <td style="color: ${amountColor}; font-weight: 600;">${formatCurrency(t.amount)}</td>
                <td>
                    <button class="icon-btn" onclick="editTransaction(${t.id})" title="Редактировать"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg></button>
                    <button class="icon-btn" onclick="deleteTransaction(${t.id})" title="Удалить"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg></button>
                </td>
            `;
            tbody.appendChild(row);
        });
    }
    
    // Открываем модальное окно
    openModal('reportTransactionsModal');
}

// ============================================
// РАЗБИЕНИЕ ОПЕРАЦИЙ
// ============================================

let splitTransactionId = null;
let splitRows = [];
let splitFromNewTransaction = false; // Отслеживаем, открыто ли разбиение из новой операции

function openSplitTransactionModal() {
    const editId = document.getElementById('transactionModal').dataset.editId;

    // Вспомогательная функция: контрагент по умолчанию.
    // Приоритет: переданный → первый из справочника (только объекты с .name)
    function getDefaultCp(sourceCp) {
        if (sourceCp) return sourceCp;
        const first = counterparties.find(cp => typeof cp === 'object' && cp.name);
        return first ? first.name : '';
    }

    if (!editId) {
        // ── Новая (ещё не сохранённая) операция ──
        splitFromNewTransaction = true;
        const amount = parseFormattedAmount(document.getElementById('transactionAmount').value);
        const type   = document.getElementById('transactionType').value;

        if (!amount || amount <= 0) { showAlert('Укажите сумму операции', 'error'); return; }
        if (type === 'transfer')    { showAlert('Нельзя разбить перевод', 'error'); return; }

        splitTransactionId = null;

        window.splitTransactionData = {
            date:         document.getElementById('transactionDate').value,
            accrualDate:  document.getElementById('transactionAccrualDate').value || document.getElementById('transactionDate').value,
            amount,
            type,
            currency:     document.getElementById('transactionCurrency').value,
            category:     document.getElementById('transactionCategory').value    || '',
            project:      document.getElementById('transactionProject').value     || '',
            counterparty: document.getElementById('transactionCounterparty').value || '',
            account:      document.getElementById('transactionAccount').value      || 'Основной счет',
            description:  document.getElementById('transactionDescription').value || ''
        };

        document.getElementById('splitOriginalAmount').textContent = formatCurrency(amount);
        document.getElementById('splitCounterparty').textContent   = window.splitTransactionData.counterparty || '-';
        document.getElementById('splitDate').textContent           = new Date(window.splitTransactionData.date).toLocaleDateString('ru-RU');

        splitRows = [{
            amount:       '',
            category:     window.splitTransactionData.category,
            project:      window.splitTransactionData.project,
            counterparty: getDefaultCp(window.splitTransactionData.counterparty),
            description:  window.splitTransactionData.description
        }];

    } else {
        // ── Редактирование существующей операции ──
        splitFromNewTransaction = false;
        const transaction = transactions.find(t => String(t.id) === String(editId));
        if (!transaction) return;

        splitTransactionId = transaction.id;

        document.getElementById('splitOriginalAmount').textContent = formatCurrency(transaction.amount);
        document.getElementById('splitCounterparty').textContent   = transaction.counterparty || '-';
        document.getElementById('splitDate').textContent           = new Date(transaction.date).toLocaleDateString('ru-RU');

        if (transaction.isSplit && transaction.splitChildren && transaction.splitChildren.length > 0) {
            // Загружаем существующие дочерние строки
            splitRows = transaction.splitChildren.map(childId => {
                const child = transactions.find(t => t.id === childId);
                if (!child) return null;
                return {
                    amount:       child.amount,
                    category:     child.category     || '',
                    project:      child.project      || '',
                    counterparty: child.counterparty || getDefaultCp(transaction.counterparty),
                    description:  child.description  || '',
                    accrualDate:  child.accrualDate  || child.date || ''
                };
            }).filter(Boolean);
        } else {
            // Новое разбиение для существующей операции
            splitRows = [{
                amount:       '',
                category:     transaction.category  || '',
                project:      transaction.project   || '',
                counterparty: getDefaultCp(transaction.counterparty),
                description:  transaction.description || ''
            }];
        }
    }

    renderSplitRows();
    updateRemainingAmount(
        window.splitTransactionData?.amount ||
        transactions.find(t => t.id === splitTransactionId)?.amount || 0
    );

    if (!splitFromNewTransaction) closeModal('transactionModal');
    openModal('splitTransactionModal');
    // Show delete button only when editing an existing split
    const splitDelBtn = document.getElementById('splitDeleteBtn');
    if (splitDelBtn) {
        if (splitTransactionId && !splitFromNewTransaction) {
            splitDelBtn.style.display = 'inline-block';
            // Update label based on number of children
            const _parent = transactions.find(t => t.id == splitTransactionId);
            const _childCount = _parent && _parent.splitChildren ? _parent.splitChildren.length : 0;
            splitDelBtn.textContent = _childCount <= 1 ? 'Убрать разбивку' : 'Удалить операцию';
            splitDelBtn.style.background = _childCount <= 1 ? '#f59e0b' : '';
            splitDelBtn.style.borderColor = _childCount <= 1 ? '#d97706' : '';
            splitDelBtn.title = _childCount <= 1 ? 'Убрать разбивку и восстановить операцию как единую' : 'Удалить операцию и все её части';
        } else {
            splitDelBtn.style.display = 'none';
        }
    }
}

function renderSplitRows() {
    const tbody = document.getElementById('splitTransactionsBody');
    tbody.innerHTML = '';
    
    // Определяем тип операции для фильтрации категорий
    const transactionType = splitTransactionId ? 
        transactions.find(t => t.id === splitTransactionId)?.type :
        window.splitTransactionData?.type;
    
    // Получаем дату начисления по умолчанию
    const defaultAccrualDate = splitTransactionId ?
        transactions.find(t => t.id === splitTransactionId)?.accrualDate || transactions.find(t => t.id === splitTransactionId)?.date :
        window.splitTransactionData?.accrualDate || window.splitTransactionData?.date;
    
    splitRows.forEach((row, index) => {
        // Устанавливаем дату начисления если её нет
        if (!row.accrualDate) {
            row.accrualDate = defaultAccrualDate;
        }
        
        const tr = document.createElement('tr');
        tr.innerHTML = `
            <td>
                <input type="text" 
                       class="split-amount" 
                       data-index="${index}"
                       placeholder="0.00" 
                       value="${row.amount ? Number(row.amount).toLocaleString('ru-RU', {minimumFractionDigits:2, maximumFractionDigits:2}) : ''}"
                       onchange="handleSplitAmountChange(${index})"
                       oninput="this.value=this.value.replace(/[^0-9.,]/g,'')"
                       style="width: 100%; padding: 8px; border: 1px solid #e2e8f0; border-radius: 6px;">
            </td>
            <td>
                <div style="position:relative;">
                    <input type="text"
                           id="splitCategoryInput_${index}"
                           placeholder="Статья"
                           value="${row.category || ''}"
                           oninput="splitRows[${index}].category = this.value; _filterSplitDropdown('cat', ${index}, true)"
                           onfocus="_filterSplitDropdown('cat', ${index}, true)"
                           onblur="setTimeout(() => _hideSplitDropdown('cat', ${index}), 250)"
                           autocomplete="off"
                           style="width: 100%; padding: 8px; border: 1px solid #e2e8f0; border-radius: 6px;">
                </div>
            </td>
            <td>
                <div style="position:relative;">
                    <input type="text"
                           id="splitProjectInput_${index}"
                           placeholder="Проект"
                           value="${row.project || ''}"
                           oninput="splitRows[${index}].project = this.value; _filterSplitDropdown('proj', ${index}, true)"
                           onfocus="_filterSplitDropdown('proj', ${index}, true)"
                           onblur="setTimeout(() => _hideSplitDropdown('proj', ${index}), 250)"
                           autocomplete="off"
                           style="width: 100%; padding: 8px; border: 1px solid #e2e8f0; border-radius: 6px;">
                </div>
            </td>
            <td>
                <select data-index="${index}"
                        onchange="splitRows[${index}].counterparty = this.value"
                        style="width: 100%; padding: 8px; border: 1px solid #e2e8f0; border-radius: 6px;">
                    <option value="">Не выбрано</option>
                    ${counterparties
                        .filter(cp => typeof cp === 'object' && cp.name)
                        .map(cp => `<option value="${cp.name}" ${row.counterparty === cp.name ? 'selected' : ''}>${cp.name}</option>`)
                        .join('')}
                </select>
            </td>
            <td>
                <input type="date" 
                       data-index="${index}"
                       value="${row.accrualDate || ''}"
                       onchange="splitRows[${index}].accrualDate = this.value"
                       style="width: 100%; padding: 8px; border: 1px solid #e2e8f0; border-radius: 6px;">
            </td>
            <td>
                ${splitRows.length > 1 ? `<button class="icon-btn" onclick="removeSplitRow(${index})" title="Удалить"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg></button>` : ''}
            </td>
        `;
        tbody.appendChild(tr);
    });

    // Настраиваем форматирование сумм
    document.querySelectorAll('.split-amount').forEach(input => {
        input.addEventListener('input', function() {
            let value = this.value.replace(/\s/g, '');
            const parts = value.split('.');
            const integerPart = parts[0].replace(/\B(?=(\d{3})+(?!\d))/g, ' ');
            this.value = parts[1] !== undefined ? integerPart + '.' + parts[1] : integerPart;
        });
    });
}

// ── Split dropdown helpers ────────────────────────────────────────────────────
function _filterSplitDropdown(type, index, forceShow) {
    const inpId = type === 'cat' ? `splitCategoryInput_${index}` : `splitProjectInput_${index}`;
    const input = document.getElementById(inpId);
    const dd    = document.getElementById('splitGlobalDd');
    if (!input || !dd) return;

    const query = (input.value || '').trim();
    let names;
    if (type === 'cat') {
        const txType = (window.splitTransactionData && window.splitTransactionData.type)
            || (splitTransactionId && transactions.find(t => t.id === splitTransactionId)?.type)
            || 'expense';
        // Показываем все категории данного типа; если не найдено — все вообще
        let catNames = categories.filter(c => c.type === txType).map(c => c.name);
        if (catNames.length === 0) catNames = categories.map(c => c.name);
        names = catNames;
    } else {
        names = projects.map(p => typeof p === 'string' ? p : p.name).filter(Boolean);
    }
    const filtered = query ? names.filter(n => _projectFuzzyMatch(n, query)) : names;
    if (filtered.length === 0) { dd.style.display = 'none'; return; }

    // Position dropdown below input using fixed coords
    const rect = input.getBoundingClientRect();
    dd.style.left  = rect.left + 'px';
    dd.style.top   = (rect.bottom + 2) + 'px';
    dd.style.width = rect.width + 'px';

    dd.innerHTML = filtered.map(n =>
        `<div onmousedown="event.preventDefault(); _selectSplitDropdown('${type}',${index},'${n.replace(/\\/g,'\\\\').replace(/'/g,"&#39;").replace(/"/g,'&quot;')}')"
              style="padding:9px 14px; cursor:pointer; font-size:13px; color:#1e293b; border-bottom:1px solid #f1f5f9;"
              onmouseover="this.style.background='#f0f9ff'"
              onmouseout="this.style.background='white'">${n}</div>`
    ).join('');
    dd.style.display = 'block';
    dd._currentType  = type;
    dd._currentIndex = index;
}

function _hideSplitDropdown(type, index) {
    const dd = document.getElementById('splitGlobalDd');
    if (dd && dd._currentType === type && dd._currentIndex === index) {
        dd.style.display = 'none';
    }
}

function _selectSplitDropdown(type, index, value) {
    const inpId = type === 'cat' ? `splitCategoryInput_${index}` : `splitProjectInput_${index}`;
    const input = document.getElementById(inpId);
    if (input) input.value = value;
    if (type === 'cat') splitRows[index].category = value;
    else                splitRows[index].project  = value;
    _hideSplitDropdown(type, index);
}

function handleSplitAmountChange(index) {
    const input = document.querySelector(`.split-amount[data-index="${index}"]`);
    // Убираем пробелы (разделители тысяч) и заменяем запятую на точку
    const raw = input.value.replace(/\s/g, '').replace(',', '.');
    const value = parseFloat(raw) || 0;
    splitRows[index].amount = value;
    
    // Получаем исходную сумму из транзакции или из данных новой операции
    const originalAmount = splitTransactionId ? 
        transactions.find(t => t.id === splitTransactionId)?.amount :
        window.splitTransactionData?.amount;
    
    if (originalAmount) {
        updateRemainingAmount(originalAmount);
    }
}

function updateRemainingAmount(originalAmount) {
    const total = splitRows.reduce((sum, row) => sum + (parseFloat(row.amount) || 0), 0);
    const remaining = originalAmount - total;
    
    const remainingEl = document.getElementById('splitRemainingAmount');
    remainingEl.textContent = formatCurrency(Math.abs(remaining));
    
    if (remaining < 0) {
        remainingEl.style.color = '#ef4444';
        remainingEl.textContent = '⚠️ Превышение на ' + formatCurrency(Math.abs(remaining));
    } else if (remaining === 0) {
        remainingEl.style.color = '#10b981';
    } else {
        remainingEl.style.color = '#ef4444';
    }
}

function addSplitRow() {
    // Берём проект из последней строки, если там выбран — иначе из исходной операции
    const lastRow = splitRows.length > 0 ? splitRows[splitRows.length - 1] : null;
    const lastProject = lastRow && lastRow.project ? lastRow.project : null;
    const sourceProject = lastProject
        || (splitTransactionId
            ? (transactions.find(t => t.id === splitTransactionId)?.project || '')
            : (window.splitTransactionData?.project || ''));
    const sourceCategory = lastRow && lastRow.category ? lastRow.category : '';
    // Контрагент: берём из предыдущей строки, или из родительской, или первый из справочника
    const lastCp = lastRow && lastRow.counterparty ? lastRow.counterparty : null;
    const sourceCp = lastCp
        || (splitTransactionId
            ? (transactions.find(t => t.id === splitTransactionId)?.counterparty || '')
            : (window.splitTransactionData?.counterparty || ''))
        || (counterparties.find(cp => typeof cp === 'object' && cp.name)?.name || '');
    // Берём дату начисления из последней строки (как проект и контрагент), иначе из родительской
    const lastAccrualDate = lastRow && lastRow.accrualDate ? lastRow.accrualDate : null;
    const _parentTx = splitTransactionId
        ? transactions.find(t => t.id === splitTransactionId)
        : window.splitTransactionData;
    const sourceAccrualDate = lastAccrualDate
        || (_parentTx ? (_parentTx.accrualDate || _parentTx.date || '') : '');

    splitRows.push({
        amount: '',
        category: sourceCategory,
        project: sourceProject,
        counterparty: sourceCp,
        accrualDate: sourceAccrualDate,
        description: ''
    });
    renderSplitRows();
}

function removeSplitRow(index) {
    if (splitRows.length <= 1) return;
    splitRows.splice(index, 1);
    renderSplitRows();
    
    // Получаем исходную сумму из транзакции или из данных новой операции
    const originalAmount = splitTransactionId ? 
        transactions.find(t => t.id === splitTransactionId)?.amount :
        window.splitTransactionData?.amount;
    
    if (originalAmount) {
        updateRemainingAmount(originalAmount);
    }
}

function deleteSplitTransaction() {
    if (!splitTransactionId) return;
    const parent = transactions.find(t => t.id == splitTransactionId);
    const childCount = parent && parent.splitChildren ? parent.splitChildren.length : 0;

    if (childCount <= 1) {
        // Одна часть — убираем разбитие, операция возвращается в исходный вид
        if (!confirm('Убрать разбитие? Операция вернётся в исходное состояние.')) return;
        if (parent) {
            // Удаляем дочерние записи
            if (parent.splitChildren && parent.splitChildren.length > 0) {
                const childIds = new Set(parent.splitChildren);
                transactions = transactions.filter(t => !childIds.has(t.id));
            }
            // Восстанавливаем родительскую операцию как обычную
            delete parent.isSplit;
            delete parent.splitChildren;
        }
        saveLocalData();
        closeModal('splitTransactionModal');
        renderTransactions();
        renderDashboard();
        showAlert('Разбитие убрано, операция восстановлена', 'success');
    } else {
        // Несколько частей — удаляем всё
        if (!confirm('Удалить операцию полностью? Все ' + childCount + ' части разбивки будут удалены.')) return;
        if (parent && parent.splitChildren) {
            const childIds = new Set(parent.splitChildren);
            transactions = transactions.filter(t => !childIds.has(t.id));
        }
        transactions = transactions.filter(t => t.id != splitTransactionId);
        saveLocalData();
        closeModal('splitTransactionModal');
        renderTransactions();
        renderDashboard();
        showAlert('Операция удалена', 'success');
    }
}

function saveSplitTransaction() {
    // Для новой операции используем данные из window.splitTransactionData
    const transaction = splitTransactionId ? 
        transactions.find(t => t.id === splitTransactionId) : 
        window.splitTransactionData;
    
    if (!transaction) return;
    
    // Проверяем что все суммы заполнены
    const hasEmptyAmounts = splitRows.some(row => !row.amount || parseFloat(row.amount) <= 0);
    if (hasEmptyAmounts) {
        showAlert('Заполните все суммы', 'error');
        return;
    }
    
    // Проверяем что все категории заполнены
    const hasEmptyCategories = splitRows.some(row => !row.category);
    if (hasEmptyCategories) {
        showAlert('Заполните все статьи', 'error');
        return;
    }
    
    // Проверяем что сумма совпадает
    const total = splitRows.reduce((sum, row) => sum + parseFloat(row.amount), 0);
    if (Math.abs(total - transaction.amount) > 0.01) {
        showAlert('Сумма разбитых операций должна равняться исходной сумме', 'error');
        return;
    }
    
    // Если редактируем существующую - НЕ удаляем её, а помечаем как родительскую
    let parentTransaction = null;
    if (splitTransactionId) {
        parentTransaction = transactions.find(t => t.id === splitTransactionId);
        if (parentTransaction) {
            // Удаляем старые дочерние транзакции перед перезаписью
            if (parentTransaction.splitChildren && parentTransaction.splitChildren.length > 0) {
                const oldChildIds = new Set(parentTransaction.splitChildren);
                transactions = transactions.filter(function(t) { return !oldChildIds.has(t.id); });
            }
            parentTransaction.isSplit = true;
            parentTransaction.splitChildren = [];
        }
    } else {
        // Для новой операции создаем родительскую транзакцию
        const parentId = Date.now();
        parentTransaction = {
            id: parentId,
            date: transaction.date,
            accrualDate: transaction.accrualDate || transaction.date,
            type: transaction.type,
            amount: transaction.amount,
            currency: transaction.currency,
            description: transaction.description,
            counterparty: transaction.counterparty,
            account: transaction.account,
            isPlanned: transaction.isPlanned || false,
            isSplit: true, // Помечаем как разбитую
            splitChildren: []
        };
        transactions.push(parentTransaction);
    }
    
    // Автодобавление новых категорий и проектов из строк разбивки
    const txType = transaction.type;
    splitRows.forEach(row => {
        if (row.category && !categories.find(c => c.name === row.category && c.type === txType)) {
            categories.push({
                name: row.category,
                type: txType,
                group: txType === 'income' ? 'Прочие доходы' : 'Прочие расходы'
            });
        }
        if (row.project && !projects.find(p => (typeof p === 'string' ? p : p.name) === row.project)) {
            projects.push(row.project);
        }
    });

    // Создаем дочерние транзакции
    let imported_children = 0;
    splitRows.forEach(row => {
        const childId = Date.now() * 1000 + imported_children++;
        const newTransaction = {
            id: childId,
            parentId: parentTransaction.id, // Связываем с родителем
            date: transaction.date,
            accrualDate: row.accrualDate || transaction.accrualDate || transaction.date,
            type: transaction.type,
            amount: parseFloat(row.amount),
            currency: transaction.currency,
            description: row.description || transaction.description,
            category: row.category,
            project: row.project || transaction.project,
            counterparty: row.counterparty || transaction.counterparty,
            account: transaction.account,
            isPlanned: transaction.isPlanned || false
        };
        transactions.push(newTransaction);
        parentTransaction.splitChildren.push(childId);
    });
    
    // Сохраняем и обновляем
    saveLocalData();
    renderTransactions();
    renderDashboard();
    closeModal('splitTransactionModal');
    
    // Если разбиение было из новой операции, также закрываем окно транзакции
    if (splitFromNewTransaction) {
        closeModal('transactionModal');
    }
    
    showAlert('Операция успешно разбита', 'success');
}

// ============================================
// УПРАВЛЕНИЕ ПРАВАМИ ДОСТУПА
// ============================================

// Отображение списка пользователей
function renderUsersList() {
    const container = document.getElementById('usersList');
    if (!container) return;
    
    if (users.length === 0) {
        container.innerHTML = '<div style="color: #94a3b8; padding: 20px; text-align: center;">Нет пользователей. Добавьте первого пользователя.</div>';
        return;
    }
    
    container.innerHTML = users.map(user => {
        const roleLabel = user.role === 'admin' ? '👑 Администратор' : '🔒 Ограниченный';
        const roleColor = user.role === 'admin' ? '#10b981' : '#f59e0b';
        
        let permissionsText = '';
        if (user.role === 'limited') {
            const perms = [];
            if (user.permissions.reports) perms.push('Отчеты');
            if (user.permissions.projects.length > 0) perms.push(`Проекты (${user.permissions.projects.length})`);
            if (user.permissions.accounts.length > 0) perms.push(`Счета (${user.permissions.accounts.length})`);
            if (user.permissions.counterparties.length > 0) perms.push(`Контрагенты (${user.permissions.counterparties.length})`);
            permissionsText = perms.length > 0 ? perms.join(', ') : 'Нет доступа';
        }
        
        // Ссылка на пользователя CRM
        let crmLink = '';
        if (user.bitrix24UserId && typeof BX24 !== 'undefined') {
            crmLink = `<a href="#" onclick="openBitrix24User(${user.bitrix24UserId}); return false;" 
                         style="color: #667eea; text-decoration: none; font-size: 12px; margin-left: 8px;"
                         title="Открыть профиль в Bitrix24">👤 CRM</a>`;
        }
        
        return `
            <div style="display: flex; justify-content: space-between; align-items: center; padding: 12px 16px; background: white; border: 1px solid #e2e8f0; border-radius: 8px; margin-bottom: 8px; transition: all 0.2s;">
                <div>
                    <div style="font-weight: 600; margin-bottom: 5px;">${user.name}${crmLink}</div>
                    <div style="font-size: 13px; color: #64748b;">
                        <span style="color: ${roleColor}; font-weight: 500;">${roleLabel}</span>
                        ${user.bitrix24UserId ? ` • ID: ${user.bitrix24UserId}` : ''}
                    </div>
                    ${user.role === 'limited' && permissionsText ? `<div style="font-size: 12px; color: #94a3b8; margin-top: 4px;">${permissionsText}</div>` : ''}
                </div>
                <div style="display: flex; gap: 8px;">
                    <button onclick="editUser(${user.id})" class="btn-icon-edit" title="Редактировать">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
                            <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>
                        </svg>
                    </button>
                    <button onclick="deleteUser(${user.id})" class="btn-icon-delete" title="Удалить">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <polyline points="3 6 5 6 21 6"></polyline>
                            <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path>
                        </svg>
                    </button>
                </div>
            </div>
        `;
    }).join('');
}

// Открыть модальное окно добавления пользователя
function openAddUser() {
    document.getElementById('userModalTitle').textContent = 'Добавить пользователя';
    document.getElementById('userName').value = '';
    document.getElementById('userBitrix24').value = '';
    document.querySelector('input[name="userRole"][value="admin"]').checked = true;
    document.getElementById('accessReports').checked = false;
    document.getElementById('userEditId').value = '';
    
    togglePermissions();
    loadBitrix24Users();
    renderPermissionsLists();
    
    openModal('userModal');
}

// Редактировать пользователя
function editUser(id) {
    const user = users.find(u => u.id === id);
    if (!user) return;
    
    document.getElementById('userModalTitle').textContent = 'Редактировать пользователя';
    document.getElementById('userName').value = user.name;
    document.querySelector(`input[name="userRole"][value="${user.role}"]`).checked = true;
    document.getElementById('userEditId').value = id;
    
    if (user.role === 'limited') {
        document.getElementById('accessReports').checked = user.permissions.reports || false;
    }
    
    togglePermissions();
    renderPermissionsLists(user);
    
    // Загружаем список пользователей Bitrix24 и после загрузки устанавливаем значение
    loadBitrix24Users(() => {
        // Устанавливаем выбранного пользователя после загрузки списка
        document.getElementById('userBitrix24').value = user.bitrix24UserId || '';
        selectBitrix24User(); // Показываем ссылку и обновляем ФИО
    });
    
    openModal('userModal');
}

// Переключение отображения секции прав
function togglePermissions() {
    const role = document.querySelector('input[name="userRole"]:checked').value;
    const section = document.getElementById('permissionsSection');
    section.style.display = role === 'limited' ? 'block' : 'none';
}

// Загрузка списка пользователей Bitrix24
function loadBitrix24Users(callback) {
    const select = document.getElementById('userBitrix24');
    select.innerHTML = '<option value="">Выберите пользователя</option>';
    
    if (typeof BX24 === 'undefined' || !BX24.callMethod) {
        select.innerHTML += '<option value="" disabled>Bitrix24 недоступен</option>';
        if (callback) callback();
        return;
    }
    
    // Загружаем только активных пользователей (ACTIVE = true)
    BX24.callMethod('user.get', { ACTIVE: true }, function(result) {
        if (result.error()) {
            console.error('Ошибка загрузки пользователей:', result.error());
            if (callback) callback();
            return;
        }
        
        const bitrix24Users = result.data();
        bitrix24Users.forEach(user => {
            // Дополнительная проверка на активность (на всякий случай)
            if (user.ACTIVE === true || user.ACTIVE === 'Y') {
                const option = document.createElement('option');
                option.value = user.ID;
                option.textContent = `${user.NAME} ${user.LAST_NAME} (${user.EMAIL || user.ID})`;
                // Сохраняем полное имя в data-атрибуте
                option.setAttribute('data-fullname', `${user.NAME} ${user.LAST_NAME}`);
                select.appendChild(option);
            }
        });
        
        // Вызываем callback после загрузки
        if (callback) callback();
    });
}

// Выбор пользователя Bitrix24
function selectBitrix24User() {
    const select = document.getElementById('userBitrix24');
    const nameInput = document.getElementById('userName');
    const crmLink = document.getElementById('userCrmLink');
    
    // Показываем/скрываем ссылку на профиль
    if (crmLink) {
        crmLink.style.display = select.value ? 'block' : 'none';
    }
    
    if (select.value) {
        const selectedOption = select.options[select.selectedIndex];
        const fullName = selectedOption.getAttribute('data-fullname');
        
        // Всегда обновляем ФИО из CRM при выборе пользователя
        if (fullName) {
            nameInput.value = fullName;
        }
    }
}

// Отображение списков прав доступа
function renderPermissionsLists(user = null) {
    // Проекты
    const projectsContainer = document.getElementById('projectsPermissions');
    if (projects.length === 0) {
        projectsContainer.innerHTML = '<div style="color: #94a3b8; padding: 10px;">Нет проектов</div>';
    } else {
        projectsContainer.innerHTML = projects.map(project => {
            const isChecked = user && user.permissions.projects.includes(project) ? 'checked' : '';
            return `
                <label style="display: flex; align-items: center; padding: 8px; cursor: pointer; border-radius: 4px;" 
                       onmouseover="this.style.background='#f1f5f9'" 
                       onmouseout="this.style.background='transparent'">
                    <input type="checkbox" value="${project}" ${isChecked} style="margin-right: 8px;">
                    <span>${project}</span>
                </label>
            `;
        }).join('');
    }
    
    // Счета
    const accountsContainer = document.getElementById('accountsPermissions');
    if (accounts.length === 0) {
        accountsContainer.innerHTML = '<div style="color: #94a3b8; padding: 10px;">Нет счетов</div>';
    } else {
        accountsContainer.innerHTML = accounts.map(account => {
            const accountName = typeof account === 'string' ? account : account.name;
            const isChecked = user && user.permissions.accounts.includes(accountName) ? 'checked' : '';
            return `
                <label style="display: flex; align-items: center; padding: 8px; cursor: pointer; border-radius: 4px;" 
                       onmouseover="this.style.background='#f1f5f9'" 
                       onmouseout="this.style.background='transparent'">
                    <input type="checkbox" value="${accountName}" ${isChecked} style="margin-right: 8px;">
                    <span>${accountName}</span>
                </label>
            `;
        }).join('');
    }
    
    // Контрагенты
    const counterpartiesContainer = document.getElementById('counterpartiesPermissions');
    if (counterparties.length === 0) {
        counterpartiesContainer.innerHTML = '<div style="color: #94a3b8; padding: 10px;">Нет контрагентов</div>';
    } else {
        counterpartiesContainer.innerHTML = counterparties.map(cp => {
            const cpName = typeof cp === 'string' ? cp : cp.name;
            const isChecked = user && user.permissions.counterparties.includes(cpName) ? 'checked' : '';
            return `
                <label style="display: flex; align-items: center; padding: 8px; cursor: pointer; border-radius: 4px;" 
                       onmouseover="this.style.background='#f1f5f9'" 
                       onmouseout="this.style.background='transparent'">
                    <input type="checkbox" value="${cpName}" ${isChecked} style="margin-right: 8px;">
                    <span>${cpName}</span>
                </label>
            `;
        }).join('');
    }
}

// Сохранение пользователя
function saveUser() {
    const name = document.getElementById('userName').value.trim();
    const bitrix24UserId = document.getElementById('userBitrix24').value;
    const role = document.querySelector('input[name="userRole"]:checked').value;
    const editId = document.getElementById('userEditId').value;
    
    if (!name) {
        showAlert('Укажите ФИО пользователя', 'error');
        return;
    }
    
    // Получаем данные из выбранного пользователя CRM
    let bitrix24Name = null;
    let bitrix24Email = null;
    if (bitrix24UserId) {
        const select = document.getElementById('userBitrix24');
        const selectedOption = select.options[select.selectedIndex];
        if (selectedOption && selectedOption.value) {
            bitrix24Name = selectedOption.textContent.split('(')[0].trim();
            const emailMatch = selectedOption.textContent.match(/\(([^)]+)\)/);
            bitrix24Email = emailMatch ? emailMatch[1] : null;
        }
    }
    
    const userData = {
        id: editId ? parseInt(editId) : Date.now(),
        name: name,
        bitrix24UserId: bitrix24UserId || null,
        bitrix24Name: bitrix24Name, // Сохраняем ФИО из CRM
        bitrix24Email: bitrix24Email, // Сохраняем email из CRM
        role: role,
        permissions: {
            reports: false,
            projects: [],
            accounts: [],
            counterparties: []
        }
    };
    
    if (role === 'limited') {
        userData.permissions.reports = document.getElementById('accessReports').checked;
        
        // Собираем выбранные проекты
        document.querySelectorAll('#projectsPermissions input[type="checkbox"]:checked').forEach(cb => {
            userData.permissions.projects.push(cb.value);
        });
        
        // Собираем выбранные счета
        document.querySelectorAll('#accountsPermissions input[type="checkbox"]:checked').forEach(cb => {
            userData.permissions.accounts.push(cb.value);
        });
        
        // Собираем выбранных контрагентов
        document.querySelectorAll('#counterpartiesPermissions input[type="checkbox"]:checked').forEach(cb => {
            userData.permissions.counterparties.push(cb.value);
        });
    }
    
    if (editId) {
        const index = users.findIndex(u => u.id === parseInt(editId));
        if (index !== -1) {
            users[index] = userData;
            showAlert('Пользователь обновлен', 'success');
        }
    } else {
        users.push(userData);
        showAlert('Пользователь добавлен', 'success');
    }
    
    saveLocalData();
    renderUsersList();
    closeModal('userModal');
}

// Удаление пользователя
function deleteUser(id) {
    if (!confirm('Удалить пользователя?')) return;
    
    users = users.filter(u => u.id !== id);
    saveLocalData();
    renderUsersList();
    showAlert('Пользователь удален', 'success');
}

// Получение текущего пользователя
function getCurrentUser() {
    if (!currentUserId) return null;
    return users.find(u => u.bitrix24UserId == currentUserId);
}

// Проверка прав доступа
function hasAccess(resource, value) {
    const user = getCurrentUser();
    
    // Если пользователь не найден в списке или является администратором - полный доступ
    if (!user || user.role === 'admin') {
        return true;
    }
    
    // Для ограниченных пользователей проверяем права
    switch(resource) {
        case 'reports':
            return user.permissions.reports;
        case 'project':
            return user.permissions.projects.length === 0 || user.permissions.projects.includes(value);
        case 'account':
            return user.permissions.accounts.length === 0 || user.permissions.accounts.includes(value);
        case 'counterparty':
            return user.permissions.counterparties.length === 0 || user.permissions.counterparties.includes(value);
        default:
            return true;
    }
}

// Фильтрация транзакций по правам доступа
function filterTransactionsByPermissions(filteredTransactions) {
    // Если в системе НЕТ настроенных пользователей - доступ для всех
    if (!users || users.length === 0) {
        return filteredTransactions;
    }
    
    const user = getCurrentUser();
    
    // Если пользователь не найден среди настроенных - НЕТ доступа
    if (!user) {
        return [];
    }
    
    // Если пользователь является администратором - возвращаем все
    if (user.role === 'admin') {
        return filteredTransactions;
    }
    
    // Фильтруем транзакции по правам доступа ограниченного пользователя
    
    return filteredTransactions.filter(t => {
        // Проверяем доступ к проекту
        if (user.permissions.projects.length > 0) {
            if (!t.project || !user.permissions.projects.includes(t.project)) {
                return false;
            }
        }
        
        // Проверяем доступ к счету
        if (user.permissions.accounts.length > 0) {
            const account = t.account || 'Основной счет';
            if (!user.permissions.accounts.includes(account)) {
                return false;
            }
        }
        
        // Проверяем доступ к контрагенту
        if (user.permissions.counterparties.length > 0) {
            if (!t.counterparty || !user.permissions.counterparties.includes(t.counterparty)) {
                return false;
            }
        }
        
        return true;
    });
}

// Инициализация текущего пользователя при загрузке
function initCurrentUser() {
    if (typeof BX24 === 'undefined' || !BX24.callMethod) {
        return;
    }
    
    BX24.callMethod('user.current', {}, function(result) {
        if (result.error()) {
            console.error('Ошибка получения текущего пользователя:', result.error());
            return;
        }
        
        const userData = result.data();
        currentUserId = userData.ID;
        
        // Проверяем права доступа к приложению
        checkUserAccess();
        
        // Применяем права доступа к интерфейсу
        applyPermissionsToUI();
    });
}

// Проверка доступа пользователя к приложению
function checkUserAccess() {
    // Если в системе НЕТ настроенных пользователей - доступ для всех
    if (!users || users.length === 0) {
        return; // Доступ разрешен
    }
    
    // Ищем пользователя в списке
    const user = users.find(u => u.bitrix24UserId == currentUserId);
    
    // Если пользователь НЕ найден - БЛОКИРУЕМ доступ
    if (!user) {
        console.error('⛔ ДОСТУП ЗАПРЕЩЕН: Пользователь ID', currentUserId, 'не найден в списке разрешенных');
        blockAccess();
        return;
    }
    
}

// Блокировка доступа к приложению
function blockAccess() {
    // Скрываем весь контент
    const container = document.querySelector('.container');
    if (container) {
        container.style.display = 'none';
    }
    
    // Скрываем индикатор загрузки
    const loadingOverlay = document.getElementById('loadingOverlay');
    if (loadingOverlay) {
        loadingOverlay.style.display = 'none';
    }
    
    // Создаем и показываем экран блокировки
    const blockScreen = document.createElement('div');
    blockScreen.id = 'accessDeniedScreen';
    blockScreen.style.cssText = `
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        display: flex;
        align-items: center;
        justify-content: center;
        z-index: 10001;
    `;
    
    blockScreen.innerHTML = `
        <div style="
            text-align: center;
            background: white;
            padding: 60px 80px;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            max-width: 500px;
        ">
            <div style="font-size: 80px; margin-bottom: 20px;">🔒</div>
            <h1 style="
                font-size: 28px;
                color: #1a202c;
                margin: 0 0 15px 0;
                font-weight: 700;
            ">Доступ запрещен</h1>
            <p style="
                font-size: 16px;
                color: #4a5568;
                line-height: 1.6;
                margin: 0 0 30px 0;
            ">
                У вас нет прав для использования этого приложения.<br>
                Обратитесь к администратору для получения доступа.
            </p>
            <div style="
                background: #f7fafc;
                border-left: 4px solid #667eea;
                padding: 15px 20px;
                border-radius: 8px;
                text-align: left;
            ">
                <div style="
                    font-size: 13px;
                    color: #718096;
                    margin-bottom: 8px;
                    font-weight: 600;
                ">Ваш ID пользователя:</div>
                <div style="
                    font-family: 'Courier New', monospace;
                    font-size: 18px;
                    color: #2d3748;
                    font-weight: 700;
                ">${currentUserId || 'Неизвестен'}</div>
            </div>
            <p style="
                font-size: 13px;
                color: #a0aec0;
                margin: 20px 0 0 0;
            ">
                Сообщите этот ID администратору для добавления в систему
            </p>
        </div>
    `;
    
    document.body.appendChild(blockScreen);
}

// Применение прав доступа к UI
function applyPermissionsToUI() {
    const user = getCurrentUser();
    
    if (!user || user.role === 'admin') {
        // Администратор видит все
        return;
    }
    
    // Ограниченный пользователь
    
    // Скрываем вкладку отчетов если нет доступа
    if (!user.permissions.reports) {
        const reportsTab = document.querySelector('[data-tab="reports"]');
        if (reportsTab) {
            reportsTab.style.display = 'none';
        }
    }
    
    // Скрываем вкладку настроек
    const settingsTab = document.querySelector('[data-tab="settings"]');
    if (settingsTab) {
        settingsTab.style.display = 'none';
    }
}


// ============================================
// ИМПОРТ ДАННЫХ ИЗ EXCEL
// ============================================

// Функция импорта данных из Excel
async function importFromExcel(file) {
    try {
        showAlert('Загрузка файла...', 'info');
        
        const data = await file.arrayBuffer();
        // Используем cellDates: true для автоматического парсинга дат
        const workbook = XLSX.read(data, { type: 'array', cellDates: true });
        const sheetName = workbook.SheetNames[0];
        const worksheet = workbook.Sheets[sheetName];
        
        // Получаем данные
        const jsonData = XLSX.utils.sheet_to_json(worksheet);
        
        if (jsonData.length === 0) {
            showAlert('Файл пустой или имеет неверный формат', 'error');
            return;
        }
        
        // Бекап перед импортом
        _doBackup('pre-import');

        let imported = 0;
        const _importedTxIds = new Set();
        const stats = {
            transactions: 0,
            categories: new Set(),
            projects: new Set(),
            counterparties: new Set(),
            accounts: new Set(),
            legalEntities: new Set()
        };
        
        jsonData.forEach(row => {
            try {
                // Определяем тип операции по сумме
                const amount = Math.abs(parseFloat(row['Сумма']) || 0);
                const type = (parseFloat(row['Сумма']) || 0) > 0 ? 'income' : 'expense';
                
                // Функция безопасного форматирования даты
                const formatDate = (d) => {
                    if (!d) return null;
                    
                    if (d instanceof Date) {
                        // Используем локальные методы (getFullYear, getMonth, getDate)
                        // чтобы избежать проблем с timezone
                        const year = d.getFullYear();
                        const month = String(d.getMonth() + 1).padStart(2, '0');
                        const day = String(d.getDate()).padStart(2, '0');
                        return `${year}-${month}-${day}`;
                    }
                    
                    if (typeof d === 'string') {
                        // Если строка в формате ДД.ММ.ГГГГ
                        if (d.includes('.')) {
                            const parts = d.split('.');
                            if (parts.length === 3) {
                                return `${parts[2]}-${parts[1].padStart(2, '0')}-${parts[0].padStart(2, '0')}`;
                            }
                        }
                        // Иначе просто берем дату без времени
                        return d.split('T')[0];
                    }
                    
                    return null;
                };
                
                // Обработка даты — храним в формате YYYY-MM-DD для корректной фильтрации
                const _toIsoDate = function(raw) {
                    if (!raw) return null;
                    const d = new Date(raw);
                    if (!d || isNaN(d.getTime())) return null;
                    const y = d.getFullYear();
                    const m = String(d.getMonth()+1).padStart(2,'0');
                    const dd = String(d.getDate()).padStart(2,'0');
                    return y + '-' + m + '-' + dd;
                };
                let date = _toIsoDate(row['Дата']);
                
                // Обработка даты начисления
                let accrualDate = _toIsoDate(row['Дата начисления']) || date;
                
                // Проверка что даты валидны
                if (!date || date === 'Invalid Date' || date === 'null-null-null') {
                    return;
                }
                
                // Извлекаем данные
                const category = row['Статья'] || '';
                const categoryGroup = row['Группа статей'] || '';
                const project = row['Проект'] || '';
                const counterparty = row['Контрагент'] || '';
                const account = row['Банковский счет'] || 'Основной счет';
                const legalEntity = row['Юридическое лицо'] || '';
                const description = row['Назначение платежа'] || '';
                const inn = row['ИНН контрагента'] ? String(row['ИНН контрагента']) : '';
                const kpp = row['КПП контрагента'] ? String(row['КПП контрагента']) : '';
                
                // Добавляем категорию если её нет
                if (category && !categories.find(c => c.name === category)) {
                    categories.push({
                        name: category,
                        type: type,
                        group: categoryGroup || 'Основная'
                    });
                    stats.categories.add(category);
                }
                
                // Добавляем проект если его нет
                if (project && !projects.includes(project)) {
                    projects.push(project);
                    stats.projects.add(project);
                }
                
                // Добавляем контрагента если его нет
                if (counterparty) {
                    const existingCounterparty = counterparties.find(c => 
                        (typeof c === 'string' ? c : c.name) === counterparty
                    );
                    
                    if (!existingCounterparty) {
                        counterparties.push({
                            name: counterparty,
                            inn: inn,
                            kpp: kpp
                        });
                        stats.counterparties.add(counterparty);
                    }
                }
                
                // Добавляем счет если его нет
                if (account) {
                    const existingAccount = accounts.find(a => 
                        (typeof a === 'string' ? a : a.name) === account
                    );
                    
                    if (!existingAccount) {
                        accounts.push({
                            name: account,
                            currency: row['Валюта банк. счета'] || 'RUB',
                            initialBalance: 0,
                            legalEntity: legalEntity // Юридическое лицо
                        });
                        stats.accounts.add(account);
                        if (legalEntity) stats.legalEntities.add(legalEntity);
                    }
                }
                
                // Создаем транзакцию
                const transaction = {
                    id: Date.now() + imported,
                    date: date,
                    accrualDate: accrualDate,
                    amount: amount,
                    currency: row['Валюта банк. счета'] || 'RUB',
                    type: type,
                    category: category,
                    project: project,
                    counterparty: counterparty,
                    account: account,
                    description: description,
                    isPlanned: false
                };
                
                // Логируем первую транзакцию для отладки
                if (imported === 0) {
                }
                
                // Пробуем найти плановую операцию-двойник
                const matchedPlanIdx = findMatchingPlanned(transaction);
                if (matchedPlanIdx !== -1) {
                    applyFactToPlanned(matchedPlanIdx, transaction);
                    stats.transactions++;
                    imported++;
                    stats.matchedPlanned = (stats.matchedPlanned || 0) + 1;
                } else {
                    transaction.isNew = true; // помечаем как новую при импорте
                    applyAutomationRulesToTransaction(transaction, true); // skipAIRules при импорте
                    transactions.push(transaction);
                    _importedTxIds.add(transaction.id);
                    stats.transactions++;
                    imported++;
                }
                
            } catch (error) {
                console.error('Ошибка обработки строки:', row, error);
            }
        });
        
        // Сохраняем данные
        migrateDates();
        saveLocalData();
        
        // Обновляем интерфейс
        renderDashboard();
        renderTransactions();
        updateFilters();
        renderCategoriesLists();
        renderProjectsList();
        renderCounterpartiesList();
        renderAccountsList();
        
        // Показываем статистику
        const matchedMsg = stats.matchedPlanned ? `\nСопоставлено с плановыми: ${stats.matchedPlanned} ✅` : '';
        const message = `Импортировано успешно!
Операций: ${stats.transactions}${matchedMsg}
Статей: ${stats.categories.size}
Проектов: ${stats.projects.size}
Контрагентов: ${stats.counterparties.size}
Счетов: ${stats.accounts.size}
Юр. лиц: ${stats.legalEntities.size}`;
        
        showAlert(message, 'success');

        // ИИ-категоризация только вручную — сохраняем ID для кнопки
        if (_importedTxIds && _importedTxIds.size > 0) {
            window._lastImportedTxIds = _importedTxIds;
            localStorage.removeItem('isDemoData');
            }
        
    } catch (error) {
        console.error('Ошибка импорта:', error);
        showAlert('Ошибка импорта файла: ' + error.message, 'error');
    }
}

// Обработчик загрузки файла
function handleImportFile(event) {
    const file = event.target.files[0];
    if (!file) return;
    
    if (!file.name.endsWith('.xlsx') && !file.name.endsWith('.xls')) {
        showAlert('Поддерживаются только файлы Excel (.xlsx, .xls)', 'error');
        return;
    }
    
    // Определяем источник импорта
    const importSource = document.getElementById('importSource') ? 
        document.getElementById('importSource').value : 'template';
    
    
    if (importSource === 'modulbank') {
        importFromModulbank(file);
    } else if (importSource === 'tochka') {
        importFromTochka(file);
    } else if (importSource === 'sber') {
        importFromSber(file);
    } else {
        importFromExcel(file);
    }
    
    // Очищаем input для возможности загрузки того же файла повторно
    event.target.value = '';
}

// Скачивание шаблона
function downloadTemplate() {
    // Создаем ссылку на скачивание шаблона
    const link = document.createElement('a');
    link.href = 'data:application/vnd.openxmlformats-officedocument.spreadsheetml.sheet;base64,UEsDBBQAAAAIABIAHVkAAAAAAAAAAAAAAAAXAAAAeGwvd3JpdGVyL3RhYmxlMS54bWw=';
    link.download = 'finance_import_template.xlsx';
    
    showAlert('Функция в разработке. Используйте пример файла из инструкции.', 'info');
}


// Открыть профиль пользователя в Bitrix24
function openBitrix24User(userId) {
    if (typeof BX24 === 'undefined' || !BX24.placement) {
        window.open(`/company/personal/user/${userId}/`, '_blank');
        return;
    }
    
    BX24.placement.call('USER_PROFILE', {
        USER_ID: userId
    });
}


// ============================================
// ДЕМО-ДАННЫЕ
// ============================================

function createDemoData() {
    
    // Демо категории
    categories = [
        { name: 'Продажи товаров', type: 'income', group: 'Выручка' },
        { name: 'Услуги', type: 'income', group: 'Выручка' },
        { name: 'Партнерские выплаты', type: 'income', group: 'Прочие доходы' },
        { name: 'Зарплата', type: 'expense', group: 'Зарплатные расходы' },
        { name: 'Налоги', type: 'expense', group: 'Зарплатные расходы' },
        { name: 'Аренда офиса', type: 'expense', group: 'Операционные расходы' },
        { name: 'Маркетинг', type: 'expense', group: 'Операционные расходы' },
        { name: 'Программное обеспечение', type: 'expense', group: 'Операционные расходы' },
        { name: 'Хозтовары', type: 'expense', group: 'Операционные расходы' },
        { name: 'Закупка товаров', type: 'expense', group: 'Себестоимость' }
    ];
    
    // Демо проекты
    projects = [
        'Проект "Альфа"',
        'Проект "Бета"',
        'Внутренние нужды',
        'Маркетинг',
        'Общие расходы'
    ];
    
    // Демо контрагенты
    counterparties = [
        { name: 'ООО "Клиент А"', inn: '7701234567', kpp: '770101001' },
        { name: 'ИП Петров И.И.', inn: '772345678901', kpp: '' },
        { name: 'ООО "Поставщик 1"', inn: '7702345678', kpp: '770201001' },
        { name: 'ООО "Арендодатель"', inn: '7703456789', kpp: '770301001' },
        { name: 'Google Ads', inn: '', kpp: '' },
        { name: 'Яндекс.Директ', inn: '7736207543', kpp: '773601001' },
        { name: 'Иванов С.С. (сотрудник)', inn: '', kpp: '' },
        { name: 'Петрова М.А. (сотрудник)', inn: '', kpp: '' }
    ];
    
    // Демо счета
    accounts = [
        {
            name: 'Расчетный счет (ООО)',
            currency: 'RUB',
            initialBalance: 500000,
            legalEntity: 'ООО "Компания"',
            bank: 'Сбербанк',
            bic: '044525225',
            corrAccount: '30101810400000000225',
            accountNumber: '40702810638000123456'
        },
        {
            name: 'Расчетный счет (ИП)',
            currency: 'RUB',
            initialBalance: 150000,
            legalEntity: 'ИП Сидоров П.П.',
            bank: 'Альфа-Банк',
            bic: '044525593',
            corrAccount: '30101810200000000593',
            accountNumber: '40802810900000654321'
        },
        {
            name: 'Касса',
            currency: 'RUB',
            initialBalance: 50000,
            legalEntity: 'ООО "Компания"',
            bank: '',
            bic: '',
            corrAccount: '',
            accountNumber: ''
        }
    ];
    
    // Демо транзакции (последние 2 месяца)
    const today = new Date();
    transactions = [];
    let idCounter = Date.now();
    
    // Генерируем операции за последние 60 дней
    for (let i = 60; i >= 0; i--) {
        const date = new Date(today);
        date.setDate(date.getDate() - i);
        const dateStr = date.toISOString().split('T')[0];
        
        // Доходы (2-3 раза в неделю)
        if (i % 3 === 0) {
            transactions.push({
                id: idCounter++,
                date: dateStr,
                accrualDate: dateStr,
                amount: Math.floor(Math.random() * 100000) + 50000,
                currency: 'RUB',
                type: 'income',
                category: Math.random() > 0.5 ? 'Продажи товаров' : 'Услуги',
                project: i % 2 === 0 ? 'Проект "Альфа"' : 'Проект "Бета"',
                counterparty: i % 2 === 0 ? 'ООО "Клиент А"' : 'ИП Петров И.И.',
                account: i % 2 === 0 ? 'Расчетный счет (ООО)' : 'Расчетный счет (ИП)',
                description: `Оплата по договору №${Math.floor(Math.random() * 1000)}`,
                isPlanned: false
            });
        }
        
        // Расходы (почти каждый день)
        if (i % 2 === 0) {
            const expenseCategories = ['Аренда офиса', 'Маркетинг', 'Программное обеспечение', 'Хозтовары', 'Закупка товаров'];
            const expenseCounterparties = ['ООО "Поставщик 1"', 'ООО "Арендодатель"', 'Google Ads', 'Яндекс.Директ'];
            
            transactions.push({
                id: idCounter++,
                date: dateStr,
                accrualDate: dateStr,
                amount: Math.floor(Math.random() * 30000) + 5000,
                currency: 'RUB',
                type: 'expense',
                category: expenseCategories[Math.floor(Math.random() * expenseCategories.length)],
                project: Math.random() > 0.7 ? 'Маркетинг' : 'Общие расходы',
                counterparty: expenseCounterparties[Math.floor(Math.random() * expenseCounterparties.length)],
                account: Math.random() > 0.3 ? 'Расчетный счет (ООО)' : 'Касса',
                description: `Оплата ${Math.floor(Math.random() * 12) + 1} месяца`,
                isPlanned: false
            });
        }
        
        // Зарплата (1-го и 15-го числа)
        if (date.getDate() === 1 || date.getDate() === 15) {
            transactions.push({
                id: idCounter++,
                date: dateStr,
                accrualDate: dateStr,
                amount: 120000,
                currency: 'RUB',
                type: 'expense',
                category: 'Зарплата',
                project: 'Общие расходы',
                counterparty: date.getDate() === 1 ? 'Иванов С.С. (сотрудник)' : 'Петрова М.А. (сотрудник)',
                account: 'Расчетный счет (ООО)',
                description: 'Заработная плата',
                isPlanned: false
            });
        }
    }
    
    // Добавляем несколько плановых операций на будущее
    for (let i = 1; i <= 10; i++) {
        const futureDate = new Date(today);
        futureDate.setDate(futureDate.getDate() + i * 3);
        const dateStr = futureDate.toISOString().split('T')[0];
        
        transactions.push({
            id: idCounter++,
            date: dateStr,
            accrualDate: dateStr,
            amount: Math.floor(Math.random() * 50000) + 30000,
            currency: 'RUB',
            type: 'income',
            category: 'Продажи товаров',
            project: 'Проект "Альфа"',
            counterparty: 'ООО "Клиент А"',
            account: 'Расчетный счет (ООО)',
            description: `Плановая оплата ${i}`,
            isPlanned: true
        });
    }
    
    
    // Сохраняем
    saveLocalData();
}

// ============================================
// ПЕРЕКЛЮЧЕНИЕ ИСТОЧНИКА ИМПОРТА
// ============================================

function selectImportSource(source) {
    // Обновляем активное состояние кнопок
    document.querySelectorAll('.import-source-option').forEach(option => {
        if (option.dataset.source === source) {
            option.style.borderColor = '#3b82f6';
            option.style.background = '#eff6ff';
            option.style.fontWeight = '600';
        } else {
            option.style.borderColor = '#e2e8f0';
            option.style.background = 'white';
            option.style.fontWeight = '';
        }
    });
    
    // Сохраняем выбранный источник
    document.getElementById('importSource').value = source;

    // Hide "select bank" message, show upload
    const noBankEl = document.getElementById('noBankSelected');
    if (noBankEl) noBankEl.style.display = 'none';
    
    // Hide all instruction blocks first
    ['templateSection','modulbankInstructions','tochkaInstructions','sberInstructions'].forEach(id => {
        const el = document.getElementById(id);
        if (el) el.style.display = 'none';
    });

    // Show relevant block + import section
    if (source === 'template') {
        document.getElementById('templateSection').style.display = 'block';
        // importSection removed - each bank has own upload button
    } else if (source === 'modulbank') {
        document.getElementById('modulbankInstructions').style.display = 'block';
    } else if (source === 'tochka') {
        document.getElementById('tochkaInstructions').style.display = 'block';
    } else if (source === 'sber') {
        document.getElementById('sberInstructions').style.display = 'block';
    }
}

// ============================================
// ИМПОРТ ИЗ МОДУЛЬБАНК
// ============================================

// ============================================
// ИМПОРТ ИЗ МОДУЛЬБАНК
// ============================================

async function importFromModulbank(file) {
    try {
        showAlert('Загрузка файла Модульбанк...', 'info');
        
        
        // Читаем через FileReader с base64 (самый надёжный способ в iframe)
        const data = await new Promise(function(resolve, reject) {
            const reader = new FileReader();
            reader.onload = function(e) {
                // Убираем data:...;base64, префикс
                const base64 = e.target.result.split(',')[1];
                resolve(base64);
            };
            reader.onerror = function(e) { reject(new Error('Ошибка чтения файла: ' + e)); };
            reader.readAsDataURL(file);
        });
        const workbook = XLSX.read(data, { type: 'base64', cellDates: false, raw: true });
        const worksheet = workbook.Sheets[workbook.SheetNames[0]];
        
        // ВАЖНО: Модульбанк записывает неправильный тег <dimension> в xlsx
        // SheetJS читает !ref из dimension и останавливается раньше времени.
        // Исправляем !ref вручную — ищем реальную последнюю строку.
        if (worksheet['!ref']) {
            const currentRef = worksheet['!ref'];
            const decodedRef = XLSX.utils.decode_range(currentRef);
            
            // Ищем реальную последнюю строку перебором ключей ячеек
            let maxRow = decodedRef.e.r;
            Object.keys(worksheet).forEach(function(key) {
                if (key[0] === '!') return;
                const decoded = XLSX.utils.decode_cell(key);
                if (decoded.r > maxRow) maxRow = decoded.r;
            });
            
            if (maxRow > decodedRef.e.r) {
                const newRef = XLSX.utils.encode_range({
                    s: decodedRef.s,
                    e: { r: maxRow, c: Math.max(decodedRef.e.c, 10) }
                });
                worksheet['!ref'] = newRef;
            }
        }
        
        const jsonData = XLSX.utils.sheet_to_json(worksheet, { header: 1, defval: null, blankrows: true, raw: true });
        
        
        // ── Ищем строку заголовков ──
        let headerRowIndex = -1;
        for (let i = 0; i < Math.min(20, jsonData.length); i++) {
            const row = jsonData[i];
            if (row && row.some(c => c && String(c).includes('Назначение'))) {
                headerRowIndex = i; break;
            }
        }
        if (headerRowIndex === -1) {
            showAlert('Не найдены заголовки. Это выписка Модульбанка?', 'error');
            return;
        }
        
        const headers = jsonData[headerRowIndex];
        
        // ── Карта колонок ──
        const norm = h => h ? String(h).replace(/\n/g,' ').trim() : '';
        
        const colDoc     = headers.findIndex(h => norm(h).includes('Номер'));
        const colDate    = headers.findIndex(h => norm(h).includes('Дата'));
        const colCp      = headers.findIndex(h => norm(h).includes('Контрагент') && !norm(h).includes('ИНН'));
        const colInn     = headers.findIndex(h => norm(h).includes('ИНН'));
        const colDesc    = headers.findIndex(h => norm(h).includes('Назначение'));
        const colCorrAcc = headers.findIndex(h => norm(h).includes('корреспондент') || norm(h).includes('Счет корр'));
        
        // Ищем «Приход»/«Расход» в строках после заголовка (может быть на +1, +2, +3)
        let colIncome = -1, colExpense = -1, subHeaderOffset = 1;
        for (let si = 1; si <= 4; si++) {
            const subRow = jsonData[headerRowIndex + si] || [];
            const pi = subRow.findIndex(h => h && String(h).includes('Приход'));
            const ri = subRow.findIndex(h => h && String(h).includes('Расход'));
            if (pi !== -1 && ri !== -1) {
                colIncome = pi; colExpense = ri; subHeaderOffset = si;
                break;
            }
        }
        
        // Запасной вариант по «Обороты»
        if (colIncome === -1 || colExpense === -1) {
            const oborotyIdx = headers.findIndex(h => norm(h).includes('Оборот'));
            if (oborotyIdx !== -1) { colIncome = oborotyIdx; colExpense = oborotyIdx + 1; subHeaderOffset = 0; }
        }
        
        const subHeaders = jsonData[headerRowIndex + subHeaderOffset] || [];
        
        
        if (colDate === -1 || colIncome === -1 || colExpense === -1) {
            showAlert('Не удалось определить колонки файла.\ndate=' + colDate + ', income=' + colIncome + ', expense=' + colExpense, 'error');
            return;
        }
        
        // ── Номер счёта ──
        let accountNumber = '';
        for (let i = 0; i < Math.min(8, jsonData.length); i++) {
            const row = jsonData[i];
            if (!row) continue;
            for (let j = 0; j < row.length; j++) {
                const c = row[j];
                if (c && String(c).match(/\d{20}/)) {
                    const m = String(c).match(/(\d{20})/);
                    if (m) { accountNumber = m[1]; break; }
                }
            }
            if (accountNumber) break;
        }
        
        const accountNameFromFile = (jsonData[4] && jsonData[4][0]) ? String(jsonData[4][0]).trim() : '';
        const shortNum = accountNumber ? ('***' + accountNumber.slice(-4)) : 'Новый';
        const expectedName = 'Модульбанк ' + shortNum;
        
        const last4 = accountNumber ? accountNumber.slice(-4) : '';
        let account = accounts.find(function(a) {
            if (accountNumber && a.accountNumber === accountNumber) return true; // точное совпадение по номеру
            if (a.name === expectedName) return true;                            // стандартное имя
            if (last4) {
                if (a.accountNumber && a.accountNumber.slice(-4) === last4) return true; // нечёткое по последним 4
                if (a.name && a.name.includes('***' + last4)) return true;               // или имя содержит ***XXXX
            }
            return false;
        });
        if (!account) {
            account = { name: expectedName, currency: 'RUB', initialBalance: 0,
                legalEntity: accountNameFromFile || '', bank: 'Модульбанк',
                bic: '044525092', corrAccount: '', accountNumber: accountNumber };
            accounts.push(account);
        } else {
            if (accountNumber && !account.accountNumber) {
                account.accountNumber = accountNumber; // привязываем номер если его не было
            }
        }
        
        // ── Автоматически извлекаем период из файла ──
        // Строка 3 (index 2): ["Дата:", "01.01.2026 - 31.01.2026", ...]
        let periodStart = null, periodEnd = null;
        for (let i = 0; i < Math.min(6, jsonData.length); i++) {
            const row = jsonData[i];
            if (!row) continue;
            const periodCell = row.find(c => c && String(c).match(/\d{2}\.\d{2}\.\d{4}\s*-\s*\d{2}\.\d{2}\.\d{4}/));
            if (periodCell) {
                // Используем regex чтобы точно извлечь обе даты без лишних символов
                const periodMatch = String(periodCell).match(/(\d{2}\.\d{2}\.\d{4})\s*-\s*(\d{2}\.\d{2}\.\d{4})/);
                if (!periodMatch) break;
                const parseDate = function(d) {
                    const p = d.trim().split('.'); return p[2].trim() + '-' + p[1].padStart(2,'0') + '-' + p[0].padStart(2,'0');
                };
                periodStart = parseDate(periodMatch[1]);
                periodEnd   = parseDate(periodMatch[2]);
                break;
            }
        }
        
        // ── БЕКАП перед импортом ──────────────────────────────────
        _doBackup('pre-import');

        // ── Удаляем старые транзакции этого счёта за этот период ──
        let removedCount = 0;
        // Список всех имён счёта (включая варианты из прошлых версий)
        const accountNames = new Set([account.name]);
        if (accountNumber) {
            transactions.forEach(function(t) {
                if (t.accountNumber === accountNumber || t.account === account.name) accountNames.add(t.account || '');
            });
            accounts.forEach(function(a) {
                if (a.accountNumber === accountNumber) accountNames.add(a.name);
            });
        }
        
        // Последние 4 цифры номера счёта для нечёткого совпадения
        const accountLast4 = accountNumber ? accountNumber.slice(-4) : '';
        
        function isMatchingAccount(t) {
            if (accountNames.has(t.account || '')) return true;
            if (accountNumber && t.accountNumber === accountNumber) return true;
            // Нечёткое совпадение по последним 4 цифрам счёта
            if (accountLast4) {
                if (t.accountNumber && t.accountNumber.slice(-4) === accountLast4) return true;
                if (t.account && t.account.includes('***' + accountLast4)) return true;
            }
            return false;
        }
        
        if (periodStart && periodEnd) {
            // Не удаляем существующие транзакции — вместо этого будем пропускать дубли
            // и обновлять только технические поля (сумма, описание) без затирания категорий/проектов
            removedCount = 0;
        } else {
            removedCount = 0;
        }
        
        // ── Извлекаем итоговые суммы из выписки (строка Итого оборотов) ──
        let fileTotalIncome = 0, fileTotalExpense = 0;
        for (let i = 0; i < jsonData.length; i++) {
            const row = jsonData[i];
            if (!row) continue;
            const descCell = colDesc >= 0 ? String(row[colDesc] || '') : '';
            if (descCell.includes('Итого') && (row[colIncome] || row[colExpense])) {
                const fi = typeof row[colIncome]  === 'number' ? row[colIncome]  : parseFloat(String(row[colIncome]  || '0').replace(/\s/g,'').replace(',','.'));
                const fe = typeof row[colExpense] === 'number' ? row[colExpense] : parseFloat(String(row[colExpense] || '0').replace(/\s/g,'').replace(',','.'));
                if (!isNaN(fi) && fi > 0) fileTotalIncome  = fi;
                if (!isNaN(fe) && fe > 0) fileTotalExpense = fe;
                break;
            }
        }
        
        // ── Парсинг строк ──
        let imported = 0, skipped = 0, duplicates = 0;
        let importedIncome = 0, importedExpense = 0;
        // fileProcessedIncome/Expense — total from file rows (including skipped duplicates)
        let fileProcessedIncome = 0, fileProcessedExpense = 0;
        let matchedPlanned = 0;
        const _mbImportedIds = new Set();
        const newCounterparties = [];
        
        // Всегда проверяем дубли — не удаляем транзакции перед импортом
        const skipDedup = false;
        
        for (let i = headerRowIndex + subHeaderOffset + 1; i < jsonData.length; i++) {
            const row = jsonData[i];
            if (!row) continue;
            
            const dateCell = row[colDate];
            if (!dateCell) continue;
            
            const dateCellStr = String(dateCell);
            if (['Итого','Средства','МОСКОВСКИЙ','Дата и время'].some(x => dateCellStr.includes(x))) continue;
            
            try {
                // Парсинг даты
                let dateStr;
                const parts = dateCellStr.trim().split('.');
                if (parts.length === 3) {
                    const y = parts[2].length === 2 ? ('20' + parts[2]) : parts[2];
                    dateStr = y + '-' + parts[1].padStart(2,'0') + '-' + parts[0].padStart(2,'0');
                } else if (typeof dateCell === 'number' && dateCell > 40000) {
                    const adj = dateCell > 59 ? dateCell - 1 : dateCell;
                    const d = new Date(Date.UTC(1900, 0, adj));
                    dateStr = d.toISOString().split('T')[0];
                } else {
                    skipped++; continue;
                }
                
                // Суммы — raw:true гарантирует числа
                const ir = row[colIncome];
                const er = row[colExpense];
                const incomeAmt  = typeof ir === 'number' ? ir : (parseFloat(String(ir||'').replace(/\s/g,'').replace(',','.')) || 0);
                const expenseAmt = typeof er === 'number' ? er : (parseFloat(String(er||'').replace(/\s/g,'').replace(',','.')) || 0);
                
                let amount, type;
                if      (incomeAmt  > 0) { amount = incomeAmt;  type = 'income'; }
                else if (expenseAmt > 0) { amount = expenseAmt; type = 'expense'; }
                else { skipped++; continue; }
                
                // Описание
                const description = colDesc >= 0 && row[colDesc] ? String(row[colDesc]).trim() : '';
                const descLow = description.toLowerCase();
                
                // Переводы между своими счетами — импортируем как обычный расход/доход
                const isOwnTransfer = descLow.includes('перевод между счет') ||
                                      descLow.includes('перевод денежных средств между своими') ||
                                      descLow.includes('пополнение собственных оборотных');
                // type остаётся income/expense — не меняем
                
                // Контрагент и ИНН
                const cpName = colCp >= 0 && row[colCp] ? String(row[colCp]).trim() : '';
                const innRaw = colInn >= 0 && row[colInn] ? String(row[colInn]).trim() : '';
                const inn = innRaw.split(',')[0].trim();
                const kpp = (innRaw.split(',')[1] || '').trim();
                const docNum = colDoc >= 0 && row[colDoc] ? String(row[colDoc]).trim() : '';
                
                // Для переводов — счёт-получатель по номеру счёта корреспондента
                var accountTo = '';
                if (isOwnTransfer && colCorrAcc >= 0 && row[colCorrAcc]) {
                    var corrAccNum = String(row[colCorrAcc]).trim();
                    var corrLast4 = corrAccNum.slice(-4);
                    var foundAcc = accounts.find(function(a) {
                        return (a.accountNumber && a.accountNumber.slice(-4) === corrLast4) ||
                               (a.name && a.name.includes('***' + corrLast4));
                    });
                    accountTo = foundAcc ? foundAcc.name : ('Счёт ***' + corrLast4);
                }
                
                // Дедупликация: docNum + account + amount (тип игнорируется — transfer и expense/income
                // считаются дублями одной и той же операции, отличающейся лишь классификацией)
                if (!skipDedup) {
                    const isDuplicate = transactions.some(function(t) {
                        // Нормализуем тип: transfer считается совместимым с expense и income
                        const sameOrCompatibleType = t.type === type ||
                            t.type === 'transfer' || type === 'transfer';
                        if (docNum && t.docNum === docNum &&
                            sameOrCompatibleType &&
                            Math.abs((t.amount||0) - amount) < 0.01 &&
                            (t.account||'') === account.name) {
                            return true;
                        }
                        // Fallback без docNum: date + amount + counterparty (без проверки типа)
                        if (!docNum || !t.docNum) {
                            return t.date === dateStr && Math.abs((t.amount||0) - amount) < 0.01 &&
                                   (t.counterparty||'') === cpName &&
                                   (t.account||'') === account.name;
                        }
                        return false;
                    });
                    if (isDuplicate) {
                        // Still count for reconciliation
                        if (type === 'income')  fileProcessedIncome  += amount;
                        if (type === 'expense') fileProcessedExpense += amount;
                        duplicates++;
                        continue;
                    }
                }
                
                // Контрагент в справочник
                if (cpName && !counterparties.find(function(cp){ return (typeof cp==='object'?cp.name:cp) === cpName; })) {
                    counterparties.push({ name: cpName, inn: inn, kpp: kpp });
                    newCounterparties.push(cpName);
                }
                
                if (type === 'income')  { importedIncome  += amount; fileProcessedIncome  += amount; }
                if (type === 'expense') { importedExpense += amount; fileProcessedExpense += amount; }
                // Пробуем найти плановую операцию-двойник
                const _mbFact = {
                    id: Date.now() * 1000 + imported,
                    date: dateStr,
                    accrualDate: dateStr,
                    amount: amount,
                    currency: 'RUB',
                    type: type,
                    category: '',
                    project: '',
                    counterparty: cpName,
                    inn: inn,
                    account: account.name,
                    accountNumber: accountNumber || '',
                    description: description,
                    docNum: docNum,
                    isPlanned: false
                };
                const _mbPlanIdx = findMatchingPlanned(_mbFact);
                if (_mbPlanIdx !== -1) {
                    applyFactToPlanned(_mbPlanIdx, _mbFact);
                    duplicates--; // не считаем как дубль
                    matchedPlanned++;
                } else {
                    _mbFact.isNew = true; // помечаем как новую при импорте
                    applyAutomationRulesToTransaction(_mbFact, true); // skipAIRules при импорте
                    transactions.push(_mbFact);
                    _mbImportedIds.add(_mbFact.id);
                }
                imported++;
                
            } catch (err) {
                console.error('Ошибка строки ' + (i+1) + ':', err);
                skipped++;
            }
        }
        
        saveLocalData(function() {
            var dateRangeFilterEl = document.getElementById('dateRangeFilter');
            if (dateRangeFilterEl) { dateRangeFilterEl.value = 'currentYear'; sessionPeriod.range = 'currentYear'; }
            updateFilters();
            // Reset filters so imported transactions are visible immediately
            var _accF = document.getElementById('accountFilter');
            if (_accF) _accF.value = '';
            var _statF = document.getElementById('statusFilter');
            if (_statF) _statF.value = 'all';
            selectDpPreset('tx', 'all');
            renderDashboard();
            renderTransactions();
            renderAccountsList();
            renderCounterpartiesList();
            renderCategoriesLists();
            
            var msg = '✅ Импорт завершён!\n\n📊 Загружено операций: ' + imported;
            if (removedCount > 0) msg += '\n🗑️ Заменено операций: ' + removedCount;
            if (matchedPlanned > 0) msg += '\n✅ Сопоставлено с плановыми: ' + matchedPlanned;
            if (duplicates > 0) msg += '\n🔄 Пропущено дублей: ' + duplicates;
            if (skipped > 0)    msg += '\n⚠️ Пропущено строк: ' + skipped;
            if (newCounterparties.length > 0) msg += '\n➕ Новых контрагентов: ' + newCounterparties.length;
            msg += '\n\n🏦 Счёт: ' + account.name;
            
            // ── Сверка с итогами выписки ──
            var fmt2 = function(n) { return n.toLocaleString('ru-RU', {minimumFractionDigits:2, maximumFractionDigits:2}); };
            if (fileTotalIncome > 0 || fileTotalExpense > 0) {
                msg += '\n\n📋 Сверка с выпиской:';
                var incDiff = Math.round((fileProcessedIncome  - fileTotalIncome)  * 100) / 100;
                var expDiff = Math.round((fileProcessedExpense - fileTotalExpense) * 100) / 100;
                msg += '\n  Доход:  '  + fmt2(fileProcessedIncome)  + ' / ' + fmt2(fileTotalIncome)  + (Math.abs(incDiff) < 0.01 ? ' ✅' : ' ⚠️ разница: ' + fmt2(incDiff));
                msg += '\n  Расход: ' + fmt2(fileProcessedExpense) + ' / ' + fmt2(fileTotalExpense) + (Math.abs(expDiff) < 0.01 ? ' ✅' : ' ⚠️ разница: ' + fmt2(expDiff));
                if (Math.abs(incDiff) > 0.01 || Math.abs(expDiff) > 0.01) {
                    msg += '\n\n❗ Обнаружено расхождение. Проверьте консоль для деталей.';
                }
            }
            showAlert(msg, Math.abs((fileProcessedIncome-fileTotalIncome)) < 0.01 && Math.abs((fileProcessedExpense-fileTotalExpense)) < 0.01 ? 'success' : 'warning');

            // ИИ-категоризация только вручную — сохраняем ID для кнопки
            if (_mbImportedIds && _mbImportedIds.size > 0) {
                window._lastImportedTxIds = _mbImportedIds;
                }
        });
        
    } catch (error) {
        console.error('Ошибка импорта:', error);
        showAlert('Ошибка при импорте: ' + error.message, 'error');
    }
}


// ============================================
// ЗАДАЧА 3:// ============================================
// ЗАДАЧА 3: Функции для новых полей формы
// ============================================

// Переключение поля даты начисления
function toggleAccrualDate() {
    const checkbox = document.getElementById('enableAccrualDate');
    const field = document.getElementById('accrualDateField');
    
    if (checkbox.checked) {
        field.style.display = 'block';
        // Устанавливаем дату начисления = дате операции по умолчанию
        const transactionDate = document.getElementById('transactionDate').value;
        if (transactionDate) {
            document.getElementById('transactionAccrualDate').value = transactionDate;
        }
    } else {
        field.style.display = 'none';
        document.getElementById('transactionAccrualDate').value = '';
    }
}

// Переключение полей повторения
function toggleRecurring() {
    const checkbox = document.getElementById('enableRecurring');
    const fields = document.getElementById('recurringFields');
    
    if (checkbox.checked) {
        fields.style.display = 'block';
        // Устанавливаем дату окончания через месяц по умолчанию
        const today = new Date();
        const endDate = new Date(today);
        endDate.setMonth(endDate.getMonth() + 1);
        document.getElementById('recurringEndDate').value = endDate.toISOString().split('T')[0];
    } else {
        fields.style.display = 'none';
        document.getElementById('recurringEndDate').value = '';
    }
}

// Обновление баланса счета
function updateAccountBalance() {
    const accountSelect = document.getElementById('transactionAccount');
    const balanceDiv = document.getElementById('accountBalance');
    
    if (!accountSelect || !balanceDiv) return;
    
    const selectedAccount = accountSelect.value;
    
    if (!selectedAccount) {
        balanceDiv.textContent = '';
        return;
    }
    
    // Находим счет
    const account = accounts.find(a => a.name === selectedAccount);
    if (!account) {
        balanceDiv.textContent = '';
        return;
    }
    
    // Вычисляем текущий баланс
    const balance = calculateAccountBalance(selectedAccount);
    const formattedBalance = formatCurrency(balance);
    
    balanceDiv.textContent = `Текущий остаток: ${formattedBalance}`;
    balanceDiv.style.color = balance >= 0 ? '#27ae60' : '#e74c3c';
}

// Вычисление баланса счета
function calculateAccountBalance(accountName) {
    let balance = 0;
    
    // Находим счет и его начальный баланс
    const account = accounts.find(a => a.name === accountName);
    if (account && account.initialBalance) {
        balance = parseFloat(account.initialBalance) || 0;
    }
    
    // Добавляем/вычитаем фактические операции (исключаем split-контейнеры — их суммы в дочерних)
    const actualTransactions = transactions.filter(t => 
        (t.isPlanned === false || t.isPlanned === undefined) && !t.isSplit
    );
    
    actualTransactions.forEach(t => {
        if (t.type === 'income' && t.account === accountName) {
            balance += t.amount;
        } else if (t.type === 'expense' && t.account === accountName) {
            balance -= t.amount;
        } else if (t.type === 'transfer') {
            if (t.fromAccount === accountName) {
                balance -= t.amount;
            }
            if (t.toAccount === accountName) {
                balance += t.amount;
            }
        }
    });
    
    return balance;
}

// ============================================
// ЗАДАЧА 1: Создание нового проекта
// ============================================

// Обработка ввода проекта
function handleProjectInput() {
    const projectInput = document.getElementById('transactionProject');
    if (!projectInput) return;
    
    projectInput.addEventListener('blur', function() {
        const value = this.value.trim();
        
        // Если введено новое значение, которого нет в списке
        if (value && !projects.includes(value)) {
            // Спрашиваем пользователя
            if (confirm(`Создать новый проект "${value}"?`)) {
                openNewProjectModalWithName(value);
            }
        }
    });
}

// Открытие модального окна создания проекта
function openNewProjectModal() {
    document.getElementById('newProjectName').value = '';
    document.getElementById('newProjectDescription').value = '';
    openModal('newProjectModal');
}

// Открытие с предзаполненным названием
function openNewProjectModalWithName(name) {
    document.getElementById('newProjectName').value = name;
    document.getElementById('newProjectDescription').value = '';
    openModal('newProjectModal');
}

// Сохранение нового проекта
function saveNewProject() {
    const name = document.getElementById('newProjectName').value.trim();
    const description = document.getElementById('newProjectDescription').value.trim();
    
    if (!name) {
        showAlert('Введите название проекта', 'error');
        return;
    }
    
    // Проверяем, не существует ли уже (регистронезависимо)
    const _nameNorm = name.toLowerCase();
    if (projects.some(p => (typeof p === 'string' ? p : p.name).toLowerCase() === _nameNorm)) {
        showAlert('Проект с таким названием уже существует', 'error');
        return;
    }
    
    // Добавляем проект
    projects.push(name);
    
    // Сохраняем
    saveLocalData();
    
    // Обновляем список проектов в datalist
    updateProjectsList();
    
    // Обновляем список в настройках
    renderProjectsList();
    
    // Выбираем созданный проект в форме операции
    const projectInput = document.getElementById('transactionProject');
    if (projectInput) {
        projectInput.value = name;
        // Скрываем кнопку добавить
        const addBtn = document.getElementById('addProjectBtn');
        if (addBtn) addBtn.style.display = 'none';
    }
    
    // Закрываем модальное окно
    closeModal('newProjectModal');
    // Возвращаем фокус на модальное окно операции
    const txModal2 = document.getElementById('transactionModal');
    if (txModal2 && !txModal2.classList.contains('active')) openModal(txModal2.id);
    showAlert(`Проект "${name}" создан`, 'success');
}

// Обновление списка проектов в datalist
function updateCategoriesList() {
    // Обновляем datalist для поля статьи в форме операции
    updateCategorySuggestions();
}

function updateProjectsList() {
    // Обновляем данные, но не показываем дропдаун
    // Дропдаун откроется только по клику пользователя
}

function _getProjectNames() {
    return projects.map(p => typeof p === 'string' ? p : p.name).filter(Boolean);
}


function showProjectDropdown() {
    filterProjectDropdown(true);
}

function hideProjectDropdown() {
    const dd = document.getElementById('projectDropdown');
    if (dd) dd.style.display = 'none';
}

function filterProjectDropdown(forceShow) {
    const dd = document.getElementById('projectDropdown');
    const input = document.getElementById('transactionProject');
    if (!dd || !input) return;
    _positionDropdown(dd, input);
    const query = (input.value || '').trim();
    const names = _getProjectNames();
    const filtered = query
        ? names.filter(n => _projectFuzzyMatch(n, query))
        : names;

    if (filtered.length === 0) { dd.style.display = 'none'; return; }
    dd.innerHTML = filtered.map(n => `
        <div onmousedown="event.preventDefault(); selectProjectFromDropdown('${n.replace(/\\/g,'\\\\').replace(/'/g,"&#39;").replace(/"/g,'&quot;')}')"
             style="padding:9px 14px; cursor:pointer; font-size:13px; color:#1e293b; border-bottom:1px solid #f1f5f9;"
             onmouseover="this.style.background='#f0f9ff'"
             onmouseout="this.style.background='white'">${n}</div>
    `).join('');
    dd.style.display = 'block';
}

function selectProjectFromDropdown(name) {
    const input = document.getElementById('transactionProject');
    if (input) { input.value = name; checkIfNewEntity('project'); }
    hideProjectDropdown();
}

// Deferred smart sort — called AFTER modal is fully rendered
function _aiApplySmartSort() {
    const desc = (document.getElementById('transactionDescription')?.value || '').trim();
    const cp   = (document.getElementById('transactionCounterparty')?.value || '').trim();
    const type = document.getElementById('transactionType')?.value || 'expense';
    if (!desc && !cp) return; // nothing to sort by

    // Build index once (single pass)
    const idx = _aiBuildFreqIndex(type);

    // Sort categories — update dropdown if open
    const catInput = document.getElementById('transactionCategory');
    const catDd = document.getElementById('categoryDropdown');
    if (catDd && catDd.style.display !== 'none') {
        const cats = categories.filter(c => c.type === type);
        const sorted = cats.slice().sort((a, b) =>
            _aiSmartScoreFast(b.name, desc, cp, idx, false) -
            _aiSmartScoreFast(a.name, desc, cp, idx, false)
        );
        const query = (catInput ? catInput.value : '').trim().toLowerCase();
        const filtered = query ? sorted.filter(c => c.name.toLowerCase().includes(query)) : sorted;
        catDd.innerHTML = filtered.map(c => `
            <div onmousedown="event.preventDefault(); selectCategoryFromDropdown('${c.name.replace(/'/g,"&#39;")}')"
                 style="padding:9px 14px; cursor:pointer; font-size:13px; color:#1e293b; border-bottom:1px solid #f1f5f9;"
                 onmouseover="this.style.background='#f0f9ff'"
                 onmouseout="this.style.background='white'">${c.name}</div>
        `).join('');
    }

    // Sort projects
    const projs = projects.map(p => typeof p === 'string' ? p : p.name);
    const sortedProjs = projs.slice().sort((a, b) =>
        _aiSmartScoreFast(b, desc, cp, idx, true) -
        _aiSmartScoreFast(a, desc, cp, idx, true)
    );
    const projDd = document.getElementById('projectDropdown');
    if (projDd && projDd.style.display !== 'none') {
        projDd.innerHTML = sortedProjs.map(n => `
            <div onmousedown="event.preventDefault(); selectProjectFromDropdown('${n.replace(/\\/g,'\\\\').replace(/'/g,"&#39;").replace(/"/g,'&quot;')}')"
                 style="padding:9px 14px; cursor:pointer; font-size:13px; color:#1e293b; border-bottom:1px solid #f1f5f9;"
                 onmouseover="this.style.background='#f0f9ff'"
                 onmouseout="this.style.background='white'">${n}</div>
        `).join('');
    }
}
// Обновление списка контрагентов в datalist (поиск в модалке редактирования)
function updateCounterpartiesList() {
    // If dropdown is visible, refresh it
    const dd = document.getElementById('counterpartyDropdown');
    const input = document.getElementById('transactionCounterparty');
    if (dd && dd.style.display !== 'none' && input && document.activeElement === input) {
        filterCounterpartyDropdown();
    }
}

function _getCounterpartyNames() {
    return counterparties
        .map(cp => typeof cp === 'string' ? cp : (cp && cp.name ? cp.name : null))
        .filter(Boolean);
}

function showCounterpartyDropdown() {
    // Используем requestAnimationFrame чтобы позиция вычислялась после рендера
    requestAnimationFrame(() => filterCounterpartyDropdown(true));
}

function hideCounterpartyDropdown() {
    const dd = document.getElementById('counterpartyDropdown');
    if (dd) dd.style.display = 'none';
}

function filterCounterpartyDropdown(forceShow) {
    const dd = document.getElementById('counterpartyDropdown');
    const input = document.getElementById('transactionCounterparty');
    if (!dd || !input) return;
    _positionDropdown(dd, input);
    const query = (input.value || '').trim();
    const names = _getCounterpartyNames();
    const filtered = query ? names.filter(n => _projectFuzzyMatch(n, query)) : names;
    if (filtered.length === 0) {
        if (!query) { dd.style.display = 'none'; return; }
        dd.innerHTML = `<div style="padding:9px 14px; font-size:13px; color:#94a3b8;">Контрагент не найден — будет создан новый</div>`;
        dd.style.display = 'block';
        return;
    }
    dd.innerHTML = filtered.map(n => {
        const safe = n.replace(/\\/g,'\\\\').replace(/'/g,"&#39;").replace(/"/g,'&quot;');
        return `<div onmousedown="event.preventDefault(); selectCounterpartyFromDropdown('${safe}')"
             style="padding:9px 14px; cursor:pointer; font-size:13px; color:#1e293b; border-bottom:1px solid #f1f5f9;"
             onmouseover="this.style.background='#f0f9ff'"
             onmouseout="this.style.background='white'">${n}</div>`;
    }).join('');
    dd.style.display = 'block';
}

function selectCounterpartyFromDropdown(name) {
    const input = document.getElementById('transactionCounterparty');
    if (input) { input.value = name; checkIfNewEntity('counterparty'); }
    hideCounterpartyDropdown();
}


// ============================================
// ЗАДАЧА 2: Разбитие операций на том же счете
// ============================================

// Обновленная функция разбития (сохраняет счет)
function splitTransactionUpdated() {
    const modal = document.getElementById('splitTransactionModal');
    const parentId = modal.dataset.parentId;
    
    if (!parentId) return;
    
    const parentTransaction = transactions.find(t => t.id == parentId);
    if (!parentTransaction) {
        showAlert('Родительская операция не найдена', 'error');
        return;
    }
    
    const rows = document.querySelectorAll('#splitItemsContainer .split-item-row');
    
    if (rows.length === 0) {
        showAlert('Добавьте хотя бы одну подоперацию', 'error');
        return;
    }
    
    // Проверяем сумму
    let totalAmount = 0;
    const splitItems = [];
    
    rows.forEach(row => {
        const amount = parseFloat(row.querySelector('.split-amount').value) || 0;
        const category = row.querySelector('.split-category').value;
        const project = row.querySelector('.split-project').value;
        const description = row.querySelector('.split-description').value;
        
        totalAmount += amount;
        
        splitItems.push({
            amount,
            category,
            project,
            description
        });
    });
    
    if (Math.abs(totalAmount - parentTransaction.amount) > 0.01) {
        showAlert(`Сумма подопераций (${formatCurrency(totalAmount)}) не равна сумме родительской операции (${formatCurrency(parentTransaction.amount)})`, 'error');
        return;
    }
    
    // Удаляем существующие подоперации
    transactions = transactions.filter(t => t.parentId !== parentId);
    
    // Создаем новые подоперации
    splitItems.forEach(item => {
        const splitTransaction = {
            id: Date.now() * 1000 + Math.floor(Math.random() * 999),
            parentId: parentId,
            date: parentTransaction.date,
            accrualDate: parentTransaction.accrualDate || parentTransaction.date,
            amount: item.amount,
            currency: parentTransaction.currency,
            type: parentTransaction.type,
            category: item.category,
            project: item.project,
            counterparty: parentTransaction.counterparty,
            inn: parentTransaction.inn || '',
            account: parentTransaction.account, // ✅ ЗАДАЧА 2: Используем счет родительской операции
            description: item.description,
            isPlanned: parentTransaction.isPlanned || false
        };
        
        transactions.push(splitTransaction);
    });
    
    // Помечаем родительскую операцию как разбитую
    parentTransaction.isSplit = true;
    
    saveLocalData();
    closeModal('splitTransactionModal');
    renderTransactions();
    renderDashboard();
    
    showAlert('Операция успешно разбита', 'success');
}

// ============================================
// ЗАДАЧА 4: Повторяющиеся операции
// ============================================

// Создание повторяющихся операций
function createRecurringTransactions(baseTransaction) {
    const period = document.getElementById('recurringPeriod').value;
    const endDate = new Date(document.getElementById('recurringEndDate').value);
    const startDate = new Date(baseTransaction.date);
    
    if (!endDate || endDate <= startDate) {
        return; // Не создаем повторяющиеся операции
    }
    
    const recurringId = 'recurring_' + Date.now();
    baseTransaction.recurringId = recurringId;
    baseTransaction.recurringPeriod = period;
    baseTransaction.recurringEndDate = endDate.toISOString().split('T')[0];
    
    let currentDate = new Date(startDate);
    const generatedTransactions = [];
    
    // Генерируем операции до конечной даты
    while (currentDate <= endDate) {
        // Вычисляем следующую дату
        switch(period) {
            case 'daily':
                currentDate.setDate(currentDate.getDate() + 1);
                break;
            case 'weekly':
                currentDate.setDate(currentDate.getDate() + 7);
                break;
            case 'monthly':
                currentDate.setMonth(currentDate.getMonth() + 1);
                break;
            case 'yearly':
                currentDate.setFullYear(currentDate.getFullYear() + 1);
                break;
        }
        
        if (currentDate > endDate) break;
        
        // Создаем копию операции — всегда плановая
        const newDateStr = currentDate.toISOString().split('T')[0];
        const { isSplit: _s, splitChildren: _sc, parentId: _pid, ...baseWithoutSplit } = baseTransaction;
        const newId = Date.now() * 1000 + Math.floor(Math.random() * 999);

        if (baseTransaction.isSplit && baseTransaction.splitChildren && baseTransaction.splitChildren.length > 0) {
            // Если исходная операция разбита — создаём родителя и клонируем все дочерние
            const newChildIds = [];
            baseTransaction.splitChildren.forEach((childId, ci) => {
                const origChild = transactions.find(t => t.id == childId);
                if (!origChild) return;
                const newChildId = newId + ci + 1;
                const newChild = {
                    ...origChild,
                    id: newChildId,
                    parentId: newId,
                    date: newDateStr,
                    accrualDate: newDateStr,
                    recurringId: recurringId,
                    isRecurring: true,
                    isPlanned: true
                };
                generatedTransactions.push(newChild);
                newChildIds.push(newChildId);
            });
            const newTransaction = {
                ...baseWithoutSplit,
                id: newId,
                date: newDateStr,
                accrualDate: newDateStr,
                recurringId: recurringId,
                isRecurring: true,
                isPlanned: true,
                isSplit: true,
                splitChildren: newChildIds
            };
            generatedTransactions.push(newTransaction);
        } else {
            // Обычная (не разбитая) операция
            const newTransaction = {
                ...baseWithoutSplit,
                id: newId,
                date: newDateStr,
                accrualDate: newDateStr,
                recurringId: recurringId,
                isRecurring: true,
                isPlanned: true
            };
            generatedTransactions.push(newTransaction);
        }
        
        // Ограничение: не более 100 операций
        if (generatedTransactions.length >= 100) {
            break;
        }
    }
    
    // Добавляем все сгенерированные операции
    transactions.push(...generatedTransactions);
    
    showAlert(`Создано ${generatedTransactions.length + 1} операций (включая исходную)`, 'info');
}

// Удаление всех повторяющихся операций
function deleteRecurringTransactions(recurringId) {
    if (!recurringId) return;
    
    const count = transactions.filter(t => t.recurringId === recurringId).length;
    
    if (count > 1) {
        if (confirm(`Удалить все ${count} повторяющихся операций?`)) {
            transactions = transactions.filter(t => t.recurringId !== recurringId);
            saveLocalData();
            renderTransactions();
            renderDashboard();
            showAlert(`Удалено ${count} операций`, 'success');
        }
    }
}

// ============================================
// ПАТЧ: Обновление saveTransaction для новых полей
// ============================================

// Сохранить оригинальную функцию

// ============================================
// Открытие модальных окон из формы операции
// ============================================

function openNewCategoryModalFromTransaction() {
    const categoryInput = document.getElementById('transactionCategory');
    const value = categoryInput ? categoryInput.value.trim() : '';
    
    document.getElementById('newCategoryName').value = value;
    const type = document.getElementById('transactionType').value;
    document.getElementById('newCategoryType').value = type === 'transfer' ? 'expense' : type;
    document.getElementById('newCategoryGroup').value = '';
    
    openModal('newCategoryModal');
}

function openNewProjectModalFromTransaction() {
    const projectInput = document.getElementById('transactionProject');
    const value = projectInput ? projectInput.value.trim() : '';
    
    document.getElementById('newProjectName').value = value;
    document.getElementById('newProjectDescription').value = '';
    
    openModal('newProjectModal');
}

function openNewCounterpartyModalFromTransaction() {
    const counterpartyInput = document.getElementById('transactionCounterparty');
    const value = counterpartyInput ? counterpartyInput.value.trim() : '';
    
    document.getElementById('newCounterpartyName').value = value;
    document.getElementById('newCounterpartyINN').value = '';
    document.getElementById('newCounterpartyKPP').value = '';
    
    openModal('newCounterpartyModal');
}

// ============================================
// Инициализация datalists при загрузке страницы
// ============================================

document.addEventListener('DOMContentLoaded', function() {
    // Инициализируем datalists
    updateCategoriesList();
    updateProjectsList();
    updateCounterpartiesList();
    
    // Обработчик изменения счета для обновления валюты
    const accountSelect = document.getElementById('transactionAccount');
    if (accountSelect) {
        accountSelect.addEventListener('change', function() {
            updateAccountBalance();
            updateCurrencyFromAccount();
        });
    }
});

// ============================================
// Проверка новой сущности и показ кнопки "Добавить"
// ============================================

function checkIfNewEntity(entityType) {
    let input, button, dataArray, checkFunction;
    
    switch(entityType) {
        case 'category':
            input = document.getElementById('transactionCategory');
            button = document.getElementById('addCategoryBtn');
            dataArray = categories;
            checkFunction = (value) => categories.find(c => c.name.toLowerCase() === value.toLowerCase());
            break;
            
        case 'project':
            input = document.getElementById('transactionProject');
            button = document.getElementById('addProjectBtn');
            dataArray = projects;
            checkFunction = (value) => projects.find(p => {
                const name = typeof p === 'string' ? p : p.name;
                return name && name.toLowerCase() === value.toLowerCase();
            });
            break;
            
        case 'counterparty':
            input = document.getElementById('transactionCounterparty');
            button = document.getElementById('addCounterpartyBtn');
            dataArray = counterparties;
            checkFunction = (value) => counterparties.find(cp => {
                const name = typeof cp === 'string' ? cp : (cp && cp.name ? cp.name : '');
                return name && name.toLowerCase() === value.toLowerCase();
            });
            break;
    }
    
    if (!input || !button) return;
    
    const value = input.value.trim();
    
    // Показываем кнопку только если:
    // 1. Есть введенный текст (минимум 2 символа)
    // 2. Такой сущности еще нет в справочнике
    if (value.length >= 2 && !checkFunction(value)) {
        button.style.display = 'block';
    } else {
        button.style.display = 'none';
    }
}

// ============================================
// Сохранение новых сущностей из модальных окон
// ============================================

function saveNewCategory() {
    const name = document.getElementById('newCategoryName').value.trim();
    const type = document.getElementById('newCategoryType').value;
    const group = document.getElementById('newCategoryGroup').value.trim();
    
    if (!name) {
        showAlert('Введите название статьи', 'error');
        return;
    }
    
    if (categories.find(c => c.name === name)) {
        showAlert('Статья с таким названием уже существует', 'error');
        return;
    }
    
    categories.push({
        name: name,
        type: type,
        group: group || (type === 'income' ? 'Прочие доходы' : 'Прочие расходы')
    });
    
    saveLocalData();
    updateCategoriesList();
    renderCategoriesLists();
    
    // Выбираем в форме операции
    const categoryInput = document.getElementById('transactionCategory');
    if (categoryInput) {
        categoryInput.value = name;
        // Скрываем кнопку добавить
        const addBtn = document.getElementById('addCategoryBtn');
        if (addBtn) addBtn.style.display = 'none';
    }
    
    closeModal('newCategoryModal');
    // Возвращаем фокус на модальное окно операции
    const txModal = document.getElementById('transactionModal');
    if (txModal && !txModal.classList.contains('active')) openModal(txModal.id);
    showAlert(`Статья "${name}" создана`, 'success');
}

function saveNewCounterparty() {
    const name = document.getElementById('newCounterpartyName').value.trim();
    const inn = document.getElementById('newCounterpartyINN').value.trim();
    const kpp = document.getElementById('newCounterpartyKPP').value.trim();
    
    if (!name) {
        showAlert('Введите название контрагента', 'error');
        return;
    }
    
    if (counterparties.find(cp => cp.name === name)) {
        showAlert('Контрагент с таким названием уже существует', 'error');
        return;
    }
    
    counterparties.push({
        name: name,
        inn: inn,
        kpp: kpp
    });
    
    saveLocalData();
    updateCounterpartiesList();
    renderCounterpartiesList();
    
    // Выбираем в форме операции
    const counterpartyInput = document.getElementById('transactionCounterparty');
    if (counterpartyInput) {
        counterpartyInput.value = name;
        // Скрываем кнопку добавить
        const addBtn = document.getElementById('addCounterpartyBtn');
        if (addBtn) addBtn.style.display = 'none';
    }
    
    closeModal('newCounterpartyModal');
    // Возвращаем фокус на модальное окно операции
    const txModal3 = document.getElementById('transactionModal');
    if (txModal3 && !txModal3.classList.contains('active')) openModal(txModal3.id);
    showAlert(`Контрагент "${name}" создан`, 'success');
}

// ============================================
// ЗАДАЧА 1: Переключение подвкладок настроек
// ============================================

function switchSettingsTab(tabName, element) {
    // Убираем active у всех подвкладок
    document.querySelectorAll('.settings-tab').forEach(tab => {
        tab.classList.remove('active');
    });
    
    // Добавляем active к выбранной
    if (element) {
        element.classList.add('active');
    }
    
    // Скрываем все содержимое подвкладок
    document.querySelectorAll('.settings-tab-content').forEach(content => {
        content.classList.remove('active');
        content.style.display = 'none';
    });
    // Явно скрываем history если не она выбрана
    const historyDiv = document.getElementById('settings-history');
    if (historyDiv && tabName !== 'history') historyDiv.style.display = 'none';

    // Показываем нужное содержимое
    const targetContent = document.getElementById('settings-' + tabName);
    if (targetContent) {
        targetContent.classList.add('active');
        targetContent.style.display = 'block';
    }
    // Инициализируем специфичные вкладки
    if (tabName === 'data') { initCleanupSettings(); requestAnimationFrame(() => { _compressExistingBackups(); renderHistoryTab(); _updateDemoDataButton(); }); }
    if (tabName === 'automation') renderAutomationRules();
}

// ============================================
// Переключение подвкладок аналитики
// ============================================

function switchAnalyticsTab(tabName, element) {
    // Убираем active у всех подвкладок (используем settings-tab класс для единого дизайна)
    document.querySelectorAll('#analytics .settings-tab').forEach(tab => {
        tab.classList.remove('active');
    });
    
    // Добавляем active к выбранной
    if (element) {
        element.classList.add('active');
    }
    
    // Скрываем все содержимое подвкладок
    document.querySelectorAll('.analytics-tab-content').forEach(content => {
        content.style.display = 'none';
    });
    
    // Показываем нужное содержимое
    const targetContent = document.getElementById('analytics-' + tabName);
    if (targetContent) {
        targetContent.style.display = 'block';
    }
}
// ============================================================
// Сопоставление фактической операции с плановой-двойником
// Возвращает индекс плановой операции или -1
// ============================================================
function findMatchingPlanned(factTransaction) {
    const { type, amount, counterparty, description, date, account } = factTransaction;
    const factDate = new Date(date);
    const AMOUNT_TOLERANCE = 0.05; // 5%
    const DATE_TOLERANCE_DAYS = 15;

    let bestIdx = -1;
    let bestScore = 0;

    for (let i = 0; i < transactions.length; i++) {
        const t = transactions[i];
        if (!t.isPlanned) continue;
        if (t.type !== type) continue;

        // Сумма: ±5%
        const amountDiff = Math.abs(t.amount - amount) / (amount || 1);
        if (amountDiff > AMOUNT_TOLERANCE) continue;

        // Дата: ±15 дней
        const tDate = new Date(t.date);
        const daysDiff = Math.abs((factDate - tDate) / 86400000);
        if (daysDiff > DATE_TOLERANCE_DAYS) continue;

        // Счёт совпадает (если указан)
        if (account && t.account && t.account !== account) continue;

        // Считаем score совпадения
        let score = 0;

        // Контрагент — главный критерий
        const tCounterparty = (t.counterparty || '').toLowerCase().trim();
        const fCounterparty = (counterparty || '').toLowerCase().trim();
        if (tCounterparty && fCounterparty) {
            if (tCounterparty === fCounterparty) score += 50;
            else if (tCounterparty.includes(fCounterparty) || fCounterparty.includes(tCounterparty)) score += 30;
        }

        // Описание
        const tDesc = (t.description || '').toLowerCase().trim();
        const fDesc = (description || '').toLowerCase().trim();
        if (tDesc && fDesc && (tDesc.includes(fDesc.slice(0, 10)) || fDesc.includes(tDesc.slice(0, 10)))) {
            score += 20;
        }

        // Чем ближе дата — тем лучше
        score += Math.round((DATE_TOLERANCE_DAYS - daysDiff) * 2);
        // Чем точнее сумма — тем лучше
        score += Math.round((AMOUNT_TOLERANCE - amountDiff) * 100);

        if (score > bestScore) {
            bestScore = score;
            bestIdx = i;
        }
    }

    // Минимальный порог: контрагент или описание должны совпасть
    return bestScore >= 30 ? bestIdx : -1;
}

// Применяет фактическую операцию к плановой (превращает план в факт)
function applyFactToPlanned(plannedIdx, factData) {
    const planned = transactions[plannedIdx];
    // Не затираем статью и проект плановой операции если в импорте они пустые
    const merged = {
        ...planned,
        ...factData,
        id: planned.id,           // сохраняем id плановой
        isPlanned: false,          // теперь это факт
        originalPlannedDate: planned.date,  // запоминаем плановую дату
        matchedFromImport: true,
        category: factData.category || planned.category || '',
        project:  factData.project  || planned.project  || '',
    };
    transactions[plannedIdx] = merged;
    return transactions[plannedIdx];
}



// ============================================================
// AUTOMATION RULES ENGINE
// ============================================================

// State for the modal editor
let _autoEditId = null;        // null = new rule, string = editing existing
let _autoConditionMode = 'any'; // 'any' = хотя бы одно, 'all' = все условия
let _autoConditions = [];      // [{field, operator, value}]
let _autoActions = [];         // [{type, value}]

// Field options for conditions
const AUTO_FIELDS = [
    { value: 'description', label: 'Назначение платежа' },
    { value: 'counterparty', label: 'Название контрагента' },
    { value: 'category',    label: 'Статья' },
    { value: 'project',     label: 'Проект' },
    { value: 'account',     label: 'Счет' },
    { value: 'amount',      label: 'Сумма' },
    { value: 'type',        label: 'Тип операции' },
];

const AUTO_OPERATORS = [
    { value: 'contains',    label: 'Содержит' },
    { value: 'equals',      label: 'Равно' },
    { value: 'startsWith',  label: 'Начинается с' },
    { value: 'notContains', label: 'Не содержит' },
];

// Action types
const AUTO_ACTION_TYPES = [
    { value: 'setCategory',    label: 'Назначить статью расходов' },
    { value: 'setIncomeCategory', label: 'Назначить статью доходов' },
    { value: 'setProject',     label: 'Назначить проект' },
    { value: 'setCounterparty',label: 'Назначить контрагента' },
];

// Helper: no-op, mode is already set via onchange
function updateAutomationModeLabel() {}

// ── Rule list renderer ──────────────────────────────────────
function renderAutomationRules() {
    const container = document.getElementById('automationRulesList');
    if (!container) return;

    if (!automationRules.length) {
        container.innerHTML = `
            <div style="padding:40px; text-align:center; color:#94a3b8;">
                <div style="font-size:40px; margin-bottom:12px;">⚡</div>
                <div style="font-size:15px; font-weight:500; margin-bottom:6px;">Нет правил автоматизации</div>
                <div style="font-size:13px;">Нажмите «Добавить правило» чтобы создать первое правило</div>
            </div>`;
        return;
    }

    container.innerHTML = automationRules.map((rule, idx) => {
        const mode = rule.conditionMode || 'any';
        const joinWord = mode === 'all' ? ' <span style="color:#94a3b8">и</span> ' : ' <span style="color:#94a3b8">или</span> ';
        const condText = rule.conditions.map(c => {
            const fLabel = (AUTO_FIELDS.find(f => f.value === c.field) || {}).label || c.field;
            const oLabel = (AUTO_OPERATORS.find(o => o.value === c.operator) || {}).label || c.operator;
            return `<b>${fLabel}</b> ${oLabel.toLowerCase()} <b>${c.value}</b>`;
        }).join(joinWord);

        const actText = rule.actions.map(a => {
            const tLabel = (AUTO_ACTION_TYPES.find(t => t.value === a.type) || {}).label || a.type;
            return `${tLabel} <b>${a.value}</b>`;
        }).join(', ');

        const aiLabel = rule.source === 'ai_categorization'
            ? `<span style="display:inline-flex;align-items:center;gap:3px;padding:1px 7px;background:#eef2ff;color:#4f46e5;border-radius:20px;font-size:11px;font-weight:500;margin-left:6px;">✦ ИИ импорт</span>`
            : rule.source === 'ai_modal'
            ? `<span style="display:inline-flex;align-items:center;gap:3px;padding:1px 7px;background:#f0fdf4;color:#16a34a;border-radius:20px;font-size:11px;font-weight:500;margin-left:6px;">✦ ИИ ред.</span>`
            : '';

        return `
        <div style="display:grid; grid-template-columns:36px 1fr; align-items:start; padding:16px 20px; border-bottom:1px solid #f1f5f9; cursor:pointer; transition:background .15s;"
             onmouseenter="this.style.background='#f8fafc'" onmouseleave="this.style.background=''"
             onclick="openAutomationModal('${rule.id}')">
            <div style="padding-top:2px;">
                <input type="checkbox" onclick="event.stopPropagation()" style="cursor:pointer;">
            </div>
            <div style="font-size:14px; line-height:1.6; color:#334155;">
                Если ${condText}, назнач${rule.actions.length === 1 ? 'ь' : 'ить'} ${actText}${aiLabel}
            </div>
        </div>`;
    }).join('');
}

// ── Open/close modal ────────────────────────────────────────
function openAutomationModal(ruleId) {
    _autoEditId = ruleId || null;
    _autoConditions = [];
    _autoActions = [];

    if (ruleId) {
        const rule = automationRules.find(r => r.id === ruleId);
        if (!rule) return;
        _autoConditions = rule.conditions.map(c => ({...c}));
        _autoActions    = rule.actions.map(a => ({...a}));
        _autoConditionMode = rule.conditionMode || 'any';
        document.getElementById('automationModalTitle').textContent = 'Редактировать правило';
        document.getElementById('automationDeleteBtn').style.display = '';
        document.getElementById('automationApplyToExisting').checked = false;
    } else {
        document.getElementById('automationModalTitle').textContent = 'Добавить правило автоматизации';
        document.getElementById('automationDeleteBtn').style.display = 'none';
        document.getElementById('automationApplyToExisting').checked = false;
        _autoConditionMode = 'any';
        // Add one empty condition and action by default
        _autoConditions.push({ field: 'description', operator: 'contains', value: '' });
        _autoActions.push({ type: 'setCategory', value: '' });
    }

    renderAutomationConditions();
    renderAutomationActions();
    // Sync condition mode dropdown
    const modeSelect = document.getElementById('automationConditionMode');
    if (modeSelect) modeSelect.value = _autoConditionMode;
    openModal('automationModal');
}

// ── Conditions renderer ─────────────────────────────────────
function renderAutomationConditions() {
    const list = document.getElementById('automationConditionsList');
    const fieldOptions = AUTO_FIELDS.map(f =>
        `<option value="${f.value}">${f.label}</option>`).join('');
    const opOptions = AUTO_OPERATORS.map(o =>
        `<option value="${o.value}">${o.label}</option>`).join('');

    list.innerHTML = _autoConditions.map((cond, i) => `
        <div style="display:flex; flex-wrap:wrap; gap:6px; align-items:center;">
            <select onchange="_autoConditions[${i}].field=this.value; updateAutomationWarning()"
                style="padding:7px 10px; border:1px solid #e2e8f0; border-radius:6px; font-size:13px; background:white; flex:1; min-width:140px;">
                ${AUTO_FIELDS.map(f => `<option value="${f.value}" ${cond.field===f.value?'selected':''}>${f.label}</option>`).join('')}
            </select>
            <select onchange="_autoConditions[${i}].operator=this.value; updateAutomationWarning()"
                style="padding:7px 10px; border:1px solid #e2e8f0; border-radius:6px; font-size:13px; background:white; flex:1; min-width:110px;">
                ${AUTO_OPERATORS.map(o => `<option value="${o.value}" ${cond.operator===o.value?'selected':''}>${o.label}</option>`).join('')}
            </select>
            <input type="text" value="${cond.value || ''}"
                oninput="_autoConditions[${i}].value=this.value; updateAutomationWarning()"
                placeholder="значение..."
                style="padding:7px 10px; border:1px solid #e2e8f0; border-radius:6px; font-size:13px; flex:2; min-width:120px;">
            <button onclick="removeAutomationCondition(${i})"
                style="background:none; border:none; color:#94a3b8; font-size:16px; cursor:pointer; padding:2px; line-height:1;">×</button>
        </div>`).join('');

    updateAutomationWarning();
}

function addAutomationCondition() {
    _autoConditions.push({ field: 'description', operator: 'contains', value: '' });
    renderAutomationConditions();
}

function removeAutomationCondition(idx) {
    _autoConditions.splice(idx, 1);
    renderAutomationConditions();
}

function updateAutomationWarning() {
    const warn = document.getElementById('automationWarning');
    if (!warn) return;
    const hasShortValue = _autoConditions.some(c => c.value && c.value.length < 4);
    const hasMany = _autoConditions.length > 3;
    warn.style.display = (hasShortValue || hasMany) ? '' : 'none';
}

// ── Actions renderer ────────────────────────────────────────
function renderAutomationActions() {
    const list = document.getElementById('automationActionsList');

    list.innerHTML = _autoActions.map((act, i) => {
        const typeOpts = AUTO_ACTION_TYPES.map(t =>
            `<option value="${t.value}" ${act.type===t.value?'selected':''}>${t.label}</option>`).join('');

        let valueSelect = '';
        if (act.type === 'setCategory') {
            const opts = categories.filter(c => c.type === 'expense').map(c =>
                `<option value="${c.name}" ${act.value===c.name?'selected':''}>${c.name}</option>`).join('');
            valueSelect = `<select onchange="_autoActions[${i}].value=this.value"
                style="padding:7px 10px; border:1px solid #e2e8f0; border-radius:6px; font-size:13px; flex:1; background:white;">
                <option value="">— выберите статью —</option>${opts}</select>`;
        } else if (act.type === 'setIncomeCategory') {
            const opts = categories.filter(c => c.type === 'income').map(c =>
                `<option value="${c.name}" ${act.value===c.name?'selected':''}>${c.name}</option>`).join('');
            valueSelect = `<select onchange="_autoActions[${i}].value=this.value"
                style="padding:7px 10px; border:1px solid #e2e8f0; border-radius:6px; font-size:13px; flex:1; background:white;">
                <option value="">— выберите статью —</option>${opts}</select>`;
        } else if (act.type === 'setProject') {
            const opts = projects.map(p =>
                `<option value="${p}" ${act.value===p?'selected':''}>${p}</option>`).join('');
            valueSelect = `<select onchange="_autoActions[${i}].value=this.value"
                style="padding:7px 10px; border:1px solid #e2e8f0; border-radius:6px; font-size:13px; flex:1; background:white;">
                <option value="">— выберите проект —</option>${opts}</select>`;
        } else if (act.type === 'setCounterparty') {
            const opts = counterparties.map(cp => {
                const name = typeof cp === 'string' ? cp : cp.name;
                return `<option value="${name}" ${act.value===name?'selected':''}>${name}</option>`;
            }).join('');
            valueSelect = `<select onchange="_autoActions[${i}].value=this.value"
                style="padding:7px 10px; border:1px solid #e2e8f0; border-radius:6px; font-size:13px; flex:1; background:white;">
                <option value="">— выберите контрагента —</option>${opts}</select>`;
        }

        return `
        <div style="display:flex; gap:6px; align-items:center;">
            <select onchange="_autoActions[${i}].type=this.value; renderAutomationActions()"
                style="padding:7px 10px; border:1px solid #e2e8f0; border-radius:6px; font-size:13px; background:white; min-width:210px;">
                ${typeOpts}
            </select>
            ${valueSelect}
            <button onclick="removeAutomationAction(${i})"
                style="background:none; border:none; color:#94a3b8; font-size:16px; cursor:pointer; padding:2px; flex-shrink:0; line-height:1;">×</button>
        </div>`;
    }).join('');
}

function addAutomationAction() {
    _autoActions.push({ type: 'setCategory', value: '' });
    renderAutomationActions();
}

function removeAutomationAction(idx) {
    _autoActions.splice(idx, 1);
    renderAutomationActions();
}

// ── Save / Delete rule ──────────────────────────────────────
function saveAutomationRule() {
    if (!_autoConditions.length) {
        showAlert('Добавьте хотя бы одно условие', 'error'); return;
    }
    if (_autoConditions.some(c => !c.value.trim())) {
        showAlert('Заполните значение для всех условий', 'error'); return;
    }
    if (!_autoActions.length) {
        showAlert('Добавьте хотя бы одно действие', 'error'); return;
    }
    if (_autoActions.some(a => !a.value)) {
        showAlert('Выберите значение для всех действий', 'error'); return;
    }

    const applyToExisting = document.getElementById('automationApplyToExisting').checked;

    if (_autoEditId) {
        const idx = automationRules.findIndex(r => r.id === _autoEditId);
        if (idx !== -1) {
            automationRules[idx].conditionMode = _autoConditionMode;
            automationRules[idx].conditions = _autoConditions;
            automationRules[idx].actions    = _autoActions;
        }
    } else {
        automationRules.push({
            id: 'auto_' + Date.now(),
            conditionMode: _autoConditionMode,
            conditions: _autoConditions,
            actions:    _autoActions,
            createdAt:  new Date().toISOString()
        });
    }

    // Apply to existing transactions if checkbox is checked
    if (applyToExisting) {
        const rule = _autoEditId
            ? automationRules.find(r => r.id === _autoEditId)
            : automationRules[automationRules.length - 1];
        const applied = applyAutomationRule(rule, transactions);
        showAlert(`Правило сохранено. Применено к ${applied} существующим операциям.`, 'success');
    } else {
        showAlert('Правило автоматизации сохранено', 'success');
    }

    saveLocalData();
    closeModal('automationModal');
    renderAutomationRules();
    renderTransactions();
    renderDashboard();
}

function deleteAutomationRule() {
    if (!_autoEditId) return;
    if (!confirm('Удалить это правило автоматизации?')) return;
    automationRules = automationRules.filter(r => r.id !== _autoEditId);
    saveLocalData();
    closeModal('automationModal');
    renderAutomationRules();
    showAlert('Правило удалено', 'info');
}

// ── Core engine: check one transaction against one rule ─────
function matchesAutomationRule(transaction, rule) {
    if (!rule.conditions || !rule.conditions.length) return false;
    const mode = rule.conditionMode || 'any';
    const matcher = cond => {
        const condVal = String(cond.value || '').trim().toLowerCase();
        if (!condVal) return false; // пустое значение условия — не совпадение
        const fieldVal = String(transaction[cond.field] || '').toLowerCase();
        switch (cond.operator) {
            case 'contains':    return fieldVal.includes(condVal);
            case 'equals':      return fieldVal === condVal;
            case 'startsWith':  return fieldVal.startsWith(condVal);
            case 'notContains': return !fieldVal.includes(condVal);
            default:            return false;
        }
    };
    // 'all' = все условия (AND), 'any' = хотя бы одно (OR)
    return mode === 'all' ? rule.conditions.every(matcher) : rule.conditions.some(matcher);
}

function applyActionsToTransaction(transaction, rule) {
    rule.actions.forEach(action => {
        switch (action.type) {
            case 'setCategory':
            case 'setIncomeCategory':
                if (!transaction.category) transaction.category = action.value;
                break;
            case 'setProject':
                if (!transaction.project) transaction.project = action.value;
                break;
            case 'setCounterparty':
                if (!transaction.counterparty) transaction.counterparty = action.value;
                break;
        }
    });
}

// Apply a single rule to an array of transactions, return count applied
function applyAutomationRule(rule, txArray) {
    let count = 0;
    txArray.forEach(t => {
        if (t.isSplit) return; // не применяем к разбитым контейнерам
        if (matchesAutomationRule(t, rule)) {
            const before = JSON.stringify({c: t.category, p: t.project, cp: t.counterparty});
            applyActionsToTransaction(t, rule);
            const after  = JSON.stringify({c: t.category, p: t.project, cp: t.counterparty});
            if (before !== after) count++;
        }
    });
    return count;
}

// Apply ALL rules to a single transaction (called on import)
function applyAutomationRulesToTransaction(transaction, skipAIRules) {
    if (!automationRules.length) return;
    if (transaction.isSplit) return;
    automationRules.forEach(rule => {
        // During import, skip rules created by AI categorization/modal
        if (skipAIRules && (rule.source === 'ai_categorization' || rule.source === 'ai_modal')) return;
        if (matchesAutomationRule(transaction, rule)) {
            applyActionsToTransaction(transaction, rule);
        }
    });
}

// ── Preview ─────────────────────────────────────────────────
function previewAutomationRule() {
    const rule = { conditionMode: _autoConditionMode, conditions: _autoConditions, actions: _autoActions };
    const matched = transactions.filter(t => !t.isSplit && matchesAutomationRule(t, rule));

    const container = document.getElementById('automationPreviewContent');
    if (!matched.length) {
        container.innerHTML = '<div style="text-align:center;color:#94a3b8;padding:30px;">Нет операций, попадающих под это правило</div>';
    } else {
        container.innerHTML = `
            <p style="color:#64748b;margin-bottom:12px;font-size:13px;">Найдено <b>${matched.length}</b> операций</p>
            <div style="overflow-x:auto;">
            <table style="width:100%;border-collapse:collapse;font-size:13px;">
                <thead><tr style="background:#f8fafc;border-bottom:1px solid #e2e8f0;">
                    <th style="text-align:left;padding:8px 12px;">Дата</th>
                    <th style="text-align:left;padding:8px 12px;">Контрагент</th>
                    <th style="text-align:left;padding:8px 12px;">Назначение</th>
                    <th style="text-align:right;padding:8px 12px;">Сумма</th>
                    <th style="text-align:left;padding:8px 12px;">Статья</th>
                    <th style="text-align:left;padding:8px 12px;">Проект</th>
                </tr></thead>
                <tbody>
                ${matched.slice(0, 50).map(t => `
                    <tr style="border-bottom:1px solid #f1f5f9;">
                        <td style="padding:8px 12px;white-space:nowrap;">${t.date || ''}</td>
                        <td style="padding:8px 12px;">${t.counterparty || '—'}</td>
                        <td style="padding:8px 12px;max-width:200px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">${t.description || '—'}</td>
                        <td style="padding:8px 12px;text-align:right;color:${t.type==='income'?'#10b981':'#ef4444'};">${formatCurrency(t.amount)}</td>
                        <td style="padding:8px 12px;">${t.category || '—'}</td>
                        <td style="padding:8px 12px;">${t.project || '—'}</td>
                    </tr>`).join('')}
                ${matched.length > 50 ? `<tr><td colspan="6" style="padding:8px 12px;color:#94a3b8;text-align:center;">... и ещё ${matched.length-50} операций</td></tr>` : ''}
                </tbody>
            </table></div>`;
    }
    openModal('automationPreviewModal');
}



// ============================================================

// AI CHAT ASSISTANT
// ============================================================

// AI-чат удалён. Используются только дашборд-инсайты через Worker.
// Stub-функции для обратной совместимости (могут вызываться из старого кода)
function aiSendMessage() {}
function aiAskQuick() {}
function aiClearChat() {}
function aiAddMessage() { return null; }



// ============================================================
// AI SMART CATEGORIZATION — extended: category + project + counterparty + split
// ============================================================

const AI_CATEG_LEARNED_KEY = 'aiCategLearned';

// Learned structure: { norm_desc: { category, project, counterparty, splits:[{pct,category,project}] } }
function aiCategGetLearned() { return {}; }
function aiCategSaveLearned() {}

// Missing variable for AI tips load state
let _aiDashTipsLoaded = false;

// Onboarding check
function checkAndShowOnboarding() {
    if (localStorage.getItem('onboarding_done')) return;
    if (transactions && transactions.length > 0) {
        localStorage.setItem('onboarding_done', '1');
        return;
    }
    // No onboarding UI in this version — just mark as done
    localStorage.setItem('onboarding_done', '1');
}

// Demo data button visibility
function _updateDemoDataButton() {
    const btn = document.getElementById('deleteDemoBtn');
    if (!btn) return;
    const hasDemo = localStorage.getItem('isDemoData') === '1' && transactions.some(t => t.createdName === 'Демо');
    const hasReal = transactions.some(t => t.createdName !== 'Демо' && t.createdName !== null);
    btn.style.display = (hasDemo && !hasReal) ? 'flex' : 'none';
}

// saveDeepseekKey и testDeepseekKey удалены — прямой ключ не используется.
// Все AI-запросы идут через Cloudflare Worker (ключ хранится в env воркера).

function aiUpdateProStatus() {
    const badge = document.getElementById('aiProBadge');
    const statusText = document.getElementById('aiProStatusText');
    const actionBtn = document.getElementById('aiProActionBtn');
    // Dashboard header elements
    const dashBadge = document.getElementById('aiProDashBadge');
    const dashConnectBtn = document.getElementById('aiProDashConnectBtn');
    const refreshBtn = document.getElementById('aiTipsRefreshBtn');

    const connected = aiProIsConnected();

    // Sidebar status block
    if (badge && statusText && actionBtn) {
        if (connected) {
            badge.textContent = '● подключён';
            badge.style.background = '#dcfce7';
            badge.style.color = '#15803d';
            statusText.textContent = 'Умные инсайты активны. ИИ анализирует ваши данные.';
            actionBtn.textContent = 'Настройки AI PRO';
            actionBtn.style.background = '#f1f5f9';
            actionBtn.style.color = '#475569';
            actionBtn.style.border = '1px solid #e2e8f0';
        } else {
            badge.textContent = '○ не подключён';
            badge.style.background = '#f1f5f9';
            badge.style.color = '#94a3b8';
            statusText.textContent = 'Базовый режим. Напишите в бот и получите ссылку подключения.';
            actionBtn.textContent = '→ Подключить AI PRO';
            actionBtn.style.background = 'linear-gradient(135deg, #667eea 0%, #764ba2 100%)';
            actionBtn.style.color = 'white';
            actionBtn.style.border = 'none';
        }
    }

    // Dashboard tips header + footer
    if (dashBadge) dashBadge.style.display = connected ? 'inline' : 'none';
    if (dashConnectBtn) dashConnectBtn.style.display = connected ? 'none' : 'block';
    const settingsBtn = document.getElementById('aiProSettingsBtn');
    if (settingsBtn) settingsBtn.style.display = connected ? 'inline' : 'none';
    const dashFooter = document.getElementById('aiProDashFooter');
    if (dashFooter) dashFooter.style.display = connected ? 'none' : 'block';
    if (refreshBtn) refreshBtn.style.marginLeft = 'auto';
}

function aiInitKeyField() {
    // Fill worker URL in pro modal if saved
    const workerInp = document.getElementById('aiProWorkerInput');
    if (workerInp) {
        workerInp.value = localStorage.getItem('aiProWorkerUrl') || '';
    }
    aiUpdateProStatus();
}

function aiLoadToggleState() {
    const btn = document.getElementById('aiSuggestBtn');
    if (btn) btn.style.display = 'none';
}

function aiSuggestCheckModal(transaction) {
    // Hide AI suggest button in transaction modal
    const btn = document.getElementById('aiSuggestBtn');
    const result = document.getElementById('aiSuggestResult');
    if (btn) btn.style.display = 'none';
    if (result) result.style.display = 'none';
    ['aiHintCat','aiHintProj','aiHintSplit'].forEach(id => {
        const el = document.getElementById(id);
        if (el) el.style.display = 'none';
    });
}


async function importFromTochka(file) {
    try {
        showAlert('Загрузка файла Точка Банк...', 'info');
        if (typeof XLSX === 'undefined') { showAlert('Библиотека XLSX не загружена', 'error'); return; }

        // Бекап перед импортом
        _doBackup('pre-import');

        const data = await file.arrayBuffer();
        const wb = XLSX.read(data, { type: 'array', cellDates: true });
        const ws = wb.Sheets[wb.SheetNames[0]];
        const rows = XLSX.utils.sheet_to_json(ws, { header: 1, defval: null, raw: true });

        // Row 0 = empty, Row 1 = headers, Row 2+ = data
        if (rows.length < 3) { showAlert('Файл пустой или неверный формат Точка Банк', 'error'); return; }

        // Detect account number from first data row col D (index 3)
        const accountNum = rows[2] && rows[2][3] ? String(rows[2][3]).slice(-4) : '';
        const accountName = accountNum ? `Точка ***${accountNum}` : 'Точка Банк';

        // Ensure account exists
        if (accountNum && !accounts.find(a => (typeof a === 'string' ? a : a.name) === accountName)) {
            accounts.push({ name: accountName, type: 'checking', currency: 'RUB', initialBalance: 0 });
        }

        const _importedTxIds = new Set();
        let added = 0, skipped = 0;
        const fmt = (v) => {
            if (!v && v !== 0) return '';
            // Excel serial number (raw:true returns number for dates)
            if (typeof v === 'number') {
                const d = new Date(Math.round((v - 25569) * 86400 * 1000));
                const y = d.getUTCFullYear(), mo = String(d.getUTCMonth()+1).padStart(2,'0'), dy = String(d.getUTCDate()).padStart(2,'0');
                return `${y}-${mo}-${dy}`;
            }
            if (v instanceof Date) {
                const y = v.getFullYear(), m = String(v.getMonth()+1).padStart(2,'0'), d = String(v.getDate()).padStart(2,'0');
                return `${y}-${m}-${d}`;
            }
            const s = String(v).trim();
            const dm = s.match(/^(\d{2})\.(\d{2})\.(\d{4})/);
            if (dm) return `${dm[3]}-${dm[2]}-${dm[1]}`;
            return s.slice(0,10);
        };
        const toNum = (v) => {
            if (v === null || v === undefined || v === '') return 0;
            if (typeof v === 'number') return v;
            return parseFloat(String(v).replace(/[\s\u00a0]/g,'').replace(',','.')) || 0;
        };

        for (let i = 2; i < rows.length; i++) {
            const row = rows[i];
            if (!row || !row[2]) continue; // skip empty

            const date = fmt(row[2]);          // C = Дата операции
            const counterparty = row[4] ? String(row[4]).replace(/\n/g,' ').trim() : '';
            const debit = toNum(row[10]);       // K = Списание
            const credit = toNum(row[11]);      // L = Зачисление
            const desc = row[12] ? String(row[12]).trim() : '';

            if (debit === 0 && credit === 0) continue;
            const amount = debit > 0 ? debit : credit;
            const type = debit > 0 ? 'expense' : 'income';

            // Dedup: date + amount + account + description (тип не проверяем —
            // transfer и expense/income считаются дублями одной операции)
            const isDup = transactions.some(t =>
                t.date === date && Math.abs(t.amount - amount) < 0.01 &&
                t.account === accountName && t.description === desc
            );
            if (isDup) { skipped++; continue; }

            const tx = {
                id: Date.now() * 1000 + added + Math.floor(Math.random() * 100),
                date, accrualDate: date, type, amount,
                account: accountName, counterparty, description: desc,
                category: '', project: '', isPlanned: false,
            };
            applyAutomationRulesToTransaction(tx, true);
            transactions.push(tx);
            _importedTxIds.add(tx.id);
            added++;
        }

        if (added === 0 && skipped === 0) { showAlert('В файле не найдено операций. Проверьте формат файла.', 'warning'); return; }
        if (added === 0) { showAlert(`Все ${skipped} операций уже есть (дубли). Новых операций не добавлено.`, 'info'); return; }

        localStorage.removeItem('isDemoData');
        selectDpPreset('tx', 'all');
        selectDpPreset('dash', 'all');
        saveLocalData();
        updateFilters();
        const accFt = document.getElementById('accountFilter');
        if (accFt) accFt.value = '';
        const typeFt = document.getElementById('typeFilter');
        if (typeFt) typeFt.value = '';
        const statusFt = document.getElementById('statusFilter');
        if (statusFt) statusFt.value = 'all';
        renderTransactions(); renderDashboard();
        window._lastImportedTxIds = _importedTxIds;
        showAlert(`✅ Точка Банк: импортировано ${added} операций${skipped ? `, пропущено дублей: ${skipped}` : ''}`, 'success');
        } catch (e) {
        console.error('Ошибка импорта Точка Банк:', e);
        showAlert('Ошибка импорта Точка Банк: ' + e.message, 'error');
    }
}


// ============================================================
// ИМПОРТ ИЗ СБЕРБИЗНЕС
// Формат: строки 1-15 = шапка, строка 10 col E = номер счёта,
//         строка 16 = заголовки, строки 17+ = данные до "Всего документов:"
// Колонки: B=Дата, O=Сумма по дебету (расход), P=Сумма по кредиту (доход)

function aiShowDashTips() {
    const panel = document.getElementById('aiDashTips');
    if (!panel) return;
    panel.style.display = 'block';
    aiUpdateProStatus();
    if (!_aiDashTipsLoaded) aiRefreshDashTips();
}

async function aiRefreshDashTips() {
    const content = document.getElementById('aiDashTipsContent');
    const btn = document.getElementById('aiTipsRefreshBtn');
    if (!content) return;

    content.innerHTML = '<div style="color:#94a3b8;font-size:12px;text-align:center;padding:20px 0;">✦ Анализирую...</div>';
    if (btn) { btn.style.opacity = '0.4'; btn.disabled = true; }

    try {
        // ── Данные ──
        const now = new Date();
        const fmt = n => Math.round(n).toLocaleString('ru');
        const thisMonth = now.toISOString().slice(0, 7);
        const lastMonth = new Date(now.getFullYear(), now.getMonth()-1, 1).toISOString().slice(0,7);
        const excluded = new Set(categories.filter(c=>c.excludeFromPL).map(c=>c.name));
        const actual = transactions.filter(t => !t.isPlanned && !t.isSplit && t.type !== 'transfer');
        const pl = actual.filter(t => !excluded.has(t.category));

        const mInc = m => pl.filter(t=>t.type==='income' && (t.accrualDate||t.date||'').startsWith(m)).reduce((s,t)=>s+t.amount,0);
        const mExp = m => pl.filter(t=>t.type==='expense' && (t.accrualDate||t.date||'').startsWith(m)).reduce((s,t)=>s+t.amount,0);
        const thisInc = mInc(thisMonth), thisExp = mExp(thisMonth);
        const lastInc = mInc(lastMonth), lastExp = mExp(lastMonth);

        const projMap = {};
        pl.forEach(t => {
            if (!t.project) return;
            if (!projMap[t.project]) projMap[t.project]={inc:0,exp:0};
            if (t.type==='income') projMap[t.project].inc+=t.amount;
            else if (t.type==='expense') projMap[t.project].exp+=t.amount;
        });
        const projStats = Object.entries(projMap).map(([n,d])=>({
            name:n, profit:d.inc-d.exp, inc:d.inc, exp:d.exp,
            margin: d.inc>0 ? Math.round((d.inc-d.exp)/d.inc*100) : (d.exp>0?-100:0)
        })).sort((a,b)=>b.profit-a.profit);

        const catMap = {};
        pl.filter(t=>t.type==='expense' && (t.date||'').startsWith(thisMonth)).forEach(t=>{
            catMap[t.category||'Без категории']=(catMap[t.category||'Без категории']||0)+t.amount;
        });
        const topCat = Object.entries(catMap).sort((a,b)=>b[1]-a[1]);

        // ── Генерируем шаблонные советы ──
        const tips = [];

        // 1. Прибыль месяца vs прошлый
        const profit = thisInc - thisExp;
        const lastProfit = lastInc - lastExp;
        if (thisInc > 0 || thisExp > 0) {
            const margin = thisInc > 0 ? Math.round(profit/thisInc*100) : 0;
            const delta = lastInc > 0 ? Math.round((thisInc-lastInc)/lastInc*100) : null;
            const icon = profit >= 0 ? '🟢' : '🔴';
            const trend = delta !== null ? ` (${delta>0?'▲':'▼'}${Math.abs(delta)}% к прошлому месяцу)` : '';
            tips.push({
                icon,
                title: `Результат месяца`,
                text: `Доход ${fmt(thisInc)} ₽, расход ${fmt(thisExp)} ₽, прибыль ${fmt(profit)} ₽ (${margin}%)${trend}.`
            });
        }

        // 2. Лучший проект
        if (projStats.length > 0) {
            const best = projStats[0];
            const worst = projStats[projStats.length-1];
            const bestTxt = `${best.name}: прибыль ${fmt(best.profit)} ₽ (маржа ${best.margin}%)`;
            const worstTxt = worst.profit < 0 ? `. Убыточный: ${worst.name} (${fmt(worst.profit)} ₽)` : '';
            tips.push({
                icon: '🏆',
                title: 'Лидер по прибыли',
                text: bestTxt + worstTxt
            });
        }

        // 3. Топ расход месяца
        if (topCat.length > 0) {
            const top = topCat[0];
            const pct = thisExp > 0 ? Math.round(top[1]/thisExp*100) : 0;
            tips.push({
                icon: '📊',
                title: 'Главная статья расходов',
                text: `«${top[0]}» — ${fmt(top[1])} ₽ (${pct}% от расходов месяца).`
            });
        }

        // 4. Кассовый разрыв
        const todayStr = now.toISOString().slice(0,10);
        const in30 = new Date(now); in30.setDate(in30.getDate()+30);
        const upcoming = transactions.filter(t=>t.isPlanned&&!t.isSplit&&t.date>=todayStr&&t.date<=in30.toISOString().slice(0,10));
        const planInc = upcoming.filter(t=>t.type==='income').reduce((s,t)=>s+t.amount,0);
        const planExp = upcoming.filter(t=>t.type==='expense').reduce((s,t)=>s+t.amount,0);
        if (upcoming.length > 0) {
            const gap = planInc - planExp;
            tips.push({
                icon: gap >= 0 ? '📅' : '⚠️',
                title: 'Плановый баланс (30 дней)',
                text: `Ожидается ${fmt(planInc)} ₽ поступлений и ${fmt(planExp)} ₽ расходов. ${gap < 0 ? 'Возможен кассовый разрыв ' + fmt(-gap) + ' ₽.' : 'Баланс положительный.'}`
            });
        }

        // ── Если AI PRO подключён — делаем реальный запрос ──
        if (aiProIsConnected()) {
            const endpoint = aiProGetEndpoint();
            const now2 = new Date();
            const fmt2 = n => Math.round(n).toLocaleString('ru');
            const excluded2 = new Set(categories.filter(c=>c.excludeFromPL).map(c=>c.name));
            const actual2 = transactions.filter(t => !t.isPlanned && !t.isSplit && t.type !== 'transfer');
            const pl2 = actual2.filter(t => !excluded2.has(t.category));
            const thisMonth2 = now2.toISOString().slice(0,7);
            const last6Start2 = new Date(now2.getFullYear(), now2.getMonth()-5, 1).toISOString().slice(0,7);

            // Monthly P&L last 6 months
            const mMap = {};
            pl2.forEach(t => {
                const m = (t.accrualDate||t.date||'').slice(0,7);
                if (!m || m < last6Start2) return;
                if (!mMap[m]) mMap[m] = {inc:0, exp:0};
                if (t.type==='income') mMap[m].inc += t.amount;
                else if (t.type==='expense') mMap[m].exp += t.amount;
            });
            const monthlyLines = Object.keys(mMap).sort().map(m => {
                const d = mMap[m]; const p = d.inc-d.exp;
                const mg = d.inc>0 ? (p/d.inc*100).toFixed(1) : '—';
                return `${m}: доход ${fmt2(d.inc)} ₽, расход ${fmt2(d.exp)} ₽, прибыль ${fmt2(p)} ₽ (маржа ${mg}%)`;
            }).join('\n');

            // All projects full P&L + monthly trend
            const pMap = {};
            pl2.forEach(t => {
                const p = t.project || '(без проекта)';
                if (!pMap[p]) pMap[p] = {inc:0, exp:0, months:{}};
                if (t.type==='income') pMap[p].inc += t.amount;
                else if (t.type==='expense') pMap[p].exp += t.amount;
                const m = (t.accrualDate||t.date||'').slice(0,7);
                if (m >= last6Start2) {
                    if (!pMap[p].months[m]) pMap[p].months[m] = {inc:0,exp:0};
                    if (t.type==='income') pMap[p].months[m].inc += t.amount;
                    else if (t.type==='expense') pMap[p].months[m].exp += t.amount;
                }
            });
            const projectLines = Object.entries(pMap)
                .sort((a,b)=>(b[1].inc-b[1].exp)-(a[1].inc-a[1].exp))
                .map(([name,d]) => {
                    const profit = d.inc-d.exp;
                    const mg = d.inc>0 ? (profit/d.inc*100).toFixed(1)+'%' : (d.exp>0?'-100%':'—');
                    const trend = Object.keys(d.months).sort().slice(-3)
                        .map(m=>`${m}: ${fmt2(d.months[m].inc-d.months[m].exp)} ₽`).join(', ');
                    return `${name}: доход ${fmt2(d.inc)} ₽, расход ${fmt2(d.exp)} ₽, прибыль ${fmt2(profit)} ₽, маржа ${mg}${trend?' | тренд 3мес: '+trend:''}`;
                }).join('\n');

            // Top counterparties
            const cpExp = {}, cpInc = {};
            actual2.forEach(t => {
                if (!t.counterparty) return;
                if (t.type==='expense') cpExp[t.counterparty] = (cpExp[t.counterparty]||0)+t.amount;
                if (t.type==='income')  cpInc[t.counterparty]  = (cpInc[t.counterparty]||0)+t.amount;
            });
            const topCpExp = Object.entries(cpExp).sort((a,b)=>b[1]-a[1]).slice(0,15)
                .map(([cp,a])=>`${cp}: ${fmt2(a)} ₽`).join('\n');
            const topCpInc = Object.entries(cpInc).sort((a,b)=>b[1]-a[1]).slice(0,10)
                .map(([cp,a])=>`${cp}: ${fmt2(a)} ₽`).join('\n');

            // Expense categories all-time
            const catExp = {};
            pl2.filter(t=>t.type==='expense').forEach(t => {
                catExp[t.category||'(без статьи)'] = (catExp[t.category||'(без статьи)']||0)+t.amount;
            });
            const catLines = Object.entries(catExp).sort((a,b)=>b[1]-a[1])
                .map(([c,a])=>`${c}: ${fmt2(a)} ₽`).join('\n');

            // Anomaly detection — transactions >5x average expense (excluding profit withdrawal categories)
            const totalExp2 = pl2.filter(t=>t.type==='expense').reduce((s,t)=>s+t.amount,0);
            const avgTx = totalExp2 / Math.max(pl2.filter(t=>t.type==='expense').length, 1);
            const anomalies = actual2.filter(t=>t.amount > avgTx*5 && t.type==='expense' && !excluded2.has(t.category))
                .sort((a,b)=>b.amount-a.amount).slice(0,8)
                .map(t=>`${t.date}|${fmt2(t.amount)} ₽|${t.category||'—'}|${t.counterparty||'—'}`.slice(0,110));

            // Month-over-month category spikes
            const lastMonth2 = new Date(now2.getFullYear(), now2.getMonth()-1, 1).toISOString().slice(0,7);
            const catThisM = {}, catLastM = {};
            pl2.filter(t=>t.type==='expense').forEach(t => {
                const m = (t.accrualDate||t.date||'').slice(0,7);
                const c = t.category||'(без статьи)';
                if (m===thisMonth2) catThisM[c]=(catThisM[c]||0)+t.amount;
                if (m===lastMonth2) catLastM[c]=(catLastM[c]||0)+t.amount;
            });
            const spikes = Object.entries(catThisM)
                .filter(([c,v]) => catLastM[c] && v/catLastM[c]>1.5)
                .sort((a,b)=>(b[1]/catLastM[b[0]])-(a[1]/catLastM[a[0]])).slice(0,5)
                .map(([c,v])=>`${c}: ${fmt2(v)} ₽ (было ${fmt2(catLastM[c])} ₽, +${Math.round(v/catLastM[c]*100-100)}%)`);

            // Account balances
            const accBal = {};
            accounts.forEach(a=>{ accBal[a.name]=parseFloat(a.initialBalance)||0; });
            transactions.filter(t=>!t.isSplit).forEach(t=>{
                if (t.type==='income'&&t.account) accBal[t.account]=(accBal[t.account]||0)+t.amount;
                else if (t.type==='expense'&&t.account) accBal[t.account]=(accBal[t.account]||0)-t.amount;
                else if (t.type==='transfer'){
                    if(t.fromAccount) accBal[t.fromAccount]=(accBal[t.fromAccount]||0)-t.amount;
                    if(t.toAccount)   accBal[t.toAccount]=(accBal[t.toAccount]||0)+t.amount;
                }
            });
            const knownA = new Set(accounts.map(a=>a.name));
            const accLines = Object.entries(accBal).filter(([a])=>knownA.has(a))
                .map(([a,b])=>`${a}: ${fmt2(b)} ₽`).join(', ');
            const totalCash2 = Object.entries(accBal).filter(([a])=>knownA.has(a)).reduce((s,[,b])=>s+b,0);

            // Upcoming planned
            const tod = now2.toISOString().slice(0,10);
            const in30 = new Date(now2); in30.setDate(in30.getDate()+30);
            const upcoming2 = transactions.filter(t=>t.isPlanned&&!t.isSplit&&t.date>=tod&&t.date<=in30.toISOString().slice(0,10));
            const planI = upcoming2.filter(t=>t.type==='income').reduce((s,t)=>s+t.amount,0);
            const planE = upcoming2.filter(t=>t.type==='expense').reduce((s,t)=>s+t.amount,0);

            // Categories marked as excluded from P&L (profit withdrawal, not anomalies)
            const excludedCatNames = [...excluded2];
            const excludedInfo = excludedCatNames.length
                ? `СТАТЬИ ИСКЛЮЧЁННЫЕ ИЗ P&L (вывод прибыли, не аномалии): ${excludedCatNames.join(', ')}`
                : 'Статей исключённых из P&L нет';

            const cfoContext = `Ты — опытный CFO, анализируешь реальные данные бизнеса. Отвечай ТОЛЬКО на русском языке. Используй ТОЛЬКО данные ниже.

ВАЖНО: Операции по статьям из раздела "Исключено из P&L" — это плановый вывод прибыли собственником, НЕ аномалии расходов. Не упоминай их как проблему.
${excludedInfo}

СЕГОДНЯ: ${tod}
ДЕНЬГИ НА СЧЕТАХ: ${accLines}
ИТОГО КЭША: ${fmt2(totalCash2)} ₽

═══ ПОМЕСЯЧНЫЙ P&L (6 мес.) ═══
${monthlyLines||'нет данных'}

═══ ВСЕ ПРОЕКТЫ — P&L + тренд ═══
${projectLines||'нет данных'}

═══ СТАТЬИ РАСХОДОВ (всё время) ═══
${catLines||'нет данных'}

═══ ТОП ПОСТАВЩИКИ (расходы) ═══
${topCpExp||'нет данных'}

═══ ТОП ИСТОЧНИКИ ДОХОДА ═══
${topCpInc||'нет данных'}

═══ АНОМАЛЬНЫЕ РАСХОДЫ (>5x среднего) ═══
${anomalies.length ? anomalies.join('\n') : 'аномалий не обнаружено'}

═══ ВСПЛЕСКИ РАСХОДОВ ПО СТАТЬЯМ (vs прошлый мес.) ═══
${spikes.length ? spikes.join('\n') : 'резких всплесков нет'}

═══ ПЛАН НА 30 ДНЕЙ ═══
Поступит: ${fmt2(planI)} ₽, расходов: ${fmt2(planE)} ₽, сальдо: ${fmt2(planI-planE)} ₽`;

            const cfoPrompt = `Сгенерируй ровно 6 инсайтов уровня CFO. Требования:
— Конкретные цифры из данных (не общие слова)
— Выявленная проблема ИЛИ аномалия ИЛИ риск ИЛИ возможность
— Практическое действие прямо сейчас
— Приоритет: сначала критичные риски и аномалии

ТОЛЬКО JSON без пояснений:
[{"icon":"эмодзи","title":"до 5 слов","text":"2-3 предложения с цифрами и рекомендацией"}]

Темы (не пропускать): динамика прибыли по месяцам, убыточные проекты, аномальные операции, кассовый разрыв, концентрация рисков у контрагентов, неэффективные статьи затрат.`;

            let aiTips = null;
            try {
                let response, data;
                if (endpoint.type === 'direct') {
                    response = await fetch('https://api.deepseek.com/v1/chat/completions', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'Authorization': `Bearer ${endpoint.key}` },
                        body: JSON.stringify({ model: 'deepseek-chat', max_tokens: 1500,
                            messages: [{ role: 'system', content: cfoContext }, { role: 'user', content: cfoPrompt }] })
                    });
                    data = await response.json();
                    const raw = data.choices?.[0]?.message?.content || '';
                    const clean = raw.replace(/```json|```/g,'').trim();
                    aiTips = JSON.parse(clean);
                } else if (endpoint.type === 'worker') {
                    response = await fetch(endpoint.url, {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ provider: 'deepseek', model: 'deepseek-chat', max_tokens: 1500,
                            system: cfoContext, messages: [{ role: 'user', content: cfoPrompt }] })
                    });
                    data = await response.json();
                    const raw = data.content?.[0]?.text || data.result || '';
                    // Ищем JSON-массив в тексте — DeepSeek иногда оборачивает в markdown
                    const match = raw.match(/\[[\s\S]*\]/);
                    const clean = match ? match[0] : raw.replace(/```json|```/g,'').trim();
                    aiTips = JSON.parse(clean);
                }
            } catch(e) { aiTips = null; }

            if (Array.isArray(aiTips) && aiTips.length > 0) {
                content.innerHTML = aiTips.slice(0, 2).map((tip,i) => `
                    <div style="display:flex;gap:10px;padding:10px 0;${i>0?'border-top:1px solid #f1f5f9;':''}">
                        <div style="font-size:16px;flex-shrink:0;width:22px;text-align:center;">${tip.icon||'✦'}</div>
                        <div>
                            ${tip.title ? `<div style="font-weight:600;font-size:12px;color:#1e293b;margin-bottom:3px;">${tip.title}</div>` : ''}
                            <div style="font-size:12px;color:#475569;line-height:1.55;">${tip.text}</div>
                        </div>
                    </div>`).join('');
                _aiDashTipsLoaded = true;
                if (btn) { btn.style.opacity = '1'; btn.disabled = false; }
                return;
            }
        }


        // ── Показываем шаблонные советы ──
        const proConnected = aiProIsConnected();

        // Update PRO badge visibility
        const badge = document.getElementById('aiProDashBadge');
        const cta = document.getElementById('aiProDashCTA');
        if (badge) badge.style.display = proConnected ? 'inline-block' : 'none';
        if (cta) cta.style.display = proConnected ? 'none' : 'block';

        if (tips.length > 0) {
            content.innerHTML = tips.slice(0, 2).map((tip,i) => `
                <div style="display:flex;gap:10px;padding:8px 0;${i>0?'border-top:1px solid #f1f5f9;':''}">
                    <div style="font-size:16px;flex-shrink:0;width:20px;">${tip.icon}</div>
                    <div>
                        <div style="font-weight:600;font-size:12px;color:#1e293b;margin-bottom:2px;">${tip.title}</div>
                        <div style="font-size:12px;color:#475569;line-height:1.5;">${tip.text}</div>
                    </div>
                </div>`).join('');
            _aiDashTipsLoaded = true;
        } else {
            content.innerHTML = '<div style="color:#94a3b8;font-size:12px;text-align:center;padding:10px 0;">Нет данных для анализа</div>';
        }

    } catch(e) {
        content.innerHTML = `<div style="color:#ef4444;font-size:12px;padding:8px 0;">Ошибка: ${e.message.slice(0,80)}</div>`;
    } finally {
        if (btn) { btn.style.opacity = '1'; btn.disabled = false; }
    }
}





// ============================================================
async function importFromSber(file) {
    try {
        showAlert('Загрузка файла СберБизнес...', 'info');
        if (typeof XLSX === 'undefined') { showAlert('Библиотека XLSX не загружена', 'error'); return; }

        // Бекап перед импортом
        _doBackup('pre-import');

        const data = await file.arrayBuffer();
        const wb = XLSX.read(data, { type: 'array', cellDates: true });
        const ws = wb.Sheets[wb.SheetNames[0]];
        const rows = XLSX.utils.sheet_to_json(ws, { header: 1, defval: null, raw: true });

        if (rows.length < 17) { showAlert('Файл пустой или неверный формат СберБизнес', 'error'); return; }

        // Account number: row 10 (index 9), col E (index 4)
        const rawAccNum = rows[9] && rows[9][4] ? String(rows[9][4]) : '';
        const accLast4 = rawAccNum.slice(-4);
        const accountName = accLast4 ? `Сбер ***${accLast4}` : 'СберБизнес';

        if (accLast4 && !accounts.find(a => (typeof a === 'string' ? a : a.name) === accountName)) {
            accounts.push({ name: accountName, type: 'checking', currency: 'RUB', initialBalance: 0 });
        }

        const _importedTxIds = new Set();
        let added = 0, skipped = 0;
        const fmt = (v) => {
            if (!v && v !== 0) return '';
            // Excel serial number (raw:true gives number for date cells)
            if (typeof v === 'number' && v > 40000) {
                const d = new Date(Math.round((v - 25569) * 86400 * 1000));
                const y = d.getUTCFullYear(), mo = String(d.getUTCMonth()+1).padStart(2,'0'), dy = String(d.getUTCDate()).padStart(2,'0');
                return `${y}-${mo}-${dy}`;
            }
            if (v instanceof Date) {
                const y = v.getFullYear(), m = String(v.getMonth()+1).padStart(2,'0'), d = String(v.getDate()).padStart(2,'0');
                return `${y}-${m}-${d}`;
            }
            const s = String(v).trim();
            const dm = s.match(/^(\d{2})\.(\d{2})\.(\d{4})/);
            if (dm) return `${dm[3]}-${dm[2]}-${dm[1]}`;
            return s.slice(0,10);
        };
        const toNum = (v) => {
            if (v === null || v === undefined || v === '') return 0;
            if (typeof v === 'number') return v; // raw:true gives actual float
            return parseFloat(String(v).replace(/[\s\u00a0]/g,'').replace(',','.')) || 0;
        };

        // Data starts at row 17 (index 16), ends at "Всего документов:" row
        for (let i = 16; i < rows.length; i++) {
            const row = rows[i];
            if (!row) continue;
            // Stop at totals row
            const b = row[1] ? String(row[1]).trim() : '';
            if (b.startsWith('Всего') || b.startsWith('Итого') || b.startsWith('Исходящий')) break;

            const date = fmt(row[1]);           // B = Дата
            if (!date) continue;

            const debit = toNum(row[14]);        // O = Сумма по дебету (расход)
            const credit = toNum(row[15]);       // P = Сумма по кредиту (доход)

            if (debit === 0 && credit === 0) continue;
            const amount = debit > 0 ? debit : credit;
            const type = debit > 0 ? 'expense' : 'income';
            const corrAccount = row[11] ? String(row[11]).trim() : '';
            const docNum = row[8] ? String(row[8]).trim() : '';
            const desc = docNum ? `Документ №${docNum}${corrAccount ? ', корр. счёт: ' + corrAccount : ''}` : (corrAccount ? `Корр. счёт: ${corrAccount}` : '');

            const isDup = transactions.some(t =>
                t.date === date && Math.abs(t.amount - amount) < 0.01 &&
                t.account === accountName &&
                // Тип не проверяем — transfer и expense/income считаются дублями одной операции
                (t.description === desc || (corrAccount && (t.counterparty||'') === corrAccount))
            );
            if (isDup) { skipped++; continue; }

            const tx = {
                id: Date.now() * 1000 + added + Math.floor(Math.random() * 100),
                date, accrualDate: date, type, amount,
                account: accountName, counterparty: corrAccount,
                description: desc, category: '', project: '', isPlanned: false,
            };
            applyAutomationRulesToTransaction(tx, true);
            transactions.push(tx);
            _importedTxIds.add(tx.id);
            added++;
        }

        if (added === 0 && skipped === 0) { showAlert('В файле не найдено операций. Проверьте формат файла.', 'warning'); return; }
        if (added === 0) { showAlert(`Все ${skipped} операций уже есть (дубли). Новых операций не добавлено.`, 'info'); return; }

        localStorage.removeItem('isDemoData');
        selectDpPreset('tx', 'all');
        selectDpPreset('dash', 'all');
        saveLocalData();
        updateFilters();
        // Reset all filters so imported transactions are visible
        const accF = document.getElementById('accountFilter');
        if (accF) accF.value = '';
        const typeF = document.getElementById('typeFilter');
        if (typeF) typeF.value = '';
        const statusF = document.getElementById('statusFilter');
        if (statusF) statusF.value = 'all';
        renderTransactions(); renderDashboard();
        window._lastImportedTxIds = _importedTxIds;
        showAlert(`✅ СберБизнес: импортировано ${added} операций${skipped ? `, пропущено дублей: ${skipped}` : ''}`, 'success');
        } catch (e) {
        console.error('Ошибка импорта СберБизнес:', e);
        showAlert('Ошибка импорта СберБизнес: ' + e.message, 'error');
    }
}

// HISTORY TAB + DAILY BACKUP
// ============================================================

const BACKUP_KEY = 'appBackups';

// Миграция старых данных бэкапов — убирает ограничение в 5 копий
function _migrateBackupStorage() {
    try {
        if (localStorage.getItem('backupMigrated_v3')) return;
        const raw = localStorage.getItem(BACKUP_KEY);
        if (!raw) { localStorage.setItem('backupMigrated_v3', '1'); return; }
        const all = JSON.parse(raw);
        if (!Array.isArray(all)) return;
        const sorted = all.sort((a,b) => (b.timestamp||'') > (a.timestamp||'') ? 1 : -1).slice(0, BACKUP_MAX);
        localStorage.setItem(BACKUP_KEY, JSON.stringify(sorted));
        localStorage.setItem('backupMigrated_v3', '1');
    } catch(e) {}
}

let _historyPage = 0;
const HISTORY_PAGE_SIZE = 50;

// ── Stamp operations with user info when saving ─────────────
function stampTransaction(tx, isNew) {
    const now = new Date().toISOString();
    const userId = currentUserId || null;
    const userName = userId ? _getUserName(userId) : null;
    if (isNew) {
        tx.createdBy   = userId;
        tx.createdName = userName;
        tx.createdAt   = now;
    }
    tx.updatedBy   = userId;
    tx.updatedName = userName;
    tx.updatedAt   = now;
    return tx;
}

function _getUserName(userId) {
    if (!userId || userId === 'unknown') return null; // null = not stamped yet
    // Match by internal id or BX24 user id
    const u = users.find(u =>
        String(u.id) === String(userId) ||
        String(u.bitrix24UserId) === String(userId)
    );
    if (u) return u.bitrix24Name || u.name; // prefer BX24 real name
    // userId might itself be a BX24 id — return formatted
    return `Пользователь ${userId}`;
}

// ── Hook stampTransaction into saveTransaction ───────────────
// Called from saveTransaction after transaction is created/updated
function _hookStampOnSave(tx, isNew) {
    stampTransaction(tx, isNew);
}

// ── Render history tab ───────────────────────────────────────
function renderHistoryTab() {
    _historyPage = 0;
    // Clear loading state immediately
    const tbody = document.getElementById('historyBody');
    if (tbody) tbody.innerHTML = '';
    _renderHistoryPage(true);
    _fillHistoryUserFilter();
    _updateBackupStatus();
}

function _fillHistoryUserFilter() {
    const sel = document.getElementById('historyUserFilter');
    if (!sel) return;
    const current = sel.value;
    const names = new Set();
    transactions.forEach(t => {
        if (t.createdName) names.add(t.createdName);
        if (t.updatedName && t.updatedName !== t.createdName) names.add(t.updatedName);
    });
    sel.innerHTML = '<option value="">Все пользователи</option>' +
        [...names].sort().map(n => `<option value="${n}" ${n===current?'selected':''}>${n}</option>`).join('');
}

function _renderHistoryPage(reset) {
    const tbody = document.getElementById('historyBody');
    if (!tbody) return;

    const search  = (document.getElementById('historySearch')?.value || '').toLowerCase();
    const userFlt = document.getElementById('historyUserFilter')?.value || '';

    // Filter + sort descending by date (updatedAt if available, else date)
    const filtered = transactions.filter(t => {
        if (t.isSplit) return false; // skip split children, show parents
        const txt = [t.description||'', t.counterparty||'', t.category||'', t.project||''].join(' ').toLowerCase();
        if (search && !txt.includes(search)) return false;
        if (userFlt && t.updatedName !== userFlt && t.createdName !== userFlt) return false;
        return true;
    }).sort((a, b) => {
        const da = a.updatedAt || a.createdAt || a.date || '';
        const db = b.updatedAt || b.createdAt || b.date || '';
        return db < da ? -1 : db > da ? 1 : 0;
    });

    if (reset) {
        _historyPage = 0;
        tbody.innerHTML = '';
    }

    const start = _historyPage * HISTORY_PAGE_SIZE;
    const slice = filtered.slice(start, start + HISTORY_PAGE_SIZE);

    if (reset && !slice.length) {
        const msg = transactions.length === 0
            ? 'Операций пока нет'
            : (search || userFlt ? 'Ничего не найдено по фильтру' : 'Нет операций для отображения');
        tbody.innerHTML = `<tr><td colspan="7" style="padding:40px; text-align:center; color:#94a3b8;">${msg}</td></tr>`;
        const lm = document.getElementById('historyLoadMore');
        if (lm) lm.style.display = 'none';
        return;
    }

    slice.forEach(tx => {
        const tr = document.createElement('tr');
        tr.style.borderBottom = '1px solid #f1f5f9';
        tr.style.transition = 'background .15s';
        tr.onmouseenter = () => tr.style.background = '#f8fafc';
        tr.onmouseleave = () => tr.style.background = '';

        const amtColor = tx.type === 'income' ? '#10b981' : '#ef4444';
        const sign = tx.type === 'income' ? '+' : '-';
        // Date of the operation itself
        const dateStr = tx.date ? tx.date.slice(0,10) : '—';
        // Determine action type and timestamp
        const hasStamp = !!(tx.createdAt || tx.updatedAt);
        const isEdited = tx.updatedAt && tx.createdAt && tx.updatedAt !== tx.createdAt;
        const actionTs = tx.updatedAt || tx.createdAt || null;
        const actionLabel = !hasStamp ? null : isEdited ? 'ред.' : 'добавлена';
        const actionColor = isEdited ? '#f59e0b' : '#10b981';
        const actionBg   = isEdited ? '#fef3c7' : '#d1fae5';
        const actionTextColor = isEdited ? '#92400e' : '#065f46';
        const actionTime = actionTs
            ? new Date(actionTs).toLocaleString('ru-RU', {day:'2-digit',month:'2-digit',year:'numeric',hour:'2-digit',minute:'2-digit'})
            : null;
        const authorName = tx.updatedName || tx.createdName || null;
        const authorDisplay = authorName
            ? `<span style="font-weight:500; color:#1e293b;">${authorName}</span>`
            : `<span style="color:#94a3b8; font-size:11px;">не указан</span>`;
        const actionCell = actionLabel
            ? `<div style="white-space:nowrap;"><span style="padding:1px 6px; background:${actionBg}; color:${actionTextColor}; border-radius:4px; font-size:10px; font-weight:600;">${actionLabel}</span></div><div style="font-size:11px; color:#94a3b8; margin-top:2px;">${actionTime}</div>`
            : `<span style="color:#94a3b8; font-size:11px;">—</span>`;

        tr.innerHTML = `
            <td style="padding:10px 16px; white-space:nowrap; color:#64748b; font-size:13px; font-weight:500;">${dateStr}</td>
            <td style="padding:10px 12px; max-width:220px;">
                <div style="font-size:13px; color:#1e293b; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;" title="${tx.description||''}">${tx.description || tx.category || '—'}</div>
                ${tx.counterparty ? `<div style="font-size:11px; color:#94a3b8; margin-top:1px;">${tx.counterparty}</div>` : ''}
            </td>
            <td style="padding:10px 12px; text-align:right; color:${amtColor}; font-weight:600; white-space:nowrap;">${sign}${(tx.amount||0).toLocaleString('ru')} ₽</td>
            <td style="padding:10px 12px; font-size:12px; color:#475569;">${tx.category || '—'}</td>
            <td style="padding:10px 12px; font-size:12px; color:#475569;">${tx.project || '—'}</td>
            <td style="padding:10px 12px; font-size:12px;">${authorDisplay}</td>
            <td style="padding:10px 12px;">${actionCell}</td>
        `;
        tbody.appendChild(tr);
    });

    _historyPage++;
    const hasMore = start + HISTORY_PAGE_SIZE < filtered.length;
    document.getElementById('historyLoadMore').style.display = hasMore ? 'block' : 'none';
}

function historyLoadMore() {
    _renderHistoryPage(false);
}

// ── Backup system ────────────────────────────────────────────
const BACKUP_MAX = 15; // храним минимум 10, но даём запас

function _getBackups() {
    try { return JSON.parse(localStorage.getItem(BACKUP_KEY) || '[]'); } catch { return []; }
}
function _saveBackups(list) {
    localStorage.setItem(BACKUP_KEY, JSON.stringify(list));
}

// Сжимаем существующие бекапы — сохраняем детей split-операций
function _compressExistingBackups() {
    try {
        const backups = _getBackups();
        if (!backups.length) return;
        const childF  = ['id','date','accrualDate','amount','type','category','project','account','counterparty','description','isPlanned','parentId','docNum'];
        const parentF = ['id','date','accrualDate','amount','type','category','project','account','counterparty','description','isPlanned','isSplit','splitChildren','fromAccount','toAccount','docNum','recurringId'];
        const compressed = backups.map(b => {
            if (!b.data || !b.data.transactions) return b;
            b.data.transactions = b.data.transactions.map(t => {
                const slim = {}, keep = t.parentId ? childF : parentF;
                keep.forEach(k => { if (t[k] !== undefined) slim[k] = t[k]; });
                return slim;
            });
            return b;
        });
        _saveBackups(compressed);
    } catch(e) {
        try {
            const keep = Math.max(10, Math.floor(_getBackups().length / 2));
            _saveBackups(_getBackups().slice(0, keep));
        } catch(e2) {}
    }
}

function createDailyBackupIfNeeded() {
    // Миграция: если в localStorage меньше 10 авто-бэкапов из-за старого лимита — не блокируем
    // просто создаём новый если сегодня ещё нет
    const today = new Date().toISOString().slice(0, 10);
    const all = _getBackups();
    if (all.some(b => b.type === 'auto' && b.date === today)) return;
    _doBackup('auto');
}

function createManualBackup() {
    _doBackup('manual');
    showAlert('✅ Резервная копия создана', 'success');
    _updateBackupStatus();
    showBackupList();
}

function deleteBackup(index) {
    const backups = _getBackups();
    if (!backups[index]) return;
    const b = backups[index];
    const dt = new Date(b.timestamp).toLocaleString('ru-RU', {day:'2-digit', month:'2-digit', year:'numeric'});
    if (!confirm(`Удалить резервную копию от ${dt} (${b.txCount} операций)?`)) return;
    backups.splice(index, 1);
    _saveBackups(backups);
    _updateBackupStatus();
    showBackupList();
    showAlert('Резервная копия удалена', 'success');
}

function _doBackup(type) {
    const childFields  = ['id','date','accrualDate','amount','type','category','project',
                          'account','counterparty','description','isPlanned','parentId','docNum'];
    const parentFields = ['id','date','accrualDate','amount','type','category','project',
                          'account','counterparty','description','isPlanned','isSplit',
                          'splitChildren','fromAccount','toAccount','docNum','recurringId'];

    const txCompressed = transactions.map(t => {
        const slim = {}, keep = t.parentId ? childFields : parentFields;
        keep.forEach(k => { if (t[k] !== undefined) slim[k] = t[k]; });
        return slim;
    });

    const snap = {
        date:      new Date().toISOString().slice(0, 10),
        timestamp: new Date().toISOString(),
        type,
        txCount:   transactions.length,
        data: {
            transactions:   txCompressed,
            categories,
            projects,
            counterparties: counterparties.map(cp => typeof cp === 'string' ? {name:cp} : cp),
            accounts,
        }
    };

    let all = _getBackups();
    // Для авто — один в день, остальные сохраняем как есть
    if (type === 'auto') all = all.filter(b => !(b.type === 'auto' && b.date === snap.date));
    all.unshift(snap);

    // Один общий пул — храним минимум 10 последних
    const merged = all.slice(0, BACKUP_MAX);

    try {
        _saveBackups(merged);
    } catch(e) {
        if (e.name === 'QuotaExceededError') {
            let toSave = merged;
            while (toSave.length > 1) {
                toSave = toSave.slice(0, toSave.length - 1);
                try { _saveBackups(toSave); break; } catch(e2) {}
            }
        }
    }

    console.log(`✅ Бекап [${type}]: ${snap.date} (${snap.txCount} операций)`);
}

// Загрузить снапшот на Б24 Disk: JSON + Excel
function _buildBackupWorkbook() {
    if (typeof XLSX === 'undefined') { showAlert('SheetJS не загружен', 'error'); return null; }
    const wb = XLSX.utils.book_new();
    const fmtDate = d => d ? String(d).slice(0,10) : '';
    const fmtNum  = n => (n === undefined || n === null || n === '') ? '' : Number(n);

    // Лист 1: Операции (родители + дочерние)
    const rows = [];
    const mainTx = transactions.filter(t => !t.parentId);
    mainTx.sort((a,b) => (a.date||'') < (b.date||'') ? 1 : -1);
    mainTx.forEach(parent => {
        const typeLabel = parent.type === 'income' ? 'Доход' : parent.type === 'expense' ? 'Расход' : 'Перевод';
        rows.push({
            'ID': parent.id, 'Тип': typeLabel, 'Дата': fmtDate(parent.date),
            'Дата начисл.': fmtDate(parent.accrualDate), 'Сумма': fmtNum(parent.amount),
            'Статья': parent.category||'', 'Проект': parent.project||'',
            'Контрагент': parent.counterparty||'', 'Счёт': parent.account||'',
            'Юр. лицо': (accounts.find(a=>a.name===parent.account)||{}).legalEntity||'',
            'Описание': parent.description||'', 'Плановая': parent.isPlanned?'Да':'Нет',
            'Разбита': parent.isSplit?'Да':'Нет', 'Родитель ID': '', 'Документ №': parent.docNum||'',
        });
        if (parent.isSplit && parent.splitChildren) {
            parent.splitChildren.forEach(cid => {
                const c = transactions.find(t => String(t.id) === String(cid));
                if (!c) return;
                rows.push({
                    'ID': c.id, 'Тип': '  ↳ '+(c.type==='income'?'Доход':c.type==='expense'?'Расход':'Перевод'),
                    'Дата': fmtDate(c.date), 'Дата начисл.': fmtDate(c.accrualDate),
                    'Сумма': fmtNum(c.amount), 'Статья': c.category||'', 'Проект': c.project||'',
                    'Контрагент': c.counterparty||'', 'Счёт': c.account||'',
                    'Юр. лицо': (accounts.find(a=>a.name===c.account)||{}).legalEntity||'',
                    'Описание': c.description||'', 'Плановая': c.isPlanned?'Да':'Нет',
                    'Разбита': '', 'Родитель ID': parent.id, 'Документ №': c.docNum||'',
                });
            });
        }
    });
    const wsOps = XLSX.utils.json_to_sheet(rows);
    wsOps['!cols'] = [{wch:18},{wch:10},{wch:12},{wch:12},{wch:14},{wch:22},{wch:20},{wch:32},{wch:18},{wch:28},{wch:40},{wch:9},{wch:8},{wch:18},{wch:12}];
    XLSX.utils.book_append_sheet(wb, wsOps, 'Операции');

    // Лист 2: Счета
    const accRows = accounts.map(a => {
        let bal = parseFloat(a.initialBalance)||0;
        transactions.forEach(t => {
            if (t.type==='income'  && t.account===a.name) bal+=t.amount;
            if (t.type==='expense' && t.account===a.name) bal-=t.amount;
            if (t.type==='transfer') { if(t.fromAccount===a.name) bal-=t.amount; if(t.toAccount===a.name) bal+=t.amount; }
        });
        return {'Название':a.name,'Юр. лицо':a.legalEntity||'','Банк':a.bank||'','Нач. остаток':fmtNum(a.initialBalance),'Баланс':fmtNum(Math.round(bal*100)/100),'Валюта':a.currency||'RUB'};
    });
    const wsAcc = XLSX.utils.json_to_sheet(accRows);
    wsAcc['!cols'] = [{wch:22},{wch:32},{wch:20},{wch:18},{wch:18},{wch:8}];
    XLSX.utils.book_append_sheet(wb, wsAcc, 'Счета');

    // Лист 3: Статьи
    const catRows = categories.map(c => ({'Название':c.name,'Тип':c.type==='income'?'Доход':'Расход','Группа':c.group||'','Не в P&L':c.excludeFromPL?'Да':'Нет'}));
    const wsCat = XLSX.utils.json_to_sheet(catRows);
    wsCat['!cols'] = [{wch:30},{wch:10},{wch:25},{wch:12}];
    XLSX.utils.book_append_sheet(wb, wsCat, 'Статьи');

    // Лист 4: Проекты
    const projRows = projects.map(p => {
        const name = typeof p==='string'?p:(p.name||'');
        const inc = transactions.filter(t=>t.project===name&&t.type==='income'&&!t.isSplit).reduce((s,t)=>s+t.amount,0);
        const exp = transactions.filter(t=>t.project===name&&t.type==='expense'&&!t.isSplit).reduce((s,t)=>s+t.amount,0);
        return {'Проект':name,'Доходы':fmtNum(Math.round(inc)),'Расходы':fmtNum(Math.round(exp)),'Прибыль':fmtNum(Math.round(inc-exp))};
    });
    const wsProj = XLSX.utils.json_to_sheet(projRows);
    wsProj['!cols'] = [{wch:28},{wch:14},{wch:14},{wch:14}];
    XLSX.utils.book_append_sheet(wb, wsProj, 'Проекты');

    // Лист 5: Контрагенты
    const cpMap = {};
    transactions.filter(t=>!t.isSplit&&t.counterparty).forEach(t=>{
        if(!cpMap[t.counterparty]) cpMap[t.counterparty]={inc:0,exp:0,ops:0};
        if(t.type==='income')  {cpMap[t.counterparty].inc+=t.amount; cpMap[t.counterparty].ops++;}
        if(t.type==='expense') {cpMap[t.counterparty].exp+=t.amount; cpMap[t.counterparty].ops++;}
    });
    const cpRows = Object.entries(cpMap).sort((a,b)=>b[1].inc-a[1].inc)
        .map(([name,d])=>({'Контрагент':name,'Доходы':fmtNum(Math.round(d.inc)),'Расходы':fmtNum(Math.round(d.exp)),'Операций':d.ops}));
    const wsCp = XLSX.utils.json_to_sheet(cpRows);
    wsCp['!cols'] = [{wch:40},{wch:14},{wch:14},{wch:10}];
    XLSX.utils.book_append_sheet(wb, wsCp, 'Контрагенты');

    return wb;
}

function _toBase64(str) {
    const bytes = new TextEncoder().encode(str);
    let binary = '';
    bytes.forEach(b => binary += String.fromCharCode(b));
    return btoa(binary);
}

function _uploadBackupToDisk(snap) {
    if (typeof BX24 === 'undefined' || !BX24.callMethod) return;

    const dt    = new Date(snap.timestamp)
        .toLocaleString('ru-RU',{day:'2-digit',month:'2-digit',year:'numeric',hour:'2-digit',minute:'2-digit'})
        .replace(/[/:,\s]+/g,'_');
    const total = snap.txCount;

    const jsonB64  = _toBase64(JSON.stringify(snap));
    const jsonName = `finance_backup_${dt}_${total}ops.json`;

    let xlsxB64 = null, xlsxName = null;
    if (typeof XLSX !== 'undefined') {
        const _tx = transactions, _ca = categories, _pr = projects, _cp = counterparties, _ac = accounts;
        transactions   = snap.data.transactions   || [];
        categories     = snap.data.categories     || [];
        projects       = snap.data.projects       || [];
        counterparties = snap.data.counterparties || [];
        accounts       = snap.data.accounts       || [];
        const wb = _buildBackupWorkbook();
        transactions = _tx; categories = _ca; projects = _pr; counterparties = _cp; accounts = _ac;
        if (wb) {
            xlsxB64  = XLSX.write(wb, { bookType: 'xlsx', type: 'base64' });
            xlsxName = `finance_backup_${dt}_${total}ops.xlsx`;
        }
    }

    BX24.callMethod('disk.storage.getlist', {}, function(sr) {
        if (sr.error()) return;
        const storage = sr.data().find(s => s.ENTITY_TYPE === 'app') || sr.data()[0];
        if (!storage) return;
        const rootId = storage.ROOT_OBJECT_ID;

        BX24.callMethod('disk.folder.getchildren', { id: rootId }, function(fr) {
            if (fr.error()) return;
            const items = fr.data();

            BX24.callMethod('disk.folder.uploadfile', { id: rootId, data: { NAME: jsonName }, fileContent: jsonB64 }, function(){});

            if (xlsxB64 && xlsxName) {
                BX24.callMethod('disk.folder.uploadfile', { id: rootId, data: { NAME: xlsxName }, fileContent: xlsxB64 }, function(){});
                const latest = items.find(f => f.NAME === 'finance_backup_latest.xlsx');
                if (latest) {
                    BX24.callMethod('disk.file.uploadversion', { id: latest.ID, fileContent: xlsxB64, generateUniqueName: false }, function(){});
                } else {
                    BX24.callMethod('disk.folder.uploadfile', { id: rootId, data: { NAME: 'finance_backup_latest.xlsx' }, fileContent: xlsxB64 }, function(){});
                }
            }
        });
    });
}

// Публичные функции-обёртки (обратная совместимость)
// Восстановление данных прямо из localStorage.transactions — включая дочерние операции
// которые могут быть там, но не попали в бэкапы из-за старого бага
function _extractRawLocalStorage() {
    const rawTx   = localStorage.getItem('transactions');
    const rawCat  = localStorage.getItem('categories');
    const rawProj = localStorage.getItem('projects');
    const rawCp   = localStorage.getItem('counterparties');
    const rawAcc  = localStorage.getItem('accounts');

    if (!rawTx) { showAlert('localStorage.transactions пустой', 'error'); return; }

    let txns;
    try { txns = JSON.parse(rawTx); } catch(e) { showAlert('Ошибка разбора: ' + e.message, 'error'); return; }

    const children = txns.filter(t => t.parentId);
    const parents  = txns.filter(t => t.isSplit);
    const total    = txns.length;

    const msg = `Найдено в localStorage:\n` +
        `• Всего операций: ${total}\n` +
        `• Родительских (разбитых): ${parents.length}\n` +
        `• Дочерних операций: ${children.length}\n\n` +
        (children.length > 0
            ? '✅ Дочерние операции найдены! Создать бэкап и восстановить?'
            : '⚠️ Дочерних нет. Создать бэкап текущего состояния?');

    if (!confirm(msg)) return;

    const snap = {
        date:      new Date().toISOString().slice(0, 10),
        timestamp: new Date().toISOString(),
        type:      'manual',
        txCount:   total,
        data: {
            transactions:   txns,
            categories:     rawCat  ? JSON.parse(rawCat)  : categories,
            projects:       rawProj ? JSON.parse(rawProj) : projects,
            counterparties: rawCp   ? JSON.parse(rawCp)   : counterparties,
            accounts:       rawAcc  ? JSON.parse(rawAcc)  : accounts,
        }
    };

    // Скачиваем JSON сразу (НЕ сохраняем в appBackups — там нет места для детей)
    const blob = new Blob([JSON.stringify(snap, null, 2)], { type: 'application/json' });
    const url  = URL.createObjectURL(blob);
    const a    = document.createElement('a');
    a.href = url;
    a.download = `localStorage_backup_${total}ops_${children.length}children.json`;
    document.body.appendChild(a); a.click(); document.body.removeChild(a);
    URL.revokeObjectURL(url);

    if (children.length > 0) {
        if (confirm(`✅ Найдено ${children.length} дочерних операций!\n\nВосстановить прямо сейчас?\n(бэкап уже создан и скачан)`)) {
            _doBackup('manual');
            _applyRestoredData(snap.data);
            showAlert(`✅ Восстановлено: ${total} операций (${children.length} дочерних)`, 'success');
        } else {
            showAlert(`💾 Бэкап скачан: ${total} операций, ${children.length} дочерних`, 'success');
        }
    } else {
        showAlert(`💾 Бэкап скачан: ${total} операций (дочерних нет)`, 'success');
    }
    _updateBackupStatus();
}

function downloadBackupExcel() {
    const wb = _buildBackupWorkbook();
    if (!wb) return;
    const dt = new Date().toLocaleString('ru-RU',{day:'2-digit',month:'2-digit',year:'numeric',hour:'2-digit',minute:'2-digit'}).replace(/[/:,\s]+/g,'_');
    XLSX.writeFile(wb, `backup_${dt}_${transactions.length}ops.xlsx`);
    showAlert(`✅ Excel скачан`, 'success');
}
function syncBackupToDisk(silent) {
    const snap = _getBackups()[0];
    if (!snap) { if (!silent) showAlert('Нет бэкапа для синхронизации', 'warning'); return; }
    _uploadBackupToDisk(snap);
    if (!silent) {
        showAlert('⏳ Синхронизация с Б24 Disk...', 'info');
        // Через 2 сек открываем вкладку Disk и обновляем список
        setTimeout(() => {
            showBackupList('disk');
            _loadDiskBackupList();
        }, 2000);
    }
}



function _updateBackupStatus() {
    const el = document.getElementById('backupStatus');
    if (!el) return;
    const backups = _getBackups();
    if (!backups.length) {
        el.textContent = 'Бекапов ещё нет — будет создан при следующем открытии';
    } else {
        const last = backups[0];
        const dt = new Date(last.timestamp).toLocaleString('ru-RU', {day:'2-digit', month:'2-digit', year:'numeric', hour:'2-digit', minute:'2-digit'});
        const auto   = backups.filter(b => b.type === 'auto').length;
        const manual = backups.filter(b => b.type !== 'auto').length;
        el.textContent = `Последний: ${dt} · ${backups.length} копий`;
    }
    showBackupList();
}

// Текущая активная вкладка бэкапов
let _backupTab = 'all';

function showBackupList() {
    const container = document.getElementById('backupList');
    if (!container) return;

    const all = _getBackups();

    let rows = '';
    if (!all.length) {
        rows = `<div style="color:#94a3b8; font-size:13px; text-align:center; padding:16px 0;">Нет сохранённых копий</div>`;
    } else {
        rows = all.map((b, i) => {
            const dt = new Date(b.timestamp).toLocaleString('ru-RU', {day:'2-digit', month:'2-digit', year:'numeric', hour:'2-digit', minute:'2-digit'});
            const badge = b.type === 'manual'
                ? `<span style="padding:1px 7px; background:#dbeafe; color:#1d4ed8; border-radius:4px; font-size:11px; font-weight:600;">ручной</span>`
                : b.type === 'pre-import'
                ? `<span style="padding:1px 7px; background:#fef9c3; color:#854d0e; border-radius:4px; font-size:11px; font-weight:600;">пред-импорт</span>`
                : `<span style="padding:1px 7px; background:#f0fdf4; color:#15803d; border-radius:4px; font-size:11px; font-weight:600;">авто</span>`;
            return `
            <div style="display:flex; align-items:center; gap:10px; padding:9px 0; ${i>0?'border-top:1px solid #f8fafc;':''}">
                <div style="flex:1; min-width:0;">
                    <div style="font-size:13px; font-weight:500; color:#1e293b;">${dt} ${badge}</div>
                    <div style="font-size:12px; color:#64748b; margin-top:2px;">${b.txCount} операций</div>
                </div>
                <div style="display:flex; gap:5px; flex-shrink:0; align-items:center;">
                    <button onclick="downloadBackup(${i})" title="Скачать JSON"
                        style="padding:5px 12px; border:1px solid #e2e8f0; border-radius:7px; background:#fff; color:#64748b; font-size:12px; font-weight:500; cursor:pointer;"
                        onmouseover="this.style.borderColor='#93c5fd';this.style.color='#1d4ed8'"
                        onmouseout="this.style.borderColor='#e2e8f0';this.style.color='#64748b'">↓ JSON</button>
                    <button onclick="restoreBackup(${i})"
                        style="padding:5px 12px; border:1px solid #fca5a5; border-radius:7px; background:#fff1f2; color:#dc2626; font-size:12px; font-weight:500; cursor:pointer;">
                        Восстановить</button>
                    <button onclick="deleteBackup(${i})" title="Удалить"
                        style="padding:5px 8px; border:1px solid #e2e8f0; border-radius:7px; background:#fff; color:#94a3b8; font-size:12px; cursor:pointer;"
                        onmouseover="this.style.color='#dc2626';this.style.borderColor='#fca5a5'"
                        onmouseout="this.style.color='#94a3b8';this.style.borderColor='#e2e8f0'">✕</button>
                </div>
            </div>`;
        }).join('');
    }

    container.innerHTML = `<div>${rows}</div>`;
    container.style.display = 'block';
}


// Показать/скрыть меню загрузки
function _toggleHeaderUploadMenu(btn) {
    const menu = document.getElementById('headerUploadMenu');
    if (!menu) return;
    document.querySelectorAll('[id^="uploadMenu_"]').forEach(m => m.style.display = 'none');
    menu.style.display = menu.style.display === 'none' ? 'block' : 'none';
    if (menu.style.display === 'block') {
        setTimeout(() => {
            document.addEventListener('click', function _close(e) {
                if (!e.target.closest('#headerUploadMenu') && !e.target.textContent.includes('Загрузить')) {
                    menu.style.display = 'none';
                    document.removeEventListener('click', _close);
                }
            });
        }, 100);
    }
}

function _toggleUploadMenu(idx, btn) {
    const menu = document.getElementById('uploadMenu_' + idx);
    if (!menu) return;
    document.querySelectorAll('[id^="uploadMenu_"]').forEach(m => { if (m !== menu) m.style.display = 'none'; });
    menu.style.display = menu.style.display === 'none' ? 'block' : 'none';
}

// Обработать загруженный файл бэкапа (JSON или Excel)
function _uploadBackupFile(input, replaceIndex, format) {
    const file = input.files[0];
    if (!file) return;
    document.querySelectorAll('[id^="uploadMenu_"]').forEach(m => m.style.display = 'none');
    const headerMenu = document.getElementById('headerUploadMenu');
    if (headerMenu) headerMenu.style.display = 'none';

    const reader = new FileReader();
    const processSnap = (snap) => {
        const restore = confirm(`Файл загружен: ${snap.txCount||'?'} операций.\n\nВосстановить данные из этого файла?\n\n• OK — восстановить сейчас (текущие данные заменятся)\n• Отмена — только сохранить в список бэкапов`);

        // Пытаемся сохранить в список, но не падаем при переполнении
        try {
            const backups = _getBackups();
            if (replaceIndex !== undefined && backups[replaceIndex]) backups[replaceIndex] = snap;
            else backups.unshift(snap);
            _saveBackups(backups.slice(0, BACKUP_MAX));
        } catch(e) {
            // Quota exceeded — пробуем сохранить только этот один бэкап заменив старые
            try {
                const all = _getBackups();
                const slim = all.filter(b => b.type !== 'auto').slice(0, 5);
                slim.unshift(snap);
                _saveBackups(slim);
            } catch(e2) {
                console.warn('Не удалось сохранить в список бэкапов (quota):', e2);
            }
        }

        if (restore) {
            // Не создаём страховочный бэкап — он съест место и удалит старые
            _applyRestoredData(snap.data);
            showAlert(`✅ Восстановлено: ${snap.txCount||'?'} операций`, 'success');
        } else {
            showAlert(`💾 Сохранено в список (${snap.txCount||'?'} операций)`, 'success');
        }
        _updateBackupStatus();
    };

    if (format === 'json') {
        reader.onload = function(e) {
            try {
                const parsed = JSON.parse(e.target.result);
                const snap = parsed.data
                    ? parsed
                    : { data: parsed, txCount: (parsed.transactions||[]).length,
                        timestamp: new Date().toISOString(), date: new Date().toISOString().slice(0,10), type: 'manual' };
                if (!snap.data.transactions) { showAlert('Неверный формат JSON', 'error'); return; }
                processSnap(snap);
            } catch(err) { showAlert('Ошибка чтения JSON: ' + err.message, 'error'); }
        };
        reader.readAsText(file);
    } else {
        reader.onload = function(e) {
            try {
                if (typeof XLSX === 'undefined') { showAlert('SheetJS не загружен', 'error'); return; }
                const wb   = XLSX.read(e.target.result, { type: 'array', cellDates: true });
                const data = _parseBackupExcel(wb);
                if (!data) return;
                processSnap({ data, txCount: data.transactions.length,
                    timestamp: new Date().toISOString(), date: new Date().toISOString().slice(0,10), type: 'manual' });
            } catch(err) { showAlert('Ошибка чтения Excel: ' + err.message, 'error'); }
        };
        reader.readAsArrayBuffer(file);
    }
    input.value = '';
}

// Скачать Excel из локального бэкапа по индексу
// Скачать бэкап как JSON файл
function downloadBackup(index) {
    const backups = _getBackups();
    const b = backups[index];
    if (!b) return;
    const dt = new Date(b.timestamp).toLocaleString('ru-RU', {
        day:'2-digit', month:'2-digit', year:'numeric', hour:'2-digit', minute:'2-digit'
    }).replace(/[/:,\s]+/g,'_');
    const blob = new Blob([JSON.stringify(b, null, 2)], { type: 'application/json' });
    const url  = URL.createObjectURL(blob);
    const a    = document.createElement('a');
    a.href     = url;
    a.download = `backup_${dt}_${b.txCount}ops.json`;
    document.body.appendChild(a);
    a.click();
    document.body.removeChild(a);
    URL.revokeObjectURL(url);
}

function _downloadLocalBackupExcel(index) {
    const backups = _getBackups();
    const b = backups[index];
    if (!b || !b.data) return;

    // Temporarily swap global data, build workbook, restore
    const _tx = transactions, _ca = categories, _pr = projects, _cp = counterparties, _ac = accounts;
    transactions   = b.data.transactions   || [];
    categories     = b.data.categories     || [];
    projects       = b.data.projects       || [];
    counterparties = b.data.counterparties || [];
    accounts       = b.data.accounts       || [];

    const wb = _buildBackupWorkbook();

    transactions   = _tx; categories = _ca; projects = _pr; counterparties = _cp; accounts = _ac;

    if (!wb) return;
    const dt = new Date(b.timestamp).toLocaleString('ru-RU',{day:'2-digit',month:'2-digit',year:'numeric',hour:'2-digit',minute:'2-digit'}).replace(/[/:,\s]+/g,'_');
    XLSX.writeFile(wb, `backup_${dt}_${b.txCount}ops.xlsx`);
}

// Загрузить список файлов с Б24 Disk
// Удалить файл с Б24 Disk
function _deleteDiskFile(fileId, fileName) {
    if (!confirm(`Удалить файл "${fileName}" с Б24 Disk?`)) return;
    if (typeof BX24 === 'undefined' || !BX24.callMethod) return;
    BX24.callMethod('disk.file.delete', { id: fileId }, function(r) {
        if (r.error()) { showAlert('Ошибка удаления: ' + r.error(), 'error'); return; }
        showAlert(`✅ Файл удалён с Disk`, 'success');
        window._diskBackupItems = (window._diskBackupItems||[]).filter(f => f.ID !== fileId);
        showBackupList('disk');
    });
}

// Оставить на Disk только последние N бэкап-файлов (по дате)
function _cleanupDiskBackups(rootId, items, keepMax) {
    const backupFiles = items
        .filter(f => f.NAME.startsWith('finance_backup_') && f.NAME !== 'finance_backup_latest.xlsx')
        .sort((a,b) => (b.UPDATE_TIME||'') > (a.UPDATE_TIME||'') ? 1 : -1);

    const seen = new Set(), ordered = [];
    backupFiles.forEach(f => {
        const key = f.NAME.replace(/\.(json|xlsx)$/, '');
        if (!seen.has(key)) { seen.add(key); ordered.push(key); }
    });

    const toDeleteKeys = new Set(ordered.slice(keepMax));
    const toDelete = backupFiles.filter(f => toDeleteKeys.has(f.NAME.replace(/\.(json|xlsx)$/, '')));

    // Удаляем последовательно с паузой 600мс — иначе Б24 даёт 429
    let i = 0;
    const deleteNext = () => {
        if (i >= toDelete.length) return;
        const f = toDelete[i++];
        BX24.callMethod('disk.file.delete', { id: f.ID }, function(){
            setTimeout(deleteNext, 600);
        });
    };
    if (toDelete.length) deleteNext();
}

function _loadDiskBackupList() {
    if (typeof BX24 === 'undefined' || !BX24.callMethod) {
        window._diskBackupItems = [];
        showAlert('Б24 SDK не доступен — откройте внутри Битрикс24', 'error');
        showBackupList('disk');
        return;
    }

    const rowsEl = document.getElementById('backupRowsContainer');
    if (rowsEl) rowsEl.innerHTML = '<div style="color:#94a3b8; font-size:13px; text-align:center; padding:16px 0;">⏳ Загружаем файлы с Б24 Disk...</div>';

    BX24.callMethod('disk.storage.getlist', {}, function(sr) {
        if (sr.error()) {
            console.error('Disk error:', sr.error());
            window._diskBackupItems = [];
            showBackupList('disk');
            return;
        }
        const storage = sr.data().find(s => s.ENTITY_TYPE === 'app') || sr.data()[0];
        if (!storage) {
            window._diskBackupItems = [];
            showBackupList('disk');
            return;
        }

        BX24.callMethod('disk.folder.getchildren', { id: storage.ROOT_OBJECT_ID }, function(fr) {
            if (fr.error()) {
                console.error('Disk children error:', fr.error());
                window._diskBackupItems = [];
                showBackupList('disk');
                return;
            }

            const items = (fr.data() || [])
                .filter(f => f && f.NAME && (f.NAME.startsWith('finance_backup') || f.NAME === 'finance_app_data.json'))
                .sort((a,b) => (b.UPDATE_TIME||'') > (a.UPDATE_TIME||'') ? 1 : -1);

            window._diskBackupItems = items;
            showBackupList('disk');

            // Очистка старых файлов в фоне, после рендера
            setTimeout(() => {
                try { _cleanupDiskBackups(storage.ROOT_OBJECT_ID, items, 5); } catch(e) { console.warn('cleanup error', e); }
            }, 500);
        });
    });
}



// Восстановить данные из файла на Б24 Disk (JSON или Excel)
function _restoreFromDisk(fileId, fileName) {
    if (!confirm(`Восстановить данные из файла "${fileName}" на Б24 Disk?\n\nТекущие данные будут заменены. Будет создан автобэкап.`)) return;

    if (typeof BX24 === 'undefined' || !BX24.callMethod) return;

    showAlert('⏳ Загружаем файл с Disk...', 'info');

    // Получаем DOWNLOAD_URL через disk.file.get
    BX24.callMethod('disk.file.get', { id: fileId }, function(fileInfo) {
        if (fileInfo.error()) { showAlert('Ошибка получения файла: ' + fileInfo.error(), 'error'); return; }

        const info = fileInfo.data();
        const downloadUrl = info.DOWNLOAD_URL;
        if (!downloadUrl) { showAlert('Нет ссылки на скачивание', 'error'); return; }

        const isExcel = fileName.endsWith('.xlsx') || fileName.endsWith('.xls');
        const isJson  = fileName.endsWith('.json');

        // Используем fetch с credentials для обхода авторизации в iframe Б24
        fetch(downloadUrl, { credentials: 'include' })
            .then(r => {
                if (!r.ok) throw new Error(`HTTP ${r.status}`);
                return isExcel ? r.arrayBuffer() : r.text();
            })
            .then(content => {
                if (isJson) {
                    let parsed;
                    try { parsed = JSON.parse(content); } catch(e) { showAlert('Ошибка разбора JSON: ' + e.message, 'error'); return; }

                    // Поддерживаем оба формата:
                    // 1. Бэкап-снапшот: { data: { transactions, ... } }
                    // 2. Данные приложения: { transactions, categories, ..., lastUpdate }
                    let data;
                    if (parsed.data && parsed.data.transactions) {
                        data = parsed.data;
                    } else if (parsed.transactions) {
                        data = parsed;
                    } else {
                        showAlert('Файл не содержит данных транзакций', 'error');
                        return;
                    }

                    _doBackup('manual');
                    _applyRestoredData(data);
                    showAlert(`✅ Восстановлено из Disk: ${data.transactions.length} операций`, 'success');

                } else if (isExcel) {
                    if (typeof XLSX === 'undefined') { showAlert('SheetJS не загружен', 'error'); return; }
                    const wb = XLSX.read(content, { type: 'array', cellDates: true });
                    const data = _parseBackupExcel(wb);
                    if (!data) return;

                    _doBackup('manual');
                    _applyRestoredData(data);
                    showAlert(`✅ Восстановлено из Excel: ${data.transactions.length} операций`, 'success');
                }
            })
            .catch(e => {
                // Fallback: попробуем через BX24 callMethod disk.file.get с content
                console.error('fetch failed:', e);
                showAlert('Ошибка загрузки файла: ' + e.message + '. Попробуйте скачать файл и восстановить вручную через ↑ Загрузить.', 'error');
            });
    });
}

// Parse backup Excel workbook → { transactions, categories, projects, counterparties, accounts }
function _parseBackupExcel(wb) {
    const toStr = v => (v === undefined || v === null) ? '' : String(v).trim();
    const toNum = v => { const n = parseFloat(String(v).replace(/\s/g,'')); return isNaN(n) ? 0 : n; };
    const toDate = v => {
        if (!v) return '';
        if (v instanceof Date) return v.toISOString().slice(0,10);
        const s = String(v).trim();
        // DD.MM.YYYY → YYYY-MM-DD
        const m = s.match(/^(\d{2})\.(\d{2})\.(\d{4})$/);
        if (m) return `${m[3]}-${m[2]}-${m[1]}`;
        return s.slice(0,10);
    };

    // ── Операции ──────────────────────────────────────────────────
    if (!wb.SheetNames.includes('Операции')) { showAlert('Лист "Операции" не найден в Excel', 'error'); return null; }
    const rows = XLSX.utils.sheet_to_json(wb.Sheets['Операции'], { defval: '' });
    const typeMap = { 'Доход':'income', 'Расход':'expense', 'Перевод':'transfer' };
    const txns = rows.map(r => {
        const typeRaw = toStr(r['Тип']).replace(/^\s*↳\s*/,'').trim();
        const type    = typeMap[typeRaw] || 'expense';
        const t = {
            id:           toNum(r['ID']) || (Date.now() + Math.random()),
            type,
            date:         toDate(r['Дата']),
            accrualDate:  toDate(r['Дата начисл.']),
            amount:       toNum(r['Сумма']),
            category:     toStr(r['Статья']),
            project:      toStr(r['Проект']),
            counterparty: toStr(r['Контрагент']),
            account:      toStr(r['Счёт']),
            description:  toStr(r['Описание']),
            isPlanned:    toStr(r['Плановая']) === 'Да',
            docNum:       toStr(r['Документ №']),
        };
        if (r['Родитель ID'] && String(r['Родитель ID']).trim()) t.parentId = toNum(r['Родитель ID']);
        if (toStr(r['Разбита']) === 'Да') { t.isSplit = true; t.splitChildren = []; }
        return t;
    }).filter(t => t.date && t.amount >= 0);

    // Rebuild splitChildren
    const pById = {};
    txns.forEach(t => { if (t.isSplit) pById[t.id] = t; });
    txns.forEach(t => {
        if (t.parentId) {
            const p = pById[t.parentId] || Object.values(pById).find(p => String(p.id) === String(t.parentId));
            if (p && !p.splitChildren.includes(t.id)) p.splitChildren.push(t.id);
        }
    });
    txns.forEach(t => { if (t.isSplit && !t.splitChildren.length) { t.isSplit = false; delete t.splitChildren; } });

    // ── Счета ────────────────────────────────────────────────────
    let accs = accounts; // fallback
    if (wb.SheetNames.includes('Счета')) {
        const accRows = XLSX.utils.sheet_to_json(wb.Sheets['Счета'], { defval: '' });
        if (accRows.length) accs = accRows.map(r => ({
            name:           toStr(r['Название']),
            legalEntity:    toStr(r['Юр. лицо']),
            bank:           toStr(r['Банк']),
            // Поддерживаем оба варианта имени колонки (новый/старый формат)
            initialBalance: toNum(r['Нач. остаток'] || r['Начальный остаток']),
            currency:       toStr(r['Валюта']) || 'RUB',
        })).filter(a => a.name);
    }

    // ── Статьи ───────────────────────────────────────────────────
    let cats = categories;
    if (wb.SheetNames.includes('Статьи')) {
        const catRows = XLSX.utils.sheet_to_json(wb.Sheets['Статьи'], { defval: '' });
        if (catRows.length) cats = catRows.map(r => ({
            name:          toStr(r['Название']),
            type:          toStr(r['Тип']) === 'Доход' ? 'income' : 'expense',
            group:         toStr(r['Группа']),
            excludeFromPL: toStr(r['Не в P&L'] || r['Не учитывать в P&L']) === 'Да',
        })).filter(c => c.name);
    }

    // ── Проекты ──────────────────────────────────────────────────
    let projs = projects;
    if (wb.SheetNames.includes('Проекты')) {
        const pRows = XLSX.utils.sheet_to_json(wb.Sheets['Проекты'], { defval: '' });
        if (pRows.length) projs = pRows.map(r => toStr(r['Проект'])).filter(Boolean);
    }

    // ── Контрагенты ──────────────────────────────────────────────
    let cps = counterparties;
    if (wb.SheetNames.includes('Контрагенты')) {
        const cpRows = XLSX.utils.sheet_to_json(wb.Sheets['Контрагенты'], { defval: '' });
        if (cpRows.length) cps = cpRows.map(r => ({ name: toStr(r['Контрагент']) })).filter(c => c.name);
    }

    return { transactions: txns, categories: cats, projects: projs, counterparties: cps, accounts: accs };
}

// Apply restored data to app state
function _applyRestoredData(data) {
    transactions   = data.transactions   || transactions;
    categories     = data.categories     || categories;
    projects       = data.projects       || projects;
    counterparties = data.counterparties || counterparties;
    accounts       = data.accounts       || accounts;

    // Repair splitChildren
    const _pById = {};
    transactions.forEach(t => { if (t.isSplit) { _pById[t.id] = t; t.splitChildren = t.splitChildren || []; } });
    transactions.forEach(t => {
        if (t.parentId) {
            const _p = _pById[t.parentId] || Object.values(_pById).find(p => String(p.id) === String(t.parentId));
            if (_p && !_p.splitChildren.includes(t.id)) { _p.splitChildren.push(t.id); t.parentId = _p.id; }
        }
    });
    transactions.forEach(t => {
        if (t.isSplit && (!t.splitChildren || !t.splitChildren.length)) { t.isSplit = false; delete t.splitChildren; }
    });

    saveLocalData();
    renderTransactions();
    renderDashboard();
    updateFilters();
    renderHistoryTab();
}



function restoreBackup(index) {
    const backups = _getBackups();
    const snap = backups[index];
    if (!snap) return;

    const dt = new Date(snap.timestamp).toLocaleString('ru-RU', {day:'2-digit', month:'2-digit', year:'numeric', hour:'2-digit', minute:'2-digit'});
    if (!confirm(`Восстановить данные из копии ${dt}?\n\nТекущие данные будут заменены.`)) return;

    _applyRestoredData(snap.data);
    showAlert(`✅ Данные восстановлены из копии ${dt}`, 'success');
}





// ============================================================
// AI ANALYTICS PAGE
// ============================================================

let _aiAnalyticsLoaded = false;
let _aiCpMode = 'income'; // 'income' | 'expense'
let _aiCpData = { income: [], expense: [] };
let _aiTrendChartInst = null;
let _aiCashflowChartInst = null;

function aiSwitchCpTab(mode) {
    _aiCpMode = mode;
    const incBtn = document.getElementById('aiCpIncBtn');
    const expBtn = document.getElementById('aiCpExpBtn');
    if (incBtn) { incBtn.style.background = mode==='income'?'#667eea':'white'; incBtn.style.color = mode==='income'?'white':'#64748b'; incBtn.style.borderColor = mode==='income'?'#667eea':'#e2e8f0'; }
    if (expBtn) { expBtn.style.background = mode==='expense'?'#667eea':'white'; expBtn.style.color = mode==='expense'?'white':'#64748b'; expBtn.style.borderColor = mode==='expense'?'#667eea':'#e2e8f0'; }
    _aiRenderCpList();
}

function _aiRenderCpList() {
    const el = document.getElementById('aiCpList');
    if (!el) return;
    const list = _aiCpData[_aiCpMode] || [];
    if (!list.length) { el.innerHTML = '<div style="color:#94a3b8;font-size:12px;text-align:center;padding:16px 0;">Нет данных</div>'; return; }
    const total = list.reduce((s,c)=>s+c.amount,0);
    const barColor = _aiCpMode==='income' ? '#22c55e' : '#ef4444';
    el.innerHTML = list.slice(0,5).map((cp,i) => {
        const pct = total>0 ? Math.round(cp.amount/total*100) : 0;
        const barW = total>0 ? Math.round(cp.amount/list[0].amount*100) : 0;
        return `<div style="display:flex; align-items:center; gap:8px;">
            <div style="width:16px;text-align:right;font-size:11px;color:#94a3b8;flex-shrink:0;">${i+1}</div>
            <div style="flex:1; min-width:0;">
                <div style="display:flex; justify-content:space-between; align-items:baseline; margin-bottom:3px;">
                    <span style="font-size:12.5px; color:#1e293b; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; max-width:160px;" title="${cp.name}">${cp.name}</span>
                    <span style="font-size:12.5px; font-weight:600; color:#1e293b; flex-shrink:0; margin-left:6px;">${Math.round(cp.amount).toLocaleString('ru')} ₽</span>
                </div>
                <div style="height:4px; background:#e2e8f0; border-radius:2px; overflow:hidden;">
                    <div style="height:100%; width:${barW}%; background:${barColor}; border-radius:2px;"></div>
                </div>
            </div>
        </div>`;
    }).join('');
}

function _aiCalcAnomalies() {
    const excluded = new Set(categories.filter(c=>c.excludeFromPL).map(c=>c.name));
    const expTx = transactions.filter(t => !t.isPlanned && !t.isSplit && t.type==='expense' && !excluded.has(t.category));
    if (!expTx.length) return [];

    // Среднее по каждой статье
    const catAvg = {};
    const catSum = {}, catCnt = {};
    expTx.forEach(t => {
        const c = t.category || '(без статьи)';
        catSum[c] = (catSum[c]||0) + t.amount;
        catCnt[c] = (catCnt[c]||0) + 1;
    });
    Object.keys(catSum).forEach(c => { catAvg[c] = catSum[c] / catCnt[c]; });

    // Аномалии: операция > 2.5x среднего по своей статье
    const anomalies = expTx.filter(t => {
        const c = t.category || '(без статьи)';
        return catAvg[c] && t.amount > catAvg[c] * 2.5;
    }).map(t => {
        const c = t.category || '(без статьи)';
        const pct = Math.round(t.amount / catAvg[c] * 100 - 100);
        return { date: t.date, category: c, amount: t.amount, pct, counterparty: t.counterparty || '' };
    }).sort((a,b) => b.pct - a.pct);

    return anomalies;
}

function _aiCalcForecast() {
    const now = new Date();
    const excluded = new Set(categories.filter(c=>c.excludeFromPL).map(c=>c.name));

    // Безопасное форматирование YYYY-MM без timezone проблем
    const _ym = d => d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0');

    // ── Помесячная прибыль из реальных операций (точно как P&L) ──
    const curMonth = _ym(now);
    const allMonths = [];
    for (let i = 6; i >= 0; i--) {
        const d = new Date(now.getFullYear(), now.getMonth() - i, 1);
        allMonths.push(_ym(d));
    }

    const monthlyProfit = {};
    allMonths.forEach(m => { monthlyProfit[m] = 0; });
    // Считаем как P&L: все фактические (!isPlanned) операции, без transfer, без excludeFromPL
    // Для родительских разбитых — исключаем (isSplit), дочерние уже в pl через !t.isSplit выше... 
    // нет, isSplit = true у родителя. parentId у дочерних. Нужно исключить родителей с isSplit
    const _parentIds = new Set(transactions.filter(t => t.isSplit).map(t => t.id));
    const plForReport = transactions.filter(t => {
        if (t.isSplit) return false; // родитель-контейнер
        if (t.parentId && !_parentIds.has(t.parentId)) return false; // осиротевший дочерний
        if (t.isPlanned) return false; // только факт
        if (t.type === 'transfer') return false;
        if (excluded.has(t.category)) return false;
        return true;
    });
    plForReport.forEach(t => {
        const m = (t.accrualDate || t.date || '').slice(0, 7);
        if (!monthlyProfit.hasOwnProperty(m)) return;
        if (t.type === 'income') monthlyProfit[m] += t.amount;
        else if (t.type === 'expense') monthlyProfit[m] -= t.amount;
    });

    // Завершённые месяцы (без текущего — он ещё неполный)
    const completedMonths = allMonths.filter(m => m < curMonth);
    if (completedMonths.length < 2) return null;

    // ── Среднемесячная прибыль (взвешенная) ──
    let wSum = 0, wCount = 0;
    completedMonths.forEach((m, i) => {
        const w = i >= completedMonths.length - 3 ? 2 : 1; // последние 3 мес — вес ×2
        wSum += monthlyProfit[m] * w;
        wCount += w;
    });
    const avgMonthly = wCount > 0 ? wSum / wCount : 0;

    // Стандартное отклонение
    const vals = completedMonths.map(m => monthlyProfit[m]);
    const mean = vals.reduce((s, v) => s + v, 0) / vals.length;
    const stdDev = Math.sqrt(vals.reduce((s, v) => s + Math.pow(v - mean, 2), 0) / vals.length);

    // ── Собираем точки: последние 3 факт-месяца + текущий + 3 прогнозных ──
    const points = [];

    // Факт: последние 3 завершённых месяца
    const factMonths = completedMonths.slice(-3);
    factMonths.forEach(m => {
        points.push({ month: m, profit: Math.round(monthlyProfit[m]), type: 'actual' });
    });

    // Текущий месяц (неполный, но факт)
    points.push({ month: curMonth, profit: Math.round(monthlyProfit[curMonth] || 0), type: 'actual' });

    // Прогноз: 3 месяца вперёд — прибыль ЗА КАЖДЫЙ месяц отдельно
    for (let i = 1; i <= 3; i++) {
        const d = new Date(now.getFullYear(), now.getMonth() + i, 1);
        const m = _ym(d);

        // Плановые операции за этот месяц
        let planDelta = 0;
        transactions.filter(t => t.isPlanned && !t.isSplit && (t.date || '').startsWith(m)).forEach(t => {
            if (excluded.has(t.category)) return;
            if (t.type === 'income') planDelta += t.amount;
            else if (t.type === 'expense') planDelta -= t.amount;
        });

        // Шум из истории
        const histIdx = completedMonths.length - 1 - (i - 1);
        const historicalNoise = histIdx >= 0 ? (monthlyProfit[completedMonths[histIdx]] - avgMonthly) * 0.3 : 0;

        const forecastProfit = avgMonthly + historicalNoise + planDelta;
        points.push({ month: m, profit: Math.round(forecastProfit), type: 'forecast' });
    }

    const lossPoint = points.find(p => p.type === 'forecast' && p.profit < 0);
    const minProfit = Math.min(...points.map(p => p.profit));
    const currentMonthProfit = Math.round(monthlyProfit[curMonth] || 0);

    return {
        points,
        currentProfit: currentMonthProfit,
        avgMonthly: Math.round(avgMonthly),
        stdDev: Math.round(stdDev),
        lossPoint,
        minProfit: Math.round(minProfit),
        forecastDays: 90
    };
}

async function renderAiAnalyticsPage(forceRefresh = false) {
    if (_aiAnalyticsLoaded && !forceRefresh) return;

    const refreshBtn = document.getElementById('aiPageRefreshBtn');
    const refreshIcon = document.getElementById('aiPageRefreshIcon');
    if (refreshBtn) { refreshBtn.disabled = true; refreshBtn.style.opacity = '0.6'; }
    if (refreshIcon) refreshIcon.textContent = '⟳';

    try {
        const excluded = new Set(categories.filter(c=>c.excludeFromPL).map(c=>c.name));
        const actual = transactions.filter(t => !t.isPlanned && !t.isSplit && t.type !== 'transfer');
        const pl = actual.filter(t => !excluded.has(t.category));
        const fmt = n => Math.round(Math.abs(n)).toLocaleString('ru');

        // ── 1. Тренд доходов/расходов (последние 6 месяцев) ──
        const now = new Date();
        const months = [];
        for (let i=5; i>=0; i--) {
            const d = new Date(now.getFullYear(), now.getMonth()-i, 1);
            months.push(d.toISOString().slice(0,7));
        }
        const incByMonth = months.map(m => pl.filter(t=>t.type==='income'&&(t.accrualDate||t.date||'').startsWith(m)).reduce((s,t)=>s+t.amount,0));
        const expByMonth = months.map(m => pl.filter(t=>t.type==='expense'&&(t.accrualDate||t.date||'').startsWith(m)).reduce((s,t)=>s+t.amount,0));
        const fmtMonth = m => { const d=new Date(m+'-01'); return d.toLocaleDateString('ru-RU',{month:'short',year:'2-digit'}); };

        const trendCtx = document.getElementById('aiTrendChart');
        if (trendCtx) {
            if (_aiTrendChartInst) { try { _aiTrendChartInst.destroy(); } catch(_){} }
            _aiTrendChartInst = new Chart(trendCtx, {
                type: 'line',
                data: {
                    labels: months.map(fmtMonth),
                    datasets: [
                        { label:'Доходы', data:incByMonth, borderColor:'#22c55e', backgroundColor:'#22c55e18', tension:0.35, pointRadius:4, pointBackgroundColor:'#22c55e', borderWidth:2, fill:true },
                        { label:'Расходы', data:expByMonth, borderColor:'#ef4444', backgroundColor:'#ef444418', tension:0.35, pointRadius:4, pointBackgroundColor:'#ef4444', borderWidth:2, fill:true }
                    ]
                },
                options: {
                    responsive:true, maintainAspectRatio:false,
                    plugins:{ legend:{ labels:{ boxWidth:10, font:{size:11} } } },
                    scales:{ y:{ ticks:{ callback: v => v>=1000000 ? (v/1000000).toFixed(1)+'M' : v>=1000 ? (v/1000).toFixed(0)+'K' : v, font:{size:10} } }, x:{ ticks:{ font:{size:10} } } }
                }
            });
        }

        // Текстовый инсайт тренда
        const trendEl = document.getElementById('aiTrendInsight');
        if (trendEl) {
            const last3Inc = incByMonth.slice(-3);
            const growing = last3Inc[2] > last3Inc[1] && last3Inc[1] > last3Inc[0];
            const declining = last3Inc[2] < last3Inc[1] && last3Inc[1] < last3Inc[0];
            const currentInc = incByMonth[incByMonth.length-1];
            const prevInc = incByMonth[incByMonth.length-2];
            const delta = prevInc > 0 ? Math.round((currentInc-prevInc)/prevInc*100) : null;
            let txt = '';
            if (growing && delta !== null) txt = `📈 Доходы растут ${delta>0?delta+'%':''} ${delta!==null ? `(${delta>0?'+':''}${delta}% к прошлому месяцу)` : ''}. Продолжайте в том же направлении!`;
            else if (declining) txt = `⚠️ Доходы снижаются 3 месяца подряд. Рекомендуем проверить воронку продаж.`;
            else if (delta !== null) txt = `${delta>=0?'📈':'📉'} Доходы ${delta>=0?'выросли на':'снизились на'} ${Math.abs(delta)}% по сравнению с прошлым месяцем.`;
            else txt = 'Недостаточно данных для анализа тренда.';
            trendEl.innerHTML = `<span style="font-size:12.5px;">${txt}</span>`;
        }

        // ── 2. Аномалии ──
        const anomalies = _aiCalcAnomalies();
        const anomEl = document.getElementById('aiAnomaliesList');
        if (anomEl) {
            if (!anomalies.length) {
                anomEl.innerHTML = '<div style="color:#22c55e;font-size:13px;text-align:center;padding:16px 0;">✓ Аномальных операций не обнаружено</div>';
            } else {
                anomEl.innerHTML = anomalies.slice(0,3).map(a => `
                    <div style="display:flex; justify-content:space-between; align-items:flex-start; padding:8px 10px; background:white; border-radius:8px; border:1px solid #e2e8f0; gap:8px;">
                        <div style="flex:1; min-width:0;">
                            <div style="font-size:11.5px; color:#94a3b8; margin-bottom:2px;">${a.date}</div>
                            <div style="font-size:13px; font-weight:600; color:#1e293b; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;">${a.category}</div>
                            <div style="font-size:11.5px; color:#64748b;">Выше среднего на ${a.pct}%${a.counterparty ? ' · '+a.counterparty : ''}</div>
                        </div>
                        <div style="font-size:13.5px; font-weight:700; color:#ef4444; flex-shrink:0;">${Math.round(a.amount).toLocaleString('ru')} ₽</div>
                    </div>`).join('');
            }
        }

        // ── 3. Топ контрагенты ──
        const cpInc = {}, cpExp = {};
        actual.forEach(t => {
            if (!t.counterparty) return;
            if (t.type==='income') cpInc[t.counterparty] = (cpInc[t.counterparty]||0) + t.amount;
            if (t.type==='expense') cpExp[t.counterparty] = (cpExp[t.counterparty]||0) + t.amount;
        });
        _aiCpData.income  = Object.entries(cpInc).sort((a,b)=>b[1]-a[1]).map(([name,amount])=>({name,amount}));
        _aiCpData.expense = Object.entries(cpExp).sort((a,b)=>b[1]-a[1]).map(([name,amount])=>({name,amount}));
        _aiRenderCpList();

        // ── 4. Прогноз cashflow ──
        const forecast = _aiCalcForecast();
        const cashCtx = document.getElementById('aiCashflowChart');
        if (cashCtx) {
            if (_aiCashflowChartInst) { try { _aiCashflowChartInst.destroy(); } catch(_){} }
            if (forecast) {
                const pts = forecast.points;
                const fmtMonth = m => { const d = new Date(m + '-01'); return d.toLocaleDateString('ru-RU', { month:'short', year:'2-digit' }); };
                // Факт — сплошная линия, прогноз — пунктир
                const actualPts = pts.filter(p => p.type === 'actual');
                const forecastPts = pts.filter(p => p.type === 'forecast');
                // Точка перехода — последний факт = первый прогноз
                const bridgeData = pts.map((p, i) => {
                    if (p.type === 'actual' && i === actualPts.length - 1) return p.profit;
                    if (p.type === 'forecast') return p.profit;
                    return null;
                });

                _aiCashflowChartInst = new Chart(cashCtx, {
                    type: 'line',
                    data: {
                        labels: pts.map(p => fmtMonth(p.month)),
                        datasets: [
                            {
                                label: 'Факт',
                                data: pts.map(p => p.type === 'actual' ? p.profit : null),
                                borderColor: '#22c55e',
                                backgroundColor: 'transparent',
                                tension: 0.3,
                                pointRadius: 5,
                                pointBackgroundColor: '#22c55e',
                                borderWidth: 2,
                                fill: false,
                                spanGaps: false
                            },
                            {
                                label: 'Прогноз',
                                data: bridgeData,
                                borderColor: '#94a3b8',
                                backgroundColor: 'transparent',
                                tension: 0.3,
                                pointRadius: pts.map((p, i) => p.type === 'forecast' ? 5 : 0),
                                pointBackgroundColor: '#94a3b8',
                                borderWidth: 1.5,
                                borderDash: [6, 4],
                                fill: false,
                                spanGaps: false
                            }
                        ]
                    },
                    options: {
                        responsive: true, maintainAspectRatio: false,
                        plugins: { legend: { labels: { boxWidth: 10, font: { size: 11 } } } },
                        scales: {
                            y: {
                                ticks: { callback: v => v>=1000000?(v/1000000).toFixed(1)+'M':v>=1000?(v/1000).toFixed(0)+'K':v, font:{size:10} },
                                grid: { color: '#f1f5f9' }
                            },
                            x: { ticks: { font:{size:10} }, grid: { display: false } }
                        }
                    }
                });
            } else {
                cashCtx.style.display = 'none';
                cashCtx.parentElement.innerHTML = '<div style="color:#94a3b8;font-size:12px;text-align:center;padding:30px 0;">Недостаточно данных (нужно минимум 2 месяца операций)</div>';
            }
        }

        const cashInsEl = document.getElementById('aiCashflowInsight');
        if (cashInsEl && forecast) {
            const forecastPts = forecast.points.filter(p => p.type === 'forecast');
            const avgForecast = forecastPts.length > 0
                ? Math.round(forecastPts.reduce((s,p) => s+p.profit, 0) / forecastPts.length)
                : 0;
            if (forecast.lossPoint) {
                const lossMon = new Date(forecast.lossPoint.month + '-01').toLocaleDateString('ru-RU', { month:'long', year:'numeric' });
                cashInsEl.innerHTML = `⚠️ Прогноз: убыток в <b>${lossMon}</b>. Рекомендуем оптимизировать расходы.`;
            } else {
                cashInsEl.innerHTML = `📅 Прогноз ср. прибыли: <b>${avgForecast.toLocaleString('ru')} ₽/мес.</b> (на основе ср. ${Math.round(forecast.avgMonthly).toLocaleString('ru')} ₽/мес. за последние 6 мес.)`;
            }
        } else if (cashInsEl && !forecast) {
            cashInsEl.textContent = '';
        }

        // ── 5. PRO блок ──
        const proBadge = document.getElementById('aiPageProBadge');
        const proBadge2 = document.getElementById('aiPageProBadge2');
        const proPlaceholder = document.getElementById('aiProPagePlaceholder');
        const proList = document.getElementById('aiProInsightsList');
        const connected = aiProIsConnected();
        if (proBadge) proBadge.style.display = connected ? 'inline-block' : 'none';
        if (proBadge2) proBadge2.style.display = connected ? 'inline-block' : 'none';

        if (connected && (forceRefresh || !_aiAnalyticsLoaded)) {
            if (proPlaceholder) proPlaceholder.style.display = 'none';
            // Кэш инсайтов: не дёргаем ИИ при каждой загрузке — только раз в сутки или при изменении данных
            const _insUrl = (localStorage.getItem('aiProWorkerUrl') || '').replace('action=ai', 'action=insights');
            const _renderProTips = (tips) => {
                if (!proList) return;
                proList.innerHTML = tips.slice(0,6).map((tip,i)=>`
                        <div style="display:flex;gap:10px;padding:10px 12px;background:white;border-radius:8px;border:1px solid #e0e7ff;${i>0?'margin-top:8px;':''}">
                            <div style="font-size:18px;flex-shrink:0;width:24px;text-align:center;">${tip.icon||'✦'}</div>
                            <div>
                                ${tip.title?`<div style="font-weight:600;font-size:13px;color:#1e293b;margin-bottom:3px;">${tip.title}</div>`:''}
                                <div style="font-size:12.5px;color:#475569;line-height:1.55;">${tip.text}</div>
                            </div>
                        </div>`).join('');
            };
            // Подпись данных: если не менялись и кэш свежий — ИИ не вызываем
            let _dataSig = '';
            try { let s=0, mx=''; pl.forEach(t=>{ s+=t.amount; const d=(t.accrualDate||t.date||''); if(d>mx)mx=d; }); _dataSig = pl.length+':'+Math.round(s)+':'+mx; } catch(_){}
            let _usedCache = false;
            if (!forceRefresh && _insUrl) {
                try {
                    const _r = await fetch(_insUrl, { credentials:'same-origin' });
                    const _j = await _r.json();
                    const _ins = _j && _j.insights;
                    if (_ins && Array.isArray(_ins.tips) && _ins.tips.length) {
                        const _ageH = _ins.generated_at ? (Date.now() - new Date(String(_ins.generated_at).replace(' ','T')).getTime())/3600000 : 999;
                        if (_ins.data_sig === _dataSig || _ageH < 24) { _renderProTips(_ins.tips); _usedCache = true; }
                    }
                } catch(_){}
            }
            if (!_usedCache) {
            if (proList) proList.innerHTML = '<div style="color:#94a3b8;font-size:12px;text-align:center;padding:16px 0;">✦ AI анализирует данные...</div>';
            try {
                // Используем существующий промпт из aiRefreshDashTips но запрашиваем 6 инсайтов
                const endpoint = aiProGetEndpoint();
                const thisMonth = now.toISOString().slice(0,7);
                const last12Start = new Date(now.getFullYear(), now.getMonth()-11, 1).toISOString().slice(0,7);
                const fmt2 = n => Math.round(n).toLocaleString('ru');

                const mMap = {};
                pl.forEach(t => {
                    const m = (t.accrualDate||t.date||'').slice(0,7);
                    if (!m||m<last12Start) return;
                    if (!mMap[m]) mMap[m]={inc:0,exp:0};
                    if (t.type==='income') mMap[m].inc+=t.amount;
                    else if (t.type==='expense') mMap[m].exp+=t.amount;
                });
                const monthlyLines = Object.keys(mMap).sort().map(m=>{const d=mMap[m];const p=d.inc-d.exp;return `${m}: доход ${fmt2(d.inc)} ₽, расход ${fmt2(d.exp)} ₽, прибыль ${fmt2(p)} ₽`;}).join('\n');

                const cpExpLines = Object.entries(Object.fromEntries(Object.entries((() => { const r={}; actual.filter(t=>t.type==='expense').forEach(t=>{if(t.counterparty)r[t.counterparty]=(r[t.counterparty]||0)+t.amount;}); return r; })()).sort((a,b)=>b[1]-a[1]).slice(0,10))).map(([c,a])=>`${c}: ${fmt2(a)} ₽`).join('\n');
                const anomText = anomalies.slice(0,5).map(a=>`${a.date}|${a.category}|${fmt2(a.amount)} ₽|+${a.pct}%`).join('\n');
                const forecastPtsText = forecast ? forecast.points.filter(p=>p.type==='forecast').map(p=>`${p.month}: ${fmt2(p.profit)} ₽`).join(', ') : '';
                const forecastText = forecast ? `Прибыль тек. месяц: ${fmt2(forecast.currentProfit)} ₽, ср. мес. прибыль: ${fmt2(forecast.avgMonthly)} ₽, прогноз по месяцам: ${forecastPtsText}${forecast.lossPoint?', УБЫТОК С: '+forecast.lossPoint.month:''}` : 'Недостаточно данных';
                const excludedNames = [...excluded];

                const sys = `Ты CFO. Анализируй ТОЛЬКО предоставленные данные за 12 месяцев. ВАЖНО: статьи [${excludedNames.join(', ')}] — вывод прибыли, не аномалии. Отвечай только на русском.\n\nМЕСЯЧНЫЙ P&L (12 мес.):\n${monthlyLines}\n\nАНОМАЛИИ:\n${anomText||'нет'}\n\nПРОГНОЗ:\n${forecastText}\n\nТОП РАСХОДОВ:\n${cpExpLines}`;
                const usr = 'Дай 6 инсайтов CFO-уровня в ДИНАМИКЕ за 12 месяцев: тренды дохода/расхода/прибыли, сезонность, ускорение/замедление, рост конкретных статей расходов месяц к месяцу. Каждый инсайт — с цифрами (абсолют и % изменения) и конкретной рекомендацией. Только JSON без пояснений:\n[{"icon":"эмодзи","title":"до 5 слов","text":"2-3 предложения с цифрами и рекомендацией"}]';

                let aiTips = null;
                let resp, data;
                const _parseAiJson = (raw) => {
                    // Извлекаем JSON массив, чистим markdown
                    const cleaned = raw.replace(/```json|```/g, '').trim();
                    const m = cleaned.match(/\[[\s\S]*\]/);
                    try { return JSON.parse(m ? m[0] : cleaned); } catch(_) {}
                    // Fallback: пробуем починить обрезанный JSON
                    try {
                        let fix = m ? m[0] : cleaned;
                        // Закрываем незакрытые строки и объекты
                        if (!fix.endsWith(']')) fix += '"}]';
                        return JSON.parse(fix);
                    } catch(_) {}
                    // Fallback 2: разбиваем по строкам
                    return raw.split('\n').filter(l => l.trim()).slice(0, 6).map(l => ({
                        icon: '💡', title: '', text: l.replace(/^\d+[.)\-]\s*/, '').trim()
                    }));
                };
                if (endpoint.type==='direct') {
                    resp = await fetch('https://api.deepseek.com/v1/chat/completions',{method:'POST',headers:{'Content-Type':'application/json','Authorization':`Bearer ${endpoint.key}`},body:JSON.stringify({model:'deepseek-chat',max_tokens:1500,messages:[{role:'system',content:sys},{role:'user',content:usr}]})});
                    data = await resp.json();
                    const raw = data.choices?.[0]?.message?.content||'';
                    aiTips = _parseAiJson(raw);
                } else {
                    resp = await fetch(endpoint.url,{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({provider:'deepseek',model:'deepseek-chat',max_tokens:1500,system:sys,messages:[{role:'user',content:usr}]})});
                    data = await resp.json();
                    const raw = data.content?.[0]?.text||data.result||'';
                    aiTips = _parseAiJson(raw);
                }

                if (Array.isArray(aiTips) && proList) {
                    _renderProTips(aiTips);
                    // Сохраняем в кэш на сервере, чтобы не генерировать заново при следующих заходах
                    if (_insUrl && aiTips.length) {
                        try { fetch(_insUrl, { method:'POST', headers:{'Content-Type':'application/json'}, credentials:'same-origin', body: JSON.stringify({ tips: aiTips.slice(0,6), data_sig: _dataSig }) }); } catch(_){}
                    }
                }
            } catch(e) {
                if (proList) proList.innerHTML = `<div style="color:#ef4444;font-size:12px;padding:8px;">Ошибка AI PRO: ${e.message.slice(0,120)}</div>`;
            }
            } // /if(!_usedCache)
        } else if (!connected && proPlaceholder) {
            proPlaceholder.style.display = 'block';
        }

        _aiAnalyticsLoaded = true;

    } finally {
        if (refreshBtn) { refreshBtn.disabled = false; refreshBtn.style.opacity = '1'; }
        if (refreshIcon) refreshIcon.textContent = '↻';
        _fitIframe(600);
        _fitIframe(1400);
    }
}
