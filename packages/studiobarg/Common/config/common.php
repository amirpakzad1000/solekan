<?php

declare(strict_types=1);

return [
    /*
    |--------------------------------------------------------------------------
    | Localization Settings
    |--------------------------------------------------------------------------
    |
    | Define the locales supported by the application, which locales use
    | right-to-left (RTL) script, and the fallback default locale.
    |
    */
    'locales' => [
        'supported' => ['fa', 'en'],
        'rtl' => ['fa', 'ar'],
        'default' => env('APP_LOCALE', 'fa'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Sidebar Navigation Settings
    |--------------------------------------------------------------------------
    |
    | Roles and permissions that grant automatic super-administrator bypass
    | across all dynamic sidebar menu items.
    | Note: Generic 'admin' is intentionally excluded by default so limited
    | administrators respect granular permissions.
    |
    */
    'sidebar' => [
        'super_admin_roles' => [
            'super-admin',
            'super admin',
        ],
        'super_admin_permissions' => [
            'super admin',
            'Super-Admin',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Notification Settings
    |--------------------------------------------------------------------------
    |
    | Whether to register Common's basic notification routes (e.g. markAllAsRead).
    | When false or handled by a dedicated Notification module, routes are skipped.
    |
    */
    'notifications' => [
        'register_routes' => false,
    ],
];
