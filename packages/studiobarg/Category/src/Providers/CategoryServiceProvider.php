<?php

declare(strict_types=1);

namespace Studiobarg\Category\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Studiobarg\Category\Application\Queries\CategoryQueryRepositoryInterface;
use Studiobarg\Category\Application\Queries\ContextCategoryQueryInterface;
use Studiobarg\Category\Domain\Ports\CategoryContextRegistryInterface;
use Studiobarg\Category\Domain\Ports\CategoryEventPublisherInterface;
use Studiobarg\Category\Domain\Ports\CategoryMediaPortInterface;
use Studiobarg\Category\Domain\Ports\CategorySeoPortInterface;
use Studiobarg\Category\Domain\Ports\CategorySlugPortInterface;
use Studiobarg\Category\Domain\Ports\CategoryUsageReaderInterface;
use Studiobarg\Category\Infrastructure\Queries\ConfiguredCategoryUsageReader;
use Studiobarg\Category\Domain\Repositories\CategoryRepositoryInterface;
use Studiobarg\Category\Domain\Services\CategoryBehaviorService;
use Studiobarg\Category\Infrastructure\Adapters\EventingCategoryEventPublisher;
use Studiobarg\Category\Infrastructure\Adapters\LaravelCategoryEventPublisher;
use Studiobarg\Category\Infrastructure\Adapters\MediaModuleCategoryMediaAdapter;
use Studiobarg\Category\Infrastructure\Adapters\NullCategoryMediaAdapter;
use Studiobarg\Category\Infrastructure\Adapters\NullCategorySeoAdapter;
use Studiobarg\Category\Infrastructure\Adapters\NullCategorySlugAdapter;
use Studiobarg\Category\Infrastructure\Adapters\SeoModuleCategorySeoAdapter;
use Studiobarg\Category\Infrastructure\Adapters\SlugModuleCategorySlugAdapter;
use Studiobarg\Category\Infrastructure\Cache\CategoryCacheInvalidator;
use Studiobarg\Category\Infrastructure\Cache\CategoryCacheService;
use Studiobarg\Category\Infrastructure\EloquentCategory;
use Studiobarg\Category\Infrastructure\Queries\EloquentCategoryQueryRepository;
use Studiobarg\Category\Infrastructure\Queries\EloquentContextCategoryQuery;
use Studiobarg\Category\Infrastructure\Registries\ConfigCategoryContextRegistry;
use Studiobarg\Category\Infrastructure\Repositories\CategoryTranslationRepository;
use Studiobarg\Category\Infrastructure\Repositories\EloquentCategoryRepository;
use Studiobarg\Category\Infrastructure\Services\DefaultCategoryBehaviorService;
use Studiobarg\Category\Presentation\Policies\CategoryPolicy;

