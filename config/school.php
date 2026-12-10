<?php

/*
|--------------------------------------------------------------------------
| School content (temporary)
|--------------------------------------------------------------------------
| All website text lives here for now. When the admin panel is built,
| these values will move into the database and be edited from the
| dashboard. Items marked TODO still need the real details from the school.
*/

return [

    'name' => 'Ideal English Medium School',
    'short_name' => 'Ideal School',
    'tagline' => 'Where dreams take root and excellence takes flight',
    'motto' => 'TODO: school motto',

    // Replace with the real logo once it is provided.
    // Put the file in public/images/ and update the path here.
    'logo' => 'images/logo-placeholder.svg',

    // Shown in the bar at the very top of every page. Leave empty to hide it.
    'announcement' => '100% success in our very first SSLC batch (2025-26)',

    'contact' => [
        'address' => 'Padannakkad, Kasaragod, Kerala - 671314',
        'phones' => ['0467 228 5485'], // TODO: confirm the office number and add a mobile if needed
        'email' => '12357idealschool@gmail.com',
    ],

    'introduction' => [
        'Welcome to Ideal English Medium School, Padannakkad, where dreams take root and excellence takes flight.',
        'Fifteen years ago, under the Padannakkad Muslim Educational Development Society (PMEDS), Ideal English Medium School was opened for this region. Though financial and experience-related shortcomings slowed its pace in the beginning, astonishing changes followed with the arrival of the respected Muslim League District Vice President, the late V.K.P. Hameedali Sahib. Just like the saying "fast and far", the school then transformed remarkably.',
        'Today, that vision stands tall with pride as we celebrate 100% success in our very first SSLC batch of 2025-26. From humble beginnings to district-level achievements in arts, sports, and academics, our journey has been powered by dedicated teachers, supportive parents, visionary leaders, and determined students. With modern facilities, committed care, and values rooted in discipline and compassion, Ideal is not just a school. It is a second home where every child is nurtured to go at great speed to great distances.',
    ],

    'about' => [
        'about_us' => 'Ideal English Medium School is run by the Padannakkad Muslim Educational Development Society (PMEDS). It was opened to serve the students of this region and has grown into a school known for its academic results, arts, and sports.',
        'inspiration' => 'The school grew into its present form with the support of the late V.K.P. Hameedali Sahib, Muslim League District Vice President, whose leadership brought remarkable change to the school.',
        'admission' => 'TODO: admission policy and selection process.',
        'mission' => 'TODO: mission statement.',
        'vision' => 'TODO: vision statement.',
    ],

    'leadership' => [
        'principal' => [
            'name' => 'TODO: Principal name',
            'title' => 'Principal',
            'photo' => null, // e.g. 'images/principal.jpg'; null shows initials
            'message' => 'TODO: message from the principal.',
        ],
        'manager' => [
            'name' => 'TODO: Manager name',
            'title' => 'Manager',
            'photo' => null,
            'message' => 'TODO: message from the manager.',
        ],
    ],

    'admission_steps' => [
        'TODO: confirm the admission steps with the school office.',
        'Collect the admission form from the school office or enquire online.',
        'Submit the completed form with the required documents.',
        'Receive the admission confirmation.',
    ],

    'facilities' => [
        ['title' => 'Arts & Sports', 'description' => 'TODO: describe arts and sports activities.'],
        ['title' => 'Academics', 'description' => 'TODO: describe the academic programme.'],
        ['title' => 'Modern Facilities', 'description' => 'TODO: list the facilities available on campus.'],
        ['title' => 'Clubs & Houses', 'description' => 'TODO: describe the clubs and houses.'],
    ],

    'achievements' => [
        ['name' => 'TODO: student name', 'score' => '100%', 'photo' => null],
        ['name' => 'TODO: student name', 'score' => 'TODO', 'photo' => null],
        ['name' => 'TODO: student name', 'score' => 'TODO', 'photo' => null],
        ['name' => 'TODO: student name', 'score' => 'TODO', 'photo' => null],
    ],

    'events' => [
        ['date' => '2026-03-15', 'title' => 'TODO: event title', 'description' => 'TODO: event description.'],
        ['date' => '2026-04-02', 'title' => 'TODO: notice title', 'description' => 'TODO: notice description.'],
        ['date' => '2026-05-10', 'title' => 'TODO: event title', 'description' => 'TODO: event description.'],
    ],

];
