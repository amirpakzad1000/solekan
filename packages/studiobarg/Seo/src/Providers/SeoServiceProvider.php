<?php

declare(strict_types=1);

namespace Studiobarg\Seo\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Studiobarg\Seo\Application\Handlers\CreateSeoHandler;
use Studiobarg\Seo\Application\Handlers\DeleteSeoHandler;
use Studiobarg\Seo\Application\Handlers\GetSeoForPageHandler;
use Studiobarg\Seo\Application\Handlers\UpdateSeoHandler;
use Studiobarg\Seo\Application\Services\EntitySeoSyncService;
use Studiobarg\Seo\Domain\Contracts\SeoRepositoryInterface;
use Studiobarg\Seo\Domain\Events\SeoCreated;
use Studiobarg\Seo\Domain\Events\SeoDeleted;
use Studiobarg\Seo\Domain\Events\SeoUpdated;
use Studiobarg\Seo\Domain\Ports\SeoableResolverInterface;
use Studiobarg\Seo\Domain\Ports\SeoEventPublisherInterface;
use Studiobarg\Seo\Domain\Ports\SeoMediaPortInterface;
use Studiobarg\Seo\Domain\Ports\SeoSlugPortInterface;
use Studiobarg\Seo\Domain\Services\CanonicalResolverService;
use Studiobarg\Seo\Domain\Services\SeoGeneratorService;
use Studiobarg\Seo\Infrastructure\Adapters\ConfigSeoableResolver;
use Studiobarg\Seo\Infrastructure\Adapters\ConfigSeoSlugAdapter;
use Studiobarg\Seo\Infrastructure\Adapters\EventingSeoEventPublisher;
use Studiobarg\Seo\Infrastructure\Adapters\LaravelSeoEventPublisher;
use Studiobarg\Seo\Infrastructure\Adapters\MediaModuleSeoMediaAdapter;
use Studiobarg\Seo\Infrastructure\Adapters\NullSeoMediaAdapter;
use Studiobarg\Seo\Infrastructure\Adapters\SlugModuleSeoSlugAdapter;
use Studiobarg\Seo\Infrastructure\Listeners\InvalidateSeoCacheListener;
use Studiobarg\Seo\Infrastructure\Persistence\EloquentSeoMeta;
use Studiobarg\Seo\Infrastructure\Persistence\Repositories\EloquentSeoRepository;
use Studiobarg\Seo\Infrastructure\Services\CachedSeoRepository;
use Studiobarg\Seo\Infrastructure\Services\JsonLdBuilder;
use Studiobarg\Seo\Infrastructure\Services\SitemapGenerator;
use Studiobarg\Seo\Infrastructure\Services\SlugHistoryService;
use Studiobarg\Seo\Presentation\Policies\SeoPolicy as PresentationSeoPolicy;
use Studiobarg\Seo\Presentation\ViewComposers\SeoViewComposer;

