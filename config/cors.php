<?php

return [
    'paths' => ['api/*'],

    'allowed_methods' => ['*'],

    // Explicit origins only — never '*' on an API that carries auth tokens.
    'allowed_origins' => array_filter(
        explode(',', env('CORS_ALLOWED_ORIGINS', 'http://localhost:5173,http://localhost:3000'))
    ),

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['*'],

    'exposed_headers' => [],

    'max_age' => 3600,

    // We use bearer tokens, not cookies — so no credentials needed.
    'supports_credentials' => false,
];
