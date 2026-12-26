<?php

declare(strict_types=1);

namespace Studiobarg\Tag\Infrastructure\Adapters;

use Illuminate\Support\Facades\Schema;
use Studiobarg\Slug\Application\Services\EntitySlugSyncService;
use Studiobarg\Slug\Application\Services\SlugServiceInterface;
use Studiobarg\Slug\Domain\Repositories\SlugRepositoryInterface;
use Studiobarg\Tag\Domain\Ports\TagSlugPortInterface;
use Studiobarg\Tag\Domain\Ports\TagSlugGridPortInterface;
use Studiobarg\Slug\Infrastructure\Models\SlugModel;

final readonly class SlugModuleTagSlugAdapter implements TagSlugPortInterface, TagSlugGridPortInterface
{
    public function __construct(
        private EntitySlugSyncService $syncService,
        private SlugRepositoryInterface $slugRepository,
        private SlugServiceInterface $slugService,
    ) {}

    /**
     * @return array<string, string>
     */
    public function getForLocale(array $tagIds, string $locale): array
    {
        if ($tagIds === [] || !class_exists(SlugModel::class) || !Schema::hasTable('slugs')) {
            return [];
        }

        $slugs = [];
        foreach (array_chunk($tagIds, 500) as $ids) {
            $slugs += SlugModel::query()->where('model_type', 'tag')
                ->where('locale', $locale)->where('status', 'active')
                ->whereIn('model_id', $ids)->pluck('slug', 'model_id')->all();
        }
        return $slugs;
    }

    public function getActiveSlugs(string $tagId): array
    {
        if (!Schema::hasTable('slugs')) {
            return [];
        }

        $out = [];
        foreach ($this->slugRepository->findAllByModel('tag', $tagId) as $slug) {
            if ($slug->getStatus()->value === 'active') {
                $out[$slug->getLocale()->toString()] = $slug->getValue()->toString();
            }
        }

        return $out;
    }

    public function isSlugAvailable(string $slug, string $locale, ?string $excludeTagId = null): bool
    {
        if (!Schema::hasTable('slugs')) {
            return true;
        }

        $trimmed = trim($slug, '/');
        if ($trimmed === '') {
            return true;
        }

        return !$this->slugRepository->existsBySuffix(
            slugSuffix: $trimmed,
            modelType: 'tag',
            locale: $locale,
            excludeModelId: $excludeTagId,
        );
    }

    /**
     * @param array<string, array<string, mixed>> $translations
     */
    public function syncSlugs(string $tagId, array $translations): void
    {
        if (!Schema::hasTable('slugs')) {
            return;
        }

        $this->syncService->syncUpdated(
            modelType: 'tag',
            modelId: $tagId,
            translations: $translations,
            oldTranslations: [],
            patternType: 'tag',
        );
    }

    public function deleteSlugs(string $tagId): void
    {
        if (!Schema::hasTable('slugs')) {
            return;
        }

        $this->slugService->deleteByModel('tag', $tagId);
    }
}
