<?php

declare(strict_types=1);

namespace Studiobarg\Service\Infrastructure\Providers;

use Eventing\Contracts\EventRegistrarInterface;
use Eventing\EventBus\SyncEventBus;
use Illuminate\Support\ServiceProvider;
use Studiobarg\Service\Application\IntegrationEvents\ServiceCreatedIntegration;
use Studiobarg\Service\Application\IntegrationEvents\ServiceCreatedIntegrationEvent;
use Studiobarg\Service\Application\IntegrationEvents\ServiceDeletedIntegrationEvent;
use Studiobarg\Service\Application\IntegrationEvents\ServiceRestoredIntegrationEvent;
use Studiobarg\Service\Application\IntegrationEvents\ServiceUpdatedIntegration;
use Studiobarg\Service\Application\IntegrationEvents\ServiceUpdatedIntegrationEvent;

final class EventServiceIntegrationServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(SyncEventBus $bus, EventRegistrarInterface $registrar): void
    {
        // Register event classes into EventTypeRegistry
        $registrar->register('service.created', 1, ServiceCreatedIntegrationEvent::class);
        $registrar->register('service.updated', 1, ServiceUpdatedIntegrationEvent::class);
        $registrar->register('service.deleted', 1, ServiceDeletedIntegrationEvent::class);
        $registrar->register('service.restored', 1, ServiceRestoredIntegrationEvent::class);
        $registrar->register('service.created.integration', 1, ServiceCreatedIntegration::class);
        $registrar->register('service.updated.integration', 1, ServiceUpdatedIntegration::class);

        // Subscribe external module listeners
        // SEO Module (via owning module listeners)
        $bus->subscribe(ServiceCreatedIntegrationEvent::class, \Studiobarg\Service\Application\Listeners\HandleServiceCreatedSeo::class);
        $bus->subscribe(ServiceUpdatedIntegrationEvent::class, \Studiobarg\Service\Application\Listeners\HandleServiceUpdatedSeo::class);
        $bus->subscribe(ServiceDeletedIntegrationEvent::class, \Studiobarg\Service\Application\Listeners\HandleServiceDeletedSeo::class);

        // Slug Module
        $bus->subscribe(ServiceCreatedIntegrationEvent::class, \Studiobarg\Service\Infrastructure\Listeners\HandleServiceCreatedSlug::class);
        $bus->subscribe(ServiceUpdatedIntegrationEvent::class, \Studiobarg\Service\Infrastructure\Listeners\HandleServiceUpdatedSlug::class);
        $bus->subscribe(ServiceCreatedIntegration::class, \Studiobarg\Service\Infrastructure\Listeners\HandleServiceCreatedSlug::class);
        $bus->subscribe(ServiceUpdatedIntegration::class, \Studiobarg\Service\Infrastructure\Listeners\HandleServiceUpdatedSlug::class);
        $bus->subscribe(ServiceDeletedIntegrationEvent::class, \Studiobarg\Service\Infrastructure\Listeners\HandleServiceDeletedSlug::class);

        // Media Module (via owning module listener)
        if (class_exists(\Studiobarg\Media\Infrastructure\Providers\MediaServiceProvider::class)) {
            $bus->subscribe(ServiceDeletedIntegrationEvent::class, \Studiobarg\Service\Application\Listeners\HandleServiceDeletedMedia::class);
        }
    }
}
