<?php

declare(strict_types=1);

namespace Studiobarg\Notification\Infrastructure\Channels;

use Studiobarg\Notification\Domain\Contracts\NotificationChannelInterface;
use Studiobarg\Notification\Domain\Entities\NotificationMessage;
use Studiobarg\Notification\Domain\ValueObjects\NotificationChannel;

/**
 * In-app inbox channel. Persistence already happened in the write handler;
 * delivery here is a successful no-op so status can advance to "sent".
 */
final class DatabaseChannel implements NotificationChannelInterface
{
    public function supports(NotificationChannel $channel): bool
    {
        return $channel->isDatabase();
    }

    public function send(NotificationMessage $notification): void
    {
        // Record is already stored; nothing external to call.
    }
}
