<?php

declare(strict_types=1);

namespace Studiobarg\Form\Application\IntegrationEvents;

use DateTimeImmutable;
use Eventing\Support\BaseDomainEvent;

final class FormCreatedIntegration extends BaseDomainEvent
{
    public function __construct(
        public readonly string $formId,
        public readonly ?string $formSlug = null,
        public readonly ?string $name = null,
        ?string $eventId = null,
        ?DateTimeImmutable $occurredAt = null,
    ) {
        parent::__construct($eventId, $occurredAt);
    }

    public static function eventName(): string
    {
        return 'form.created.integration';
    }

    public static function eventVersion(): int
    {
        return 1;
    }

    public function toPayload(): array
    {
        return [
            'form_id' => $this->formId,
            'form_slug' => $this->formSlug,
            'name' => $this->name,
        ];
    }

    public static function fromPayload(array $payload): static
    {
        return new static(
            formId: (string) ($payload['form_id'] ?? ''),
            formSlug: isset($payload['form_slug']) ? (string) $payload['form_slug'] : null,
            name: isset($payload['name']) ? (string) $payload['name'] : null,
        );
    }
}
