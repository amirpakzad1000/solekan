<?php

declare(strict_types=1);

namespace Studiobarg\Seo\Application\Services;

use Studiobarg\Seo\Application\Contracts\ServiceSeoDataProviderInterface;
use Studiobarg\Seo\Application\Contracts\ServiceSeoUrlResolverInterface;
use Studiobarg\Seo\Application\DTOs\BreadcrumbData;
use Studiobarg\Seo\Application\DTOs\BreadcrumbItem;
use Studiobarg\Seo\Application\DTOs\InternalLinkItem;
use Studiobarg\Seo\Application\DTOs\InternalLinks;
use Studiobarg\Seo\Application\DTOs\ServiceInternalLinkData;
use Studiobarg\Seo\Application\ReadModels\SeoReadModel;
use Studiobarg\Seo\Domain\Contracts\BaseUrlProviderInterface;
use Studiobarg\Seo\Domain\Entities\SeoMeta;
use Studiobarg\Seo\Domain\Policies\ServiceSeoPolicy;
use Studiobarg\Seo\Domain\Policies\SeoPolicy;
use Studiobarg\Seo\Domain\Contracts\TranslationExistenceCheckerInterface;
use Studiobarg\Seo\Domain\Services\CanonicalResolverService;
use Studiobarg\Seo\Infrastructure\Services\JsonLdBuilder;

final class SeoReadModelBuilder
{
    public function __construct(
        private readonly SeoPolicy $policy,
        private readonly CanonicalResolverService $canonicalResolver,
        private readonly BaseUrlProviderInterface $baseUrlProvider,
        private readonly ServiceSeoPolicy $serviceSeoPolicy,
        private readonly ServiceSeoDataProviderInterface $serviceSeoDataProvider,
        private readonly JsonLdBuilder $jsonLdBuilder,
        private readonly ServiceSeoUrlResolverInterface $serviceSeoUrlResolver,
        private readonly ?TranslationExistenceCheckerInterface $translationChecker = null
    ) {
    }

    public function build(SeoMeta $seoMeta): SeoReadModel
    {
        if ($this->isServiceContext($seoMeta)) {
            return $this->buildForService($seoMeta);
        }
        return $this->buildGeneric($seoMeta);
    }

    private function buildGeneric(SeoMeta $seoMeta): SeoReadModel
    {
        $shouldIndex = $this->policy->shouldIndex($seoMeta);
        $shouldFollow = $this->policy->shouldFollow($seoMeta);
        $robots = $this->policy->resolveRobots($seoMeta);

        $canonical = $this->resolveCanonical($seoMeta);

        $sitemapPriority = $this->policy->determineSitemapPriority(
            $seoMeta->context(),
            $seoMeta->sitemapPriority()
        );

        $sitemapChangefreq = $this->policy->determineSitemapChangefreq(
            $seoMeta->context(),
            $seoMeta->sitemapChangefreq()
        );

        return new SeoReadModel(
            slug: $seoMeta->slug(),
            metaTitle: $seoMeta->metaTitle()?->value(),
            metaDescription: $seoMeta->metaDescription()?->value(),
            metaKeywords: $seoMeta->metaKeywords(),
            canonical: $canonical,
            robots: $robots,
            hreflang: $seoMeta->hreflang(),
            og: $seoMeta->og(),
            twitter: $seoMeta->twitter(),
            structuredData: $seoMeta->structuredData(),
            schemaType: $seoMeta->schemaType(),
            shouldIndex: $shouldIndex,
            shouldFollow: $shouldFollow,
            shouldIncludeInSitemap: $this->policy->shouldIncludeInSitemap($seoMeta),
            sitemapPriority: $sitemapPriority,
            sitemapChangefreq: $sitemapChangefreq,
        );
    }

