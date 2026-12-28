-- Migration: 2026_12_14_145100_extend_content_blocks_for_facilities.sql
-- Allow content blocks on Facilities pages.

ALTER TABLE `content_blocks`
    MODIFY `owner_type` ENUM('about', 'academic', 'facility') NOT NULL;
