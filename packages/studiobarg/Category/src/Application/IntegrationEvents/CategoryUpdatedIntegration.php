<?php

declare(strict_types=1);

namespace Studiobarg\Category\Application\IntegrationEvents;

use Eventing\Support\BaseDomainEvent;
use Studiobarg\Category\Domain\ValueObjects\Context;

final class CategoryUpdatedIntegration extends BaseDomainEvent
{
    public function __construct(
        public readonly string $categoryId,
        public readonly Context $context,
        public readonly ?string $parentId,
        public readonly bool $isActive,
        public readonly array $translations,
        public readonly array $changes = [],
        ?string $eventId = null,
        ?\DateTimeImmutable $occurredAt = null,
    ) {
        parent::__construct($eventId, $occurredAt);
    }

    public static function eventName(): string
    {
        return 'category.updated.integration';
    }

    public static function eventVersion(): int
    {
        return 1;
    }

    public function toPayload(): array
    {
        return [
            'category_id' => $this->categoryId,
            'context' => $this->context->getValue(),
            'parent_id' => $this->parentId,
            'is_active' => $this->isActive,
            'translations' => $this->translations,
            'changes' => $this->changes,
        ];
    }

    public static function fromPayload(array $payload): static
    {
        return new static(
            categoryId: $payload['category_id'],
            context: Context::fromString($payload['context']),
            parentId: $payload['parent_id'] ?? null,
            isActive: (bool) $payload['is_active'],
            translations: $payload['translations'] ?? [],
            changes: $payload['changes'] ?? [],
        );
    }
}