    private function buildForService(SeoMeta $seoMeta): SeoReadModel
    {
        $signals = $this->serviceSeoDataProvider->getServiceSeoSignals($seoMeta->seoableId());

        if ($signals === null) {
            return $this->buildGeneric($seoMeta);
        }

        $breadcrumbData = $this->serviceSeoDataProvider->getServiceBreadcrumbData($seoMeta->seoableId());
        $internalLinkData = $this->serviceSeoDataProvider->getServiceInternalLinkData($seoMeta->seoableId());
        $shouldIndex = $this->policy->shouldIndex($seoMeta) && $this->serviceSeoPolicy->shouldIndex($signals);
        $robots = $this->policy->shouldIndex($seoMeta) ? $this->serviceSeoPolicy->resolveRobots($signals) : $this->policy->resolveRobots($seoMeta);
        $shouldFollow = !str_contains($robots, 'nofollow');

        $canonical = $this->resolveServiceCanonical($seoMeta, $signals);

        $sitemapPriority = $this->serviceSeoPolicy->determineSitemapPriority(
            $signals,
            $seoMeta->sitemapPriority()
        );

        $sitemapChangefreq = $this->serviceSeoPolicy->determineSitemapChangefreq($signals);

        $jsonLd = $this->buildServiceJsonLdWithBreadcrumbs($seoMeta, $breadcrumbData);
        
        $internalLinks = $this->buildServiceInternalLinks($internalLinkData);

        // Get locale-specific meta title and description
        $locale = $this->getCurrentLocale();
        $metaTitle = $seoMeta->metaTitle()?->value();
        $metaDescription = $seoMeta->metaDescription()?->value();

        return new SeoReadModel(
            slug: $seoMeta->slug(),
            metaTitle: $metaTitle,
            metaDescription: $metaDescription,
            metaKeywords: $seoMeta->metaKeywords(),
            canonical: $canonical,
            robots: $robots,
            hreflang: $seoMeta->hreflang(),
            og: $seoMeta->og(),
            twitter: $seoMeta->twitter(),
            structuredData: $seoMeta->structuredData(),
            schemaType: $seoMeta->schemaType(),
            shouldIndex: $shouldIndex,
            shouldFollow: $shouldFollow,
            shouldIncludeInSitemap: $shouldIndex && $this->serviceSeoPolicy->shouldIncludeInSitemap($signals),
            sitemapPriority: $sitemapPriority,
            sitemapChangefreq: $sitemapChangefreq,
            jsonLd: $jsonLd,
            internalLinks: $internalLinks,
            isExpired: $signals->isInactive()
        );
    }
    
    private function buildServiceJsonLd(SeoMeta $seoMeta): ?array
    {
        try {
            $schemaData = $this->serviceSeoDataProvider->getServiceSchemaData($seoMeta->seoableId());
            
            if ($schemaData === null) {
                return null;
            }

            // Get locale-specific slug and URL for JSON-LD
            $locale = $this->getCurrentLocale();
            $slug = $this->getServiceSlugForLocale($seoMeta->seoableId(), $schemaData->slug, $locale);
            $localePrefix = $locale !== null ? "/{$locale}" : '';
            $baseUrl = $this->baseUrlProvider->getBaseUrl();
            $serviceSeoUrl = $baseUrl . $localePrefix . $this->serviceSeoUrlResolver->resolveUrl($slug);

            return $this->jsonLdBuilder->buildServiceSchema($seoMeta, [
                'name' => $schemaData->name,
                'description' => $schemaData->description,
                'url' => $serviceSeoUrl,
            ]);
        } catch (\Exception $e) {
            return null;
        }
    }

    private function buildServiceJsonLdWithBreadcrumbs(SeoMeta $seoMeta, ?BreadcrumbData $breadcrumbData): ?array
    {
        $schemas = [];

        try {
            $serviceSeoSchema = $this->buildServiceJsonLd($seoMeta);
            if ($serviceSeoSchema !== null) {
                $schemas[] = $serviceSeoSchema;
            }
        } catch (\Exception $e) {
        }

        if ($breadcrumbData !== null) {
            $breadcrumbs = $this->buildServiceBreadcrumbs($breadcrumbData);
            if (!empty($breadcrumbs)) {
                $schemas[] = $breadcrumbs;
            }
        }

        if (empty($schemas)) {
            return null;
        }

        if (count($schemas) === 1) {
            return $schemas[0];
        }

        return [
            '@context' => 'https://schema.org',
            '@graph' => $schemas,
        ];
    }

    private function buildServiceBreadcrumbs(BreadcrumbData $data): array
    {
        $items = [];
        $baseUrl = rtrim($this->baseUrlProvider->getBaseUrl(), '/');
        $locale = $this->getCurrentLocale();
        $localePrefix = '/' . $locale;
        [$homeLabel, $servicesLabel] = $this->breadcrumbLabelsForLocale($locale);

        $items[] = new BreadcrumbItem($homeLabel, $baseUrl . $localePrefix);
        $items[] = new BreadcrumbItem($servicesLabel, $baseUrl . $localePrefix . '/services');

        if ($data->cityName && $data->cityUrl) {
            $query = parse_url($data->cityUrl, PHP_URL_QUERY);
            $fullCityUrl = $baseUrl . $localePrefix . '/services' . ($query !== null && $query !== '' ? '?' . $query : '');
            $items[] = new BreadcrumbItem($data->cityName, $fullCityUrl);
        }


        if ($data->currentPageName && $data->currentPageUrl) {
            $path = str_starts_with($data->currentPageUrl, '/') ? $data->currentPageUrl : '/' . $data->currentPageUrl;
            $fullServiceUrl = $baseUrl . $localePrefix . $path;
            $items[] = new BreadcrumbItem($data->currentPageName, $fullServiceUrl);
        }

        return $this->jsonLdBuilder->buildBreadcrumbs($items);
    }

