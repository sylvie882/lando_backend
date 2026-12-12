<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Cross-Origin Resource Sharing (CORS) Configuration
    |--------------------------------------------------------------------------
    */

    'paths' => [
        'api/*',
        'sanctum/csrf-cookie',
        'login',
        'logout',
        'register',
        'forgot-password',
        'reset-password',
        'email/*',
        'user',
        'profile',
        'change-password',
        'cart/*',
        'wishlist/*',
        'orders/*',
        'addresses/*',
        'reviews/*',
        'subscriptions/*',
        'support/*',
        'notifications/*',
        'payment/*',
        'banners/*',
        'categories/*',
        'products/*',
        'promotions/*',
        'vendor/*',
        'delivery/*',
        'admin/*',
    ],

    'allowed_methods' => ['*'],

    // ✅ Production origins (exact match)
    'allowed_origins' => [
        'https://hypermarket.co.ke',
        'https://www.hypermarket.co.ke',
        'https://lando-hypermarket.vercel.app',
        'https://api.hypermarket.co.ke',
    ],

    // ✅ Patterns for local development (Flutter web, browser dev, LAN devices)
    // Use patterns — NOT 'allowed_origins' — for wildcard port matching.
    // 'allowed_origins' treats each entry as a literal string, so
    // 'http://localhost:*' will NEVER match 'http://localhost:54321'.
    'allowed_origins_patterns' => [
        '#^http://localhost(:\d+)?$#',            // http://localhost:PORT
        '#^http://127\.0\.0\.1(:\d+)?$#',         // http://127.0.0.1:PORT
        '#^http://192\.168\.\d+\.\d+(:\d+)?$#',   // LAN IPs for real device testing
    ],

    'allowed_headers' => [
        'Authorization',
        'X-Requested-With',
        'Content-Type',
        'X-Token-Auth',
        'X-Guest-Id',
        'Accept',
        'X-CSRF-TOKEN',
        'Origin',
    ],

    'exposed_headers' => [
        'Authorization',
        'X-CSRF-TOKEN',
    ],

    'max_age' => 86400,

    // ✅ Must be true for Sanctum cookie-based auth to work from browsers.
    // For token-based (mobile / Bearer token) this can be false, but true
    // is safe for both and required if you ever use Sanctum sessions.
    'supports_credentials' => true,
];