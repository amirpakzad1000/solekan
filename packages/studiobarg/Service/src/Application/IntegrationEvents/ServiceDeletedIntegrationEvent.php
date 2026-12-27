<?php

declare(strict_types=1);

namespace Studiobarg\Service\Application\IntegrationEvents;

use DateTimeImmutable;
use Eventing\Events\BaseIntegrationEvent;

final class ServiceDeletedIntegrationEvent extends BaseIntegrationEvent
{
    public function __construct(
        public readonly string  $serviceId,
        public readonly ?string $categoryId,
        public readonly array   $translations = [],
        public readonly bool    $forceDelete = false,
        ?string                 $eventId = null,
        ?DateTimeImmutable      $occurredAt = null,
        ?array                  $metadata = null,
    ) {
        parent::__construct(
            payload: [
                'serviceId'    => $serviceId,
                'categoryId'   => $categoryId,
                'translations' => $translations,
                'forceDelete'  => $forceDelete,
                'occurredAt'   => ($occurredAt ?? new DateTimeImmutable())->format(DATE_ATOM),
            ],
            eventId: $eventId,
            occurredAt: $occurredAt,
            metadata: $metadata,
        );
    }

    public static function eventName(): string
    {
        return 'service.deleted';
    }

    public static function eventVersion(): int
    {
        return 1;
    }

    public static function fromPayload(array $payload): static
    {
        return new static(
            serviceId:    $payload['serviceId'],
            categoryId:   $payload['categoryId'] ?? null,
            translations: $payload['translations'] ?? [],
            forceDelete:  $payload['forceDelete'] ?? false,
        );
    }
}
