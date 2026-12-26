<?php

declare(strict_types=1);

namespace Studiobarg\Seo\Domain\Services;

use Studiobarg\Seo\Domain\Contracts\{BaseUrlProviderInterface, SeoPathResolverInterface, TranslationExistenceCheckerInterface};
use Studiobarg\Seo\Domain\ValueObjects\Hreflang;

final class HreflangGeneratorService
{
    public function __construct(
        private readonly BaseUrlProviderInterface $baseUrlProvider,
        private readonly TranslationExistenceCheckerInterface $translationChecker,
        private readonly SeoPathResolverInterface $paths
    ) {}

    /** @return list<Hreflang> */
    public function generateHreflang(
        string $entityId, string $entityType, string $context, string $currentLocale,
        string $currentSlug, array $supportedLocales = ['fa', 'en']
    ): array {
        $base = rtrim($this->baseUrlProvider->getBaseUrl(), '/');
        $defaultLocale = (string) config('seo.default_locale', $currentLocale);
        $links = [];
        $default = null;
        foreach (array_unique($supportedLocales) as $locale) {
            $slug = $locale === $currentLocale ? $currentSlug
                : $this->translationChecker->getSlugForLocale($entityId, $entityType, $locale);
            if ($slug === null || $slug === '') { continue; }
            $url = $base . $this->paths->path($context, $slug, $locale);
            $links[] = new Hreflang($locale, $url);
            if ($locale === $defaultLocale) { $default = $url; }
        }
        if ($default !== null) { $links[] = new Hreflang('x-default', $default); }
        return $links;
    }
}
