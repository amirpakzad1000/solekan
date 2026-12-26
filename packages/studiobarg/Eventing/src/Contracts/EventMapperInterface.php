<?php


declare(strict_types=1);

namespace Eventing\Contracts;

interface EventMapperInterface
{
    /**
     * Map a domain event into an integration event (if applicable).
     * Return null if the event should not be published outside.
     */
    public function map(DomainEvent $domainEvent): ?IntegrationEvent;
}
