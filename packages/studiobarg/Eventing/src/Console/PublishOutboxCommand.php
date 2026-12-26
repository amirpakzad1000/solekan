<?php

declare(strict_types=1);

namespace Eventing\Console;

use Eventing\Outbox\OutboxPublisher;
use Illuminate\Console\Command;

class PublishOutboxCommand extends Command
{
    protected $signature = 'outbox:publish {--batch=50 : Number of records to process}';
    protected $description = 'Publish pending outbox integration events to listeners';

    public function handle(OutboxPublisher $publisher): int
    {
        $batch = (int) $this->option('batch');
        $processed = $publisher->publishPending($batch);

        $this->info("Outbox processing complete. Records handled: {$processed}.");

        return self::SUCCESS;
    }
}
