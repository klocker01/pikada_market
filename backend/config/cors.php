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

    // Only the JSON API needs CORS. (No 'sanctum/csrf-cookie': we use Bearer
    // tokens, not cookie sessions, because frontend and backend live on
    // different domains.)
    'paths' => ['api/*'],

    'allowed_methods' => ['*'],

    // The frontend URL(s) from the FRONTEND_URL env variable, comma-separated,
    // e.g. "https://pikada-market.vercel.app,http://localhost:5173".
    'allowed_origins' => array_map('trim', explode(',', (string) env('FRONTEND_URL', 'http://localhost:5173'))),

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['*'],

    'exposed_headers' => [],

    'max_age' => 0,

    // false = the browser sends no cookies. Login travels in the
    // "Authorization: Bearer <token>" header instead.
    'supports_credentials' => false,

];
