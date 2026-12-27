# Technical SEO crawler (phase 14)

A read-only, owner-operated, bounded HTTP audit of actual public StudioBarg pages.
It supplements (does not replace) the stored-content internal-link report and
Google Search Console. No Google credentials, additional Composer packages or
Redis are required by the crawler itself. PHP cURL, DOM/libxml and a working
database and web server are required.

## Setup

Run the new migration and enable the audit explicitly. Leave scheduling off
until the initial report has been reviewed.

```dotenv
SEO_MONITOR_CRAWLER_ENABLED=true
SEO_MONITOR_CRAWLER_SCHEDULED=false
SEO_MONITOR_CRAWLER_REQUEST_LIMIT=60
SEO_MONITOR_CRAWLER_MAX_SECONDS=120
SEO_MONITOR_CRAWLER_DELAY_MS=200
```

Set the existing APP_URL to the site's actual origin (scheme, hostname and
optional port, without a path). For Laragon only, if that host resolves to
127.0.0.1, enable the explicit local exception:

```dotenv
APP_ENV=local
APP_URL=http://studiobarg.test
SEO_MONITOR_CRAWLER_ALLOW_LOOPBACK=true
```

Keep loopback disabled in production. Start the local HTTP server first.
Do not start this command from a web request.

```sh
composer dump-autoload
php artisan config:clear
php artisan migrate
php artisan seo-monitor:links:scan
php artisan seo-monitor:crawl
php artisan seo-monitor:actions:refresh
```

Open `/admin/seo-monitor/technical-crawl` with the existing SEO Monitor
permission. The dashboard reads only the stored report; it never triggers
HTTP requests. Optional daily scheduled execution is disabled by default;
if enabled it runs at 06:10 in the Laravel scheduler timezone. The DB lease
prevents overlapping crawls for the configured site.

## What the report observes

- HTTP statuses, transport failures, and permitted redirect chains/loops.
  Unobserved pages are not treated as 404s.
- Canonical declarations in HTML and HTTP Link headers, robots/googlebot
  meta tags and applicable X-Robots-Tag headers.
- Same-origin public links present in the server-delivered HTML, including
  shared navigation. No JavaScript, cookies, authentication, browser
  rendering, images, stylesheets or third-party requests.
- A bounded possible-isolation review; this is **not** a comprehensive
  orphan-page inventory. The optional expected-public inventory comes from
  a phase 13 stored report no older than seven days. Without that fresh
  inventory, expected-index metadata and isolation signals are not assumed.
- HTTP status of the fixed /robots.txt request only; it is **not** a robots.txt
  rule evaluator and does not infer Google index inclusion. This owner
  diagnostic probes approved public routes independently of robots.txt.
- Confirmed HTTP problems, selected redirect problems and expected-page
  metadata problems are fed into the action center; no automatic edits.
  A report older than seven days no longer contributes action candidates.

## Boundaries and operational behavior

The crawl is limited to the exact configured origin, approved public named
localized routes and the fixed robots.txt request. External URLs, unlocalized
legacy aliases, unknown routes, maintenance and private paths, query strings,
ambiguous encoded URLs and non-page resources are not requested. An excluded
redirect is reported, not followed. Redirects are resolved and checked
individually. DNS is checked and the IPv4 result pinned for the run, with
non-global addresses rejected except the explicit local loopback option.
Mixed public/private DNS results and IPv6-only hosts are unsupported. No
proxy or TLS verification bypass is used. Each fetch has a time and size cap.
The 60-request default includes robots.txt and redirect hops; hard maxima
are 120 requests, 300 seconds, and five followed redirects. The scan backs
off for 429/503 or three successive 5xx statuses. Partial and truncated
observations are labeled; complete setup or transport failure preserves the
previous report. The latest successful/partial report per site is stored separately from optional
bounded snapshot history (see SEO_REGRESSION_MONITORING.md). No raw HTML is retained.

Requests identify as StudioBargSeoAudit/1.0. The Article front controller
skips its ordinary view-increment job for this exact user agent only, not for
normal visitors. This is a statistics safeguard, not an authentication
mechanism; other web-server logs or analytics can still record requests.
The user agent is not a trusted identity or permission bypass.

## Validation

Use the application's isolated test database, never the live site database:

```sh
php artisan test --filter=TechnicalCrawlerTest
php artisan test --filter=test_technical_crawler_does_not_dispatch_article_view_counter
```

The crawler tests use injected fake HTTP responses and synthetic DNS results
rather than contacting a real site. For deployment, run the commands above
against the actual authorized origin and inspect the resulting sample.
