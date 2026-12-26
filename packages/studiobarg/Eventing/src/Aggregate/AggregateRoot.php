<?php

declare(strict_types=1);

namespace Eventing\Aggregate;

use Eventing\Contracts\AggregateRootInterface;
use Eventing\Contracts\DomainEvent;

/**
 * Mixin trait — use inside an Eloquent model or plain PHP class.
 * The using class automatically satisfies AggregateRootInterface.
 *
 * @see AggregateRootInterface
 */
trait AggregateRoot
{
    /** @var DomainEvent[] */
    private array $domainEvents = [];

    protected function recordEvent(DomainEvent $event): void
    {
        $this->domainEvents[] = $event;
    }

    /**
     * Pull and clear all recorded domain events.
     *
     * @return DomainEvent[]
     */
    public function pullDomainEvents(): array
    {
        $events            = $this->domainEvents;
        $this->domainEvents = [];

        return $events;
    }
}
