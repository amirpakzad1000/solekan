<?php

declare(strict_types=1);

namespace Studiobarg\Slug\Infrastructure\Persistence;

use Studiobarg\Slug\Domain\Entities\SlugHistory;
use Studiobarg\Slug\Domain\Repositories\SlugHistoryRepositoryInterface;
use Studiobarg\Slug\Infrastructure\Models\SlugHistoryModel;
use Studiobarg\Slug\Infrastructure\Models\SlugModel;

final class EloquentSlugHistoryRepository implements SlugHistoryRepositoryInterface
{
    public function save(SlugHistory $history): SlugHistory
    {
        $slugModel = SlugModel::find($history->getSlugId());

        $model = SlugHistoryModel::create([
            'slug_id'    => $history->getSlugId(),
            'old_slug'   => $history->getOldSlug(),
            'new_slug'   => $history->getNewSlug(),
            'old_path'   => $history->getOldSlug(),
            'new_path'   => $history->getNewSlug(),
            'locale'     => $history->getLocale(),
            'model_type' => $slugModel?->model_type,
            'model_id'   => $slugModel?->model_id,
        ]);

        return SlugHistory::record(
            slugId: (string) $model->slug_id,
            oldSlug: (string) ($model->old_slug ?? $model->old_path ?? ''),
            newSlug: (string) ($model->new_slug ?? $model->new_path ?? ''),
            locale: (string) $model->locale,
        );
    }

    public function findByOldSlug(string $oldSlug, string $locale): ?SlugHistory
    {
        $model = SlugHistoryModel::query()
            ->where('old_slug', $oldSlug)
            ->where('locale', $locale)
            ->latest()
            ->first();

        if (!$model) {
            return null;
        }

        return SlugHistory::record(
            slugId: (string) $model->slug_id,
            oldSlug: (string) ($model->old_slug ?? ''),
            newSlug: (string) ($model->new_slug ?? ''),
            locale: (string) $model->locale,
        );
    }

    public function findByOldPath(string $oldPath): ?SlugHistory
    {
        $cleanPath = ltrim($oldPath, '/');

        $model = SlugHistoryModel::query()
            ->where(function ($q) use ($oldPath, $cleanPath): void {
                $q->where('old_path', $oldPath)
                    ->orWhere('old_path', $cleanPath)
                    ->orWhere('old_slug', $oldPath)
                    ->orWhere('old_slug', $cleanPath);
            })
            ->latest()
            ->first();

        if (!$model) {
            return null;
        }

        return SlugHistory::record(
            slugId: (string) $model->slug_id,
            oldSlug: (string) ($model->old_path ?? $model->old_slug ?? ''),
            newSlug: (string) ($model->new_path ?? $model->new_slug ?? ''),
            locale: (string) $model->locale,
        );
    }

    /**
     * @return list<SlugHistory>
     */
    public function findAllBySlugId(string $slugId): array
    {
        return SlugHistoryModel::query()
            ->where('slug_id', $slugId)
            ->get()
            ->map(static fn (SlugHistoryModel $m): SlugHistory => SlugHistory::record(
                slugId: (string) $m->slug_id,
                oldSlug: (string) ($m->old_slug ?? $m->old_path ?? ''),
                newSlug: (string) ($m->new_slug ?? $m->new_path ?? ''),
                locale: (string) $m->locale,
            ))
            ->values()
            ->all();
    }
}
