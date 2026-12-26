<?php

declare(strict_types=1);

return [
    'locales' => ['fa', 'en'],
    'separator' => '-',
    'max_length' => 250,

    // Optional HTTP integration. Core slug generation/history works without it.
    'admin_routes_enabled' => false,

    /**
     * Middleware applied to admin slug endpoints (e.g. /admin/slug/check).
     * The host must register any custom aliases before enabling these routes.
     */
    'admin_middleware' => ['web', 'auth', 'admin'],

    /**
     * Permission names checked on admin slug endpoints (any match grants access).
     */
    'permissions' => [
        'manage' => ['manage content', 'manage articles', 'manage tags', 'manage slugs'],
    ],

    'rate_limits' => [
        'check' => [
            'max_attempts' => 60,
            'decay_seconds' => 60,
        ],
    ],

    /**
     * Pattern templates per sluggable alias.
     */
    'patterns' => [
        'default'   => '{locale}/{slug}',
        'article'   => '{locale}/articles/{year}/{month}/{slug}',
        'service'   => '/{locale}/services/{slug}',
        'page'      => '{locale}/{slug}',
        'category'  => '{locale}/categories/{slug}',
        'portfolio' => '{locale}/portfolio/{slug}',
        'tag'       => '{locale}/tags/{slug}',
    ],

    /**
     * OCP sluggable registry: alias => pattern or ['pattern' => ..., 'model' => ...].
     */
    'sluggables' => [],

    'queue' => [
        'enabled'    => true,
        'queue_name' => 'slugs',
        'tries'      => 3,
        'backoff'    => 5,
    ],

    'history' => [
        'enabled'         => true,
        'auto_redirect'   => true,
        'redirect_status' => 301,
    ],

    'reserved_slugs' => [
        'admin',
        'api',
        'login',
        'logout',
        'register',
    ],
];
