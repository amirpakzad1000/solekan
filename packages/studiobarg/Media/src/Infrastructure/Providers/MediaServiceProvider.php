<?php

declare(strict_types=1);

namespace Studiobarg\Media\Infrastructure\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Studiobarg\Media\Application\Handlers\DeleteMediaHandler;
use Studiobarg\Media\Application\Handlers\GetMediaHandler;
use Studiobarg\Media\Application\Handlers\ListMediaHandler;
use Studiobarg\Media\Application\Handlers\ReplaceMediaHandler;
use Studiobarg\Media\Application\Handlers\UpdateMediaHandler;
use Studiobarg\Media\Application\Handlers\UploadMediaHandler;
use Studiobarg\Media\Application\Listeners\DispatchProcessMediaJob;
use Studiobarg\Media\Application\Listeners\HandleDeadLetterMedia;
use Studiobarg\Media\Application\Listeners\NotifyUploadComplete;
use Studiobarg\Media\Application\Listeners\PurgeMediaCache;
use Studiobarg\Media\Application\Listeners\UpdateMediaIndex;
use Studiobarg\Media\Application\Services\ChunkedMediaUploadService;
use Studiobarg\Media\Application\Services\MediaCollectionCleanupInterface;
use Studiobarg\Media\Application\Services\PublicMediaUrlResolverInterface;
use Studiobarg\Media\Domain\Ports\MediaAttachableResolverInterface;
use Studiobarg\Media\Domain\Contracts\MediaProcessorInterface;
use Studiobarg\Media\Domain\Contracts\MediaRepositoryInterface;
use Studiobarg\Media\Domain\Contracts\MediaStorageInterface;
use Studiobarg\Media\Domain\Ports\MediaUploaderResolverInterface;
use Studiobarg\Media\Domain\Contracts\MediaUrlResolverInterface;
use Studiobarg\Media\Domain\Events\MediaDeleted;
use Studiobarg\Media\Domain\Events\MediaProcessed;
use Studiobarg\Media\Domain\Events\MediaProcessingFailed;
use Studiobarg\Media\Domain\Events\MediaUploaded;
use Studiobarg\Media\Domain\Events\MediaUploadRequested;
use Studiobarg\Media\Domain\Services\MediaValidator;
use Studiobarg\Media\Infrastructure\Adapters\EloquentAttachableResolver;
use Studiobarg\Media\Infrastructure\Adapters\LaravelUploaderResolver;
use Studiobarg\Media\Infrastructure\Adapters\SpatieMediaAdapter;
use Studiobarg\Media\Infrastructure\Persistence\Models\MediaModel;
use Studiobarg\Media\Infrastructure\Persistence\Queries\EloquentMediaQueryService;
use Studiobarg\Media\Infrastructure\Persistence\Repositories\EloquentMediaRepository;
use Studiobarg\Media\Infrastructure\Processors\DocumentProcessor;
use Studiobarg\Media\Infrastructure\Processors\ImageProcessor;
use Studiobarg\Media\Infrastructure\Processors\MediaProcessorRegistry;
use Studiobarg\Media\Infrastructure\Processors\NullProcessor;
use Studiobarg\Media\Infrastructure\Processors\VideoProcessor;
use Studiobarg\Media\Infrastructure\Services\CdnMediaUrlResolver;
use Studiobarg\Media\Infrastructure\Services\ImageOptimizerService;
use Studiobarg\Media\Infrastructure\Services\PublicMediaUrlResolver;
use Studiobarg\Media\Infrastructure\Services\SpatieCollectionCleanupService;
use Studiobarg\Media\Infrastructure\Services\SpatieUrlResolver;
use Studiobarg\Media\Infrastructure\Services\VideoCompressorService;
use Studiobarg\Media\Infrastructure\Support\PathGenerator\ModulesPathGenerator;
use Studiobarg\Media\Presentation\Policies\MediaPolicy;

class MediaServiceProvider extends ServiceProvider
{
    /**
     * @var array<class-string, array<int, class-string>>
     */
    protected array $listen = [
        MediaUploadRequested::class => [
            DispatchProcessMediaJob::class,
        ],
        MediaUploaded::class => [
            NotifyUploadComplete::class,
        ],
        MediaProcessed::class => [
            UpdateMediaIndex::class,
        ],
        MediaDeleted::class => [
            PurgeMediaCache::class,
        ],
        MediaProcessingFailed::class => [
            HandleDeadLetterMedia::class,
        ],
    ];

