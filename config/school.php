<?php

/*
|--------------------------------------------------------------------------
| School content (temporary)
|--------------------------------------------------------------------------
| All website text lives here for the skeleton. When the admin panel is
| built, these values will move into the database and be edited from
| the dashboard. Replace every placeholder before going live.
*/

return [

    'name' => 'Your School Name',
    'short_name' => 'Your School',
    'tagline' => 'Placeholder tagline for the school',
    'motto' => 'Placeholder school motto',

    // Replace with the real logo once it is provided.
    // Put the file in public/images/ and update the path here.
    'logo' => 'images/logo-placeholder.svg',

    // Shown in the bar at the very top of every page. Leave empty to hide it.
    'announcement' => 'Admissions open for the new academic year',

    'contact' => [
        'address' => 'School address line, Town, District, State, PIN',
        'phones' => ['+91 00000 00000', '+91 00000 00001'],
        'email' => 'info@yourschool.example',
    ],

    'about' => [
        'about_us' => 'Placeholder text describing the school, its history and its trust or management.',
        'inspiration' => 'Placeholder text about the founder or the inspiration behind the school.',
        'admission' => 'Placeholder text describing the admission policy and how students are selected.',
        'mission' => 'Placeholder mission statement.',
        'vision' => 'Placeholder vision statement.',
    ],

    'leadership' => [
        'principal' => [
            'name' => 'Principal Name',
            'title' => 'Principal',
            'photo' => null, // e.g. 'images/principal.jpg'; null shows initials
            'message' => 'Placeholder message from the principal.',
        ],
        'manager' => [
            'name' => 'Manager Name',
            'title' => 'Manager',
            'photo' => null,
            'message' => 'Placeholder message from the manager.',
        ],
    ],

    'admission_steps' => [
        'Collect the admission form from the school office or enquire online.',
        'Submit the completed form with the required documents.',
        'Attend the interaction or test, if applicable.',
        'Receive the admission confirmation.',
    ],

    'facilities' => [
        ['title' => 'Library', 'description' => 'Placeholder description of the library.'],
        ['title' => 'Playground', 'description' => 'Placeholder description of the playground.'],
        ['title' => 'School Radio', 'description' => 'Placeholder description of the school radio.'],
        ['title' => 'Clubs & Houses', 'description' => 'Placeholder description of the clubs and houses.'],
    ],

    'achievements' => [
        ['name' => 'Student Name', 'score' => '95%', 'photo' => null],
        ['name' => 'Student Name', 'score' => '94%', 'photo' => null],
        ['name' => 'Student Name', 'score' => '93%', 'photo' => null],
        ['name' => 'Student Name', 'score' => '92%', 'photo' => null],
    ],

    'events' => [
        ['date' => '2026-03-15', 'title' => 'Placeholder event title', 'description' => 'Placeholder event description.'],
        ['date' => '2026-04-02', 'title' => 'Placeholder notice title', 'description' => 'Placeholder notice description.'],
        ['date' => '2026-05-10', 'title' => 'Placeholder event title', 'description' => 'Placeholder event description.'],
    ],

];
