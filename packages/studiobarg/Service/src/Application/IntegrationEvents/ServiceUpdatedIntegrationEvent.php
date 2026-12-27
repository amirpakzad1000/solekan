<?php

declare(strict_types=1);

namespace Studiobarg\Service\Application\IntegrationEvents;

use DateTimeImmutable;
use Eventing\Events\BaseIntegrationEvent;

final class ServiceUpdatedIntegrationEvent extends BaseIntegrationEvent
{
    public function __construct(
        public readonly string  $serviceId,
        public readonly ?string $categoryId,
        public readonly array   $translations = [],
        public readonly array   $oldTranslations = [],
        ?string                 $eventId = null,
        ?DateTimeImmutable      $occurredAt = null,
        ?array                  $metadata = null,
    ) {
        parent::__construct(
            payload: [
                'serviceId'       => $serviceId,
                'categoryId'      => $categoryId,
                'translations'    => $translations,
                'oldTranslations' => $oldTranslations,
                'occurredAt'      => ($occurredAt ?? new DateTimeImmutable())->format(DATE_ATOM),
            ],
            eventId: $eventId,
            occurredAt: $occurredAt,
            metadata: $metadata,
        );
    }

    public static function eventName(): string
    {
        return 'service.updated';
    }

    public static function eventVersion(): int
    {
        return 1;
    }

    public static function fromPayload(array $payload): static
    {
        return new static(
            serviceId:       $payload['serviceId'],
            categoryId:      $payload['categoryId'] ?? null,
            translations:    $payload['translations'] ?? [],
            oldTranslations: $payload['oldTranslations'] ?? [],
        );
    }
}
