-- Place the approved school profile text on the matching About, Academics, Facilities, and staff pages.

UPDATE `about_items`
SET `body_content` = 'Ideal English Medium School (IEMS) is an unaided English Medium Upper Primary School recognised by the Government of Kerala, located at Padnekad in Hosdurg Sub-district, near Nileshwar, the Cultural Capital of Kasaragod.

Established in 2000 by the Padnekad Muslim Educational Development Society (PMEDS), the institution began its journey as a recognised Lower Primary School. In 2016, the school was entrusted to a new management under the leadership of the late V.K.P. Hameedali Haji, a visionary who believed in the transformative power of education.

Under his vision and the dedicated efforts of the new management, IEMS witnessed remarkable growth and transformation. Its upgradation from Lower Primary to Upper Primary in the third year under the new management marked a significant milestone in its journey.

Today, IEMS stands committed to academic excellence, discipline, leadership, creativity and the holistic development of every child. With a strong foundation and ambitious goals, we look forward to reaching greater heights, with the aspiration of becoming a High School in the near future.

We believe that every child has unique potential, and our mission is to provide the right environment, guidance and opportunities to help each one discover and achieve it.

Our journey is one of vision, commitment and continuous progress. Together, we aspire to shape a generation ready to lead tomorrow.

Our Journey of Excellence

Every academic year is a new chapter in the journey of an educational institution, bringing with its new experiences, achievements, challenges and opportunities. At Ideal, we believe that education is not merely the process of imparting knowledge but the responsibility of nurturing responsible, confident, disciplined and compassionate individuals. Our journey continues with a clear vision of providing quality education in an environment where every child is encouraged to learn, explore, grow and achieve.

Our First SSLC Batch

One of the proudest milestones in the journey of Ideal English Medium School was the remarkable achievement of our first SSLC batch. Achieving a 100% success rate in our very first SSLC examination was a moment of immense pride and happiness for the entire Ideal family. This achievement stands as a reflection of the collective efforts of our students, the dedication of our teachers, the encouragement of parents and the unwavering support of our management. It has strengthened our confidence and inspired us to set even higher goals for the future. We congratulate all our students and everyone who contributed to this memorable achievement.

Our Commitment to a Brighter Future

As we look back on the journey of the past academic year, we feel proud of the progress we have made and grateful to everyone who has contributed to our growth. At the same time, we understand that education is a continuous journey, and there is always room for improvement, innovation and greater achievements. We remain committed to strengthening our academic standards, improving our facilities, encouraging talents and providing every child with opportunities to grow and excel. With the continued support of our management, teachers, parents and well-wishers, we look forward to reaching greater heights in the years ahead.

Together, Towards Greater Heights

At Ideal English Medium School, we do not simply aim to educate children; we aspire to inspire them, empower them and prepare them for life. Every classroom, every activity, every teacher and every opportunity reflect our commitment to shaping a brighter tomorrow.

With the motto of learning, growing and achieving together, let us continue our journey towards excellence.

IDEAL ENGLISH MEDIUM SCHOOL – WHERE KNOWLEDGE MEETS VALUES AND DREAMS TAKE FLIGHT!'
WHERE `slug` = 'ideal-school';

UPDATE `about_items`
SET `body_content` = 'Every successful institution has a vision that guides its journey and a strong leadership that transforms that vision into reality. At Ideal English Medium School, our management stands as the guiding force behind our continuous growth and development. Their commitment, foresight, encouragement and constant support have been instrumental in strengthening our institution and providing better educational opportunities for our students. We sincerely acknowledge their invaluable contribution and visionary leadership, which continue to inspire us to move forward with greater confidence and determination.'
WHERE `slug` = 'manager';

UPDATE `about_items`
SET `body_content` = 'Teachers are the true strength of every educational institution. They are not merely transmitters of knowledge but mentors, guides and role models who shape the future of young minds. At Ideal, our dedicated team of teachers works tirelessly to make learning meaningful, interesting and effective. Through careful planning, innovative teaching strategies, individual attention and continuous encouragement, they strive to bring out the best in every child. Their commitment extends beyond the classroom, as they continuously motivate students to develop knowledge, discipline, confidence and good character.'
WHERE `slug` = 'teaching-staff';

UPDATE `content_blocks` cb
INNER JOIN `about_items` ai ON ai.`id` = cb.`owner_id`
SET cb.`content_text` = 'Teachers are the true strength of every educational institution. They are not merely transmitters of knowledge but mentors, guides and role models who shape the future of young minds. At Ideal, our dedicated team of teachers works tirelessly to make learning meaningful, interesting and effective. Through careful planning, innovative teaching strategies, individual attention and continuous encouragement, they strive to bring out the best in every child. Their commitment extends beyond the classroom, as they continuously motivate students to develop knowledge, discipline, confidence and good character.'
WHERE cb.`owner_type` = 'about'
  AND ai.`slug` = 'teaching-staff'
  AND cb.`block_type` = 'paragraph'
  AND cb.`sort_order` = 5;

