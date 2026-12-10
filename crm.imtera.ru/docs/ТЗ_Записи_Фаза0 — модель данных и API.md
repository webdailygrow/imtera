# ТЗ — Фаза 0 (MVP «Записи»): модель данных и API

> Пилот: **Sunvolley** (школа волейбола). Цель Фазы 0 — заменить **Tallanto** на свой простой сервис записи.
> Статус: проектирование. Дальше по этому ТЗ собираем MVP на Hostland (Шторм): статик-прототип + PHP-API/MySQL.
> Связанные документы: `docs/ТЗ_Записи.md` (общий скелет модуля), CONTEXT проекта (дорожная карта, фазы).

---

## 1. Границы Фазы 0

**Что делаем (Phase 0):**
- **Виджет записи на сайт** (sunvolley.ru / Flexbe): клиент видит расписание тренировок, выбирает занятие, оставляет заявку (Имя + Телефон + согласие).
- **ЛК админа/менеджера:** вход по логину; расписание (создание/перенос/отмена занятий); лента броней с **подтверждением/отменой**; база клиентов (дедуп по телефону).
- **Уведомление менеджеру** о новой заявке (Telegram/Макс) — опц., через cron или синхронно.

**Что НЕ входит (следующие фазы):**
- Онлайн-оплата, абонементы, эквайринг (ЮKassa/СБП) — **Фаза 1**.
- Лиды/воронка/мессенджеры (замена AmoCRM) — **Фаза 2**.
- Биллинг тарифов DailyGrow, зарплаты тренеров, расширенная аналитика.

**Заменяем в Фазе 0:** Tallanto (планировщик) выключается первым — его роль закрывается расписанием + бронями.

---

## 2. Архитектура MVP (Hostland, Шторм)

```
[ sunvolley.ru (Flexbe) ]
        │  <script> виджет записи  (iframe/embed)
        ▼
[ app.sunvolley.ru ]  (поддомен, CNAME с Beget → Hostland)
   ├── Фронт: статический прототип (Sunvolley/prototype → index.html/cabinet.html)
   └── API: PHP + MySQL (заливка по FTP, без SSH)
            cron (панель Hostland) → уведомления/напоминания
```

**Принципы переносимости в `packages/bookings` DailyGrow (Laravel+Vue):**
- БД — **MySQL** (тот же движок, что у платформы `ads`). Схема спроектирована как будущие **Laravel-миграции** → переносится 1-в-1.
- **`project_id`** во всех прикладных таблицах (мультиарендность ядра). В Фазе 0 — одно значение (пилот Sunvolley), но колонка есть сразу.
- Дедуп клиента — по **телефону в E.164** (ключ объединения с базой «Рассылок», как в `docs/ТЗ_Записи.md`).
- Аутентификация — **Bearer-токен в заголовке**, не в URL (стандарт контрактов DailyGrow).
- Деньги/ПДн — в РФ (Hostland). Согласие на обработку ПДн — обязательное поле заявки.

---

## 3. Модель данных

### 3.1 ER (связи)

```
projects 1───* users
projects 1───* venues
projects 1───* trainers
projects 1───* training_types
projects 1───* clients
projects 1───* trainings
trainings *───1 training_type
trainings *───1 venue
trainings *───0..1 trainer
bookings  *───1 training
bookings  *───1 client
```

### 3.2 Таблицы

Типы указаны в нотации Laravel-миграций; в скобках — SQL. Везде `created_at/updated_at` (timestamps), где отмечено — `deleted_at` (softDeletes).

#### `projects` — арендатор (клуб)
| Колонка | Тип | Примечание |
|---|---|---|
| id | bigIncrements | PK |
| name | string(120) | «Sunvolley» |
| slug | string(60) unique | для поддомена/алиаса |
| timezone | string(40) | `Europe/Moscow` |
| created_at/updated_at | timestamps | |

> В Фазе 0 строка одна. Все прикладные таблицы ссылаются на `project_id`.

#### `users` — сотрудники ЛК (менеджер/админ)
| Колонка | Тип | Примечание |
|---|---|---|
| id | bigIncrements | PK |
| project_id | foreignId → projects | index |
| name | string(120) | |
| phone | string(20) nullable | E.164 |
| email | string(160) nullable | |
| login | string(60) unique | вход в ЛК |
| password_hash | string(255) | bcrypt/argon2 |
| role | enum(`admin`,`manager`,`trainer`) | Фаза 0 — `admin`/`manager` |
| is_active | boolean default 1 | |
| last_login_at | timestamp nullable | |
| created_at/updated_at | timestamps | |

