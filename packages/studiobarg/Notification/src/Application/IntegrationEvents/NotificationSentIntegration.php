<?php

declare(strict_types=1);

namespace Studiobarg\Notification\Application\IntegrationEvents;

use DateTimeImmutable;
use Eventing\Support\BaseDomainEvent;

final class NotificationSentIntegration extends BaseDomainEvent
{
    public function __construct(
        public readonly string $notificationId,
        public readonly string $channel,
        ?string $eventId = null,
        ?DateTimeImmutable $occurredAt = null,
    ) {
        parent::__construct($eventId, $occurredAt);
    }

    public static function eventName(): string
    {
        return 'notification.sent.integration';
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
        ];
    }

    public static function fromPayload(array $payload): static
    {
        return new static(
            notificationId: $payload['notification_id'],
            channel: $payload['channel'],
        );
    }
}
