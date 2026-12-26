<?php

declare(strict_types=1);

namespace Eventing\Outbox\Contracts;

use Eventing\Outbox\OutboxRecord;
use Illuminate\Support\Collection;

interface OutboxRepository
{
    public function store(
        string $eventName,
        string $version,
        string $payload,
        string $occurredAt,
    ): void;

    public function find(int|string $id): ?OutboxRecord;

    /**
     * Atomically reserve a batch for processing.
     * Marks reserved rows as "processing" and increments attempts.
     * Uses SELECT FOR UPDATE to prevent concurrent workers from picking the same rows.
     */
    public function reserveBatch(int $limit): Collection;

    /**
     * Release records stuck in "processing" longer than $seconds back to "failed".
     */
    public function releaseStuck(int $seconds): int;

    public function markAsProcessing(OutboxRecord $record): void;

    public function markAsPublished(OutboxRecord $record): void;

    /**
     * Mark as failed and schedule the next retry via available_at backoff.
     */
    public function markAsFailed(OutboxRecord $record, string $reason, ?string $stackTrace = null): void;

    /**
     * Permanently move a record to the "dead" status after max attempts.
     */
    public function markAsDead(OutboxRecord $record, string $reason, ?string $stackTrace = null): void;

    /** @deprecated Use reserveBatch — kept for monitoring/dashboard read-only queries. */
    public function fetchPendingBatch(int $limit = 100): Collection;

    public function incrementAttempts(OutboxRecord $record): void;
}
