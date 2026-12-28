-- Migration: 2026_12_19_055000_add_inspiration_iems_family_page.sql
-- Add Our Inspiration to the IEMS Family sidebar for the full biography page.

UPDATE `about_items`
SET `sort_order` = `sort_order` + 1
WHERE `menu_group` = 'iems-family'
  AND `slug` <> 'inspiration';

INSERT INTO `about_items`
    (`title`, `slug`, `menu_group`, `item_type`, `body_content`, `sort_order`, `is_active`)
SELECT
    'Our Inspiration',
    'inspiration',
    'iems-family',
    'page',
    'Late VKP Hameedali Haji was a visionary leader who dedicated his life to the advancement of education, culture, religion and society.',
    1,
    1
WHERE NOT EXISTS (
    SELECT 1 FROM `about_items` WHERE `slug` = 'inspiration'
);
