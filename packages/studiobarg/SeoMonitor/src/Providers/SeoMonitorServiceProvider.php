<?php

declare(strict_types=1);

namespace Studiobarg\SeoMonitor\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Studiobarg\SeoMonitor\Application\DTOs\AuditableContentSource;
use Studiobarg\SeoMonitor\Application\IntegrationEvents\SeoAlertCreatedIntegrationEvent;
use Studiobarg\SeoMonitor\Application\Services\AlertService;
use Studiobarg\SeoMonitor\Application\Services\CanonicalDriftService;
use Studiobarg\SeoMonitor\Application\Services\IndexHealthService;
use Studiobarg\SeoMonitor\Application\Services\InternalLinksHealthService;
use Studiobarg\SeoMonitor\Application\Services\JsonLdHealthService;
use Studiobarg\SeoMonitor\Application\Services\SeoMonitoringService;
use Studiobarg\SeoMonitor\Application\Services\SitemapIntegrityService;
use Studiobarg\SeoMonitor\Domain\Contracts\AlertRepositoryInterface;
use Studiobarg\SeoMonitor\Domain\Ports\EditorialActionSourceInterface;
use Studiobarg\SeoMonitor\Domain\Ports\ContextualLinkSourceInterface;
use Studiobarg\SeoMonitor\Domain\Ports\CrawlSeedSourceInterface;
use Studiobarg\SeoMonitor\Domain\Ports\CrawlTransportInterface;
use Studiobarg\SeoMonitor\Domain\Ports\SearchConsolePortInterface;
use Studiobarg\SeoMonitor\Domain\Ports\SeoMonitorEventPublisherInterface;
use Studiobarg\SeoMonitor\Domain\Ports\SeoMonitorSeoPortInterface;
use Studiobarg\SeoMonitor\Domain\Ports\SeoMonitorSlugPortInterface;
use Studiobarg\SeoMonitor\Domain\Ports\SeoMonitorSourceRegistryInterface;
use Studiobarg\SeoMonitor\Domain\Ports\UrlSafetyValidatorInterface;
use Studiobarg\SeoMonitor\Domain\Ports\UrlInspectionPortInterface;
use Studiobarg\SeoMonitor\Domain\Services\AlertRuleEvaluator;
use Studiobarg\SeoMonitor\Domain\Services\CanonicalDriftAnalyzer;
use Studiobarg\SeoMonitor\Domain\Services\InternalLinksAnalyzer;
use Studiobarg\SeoMonitor\Domain\Services\JsonLdValidator;
use Studiobarg\SeoMonitor\Domain\Services\SitemapIntegrityAnalyzer;
use Studiobarg\SeoMonitor\Infrastructure\Adapters\ArticleEditorialActionSource;
use Studiobarg\SeoMonitor\Infrastructure\Adapters\ContentContextualLinkSource;
use Studiobarg\SeoMonitor\Infrastructure\Adapters\StoredCrawlSeeds;
use Studiobarg\SeoMonitor\Infrastructure\Adapters\PinnedCurlCrawlerTransport;
use Studiobarg\SeoMonitor\Infrastructure\Adapters\ConfigSeoMonitorSlugAdapter;
use Studiobarg\SeoMonitor\Infrastructure\Adapters\EventingAlertEventPublisher;
use Studiobarg\SeoMonitor\Infrastructure\Adapters\GoogleSearchConsoleAdapter;
use Studiobarg\SeoMonitor\Infrastructure\Adapters\HttpUrlSafetyGuard;
use Studiobarg\SeoMonitor\Infrastructure\Adapters\InMemorySeoMonitorSourceRegistry;
use Studiobarg\SeoMonitor\Infrastructure\Adapters\LaravelAlertEventPublisher;
use Studiobarg\SeoMonitor\Infrastructure\Adapters\NullAlertEventPublisher;
use Studiobarg\SeoMonitor\Infrastructure\Adapters\UnavailableContextualLinkSource;
use Studiobarg\SeoMonitor\Infrastructure\Adapters\NullEditorialActionSource;
use Studiobarg\SeoMonitor\Infrastructure\Adapters\NullSeoMonitorSeoAdapter;
use Studiobarg\SeoMonitor\Infrastructure\Adapters\SeoModuleSeoAdapter;
use Studiobarg\SeoMonitor\Infrastructure\Adapters\SeoModuleSlugAdapter;
use Studiobarg\SeoMonitor\Infrastructure\Console\SeoMonitorScanCommand;
use Studiobarg\SeoMonitor\Infrastructure\Console\SearchConsoleSyncCommand;
use Studiobarg\SeoMonitor\Infrastructure\Console\UrlInspectionCommand;
use Studiobarg\SeoMonitor\Infrastructure\Console\SeoActionRefreshCommand;
use Studiobarg\SeoMonitor\Infrastructure\Console\InternalLinkScanCommand;
use Studiobarg\SeoMonitor\Infrastructure\Console\TechnicalCrawlCommand;
use Studiobarg\SeoMonitor\Infrastructure\Persistence\Models\EloquentAlert;
use Studiobarg\SeoMonitor\Infrastructure\Persistence\Repositories\EloquentAlertRepository;
use Studiobarg\SeoMonitor\Presentation\Policies\SeoMonitorPolicy;

