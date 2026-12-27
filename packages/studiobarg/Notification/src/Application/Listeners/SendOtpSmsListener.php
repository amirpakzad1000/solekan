<?php

declare(strict_types=1);

namespace Studiobarg\Notification\Application\Listeners;

use Studiobarg\Notification\Infrastructure\Jobs\SendOtpSmsJob;

/**
 * Event Listener: Send OTP SMS (Asynchronous Trigger)
 * Fully decoupled from specific User module event classes.
 */
final class SendOtpSmsListener
{
    public function handle(object $event): void
    {
        if (! isset($event->mobile) || ! isset($event->otp)) {
            return;
        }

        SendOtpSmsJob::dispatch(
            $event->mobile,
            (int) $event->otp,
            (string) ($event->type ?? 'otp')
        );
    }
}
