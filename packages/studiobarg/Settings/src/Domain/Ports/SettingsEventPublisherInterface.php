<?php

declare(strict_types=1);

namespace Studiobarg\Settings\Domain\Ports;

/**
 * Hexagonal port for publishing setting change events to either the host
 * Eventing bus or Laravel's standard event dispatcher.
 */
interface SettingsEventPublisherInterface
{
    public function publishUpdated(
        string $key,
        string $group,
        mixed $payload = null,
        ?string $updatedBy = null,
    ): void;
}
