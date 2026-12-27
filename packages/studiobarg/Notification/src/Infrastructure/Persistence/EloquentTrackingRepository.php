<?php

declare(strict_types=1);

namespace Studiobarg\Notification\Infrastructure\Persistence;

use DateTimeImmutable;
use Studiobarg\Notification\Domain\Entities\TrackingEvent;
use Studiobarg\Notification\Domain\Repositories\TrackingRepositoryInterface;
use Studiobarg\Notification\Domain\ValueObjects\TrackingEventType;
use Studiobarg\Notification\Infrastructure\Models\NotificationTrackingModel;

final class EloquentTrackingRepository implements TrackingRepositoryInterface
{
    public function save(TrackingEvent $event): void
    {
        NotificationTrackingModel::query()->updateOrCreate(
            ['id' => $event->getId()],
            [
                'notification_id' => $event->getNotificationId(),
                'event_type' => $event->getEventType()->getValue(),
                'target_url' => $event->getTargetUrl(),
                'ip_address' => $event->getIpAddress(),
                'user_agent' => $event->getUserAgent(),
                'created_at' => $event->getCreatedAt(),
            ]
        );
    }

    public function findById(string $id): ?TrackingEvent
    {
        $model = NotificationTrackingModel::query()->find($id);

        return $model ? $this->toDomain($model) : null;
    }

    /**
     * @return list<TrackingEvent>
     */
    public function findByNotificationId(string $notificationId): array
    {
        $models = NotificationTrackingModel::query()
            ->where('notification_id', $notificationId)
            ->orderByDesc('created_at')
            // created_at has no sub-second precision; burst events need a stable tiebreak.
            ->orderBy('id')
            ->get();

        return $models
            ->map(fn (NotificationTrackingModel $model) => $this->toDomain($model))
            ->all();
    }

    public function countByNotificationIdAndType(string $notificationId, string $eventType): int
    {
        return NotificationTrackingModel::query()
            ->where('notification_id', $notificationId)
            ->where('event_type', $eventType)
            ->count();
    }

    private function toDomain(NotificationTrackingModel $model): TrackingEvent
    {
        return TrackingEvent::reconstitute(
            id: (string) $model->id,
            notificationId: (string) $model->notification_id,
            eventType: TrackingEventType::fromString((string) $model->event_type),
            targetUrl: $model->target_url,
            ipAddress: $model->ip_address,
            userAgent: $model->user_agent,
            createdAt: DateTimeImmutable::createFromInterface($model->created_at),
        );
    }
}
