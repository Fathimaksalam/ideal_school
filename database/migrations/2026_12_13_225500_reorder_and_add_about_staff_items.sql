-- Migration: 2026_12_13_225500_reorder_and_add_about_staff_items.sql
-- Add administration / staff About pages and set logical menu order.

INSERT INTO `about_items` (`title`, `slug`, `item_type`, `body_content`, `sort_order`, `is_active`)
SELECT 'Manager', 'manager', 'page',
 'Every child is unique and blessed with distinct talents. Education at Ideal English Medium School is designed to identify latent potential, sharpen focus, and build a clear vision for the future. From our humble beginnings under PMEDS to steady growth in academics and values, Ideal stands as a second home where every student is guided with care and purpose.\n\nManager''s message and contact details will be updated here by the school office.',
 4, 1
WHERE NOT EXISTS (SELECT 1 FROM `about_items` WHERE `slug` = 'manager');

INSERT INTO `about_items` (`title`, `slug`, `item_type`, `body_content`, `sort_order`, `is_active`)
SELECT 'Principal', 'principal', 'page',
 'Welcome to Ideal English Medium School, Padannakkad. Our students are bright, resourceful, and eager to learn. With dedicated teachers, supportive parents, and values rooted in discipline and compassion, we nurture every child to discover their potential and excel in academics, arts, and sports.\n\nPrincipal''s desk message and office timings will be published here.',
 5, 1
WHERE NOT EXISTS (SELECT 1 FROM `about_items` WHERE `slug` = 'principal');

INSERT INTO `about_items` (`title`, `slug`, `item_type`, `body_content`, `sort_order`, `is_active`)
SELECT 'Finance Administrator', 'finance-administrator', 'page',
 'The Finance Administrator handles fee accounts, receipts, and related school financial records. Parents may contact the school office for fee payment schedules and accounting queries. Official details will be updated here by the administration.',
 7, 1
WHERE NOT EXISTS (SELECT 1 FROM `about_items` WHERE `slug` = 'finance-administrator');

INSERT INTO `about_items` (`title`, `slug`, `item_type`, `body_content`, `sort_order`, `is_active`)
SELECT 'Teaching Staff', 'teaching-staff', 'page',
 'Our teaching faculty are committed to student-centred learning, academic excellence, and the holistic development of every child. Department-wise staff details will be published here by the school office.',
 8, 1
WHERE NOT EXISTS (SELECT 1 FROM `about_items` WHERE `slug` = 'teaching-staff');

INSERT INTO `about_items` (`title`, `slug`, `item_type`, `body_content`, `sort_order`, `is_active`)
SELECT 'Event Management Committee', 'event-management-committee', 'page',
 'The Event Management Committee plans and coordinates school programmes, celebrations, and campus events in cooperation with teachers, parents, and student leaders. Committee composition and annual activity plans will be shared here.',
 13, 1
WHERE NOT EXISTS (SELECT 1 FROM `about_items` WHERE `slug` = 'event-management-committee');

-- Menu order: Introduction → Identity → Leadership → Staff → Committees → School info → Downloads / links
UPDATE `about_items` SET `sort_order` = 1  WHERE `slug` = 'ideal-school';
UPDATE `about_items` SET `sort_order` = 2  WHERE `slug` = 'vision-mission';
UPDATE `about_items` SET `sort_order` = 3  WHERE `slug` = 'our-motto';
UPDATE `about_items` SET `sort_order` = 4  WHERE `slug` = 'manager';
UPDATE `about_items` SET `sort_order` = 5  WHERE `slug` = 'principal';
UPDATE `about_items` SET `sort_order` = 6  WHERE `slug` = 'vice-principal';
UPDATE `about_items` SET `sort_order` = 7  WHERE `slug` = 'finance-administrator';
UPDATE `about_items` SET `sort_order` = 8  WHERE `slug` = 'teaching-staff';
UPDATE `about_items` SET `sort_order` = 9  WHERE `slug` = 'non-teaching-staff';
UPDATE `about_items` SET `sort_order` = 10 WHERE `slug` = 'school-parliament';
UPDATE `about_items` SET `sort_order` = 11 WHERE `slug` = 'student-supporting-cell';
UPDATE `about_items` SET `sort_order` = 12 WHERE `slug` = 'event-management-committee';
UPDATE `about_items` SET `sort_order` = 13 WHERE `slug` = 'student-strength';
UPDATE `about_items` SET `sort_order` = 14 WHERE `slug` = 'dress-code';
UPDATE `about_items` SET `sort_order` = 15 WHERE `slug` = 'school-timings';
UPDATE `about_items` SET `sort_order` = 16 WHERE `slug` = 'affiliation-status';
UPDATE `about_items` SET `sort_order` = 17 WHERE `slug` = 'self-affidavit-about';
UPDATE `about_items` SET `sort_order` = 18 WHERE `slug` = 'events';