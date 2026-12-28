-- Migration: 2026_12_14_151500_seed_default_hero_banners.sql
-- Restore default hero banner images for the homepage slider.

-- Clear broken banner rows that have no usable image file.
DELETE FROM `hero_banners`
WHERE `image_path` IS NULL
   OR `image_path` = ''
   OR `image_path` NOT LIKE '/media/hero/%';

INSERT INTO `hero_banners` (`title`, `subtitle`, `image_path`, `sort_order`, `is_active`)
SELECT 'Ideal English Medium School (IEMS)',
       'Inspiring Minds, Building Character, Shaping the Future.',
       '/media/hero/default_banner_campus.jpg',
       1,
       1
WHERE NOT EXISTS (
    SELECT 1 FROM `hero_banners` WHERE `image_path` = '/media/hero/default_banner_campus.jpg'
);

INSERT INTO `hero_banners` (`title`, `subtitle`, `image_path`, `sort_order`, `is_active`)
SELECT 'A Place for Lifelong Learning',
       'Quality education, strong values, and holistic growth for every child.',
       '/media/hero/default_banner_library.jpg',
       2,
       1
WHERE NOT EXISTS (
    SELECT 1 FROM `hero_banners` WHERE `image_path` = '/media/hero/default_banner_library.jpg'
);

INSERT INTO `hero_banners` (`title`, `subtitle`, `image_path`, `sort_order`, `is_active`)
SELECT 'Learning Beyond the Classroom',
       'Academics, arts, sports, and values — nurturing confident global citizens.',
       '/media/hero/default_banner_sports.jpg',
       3,
       1
WHERE NOT EXISTS (
    SELECT 1 FROM `hero_banners` WHERE `image_path` = '/media/hero/default_banner_sports.jpg'
);
