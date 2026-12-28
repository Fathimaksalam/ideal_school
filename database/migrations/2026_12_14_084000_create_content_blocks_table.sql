-- Migration: 2026_12_14_084000_create_content_blocks_table.sql
-- Structured page content for About & Academics (heading, subheading, paragraph, table, image).

CREATE TABLE IF NOT EXISTS `content_blocks` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `owner_type` ENUM('about', 'academic') NOT NULL,
    `owner_id` INT UNSIGNED NOT NULL,
    `block_type` ENUM('heading', 'subheading', 'paragraph', 'table', 'image') NOT NULL,
    `content_text` MEDIUMTEXT NULL,
    `content_json` MEDIUMTEXT NULL,
    `image_path` VARCHAR(255) NULL,
    `sort_order` INT NOT NULL DEFAULT 0,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY `idx_content_blocks_owner` (`owner_type`, `owner_id`, `sort_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
