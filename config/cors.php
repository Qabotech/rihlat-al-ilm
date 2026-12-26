<?php

/*
| CORS for the SPA and the native WebView wrapper.
|
| - Same-origin (Laravel serves the built SPA from public/) needs no CORS.
| - Vite dev server (localhost:5173) and the WebView origins below do.
| - capacitor://localhost / ionic://localhost / https://localhost are the
|   default origins of Capacitor/Ionic WebViews on iOS/Android.
| Override with CORS_ALLOWED_ORIGINS (comma-separated) in .env.
*/
return [
    'paths' => ['api/*', 'sanctum/csrf-cookie'],

    'allowed_methods' => ['*'],

    'allowed_origins' => array_filter(array_map('trim', explode(',', env(
        'CORS_ALLOWED_ORIGINS',
        'http://localhost:8000,http://127.0.0.1:8000,http://localhost:5173,https://rihlat-al-ilm.com,https://app.rihlat-al-ilm.com,capacitor://localhost,ionic://localhost,https://localhost'
    )))),

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['*'],

    'exposed_headers' => ['Content-Disposition', 'Content-Language'],

    'max_age' => 0,

    // Required for Sanctum cookie auth across origins.
    'supports_credentials' => true,
];
