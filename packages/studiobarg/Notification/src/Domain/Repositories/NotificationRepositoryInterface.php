<?php

declare(strict_types=1);

namespace Studiobarg\Notification\Domain\Repositories;

use Studiobarg\Notification\Domain\Entities\NotificationMessage;

interface NotificationRepositoryInterface
{
    public function save(NotificationMessage $notification): void;

    public function findById(string $id): ?NotificationMessage;

    public function findByTrackingCode(string $trackingCode): ?NotificationMessage;

    /**
     * @return list<NotificationMessage>
     */
    public function findByRecipientId(string $recipientId, int $limit = 20, int $offset = 0): array;

    /**
     * Unread database-channel notifications for a recipient (write-side bulk mark-as-read).
     *
     * @return list<NotificationMessage>
     */
    public function findUnreadDatabaseByRecipientId(string $recipientId): array;

    public function countUnreadByRecipientId(string $recipientId): int;

    public function delete(string $id): void;
}
