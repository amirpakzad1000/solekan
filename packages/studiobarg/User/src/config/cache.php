<?php

return [
    /*
    |--------------------------------------------------------------------------
    | User Cache Configuration
    |--------------------------------------------------------------------------
    |
    | Configuration for user-related caching.
    |
    */

    'ttl' => env('USER_CACHE_TTL', 3600), // 1 hour

    'tags' => [
        'users',
    ],

    'keys' => [
        'user_by_id' => 'user:id:%s',
        'user_by_email' => 'user:email:%s',
        'user_by_mobile' => 'user:mobile:%s',
    ],
];

