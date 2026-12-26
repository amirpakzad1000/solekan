# StudioBarg Slug — standalone Laravel package

The existing Slug module provides localized slugs, persistence, uniqueness, update history, a queued generation job and optional HTTP integration. It requires Laravel 12 (including the Foundation, queue, events, console and database services it already uses); it does not require the other StudioBarg modules or a theme.

## Install in another Laravel 12 application

Register this module directory as a local Composer path repository (or use a versioned package repository later), then install the package. The package's existing Composer provider discovery registers the services, translations, migrations and console command. No project-specific bootstrap or root classmap is required.

For example, from a **disposable new Laravel application**:

```powershell
composer config repositories.studiobarg-slug path "C:/path/to/Slug"
composer require "studiobarg/slug:@dev"
php artisan migrate
```

In a real application use the project’s normal migration/deployment procedure, after backing up data. Existing migration files and URLs have not been changed in this pilot.

### Optional administrator endpoint

The core works without the slug-check HTTP endpoint. The package defaults to `admin_routes_enabled => false`. In StudioBarg, the host `config/slug.php` explicitly enables the existing `GET admin/slug/check` route, with the original `web`, `auth`, `admin` middleware, route name `admin.slug.check` and rate limiter.

To opt in from a different host, create (or publish and edit) `config/slug.php` and use registered middleware and a non-empty permission list:

```php
return [
    'admin_routes_enabled' => true,
    'admin_middleware' => ['web', 'auth', 'can:manage slugs'],
    'permissions' => ['manage' => ['manage slugs']],
];
```

The host must define the `manage slugs` Gate to represent real administrator authorization. The controller checks native Laravel Gate permissions for users without Spatie permission methods; the existing Spatie permission/role checks remain in place for StudioBarg. Guests, users without authorization and an empty permission list are denied. Never remove authentication/authorization to enable the endpoint. Redirect middleware remains host opt-in and accepts only safe relative redirect targets.

If upgrading the StudioBarg host, preserve/merge any local slug configuration and rebuild configuration and route caches using the deployment procedure. No new migration is needed for this change in an already migrated StudioBarg database.

## Standalone acceptance test (Laragon / PowerShell)

Run from the StudioBarg repository root. This creates a separate temporary Laravel 12 project and uses its own Composer autoloader; the test refuses to run in the full StudioBarg host. Migrations execute on in-memory SQLite, not on the host database. Composer access to public packages and PHP's PDO SQLite extension are required. No Redis, Search Console, User, RolePermission, Seo or Media module is required.

```powershell
$package = Join-Path (Get-Location).Path 'modules/studiobarg/Slug'
$fixture = Join-Path ([System.IO.Path]::GetTempPath()) ('slug-pilot-' + [guid]::NewGuid().ToString())
composer create-project "laravel/laravel:^12.0" $fixture --no-interaction --prefer-dist
if ($LASTEXITCODE -ne 0) { throw 'Fixture creation failed' }
Push-Location $fixture
try {
    composer config repositories.studiobarg-slug path $package
    if ($LASTEXITCODE -ne 0) { throw 'Path repository configuration failed' }
    composer require "studiobarg/slug:@dev" --no-interaction
    if ($LASTEXITCODE -ne 0) { throw 'Slug installation failed' }
    php vendor/bin/phpunit --configuration phpunit.xml "$package/tests/Standalone/SlugStandaloneTest.php"
    if ($LASTEXITCODE -ne 0) { throw 'Standalone test failed' }
} finally {
    Pop-Location
}
```

The test checks Composer provider discovery, published config path, the default disabled administrator route, fresh Slug schema, localized generation, collision handling, history, HTTP 301, rejected external redirect targets, synchronous execution of the queued job, deletion, and explicit admin opt-in with native Gate authorization and fail-closed permissions. The GitHub Actions workflow additionally migrates a fresh disposable MySQL database. Existing StudioBarg integration tests should still be run against a disposable test database (see the architecture audit); a fresh migration run does not establish upgrade parity for an existing populated database.

The host's existing PSR-4/classmap/provider registrations are intentionally retained in this pilot, to avoid a root lockfile or unrelated module migration. Do not mix normal package discovery and manual registration during a later conversion without verifying route/provider parity.
