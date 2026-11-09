# Полный локальный бэкап проекта imtera.ru на диск F: (второй/внешний диск ПК).
# Снимок: F:\Бекап\Imtera.ru\ДД.ММ.ГГ  (как у соседних проектов).
# Бэкапит ВЕСЬ проект, включая то, чего нет в git (app/ с SaaS и секретами,
# tools/ с клиентскими данными, strategy/_локально, _backups/db с дампами).
# Исключает только то, что пересобирается или не нужно: node_modules, dist,
# .astro, любые .git (история и так на GitHub), логи.
#
# Ручной запуск (из корня imtera.ru):
#   powershell -ExecutionPolicy Bypass -File scripts\backup-to-F.ps1
# Автозапуск — см. guideline\BACKUP.md (Планировщик Windows).

$ErrorActionPreference = 'Stop'
$src  = Split-Path -Parent $PSScriptRoot        # корень проекта (на уровень выше scripts)
$root = 'F:\Бекап\Imtera.ru'
$date = Get-Date -Format 'dd.MM.yy'
$dst  = Join-Path $root $date
$keep = 10                                       # сколько последних суточных снимков хранить

if (-not (Test-Path 'F:\')) {
  Write-Warning 'Диск F: недоступен — бэкап пропущен (подключи диск и запусти снова).'
  exit 0                                          # не падаем: для автозапуска это норм
}
New-Item -ItemType Directory -Force -Path $dst | Out-Null

Write-Host "Бэкап: $src  ->  $dst"
# /MIR — зеркалим суточную папку (чтобы удалённые файлы не копились), /XD — исключить папки,
# /XF — исключить файлы. Бэкап за сегодня перезаписывается (идемпотентно).
robocopy $src $dst /MIR `
  /XD node_modules dist .astro .git _backups `
  /XF *.log `
  /R:1 /W:1 /NFL /NDL /NP | Out-Null
# robocopy: коды 0..7 — успех, >=8 — ошибка.
if ($LASTEXITCODE -ge 8) { Write-Error "robocopy вернул $LASTEXITCODE — бэкап с ошибками." ; exit 1 }

# Ротация: оставляем $keep последних суточных папок, старые удаляем.
Get-ChildItem $root -Directory |
  Sort-Object LastWriteTime -Descending |
  Select-Object -Skip $keep |
  ForEach-Object { Remove-Item $_.FullName -Recurse -Force }

# Лог последнего запуска.
"{0}  ->  {1}  (robocopy={2})" -f (Get-Date -Format 'yyyy-MM-dd HH:mm'), $dst, $LASTEXITCODE |
  Out-File (Join-Path $root 'last-backup.log') -Encoding utf8 -Append

Write-Host "Готово. Снимок в $dst (храним последние $keep суток)."
exit 0   # robocopy отдаёт 1 при успешном копировании — нормализуем код выхода для планировщика
