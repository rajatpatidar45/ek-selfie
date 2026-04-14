<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Cross-Origin Resource Sharing (CORS) Configuration
    |--------------------------------------------------------------------------
    |
    | Here you may configure your settings for cross-origin resource sharing
    | or "CORS". This determines what cross-origin operations may execute
    | in web browsers. You are free to adjust these settings as needed.
    |
    | To learn more: https://developer.mozilla.org/en-US/docs/Web/HTTP/CORS
    |
    */

    'paths' => ['api/*', 'sanctum/csrf-cookie'],

    'allowed_methods' => ['*'],

    // 'allowed_origins' => ['*'],
    'allowed_origins' => [
        'https://dev-selfie-v2.onmymobile.be',
        'https://dev-kiosk-selfie-v2.onmymobile.be', 
        'https://selfie-v2.onmymobile.be',
        'https://kiosk-selfie-v2.onmymobile.be',
        'https://www.dev-selfie-v2.onmymobile.be',
        'https://www.dev-kiosk-selfie-v2.onmymobile.be', 
        'https://www.selfie-v2.onmymobile.be',
        'https://www.kiosk-selfie-v2.onmymobile.be',
        'https://kiosk.selfie-app.be/',
        'https://selfie-app.be/',
    ],
   

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['*'],

    'exposed_headers' => [],

    'max_age' => 0,

    'supports_credentials' => false,

];
