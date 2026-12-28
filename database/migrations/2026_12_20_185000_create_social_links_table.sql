-- Migration: 2026_12_20_185000_create_social_links_table.sql
-- Footer social media links managed from the Admin Panel.

CREATE TABLE IF NOT EXISTS `social_links` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `platform` VARCHAR(40) NOT NULL,
    `label` VARCHAR(80) NOT NULL,
    `url` VARCHAR(500) NULL,
    `sort_order` INT NOT NULL DEFAULT 0,
    `is_active` TINYINT(1) NOT NULL DEFAULT 0,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY `social_links_platform_unique` (`platform`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `social_links` (`platform`, `label`, `url`, `sort_order`, `is_active`)
SELECT 'facebook', 'Facebook', NULL, 1, 0
WHERE NOT EXISTS (SELECT 1 FROM `social_links` WHERE `platform` = 'facebook');

INSERT INTO `social_links` (`platform`, `label`, `url`, `sort_order`, `is_active`)
SELECT 'instagram', 'Instagram', NULL, 2, 0
WHERE NOT EXISTS (SELECT 1 FROM `social_links` WHERE `platform` = 'instagram');

INSERT INTO `social_links` (`platform`, `label`, `url`, `sort_order`, `is_active`)
SELECT 'youtube', 'YouTube', NULL, 3, 0
WHERE NOT EXISTS (SELECT 1 FROM `social_links` WHERE `platform` = 'youtube');

INSERT INTO `social_links` (`platform`, `label`, `url`, `sort_order`, `is_active`)
SELECT 'whatsapp', 'WhatsApp', NULL, 4, 0
WHERE NOT EXISTS (SELECT 1 FROM `social_links` WHERE `platform` = 'whatsapp');
