# Portable SEO core — Laravel 12

Install from your private Composer registry or a path repository:

```sh
composer require studiobarg/seo:@dev
php artisan vendor:publish --tag=seo-config
php artisan migrate
```

The only required framework dependency is Laravel 12. It does not install
Slug, Media, SeoMonitor, Google credentials, Redis, Dashboard, or content
modules. Laravel's normal configured cache and database stores suffice.
The host's `config/seo.php` preserves StudioBarg's original site name,
locales, route prefixes and optional service adapter. Do not overwrite
that host configuration with the package defaults.

## Host configuration

```php
'locales' => ['en', 'de'],
'default_locale' => 'en',
'locale_prefix' => true,
'contexts' => ['page', 'product'],
'path_prefixes' => ['product' => 'catalog'],
'seoables' => [
    'product' => [
        'model' => App\Models\Product::class,
        'context' => 'product',
        'path_prefix' => 'catalog',
        'param_keys' => ['product'],
        'path_segments' => ['catalog'],
    ],
],
```

Register definitions dynamically via `SeoableResolverInterface::register()`.
Configure actual URL paths or bind `SeoPathResolverInterface` to a custom
implementation. For non-SEO-metadata content, register a
`ContentSeoStateProviderInterface` implementation with
`SitemapContextRegistry`. This is the preferred integration for applications
whose publication and canonical rules are owned by their business modules.
The generic fallback uses active locale-specific metadata; explicitly
configured legacy translation/publication sources are supported for hosts
that have not yet moved to a content provider. Configure publication status
rules before publishing generic metadata for draftable content.

Pass the locale explicitly to `CreateSeoDto` or `SeoMeta`: their historical
constructor default remains 'fa' for compatibility. The admin create form
uses the configured default locale. Metadata lookups prefer the current
locale and may fall back to the configured default for legacy callers.

Render metadata with `<x-seo-meta :entity="$entity" />` or
`@seo($entity)`. A stored explicit canonical is not rewritten. Register
only published/indexable content, and provide truthful schema data.

## Admin and auxiliary tools

Enable `seo.admin_routes_enabled` and authorize `manage seo` via Laravel
Gate or the existing permission package. The built-in layout is functional
without Vite or a host Dashboard; override `seo.admin_layout` optionally.
Change `route_prefix` and `route_name_prefix` together if needed.

Slug, Media, Eventing and SeoMonitor remain optional. SeoMonitor owns Search
Console, audits, crawler and schedules. This phase checks installation
alongside SEO and the disabled Search Console path without any network
credentials; it does not change or certify SeoMonitor's whole admin UI,
Google API integration, or unattended crawler.

## Performance and limits

SEO metadata cache is namespaced and rotated after model saves/deletes.
Transaction reads bypass it, and commits rotate it again. Bulk query
builder writes bypass Eloquent events; explicitly invalidate with
`SeoCacheNamespace::invalidate()` after such writes. Cached entries expire
rather than flushing unrelated application data. Sitemap collections are
not cached because publication/scheduling/content status can change
without SEO metadata writes. The HTTP sitemap index lists locale XML
routes without generating every child on each index request.
`seo:generate-sitemap` generates files once per locale for offline use.

No new database migrations or dependencies are added to the StudioBarg
host. Sitemap URL and file-size limits fail visibly instead of silently
dropping entries; large installations still require partitioned/streamed
sitemaps and load testing. The existing per-context static generation
methods retain storage URLs and require a public storage link.

The standalone workflow installs the package in an otherwise fresh
Laravel 12, tests metadata, language selection, canonical/schema,
sitemaps, cache stores, admin permissions and CRUD, runs package unit and
property tests, checks config and route caching, fresh MySQL migrations,
and optional Slug + SeoMonitor installation. Full StudioBarg feature
tests and browser visual checks are separate release steps.
