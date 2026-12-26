<?php

declare(strict_types=1);

namespace Eventing\Contracts;

interface DomainEvent
{
    public static function eventName(): string;

    public static function eventVersion(): int;

    public function eventId(): string;

    public function occurredAt(): \DateTimeImmutable;

    public function toPayload(): array;

    public static function fromPayload(array $payload): static;
}

