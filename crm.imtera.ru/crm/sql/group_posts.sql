CREATE TABLE IF NOT EXISTS mini_group_links (
 project_id INT NOT NULL, tg_id BIGINT NOT NULL, code CHAR(24) NOT NULL UNIQUE,
 expires INT NOT NULL, game_id INT NOT NULL DEFAULT 0, topic VARCHAR(100) NOT NULL DEFAULT '', feedback VARCHAR(180) NOT NULL DEFAULT '',
 PRIMARY KEY(project_id,tg_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS mini_groups (
 project_id INT NOT NULL, chat_id BIGINT NOT NULL, title VARCHAR(255) NOT NULL,
 linked_by BIGINT NOT NULL, thread_id BIGINT NOT NULL DEFAULT 0, topic VARCHAR(100) NOT NULL DEFAULT '', PRIMARY KEY(project_id,chat_id,linked_by,thread_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS mini_group_posts (
 project_id INT NOT NULL, chat_id BIGINT NOT NULL, game_id INT NOT NULL,
 message_id BIGINT NOT NULL, token CHAR(24) NOT NULL UNIQUE, fingerprint CHAR(64) NOT NULL,
 linked_by BIGINT NOT NULL, thread_id BIGINT NOT NULL DEFAULT 0, PRIMARY KEY(project_id,chat_id,game_id,linked_by,thread_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS mini_share_results (
 code CHAR(24) NOT NULL, chat_id BIGINT NOT NULL, thread_id BIGINT NOT NULL,
 title VARCHAR(180) NOT NULL, outcome VARCHAR(32) NOT NULL, expires INT NOT NULL,
 PRIMARY KEY(code,chat_id,thread_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS mini_share_approvals (
 token CHAR(24) PRIMARY KEY, code CHAR(24) NOT NULL, chat_id BIGINT NOT NULL,
 thread_id BIGINT NOT NULL, message_id BIGINT NOT NULL, title VARCHAR(180) NOT NULL,
 state VARCHAR(16) NOT NULL, expires INT NOT NULL,
 UNIQUE(code,chat_id,message_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS mini_hidden_topics (
 project_id INT NOT NULL, linked_by BIGINT NOT NULL, chat_id BIGINT NOT NULL, thread_id BIGINT NOT NULL,
 PRIMARY KEY(project_id,linked_by,chat_id,thread_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
