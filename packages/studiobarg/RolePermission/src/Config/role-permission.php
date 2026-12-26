<?php

declare(strict_types=1);

return [
    'load_migrations' => false,
    'routes_enabled' => false,
    'use_uuid_models' => false,
    /*
    |--------------------------------------------------------------------------
    | Admin Route Middleware & Layout
    |--------------------------------------------------------------------------
    */
    'admin_middleware' => ['web', 'auth'],
    'admin_layout'     => env('ROLE_PERMISSION_ADMIN_LAYOUT', 'RolePermissions::standalone-layout'),

    /*
    |--------------------------------------------------------------------------
    | Default Guard & Super Admin Bypass
    |--------------------------------------------------------------------------
    */
    'guard_name' => 'web',

    'super_admin_role'       => 'super admin',
    'super_admin_permission' => 'super admin',
    'super_admin_bypass'     => false,

    /*
    |--------------------------------------------------------------------------
    | Protected System Roles & Management Permission
    |--------------------------------------------------------------------------
    | Roles listed here cannot be renamed, edited, or deleted via HTTP/UI.
    */
    'protected_roles' => [
        'super admin',
    ],

    'permissions_manage_permission' => 'manage role_permissions',

    /*
    |--------------------------------------------------------------------------
    | Core Default Permissions & Roles (OCP-Extensible)
    |--------------------------------------------------------------------------
    | Host applications and feature modules register additional permissions
    | via PermissionRegistryInterface or via 'permissions' below.
    */
    'default_permissions' => [
        'super admin'             => 'security',
        'manage role_permissions' => 'security',
    ],

    'permissions' => [],

    'default_roles' => \Studiobarg\RolePermission\Domain\Entities\Role::getRoleDefinitions(),

    /*
    |--------------------------------------------------------------------------
    | UI Permission Groups Metadata
    |--------------------------------------------------------------------------
    */
    'groups' => [
        'security' => ['title' => 'امنیت و دسترسی‌های کلیدی', 'icon' => 'dw-shield'],
        'users'    => ['title' => 'مدیریت کاربران و دسترسی‌ها', 'icon' => 'dw-user1'],
        'content'  => ['title' => 'مدیریت محتوا، مقالات و پست‌ها', 'icon' => 'dw-file'],
        'media'    => ['title' => 'مدیریت رسانه و گالری', 'icon' => 'bi bi-images'],
        'services' => ['title' => 'خدمات و فرم‌ها', 'icon' => 'dw-settings2'],
        'forms'    => ['title' => 'مدیریت فرم‌ها', 'icon' => 'dw-file-text'],
        'seo'      => ['title' => 'سئو و گزارشات آماری', 'icon' => 'dw-analytics-21'],
        'general'  => ['title' => 'عمومی و سایر امکانات', 'icon' => 'dw-folder'],
    ],

    /*
    |--------------------------------------------------------------------------
    | Cache Settings (Driver-safe; no unguarded Cache::tags)
    |--------------------------------------------------------------------------
    */
    'cache' => [
        'ttl' => 3600,
    ],
];