#### `venues` — площадки/залы
| Колонка | Тип | Примечание |
|---|---|---|
| id | bigIncrements | |
| project_id | foreignId | |
| name | string(120) | «Мякинино, крытая» |
| address | string(255) nullable | |
| kind | enum(`indoor`,`outdoor`) nullable | зал / открытая |
| sort | smallint default 0 | порядок в фильтрах |
| is_active | boolean default 1 | |
| timestamps + softDeletes | | |

#### `training_types` — типы тренировок
| Колонка | Тип | Примечание |
|---|---|---|
| id | bigIncrements | |
| project_id | foreignId | |
| name | string(80) | «Пляжка» / «Классика» / «Детские» |
| slug | string(40) | `beach`/`classic`/`kids` (для фильтров виджета) |
| level | string(80) nullable | «от начального до среднего» (инфо) |
| color | string(9) nullable | цвет в расписании (#RRGGBB) |
| sort | smallint default 0 | |
| is_active | boolean default 1 | |
| timestamps | | |

#### `trainers` — тренеры
| Колонка | Тип | Примечание |
|---|---|---|
| id | bigIncrements | |
| project_id | foreignId | |
| name | string(120) | |
| phone | string(20) nullable | |
| is_active | boolean default 1 | |
| timestamps + softDeletes | | |

#### `clients` — база клиентов
| Колонка | Тип | Примечание |
|---|---|---|
| id | bigIncrements | |
| project_id | foreignId | |
| name | string(120) | |
| phone | string(20) | **E.164**, нормализованный |
| email | string(160) nullable | |
| note | text nullable | |
| consent_at | timestamp nullable | дата согласия на ПДн |
| source | enum(`widget`,`manual`,`phone`,`import`) default `manual` | откуда появился |
| created_at/updated_at | timestamps + softDeletes | |

**Уникальность (дедуп):** `UNIQUE(project_id, phone)`. При POST заявки — upsert по телефону.

#### `trainings` — занятия (слоты расписания)
| Колонка | Тип | Примечание |
|---|---|---|
| id | bigIncrements | |
| project_id | foreignId | |
| training_type_id | foreignId → training_types | index |
| venue_id | foreignId → venues | index |
| trainer_id | foreignId → trainers nullable | |
| title | string(160) nullable | переопределение названия |
| starts_at | datetime | index (хранить **UTC**, отдавать в TZ проекта) |
| ends_at | datetime | |
| capacity | smallint unsigned default 0 | 0 = без ограничения |
| price | integer nullable | ₽ (инфо в Фазе 0; оплат нет) |
| status | enum(`active`,`cancelled`) default `active` | |
| note | string(255) nullable | |
| created_by | foreignId → users nullable | |
| timestamps + softDeletes | | |

> Повторяемость (еженедельные занятия) в Фазе 0 — **без RRULE**: менеджер копирует неделю кнопкой «Повторить» (API создаёт N строк). Поле `recurrence_rule` добавим в Фазе 1.

**Вычисляемое:** `seats_left = capacity - COUNT(bookings WHERE status IN ('new','confirmed','attended'))`; при `capacity=0` — без лимита.

#### `bookings` — брони/заявки
| Колонка | Тип | Примечание |
|---|---|---|
| id | bigIncrements | |
| project_id | foreignId | |
| training_id | foreignId → trainings | index |
| client_id | foreignId → clients | index |
| status | enum(`new`,`confirmed`,`cancelled`,`attended`,`no_show`) default `new` | |
| seats | smallint unsigned default 1 | мест в брони |
| source | enum(`widget`,`manual`,`phone`) default `widget` | |
| comment | string(255) nullable | от клиента/менеджера |
| confirmed_at | timestamp nullable | |
| cancelled_at | timestamp nullable | |
| cancel_reason | string(160) nullable | |
| created_by | foreignId → users nullable | null = с виджета |
| timestamps | | |

**Защита от дублей:** `UNIQUE(training_id, client_id)` среди активных (`status IN ('new','confirmed')`) — повторная заявка того же клиента на то же занятие не плодит записи, а возвращает существующую.

### 3.3 Жизненный цикл брони

```
         виджет/менеджер
              │ create
              ▼
           [ new ] ──confirm──► [ confirmed ] ──визит──► [ attended ]
              │                      │                        
           cancel                 cancel / no_show            
              ▼                      ▼                        
         [ cancelled ]          [ cancelled / no_show ]        
```
- `new` — заявка (с виджета) или добавлена менеджером, ждёт подтверждения.
- `confirmed` — менеджер подтвердил (опц. уведомление клиенту).
- `attended` / `no_show` — отметка по факту (для статистики, Фаза 0 — опц.).
- `cancelled` — отменена, место освобождается.

---

## 4. API-контракт

**База:** `https://app.sunvolley.ru/api/v1`
**Формат:** JSON (UTF-8). Даты в ответах — ISO-8601 с TZ проекта; на входе принимаем ISO-8601.
**Ошибки:** `{ "error": { "code": "validation_error", "message": "...", "fields": {...} } }`, HTTP 4xx/5xx.
**Аутентификация админ-части:** заголовок `Authorization: Bearer <token>`. Токен выдаётся логином, хранится в `users`-сессии/таблице токенов, срок — настраиваемый.

### 4.1 Публичные эндпоинты (виджет на сайте, без авторизации)

Защита: rate-limit по IP, обязательное `consent=true`, антиспам (honeypot/капча при пороге), ключ площадки `X-Site-Key` (простой shared-key поддомена).

**`GET /public/meta`** — справочники для фильтров виджета
```json
{
  "project": { "name": "Sunvolley", "timezone": "Europe/Moscow" },
  "types":   [ { "id": 1, "name": "Пляжка", "slug": "beach", "color": "#F2A900" } ],
  "venues":  [ { "id": 1, "name": "Мякинино, крытая", "kind": "indoor" } ]
}
```

**`GET /public/trainings`** — расписание (будущие занятия со свободными местами)
Параметры: `from`, `to` (ISO-дата), `type` (slug), `venue` (id).
```json
{
  "items": [
    {
      "id": 1024,
      "type": { "id": 1, "name": "Пляжка", "slug": "beach" },
      "venue": { "id": 1, "name": "Мякинино, крытая" },
      "trainer": { "id": 3, "name": "Сергей" },
      "starts_at": "2026-11-20T19:00:00+03:00",
      "ends_at":   "2026-11-20T20:30:00+03:00",
      "capacity": 12,
      "seats_left": 4,
      "price": 2250,
      "status": "active"
    }
  ]
}
```

**`POST /public/bookings`** — оставить заявку
```json
// запрос
{ "training_id": 1024, "name": "Иван", "phone": "+7 985 123-45-67",
  "seats": 1, "consent": true, "comment": "" }
// ответ 201
{ "booking": { "id": 55012, "status": "new", "training_id": 1024 },
  "message": "Заявка принята, менеджер свяжется для подтверждения." }
```
Логика: нормализовать телефон → E.164; `clients` upsert по `(project_id, phone)`; проверка `seats_left ≥ seats` (иначе 409 `no_seats`); проверка `UNIQUE(training_id, client_id)` активных → если есть, вернуть её; `consent=false` → 422. Триггер уведомления менеджеру.

### 4.2 Админ-эндпоинты (ЛК, Bearer)

**Аутентификация**
- `POST /auth/login` → `{ login, password }` ⇒ `{ token, user:{id,name,role} }`
- `POST /auth/logout`
- `GET /auth/me`

**Расписание / занятия**
- `GET /trainings?from=&to=&type=&venue=&trainer=&status=` — список (виды День/Неделя/Месяц делает фронт по диапазону). В ответе — `bookings_count`, `seats_left`.
- `POST /trainings` — создать занятие.
- `GET /trainings/{id}` — карточка + список броней.
- `PUT /trainings/{id}` — изменить (перенос = смена `starts_at/ends_at`).
- `POST /trainings/{id}/duplicate` → `{ repeat_weeks: 4 }` — повтор на N недель (без RRULE).
- `DELETE /trainings/{id}` — отмена (`status=cancelled`, softDelete); активные брони получают уведомление (опц.).

**Брони**
- `GET /bookings?status=&date=&training_id=&q=` — лента (фильтр по статусу/дате/занятию/поиск по клиенту).
- `POST /bookings` — ручное добавление (менеджер): `{ training_id, client_id | {name,phone}, seats, comment }`.
- `PATCH /bookings/{id}` — смена статуса: `{ status: "confirmed" | "cancelled" | "attended" | "no_show", cancel_reason? }`.
   - `confirmed` → ставит `confirmed_at`, опц. уведомление клиенту.
   - `cancelled` → `cancelled_at`, освобождает место.

**Клиенты**
- `GET /clients?q=&segment=` — поиск (по имени/телефону).
- `GET /clients/{id}` — карточка + история броней.
- `POST /clients` / `PUT /clients/{id}` — создать/изменить.
- Дедуп по телефону на бэке (upsert).

**Справочники** (CRUD, роль admin): `GET/POST/PUT/DELETE` для `/venues`, `/training-types`, `/trainers`. В Фазе 0 можно засеять сидером и редактировать по минимуму.

---

## 5. Виджет записи на сайте (Flexbe)

**Вставка:** на странице расписания Flexbe — HTML-остров со `<script src="https://app.sunvolley.ru/widget.js" data-site-key="...">`. Скрипт рисует iframe на `app.sunvolley.ru/widget` (изоляция стилей, ПДн-согласие внутри нашего домена).

**Флоу клиента:**
1. Виджет грузит `GET /public/meta` + `GET /public/trainings` → показывает расписание (фильтры Пляжка/Классика/Детские + площадки — как на текущем сайте).
2. Клиент выбирает занятие (видит свободные места, цену — инфо).
3. Форма: Имя, Телефон, **чекбокс согласия на ПДн** (ссылка на политику) → `POST /public/bookings`.
4. Экран «Заявка принята». Менеджер получает уведомление.

**Запасной режим (минимум):** существующая лид-форма Flexbe шлёт вебхук на `POST /public/bookings` без `training_id` → бронь-заявка «общая» (менеджер сам привяжет к занятию). Для быстрого старта, пока виджет допиливается.

**Оплата** на виджете — нет (Фаза 1).

---

## 6. Уведомления (Фаза 0, минимум)

- **Менеджеру — новая заявка:** при `POST /public/bookings` → сообщение в Telegram/Макс (бот/чат клуба). Если cron включён — очередь-эмуляция (таблица `outbox` + cron каждую минуту); если нет — синхронная отправка в запросе (таймаут строгий).
- **Клиенту — подтверждение** (опц.): при `PATCH status=confirmed`.
- Шаблоны и каналы — минимальные; расширение в Фазе 2 (Диалоги).

---

## 7. 152-ФЗ / ПДн

- Данные (телефоны) — **в РФ** (Hostland). Внешних облаков с ПДн нет.
- Заявка принимается только при `consent=true`; `consent_at` фиксируется.
- Логи — без ПДн в открытом виде.
- Форма согласия — ссылка на Политику конфиденциальности Sunvolley.

---

## 8. Переносимость в `packages/bookings` (чек-лист)

- [ ] Схема MySQL = набор Laravel-миграций (имена таблиц/колонок сохранить).
- [ ] `project_id` во всех прикладных таблицах (готово в модели).
- [ ] Эндпоинты → контроллеры пакета; Bearer-auth → Sanctum.
- [ ] Телефон E.164 — общий ключ с модулем «Рассылки».
- [ ] Очередь уведомлений (cron-outbox) → Horizon-очередь `bookings.*`.
- [ ] Гейт доступа по тарифу (как `EnsureMapsAvailable` в `packages/maps`).

---

## 9. Приёмка Фазы 0 (демо-сценарии)

1. Менеджер создаёт занятие на завтра (Пляжка, Мякинино, 19:00, 12 мест) — появляется в расписании ЛК и в виджете на сайте со «свободно 12».
2. Клиент на сайте выбирает это занятие, оставляет заявку с согласием — в ЛК приходит бронь `new`, «свободно 11», менеджер получает уведомление.
3. Повторная заявка того же телефона на то же занятие — дубль не создаётся.
4. Менеджер подтверждает бронь → `confirmed`; отменяет другую → место освобождается.
5. Клиент найден в базе по телефону, в карточке видна история броней.
6. Tallanto не используется — весь цикл проходит в новом сервисе.
