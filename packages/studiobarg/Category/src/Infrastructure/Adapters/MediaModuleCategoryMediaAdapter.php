<?php

declare(strict_types=1);

namespace Studiobarg\Category\Infrastructure\Adapters;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Studiobarg\Category\Domain\Ports\CategoryMediaPortInterface;
use Studiobarg\Category\Infrastructure\EloquentCategory;
use Studiobarg\Media\Domain\Contracts\MediaStorageInterface;

final class MediaModuleCategoryMediaAdapter implements CategoryMediaPortInterface
{
    public function __construct(private readonly MediaStorageInterface $storage) {}

    public function getMediaForCategory(string $categoryId): array
    {
        if (!Schema::hasTable('media')) {
            return [];
        }

        return DB::table('media')
            ->where('model_id', $categoryId)
            ->whereIn('model_type', [EloquentCategory::class, 'category'])
            ->get()
            ->map(static fn (object $row): array => (array) $row)
            ->all();
    }

    public function deleteForCategory(string $categoryId): void
    {
        if (!Schema::hasTable('media')) {
            return;
        }

        $ids = DB::table('media')->where('model_id', $categoryId)
            ->whereIn('model_type', [EloquentCategory::class, 'category'])->pluck('id');

        foreach ($ids as $id) {
            $this->storage->delete((string) $id);
        }
    }
}
