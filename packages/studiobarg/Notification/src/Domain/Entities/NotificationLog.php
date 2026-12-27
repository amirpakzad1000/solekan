<?php

declare(strict_types=1);

namespace Studiobarg\Notification\Domain\Entities;

use DateTimeImmutable;
use DomainException;
use Studiobarg\Notification\Domain\ValueObjects\DeliveryStatus;

final class NotificationLog
{
    private function __construct(
        private readonly string $id,
        private readonly string $notificationId,
        private readonly string $providerReferenceId,
        private DeliveryStatus $status,
        private ?string $errorMessage,
        private readonly DateTimeImmutable $createdAt,
        private DateTimeImmutable $updatedAt,
    ) {}

    public static function create(
        string $id,
        string $notificationId,
        string $providerReferenceId,
        ?DeliveryStatus $status = null,
    ): self {
        $providerReferenceId = trim($providerReferenceId);

        if ($providerReferenceId === '') {
            throw new DomainException('Provider reference ID cannot be empty.');
        }

        $now = new DateTimeImmutable();

        return new self(
            id: $id,
            notificationId: $notificationId,
            providerReferenceId: $providerReferenceId,
            status: $status ?? DeliveryStatus::sent(),
            errorMessage: null,
            createdAt: $now,
            updatedAt: $now,
        );
    }

    public function markDelivered(): void
    {
        if ($this->status->isFailed()) {
            throw new DomainException('Cannot mark a failed delivery log as delivered.');
        }

        $this->status = DeliveryStatus::delivered();
        $this->errorMessage = null;
        $this->touch();
    }

    public function markFailed(?string $errorMessage = null): void
    {
        $this->status = DeliveryStatus::failed();
        $this->errorMessage = $errorMessage !== null && trim($errorMessage) !== ''
            ? trim($errorMessage)
            : 'Delivery failed';
        $this->touch();
    }

    public function updateStatus(DeliveryStatus $status, ?string $errorMessage = null): void
    {
        if ($status->isDelivered()) {
            $this->markDelivered();

            return;
        }

        if ($status->isFailed()) {
            $this->markFailed($errorMessage);

            return;
        }

        $this->status = $status;
        $this->errorMessage = null;
        $this->touch();
    }

    private function touch(): void
    {
        $this->updatedAt = new DateTimeImmutable();
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function getNotificationId(): string
    {
        return $this->notificationId;
    }

    public function getProviderReferenceId(): string
    {
        return $this->providerReferenceId;
    }

    public function getStatus(): DeliveryStatus
    {
        return $this->status;
    }

    public function getErrorMessage(): ?string
    {
        return $this->errorMessage;
    }

    public function getCreatedAt(): DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getUpdatedAt(): DateTimeImmutable
    {
        return $this->updatedAt;
    }

    public static function reconstitute(
        string $id,
        string $notificationId,
        string $providerReferenceId,
        DeliveryStatus $status,
        ?string $errorMessage,
        DateTimeImmutable $createdAt,
        DateTimeImmutable $updatedAt,
    ): self {
        return new self(
            id: $id,
            notificationId: $notificationId,
            providerReferenceId: $providerReferenceId,
            status: $status,
            errorMessage: $errorMessage,
            createdAt: $createdAt,
            updatedAt: $updatedAt,
        );
    }
}
