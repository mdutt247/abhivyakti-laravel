<?php

return [
    'name' => env('PUBLICATION_NAME', 'अभिव्यक्ति'),
    'tagline' => env('PUBLICATION_TAGLINE', 'The Voice of Soul'),
    'description' => env(
        'PUBLICATION_DESCRIPTION',
        'हिंदी कहानियाँ, कविताएँ, शायरी, व्यंग्य और विचार।'
    ),
    'contact_email' => env('PUBLICATION_CONTACT_EMAIL', 'info@aatmabhivyakti.in'),
    'social' => [
        'facebook' => env('PUBLICATION_FACEBOOK_URL', 'https://www.facebook.com/aatmabhivyakti.in'),
        'twitter' => env('PUBLICATION_TWITTER_URL', 'https://twitter.com/aatmabhivyakti'),
    ],
    'developer' => [
        'name' => env('DEVELOPER_NAME'),
        'url' => env('DEVELOPER_URL'),
    ],
    'import_expectations' => [
        'posts' => 101,
        'users' => 9,
        'comments' => 47,
    ],
];
