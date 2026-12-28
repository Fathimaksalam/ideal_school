-- Show Manager's Desk before Principal's Desk on the homepage.

UPDATE `leadership`
SET `sort_order` = 1
WHERE `role_title` = 'Manager''s Desk';

UPDATE `leadership`
SET `sort_order` = 2
WHERE `role_title` = 'Principal''s Desk';
