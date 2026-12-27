<?php

declare(strict_types=1);

namespace Studiobarg\Page\Infrastructure\Providers;

use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Studiobarg\Page\Application\Services\PageApplicationService;
use Studiobarg\Page\Application\Services\PageMediaService;
use Studiobarg\Page\Application\Services\ReplacePageFaqItemsService;
use Studiobarg\Page\Application\Services\UpsertPageTranslationsService;
use Studiobarg\Page\Domain\Repositories\PageFaqRepositoryInterface;
use Studiobarg\Page\Domain\Repositories\PageRepositoryInterface;
use Studiobarg\Page\Infrastructure\Observers\PageCacheInvalidationObserver;
use Studiobarg\Page\Infrastructure\Observers\PageTranslationCacheInvalidationObserver;
use Studiobarg\Page\Infrastructure\Persistence\Eloquent\Models\EloquentPage;
use Studiobarg\Page\Infrastructure\Persistence\Eloquent\Models\PageTranslationModel;
use Studiobarg\Page\Infrastructure\Persistence\Eloquent\Repositories\EloquentPageFaqRepository;
use Studiobarg\Page\Infrastructure\Persistence\Eloquent\Repositories\EloquentPageRepository;
use Studiobarg\Page\Presentation\Policies\PagePolicy;

class PageServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../../config/config.php', 'page');

        // Bind repository interface to implementation
        $this->app->bind(
            PageRepositoryInterface::class,
            EloquentPageRepository::class
        );
        $this->app->bind(
            PageFaqRepositoryInterface::class,
            EloquentPageFaqRepository::class
        );

        // Bind application services
        $this->app->singleton(PageApplicationService::class);
        $this->app->bind(UpsertPageTranslationsService::class);
        $this->app->bind(ReplacePageFaqItemsService::class);
        $this->app->bind(PageMediaService::class);

        if (
            interface_exists(\Eventing\Contracts\EventRegistrarInterface::class)
            && class_exists(\Eventing\EventBus\SyncEventBus::class)
        ) {
            $this->app->register(EventPageIntegrationServiceProvider::class);
        }
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        // Load migrations
        if (config('page.load_migrations', false)) {
            $this->loadMigrationsFrom(__DIR__ . '/../Database/Migrations');
        }
        
        // Load views
        $this->loadViewsFrom(__DIR__ . '/../../Presentation/Views', 'Page');

        // Load module-scoped translations (page::messages.*)
        $langPath = __DIR__ . '/../../Presentation/Lang';
        if (is_dir($langPath)) {
            $this->loadTranslationsFrom($langPath, 'page');
        }
        
        // Register policy
        Gate::policy(EloquentPage::class, PagePolicy::class);

        // Register sitemap resolver
        if (config('page.host_integrations', false) && $this->app->bound(\Studiobarg\Seo\Infrastructure\Services\SitemapContextRegistry::class)) {
            $this->app->make(\Studiobarg\Seo\Infrastructure\Services\SitemapContextRegistry::class)->register(
                'page',
                $this->app->make(\Studiobarg\Page\Infrastructure\Adapters\PageSitemapUrlResolver::class),
                0.6,
                'monthly'
            );
        }

        if (
            config('page.host_integrations', false)
            && interface_exists(\Studiobarg\SeoMonitor\Domain\Ports\SeoMonitorSourceRegistryInterface::class)
            && class_exists(\Studiobarg\SeoMonitor\Application\DTOs\AuditableContentSource::class)
            && $this->app->bound(\Studiobarg\SeoMonitor\Domain\Ports\SeoMonitorSourceRegistryInterface::class)
        ) {
            $this->app->make(\Studiobarg\SeoMonitor\Domain\Ports\SeoMonitorSourceRegistryInterface::class)->register(
                new \Studiobarg\SeoMonitor\Application\DTOs\AuditableContentSource(
                    context: 'page',
                    label: 'برگه‌ها',
                )
            );
        }

        // Cache invalidation observers (no controller changes)
        EloquentPage::observe(PageCacheInvalidationObserver::class);
        PageTranslationModel::observe(PageTranslationCacheInvalidationObserver::class);

        // Load routes
        if (config('page.admin_routes_enabled', false) && !$this->app->routesAreCached()) {
            $this->loadRoutes();
        }

        if ($this->app->runningInConsole()) {
            $this->publishes([__DIR__ . '/../../config/config.php' => config_path('page.php')], 'page-config');
        }

        if (
            config('page.host_integrations', false)
            && interface_exists(\Studiobarg\RolePermission\Domain\Contracts\PermissionRegistryInterface::class)
            && $this->app->bound(\Studiobarg\RolePermission\Domain\Contracts\PermissionRegistryInterface::class)
        ) {
            $registry = $this->app->make(\Studiobarg\RolePermission\Domain\Contracts\PermissionRegistryInterface::class);
            $registry->registerGroup('content', 'مدیریت محتوا، مقالات و پست‌ها', 'dw-file');
            $registry->registerMany([
                'manage pages' => ['group' => 'content', 'label' => 'مدیریت برگه‌ها'],
            ], 'content');
        }

        // Register sidebar menu item
        if (config('page.host_integrations', false) && $this->app->bound(\Studiobarg\Common\Domain\Contracts\SidebarMenuRegistryInterface::class)) {
            $this->app->make(\Studiobarg\Common\Domain\Contracts\SidebarMenuRegistryInterface::class)->register(
                new \Studiobarg\Common\Application\DTO\SidebarMenuItemDto(
                    key: 'pages',
                    title: 'مدیریت برگه‌ها',
                    icon: 'micon dw dw-document',
                    permission: ['manage pages', 'manage-pages', 'manage content'],
                    order: 60,
                    children: [
                        new \Studiobarg\Common\Application\DTO\SidebarMenuItemDto(
                            key: 'admin.pages.index',
                            title: 'همه برگه ها',
                            route: 'admin.pages.index',
                            permission: ['manage pages', 'manage-pages', 'manage content']
                        ),
                        new \Studiobarg\Common\Application\DTO\SidebarMenuItemDto(
                            key: 'admin.pages.create',
                            title: 'ساختن برگه جدید',
                            route: 'admin.pages.create',
                            permission: ['manage pages', 'manage-pages', 'manage content']
                        ),
                    ]
                )
            );
        }
    }

    /**
     * Load routes for admin and front.
     * Admin routes are scoped to main domain.
     * Front routes are now loaded centrally from routes/web.php inside the
     * localized `{locale}` group to keep URL structure consistent.
     */
    protected function loadRoutes(): void
    {
        $mainDomain = config('app.domain', env('APP_DOMAIN', 'offerhouse.test'));

        // Admin routes - scoped to main domain only (omit domain in testing so route() and requests work)
        $admin = Route::middleware(['web', 'auth:web', 'admin'])
            ->prefix('admin/pages')
            ->name('admin.pages.');
        if (! $this->app->runningUnitTests()) {
            $admin->domain($mainDomain);
        }
        $admin->group(__DIR__ . '/../../Presentation/Routes/web.php');
    }
}
