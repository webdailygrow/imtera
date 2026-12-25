CREATE TABLE IF NOT EXISTS mini_share_results (
 code CHAR(24) NOT NULL, chat_id BIGINT NOT NULL, thread_id BIGINT NOT NULL,
 title VARCHAR(180) NOT NULL, outcome VARCHAR(32) NOT NULL, expires INT NOT NULL,
 PRIMARY KEY(code,chat_id,thread_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
