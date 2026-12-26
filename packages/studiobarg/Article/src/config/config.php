<?php

return [
    'name' => 'Blog',

    // Core persistence is opt-in: the consumer must first select the UUID/string
    // identity schema and install the shared package migrations.
    'load_migrations' => false,
    'routes' => ['admin' => false, 'front' => false, 'api' => false],
    'host_content_links' => false,
    'schedule_enabled' => false,
    'sidebar_enabled' => false,

    'cache' => [
        'enabled' => env('ARTICLE_CACHE_ENABLED', true),
        // Seconds
        'ttl' => (int) env('ARTICLE_CACHE_TTL', 3600),
        'limit_buckets' => [3, 5, 10, 20],
        // Related properties on article show (seconds)
        'ttl_related_properties' => (int) env('ARTICLE_CACHE_TTL_RELATED_PROPERTIES', 900),
    ],

    // Advisory editorial thresholds; they do not influence public indexing.
    'content_health' => [
        'review_after_days' => 180,
        'subheading_review_words' => 180,
    ],

    'queues' => [
        'increment_views' => env('ARTICLE_VIEWS_QUEUE', 'default'),
    ],

    // Automation & Webhook authentication (e.g. n8n, headless pipelines)
    'automation_token' => env('ARTICLE_AUTOMATION_TOKEN', null),

    // Rate limiting for API mutations (requests,minutes)
    'api_rate_limit' => env('ARTICLE_API_RATE_LIMIT', '60,1'),
];
