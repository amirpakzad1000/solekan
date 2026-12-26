<?php

declare(strict_types=1);

namespace Studiobarg\Seo\Infrastructure\Adapters;

use Illuminate\Support\Str;
use Studiobarg\Seo\Domain\Ports\SeoSlugPortInterface;

final class ConfigSeoSlugAdapter implements SeoSlugPortInterface
{
    public function generateSlug(string $text, ?string $locale = null): string
    {
        return Str::slug($text);
    }
}
