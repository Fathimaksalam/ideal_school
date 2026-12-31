-- Allow several school office phone numbers in Contact Info.
ALTER TABLE `contact_info`
    MODIFY `phone` VARCHAR(500) NOT NULL;