    public function register(): void
    {
        $configPath = __DIR__ . '/../../config/media.php';
        if (file_exists($configPath)) {
            $this->mergeConfigFrom($configPath, 'media');
        }

        // Force Spatie Media Library to use our MediaModel
        $this->app->bind(
            \Spatie\MediaLibrary\MediaCollections\Models\Media::class,
            MediaModel::class
        );
        config(['media-library.media_model' => MediaModel::class]);

        // Hexagonal Ports -> Adapters
        $this->app->singleton(MediaAttachableResolverInterface::class, EloquentAttachableResolver::class);
        $this->app->singleton(MediaUploaderResolverInterface::class, LaravelUploaderResolver::class);
        $this->app->singleton(MediaCollectionCleanupInterface::class, SpatieCollectionCleanupService::class);

        // Domain & Storage services
        $this->app->singleton(MediaValidator::class);
        $this->app->singleton(SpatieMediaAdapter::class);
        $this->app->singleton(MediaStorageInterface::class, SpatieMediaAdapter::class);
        $this->app->singleton(SpatieUrlResolver::class);

        $this->app->singleton(MediaUrlResolverInterface::class, function ($app) {
            $inner = $app->make(SpatieUrlResolver::class);
            $cdnUrl = config('media.cdn_url');

            return new CdnMediaUrlResolver($inner, is_string($cdnUrl) ? $cdnUrl : null);
        });

        $this->app->singleton(CdnMediaUrlResolver::class, fn ($app) => $app->make(MediaUrlResolverInterface::class));
        $this->app->singleton(ChunkedMediaUploadService::class);
        $this->app->singleton(PublicMediaUrlResolverInterface::class, PublicMediaUrlResolver::class);

        // Repository
        $this->app->singleton(MediaRepositoryInterface::class, EloquentMediaRepository::class);
        $this->app->singleton(EloquentMediaQueryService::class);

        // Media processor strategy registry (OCP)
        $this->app->tag([
            ImageProcessor::class,
            VideoProcessor::class,
            DocumentProcessor::class,
            NullProcessor::class,
        ], MediaProcessorInterface::class);

        $this->app->singleton(MediaProcessorRegistry::class, function ($app) {
            return new MediaProcessorRegistry(
                $app->tagged(MediaProcessorInterface::class)
            );
        });

        $this->app->bindIf(ImageProcessor::class);
        $this->app->bindIf(VideoProcessor::class);
        $this->app->bindIf(DocumentProcessor::class);
        $this->app->bindIf(NullProcessor::class);

        // CQRS Handlers
        $this->app->singleton(UploadMediaHandler::class);
        $this->app->singleton(DeleteMediaHandler::class);
        $this->app->singleton(ReplaceMediaHandler::class);
        $this->app->singleton(UpdateMediaHandler::class);
        $this->app->singleton(GetMediaHandler::class);
        $this->app->singleton(ListMediaHandler::class);

        // Processing & Event Listeners
        $this->app->singleton(ImageOptimizerService::class);
        $this->app->singleton(VideoCompressorService::class);
        $this->app->singleton(DispatchProcessMediaJob::class);
        $this->app->singleton(HandleDeadLetterMedia::class);
        $this->app->singleton(NotifyUploadComplete::class);
        $this->app->singleton(UpdateMediaIndex::class);
        $this->app->singleton(PurgeMediaCache::class);

        $this->registerAnonymousBladeComponents();
    }

    public function boot(): void
    {
        Gate::policy(MediaModel::class, MediaPolicy::class);

        $dispatcher = $this->app['events'];
        foreach ($this->listen as $event => $listeners) {
            foreach ($listeners as $listener) {
                $dispatcher->listen($event, $listener);
            }
        }

        $helpersPath = __DIR__ . '/../../helpers.php';
        if (file_exists($helpersPath)) {
            require_once $helpersPath;
        }

        $this->registerPublishables();
        $this->bootRateLimiters();

        if (config('media.admin_routes_enabled', false) || config('media.api_routes_enabled', false)) {
            $this->loadRoutesFrom(__DIR__ . '/../../Presentation/Routes/web.php');
        }
        $this->loadViewsFrom(__DIR__ . '/../../Presentation/Resources/views', 'Media');
        $this->loadMigrationsFrom(__DIR__ . '/../Persistence/Migrations');

        $langPath = __DIR__ . '/../../Presentation/Resources/Lang';
        if (is_dir($langPath)) {
            $this->loadJsonTranslationsFrom($langPath);
            $this->loadTranslationsFrom($langPath, 'Media');
        }

        $this->registerAnonymousBladeComponents();

        config([
            'media-library.path_generator' => ModulesPathGenerator::class,
            'media-library.file_remover_class' => \Spatie\MediaLibrary\Support\FileRemover\FileBaseFileRemover::class,
            'media-library.disk_name'      => (string) config('media.disk', 'public'),
        ]);

        $this->registerOptionalIntegrations();
    }

