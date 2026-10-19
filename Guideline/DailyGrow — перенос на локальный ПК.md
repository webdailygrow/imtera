# DailyGrow — перенос проектов на локальный ПК

**Назначение:** развернуть проекты локально для разработки/изучения.
**Дата:** 2026-10-10
**Рабочая ОС:** **Windows → WSL2 (Ubuntu).** Это самый простой путь для Laravel на Windows: внутри WSL команды те же, что для Linux/macOS (вместо `brew` — `apt`). Нативная установка PHP 8.1/8.4 на Windows возможна, но возни больше. Альтернативы (Laravel Herd for Windows, Docker Desktop) — см. п.7 и п.9.

> Важное про безопасность: `.env` с серверов содержит боевые ключи (ЮKassa/Robokassa, токены ботов, доступы к БД, DeepSeek). **Не копируйте боевой `.env` как есть.** Делайте локальный `.env` из `.env.example` и подставляйте тестовые/свои значения. Боевые секреты не коммитьте и не кладите в облака.

---

## 1. Что переносим

| Проект | Репозиторий | Сервер | Стек |
|---|---|---|---|
| **Платформа** (кабинет app.daily-grow.com) | `git@github.com:dood-/dailygrow.git` | 185.221.214.137 (`web_user`), `/var/www/ads` | Laravel 11, **PHP 8.4**, Inertia+Vue 3+TS, Vite, Filament, Horizon |
| **Рассылки** (dailyteam.ru) | `github.com/DVKuklin/ikkoCard-tg` | 185.221.213.251 (`admin`), `/var/www/dailyteam.ru/project` | Laravel 10, **PHP 8.1**, Backpack, Reverb, Sanctum |
| **iikotg** (realtime-помощник) | `github.com/DVKuklin/web-socket-test` | 185.221.213.251 (`admin`) | Laravel (вспомогательный realtime) |
| **ИИ/звонки** | уточнить (доступ к 185.221.214.153 ещё не открыт) | 185.221.214.153 (`admin`) | уточнить |

**Важно:** у платформы и рассылок **разные версии PHP** (8.4 vs 8.1). Локально держите обе — в WSL ставятся параллельно (`php8.4` / `php8.1`) и переключаются через `update-alternatives`, либо используйте Docker (у платформы есть `docker-compose.yml`).

**Решение по рассылкам (19.10):** для клиента рассылки — раздел единого кабинета. **Фронт** рассылок станет родным UI-модулем **платформы** (`dailygrow`), а **бэкенд-движок остаётся в `ikkoCard-tg`** на `185.221.213.251` и отдаёт платформе API (кампании/метрики/клиенты/usage). Поэтому локально нужны обе репы: платформа — для UI-модуля, `ikkoCard-tg` — для движка/API. Контракт — `TZ/API-контракт_Рассылки.md`.

---

## 0. Поставить WSL2 (один раз)

В **PowerShell от администратора**:
```powershell
wsl --install -d Ubuntu
# перезагрузка, затем Ubuntu попросит придумать логин/пароль Linux
wsl --set-default-version 2
wsl --update
```
Дальше **вся работа — внутри Ubuntu** (терминал «Ubuntu» или `wsl` в Windows Terminal).

> **Где держать проекты:** в домашней папке WSL (`~/` = `/home/<вы>`), **не** в `/mnt/c/...`. На `/mnt/c` (диск Windows) файловые операции и `composer/npm` в разы медленнее. Редактировать код удобно из **VS Code + расширение WSL** (`code .` внутри Ubuntu открывает проект в Windows-VS Code, работающем по WSL).

---

## 2. Что понадобится в WSL2 (Ubuntu)

Обновиться и поставить обе версии PHP через PPA `ondrej/php`:
```bash
sudo apt update && sudo apt -y upgrade
sudo apt -y install software-properties-common
sudo add-apt-repository -y ppa:ondrej/php && sudo apt update

# PHP 8.4 (платформа) + типовые расширения Laravel
sudo apt -y install php8.4 php8.4-cli php8.4-fpm \
  php8.4-mbstring php8.4-xml php8.4-bcmath php8.4-intl php8.4-curl \
  php8.4-mysql php8.4-redis php8.4-gd php8.4-zip php8.4-pcntl

# PHP 8.1 (рассылки) — те же расширения с префиксом php8.1-
sudo apt -y install php8.1 php8.1-cli php8.1-fpm \
  php8.1-mbstring php8.1-xml php8.1-bcmath php8.1-intl php8.1-curl \
  php8.1-mysql php8.1-redis php8.1-gd php8.1-zip php8.1-pcntl

# Composer
php8.4 -r "copy('https://getcomposer.org/installer','composer-setup.php');"
sudo php8.4 composer-setup.php --install-dir=/usr/local/bin --filename=composer
rm composer-setup.php

# Node через nvm (у проектов разные версии)
curl -o- https://raw.githubusercontent.com/nvm-sh/nvm/v0.39.7/install.sh | bash
# перезапустить терминал, затем: nvm install 22 && nvm install 20

# Базы и кэш, git
sudo apt -y install mysql-server redis-server git
```

