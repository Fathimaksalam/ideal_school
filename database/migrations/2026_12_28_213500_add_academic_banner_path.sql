-- Optional banner image for academic inner pages, managed from the Admin Panel.

ALTER TABLE `academic_items`
    ADD COLUMN `banner_path` VARCHAR(255) NULL AFTER `body_content`;
