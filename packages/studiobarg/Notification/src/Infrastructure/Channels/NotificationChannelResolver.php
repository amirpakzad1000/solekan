<?php

declare(strict_types=1);

namespace Studiobarg\Notification\Infrastructure\Channels;

use Studiobarg\Notification\Domain\Contracts\NotificationChannelInterface;
use Studiobarg\Notification\Domain\Contracts\NotificationChannelResolverInterface;
use Studiobarg\Notification\Domain\Exceptions\UnsupportedChannelException;
use Studiobarg\Notification\Domain\ValueObjects\NotificationChannel;

/**
 * Open-Closed Channel Registry & Resolver.
 * Resolves channel strategies and allows custom channels to be registered dynamically.
 */
final class NotificationChannelResolver implements NotificationChannelResolverInterface
{
    /** @var list<NotificationChannelInterface> */
    private array $registeredChannels = [];

    /** @param iterable<NotificationChannelInterface> $channels */
    public function __construct(
        iterable $channels = [],
    ) {
        foreach ($channels as $channel) {
            $this->register($channel);
        }
    }

    public function register(NotificationChannelInterface $channel): void
    {
        $this->registeredChannels[] = $channel;
    }

    public function resolve(NotificationChannel $channel): NotificationChannelInterface
    {
        foreach ($this->registeredChannels as $strategy) {
            if ($strategy->supports($channel)) {
                return $strategy;
            }
        }

        throw UnsupportedChannelException::forChannel($channel->getValue());
    }

    public function has(NotificationChannel $channel): bool
    {
        foreach ($this->registeredChannels as $strategy) {
            if ($strategy->supports($channel)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return list<NotificationChannelInterface>
     */
    public function all(): array
    {
        return $this->registeredChannels;
    }
}
