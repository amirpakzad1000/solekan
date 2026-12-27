<?php

declare(strict_types=1);

return [
    'load_migrations' => false,
    'admin_routes_enabled' => false,
    'host_integrations' => false,
    'cache' => [
        'ttl_seconds' => (int) env('PAGE_CACHE_TTL_SECONDS', 3600),
    ],
];
