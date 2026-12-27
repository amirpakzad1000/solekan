<?php

declare(strict_types=1);

namespace Studiobarg\Notification\Application\Listeners;

use Studiobarg\Notification\Infrastructure\Jobs\SendWelcomeEmailJob;

/**
 * Event Listener: Send Welcome Email (Asynchronous Trigger)
 * Fully decoupled from specific User module event classes.
 */
final class SendWelcomeEmailListener
{
    public function handle(object $event): void
    {
        if (! isset($event->userId)) {
            return;
        }

        SendWelcomeEmailJob::dispatch($event->userId);
    }
}
