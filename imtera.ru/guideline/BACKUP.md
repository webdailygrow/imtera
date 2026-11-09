# Бэкап проекта imtera.ru

Два уровня защиты данных:

1. **Git (GitHub)** — код и документы. Репозиторий `#DailyApp`, подпапка `imtera.ru`.
   В git НЕ попадает: `app/` (SaaS + секреты), `tools/` (клиентские данные), `_backups/`,
   `strategy/_локально/`, дампы `*.sql`, собранный `dist/`. Это нормально — секреты и
   клиентские данные в облачном репо не держим.

2. **Полный локальный бэкап на F:** — `scripts/backup-to-F.ps1`. Снимает ВЕСЬ проект,
   включая то, чего нет в git (app/, tools/, strategy/_локально, дампы БД). Это запасная
   копия «всего состояния» на втором диске.

## Что и куда

- Источник: вся папка `imtera.ru/`.
- Назначение: `F:\Бекап\Imtera.ru\ДД.ММ.ГГ` (суточные снимки, как у соседних проектов).
- Исключается (пересобирается/не нужно): `node_modules`, `dist`, `.astro`, любые `.git`, `*.log`, сам `_backups`.
- Ротация: хранятся последние **10** суточных снимков, старые удаляются.
- Журнал последнего запуска: `F:\Бекап\Imtera.ru\last-backup.log`.
- Если F: не подключён — скрипт просто пропускает бэкап (не падает).

## Ручной запуск

Из корня `imtera.ru`:

```powershell
powershell -ExecutionPolicy Bypass -File scripts\backup-to-F.ps1
```

## Автозапуск (Планировщик Windows)

Ежедневно в 20:00. Команда (один раз, в PowerShell от текущего пользователя):

```powershell
schtasks /Create /TN "Imtera backup to F" /SC DAILY /ST 20:00 /F /TR "powershell -NoProfile -ExecutionPolicy Bypass -File \"D:\DC\DailyGrow\#DailyApp\imtera.ru\scripts\backup-to-F.ps1\""
```

Проверить / запустить вручную / удалить:

```powershell
schtasks /Query  /TN "Imtera backup to F"
schtasks /Run    /TN "Imtera backup to F"
schtasks /Delete /TN "Imtera backup to F" /F
```

Задача молча пропускает запуск, когда диск F: не подключён, поэтому её можно держать включённой постоянно.

> ВАЖНО: `scripts/backup-to-F.ps1` должен быть сохранён в **UTF-8 с BOM**. Планировщик запускает Windows PowerShell 5.1, который без BOM читает кириллицу (путь `F:\Бекап\…`) в ANSI и ломает путь — задача падает. С BOM всё читается верно. При правке скрипта сохраняйте кодировку с BOM.

## Альтернатива — бэкап на каждый коммит

Если хочется снимок именно в момент коммита, добавить git-хук `post-commit` в `#DailyApp/.git/hooks/post-commit`:

```sh
#!/bin/sh
powershell -NoProfile -ExecutionPolicy Bypass -File "D:/DC/DailyGrow/#DailyApp/imtera.ru/scripts/backup-to-F.ps1"
```

Хук локальный (в git не коммитится, на каждом ПК свой) и сработает только там, где подключён F:.
