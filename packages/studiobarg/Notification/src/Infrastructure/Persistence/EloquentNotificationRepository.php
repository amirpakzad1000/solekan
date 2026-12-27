<?php

declare(strict_types=1);

namespace Studiobarg\Notification\Infrastructure\Persistence;

use DateTimeImmutable;
use Studiobarg\Notification\Domain\Entities\NotificationMessage;
use Studiobarg\Notification\Domain\Repositories\NotificationRepositoryInterface;
use Studiobarg\Notification\Domain\ValueObjects\NotificationChannel;
use Studiobarg\Notification\Domain\ValueObjects\NotificationPayload;
use Studiobarg\Notification\Domain\ValueObjects\NotificationStatus;
use Studiobarg\Notification\Domain\ValueObjects\Recipient;
use Studiobarg\Notification\Infrastructure\Models\NotificationMessageModel;

final class EloquentNotificationRepository implements NotificationRepositoryInterface
{
    public function save(NotificationMessage $notification): void
    {
        $payload = $notification->getPayload();
        $recipient = $notification->getRecipient();

        NotificationMessageModel::query()->updateOrCreate(
            ['id' => $notification->getId()],
            [
                'tracking_code' => $notification->getTrackingCode(),
                'recipient_id' => $recipient->getUserId(),
                'channel' => $notification->getChannel()->getValue(),
                'status' => $notification->getStatus()->getValue(),
                'title' => $payload->getTitle(),
                'body' => $payload->getBody(),
                'data' => $payload->getData(),
                'recipient_email' => $recipient->getEmail(),
                'recipient_mobile' => $recipient->getMobile(),
                'queued_at' => $notification->getQueuedAt(),
                'sent_at' => $notification->getSentAt(),
                'read_at' => $notification->getReadAt(),
                'failed_at' => $notification->getFailedAt(),
                'failure_reason' => $notification->getFailureReason(),
            ]
        );
    }

    public function findById(string $id): ?NotificationMessage
    {
        $model = NotificationMessageModel::query()->find($id);

        return $model ? $this->toDomain($model) : null;
    }

    public function findByTrackingCode(string $trackingCode): ?NotificationMessage
    {
        if (trim($trackingCode) === '') {
            return null;
        }

        $model = NotificationMessageModel::query()
            ->where('tracking_code', $trackingCode)
            ->first();

        return $model ? $this->toDomain($model) : null;
    }

    public function findByRecipientId(string $recipientId, int $limit = 20, int $offset = 0): array
    {
        $models = NotificationMessageModel::query()
            ->where('recipient_id', $recipientId)
            ->orderByDesc('created_at')
            ->offset($offset)
            ->limit($limit)
            ->get();

        return $models->map(fn (NotificationMessageModel $model) => $this->toDomain($model))->all();
    }

    public function findUnreadDatabaseByRecipientId(string $recipientId): array
    {
        $models = NotificationMessageModel::query()
            ->where('recipient_id', $recipientId)
            ->where('channel', NotificationChannel::DATABASE)
            ->where('status', NotificationStatus::SENT)
            ->whereNull('read_at')
            ->orderBy('created_at')
            ->get();

        return $models->map(fn (NotificationMessageModel $model) => $this->toDomain($model))->all();
    }

    public function countUnreadByRecipientId(string $recipientId): int
    {
        return NotificationMessageModel::query()
            ->where('recipient_id', $recipientId)
            ->where('channel', NotificationChannel::DATABASE)
            ->whereNull('read_at')
            ->where('status', NotificationStatus::SENT)
            ->count();
    }

    public function delete(string $id): void
    {
        NotificationMessageModel::query()->where('id', $id)->delete();
    }

    private function toDomain(NotificationMessageModel $model): NotificationMessage
    {
        return NotificationMessage::reconstitute(
            id: (string) $model->id,
            recipient: new Recipient(
                userId: (string) $model->recipient_id,
                email: $model->recipient_email,
                mobile: $model->recipient_mobile,
            ),
            channel: NotificationChannel::fromString((string) $model->channel),
            payload: new NotificationPayload(
                title: (string) $model->title,
                body: (string) $model->body,
                data: is_array($model->data) ? $model->data : [],
            ),
            status: NotificationStatus::fromString((string) $model->status),
            createdAt: DateTimeImmutable::createFromInterface($model->created_at),
            updatedAt: DateTimeImmutable::createFromInterface($model->updated_at),
            queuedAt: $model->queued_at
                ? DateTimeImmutable::createFromInterface($model->queued_at)
                : null,
            sentAt: $model->sent_at
                ? DateTimeImmutable::createFromInterface($model->sent_at)
                : null,
            readAt: $model->read_at
                ? DateTimeImmutable::createFromInterface($model->read_at)
                : null,
            failedAt: $model->failed_at
                ? DateTimeImmutable::createFromInterface($model->failed_at)
                : null,
            failureReason: $model->failure_reason,
            trackingCode: $model->tracking_code,
        );
    }
}
