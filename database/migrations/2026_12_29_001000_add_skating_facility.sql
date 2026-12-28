-- Add the Skating facility with a banner and gallery photos.

INSERT INTO `facility_items` (`title`, `slug`, `body_content`, `banner_path`, `sort_order`, `is_active`, `show_on_home`)
SELECT 'Skating', 'skating',
       'Skating at Ideal English Medium School helps students build balance, coordination and confidence through regular practice on the school rink. With helmets, pads and guided sessions, children learn safe skating skills while enjoying an active part of campus life. The programme encourages fitness, focus and teamwork, and gives every child a chance to grow in courage and self-control.',
       '/media/facilities/banners/skating_banner.jpg',
       (SELECT COALESCE(MAX(sort_order), 0) + 1 FROM `facility_items` AS existing),
       1,
       0
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `facility_items` WHERE `slug` = 'skating');

INSERT INTO `facility_images` (`facility_item_id`, `caption`, `image_path`, `sort_order`)
SELECT fi.`id`, 'Skating practice', '/media/facilities/gallery/skating_1.jpg', 1
FROM `facility_items` fi
WHERE fi.`slug` = 'skating'
  AND NOT EXISTS (
      SELECT 1 FROM `facility_images` x
      WHERE x.`facility_item_id` = fi.`id` AND x.`image_path` = '/media/facilities/gallery/skating_1.jpg'
  );

INSERT INTO `facility_images` (`facility_item_id`, `caption`, `image_path`, `sort_order`)
SELECT fi.`id`, 'Skating rink', '/media/facilities/gallery/skating_2.jpg', 2
FROM `facility_items` fi
WHERE fi.`slug` = 'skating'
  AND NOT EXISTS (
      SELECT 1 FROM `facility_images` x
      WHERE x.`facility_item_id` = fi.`id` AND x.`image_path` = '/media/facilities/gallery/skating_2.jpg'
  );

INSERT INTO `facility_images` (`facility_item_id`, `caption`, `image_path`, `sort_order`)
SELECT fi.`id`, 'Skating group', '/media/facilities/gallery/skating_3.jpg', 3
FROM `facility_items` fi
WHERE fi.`slug` = 'skating'
  AND NOT EXISTS (
      SELECT 1 FROM `facility_images` x
      WHERE x.`facility_item_id` = fi.`id` AND x.`image_path` = '/media/facilities/gallery/skating_3.jpg'
  );

INSERT INTO `facility_images` (`facility_item_id`, `caption`, `image_path`, `sort_order`)
SELECT fi.`id`, 'On the rink', '/media/facilities/gallery/skating_4.jpg', 4
FROM `facility_items` fi
WHERE fi.`slug` = 'skating'
  AND NOT EXISTS (
      SELECT 1 FROM `facility_images` x
      WHERE x.`facility_item_id` = fi.`id` AND x.`image_path` = '/media/facilities/gallery/skating_4.jpg'
  );
