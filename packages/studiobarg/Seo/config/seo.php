<?php

declare(strict_types=1);

return [
    'locales' => [config('app.locale', 'en')],
    'default_locale' => env('SEO_DEFAULT_LOCALE', config('app.locale', 'en')),
    'locale_prefix' => false,
    'admin_routes_enabled' => false,
    'admin_middleware' => ['web', 'auth'],
    'admin_layout' => env('SEO_ADMIN_LAYOUT'),
    'route_prefix' => 'admin/seo',
    'route_name_prefix' => 'admin.seo.',
    'api_prefix' => 'api/seo',
    'api_enabled' => true,
    'permissions' => ['manage' => ['manage seo', 'manage-seo']],
    'rate_limits' => ['api' => ['max_attempts' => 60, 'decay_seconds' => 60]],
    'contexts' => ['page'],
    'seoables' => [],
    'path_prefixes' => [],
    'translation_sources' => [],
    'legacy_sitemap_translation_contexts' => [],
    'publication_sources' => [],
    'service_data_provider' => null,
    'redirects' => ['allowed_schemes' => ['http', 'https'], 'allow_relative' => true, 'path_map' => []],
    'sidebar' => ['enabled' => false],
    'view_composers' => [],
    'cache' => ['enabled' => (bool) env('SEO_CACHE_ENABLED', true), 'ttl' => (int) env('SEO_CACHE_TTL', 3600)],
    'defaults' => [
        'robots' => 'index,follow', 'twitter_card' => 'summary',
        'og_image' => null, 'site_name' => [], 'title' => [], 'description' => [],
    ],
    'schema' => ['organization' => ['name' => env('APP_NAME', 'Laravel'), 'logo' => null]],
    'sitemap' => [
        'max_urls' => 50000, 'cache_duration' => 3600,
        'auto_regenerate' => ['enabled' => false, 'debounce_seconds' => 60],
    ],
];
