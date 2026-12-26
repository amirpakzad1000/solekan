<?php

declare(strict_types=1);

namespace Studiobarg\Slug\Infrastructure\Generators;

use Illuminate\Support\Str;
use Studiobarg\Slug\Domain\Contracts\TransliteratorInterface;
use Studiobarg\Slug\Infrastructure\Transliterators\PersianTransliterator;

final class LaravelSlugGenerator
{
    private readonly TransliteratorInterface $transliterator;

    public function __construct(?TransliteratorInterface $transliterator = null)
    {
        $this->transliterator = $transliterator ?? new PersianTransliterator();
    }

    public function generate(string $source, string $locale): string
    {
        $text = trim($source);

        if ($locale === 'fa' || $this->hasPersianChars($text)) {
            $text = $this->transliterator->transliterate($text);
        }

        $separator = '-';
        try {
            if (function_exists('config')) {
                $sep = config('slug.separator', '-');
                if (is_string($sep) && $sep !== '') {
                    $separator = $sep;
                }
            }
        } catch (\Throwable) {
        }

        return Str::slug($text, $separator);
    }

    private function hasPersianChars(string $text): bool
    {
        return (bool) preg_match('/[\x{0600}-\x{06FF}]/u', $text);
    }
}
