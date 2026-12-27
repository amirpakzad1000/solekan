<?php

declare(strict_types=1);

return [
    'load_migrations' => false,
    'admin_routes_enabled' => false,
    'front_routes_enabled' => false,
    'api_routes_enabled' => false,
    'service_links' => false,
    'locales' => ['fa', 'en'],
    'admin_middleware' => ['web', 'auth', 'verified'],
    'front_middleware' => ['web', \Studiobarg\Portfolio\Presentation\Http\Middleware\SetPackageLocale::class],
    'presentation' => [
        'admin_layout' => 'portfolio::layouts.standalone',
        'front_layout' => 'portfolio::layouts.standalone',
        'dashboard_route' => 'admin.dashboard',
    ],
];
