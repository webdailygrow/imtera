# Карта хостинга imtera.ru (Hostland)

Снято с FTP 2026-11-08. Доступы — в памяти `reference-imtera-hosting` (локально).
Сервер: `185.26.122.81` (= `ftp81.hostland.ru`), аккаунт `host1665030`. **Не ftp11.**

## Контуры (поддомены = отдельные папки)

| Контур | Вебрут | Что лежит | robots |
|---|---|---|---|
| **imtera.ru** | `imtera.ru/htdocs/www/` | Боевой сайт. Уже статика (наш `site/dist`): `index.html`, `/seo-audit/`, `robots.txt`, `sitemap.xml`, `.htaccess`, `favicon.ico`. Битрикс снят. | Allow /, Disallow /assets/ |
| **app.imtera.ru** | `app.imtera.ru/htdocs/www/` | SEO-аудит (PHP 8.4), зеркало `app/SaaS`. Конфиг выше вебрута. | Disallow: / (весь noindex) |
| **new.imtera.ru** | `new.imtera.ru/htdocs/www/` | Песочница сборки. Сейчас пусто (index.html + robots). | Disallow: / |
| **tools.imtera.ru** | `tools.imtera.ru/htdocs/www/` | Клиентские/внутренние инструменты (avito-*, tg-chat, moneyshop24, target-vk). | — |

На этом же сервере крутятся боевые приложения (avito-price-sync и др.) и почта — **домен с сервера не уводим**.

## Ключевые файлы

### imtera.ru/.htaccess (хороший, оставляем)
- `Options -Indexes`, `DirectoryIndex index.html index.php`
- www → без www (301), http → https (301)
- Заголовки безопасности: X-Content-Type-Options, X-Frame-Options, Referrer-Policy
- Кэш: css/js 30 дней, изображения 60 дней

### imtera.ru/robots.txt
```
User-agent: *
Allow: /
Disallow: /assets/
Sitemap: https://imtera.ru/sitemap.xml
```

### imtera.ru/sitemap.xml — 2 URL: `/` и `/seo-audit/`

### app.imtera.ru/.htaccess
- www → без www; `X-Robots-Tag: noindex` на `/app/` и `/api/` через SetEnvIf.

## Что поправить (флаги)

1. **robots.txt закрывает `/assets/`.** Google не рекомендует блокировать CSS/JS — без них ломается рендеринг страницы для робота и может просесть ранжирование. Лучше: `Disallow:` только служебное, а `/assets/` открыть (или явно `Allow: /assets/*.css` и `*.js`). Для витрины SEO-компании это важно.
2. **Живой `/seo-audit/` — это статический `index.html`** (ручной порт index.php), а не PHP. Значит правка подвала (© ИП Турушев + политика) в `app/SaaS/public/index.php` до него НЕ доедет. Нужно либо отдать `/seo-audit/` на PHP (проксировать на app), либо перенести правку в статический `index.html` на хостинге / пересобрать порт.
3. Раздел политики для `/seo-audit/` на основном домене должен существовать как файл (`/seo-audit/privacy-imtera.html` или общий `/politika/`) — проверить при переналивке.
