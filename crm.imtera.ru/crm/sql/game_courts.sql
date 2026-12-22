CREATE TABLE IF NOT EXISTS game_courts (
 project_id INT NOT NULL,
 game_id INT NOT NULL,
 court_id INT NOT NULL,
 PRIMARY KEY (project_id,game_id,court_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
