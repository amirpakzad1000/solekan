<?php

declare(strict_types=1);

namespace Studiobarg\Seo\Domain\Ports;

interface SeoSlugPortInterface
{
    public function generateSlug(string $text, ?string $locale = null): string;
}
