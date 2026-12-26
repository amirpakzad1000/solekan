<?php

declare(strict_types=1);

return [
    /**
     * Supported locales for tag translations.
     */
    'locales' => ['fa', 'en'],

    /**
     * Middleware applied to admin tag CRUD & quick-store routes.
     */
    'load_migrations' => true,
    'admin_routes_enabled' => false,
    'admin_middleware' => ['web', 'auth'],

    /**
     * Optional custom Blade layout for admin tag views.
     * When null, falls back to 'Dashboard::master' if available, else 'layouts.app'.
     */
    'admin_layout' => env('TAG_ADMIN_LAYOUT', null),

    /**
     * Route prefix & naming for standalone admin tag routes.
     */
    'route_prefix' => 'admin',
    'route_name_prefix' => 'admin.',

    /**
     * Permission names checked by TagPolicy (any match grants access).
     */
    'permissions' => [
        'manage' => ['manage tags', 'manage content', 'manage articles'],
    ],

    'rate_limits' => [
        'quick_store' => [
            'max_attempts' => 30,
            'decay_seconds' => 60,
        ],
    ],

    /**
     * OCP taggable registry: alias => model class.
     */
    'taggables' => [],

    'admin_per_page' => 25,
    'max_assignment_tags' => 500,

    /**
     * Optional UI integrations (disabled by default in host projects that expose tags under another menu).
     */
    'sidebar' => [
        'enabled' => (bool) env('TAG_SIDEBAR_ENABLED', false),
    ],

    'dashboard' => [
        'enabled' => (bool) env('TAG_DASHBOARD_ENABLED', false),
    ],

    'cache' => [
        'enabled' => (bool) env('TAG_CACHE_ENABLED', true),
        'ttl' => (int) env('TAG_CACHE_TTL', 3600),
    ],
];
