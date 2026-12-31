-- Store principal contact numbers separately from office numbers.
ALTER TABLE `contact_info`
    ADD COLUMN `principal_phone` VARCHAR(500) NOT NULL DEFAULT '' AFTER `phone`;
