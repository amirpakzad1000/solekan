# Solekan — User admin presentation (Mazer 2.3.1)
 
Solekan owns all theme markup in its Laravel Blade views. Mazer is MIT-licensed; see [the license](mazer-license.txt). No upstream package or template assets have been modified and nothing is edited in Composer's vendor folder.

## Local assets (Laragon on Windows)
 
The supplied Mazer ZIP contains **source** templates, SCSS and ES modules. A path such as `public/backend/assets/js/mazer.js` is source, not a standalone browser bundle. Do not reference the raw ES module or SCSS directly from Blade. If you already have the built files, skip building.

Extract the user's Mazer source ZIP into a separate directory (for example `C:\laragon\www\mazer-main`, not inside Laravel). From that source directory run PowerShell:
 
```powershell
npx yarn@1.22.22 install --frozen-lockfile
npm run build
npx rtlcss dist/assets/compiled/css/app.css dist/assets/compiled/css/app.rtl.css
npx rtlcss dist/assets/compiled/css/app-dark.css dist/assets/compiled/css/app-dark.rtl.css
npx rtlcss dist/assets/compiled/css/auth.css dist/assets/compiled/css/auth.rtl.css
New-Item -ItemType Directory -Force C:\laragon\www\solekan\public\backend\assets
Copy-Item -Path dist\assets\* -Destination C:\laragon\www\solekan\public\backend\assets -Recurse -Force
```
 
Use the exact build from your supplied source. The Vite configuration in the ZIP writes the compiled CSS and JS into `dist/assets/compiled`, including relative font/image dependencies. Keep the whole assets tree intact. Expected paths:

- `public/backend/assets/compiled/css/app.rtl.css`
- `public/backend/assets/compiled/css/app-dark.rtl.css`
- `public/backend/assets/compiled/css/auth.rtl.css`
- `public/backend/assets/compiled/js/app.js`
- `public/backend/assets/static/js/initTheme.js` and other original static/extensions assets

If RTL files are unavailable, the layouts can load the standard compiled CSS, but correct RTL positioning requires the RTL build. Configure a different **relative public asset root** with `SOLEKAN_MAZER_ASSETS` if necessary. No CDN is required.

## Initialize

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

The seeder only creates the missing regular `user` role; it never creates an account or resets permissions. If an owner does not yet exist, run `php artisan solekan:admin`. Do not execute the old package demo seeder. Existing users and database data remain unchanged.

Routes: `/login`, `/forgot-password`, `/admin/dashboard`, `/admin/users`, `/admin/users/create`, `/admin/users/{uuid}/edit`, `/admin/users/profile`. Login/register/reset/verification POSTs keep the package's original handlers. Public registration remains disabled. Real password reset delivery requires a configured mailer.

## Design choices

- Host composition in `routes/admin.php` reuses package handlers and policy checks; the package's broad admin route flag stays false because its resource includes an unimplemented show action and its obsolete profile-write action calls a nonexistent repository method. The latter is replaced by a small, whitelist-based self-profile adapter.
- The admin dashboard and profile require active, authenticated, verified admin access. Initially only the actual `super admin` role may manage users. No self-demotion via administrative CRUD; self-profile and password have separate actions. More granular RBAC will be wired in the RolePermission phase.
- For existing accounts, self-service email changes are kept disabled pending a dedicated verified-email change workflow. A real user list and paginator are used; no fake search or metrics. The list uses initials instead of per-row media queries.
- Override path is `resources/views/vendor/User` (uppercase U as registered by the package). Do not publish and overwrite all User views. Shared admin layout lives in `resources/views/admin`; Common registry is used for the sidebar.
- The local built Mazer assets were not in GitHub, so automated tests check route/Blade functionality independent of assets, not browser-level pixel matching. Test the final appearance after the prescribed asset preparation.
- Navigation remains private. The public CI workflow removes it only in an ephemeral runner if the `SOLEKAN_COMPOSER_AUTH` repository secret is absent. The committed manifest and lock remain untouched; set that secret to Composer's JSON authentication object with a read-only token for Navigation to test all 17 packages. Never commit the token, and do not copy private package source/assets to this public repository.
