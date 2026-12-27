<?php

declare(strict_types=1);

namespace Studiobarg\Notification\Application\Listeners;

use Studiobarg\Notification\Infrastructure\Jobs\SendPasswordChangedNotificationJob;

/**
 * Event Listener: Send Password Changed Notification (Asynchronous Trigger)
 * Fully decoupled from specific User module event classes.
 */
final class SendPasswordChangedNotificationListener
{
    public function handle(object $event): void
    {
        if (! isset($event->userId)) {
            return;
        }

        SendPasswordChangedNotificationJob::dispatch($event->userId);
    }
}
