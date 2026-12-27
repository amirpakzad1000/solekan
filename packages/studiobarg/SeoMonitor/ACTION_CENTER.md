# Phase 12 — SEO Action Center

The action center converts recorded editorial and technical observations into review tasks. It is not a new SEO engine, does not call Google, does not change content or metadata, and does not request indexing. All routes use the existing SeoMonitor authorization policy. Suggestions are deterministic heuristics; the priority score is an internal work-order signal, not a Google ranking score.

## Install / local development

Continue from phase 11 and run the additive migration:

```powershell
composer dump-autoload
php artisan config:clear
php artisan migrate
php artisan seo-monitor:actions:refresh
```

Open `/admin/seo-monitor/actions` (default prefix). This works with both Search Console and inspection disabled. Existing data in local Article content and recent local SEO Monitor alerts can produce actions. With no matching evidence, the queue is empty; it is never filled with demo statistics. No new Composer package, API credential, or JavaScript dependency is required.

Optional settings:

```dotenv
SEO_MONITOR_ACTIONS_ENABLED=true
SEO_MONITOR_ACTIONS_SCHEDULED=false
SEO_MONITOR_ACTIONS_ARTICLE_SAMPLE_SIZE=100
SEO_MONITOR_ACTIONS_SCHEDULE_TIME=06:20
```

Enable scheduled refresh separately only after verifying the manual command and normal Laravel scheduler. Existing module configuration is merged at the application level; if you previously published the SeoMonitor config, add the new actions section without overwriting existing settings.

## Evidence and bounded sources

- **Editorial (local):** the existing ArticleContentHealth checklist, published ready translations with a public self URL and sitemap eligibility. Review due (existing configured review age) or checklist completeness below 70 produces a single action per article language. Only the oldest-updated bounded sample (100 translations per configured fa/en language, maximum 250) is considered per refresh; this is not an exhaustive audit. Drafts are excluded. The optional Article adapter can be replaced without changing the action workflow.
- **Technical (local):** the latest matching local scan alert per supported alert type among the recent 200 alerts, dated within 30 days. It is a historical review suggestion, not a statement that the issue is still present. Google property alerts are excluded from this source. Run the existing SeoMonitor scan when fresh technical evidence is required.
- **CTR and overlap (Google):** use the existing SearchConsoleReport for the most recent 28 finalized days. Skip these suggestions if site coverage is incomplete or a known local detail cap was reached. CTR candidates use the previous phase's threshold (at least 100 impressions, average position 4–20, CTR below 3%). Evidence includes up to five actual returned queries for that page where available; no fabricated keywords or automatic meta rewrite. Multiple matching pages per query is only a review signal.
- **Decay (Google):** reuse the previous phase's bounded decline report (previous top 100, at least 10 prior clicks, at least 20% observed decline, candidates present in both periods, covered site periods without a known page cap). Do not assume missing rows mean zero traffic.
- **Index monitoring (Google):** recent successful snapshots (within 30 days) of managed expected-index URLs with an observed exclusion or canonical discrepancy, up to 100 URLs per refresh. A later request error is indicated in evidence; it does not mean exclusion. This source is read-only and requires inspection to be enabled.

Google-derived rows are isolated to the **currently enabled and configured property**; local rows are isolated by configured application URL. When a source is unavailable, the refresh reports warnings for failing optional sources and preserves existing items. Google may omit detailed rows even without a local cap. The action list is not proof of an exhaustive site scan.

## Workflow

The unique identity (scope, action type, target) prevents duplicate actions on repeated refreshes. Latest observed evidence and priority may update, but operator statuses, baseline and decision history do not. Actions are never automatically completed, reopened, or deleted when absent from a later bounded sample. A new review of a completed issue is an explicit operator decision. The dashboard defaults to active open/in-progress actions, ordered by heuristic priority.

1. Open a recommendation and review the evidence and linked report.
2. Mark it **in progress before applying any change**. A Google performance action saves a 28-day finalized exact-page baseline only when every day has a returned page row, site coverage is complete, and no known page cap was reached.
3. Mark complete or dismissed with a note. Reopening also requires a note and begins a new cycle. Prior transition evidence and baselines remain in the history.
4. For CTR/decay, the report compares the fixed baseline with 28 complete finalized days starting the day after recorded completion in Pacific time. It never interprets missing data as zero. A directly completed action or insufficient baseline remains non-comparable. A comparison is observational: it cannot establish that the action caused a change.
5. For index/canonical actions, an observation is available only after a saved inspection and Google crawl newer than recorded completion, with a usable result and the URL still managed. The operator can reopen the corresponding inspection report to request a check. Other tasks are assessed manually.
6. On completed actions, enter an assessment note to save the evidence/evaluation available at that time. The saved review remains in history even if old Search Console rows are later unavailable.

## Validation

Use a disposable test database (not a database containing real local development or production content):

```powershell
php artisan test modules/studiobarg/SeoMonitor/tests/Feature/SeoActionCenterTest.php
```

Tests inject fake editorial/Google ports where needed and seed realistic **test-only** snapshots. They cover deduplication, transitions, property scoping, actual public-article adapter selection, local historical alert conversion, incomplete coverage, baseline/evaluation and authorization.

Official context:
- https://developers.google.com/webmaster-tools/v1/searchanalytics
- https://support.google.com/webmasters/answer/17010961
