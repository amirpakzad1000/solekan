# Settings — Laravel 12

Install with Composer from a path or a private package repository, then migrate:

```bash
composer require studiobarg/settings:@dev
php artisan vendor:publish --tag=settings-config
php artisan migrate
php artisan settings:install-defaults
```

The package is discovered automatically. It does not need StudioBarg, MySQL-specific
SQL, RolePermission, Dashboard, Common, Media, Eventing, Redis, or a frontend theme.
Laravel's configured cache/filesystem and native Gate are sufficient.

## Host configuration

- Define groups, locales, default locale, optional field metadata and initial
  `definitions` in `config/settings.php`. Each definition contains `key`,
  `group`, `type`, `is_translatable`, and `payload`; optionally set
  `autoload` (defaults to true). The install command adds missing records only.
- Public read: `setting('brand.name', 'Default', 'en')`.
  Exact keys take priority over legacy `group.key` aliases.
- Use the existing application use cases and repository/cache contracts for writes.
  `StoreSetting` supports typed localized data and persists the existing autoload flag.
- Admin routes are disabled by default. Enable `admin_routes_enabled` and set
  `route_prefix` / `route_name_prefix` if needed. Grant native Gate ability
  `manage settings` to permitted users (or configure `permissions.manage`).
  Web/auth middleware is mandatory. Raw HTML is disabled unless a key is explicitly
  allowlisted and the user has a configured raw HTML ability or super-admin role.
  Never store secrets, passwords or API tokens as public settings.
- The generic admin view supports text, textarea, rich text, Boolean, JSON and
  image fields without a theme or JavaScript/CDN dependency. Set `admin_layout`
  or `admin_view` for the host's UI. Legacy StudioBarg views and homepage DTO
  remain as compatibility surfaces, not mandatory dependencies.
- View composers are opt-in. Prefer exact view names or narrow namespace patterns.
  `view_bindings` maps a group and field to a pair of setting key and default.
  StudioBarg retains its legacy wildcard mapping to avoid breaking older views;
  it shares the request cache and skips Settings views.

## Cache behavior

Reads are lazy. One shared raw autoload snapshot is reused across locales and one
request/job; non-autoload settings are fetched when requested. Missing keys are
memoized only for the current scope; caller defaults are never persisted.
Cache keys are namespaced by a generation with TTL on snapshots. Updates rotate
the generation without scanning the table. Model save/delete events invalidate
it, including an after-commit refresh. Bulk SQL updates bypass Eloquent events;
call `SettingCacheInterface::refresh()` after the transaction commits.
Shared cache is bypassed inside transactions and when disabled. Cache backend
outages fall back to the database; the public helper supplies its default if
the database is unavailable. After a cache outage during writes, clear the Settings
cache generation (or use the host cache clear operation) when the store recovers;
otherwise old snapshots may remain until their TTL. Restart long-running workers after deploying.
Use a distinct cache prefix for separate applications sharing a cache backend.

## Storage

Image uploads use Laravel Storage, validate file size, detected MIME and extension,
and store generated file names. URLs for managed files are resolved against the
configured disk. An update uploads the replacement before saving the database;
old files are removed only after commit. If a surrounding transaction is rolled
back later, its newly uploaded file may need orphan cleanup (database and
filesystem are not a single atomic transaction). Legacy Spatie media records
are optionally resolved/cleaned up by the compatibility adapter.
For custom media backends bind `SettingsMediaPortInterface`.

## Upgrade an existing project

The additive migration adds `autoload` defaulting to true for existing settings.
Run it before using the new package. No existing settings are deleted or rewritten.
The historical service defaults migration uses host configuration only; the
StudioBarg defaults are in the host's `config/settings_definitions.php`.
Use `settings:install-defaults` only if you want to create missing host defaults.
The historical data migration intentionally does not delete user-edited settings
on rollback. Keep the existing host config and legacy route names during upgrade.

The standalone GitHub Actions workflow installs only this package in a clean Laravel 12
application, runs its regression tests, then checks MySQL migrations and Laravel
configuration, route and view compilation.
