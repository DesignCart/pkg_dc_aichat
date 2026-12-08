ALTER TABLE `#__dcaichat_vectors`
    ADD COLUMN `source` VARCHAR(32) NOT NULL DEFAULT 'article' AFTER `article_id`,
    ADD COLUMN `source_key` VARCHAR(100) NOT NULL DEFAULT '' AFTER `source`;

UPDATE `#__dcaichat_vectors`
SET `source` = 'article', `source_key` = CAST(`article_id` AS CHAR)
WHERE `source_key` = '';

ALTER TABLE `#__dcaichat_vectors`
    DROP INDEX `article_id`,
    ADD UNIQUE KEY `source_key` (`source`, `source_key`),
    ADD KEY `article_id` (`article_id`);
