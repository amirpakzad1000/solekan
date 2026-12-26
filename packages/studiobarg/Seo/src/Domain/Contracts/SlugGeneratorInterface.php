<?php

declare(strict_types=1);

namespace Studiobarg\Seo\Domain\Contracts;

interface SlugGeneratorInterface
{
    public function generate(string $text): string;
}
