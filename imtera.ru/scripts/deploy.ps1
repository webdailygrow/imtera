# Деплой сайта imtera.ru одной командой: сборка Astro + заливка dist на Hostland (FTP).
# Экономит токены: вместо ручного цикла curl на каждый файл — одна команда и один итог.
#
# Запуск (из корня imtera.ru):
#   powershell -ExecutionPolicy Bypass -File scripts\deploy.ps1            # сборка + заливка всего dist
#   powershell -ExecutionPolicy Bypass -File scripts\deploy.ps1 -NoBuild   # залить уже собранный dist
#   powershell -ExecutionPolicy Bypass -File scripts\deploy.ps1 -Only index.html,assets/css/main.css
#
# Доступы берутся из scripts\ftp.local.ps1 (вне git). Папку /seo-audit/ на сервере не трогаем:
# заливка только добавляет/перезаписывает файлы из dist, ничего не удаляет.
param(
  [switch]$NoBuild,
  [string[]]$Only       # залить только эти пути относительно dist (если нужно точечно)
)
$ErrorActionPreference = 'Stop'
$root = Split-Path -Parent $PSScriptRoot        # корень проекта
$dist = Join-Path $root 'astro\dist'
$creds = Join-Path $PSScriptRoot 'ftp.local.ps1'

if (-not (Test-Path $creds)) {
  Write-Error "Нет $creds. Скопируй шаблон и впиши доступы FTP (host/user/pass/root)."
}
. $creds

# 1. Сборка (через build.mjs — обход '#' в пути). Пропускается с -NoBuild.
if (-not $NoBuild) {
  Write-Host '→ Сборка Astro...'
  Push-Location (Join-Path $root 'astro')
  try { node build.mjs | Out-Null } finally { Pop-Location }
}
if (-not (Test-Path $dist)) { Write-Error "Нет собранного dist: $dist. Запусти без -NoBuild." }

# 2. Список файлов для заливки.
if ($Only) {
  $files = $Only | ForEach-Object { Get-Item (Join-Path $dist $_) }
} else {
  $files = Get-ChildItem $dist -Recurse -File
}

# 3. Заливка. Один curl на файл, но без ручного участия — и один общий итог.
$base = "ftp://${FtpUser}:${FtpPass}@$FtpHost/$FtpRoot"
$ok = 0; $fail = 0
foreach ($f in $files) {
  $rel = $f.FullName.Substring($dist.Length + 1).Replace('\', '/')
  $code = (& curl.exe -s --ssl-no-revoke --disable-epsv --ftp-create-dirs -T $f.FullName "$base/$rel" -w '%{http_code}')
  if ($code -eq '226' -or $code -eq '250') { $ok++ } else { $fail++; Write-Host "  ! $rel -> $code" }
}
Write-Host ("✓ Залито: {0} файлов, ошибок: {1}. Корень: {2}" -f $ok, $fail, $FtpRoot)
if ($fail -gt 0) { exit 1 }
