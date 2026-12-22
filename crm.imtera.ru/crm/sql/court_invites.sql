CREATE TABLE IF NOT EXISTS court_invites (
 project_id INT NOT NULL, client_id INT NOT NULL, group_id INT NOT NULL,
 invite_hash CHAR(64) NOT NULL,
 PRIMARY KEY (project_id,client_id,group_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
