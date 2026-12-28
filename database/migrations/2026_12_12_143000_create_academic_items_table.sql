-- Migration: 2026_12_12_143000_create_academic_items_table.sql
-- Academic mega-menu items managed from Admin Panel.

CREATE TABLE IF NOT EXISTS `academic_items` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `title` VARCHAR(150) NOT NULL,
    `slug` VARCHAR(160) NOT NULL,
    `icon_path` VARCHAR(255) NULL,
    `item_type` ENUM('page', 'document', 'link') NOT NULL DEFAULT 'page',
    `body_content` MEDIUMTEXT NULL,
    `document_path` VARCHAR(255) NULL,
    `link_url` VARCHAR(500) NULL,
    `sort_order` INT NOT NULL DEFAULT 0,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY `uq_academic_items_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
