<?php

return [
    'name' => 'Service',
    'load_migrations' => false,
    'admin_routes_enabled' => false,
    'front_routes_enabled' => false,
    'locales' => ['fa', 'en'],
    'admin_middleware' => ['web', 'auth', 'verified'],
    'front_middleware' => ['web', \Studiobarg\Service\Presentation\Http\Middleware\SetPackageLocale::class],
    'presentation' => [
        'admin_layout' => 'service::layouts.standalone',
        'front_layout' => 'service::layouts.standalone',
        'dashboard_route' => 'admin.dashboard',
        'host_assets' => false,
    ],

    'cache' => [
        'enabled' => env('SERVICE_CACHE_ENABLED', true),
        // Seconds
        'ttl' => (int) env('SERVICE_CACHE_TTL', 3600),
        'limit_buckets' => [3, 5, 10, 20],
        // Related properties on article show (seconds)
        'ttl_related_properties' => (int) env('SERVICE_CACHE_TTL_RELATED_PROPERTIES', 900),
    ],

    'queues' => [
        'increment_views' => env('SERVICE_VIEWS_QUEUE', 'default'),
    ],
];
