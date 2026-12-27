<?php

declare(strict_types=1);

namespace Studiobarg\Notification\Domain\Repositories;

use Studiobarg\Notification\Domain\Entities\TrackingEvent;

interface TrackingRepositoryInterface
{
    public function save(TrackingEvent $event): void;

    public function findById(string $id): ?TrackingEvent;

    /**
     * @return list<TrackingEvent>
     */
    public function findByNotificationId(string $notificationId): array;

    public function countByNotificationIdAndType(string $notificationId, string $eventType): int;
}
