<?php

declare(strict_types=1);

namespace Eventing\Support;

use Eventing\Contracts\AggregateRootInterface;
use Eventing\Contracts\DomainEvent;
use Eventing\Contracts\EventBusInterface;
use Eventing\Contracts\EventMapperInterface;

final class EventPublisher
{
    public function __construct(
        private readonly EventBusInterface    $eventBus,
        private readonly EventMapperInterface $mapper,
    ) {}

    /**
     * Pull every DomainEvent from the aggregate, map it to an IntegrationEvent,
     * and publish it through the bus.
     *
     * Only objects that implement AggregateRootInterface are processed;
     * anything else is silently ignored.
     */
    public function publishDomainEvents(object $aggregateRoot): void
    {
        if (!$aggregateRoot instanceof AggregateRootInterface) {
            return;
        }

        foreach ($aggregateRoot->pullDomainEvents() as $domainEvent) {
            if (!$domainEvent instanceof DomainEvent) {
                continue;
            }

            $integrationEvent = $this->mapper->map($domainEvent);

            if ($integrationEvent !== null) {
                $this->eventBus->publish($integrationEvent);
            }
        }
    }
}
