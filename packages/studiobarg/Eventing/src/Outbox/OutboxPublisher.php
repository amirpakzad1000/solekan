<?php

declare(strict_types=1);

namespace Eventing\Outbox;

use Eventing\Contracts\DeadLetterRepositoryInterface;
use Eventing\Contracts\IdempotencyRepositoryInterface;
use Eventing\EventBus\SyncEventBus;
use Eventing\Outbox\Contracts\OutboxRepository;
use Eventing\Serialization\EventSerializer;
use Throwable;

/**
 * Pulls pending OutboxRecords, dispatches them to registered listeners,
 * and handles retry / dead-letter routing.
 *
 * This is the only component that drives the outbox lifecycle.
 * OutboxEventJob is a thin shell that delegates here — there is no
 * parallel processing path, so race conditions are eliminated.
 */
final class OutboxPublisher
{
    private int $maxAttempts;
    private int $stuckThreshold;

    public function __construct(
        private readonly OutboxRepository              $repository,
        private readonly DeadLetterRepositoryInterface $deadLetters,
        private readonly SyncEventBus                  $syncBus,
        private readonly EventSerializer               $serializer,
        private readonly IdempotencyRepositoryInterface $idempotency,
    ) {
        $this->maxAttempts    = (int) config('eventing.max_attempts', 5);
        $this->stuckThreshold = (int) config('eventing.stuck_threshold_seconds', 60);
    }

    /**
     * Release stuck records, then process one batch.
     *
     * @return int Number of records processed (success + failure).
     */
    public function publishPending(int $batchSize = 0): int
    {
        if ($batchSize <= 0) {
            $batchSize = (int) config('eventing.batch_size', 50);
        }

        $this->repository->releaseStuck($this->stuckThreshold);

        return $this->processBatch($batchSize);
    }

    // ------------------------------------------------------------------
    // PRIVATE
    // ------------------------------------------------------------------

    private function processBatch(int $batchSize): int
    {
        $records   = $this->repository->reserveBatch($batchSize);
        $processed = 0;

        foreach ($records as $record) {
            $this->processRecord($record);
            $processed++;
        }

        return $processed;
    }

    private function processRecord(OutboxRecord $record): void
    {
        try {
            $envelope = $this->serializer->deserialize($record->payload);

            // Idempotency guard — already processed by a previous run.
            if ($this->idempotency->hasProcessed($envelope->eventId)) {
                $this->repository->markAsPublished($record);
                return;
            }

            // Dispatch to all registered in-process listeners.
            $this->syncBus->dispatch($envelope->event);

            // Mark idempotency BEFORE markAsPublished so a crash between
            // the two calls results in a duplicate idempotency check on retry,
            // not a duplicate dispatch.
            $this->idempotency->markProcessed($envelope->eventId);
            $this->repository->markAsPublished($record);

        } catch (Throwable $e) {
            $this->handleFailure($record, $e);
        }
    }

    private function handleFailure(OutboxRecord $record, Throwable $e): void
    {
        // Re-fetch to get the attempt count incremented by reserveBatch.
        $fresh    = $this->repository->find($record->id);
        $attempts = $fresh?->attempts ?? $record->attempts;

        if ($attempts >= $this->maxAttempts) {
            $this->sendToDeadLetter($record, $e->getMessage(), $e->getTraceAsString());
            return;
        }

        $this->repository->markAsFailed($record, $e->getMessage(), $e->getTraceAsString());
    }

    private function sendToDeadLetter(
        OutboxRecord $record,
        string       $reason,
        ?string      $stackTrace = null,
    ): void {
        $this->deadLetters->store(
            $record->event_name,
            $record->payload,
            $reason,
            $stackTrace,
        );

        $this->repository->markAsDead($record, $reason, $stackTrace);
    }
}
