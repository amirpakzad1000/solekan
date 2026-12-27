<?php

declare(strict_types=1);

namespace Studiobarg\Notification\Domain\Entities;

use DateTimeImmutable;
use Studiobarg\Notification\Domain\ValueObjects\TrackingEventType;

final class TrackingEvent
{
    private function __construct(
        private readonly string $id,
        private readonly string $notificationId,
        private readonly TrackingEventType $eventType,
        private readonly ?string $targetUrl,
        private readonly ?string $ipAddress,
        private readonly ?string $userAgent,
        private readonly DateTimeImmutable $createdAt,
    ) {}

    public static function record(
        string $id,
        string $notificationId,
        TrackingEventType $eventType,
        ?string $targetUrl = null,
        ?string $ipAddress = null,
        ?string $userAgent = null,
        ?DateTimeImmutable $createdAt = null,
    ): self {
        return new self(
            id: $id,
            notificationId: $notificationId,
            eventType: $eventType,
            targetUrl: $targetUrl !== null && trim($targetUrl) !== '' ? trim($targetUrl) : null,
            ipAddress: $ipAddress !== null && trim($ipAddress) !== '' ? trim($ipAddress) : null,
            userAgent: $userAgent !== null && trim($userAgent) !== '' ? trim($userAgent) : null,
            createdAt: $createdAt ?? new DateTimeImmutable(),
        );
    }

    public static function open(
        string $id,
        string $notificationId,
        ?string $ipAddress = null,
        ?string $userAgent = null,
    ): self {
        return self::record($id, $notificationId, TrackingEventType::open(), null, $ipAddress, $userAgent);
    }

    public static function click(
        string $id,
        string $notificationId,
        string $targetUrl,
        ?string $ipAddress = null,
        ?string $userAgent = null,
    ): self {
        return self::record($id, $notificationId, TrackingEventType::click(), $targetUrl, $ipAddress, $userAgent);
    }

    public static function reconstitute(
        string $id,
        string $notificationId,
        TrackingEventType $eventType,
        ?string $targetUrl,
        ?string $ipAddress,
        ?string $userAgent,
        DateTimeImmutable $createdAt,
    ): self {
        return new self(
            id: $id,
            notificationId: $notificationId,
            eventType: $eventType,
            targetUrl: $targetUrl,
            ipAddress: $ipAddress,
            userAgent: $userAgent,
            createdAt: $createdAt,
        );
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function getNotificationId(): string
    {
        return $this->notificationId;
    }

    public function getEventType(): TrackingEventType
    {
        return $this->eventType;
    }

    public function getTargetUrl(): ?string
    {
        return $this->targetUrl;
    }

    public function getIpAddress(): ?string
    {
        return $this->ipAddress;
    }

    public function getUserAgent(): ?string
    {
        return $this->userAgent;
    }

    public function getCreatedAt(): DateTimeImmutable
    {
        return $this->createdAt;
    }
}
