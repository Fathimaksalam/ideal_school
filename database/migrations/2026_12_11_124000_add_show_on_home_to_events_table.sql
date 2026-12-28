-- Migration: 2026_12_11_124000_add_show_on_home_to_events_table.sql
-- Allows Admin Panel to select which events appear on the homepage.

ALTER TABLE `events`
    ADD COLUMN `show_on_home` TINYINT(1) NOT NULL DEFAULT 1 AFTER `is_active`;
