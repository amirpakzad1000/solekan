# Service and Portfolio portability pilot

Source: StudioBarg phase-14 revision fd92a219d1c54c8b46ff96d4b5a8b16ca80543ba. Only reusable application code is copied with the owner's explicit approval. Historical demo seeders, archive files and host-specific tests are omitted.

The core packages are local Composer path packages, not copied into vendor manually. Service needs Common, Eventing, Category, Tag, Media, SEO and Slug; Portfolio needs Common, Eventing, Category, Media, SEO and Slug. Portfolio does not require Service or Article. Its optional service links are enabled by `SOLEKAN_PORTFOLIO_SERVICE_LINKS=true` only after both packages are installed. The original pivot migration identifier is retained but moved into HostMigrations. Article's optional `host_content_links` must stay false until both packages and their tables are installed, and any partial tables from a previously failed migration have been inspected.

## Install on Solekan

From the project directory (after merging the source PR):

```powershell
composer config repositories.service path packages/studiobarg/Service
composer config repositories.portfolio path packages/studiobarg/Portfolio
composer require "studiobarg/service:@dev" "studiobarg/portfolio:@dev"
php artisan config:clear
php artisan solekan:check
php artisan migrate
```

The existing Composer lock is not changed by the source PR; this targeted installation writes the project's own lock. Commit both composer.json and composer.lock together. No migration reset or demo seeds. Do not edit vendor. If private Navigation is requested during installation, use your existing authorized read-only Composer authentication.

After core migrations finish, set `SOLEKAN_PORTFOLIO_SERVICE_LINKS=true` in .env if required, clear config and migrate again. On a database where the Article link migration previously failed, inspect any partial article_service/portfolio tables before enabling it. Never use migrate:fresh to repair them.

Admin and front routes are opt-in. Existing StudioBarg content forms and theme-specific assets are not production-ready on Metronic: enable each route group only after its views and permissions have been integrated. The package pilot tests registration and migration, not appearance or all CRUD screens. Service provides admin/front route flags; Portfolio provides admin/front/API flags. Host-owned middleware defaults to owner-only in Solekan. The actual feature policies must still grant service/portfolio permissions.

The portability CI installs packages separately and together in isolated consumers on SQLite and MySQL. The private Navigation package is omitted solely in the ephemeral test runner; no source or token is copied.
