<?php

declare(strict_types=1);

namespace Studiobarg\Notification\Application\Handlers;

use Illuminate\Support\Str;
use Studiobarg\Notification\Application\Commands\UpdateNotificationSettingsCommand;
use Studiobarg\Notification\Application\DTOs\NotificationSettingDTO;
use Studiobarg\Notification\Domain\Entities\NotificationSetting;
use Studiobarg\Notification\Domain\Repositories\NotificationSettingRepositoryInterface;

final class UpdateNotificationSettingsHandler
{
    public function __construct(
        private readonly NotificationSettingRepositoryInterface $repository,
    ) {}

    public function handle(UpdateNotificationSettingsCommand $command): NotificationSettingDTO
    {
        $setting = $this->repository->findByUserId($command->userId);

        if ($setting === null) {
            $setting = NotificationSetting::create(
                id: (string) Str::uuid(),
                userId: $command->userId,
                channelPreferences: $command->channelPreferences,
            );
        } else {
            $setting->updatePreferences($command->channelPreferences);
        }

        $this->repository->save($setting);

        return NotificationSettingDTO::fromEntity($setting);
    }
}
