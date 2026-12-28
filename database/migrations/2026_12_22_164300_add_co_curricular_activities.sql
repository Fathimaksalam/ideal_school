-- Place the Co-Curricular Activities text on the existing Academics page.

UPDATE `academic_items`
SET
    `title` = 'Co-Curricular Activities',
    `body_content` = 'We believe that education goes beyond textbooks and classroom learning. We provide students with opportunities to explore their interests, discover their talents and develop essential life skills through various co-curricular activities. Our Abacus, Skating, Karate and Robotics programmes are designed to promote intellectual growth, physical fitness, creativity and self-confidence.'
WHERE `slug` = 'extra-curricular-activities';

DELETE FROM `content_blocks`
WHERE `owner_type` = 'academic'
  AND `owner_id` = (SELECT `id` FROM `academic_items` WHERE `slug` = 'extra-curricular-activities' LIMIT 1);

INSERT INTO `content_blocks` (`owner_type`, `owner_id`, `block_type`, `content_text`, `sort_order`)
SELECT 'academic', `id`, 'paragraph',
       'We believe that education goes beyond textbooks and classroom learning. We provide students with opportunities to explore their interests, discover their talents and develop essential life skills through various co-curricular activities. Our Abacus, Skating, Karate and Robotics programmes are designed to promote intellectual growth, physical fitness, creativity and self-confidence.',
       1
FROM `academic_items`
WHERE `slug` = 'extra-curricular-activities';

INSERT INTO `content_blocks` (`owner_type`, `owner_id`, `block_type`, `content_text`, `sort_order`)
SELECT 'academic', `id`, 'subheading', 'Abacus', 2
FROM `academic_items`
WHERE `slug` = 'extra-curricular-activities';

INSERT INTO `content_blocks` (`owner_type`, `owner_id`, `block_type`, `content_text`, `sort_order`)
SELECT 'academic', `id`, 'paragraph',
       'Aims to strengthen students'' mathematical abilities through interactive and practical learning. It helps children develop mental arithmetic, improve calculation speed and accuracy, and enhance concentration, memory and analytical thinking. The programme also encourages a positive attitude towards mathematics and builds confidence in tackling numerical challenges.',
       3
FROM `academic_items`
WHERE `slug` = 'extra-curricular-activities';

INSERT INTO `content_blocks` (`owner_type`, `owner_id`, `block_type`, `content_text`, `sort_order`)
SELECT 'academic', `id`, 'subheading', 'Karate', 4
FROM `academic_items`
WHERE `slug` = 'extra-curricular-activities';

INSERT INTO `content_blocks` (`owner_type`, `owner_id`, `block_type`, `content_text`, `sort_order`)
SELECT 'academic', `id`, 'paragraph',
       'Focuses on developing physical strength, mental discipline and self-confidence among students. Through structured martial arts training, students learn basic self-defence techniques while improving flexibility, coordination and self-control. The programme also nurtures respect, patience, concentration and courage, helping children become more confident and responsible individuals.',
       5
FROM `academic_items`
WHERE `slug` = 'extra-curricular-activities';

INSERT INTO `content_blocks` (`owner_type`, `owner_id`, `block_type`, `content_text`, `sort_order`)
SELECT 'academic', `id`, 'subheading', 'Robotics', 6
FROM `academic_items`
WHERE `slug` = 'extra-curricular-activities';

INSERT INTO `content_blocks` (`owner_type`, `owner_id`, `block_type`, `content_text`, `sort_order`)
SELECT 'academic', `id`, 'paragraph',
       'Introduces students to the fascinating world of technology, engineering and innovation. Through hands-on activities and practical learning experiences, students explore the fundamentals of robotics and develop an understanding of programming and automation. The programme encourages creativity, logical reasoning, critical thinking and problem-solving skills, preparing young learners to engage confidently with emerging technologies.',
       7
FROM `academic_items`
WHERE `slug` = 'extra-curricular-activities';
