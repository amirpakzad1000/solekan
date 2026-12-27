<?php

declare(strict_types=1);

namespace Studiobarg\SeoMonitor\Infrastructure\Adapters;

use Eventing\Contracts\EventBusInterface;
use Illuminate\Contracts\Events\Dispatcher;
use Studiobarg\SeoMonitor\Application\IntegrationEvents\SeoAlertCreatedIntegrationEvent;
use Studiobarg\SeoMonitor\Domain\Entities\Alert;
use Studiobarg\SeoMonitor\Domain\Ports\SeoMonitorEventPublisherInterface;

final class EventingAlertEventPublisher implements SeoMonitorEventPublisherInterface
{
    public function __construct(
        private readonly EventBusInterface $eventBus,
        private readonly ?Dispatcher $dispatcher = null
    ) {
    }

    public function publishAlertCreated(Alert $alert): void
    {
        $integrationEvent = new SeoAlertCreatedIntegrationEvent(
            alertId: $alert->id(),
            type: $alert->type()->value,
            severity: $alert->severity()->value,
            message: $alert->message(),
            metadata: $alert->metadata(),
            seoableType: $alert->seoableType(),
            seoableId: $alert->seoableId(),
            detectedAt: $alert->detectedAt()->format(\DateTimeInterface::ATOM)
        );

        $this->eventBus->publish($integrationEvent);

        if ($this->dispatcher !== null) {
            $this->dispatcher->dispatch($integrationEvent);
        }
    }
}
