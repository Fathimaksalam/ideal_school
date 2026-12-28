-- Demo Star of the Month for the homepage. Admin can edit, hide, or delete it.

INSERT INTO `star_of_month` (`student_name`, `student_class`, `month_label`, `image_path`, `sort_order`, `is_active`)
SELECT 'Aisha Fathima', 'Class VII', 'December 2026', '/media/stars/demo_star_aisha.jpg', 1, 1
WHERE NOT EXISTS (
    SELECT 1 FROM `star_of_month` WHERE `student_name` = 'Aisha Fathima' AND `month_label` = 'December 2026'
);
