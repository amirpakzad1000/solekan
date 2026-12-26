<?php

declare(strict_types=1);

namespace Eventing\Jobs;

use Eventing\Outbox\OutboxPublisher;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

/**
 * Queue-based entry point for outbox processing.
 *
 * This job is a thin shell: all processing logic lives in OutboxPublisher.
 * There is ONE processing path (OutboxPublisher), so there is no race
 * condition between cron and queue workers.
 *
 * Laravel's withoutOverlapping() on the scheduler prevents concurrent
 * cron executions. Queue workers are naturally serialised per record
 * because OutboxPublisher::reserveBatch() uses SELECT FOR UPDATE.
 */
final class OutboxEventJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries   = 1; // OutboxPublisher manages its own retry logic.
    public int $backoff = 0;

    public function handle(OutboxPublisher $publisher): void
    {
        $processed = $publisher->publishPending();

        Log::info("OutboxEventJob: processed {$processed} record(s).");
    }
}
