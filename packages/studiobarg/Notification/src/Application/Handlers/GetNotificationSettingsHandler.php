<?php

declare(strict_types=1);

namespace Studiobarg\Notification\Application\Handlers;

use Illuminate\Support\Str;
use Studiobarg\Notification\Application\DTOs\NotificationSettingDTO;
use Studiobarg\Notification\Application\Queries\GetNotificationSettingsQuery;
use Studiobarg\Notification\Domain\Entities\NotificationSetting;
use Studiobarg\Notification\Domain\Repositories\NotificationSettingRepositoryInterface;

final class GetNotificationSettingsHandler
{
    public function __construct(
        private readonly NotificationSettingRepositoryInterface $repository,
    ) {}

    public function handle(GetNotificationSettingsQuery $query): NotificationSettingDTO
    {
        $setting = $this->repository->findByUserId($query->userId);

        if ($setting === null) {
            $setting = NotificationSetting::create(
                id: (string) Str::uuid(),
                userId: $query->userId,
            );
            $this->repository->save($setting);
        }

        return NotificationSettingDTO::fromEntity($setting);
    }
}
