<?php

declare(strict_types=1);

namespace Studiobarg\Portfolio\Infrastructure\Providers;

use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Studiobarg\Portfolio\Application\Commands\CreatePortfolioCommand;
use Studiobarg\Portfolio\Application\Commands\UpdatePortfolioCommand;
use Studiobarg\Portfolio\Application\Commands\DeletePortfolioCommand;
use Studiobarg\Portfolio\Application\Commands\RestorePortfolioCommand;
use Studiobarg\Portfolio\Application\Commands\ForceDeletePortfolioCommand;
use Studiobarg\Portfolio\Application\Commands\TogglePortfolioStatusCommand;
use Studiobarg\Portfolio\Application\Commands\AddSectionCommand;
use Studiobarg\Portfolio\Application\Commands\UpdateSectionCommand;
use Studiobarg\Portfolio\Application\Commands\DeleteSectionCommand;
use Studiobarg\Portfolio\Application\Commands\ReorderSectionsCommand;
use Studiobarg\Portfolio\Application\Handlers\CreatePortfolioHandler;
use Studiobarg\Portfolio\Application\Handlers\UpdatePortfolioHandler;
use Studiobarg\Portfolio\Application\Handlers\DeletePortfolioHandler;
use Studiobarg\Portfolio\Application\Handlers\RestorePortfolioHandler;
use Studiobarg\Portfolio\Application\Handlers\ForceDeletePortfolioHandler;
use Studiobarg\Portfolio\Application\Handlers\TogglePortfolioStatusHandler;
use Studiobarg\Portfolio\Application\Handlers\AddSectionHandler;
use Studiobarg\Portfolio\Application\Handlers\UpdateSectionHandler;
use Studiobarg\Portfolio\Application\Handlers\DeleteSectionHandler;
use Studiobarg\Portfolio\Application\Handlers\ReorderSectionsHandler;
use Studiobarg\Portfolio\Application\Handlers\ListPortfoliosHandler;
use Studiobarg\Portfolio\Application\Handlers\GetPortfolioDetailHandler;
use Studiobarg\Portfolio\Application\Handlers\GetActivePortfoliosHandler;
use Studiobarg\Portfolio\Application\Handlers\GetRelatedPortfoliosHandler;
use Studiobarg\Portfolio\Application\Handlers\GetTrashedPortfoliosHandler;
use Studiobarg\Portfolio\Application\Queries\ListPortfoliosQuery;
use Studiobarg\Portfolio\Application\Queries\GetPortfolioDetailQuery;
use Studiobarg\Portfolio\Application\Queries\GetActivePortfoliosQuery;
use Studiobarg\Portfolio\Application\Queries\GetRelatedPortfoliosQuery;
use Studiobarg\Portfolio\Application\Queries\GetTrashedPortfoliosQuery;
use Studiobarg\Portfolio\Application\Handlers\GetServicesForSelectHandler;
use Studiobarg\Portfolio\Application\Handlers\FindPortfolioByIdHandler;
use Studiobarg\Portfolio\Application\Queries\GetServicesForSelectQuery;
use Studiobarg\Portfolio\Application\Queries\FindPortfolioByIdQuery;
use Studiobarg\Portfolio\Application\Services\EventDispatcherInterface;
use Studiobarg\Portfolio\Application\Services\FrontPortfolioRepositoryInterface;
use Studiobarg\Portfolio\Application\Services\PortfolioSectionFormHandlerInterface;
use Studiobarg\Portfolio\Application\Services\PortfolioSectionFormHandler;
use Studiobarg\Portfolio\Domain\Interfaces\PortfolioRepositoryInterface;
use Studiobarg\Portfolio\Domain\Interfaces\ServiceProviderInterface as DomainServiceProviderInterface;
use Studiobarg\Portfolio\Domain\Services\LoggerInterface;
use Studiobarg\Portfolio\Infrastructure\Models\PortfolioModel;
use Studiobarg\Portfolio\Infrastructure\Repositories\EloquentFrontPortfolioRepository;
use Studiobarg\Portfolio\Infrastructure\Repositories\EloquentPortfolioRepository;
use Studiobarg\Portfolio\Infrastructure\Services\EloquentServiceProvider;
use Studiobarg\Portfolio\Infrastructure\Services\LaravelEventDispatcher;
use Studiobarg\Portfolio\Infrastructure\Services\LaravelLogger;
use Studiobarg\Portfolio\Presentation\Policies\PortfolioPolicy;
use Studiobarg\Common\Application\Bus\CommandBusInterface;
use Studiobarg\Common\Application\Bus\QueryBusInterface;

class PortfolioServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../../config/config.php', 'portfolio');
        // Repository bindings
        $this->app->bind(PortfolioRepositoryInterface::class, EloquentPortfolioRepository::class);
        $this->app->bind(FrontPortfolioRepositoryInterface::class, EloquentFrontPortfolioRepository::class);

        // Optional Service integration: Portfolio remains independently installable.
        if (PortfolioModel::serviceLinksEnabled() && interface_exists(\Studiobarg\Service\Application\Contracts\RelatedPortfolioCardsQueryInterface::class)) {
            $this->app->bind(
                \Studiobarg\Service\Application\Contracts\RelatedPortfolioCardsQueryInterface::class,
                \Studiobarg\Portfolio\Infrastructure\Adapters\ServiceRelatedPortfolioCardsQuery::class
            );
        }

        // Service bindings
        $this->app->bind(EventDispatcherInterface::class, LaravelEventDispatcher::class);
        $this->app->bind(DomainServiceProviderInterface::class, EloquentServiceProvider::class);
        $this->app->bind(LoggerInterface::class, LaravelLogger::class);
        $this->app->bind(PortfolioSectionFormHandlerInterface::class, PortfolioSectionFormHandler::class);

        // Register sub-providers
        $this->app->register(PortfolioEventServiceProvider::class);
        $this->app->register(PortfolioEventIntegrationServiceProvider::class);

        // Load routes
        if (config('portfolio.admin_routes_enabled', false)) {
            $this->loadRoutesFrom(__DIR__ . '/../../Presentation/Routes/admin.php');
        }
        if (config('portfolio.api_routes_enabled', false)) {
            $this->loadRoutesFrom(__DIR__ . '/../../Presentation/Routes/api.php');
        }

        // Load views
        $this->loadViewsFrom(__DIR__ . '/../../Presentation/Http/Views', 'portfolio');
        $this->loadViewsFrom(__DIR__ . '/../../Presentation/Http/Views/front', 'FrontPortfolio');

        // Load migrations
        if (config('portfolio.load_migrations', false)) {
            $this->loadMigrationsFrom(__DIR__ . '/../Database/Migrations');
            if (PortfolioModel::serviceLinksEnabled()) {
                $this->loadMigrationsFrom(__DIR__ . '/../Database/HostMigrations');
            }
        }

        // Register sidebar menu
        if (config('portfolio.admin_routes_enabled', false)) {
            $this->registerSidebarMenu();
        }

        // Policy registration
        Gate::policy(PortfolioModel::class, PortfolioPolicy::class);

        if (
            interface_exists(\Studiobarg\RolePermission\Domain\Contracts\PermissionRegistryInterface::class)
            && $this->app->bound(\Studiobarg\RolePermission\Domain\Contracts\PermissionRegistryInterface::class)
        ) {
            $registry = $this->app->make(\Studiobarg\RolePermission\Domain\Contracts\PermissionRegistryInterface::class);
            $registry->registerGroup('content', 'مدیریت محتوا، مقالات و پست‌ها', 'dw-file');
            $registry->registerMany([
                'manage portfolios' => ['group' => 'content', 'label' => 'مدیریت نمونه‌کارها'],
            ], 'content');
        }
    }

    public function boot(CommandBusInterface $bus, QueryBusInterface $queryBus): void
    {
        // Register commands
        $bus->register(CreatePortfolioCommand::class, CreatePortfolioHandler::class);
        $bus->register(UpdatePortfolioCommand::class, UpdatePortfolioHandler::class);
        $bus->register(DeletePortfolioCommand::class, DeletePortfolioHandler::class);
        $bus->register(RestorePortfolioCommand::class, RestorePortfolioHandler::class);
        $bus->register(ForceDeletePortfolioCommand::class, ForceDeletePortfolioHandler::class);
        $bus->register(TogglePortfolioStatusCommand::class, TogglePortfolioStatusHandler::class);
        $bus->register(AddSectionCommand::class, AddSectionHandler::class);
        $bus->register(UpdateSectionCommand::class, UpdateSectionHandler::class);
        $bus->register(DeleteSectionCommand::class, DeleteSectionHandler::class);
        $bus->register(ReorderSectionsCommand::class, ReorderSectionsHandler::class);

        // Register queries on QueryBus
        $queryBus->register(ListPortfoliosQuery::class, ListPortfoliosHandler::class);
        $queryBus->register(GetPortfolioDetailQuery::class, GetPortfolioDetailHandler::class);
        $queryBus->register(GetActivePortfoliosQuery::class, GetActivePortfoliosHandler::class);
        $queryBus->register(GetRelatedPortfoliosQuery::class, GetRelatedPortfoliosHandler::class);
        $queryBus->register(GetTrashedPortfoliosQuery::class, GetTrashedPortfoliosHandler::class);
        $queryBus->register(GetServicesForSelectQuery::class, GetServicesForSelectHandler::class);
        $queryBus->register(FindPortfolioByIdQuery::class, FindPortfolioByIdHandler::class);

        // Keep backward compat: also register queries on CommandBus
        $bus->register(ListPortfoliosQuery::class, ListPortfoliosHandler::class);
        $bus->register(GetPortfolioDetailQuery::class, GetPortfolioDetailHandler::class);
        $bus->register(GetActivePortfoliosQuery::class, GetActivePortfoliosHandler::class);
        $bus->register(GetRelatedPortfoliosQuery::class, GetRelatedPortfoliosHandler::class);
        $bus->register(GetTrashedPortfoliosQuery::class, GetTrashedPortfoliosHandler::class);

        // Register front routes with locale prefix
        if (config('portfolio.front_routes_enabled', false) && !$this->app->routesAreCached()) {
            Route::prefix('{locale}')
                ->whereIn('locale', (array) config('portfolio.locales', ['fa', 'en']))
                ->middleware((array) config('portfolio.front_middleware'))
                ->group(__DIR__ . '/../../Presentation/Routes/front.php');
        }

        $this->publishes([__DIR__ . '/../../config/config.php' => config_path('portfolio.php')], 'portfolio-config');

        // Register sitemap resolver
        if (config('portfolio.front_routes_enabled', false) && $this->app->bound(\Studiobarg\Seo\Infrastructure\Services\SitemapContextRegistry::class)) {
            $this->app->make(\Studiobarg\Seo\Infrastructure\Services\SitemapContextRegistry::class)->register(
                'portfolio',
                $this->app->make(\Studiobarg\Portfolio\Infrastructure\Adapters\PortfolioSitemapUrlResolver::class),
                0.7,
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
                    context: 'portfolio',
                    label: 'نمونه‌کارها',
                )
            );
        }

        if ($this->app->bound(\Studiobarg\Dashboard\Domain\Contracts\DashboardMetricRegistryInterface::class)) {
            $this->app->make(\Studiobarg\Dashboard\Domain\Contracts\DashboardMetricRegistryInterface::class)
                ->registerProvider($this->app->make(\Studiobarg\Portfolio\Infrastructure\Adapters\PortfolioDashboardMetricProvider::class));
        }

        // View Composers
        \Illuminate\Support\Facades\View::composer(
            ['portfolio::admin.create', 'portfolio::admin.edit'],
            \Studiobarg\Portfolio\Presentation\Http\ViewComposers\PortfolioCategoryComposer::class
        );

        if (
            interface_exists(\Studiobarg\Category\Domain\Ports\CategoryContextRegistryInterface::class)
            && $this->app->bound(\Studiobarg\Category\Domain\Ports\CategoryContextRegistryInterface::class)
        ) {
            $this->app->make(\Studiobarg\Category\Domain\Ports\CategoryContextRegistryInterface::class)
                ->register('portfolio', 'نمونه کارها');
        }
    }

    private function registerSidebarMenu(): void
    {
        if ($this->app->bound(\Studiobarg\Common\Domain\Contracts\SidebarMenuRegistryInterface::class)) {
            $provider = new \Studiobarg\Portfolio\Infrastructure\Sidebar\PortfolioSidebarMenuProvider();
            $this->app->make(\Studiobarg\Common\Domain\Contracts\SidebarMenuRegistryInterface::class)
                ->register($provider->getMenuItem());
        }
    }
}
