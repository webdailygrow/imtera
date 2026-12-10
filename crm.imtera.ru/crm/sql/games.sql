-- Игры (сборные сессии) SunVolley. Запуск:
--   ssh ... 'mysql -uUSER -pPASS DB --default-character-set=utf8mb4' < crm/sql/games.sql
-- Идемпотентно: таблицы IF NOT EXISTS, сид через WHERE NOT EXISTS.
SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS games (
    id INT AUTO_INCREMENT PRIMARY KEY,
    project_id INT NOT NULL DEFAULT 1,
    d DATE NOT NULL,
    time_start VARCHAR(5) NOT NULL DEFAULT '',
    time_end VARCHAR(5) NOT NULL DEFAULT '',
    title VARCHAR(160) NOT NULL DEFAULT '',
    level VARCHAR(60) NOT NULL DEFAULT 'любой',
    kind ENUM('game','training','camp') NOT NULL DEFAULT 'game',
    location VARCHAR(160) NOT NULL DEFAULT '',
    courts_label VARCHAR(60) NOT NULL DEFAULT '',
    price INT NOT NULL DEFAULT 0,
    capacity INT NOT NULL DEFAULT 6,
    filled_extra INT NOT NULL DEFAULT 0,
    status ENUM('open','closed','cancelled') NOT NULL DEFAULT 'open',
    reg_deadline DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_day (d),
    KEY idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS game_registrations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    project_id INT NOT NULL DEFAULT 1,
    game_id INT NOT NULL,
    client_id INT NOT NULL,
    partner_name VARCHAR(120) NOT NULL DEFAULT '',
    seats TINYINT NOT NULL DEFAULT 1,
    paid TINYINT NOT NULL DEFAULT 0,
    status ENUM('active','reserve','cancelled') NOT NULL DEFAULT 'active',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_game (game_id),
    KEY idx_client (client_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Схема идёт без демо-игр: реальное расписание грузится отдельным скриптом
-- (crm/sql/schedule.sql). Ниже — только миграции столбцов для существующих БД.

-- миграция для существующих БД: добавить kind, если его нет (MySQL 5.7 без IF NOT EXISTS)
SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='games' AND COLUMN_NAME='kind');
SET @s := IF(@c=0, 'ALTER TABLE games ADD COLUMN kind ENUM(''game'',''training'',''camp'') NOT NULL DEFAULT ''game'' AFTER level', 'DO 0');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;
-- миграция: расширить enum kind значением 'camp' (кемпы)
ALTER TABLE games MODIFY kind ENUM('game','training','camp') NOT NULL DEFAULT 'game';

-- миграция: добавить location, если его нет
SET @cl := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='games' AND COLUMN_NAME='location');
SET @sl := IF(@cl=0, 'ALTER TABLE games ADD COLUMN location VARCHAR(160) NOT NULL DEFAULT '''' AFTER kind', 'DO 0');
PREPARE stl FROM @sl; EXECUTE stl; DEALLOCATE PREPARE stl;
-- миграция: добавить seats в регистрации, если нет
SET @cs := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='game_registrations' AND COLUMN_NAME='seats');
SET @ss := IF(@cs=0, 'ALTER TABLE game_registrations ADD COLUMN seats TINYINT NOT NULL DEFAULT 1 AFTER partner_name', 'DO 0');
PREPARE sts FROM @ss; EXECUTE sts; DEALLOCATE PREPARE sts;
-- статус reserve в enum (MODIFY идемпотентно)
ALTER TABLE game_registrations MODIFY status ENUM('active','reserve','cancelled') NOT NULL DEFAULT 'active';
-- миграция: добавить paid (оплачено менеджером), если нет
SET @cp := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='game_registrations' AND COLUMN_NAME='paid');
SET @sp := IF(@cp=0, 'ALTER TABLE game_registrations ADD COLUMN paid TINYINT NOT NULL DEFAULT 0 AFTER seats', 'DO 0');
PREPARE stp FROM @sp; EXECUTE stp; DEALLOCATE PREPARE stp;
-- перенести старых «напарников» в seats
UPDATE game_registrations SET seats=2 WHERE partner_name<>'' AND seats=1;

-- мессенджер-агностичность клиента: канал уведомлений (telegram|max|phone) + id в нём.
-- Вход пока только Telegram; MAX/др. добавляются как канал без переделки схемы.
SET @cm := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='clients' AND COLUMN_NAME='messenger');
SET @sm := IF(@cm=0, 'ALTER TABLE clients ADD COLUMN messenger VARCHAR(16) NULL', 'DO 0');
PREPARE stm FROM @sm; EXECUTE stm; DEALLOCATE PREPARE stm;
SET @cmi := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='clients' AND COLUMN_NAME='messenger_id');
SET @smi := IF(@cmi=0, 'ALTER TABLE clients ADD COLUMN messenger_id VARCHAR(64) NULL', 'DO 0');
PREPARE stmi FROM @smi; EXECUTE stmi; DEALLOCATE PREPARE stmi;
-- бэкфилл из существующего tg_id
UPDATE clients SET messenger='telegram', messenger_id=tg_id WHERE (messenger IS NULL OR messenger='') AND tg_id IS NOT NULL AND tg_id<>0;

-- телефон → NULLable: uniq_phone(project_id, phone) не применяется к NULL, поэтому много
-- Telegram-клиентов без телефона в одном проекте не конфликтуют (иначе Duplicate entry '1-').
ALTER TABLE clients MODIFY phone VARCHAR(20) NULL;
UPDATE clients SET phone=NULL WHERE phone='';

-- Настройки ЛК: площадки (локации игр/тренировок) и тренеры.
-- venues.name = строка локации целиком (напр. «MatchPoint · ул.Международная, 20»), пишется в games.location.
-- trainers.name = ФИ тренера, пишется в games.courts_label (виджет читает как тренера).
CREATE TABLE IF NOT EXISTS venues (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(160) NOT NULL,
    sort INT NOT NULL DEFAULT 0,
    active TINYINT NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS trainers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(120) NOT NULL,
    photo VARCHAR(255) NOT NULL DEFAULT '',
    sort INT NOT NULL DEFAULT 0,
    active TINYINT NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
-- сид (идемпотентно): площадка из текущего расписания + два тренера
INSERT INTO venues (name, sort)
    SELECT 'MatchPoint · ул.Международная, 20', 1 FROM DUAL
    WHERE NOT EXISTS (SELECT 1 FROM venues);
INSERT INTO trainers (name, sort)
    SELECT * FROM (SELECT 'Станислав Саломатов' AS n, 1 AS s UNION ALL SELECT 'Олег Киселев', 2) t
    WHERE NOT EXISTS (SELECT 1 FROM trainers);

-- ===== Мультипроект + чат через одного Telegram-бота =====
-- Один бот (@daily_appbot) обслуживает несколько проектов. Проект у клиента/юзера = project_id (уже есть в clients/users/games).
-- projects — справочник проектов; slug используется в deep-link /start, чтобы привязать клиента к проекту.
CREATE TABLE IF NOT EXISTS projects (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(120) NOT NULL,
    slug VARCHAR(40) NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_slug (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
INSERT INTO projects (id,name,slug) SELECT 1,'SunVolley','sunvolley' FROM DUAL
    WHERE NOT EXISTS (SELECT 1 FROM projects WHERE id=1);
-- bot_users — Telegram-пользователь ↔ бот: какой проект сейчас активен и нажал ли /start (бот может писать только тем, кто написал первым).
CREATE TABLE IF NOT EXISTS bot_users (
    tg_id BIGINT PRIMARY KEY,
    username VARCHAR(64) DEFAULT NULL,
    first_name VARCHAR(120) DEFAULT NULL,
    last_name VARCHAR(120) DEFAULT NULL,
    active_project_id INT NOT NULL DEFAULT 1,
    started TINYINT NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
-- messages — переписка менеджер↔клиент (и уведомления). direction in=от клиента, out=от менеджера/системы.
CREATE TABLE IF NOT EXISTS messages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    project_id INT NOT NULL DEFAULT 1,
    client_id INT NOT NULL,
    tg_id BIGINT DEFAULT NULL,
    direction ENUM('in','out') NOT NULL,
    kind VARCHAR(24) NOT NULL DEFAULT 'chat',
    text TEXT NOT NULL,
    tg_message_id BIGINT DEFAULT NULL,
    manager_id INT DEFAULT NULL,
    status VARCHAR(16) NOT NULL DEFAULT 'sent',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    read_at DATETIME DEFAULT NULL,
    KEY idx_client (client_id, id),
    KEY idx_unread (project_id, direction, read_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

SELECT g.id, g.d, g.title, g.capacity, g.filled_extra,
       g.filled_extra + COALESCE((SELECT SUM(r.seats) FROM game_registrations r WHERE r.game_id=g.id AND r.status='active'),0) AS filled,
       COALESCE((SELECT SUM(r.seats) FROM game_registrations r WHERE r.game_id=g.id AND r.status='reserve'),0) AS reserve
FROM games g ORDER BY g.d, g.time_start;
