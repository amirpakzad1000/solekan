<?php

declare(strict_types=1);

namespace Studiobarg\Common\Providers;

use Illuminate\Support\ServiceProvider;
use Studiobarg\Common\Application\Bus\CommandBusInterface;
use Studiobarg\Common\Application\Bus\LaravelCommandBus;
use Studiobarg\Common\Application\Bus\LaravelQueryBus;
use Studiobarg\Common\Application\Bus\QueryBusInterface;
use Studiobarg\Common\Application\Services\SidebarMenuRegistry;
use Studiobarg\Common\Application\Services\SidebarMenuService;
use Studiobarg\Common\Domain\Contracts\SidebarMenuRegistryInterface;

final class CommonServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Merge package configuration
        $configPath = __DIR__ . '/../../config/common.php';
        if (file_exists($configPath)) {
            $this->mergeConfigFrom($configPath, 'common');
        }

        // Load global helpers
        $helpersPath = __DIR__ . '/../Infrastructure/Support/helpers.php';
        if (file_exists($helpersPath)) {
            require_once $helpersPath;
        }

        // Bind Command and Query Bus singletons
        $this->app->singleton(
            CommandBusInterface::class,
            LaravelCommandBus::class
        );

        $this->app->singleton(
            QueryBusInterface::class,
            LaravelQueryBus::class
        );

        // Bind Sidebar Menu Registry singleton & aliases
        $this->app->singleton(SidebarMenuRegistry::class);
        $this->app->bind(SidebarMenuRegistryInterface::class, SidebarMenuRegistry::class);
        $this->app->alias(SidebarMenuRegistry::class, SidebarMenuRegistryInterface::class);
        $this->app->alias(SidebarMenuRegistry::class, SidebarMenuService::class);
    }

    public function boot(): void
    {
        // Load views
        $this->loadViewsFrom(__DIR__ . '/../Presentation/Views', 'Common');

        // Publish configuration and views for host application customization
        if ($this->app->runningInConsole()) {
            $configPath = __DIR__ . '/../../config/common.php';
            if (file_exists($configPath)) {
                $this->publishes([
                    $configPath => config_path('common.php'),
                ], 'common-config');
            }

            $this->publishes([
                __DIR__ . '/../Presentation/Views' => resource_path('views/vendor/Common'),
            ], 'common-views');
        }

        // Conditionally load presentation routes (configurable per host app)
        if (config('common.notifications.register_routes', false)) {
            $routesPath = __DIR__ . '/../Presentation/Routes/routes.php';
            if (file_exists($routesPath)) {
                $this->loadRoutesFrom($routesPath);
            }
        }
    }
}
