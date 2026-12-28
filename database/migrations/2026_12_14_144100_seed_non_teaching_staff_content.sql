-- Migration: 2026_12_14_144100_seed_non_teaching_staff_content.sql
-- Populate IEMS Family → Non Teaching Staff with office, support, drivers, and security lists.

UPDATE `about_items`
SET `body_content` = 'Our non-teaching staff support the smooth day-to-day functioning of the school across office, campus support, transport, and security.'
WHERE `slug` = 'non-teaching-staff';

DELETE cb FROM `content_blocks` cb
INNER JOIN `about_items` ai ON ai.`id` = cb.`owner_id`
WHERE cb.`owner_type` = 'about'
  AND ai.`slug` = 'non-teaching-staff';

INSERT INTO `content_blocks` (`owner_type`, `owner_id`, `block_type`, `content_text`, `content_json`, `sort_order`)
SELECT 'about', `id`, 'paragraph',
 'Our non-teaching staff support the smooth day-to-day functioning of the school across office, campus support, transport, and security.',
 NULL, 5
FROM `about_items` WHERE `slug` = 'non-teaching-staff';

INSERT INTO `content_blocks` (`owner_type`, `owner_id`, `block_type`, `content_text`, `content_json`, `sort_order`)
SELECT 'about', `id`, 'heading', 'Office Staff', NULL, 10
FROM `about_items` WHERE `slug` = 'non-teaching-staff';

INSERT INTO `content_blocks` (`owner_type`, `owner_id`, `block_type`, `content_text`, `content_json`, `sort_order`)
SELECT 'about', `id`, 'table', NULL,
 '{"headers":["Name"],"rows":[["Muhammed Shakkeer AK"],["Fayiza A"],["Fathimath Shamla VKP"]]}',
 20
FROM `about_items` WHERE `slug` = 'non-teaching-staff';

INSERT INTO `content_blocks` (`owner_type`, `owner_id`, `block_type`, `content_text`, `content_json`, `sort_order`)
SELECT 'about', `id`, 'heading', 'Supporting Staff', NULL, 30
FROM `about_items` WHERE `slug` = 'non-teaching-staff';

INSERT INTO `content_blocks` (`owner_type`, `owner_id`, `block_type`, `content_text`, `content_json`, `sort_order`)
SELECT 'about', `id`, 'table', NULL,
 '{"headers":["Name"],"rows":[["Shyma"],["Ajitha"],["Reena"],["Suma"],["Sheeja"],["Roshni"],["Prasanna"],["Geetha"],["Ramya"],["Sareela"],["Farsana"],["Rajitha"],["Priya"],["Sreedevi"],["Chithra"],["Jaseela"]]}',
 40
FROM `about_items` WHERE `slug` = 'non-teaching-staff';

INSERT INTO `content_blocks` (`owner_type`, `owner_id`, `block_type`, `content_text`, `content_json`, `sort_order`)
SELECT 'about', `id`, 'heading', 'Drivers', NULL, 50
FROM `about_items` WHERE `slug` = 'non-teaching-staff';

INSERT INTO `content_blocks` (`owner_type`, `owner_id`, `block_type`, `content_text`, `content_json`, `sort_order`)
SELECT 'about', `id`, 'table', NULL,
 '{"headers":["Name"],"rows":[["Sameer"],["Rafeek"],["Saju"],["Jaleel"],["Ibrahim"],["Sanoop"],["Faisal A"],["Faisal V"]]}',
 60
FROM `about_items` WHERE `slug` = 'non-teaching-staff';

INSERT INTO `content_blocks` (`owner_type`, `owner_id`, `block_type`, `content_text`, `content_json`, `sort_order`)
SELECT 'about', `id`, 'heading', 'Security', NULL, 70
FROM `about_items` WHERE `slug` = 'non-teaching-staff';

INSERT INTO `content_blocks` (`owner_type`, `owner_id`, `block_type`, `content_text`, `content_json`, `sort_order`)
SELECT 'about', `id`, 'table', NULL,
 '{"headers":["Name"],"rows":[["Venu"]]}',
 80
FROM `about_items` WHERE `slug` = 'non-teaching-staff';
