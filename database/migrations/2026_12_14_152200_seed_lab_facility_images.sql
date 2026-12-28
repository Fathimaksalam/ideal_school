-- Migration: 2026_12_14_152200_seed_lab_facility_images.sql
-- Add default gallery photos for Facilities lab pages.

INSERT INTO `facility_images` (`facility_item_id`, `caption`, `image_path`, `sort_order`)
SELECT fi.`id`, 'Physics Laboratory', '/media/facilities/gallery/physics_lab_1.jpg', 1
FROM `facility_items` fi
WHERE fi.`slug` = 'physics-lab'
  AND NOT EXISTS (
      SELECT 1 FROM `facility_images` x
      WHERE x.`facility_item_id` = fi.`id` AND x.`image_path` = '/media/facilities/gallery/physics_lab_1.jpg'
  );

INSERT INTO `facility_images` (`facility_item_id`, `caption`, `image_path`, `sort_order`)
SELECT fi.`id`, 'Optics & Instruments', '/media/facilities/gallery/physics_lab_2.jpg', 2
FROM `facility_items` fi
WHERE fi.`slug` = 'physics-lab'
  AND NOT EXISTS (
      SELECT 1 FROM `facility_images` x
      WHERE x.`facility_item_id` = fi.`id` AND x.`image_path` = '/media/facilities/gallery/physics_lab_2.jpg'
  );

INSERT INTO `facility_images` (`facility_item_id`, `caption`, `image_path`, `sort_order`)
SELECT fi.`id`, 'Chemistry Laboratory', '/media/facilities/gallery/chemistry_lab_1.jpg', 1
FROM `facility_items` fi
WHERE fi.`slug` = 'chemistry-lab'
  AND NOT EXISTS (
      SELECT 1 FROM `facility_images` x
      WHERE x.`facility_item_id` = fi.`id` AND x.`image_path` = '/media/facilities/gallery/chemistry_lab_1.jpg'
  );

INSERT INTO `facility_images` (`facility_item_id`, `caption`, `image_path`, `sort_order`)
SELECT fi.`id`, 'Glassware & Storage', '/media/facilities/gallery/chemistry_lab_2.jpg', 2
FROM `facility_items` fi
WHERE fi.`slug` = 'chemistry-lab'
  AND NOT EXISTS (
      SELECT 1 FROM `facility_images` x
      WHERE x.`facility_item_id` = fi.`id` AND x.`image_path` = '/media/facilities/gallery/chemistry_lab_2.jpg'
  );

INSERT INTO `facility_images` (`facility_item_id`, `caption`, `image_path`, `sort_order`)
SELECT fi.`id`, 'Biology Laboratory', '/media/facilities/gallery/biology_lab_1.jpg', 1
FROM `facility_items` fi
WHERE fi.`slug` = 'biology-lab'
  AND NOT EXISTS (
      SELECT 1 FROM `facility_images` x
      WHERE x.`facility_item_id` = fi.`id` AND x.`image_path` = '/media/facilities/gallery/biology_lab_1.jpg'
  );

INSERT INTO `facility_images` (`facility_item_id`, `caption`, `image_path`, `sort_order`)
SELECT fi.`id`, 'Microscopy Workbench', '/media/facilities/gallery/biology_lab_2.jpg', 2
FROM `facility_items` fi
WHERE fi.`slug` = 'biology-lab'
  AND NOT EXISTS (
      SELECT 1 FROM `facility_images` x
      WHERE x.`facility_item_id` = fi.`id` AND x.`image_path` = '/media/facilities/gallery/biology_lab_2.jpg'
  );

INSERT INTO `facility_images` (`facility_item_id`, `caption`, `image_path`, `sort_order`)
SELECT fi.`id`, 'Computer Laboratory', '/media/facilities/gallery/computer_lab_1.jpg', 1
FROM `facility_items` fi
WHERE fi.`slug` = 'computer-lab'
  AND NOT EXISTS (
      SELECT 1 FROM `facility_images` x
      WHERE x.`facility_item_id` = fi.`id` AND x.`image_path` = '/media/facilities/gallery/computer_lab_1.jpg'
  );

INSERT INTO `facility_images` (`facility_item_id`, `caption`, `image_path`, `sort_order`)
SELECT fi.`id`, 'Digital Workstations', '/media/facilities/gallery/computer_lab_2.jpg', 2
FROM `facility_items` fi
WHERE fi.`slug` = 'computer-lab'
  AND NOT EXISTS (
      SELECT 1 FROM `facility_images` x
      WHERE x.`facility_item_id` = fi.`id` AND x.`image_path` = '/media/facilities/gallery/computer_lab_2.jpg'
  );

INSERT INTO `facility_images` (`facility_item_id`, `caption`, `image_path`, `sort_order`)
SELECT fi.`id`, 'Mathematics Laboratory', '/media/facilities/gallery/mathematics_lab_1.jpg', 1
FROM `facility_items` fi
WHERE fi.`slug` = 'mathematics-lab'
  AND NOT EXISTS (
      SELECT 1 FROM `facility_images` x
      WHERE x.`facility_item_id` = fi.`id` AND x.`image_path` = '/media/facilities/gallery/mathematics_lab_1.jpg'
  );

INSERT INTO `facility_images` (`facility_item_id`, `caption`, `image_path`, `sort_order`)
SELECT fi.`id`, 'Language Laboratory', '/media/facilities/gallery/language_lab_1.jpg', 1
FROM `facility_items` fi
WHERE fi.`slug` = 'language-lab'
  AND NOT EXISTS (
      SELECT 1 FROM `facility_images` x
      WHERE x.`facility_item_id` = fi.`id` AND x.`image_path` = '/media/facilities/gallery/language_lab_1.jpg'
  );
