CREATE TABLE IF NOT EXISTS court_requests (
 group_id INT NOT NULL, client_id INT NOT NULL, project_id INT NOT NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 PRIMARY KEY(group_id,client_id), KEY by_player(project_id,client_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS court_launch (
 tg_id BIGINT PRIMARY KEY, group_id INT NOT NULL, expires_at BIGINT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
