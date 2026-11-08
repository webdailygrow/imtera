# Архитектура проекта imtera.ru

Единое место для всего, что связано с imtera.ru: публичный сайт, приложение (SEO-аудит и будущий личный кабинет), утилиты, документация. Объединено 2026-11-08.

## Карта папок

```
imtera.ru/
  site/      ПУБЛИЧНЫЙ САЙТ imtera.ru (статика, конструктор build.py -> dist -> Hostland)
  app/       ПРИЛОЖЕНИЕ app.imtera.ru: SEO-аудит (SaaS) + будущий личный кабинет
  tools/     УТИЛИТЫ и мини-сервисы (tg-chat, target-vk, moneyshop24 и т.п.)
  docs/      ДОКУМЕНТАЦИЯ: эта архитектура, индекс гайдлайнов
  prototype/ прототипы-каркасы (wireframe главной и т.п.)
  assets/    общие исходники бренда (logo, brand/)
  _reference/            старые версии сайта (референс)
  _backup_YYYY-MM-DD/    бэкапы наработок (doc-снимки)
  backup/               бэкапы БД/сайта (локально, в .gitignore)
  _стратегия-локально/   финансы и стратегия (локально, в .gitignore)
  *.md       КОНТЕКСТ, Позиционирование, Брендбук, Концепции, НАЧНИ ОТСЮДА
```

## Три рабочих контура

### 1. site/ — сайт imtera.ru (статика)
Конструктор: правим `site/pages/` и `site/partials/`, собираем `python build.py` -> `site/dist/`, заливаем в `imtera.ru/htdocs/www/` на Hostland (сервер 185.26.122.81, НЕ ftp11). Подробности сборки — в разделе «Сборщик сайта» ниже. Формы -> лид в Б24 (Ирина Старун, 621) + SmartCaptcha.

### 2. app/ — приложение app.imtera.ru
SEO-аудит (бывш. seo-audit-ai.ru, PHP + vanilla JS, API-first) и площадка для будущего личного кабинета (AI-чат + агенты + сертифицированные специалисты, см. `../Концепция — AI кабинет (чат + агенты + специалисты).md`).
- `app/SaaS/` — код приложения, это ОТДЕЛЬНЫЙ git-репозиторий со своим деплоем, своим `КОНТЕКСТ.md`, `README.md` и обработкой секретов (`config.sample.php`, `SECRETS.local.md`).
- `app/guidelines/` — гайдлайны приложения (инфра, интеграции, дизайн, кодовая база, хендофф). ВНИМАНИЕ: содержат креды (хостинг, платежи, Б24, INSTALL_TOKEN) — локально, не коммитим.
- `app/docs/`, `app/Media/`, `app/archive/`, `app/backups/` — материалы, реклама, архив, бэкапы.
Лендинг `/seo-audit/` на сайте imtera.ru — статичная витрина, которая бьёт в API этого приложения (`https://app.imtera.ru/api/...`).

### 3. tools/ — утилиты
Мини-сервисы и скрипты (виджет tg-chat, target-vk, moneyshop24). Содержат токены и клиентские данные -> локально, в .gitignore.

## Git — как версионируем

Проект физически в одной папке, но git-репозиториев два (осознанно):

- **`#DailyApp`** (общий репо, ветка `main`) версионирует публичную часть: `site/` (кроме dist), `docs/`, `prototype/`, `assets/`, корневые `*.md`. Синк ПК↔мак через `git pull`/`push`.
- **`app/SaaS`** — свой репозиторий со своим деплоем на app.imtera.ru. В `#DailyApp` вся папка `app/` в `.gitignore`.
- В `#DailyApp/.gitignore` исключены: `app/`, `tools/`, `backup*/`, `*.sql`, `_стратегия-локально/`, `site/dist/` — там код чужого репо, секреты, клиентские данные и тяжёлые бэкапы.

Почему не submodule и не слияние историй: SaaS активно деплоится отдельно и имеет свой контекст; подключать его в `#DailyApp` как submodule можно позже, если понадобится пиновать версию. Мерджить истории не нужно.

Важно (безопасность): в истории `#DailyApp` ранее уже оказались клиентские данные и конфиги из `_tools_backup_2026-11-07` (tg-chat). Для чистки истории нужен отдельный проход (BFG/filter-repo) и перезапись удалённой ветки — делать осознанно.

## Сборщик сайта (site/build.py)

`site/build.py` собирает каждую страницу из общих частей и уникального тела:

```
site/
  build.py            сборщик (cd site && python build.py)
  manifest.json       список страниц + мета (title/description/canonical) + extra_sitemap
  partials/           ПЕРЕИСПОЛЬЗУЕМЫЕ МОДУЛИ (одни на весь сайт)
    head.html         <head>: мета, og, favicon, Schema.org, шрифты, css
    nav.html          шапка (одинаковая на всех страницах)
    footer.html       подвал (одинаковый на всех страницах)
    modal.html        модалка заявки (форма -> Б24)
  pages/              ТЕЛО каждой страницы (уникальный контент)
    index.html        главная
    seo-audit.html    лендинг AI-аудита (витрина app.imtera.ru/api)
  assets/             css/js/img -> копируются в dist/assets/
  static/             файлы КОРНЯ сайта (.htaccess, robots.txt, favicon) -> в корень dist/
  dist/               РЕЗУЛЬТАТ сборки (в .gitignore, не правим руками)
```

Плейсхолдеры: `{{HEAD}} {{NAV}} {{FOOTER}} {{MODAL}}` (вставка модулей), `{{TITLE}} {{DESCRIPTION}} {{CANONICAL}}` (из manifest), `{{BASE}}` (относительный путь до корня для вложенных страниц).

### Добавить страницу
1. Создать `site/pages/<путь>.html` (только тело, без `<head>`/шапки/подвала).
2. Добавить запись в `manifest.json` → `pages[]`: `{id, page, out, title, description, canonical}`. `out` задаёт путь/папку в dist (ЧПУ со слэшем: `out: "<раздел>/<слаг>/index.html"`).
3. `cd site && python build.py` → проверить `dist/` → залить на Hostland.

## Будущая структура разделов сайта

```
/                    Главная (сейчас hero-версия; вернуть блоки: слепые зоны, этапы, форматы, анонс ЛК, доверие)
/seo-audit/          Лид-магнит AI-аудит (витрина app.imtera.ru)
/uslugi/             Услуги (хаб) + /uslugi/{seo,yandex-direct,avito,target-vk,razrabotka-saytov,podderzhka-saytov}/
/produkty/           Продукты экосистемы DailyGrow / AI-инструменты (хаб)
/kejsy/              Кейсы (хаб) + карточки
/company/            О компании, как работаем, FAQ, контакты
```

## Инфраструктура

- Сайт: Hostland, сервер imtera 185.26.122.81 (НЕ ftp11), корень `htdocs/www`. `.htaccess` (www→без www, http→https, кэш), `robots.txt`, `sitemap.xml` (генерится сборщиком).
- Приложение: app.imtera.ru (PHP), API аудита `api/audit.php`, токен `api/token.php` (INSTALL_TOKEN локально), CORS для imtera.ru.
- Формы сайта: лид в Б24 (Ирина Старун, 621) + SmartCaptcha.
