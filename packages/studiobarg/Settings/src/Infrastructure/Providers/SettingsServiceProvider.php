<?php

declare(strict_types=1);

namespace Studiobarg\Settings\Infrastructure\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Studiobarg\Settings\Application\Contracts\SettingCacheInterface;
use Studiobarg\Settings\Application\Listeners\SyncSettingsCacheOnUpdated;
use Studiobarg\Settings\Console\Commands\CleanupDuplicateSettings;
use Studiobarg\Settings\Domain\Events\SettingsUpdated;
use Studiobarg\Settings\Domain\Ports\SettingsEventPublisherInterface;
use Studiobarg\Settings\Domain\Ports\SettingsMediaPortInterface;
use Studiobarg\Settings\Domain\Ports\SettingsSelectableOptionsPortInterface;
use Studiobarg\Settings\Domain\Repositories\SettingRepositoryInterface;
use Studiobarg\Settings\Infrastructure\Adapters\EventingSettingsEventPublisher;
use Studiobarg\Settings\Infrastructure\Adapters\InMemorySelectableOptionsRegistry;
use Studiobarg\Settings\Infrastructure\Adapters\LaravelSettingsEventPublisher;
use Studiobarg\Settings\Infrastructure\Adapters\MediaModuleSettingsMediaAdapter;
use Studiobarg\Settings\Infrastructure\Adapters\StorageSettingsMediaAdapter;
use Studiobarg\Settings\Infrastructure\Cache\SettingCacheService;
use Studiobarg\Settings\Infrastructure\Persistence\Models\SettingModel;
use Studiobarg\Settings\Infrastructure\Persistence\Repositories\SettingRepository;
use Studiobarg\Settings\Presentation\Http\Middleware\EnsureSettingsAccess;
use Studiobarg\Settings\Presentation\Policies\SettingsPolicy;
use Studiobarg\Settings\Presentation\ViewComposers\SettingsViewComposer;

