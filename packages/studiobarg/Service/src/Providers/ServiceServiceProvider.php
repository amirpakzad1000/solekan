<?php

declare(strict_types=1);

namespace Studiobarg\Service\Providers;

use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Studiobarg\Category\Application\Queries\ContextCategoryQueryInterface;
use Studiobarg\Category\Application\Queries\NullContextCategoryQuery;
use Studiobarg\Service\Domain\Interfaces\ServiceRepositoryInterface;
use Studiobarg\Service\Infrastructure\Models\ServiceModel;
use Studiobarg\Service\Infrastructure\Repositories\ServiceRepository;
use Studiobarg\Service\Presentation\Http\ViewComposers\ServiceAuthorComposer;
use Studiobarg\Service\Presentation\Http\ViewComposers\ServiceCategoryComposer;
use Studiobarg\Service\Presentation\Policies\ServicePolicy;

class ServiceServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../config/config.php', 'service');
        $this->app->register(ServiceEventServiceProvider::class);
        $this->app->register(\Studiobarg\Service\Infrastructure\Providers\EventServiceIntegrationServiceProvider::class);

        $this->app->bind(ServiceRepositoryInterface::class, ServiceRepository::class);
        $this->app->bind(\Studiobarg\Service\Application\Contracts\ServiceSectionWriterInterface::class, ServiceRepository::class);

        // Optional integration: Form knows only its port, Service resolves the selection.
        if (interface_exists(\Studiobarg\Form\Domain\Ports\FormSubmissionContextResolverInterface::class)) {
            $this->app->bindIf(
                \Studiobarg\Form\Domain\Ports\FormSubmissionContextResolverInterface::class,
                \Studiobarg\Service\Infrastructure\Adapters\ServicePlanSubmissionContextResolver::class
            );
        }

        // Null Object is the default when Category module is absent.
        // CategoryServiceProvider binds the real implementation when present.
        $this->app->bindIf(ContextCategoryQueryInterface::class, NullContextCategoryQuery::class);

        if (config('service.load_migrations', false)) {
            $this->loadMigrationsFrom(__DIR__ . '/../Infrastructure/Database/Migrations');
        }
        $this->loadViewsFrom([
            __DIR__ . '/../Presentation/Resources/views',
            __DIR__ . '/../Presentation/Http/Views',
        ], 'service');
        $this->loadTranslationsFrom(__DIR__ . '/../Presentation/Lang', 'service');
    }

    public function boot(): void
    {
        if (config('service.admin_routes_enabled', false)) {
            $this->loadRoutesFrom(__DIR__ . '/../Presentation/Routes/admin.php');
        }

        if (config('service.front_routes_enabled', false) && !$this->app->routesAreCached()) {
            Route::prefix('{locale}')
                ->whereIn('locale', (array) config('service.locales', ['fa', 'en']))
                ->middleware((array) config('service.front_middleware'))
                ->group(__DIR__ . '/../Presentation/Routes/front.php');
        }

        $this->publishes([__DIR__ . '/../config/config.php' => config_path('service.php')], 'service-config');

        Gate::policy(ServiceModel::class, ServicePolicy::class);

        if (class_exists(\Studiobarg\Seo\Providers\SeoServiceProvider::class)) {
            \Illuminate\Support\Facades\Event::listen(
                \Studiobarg\Service\Domain\Events\ServiceUpdated::class,
                [\Studiobarg\Service\Infrastructure\Listeners\ServiceSeoSyncListener::class, 'handleServiceUpdated']
            );
        }

        if (config('service.front_routes_enabled', false) && $this->app->bound(\Studiobarg\Seo\Infrastructure\Services\SitemapContextRegistry::class)) {
            $this->app->make(\Studiobarg\Seo\Infrastructure\Services\SitemapContextRegistry::class)->register(
                'service',
                $this->app->make(\Studiobarg\Service\Infrastructure\Adapters\ServiceSitemapUrlResolver::class),
                0.8,
                'weekly'
            );
        }

        if (
            interface_exists(\Studiobarg\SeoMonitor\Domain\Ports\SeoMonitorSourceRegistryInterface::class)
            && class_exists(\Studiobarg\SeoMonitor\Application\DTOs\AuditableContentSource::class)
            && $this->app->bound(\Studiobarg\SeoMonitor\Domain\Ports\SeoMonitorSourceRegistryInterface::class)
        ) {
            $this->app->make(\Studiobarg\SeoMonitor\Domain\Ports\SeoMonitorSourceRegistryInterface::class)->register(
                new \Studiobarg\SeoMonitor\Application\DTOs\AuditableContentSource(
                    context: 'service',
                    label: 'خدمات',
                    validateServiceOffers: true,
                    trackInternalLinkHierarchy: true,
                )
            );
        }

        if ($this->app->bound(\Studiobarg\Dashboard\Domain\Contracts\DashboardMetricRegistryInterface::class)) {
            $this->app->make(\Studiobarg\Dashboard\Domain\Contracts\DashboardMetricRegistryInterface::class)
                ->registerProvider($this->app->make(\Studiobarg\Service\Infrastructure\Adapters\ServiceDashboardMetricProvider::class));
        }

        // View composers belong in boot() — the container is fully built here.
        view()->composer('service::admin.services.*', ServiceCategoryComposer::class);
        view()->composer('service::admin.services.*', ServiceAuthorComposer::class);
        view()->composer('service::frontend.*', ServiceCategoryComposer::class);

        if (
            interface_exists(\Studiobarg\RolePermission\Domain\Contracts\PermissionRegistryInterface::class)
            && $this->app->bound(\Studiobarg\RolePermission\Domain\Contracts\PermissionRegistryInterface::class)
        ) {
            $registry = $this->app->make(\Studiobarg\RolePermission\Domain\Contracts\PermissionRegistryInterface::class);
            $registry->registerGroup('services', 'خدمات و فرم‌ها', 'dw-settings2');
            $registry->registerMany([
                'services'        => ['group' => 'services', 'label' => 'مدیریت خدمات'],
                'manage services' => ['group' => 'services', 'label' => 'مدیریت کامل خدمات'],
                'view services'   => ['group' => 'services', 'label' => 'مشاهده خدمات'],
                'create services' => ['group' => 'services', 'label' => 'ایجاد خدمات'],
                'update services' => ['group' => 'services', 'label' => 'ویرایش خدمات'],
                'delete services' => ['group' => 'services', 'label' => 'حذف خدمات'],
            ], 'services');
        }

        if (config('service.admin_routes_enabled', false) && $this->app->bound(\Studiobarg\Common\Domain\Contracts\SidebarMenuRegistryInterface::class)) {
            $this->app->make(\Studiobarg\Common\Domain\Contracts\SidebarMenuRegistryInterface::class)->register(
                new \Studiobarg\Common\Application\DTO\SidebarMenuItemDto(
                    key: 'services',
                    title: 'خدمات سایت',
                    icon: 'bi bi-briefcase',
                    permission: ['services', 'manage-services', 'manage services', 'view services', 'manage content'],
                    order: 40,
                    children: [
                        new \Studiobarg\Common\Application\DTO\SidebarMenuItemDto(
                            key: 'admin.services.index',
                            title: 'لیست خدمات',
                            route: 'admin.services.index',
                            permission: ['services', 'manage-services', 'manage services', 'view services', 'manage content']
                        ),
                        new \Studiobarg\Common\Application\DTO\SidebarMenuItemDto(
                            key: 'admin.services.create',
                            title: 'ایجاد سرویس جدید',
                            route: 'admin.services.create',
                            permission: ['services', 'manage-services', 'manage services', 'create services', 'manage content']
                        ),
                    ]
                )
            );
        }
        if (
            interface_exists(\Studiobarg\Settings\Domain\Ports\SettingsSelectableOptionsPortInterface::class)
            && $this->app->bound(\Studiobarg\Settings\Domain\Ports\SettingsSelectableOptionsPortInterface::class)
        ) {
            $this->app->make(\Studiobarg\Settings\Domain\Ports\SettingsSelectableOptionsPortInterface::class)
                ->registerSource('services', static function (): array {
                    $services = ServiceModel::with('translations')
                        ->published()
                        ->get();

                    $options = [];
                    foreach ($services as $service) {
                        $options[] = [
                            'id' => (string) $service->id,
                            'label' => (string) ($service->title ?? ''),
                            'featured' => (bool) ($service->is_featured ?? false),
                        ];
                    }

                    return $options;
                });
        }

        if (
            interface_exists(\Studiobarg\Category\Domain\Ports\CategoryContextRegistryInterface::class)
            && $this->app->bound(\Studiobarg\Category\Domain\Ports\CategoryContextRegistryInterface::class)
        ) {
            $this->app->make(\Studiobarg\Category\Domain\Ports\CategoryContextRegistryInterface::class)
                ->register('service', 'خدمات');
        }
    }
}
