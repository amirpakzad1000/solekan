<?php

declare(strict_types=1);

namespace Eventing\Idempotency;

use Eventing\Contracts\IdempotencyRepositoryInterface;
use Eventing\Idempotency\Models\ProcessedEvent;

final class IdempotencyRepository implements IdempotencyRepositoryInterface
{
    public function hasProcessed(string $eventId): bool
    {
        return ProcessedEvent::where('event_id', $eventId)->exists();
    }

    public function markProcessed(string $eventId): void
    {
        ProcessedEvent::updateOrCreate(
            ['event_id'     => $eventId],
            ['processed_at' => now()],
        );
    }
}
