<?php

declare(strict_types=1);

namespace Studiobarg\Seo\Application\Contracts;

interface PropertySeoUrlResolverInterface
{
    public function resolveUrl(string $slug): string;
}
