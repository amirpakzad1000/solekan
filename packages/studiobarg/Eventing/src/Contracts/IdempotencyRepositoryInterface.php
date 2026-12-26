<?php

declare(strict_types=1);

namespace Eventing\Contracts;

interface IdempotencyRepositoryInterface
{
    public function hasProcessed(string $eventId): bool;

    public function markProcessed(string $eventId): void;
}
