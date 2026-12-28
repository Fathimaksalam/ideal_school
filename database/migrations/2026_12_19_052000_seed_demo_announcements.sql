-- Migration: 2026_12_19_052000_seed_demo_announcements.sql
-- Demo homepage announcement posters for Ideal English Medium School.

INSERT INTO `announcements` (`title`, `image_path`, `link_url`, `sort_order`, `is_active`)
SELECT 'Annual Day Invitation', '/media/announcements/demo_annual_day_invitation.png', '/website/events.php', 1, 1
WHERE NOT EXISTS (
    SELECT 1 FROM `announcements` WHERE `image_path` = '/media/announcements/demo_annual_day_invitation.png'
);

INSERT INTO `announcements` (`title`, `image_path`, `link_url`, `sort_order`, `is_active`)
SELECT 'Admissions Open Notice', '/media/announcements/demo_admissions_notice.png', '/website/admissions.php', 2, 1
WHERE NOT EXISTS (
    SELECT 1 FROM `announcements` WHERE `image_path` = '/media/announcements/demo_admissions_notice.png'
);

INSERT INTO `announcements` (`title`, `image_path`, `link_url`, `sort_order`, `is_active`)
SELECT 'Parent-Teacher Meeting Notice', '/media/announcements/demo_parent_meeting_notice.png', '/website/contact.php', 3, 1
WHERE NOT EXISTS (
    SELECT 1 FROM `announcements` WHERE `image_path` = '/media/announcements/demo_parent_meeting_notice.png'
);
