-- Migration: 2026_12_13_230500_about_iems_family_group.sql
-- Group administration / staff pages under IEMS Family with separate sidebar.

ALTER TABLE `about_items`
    ADD COLUMN `menu_group` VARCHAR(32) NOT NULL DEFAULT 'main' AFTER `slug`;

UPDATE `about_items`
SET `menu_group` = 'iems-family'
WHERE `slug` IN (
    'manager',
    'principal',
    'vice-principal',
    'finance-administrator',
    'teaching-staff',
    'non-teaching-staff'
);

-- Sort order within IEMS Family sidebar
UPDATE `about_items` SET `sort_order` = 1 WHERE `slug` = 'manager' AND `menu_group` = 'iems-family';
UPDATE `about_items` SET `sort_order` = 2 WHERE `slug` = 'principal' AND `menu_group` = 'iems-family';
UPDATE `about_items` SET `sort_order` = 3 WHERE `slug` = 'vice-principal' AND `menu_group` = 'iems-family';
UPDATE `about_items` SET `sort_order` = 4 WHERE `slug` = 'finance-administrator' AND `menu_group` = 'iems-family';
UPDATE `about_items` SET `sort_order` = 5 WHERE `slug` = 'teaching-staff' AND `menu_group` = 'iems-family';
UPDATE `about_items` SET `sort_order` = 6 WHERE `slug` = 'non-teaching-staff' AND `menu_group` = 'iems-family';

-- Main About mega-menu / sidebar (without family members listed individually)
UPDATE `about_items` SET `sort_order` = 1, `menu_group` = 'main' WHERE `slug` = 'ideal-school';
UPDATE `about_items` SET `sort_order` = 2, `menu_group` = 'main' WHERE `slug` = 'vision-mission';
UPDATE `about_items` SET `sort_order` = 3, `menu_group` = 'main' WHERE `slug` = 'our-motto';
UPDATE `about_items` SET `sort_order` = 4, `menu_group` = 'main' WHERE `slug` = 'school-parliament';
UPDATE `about_items` SET `sort_order` = 5, `menu_group` = 'main' WHERE `slug` = 'student-supporting-cell';
UPDATE `about_items` SET `sort_order` = 6, `menu_group` = 'main' WHERE `slug` = 'event-management-committee';
UPDATE `about_items` SET `sort_order` = 7, `menu_group` = 'main' WHERE `slug` = 'student-strength';
UPDATE `about_items` SET `sort_order` = 8, `menu_group` = 'main' WHERE `slug` = 'dress-code';
UPDATE `about_items` SET `sort_order` = 9, `menu_group` = 'main' WHERE `slug` = 'school-timings';
UPDATE `about_items` SET `sort_order` = 10, `menu_group` = 'main' WHERE `slug` = 'affiliation-status';
UPDATE `about_items` SET `sort_order` = 11, `menu_group` = 'main' WHERE `slug` = 'self-affidavit-about';
UPDATE `about_items` SET `sort_order` = 12, `menu_group` = 'main' WHERE `slug` = 'events';