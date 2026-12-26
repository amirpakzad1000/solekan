<?php

declare(strict_types=1);

namespace Studiobarg\Seo\Domain\Ports;

interface SeoMediaPortInterface
{
    public function resolveImageUrl(mixed $entity): ?string;
}
