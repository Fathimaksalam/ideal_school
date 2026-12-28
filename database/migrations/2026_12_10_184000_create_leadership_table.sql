-- Migration: 2026_12_10_184000_create_leadership_table.sql
-- Stores Leadership Desk messages (Principal, Manager, etc.) managed from the Admin Panel.

CREATE TABLE IF NOT EXISTS `leadership` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `role_title` VARCHAR(120) NOT NULL,
    `person_name` VARCHAR(150) NOT NULL,
    `message` TEXT NOT NULL,
    `image_path` VARCHAR(255) NULL,
    `sort_order` INT NOT NULL DEFAULT 0,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
