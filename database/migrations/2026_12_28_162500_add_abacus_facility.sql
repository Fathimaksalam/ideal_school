-- Migration: 2026_12_28_162500_add_abacus_facility.sql
-- Optional banner image per facility, plus the Abacus facility page.

ALTER TABLE `facility_items`
    ADD COLUMN `banner_path` VARCHAR(255) NULL AFTER `body_content`;

INSERT INTO `facility_items` (`title`, `slug`, `body_content`, `banner_path`, `sort_order`, `is_active`)
SELECT 'Abacus', 'abacus',
       'Aims to strengthen students'' mathematical abilities through interactive and practical learning. It helps children develop mental arithmetic, improve calculation speed and accuracy, and enhance concentration, memory and analytical thinking. The programme also encourages a positive attitude towards mathematics and builds confidence in tackling numerical challenges.',
       '/media/facilities/banners/abacus_banner.jpg',
       22, 1
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `facility_items` WHERE `slug` = 'abacus');

INSERT INTO `facility_images` (`facility_item_id`, `caption`, `image_path`, `sort_order`)
SELECT fi.`id`, 'Abacus Class', '/media/facilities/gallery/abacus_1.jpg', 1
FROM `facility_items` fi
WHERE fi.`slug` = 'abacus'
  AND NOT EXISTS (
      SELECT 1 FROM `facility_images` x
      WHERE x.`facility_item_id` = fi.`id` AND x.`image_path` = '/media/facilities/gallery/abacus_1.jpg'
  );

INSERT INTO `facility_images` (`facility_item_id`, `caption`, `image_path`, `sort_order`)
SELECT fi.`id`, 'Abacus Practice', '/media/facilities/gallery/abacus_2.jpg', 2
FROM `facility_items` fi
WHERE fi.`slug` = 'abacus'
  AND NOT EXISTS (
      SELECT 1 FROM `facility_images` x
      WHERE x.`facility_item_id` = fi.`id` AND x.`image_path` = '/media/facilities/gallery/abacus_2.jpg'
  );
