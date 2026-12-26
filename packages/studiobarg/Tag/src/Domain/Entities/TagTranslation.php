<?php

declare(strict_types=1);

namespace Studiobarg\Tag\Domain\Entities;

final class TagTranslation
{
    public function __construct(
        public readonly string $locale,
        public readonly string $name,
        public readonly ?string $description = null,
        public readonly ?string $seoTitle = null,
        public readonly ?string $seoDescription = null,
        public readonly string $translationStatus = 'ready',
        public readonly string $translationProvider = 'manual',
    ) {}
}
