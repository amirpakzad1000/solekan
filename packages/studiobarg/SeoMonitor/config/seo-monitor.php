<?php

declare(strict_types=1);

return [
    'load_migrations' => false,
    'admin_routes_enabled' => false,
    'admin_middleware' => ['web', 'auth'],
    'schedule_enabled' => (bool) env('SEO_MONITOR_SCHEDULE_ENABLED', false),

    // Explicit, host-owned public route names; no arbitrary URL crawling.
    'crawler_routes' => [
        'locale_prefix' => false,
        'locales' => ['fa', 'en'],
        'public' => [],
        'entry' => [],
    ],

    'admin_layout' => env('SEO_MONITOR_ADMIN_LAYOUT', null),

    'route_prefix' => env('SEO_MONITOR_ROUTE_PREFIX', 'admin'),

    'route_name_prefix' => env('SEO_MONITOR_ROUTE_NAME_PREFIX', 'admin.'),

    'permissions' => [
        'manage' => ['manage-seo-monitor', 'manage seo', 'manage_seo'],
    ],

    'super_admin_roles' => ['super admin', 'super-admin'],

    'queue' => env('SEO_MONITOR_QUEUE', 'default'),

    'canonical_drift_threshold_percent' => (float) env('SEO_MONITOR_CANONICAL_DRIFT_THRESHOLD', 30.0),

    'scan_sample_size' => env('SEO_MONITOR_SCAN_SAMPLE_SIZE', 500),

    'scan_schedule' => env('SEO_MONITOR_SCAN_SCHEDULE', 'daily'),

    'scan_schedule_time' => env('SEO_MONITOR_SCAN_SCHEDULE_TIME', '03:00'),

    // Optional read-only Google Search Console integration.
    'search_console' => [
        'enabled' => (bool) env('SEO_MONITOR_GSC_ENABLED', false),
        'property' => env('SEO_MONITOR_GSC_PROPERTY', ''),
        'credentials_path' => env('SEO_MONITOR_GSC_CREDENTIALS'),
        'sync_days' => (int) env('SEO_MONITOR_GSC_SYNC_DAYS', 3),
        'row_limit' => (int) env('SEO_MONITOR_GSC_ROW_LIMIT', 5000),
        'schedule_time' => env('SEO_MONITOR_GSC_SCHEDULE_TIME', '04:20'),
        'inspection' => [
            'enabled' => (bool) env('SEO_MONITOR_GSC_INSPECTION_ENABLED', false),
            'scheduled' => (bool) env('SEO_MONITOR_GSC_INSPECTION_SCHEDULED', false),
            'daily_limit' => (int) env('SEO_MONITOR_GSC_INSPECTION_DAILY_LIMIT', 50),
            'batch_size' => (int) env('SEO_MONITOR_GSC_INSPECTION_BATCH_SIZE', 20),
            'recheck_days' => (int) env('SEO_MONITOR_GSC_INSPECTION_RECHECK_DAYS', 7),
            'schedule_time' => env('SEO_MONITOR_GSC_INSPECTION_SCHEDULE_TIME', '05:20'),
        ],
    ],

    'actions' => [
        'enabled' => (bool) env('SEO_MONITOR_ACTIONS_ENABLED', true),
        'scheduled' => (bool) env('SEO_MONITOR_ACTIONS_SCHEDULED', false),
        'article_sample_size' => (int) env('SEO_MONITOR_ACTIONS_ARTICLE_SAMPLE_SIZE', 100),
        'schedule_time' => env('SEO_MONITOR_ACTIONS_SCHEDULE_TIME', '06:20'),
    ],

    // Bounded stored-content report; no HTTP crawler.
    'internal_links' => [
        'enabled' => (bool) env('SEO_MONITOR_INTERNAL_LINKS_ENABLED', true),
        'sample_size' => (int) env('SEO_MONITOR_INTERNAL_LINKS_SAMPLE_SIZE', 75),
        'scheduled' => (bool) env('SEO_MONITOR_INTERNAL_LINKS_SCHEDULED', false),
        'schedule_time' => env('SEO_MONITOR_INTERNAL_LINKS_SCHEDULE_TIME', '06:00'),
    ],

    // Owner-operated HTTP audit. Opt in separately, especially for localhost.
    'crawler' => [
        'enabled' => (bool) env('SEO_MONITOR_CRAWLER_ENABLED', false),
        'allow_loopback' => (bool) env('SEO_MONITOR_CRAWLER_ALLOW_LOOPBACK', false),
        'request_limit' => (int) env('SEO_MONITOR_CRAWLER_REQUEST_LIMIT', 60),
        'max_seconds' => (int) env('SEO_MONITOR_CRAWLER_MAX_SECONDS', 120),
        'delay_ms' => (int) env('SEO_MONITOR_CRAWLER_DELAY_MS', 200),
        'scheduled' => (bool) env('SEO_MONITOR_CRAWLER_SCHEDULED', false),
        'schedule_time' => env('SEO_MONITOR_CRAWLER_SCHEDULE_TIME', '06:10'),
        'history' => [
            'enabled' => (bool) env('SEO_MONITOR_CRAWLER_HISTORY_ENABLED', true),
            'retention' => (int) env('SEO_MONITOR_CRAWLER_HISTORY_RETENTION', 30),
        ],
    ],

    'sources' => [
        // Host modules register sources dynamically via SeoMonitorSourceRegistryInterface.
        // Optional static fallback entries can also be defined here.
    ],

    'cache' => [
        'enabled' => (bool) env('SEO_MONITOR_CACHE_ENABLED', true),
        'prefix' => env('SEO_MONITOR_CACHE_PREFIX', 'seo_monitor'),
        'last_scan_key' => 'last_scan',
        'ttl' => (int) env('SEO_MONITOR_CACHE_TTL', 3600),
    ],

    'rate_limits' => [
        'admin' => [
            'max_attempts' => (int) env('SEO_MONITOR_RATE_LIMIT_MAX_ATTEMPTS', 60),
            'decay_minutes' => (int) env('SEO_MONITOR_RATE_LIMIT_DECAY_MINUTES', 1),
        ],
    ],

    'crawl_security' => [
        'allowed_schemes' => ['http', 'https'],
        'block_private_ips' => true,
        'timeout_seconds' => (int) env('SEO_MONITOR_HTTP_TIMEOUT', 5),
        'connect_timeout_seconds' => (int) env('SEO_MONITOR_HTTP_CONNECT_TIMEOUT', 3),
    ],

    'sidebar' => [
        'enabled' => (bool) env('SEO_MONITOR_SIDEBAR_ENABLED', true),
    ],
];