UPDATE `about_items`
SET `body_content` = 'Behind the smooth functioning of every successful institution is a dedicated team whose contributions often remain behind the scenes. Our office staff, helpers, drivers and other supporting personnel form an indispensable part of the Ideal family. From managing administrative responsibilities and maintaining the campus to ensuring the daily needs and convenience of our students, their sincere efforts deserve our appreciation. We recognise and value their commitment, cooperation and hard work in making our institution a better place every day.'
WHERE `slug` = 'non-teaching-staff';

UPDATE `content_blocks` cb
INNER JOIN `about_items` ai ON ai.`id` = cb.`owner_id`
SET cb.`content_text` = 'Behind the smooth functioning of every successful institution is a dedicated team whose contributions often remain behind the scenes. Our office staff, helpers, drivers and other supporting personnel form an indispensable part of the Ideal family. From managing administrative responsibilities and maintaining the campus to ensuring the daily needs and convenience of our students, their sincere efforts deserve our appreciation. We recognise and value their commitment, cooperation and hard work in making our institution a better place every day.'
WHERE cb.`owner_type` = 'about'
  AND ai.`slug` = 'non-teaching-staff'
  AND cb.`block_type` = 'paragraph'
  AND cb.`sort_order` = 5;

INSERT INTO `about_items`
    (`title`, `slug`, `menu_group`, `item_type`, `body_content`, `document_path`, `link_url`, `sort_order`, `is_active`)
SELECT 'Moral Education', 'moral-education', 'main', 'page',
       'At Ideal English Medium School, we believe that education should develop not only the intellect but also the character and spiritual well-being of every child. As an institution under Muslim management, we give due importance to Islamic prayers, moral education and the cultivation of good values. These practices encourage students to develop discipline, respect, compassion, honesty, gratitude and a sense of responsibility. We firmly believe that academic excellence becomes more meaningful when it is accompanied by strong moral values and good character.',
       NULL, NULL, 13, 1
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `about_items` WHERE `slug` = 'moral-education');

UPDATE `academic_items`
SET `body_content` = 'Parents are partners in every child''s progress. Regular communication with teachers, timely fee payment, monitoring of homework, and participation in school meetings help create a supportive learning environment.

PTA Executive Members

We strongly believe that the education of a child becomes more effective when parents and teachers work together. Our PTA executive members play an important role in strengthening this partnership. Their cooperation, valuable suggestions, active involvement and continued support help us address the needs of our students and improve the functioning of our institution. We sincerely appreciate their commitment and consider them valuable partners in our journey towards excellence.'
WHERE `slug` = 'parental-co-operation';

UPDATE `academic_items`
SET `body_content` = 'Ideal English Medium School follows a structured curriculum focused on academic excellence, values, and holistic development across Lower Primary and Upper Primary classes. Detailed class-wise curriculum notes will be published here by the school office.

At Ideal, our teaching-learning process focuses on encouraging active participation rather than limiting education to textbooks and memorisation. Our teachers employ interactive methods, classroom discussions, activities, demonstrations and continuous assessment to make lessons more effective. We encourage students to ask questions, express their ideas and participate confidently in the learning process.'
WHERE `slug` = 'curriculum';

UPDATE `facility_items`
SET `body_content` = 'A positive learning environment plays a vital role in the overall development of children. At Ideal English Medium School, we strive to provide a welcoming, organised and student-friendly campus where children feel comfortable, confident and motivated to learn. Our classrooms, learning facilities, open spaces and green surroundings together create an environment that encourages curiosity, creativity and meaningful learning. We believe that a school should be more than a place of study; it should be a place where children feel inspired to discover their potential.

The classroom is the heart of every educational institution, where knowledge is shared, ideas are explored and young minds are shaped. Our aim is to ensure that every classroom becomes a place of curiosity, creativity and discovery.'
WHERE `slug` = 'infrastructure';

UPDATE `facility_items`
SET `body_content` = 'In today''s world, the ability to communicate effectively in English is an important skill that opens doors to wider opportunities. Recognising this importance, Ideal English Medium School gives special emphasis to developing the communicative abilities of its students. With the dedicated efforts of our two Communicative English teachers, we are committed to helping children overcome hesitation and develop confidence in spoken English. Through regular conversation practice, interactive sessions, language activities and guided communication exercises, students are encouraged to express their thoughts and ideas freely. Our vision is not simply to teach English as a subject but to empower every child with the confidence to communicate effectively and face the world with self-assurance.'
WHERE `slug` = 'language-lab';

UPDATE `facility_items`
SET `body_content` = 'Technology has become an inseparable part of modern education. Our computer laboratory provides students with opportunities to develop essential digital skills and become familiar with the world of information technology. Through practical exposure and guided learning, students gain experience in using computers and understanding their applications. We believe that digital literacy is an important foundation for future learning, and we strive to prepare our students to face the technological challenges and opportunities of tomorrow.'
WHERE `slug` = 'computer-lab';

