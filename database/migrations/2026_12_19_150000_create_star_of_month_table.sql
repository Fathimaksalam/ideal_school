-- Migration: 2026_12_19_150000_create_star_of_month_table.sql
-- Stores Star of the Month students managed from the Admin Panel.

CREATE TABLE IF NOT EXISTS `star_of_month` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `student_name` VARCHAR(150) NOT NULL,
    `student_class` VARCHAR(60) NOT NULL,
    `month_label` VARCHAR(80) NULL,
    `image_path` VARCHAR(255) NULL,
    `sort_order` INT NOT NULL DEFAULT 0,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
