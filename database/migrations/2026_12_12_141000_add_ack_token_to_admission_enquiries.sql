-- Migration: 2026_12_12_141000_add_ack_token_to_admission_enquiries.sql
-- Secure download token for admission acknowledgement PDFs.

ALTER TABLE `admission_enquiries`
    ADD COLUMN `ack_token` VARCHAR(64) NULL AFTER `status`;

UPDATE `admission_enquiries`
SET `ack_token` = MD5(CONCAT(`id`, '-', `student_name`, '-', `created_at`))
WHERE `ack_token` IS NULL OR `ack_token` = '';
