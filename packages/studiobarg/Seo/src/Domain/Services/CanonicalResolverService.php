<?php

declare(strict_types=1);

namespace Studiobarg\Seo\Domain\Services;

use Studiobarg\Seo\Domain\Contracts\BaseUrlProviderInterface;
use Studiobarg\Seo\Domain\Contracts\SeoRepositoryInterface;
use Studiobarg\Seo\Domain\ValueObjects\CanonicalUrl;

final class CanonicalResolverService
{
    public function __construct(
        private readonly SeoRepositoryInterface $repository,
        private readonly BaseUrlProviderInterface $baseUrlProvider,
        private readonly ?\Studiobarg\Seo\Domain\Contracts\SeoPathResolverInterface $paths = null
    ) {
    }

    public function resolveCanonical(
        string $slug,
        string $context,
        ?string $locale = null
    ): ?CanonicalUrl {
        $seoMeta = $this->repository->findBySlugAndContext($slug, $context);

        if ($seoMeta === null) {
            return null;
        }

        return $this->forMeta($seoMeta, $locale);
    }

    public function forMeta(\Studiobarg\Seo\Domain\Entities\SeoMeta $seoMeta, ?string $locale = null): CanonicalUrl
    {
        if ($seoMeta->canonical() !== null) {
            return $seoMeta->canonical();
        }

        $baseUrl = $this->normalizedBaseUrl();
        $canonicalPath = $this->buildCanonicalPath($seoMeta->context()->value, $seoMeta->slug(), $locale);

        return new CanonicalUrl($baseUrl . $canonicalPath);
    }

    public function findCurrentSlug(string $oldSlug, string $context): ?string
    {
        $slugHistory = $this->repository->findSlugHistoryByOldSlug($oldSlug, $context);

        if ($slugHistory === null) {
            return null;
        }

        $seoMeta = $this->repository->findById($slugHistory->seoMetaId());

        return $seoMeta?->slug();
    }

    private function normalizedBaseUrl(): string
    {
        $baseUrl = rtrim(trim($this->baseUrlProvider->getBaseUrl()), '/');

        if ($baseUrl === '') {
            return 'http://localhost';
        }

        if (! preg_match('#^https?://#i', $baseUrl)) {
            $baseUrl = 'https://' . ltrim($baseUrl, '/');
        }

        return $baseUrl;
    }

    private function buildCanonicalPath(string $context, string $slug, ?string $locale = null): string
    {
        if ($this->paths !== null) {
            return $this->paths->path($context, $slug, $locale);
        }
        $localePrefix = '';
        if ($locale !== null && trim($locale) !== '') {
            $localePrefix = '/' . rawurlencode(trim($locale, '/'));
        }

        $encodedSlug = $this->encodePathSegments($slug);
        $suffix = $encodedSlug !== '' ? "/{$encodedSlug}" : '';

        $path = match ($context) {
            'store' => '/products' . $suffix,
            'article' => '/articles' . $suffix,
            'portfolio' => '/portfolios' . $suffix,
            'category' => '/categories' . $suffix,
            'service' => '/services' . $suffix,
            'brand' => '/brands' . $suffix,
            'tag' => '/tags' . $suffix,
            'team' => '/team' . $suffix,
            'page', 'landing' => $suffix !== '' ? $suffix : '/',
            default => $suffix !== '' ? $suffix : '/',
        };

        $fullPath = $localePrefix . $path;

        return str_starts_with($fullPath, '/') ? $fullPath : '/' . $fullPath;
    }

    private function encodePathSegments(string $path): string
    {
        $segments = array_values(array_filter(
            explode('/', trim($path, '/')),
            static fn (string $segment): bool => $segment !== ''
        ));

        return implode('/', array_map(
            static fn (string $segment): string => rawurlencode(rawurldecode($segment)),
            $segments
        ));
    }
}
