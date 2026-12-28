-- Migration: 2026_12_13_221000_seed_academic_items.sql
-- Seed Academics menu to match the reference site structure.
-- Icons are built-in (not uploaded). Existing demo items are replaced.

DELETE FROM `academic_files`;
DELETE FROM `academic_items`;

INSERT INTO `academic_items`
    (`title`, `slug`, `icon_path`, `item_type`, `body_content`, `document_path`, `link_url`, `sort_order`, `is_active`)
VALUES
('New Admission', 'new-admission', NULL, 'link',
 'Submit the online admission application and then meet the Principal with the required documents. Admission depends on seat availability.',
 NULL, '/website/admissions.php', 1, 1),

('Academic Calendar', 'academic-calendar', NULL, 'document',
 'Download the academic calendar for the required academic year.',
 NULL, NULL, 2, 1),

('Annual Pedagogical Plan', 'annual-pedagogical-plan', NULL, 'document',
 'Download the Annual Pedagogical Plan documents shared by the school.',
 NULL, NULL, 3, 1),

('Curriculum', 'curriculum', NULL, 'page',
 'Ideal English Medium School follows a structured curriculum focused on academic excellence, values, and holistic development across Lower Primary and Upper Primary classes. Detailed class-wise curriculum notes will be published here by the school office.',
 NULL, NULL, 4, 1),

('Book Prescribed', 'book-prescribed', NULL, 'document',
 'Download the prescribed book list for each class. Please purchase books only from the list approved by the school.',
 NULL, NULL, 5, 1),

('Extra Curricular Activities', 'extra-curricular-activities', NULL, 'page',
 'Students are encouraged to take part in arts, sports, clubs, house competitions, and other co-curricular programmes that build confidence, teamwork, and creativity. Activity schedules and updates will be shared here and through school notices.',
 NULL, NULL, 6, 1),

('Self Affidavit', 'self-affidavit', NULL, 'document',
 'Download the self-affidavit formats required for admission and school records.',
 NULL, NULL, 7, 1),

('TC Sample', 'tc-sample', NULL, 'document',
 'Download a sample Transfer Certificate (TC) format for reference.',
 NULL, NULL, 8, 1),

('General Rules', 'general-rules', NULL, 'page',
 'Students are expected to maintain discipline, punctuality, neat uniform, and respectful behaviour at all times. Regular attendance, completion of homework, and cooperation with teachers are essential. Detailed school rules will be updated here by the administration.',
 NULL, NULL, 9, 1),

('Library Rules', 'library-rules', NULL, 'page',
 'The school library is a place for quiet reading and learning. Books must be handled with care and returned on time. Students should follow the guidance of the librarian and maintain silence inside the library.',
 NULL, NULL, 10, 1),

('Parental Co-operation', 'parental-co-operation', NULL, 'page',
 'Parents are partners in every child''s progress. Regular communication with teachers, timely fee payment, monitoring of homework, and participation in school meetings help create a supportive learning environment.',
 NULL, NULL, 11, 1),

('Removal from the Rolls', 'removal-from-the-rolls', NULL, 'page',
 'A student may be removed from the school rolls for prolonged absence without notice, non-payment of fees after due reminders, or serious breach of school discipline, as decided by the school management according to applicable rules.',
 NULL, NULL, 12, 1),

('Homework Balancing', 'homework-balancing', NULL, 'page',
 'Homework is assigned to reinforce classroom learning without overburdening students. Parents are requested to support a balanced routine of study, play, and rest. Concerns about homework load may be discussed with the class teacher or Principal.',
 NULL, NULL, 13, 1);
