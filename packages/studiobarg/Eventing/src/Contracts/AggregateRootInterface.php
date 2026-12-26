<?php

declare(strict_types=1);

namespace Eventing\Contracts;

interface AggregateRootInterface
{
    /**
     * Pull and clear all recorded domain events.
     *
     * @return DomainEvent[]
     */
    public function pullDomainEvents(): array;
}
