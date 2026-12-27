# Solekan — User admin presentation (Metronic 8 Demo 9)

Solekan owns its Blade views and connects to the locally licensed Metronic theme. The supplied dist archive contains HTML reference pages for Demo 9, not the required CSS/JS bundles. No proprietary theme source, font, image or bundle is added to the public Git repository. Obtain and use the assets from your own licensed distribution.

## Local assets (Laragon)

Place the complete Metronic Demo 9 **assets folder contents** under `C:\laragon\www\solekan\public\backend\assets` (not `assets/assets`). Preserve the relative paths for any fonts, media and plugin dependencies. Verify these files in PowerShell from the project root:

```powershell
@(
  'plugins/global/plugins.bundle.css',
  'css/style.bundle.css',
  'plugins/global/plugins.bundle.js',
  'js/scripts.bundle.js',
  'plugins/global/plugins.bundle.rtl.css',
  'css/style.bundle.rtl.css'
) | ForEach-Object { "{0}: {1}" -f $_, (Test-Path "public/backend/assets/$_") }
```

The first two are the standard CSS pair; the last two are the matching RTL CSS pair. If both RTL stylesheets exist, they are preferred. If either is missing, the complete standard CSS pair is used (the layout remains Persian but full RTL positioning cannot be guaranteed). The two global JS bundles are required for menus and mobile drawer behavior and load in the documented order. Use the Demo 9 distribution's built files. The delivered HTML references do not include dark-mode RTL bundles, so the previous theme's dark switch is not carried forward. No external CDN or Mazer build is needed. To use another *relative public* root, set `SOLEKAN_ADMIN_ASSETS=backend/assets` in .env. Remove the old MAZER-specific setting if present.

## Initialize

If already on the previous User integration, only clear the view/config/route caches. For first-time User integration, also install dependencies and initialize the schema/role using non-destructive commands:

```powershell
composer install
php artisan config:clear
php artisan route:clear
php artisan view:clear
php artisan solekan:check
php artisan migrate
php artisan db:seed
php artisan route:list --path=admin
```

The seeder only creates the missing regular `user` role; it never creates an account or resets permissions. If an owner does not yet exist, run `php artisan solekan:admin`. Do not execute the old package demo seeder.

Routes: `/login`, `/forgot-password`, `/admin/dashboard`, `/admin/users`, `/admin/users/create`, `/admin/users/{uuid}/edit`, `/admin/users/profile`. The original User handlers, validation, authorization, pagination and persistence remain unchanged from the User integration. Public registration remains disabled. Real password reset delivery requires a configured mailer.

## Design and test scope

- Host-owned layout, components and overrides in `resources/views/vendor/User` (uppercase U). The package and vendor code are not modified.
- Host routes reuse package handlers; the defective unused package routes remain disabled. The self-profile adapter and existing Super Admin guard remain unchanged.
- The menu uses Common's registry; no demo stats, sample users, placeholder links, fake filters or sample table/auth JS. The Laravel form submit and pagination remain authoritative.
- Only the essential global bundles load. Commercial template assets stay local. Do not publish the originals to a public repo unless your license expressly allows it.
- Tests cover server-rendered pages, original user behavior, local asset selection, RTL pair preference and script order. The actual assets are absent from the attached HTML archive; browser-level appearance and mobile behavior require local verification with the user's real bundles.
- Navigation remains private. The public CI workflow removes it only in an ephemeral runner if the `SOLEKAN_COMPOSER_AUTH` repository secret is absent; the committed manifest and lock remain untouched.
