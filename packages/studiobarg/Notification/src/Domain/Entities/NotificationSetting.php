<?php

declare(strict_types=1);

namespace Studiobarg\Notification\Domain\Entities;

use DateTimeImmutable;
use Studiobarg\Notification\Domain\ValueObjects\NotificationChannel;

final class NotificationSetting
{
    /**
     * @param array<string, bool> $channelPreferences channel => enabled
     */
    private function __construct(
        private readonly string $id,
        private readonly string $userId,
        private array $channelPreferences,
        private readonly DateTimeImmutable $createdAt,
        private DateTimeImmutable $updatedAt,
    ) {}

    /**
     * @param array<string, bool>|null $channelPreferences
     */
    public static function create(string $id, string $userId, ?array $channelPreferences = null): self
    {
        $now = new DateTimeImmutable();

        return new self(
            id: $id,
            userId: $userId,
            channelPreferences: $channelPreferences ?? self::defaultPreferences(),
            createdAt: $now,
            updatedAt: $now,
        );
    }

    /** @return array<string, bool> */
    public static function defaultPreferences(): array
    {
        $preferences = [];

        foreach (NotificationChannel::all() as $channel) {
            $preferences[$channel] = true;
        }

        return $preferences;
    }

    public function enableChannel(NotificationChannel $channel): void
    {
        $this->channelPreferences[$channel->getValue()] = true;
        $this->touch();
    }

    public function disableChannel(NotificationChannel $channel): void
    {
        $this->channelPreferences[$channel->getValue()] = false;
        $this->touch();
    }

    public function isChannelEnabled(NotificationChannel $channel): bool
    {
        return $this->channelPreferences[$channel->getValue()] ?? true;
    }

    /**
     * @param array<string, bool> $preferences
     */
    public function updatePreferences(array $preferences): void
    {
        foreach (NotificationChannel::all() as $channel) {
            if (array_key_exists($channel, $preferences)) {
                $this->channelPreferences[$channel] = (bool) $preferences[$channel];
            }
        }

        $this->touch();
    }

    private function touch(): void
    {
        $this->updatedAt = new DateTimeImmutable();
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function getUserId(): string
    {
        return $this->userId;
    }

    /** @return array<string, bool> */
    public function getChannelPreferences(): array
    {
        return $this->channelPreferences;
    }

    public function getCreatedAt(): DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getUpdatedAt(): DateTimeImmutable
    {
        return $this->updatedAt;
    }

    /**
     * @param array<string, bool> $channelPreferences
     */
    public static function reconstitute(
        string $id,
        string $userId,
        array $channelPreferences,
        DateTimeImmutable $createdAt,
        DateTimeImmutable $updatedAt,
    ): self {
        return new self(
            id: $id,
            userId: $userId,
            channelPreferences: $channelPreferences,
            createdAt: $createdAt,
            updatedAt: $updatedAt,
        );
    }
}
