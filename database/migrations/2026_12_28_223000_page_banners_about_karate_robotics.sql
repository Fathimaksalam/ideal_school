-- Banner images for standalone inner pages, About sub-pages, and the Karate and Robotics facilities.

CREATE TABLE IF NOT EXISTS `page_banners` (
    `page_key` VARCHAR(40) NOT NULL,
    `image_path` VARCHAR(255) NULL,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`page_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `page_banners` (`page_key`, `image_path`)
SELECT * FROM (
    SELECT 'admissions' AS page_key, NULL AS image_path
    UNION ALL SELECT 'events', NULL
    UNION ALL SELECT 'gallery', NULL
    UNION ALL SELECT 'contact', NULL
) AS seed
WHERE NOT EXISTS (SELECT 1 FROM `page_banners` LIMIT 1);

ALTER TABLE `about_items`
    ADD COLUMN `banner_path` VARCHAR(255) NULL AFTER `body_content`;

INSERT INTO `facility_items` (`title`, `slug`, `body_content`, `banner_path`, `sort_order`, `is_active`)
SELECT 'Karate', 'karate',
       'Focuses on developing physical strength, mental discipline and self-confidence among students. Through structured martial arts training, students learn basic self-defence techniques while improving flexibility, coordination and self-control. The programme also nurtures respect, patience, concentration and courage, helping children become more confident and responsible individuals.',
       NULL, 23, 1
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `facility_items` WHERE `slug` = 'karate');

INSERT INTO `facility_items` (`title`, `slug`, `body_content`, `banner_path`, `sort_order`, `is_active`)
SELECT 'Robotics', 'robotics',
       'Introduces students to the fascinating world of technology, engineering and innovation. Through hands-on activities and practical learning experiences, students explore the fundamentals of robotics and develop an understanding of programming and automation. The programme encourages creativity, logical reasoning, critical thinking and problem-solving skills, preparing young learners to engage confidently with emerging technologies.',
       NULL, 24, 1
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `facility_items` WHERE `slug` = 'robotics');
