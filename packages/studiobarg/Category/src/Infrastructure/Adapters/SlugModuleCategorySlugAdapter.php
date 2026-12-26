<?php

declare(strict_types=1);

namespace Studiobarg\Category\Infrastructure\Adapters;

use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
use Studiobarg\Category\Domain\Ports\CategorySlugPortInterface;
use Studiobarg\Slug\Application\Services\EntitySlugSyncService;
use Studiobarg\Slug\Domain\Repositories\SlugRepositoryInterface;

final readonly class SlugModuleCategorySlugAdapter implements CategorySlugPortInterface
{
    public function __construct(
        private EntitySlugSyncService $syncService,
        private SlugRepositoryInterface $slugRepository,
    ) {}

    public function getActiveSlugs(string $categoryId): array
    {
        if (!$this->isAvailable()) {
            return [];
        }

        $out = [];
        foreach ($this->slugRepository->findAllByModel('category', $categoryId) as $slug) {
            if ($slug->getStatus()->value === 'active') {
                $out[$slug->getLocale()->toString()] = $slug->getValue()->toString();
            }
        }

        return $out;
    }

    public function getActiveSlugsForCategories(array $categoryIds, string $locale): array
    {
        if ($categoryIds === [] || !$this->isAvailable()) {
            return [];
        }

        $slugs = [];
        foreach (array_chunk($categoryIds, 500) as $ids) {
            $slugs += DB::table('slugs')->where('model_type', 'category')
                ->where('locale', $locale)->where('status', 'active')
                ->whereIn('model_id', $ids)->pluck('slug', 'model_id')->all();
        }

        return $slugs;
    }

    public function findCategoryIdBySlug(string $slug, string $locale): ?string
    {
        if (!$this->isAvailable()) {
            return null;
        }

        $found = $this->slugRepository->findBySlug($slug, $locale);
        if ($found === null || $found->getModelType() !== 'category' || $found->getStatus()->value !== 'active') {
            return null;
        }

        $id = (string) $found->getModelId();

        return $id !== '' ? $id : null;
    }

    public function syncCreated(string $categoryId, array $translations): void
    {
        if (!$this->isAvailable()) {
            return;
        }

        $this->syncService->syncCreated(
            modelType: 'category',
            modelId: $categoryId,
            translations: $translations,
            patternType: 'category',
        );
    }

    public function syncUpdated(string $categoryId, array $translations, array $oldTranslations = []): void
    {
        if (!$this->isAvailable()) {
            return;
        }

        $this->syncService->syncUpdated(
            modelType: 'category',
            modelId: $categoryId,
            translations: $translations,
            oldTranslations: $oldTranslations,
            patternType: 'category',
        );
    }

    public function deleteForCategory(string $categoryId): void
    {
        if (!$this->isAvailable()) {
            return;
        }

        $this->syncService->deleteForEntity('category', $categoryId);
    }

    public function isAvailable(): bool
    {
        return Schema::hasTable('slugs')
            && Schema::hasColumns('slugs', ['model_type', 'model_id', 'locale', 'slug', 'status']);
    }
}
