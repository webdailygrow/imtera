-- Existing installations only. Back up these three tables before applying once.
ALTER TABLE mini_group_links ADD game_id INT NOT NULL DEFAULT 0, ADD topic VARCHAR(100) NOT NULL DEFAULT '';
ALTER TABLE mini_groups ADD thread_id BIGINT NOT NULL DEFAULT 0, ADD topic VARCHAR(100) NOT NULL DEFAULT '', DROP PRIMARY KEY, ADD PRIMARY KEY(project_id,chat_id,linked_by,thread_id);
ALTER TABLE mini_group_posts ADD linked_by BIGINT NOT NULL DEFAULT 0, ADD thread_id BIGINT NOT NULL DEFAULT 0, DROP PRIMARY KEY, ADD PRIMARY KEY(project_id,chat_id,game_id,linked_by,thread_id);
UPDATE mini_group_posts p JOIN mini_groups c ON c.project_id=p.project_id AND c.chat_id=p.chat_id SET p.linked_by=c.linked_by WHERE p.linked_by=0;
