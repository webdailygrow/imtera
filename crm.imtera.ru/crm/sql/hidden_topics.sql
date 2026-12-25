CREATE TABLE IF NOT EXISTS mini_hidden_topics (
 project_id INT NOT NULL, linked_by BIGINT NOT NULL, chat_id BIGINT NOT NULL, thread_id BIGINT NOT NULL,
 PRIMARY KEY(project_id,linked_by,chat_id,thread_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
