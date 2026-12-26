<?php

declare(strict_types=1);

namespace Studiobarg\Article\Infrastructure\Providers;

use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;
use Studiobarg\Article\Application\Commands\CreateArticleCommand;
use Studiobarg\Article\Application\Commands\UpdateArticleCommand;
use Studiobarg\Article\Application\Handlers\CreateArticleHandler;
use Studiobarg\Article\Application\Handlers\UpdateArticleHandler;
use Studiobarg\Article\Application\Repositories\ArticleReadModelInterface;
use Studiobarg\Article\Infrastructure\Repositories\CachedArticleReadModel;
use Studiobarg\Article\Infrastructure\Cache\ArticleCacheManager;
use Studiobarg\Article\Application\Services\EventDispatcherInterface;
use Studiobarg\Article\Application\Services\RelationshipLoaderInterface;
use Studiobarg\Article\Application\Services\SeoServiceInterface;
use Studiobarg\Article\Application\Repositories\HomeLatestArticlesReadModelInterface;
use Studiobarg\Article\Application\Repositories\NullSidebarCategoryRepository;
use Studiobarg\Article\Application\Repositories\SidebarCategoryRepositoryInterface;
use Studiobarg\Article\Infrastructure\Repositories\EloquentArticleReadModel;
use Studiobarg\Category\Application\Queries\ContextCategoryQueryInterface;
use Studiobarg\Category\Application\Queries\NullContextCategoryQuery;
use Studiobarg\Article\Domain\Interfaces\ArticleRepositoryInterface;
use Studiobarg\Article\Domain\Interfaces\ArticleFaqProvider;
use Studiobarg\Article\Domain\Interfaces\SpecialOfferProvider;
use Studiobarg\Article\Domain\Interfaces\PortfolioProvider;
use Studiobarg\Article\Domain\Services\LoggerInterface;
use Studiobarg\Article\Domain\Events\ArticleCreated;
use Studiobarg\Article\Domain\Events\ArticleUpdated;
use Studiobarg\Article\Domain\Events\ArticlePublished;
use Studiobarg\Article\Domain\Events\ArticleDeleted;
use Studiobarg\Article\Infrastructure\Repositories\ArticleRepository;
use Studiobarg\Article\Infrastructure\Repositories\EloquentHomeLatestArticlesReadModel;
use Studiobarg\Article\Infrastructure\Services\LaravelEventDispatcher;
use Studiobarg\Article\Infrastructure\Services\LaravelLogger;
use Studiobarg\Article\Infrastructure\Services\ArticleRelationshipLoader;
use Studiobarg\Article\Infrastructure\Persistence\Eloquent\Services\EloquentSeoService;
use Studiobarg\Article\Infrastructure\Listeners\ArticleEventListener;
use Studiobarg\Article\Infrastructure\Providers\EventArticleIntegrationServiceProvider;
use Studiobarg\Article\Infrastructure\Models\ArticleModel;
use Studiobarg\Article\Infrastructure\Models\Tag;
use Studiobarg\Article\Infrastructure\Models\TagTranslation;
use Studiobarg\Article\Presentation\Policies\ArticlePolicy;
use Studiobarg\Article\Infrastructure\Models\ArticleTranslationModel;
use Studiobarg\Article\Infrastructure\Observers\ArticleObserver;
use Studiobarg\Article\Infrastructure\Observers\ArticleTranslationObserver;
use Studiobarg\Article\Presentation\Http\ViewComposers\ArticleCategoryComposer;
use Studiobarg\Article\Presentation\Http\ViewComposers\ArticleAuthorComposer;
use Studiobarg\Article\Presentation\Http\ViewComposers\ArticleSidebarComposer;
use Studiobarg\Common\Application\Bus\CommandBusInterface;

class ArticleServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Merge configuration
        $this->mergeConfigFrom(__DIR__ . '/../../config/config.php', 'article');
        if (config('article.routes.api', false)) {
            $this->loadRoutesFrom(__DIR__ . '/../../Presentation/Routes/api.php');
        }
        if (config('article.routes.admin', false)) {
            $this->loadRoutesFrom(__DIR__ . '/../../Presentation/Routes/admin.php');
        }
        // Load views
        $this->loadViewsFrom(__DIR__ . '/../../Presentation/Http/Views', 'article');

        if (config('article.load_migrations', false)) {
            $this->loadMigrationsFrom(__DIR__ . '/../Database/Migrations');
            // Keep the original migration filename and protect existing foreign keys.
            // A disabled integration is not recorded as an applied migration.
            if (config('article.host_content_links', false)) {
                $this->loadMigrationsFrom(__DIR__ . '/../Database/HostMigrations');
            }
        }
        $this->app->bind(
            \Studiobarg\Common\Application\Contracts\RelatedContentQueryInterface::class,
            \Studiobarg\Article\Infrastructure\Adapters\EloquentRelatedContentQuery::class
        );
        // Repository bindings
        $this->app->bind(ArticleRepositoryInterface::class, ArticleRepository::class);
        $this->app->bind(HomeLatestArticlesReadModelInterface::class, EloquentHomeLatestArticlesReadModel::class);

        // SidebarCategoryRepository: Null Object is the default.
        // CategoryServiceProvider binds the real implementation when the Category module is present.
        $this->app->bindIf(SidebarCategoryRepositoryInterface::class, NullSidebarCategoryRepository::class);

        // General context-aware category query (used by ArticleSidebarComposer via ContextCategoryQueryInterface).
        // CategoryServiceProvider overrides this with EloquentContextCategoryQuery when present.
        $this->app->bindIf(ContextCategoryQueryInterface::class, NullContextCategoryQuery::class);

        // Provider bindings (all use ArticleProvider)
        $this->app->bind(ArticleFaqProvider::class, ArticleProvider::class);
        $this->app->bind(SpecialOfferProvider::class, ArticleProvider::class);
        $this->app->bind(PortfolioProvider::class, ArticleProvider::class);
        $this->app->bind(ArticleReadModelInterface::class, EloquentArticleReadModel::class);

        // Service bindings
        $this->app->bind(EventDispatcherInterface::class, LaravelEventDispatcher::class);
        $this->app->bind(LoggerInterface::class, LaravelLogger::class);
        $this->app->bind(RelationshipLoaderInterface::class, ArticleRelationshipLoader::class);
        $this->app->bind(SeoServiceInterface::class, EloquentSeoService::class);

        $this->app->singleton(ArticleReadModelInterface::class, function ($app) {
            return new CachedArticleReadModel(
                inner: $app->make(EloquentArticleReadModel::class),
                cacheManager: $app->make(ArticleCacheManager::class)
            );
        });

        $this->app->singleton(\Studiobarg\Article\Application\Services\EditorJsSanitizer::class);
        $this->app->singleton(\Studiobarg\Article\Application\Services\ArticleContentRenderer::class);

        // Decoupled Article Contracts & Adapters
        $this->app->bind(
            \Studiobarg\Article\Domain\Contracts\ArticleSlugResolverInterface::class,
            \Studiobarg\Article\Infrastructure\Services\EloquentArticleSlugResolver::class
        );
        $this->app->bind(
            \Studiobarg\Article\Domain\Contracts\ArticleAuthorProviderInterface::class,
            \Studiobarg\Article\Infrastructure\Adapters\EloquentArticleAuthorProvider::class
        );
        $this->app->bind(
            \Studiobarg\Article\Domain\Contracts\ArticleCategoryQueryInterface::class,
            \Studiobarg\Article\Infrastructure\Adapters\EloquentArticleCategoryAdapter::class
        );
        $this->app->bind(
            \Studiobarg\Article\Domain\Contracts\ArticleSeoServiceInterface::class,
            \Studiobarg\Article\Infrastructure\Adapters\ArticleSeoAdapter::class
        );
        $this->app->bind(
            \Studiobarg\Article\Domain\Contracts\ArticleCommentSchemaInterface::class,
            \Studiobarg\Article\Infrastructure\Adapters\NullArticleCommentSchemaAdapter::class
        );
        $this->app->bind(
            \Studiobarg\Article\Domain\Contracts\ArticleMediaResolverInterface::class,
            \Studiobarg\Article\Infrastructure\Adapters\ArticleMediaResolver::class
        );
        $this->app->bind(
            \Studiobarg\Article\Domain\Contracts\ArticleTagProviderInterface::class,
            \Studiobarg\Article\Infrastructure\Adapters\TagModuleAdapter::class
        );

        // 'tag' is a global route parameter binding; don't claim it in an unrelated host.
        if (config('article.routes.admin', false) || config('article.routes.front', false)) {
            $this->registerRouteBindings();
        }

        // Register domain event listeners
        $this->registerEventListeners();

        $this->app->register(EventArticleIntegrationServiceProvider::class);

        // Register view composers
        $this->registerViewComposers();

        // Policy registration
        Gate::policy(ArticleModel::class, ArticlePolicy::class);
    }

    public function boot(CommandBusInterface $bus): void
    {
        if ($this->app->bound(\Studiobarg\Tag\Domain\Ports\TaggableResolverInterface::class)) {
            $this->app->make(\Studiobarg\Tag\Domain\Ports\TaggableResolverInterface::class)
                ->register('article', \Studiobarg\Article\Infrastructure\Models\ArticleModel::class);
        }

        if ($this->app->runningInConsole()) {
            $this->commands([\Studiobarg\Article\Console\Commands\PublishScheduledArticles::class]);
            $this->publishes([
                __DIR__ . '/../../config/config.php' => config_path('article.php'),
            ], 'article-config');
            if (config('article.schedule_enabled', false)) {
                $this->callAfterResolving(\Illuminate\Console\Scheduling\Schedule::class, function ($schedule) {
                    $schedule->command('article:publish-scheduled')->everyMinute()->withoutOverlapping();
                });
            }
        }

        // Register sidebar menu
        if (config('article.sidebar_enabled', false)) {
            $this->registerSidebarMenu();
        }

        $bus->register(
            CreateArticleCommand::class,
            CreateArticleHandler::class
        );

        $bus->register(
            UpdateArticleCommand::class,
            UpdateArticleHandler::class
        );

        ArticleModel::observe(ArticleObserver::class);
        ArticleTranslationModel::observe(ArticleTranslationObserver::class);

        if (config('article.routes.front', false)) {
            Route::prefix('{locale}')
                ->middleware(['web', 'set.locale'])
                ->group(__DIR__ . '/../../Presentation/Routes/front.php');
        }


        // Load translations
        if (is_dir(__DIR__ . '/../../Presentation/Lang')) {
            $this->loadTranslationsFrom(__DIR__ . '/../../Presentation/Lang', 'article');
        }

        \Illuminate\Support\Facades\Blade::component('article::components.content', 'article-content');

        $this->registerSeoContext();

        if ($this->app->bound(\Studiobarg\Seo\Infrastructure\Services\SitemapContextRegistry::class)) {
            $this->app->make(\Studiobarg\Seo\Infrastructure\Services\SitemapContextRegistry::class)->register(
                'article',
                $this->app->make(\Studiobarg\Article\Infrastructure\Adapters\ArticleSitemapUrlResolver::class),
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
                    context: 'article',
                    label: 'مقالات',
                )
            );
        }

        if (
            interface_exists(\Studiobarg\RolePermission\Domain\Contracts\PermissionRegistryInterface::class)
            && $this->app->bound(\Studiobarg\RolePermission\Domain\Contracts\PermissionRegistryInterface::class)
        ) {
            $registry = $this->app->make(\Studiobarg\RolePermission\Domain\Contracts\PermissionRegistryInterface::class);
            $registry->registerGroup('content', 'مدیریت محتوا، مقالات و پست‌ها', 'dw-file');
            $registry->registerMany([
                'manage content'  => ['group' => 'content', 'label' => 'مدیریت محتوا'],
                'manage articles' => ['group' => 'content', 'label' => 'مدیریت مقالات'],
                'manage own post' => ['group' => 'content', 'label' => 'مدیریت نوشته‌های خود'],
            ], 'content');
        }

        if ($this->app->bound(\Studiobarg\Dashboard\Domain\Contracts\DashboardMetricRegistryInterface::class)) {
            $this->app->make(\Studiobarg\Dashboard\Domain\Contracts\DashboardMetricRegistryInterface::class)
                ->registerProvider($this->app->make(\Studiobarg\Article\Infrastructure\Adapters\ArticleDashboardMetricProvider::class));
        }

        if (
            interface_exists(\Studiobarg\Category\Domain\Ports\CategoryContextRegistryInterface::class)
            && $this->app->bound(\Studiobarg\Category\Domain\Ports\CategoryContextRegistryInterface::class)
        ) {
            $this->app->make(\Studiobarg\Category\Domain\Ports\CategoryContextRegistryInterface::class)
                ->register('blog', 'بلاگ');
        }
    }

    /** Register only missing article-specific SEO configuration; host overrides win. */
    private function registerSeoContext(): void
    {
        $contexts = (array) config('seo.contexts', []);
        if (!in_array('article', $contexts, true)) {
            config(['seo.contexts' => [...$contexts, 'article']]);
        }

        $defaults = [
            'seo.seoables.article' => [
                'model' => ArticleModel::class,
                'context' => 'article',
                'schema_type' => 'article',
                'priority' => 0.8,
                'changefreq' => 'monthly',
                'path_prefix' => '/articles',
                'param_keys' => ['article'],
                'path_segments' => ['articles', 'article'],
            ],
            'seo.path_prefixes.article' => 'articles',
            'seo.translation_sources.article' => [
                'table' => 'article_translations', 'fk' => 'article_id', 'base_table' => 'articles',
            ],
            'seo.publication_sources.article' => [
                'table' => 'articles', 'key' => 'id', 'status' => 'status',
                'published_value' => 'published', 'published_at' => 'published_at',
                'scheduled_at' => 'scheduled_at', 'deleted_at' => 'deleted_at',
            ],
            'seo.redirects.path_map.articles' => 'article',
        ];
        foreach ($defaults as $key => $value) {
            if (!config()->has($key)) {
                config([$key => $value]);
            }
        }
    }

    private function registerRouteBindings(): void
    {
        Route::bind('tag', function ($value) {
            $tagProvider = app(\Studiobarg\Article\Domain\Contracts\ArticleTagProviderInterface::class);
            $segmentLocale = request()->segment(1);
            $supported = (array) config('locale.supported', ['fa', 'en']);
            $locale = (string) (request()->route('locale')
                ?? (in_array($segmentLocale, $supported, true) ? $segmentLocale : null)
                ?? app()->getLocale());
            return $tagProvider->resolveRouteBinding($value, $locale);
        });
    }

    private function registerEventListeners(): void
    {
        $listener = ArticleEventListener::class;
        Event::listen(ArticleCreated::class, [$listener, 'handleArticleCreated']);
        Event::listen(ArticleUpdated::class, [$listener, 'handleArticleUpdated']);
        Event::listen(ArticlePublished::class, [$listener, 'handleArticlePublished']);
        Event::listen(ArticleDeleted::class, [$listener, 'handleArticleDeleted']);
    }

    private function registerViewComposers(): void
    {
        // Bind data only where the current views actually consume it. A listing
        // card or nested partial must not repeat sidebar/author/category queries.
        view()->composer([
            'article::admin.article.index',
            'article::admin.article.show',
            'article::admin.article.partials.editor-sidebar',
        ], ArticleCategoryComposer::class);
        view()->composer('article::admin.article.index', ArticleAuthorComposer::class);
        view()->composer('article::front.article.partials.sidebar', ArticleSidebarComposer::class);
    }

    private function registerSidebarMenu(): void
    {
        if ($this->app->bound(\Studiobarg\Common\Domain\Contracts\SidebarMenuRegistryInterface::class)) {
            $provider = new \Studiobarg\Article\Infrastructure\Sidebar\ArticleSidebarMenuProvider();
            $this->app->make(\Studiobarg\Common\Domain\Contracts\SidebarMenuRegistryInterface::class)
                ->register($provider->getMenuItem());
        }
    }
}
