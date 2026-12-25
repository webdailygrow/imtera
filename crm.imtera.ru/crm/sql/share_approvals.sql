CREATE TABLE IF NOT EXISTS mini_share_approvals (
 token CHAR(24) PRIMARY KEY, code CHAR(24) NOT NULL, chat_id BIGINT NOT NULL,
 thread_id BIGINT NOT NULL, message_id BIGINT NOT NULL, title VARCHAR(180) NOT NULL,
 state VARCHAR(16) NOT NULL, expires INT NOT NULL,
 UNIQUE(code,chat_id,message_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
