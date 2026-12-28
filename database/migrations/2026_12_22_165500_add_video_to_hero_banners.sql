-- Migration: 2026_12_22_165500_add_video_to_hero_banners.sql
-- Allow each homepage hero banner to be either an image or a video.

ALTER TABLE `hero_banners`
    ADD COLUMN `media_type` ENUM('image', 'video') NOT NULL DEFAULT 'image' AFTER `subtitle`,
    ADD COLUMN `video_path` VARCHAR(255) NULL AFTER `image_path`;
