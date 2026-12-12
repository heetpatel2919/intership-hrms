-- Run once on databases created before account profile names were supported.
ALTER TABLE `users`
    ADD COLUMN `first_name` VARCHAR(100) NULL DEFAULT NULL AFTER `email`,
    ADD COLUMN `last_name` VARCHAR(100) NULL DEFAULT NULL AFTER `first_name`;