UPDATE `facility_items`
SET `body_content` = 'Science becomes more interesting and meaningful when students are given opportunities to observe, investigate and experiment. Our Science Laboratory facilities, including Biology, Physics and Chemistry, provide students with valuable opportunities to connect theoretical knowledge with practical experience. Through experiments, demonstrations and scientific observations, students develop curiosity, analytical thinking and problem-solving abilities. These facilities encourage young learners to explore the wonders of science and develop a scientific attitude towards the world around them.'
WHERE `slug` IN ('physics-lab', 'chemistry-lab', 'biology-lab');

UPDATE `facility_items`
SET `body_content` = 'A library is more than a collection of books; it is a gateway to knowledge, imagination and endless possibilities. Our school library encourages students to develop the habit of reading and explore different areas of learning beyond their textbooks. Books help children improve their vocabulary, enhance their language skills, broaden their understanding and develop independent thinking. At Ideal, we believe that a child who develops a love for reading acquires a valuable companion for life.'
WHERE `slug` = 'library';

UPDATE `facility_items`
SET `body_content` = 'We firmly believe that true education should ensure the balanced development of both the mind and the body. Sports and physical activities play an essential role in building discipline, teamwork, leadership, perseverance and sportsmanship. At Ideal, students are encouraged to participate in various games, physical activities and sports competitions according to their interests and abilities. These opportunities help them recognise their talents, develop confidence and understand the importance of healthy competition. Our objective is to nurture not only academically capable students but also physically active, confident and responsible individuals.'
WHERE `slug` = 'sports-corner';

UPDATE `facility_items`
SET `body_content` = 'Transportation is an important part of a child''s daily school experience. Our school bus facilities are intended to provide students with convenient and reliable transportation between their homes and the school. Our drivers and supporting staff play an important role in ensuring the smooth operation of these services. We recognise the trust parents place in us when they entrust their children to our care, and we remain committed to giving due importance to their safety, comfort and well-being throughout their journey.'
WHERE `slug` = 'school-bus';

INSERT INTO `facility_items` (`title`, `slug`, `body_content`, `sort_order`, `is_active`)
SELECT 'KG Classrooms', 'kg-classrooms',
       'The foundation of a child''s educational journey begins with the earliest learning experiences. Our Kindergarten classrooms are designed to provide a colourful, cheerful and child-friendly atmosphere where little learners can explore the world around them. Through age-appropriate activities, interactive learning materials, storytelling, rhymes and playful experiences, we make the process of learning enjoyable and meaningful. We give special importance to creating a safe and encouraging environment where every child feels valued and develops a love for learning.',
       17, 1
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `facility_items` WHERE `slug` = 'kg-classrooms');

INSERT INTO `facility_items` (`title`, `slug`, `body_content`, `sort_order`, `is_active`)
SELECT 'KG Park', 'kg-park',
       'For young children, play is one of the most effective ways of learning. Our KG play area provides little learners with opportunities to enjoy, explore and develop through physical activities. Playing together helps children improve their coordination, develop social relationships, learn cooperation and gradually build self-confidence. At Ideal, we understand that childhood should be filled with happiness, exploration and meaningful experiences. Our KG park adds joy to their school life while supporting their physical and social development.',
       18, 1
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `facility_items` WHERE `slug` = 'kg-park');

INSERT INTO `facility_items` (`title`, `slug`, `body_content`, `sort_order`, `is_active`)
SELECT 'School Vegetable Garden', 'vegetable-garden',
       'Learning does not take place only inside classrooms. Our school vegetable garden provides students with an opportunity to connect with nature and understand the importance of agriculture and environmental responsibility. Through gardening activities, children learn about planting, nurturing and caring for plants. They also develop an appreciation for fresh vegetables, healthy food habits and the value of hard work. This initiative helps transform practical experiences into meaningful lessons about nature, sustainability and responsibility.',
       19, 1
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `facility_items` WHERE `slug` = 'vegetable-garden');

INSERT INTO `facility_items` (`title`, `slug`, `body_content`, `sort_order`, `is_active`)
SELECT 'School Canteen', 'school-canteen',
       'The well-being of students extends beyond academic activities. Our school canteen serves as an important facility that supports the daily needs and convenience of our children. We recognise the importance of cleanliness, hygiene and responsible food habits in maintaining a healthy school environment. We continue to emphasise the need for a clean and student-friendly space where children can enjoy their refreshments comfortably.',
       20, 1
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `facility_items` WHERE `slug` = 'school-canteen');

INSERT INTO `facility_items` (`title`, `slug`, `body_content`, `sort_order`, `is_active`)
SELECT 'Safety and Security', 'safety-security',
       'The safety and security of every child remain among our foremost responsibilities. We strive to maintain a secure and disciplined campus through appropriate safety measures, supervision and responsible practices. We understand that parents need peace of mind when their children are at school. Therefore, we continue to give importance to creating an environment where students can learn, participate and enjoy their school life with confidence and a sense of security.',
       21, 1
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `facility_items` WHERE `slug` = 'safety-security');
