# Phase 13 — Internal Linking Intelligence

Read-only contextual link intelligence for StudioBarg. It reuses existing Article/Service renderers, ArticleBodyInspector, ArticleSeoStateQuery, ArticleInternalLinkAudit, SEO repository/read model, and the shared tagging pivots. The only new table holds the most recent report per configured application URL. The public website, Editor.js storage, content and metadata are not modified; there are no Google requests, HTTP fetches or new package dependencies.

## Install / local development

Continue from phase 12:

```powershell
composer dump-autoload
php artisan config:clear
php artisan migrate
php artisan seo-monitor:links:scan
php artisan seo-monitor:actions:refresh
```

Open `/admin/seo-monitor/internal-links`. The report has four tabs (opportunities, article links requiring review, no observed contextual inbound links, and observed pages), filters by locale/context, and pagination. The **Review content again** button invokes the same scan with existing SeoMonitor authorization. Refreshing the action center reads the latest saved report; GET requests do not scan or generate actions.

Optional configuration:

```dotenv
SEO_MONITOR_INTERNAL_LINKS_ENABLED=true
SEO_MONITOR_INTERNAL_LINKS_SAMPLE_SIZE=75
SEO_MONITOR_INTERNAL_LINKS_SCHEDULED=false
SEO_MONITOR_INTERNAL_LINKS_SCHEDULE_TIME=06:00
```

Default sample: up to 75 records **per context and language** (hard maximum 150; fa/en only). Article sample uses stable translation ID order; service/page samples are limited in SQL by exact locale, SEO priority, last update and ID. Eligible metadata is hydrated via the existing SEO repository and read model. This avoids the legacy sitemap selector which does not select or exactly filter the metadata locale. This is not a complete or rotating crawl. Use the CLI for slower/larger sites; optional schedule precedes the default 06:20 action refresh, both schedules must be separately enabled and Laravel scheduler configured. Merge the new config section if you use a previously published config override.

## Evidence and coverage

- **Article:** published, ready translation, active slug, public self-canonical indexable state; same public Editor.js renderer (delta first, sanitized legacy HTML fallback). Draft/noindex/alternate canonical content is excluded.
- **Service:** published service, localized title and active slug; current public route via ServiceModel::path(), existing locale-specific active/indexable SEO read model and self-canonical match. Only the main rendered description is inspected. Service sections, FAQ, plans, CTA, related items, and navigation are not crawled. A service whose existing SEO metadata disagrees with its public route is excluded, not silently redirected.
- **Page:** existing record with ready translation, exact active localized slug, eligible SEO metadata and matching public canonical. Generic body is analyzed; custom About/Contact templates are target-only.
- Metadata coverage is intentionally conservative: missing or mismatched metadata, unavailable modules, and body rendering failures do not produce invented destinations. The panel reports sampled vs eligible records, sample limits and unavailable sources.
- Observed directed edges include unique same-site content paths in analyzed bodies, normalized by the existing ArticleBodyInspector, excluding self-links; links with query/fragment variations collapse to that path. Only known sampled targets contribute incoming/outgoing counts. A zero is "not observed in this bounded contextual sample," not proof of an orphan or a crawl/index error. Links from other sections/pages and redirect aliases are outside this graph. If no body was analyzed, the no-inbound tab is not evaluable.
- Bodies over 500 KB, with over 200 distinct local paths, or with overlong paths are not marked fully analyzed. Title matching uses up to the first 64 KB of inspected text (with a coverage warning when limited); the graph still uses the full eligible body paths. Ambiguous canonical paths are excluded. Target-only rows display their outgoing count as unknown.
- **Recommendations:** same locale, distinct page, no existing direct observed link, and either a normalized whole multi-word target title found in the actual rendered text or a real shared tag ID from Article and Service pivots (both reference the same tags table). Shared categories/IDs are not guessed. Shared-tag-only recommendations are lower priority and do not claim the exact anchor is present; the title is a suggested anchor to edit naturally. Prioritize direct title mentions, service destinations and low observed inbound counts. Up to three per source, 100 in latest report; no automated insertion or rankings promise.
- **Link review:** the existing ArticleInternalLinkAudit checks up to 60 distinct unmatched article-detail paths against local slug resolution and public translation state, up to 5 observed source pages per problematic path and 100 stored review rows. Unresolved slugs may still redirect; not-public may be intentional. This is not a live broken-link/HTTP-status checker; unmatched service/page URLs and external links are not declared broken. No SSRF risk from fetching user-provided URLs, because no URLs are fetched.

## Action center

Two local action types: `contextual_link_opportunity` and `contextual_link_review`. A saved report at most seven days old supplies deterministic source/target identities and evidence. Existing action statuses, notes and histories survive repeated refreshes. The operator chooses what to change and records the result manually. A missing/stale report never generates new link actions; absent observations never automatically delete or resolve earlier actions.

## Validation

Use a disposable test DB, not your actual local or production content:

```powershell
php artisan test modules/studiobarg/SeoMonitor/tests/Feature/InternalLinkIntelligenceTest.php
php artisan test modules/studiobarg/SeoMonitor/tests/Feature/SeoActionCenterTest.php
```

Test coverage includes known graph edges, same-language suggestions from both real text and shared-tag evidence (controlled fixtures), ignoring unknown/nonpublic targets and existing/self links, ambiguous paths, reports scoped to app URL, stale reports, failed scan retention, reuse of action workflow, actual Article adapter with Editor.js precedence/draft exclusion, real published service and English-page canonical/locale eligibility, and admin permissions/read-only GET.
