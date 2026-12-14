CREATE TABLE IF NOT EXISTS mini_roles (
 project_id INT NOT NULL, tg_id BIGINT NOT NULL, access_level TINYINT NOT NULL,
 granted_by INT NOT NULL, changed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 PRIMARY KEY(project_id,tg_id)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS mini_owners (
 game_id INT PRIMARY KEY, project_id INT NOT NULL, tg_id BIGINT NOT NULL,
 request_id VARCHAR(64) NOT NULL, UNIQUE KEY once_only(project_id,tg_id,request_id)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS mini_settings (
 project_id INT PRIMARY KEY, player_games TINYINT NOT NULL DEFAULT 0
) ENGINE=InnoDB;
