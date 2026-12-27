<?php

declare(strict_types=1);

namespace Studiobarg\Notification\Infrastructure\Channels;

use RuntimeException;
use Studiobarg\Notification\Domain\Contracts\NotificationChannelInterface;
use Studiobarg\Notification\Domain\Entities\NotificationMessage;
use Studiobarg\Notification\Domain\ValueObjects\NotificationChannel;
use Studiobarg\Notification\Domain\Contracts\SmsServiceInterface;

final class SmsChannel implements NotificationChannelInterface
{
    public function __construct(
        private readonly SmsServiceInterface $smsService,
    ) {}

    public function supports(NotificationChannel $channel): bool
    {
        return $channel->isSms();
    }

    public function send(NotificationMessage $notification): void
    {
        $mobile = $notification->getRecipient()->getMobile();

        if ($mobile === null || $mobile === '') {
            throw new RuntimeException('Cannot send SMS notification: recipient mobile is missing.');
        }

        $payload = $notification->getPayload();
        $message = trim($payload->getTitle() . "\n" . $payload->getBody());

        $sent = $this->smsService->send($mobile, $message);

        if (! $sent) {
            throw new RuntimeException('SMS gateway failed.');
        }
    }

}
