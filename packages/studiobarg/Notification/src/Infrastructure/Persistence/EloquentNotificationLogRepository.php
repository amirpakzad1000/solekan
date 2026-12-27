<?php

declare(strict_types=1);

namespace Studiobarg\Notification\Infrastructure\Persistence;

use DateTimeImmutable;
use Illuminate\Contracts\Pagination\CursorPaginator;
use Studiobarg\Notification\Domain\Entities\NotificationLog;
use Studiobarg\Notification\Domain\Repositories\NotificationLogRepositoryInterface;
use Studiobarg\Notification\Domain\ValueObjects\DeliveryStatus;
use Studiobarg\Notification\Infrastructure\Models\NotificationLogModel;

final class EloquentNotificationLogRepository implements NotificationLogRepositoryInterface
{
    public function save(NotificationLog $log): void
    {
        NotificationLogModel::query()->updateOrCreate(
            ['id' => $log->getId()],
            [
                'notification_id' => $log->getNotificationId(),
                'provider_reference_id' => $log->getProviderReferenceId(),
                'status' => $log->getStatus()->getValue(),
                'error_message' => $log->getErrorMessage(),
            ]
        );
    }

    public function findById(string $id): ?NotificationLog
    {
        $model = NotificationLogModel::query()->find($id);

        return $model ? $this->toDomain($model) : null;
    }

    public function findByProviderReferenceId(string $providerReferenceId): ?NotificationLog
    {
        $model = NotificationLogModel::query()
            ->where('provider_reference_id', $providerReferenceId)
            ->first();

        return $model ? $this->toDomain($model) : null;
    }

    /**
     * @return list<NotificationLog>
     */
    public function findByNotificationId(string $notificationId, int $limit = 50): array
    {
        $models = NotificationLogModel::query()
            ->where('notification_id', $notificationId)
            ->orderByDesc('created_at')
            ->limit($limit)
            ->get();

        return $models->map(fn (NotificationLogModel $model) => $this->toDomain($model))->all();
    }

    /**
     * Keyset-based cursor pagination for high-volume logs.
     * Prevents deep-offset table scans on millions of rows.
     */
    public function cursorPaginate(
        int $perPage = 25,
        ?string $cursor = null,
        ?string $status = null,
        ?string $notificationId = null
    ): CursorPaginator {
        $query = NotificationLogModel::query();

        if ($notificationId !== null && trim($notificationId) !== '') {
            $query->where('notification_id', trim($notificationId));
        }

        if ($status !== null && trim($status) !== '') {
            $query->where('status', trim($status));
        }

        // Strictly indexed deterministic ordering for keyset cursor pagination
        $paginator = $query->orderBy('created_at', 'desc')
            ->orderBy('id', 'desc')
            ->cursorPaginate(
                perPage: $perPage,
                columns: ['*'],
                cursorName: 'cursor',
                cursor: $cursor
            );

        return $paginator->through(fn (NotificationLogModel $model) => $this->toDomain($model));
    }

    /**
     * Constant-time indexed chunking using primary key for batch processing millions of logs.
     *
     * @param int $chunkSize
     * @param callable(list<NotificationLog>): void $callback
     */
    public function chunkById(int $chunkSize, callable $callback): void
    {
        NotificationLogModel::query()
            ->orderBy('id', 'asc')
            ->chunkById($chunkSize, function ($models) use ($callback) {
                $logs = $models->map(fn (NotificationLogModel $model) => $this->toDomain($model))->all();
                $callback($logs);
            });
    }

    private function toDomain(NotificationLogModel $model): NotificationLog
    {
        return NotificationLog::reconstitute(
            id: (string) $model->id,
            notificationId: (string) $model->notification_id,
            providerReferenceId: (string) $model->provider_reference_id,
            status: DeliveryStatus::fromString((string) $model->status),
            errorMessage: $model->error_message,
            createdAt: DateTimeImmutable::createFromInterface($model->created_at),
            updatedAt: DateTimeImmutable::createFromInterface($model->updated_at),
        );
    }
}
