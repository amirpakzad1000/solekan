<?php


declare(strict_types=1);

namespace Eventing\Contracts;

/**
 * Represents an event that leaves the bounded context.
 */
interface IntegrationEvent
{
    public static function eventName(): string;
    public static function eventVersion(): int;

    public function eventId(): string;
    public function occurredAt(): \DateTimeImmutable;
    public function payload(): array;
    public function metadata(): array;
    public function version(): int;

    public function toArray(): array;
}

