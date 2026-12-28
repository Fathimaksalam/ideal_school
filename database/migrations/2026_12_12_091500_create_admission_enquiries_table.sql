-- Migration: 2026_12_12_091500_create_admission_enquiries_table.sql
-- Stores Online Admission Enquiry form submissions from the public Admissions page.

CREATE TABLE IF NOT EXISTS `admission_enquiries` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `parent_name` VARCHAR(150) NOT NULL,
    `phone` VARCHAR(30) NOT NULL,
    `email` VARCHAR(150) NULL,
    `student_name` VARCHAR(150) NOT NULL,
    `student_class` VARCHAR(60) NOT NULL,
    `message` TEXT NULL,
    `status` ENUM('new', 'contacted', 'closed') NOT NULL DEFAULT 'new',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
