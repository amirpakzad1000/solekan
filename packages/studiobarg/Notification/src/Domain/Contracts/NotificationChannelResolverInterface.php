<?php

declare(strict_types=1);

namespace Studiobarg\Notification\Domain\Contracts;

use Studiobarg\Notification\Domain\ValueObjects\NotificationChannel;

/**
 * Resolves and manages delivery channel strategies.
 * Supports Open-Closed extension by allowing new channels to be registered at runtime.
 */
interface NotificationChannelResolverInterface
{
    public function resolve(NotificationChannel $channel): NotificationChannelInterface;

    public function register(NotificationChannelInterface $channel): void;

    public function has(NotificationChannel $channel): bool;
}