    private function resolveCanonical(SeoMeta $seoMeta): ?string
    {
        return $this->policy->shouldUseCanonical($seoMeta)
            ? $this->canonicalResolver->forMeta($seoMeta, $seoMeta->locale())->value() : null;
    }

    private function resolveServiceCanonical(SeoMeta $seoMeta, $signals): ?string
    {
        // Get locale-specific slug for services
        $locale = $this->getCurrentLocale();
        $slug = $this->getServiceSlugForLocale($seoMeta->seoableId(), $seoMeta->slug(), $locale);
        
        // Resolve canonical using locale-specific slug
        $locale = $this->getCurrentLocale();
        $canonical = $this->canonicalResolver->resolveCanonical(
            $slug,
            $seoMeta->context()->value,
            $locale
        );
        
        $currentCanonical = $seoMeta->canonical()?->value() ?? $canonical?->value() ?? $this->canonicalResolver->forMeta($seoMeta, $locale)->value();
        $baseUrl = $this->baseUrlProvider->getBaseUrl();
        $fallbackUrl = $baseUrl . '/services';
        
        return $this->serviceSeoPolicy->resolveCanonical($signals, $currentCanonical, $fallbackUrl);
    }
    
    /**
     * Get the slug for a serviceSeo in the given locale.
     * FA uses services.slug; EN uses serviceSeo_translations.slug if translation exists.
     */
    private function getServiceSlugForLocale(string $serviceSeoId, string $defaultSlug, string $locale): string
    {
        if ($locale === 'fa') {
            return $defaultSlug; // FA always uses main table slug
        }
        
        // For EN, try to get translation slug
        if ($locale === 'en' && $this->translationChecker !== null) {
            $enSlug = $this->translationChecker->getSlugForLocale($serviceSeoId, 'service', 'en');
            if ($enSlug !== null) {
                return $enSlug;
            }
        }
        
        // Fallback to default slug
        return $defaultSlug;
    }

   private function getCurrentLocale(): string
    {
        $app = app();

        if (!method_exists($app, 'getLocale')) {
            return 'fa';
        }

        $locale = $app->getLocale();

        return is_string($locale) && $locale !== '' ? $locale : 'fa';
    }

    private function isServiceContext(SeoMeta $seoMeta): bool
    {
        return $seoMeta->context()->equals('service');
    }

    private function isPortfolioContext(SeoMeta $seoMeta): bool
    {
        return $seoMeta->context()->equals('portfolio');
    }


    private function buildPortfolioJsonLd($portfolioData): ?array
    {
        try {
            $schemas = [];
            $baseUrl = $this->baseUrlProvider->getBaseUrl();

            $topServices = array_map(function ($serviceSeo) use ($baseUrl) {
                return [
                    'url' => $baseUrl . $this->serviceSeoUrlResolver->resolveUrl($serviceSeo['slug']),
                    'title' => $serviceSeo['title'],
                ];
            }, $portfolioData->topServices);

            $portfolioSchema = $this->jsonLdBuilder->buildPortfolioListingSchema([
                'name' => $portfolioData->name,
                'description' => $portfolioData->description,
                'url' => $portfolioData->canonicalUrl,
                'geo' => $portfolioData->geoCentroid,
                'cityName' => $portfolioData->cityName,
                'topServices' => $topServices,
            ]);

            $schemas[] = $portfolioSchema;

            $breadcrumbs = $this->buildPortfolioBreadcrumbs($portfolioData);
            if (!empty($breadcrumbs)) {
                $schemas[] = $breadcrumbs;
            }

            if (count($schemas) === 1) {
                return $schemas[0];
            }

            return [
                '@context' => 'https://schema.org',
                '@graph' => $schemas,
            ];
        } catch (\Exception $e) {
            return null;
        }
    }

    private function buildCityBreadcrumbs($cityData): array
    {
        $locale = $this->getCurrentLocale();
        [$homeLabel, $servicesLabel] = $this->breadcrumbLabelsForLocale($locale);
        $items = [];
        $baseUrl = rtrim($this->baseUrlProvider->getBaseUrl(), '/');
        $localePrefix = '/' . $locale;

        $items[] = new BreadcrumbItem($homeLabel, $baseUrl . $localePrefix);
        $items[] = new BreadcrumbItem($servicesLabel, $baseUrl . $localePrefix . '/services');
        $items[] = new BreadcrumbItem($cityData->name, $cityData->canonicalUrl);

        return $this->jsonLdBuilder->buildBreadcrumbs($items);
    }

