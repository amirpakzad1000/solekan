<?php

declare(strict_types=1);

namespace Studiobarg\Service\Application\IntegrationEvents;

use Eventing\Support\BaseDomainEvent;

final class ServiceUpdatedIntegration extends BaseDomainEvent
{
    public function __construct(
        public readonly string $serviceId,
        public readonly array $translations = [],
        public readonly array $oldTranslations = [],
        ?string $eventId = null,
        ?\DateTimeImmutable $occurredAt = null,
    ) {
        parent::__construct($eventId, $occurredAt);
    }

    public static function eventName(): string
    {
        return 'service.updated.integration';
    }

    public static function eventVersion(): int
    {
        return 1;
    }

    public function toPayload(): array
    {
        return [
            'service_id'       => $this->serviceId,
            'translations'     => $this->translations,
            'old_translations' => $this->oldTranslations,
        ];
    }

    public static function fromPayload(array $payload): static
    {
        return new static(
            serviceId:       $payload['service_id'] ?? $payload['serviceId'],
            translations:    $payload['translations'] ?? [],
            oldTranslations: $payload['old_translations'] ?? $payload['oldTranslations'] ?? [],
        );
    }
}

