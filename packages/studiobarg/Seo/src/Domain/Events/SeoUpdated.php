<?php

declare(strict_types=1);

namespace Studiobarg\Seo\Domain\Events;

use Illuminate\Support\Str;

/**
 * Raised when any SEO field is changed and persisted.
 * Pure framework-agnostic domain event.
 */
final class SeoUpdated
{
    public readonly string $eventId;
    public readonly \DateTimeImmutable $occurredAt;

    public function __construct(
        public readonly string $seoMetaId,
        public readonly string $seoableId,
        public readonly string $seoableType,
        public readonly string $context,
        public readonly string $slug,
        public readonly array $changes = [],
        ?string $eventId = null,
        ?\DateTimeImmutable $occurredAt = null,
    ) {
        $this->eventId = $eventId ?? (string) Str::uuid();
        $this->occurredAt = $occurredAt ?? new \DateTimeImmutable();
    }

    public static function eventName(): string
    {
        return 'seo.updated';
    }

    public static function eventVersion(): int
    {
        return 1;
    }

    public function toPayload(): array
    {
        return [
            'seo_meta_id' => $this->seoMetaId,
            'seoable_id' => $this->seoableId,
            'seoable_type' => $this->seoableType,
            'context' => $this->context,
            'slug' => $this->slug,
            'changes' => $this->changes,
        ];
    }

    public static function fromPayload(array $payload): static
    {
        return new self(
            seoMetaId: $payload['seo_meta_id'],
            seoableId: $payload['seoable_id'],
            seoableType: $payload['seoable_type'],
            context: $payload['context'],
            slug: $payload['slug'],
            changes: $payload['changes'] ?? [],
        );
    }
}
