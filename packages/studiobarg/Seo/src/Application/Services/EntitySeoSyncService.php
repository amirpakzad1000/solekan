<?php

declare(strict_types=1);

namespace Studiobarg\Seo\Application\Services;

use Studiobarg\Seo\Application\Commands\CreateSeoCommand;
use Studiobarg\Seo\Application\Commands\DeleteSeoCommand;
use Studiobarg\Seo\Application\Commands\UpdateSeoCommand;
use Studiobarg\Seo\Application\DTOs\CreateSeoDto;
use Studiobarg\Seo\Application\DTOs\UpdateSeoDto;
use Studiobarg\Seo\Application\Handlers\CreateSeoHandler;
use Studiobarg\Seo\Application\Handlers\DeleteSeoHandler;
use Studiobarg\Seo\Application\Handlers\UpdateSeoHandler;
use Studiobarg\Seo\Domain\Contracts\SeoRepositoryInterface;
use Studiobarg\Seo\Domain\Services\SeoGeneratorService;
use Studiobarg\Seo\Domain\ValueObjects\SeoContextType;

/**
 * Generic application service for syncing SEO records across any Seoable entity.
 * Feature modules inject this in their own thin integration listeners.
 */
final readonly class EntitySeoSyncService
{
    public function __construct(
        private SeoGeneratorService $seoGenerator,
        private SeoRepositoryInterface $seoRepository,
        private CreateSeoHandler $createHandler,
        private UpdateSeoHandler $updateHandler,
        private DeleteSeoHandler $deleteHandler,
    ) {}

    /**
     * Create missing per-locale SEO records for a newly created entity.
     *
     * @param array<string, mixed> $translations
     */
    public function syncCreated(
        string $seoableId,
        string $seoableType,
        SeoContextType|string $context,
        array $translations,
        ?string $schemaType = null,
        float $sitemapPriority = 0.5,
        string $sitemapChangefreq = 'weekly',
    ): void {
        foreach ($translations as $locale => $translation) {
            if (!is_array($translation)) {
                continue;
            }

            $title = trim((string) ($translation['title'] ?? $translation['name'] ?? ''));
            if ($title === '') {
                continue;
            }

            $localeStr = (string) $locale;
            if ($this->seoRepository->findBySeoable($seoableId, $seoableType, $localeStr) !== null) {
                continue;
            }

            $dto = $this->buildCreateDto(
                seoableId: $seoableId,
                seoableType: $seoableType,
                context: $context,
                locale: $localeStr,
                title: $title,
                translation: $translation,
                schemaType: $schemaType,
                sitemapPriority: $sitemapPriority,
                sitemapChangefreq: $sitemapChangefreq,
            );

            $this->createHandler->handle(new CreateSeoCommand($dto));
        }
    }

    /**
     * Update existing per-locale SEO records or create missing ones on entity update.
     *
     * @param array<string, mixed> $translations
     */
    public function syncUpdated(
        string $seoableId,
        string $seoableType,
        SeoContextType|string $context,
        array $translations,
        ?string $schemaType = null,
        float $sitemapPriority = 0.5,
        string $sitemapChangefreq = 'weekly',
    ): void {
        foreach ($translations as $locale => $translation) {
            if (!is_array($translation)) {
                continue;
            }

            $title = trim((string) ($translation['title'] ?? $translation['name'] ?? ''));
            if ($title === '') {
                continue;
            }

            $localeStr = (string) $locale;
            $existing = $this->seoRepository->findBySeoable($seoableId, $seoableType, $localeStr);
            $newSlug = !empty($translation['slug']) ? (string) $translation['slug'] : null;

            $metaTitle = !empty($translation['meta_title']) ? trim((string) $translation['meta_title']) : null;
            $metaDesc = !empty($translation['meta_description']) ? trim((string) $translation['meta_description']) : null;

            $description = (string) ($translation['short_description']
                ?? $translation['excerpt']
                ?? $translation['description']
                ?? $translation['content']
                ?? $translation['body_html']
                ?? '');

            $finalMetaTitle = mb_substr(
                $metaTitle ?: ($existing?->metaTitle()?->value() ?: (string) $this->seoGenerator->generateMetaTitle(
                    $context,
                    ['title' => $title, 'name' => $title],
                    $localeStr
                )),
                0,
                60
            );

            $finalMetaDesc = mb_substr(
                $metaDesc ?: ($existing?->metaDescription()?->value() ?: (string) $this->seoGenerator->generateMetaDescription(
                    $context,
                    ['title' => $title, 'name' => $title, 'excerpt' => $description, 'description' => $description],
                    $localeStr
                )),
                0,
                160
            );

            if ($existing !== null) {
                $dto = new UpdateSeoDto(
                    slug: $newSlug,
                    metaTitle: $finalMetaTitle,
                    metaDescription: $finalMetaDesc,
                );

                $this->updateHandler->handle(new UpdateSeoCommand($existing->id(), $dto));
            } else {
                $dto = $this->buildCreateDto(
                    seoableId: $seoableId,
                    seoableType: $seoableType,
                    context: $context,
                    locale: $localeStr,
                    title: $title,
                    translation: $translation,
                    schemaType: $schemaType,
                    sitemapPriority: $sitemapPriority,
                    sitemapChangefreq: $sitemapChangefreq,
                );

                $this->createHandler->handle(new CreateSeoCommand($dto));
            }
        }
    }

    /**
     * Delete or deactivate SEO metadata when an entity is deleted.
     */
    public function syncDeleted(string $seoableId, string $seoableType, bool $forceDelete = true): void
    {
        $existing = $this->seoRepository->findBySeoable($seoableId, $seoableType);
        if ($existing === null) {
            return;
        }

        if ($forceDelete) {
            $this->deleteHandler->handle(new DeleteSeoCommand($existing->id()));
            return;
        }

        $this->updateHandler->handle(new UpdateSeoCommand(
            $existing->id(),
            new UpdateSeoDto(isActive: false),
        ));
    }

    /**
     * @param array<string, mixed> $translation
     */
    private function buildCreateDto(
        string $seoableId,
        string $seoableType,
        SeoContextType|string $context,
        string $locale,
        string $title,
        array $translation,
        ?string $schemaType,
        float $sitemapPriority,
        string $sitemapChangefreq,
    ): CreateSeoDto {
        $description = (string) ($translation['short_description']
            ?? $translation['excerpt']
            ?? $translation['description']
            ?? $translation['content']
            ?? $translation['body_html']
            ?? '');

        $metaTitle = !empty($translation['meta_title']) ? trim((string) $translation['meta_title']) : null;
        $metaDesc = !empty($translation['meta_description']) ? trim((string) $translation['meta_description']) : null;

        $finalMetaTitle = mb_substr(
            $metaTitle ?: (string) $this->seoGenerator->generateMetaTitle(
                $context,
                ['title' => $title, 'name' => $title],
                $locale
            ),
            0,
            60
        );

        $finalMetaDesc = mb_substr(
            $metaDesc ?: (string) $this->seoGenerator->generateMetaDescription(
                $context,
                ['title' => $title, 'name' => $title, 'excerpt' => $description, 'description' => $description],
                $locale
            ),
            0,
            160
        );

        $slug = !empty($translation['slug'])
            ? (string) $translation['slug']
            : $this->seoGenerator->generateSlug($title, $context);

        $rawKeywords = $translation['meta_keywords'] ?? $translation['keywords'] ?? [];
        $keywords = is_array($rawKeywords)
            ? $rawKeywords
            : array_filter(array_map('trim', explode(',', (string) $rawKeywords)));

        $robots = !empty($translation['robots']) ? (string) $translation['robots'] : 'index,follow';

        return new CreateSeoDto(
            seoableId: $seoableId,
            seoableType: $seoableType,
            context: $context,
            slug: $slug,
            metaTitle: $finalMetaTitle,
            metaDescription: $finalMetaDesc,
            metaKeywords: $keywords,
            robots: $robots,
            schemaType: $schemaType,
            sitemapPriority: $sitemapPriority,
            sitemapChangefreq: $sitemapChangefreq,
            locale: $locale,
        );
    }
}