final class CategoryServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $configPath = __DIR__ . '/../../config/category.php';
        if (file_exists($configPath)) {
            $this->mergeConfigFrom($configPath, 'category');
        }

        $this->app->singleton(CategoryCacheService::class);
        $this->app->singleton(CategoryCacheInvalidator::class);
        $this->app->singleton(CategoryTranslationRepository::class);

        $this->app->singleton(CategoryContextRegistryInterface::class, static function (): CategoryContextRegistryInterface {
            $configured = (array) config('category.contexts', []);
            return new ConfigCategoryContextRegistry($configured);
        });

        $this->app->singleton(EloquentCategoryRepository::class);
        $this->app->bind(CategoryRepositoryInterface::class, EloquentCategoryRepository::class);

        $this->app->singleton(EloquentCategoryQueryRepository::class);
        $this->app->bind(CategoryQueryRepositoryInterface::class, EloquentCategoryQueryRepository::class);

        $this->app->bind(CategoryUsageReaderInterface::class, ConfiguredCategoryUsageReader::class);
        $this->app->bind(CategoryBehaviorService::class, DefaultCategoryBehaviorService::class);
        $this->app->bind(ContextCategoryQueryInterface::class, EloquentContextCategoryQuery::class);

        // Decoupled Slug integration
        $this->app->bind(CategorySlugPortInterface::class, static function ($app): CategorySlugPortInterface {
            if (
                interface_exists(\Studiobarg\Slug\Domain\Repositories\SlugRepositoryInterface::class)
                && class_exists(\Studiobarg\Slug\Application\Services\EntitySlugSyncService::class)
                && $app->bound(\Studiobarg\Slug\Domain\Repositories\SlugRepositoryInterface::class)
            ) {
                return $app->make(SlugModuleCategorySlugAdapter::class);
            }

            return $app->make(NullCategorySlugAdapter::class);
        });

        // Decoupled SEO integration
        $this->app->bind(CategorySeoPortInterface::class, static function ($app): CategorySeoPortInterface {
            if (
                class_exists(\Studiobarg\Seo\Providers\SeoServiceProvider::class)
                && class_exists(\Studiobarg\Seo\Application\Services\EntitySeoSyncService::class)
                && $app->bound(\Studiobarg\Seo\Application\Services\EntitySeoSyncService::class)
            ) {
                return $app->make(SeoModuleCategorySeoAdapter::class);
            }

            return $app->make(NullCategorySeoAdapter::class);
        });

        // Decoupled Media integration
        $this->app->bind(CategoryMediaPortInterface::class, static function ($app): CategoryMediaPortInterface {
            if (interface_exists(\Studiobarg\Media\Domain\Contracts\MediaStorageInterface::class)
                && $app->bound(\Studiobarg\Media\Domain\Contracts\MediaStorageInterface::class)) {
                return $app->make(MediaModuleCategoryMediaAdapter::class);
            }

            return $app->make(NullCategoryMediaAdapter::class);
        });

        // Decoupled Eventing integration
        $this->app->bind(CategoryEventPublisherInterface::class, static function ($app): CategoryEventPublisherInterface {
            if (
                interface_exists(\Eventing\Contracts\EventBusInterface::class)
                && $app->bound(\Eventing\Contracts\EventBusInterface::class)
            ) {
                return $app->make(EventingCategoryEventPublisher::class);
            }

            return $app->make(LaravelCategoryEventPublisher::class);
        });

        // Legacy Article sidebar compatibility (guarded so Category remains 100% standalone)
        if (
            interface_exists(\Studiobarg\Article\Application\Repositories\SidebarCategoryRepositoryInterface::class)
            && class_exists(\Studiobarg\Category\Infrastructure\Repositories\EloquentSidebarCategoryRepository::class)
        ) {
            $this->app->bind(
                \Studiobarg\Article\Application\Repositories\SidebarCategoryRepositoryInterface::class,
                \Studiobarg\Category\Infrastructure\Repositories\EloquentSidebarCategoryRepository::class,
            );
        }

        Gate::policy(EloquentCategory::class, CategoryPolicy::class);

        $this->app->register(EventCategoryServiceProvider::class);

        if (
            interface_exists(\Eventing\Contracts\EventRegistrarInterface::class)
            && class_exists(\Eventing\EventBus\SyncEventBus::class)
        ) {
            $this->app->register(EventCategoryIntegrationServiceProvider::class);
        }
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__ . '/../Infrastructure/Database/Migrations');
        $this->loadViewsFrom(__DIR__ . '/../Presentation/Resources/Views', 'Category');
        $this->loadTranslationsFrom(__DIR__ . '/../Presentation/Resources/lang', 'category');
        if (config('category.admin_routes_enabled', false)) {
            $this->loadRoutesFrom(__DIR__ . '/../Routes/web.php');
        }

        $this->bootRateLimiters();
        $this->registerPublishables();
        $this->bootOptionalIntegrations();
    }

    private function bootRateLimiters(): void
    {
        RateLimiter::for('category-admin', static function (Request $request): Limit {
            $config = (array) config('category.rate_limits.admin', []);
            $maxAttempts = max(1, (int) ($config['max_attempts'] ?? 60));
            $decaySeconds = max(1, (int) ($config['decay_seconds'] ?? 60));
            $decayMinutes = max(1, (int) ceil($decaySeconds / 60));

            $key = 'category-admin|ip:' . ($request->ip() ?? 'unknown');
            if ($request->user()) {
                $key .= '|user:' . (string) $request->user()->getAuthIdentifier();
            }

            return Limit::perMinutes($decayMinutes, $maxAttempts)->by($key);
        });
    }

    private function registerPublishables(): void
    {
        if (!$this->app->runningInConsole()) {
            return;
        }

        $this->publishes([
            __DIR__ . '/../../config/category.php' => config_path('category.php'),
        ], 'category-config');

        $this->publishes([
            __DIR__ . '/../Infrastructure/Database/Migrations' => database_path('migrations'),
        ], 'category-migrations');

        $this->publishes([
            __DIR__ . '/../Presentation/Resources/Views' => resource_path('views/vendor/category'),
        ], 'category-views');

        $this->publishes([
            __DIR__ . '/../Presentation/Resources/lang' => lang_path('vendor/category'),
        ], 'category-translations');
    }

    private function bootOptionalIntegrations(): void
    {
        if (
            interface_exists(\Studiobarg\RolePermission\Domain\Contracts\PermissionRegistryInterface::class)
            && $this->app->bound(\Studiobarg\RolePermission\Domain\Contracts\PermissionRegistryInterface::class)
        ) {
            $registry = $this->app->make(\Studiobarg\RolePermission\Domain\Contracts\PermissionRegistryInterface::class);
            $registry->registerGroup('content', 'مدیریت محتوا، مقالات و پست‌ها', 'dw-file');
            $registry->registerMany([
                'manage categories' => ['group' => 'content', 'label' => 'مدیریت دسته‌بندی‌ها'],
            ], 'content');
        }

        if (
            config('category.admin_routes_enabled', false)
            && (bool) config('category.sidebar.enabled', true)
            && interface_exists(\Studiobarg\Common\Domain\Contracts\SidebarMenuRegistryInterface::class)
            && class_exists(\Studiobarg\Common\Application\DTO\SidebarMenuItemDto::class)
            && $this->app->bound(\Studiobarg\Common\Domain\Contracts\SidebarMenuRegistryInterface::class)
        ) {
            $provider = new \Studiobarg\Category\Infrastructure\Sidebar\CategorySidebarMenuProvider();
            $this->app->make(\Studiobarg\Common\Domain\Contracts\SidebarMenuRegistryInterface::class)
                ->register($provider->getMenuItem());
        }

        if (
            interface_exists(\Studiobarg\SeoMonitor\Domain\Ports\SeoMonitorSourceRegistryInterface::class)
            && class_exists(\Studiobarg\SeoMonitor\Application\DTOs\AuditableContentSource::class)
            && $this->app->bound(\Studiobarg\SeoMonitor\Domain\Ports\SeoMonitorSourceRegistryInterface::class)
        ) {
            $this->app->make(\Studiobarg\SeoMonitor\Domain\Ports\SeoMonitorSourceRegistryInterface::class)->register(
                new \Studiobarg\SeoMonitor\Application\DTOs\AuditableContentSource(
                    context: 'category',
                    label: 'دسته‌بندی‌ها',
                )
            );
        }
    }
}
