<?php

declare(strict_types=1);

return [
    'load_migrations' => true,
    'admin_routes_enabled' => (bool) env('SOLEKAN_SERVICE_ADMIN_ROUTES', false),
    'front_routes_enabled' => (bool) env('SOLEKAN_SERVICE_FRONT_ROUTES', false),
    'admin_middleware' => ['web', 'auth', 'verified', 'can:solekan.users'],
    'presentation' => [
        'admin_layout' => 'admin.layouts.app',
        'front_layout' => 'service::layouts.standalone',
        'dashboard_route' => 'admin.dashboard',
        'host_assets' => false,
    ],
];
