# StudioBarg Team — portable Laravel package

Team requires Laravel 12 and Spatie Media Library (already required by its Eloquent media model). Media Library is not the optional StudioBarg Media module: without the latter, Team can use native Spatie uploads and URLs. Slug, Seo, Form, Article, Eventing and StudioBarg-specific UI integrations remain optional.

## New Laravel application

From a new disposable Laravel 12 project:

```powershell
composer config repositories.studiobarg-team path "C:/path/to/Team"
composer require "studiobarg/team:@dev"
php artisan vendor:publish --tag=medialibrary-migrations
php artisan migrate
```

Publish the Spatie migration only if the host does not already own a compatible media table. Use the host's normal backed-up migration procedure for real existing data; do not republish/replace StudioBarg's existing media migrations. Image uploads/conversions require the appropriate PHP image extensions and a configured public filesystem disk (publish the storage link when serving local storage).

Composer discovers Team's provider automatically. The package supplies bilingual public routes, a small neutral fallback layout and optional default images. The default administrator endpoints are disabled; the public inquiry form is hidden when no functional inquiry adapter is registered. A direct submission while unavailable is rejected, and an adapter failure returns an error rather than a success notice/event.

To enable management in a different host, publish or create `config/team.php`:

```php
return [
    'admin_routes_enabled' => true,
    'admin_middleware' => ['web', 'auth'],
];
```

Define native Laravel Gate permissions such as `manage team` for explicitly authorized administrators, or use the existing supported Spatie permissions. Team's policies remain enforced; do not grant the ability to all users. Web/auth protection is retained even when adding custom middleware. Locale-setting defaults to the package middleware; override it with the host's registered middleware if needed. Override the `team` view namespace using Laravel's normal view publishing, or configure the front/admin layouts and optional default image paths. Only set an asset root if that host actually has the Creovibe Team CSS/video assets. Use the host's display name, with optional per-locale `team.site_name` overrides.

## Existing StudioBarg project

The root `config/team.php` explicitly retains the existing front/admin layout, named routes, registered locale/admin middleware and Creovibe images. No Team migrations, tables, root dependency lockfile or global provider discovery have been changed. Preserve/merge any local customization and rebuild configuration and route caches after deploying:

```powershell
php artisan config:clear
php artisan route:clear
php artisan route:list --name=team
```

The Slug integration now reads the actual persisted, active Slug domain value, including uniqueness suffixes, instead of silently falling back to the display name. Legacy name-derived standalone lookups are retained and streamed in batches rather than loading every member at once; they remain linear in the directory size. Install Slug for durable unique SEO addresses on larger directories. No new Slug schema, URL structure or redirects were introduced. Existing names with genuine stored-slug collisions may now use their correct persisted canonical URL; validate existing host SEO/links before merging.

The inquiry port adds `isAvailable(): bool`. Apps implementing that port must return true only when the integration is configured, and return true from `submit()` only for confirmed submissions. The existing Form adapter is updated; it remains responsible for its established persistence and auto-provisioning behavior.

## Acceptance tests

The GitHub workflow copies Team and (for the second pass) Slug into temporary package directories. It installs Team alone into a new Laravel 12 application, publishes the native Spatie migration, runs the test in SQLite memory, runs a clean MySQL migration with Team alone, then installs Slug and repeats all package tests. No other StudioBarg modules or host database are used. The simulated inquiry adapter tests result handling, not the real Form package.

To run the same standalone test locally from the StudioBarg repository root (requires PHP PDO SQLite, GD/WebP, EXIF and Composer access to public packages):

```powershell
$package = Join-Path (Get-Location).Path 'modules/studiobarg/Team'
$slug = Join-Path (Get-Location).Path 'modules/studiobarg/Slug'
$fixture = Join-Path ([System.IO.Path]::GetTempPath()) ('team-pilot-' + [guid]::NewGuid().ToString())
composer create-project "laravel/laravel:^12.0" $fixture --no-interaction --prefer-dist
if ($LASTEXITCODE -ne 0) { throw 'Fixture creation failed' }
Push-Location $fixture
try {
    composer config repositories.studiobarg-team path $package
    if ($LASTEXITCODE -ne 0) { throw 'Team repository configuration failed' }
    composer require "studiobarg/team:@dev" --no-interaction
    if ($LASTEXITCODE -ne 0) { throw 'Team installation failed' }
    php artisan vendor:publish --tag=medialibrary-migrations --no-interaction
    if ($LASTEXITCODE -ne 0) { throw 'Media migration publishing failed' }
    php vendor/bin/phpunit --configuration phpunit.xml "$package/tests/Standalone/TeamPackageTest.php"
    if ($LASTEXITCODE -ne 0) { throw 'Standalone test failed' }
    composer config repositories.studiobarg-slug path $slug
    if ($LASTEXITCODE -ne 0) { throw 'Slug repository configuration failed' }
    composer require "studiobarg/slug:@dev" --no-interaction
    if ($LASTEXITCODE -ne 0) { throw 'Slug installation failed' }
    $env:TEAM_TEST_WITH_SLUG = '1'
    php vendor/bin/phpunit --configuration phpunit.xml "$package/tests/Standalone/TeamPackageTest.php"
    if ($LASTEXITCODE -ne 0) { throw 'Optional Slug integration test failed' }
} finally {
    Remove-Item Env:TEAM_TEST_WITH_SLUG -ErrorAction SilentlyContinue
    Pop-Location
}
```

Existing full-host integration tests, upgrade parity on populated MySQL/MariaDB, and measured HTTP performance still require separate review. No claims of a quantified speedup are made.
