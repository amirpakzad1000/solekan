<?php

declare(strict_types=1);

namespace Studiobarg\Seo\Infrastructure\Adapters;

use Illuminate\Support\Str;
use Studiobarg\Seo\Domain\Ports\SeoSlugPortInterface;
use Studiobarg\Slug\Domain\Contracts\TransliteratorInterface;

final readonly class SlugModuleSeoSlugAdapter implements SeoSlugPortInterface
{
    public function __construct(
        private TransliteratorInterface $transliterator,
    ) {}

    public function generateSlug(string $text, ?string $locale = null): string
    {
        $slug = Str::slug($this->transliterator->transliterate($text), (string) config('slug.separator', '-'));

        return $slug !== '' ? $slug : Str::slug($text);
    }
}
