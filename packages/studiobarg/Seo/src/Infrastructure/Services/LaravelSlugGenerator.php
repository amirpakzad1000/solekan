<?php

declare(strict_types=1);

namespace Studiobarg\Seo\Infrastructure\Services;

use Illuminate\Support\Str;
use Studiobarg\Seo\Domain\Contracts\SlugGeneratorInterface;
use Studiobarg\Seo\Domain\Ports\SeoSlugPortInterface;

final class LaravelSlugGenerator implements SlugGeneratorInterface
{
    public function __construct(
        private readonly ?SeoSlugPortInterface $slugPort = null,
    ) {
    }

    public function generate(string $text): string
    {
        if ($this->slugPort !== null) {
            return $this->slugPort->generateSlug($text);
        }

        return Str::slug($text);
    }
}
