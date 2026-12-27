<?php

declare(strict_types=1);

namespace Studiobarg\Notification\Domain\Entities;

use DateTimeImmutable;
use DomainException;
use Studiobarg\Notification\Domain\Events\NotificationCreated;
use Studiobarg\Notification\Domain\Events\NotificationFailed;
use Studiobarg\Notification\Domain\Events\NotificationQueued;
use Studiobarg\Notification\Domain\Events\NotificationRead;
use Studiobarg\Notification\Domain\Events\NotificationSent;
use Studiobarg\Notification\Domain\ValueObjects\NotificationChannel;
use Studiobarg\Notification\Domain\ValueObjects\NotificationPayload;
use Studiobarg\Notification\Domain\ValueObjects\NotificationStatus;
use Studiobarg\Notification\Domain\ValueObjects\Recipient;

final class NotificationMessage
{
    /** @var list<object> */
    private array $domainEvents = [];

    private function __construct(
        private readonly string $id,
        private Recipient $recipient,
        private NotificationChannel $channel,
        private NotificationPayload $payload,
        private NotificationStatus $status,
        private readonly DateTimeImmutable $createdAt,
        private DateTimeImmutable $updatedAt,
        private ?DateTimeImmutable $queuedAt = null,
        private ?DateTimeImmutable $sentAt = null,
        private ?DateTimeImmutable $readAt = null,
        private ?DateTimeImmutable $failedAt = null,
        private ?string $failureReason = null,
        private ?string $trackingCode = null,
    ) {}

    public static function create(
        string $id,
        Recipient $recipient,
        NotificationChannel $channel,
        NotificationPayload $payload,
    ): self {
        $now = new DateTimeImmutable();

        $notification = new self(
            id: $id,
            recipient: $recipient,
            channel: $channel,
            payload: $payload,
            status: NotificationStatus::pending(),
            createdAt: $now,
            updatedAt: $now,
        );

        $notification->recordEvent(new NotificationCreated(
            notificationId: $id,
            recipientId: $recipient->getUserId(),
            channel: $channel->getValue(),
        ));

        return $notification;
    }

    public function markAsQueued(): void
    {
        $this->transitionTo(NotificationStatus::queued());
        $this->queuedAt = new DateTimeImmutable();
        $this->touch();

        $this->recordEvent(new NotificationQueued($this->id, $this->channel->getValue()));
    }

    public function markAsSent(): void
    {
        $this->transitionTo(NotificationStatus::sent());
        $this->sentAt = new DateTimeImmutable();
        $this->failureReason = null;
        $this->failedAt = null;
        $this->touch();

        $this->recordEvent(new NotificationSent($this->id, $this->channel->getValue()));
    }

    public function markAsFailed(string $reason): void
    {
        $this->transitionTo(NotificationStatus::failed());
        $this->failedAt = new DateTimeImmutable();
        $this->failureReason = trim($reason) !== '' ? trim($reason) : 'Unknown failure';
        $this->touch();

        $this->recordEvent(new NotificationFailed(
            notificationId: $this->id,
            channel: $this->channel->getValue(),
            reason: $this->failureReason,
        ));
    }

    public function markAsRead(): void
    {
        if ($this->status->isRead()) {
            return;
        }

        if (! $this->channel->isDatabase()) {
            throw new DomainException('Only database-channel notifications can be marked as read.');
        }

        $this->transitionTo(NotificationStatus::read());
        $this->readAt = new DateTimeImmutable();
        $this->touch();

        $this->recordEvent(new NotificationRead($this->id, $this->recipient->getUserId()));
    }

    public function retry(): void
    {
        if (! $this->status->isFailed()) {
            throw new DomainException('Only failed notifications can be retried.');
        }

        $this->transitionTo(NotificationStatus::pending());
        $this->failureReason = null;
        $this->failedAt = null;
        $this->touch();
    }

    /**
     * A tracking code is issued once per message and never rotated: links and
     * pixels already delivered to the recipient would stop resolving otherwise.
     */
    public function assignTrackingCode(string $code): void
    {
        $code = trim($code);

        if ($code === '') {
            throw new DomainException('Tracking code cannot be empty.');
        }

        if ($this->trackingCode !== null && $this->trackingCode !== $code) {
            throw new DomainException(
                "Notification [{$this->id}] already has tracking code [{$this->trackingCode}]."
            );
        }

        $this->trackingCode = $code;
        $this->touch();
    }

    public function applyTrackedBody(string $body): bool
    {
        if ($this->trackingCode === null) {
            throw new DomainException('Cannot apply a tracked body before a tracking code is issued.');
        }

        if ($this->payload->getBody() === $body) {
            return false;
        }

        $this->payload = new NotificationPayload(
            title: $this->payload->getTitle(),
            body: $body,
            data: $this->payload->getData(),
        );
        $this->touch();

        return true;
    }

    private function transitionTo(NotificationStatus $next): void
    {
        if (! $this->status->canTransitionTo($next)) {
            throw new DomainException(
                "Cannot transition notification from [{$this->status}] to [{$next}]."
            );
        }

        $this->status = $next;
    }

    private function touch(): void
    {
        $this->updatedAt = new DateTimeImmutable();
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function getRecipient(): Recipient
    {
        return $this->recipient;
    }

    public function getChannel(): NotificationChannel
    {
        return $this->channel;
    }

    public function getPayload(): NotificationPayload
    {
        return $this->payload;
    }

    public function getStatus(): NotificationStatus
    {
        return $this->status;
    }

    public function getCreatedAt(): DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getUpdatedAt(): DateTimeImmutable
    {
        return $this->updatedAt;
    }

    public function getQueuedAt(): ?DateTimeImmutable
    {
        return $this->queuedAt;
    }

    public function getSentAt(): ?DateTimeImmutable
    {
        return $this->sentAt;
    }

    public function getReadAt(): ?DateTimeImmutable
    {
        return $this->readAt;
    }

    public function getFailedAt(): ?DateTimeImmutable
    {
        return $this->failedAt;
    }

    public function getFailureReason(): ?string
    {
        return $this->failureReason;
    }

    public function getTrackingCode(): ?string
    {
        return $this->trackingCode;
    }

    public function hasTrackingCode(): bool
    {
        return $this->trackingCode !== null;
    }

    private function recordEvent(object $event): void
    {
        $this->domainEvents[] = $event;
    }

    /** @return list<object> */
    public function pullEvents(): array
    {
        $events = $this->domainEvents;
        $this->domainEvents = [];

        return $events;
    }

    public static function reconstitute(
        string $id,
        Recipient $recipient,
        NotificationChannel $channel,
        NotificationPayload $payload,
        NotificationStatus $status,
        DateTimeImmutable $createdAt,
        DateTimeImmutable $updatedAt,
        ?DateTimeImmutable $queuedAt = null,
        ?DateTimeImmutable $sentAt = null,
        ?DateTimeImmutable $readAt = null,
        ?DateTimeImmutable $failedAt = null,
        ?string $failureReason = null,
        ?string $trackingCode = null,
    ): self {
        return new self(
            id: $id,
            recipient: $recipient,
            channel: $channel,
            payload: $payload,
            status: $status,
            createdAt: $createdAt,
            updatedAt: $updatedAt,
            queuedAt: $queuedAt,
            sentAt: $sentAt,
            readAt: $readAt,
            failedAt: $failedAt,
            failureReason: $failureReason,
            trackingCode: $trackingCode,
        );
    }
}
