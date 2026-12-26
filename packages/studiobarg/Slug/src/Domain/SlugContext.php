<?php

declare(strict_types=1);

namespace Studiobarg\Slug\Domain;

/**
 * Lightweight DTO to pass slug build context without passing raw arrays everywhere.
 * Domain-only; no framework references.
 */
final readonly class SlugContext
{
    public function __construct(
        public string $entityType,
        public array $source
    ) {
    }

    public static function fromArray(array $data): self
    {
        return new self(
            entityType: $data['entity_type'] ?? '',
            source: $data['source'] ?? []
        );
    }
}
