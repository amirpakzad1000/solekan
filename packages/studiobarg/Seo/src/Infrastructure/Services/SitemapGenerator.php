<?php

declare(strict_types=1);

namespace Studiobarg\Seo\Infrastructure\Services;

use Illuminate\Support\Facades\Storage;
use Studiobarg\Seo\Application\Contracts\ContentSeoStateProviderInterface;
use Studiobarg\Seo\Domain\Contracts\{SeoRepositoryInterface, SeoPathResolverInterface, BaseUrlProviderInterface};
use Studiobarg\Seo\Domain\Policies\SeoPolicy;
use Studiobarg\Seo\Domain\ValueObjects\SeoContextType;
use Studiobarg\Seo\Infrastructure\Support\SeoUrlNormalizer;

final class SitemapGenerator
{
    public function __construct(
        private readonly SeoRepositoryInterface $repository,
        private readonly SeoPolicy $policy,
        private readonly ?SitemapContextRegistry $registry = null,
        private readonly ?SeoPathResolverInterface $paths = null,
        private readonly ?BaseUrlProviderInterface $baseUrl = null,
    ) {}

    private function contexts(): array
    {
        $contexts = $this->registry?->registeredContexts() ?? [];
        // Content providers own their contexts; the host may also opt into generic metadata.
        return array_values(array_unique(array_merge($contexts, (array) config('seo.contexts', ['page']))));
    }

    private function base(): string
    {
        return rtrim($this->baseUrl?->getBaseUrl() ?? (string) config('app.url'), '/');
    }

    private function entries(string $context, ?string $locale, bool $activeOnly): iterable
    {
        $provider = $this->registry?->getResolver($context);
        if ($provider instanceof ContentSeoStateProviderInterface) {
            foreach ($provider->states($locale) as $state) {
                if ($state->shouldIncludeInSitemap()) {
                    yield [$state->selfUrl, $state->lastModified, null, null];
                }
            }
            return;
        }
        $metas = $locale !== null
            ? $this->repository->findAllForSitemapByLocale($context, $locale, $activeOnly)
            : $this->repository->findAllForSitemap($context, $activeOnly);
        $slugs = $provider !== null && $locale !== null
            ? $provider->batchResolveSlugs(array_map(fn ($meta) => $meta->seoableId(), $metas), $locale) : [];
        foreach ($metas as $meta) {
            if (!$this->policy->shouldIncludeInSitemap($meta)) { continue; }
            $lang = $locale ?? $meta->locale();
            $slug = $slugs[$meta->seoableId()] ?? $meta->slug();
            // A legacy fallback row may only be used with a real localized URL.
            if ($locale !== null && $meta->locale() !== $locale && !isset($slugs[$meta->seoableId()])) { continue; }
            $path = $provider !== null ? $provider->resolveUrl($slug, $lang)
                : ($this->paths?->path($context, $slug, $lang) ?? '/' . ltrim($slug, '/'));
            $url = preg_match('#^https?://#i', $path) ? $path : $this->base() . '/' . ltrim($path, '/');
            if ($meta->canonical() !== null && !\Studiobarg\Seo\Application\DTOs\ContentSeoState::sameUrl($meta->canonical()->value(), $url)) { continue; }
            yield [$url, $meta->updatedAt()->format('Y-m-d'),
                $this->policy->determineSitemapPriority($meta->context(), $meta->sitemapPriority()),
                $this->policy->determineSitemapChangefreq($meta->context(), $meta->sitemapChangefreq())];
        }
    }

