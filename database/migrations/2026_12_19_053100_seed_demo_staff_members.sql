-- Migration: 2026_12_19_053100_seed_demo_staff_members.sql
-- Demo teaching and non-teaching staff profiles.

INSERT INTO `staff_members`
    (`staff_type`, `section_name`, `full_name`, `designation`, `qualification`, `phone`, `photo_path`, `sort_order`, `is_active`)
SELECT 'teaching', 'Head Master', 'Sachin John', 'Head Master', 'M.A., B.Ed.', '6238171883', '/media/staff/demo_sachin_john.jpg', 10, 1
WHERE NOT EXISTS (SELECT 1 FROM `staff_members` WHERE `full_name` = 'Sachin John' AND `staff_type` = 'teaching');

INSERT INTO `staff_members`
    (`staff_type`, `section_name`, `full_name`, `designation`, `qualification`, `phone`, `photo_path`, `sort_order`, `is_active`)
SELECT 'teaching', 'Senior Assistant', 'Sujala M', 'Senior Assistant', 'B.Sc., B.Ed.', '9207449901', '/media/staff/demo_sujala_m.jpg', 20, 1
WHERE NOT EXISTS (SELECT 1 FROM `staff_members` WHERE `full_name` = 'Sujala M' AND `staff_type` = 'teaching');

INSERT INTO `staff_members`
    (`staff_type`, `section_name`, `full_name`, `designation`, `qualification`, `phone`, `photo_path`, `sort_order`, `is_active`)
SELECT 'teaching', 'Kindergarten', 'Reshmi PV', 'Kindergarten Teacher', 'TTC', '9400708951', '/media/staff/demo_reshmi_pv.jpg', 30, 1
WHERE NOT EXISTS (SELECT 1 FROM `staff_members` WHERE `full_name` = 'Reshmi PV' AND `staff_type` = 'teaching');

INSERT INTO `staff_members`
    (`staff_type`, `section_name`, `full_name`, `designation`, `qualification`, `phone`, `photo_path`, `sort_order`, `is_active`)
SELECT 'teaching', 'LP Section', 'Ayisha T.P', 'LP Teacher', 'D.El.Ed.', '9846299590', '/media/staff/demo_ayisha_tp.jpg', 40, 1
WHERE NOT EXISTS (SELECT 1 FROM `staff_members` WHERE `full_name` = 'Ayisha T.P' AND `staff_type` = 'teaching');

INSERT INTO `staff_members`
    (`staff_type`, `section_name`, `full_name`, `designation`, `qualification`, `phone`, `photo_path`, `sort_order`, `is_active`)
SELECT 'non-teaching', 'Office Staff', 'Muhammed Shakkeer AK', 'School Secretary', 'B.Com.', '9947290502', '/media/staff/demo_shakkeer.jpg', 10, 1
WHERE NOT EXISTS (SELECT 1 FROM `staff_members` WHERE `full_name` = 'Muhammed Shakkeer AK' AND `staff_type` = 'non-teaching');

INSERT INTO `staff_members`
    (`staff_type`, `section_name`, `full_name`, `designation`, `qualification`, `phone`, `photo_path`, `sort_order`, `is_active`)
SELECT 'non-teaching', 'Office Staff', 'Fathimath Shamla V.K.P', 'Receptionist', 'B.A.', '04672285485', '/media/staff/demo_shamla.jpg', 20, 1
WHERE NOT EXISTS (SELECT 1 FROM `staff_members` WHERE `full_name` = 'Fathimath Shamla V.K.P' AND `staff_type` = 'non-teaching');

INSERT INTO `staff_members`
    (`staff_type`, `section_name`, `full_name`, `designation`, `qualification`, `phone`, `photo_path`, `sort_order`, `is_active`)
SELECT 'non-teaching', 'Office Staff', 'Fayiza.A', 'Accountant', 'B.Com.', '9744270807', '/media/staff/demo_fayiza.jpg', 30, 1
WHERE NOT EXISTS (SELECT 1 FROM `staff_members` WHERE `full_name` = 'Fayiza.A' AND `staff_type` = 'non-teaching');
