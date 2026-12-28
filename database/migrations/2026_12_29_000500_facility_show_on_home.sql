-- Migration: 2026_12_29_000500_facility_show_on_home.sql
-- Lets Admin choose which facilities appear as homepage tiles, up to 8.

ALTER TABLE `facility_items`
    ADD COLUMN `show_on_home` TINYINT(1) NOT NULL DEFAULT 0 AFTER `is_active`;

UPDATE `facility_items`
SET `show_on_home` = 1
WHERE `slug` IN (
    'physics-lab',
    'chemistry-lab',
    'biology-lab',
    'computer-lab',
    'mathematics-lab',
    'abacus',
    'robotics',
    'karate'
);