    private function document(array $contexts, ?string $locale, bool $activeOnly): array
    {
        $body = '';
        $seen = [];
        $limit = min(50000, max(1, (int) config('seo.sitemap.max_urls', 50000)));
        foreach ($contexts as $context) {
            foreach ($this->entries($context, $locale, $activeOnly) as [$url, $lastmod, $priority, $changefreq]) {
                if (!preg_match('#^https?://#i', $url)
                    || !SeoUrlNormalizer::isSafeRedirectTarget($url, (string) parse_url($this->base(), PHP_URL_HOST))
                    || isset($seen[$url])) { continue; }
                if (count($seen) >= $limit) {
                    throw new \OverflowException('Sitemap URL limit exceeded; configure sitemap partitioning before publishing.');
                }
                $seen[$url] = true;
                $body .= '<url><loc>' . $this->escape($url) . '</loc>'
                    . ($lastmod !== null ? '<lastmod>' . $this->escape($lastmod) . '</lastmod>' : '')
                    . ($priority !== null ? '<priority>' . $this->escape((string) $priority) . '</priority>' : '')
                    . ($changefreq !== null ? '<changefreq>' . $this->escape($changefreq) . '</changefreq>' : '') . "</url>\n";
            }
        }
        $xml = $this->header() . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n" . $body . '</urlset>';
        if (strlen($xml) > 52428800) { throw new \OverflowException('Sitemap XML exceeds 50 MiB.'); }
        return [$xml, count($seen)];
    }

    public function generateLocaleSitemap(string $locale, bool $activeOnly = true): ?string
    {
        $this->validateLocale($locale);
        [$xml] = $this->document($this->contexts(), $locale, $activeOnly);
        Storage::disk('public')->put("sitemaps/sitemap-{$locale}.xml", $xml, ['visibility' => 'public']);
        return $this->base() . "/sitemap-{$locale}.xml";
    }

    public function localeXml(string $locale, bool $activeOnly = true): string
    {
        $this->validateLocale($locale);
        return $this->document($this->contexts(), $locale, $activeOnly)[0];
    }

    public function generateLocaleSitemapIndex(bool $activeOnly = true, ?array $locales = null, bool $generateFiles = true): string
    {
        $urls = [];
        foreach (array_unique($locales ?? (array) config('seo.locales', [])) as $locale) {
            $this->validateLocale($locale);
            $urls[] = $generateFiles ? $this->generateLocaleSitemap($locale, $activeOnly) : $this->base() . "/sitemap-{$locale}.xml";
        }
        return $this->index($urls);
    }

    public function generateSitemapForContext(SeoContextType|string $context, bool $activeOnly = true, ?string $locale = null): ?string
    {
        $context = SeoContextType::fromString((string) $context)->value;
        if ($locale !== null) { $this->validateLocale($locale); }
        [$xml, $count] = $this->document([$context], $locale, $activeOnly);
        $filename = $locale === null ? "sitemap-{$context}.xml" : "sitemap-{$locale}-{$context}.xml";
        Storage::disk('public')->put("sitemaps/{$filename}", $xml, ['visibility' => 'public']);
        return $count > 0 ? $this->base() . "/storage/sitemaps/{$filename}" : null;
    }

    public function generateSitemapIndex(bool $activeOnly = true): string
    {
        return $this->index(array_filter(array_map(fn ($context) => $this->generateSitemapForContext($context, $activeOnly), $this->contexts())));
    }

    public function generateAllSitemaps(bool $activeOnly = true): array
    {
        $generated = [];
        foreach ($this->contexts() as $context) {
            $url = $this->generateSitemapForContext($context, $activeOnly);
            if ($url !== null) { $generated[$context] = $url; }
        }
        Storage::disk('public')->put('sitemaps/sitemap.xml', $this->index($generated), ['visibility' => 'public']);
        return $generated;
    }

    private function index(array $urls): string
    {
        $xml = $this->header() . '<sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
        foreach ($urls as $url) { $xml .= '<sitemap><loc>' . $this->escape($url) . "</loc></sitemap>\n"; }
        return $xml . '</sitemapindex>';
    }

    private function validateLocale(string $locale): void
    {
        if (!preg_match('/^[a-zA-Z0-9_-]{1,10}$/D', $locale) || !in_array($locale, (array) config('seo.locales', []), true)) {
            throw new \InvalidArgumentException('Unsupported sitemap locale.');
        }
    }

    private function header(): string { return '<?xml version="1.0" encoding="UTF-8"?>' . "\n"; }

    private function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }
}
