CREATE TABLE IF NOT EXISTS game_reminders (
 game_id INT NOT NULL, tg_id BIGINT NOT NULL, starts_at DATETIME NOT NULL,
 hours_before TINYINT NOT NULL, sent_at DATETIME NULL, retry_at DATETIME NULL,
 error_code INT NULL, PRIMARY KEY(game_id,tg_id,starts_at,hours_before)
) ENGINE=InnoDB;