    private function buildPortfolioBreadcrumbs($portfolioData): array
    {
        $locale = $this->getCurrentLocale();
        [$homeLabel, $servicesLabel] = $this->breadcrumbLabelsForLocale($locale);
        $items = [];
        $baseUrl = rtrim($this->baseUrlProvider->getBaseUrl(), '/');
        $localePrefix = '/' . $locale;

        $items[] = new BreadcrumbItem($homeLabel, $baseUrl . $localePrefix);
        $items[] = new BreadcrumbItem($servicesLabel, $baseUrl . $localePrefix . '/services');


        $items[] = new BreadcrumbItem($portfolioData->name, $portfolioData->canonicalUrl);

        return $this->jsonLdBuilder->buildBreadcrumbs($items);
    }

    /**
     * @return array{0: string, 1: string} [homeLabel, servicesLabel] for BreadcrumbList (locale-aware)
     */
    private function breadcrumbLabelsForLocale(string $locale): array
    {
        if ($locale === 'fa') {
            return ['خانه', 'خدمات'];
        }
        return ['Home', 'Services'];
    }

    private function buildCityInternalLinks($cityData): ?array
    {
        $baseUrl = $this->baseUrlProvider->getBaseUrl();
        $parents = [];
        $children = [];

        $parents[] = new InternalLinkItem(
            title: 'Services',
            url: $baseUrl . '/services',
            type: 'parent'
        );

        foreach ($cityData->topServices as $serviceSeo) {
            $serviceSeoUrl = $baseUrl . $this->serviceSeoUrlResolver->resolveUrl($serviceSeo['slug']);
            $children[] = new InternalLinkItem(
                title: $serviceSeo['title'],
                url: $serviceSeoUrl,
                type: 'related'
            );
        }

        $parents = $this->deduplicateLinksByUrl($parents);
        $children = $this->deduplicateLinksByUrl($children);

        $internalLinks = new InternalLinks(
            parents: $parents,
            siblings: [],
            related: $children
        );

        return $internalLinks->toArray();
    }

    private function buildPortfolioInternalLinks($portfolioData): ?array
    {
        $baseUrl = $this->baseUrlProvider->getBaseUrl();
        $parents = [];
        $children = [];

        $parents[] = new InternalLinkItem(
            title: 'Services',
            url: $baseUrl . '/services',
            type: 'parent'
        );


        foreach ($portfolioData->topServices as $serviceSeo) {
            $serviceSeoUrl = $baseUrl . $this->serviceSeoUrlResolver->resolveUrl($serviceSeo['slug']);
            $children[] = new InternalLinkItem(
                title: $serviceSeo['title'],
                url: $serviceSeoUrl,
                type: 'related'
            );
        }

        $parents = $this->deduplicateLinksByUrl($parents);
        $children = $this->deduplicateLinksByUrl($children);

        $internalLinks = new InternalLinks(
            parents: $parents,
            siblings: [],
            related: $children
        );

        return $internalLinks->toArray();
    }

    private function buildServiceInternalLinks(?ServiceInternalLinkData $data): ?array
    {
        if ($data === null) {
            return null;
        }

        $baseUrl = $this->baseUrlProvider->getBaseUrl();
        $parents = [];
        $siblings = [];

        if ($data->listingRoot !== null) {
            $parents[] = new InternalLinkItem(
                title: $data->listingRoot['title'],
                url: $data->listingRoot['url'],
                type: 'parent'
            );
        }

        if ($data->portfolio !== null && $data->portfolio['url'] !== null) {
            $parents[] = new InternalLinkItem(
                title: $data->portfolio['name'],
                url: $data->portfolio['url'],
                type: 'parent'
            );
        }

        foreach ($data->similarService as $serviceSeo) {
            $serviceSeoUrl = $baseUrl . $this->serviceSeoUrlResolver->resolveUrl($serviceSeo['slug']);
            $siblings[] = new InternalLinkItem(
                title: $serviceSeo['title'],
                url: $serviceSeoUrl,
                type: 'sibling'
            );
        }

        $parents = $this->deduplicateLinksByUrl($parents);
        $siblings = $this->deduplicateLinksByUrl($siblings);

        $internalLinks = new InternalLinks(
            parents: $parents,
            siblings: $siblings,
            related: []
        );

        return $internalLinks->toArray();
    }

    /**
     * @param array<InternalLinkItem> $links
     * @return array<InternalLinkItem>
     */
    private function deduplicateLinksByUrl(array $links): array
    {
        $seen = [];
        $deduplicated = [];

        foreach ($links as $link) {
            if (!isset($seen[$link->url])) {
                $seen[$link->url] = true;
                $deduplicated[] = $link;
            }
        }

        return $deduplicated;
    }
}
