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
    kind ENUM('game','training') NOT NULL DEFAULT 'game',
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

-- демо-игры (ближайшие дни)
INSERT INTO games (d,time_start,time_end,title,level,courts_label,price,capacity,filled_extra,status,reg_deadline)
SELECT '2026-11-22','21:00','00:00','Воскресная Движуха','любой','3,4,5,6',500,24,17,'open','2026-11-21 21:00:00'
WHERE NOT EXISTS (SELECT 1 FROM games WHERE d='2026-11-22' AND title='Воскресная Движуха');

INSERT INTO games (d,time_start,time_end,title,level,courts_label,price,capacity,filled_extra,status,reg_deadline)
SELECT '2026-11-22','11:00','13:00','Утренняя игра','любой','4',1000,6,0,'open','2026-11-21 11:00:00'
WHERE NOT EXISTS (SELECT 1 FROM games WHERE d='2026-11-22' AND title='Утренняя игра');

INSERT INTO games (d,time_start,time_end,title,level,courts_label,price,capacity,filled_extra,status,reg_deadline)
SELECT '2026-11-20','20:00','22:00','Вечерний волейбол','любой','3,4',600,12,5,'open','2026-11-20 18:00:00'
WHERE NOT EXISTS (SELECT 1 FROM games WHERE d='2026-11-20' AND title='Вечерний волейбол');

INSERT INTO games (d,time_start,time_end,title,level,courts_label,price,capacity,filled_extra,status,reg_deadline)
SELECT '2026-11-21','19:00','21:00','Субботняя игра','любой','5,6',600,12,7,'open','2026-11-21 17:00:00'
WHERE NOT EXISTS (SELECT 1 FROM games WHERE d='2026-11-21' AND title='Субботняя игра');

-- миграция для существующих БД: добавить kind, если его нет (MySQL 5.7 без IF NOT EXISTS)
SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='games' AND COLUMN_NAME='kind');
SET @s := IF(@c=0, 'ALTER TABLE games ADD COLUMN kind ENUM(''game'',''training'') NOT NULL DEFAULT ''game'' AFTER level', 'DO 0');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

