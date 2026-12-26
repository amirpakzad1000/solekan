# Article lifecycle (phase 6)

No new migrations: uses existing articles workflow columns, article_translations and article_revisions. Requires the prior phases (including the public SEO state and saved-content inspector).

## Editorial flow

- Create as draft or pending; regular saves no longer change publication state. Author submits own article, can withdraw/return it to draft. A manager with existing publish permission approves, schedules, rejects (note required), archives, or publishes.
- Draft/rejected content can be edited. Pending/scheduled/archived content must be returned to draft before edits. Managers may edit articles already published; there is no separate staged published version in this phase.
- Publishing checks the Persian translation is ready, and title, visible text and active route exist for Persian and all other translations marked ready. English is optional; when not ready it remains nonpublic.
- Scheduled publication runs every minute with a row lock and rechecks approval and readiness. If approval or readiness no longer exists, returns to pending; an unexpected infrastructure error leaves it scheduled for retry. The application timezone is shown next to the date picker.
- Status changes record audit entries. Translation revisions are captured on create and before/after content edits; old content cannot be reconstructed before rollout. Restores are draft-only, per locale and preserve slugs, SEO, categories, media, links, publication state and dates. Restored translation is marked needs_review.
- Trusted token-authenticated automation creation retains its prior contract; public API index/search are now published-only. No Editor.js, frontend theme, Vite, or CSP changes.

## Install / verify

Apply prior PRs in order. Existing article_revisions migration must be applied. Run:

```sh
php artisan migrate:status
php artisan migrate
php artisan optimize:clear
php artisan route:list --name=admin.articles.workflow
php artisan schedule:list
php artisan test --filter=ArticleLifecycleTest
php artisan article:publish-scheduled
```

Local development: keep `php artisan schedule:work` running. Production: configure Laravel's usual every-minute scheduler (one cron entry for `php artisan schedule:run`), not a separate duplicate job. Verify cache driver/service (Redis, if configured) is available.

The scheduled publishing command affects due articles; run against staging first. Existing scheduled rows without proper approval return to review rather than silently publishing. For revisions and workflow, use Admin > Articles > Workflow and publication.

Review-due reporting is supplied by the existing content-health phase, not a new task/notification module. FAQ integration, editorial assignments/notifications, and staged live updates are separate future work.
