# Архитектура сайта imtera.ru

Статический сайт на Hostland (без CMS). Сборка из исходников в `site/` → `site/dist/` → заливка в `imtera.ru/htdocs/www/`. Правим только исходники, `dist/` пересобирается.

## Как устроен сборщик

`site/build.py` собирает каждую страницу из общих частей и уникального тела:

```
site/
  build.py            сборщик (python build.py)
  manifest.json       список страниц + мета (title/description/canonical) + extra_sitemap
  partials/           ПЕРЕИСПОЛЬЗУЕМЫЕ МОДУЛИ (одни на весь сайт)
    head.html         <head>: мета, og, favicon, Schema.org, шрифты, css
    nav.html          шапка (одинаковая на всех страницах)
    footer.html       подвал (одинаковый на всех страницах)
    modal.html        модалка заявки (форма -> Б24)
  pages/              ТЕЛО каждой страницы (уникальный контент)
    index.html        главная
    uslugi/seo.html   пример вложенной страницы
  assets/             css/js/img -> копируются в dist/assets/
  static/             файлы КОРНЯ сайта -> копируются в корень dist/
    .htaccess         www->без www, http->https, кэш, заголовки
    robots.txt
    favicon.ico
  dist/               РЕЗУЛЬТАТ сборки (в .gitignore, не правим руками)
```

Плейсхолдеры в partials/pages: `{{HEAD}} {{NAV}} {{FOOTER}} {{MODAL}}` (вставка модулей), `{{TITLE}} {{DESCRIPTION}} {{CANONICAL}}` (из manifest), `{{BASE}}` (относительный путь до корня для вложенных страниц).

## Переиспользование модулей (задача «одинаковые шапка/подвал»)

- **Шапка и подвал — это `partials/nav.html` и `partials/footer.html`.** Меняем в одном месте — применяется ко всем собираемым страницам автоматически.
- **Секции-блоки** (hero, карточки услуг, блок болей, CTA) переиспользуются через CSS-классы в `assets/css/main.css`: `hero`, `svc-card`, `pain-card`, `btn-primary`, `section-title` и т.д. Новый блок = копируем готовую разметку класса в тело новой страницы.
- Если блок станет повторяться дословно на многих страницах — выносим его в `partials/blocks/<имя>.html` и подключаем так же, как nav/footer (добавить чтение в build.py).

## Добавить страницу

1. Создать `site/pages/<путь>.html` (только тело, без `<head>`/шапки/подвала).
2. Добавить запись в `manifest.json` → `pages[]`: `{id, page, out, title, description, canonical}`. Поле `out` задаёт путь и папку в dist (напр. `uslugi/seo.html` → `/uslugi/seo/`... при `out: "uslugi/seo/index.html"` даёт чистый URL со слэшем).
3. `cd site && python build.py` → проверить `dist/` → залить.

## Будущая структура разделов

```
/                         Главная (сейчас: шапка + hero + подвал, доделать секции)
/seo-audit/               Лид-магнит AI-аудит (ПОРТ с seo-audit-ai.ru, статика + API на app.imtera.ru) — собирается отдельно
/uslugi/                  Услуги (хаб)
  /uslugi/razrabotka-saytov/
  /uslugi/seo/
  /uslugi/yandex-direct/
  /uslugi/avito/
  /uslugi/target-vk/
  /uslugi/podderzhka-saytov/
/produkty/                Продукты экосистемы DailyGrow / AI-инструменты (хаб)
  /produkty/ai-marketolog/
  /produkty/<инструмент>/
/kejsy/                   Кейсы (хаб) + /kejsy/<слаг>/ карточка кейса
/company/                 О компании, как работаем, FAQ, контакты
```

URL — ЧПУ со слэшем на конце (`out: "<раздел>/<слаг>/index.html"`), canonical ему соответствует. Каждый хаб (услуги, продукты, кейсы) — страница-листинг + вложенные карточки.

## Инфраструктура

- `.htaccess` — www→без www (301), http→https, запрет листинга, кэш статики, заголовки безопасности. Если Hostland игнорирует .htaccess (Angie без Apache) — www-редирект настроить в панели/DNS.
- `robots.txt` + `sitemap.xml` (генерируется сборщиком из manifest + `extra_sitemap`).
- `favicon.ico` + `favicon-32.png` + `apple-touch-icon` — как на seo-audit-ai.ru.
- Бэкенд лид-магнита и ЛК — на `app.imtera.ru` (PHP, отдельный контур). Формы сайта — лид в Б24 (Ирина Старун, 621) + SmartCaptcha; см. docs и память.