Запустить сервисы:
```bash
sudo service mysql start
sudo service redis-server start
```
> В WSL сервисы не стартуют сами при загрузке — поднимайте их командой выше в начале сессии (или добавьте автозапуск в `~/.bashrc` / включите systemd в `/etc/wsl.conf`).

Переключение активной версии PHP (по умолчанию ставьте 8.4 для платформы):
```bash
sudo update-alternatives --set php /usr/bin/php8.4   # для платформы
# для рассылок: sudo update-alternatives --set php /usr/bin/php8.1
php -v                                               # проверить
```
> Можно не переключать глобально, а вызывать нужный бинарь явно: `php8.1 artisan ...`, `php8.4 artisan ...`.

> Альтернатива ручным версиям PHP — **Docker Desktop** (п.7) или **Laravel Herd for Windows** (держит несколько версий PHP из коробки).

---

## 3. Доступы, которые надо запросить заранее

1. **GitHub.** Доступ к приватным репам:
   - `dood-/dailygrow` (у первого разработчика / основателя);
   - `DVKuklin/ikkoCard-tg`, `DVKuklin/web-socket-test` (у второго).
   Сгенерируйте SSH-ключ **внутри WSL** (`ssh-keygen -t ed25519`) и добавьте его в GitHub (`Settings → SSH keys`), чтобы клонировать по `git@github.com:...`.
2. **`.env.example`** — он есть в репах, этого достаточно для старта. Боевой `.env` не нужен.
3. **Дамп БД** (по желанию, чтобы видеть реальные данные локально) — попросите разработчиков выгрузить **обезличенный** дамп. Без дампа базу поднимете миграциями и сидерами.
4. Для платежей/ботов локально — **тестовые** ключи (ЮKassa test mode, тестовый телеграм-бот), не боевые.

---

## 4. Платформа (dailygrow) — пошагово

```bash
sudo update-alternatives --set php /usr/bin/php8.4   # нужна 8.4: php -v
cd ~ && mkdir -p projects && cd projects             # домашняя папка WSL, НЕ /mnt/c
git clone git@github.com:dood-/dailygrow.git
cd dailygrow

composer install

cp .env.example .env
php artisan key:generate
```

Правки в `.env` (локальные):
```
APP_ENV=local
APP_DEBUG=true
APP_URL=http://localhost:8000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_DATABASE=dailygrow
DB_USERNAME=root
DB_PASSWORD=

QUEUE_CONNECTION=redis
REDIS_HOST=127.0.0.1
```
Боевые ключи (ЮKassa/Robokassa/Google Ads/Telegram) оставьте пустыми или тестовыми — без них кабинет запустится, не будут работать только соответствующие интеграции.

Создать БД и накатить структуру:
```bash
sudo mysql -e "CREATE DATABASE dailygrow CHARACTER SET utf8mb4;"
php artisan migrate         # при наличии сидеров: php artisan migrate --seed
```
> В свежем `mysql-server` под Ubuntu root ходит через `auth_socket` (поэтому `sudo mysql`). Если удобнее `root` с паролем — задайте его через `ALTER USER 'root'@'localhost' IDENTIFIED WITH caching_sha2_password BY '...';` и пропишите в `.env`.

Фронтенд (Inertia+Vue+Vite):
```bash
nvm use 22                      # версию уточнить в package.json/.nvmrc
npm install
npm run dev                     # Vite dev-сервер
```

Запуск:
```bash
php artisan serve               # http://localhost:8000 (откроется и в браузере Windows)
php artisan horizon             # очереди (нужен Redis) — в отдельном окне терминала
```

**Опционально** (для парсинга отзывов — Panther/Dusk) понадобится Chrome + chromedriver внутри WSL. Для изучения кода это не нужно, можно пропустить.

---

## 5. Рассылки (ikkoCard-tg) — пошагово

```bash
sudo update-alternatives --set php /usr/bin/php8.1   # нужна 8.1: php -v
cd ~/projects
git clone git@github.com:DVKuklin/ikkoCard-tg.git
cd ikkoCard-tg

composer install
cp .env.example .env
php artisan key:generate
```