final class SettingsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $configPath = __DIR__ . '/../../../config/settings.php';
        if (file_exists($configPath)) {
            $this->mergeConfigFrom($configPath, 'settings');
            // Backward-compatible alias for any host references to config('studiobarg_settings.*')
            $this->app['config']->set('studiobarg_settings', array_replace(
                (array) $this->app['config']->get('settings', []),
                (array) $this->app['config']->get('studiobarg_settings', [])
            ));
        }

        $this->app->bind(SettingRepositoryInterface::class, SettingRepository::class);
        $this->app->scoped(SettingCacheInterface::class, SettingCacheService::class);
        $this->app->bind(\Studiobarg\Settings\Application\UseCases\GetSetting::class);

        $this->app->bind(SettingsMediaPortInterface::class, function ($app): SettingsMediaPortInterface {
            if (
                class_exists(\Spatie\MediaLibrary\MediaCollections\Models\Media::class)
            ) {
                return $app->make(MediaModuleSettingsMediaAdapter::class);
            }

            return $app->make(StorageSettingsMediaAdapter::class);
        });

        $this->app->bind(SettingsEventPublisherInterface::class, function ($app): SettingsEventPublisherInterface {
            if (
                interface_exists(\Eventing\Contracts\EventBusInterface::class)
                && class_exists(\Eventing\Support\BaseDomainEvent::class)
                && $app->bound(\Eventing\Contracts\EventBusInterface::class)
            ) {
                return $app->make(EventingSettingsEventPublisher::class);
            }

            return $app->make(LaravelSettingsEventPublisher::class);
        });

        $this->app->singleton(SettingsSelectableOptionsPortInterface::class, InMemorySelectableOptionsRegistry::class);
    }

    public function boot(Router $router): void
    {
        $this->loadMigrationsFrom(__DIR__ . '/../Database/Migrations');
        $this->loadViewsFrom(__DIR__ . '/../../Presentation/Resources/views', 'settings');
        $this->loadTranslationsFrom(__DIR__ . '/../../Presentation/Resources/lang', 'settings');
        $this->loadJsonTranslationsFrom(__DIR__ . '/../../Presentation/Resources/lang');

        $helpersPath = __DIR__ . '/../../helpers.php';
        if (file_exists($helpersPath)) {
            require_once $helpersPath;
        }

        Gate::policy(SettingModel::class, SettingsPolicy::class);

        $router->aliasMiddleware('settings.access', EnsureSettingsAccess::class);

        $this->bootRateLimiter();
        if (config('settings.admin_routes_enabled', false)) {
            $this->loadRoutesFrom(__DIR__ . '/../../Presentation/Routes/web.php');
        }

        $this->app->scoped(SettingsViewComposer::class);
        $views = (array) config('settings.view_composers', []);
        if ($views !== []) {
            View::composer($views, SettingsViewComposer::class);
        }

        $this->bootEventListeners();
        $this->registerPublishables();

        if ($this->app->runningInConsole()) {
            $this->commands([
                CleanupDuplicateSettings::class,
                \Studiobarg\Settings\Console\Commands\InstallSettingsDefaults::class,
            ]);
        }

        $this->registerOptionalIntegrations();
    }

    private function bootRateLimiter(): void
    {
        RateLimiter::for('settings-admin', function (Request $request): Limit {
            $max = max(1, (int) config('settings.rate_limits.admin.max_attempts', 60));
            $decay = max(1, (int) config('settings.rate_limits.admin.decay_minutes', 1));
            $key = $request->user()?->getAuthIdentifier()
                ? 'user:' . (string) $request->user()->getAuthIdentifier()
                : 'ip:' . ($request->ip() ?? '127.0.0.1');

            return Limit::perMinutes($decay, $max)->by($key);
        });
    }

    private function bootEventListeners(): void
    {
        Event::listen(SettingsUpdated::class, SyncSettingsCacheOnUpdated::class);

        if (
            interface_exists(\Eventing\Contracts\EventRegistrarInterface::class)
            && class_exists(\Eventing\Support\BaseDomainEvent::class)
            && $this->app->bound(\Eventing\Contracts\EventRegistrarInterface::class)
        ) {
            $this->app->make(\Eventing\Contracts\EventRegistrarInterface::class)->register(
                'setting.updated.integration',
                1,
                \Studiobarg\Settings\Application\IntegrationEvents\SettingUpdatedIntegration::class
            );
        }

        if (
            interface_exists(\Eventing\Contracts\EventBusInterface::class)
            && class_exists(\Eventing\Support\BaseDomainEvent::class)
            && $this->app->bound(\Eventing\Contracts\EventBusInterface::class)
        ) {
            $bus = $this->app->make(\Eventing\Contracts\EventBusInterface::class);
            if (method_exists($bus, 'subscribe')) {
                $bus->subscribe(
                    \Studiobarg\Settings\Application\IntegrationEvents\SettingUpdatedIntegration::class,
                    SyncSettingsCacheOnUpdated::class
                );
            }
        }
    }

    private function registerPublishables(): void
    {
        if (! $this->app->runningInConsole()) {
            return;
        }

        $this->publishes([
            __DIR__ . '/../../../config/settings.php' => config_path('settings.php'),
        ], 'settings-config');

        $this->publishes([
            __DIR__ . '/../Database/Migrations' => database_path('migrations'),
        ], 'settings-migrations');

        $this->publishes([
            __DIR__ . '/../../Presentation/Resources/views' => resource_path('views/vendor/settings'),
        ], 'settings-views');

        $this->publishes([
            __DIR__ . '/../../Presentation/Resources/lang' => lang_path('vendor/settings'),
        ], 'settings-translations');
    }

    private function registerOptionalIntegrations(): void
    {
        if (
            interface_exists(\Studiobarg\RolePermission\Domain\Contracts\PermissionRegistryInterface::class)
            && $this->app->bound(\Studiobarg\RolePermission\Domain\Contracts\PermissionRegistryInterface::class)
        ) {
            $this->app->make(\Studiobarg\RolePermission\Domain\Contracts\PermissionRegistryInterface::class)
                ->register('manage settings', 'general', 'مدیریت تنظیمات');
        }

        if (
            config('settings.admin_routes_enabled', false)
            && interface_exists(\Studiobarg\Common\Domain\Contracts\SidebarMenuRegistryInterface::class)
            && class_exists(\Studiobarg\Common\Application\DTO\SidebarMenuItemDto::class)
            && $this->app->bound(\Studiobarg\Common\Domain\Contracts\SidebarMenuRegistryInterface::class)
        ) {
            $this->app->make(\Studiobarg\Common\Domain\Contracts\SidebarMenuRegistryInterface::class)->register(
                new \Studiobarg\Common\Application\DTO\SidebarMenuItemDto(
                    key: 'settings',
                    title: 'تنظیمات',
                    icon: 'micon dw dw-settings2',
                    permission: ['manage settings', 'manage-settings'],
                    order: 120,
                    children: [
                        new \Studiobarg\Common\Application\DTO\SidebarMenuItemDto(
                            key: 'settings.index',
                            title: 'مشاهده صفحه تنظیمات',
                            route: config('settings.route_name_prefix', 'settings.') . 'index',
                            permission: ['manage settings', 'manage-settings']
                        ),
                    ]
                )
            );
        }

    }
}
