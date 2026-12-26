<?php

declare(strict_types=1);

return [
    'driver' => env('EVENTING_DRIVER', 'sync'),
    'dispatch_immediately' => (bool) env('EVENTING_DISPATCH_IMMEDIATELY', false),
    /*
    |--------------------------------------------------------------------------
    | Outbox Processing
    |--------------------------------------------------------------------------
    */

    'max_attempts' => (int) env('EVENTING_MAX_ATTEMPTS', 5),

    'batch_size' => (int) env('EVENTING_BATCH_SIZE', 50),

    /*
    | Seconds before a record stuck in "processing" is released back to "failed".
    */
    'stuck_threshold_seconds' => (int) env('EVENTING_STUCK_THRESHOLD', 60),

    /*
    |--------------------------------------------------------------------------
    | Backoff delays in seconds, indexed by attempt number (0-based).
    | After the last defined entry the final value is used.
    |--------------------------------------------------------------------------
    */
    'backoff' => [
        0 => 5,
        1 => 15,
        2 => 30,
        3 => 60,
        4 => 120,
    ],

    /*
    |--------------------------------------------------------------------------
    | Scheduler
    |--------------------------------------------------------------------------
    */
    'schedule_enabled'        => (bool) env('EVENTING_SCHEDULE_ENABLED', false),
    'schedule_frequency'      => env('EVENTING_SCHEDULE_FREQUENCY', 'everyMinute'),
];
