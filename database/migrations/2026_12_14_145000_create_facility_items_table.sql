-- Migration: 2026_12_14_145000_create_facility_items_table.sql
-- Facilities mega-menu + sidebar pages with multi-image gallery (admin managed).

CREATE TABLE IF NOT EXISTS `facility_items` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `title` VARCHAR(150) NOT NULL,
    `slug` VARCHAR(160) NOT NULL,
    `body_content` MEDIUMTEXT NULL,
    `sort_order` INT NOT NULL DEFAULT 0,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY `uq_facility_items_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `facility_images` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `facility_item_id` INT UNSIGNED NOT NULL,
    `caption` VARCHAR(180) NULL,
    `image_path` VARCHAR(255) NOT NULL,
    `sort_order` INT NOT NULL DEFAULT 0,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_facility_images_item`
        FOREIGN KEY (`facility_item_id`) REFERENCES `facility_items` (`id`)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `facility_items` (`title`, `slug`, `body_content`, `sort_order`, `is_active`)
SELECT * FROM (
    SELECT 'Emotional Guidance' AS title, 'emotional-guidance' AS slug,
           'Our Emotional Guidance programme supports students'' wellbeing, confidence, and healthy relationships through counselling and care.' AS body_content,
           1 AS sort_order, 1 AS is_active
    UNION ALL SELECT 'Physics Lab', 'physics-lab',
           'The Physics Lab offers hands-on experiments that help students explore scientific concepts with curiosity and precision.', 2, 1
    UNION ALL SELECT 'Chemistry Lab', 'chemistry-lab',
           'The Chemistry Lab provides a safe, well-equipped space for practical learning in chemical science.', 3, 1
    UNION ALL SELECT 'Biology Lab', 'biology-lab',
           'The Biology Lab encourages discovery of living systems through observation, models, and guided practical work.', 4, 1
    UNION ALL SELECT 'Computer Lab', 'computer-lab',
           'The Computer Lab develops digital literacy, coding foundations, and responsible technology use.', 5, 1
    UNION ALL SELECT 'Mathematics Lab', 'mathematics-lab',
           'The Mathematics Lab makes abstract ideas concrete through models, games, and activity-based learning.', 6, 1
    UNION ALL SELECT 'Language Lab', 'language-lab',
           'The Language Lab strengthens listening, speaking, reading, and writing skills across languages.', 7, 1
    UNION ALL SELECT 'Library', 'library',
           'Our Library offers a rich collection of books and reference materials that nurture lifelong reading habits.', 8, 1
    UNION ALL SELECT 'Clubs & Houses', 'clubs-houses',
           'Clubs and Houses build teamwork, leadership, and healthy competition through activities beyond the classroom.', 9, 1
    UNION ALL SELECT 'Class Academy', 'class-academy',
           'Class Academy programmes enrich classroom learning with focused academic support and enrichment.', 10, 1
    UNION ALL SELECT 'School Radio', 'school-radio',
           'School Radio gives students a creative platform to share announcements, stories, and school spirit.', 11, 1
    UNION ALL SELECT 'School Bus', 'school-bus',
           'Our school transport service helps students travel safely to and from campus with trained drivers and care.', 12, 1
    UNION ALL SELECT 'Infrastructure', 'infrastructure',
           'IEMS infrastructure includes classrooms, labs, play areas, and campus facilities designed for learning and growth.', 13, 1
    UNION ALL SELECT 'Soft Skill', 'soft-skill',
           'Soft skill programmes help students build communication, collaboration, confidence, and life skills.', 14, 1
    UNION ALL SELECT 'Attendance Committee', 'attendance-committee',
           'The Attendance Committee monitors punctuality and regular attendance to support academic success.', 15, 1
    UNION ALL SELECT 'Sports Corner', 'sports-corner',
           'Sports Corner promotes fitness, teamwork, and sporting excellence through training and play.', 16, 1
) AS seed
WHERE NOT EXISTS (SELECT 1 FROM `facility_items` LIMIT 1);
