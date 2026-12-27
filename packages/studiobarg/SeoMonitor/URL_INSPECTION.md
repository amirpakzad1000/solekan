# Phase 11 — Google index monitoring

URL Inspection extends the existing read-only Search Console adapter. It shares the verified property and Google Auth setup from [phase 10](SEARCH_CONSOLE.md); no additional OAuth credentials, public callback, or packages are required. No production pages are fetched by the application, and there is no request-indexing or sitemap mutation API.

## Local development

Run the new additive migration and leave both inspection flags false while no live property and permission are configured.

```powershell
php artisan config:clear
php artisan migrate
php artisan list --raw | Select-String "seo-monitor:gsc"
php artisan test modules/studiobarg/SeoMonitor/tests/Feature/UrlInspectionTest.php
```

The feature tests inject a fake inspection port, so they do not need Google credentials or an internet connection to Google. Use a disposable test database, not the existing data/deployment database. Production never uses fake data. The dashboard renders the disabled or empty state until actual snapshots exist.

## Enable and operate

After phase 10 property verification and installing google/auth, configure:

```dotenv
SEO_MONITOR_GSC_ENABLED=true
SEO_MONITOR_GSC_PROPERTY=sc-domain:example.com
SEO_MONITOR_GSC_INSPECTION_ENABLED=true
SEO_MONITOR_GSC_INSPECTION_SCHEDULED=false
SEO_MONITOR_GSC_INSPECTION_DAILY_LIMIT=50
SEO_MONITOR_GSC_INSPECTION_BATCH_SIZE=20
SEO_MONITOR_GSC_INSPECTION_RECHECK_DAYS=7
SEO_MONITOR_GSC_INSPECTION_SCHEDULE_TIME=05:20
```

Use the exact verified property; example.com is a placeholder. Keep credentials outside the repository and public directory. If you have published an application-level seo-monitor config, merge the new nested inspection configuration there rather than replacing your existing values.

```powershell
php artisan config:clear
php artisan seo-monitor:gsc:sync --check
php artisan seo-monitor:gsc:inspect "https://example.com/article"
php artisan seo-monitor:gsc:inspect --batch --limit=10
php artisan schedule:list
```

The single command and the admin POST action inspect a manually entered public URL. A local Laravel installation can call Google for the verified live property if outbound HTTPS is available; local .test URLs and private/local host names are rejected and never rewritten to a production domain. Only the indexed version known by Google is inspected, not the page as it currently exists locally or on the web.

Set `SEO_MONITOR_GSC_INSPECTION_SCHEDULED=true` only when automatic scanning is wanted and the live site's content sources, URL generation, API access and cache-backed Laravel scheduler have been verified. This is separate from the phase 10 daily search analytics sync. Run the normal Laravel scheduler. CLI and web requests share the same persistent local UTC-day budget (default 50, maximum 200), including failed attempts. It is intentionally much smaller than the Google per-site limit; other clients can use the Google quota independently, so a failed Google request stops a batch instead of retrying automatically. An individual URL cannot be inspected again for 15 minutes; the scheduled batch revisits successful snapshots after the configured days, up to 50 at a time, oldest attempts first.

## Inventory, snapshots, and alerts

The batch discovers URL candidates from SeoMonitor's existing source registry and audit port. Candidates must be marked indexable and sitemap-eligible by the existing sources; known alternate canonicals are skipped, URLs are deduplicated and must belong to the configured property. Publication/indexability is based on those sources, not a Google live test. Discovery uses existing audit retrieval and can be costly on very large sites; monitor scheduler duration before increasing batch frequency. A source failure leaves the prior inventory intact. Removed or no-longer-eligible candidates are no longer scheduled; their historical snapshots remain. Manually entered URLs are checked on demand without automatic exclusion alerts unless the source registry independently marks them as eligible.

Two property-scoped tables hold the latest normalized inspection snapshot, last attempt, and daily request reservations. On a request failure the prior result remains visible with a failure indicator; no raw Google response is saved. Google verdict PASS maps to indexed, FAIL/NEUTRAL to not indexed/excluded, and other values to unknown. A missing result is not evidence of exclusion. The dashboard shows exact canonicals from Google, coverage, crawl, robots and fetch status. Differences are review signals; some are intentional. The existing alert repository receives a new exclusion or canonical-mismatch alert when a monitored expected-index URL first shows a respective issue, or after an observed recovery and recurrence. Unknown results do not resolve active issues. The alert list is historical (not a current unresolved-issue list); current snapshots show the latest measured state. Events are published after saving; a publication failure does not discard the snapshot or alert.

Default panel path: /admin/seo-monitor/url-inspection. Only existing SEO Monitor-authorized users can read results and request checks; the GET page never requests Google. The article health report (when enabled) and the phase 10 exact URL report link to it. Service and portfolio URLs can be inspected through the central report or discovered via their existing audit sources. URLs and search data remain restricted to authorized administrators.

## Official documentation

- https://developers.google.com/webmaster-tools/v1/urlInspection.index/inspect
- https://developers.google.com/webmaster-tools/v1/urlInspection.index/UrlInspectionResult
- https://developers.google.com/webmaster-tools/limits

For a review queue and recorded outcomes based on saved inspections and performance data, see [Phase 12 SEO Action Center](ACTION_CENTER.md).
