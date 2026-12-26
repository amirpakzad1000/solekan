<?php

declare(strict_types=1);

namespace Studiobarg\Tag\Application\DTOs;

final class TagDTO
{
    public function __construct(
        public readonly array $translations = []
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            translations: $data['translations'] ?? []
        );
    }
}