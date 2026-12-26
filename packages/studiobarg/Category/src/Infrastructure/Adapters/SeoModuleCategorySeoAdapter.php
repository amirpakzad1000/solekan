<?php

declare(strict_types=1);

namespace Studiobarg\Category\Infrastructure\Adapters;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Studiobarg\Category\Domain\Ports\CategorySeoPortInterface;
use Studiobarg\Category\Infrastructure\EloquentCategory;
use Studiobarg\Seo\Application\Services\EntitySeoSyncService;

final readonly class SeoModuleCategorySeoAdapter implements CategorySeoPortInterface
{
    public function __construct(
        private EntitySeoSyncService $seoSyncService,
    ) {}

    public function isAvailable(): bool
    {
        return Schema::hasTable('seo_meta');
    }

    public function getSeoData(string $categoryId): array
    {
        if (!Schema::hasTable('seo_meta')) {
            return [];
        }

        $records = DB::table('seo_meta')
            ->where('model_id', $categoryId)
            ->whereIn('model_type', [
                EloquentCategory::class,
                'category',
                'EloquentCategory',
            ])
            ->get();

        $seoData = [];
        foreach ($records as $record) {
            $seoData[$record->locale] = [
                'meta_title' => $record->meta_title,
                'meta_description' => $record->meta_description,
            ];
        }

        return $seoData;
    }

    public function syncCreated(string $categoryId, array $translations): void
    {
        $this->seoSyncService->syncCreated(
            seoableId: $categoryId,
            seoableType: EloquentCategory::class,
            context: 'category',
            translations: $translations,
            schemaType: 'CollectionPage',
            sitemapPriority: 0.7,
            sitemapChangefreq: 'weekly',
        );
    }

    public function syncUpdated(string $categoryId, array $translations): void
    {
        $this->seoSyncService->syncUpdated(
            seoableId: $categoryId,
            seoableType: EloquentCategory::class,
            context: 'category',
            translations: $translations,
            schemaType: 'CollectionPage',
            sitemapPriority: 0.7,
            sitemapChangefreq: 'weekly',
        );
    }

    public function deleteForCategory(string $categoryId): void
    {
        $this->seoSyncService->syncDeleted(
            seoableId: $categoryId,
            seoableType: EloquentCategory::class,
            forceDelete: true,
        );
    }
}
