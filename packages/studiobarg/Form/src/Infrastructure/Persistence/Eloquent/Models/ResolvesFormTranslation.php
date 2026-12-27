<?php

declare(strict_types=1);

namespace Studiobarg\Form\Infrastructure\Persistence\Eloquent\Models;

use Illuminate\Database\Eloquent\Model;

trait ResolvesFormTranslation
{
    private function translationFor(string $locale): ?Model
    {
        $base = (string) config('form.base_locale', config('app.locale', 'en'));
        if ($locale === $base) {
            return null;
        }
        if (! $this->exists && ! $this->relationLoaded('translations')) {
            return null;
        }
        $translations = $this->translations;
        $translation = $translations->firstWhere('locale', $locale);
        if ($translation !== null) {
            return $translation;
        }

        $fallback = (string) config('app.fallback_locale', $base);

        return $fallback === $base ? null : $translations->firstWhere('locale', $fallback);
    }
}
