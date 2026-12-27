# Search Console integration — phase 10

This opt-in integration belongs to SeoMonitor. Seo metadata, public pages, existing scans and the Article editor are unchanged. The admin report is available through the existing SEO Monitor permission policy.

## Setup

1. Enable the Google Search Console API in a Google Cloud project. Use a dedicated service identity and grant it access to the verified Search Console property (start with restricted access; verify the API permission). Do not grant unrelated Cloud roles.
2. Install Google's PHP auth library from the **application root**: `composer require google/auth:^1.0`. Commit the updated root composer.json and composer.lock after verifying the installation in your environment. It is intentionally optional; the module runs without it while disabled.
3. Prefer Application Default Credentials via a trusted workload identity on a supported host. On a local server that requires a service-account JSON file, keep it outside the repository and web root, restrict filesystem permissions, and do not share or commit it. The JSON path is a server-side environment value, never a user form.
4. Configure the application's .env (replace the example property with the exact property from Search Console):

```dotenv
SEO_MONITOR_GSC_ENABLED=true
SEO_MONITOR_GSC_PROPERTY=sc-domain:example.com
# For a URL-prefix property use e.g. https://example.com/ instead.
# For ADC leave this unset; for a trusted local key use an absolute path.
# SEO_MONITOR_GSC_CREDENTIALS="C:/secure/search-console.json"
SEO_MONITOR_GSC_SYNC_DAYS=3
SEO_MONITOR_GSC_ROW_LIMIT=5000
SEO_MONITOR_GSC_SCHEDULE_TIME=04:20
```

5. Run:

```shell
php artisan config:clear
php artisan migrate
php artisan seo-monitor:gsc:sync --check
php artisan seo-monitor:gsc:sync --days=28
php artisan seo-monitor:gsc:sync --days=28 --end=YYYY-MM-DD
php artisan schedule:list
```

The last backfill example is optional: replace the date with a finalized date earlier than the first period to import older data in batches of at most 31 days. To compare two 28-day periods, backfill both. To enable the daily import, run the Laravel scheduler (production cron invoking `php artisan schedule:run` each minute; `php artisan schedule:work` for local development). Ensure the configured cache store supports locks and is reachable. If a sync errors, fix the reported connectivity, permissions, quota, cache or database issue and rerun. No credentials or Google response bodies are printed. Disabled mode does not schedule or call Google. A property change does not merge unrelated metrics.

## Report

Open the Search Console menu under SEO Monitor (default /admin/seo-monitor/search-console). The health report of a published article links to the same report with its exact public URL. Any service or portfolio canonical URL can be entered in the report; no model-specific association or route rewriting is performed. Google may report a different canonical URL from the website's self URL. The report lists Google URLs that actually occur in returned data.

This is read-only Search Analytics for search type web, using finalized data ending three days ago in Pacific time. It is not live Analytics, does not report conversions, and does not itself perform URL Inspection or sitemap submission. For the separately enabled index monitor, see [Phase 11 URL Inspection](URL_INSPECTION.md). Site-level totals are fetched independently of page and query details. CTR is summed clicks / summed impressions, position is weighted by impressions. Days not returned by Google are missing, not zero. Google can omit anonymized queries and limits detailed rows even below the configured cap; page/query aggregates are therefore partial. A full local batch is flagged as potentially truncated. A day is replaced in a database transaction only after all its requests succeed. Earlier committed days remain available if a later request fails.

The 7/28/90 day dashboard includes previous-period comparison when both periods have coverage, top URLs and queries, heuristic CTR opportunities, declining content (bounded to previous top 100 pages), and multiple-page keyword overlap candidates. These are review suggestions, not guaranteed ranking diagnoses. If a URL was omitted from returned data, it is not assumed to have zero clicks or to be unindexed. The snapshot is stored in two property-scoped tables; storage increases with row cap and retained import history. Backfill only necessary periods, monitor storage and API quotas, and set retention according to your organization's requirements before large-scale use.

## Verification

Run the included tests against a configured **test database**, never production: `php artisan test modules/studiobarg/SeoMonitor/tests/Feature/SearchConsoleTest.php`. Then execute the property check and a 1-day import for the actual property. Compare the same finalized date, property and web search type in Google's own interface; some detail differences are expected. Open the dashboard and one published article's report as a permitted manager and confirm non-permitted users cannot access it.

Official documentation:
- https://developers.google.com/webmaster-tools/v1/searchanalytics/query
- https://developers.google.com/webmaster-tools/v1/how-tos/all-your-data
- https://developers.google.com/webmaster-tools/v1/how-tos/authorizing
- https://cloud.google.com/php/docs/reference/auth/latest