`.env` — аналогично (своя БД `dailyteam`, Redis). Накатить:
```bash
sudo mysql -e "CREATE DATABASE dailyteam CHARACTER SET utf8mb4;"
php artisan migrate
```

Фронт/сборка:
```bash
npm install && npm run dev
```

Запуск + вебсокеты (Reverb):
```bash
php artisan serve
php artisan reverb:start        # realtime (вебсокеты)
php artisan queue:work          # рассылки идут через очередь
```
Админка — на Backpack (маршруты `/admin`), вход — через пользователя из сидера либо создайте вручную (`php artisan tinker` → `User::create([...])`).

> Боты (Telegram/WhatsApp/MAX) и iiko локально полноценно не заведутся без вебхуков на публичный URL. Для этого — туннель (`cloudflared tunnel` или `ngrok`) на локальный порт. Для изучения кода не требуется.

---

## 6. ИИ/звонки (185.221.214.153)

Доступ к серверу ещё не открыт (ждём добавления нового ключа под `admin`). Как откроется — определю репозиторий и стек и допишу этот раздел по аналогии.

---

## 7. Рекомендация: Docker vs WSL-локально

- **Платформа** — есть `docker-compose.yml` и каталог `docker/`. На Windows ставьте **Docker Desktop** с **WSL2-бэкендом** — это самый чистый путь (не надо вручную ставить PHP 8.4/MySQL/Redis). Команды запускайте из папки проекта **внутри WSL**:
  ```bash
  docker compose up -d
  docker compose exec app composer install
  docker compose exec app php artisan migrate
  ```
  Уточните у дева №1, актуален ли compose-файл и какие в нём сервисы.
- **Рассылки** — Docker-файла в проекте нет, разворачивайте в WSL (п.5) или соберите простой compose сами.
- Если не хотите возиться с версиями PHP и без Docker — **Laravel Herd for Windows** закрывает это одним приложением.

---

## 8. Частые грабли

- **Проекты в `/mnt/c`** — медленные `composer/npm` и ложные изменения прав. Держите код в `~/` внутри WSL.
- **Сервисы не поднялись** — в WSL их надо стартовать вручную: `sudo service mysql start`, `sudo service redis-server start` (или включить systemd в `/etc/wsl.conf`).
- **Разные версии PHP** (8.4 платформа / 8.1 рассылки) — главный источник ошибок `composer install`. Переключайте `update-alternatives --set php ...` или вызывайте `php8.1`/`php8.4` явно; либо Docker/Herd.
- **`composer install` падает на расширениях** — не хватает `ext-*`. Доставьте `php8.X-<ext>` (bcmath, intl, gd, zip, redis, pcntl, mbstring, xml, curl, mysql).
- **Horizon/очереди не работают** — не запущен Redis (`sudo service redis-server start`) или `php artisan horizon`/`queue:work`.
- **Vite: белый экран / 404 ассетов** — не запущен `npm run dev`, либо версия Node не та (сверьте `package.json` / `.nvmrc`, `nvm use`).
- **Миграции падают** — не та версия MySQL/charset; создавайте БД с `utf8mb4`.
- **Права доступа** — `storage/` и `bootstrap/cache/` должны быть записываемыми: `chmod -R 775 storage bootstrap/cache`.
- **Нельзя клонировать (Permission denied, publickey)** — ваш SSH-ключ (из WSL) не добавлен в GitHub или нет доступа к приватной репе.
- **Не копируйте боевой `.env`** — только `.env.example` + свои тестовые значения.

---

## 9. Другие ОС / без WSL

- **macOS** — то же самое через Homebrew: `brew install php php@8.1 composer nvm mysql redis git`; сервисы `brew services start mysql redis`; переключение версии `brew unlink php && brew link --overwrite --force php@8.1`.
- **Нативный Windows (без WSL)** — возможно, но с двумя версиями PHP и расширениями возни больше; проще **Laravel Herd for Windows** или **Docker Desktop**.

---

## 10. Порядок действий (коротко)

1. Поставить **WSL2 (Ubuntu)** — п.0.
2. Запросить доступ к GitHub-репам (оба разработчика), сгенерировать SSH-ключ в WSL и добавить в GitHub.
3. Поставить окружение в WSL (PHP 8.4 + 8.1 с расширениями, Composer, Node/nvm, MySQL, Redis) — или Docker Desktop / Herd.
4. Платформа: clone → composer → `.env` → migrate → `npm run dev` → `serve` + `horizon`.
5. Рассылки (PHP 8.1): clone → composer → `.env` → migrate → `serve` + `reverb` + `queue:work`.
6. (Позже) ИИ/звонки — после открытия доступа к серверу.
7. По желанию — обезличенный дамп БД от разработчиков для реальных данных.
