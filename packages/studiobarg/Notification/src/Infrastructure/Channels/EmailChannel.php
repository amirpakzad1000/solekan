<?php

declare(strict_types=1);

namespace Studiobarg\Notification\Infrastructure\Channels;

use Illuminate\Support\Facades\Mail;
use RuntimeException;
use Studiobarg\Notification\Domain\Contracts\NotificationChannelInterface;
use Studiobarg\Notification\Domain\Entities\NotificationMessage;
use Studiobarg\Notification\Domain\Services\NotificationTrackerService;
use Studiobarg\Notification\Domain\ValueObjects\NotificationChannel;
use Studiobarg\Notification\Infrastructure\Mail\NotificationMail;

final class EmailChannel implements NotificationChannelInterface
{
    public function __construct(
        private readonly NotificationTrackerService $tracker,
    ) {}

    public function supports(NotificationChannel $channel): bool
    {
        return $channel->isEmail();
    }

    public function send(NotificationMessage $notification): void
    {
        $email = $notification->getRecipient()->getEmail();

        if ($email === null || $email === '') {
            throw new RuntimeException('Cannot send email notification: recipient email is missing.');
        }

        $payload = $notification->getPayload();
        $trackingCode = $notification->getTrackingCode();

        Mail::to($email)->send(new NotificationMail(
            title: $payload->getTitle(),
            body: $payload->getBody(),
            data: $payload->getData(),
            openPixelHtml: $trackingCode === null
                ? null
                : $this->tracker->openPixelHtml($trackingCode),
        ));
    }
}
