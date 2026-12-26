<?php

declare(strict_types=1);

namespace Eventing\Contracts;

use Eventing\Contracts\DomainEvent;

interface EventBusInterface
{
    public function publish(DomainEvent $event): void;

    /**
     * @param DomainEvent[] $events
     */
    public function publishMany(iterable $events): void;

    /**
     * ثبت Listener برای یک DomainEvent
     *
     * @param class-string<DomainEvent> $eventClass
     * @param callable|string|object $listener
     */
    public function subscribe(string $eventClass, callable|string|object $listener): void;

    /**
     * توسط Worker فراخوانی می‌شود تا Event از Outbox dispatch شود
     */
    public function dispatch(DomainEvent $event): void;
}
