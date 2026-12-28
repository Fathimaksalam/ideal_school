-- Migration: 2026_12_12_133000_rebuild_admission_enquiries_table.sql
-- Rebuilds admission_enquiries to match the full online admission application form.

DROP TABLE IF EXISTS `admission_enquiries`;

CREATE TABLE `admission_enquiries` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `student_name` VARCHAR(150) NOT NULL,
    `date_of_birth` DATE NOT NULL,
    `gender` VARCHAR(20) NOT NULL,
    `student_class` VARCHAR(40) NOT NULL,
    `photo_path` VARCHAR(255) NULL,
    `religion` VARCHAR(60) NOT NULL,
    `caste` VARCHAR(40) NOT NULL,
    `father_name` VARCHAR(150) NOT NULL,
    `father_occupation` VARCHAR(150) NOT NULL,
    `mother_name` VARCHAR(150) NOT NULL,
    `mother_occupation` VARCHAR(150) NOT NULL,
    `contact_no` VARCHAR(30) NOT NULL,
    `whatsapp` VARCHAR(30) NOT NULL,
    `mobile` VARCHAR(30) NOT NULL,
    `aadhar_no` VARCHAR(20) NULL,
    `email` VARCHAR(150) NULL,
    `place_of_birth` VARCHAR(150) NOT NULL,
    `identification_mark` VARCHAR(180) NOT NULL,
    `address` TEXT NOT NULL,
    `status` ENUM('new', 'contacted', 'closed') NOT NULL DEFAULT 'new',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
