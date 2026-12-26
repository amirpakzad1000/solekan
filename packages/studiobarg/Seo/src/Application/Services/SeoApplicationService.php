<?php

declare(strict_types=1);

namespace Studiobarg\Seo\Application\Services;

use Illuminate\Database\Eloquent\Model;
use Studiobarg\Seo\Application\Commands\CreateSeoCommand;
use Studiobarg\Seo\Application\Commands\UpdateSeoCommand;
use Studiobarg\Seo\Application\DTOs\CreateSeoDto;
use Studiobarg\Seo\Application\DTOs\UpdateSeoDto;
use Studiobarg\Seo\Application\Handlers\CreateSeoHandler;
use Studiobarg\Seo\Application\Handlers\UpdateSeoHandler;
use Studiobarg\Seo\Domain\Contracts\SeoRepositoryInterface;
use Studiobarg\Seo\Domain\Ports\SeoableResolverInterface;
use Studiobarg\Seo\Domain\Services\SeoGeneratorService;
use Studiobarg\Seo\Domain\ValueObjects\SeoContextType;

final class SeoApplicationService
{
    public function __construct(
        private readonly SeoRepositoryInterface $repository,
        private readonly CreateSeoHandler $createHandler,
        private readonly UpdateSeoHandler $updateHandler,
        private readonly ?SeoableResolverInterface $seoableResolver = null,
        private readonly ?SeoGeneratorService $generator = null,
    ) {
    }

    public function saveSeoForModel(Model $model, array $seoData): void
    {
        $modelKey = $model->getKey();
        $seoableIdString = (string) $modelKey;
        $seoableType = $model->getMorphClass();

        $existing = $this->repository->findBySeoable($seoableIdString, $seoableType);

        $context = $this->extractContextFromModel($model);
        $slug = $seoData['slug'] ?? $model->slug ?? $this->extractSlugFromModel($model, $context);

        if ($existing) {
            $dto = new UpdateSeoDto(
                slug: $slug,
                metaTitle: $seoData['meta_title'] ?? null,
                metaDescription: $seoData['meta_description'] ?? null,
                metaKeywords: $seoData['meta_keywords'] ?? null,
                canonical: $seoData['canonical'] ?? null,
                robots: $seoData['robots'] ?? null,
                hreflang: $seoData['hreflang'] ?? null,
                og: $seoData['og'] ?? null,
                twitter: $seoData['twitter'] ?? null,
                structuredData: $seoData['structured_data'] ?? null,
                schemaType: $seoData['schema_type'] ?? null,
                sitemapPriority: $seoData['sitemap_priority'] ?? null,
                sitemapChangefreq: $seoData['sitemap_changefreq'] ?? null,
                isActive: $seoData['is_active'] ?? null,
            );

            $this->updateHandler->handle(new UpdateSeoCommand(
                $existing->id(),
                $dto
            ));
        } else {
            $dto = new CreateSeoDto(
                seoableId: $seoableIdString,
                seoableType: $seoableType,
                context: $context,
                slug: $slug,
                metaTitle: $seoData['meta_title'] ?? null,
                metaDescription: $seoData['meta_description'] ?? null,
                metaKeywords: $seoData['meta_keywords'] ?? [],
                canonical: $seoData['canonical'] ?? null,
                robots: $seoData['robots'] ?? 'index,follow',
                hreflang: $seoData['hreflang'] ?? [],
                og: $seoData['og'] ?? [],
                twitter: $seoData['twitter'] ?? [],
                structuredData: $seoData['structured_data'] ?? [],
                schemaType: $seoData['schema_type'] ?? null,
                sitemapPriority: (float) ($seoData['sitemap_priority'] ?? 0.5),
                sitemapChangefreq: $seoData['sitemap_changefreq'] ?? 'weekly',
                isActive: $seoData['is_active'] ?? true,
            );

            $this->createHandler->handle(new CreateSeoCommand($dto));
        }
    }

    private function extractContextFromModel(Model $model): SeoContextType
    {
        if ($this->seoableResolver !== null) {
            return $this->seoableResolver->resolveContext($model);
        }

        $basename = strtolower(class_basename($model));
        $normalized = trim((string) preg_replace('/[^a-z0-9_-]+/', '-', str_replace(['eloquent', 'model'], '', $basename)), '-_');

        return SeoContextType::tryFrom($normalized) ?? SeoContextType::fromString('page');
    }

    private function extractSlugFromModel(Model $model, SeoContextType $context): string
    {
        if (isset($model->slug) && !empty($model->slug)) {
            return (string) $model->slug;
        }

        $name = (string) ($model->name ?? $model->title ?? 'untitled');

        if ($this->generator !== null) {
            return $this->generator->generateSlug($name, $context);
        }

        return app(SeoGeneratorService::class)->generateSlug($name, $context);
    }
}
