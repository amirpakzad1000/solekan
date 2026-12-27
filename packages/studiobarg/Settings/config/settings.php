<?php

declare(strict_types=1);

return [
    'locales' => [config('app.locale', 'en')],
    'default_locale' => config('app.fallback_locale', 'en'),
    'admin_routes_enabled' => false,
    'admin_view' => 'settings::generic',
    'route_prefix' => 'admin/settings',
    'route_name_prefix' => 'settings.',
    'view_composers' => [],
    'view_bindings' => [],
    'definitions' => [],
    'legacy_service_defaults' => [],
    'option_source' => null,

    'admin_middleware' => ['web', 'auth'],

    'admin_layout' => env('SETTINGS_ADMIN_LAYOUT', null),

    'permissions' => [
        'manage' => ['manage settings', 'manage-settings'],
        'raw_html' => [],
    ],

    /*
    |--------------------------------------------------------------------------
    | Super Admin Roles for Raw HTML / Script Keys
    |--------------------------------------------------------------------------
    | Only users with one of these roles (or config('role-permission.super_admin_role'))
    | are permitted to update keys listed in `raw_html_keys`.
    */
    'super_admin_role' => env('SETTINGS_SUPER_ADMIN_ROLE', 'super admin'),
    'super_admin_roles' => ['super admin', 'super-admin'],

    /*
    |--------------------------------------------------------------------------
    | Raw HTML / Script Allowlist
    |--------------------------------------------------------------------------
    | Settings keys explicitly allowed to store and render raw HTML/scripts
    | (e.g. verification meta tags or analytics snippets). Empty by default.
    */
    'raw_html_keys' => [],

    'groups' => [
        'general' => 'General',
    ],

    'types' => [
        'text' => 'Text',
        'textarea' => 'Textarea',
        'rich_text' => 'Rich text',
        'boolean' => 'Boolean',
        'image' => 'Image',
        'json' => 'JSON',
    ],

    'defaults' => [],

    'uploads' => [
        'disk' => env('SETTINGS_UPLOAD_DISK', 'public'),
        'path' => env('SETTINGS_UPLOAD_PATH', 'settings'),
        'max_size_kb' => (int) env('SETTINGS_UPLOAD_MAX_KB', 5120),
        // SVG, PHP, HTML, and JS are excluded by default to prevent Stored XSS / RCE
        'allowed_mimes' => ['jpg', 'jpeg', 'png', 'webp', 'gif', 'ico'],
        'allowed_mimetypes' => [
            'image/jpeg',
            'image/png',
            'image/webp',
            'image/gif',
            'image/x-icon',
            'image/vnd.microsoft.icon',
        ],
    ],

    'cache' => [
        'enabled' => (bool) env('SETTINGS_CACHE_ENABLED', true),
        'prefix' => env('SETTINGS_CACHE_PREFIX', 'settings'),
        'key' => 'settings.autoload',
        'ttl' => (int) env('SETTINGS_CACHE_TTL', 86400),
    ],

    'rate_limits' => [
        'admin' => [
            'max_attempts' => (int) env('SETTINGS_RATE_LIMIT_MAX_ATTEMPTS', 60),
            'decay_minutes' => (int) env('SETTINGS_RATE_LIMIT_DECAY_MINUTES', 1),
        ],
    ],
];
