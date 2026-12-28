-- Migration: 2026_12_14_143400_seed_teaching_staff_content.sql
-- Populate IEMS Family → Teaching Staff with department-wise faculty lists.

UPDATE `about_items`
SET `body_content` = 'Our teaching faculty are committed to student-centred learning, academic excellence, and the holistic development of every child.'
WHERE `slug` = 'teaching-staff';

DELETE cb FROM `content_blocks` cb
INNER JOIN `about_items` ai ON ai.`id` = cb.`owner_id`
WHERE cb.`owner_type` = 'about'
  AND ai.`slug` = 'teaching-staff';

INSERT INTO `content_blocks` (`owner_type`, `owner_id`, `block_type`, `content_text`, `content_json`, `sort_order`)
SELECT 'about', `id`, 'paragraph',
 'Our teaching faculty are committed to student-centred learning, academic excellence, and the holistic development of every child.',
 NULL, 5
FROM `about_items` WHERE `slug` = 'teaching-staff';

INSERT INTO `content_blocks` (`owner_type`, `owner_id`, `block_type`, `content_text`, `content_json`, `sort_order`)
SELECT 'about', `id`, 'heading', 'Senior Assistant', NULL, 10
FROM `about_items` WHERE `slug` = 'teaching-staff';

INSERT INTO `content_blocks` (`owner_type`, `owner_id`, `block_type`, `content_text`, `content_json`, `sort_order`)
SELECT 'about', `id`, 'table', NULL,
 '{"headers":["Name","Designation"],"rows":[["Sujala M","Senior Assistant"]]}',
 20
FROM `about_items` WHERE `slug` = 'teaching-staff';

INSERT INTO `content_blocks` (`owner_type`, `owner_id`, `block_type`, `content_text`, `content_json`, `sort_order`)
SELECT 'about', `id`, 'heading', 'Kindergarten', NULL, 30
FROM `about_items` WHERE `slug` = 'teaching-staff';

INSERT INTO `content_blocks` (`owner_type`, `owner_id`, `block_type`, `content_text`, `content_json`, `sort_order`)
SELECT 'about', `id`, 'table', NULL,
 '{"headers":["Name"],"rows":[["Reshmi PV"],["Vidya V"],["Sheeba Rajeev"],["Sheena TV"],["Thushamole P"]]}',
 40
FROM `about_items` WHERE `slug` = 'teaching-staff';

INSERT INTO `content_blocks` (`owner_type`, `owner_id`, `block_type`, `content_text`, `content_json`, `sort_order`)
SELECT 'about', `id`, 'heading', 'LP Section', NULL, 50
FROM `about_items` WHERE `slug` = 'teaching-staff';

INSERT INTO `content_blocks` (`owner_type`, `owner_id`, `block_type`, `content_text`, `content_json`, `sort_order`)
SELECT 'about', `id`, 'table', NULL,
 '{"headers":["Name"],"rows":[["Ayisha TP"],["Bindu A"],["Umaisa CH"],["Preethi K"],["Gopika"],["Sunila M"],["Prathiba VP"],["Bineesha"],["Remya Krishnan P"],["Naseeba TP"]]}',
 60
FROM `about_items` WHERE `slug` = 'teaching-staff';

INSERT INTO `content_blocks` (`owner_type`, `owner_id`, `block_type`, `content_text`, `content_json`, `sort_order`)
SELECT 'about', `id`, 'heading', 'UP Section', NULL, 70
FROM `about_items` WHERE `slug` = 'teaching-staff';

INSERT INTO `content_blocks` (`owner_type`, `owner_id`, `block_type`, `content_text`, `content_json`, `sort_order`)
SELECT 'about', `id`, 'table', NULL,
 '{"headers":["Name"],"rows":[["Jisharani VP"],["Sahla M"],["Josmi Joseph"],["Raseena L"],["Remya K"],["Reshma"],["Dhanya MV"]]}',
 80
FROM `about_items` WHERE `slug` = 'teaching-staff';

INSERT INTO `content_blocks` (`owner_type`, `owner_id`, `block_type`, `content_text`, `content_json`, `sort_order`)
SELECT 'about', `id`, 'heading', 'HS Section', NULL, 90
FROM `about_items` WHERE `slug` = 'teaching-staff';

INSERT INTO `content_blocks` (`owner_type`, `owner_id`, `block_type`, `content_text`, `content_json`, `sort_order`)
SELECT 'about', `id`, 'table', NULL,
 '{"headers":["Name"],"rows":[["Muhsina Mohammed"],["Sameera TK"],["Shani Shekhar K"],["Sheela M"],["Rufaida"],["Remya N"],["Jomiya Johny"],["Dhanya M"]]}',
 100
FROM `about_items` WHERE `slug` = 'teaching-staff';

INSERT INTO `content_blocks` (`owner_type`, `owner_id`, `block_type`, `content_text`, `content_json`, `sort_order`)
SELECT 'about', `id`, 'heading', 'CE Department', NULL, 110
FROM `about_items` WHERE `slug` = 'teaching-staff';

INSERT INTO `content_blocks` (`owner_type`, `owner_id`, `block_type`, `content_text`, `content_json`, `sort_order`)
SELECT 'about', `id`, 'table', NULL,
 '{"headers":["Name"],"rows":[["Rajesh R"],["Ayishath Sahla M"]]}',
 120
FROM `about_items` WHERE `slug` = 'teaching-staff';

INSERT INTO `content_blocks` (`owner_type`, `owner_id`, `block_type`, `content_text`, `content_json`, `sort_order`)
SELECT 'about', `id`, 'heading', 'Moral Department', NULL, 130
FROM `about_items` WHERE `slug` = 'teaching-staff';

INSERT INTO `content_blocks` (`owner_type`, `owner_id`, `block_type`, `content_text`, `content_json`, `sort_order`)
SELECT 'about', `id`, 'table', NULL,
 '{"headers":["Name"],"rows":[["Abdul Hakkeem"],["Siddeeq Sa-adi"],["Ashkar ali"],["Midhlaj"],["Ramzana Afreen"]]}',
 140
FROM `about_items` WHERE `slug` = 'teaching-staff';

INSERT INTO `content_blocks` (`owner_type`, `owner_id`, `block_type`, `content_text`, `content_json`, `sort_order`)
SELECT 'about', `id`, 'heading', 'Physical Education', NULL, 150
FROM `about_items` WHERE `slug` = 'teaching-staff';

INSERT INTO `content_blocks` (`owner_type`, `owner_id`, `block_type`, `content_text`, `content_json`, `sort_order`)
SELECT 'about', `id`, 'table', NULL,
 '{"headers":["Name"],"rows":[["Suhasini"]]}',
 160
FROM `about_items` WHERE `slug` = 'teaching-staff';
