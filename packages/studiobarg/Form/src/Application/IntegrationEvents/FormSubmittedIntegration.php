<?php

declare(strict_types=1);

namespace Studiobarg\Form\Application\IntegrationEvents;

use DateTimeImmutable;
use Eventing\Support\BaseDomainEvent;

final class FormSubmittedIntegration extends BaseDomainEvent
{
    public function __construct(
        public readonly string $submissionId,
        public readonly string $formId,
        ?string $eventId = null,
        ?DateTimeImmutable $occurredAt = null,
    ) {
        parent::__construct($eventId, $occurredAt);
    }

    public static function eventName(): string
    {
        return 'form.submitted.integration';
    }

    public static function eventVersion(): int
    {
        return 1;
    }

    public function toPayload(): array
    {
        return [
            'submission_id' => $this->submissionId,
            'form_id' => $this->formId,
        ];
    }

    public static function fromPayload(array $payload): static
    {
        return new static(
            submissionId: (string) ($payload['submission_id'] ?? ''),
            formId: (string) ($payload['form_id'] ?? ''),
        );
    }
}
