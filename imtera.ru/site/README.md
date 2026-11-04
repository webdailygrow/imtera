# Конструктор сайта imtera.ru

Статичный многостраничник, который собирается из модулей (как прототип DailyGrow).
Правим только исходники, собираем `build.py`, смотрим локально, git, затем на прод Hostland.

## Структура

```
site/
  build.py            сборщик: pages/ + partials/ -> dist/
  manifest.json       реестр страниц (id, page, out, title, description, canonical)
  partials/           общие части всех страниц
    head.html         <head>: мета, SEO, шрифты, подключение css
    nav.html          шапка
    footer.html       подвал
    modal.html        модалка заявки
  pages/              тело каждой страницы (между шапкой и футером)
    index.html        главная
  assets/             css, js, картинки (копируются в dist как есть)
    css/main.css
    js/main.js
    img/
  dist/               СОБРАННЫЙ сайт (в .gitignore) — это уходит на Hostland
```

## Рабочий цикл

```bash
git pull
cd site && python build.py        # собрать dist/
# правим pages/ или partials/ или assets/, снова build.py
git add -A && git commit -m "..." && git push
```

Локальный просмотр: открыть `dist/index.html` через локальный сервер
(`cd site/dist && python -m http.server 8000`, затем http://127.0.0.1:8000).
Просто через file:// шрифты и часть ссылок работают криво, лучше сервером.

## Как добавить страницу

1. Создать `pages/<путь>.html` (только тело страницы, без head/nav/footer).
2. Добавить запись в `manifest.json` -> `pages[]` (page = путь в pages/, out = путь в dist/).
3. `python build.py`. Соседние страницы и партиалы не трогаем.

Пример записи для страницы услуги:
```json
{ "id": "uslugi-seo", "page": "uslugi/seo.html", "out": "uslugi/seo.html",
  "title": "SEO-продвижение — Imtera", "description": "...", "canonical": "/uslugi/seo" }
```

## Плейсхолдеры (подставляет build.py)

- `{{HEAD}} {{NAV}} {{FOOTER}} {{MODAL}}` — общие части (вставляет сборщик).
- `{{TITLE}} {{DESCRIPTION}} {{CANONICAL}}` — из manifest.json.
- `{{BASE}}` — относительный путь до корня (для вложенных страниц), чтобы
  ссылки на assets работали и локально, и на проде.

## Деплой на Hostland

Выгружаем содержимое `dist/` в корень сайта на сервере imtera
(185.26.122.81, НЕ ftp11). Доступы брать из памяти по хостингу imtera.
Перед заменой боевого сайта снять бэкап текущего.

## Формы

Формы шлют лид в Б24 (вебхук imtera.bitrix24.ru), ответственный — Ирина Старун (621).
Логика в `assets/js/main.js`.
