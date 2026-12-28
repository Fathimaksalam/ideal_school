-- Admin login can use either username or email.

ALTER TABLE `admin_users`
    ADD COLUMN `email` VARCHAR(190) NULL AFTER `username`,
    ADD UNIQUE KEY `admin_users_email_unique` (`email`);

UPDATE `admin_users`
SET `email` = '12357idealschool@gmail.com'
WHERE `username` = 'admin'
  AND (`email` IS NULL OR `email` = '');
