<?php

declare(strict_types=1);

return [
    'load_migrations' => false,
    'routes' => ['web' => false, 'admin' => false, 'api' => false],
    'legacy_web_routes' => false,
    /*
    |--------------------------------------------------------------------------
    | Authentication Modes & Registration
    |--------------------------------------------------------------------------
    */
    'auth_modes' => [
        'email'      => true,
        'mobile_otp' => false,
        'username'   => true,
    ],

    'registration_enabled' => env('USER_REGISTRATION_ENABLED', true),

    /*
    |--------------------------------------------------------------------------
    | OTP Configuration
    |--------------------------------------------------------------------------
    */
    'otp' => [
        'length'          => (int) env('USER_OTP_LENGTH', 6),
        'expiry'          => (int) env('USER_OTP_EXPIRY', 180),
        'max_attempts'    => (int) env('USER_OTP_MAX_ATTEMPTS', 5),
        'resend_cooldown' => (int) env('USER_OTP_RESEND_COOLDOWN', 60),
    ],

    /*
    |--------------------------------------------------------------------------
    | Password Policy Rules
    |--------------------------------------------------------------------------
    */
    'password' => [
        'min_length'       => 8,
        'require_mixed'    => true,
        'require_numbers'  => true,
        'require_symbols'  => false,
    ],

    /*
    |--------------------------------------------------------------------------
    | Routing, Middleware & Views
    |--------------------------------------------------------------------------
    */
    'redirect_after_login' => env('USER_REDIRECT_AFTER_LOGIN', 'dashboard'),
    'redirects' => [
        'admin_home' => env('USER_ADMIN_HOME', 'dashboard'),
        'user_home'  => env('USER_USER_HOME', 'user.panel.dashboard'),
    ],
    'guard'                => 'web',
    'admin_middleware'     => ['web', 'auth', \Studiobarg\User\Presentation\Http\Middleware\EnsureAdmin::class],
    'admin_layout'         => env('USER_ADMIN_LAYOUT', 'User::standalone.layout'),
    'api_throttle'         => '10,1',

    /*
    |--------------------------------------------------------------------------
    | Authorization / Optional RBAC Mapping
    |--------------------------------------------------------------------------
    */
    'super_admin_role' => 'super admin',
    'admin_roles'      => ['super admin', 'admin'],
    'panel_roles'      => ['super admin', 'super-admin', 'admin', 'content admin', 'editor', 'author', 'seo manager'],
    'panel_permissions' => [
        'access dashboard',
        'view dashboard',
        'manage content',
        'manage articles',
        'manage own post',
        'manage categories',
        'manage tags',
        'manage pages',
        'manage comments',
        'manage portfolios',
        'services',
        'manage services',
        'view services',
        'manage forms',
        'manage settings',
        'manage seo',
        'manage-seo-monitor',
        'view analytics',
        'manage media',
        'upload media',
        'view media',
    ],

    'permissions' => [
        'manage'      => 'manage users',
        'view'        => 'view users',
        'super_admin' => 'super admin',
    ],

    /*
    |--------------------------------------------------------------------------
    | Database Table Names
    |--------------------------------------------------------------------------
    */
    'table_names' => [
        'users'                 => 'users',
        'otp_logs'              => 'otp_logs',
        'password_reset_tokens' => 'password_reset_tokens',
        'sessions'              => 'sessions',
    ],
];
