<?php

declare(strict_types=1);

namespace Studiobarg\Tag\Domain\Events;

final class TagCreated
{
    public function __construct(
        public readonly string $tagId,
        /** @var array<string, array> $translations */
        public readonly array $translations
    ) {}
}