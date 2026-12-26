<?php

declare(strict_types=1);

namespace Eventing\Contracts;

/**
 * Allows application modules to register their integration events
 * into the EventTypeRegistry without coupling to the package internals.
 *
 * Usage in a module's ServiceProvider::boot():
 *
 *   $registrar = $this->app->make(EventRegistrarInterface::class);
 *   $registrar->register('order.created', 1, OrderCreatedIntegrationEvent::class);
 */
interface EventRegistrarInterface
{
    /**
     * @param class-string $eventClass  Must implement DomainEvent (fromPayload).
     */
    public function register(string $eventName, int $version, string $eventClass): void;
}
