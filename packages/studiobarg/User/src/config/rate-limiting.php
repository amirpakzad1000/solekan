<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Rate Limiting Configuration
    |--------------------------------------------------------------------------
    |
    | Configuration for rate limiting user actions.
    |
    */

    'login' => [
        'max_attempts' => env('LOGIN_MAX_ATTEMPTS', 5),
        'decay_seconds' => env('LOGIN_DECAY_SECONDS', 300), // 5 minutes
    ],

    'otp' => [
        'max_attempts' => env('OTP_MAX_ATTEMPTS', 3),
        'decay_seconds' => env('OTP_DECAY_SECONDS', 60), // 1 minute
    ],

    'register' => [
        'max_attempts' => env('REGISTER_MAX_ATTEMPTS', 5),
        'decay_seconds' => env('REGISTER_DECAY_SECONDS', 3600), // 1 hour
    ],
];

