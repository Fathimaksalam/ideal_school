-- Migration: 2026_12_14_144300_seed_our_motto_content.sql
-- Update About → Our Motto with school motto and explanation.

UPDATE `about_items`
SET `body_content` = 'Empowering Minds, Inspiring Excellence

This motto reflects the school''s commitment to nurturing young minds through quality education, knowledge and values. It highlights the importance of empowering every student with the skills, confidence and wisdom needed to achieve their full potential. It also expresses the school''s vision of inspiring students to strive for excellence in academics, character and all aspects of life, becoming responsible individuals who contribute positively to society.'
WHERE `slug` = 'our-motto';

DELETE cb FROM `content_blocks` cb
INNER JOIN `about_items` ai ON ai.`id` = cb.`owner_id`
WHERE cb.`owner_type` = 'about'
  AND ai.`slug` = 'our-motto';

INSERT INTO `content_blocks` (`owner_type`, `owner_id`, `block_type`, `content_text`, `content_json`, `sort_order`)
SELECT 'about', `id`, 'heading', 'Empowering Minds, Inspiring Excellence', NULL, 10
FROM `about_items` WHERE `slug` = 'our-motto';

INSERT INTO `content_blocks` (`owner_type`, `owner_id`, `block_type`, `content_text`, `content_json`, `sort_order`)
SELECT 'about', `id`, 'paragraph',
 'This motto reflects the school''s commitment to nurturing young minds through quality education, knowledge and values. It highlights the importance of empowering every student with the skills, confidence and wisdom needed to achieve their full potential. It also expresses the school''s vision of inspiring students to strive for excellence in academics, character and all aspects of life, becoming responsible individuals who contribute positively to society.',
 NULL, 20
FROM `about_items` WHERE `slug` = 'our-motto';
