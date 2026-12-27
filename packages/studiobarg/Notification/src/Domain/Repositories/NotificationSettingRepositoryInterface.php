<?php

declare(strict_types=1);

namespace Studiobarg\Notification\Domain\Repositories;

use Studiobarg\Notification\Domain\Entities\NotificationSetting;

interface NotificationSettingRepositoryInterface
{
    public function save(NotificationSetting $setting): void;

    public function findByUserId(string $userId): ?NotificationSetting;
}
