# SunVolley CRM — бэкенд + ЛК (Фаза 0, аренда площадок)

Минимальный сервис записи/аренды кортов на **PHP + MySQL** под Hostland (Шторм, Angie/nginx, без SSH — заливка по FTP).
Это MVP Фазы 0: ЛК менеджера правит расписание кортов, виджет на сайте читает его через API, брони с Telegram-входом падают в базу и подтверждаются в ЛК.

> Переносимость: схема MySQL спроектирована как будущие Laravel-миграции (`project_id` заложен), при успехе переносится в `packages/bookings` DailyGrow.

## Структура
```
crm/
  config.sample.php     — шаблон конфига (коммитится)
  config.php            — реальный конфиг с кредами БД (в .gitignore, НЕ коммитить) → деплой в htdocs/config.php (вне webroot)
  www/                  — то, что заливается в htdocs/www (docroot crm.imtera.ru)
    _lib.php            — PDO, CORS, auth, хелперы
    index.php           — редирект на /admin/
    install.php         — создаёт таблицы + демо-данные (один раз, по ключу)
    api/
      public.php        — публичный API виджета: ?r=meta|slots|book
      admin.php         — API ЛК: ?r=login|logout|me|slots|bookings
    admin/
      index.php         — ЛК менеджера (вход, расписание, брони)
```

## Установка на Hostland (FTP)
1. Залить `config.php` в `crm.imtera.ru/htdocs/config.php` (на уровень выше docroot — не отдаётся наружу).
2. Залить содержимое `www/` в `crm.imtera.ru/htdocs/www/`.
3. Открыть `https://crm.imtera.ru/install.php?key=<INSTALL_KEY из config>` — создаст таблицы и демо-данные. После успешной установки удалить `install.php`.
4. ЛК: `https://crm.imtera.ru/admin/` — вход демо-менеджера (логин/пароль — см. вывод install.php / config).

## Модель данных (демо)
- `courts` — корты (Панорамик 2…18).
- `slots` — доступность: `court_id + d(дата) + hour`, `price`, `status(free|closed)`. Менеджер правит это в ЛК.
- `clients` — клиенты (дедуп по телефону/tg_id).
- `bookings` — брони: `court_id+d+hour`, клиент, `status(new|confirmed|cancelled)`.
- `users` — менеджеры ЛК (логин/хеш пароля).

## Безопасность
- `config.php` — вне webroot, в `.gitignore`. Креды БД и токен бота — только там.
- Токен Telegram-бота (`tg_bot_token`) на фронт не попадает; нужен серверу для проверки подписи входа (`book`). Пока пуст — заполнить при подключении реального входа.
- Публичный API отдаёт CORS только для `sunvolley.ru` и превью `*.myflexbe.ru`.
