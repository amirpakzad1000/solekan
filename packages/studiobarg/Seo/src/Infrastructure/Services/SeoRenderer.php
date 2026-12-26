<?php

declare(strict_types=1);

namespace Studiobarg\Seo\Infrastructure\Services;

use Illuminate\Support\Facades\Request;
use Studiobarg\Seo\Application\ReadModels\SeoReadModel;
use Studiobarg\Seo\Application\Services\SeoReadModelBuilder;
use Studiobarg\Seo\Domain\Contracts\SeoRepositoryInterface;
use Studiobarg\Seo\Domain\Entities\SeoMeta;
use Studiobarg\Seo\Domain\Ports\SeoableResolverInterface;
use Studiobarg\Seo\Domain\Ports\SeoMediaPortInterface;
use Studiobarg\Seo\Domain\Services\HreflangGeneratorService;
use Studiobarg\Seo\Domain\Services\SeoGeneratorService;
use Studiobarg\Seo\Domain\ValueObjects\Hreflang;
use Studiobarg\Seo\Domain\ValueObjects\MetaDescription;
use Studiobarg\Seo\Domain\ValueObjects\MetaTitle;
use Studiobarg\Seo\Domain\ValueObjects\SeoContextType;
use Studiobarg\Seo\Infrastructure\Services\JsonLdBuilder;
use Studiobarg\Seo\Infrastructure\Support\SeoUrlNormalizer;

class SeoRenderer
{
    private const JSON_LD_FLAGS = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES;

    public function __construct(
        private readonly SeoRepositoryInterface $repository,
        private readonly SeoReadModelBuilder $readModelBuilder,
        private readonly JsonLdBuilder $jsonLdBuilder,
        private readonly SeoGeneratorService $generator,
        private readonly ?HreflangGeneratorService $hreflangGenerator = null,
        private readonly ?SeoableResolverInterface $seoableResolver = null,
        private readonly ?SeoMediaPortInterface $mediaPort = null,
    ) {
    }

    /**
     * Main entry point to render SEO HTML tags for an entity or current request.
     */
    public function render(mixed $entity = null, array $viewData = []): string
    {
        $pageSeo = $viewData['pageSeo'] ?? null;
        if ($pageSeo instanceof \Studiobarg\Seo\Presentation\Support\SeoMeta) {
            return $this->renderPageSeo($pageSeo);
        }

        // 1. If no entity provided explicitly, try resolving from View data or Route parameters
        if ($entity === null) {
            $entity = $this->resolveEntityFromViewOrRoute($viewData);
        }

        // 2. If entity exists, render entity SEO
        if ($entity !== null) {
            return $this->renderEntitySeo($entity);
        }

        // 3. Try to match SEO by current URL / path from repository
        $pathSeo = $this->resolveSeoFromPath();
        if ($pathSeo !== null) {
            $readModel = $this->readModelBuilder->build($pathSeo);
            return $this->renderFromReadModel($readModel, $pathSeo, null);
        }

        // 4. Fallback to global site defaults
        return $this->renderGlobalFallback();
    }

    private function renderPageSeo(\Studiobarg\Seo\Presentation\Support\SeoMeta $meta): string
    {
        $html = ['<title>' . e($meta->title) . '</title>'];
        $addMeta = static function (string $key, ?string $value, bool $property = false) use (&$html): void {
            if ($value !== null && $value !== '') {
                $html[] = '<meta ' . ($property ? 'property' : 'name') . '="' . e($key) . '" content="' . e($value) . '">';
            }
        };
        $addMeta('description', $meta->description);
        $addMeta('robots', $meta->robots);
        if ($meta->canonicalUrl) {
            $html[] = '<link rel="canonical" href="' . e($meta->canonicalUrl) . '">';
        }
        foreach ($meta->hreflangAlternates as $alternate) {
            $html[] = '<link rel="alternate" hreflang="' . e($alternate['lang']) . '" href="' . e($alternate['url']) . '">';
        }
        $addMeta('og:type', $meta->ogType, true);
        $addMeta('og:locale', $this->ogLocale($meta->locale), true);
        $addMeta('og:title', $meta->ogTitle ?? $meta->title, true);
        $addMeta('og:description', $meta->ogDescription ?? $meta->description, true);
        $addMeta('og:url', $meta->ogUrl ?? $meta->canonicalUrl, true);
        $addMeta('og:image', $meta->ogImage, true);
        $addMeta('twitter:card', $meta->ogImage ? 'summary_large_image' : 'summary');
        $addMeta('twitter:title', $meta->twitterTitle ?? $meta->title);
        $addMeta('twitter:description', $meta->twitterDescription ?? $meta->description);
        $addMeta('twitter:image', $meta->ogImage);
        if ($meta->jsonLd) {
            $json = json_encode($meta->jsonLd, self::JSON_LD_FLAGS | JSON_INVALID_UTF8_SUBSTITUTE);
            if (is_string($json)) {
                $html[] = '<script type="application/ld+json">' . $json . '</script>';
            }
        }

        return implode("\n", $html);
    }

