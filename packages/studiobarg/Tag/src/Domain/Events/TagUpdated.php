<?php

declare(strict_types=1);

namespace Studiobarg\Tag\Domain\Events;

final class TagUpdated
{
    public function __construct(
        public readonly string $tagId,
        public readonly array $translations
    ) {}
}