final class SeoMonitorServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $configPath = __DIR__ . '/../../config/seo-monitor.php';
        if (file_exists($configPath)) {
            $this->mergeConfigFrom($configPath, 'seo-monitor');
        }

        $this->app->singleton(GoogleSearchConsoleAdapter::class);
        $this->app->bindIf(SearchConsolePortInterface::class, GoogleSearchConsoleAdapter::class);
        $this->app->bindIf(UrlInspectionPortInterface::class, GoogleSearchConsoleAdapter::class);

        $this->app->bindIf(EditorialActionSourceInterface::class, function ($app): EditorialActionSourceInterface {
            if (class_exists(\Studiobarg\Article\Infrastructure\Models\ArticleTranslationModel::class)
                && class_exists(\Studiobarg\Article\Infrastructure\Services\ArticleContentHealth::class)) {
                try {
                    return $app->make(ArticleEditorialActionSource::class);
                } catch (\Throwable) {
                    return new NullEditorialActionSource(true);
                }
            }

            return new NullEditorialActionSource();
        });

        $this->app->bindIf(ContextualLinkSourceInterface::class, function ($app): ContextualLinkSourceInterface {
            if (class_exists(\Studiobarg\Article\Application\Services\ArticleBodyInspector::class)
                && class_exists(\Studiobarg\Article\Application\Services\ArticleContentRenderer::class)
                && class_exists(\Studiobarg\Article\Infrastructure\Services\ArticleSeoStateQuery::class)
                && class_exists(\Studiobarg\Article\Infrastructure\Services\ArticleInternalLinkAudit::class)
                && class_exists(\Studiobarg\Article\Infrastructure\Models\ArticleTranslationModel::class)) {
                return $app->make(ContentContextualLinkSource::class);
            }

            return new UnavailableContextualLinkSource();
        });
        $this->app->bindIf(CrawlSeedSourceInterface::class, StoredCrawlSeeds::class);
        $this->app->bindIf(CrawlTransportInterface::class, PinnedCurlCrawlerTransport::class);

        // Source registry (OCP)
        $this->app->singleton(
            SeoMonitorSourceRegistryInterface::class,
            InMemorySeoMonitorSourceRegistry::class
        );

        // Hexagonal Ports & Adapters with standalone fallbacks
        $this->app->bindIf(SeoMonitorSeoPortInterface::class, function ($app): SeoMonitorSeoPortInterface {
            if (
                interface_exists(\Studiobarg\Seo\Domain\Contracts\SeoRepositoryInterface::class)
                && class_exists(\Studiobarg\Seo\Application\Services\SeoReadModelBuilder::class)
                && $app->bound(\Studiobarg\Seo\Domain\Contracts\SeoRepositoryInterface::class)
            ) {
                return $app->make(SeoModuleSeoAdapter::class);
            }

            return $app->make(NullSeoMonitorSeoAdapter::class);
        });

        $this->app->bindIf(SeoMonitorSlugPortInterface::class, function ($app): SeoMonitorSlugPortInterface {
            if (
                interface_exists(\Studiobarg\Seo\Domain\Contracts\BaseUrlProviderInterface::class)
                && $app->bound(\Studiobarg\Seo\Domain\Contracts\BaseUrlProviderInterface::class)
            ) {
                return $app->make(SeoModuleSlugAdapter::class);
            }

            return $app->make(ConfigSeoMonitorSlugAdapter::class);
        });

        $this->app->bindIf(SeoMonitorEventPublisherInterface::class, function ($app): SeoMonitorEventPublisherInterface {
            $dispatcher = $app->bound(Dispatcher::class) ? $app->make(Dispatcher::class) : null;

            if (
                interface_exists(\Eventing\Contracts\EventBusInterface::class)
                && class_exists(\Eventing\Events\BaseIntegrationEvent::class)
                && $app->bound(\Eventing\Contracts\EventBusInterface::class)
            ) {
                return new EventingAlertEventPublisher(
                    $app->make(\Eventing\Contracts\EventBusInterface::class),
                    $dispatcher
                );
            }

            if ($dispatcher !== null) {
                return new LaravelAlertEventPublisher($dispatcher);
            }

            return new NullAlertEventPublisher();
        });

        $this->app->singleton(UrlSafetyValidatorInterface::class, function (): UrlSafetyValidatorInterface {
            $schemes = (array) config('seo-monitor.crawl_security.allowed_schemes', ['http', 'https']);

            return new HttpUrlSafetyGuard($schemes);
        });

        // Repository
        $this->app->singleton(
            AlertRepositoryInterface::class,
            EloquentAlertRepository::class
        );

        // Domain services
        $this->app->singleton(CanonicalDriftAnalyzer::class);
        $this->app->singleton(JsonLdValidator::class);
        $this->app->singleton(InternalLinksAnalyzer::class);
        $this->app->singleton(SitemapIntegrityAnalyzer::class);
        $this->app->singleton(AlertRuleEvaluator::class, function (): AlertRuleEvaluator {
            return new AlertRuleEvaluator(
                (float) config('seo-monitor.canonical_drift_threshold_percent', 30.0)
            );
        });

        // Application services
        $this->app->singleton(IndexHealthService::class);
        $this->app->singleton(SitemapIntegrityService::class);
        $this->app->singleton(InternalLinksHealthService::class);

        $this->app->singleton(CanonicalDriftService::class, function ($app): CanonicalDriftService {
            return new CanonicalDriftService(
                $app->make(SeoMonitorSeoPortInterface::class),
                $app->make(SeoMonitorSourceRegistryInterface::class),
                $app->make(SeoMonitorSlugPortInterface::class),
                $app->make(CanonicalDriftAnalyzer::class),
                $this->resolveSampleSize()
            );
        });

        $this->app->singleton(JsonLdHealthService::class, function ($app): JsonLdHealthService {
            return new JsonLdHealthService(
                $app->make(SeoMonitorSeoPortInterface::class),
                $app->make(SeoMonitorSourceRegistryInterface::class),
                $app->make(JsonLdValidator::class),
                $this->resolveSampleSize()
            );
        });

        $this->app->singleton(AlertService::class, function ($app): AlertService {
            return new AlertService(
                $app->make(AlertRepositoryInterface::class),
                $app->make(AlertRuleEvaluator::class),
                $app->make(SeoMonitorEventPublisherInterface::class)
            );
        });

        $this->app->singleton(SeoMonitoringService::class);
    }

    public function boot(): void
    {
        if (config('seo-monitor.load_migrations', false)) {
            $this->loadMigrationsFrom(__DIR__ . '/../Infrastructure/Persistence/Migrations');
        }
        $this->loadViewsFrom(__DIR__ . '/../Presentation/Resources/views', 'SeoMonitor');
        $this->loadTranslationsFrom(__DIR__ . '/../Presentation/Resources/lang', 'seo-monitor');

        Gate::policy(EloquentAlert::class, SeoMonitorPolicy::class);

        if (config('seo-monitor.admin_routes_enabled', false)) {
            $this->bootRateLimiter();
            $this->loadRoutesFrom(__DIR__ . '/../Presentation/Routes/web.php');
            $this->registerOptionalIntegrations();
        }

        $this->registerConfiguredSources();
        $this->registerIntegrationEvents();
        $this->registerCommands();
        if (config('seo-monitor.schedule_enabled', false)) {
            $this->registerScheduledTasks();
        }
        $this->registerPublishables();
    }

    private function resolveSampleSize(): int
    {
        $sampleSize = config('seo-monitor.scan_sample_size', 500);

        return ($sampleSize === 'all') ? -1 : (int) $sampleSize;
    }

    private function bootRateLimiter(): void
    {
        RateLimiter::for('seo-monitor-admin', function (Request $request): Limit {
            $max = max(1, (int) config('seo-monitor.rate_limits.admin.max_attempts', 60));
            $decay = max(1, (int) config('seo-monitor.rate_limits.admin.decay_minutes', 1));
            $key = $request->user()?->getAuthIdentifier()
                ? 'user:' . (string) $request->user()->getAuthIdentifier()
                : 'ip:' . ($request->ip() ?? '127.0.0.1');

            return Limit::perMinutes($decay, $max)->by($key);
        });
    }

    private function registerConfiguredSources(): void
    {
        $sources = (array) config('seo-monitor.sources', []);
        if ($sources === []) {
            return;
        }

        $registry = $this->app->make(SeoMonitorSourceRegistryInterface::class);
        foreach ($sources as $context => $definition) {
            if (! is_array($definition)) {
                continue;
            }

            $contextKey = (string) ($definition['context'] ?? $context);
            if ($contextKey === '' || $registry->get($contextKey) !== null) {
                continue;
            }

            $registry->register(new AuditableContentSource(
                context: $contextKey,
                label: (string) ($definition['label'] ?? ucfirst($contextKey)),
                validateServiceOffers: (bool) ($definition['validate_service_offers'] ?? false),
                trackInternalLinkHierarchy: (bool) ($definition['track_internal_link_hierarchy'] ?? false),
            ));
        }
    }

    private function registerIntegrationEvents(): void
    {
        if (
            interface_exists(\Eventing\Contracts\EventRegistrarInterface::class)
            && class_exists(\Eventing\Events\BaseIntegrationEvent::class)
            && $this->app->bound(\Eventing\Contracts\EventRegistrarInterface::class)
        ) {
            $registrar = $this->app->make(\Eventing\Contracts\EventRegistrarInterface::class);
            $registrar->register(
                SeoAlertCreatedIntegrationEvent::eventName(),
                SeoAlertCreatedIntegrationEvent::eventVersion(),
                SeoAlertCreatedIntegrationEvent::class
            );
        }
    }

    private function registerCommands(): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([
                SeoMonitorScanCommand::class,
                SearchConsoleSyncCommand::class,
                UrlInspectionCommand::class,
                SeoActionRefreshCommand::class,
                InternalLinkScanCommand::class,
                TechnicalCrawlCommand::class,
            ]);
        }
    }

    private function registerScheduledTasks(): void
    {
        $this->app->booted(function (): void {
            if (! $this->app->bound(Schedule::class)) {
                return;
            }

            $schedule = $this->app->make(Schedule::class);
            $scheduleType = config('seo-monitor.scan_schedule', 'daily');
            $scheduleTime = (string) config('seo-monitor.scan_schedule_time', '03:00');

            $task = $schedule->command('seo-monitor:scan');

            match ($scheduleType) {
                'hourly' => $task->hourly(),
                default => $task->dailyAt($scheduleTime),
            };

            if ((bool) config('seo-monitor.search_console.enabled', false)) {
                $schedule->command('seo-monitor:gsc:sync')
                    ->dailyAt((string) config('seo-monitor.search_console.schedule_time', '04:20'))
                    ->withoutOverlapping(360);

                if ((bool) config('seo-monitor.search_console.inspection.enabled', false)
                    && (bool) config('seo-monitor.search_console.inspection.scheduled', false)) {
                    $schedule->command('seo-monitor:gsc:inspect --batch')
                        ->dailyAt((string) config('seo-monitor.search_console.inspection.schedule_time', '05:20'))
                        ->withoutOverlapping(180);
                }
            }

            if ((bool) config('seo-monitor.internal_links.enabled', true)
                && (bool) config('seo-monitor.internal_links.scheduled', false)) {
                $schedule->command('seo-monitor:links:scan')
                    ->dailyAt((string) config('seo-monitor.internal_links.schedule_time', '06:00'))
                    ->withoutOverlapping(120);
            }

            if ((bool) config('seo-monitor.crawler.enabled', false)
                && (bool) config('seo-monitor.crawler.scheduled', false)) {
                $schedule->command('seo-monitor:crawl')
                    ->dailyAt((string) config('seo-monitor.crawler.schedule_time', '06:10'))
                    ->withoutOverlapping(10);
            }

            if ((bool) config('seo-monitor.actions.enabled', true)
                && (bool) config('seo-monitor.actions.scheduled', false)) {
                $schedule->command('seo-monitor:actions:refresh')
                    ->dailyAt((string) config('seo-monitor.actions.schedule_time', '06:20'))
                    ->withoutOverlapping(120);
            }
        });
    }

    private function registerOptionalIntegrations(): void
    {
        if (
            interface_exists(\Studiobarg\RolePermission\Domain\Contracts\PermissionRegistryInterface::class)
            && $this->app->bound(\Studiobarg\RolePermission\Domain\Contracts\PermissionRegistryInterface::class)
        ) {
            $registry = $this->app->make(\Studiobarg\RolePermission\Domain\Contracts\PermissionRegistryInterface::class);
            $registry->registerGroup('seo', 'سئو و گزارشات آماری', 'dw-analytics-21');
            $registry->registerMany([
                'manage-seo-monitor' => ['group' => 'seo', 'label' => 'مدیریت مانیتورینگ سئو'],
            ], 'seo');
        }

        if (
            (bool) config('seo-monitor.sidebar.enabled', true)
            && interface_exists(\Studiobarg\Common\Domain\Contracts\SidebarMenuRegistryInterface::class)
            && class_exists(\Studiobarg\Common\Application\DTO\SidebarMenuItemDto::class)
            && $this->app->bound(\Studiobarg\Common\Domain\Contracts\SidebarMenuRegistryInterface::class)
        ) {
            $permissions = (array) config('seo-monitor.permissions.manage', ['manage-seo-monitor', 'manage seo', 'manage_seo']);

            $this->app->make(\Studiobarg\Common\Domain\Contracts\SidebarMenuRegistryInterface::class)->register(
                new \Studiobarg\Common\Application\DTO\SidebarMenuItemDto(
                    key: 'seo-monitor',
                    title: 'مانیتورینگ سئو سایت',
                    icon: 'micon dw dw-analytics',
                    permission: $permissions,
                    order: 140,
                    children: [
                        new \Studiobarg\Common\Application\DTO\SidebarMenuItemDto(
                            key: 'admin.seo-monitor.index',
                            title: 'مشاهده صفحه مانیتورینگ',
                            route: 'admin.seo-monitor.index',
                            permission: $permissions
                        ),
                        new \Studiobarg\Common\Application\DTO\SidebarMenuItemDto(
                            key: 'admin.seo-monitor.search-console',
                            title: 'گزارش سرچ کنسول',
                            route: (string) config('seo-monitor.route_name_prefix', 'admin.') . 'seo-monitor.search-console',
                            permission: $permissions
                        ),
                        new \Studiobarg\Common\Application\DTO\SidebarMenuItemDto(
                            key: 'admin.seo-monitor.url-inspection',
                            title: 'پایش ایندکس گوگل',
                            route: (string) config('seo-monitor.route_name_prefix', 'admin.') . 'seo-monitor.url-inspection',
                            permission: $permissions
                        ),
                        new \Studiobarg\Common\Application\DTO\SidebarMenuItemDto(
                            key: 'admin.seo-monitor.technical-crawl',
                            title: 'خزنده فنی سئو',
                            route: (string) config('seo-monitor.route_name_prefix', 'admin.') . 'seo-monitor.technical-crawl',
                            permission: $permissions
                        ),
                        new \Studiobarg\Common\Application\DTO\SidebarMenuItemDto(
                            key: 'admin.seo-monitor.crawl-history',
                            title: 'تاریخچه تغییرات سئو',
                            route: (string) config('seo-monitor.route_name_prefix', 'admin.') . 'seo-monitor.crawl-history',
                            permission: $permissions
                        ),
                        new \Studiobarg\Common\Application\DTO\SidebarMenuItemDto(
                            key: 'admin.seo-monitor.internal-links',
                            title: 'لینک‌سازی داخلی',
                            route: (string) config('seo-monitor.route_name_prefix', 'admin.') . 'seo-monitor.internal-links',
                            permission: $permissions
                        ),
                        new \Studiobarg\Common\Application\DTO\SidebarMenuItemDto(
                            key: 'admin.seo-monitor.actions',
                            title: 'مرکز اقدامات سئو',
                            route: (string) config('seo-monitor.route_name_prefix', 'admin.') . 'seo-monitor.actions',
                            permission: $permissions
                        ),
                    ]
                )
            );
        }

        if (
            interface_exists(\Studiobarg\Dashboard\Domain\Contracts\DashboardMetricRegistryInterface::class)
            && $this->app->bound(\Studiobarg\Dashboard\Domain\Contracts\DashboardMetricRegistryInterface::class)
        ) {
            // Reserved hook point for optional Dashboard metrics integration
        }
    }

    private function registerPublishables(): void
    {
        if (! $this->app->runningInConsole()) {
            return;
        }

        $this->publishes([
            __DIR__ . '/../../config/seo-monitor.php' => config_path('seo-monitor.php'),
        ], 'seo-monitor-config');

        $this->publishes([
            __DIR__ . '/../Infrastructure/Persistence/Migrations' => database_path('migrations'),
        ], 'seo-monitor-migrations');

        $this->publishes([
            __DIR__ . '/../Presentation/Resources/views' => resource_path('views/vendor/seo-monitor'),
        ], 'seo-monitor-views');

        $this->publishes([
            __DIR__ . '/../Presentation/Resources/lang' => lang_path('vendor/seo-monitor'),
        ], 'seo-monitor-translations');
    }
}
