<?php

declare(strict_types=1);

namespace Eventing\Outbox;

use Eventing\Outbox\Contracts\OutboxRepository;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

final class OutboxRecordRepository implements OutboxRepository
{
    private int $maxAttempts;
    private array $backoff;

    public function __construct()
    {
        $this->maxAttempts = (int) config('eventing.max_attempts', 5);
        $this->backoff     = (array) config('eventing.backoff', [0 => 5, 1 => 15, 2 => 30, 3 => 60, 4 => 120]);
    }

    // ------------------------------------------------------------------
    // WRITE — store
    // ------------------------------------------------------------------

    public function store(string $eventName, string $version, string $payload, string $occurredAt): void
    {
        OutboxRecord::create([
            'event_name'   => $eventName,
            'version'      => $version,
            'payload'      => $payload,
            'occurred_at'  => $occurredAt,
            'status'       => 'pending',
            'attempts'     => 0,
            'available_at' => now(),
        ]);
    }

    // ------------------------------------------------------------------
    // READ
    // ------------------------------------------------------------------

    public function find(int|string $id): ?OutboxRecord
    {
        return OutboxRecord::find($id);
    }

    /** Read-only — for monitoring/dashboard use only. */
    public function fetchPendingBatch(int $limit = 100): Collection
    {
        return OutboxRecord::query()
            ->whereIn('status', ['pending', 'failed'])
            ->where('attempts', '<', $this->maxAttempts)
            ->where('available_at', '<=', now())
            ->orderBy('id')
            ->limit($limit)
            ->get();
    }

    // ------------------------------------------------------------------
    // ATOMIC RESERVATION — race-condition safe
    // ------------------------------------------------------------------

    public function reserveBatch(int $limit): Collection
    {
        return DB::transaction(function () use ($limit): Collection {
            $ids = OutboxRecord::query()
                ->whereIn('status', ['pending', 'failed'])
                ->where('attempts', '<', $this->maxAttempts)
                ->where('available_at', '<=', now())
                ->orderBy('id')
                ->limit($limit)
                ->lockForUpdate()
                ->pluck('id');

            if ($ids->isEmpty()) {
                return collect();
            }

            OutboxRecord::query()
                ->whereIn('id', $ids)
                ->update([
                    'status'        => 'processing',
                    'processing_at' => now(),
                    'attempts'      => DB::raw('attempts + 1'),
                ]);

            return OutboxRecord::whereIn('id', $ids)->get();
        });
    }

    // ------------------------------------------------------------------
    // STATUS TRANSITIONS
    // ------------------------------------------------------------------

    public function markAsProcessing(OutboxRecord $record): void
    {
        if ($record->status !== 'processing') {
            $record->update([
                'status'        => 'processing',
                'processing_at' => now(),
            ]);
        }
    }

    public function markAsPublished(OutboxRecord $record): void
    {
        $record->update([
            'status'       => 'published',
            'published_at' => now(),
        ]);
    }

    public function markAsFailed(OutboxRecord $record, string $reason, ?string $stackTrace = null): void
    {
        $record->update([
            'status'        => 'failed',
            'failed_at'     => now(),
            'fail_reason'   => $reason,
            'stack_trace'   => $stackTrace,
            'available_at'  => now()->addSeconds($this->backoffDelay($record->attempts)),
        ]);
    }

    public function markAsDead(OutboxRecord $record, string $reason, ?string $stackTrace = null): void
    {
        $record->update([
            'status'        => 'dead',
            'failed_at'     => now(),
            'fail_reason'   => $reason,
            'stack_trace'   => $stackTrace,
            'processing_at' => null,
        ]);
    }

    // ------------------------------------------------------------------
    // STUCK RECOVERY
    // ------------------------------------------------------------------

    public function releaseStuck(int $seconds): int
    {
        return OutboxRecord::query()
            ->where('status', 'processing')
            ->where('processing_at', '<', now()->subSeconds($seconds))
            ->update([
                'status'        => 'failed',
                'available_at'  => now(),
                'processing_at' => null,
            ]);
    }

    // ------------------------------------------------------------------
    // LEGACY — kept for interface compatibility, no-op (reserveBatch increments)
    // ------------------------------------------------------------------

    public function incrementAttempts(OutboxRecord $record): void
    {
        $record->increment('attempts');
    }

    // ------------------------------------------------------------------
    // PRIVATE HELPERS
    // ------------------------------------------------------------------

    private function backoffDelay(int $attempt): int
    {
        return $this->backoff[$attempt] ?? (int) end($this->backoff) ?: 300;
    }
}
