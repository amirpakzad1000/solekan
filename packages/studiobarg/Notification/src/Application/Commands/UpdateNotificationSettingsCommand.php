<?php

declare(strict_types=1);

namespace Studiobarg\Notification\Application\Commands;

final class UpdateNotificationSettingsCommand
{
    /**
     * @param array<string, bool> $channelPreferences  e.g. ['email' => false, 'sms' => true]
     */
    public function __construct(
        public readonly string $userId,
        public readonly array $channelPreferences,
    ) {}
}
