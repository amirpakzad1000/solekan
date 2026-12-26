<?php

declare(strict_types=1);

namespace Studiobarg\Tag\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Studiobarg\Tag\Domain\Ports\TaggableResolverInterface;
use Studiobarg\Tag\Domain\Ports\TagContentPortInterface;
use Studiobarg\Tag\Domain\Ports\TagSlugGridPortInterface;
use Studiobarg\Tag\Infrastructure\Adapters\ArticleModuleTagContentAdapter;
use Studiobarg\Tag\Infrastructure\Adapters\NullTagContentAdapter;
use Studiobarg\Tag\Domain\Ports\TagEventPublisherInterface;
use Studiobarg\Tag\Domain\Ports\TagSlugPortInterface;
use Studiobarg\Tag\Domain\Repositories\TagRepositoryInterface;
use Studiobarg\Tag\Infrastructure\Adapters\EloquentTaggableResolver;
use Studiobarg\Tag\Infrastructure\Adapters\EventingTagEventPublisher;
use Studiobarg\Tag\Infrastructure\Adapters\LaravelTagEventPublisher;
use Studiobarg\Tag\Infrastructure\Adapters\NullTagSlugAdapter;
use Studiobarg\Tag\Infrastructure\Adapters\SlugModuleTagSlugAdapter;
use Studiobarg\Tag\Infrastructure\Cache\TagCacheManager;
use Studiobarg\Tag\Infrastructure\Models\TagModel;
use Studiobarg\Tag\Infrastructure\Persistence\EloquentTagRepository;
use Studiobarg\Tag\Presentation\Policies\TagPolicy;

