CREATE TABLE IF NOT EXISTS court_rules (
 court_id INT PRIMARY KEY, project_id INT NOT NULL, venue_id INT NOT NULL,
 enabled TINYINT NOT NULL DEFAULT 0, week TEXT NOT NULL,
 KEY by_project(project_id,enabled)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS court_groups (
 id INT AUTO_INCREMENT PRIMARY KEY, project_id INT NOT NULL, host_id INT NOT NULL,
 venue_id INT NOT NULL, court_id INT NOT NULL, flexible TINYINT NOT NULL,
 d DATE NOT NULL, start_hour INT NOT NULL, duration INT NOT NULL,
 total INT NOT NULL, capacity INT NOT NULL, levels VARCHAR(160) NOT NULL,
 visibility VARCHAR(10) NOT NULL, split_fee TINYINT NOT NULL,
 state VARCHAR(12) NOT NULL, invite CHAR(24) NOT NULL UNIQUE,
 request_key VARCHAR(64) NOT NULL, roster TEXT NOT NULL, revision INT NOT NULL DEFAULT 1,
 UNIQUE KEY retry(project_id,host_id,request_key), KEY upcoming(project_id,d)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS court_hours (
 booking_id INT PRIMARY KEY, group_id INT NOT NULL, price INT NOT NULL, KEY by_group(group_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
