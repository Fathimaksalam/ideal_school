-- Migration: 2026_12_13_194500_create_academic_files_table.sql
-- Multiple downloadable files per academic menu item (e.g. calendar years).

CREATE TABLE IF NOT EXISTS `academic_files` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `academic_item_id` INT UNSIGNED NOT NULL,
    `label` VARCHAR(180) NOT NULL,
    `file_path` VARCHAR(255) NOT NULL,
    `sort_order` INT NOT NULL DEFAULT 0,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_academic_files_item`
        FOREIGN KEY (`academic_item_id`) REFERENCES `academic_items` (`id`)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `academic_files` (`academic_item_id`, `label`, `file_path`, `sort_order`)
SELECT `id`, `title`, `document_path`, 0
FROM `academic_items`
WHERE `document_path` IS NOT NULL AND `document_path` <> '';
