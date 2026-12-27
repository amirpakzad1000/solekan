<?php

declare(strict_types=1);

namespace Studiobarg\Notification\Infrastructure\Persistence;

use Studiobarg\Notification\Application\DTOs\NotificationDTO;
use Studiobarg\Notification\Application\DTOs\PaginatedNotificationsDTO;
use Studiobarg\Notification\Application\Queries\GetUserNotificationsQuery;
use Studiobarg\Notification\Application\Repositories\NotificationReadModelInterface;
use Studiobarg\Notification\Domain\ValueObjects\NotificationChannel;
use Studiobarg\Notification\Domain\ValueObjects\NotificationStatus;
use Studiobarg\Notification\Infrastructure\Models\NotificationMessageModel;

final class EloquentNotificationReadModel implements NotificationReadModelInterface
{
    public function paginateForUser(GetUserNotificationsQuery $query): PaginatedNotificationsDTO
    {
        $builder = NotificationMessageModel::query()->orderByDesc('created_at');

        if ($query->recipientId !== null && $query->recipientId !== '') {
            $builder->where('recipient_id', $query->recipientId);
        }

        if ($query->unreadOnly) {
            $builder->where('channel', NotificationChannel::DATABASE)
                ->whereNull('read_at')
                ->where('status', NotificationStatus::SENT);
        }

        if ($query->channel !== null && $query->channel !== '') {
            $builder->where('channel', $query->channel);
        }

        if ($query->status !== null && $query->status !== '') {
            $builder->where('status', $query->status);
        }

        $paginator = $builder->paginate(
            perPage: max(1, $query->perPage),
            page: max(1, $query->page),
        );

        $items = collect($paginator->items())
            ->map(fn (NotificationMessageModel $model) => $this->toDto($model))
            ->values()
            ->all();

        return new PaginatedNotificationsDTO(
            items: $items,
            total: $paginator->total(),
            page: $paginator->currentPage(),
            perPage: $paginator->perPage(),
        );
    }

    public function findById(string $notificationId): ?NotificationDTO
    {
        $model = NotificationMessageModel::query()->find($notificationId);

        return $model ? $this->toDto($model) : null;
    }

    public function countUnread(string $recipientId): int
    {
        return NotificationMessageModel::query()
            ->where('recipient_id', $recipientId)
            ->where('channel', NotificationChannel::DATABASE)
            ->whereNull('read_at')
            ->where('status', NotificationStatus::SENT)
            ->count();
    }

    private function toDto(NotificationMessageModel $model): NotificationDTO
    {
        return new NotificationDTO(
            id: (string) $model->id,
            recipientId: (string) $model->recipient_id,
            channel: (string) $model->channel,
            status: (string) $model->status,
            title: (string) $model->title,
            body: (string) $model->body,
            data: is_array($model->data) ? $model->data : [],
            createdAt: $model->created_at?->toAtomString() ?? '',
            updatedAt: $model->updated_at?->toAtomString() ?? '',
            queuedAt: $model->queued_at?->toAtomString(),
            sentAt: $model->sent_at?->toAtomString(),
            readAt: $model->read_at?->toAtomString(),
            failedAt: $model->failed_at?->toAtomString(),
            failureReason: $model->failure_reason,
        );
    }
}