    private function registerPublishables(): void
    {
        if (!$this->app->runningInConsole()) {
            return;
        }

        $this->publishes([
            __DIR__ . '/../../config/media.php' => config_path('media.php'),
        ], 'media-config');

        $this->publishes([
            __DIR__ . '/../Persistence/Migrations' => database_path('migrations'),
        ], 'media-migrations');

        $this->publishes([
            __DIR__ . '/../../Presentation/Resources/views' => resource_path('views/vendor/media'),
        ], 'media-views');

        $this->publishes([
            __DIR__ . '/../../Presentation/Resources/Lang' => lang_path('vendor/media'),
        ], 'media-lang');
    }

    private function bootRateLimiters(): void
    {
        RateLimiter::for('media-upload', function (Request $request) {
            $config = (array) config('media.rate_limits.upload', []);
            $maxAttempts = (int) ($config['max_attempts'] ?? 30);
            $decaySeconds = (int) ($config['decay_seconds'] ?? 60);
            $decayMinutes = max(1, (int) ceil($decaySeconds / 60));

            $keyParts = [
                'media-upload',
                'ip:' . ($request->ip() ?? 'unknown'),
            ];

            if ($request->user()) {
                $keyParts[] = 'user:' . (string) $request->user()->getAuthIdentifier();
            }

            return Limit::perMinutes($decayMinutes, $maxAttempts)->by(implode('|', $keyParts));
        });
    }

    private function registerOptionalIntegrations(): void
    {
        if (
            interface_exists(\Studiobarg\RolePermission\Domain\Contracts\PermissionRegistryInterface::class)
            && $this->app->bound(\Studiobarg\RolePermission\Domain\Contracts\PermissionRegistryInterface::class)
        ) {
            $registry = $this->app->make(\Studiobarg\RolePermission\Domain\Contracts\PermissionRegistryInterface::class);
            $registry->registerGroup('media', 'مدیریت رسانه و گالری', 'bi bi-images');
            $registry->registerMany([
                (string) config('media.permissions.manage', 'manage media') => ['group' => 'media', 'label' => 'مدیریت رسانه'],
            ], 'media');
        }

        if (
            config('media.admin_routes_enabled', false)
            && interface_exists(\Studiobarg\Common\Domain\Contracts\SidebarMenuRegistryInterface::class)
            && class_exists(\Studiobarg\Common\Application\DTO\SidebarMenuItemDto::class)
            && $this->app->bound(\Studiobarg\Common\Domain\Contracts\SidebarMenuRegistryInterface::class)
        ) {
            $this->app->make(\Studiobarg\Common\Domain\Contracts\SidebarMenuRegistryInterface::class)->register(
                new \Studiobarg\Common\Application\DTO\SidebarMenuItemDto(
                    key: 'media-gallery',
                    title: 'مدیریت گالری',
                    icon: 'micon bi bi-images',
                    order: 80,
                    children: [
                        new \Studiobarg\Common\Application\DTO\SidebarMenuItemDto(
                            key: 'admin.media.index',
                            title: 'مشاهده گالری',
                            route: 'admin.media.index'
                        ),
                    ]
                )
            );
        }

        if (
            interface_exists(\Studiobarg\Dashboard\Domain\Contracts\DashboardMetricRegistryInterface::class)
            && $this->app->bound(\Studiobarg\Dashboard\Domain\Contracts\DashboardMetricRegistryInterface::class)
            && class_exists(\Studiobarg\Media\Infrastructure\Adapters\MediaDashboardMetricProvider::class)
        ) {
            $this->app->make(\Studiobarg\Dashboard\Domain\Contracts\DashboardMetricRegistryInterface::class)
                ->registerProvider($this->app->make(\Studiobarg\Media\Infrastructure\Adapters\MediaDashboardMetricProvider::class));
        }
    }

    protected function registerAnonymousBladeComponents(): void
    {
        $path = __DIR__ . '/../../Presentation/Resources/views/components';

        if (!is_dir($path)) {
            return;
        }

        foreach (glob($path . '/*.blade.php') ?: [] as $file) {
            $name = basename($file, '.blade.php');
            Blade::component('Media::components.' . $name, $name);
            Blade::component('Media::components.' . $name, 'media-' . $name);
            Blade::component('Media::components.' . $name, 'media::' . $name);
        }
    }
}