-- миграция: добавить location, если его нет
SET @cl := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='games' AND COLUMN_NAME='location');
SET @sl := IF(@cl=0, 'ALTER TABLE games ADD COLUMN location VARCHAR(160) NOT NULL DEFAULT '''' AFTER kind', 'DO 0');
PREPARE stl FROM @sl; EXECUTE stl; DEALLOCATE PREPARE stl;
-- заполнить локацию по умолчанию у демо-игр
UPDATE games SET location='MatchPoint · Международная улица, 20' WHERE location='';

-- демо-тренировка (для показа типа «тренировка» в сетке)
INSERT INTO games (d,time_start,time_end,title,level,kind,courts_label,price,capacity,filled_extra,status,reg_deadline)
SELECT '2026-11-21','11:00','13:00','Приём и защита','любой','training','4',700,6,2,'open','2026-11-21 09:00:00'
WHERE NOT EXISTS (SELECT 1 FROM games WHERE d='2026-11-21' AND kind='training');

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

-- «Воскресная Движуха»: реальные участники (основа 12/12 + резерв) для блоков
UPDATE games SET capacity=12, filled_extra=0 WHERE d='2026-11-22' AND title='Воскресная Движуха';

-- основа (active)
INSERT INTO clients (name,phone) SELECT 'GaLina','+79990000001' WHERE NOT EXISTS (SELECT 1 FROM clients WHERE phone='+79990000001');
INSERT INTO clients (name,phone) SELECT 'Ксения','+79990000002' WHERE NOT EXISTS (SELECT 1 FROM clients WHERE phone='+79990000002');
INSERT INTO clients (name,phone) SELECT 'Alexey','+79990000010' WHERE NOT EXISTS (SELECT 1 FROM clients WHERE phone='+79990000010');
INSERT INTO clients (name,phone) SELECT 'valeria','+79990000011' WHERE NOT EXISTS (SELECT 1 FROM clients WHERE phone='+79990000011');
INSERT INTO clients (name,phone) SELECT 'Lucker','+79990000012' WHERE NOT EXISTS (SELECT 1 FROM clients WHERE phone='+79990000012');
INSERT INTO clients (name,phone) SELECT 'Павел','+79990000013' WHERE NOT EXISTS (SELECT 1 FROM clients WHERE phone='+79990000013');
INSERT INTO clients (name,phone) SELECT 'Андрей','+79990000014' WHERE NOT EXISTS (SELECT 1 FROM clients WHERE phone='+79990000014');
INSERT INTO clients (name,phone) SELECT 'Дмитрий','+79990000015' WHERE NOT EXISTS (SELECT 1 FROM clients WHERE phone='+79990000015');
-- резерв (reserve)
INSERT INTO clients (name,phone) SELECT 'RomanGi','+79990000020' WHERE NOT EXISTS (SELECT 1 FROM clients WHERE phone='+79990000020');
INSERT INTO clients (name,phone) SELECT 'Munis','+79990000021' WHERE NOT EXISTS (SELECT 1 FROM clients WHERE phone='+79990000021');
INSERT INTO clients (name,phone) SELECT 'Svetlana','+79990000022' WHERE NOT EXISTS (SELECT 1 FROM clients WHERE phone='+79990000022');

-- регистрации основы: (phone, seats)
INSERT INTO game_registrations (game_id,client_id,seats,status) SELECT g.id,c.id,1,'active' FROM games g JOIN clients c ON c.phone='+79990000001' WHERE g.d='2026-11-22' AND g.title='Воскресная Движуха' AND NOT EXISTS (SELECT 1 FROM game_registrations r WHERE r.game_id=g.id AND r.client_id=c.id);
INSERT INTO game_registrations (game_id,client_id,seats,status) SELECT g.id,c.id,1,'active' FROM games g JOIN clients c ON c.phone='+79990000002' WHERE g.d='2026-11-22' AND g.title='Воскресная Движуха' AND NOT EXISTS (SELECT 1 FROM game_registrations r WHERE r.game_id=g.id AND r.client_id=c.id);
INSERT INTO game_registrations (game_id,client_id,seats,status) SELECT g.id,c.id,2,'active' FROM games g JOIN clients c ON c.phone='+79990000010' WHERE g.d='2026-11-22' AND g.title='Воскресная Движуха' AND NOT EXISTS (SELECT 1 FROM game_registrations r WHERE r.game_id=g.id AND r.client_id=c.id);
INSERT INTO game_registrations (game_id,client_id,seats,status) SELECT g.id,c.id,2,'active' FROM games g JOIN clients c ON c.phone='+79990000011' WHERE g.d='2026-11-22' AND g.title='Воскресная Движуха' AND NOT EXISTS (SELECT 1 FROM game_registrations r WHERE r.game_id=g.id AND r.client_id=c.id);
INSERT INTO game_registrations (game_id,client_id,seats,status) SELECT g.id,c.id,1,'active' FROM games g JOIN clients c ON c.phone='+79990000012' WHERE g.d='2026-11-22' AND g.title='Воскресная Движуха' AND NOT EXISTS (SELECT 1 FROM game_registrations r WHERE r.game_id=g.id AND r.client_id=c.id);
INSERT INTO game_registrations (game_id,client_id,seats,status) SELECT g.id,c.id,2,'active' FROM games g JOIN clients c ON c.phone='+79990000013' WHERE g.d='2026-11-22' AND g.title='Воскресная Движуха' AND NOT EXISTS (SELECT 1 FROM game_registrations r WHERE r.game_id=g.id AND r.client_id=c.id);
INSERT INTO game_registrations (game_id,client_id,seats,status) SELECT g.id,c.id,1,'active' FROM games g JOIN clients c ON c.phone='+79990000014' WHERE g.d='2026-11-22' AND g.title='Воскресная Движуха' AND NOT EXISTS (SELECT 1 FROM game_registrations r WHERE r.game_id=g.id AND r.client_id=c.id);
INSERT INTO game_registrations (game_id,client_id,seats,status) SELECT g.id,c.id,1,'active' FROM games g JOIN clients c ON c.phone='+79990000015' WHERE g.d='2026-11-22' AND g.title='Воскресная Движуха' AND NOT EXISTS (SELECT 1 FROM game_registrations r WHERE r.game_id=g.id AND r.client_id=c.id);
-- регистрации резерва:
INSERT INTO game_registrations (game_id,client_id,seats,status) SELECT g.id,c.id,1,'reserve' FROM games g JOIN clients c ON c.phone='+79990000020' WHERE g.d='2026-11-22' AND g.title='Воскресная Движуха' AND NOT EXISTS (SELECT 1 FROM game_registrations r WHERE r.game_id=g.id AND r.client_id=c.id);
INSERT INTO game_registrations (game_id,client_id,seats,status) SELECT g.id,c.id,2,'reserve' FROM games g JOIN clients c ON c.phone='+79990000021' WHERE g.d='2026-11-22' AND g.title='Воскресная Движуха' AND NOT EXISTS (SELECT 1 FROM game_registrations r WHERE r.game_id=g.id AND r.client_id=c.id);
INSERT INTO game_registrations (game_id,client_id,seats,status) SELECT g.id,c.id,4,'reserve' FROM games g JOIN clients c ON c.phone='+79990000022' WHERE g.d='2026-11-22' AND g.title='Воскресная Движуха' AND NOT EXISTS (SELECT 1 FROM game_registrations r WHERE r.game_id=g.id AND r.client_id=c.id);

SELECT g.id, g.d, g.title, g.capacity, g.filled_extra,
       g.filled_extra + COALESCE((SELECT SUM(r.seats) FROM game_registrations r WHERE r.game_id=g.id AND r.status='active'),0) AS filled,
       COALESCE((SELECT SUM(r.seats) FROM game_registrations r WHERE r.game_id=g.id AND r.status='reserve'),0) AS reserve
FROM games g ORDER BY g.d, g.time_start;
