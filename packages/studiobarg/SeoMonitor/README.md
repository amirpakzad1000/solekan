# SeoMonitor

Laravel 12 SEO health scans, persistent alerts, optional Search Console import/inspection, link intelligence, action reports and technical crawling. No mandatory StudioBarg module or Google credentials. Install the exported Composer package; auto-discovery supplies default services but does not enable admin routes, migrations or scheduled tasks.

1. Publish configuration with `php artisan vendor:publish --tag=seo-monitor-config`; enable load_migrations and migrate for persistent reports/alerts.
2. Register auditable content sources (SeoMonitorSourceRegistryInterface) and bind the consumer's SeoMonitorSeoPortInterface adapter before resolving scanner services. An installed compatible SEO module can supply the adapter. No source/zero samples is not evidence of healthy SEO.
3. Run `php artisan seo-monitor:scan`, then opt in schedule_enabled as needed. For internal link inventory provide ContextualLinkSourceInterface or a compatible Article module. Admin UI requires explicit enablement, the host's permissions and layout; configure routes/middleware.
4. Optional crawler: configure APP_URL, crawler_routes.public and .entry with public GET route names only, locale settings and crawler.enabled. DNS/origin/path protections remain enforced. Optional Google integration: install google/auth, grant the service account read access to a verified property, configure credentials securely outside the repository, and enable search_console.enabled. `php artisan seo-monitor:gsc:sync --check` checks configured access; it does not import data.

See SEARCH_CONSOLE.md, URL_INSPECTION.md, INTERNAL_LINKING.md and TECHNICAL_CRAWLER.md for feature specifics. The current config is the source of truth for opt-in defaults.
