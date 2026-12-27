<?php

declare(strict_types=1);

namespace Studiobarg\Notification\Infrastructure\Persistence;

use DateTimeImmutable;
use Studiobarg\Notification\Domain\Entities\NotificationSetting;
use Studiobarg\Notification\Domain\Repositories\NotificationSettingRepositoryInterface;
use Studiobarg\Notification\Infrastructure\Models\NotificationSettingModel;

final class EloquentNotificationSettingRepository implements NotificationSettingRepositoryInterface
{
    public function save(NotificationSetting $setting): void
    {
        NotificationSettingModel::query()->updateOrCreate(
            ['id' => $setting->getId()],
            [
                'user_id' => $setting->getUserId(),
                'channel_preferences' => $setting->getChannelPreferences(),
            ]
        );
    }

    public function findByUserId(string $userId): ?NotificationSetting
    {
        $model = NotificationSettingModel::query()->where('user_id', $userId)->first();

        if ($model === null) {
            return null;
        }

        return NotificationSetting::reconstitute(
            id: (string) $model->id,
            userId: (string) $model->user_id,
            channelPreferences: is_array($model->channel_preferences) ? $model->channel_preferences : [],
            createdAt: DateTimeImmutable::createFromInterface($model->created_at),
            updatedAt: DateTimeImmutable::createFromInterface($model->updated_at),
        );
    }
}
