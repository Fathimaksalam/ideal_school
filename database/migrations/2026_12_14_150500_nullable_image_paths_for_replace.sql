-- Migration: 2026_12_14_150500_nullable_image_paths_for_replace.sql
-- Allow clearing images on edit so admins can remove and upload a replacement.

ALTER TABLE `hero_banners`
    MODIFY `image_path` VARCHAR(255) NULL;

ALTER TABLE `gallery_photos`
    MODIFY `image_path` VARCHAR(255) NULL;
