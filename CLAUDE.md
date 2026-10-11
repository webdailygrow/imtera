# DailyGrow — инструкции проекта

**СНАЧАЛА прочитай `CONTEXT.md` в корне репозитория** — там полное состояние проекта, правила, карта модулей и открытые задачи. Память Claude и история чатов НЕ синхронизируются между машинами (ПК/мак) — `CONTEXT.md` их заменяет как точка входа.

## Коротко (детали — в CONTEXT.md)
- Прототип платформы DailyGrow собирается из модулей: правим **только** `Platform/src/<модуль>` (+ `manifest.json`), затем `cd Platform && python build.py`.
- `build.py` пишет `dist/dailygrow_platform.html` **и** корневой `Platform/dailygrow_platform.html` (его открывают локально по `file://`).
- **Онлайн-артефакты не используем** — только git + локальный HTML. Синк ПК↔мак через `git pull`/`git push`.
- Иконки — внешние github-ссылки (`raw.githubusercontent.com/webdailygrow/icons`), не base64 и не `/_blob/`.
- Только обезличенные демо-данные (без реальных диалогов/PII). Секреты/`.env`/дампы — не коммитить.
- Никогда не читать весь собранный HTML целиком — только нужный модуль (экономия токенов). Проверка синтаксиса: extract `<script>` из `dist/` → `node --check`.

## Рабочий цикл
```bash
git pull
cd Platform && python build.py
# правки в src/, снова build.py
git add -A && git commit -m "vNN: ..." && git push
```
