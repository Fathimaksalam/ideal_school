-- Migration: 2026_12_19_143500_clear_staff_placeholder_photos.sql
-- Placeholder initial images are not real staff photos. Keep uploaded photos only.

UPDATE `staff_members`
SET `photo_path` = NULL
WHERE `photo_path` IS NOT NULL
  AND `photo_path` <> ''
  AND `photo_path` NOT REGEXP '^/media/staff/staff_[0-9]{8}_[0-9]{6}_[0-9a-f]{8}\\.(jpg|jpeg|png|webp)$';
