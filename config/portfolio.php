<?php

declare(strict_types=1);

return [
    'load_migrations' => true,
    'admin_routes_enabled' => (bool) env('SOLEKAN_PORTFOLIO_ADMIN_ROUTES', false),
    'front_routes_enabled' => (bool) env('SOLEKAN_PORTFOLIO_FRONT_ROUTES', false),
    'api_routes_enabled' => false,
    'service_links' => (bool) env('SOLEKAN_PORTFOLIO_SERVICE_LINKS', false),
    'admin_middleware' => ['web', 'auth', 'verified', 'can:solekan.users'],
    'presentation' => [
        'admin_layout' => 'admin.layouts.app',
        'front_layout' => 'portfolio::layouts.standalone',
        'dashboard_route' => 'admin.dashboard',
    ],
];
