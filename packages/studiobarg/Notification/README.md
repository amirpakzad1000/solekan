# Notification — Laravel 12

Reusable notification delivery, templates, inbox and preferences. Requires Laravel
12 and PHP 8.2+, not any sibling StudioBarg package. Laravel events and queues
are the default. Eventing remains an optional compatibility adapter for the
existing outbox integration events and their names/versions.

## Install

Register the package in your Composer path/private repository:

```bash
composer require studiobarg/notification:@dev
php artisan vendor:publish --tag=notification-config
php artisan migrate
php artisan queue:work --queue=notifications,default
```

Configure mail, queue and cache using Laravel. The default queue name is
`notifications`; listen to `default` too for legacy Laravel listeners/jobs.
Use a database/Redis queue for asynchronous delivery (the sync connection runs
inline). If using Eventing, also run the existing outbox scheduler/worker.

To send an in-app notification from a business module:

```php
use Studiobarg\Notification\Application\Commands\SendNotificationCommand;
use Studiobarg\Notification\Application\Handlers\SendNotificationHandler;

$ids = app(SendNotificationHandler::class)->handle(new SendNotificationCommand(
    recipientId: (string) $user->getAuthIdentifier(),
    title: 'Request received',
    body: 'We have received your request.',
    channels: ['database'],
));
```

Use `email`/ `mobile` explicitly with the corresponding channels. The admin
form resolves the selected user using the configured auth provider, supporting
numeric, ULID, and UUID identifiers. Non-user recipients/custom providers can
be integrated by binding `RecipientResolverInterface`. The built-in SMS
strategies are provider-specific; a different business/location can bind
`SmsServiceInterface` or configure custom channel classes. Templates use the
existing compiler; no executable template code is required. The existing
notification message, preferences, logs, templates, tracking schema are unchanged.

## Presentation and security

All four route groups are opt-in in the portable defaults. Set
`notification.routes.admin` and/or `notification.routes.api` to true. Use
`admin_prefix` to avoid conflicts, keeping the existing route names.
The admin group always uses web/CSRF + auth; grant the default native Gate ability
`manage notifications` to your authorized administrators. The API defaults to
session auth; configure `api_middleware` with the host's authenticated token
guard (e.g. api + auth:sanctum if Sanctum is installed) for a stateless API.
The API handlers scope reads and mutations to the authenticated recipient.
Standalone admin views retain the existing Persian labels and use a small
Bootstrap RTL layout; the host can supply its own layout via `admin_layout`.
The portable layout uses Bootstrap CDN (or use a locally supplied host layout).

Optional sibling integrations are registered only when present. Enable
`integrations.eventing` with Eventing installed to keep its outbox publishing;
otherwise native events feed the same queue dispatcher. Do not bind a second
created-event dispatcher to the same jobs. Delivery is at-least-once, not an
exactly-once guarantee for external transports. Host application code may
choose to bind the event publisher port.

Tracking is off by default for new installs. Enable both `routes.tracking` and
`tracking.enabled` only if appropriate to your consent/privacy policy.
Issued click URLs resolve only to targets in their stored message body. Keep
the route enabled for legacy, already-issued links when disabling new tracking.

Webhooks are off by default, including in the supplied StudioBarg host config.
Enable only behind a trusted provider adapter/proxy that verifies the actual
provider signature and sends the configured per-provider Bearer secret
(minimum 32 characters) over HTTPS. Store secrets outside source control.
The included strategies parse payloads; they are not complete provider signature
verifiers or guaranteed delivery receipt integrations. Existing generated log
reference IDs do not automatically equal every provider's external message ID.

SMS drivers do not log message content or raw provider response, and disabled
SMS is not reported as delivered (explicit `NOTIFICATION_SMS_SIMULATE=true`
is intended only for local testing). Configure a verified HTTPS provider URL.
OTP is no longer stored by the notification inbox/logging layer;
the queued OTP job uses Laravel encrypted queue payloads. Previously stored
secrets are not automatically deleted. Verify/password-reset challenge
generation and validation remain the User module's responsibility; the
existing welcome/password-change jobs remain legacy hooks, not verified
actual mail delivery workflows.

## Performance and compatibility

Template lookup uses one cache generation across aliases and lists, so a change
or rename invalidates all stale keys even on the file/database/array stores.
Cold lookups execute the underlying query; warm lookups do not. Cache is bypassed
in transactions; invalidation is deferred to commit. Cache outage fallback reads
the DB; if invalidation fails, rotate the generation once the store recovers
or wait for TTL. Bulk/direct SQL edits must call
`TemplateCacheRepositoryInterface::flushAll()` after commit. Scope cache keys
to an application when sharing infrastructure. In-app lists are paginated;
large-scale bulk mark-read, retention, delivery reconciliation and production
performance measurement are separate follow-ups.

The StudioBarg host config keeps the existing admin API/layout and tracking
routes; Eventing remains enabled. No schema migration was added and no existing
data is rewritten. Restart long-running workers after deployment. Review mail,
SMS, Form, and account/OTP flows locally before release. CI verifies a clean
Laravel 12 install with only Notification, existing unit tests, MySQL migrations,
config/route/view caching and optional Eventing compatibility separately.
