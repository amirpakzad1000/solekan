# Solekan — Laravel foundation

Laravel 12 / PHP 8.4.1+ (8.x). The public application owns only integration configuration, routes and presentation. Reusable packages are version-pinned Composer path packages under `packages/studiobarg` with the source revision in `source.json`. Composer installs them into ignored `vendor/`; do not edit vendor.

## Development on Laragon

Use a new empty database (e.g. MySQL database `solekan`), or SQLite with a new `database/database.sqlite` file. Copy `.env.example` to `.env` only if it does not exist, configure your database, and generate the app key only if it is missing.

```powershell
composer install
php artisan config:clear
php artisan solekan:check
php artisan migrate
php artisan solekan:admin
php artisan storage:link
```

Stop if the preflight rejects the schema. Never run `migrate:fresh` on existing data. The User package owns the user, reset and session migrations and uses UUIDs. The stock integer user migration/model/factory are intentionally removed. The migration-start guard also rejects incompatible existing integer user/role/permission schemas. The admin command prompts for a password and refuses existing accounts. No previous-project content or default account is seeded. Do not run the upstream demonstration User seeder.

Login: `/login`; generic authenticated area: `/panel/dashboard`. Public registration is disabled. The feature admin/front routes and custom site layouts will be wired separately, as required. Team may expose its own localized standalone routes. No Redis server, mail/SMS service, GSC credential, crawler, or eventing outbox is required. For production use a worker and scheduler only when the corresponding features are intentionally enabled.

## Package inventory

Common, Eventing, User, RolePermission, Media, Slug, Seo, Category, Tag, Article, Settings, Page, Team, Form, Notification, SeoMonitor.

Navigation remains its own independent repository; it is not vendored into this public repository. Its VCS authentication/versioning must be configured separately. No secrets or live data are included. Previous-project Team/Page demo seeders and Team test fixtures are omitted from the public export; upstream tests remain in the source repository. Build real Solekan content separately.

## Verify

```sh
composer check-platform-reqs
php artisan test
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan optimize:clear
```

The PHPUnit defaults use SQLite in memory. For a MySQL test run use a separate disposable database; never point tests at the production or development database.
