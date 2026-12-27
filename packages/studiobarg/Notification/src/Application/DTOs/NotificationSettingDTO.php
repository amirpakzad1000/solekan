<?php

declare(strict_types=1);

namespace Studiobarg\Notification\Application\DTOs;

use Studiobarg\Notification\Domain\Entities\NotificationSetting;

final class NotificationSettingDTO
{
    /**
     * @param array<string, bool> $channelPreferences
     */
    public function __construct(
        public readonly string $id,
        public readonly string $userId,
        public readonly array $channelPreferences,
        public readonly string $createdAt,
        public readonly string $updatedAt,
    ) {}

    public static function fromEntity(NotificationSetting $setting): self
    {
        return new self(
            id: $setting->getId(),
            userId: $setting->getUserId(),
            channelPreferences: $setting->getChannelPreferences(),
            createdAt: $setting->getCreatedAt()->format(DATE_ATOM),
            updatedAt: $setting->getUpdatedAt()->format(DATE_ATOM),
        );
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'user_id' => $this->userId,
            'channel_preferences' => $this->channelPreferences,
            'created_at' => $this->createdAt,
            'updated_at' => $this->updatedAt,
        ];
    }
}
