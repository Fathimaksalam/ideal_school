-- Migration: 2026_12_13_223000_create_about_items_table.sql
-- About / Ideal Family mega-menu + sidebar pages (admin managed).

CREATE TABLE IF NOT EXISTS `about_items` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `title` VARCHAR(150) NOT NULL,
    `slug` VARCHAR(160) NOT NULL,
    `item_type` ENUM('page', 'document', 'link') NOT NULL DEFAULT 'page',
    `body_content` MEDIUMTEXT NULL,
    `document_path` VARCHAR(255) NULL,
    `link_url` VARCHAR(500) NULL,
    `sort_order` INT NOT NULL DEFAULT 0,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY `uq_about_items_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `about_files` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `about_item_id` INT UNSIGNED NOT NULL,
    `label` VARCHAR(180) NOT NULL,
    `file_path` VARCHAR(255) NOT NULL,
    `sort_order` INT NOT NULL DEFAULT 0,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_about_files_item`
        FOREIGN KEY (`about_item_id`) REFERENCES `about_items` (`id`)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `about_items`
    (`title`, `slug`, `item_type`, `body_content`, `document_path`, `link_url`, `sort_order`, `is_active`)
VALUES
('Ideal School', 'ideal-school', 'page',
 'Ideal English Medium School (IEMS) is an unaided English Medium Upper Primary School recognised by the Government of Kerala, located at Padnekad in Hosdurg Sub-district, near Nileshwar, the Cultural Capital of Kasaragod.\n\nEstablished in 2000 by the Padnekad Muslim Educational Development Society (PMEDS), the institution began its journey as a recognised Lower Primary School. In 2016, the school was entrusted to a new management under the leadership of the late V.K.P. Hameedali Haji, a visionary who believed in the transformative power of education.\n\nUnder his vision and the dedicated efforts of the new management, IEMS witnessed remarkable growth and transformation. Its upgradation from Lower Primary to Upper Primary in the third year under the new management marked a significant milestone in its journey.\n\nToday, IEMS stands committed to academic excellence, discipline, leadership, creativity and the holistic development of every child. With a strong foundation and ambitious goals, we look forward to reaching greater heights, with the aspiration of becoming a High School in the near future.\n\nWe believe that every child has unique potential, and our mission is to provide the right environment, guidance and opportunities to help each one discover and achieve it.\n\nOur journey is one of vision, commitment and continuous progress. Together, we aspire to shape a generation ready to lead tomorrow.',
 NULL, NULL, 1, 1),

('Vice Principal', 'vice-principal', 'page',
 'Details about the Vice Principal''s desk will be published here by the school office.',
 NULL, NULL, 2, 1),

('Vision Mission', 'vision-mission', 'page',
 'Vision\nTo nurture knowledgeable, confident, responsible and compassionate individuals who uphold strong values, embrace creativity and contribute positively to society.\n\nMission\nTo provide quality education through student-centred learning, academic excellence, discipline and meaningful co-curricular experiences, while fostering leadership, critical thinking, moral values and the all-round development of every child.',
 NULL, NULL, 3, 1),

('Non Teaching Staff', 'non-teaching-staff', 'page',
 'Our non-teaching staff support the smooth day-to-day functioning of the school. Staff directory details will be updated here by the administration.',
 NULL, NULL, 4, 1),

('Our Motto', 'our-motto', 'page',
 '“Inspiring Minds, Building Character, Shaping the Future.”\n\nThis motto guides every programme and classroom experience at Ideal English Medium School (IEMS).',
 NULL, NULL, 5, 1),

('School Parliament', 'school-parliament', 'page',
 'The School Parliament develops leadership, responsibility, and democratic values among students. Election details, portfolios, and activities will be shared here.',
 NULL, NULL, 6, 1),

('Student Supporting Cell', 'student-supporting-cell', 'page',
 'The Student Supporting Cell offers guidance and care for students'' academic, emotional, and personal wellbeing. Parents may contact the school office for support.',
 NULL, NULL, 7, 1),

('Student Strength', 'student-strength', 'page',
 'Class-wise student strength statistics will be published here by the school office.',
 NULL, NULL, 8, 1),

('Dress Code', 'dress-code', 'page',
 'Students are expected to wear the prescribed school uniform neatly and proudly on all working days. Detailed uniform guidelines for boys and girls will be updated here.',
 NULL, NULL, 9, 1),

('Affiliation Status', 'affiliation-status', 'page',
 'Ideal English Medium School (IEMS) is an unaided English Medium Upper Primary School recognised by the Government of Kerala. Official affiliation / recognition documents may be uploaded here for download.',
 NULL, NULL, 10, 1),

('Self Affidavit', 'self-affidavit-about', 'document',
 'Download self-affidavit formats related to school records and declarations.',
 NULL, NULL, 11, 1),

('School Timings', 'school-timings', 'page',
 'School working hours and bell timings will be published here. Please contact the school office for the latest schedule during special days and examinations.',
 NULL, NULL, 12, 1),

('Events', 'events', 'link',
 'View upcoming school events, celebrations, and programmes.',
 NULL, '/website/events.php', 13, 1);
