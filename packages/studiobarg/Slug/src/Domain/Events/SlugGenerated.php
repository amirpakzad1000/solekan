<?php
// Studiobarg/Slug/Domain/Events/SlugGenerated.php

declare(strict_types=1);

namespace Studiobarg\Slug\Domain\Events;

final class SlugGenerated
{
    public function __construct(
        public readonly string $modelType,
        public readonly string    $modelId,
        public readonly string $slug,
        public readonly string $locale,
        public readonly \DateTimeImmutable $occurredAt = new \DateTimeImmutable(),
    ) {}
}
