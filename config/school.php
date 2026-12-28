<?php
/**
 * School content configuration.
 *
 * Sections will be moved to MySQL tables one by one as we build
 * each feature and its Admin Panel page.
 */

return [
    'name'       => 'Ideal English Medium School',
    'short_name' => 'IEMS',
    'location'   => 'Padnekad, Near Nileshwar, Kasaragod',
    'tagline'    => 'Inspiring Minds, Building Character, Shaping the Future.',
    'motto'      => 'Inspiring Minds, Building Character, Shaping the Future.',
    'logo'       => '/media/logo/ideal_school_logo.png',
    'favicon'    => '/media/logo/favicon-32.png',

    // Top scrolling / highlighted announcement bar (leave empty to hide)
    'announcement' => '',

    'contact' => [
        'address' => 'Ideal English Medium School (IEMS), Padnekad, Hosdurg Sub-district, Near Nileshwar, Kasaragod, Kerala - 671314',
        'phones'  => ['0467 228 5485'],
        'email'   => '12357idealschool@gmail.com',
    ],

    // Hero banner
    'hero' => [
        'eyebrow'     => 'Padnekad Muslim Educational Development Society (PMEDS) • Est. 2000',
        'title'       => 'Ideal English Medium School (IEMS)',
        'subtitle'    => 'Inspiring Minds, Building Character, Shaping the Future. An unaided English Medium Upper Primary School recognised by the Government of Kerala.',
        'image'       => '/media/hero/default_banner_campus.jpg',
        'cta_primary' => ['label' => 'Admissions', 'href' => '/website/admissions'],
        'cta_outline' => ['label' => 'Contact Us', 'href' => '/website/contact'],
    ],

    // About Us full content
    'about_us' => [
        'heading'    => 'Ideal English Medium School (IEMS)',
        'tagline'    => 'Inspiring Minds, Building Character, Shaping the Future.',
        'paragraphs' => [
            'Ideal English Medium School (IEMS) is an unaided English Medium Upper Primary School recognised by the Government of Kerala, located at Padnekad in Hosdurg Sub-district, near Nileshwar, the Cultural Capital of Kasaragod.',
            'Established in 2000 by the Padnekad Muslim Educational Development Society (PMEDS), the institution began its journey as a recognised Lower Primary School. In 2016, the school was entrusted to a new management under the leadership of the late V.K.P. Hameedali Haji, a visionary who believed in the transformative power of education.',
            'Under his vision and the dedicated efforts of the new management, IEMS witnessed remarkable growth and transformation. Its upgradation from Lower Primary to Upper Primary in the third year under the new management marked a significant milestone in its journey.',
            'Today, IEMS stands committed to academic excellence, discipline, leadership, creativity and the holistic development of every child. With a strong foundation and ambitious goals, we look forward to reaching greater heights, with the aspiration of becoming a High School in the near future.',
            'We believe that every child has unique potential, and our mission is to provide the right environment, guidance and opportunities to help each one discover and achieve it.',
        ],
        'closing' => 'Our journey is one of vision, commitment and continuous progress. Together, we aspire to shape a generation ready to lead tomorrow.',
    ],

    // Leadership messages (Principal's Desk & Manager's Desk — similar to littleflowerschool.ac.in)
    'leadership' => [
        'manager' => [
            'role'    => "Manager's Desk",
            'name'    => 'Manager, Ideal English Medium School',
            'photo'   => '/media/leadership/manager.jpg',
            'message' => "It gives me immense pleasure to welcome you to Ideal English Medium School, Padnekad.\nEstablished in 2000 under the initiative of Padnekad Muslim Educational Development Society (PMEDS), our institution has grown steadily through the dedication, commitment and vision of its founders and successive management teams. What began as a humble educational initiative has gradually developed into an institution with a strong sense of purpose and a commitment to progress.\nWe firmly believe that education is one of the most valuable investments in society. Our vision is to develop IEMS into a centre of quality education that provides equal opportunities, upholds strong values and contributes meaningfully to society.\nWe remain committed to strengthening our infrastructure, expanding educational opportunities and taking the institution to greater heights. I sincerely thank all our parents, teachers, staff members and well-wishers for their continued trust and support.\nTogether, let us build an institution that inspires generations.",
        ],
        'principal' => [
            'role'    => "Principal's Desk",
            'name'    => 'Principal, Ideal English Medium School',
            'photo'   => '/media/leadership/principal.jpg',
            'message' => "Welcome to Ideal English Medium School.\nAt IEMS, we see every child as a unique individual with unlimited potential. Our primary responsibility is to recognise that potential and provide the right environment, guidance and opportunities for every learner to flourish.\nWe are committed to creating a vibrant learning atmosphere where curiosity is encouraged, creativity is nurtured and learning goes beyond textbooks. Through effective teaching practices, meaningful classroom experiences and individual attention, we strive to make education engaging, purposeful and rewarding.\nWe place equal importance on academic achievement, communication skills, discipline, confidence and social responsibility. Our dedicated teachers work tirelessly to ensure that every student receives the encouragement and support needed to discover their strengths and overcome challenges.\nWe also believe that a child's education becomes truly meaningful when school and home work together. I warmly invite every parent to be an active partner in this educational journey.\nOur greatest achievement is not simply what our students learn today, but the individuals they become tomorrow.",
        ],
    ],

    // Homepage Inspiration section
    'inspiration' => [
        'kicker'  => 'Our Inspiration',
        'title'   => 'Our Inspiration',
        'name'    => 'Late VKP Hameedali Haji',
        'role'    => 'Founder Manager',
        'years'   => '1996 – 2025',
        'photo'   => '/media/inspiration/inspiration.jpeg',
        'paragraphs' => [
            'Late VKP Hameedali Haji was a visionary leader who dedicated his life to the advancement of education, culture, religion and society. His contributions to the educational and cultural development of Padanna remain truly remarkable.',
            'Under his leadership, MYMA took a pioneering step by establishing the first English-medium educational institution in Padanna. His vision later found greater expression through Ideal English Medium School, Nileshwaram, which stands as a proud reflection of his commitment to quality education and modern learning.',
            'Apart from his educational contributions, he rendered remarkable service to society through various religious, cultural and political platforms. His leadership and dedication earned him several distinguished positions, including Trikaripur Mandalam IUML President, Kasaragod District IUML Vice President, District UDF Convener and Member of the Kerala State IUML Secretariat.',
            'Though his unexpected departure has left an irreplaceable void, his vision, values and contributions continue to inspire us. Ideal English Medium School remains a living tribute to his dreams, dedication and enduring legacy.',
            'His presence may be missed, but his vision will continue to guide generations.',
        ],
    ],

    // 4 Highlight Cards (Inspiration, Admission, About Us, Our Motto — matching reference site)
    'highlights' => [
        [
            'id'    => 'inspiration',
            'title' => 'Inspiration',
            'text'  => 'In 2016, the school was entrusted to a new management under the leadership of the late V.K.P. Hameedali Haji, a visionary who believed in the transformative power of education.',
        ],
        [
            'id'    => 'admission',
            'title' => 'Admission',
            'text'  => 'Admissions are open for English Medium classes, welcoming every child with the right environment, guidance, and opportunities to discover their potential.',
        ],
        [
            'id'    => 'about-summary',
            'title' => 'About Us',
            'text'  => 'Established in 2000 by the Padnekad Muslim Educational Development Society (PMEDS), IEMS is an unaided Upper Primary School recognised by the Government of Kerala.',
        ],
        [
            'id'    => 'motto',
            'title' => 'Our Motto',
            'text'  => '“Inspiring Minds, Building Character, Shaping the Future.”',
        ],
    ],

    // Upcoming Events
    'events' => [
        [
            'date'        => 'Admissions 2026-27',
            'title'       => 'Admissions Open (LP & UP Classes)',
            'description' => 'Application forms for English Medium classes are available at the school office on all working days.',
        ],
        [
            'date'        => 'Campus Event',
            'title'       => 'Annual Arts & Kalolsavam',
            'description' => 'Celebrating student creativity across literature, music, art, and stage performances.',
        ],
        [
            'date'        => 'Campus Event',
            'title'       => 'Annual Sports & Games Meet',
            'description' => 'Promoting physical fitness, team spirit, and sportsmanship across every grade.',
        ],
    ],

    // Mission & Vision
    'mission' => 'To provide quality education through student-centred learning, academic excellence, discipline and meaningful co-curricular experiences, while fostering leadership, critical thinking, moral values and the all-round development of every child.',
    'vision'  => 'To nurture knowledgeable, confident, responsible and compassionate individuals who uphold strong values, embrace creativity and contribute positively to society.',

    // Facilities & Features (4 cards matching reference site)
    'facilities' => [
        [
            'title'       => 'Smart Classrooms',
            'description' => 'Well-ventilated, modern classrooms designed for interactive and engaging learning.',
            'image'       => '/media/facilities/classrooms.jpg',
        ],
        [
            'title'       => 'Playground & Sports',
            'description' => 'Spacious outdoor play area encouraging physical fitness, teamwork, and district-level sports.',
            'image'       => '/media/facilities/playground.jpg',
        ],
        [
            'title'       => 'School Library',
            'description' => 'A rich collection of books, periodicals, and reference materials for students and staff.',
            'image'       => '/media/facilities/library.jpg',
        ],
        [
            'title'       => 'Clubs & Houses',
            'description' => 'Active clubs and house competitions that build leadership, communication, and creativity.',
            'image'       => '/media/facilities/clubs.jpg',
        ],
    ],

    // Achievements / Highlights
    'achievements' => [
        ['name' => 'LSS & USS Scholars',      'score' => 'State Merit',      'photo' => null],
        ['name' => 'Sub-District Kalolsavam', 'score' => 'Top Honours',      'photo' => null],
        ['name' => 'Sports & Athletics',      'score' => 'District Winners', 'photo' => null],
        ['name' => 'Academic Excellence',     'score' => 'Consistent Toppers','photo' => null],
    ],

    // Admissions page content
    'admissions' => [
        'heading'    => 'Admission',
        'tagline'    => 'Begin your child’s journey at Ideal English Medium School (IEMS).',
        'intro'      => 'Admission to all classes begins in the month of January. Candidates seeking admission are advised to submit their application online. Admission to any class depends on the availability of seats. The candidate along with the parents or guardian is advised to meet the Principal in person for admission after submitting the online application form.',
        'classes'    => 'LKG, UKG & Classes I to VII (Lower Primary & Upper Primary)',
        'documents'  => [
            'Birth Certificate of the child',
            'Passport-size photographs of the student',
            'Aadhaar Card copy (student / parent)',
            'Transfer Certificate (if transferring from another school)',
            'Previous class progress report / mark list (if applicable)',
        ],
        'steps' => [
            [
                'title' => 'Submit Online Application',
                'text'  => 'Fill and submit the Online Admission Form below with accurate student and parent details.',
            ],
            [
                'title' => 'Meet the Principal',
                'text'  => 'After submitting the form, the candidate along with the parent or guardian should meet the Principal in person.',
            ],
            [
                'title' => 'Confirmation & Formalities',
                'text'  => 'Admission is confirmed based on seat availability, followed by document verification and fee payment at the office.',
            ],
        ],
        'office_note' => 'Online applications are accepted subject to availability of seats. For class-wise seat status, please contact the school office.',
        'support_heading' => 'Educational Support and Fee Concessions',
        'support' => 'We believe that every child deserves an opportunity to receive quality education, irrespective of financial circumstances. Understanding the challenges faced by some families, our management extends support through educational concessions and financial assistance wherever possible. These efforts reflect our belief that education should remain accessible and that deserving students should never be discouraged from pursuing their dreams because of financial difficulties. We sincerely appreciate the management\'s concern and commitment towards supporting families in need.',
        'class_options' => ['LKG', 'UKG', '1', '2', '3', '4', '5', '6', '7'],
        'religion_options' => ['Christian', 'Hindu', 'Islam/Muslim', 'Others'],
        'caste_options' => ['General', 'OBC', 'SC', 'ST'],
    ],
];
