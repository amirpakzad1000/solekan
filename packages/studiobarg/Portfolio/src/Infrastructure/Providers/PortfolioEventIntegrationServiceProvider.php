<?php

declare(strict_types=1);

namespace Studiobarg\Portfolio\Infrastructure\Providers;

use Eventing\Contracts\EventRegistrarInterface;
use Eventing\EventBus\SyncEventBus;
use Illuminate\Support\ServiceProvider;
use Studiobarg\Portfolio\Application\IntegrationEvents\PortfolioCreatedIntegration;
use Studiobarg\Portfolio\Application\IntegrationEvents\PortfolioCreatedIntegrationEvent;
use Studiobarg\Portfolio\Application\IntegrationEvents\PortfolioDeletedIntegrationEvent;
use Studiobarg\Portfolio\Application\IntegrationEvents\PortfolioMediaUpdatedIntegrationEvent;
use Studiobarg\Portfolio\Application\IntegrationEvents\PortfolioRestoredIntegrationEvent;
use Studiobarg\Portfolio\Application\IntegrationEvents\PortfolioStatusChangedIntegrationEvent;
use Studiobarg\Portfolio\Application\IntegrationEvents\PortfolioUpdatedIntegration;
use Studiobarg\Portfolio\Application\IntegrationEvents\PortfolioUpdatedIntegrationEvent;
use Studiobarg\Portfolio\Application\Listeners\HandleServiceDeletedListener;
use Studiobarg\Portfolio\Application\Listeners\HandleServiceUpdatedListener;
use Studiobarg\Service\Application\IntegrationEvents\ServiceDeletedIntegrationEvent;
use Studiobarg\Service\Application\IntegrationEvents\ServiceUpdatedIntegrationEvent;

final class PortfolioEventIntegrationServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(SyncEventBus $bus, EventRegistrarInterface $registrar): void
    {
        // Register Portfolio integration events into the event type registry
        $registrar->register('portfolio.created', 1, PortfolioCreatedIntegrationEvent::class);
        $registrar->register('portfolio.created.integration', 1, PortfolioCreatedIntegration::class);
        $registrar->register('portfolio.updated', 1, PortfolioUpdatedIntegrationEvent::class);
        $registrar->register('portfolio.updated.integration', 1, PortfolioUpdatedIntegration::class);
        $registrar->register('portfolio.deleted', 1, PortfolioDeletedIntegrationEvent::class);
        $registrar->register('portfolio.restored', 1, PortfolioRestoredIntegrationEvent::class);
        $registrar->register('portfolio.status_changed', 1, PortfolioStatusChangedIntegrationEvent::class);
        $registrar->register('portfolio.media.updated', 1, PortfolioMediaUpdatedIntegrationEvent::class);

        // Subscribe to cross-module events from the Service module
        if (\Studiobarg\Portfolio\Infrastructure\Models\PortfolioModel::serviceLinksEnabled()) {
            $bus->subscribe(ServiceDeletedIntegrationEvent::class, HandleServiceDeletedListener::class);
            $bus->subscribe(ServiceUpdatedIntegrationEvent::class, HandleServiceUpdatedListener::class);
        }

        // SEO Module — subscribe to Portfolio events (via owning module listeners)
        if (class_exists(\Studiobarg\Seo\Providers\SeoServiceProvider::class)) {
            $bus->subscribe(PortfolioCreatedIntegrationEvent::class, \Studiobarg\Portfolio\Application\Listeners\HandlePortfolioCreatedSeo::class);
            $bus->subscribe(PortfolioUpdatedIntegrationEvent::class, \Studiobarg\Portfolio\Application\Listeners\HandlePortfolioUpdatedSeo::class);
            $bus->subscribe(PortfolioDeletedIntegrationEvent::class, \Studiobarg\Portfolio\Application\Listeners\HandlePortfolioDeletedSeo::class);
        }

        // Slug Module — subscribe to Portfolio events
        $bus->subscribe(PortfolioCreatedIntegrationEvent::class, \Studiobarg\Portfolio\Infrastructure\Listeners\HandlePortfolioCreatedSlug::class);
        $bus->subscribe(PortfolioCreatedIntegration::class, \Studiobarg\Portfolio\Infrastructure\Listeners\HandlePortfolioCreatedSlug::class);
        $bus->subscribe(PortfolioUpdatedIntegrationEvent::class, \Studiobarg\Portfolio\Infrastructure\Listeners\HandlePortfolioUpdatedSlug::class);
        $bus->subscribe(PortfolioUpdatedIntegration::class, \Studiobarg\Portfolio\Infrastructure\Listeners\HandlePortfolioUpdatedSlug::class);
        $bus->subscribe(PortfolioDeletedIntegrationEvent::class, \Studiobarg\Portfolio\Infrastructure\Listeners\HandlePortfolioDeletedSlug::class);
    }
}
