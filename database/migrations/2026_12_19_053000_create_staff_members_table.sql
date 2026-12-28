-- Migration: 2026_12_19_053000_create_staff_members_table.sql
-- Teaching and non-teaching staff directory managed from the Admin Panel.

CREATE TABLE IF NOT EXISTS `staff_members` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `staff_type` ENUM('teaching', 'non-teaching') NOT NULL,
    `section_name` VARCHAR(120) NOT NULL DEFAULT '',
    `full_name` VARCHAR(150) NOT NULL,
    `designation` VARCHAR(150) NOT NULL DEFAULT '',
    `qualification` VARCHAR(180) NOT NULL DEFAULT '',
    `phone` VARCHAR(40) NOT NULL DEFAULT '',
    `photo_path` VARCHAR(255) NULL,
    `sort_order` INT NOT NULL DEFAULT 0,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY `idx_staff_type_active` (`staff_type`, `is_active`, `sort_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
