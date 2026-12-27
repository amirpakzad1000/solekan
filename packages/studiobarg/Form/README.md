# Form — Laravel 12

Dynamic forms and submission management in a reusable Laravel package. Requires
Laravel 12 and PHP 8.2+, not any sibling StudioBarg module.

## Install in another project

Register the package in your Composer path/private repository, then:

```bash
composer require studiobarg/form:@dev
php artisan vendor:publish --tag=form-config
php artisan vendor:publish --tag=form-assets
php artisan migrate
```

Set `admin_routes_enabled` and `public_routes_enabled` to true in
`config/form.php` if you want the package's own routes. Both are off by default
so existing host routes are never silently overridden. The default names are
`admin.forms.*`, `forms.show`, and `forms.submit`; the public route is
`/{locale}/forms/{slug}`. Set `locales`, `base_locale`, and optionally
`admin_prefix`. The unlocalized redirect/post routes are separately opt-in via
`legacy_routes_enabled`. Route groups use Laravel web/CSRF middleware; admin
routes always additionally require authentication.

Grant access using a native Laravel Gate ability, e.g.:

```php
Gate::define('manage forms', fn (User $user) => /* your authorization rule */);
```

The existing optional RolePermission integration is also supported. No user
foreign key is required; anonymous submissions work, and authenticated IDs
use the host's configured auth guard.

Create a form and fields under /admin/forms, then embed it or link to its public
route. For example, with the Eloquent form `$form`:

```blade
<x-form::form :form="$form" />
```

Dynamic field behavior is in the published module JS (no Vite or frontend build
required). Existing package views are retained. The standalone fallback admin
layout uses Bootstrap 4 and jQuery CDN assets for the existing field editor;
the public fallback uses Bootstrap 5. Supply `admin_layout` and `front_layout`
to use your own layouts/assets. Layouts must render the `scripts` stack. The
StudioBarg host opts into its original layouts and already-published
`public/form/js/dynamic-form.js`. Republish `form-assets` after package asset
updates; the canonical source is the package's Resources/assets directory.

## Submissions and integrations

- Native Laravel Mail and Laravel events work without Notification or Eventing.
  Set FORM_ADMIN_EMAIL explicitly; the portable package has no recipient by default.
  `form.notifications.enabled=false` disables the package's mail adapters.
- Notification, Eventing, RolePermission, Common, and Dashboard are optional
  compatibility integrations; a host may bind the package's own ports.
- A host can bind `FormSubmissionContextResolverInterface` to resolve IDs from
  a service/plan or other workflow. Without that binding, an incoming
  `_submission_context` is rejected. Submitted display text/prices are never
  trusted; the host resolver constructs the stored context.
- Honeypot, rate limit, option whitelist, conditional field validation and
  payload size limits remain server-side. Invalid attempts count toward the
  application limiter. CAPTCHA is disabled by default; when enabled, verification
  fails closed unless a usable adapter is configured. A host must render its
  CAPTCHA widget/token input (the package does not add a vendor-specific widget).
- Uploads default to private Laravel local storage with generated ULID names,
  MIME/extension/size checks; image fields accept only raster images. Failed
  processing/persistence removes newly written files. Do not mount that storage
  publicly. Deletion of historic submission attachments and retention schedules
  remain separate lifecycle tasks, as the existing JSON does not retain
  per-attachment ownership/disk metadata.
- Do not use this lead/contact form builder to collect passwords or authentication
  secrets. The password type is no longer offered for new fields and values from
  existing password fields are not persisted on new submissions. Remove legacy
  password fields if present; earlier stored values are not automatically erased.
- Keep the existing Laravel session/CSRF middleware and trusted proxy configuration.

## Locale, cache and performance

Main form/field columns represent `base_locale`; translation records support
configured locales with a fallback. The existing admin translation inputs are
the legacy English overrides (other translations can be managed through the
translation models/host UI). The cache stores one eager-loaded structure
regardless of locale; the display and validation resolve the requested locale.
No schema existence checks are made per field. Cache works with file, array,
database, and Redis-compatible Laravel stores without relying on cache tags.
Writes rotate a generation; aliases, renamed forms, field/translation updates,
and deactivation no longer leave stale lookup keys. Old snapshots expire by TTL.
Queries inside transactions or when caching is disabled bypass the cache.
Model events handle ordinary writes; bulk SQL operations must call
`FormCacheRepositoryInterface::flush()` after commit. If the cache store is
unavailable during writes, refresh that generation upon recovery. Configure a
distinct cache prefix when sharing a store across separate applications.

## Existing StudioBarg installation

The host config preserves the existing locale-prefixed URLs, admin route names,
theme views, email defaults and optional Service resolver. Existing form IDs,
submissions, translations and database tables are unchanged. No new migration
is necessary for this refactor. The legacy example seeder is explicit, not run
during install. Do not run `migrate:fresh` on an existing site.

CI installs only Form in a clean Laravel 12 app, runs the standalone and existing
unit tests, checks MySQL migrations, publishes assets and compiles Laravel caches.
