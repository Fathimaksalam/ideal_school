-- Replace the illustrated demo portrait with human photos and add a second demo star.

UPDATE `star_of_month`
SET `image_path` = '/media/stars/demo_star_aisha.jpg'
WHERE `image_path` = '/media/stars/demo_star_december.svg';

INSERT INTO `star_of_month` (`student_name`, `student_class`, `month_label`, `image_path`, `sort_order`, `is_active`)
SELECT 'Noora Sherin', 'Class VII', 'December 2026', '/media/stars/demo_star_noora.jpg', 2, 1
WHERE NOT EXISTS (
    SELECT 1 FROM `star_of_month` WHERE `image_path` = '/media/stars/demo_star_noora.jpg'
);
