# Сайт imtera.ru на Astro

Новый сборщик сайта (заменяет самодельный `../site/build.py`). Вывод — статика в `dist/`, деплой тем же FTP на Hostland (`imtera.ru/htdocs/www/`).

## Важно: символ `#` в пути

Проект лежит в `#DailyApp`, а Vite/Rollup (движок Astro) падает на `#` в пути. Поэтому обычный `astro build` отсюда НЕ работает. Собираем через обёртку:

```bash
npm run build      # = node build.mjs: копирует проект в temp без "#", собирает, возвращает dist/
```

`npm run build:raw` — прямой `astro build` (сработает только из пути без `#`).

## Структура

```
astro/
  src/
    layouts/Base.astro       общий <head> (мета, Метрика, шрифты, CSS), шапка, подвал, модалка
    components/Nav.astro      шапка
    components/Footer.astro   подвал
    components/Modal.astro    модалка заявки (форма -> Б24)
    pages/
      index.astro             главная (сейчас только hero)
      politika.astro          политика конфиденциальности -> /politika/
  public/                     отдаётся как есть в корень: assets/ (css,js,img), favicon, robots.txt, sitemap.xml, .htaccess
  build.mjs                   обёртка сборки (обход "#")
  dist/                       результат (в .gitignore)
```

## Добавить страницу

1. Создать `src/pages/<слаг>.astro`, обернуть в `<Base title=... description=... canonical="/<слаг>/">`.
2. `npm run build` → проверить `dist/` → залить на Hostland.
3. Добавить URL в `public/sitemap.xml`.

## Стиль

CSS и JS переиспользуются из прежнего сайта: `public/assets/css/tokens.css` + `main.css` (дизайн-система, `guideline/DESIGN-SYSTEM.md`), `public/assets/js/main.js` (модалка, маска телефона). Тема всегда светлая.

## Деплой

Залить содержимое `dist/` в `imtera.ru/htdocs/www/` по FTP (сервер 185.26.122.81, доступы — в памяти хостинга). Пока на проде работает сборка старого `../site/` — переключение на Astro делаем осознанно.
