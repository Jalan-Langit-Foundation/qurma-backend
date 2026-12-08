<?php

return [
    'paths' => ['api/*'],

    'allowed_methods' => ['*'],

    // Isi lewat .env, pisahkan dengan koma. Contoh:
    // CORS_ALLOWED_ORIGINS=https://qurma.jalanlangitfoundation.id,http://localhost:3000
    'allowed_origins' => array_values(array_filter(array_map('trim', explode(
        ',',
        (string) env('CORS_ALLOWED_ORIGINS', 'https://qurma.jalanlangitfoundation.id')
    )))),

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['*'],

    'exposed_headers' => [],

    'max_age' => 0,

    // Memakai token Bearer, bukan cookie
    'supports_credentials' => false,
];