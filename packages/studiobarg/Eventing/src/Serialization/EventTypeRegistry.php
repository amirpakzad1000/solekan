<?php

declare(strict_types=1);

namespace Eventing\Serialization;

use Eventing\Contracts\EventRegistrarInterface;

/**
 * Maps (event_name, version) → PHP class name for deserialization.
 *
 * This is NOT a DomainEvent → IntegrationEvent mapper.
 * That concern belongs to EventMapperInterface.
 *
 * Implements EventRegistrarInterface so application modules can
 * register their events without importing internal package classes.
 */
final class EventTypeRegistry implements EventRegistrarInterface
{
    /** @var array<string, array<int, class-string>> */
    private array $map = [];

    public function register(string $eventName, int $version, string $eventClass): void
    {
        $this->map[$eventName][$version] = $eventClass;
    }

    /** @return class-string|null */
    public function getEventClass(string $eventName, int $version): ?string
    {
        return $this->map[$eventName][$version] ?? null;
    }

    /**
     * Fallback: return the highest registered version for an event name.
     *
     * @return class-string|null
     */
    public function getLatestEventClass(string $eventName): ?string
    {
        if (!isset($this->map[$eventName])) {
            return null;
        }

        $versions = $this->map[$eventName];
        krsort($versions);

        return reset($versions) ?: null;
    }
}
