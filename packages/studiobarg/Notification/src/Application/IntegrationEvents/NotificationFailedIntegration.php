<?php

declare(strict_types=1);

namespace Studiobarg\Notification\Application\IntegrationEvents;

use DateTimeImmutable;
use Eventing\Support\BaseDomainEvent;

final class NotificationFailedIntegration extends BaseDomainEvent
{
    public function __construct(
        public readonly string $notificationId,
        public readonly string $channel,
        public readonly string $reason,
        ?string $eventId = null,
        ?DateTimeImmutable $occurredAt = null,
    ) {
        parent::__construct($eventId, $occurredAt);
    }

    public static function eventName(): string
    {
        return 'notification.failed.integration';
    }

    public static function eventVersion(): int
    {
        return 1;
    }

    public function toPayload(): array
    {
        return [
            'notification_id' => $this->notificationId,
            'channel' => $this->channel,
            'reason' => $this->reason,
        ];
    }

    public static function fromPayload(array $payload): static
    {
        return new static(
            notificationId: $payload['notification_id'],
            channel: $payload['channel'],
            reason: $payload['reason'],
        );
    }
}
