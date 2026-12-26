<?php

declare(strict_types=1);

namespace Studiobarg\Seo\Domain\Contracts;

interface SeoPathResolverInterface
{
    public function path(string $context, string $slug, ?string $locale = null): string;
}
