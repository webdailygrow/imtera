# DailyGrow — #DailyApp

Прототипы и рабочие материалы платформы DailyGrow (iPaaS + AI). Приватный репозиторий для синхронизации между машинами (Windows / MacBook).

## Структура

- **`Platform/`** — основной модульный прототип платформы.
  - `src/` — модули (правим **только здесь**).
  - `build.py` → собирает `dist/dailygrow_platform.html` (полный прототип).
  - `build_dialogs.py` → собирает `dist/dialogs_b24.html` (отдельная лёгкая сборка «Диалоги Б24»).
  - `manifest.json` — порядок модулей + версия.
  - `dailygrow_platform.html` — снапшот последней сборки (синхронизирован с `dist/`).
- **`Guideline/`** — дизайн-система, архитектура, план, фидбек разработчикам.
- **`Sunvolley/`** — прототипы для клиента SunVolley.
- **`hub_prototype.html`** — ранний прототип единого кабинета.

## Сборка прототипа

```bash
cd Platform
python build.py          # -> dist/dailygrow_platform.html
python build_dialogs.py  # -> dist/dialogs_b24.html
```

Рабочий цикл: правим `src/<модуль>` → `python build.py` → публикуем `dist/`.

## Правила

- Иконки — внешние (`raw.githubusercontent.com/webdailygrow/icons`), не base64.
- В прототипах — только **обезличенные** демо-данные (без реальных диалогов/PII).
- Боевые `.env`, ключи, дампы, реальные выгрузки — **не коммитить** (см. `.gitignore`).
