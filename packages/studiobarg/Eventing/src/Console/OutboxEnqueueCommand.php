<?php

declare(strict_types=1);

namespace Eventing\Console;

use Eventing\Outbox\OutboxPublisher;
use Illuminate\Console\Command;

class OutboxEnqueueCommand extends Command
{
    protected $signature = 'outbox:enqueue';
    protected $description = 'Dispatch pending outbox events to Redis Queue';

    public function handle(OutboxPublisher $publisher): int
    {
        $publisher->publishPending();
        $this->info('Outbox events dispatched to queue.');

        return self::SUCCESS;
    }
}

/*
php artisan queue:work redis --queue=outbox --tries=5          --->(dev)
 */