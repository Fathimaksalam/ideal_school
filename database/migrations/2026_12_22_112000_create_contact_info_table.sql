-- School office contact details managed from the Admin Panel.

CREATE TABLE IF NOT EXISTS `contact_info` (
    `id` TINYINT UNSIGNED NOT NULL PRIMARY KEY,
    `address` VARCHAR(500) NOT NULL,
    `phone` VARCHAR(120) NOT NULL,
    `email` VARCHAR(190) NOT NULL,
    `office_days` VARCHAR(120) NOT NULL,
    `office_hours` VARCHAR(120) NOT NULL,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `contact_info` (`id`, `address`, `phone`, `email`, `office_days`, `office_hours`)
VALUES (
    1,
    'Ideal English Medium School (IEMS), Padnekad, Hosdurg Sub-district, Near Nileshwar, Kasaragod, Kerala - 671314',
    '0467 228 5485',
    '12357idealschool@gmail.com',
    'Monday – Saturday',
    '9:00 AM – 4:00 PM'
)
ON DUPLICATE KEY UPDATE `id` = `id`;