    /**
     * Resolve entity from current View data or Route parameters.
     */
    private function resolveEntityFromViewOrRoute(array $viewData = []): mixed
    {
        $allData = array_merge(view()->getShared(), $viewData);
        $paramKeys = $this->seoableResolver?->paramKeys() ?? ['service', 'portfolio', 'article', 'page', 'category'];

        // Check configured model keys in shared or passed view data
        foreach ($paramKeys as $key) {
            if (isset($allData[$key]) && is_object($allData[$key])) {
                return $allData[$key];
            }
        }

        // Check current route parameters
        try {
            $route = Request::route();
            if ($route) {
                foreach ($paramKeys as $param) {
                    $val = $route->parameter($param);
                    if (is_object($val)) {
                        return $val;
                    }
                }
            }
        } catch (\Throwable $e) {
        }

        return null;
    }

    /**
     * Lookup SEO meta record matching current request slug / path.
     */
    private function resolveSeoFromPath(): ?SeoMeta
    {
        try {
            $path = trim(Request::path(), '/');
            $supportedLocales = array_map(
                static fn (string $loc): string => preg_quote($loc, '#'),
                (array) config('seo.locales', config('locale.supported', ['fa', 'en']))
            );
            $localePattern = $supportedLocales !== [] ? '#^(' . implode('|', $supportedLocales) . ')(?:/|$)#' : '#^$#';
            $cleanPath = preg_replace($localePattern, '', $path);
            if (empty($cleanPath)) {
                $cleanPath = 'home';
            }

            $segments = explode('/', $cleanPath);
            $slug = end($segments);
            $firstSegment = reset($segments);

            $contextMap = $this->seoableResolver?->pathMap() ?? [
                'services' => 'service',
                'service' => 'service',
                'portfolios' => 'portfolio',
                'portfolio' => 'portfolio',
                'articles' => 'article',
                'article' => 'article',
                'categories' => 'category',
                'category' => 'category',
                'pages' => 'page',
                'page' => 'page',
            ];

            $context = $contextMap[$firstSegment] ?? null;

            if ($context !== null) {
                $meta = $this->repository->findBySlugAndContext($slug, $context);
                if ($meta !== null) {
                    return $meta;
                }
            }

            $pageMeta = $this->repository->findBySlugAndContext($slug, 'page');
            if ($pageMeta !== null) {
                return $pageMeta;
            }

            return null;
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * Render SEO for a resolved entity.
     */
    private function renderEntitySeo(mixed $entity): string
    {
        if (!is_object($entity)) {
            return $this->renderGlobalFallback();
        }

        try {
            $domainSeoMeta = null;
            $currentLocale = app()->getLocale();

            if ($entity instanceof \Illuminate\Database\Eloquent\Model) {
                $seoableType = method_exists($entity, 'getMorphClass') ? $entity->getMorphClass() : get_class($entity);
                $domainSeoMeta = $this->repository->findBySeoable(
                    (string) $entity->getKey(),
                    $seoableType,
                    $currentLocale
                );

                if (!$domainSeoMeta && $seoableType !== get_class($entity)) {
                    $domainSeoMeta = $this->repository->findBySeoable(
                        (string) $entity->getKey(),
                        get_class($entity),
                        $currentLocale
                    );
                }
            } elseif (method_exists($entity, 'getSeoMeta') && $entity->getSeoMeta()) {
                $seoableType = method_exists($entity, 'getMorphClass') ? $entity->getMorphClass() : get_class($entity);
                $domainSeoMeta = $this->repository->findBySeoable(
                    (string) $entity->getKey(),
                    $seoableType,
                    $currentLocale
                );
            }

            if ($domainSeoMeta !== null) {
                $readModel = $this->readModelBuilder->build($domainSeoMeta);
                $this->shareReadModelWithViews($readModel);
                return $this->renderFromReadModel($readModel, $domainSeoMeta, $entity);
            }

            return $this->renderEntityFallback($entity);
        } catch (\Throwable $e) {
            return $this->renderEntityFallback($entity);
        }
    }

    private function shareReadModelWithViews(SeoReadModel $readModel): void
    {
        view()->share('seo', $readModel->toArray());
    }

    private function renderFromReadModel(SeoReadModel $readModel, SeoMeta $domainSeoMeta, mixed $entity): string
    {
        $html = [];
        $currentLocale = app()->getLocale();
        $supportedLocales = (array) config('seo.locales', config('locale.supported', ['fa', 'en']));
        $siteName = $this->getSiteName($currentLocale);

        // Get locale-aware canonical
        $canonical = $readModel->canonical ?: $this->safeCanonicalFromRequest();

        $metaTitle = $readModel->metaTitle;
        if (!$metaTitle && $entity) {
            $metaTitle = $this->generator
                ->generateMetaTitle($domainSeoMeta->context(), $this->safeEntityAttributes($entity))
                ->value();
        }

        if (trim((string) ($metaTitle ?? '')) === '') {
            $metaTitle = $this->getDefaultTitle($currentLocale);
        } else {
            $metaTitle = trim((string) $metaTitle) . ' | ' . $siteName;
        }

        $metaDescription = $readModel->metaDescription;
        if (!$metaDescription && $entity) {
            $metaDescription = $this->generator
                ->generateMetaDescription($domainSeoMeta->context(), $this->safeEntityAttributes($entity))
                ->value();
        }

        if (trim((string) ($metaDescription ?? '')) === '') {
            $metaDescription = $this->getDefaultDescription($currentLocale);
        }

        // Share title/description for backward compatibility
        view()->share('metaTitle', $metaTitle);
        view()->share('metaDescription', $metaDescription);

        $html[] = '<title>' . e($metaTitle) . '</title>';
        $html[] = '<meta name="description" content="' . e($metaDescription) . '">';

        if (!empty($readModel->metaKeywords)) {
            $keywords = implode(', ', $readModel->metaKeywords);
            $html[] = '<meta name="keywords" content="' . e($keywords) . '">';
        }

        if ($canonical) {
            $html[] = '<link rel="canonical" href="' . e($canonical) . '">';
        }

        // Generate hreflang tags
        if ($entity && $domainSeoMeta->context()->value !== 'article' && $this->hreflangGenerator !== null) {
            $hreflangs = $this->generateHreflangForEntity($entity, $domainSeoMeta, $currentLocale, $readModel->slug, $supportedLocales);
            foreach ($hreflangs as $hreflang) {
                $html[] = '<link rel="alternate" hreflang="' . e($hreflang->lang()) . '" href="' . e($hreflang->url()) . '">';
            }
        } elseif (!empty($readModel->hreflang)) {
            foreach ($readModel->hreflang as $hreflang) {
                if (is_array($hreflang) && isset($hreflang['lang'], $hreflang['url'])) {
                    $html[] = '<link rel="alternate" hreflang="' . e($hreflang['lang']) . '" href="' . e($hreflang['url']) . '">';
                }
            }
        }

        $robotsContent = $readModel->robots ?: 'index,follow';
        if ($entity && $currentLocale !== config('seo.default_locale') && !$this->hasRealTranslation($entity, $currentLocale)) {
            $robotsContent = 'noindex,follow';
        }
        $html[] = '<meta name="robots" content="' . e($robotsContent) . '">';

        // Open Graph
        $og = $readModel->og ?: [];
        $og['title'] = $og['title'] ?? $metaTitle;
        $og['description'] = $og['description'] ?? $metaDescription;
        $og['type'] = $og['type'] ?? $this->getOgType($domainSeoMeta->context());
        $og['url'] = $og['url'] ?? $canonical;
        $og['site_name'] = $og['site_name'] ?? $siteName;
        $og['locale'] = $og['locale'] ?? $this->ogLocale($currentLocale);

        if (empty($og['image']) && $entity) {
            $image = $this->mediaPort?->resolveImageUrl($entity);
            if ($image === null) {
                $rawImage = $this->extractPossibleImagePath($entity);
                $image = SeoUrlNormalizer::normalizeSeoImageUrl(is_string($rawImage) ? $rawImage : null);
            }
            if ($image !== null) {
                $og['image'] = $image;
            }
        }
        $og['image'] = $og['image'] ?? $this->defaultImageUrl();

        foreach ($og as $key => $value) {
            if ($value) {
                $html[] = '<meta property="og:' . e((string) $key) . '" content="' . e((string) $value) . '">';
            }
        }

        // Twitter Card
        $twitter = $readModel->twitter ?: [];
        $twitter['card'] = $twitter['card'] ?? config('seo.defaults.twitter_card', 'summary_large_image');
        $twitter['title'] = $twitter['title'] ?? $metaTitle;
        $twitter['description'] = $twitter['description'] ?? $metaDescription;
        $twitter['image'] = $twitter['image'] ?? ($og['image'] ?? null);

        foreach ($twitter as $key => $value) {
            if ($value) {
                $html[] = '<meta name="twitter:' . e((string) $key) . '" content="' . e((string) $value) . '">';
            }
        }

        // JSON-LD
        if ($readModel->jsonLd !== null) {
            $html[] = '<script type="application/ld+json">' . json_encode($readModel->jsonLd, self::JSON_LD_FLAGS) . '</script>';
        } elseif ($entity) {
            try {
                $jsonLd = $this->jsonLdBuilder->build($domainSeoMeta, $this->safeEntityToArray($entity));
                if ($jsonLd) {
                    $html[] = '<script type="application/ld+json">' . json_encode($jsonLd, self::JSON_LD_FLAGS) . '</script>';
                }
            } catch (\Throwable $e) {
            }
        }

        return implode("\n    ", $html);
    }

    /**
     * Fallback for models without a persisted SeoMeta record.
     */
    private function renderEntityFallback(mixed $entity): string
    {
        try {
            $context = $this->contextFromModel($entity);
            $attributes = $this->safeEntityAttributes($entity);
            $slug = $this->safeEntitySlug($entity);
            $currentLocale = app()->getLocale();
            $siteName = $this->getSiteName($currentLocale);

            $title = $this->generator->generateMetaTitle($context, $attributes)->value();
            $description = $this->generator->generateMetaDescription($context, $attributes)->value();

            if (trim((string) ($title ?? '')) === '') {
                $title = $this->getDefaultTitle($currentLocale);
            } else {
                $title = trim((string) $title) . ' | ' . $siteName;
            }

            if (trim((string) ($description ?? '')) === '') {
                $description = $this->getDefaultDescription($currentLocale);
            }

            $canonical = $this->safeCanonicalFromRequest();

            $robots = 'index,follow';
            if ($currentLocale !== config('seo.default_locale') && !$this->hasRealTranslation($entity, $currentLocale)) {
                $robots = 'noindex,follow';
            }

            view()->share('metaTitle', $title);
            view()->share('metaDescription', $description);

            $image = $this->extractPossibleImagePath($entity);
            $imageUrl = $image ? SeoUrlNormalizer::normalizeSeoImageUrl($image) : $this->defaultImageUrl();

            $html = [
                '<title>' . e($title) . '</title>',
                '<meta name="description" content="' . e($description) . '">',
                '<meta name="robots" content="' . e($robots) . '">',
            ];

            if ($canonical) {
                $html[] = '<link rel="canonical" href="' . e($canonical) . '">';
            }

            $og = [
                'title' => $title,
                'description' => $description,
                'type' => $this->getOgType($context),
                'url' => $canonical,
                'site_name' => $siteName,
                'image' => $imageUrl,
            ];
            foreach ($og as $k => $v) {
                if ($v) $html[] = '<meta property="og:' . e((string) $k) . '" content="' . e((string) $v) . '">';
            }

            $twitter = [
                'card' => config('seo.defaults.twitter_card', 'summary_large_image'),
                'title' => $title,
                'description' => $description,
                'image' => $imageUrl,
            ];
            foreach ($twitter as $k => $v) {
                if ($v) $html[] = '<meta name="twitter:' . e((string) $k) . '" content="' . e((string) $v) . '">';
            }

            $key = $this->safeEntityKey($entity);
            $seoMeta = new SeoMeta(
                id: 'fallback-' . $key,
                seoableId: $key,
                seoableType: get_class($entity),
                context: $context,
                slug: $slug,
                locale: $currentLocale
            );
            $seoMeta->setMetaTitle(new MetaTitle($title));
            $seoMeta->setMetaDescription(new MetaDescription($description));
            $seoMeta->setSchemaType($context->equals('article') ? 'article' : null);

            $jsonLd = $this->jsonLdBuilder->build($seoMeta, array_merge($this->safeEntityToArray($entity), [
                'url' => $canonical,
                'image' => $imageUrl,
            ]));
            if (!empty($jsonLd)) {
                $html[] = '<script type="application/ld+json">' . json_encode($jsonLd, self::JSON_LD_FLAGS) . '</script>';
            }

            return implode("\n    ", $html);
        } catch (\Throwable $e) {
            return $this->renderGlobalFallback();
        }
    }

    /**
     * Fallback for global non-model pages (Home, Static, Contact, etc.).
     */
    public function renderGlobalFallback(): string
    {
        $currentLocale = app()->getLocale();
        $siteName = $this->getSiteName($currentLocale);
        $title = $this->getDefaultTitle($currentLocale);
        $description = $this->getDefaultDescription($currentLocale);
        $canonical = $this->safeCanonicalFromRequest();
        $imageUrl = $this->defaultImageUrl();
        $robots = config('seo.defaults.robots', 'index,follow');

        view()->share('metaTitle', $title);
        view()->share('metaDescription', $description);

        $html = [
            '<title>' . e($title) . '</title>',
            '<meta name="description" content="' . e($description) . '">',
            '<meta name="robots" content="' . e($robots) . '">',
        ];

        if ($canonical) {
            $html[] = '<link rel="canonical" href="' . e($canonical) . '">';
        }

        $keywords = config("seo.defaults.keywords.{$currentLocale}", []);
        if (!empty($keywords)) {
            $html[] = '<meta name="keywords" content="' . e(implode(', ', $keywords)) . '">';
        }

        $og = [
            'title' => $title,
            'description' => $description,
            'url' => $canonical,
            'type' => 'website',
            'site_name' => $siteName,
            'locale' => $this->ogLocale($currentLocale),
            'image' => $imageUrl,
        ];
        foreach ($og as $k => $v) {
            if ($v) $html[] = '<meta property="og:' . e((string) $k) . '" content="' . e((string) $v) . '">';
        }

        $twitter = [
            'card' => config('seo.defaults.twitter_card', 'summary_large_image'),
            'title' => $title,
            'description' => $description,
            'image' => $imageUrl,
        ];
        foreach ($twitter as $k => $v) {
            if ($v) $html[] = '<meta name="twitter:' . e((string) $k) . '" content="' . e((string) $v) . '">';
        }

        // Global JSON-LD Schema (WebSite / Organization)
        $websiteSchema = [
            '@context' => 'https://schema.org',
            '@type' => 'WebSite',
            'name' => $siteName,
            'url' => config('app.url'),
            'description' => $description,
        ];
        $html[] = '<script type="application/ld+json">' . json_encode($websiteSchema, self::JSON_LD_FLAGS) . '</script>';

        return implode("\n    ", $html);
    }

    private function getSiteName(string $locale): string
    {
        if (function_exists('setting')) {
            $val = setting('site_name', null, $locale);
            if (!empty($val)) {
                return (string) $val;
            }
        }

        return config("seo.defaults.site_name.{$locale}", config('app.name', 'Laravel'));
    }

    private function getDefaultTitle(string $locale): string
    {
        return config("seo.defaults.title.{$locale}", $this->getSiteName($locale));
    }

    private function getDefaultDescription(string $locale): string
    {
        return config("seo.defaults.description.{$locale}", '');
    }

    private function getOgType(SeoContextType $context): string
    {
        return $context->equals('article') ? 'article' : 'website';
    }

    private function contextFromModel(mixed $entity): SeoContextType
    {
        if ($this->seoableResolver !== null && (is_object($entity) || is_string($entity))) {
            return $this->seoableResolver->resolveContext($entity);
        }

        $className = strtolower(class_basename($entity));
        $normalized = trim((string) preg_replace('/[^a-z0-9_-]+/', '-', str_replace(['eloquent', 'model'], '', $className)), '-_');

        return SeoContextType::tryFrom($normalized) ?? SeoContextType::fromString('page');
    }

    private function safeCanonicalFromRequest(): ?string
    {
        try {
            return Request::url();
        } catch (\Throwable $e) {
            return null;
        }
    }

    private function safeEntityKey(mixed $entity): string
    {
        try {
            if (is_object($entity) && method_exists($entity, 'getKey')) {
                $key = $entity->getKey();
                if ($key !== null && $key !== '') {
                    return (string) $key;
                }
            }
        } catch (\Throwable $e) {
        }

        if (is_object($entity) && isset($entity->id) && $entity->id !== null && $entity->id !== '') {
            return (string) $entity->id;
        }

        return '0';
    }

    private function safeEntitySlug(mixed $entity): string
    {
        $slug = $this->safeGetEntityValue($entity, 'slug');
        if (is_string($slug) && trim($slug) !== '') {
            return trim($slug);
        }

        return $this->safeEntityKey($entity);
    }

    private function hasRealTranslation(mixed $entity, string $locale): bool
    {
        $tr = null;
        if (is_object($entity) && method_exists($entity, 'translationForLocale')) {
            $tr = $entity->translationForLocale($locale);
        } elseif (is_object($entity) && method_exists($entity, 'translations')) {
            if (method_exists($entity, 'relationLoaded') && $entity->relationLoaded('translations')) {
                $tr = $entity->translations->firstWhere('locale', $locale);
            } else {
                $tr = $entity->translations()->where('locale', $locale)->first();
            }
        }
        if (!is_object($entity) || (!method_exists($entity, 'translationForLocale') && !method_exists($entity, 'translations'))) { return true; }
        return $tr !== null && trim((string) ($tr->title ?? $tr->name ?? '')) !== '';
    }

    private function safeEntityAttributes(mixed $entity): array
    {
        $locale = app()->getLocale() ?: 'fa';

        if ($locale !== config('seo.default_locale') && is_object($entity) && (method_exists($entity, 'translationForLocale') || method_exists($entity, 'translations'))) {
            $tr = null;
            if (method_exists($entity, 'translationForLocale')) {
                $tr = $entity->translationForLocale($locale);
            } elseif (method_exists($entity, 'translations')) {
                if (method_exists($entity, 'relationLoaded') && $entity->relationLoaded('translations')) {
                    $tr = $entity->translations->firstWhere('locale', $locale);
                } else {
                    $tr = $entity->translations()->where('locale', $locale)->first();
                }
            }
            $title = $tr !== null ? trim((string) ($tr->title ?? $tr->name ?? '')) : '';
            $desc = $tr !== null ? trim((string) ($tr->description ?? $tr->body ?? $tr->body_html ?? $tr->content ?? $tr->excerpt ?? $tr->summary ?? '')) : '';
            return [
                'title' => $title,
                'excerpt' => $desc,
                'description' => $desc,
                'body' => $desc,
            ];
        }

        $title = $this->safeGetEntityValue($entity, 'title');
        $name = $this->safeGetEntityValue($entity, 'name');
        $excerpt = $this->safeGetEntityValue($entity, 'excerpt');
        $shortDescription = $this->safeGetEntityValue($entity, 'short_description');
        $body = $this->safeGetEntityValue($entity, 'body');
        $description = $this->safeGetEntityValue($entity, 'description');

        return [
            'title' => is_string($title) ? $title : (is_string($name) ? $name : ''),
            'excerpt' => is_string($excerpt) ? $excerpt : (is_string($shortDescription) ? $shortDescription : ''),
            'description' => is_string($excerpt) ? $excerpt : (is_string($shortDescription) ? $shortDescription : ''),
            'body' => is_string($body) ? $body : (is_string($description) ? $description : ''),
        ];
    }

    private function extractPossibleImagePath(mixed $entity): ?string
    {
        $candidates = ['image', 'og_image', 'banner', 'thumbnail', 'featured_image'];
        foreach ($candidates as $key) {
            $value = $this->safeGetEntityValue($entity, $key);
            if (is_string($value) && trim($value) !== '') {
                return trim($value);
            }
        }
        return null;
    }

    private function safeGetEntityValue(mixed $entity, string $key): mixed
    {
        if (is_array($entity)) {
            return $entity[$key] ?? null;
        }

        if (!is_object($entity)) {
            return null;
        }

        try {
            if (method_exists($entity, 'getAttribute')) {
                return $entity->getAttribute($key);
            }
        } catch (\Throwable $e) {
        }

        try {
            if (isset($entity->{$key})) {
                return $entity->{$key};
            }
        } catch (\Throwable $e) {
        }

        return null;
    }

    private function safeEntityToArray(mixed $entity): array
    {
        if (is_array($entity)) {
            return $entity;
        }

        if (!is_object($entity)) {
            return [];
        }

        try {
            if (method_exists($entity, 'toArray')) {
                $arr = $entity->toArray();
                return is_array($arr) ? $arr : [];
            }
        } catch (\Throwable $e) {
        }

        try {
            return get_object_vars($entity);
        } catch (\Throwable $e) {
            return [];
        }
    }

    private function defaultImageUrl(): ?string
    {
        $image = config('seo.defaults.og_image');
        return is_string($image) && $image !== '' ? asset($image) : null;
    }

    private function ogLocale(string $locale): ?string
    {
        return config("seo.og_locales.{$locale}", match ($locale) {
            'fa' => 'fa_IR', 'en' => 'en_US', default => str_contains($locale, '-') ? str_replace('-', '_', $locale) : null,
        });
    }

    private function generateHreflangForEntity(
        mixed $entity,
        SeoMeta $seoMeta,
        string $currentLocale,
        string $currentSlug,
        array $supportedLocales
    ): array {
        if ($this->hreflangGenerator === null) {
            return [];
        }

        try {
            $entityId = $this->safeEntityKey($entity);
            $entityType = method_exists($entity, 'getMorphClass') ? $entity->getMorphClass() : get_class($entity);
            $context = $seoMeta->context()->value;

            return $this->hreflangGenerator->generateHreflang(
                $entityId,
                $entityType,
                $context,
                $currentLocale,
                $currentSlug,
                $supportedLocales
            );
        } catch (\Throwable $e) {
            return [];
        }
    }

    private function getEntityType(mixed $entity): string
    {
        if (!is_object($entity)) {
            return 'unknown';
        }

        $className = get_class($entity);
        $basename = class_basename($className);

        return match (true) {
            str_contains($basename, 'Service') => 'service',
            str_contains($basename, 'Portfolio') => 'portfolio',
            str_contains($basename, 'Article') => 'article',
            str_contains($basename, 'Category') => 'category',
            str_contains($basename, 'Page') => 'page',
            default => strtolower($basename),
        };
    }
}
