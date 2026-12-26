<?php

declare(strict_types=1);

return [
    /**
     * Supported locales for category translations.
     */
    'locales' => ['fa', 'en'],

    /**
     * Default locale used for slug change-tracking and fallbacks.
     */
    'default_locale' => env('CATEGORY_DEFAULT_LOCALE', 'fa'),

    /**
     * Default context key when none is specified in admin requests.
     */
    'default_context' => env('CATEGORY_DEFAULT_CONTEXT', 'blog'),

    /**
     * Pre-registered category contexts (lowercase key => label).
     * Host modules should register their own contexts via CategoryContextRegistryInterface.
     */
    'contexts' => [
        'blog' => 'بلاگ',
        'landing' => 'لندینگ',
    ],

    /**
     * Middleware applied to admin category CRUD routes.
     */
    'admin_routes_enabled' => false,
    'admin_middleware' => ['web', 'auth'],

    /**
     * Optional custom Blade layout for admin category views.
     * Defaults to a package-owned standalone layout.
     */
    'admin_layout' => env('CATEGORY_ADMIN_LAYOUT', 'Category::layouts.standalone'),

    /**
     * Route prefix & naming for admin category routes.
     */
    'route_prefix' => 'admin/category',
    'route_name_prefix' => 'admin.category.',

    /**
     * Permission names checked by CategoryPolicy (any match grants access).
     */
    'permissions' => [
        'manage' => ['manage categories', 'manage-categories', 'manage content'],
    ],

    /**
     * Rate limiting for admin category endpoints.
     */
    'rate_limits' => [
        'admin' => [
            'max_attempts' => (int) env('CATEGORY_ADMIN_RATE_LIMIT', 60),
            'decay_seconds' => 60,
        ],
    ],

    /**
     * Sidebar menu integration.
     */
    'sidebar' => [
        'enabled' => (bool) env('CATEGORY_SIDEBAR_ENABLED', true),
        'order' => 30,
    ],

    /**
     * Optional dashboard metrics integration.
     */
    'dashboard' => [
        'enabled' => (bool) env('CATEGORY_DASHBOARD_ENABLED', false),
    ],

    // Host-owned reference sources (table => foreign-key column). No feature package required.
    'usage_sources' => [],
    'query_max_limit' => 500,

    /**
     * Driver-safe caching configuration.
     */
    'cache' => [
        'enabled' => (bool) env('CATEGORY_CACHE_ENABLED', true),
        'ttl' => (int) env('CATEGORY_CACHE_TTL', 3600),
        'prefix' => env('CATEGORY_CACHE_PREFIX', 'category'),
    ],

    /**
     * Tree depth safeguards.
     */
    'tree' => [
        'max_depth' => (int) env('CATEGORY_TREE_MAX_DEPTH', 10),
    ],
];
