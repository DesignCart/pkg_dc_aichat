ALTER TABLE `#__dcaichat_log`
    ADD COLUMN `conversation` VARCHAR(64) NOT NULL DEFAULT '' AFTER `session`,
    ADD KEY `conversation_time` (`conversation`, `created`);
