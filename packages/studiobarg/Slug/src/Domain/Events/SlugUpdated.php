<?php
// Studiobarg/Slug/Domain/Events/SlugUpdated.php

declare(strict_types=1);

namespace Studiobarg\Slug\Domain\Events;

final class SlugUpdated
{
    public function __construct(
        public readonly string $modelType,
        public readonly string    $modelId,
        public readonly string $oldSlug,
        public readonly string $newSlug,
        public readonly string $locale,
        public readonly \DateTimeImmutable $occurredAt = new \DateTimeImmutable(),
    ) {}
}
