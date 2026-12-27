<?php

declare(strict_types=1);

return [
    'name' => 'Team',

    'locales' => ['fa', 'en'],
    'default_locale' => 'fa',

    'admin_routes_enabled' => false,
    'admin_middleware' => ['web', 'auth'],
    'front_middleware' => ['web', \Studiobarg\Team\Presentation\Http\Middleware\SetTeamLocale::class],

    'presentation' => [
        'front_layout' => 'team::layouts.standalone',
        'admin_layout' => 'team::layouts.standalone',
        'assets_root' => null,
        'home_route' => null,
        'dashboard_route' => null,
    ],
    'site_name' => [],

    'permissions' => [
        'manage' => ['manage team', 'manage content'],
        'view'   => ['view team', 'manage team', 'manage content'],
        'create' => ['create team', 'manage team', 'manage content'],
        'update' => ['update team', 'manage team', 'manage content'],
        'delete' => ['delete team', 'manage team', 'manage content'],
    ],

    'rate_limits' => [
        'admin' => [
            'max_attempts'  => (int) env('TEAM_ADMIN_RATE_LIMIT', 60),
            'decay_minutes' => 1,
        ],
        'inquiry' => [
            'max_attempts'  => (int) env('TEAM_INQUIRY_RATE_LIMIT', 10),
            'decay_minutes' => 1,
        ],
    ],

    'cache' => [
        'enabled' => (bool) env('TEAM_CACHE_ENABLED', true),
        'ttl'     => (int) env('TEAM_CACHE_TTL', 3600),
        'prefix'  => env('TEAM_CACHE_PREFIX', 'team'),
    ],

    'pagination' => [
        'admin_per_page' => 15,
        'front_per_page' => 12,
    ],

    'homepage_limit' => (int) env('TEAM_HOMEPAGE_LIMIT', 4),

    'allowed_sort_columns' => [
        'sort_order',
        'experience_years',
        'created_at',
        'updated_at',
        'is_featured',
    ],

    'contact_form_slug' => env('TEAM_CONTACT_FORM_SLUG', 'team-inquiry'),

    'default_images' => [
        'breadcrumb'  => null,
        'about_main'  => null,
        'about_side'  => null,
        'portrait'    => null,
        'card'        => null,
    ],
];
