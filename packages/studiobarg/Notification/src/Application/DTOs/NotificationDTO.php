<?php

declare(strict_types=1);

namespace Studiobarg\Notification\Application\DTOs;

use Studiobarg\Notification\Domain\Entities\NotificationMessage;

final class NotificationDTO
{
    /**
     * @param array<string, mixed> $data
     */
    public function __construct(
        public readonly string $id,
        public readonly string $recipientId,
        public readonly string $channel,
        public readonly string $status,
        public readonly string $title,
        public readonly string $body,
        public readonly array $data,
        public readonly string $createdAt,
        public readonly string $updatedAt,
        public readonly ?string $queuedAt = null,
        public readonly ?string $sentAt = null,
        public readonly ?string $readAt = null,
        public readonly ?string $failedAt = null,
        public readonly ?string $failureReason = null,
    ) {}

    public static function fromEntity(NotificationMessage $notification): self
    {
        $payload = $notification->getPayload();

        return new self(
            id: $notification->getId(),
            recipientId: $notification->getRecipient()->getUserId(),
            channel: $notification->getChannel()->getValue(),
            status: $notification->getStatus()->getValue(),
            title: $payload->getTitle(),
            body: $payload->getBody(),
            data: $payload->getData(),
            createdAt: $notification->getCreatedAt()->format(DATE_ATOM),
            updatedAt: $notification->getUpdatedAt()->format(DATE_ATOM),
            queuedAt: $notification->getQueuedAt()?->format(DATE_ATOM),
            sentAt: $notification->getSentAt()?->format(DATE_ATOM),
            readAt: $notification->getReadAt()?->format(DATE_ATOM),
            failedAt: $notification->getFailedAt()?->format(DATE_ATOM),
            failureReason: $notification->getFailureReason(),
        );
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'recipient_id' => $this->recipientId,
            'channel' => $this->channel,
            'status' => $this->status,
            'title' => $this->title,
            'body' => $this->body,
            'data' => $this->data,
            'created_at' => $this->createdAt,
            'updated_at' => $this->updatedAt,
            'queued_at' => $this->queuedAt,
            'sent_at' => $this->sentAt,
            'read_at' => $this->readAt,
            'failed_at' => $this->failedAt,
            'failure_reason' => $this->failureReason,
        ];
    }
}
