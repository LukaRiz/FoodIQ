ALTER TABLE `user`
ADD COLUMN `activation_code` VARCHAR(6) CHARACTER SET ascii COLLATE ascii_bin NULL DEFAULT NULL AFTER `password`,
ADD COLUMN `email_verified_at` DATETIME NULL DEFAULT NULL AFTER `activation_code`,
ADD INDEX `idx_user_activation_code` (`activation_code`);