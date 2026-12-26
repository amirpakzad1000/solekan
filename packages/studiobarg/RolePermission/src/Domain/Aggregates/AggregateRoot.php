<?php

declare(strict_types=1);

namespace Studiobarg\RolePermission\Domain\Aggregates;

abstract class AggregateRoot
{
    /**
     * @var array<object>
     */
    private array $domainEvents = [];

    protected function recordEvent(object $event): void
    {
        $this->domainEvents[] = $event;
    }

    public function releaseEvents(): array
    {
        $events = $this->domainEvents;
        $this->domainEvents = [];

        return $events;
    }
    /**
     * @return array<object>
     */
    public function getDomainEvents(): array
    {
        return $this->domainEvents;
    }

    public function clearDomainEvents(): void
    {
        $this->domainEvents = [];
    }
}