final class SeoServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $configPath = __DIR__ . '/../../config/seo.php';
        if (file_exists($configPath)) {
            $this->mergeConfigFrom($configPath, 'seo');
        }

        // Hexagonal Ports & Adapters
        $this->app->singleton(SeoableResolverInterface::class, ConfigSeoableResolver::class);
        $this->app->singleton(\Studiobarg\Seo\Domain\Contracts\SeoPathResolverInterface::class, \Studiobarg\Seo\Infrastructure\Adapters\ConfigSeoPathResolver::class);

        $this->app->bind(SeoSlugPortInterface::class, function ($app) {
            if (
                interface_exists(\Studiobarg\Slug\Domain\Contracts\TransliteratorInterface::class)
                && $app->bound(\Studiobarg\Slug\Domain\Contracts\TransliteratorInterface::class)
            ) {
                return $app->make(SlugModuleSeoSlugAdapter::class);
            }

            return $app->make(ConfigSeoSlugAdapter::class);
        });

        $this->app->bind(SeoMediaPortInterface::class, function ($app) {
            if (class_exists(\Spatie\MediaLibrary\MediaCollections\Models\Media::class)) {
                return $app->make(MediaModuleSeoMediaAdapter::class);
            }

            return $app->make(NullSeoMediaAdapter::class);
        });

        $this->app->bind(SeoEventPublisherInterface::class, function ($app) {
            if (
                interface_exists(\Eventing\Contracts\EventBusInterface::class)
                && $app->bound(\Eventing\Contracts\EventBusInterface::class)
            ) {
                return $app->make(EventingSeoEventPublisher::class);
            }

            return $app->make(LaravelSeoEventPublisher::class);
        });

        // Bind Domain interfaces to Infrastructure implementations
        $this->app->singleton(
            \Studiobarg\Seo\Domain\Contracts\SlugGeneratorInterface::class,
            \Studiobarg\Seo\Infrastructure\Services\LaravelSlugGenerator::class
        );

        $this->app->singleton(
            \Studiobarg\Seo\Domain\Contracts\BaseUrlProviderInterface::class,
            \Studiobarg\Seo\Infrastructure\Services\LaravelBaseUrlProvider::class
        );

        // Bind repository with caching decorator
        $this->app->singleton(EloquentSeoRepository::class);

        $this->app->bind(
            SeoRepositoryInterface::class,
            function ($app) {
                $eloquentRepo = $app->make(EloquentSeoRepository::class);
                return new CachedSeoRepository($eloquentRepo);
            }
        );

        // Domain services
        $this->app->singleton(SeoGeneratorService::class);
        $this->app->singleton(CanonicalResolverService::class);
        $this->app->singleton(\Studiobarg\Seo\Domain\Services\HreflangGeneratorService::class);
        $this->app->singleton(
            \Studiobarg\Seo\Domain\Contracts\TranslationExistenceCheckerInterface::class,
            \Studiobarg\Seo\Infrastructure\Services\TranslationExistenceChecker::class
        );

        // Domain policies
        $this->app->singleton(\Studiobarg\Seo\Domain\Policies\SeoPolicy::class);
        $this->app->singleton(\Studiobarg\Seo\Domain\Policies\ServiceSeoPolicy::class);
        $this->app->singleton(\Studiobarg\Seo\Domain\Policies\PortfolioSeoPolicy::class);

        // Application contracts
        $this->app->singleton(
            \Studiobarg\Seo\Application\Contracts\ServiceSeoDataProviderInterface::class,
            fn ($app) => $app->make(config('seo.service_data_provider') ?: \Studiobarg\Seo\Infrastructure\Adapters\NullServiceSeoDataProvider::class)
        );

        $this->app->singleton(
            \Studiobarg\Seo\Application\Contracts\ServiceSeoUrlResolverInterface::class,
            \Studiobarg\Seo\Infrastructure\Services\LaravelServiceSeoUrlResolver::class
        );

        $this->app->singleton(
            \Studiobarg\Seo\Application\Contracts\LocationSeoDataProviderInterface::class,
            \Studiobarg\Seo\Infrastructure\Adapters\NullLocationSeoDataProvider::class
        );

        $this->app->singleton(
            \Studiobarg\Seo\Application\Contracts\PortfolioSeoUrlResolverInterface::class,
            \Studiobarg\Seo\Infrastructure\Services\LaravelPortfolioUrlResolver::class
        );

        // Infrastructure services
        $this->app->singleton(\Studiobarg\Seo\Infrastructure\Services\SitemapContextRegistry::class);
        $this->app->singleton(JsonLdBuilder::class);
        $this->app->singleton(SitemapGenerator::class);
        $this->app->singleton(SlugHistoryService::class);
        $this->app->singleton(\Studiobarg\Seo\Infrastructure\Queries\ServiceSeoQuery::class);
        $this->app->singleton(\Studiobarg\Seo\Infrastructure\Queries\PortfolioSeoQuery::class);

        // Application handlers
        foreach ([CreateSeoHandler::class, UpdateSeoHandler::class, DeleteSeoHandler::class] as $handler) {
            $this->app->singleton($handler, fn ($app) => new $handler(
                $app->make(SeoRepositoryInterface::class),
                $app->make(SeoEventPublisherInterface::class),
            ));
        }
        $this->app->singleton(GetSeoForPageHandler::class);

        // Application services
        $this->app->singleton(\Studiobarg\Seo\Application\Services\SeoApplicationService::class);
        $this->app->singleton(EntitySeoSyncService::class);
        $this->app->singleton(\Studiobarg\Seo\Application\Services\SeoReadModelBuilder::class);

        $this->app->singleton('seo.renderer', function ($app) {
            return new \Studiobarg\Seo\Infrastructure\Services\SeoRenderer(
                $app->make(SeoRepositoryInterface::class),
                $app->make(\Studiobarg\Seo\Application\Services\SeoReadModelBuilder::class),
                $app->make(JsonLdBuilder::class),
                $app->make(SeoGeneratorService::class),
                $app->make(\Studiobarg\Seo\Domain\Services\HreflangGeneratorService::class),
                $app->make(SeoableResolverInterface::class),
                $app->make(SeoMediaPortInterface::class)
            );
        });
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__ . '/../Infrastructure/Persistence/Migrations');
        $this->loadViewsFrom(__DIR__ . '/../Presentation/Resources/views', 'Seo');
        $this->loadTranslationsFrom(__DIR__ . '/../Presentation/Resources/lang', 'seo');

        Gate::policy(EloquentSeoMeta::class, PresentationSeoPolicy::class);

        $this->bootRateLimiters();
        $this->loadRoutesFrom(__DIR__ . '/../Presentation/Routes/web.php');

        $this->registerPublishables();
        $this->registerCommands();
        $this->registerEventListeners();
        $this->registerBladeDirectives();
        $this->registerViewComposers();
        $this->registerSidebarItem();
    }

    private function registerPublishables(): void
    {
        if (!$this->app->runningInConsole()) {
            return;
        }

        $this->publishes([
            __DIR__ . '/../../config/seo.php' => config_path('seo.php'),
        ], 'seo-config');

        $this->publishes([
            __DIR__ . '/../Infrastructure/Persistence/Migrations' => database_path('migrations'),
        ], 'seo-migrations');

        $this->publishes([
            __DIR__ . '/../Presentation/Resources/views' => resource_path('views/vendor/seo'),
        ], 'seo-views');

        $this->publishes([
            __DIR__ . '/../Presentation/Resources/lang' => lang_path('vendor/seo'),
        ], 'seo-translations');
    }

    private function bootRateLimiters(): void
    {
        RateLimiter::for('seo-api', function (Request $request) {
            $config = (array) config('seo.rate_limits.api', []);
            $maxAttempts = (int) ($config['max_attempts'] ?? 60);
            $decaySeconds = (int) ($config['decay_seconds'] ?? 60);
            $decayMinutes = max(1, (int) ceil($decaySeconds / 60));

            return Limit::perMinutes($decayMinutes, $maxAttempts)
                ->by('seo-api|ip:' . ($request->ip() ?? 'unknown'));
        });
    }

    private function registerSidebarItem(): void
    {
        if (
            interface_exists(\Studiobarg\RolePermission\Domain\Contracts\PermissionRegistryInterface::class)
            && $this->app->bound(\Studiobarg\RolePermission\Domain\Contracts\PermissionRegistryInterface::class)
        ) {
            $registry = $this->app->make(\Studiobarg\RolePermission\Domain\Contracts\PermissionRegistryInterface::class);
            $registry->registerGroup('seo', 'سئو و گزارشات آماری', 'dw-analytics-21');
            $registry->registerMany([
                'manage seo'     => ['group' => 'seo', 'label' => 'مدیریت سئو'],
                'view analytics' => ['group' => 'seo', 'label' => 'مشاهده آمار'],
            ], 'seo');
        }

        if (
            !config('seo.admin_routes_enabled', false)
            || !(bool) config('seo.sidebar.enabled', false)
            || !interface_exists(\Studiobarg\Common\Domain\Contracts\SidebarMenuRegistryInterface::class)
            || !class_exists(\Studiobarg\Common\Application\DTO\SidebarMenuItemDto::class)
            || !$this->app->bound(\Studiobarg\Common\Domain\Contracts\SidebarMenuRegistryInterface::class)
        ) {
            return;
        }

        $permissions = (array) config('seo.permissions.manage', ['manage seo', 'manage-seo']);

        $this->app->make(\Studiobarg\Common\Domain\Contracts\SidebarMenuRegistryInterface::class)->register(
            new \Studiobarg\Common\Application\DTO\SidebarMenuItemDto(
                key: 'seo',
                title: 'سئو سایت',
                icon: 'micon dw dw-search',
                permission: $permissions,
                order: 130,
                children: [
                    new \Studiobarg\Common\Application\DTO\SidebarMenuItemDto(
                        key: 'admin.seo.index',
                        title: 'مشاهده صفحه‌های سئو',
                        route: config('seo.route_name_prefix', 'admin.seo.') . 'index',
                        permission: $permissions
                    ),
                    new \Studiobarg\Common\Application\DTO\SidebarMenuItemDto(
                        key: 'admin.seo.create',
                        title: 'ایجاد سئو اختصاصی',
                        route: config('seo.route_name_prefix', 'admin.seo.') . 'create',
                        permission: $permissions
                    ),
                ]
            )
        );
    }

    private function registerEventListeners(): void
    {
        $listener = new InvalidateSeoCacheListener();

        Event::listen(SeoCreated::class, [$listener, 'handleSeoCreated']);
        Event::listen(SeoUpdated::class, [$listener, 'handleSeoUpdated']);
        Event::listen(SeoDeleted::class, [$listener, 'handleSeoDeleted']);
    }

    private function registerCommands(): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([
                \Studiobarg\Seo\Infrastructure\Console\GenerateSitemapCommand::class,
                \Studiobarg\Seo\Infrastructure\Console\RebuildReadModelsCommand::class,
                \Studiobarg\Seo\Infrastructure\Console\GenerateSeoForEntitiesCommand::class,
                \Studiobarg\Seo\Infrastructure\Console\DebugSeoDataCommand::class,
                \Studiobarg\Seo\Infrastructure\Console\FixSeoContextCommand::class,
                \Studiobarg\Seo\Infrastructure\Console\FixSeoableTypeCommand::class,
            ]);
        }
    }

    private function registerBladeDirectives(): void
    {
        Blade::component('Seo::components.meta', 'seo-meta');

        Blade::directive('seo', function ($expression) {
            $expr = trim((string) $expression);
            if (str_starts_with($expr, '(') && str_ends_with($expr, ')')) {
                $expr = trim(substr($expr, 1, -1));
            }
            if ($expr === '') {
                return "<?php echo app('seo.renderer')->render(null, get_defined_vars()); ?>";
            }
            return "<?php echo app('seo.renderer')->render({$expr}, get_defined_vars()); ?>";
        });
    }

    private function registerViewComposers(): void
    {
        $targets = (array) config('seo.view_composers', []);
        if ($targets !== []) {
            View::composer($targets, SeoViewComposer::class);
        }
    }
}
