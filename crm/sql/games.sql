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
    status ENUM('active','cancelled') NOT NULL DEFAULT 'active',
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

-- демо-участники на «Воскресную Движуху» (к счётчику filled_extra=17 добавят 2 → 19/24)
INSERT INTO clients (name,phone) SELECT 'GaLina','+79990000001' WHERE NOT EXISTS (SELECT 1 FROM clients WHERE phone='+79990000001');
INSERT INTO clients (name,phone) SELECT 'Ксения','+79990000002' WHERE NOT EXISTS (SELECT 1 FROM clients WHERE phone='+79990000002');

INSERT INTO game_registrations (game_id,client_id,partner_name,status)
SELECT g.id,c.id,'','active' FROM games g JOIN clients c ON c.phone='+79990000001'
WHERE g.d='2026-11-22' AND g.title='Воскресная Движуха'
AND NOT EXISTS (SELECT 1 FROM game_registrations r WHERE r.game_id=g.id AND r.client_id=c.id);

INSERT INTO game_registrations (game_id,client_id,partner_name,status)
SELECT g.id,c.id,'','active' FROM games g JOIN clients c ON c.phone='+79990000002'
WHERE g.d='2026-11-22' AND g.title='Воскресная Движуха'
AND NOT EXISTS (SELECT 1 FROM game_registrations r WHERE r.game_id=g.id AND r.client_id=c.id);

SELECT g.id, g.d, g.title, g.capacity, g.filled_extra,
       g.filled_extra + COALESCE((SELECT SUM(1 + (r.partner_name<>'')) FROM game_registrations r WHERE r.game_id=g.id AND r.status='active'),0) AS filled
FROM games g ORDER BY g.d, g.time_start;
