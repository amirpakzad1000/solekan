<?php

declare(strict_types=1);

namespace Studiobarg\Notification\Domain\Repositories;

use Illuminate\Contracts\Pagination\CursorPaginator;
use Studiobarg\Notification\Domain\Entities\NotificationLog;

/**
 * NotificationLogRepositoryInterface
 * 
 * Scalable Repository Contract for Notification Delivery Logs.
 * Eliminates standard offset/limit pagination in favor of keyset cursor pagination
 * and indexed primary-key chunking to support tables with millions of rows.
 */
interface NotificationLogRepositoryInterface
{
    public function save(NotificationLog $log): void;

    public function findById(string $id): ?NotificationLog;

    public function findByProviderReferenceId(string $providerReferenceId): ?NotificationLog;

    /**
     * Retrieve logs for a specific notification with a safety limit.
     *
     * @return list<NotificationLog>
     */
    public function findByNotificationId(string $notificationId, int $limit = 50): array;

    /**
     * Keyset-based cursor pagination for high-volume logs.
     * Guaranteed O(1) lookup performance without deep-offset table scans.
     */
    public function cursorPaginate(
        int $perPage = 25,
        ?string $cursor = null,
        ?string $status = null,
        ?string $notificationId = null
    ): CursorPaginator;

    /**
     * Indexed constant-time chunking for batch processing millions of logs.
     *
     * @param int $chunkSize
     * @param callable(list<NotificationLog>): void $callback
     */
    public function chunkById(int $chunkSize, callable $callback): void;
}
