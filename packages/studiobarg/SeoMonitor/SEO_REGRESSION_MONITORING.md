# SEO regression monitoring (phase 15)

This phase extends the owner-operated technical crawl (phase 14). It adds
bounded history, conservative comparisons, in-panel notices and observed
HTML title review without a new HTTP process, package, queue or schedule.

## Enable and use

Run the migrations with the correct local/test database configured. The
existing crawler remains opt-in and performs the same bounded anonymous
requests as phase 14. Snapshot history is enabled by default when the
crawler is enabled and its migration exists.

```dotenv
SEO_MONITOR_CRAWLER_ENABLED=true
SEO_MONITOR_CRAWLER_HISTORY_ENABLED=true
SEO_MONITOR_CRAWLER_HISTORY_RETENTION=30
```

For Laragon only, use the existing phase-14 local loopback settings
(see TECHNICAL_CRAWLER.md). Then:

```sh
composer dump-autoload
php artisan config:clear
php artisan migrate
php artisan seo-monitor:links:scan
php artisan seo-monitor:crawl
php artisan seo-monitor:actions:refresh
```

Run another crawl after a meaningful change or at a later time to obtain a
second observation. The first successful phase-15 crawl also imports the
previous phase-14 latest report as a baseline if available and no history
exists for the current site. Titles are unknown in legacy data, never assumed
empty. No synthetic data or production credentials are required.

Open `/admin/seo-monitor/crawl-history` from the SEO Monitor sidebar, crawl
report or action center. Compare any two retained snapshots for the current
APP_URL, newest two by default. The dashboard reads only saved data and uses
the existing SEO Monitor viewing permission. The main dashboard displays an
in-panel notice for new review signals in the latest pair (the date and link
identify the comparison). There is no email/SMS or external push service.
The existing optional crawler schedule automatically writes history; there
is no additional scheduled command.

## Meaning of comparison

Each row describes a field of an observed public URL, not a Google ranking
or site-wide incident:

- **New review**: previously known clear, now an observed review condition.
- **Observed resolution**: previously observed issue, now known clear for
  that same field. This is not a permanent guarantee or a claim that the
  entire page is healthy.
- **Persistent**: issue observed in both selected reports.
- **Informational change**: two known values differ; not necessarily worse
  (for example a title edit or a nofollow directive change).
- **Insufficient evidence**: one side shows an issue but the other is
  missing, incomplete, unassessable or has changed eligibility. It is
  neither a confirmed new regression nor a confirmed resolution.

HTTP observations review 404, 410 and 5xx. Complete 2xx or recognized
redirect statuses are non-issues for the HTTP field only. Rate limits,
restricted responses, other statuses or failed transfers are not treated
as verified recovery. Redirect chain/loop/destination error/missing
Location are separate review signals. A verified single hop can warrant
review for an expected-indexable URL; uncertain destinations, outside-scope
and hop limits are not assumed good or bad in the regression comparison.
Changing eligibility alone does not confirm a new/fixed single-hop issue.
Canonical and noindex review requires the expected public inventory and
analyzed HTML on both sides for confirmed issue transitions. Nofollow is
informational. Empty/missing title is reviewed for expected pages with an
observed HTML title; ordinary title edits are informational. Robots.txt
status is shown for both snapshots but rules are still not parsed.
Absent noindex/nofollow directives do not establish Google indexing.

Coverage counts distinguish attempted URLs, complete HTTP responses and
analyzed HTML in common. A skipped URL, a partial body, a missing fresh
phase-13 inventory or an unfetched redirect cannot prove recovery or
regression. Differences in sample coverage and a report's age matter.
No JavaScript is executed. Canonical and redirect fingerprints reflect
the phase-14 bounded observed targets, not external/unobserved destinations.
Title comparison uses a hash of the normalized full observed title and a
300-character display preview.

Existing action-center candidates continue to derive from the latest fresh
crawl, and empty observed titles add a review candidate (using the existing
deduplication and permissions). Historical comparison links help review
the evidence; they do not automatically change an administrator's workflow
status. A report's disappearance never silently resolves an action.

## Storage and failure behavior

One additive migration creates `seo_crawl_snapshots`. Each saved crawl
stores a compact, versioned observation set (at most 120 URL records); no
raw HTML, cookies, credentials or response body is persisted. Keep the
latest 30 snapshots per APP_URL by default, configurable from 2 to 60.
Retention is enforced when a new snapshot is saved and does not delete
another site's snapshots. Distinct runs within one second are ordered by
database ID. Disabling history stops saving and hides history but does
not purge prior records. A missing history migration is reported as an
optional feature state; phase-14 latest reports can still be saved.
When history is enabled and migrated, both latest report replacement and
history append/pruning are in the same DB transaction holding the crawl
lease row lock. An invalid/stale lease or a failed snapshot write cannot
leave half-committed data. A crawl that fails before saving does not create
a snapshot. The existing latest report remains independently available.

## Test

Use an isolated test database, not the live site database.

```sh
php artisan test --filter=CrawlHistoryTest
php artisan test --filter=TechnicalCrawlerTest
```

The feature tests use synthetic stored responses or the existing fake
crawler transport, never live HTTP. They cover baseline import, observed
regression/recovery, partial responses and eligibility, redirects, snapshot
retention/site scoping, stale leases, atomic rollback, permissions and
the title integration with the action center.