final class TagServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $configPath = __DIR__ . '/../../config/tag.php';
        if (file_exists($configPath)) {
            $this->mergeConfigFrom($configPath, 'tag');
        }

        $this->app->bindIf(TagRepositoryInterface::class, EloquentTagRepository::class);
        $this->app->singleton(TagCacheManager::class);
        $this->app->singletonIf(TaggableResolverInterface::class, EloquentTaggableResolver::class);
        $this->app->bindIf(TagContentPortInterface::class, function ($app): TagContentPortInterface {
            if (class_exists(\Studiobarg\Article\Infrastructure\Models\ArticleModel::class)
                && $app->bound(\Studiobarg\Article\Application\Services\ArticleApplicationService::class)) {
                return $app->make(ArticleModuleTagContentAdapter::class);
            }

            return $app->make(NullTagContentAdapter::class);
        });

        // Decoupled Slug integration via Port & Adapter
        $this->app->bindIf(TagSlugPortInterface::class, function ($app) {
            if (
                interface_exists(\Studiobarg\Slug\Application\Services\SlugServiceInterface::class)
                && interface_exists(\Studiobarg\Slug\Domain\Repositories\SlugRepositoryInterface::class)
                && class_exists(\Studiobarg\Slug\Application\Services\EntitySlugSyncService::class)
                && $app->bound(\Studiobarg\Slug\Domain\Repositories\SlugRepositoryInterface::class)
                && $app->bound(\Studiobarg\Slug\Application\Services\SlugServiceInterface::class)
            ) {
                return $app->make(SlugModuleTagSlugAdapter::class);
            }

            return $app->make(NullTagSlugAdapter::class);
        });

        $this->app->bindIf(TagSlugGridPortInterface::class, function ($app): TagSlugGridPortInterface {
            $slug = $app->make(TagSlugPortInterface::class);
            return $slug instanceof TagSlugGridPortInterface ? $slug : new NullTagSlugAdapter();
        });

        // Decoupled Eventing integration via Port & Adapter
        $this->app->bindIf(TagEventPublisherInterface::class, function ($app) {
            if (
                interface_exists(\Eventing\Contracts\EventBusInterface::class)
                && $app->bound(\Eventing\Contracts\EventBusInterface::class)
            ) {
                return $app->make(EventingTagEventPublisher::class);
            }

            return $app->make(LaravelTagEventPublisher::class);
        });

        Gate::policy(TagModel::class, TagPolicy::class);

        if (
            interface_exists(\Eventing\Contracts\EventRegistrarInterface::class)
            && class_exists(\Eventing\EventBus\SyncEventBus::class)
        ) {
            $this->app->register(TagEventServiceProvider::class);
        }
    }

    public function boot(): void
    {
        if (config('tag.load_migrations', true)) {
            $this->loadMigrationsFrom(__DIR__ . '/../Infrastructure/Database/Migrations');
        }
        if (config('tag.admin_routes_enabled', false)) {
            $this->loadRoutesFrom(__DIR__ . '/../Presentation/Routes/admin.php');
            $this->bootRateLimiters();
        }
        $this->loadViewsFrom(__DIR__ . '/../Presentation/Resources/Views', 'Tag');
        $this->loadTranslationsFrom(__DIR__ . '/../Presentation/Resources/lang', 'tag');

        $this->bootMorphMap();
        $this->registerPublishables();
        $this->bootOptionalIntegrations();
    }

    private function bootMorphMap(): void
    {
        $resolver = $this->app->make(TaggableResolverInterface::class);
        if ($resolver instanceof EloquentTaggableResolver) {
            $map = $resolver->morphMap();
            if ($map !== []) {
                Relation::morphMap($map);
            }
        }
    }

    private function registerPublishables(): void
    {
        if (!$this->app->runningInConsole()) {
            return;
        }

        $this->publishes([
            __DIR__ . '/../../config/tag.php' => config_path('tag.php'),
        ], 'tag-config');

        $this->publishes([
            __DIR__ . '/../Infrastructure/Database/Migrations' => database_path('migrations'),
        ], 'tag-migrations');

        $this->publishes([
            __DIR__ . '/../Presentation/Resources/Views' => resource_path('views/vendor/tag'),
        ], 'tag-views');

        $this->publishes([
            __DIR__ . '/../Presentation/Resources/lang' => lang_path('vendor/tag'),
        ], 'tag-translations');
    }

    private function bootOptionalIntegrations(): void
    {
        if (
            config('tag.admin_routes_enabled', false)
            && interface_exists(\Studiobarg\RolePermission\Domain\Contracts\PermissionRegistryInterface::class)
            && $this->app->bound(\Studiobarg\RolePermission\Domain\Contracts\PermissionRegistryInterface::class)
        ) {
            $registry = $this->app->make(\Studiobarg\RolePermission\Domain\Contracts\PermissionRegistryInterface::class);
            $registry->registerGroup('content', 'مدیریت محتوا، مقالات و پست‌ها', 'dw-file');
            $registry->registerMany([
                'manage tags' => ['group' => 'content', 'label' => 'مدیریت برچسب‌ها'],
            ], 'content');
        }

        if (
            config('tag.admin_routes_enabled', false)
            && (bool) config('tag.sidebar.enabled', false)
            && interface_exists(\Studiobarg\Common\Domain\Contracts\SidebarMenuRegistryInterface::class)
            && class_exists(\Studiobarg\Common\Application\DTO\SidebarMenuItemDto::class)
            && $this->app->bound(\Studiobarg\Common\Domain\Contracts\SidebarMenuRegistryInterface::class)
        ) {
            $this->app->make(\Studiobarg\Common\Domain\Contracts\SidebarMenuRegistryInterface::class)->register(
                new \Studiobarg\Common\Application\DTO\SidebarMenuItemDto(
                    key: 'tags',
                    title: __('tag::tag.title'),
                    icon: 'micon dw dw-tag',
                    permission: (array) config('tag.permissions.manage', ['manage tags', 'manage content']),
                    order: 65,
                    children: [
                        new \Studiobarg\Common\Application\DTO\SidebarMenuItemDto(
                            key: 'admin.tags.index',
                            title: __('tag::tag.list_title'),
                            route: (string) config('tag.route_name_prefix', 'admin.') . 'tags.index',
                            permission: (array) config('tag.permissions.manage', ['manage tags', 'manage content'])
                        ),
                    ]
                )
            );
        }

        if (
            interface_exists(\Studiobarg\SeoMonitor\Domain\Ports\SeoMonitorSourceRegistryInterface::class)
            && class_exists(\Studiobarg\SeoMonitor\Application\DTOs\AuditableContentSource::class)
            && $this->app->bound(\Studiobarg\SeoMonitor\Domain\Ports\SeoMonitorSourceRegistryInterface::class)
        ) {
            $this->app->make(\Studiobarg\SeoMonitor\Domain\Ports\SeoMonitorSourceRegistryInterface::class)->register(
                new \Studiobarg\SeoMonitor\Application\DTOs\AuditableContentSource(
                    context: 'tag',
                    label: 'برچسب‌ها',
                )
            );
        }
    }

    private function bootRateLimiters(): void
    {
        RateLimiter::for('tag-quick-store', function (Request $request) {
            $config = (array) config('tag.rate_limits.quick_store', []);
            $maxAttempts = (int) ($config['max_attempts'] ?? 30);
            $decaySeconds = (int) ($config['decay_seconds'] ?? 60);
            $decayMinutes = max(1, (int) ceil($decaySeconds / 60));

            $key = 'tag-quick-store|ip:' . ($request->ip() ?? 'unknown');
            if ($request->user()) {
                $key .= '|user:' . (string) $request->user()->getAuthIdentifier();
            }

            return Limit::perMinutes($decayMinutes, $maxAttempts)->by($key);
        });
    }
}
