<?php

declare(strict_types=1);

namespace Studiobarg\Slug\Infrastructure\Persistence;

use Studiobarg\Slug\Domain\Entities\Slug;
use Studiobarg\Slug\Domain\Enums\SlugStatus;
use Studiobarg\Slug\Domain\Repositories\SlugRepositoryInterface;
use Studiobarg\Slug\Domain\ValueObjects\SlugLocale;
use Studiobarg\Slug\Domain\ValueObjects\SlugValue;
use Studiobarg\Slug\Infrastructure\Models\SlugModel;

final class EloquentSlugRepository implements SlugRepositoryInterface
{
    public function save(Slug $slug): Slug
    {
        $model = SlugModel::updateOrCreate(
            [
                'model_type' => $slug->getModelType(),
                'model_id'   => $slug->getModelId(),
                'locale'     => $slug->getLocale()->toString(),
            ],
            [
                'slug'   => $slug->getValue()->toString(),
                'status' => $slug->getStatus()->value,
            ]
        );

        return $this->toDomain($model);
    }

    public function findBySlug(string $slug, string $locale): ?Slug
    {
        $cleanSlug = ltrim($slug, '/');
        $escapedClean = addcslashes($cleanSlug, '%_\\');

        $model = SlugModel::query()
            ->where(function ($q) use ($escapedClean, $cleanSlug, $slug): void {
                $q->where('slug', $slug)
                    ->orWhere('slug', $cleanSlug)
                    ->orWhere('slug', 'like', "%/{$escapedClean}");
            })
            ->where('locale', $locale)
            ->first();

        return $model ? $this->toDomain($model) : null;
    }

    public function findByPath(string $path): ?Slug
    {
        $cleanPath = ltrim($path, '/');
        $model = SlugModel::query()
            ->where(function ($q) use ($path, $cleanPath): void {
                $q->where('slug', $path)
                    ->orWhere('slug', $cleanPath)
                    ->orWhere('slug', '/' . $cleanPath);
            })
            ->where('status', SlugStatus::Active->value)
            ->first();

        return $model ? $this->toDomain($model) : null;
    }

    public function findByModel(string $modelType, string|int $modelId, string $locale): ?Slug
    {
        $model = SlugModel::query()
            ->where('model_type', $modelType)
            ->where('model_id', (string) $modelId)
            ->where('locale', $locale)
            ->first();

        return $model ? $this->toDomain($model) : null;
    }

    /**
     * @return list<Slug>
     */
    public function findAllByModel(string $modelType, string|int $modelId): array
    {
        return SlugModel::query()
            ->where('model_type', $modelType)
            ->where('model_id', (string) $modelId)
            ->get()
            ->map(fn (SlugModel $m): Slug => $this->toDomain($m))
            ->values()
            ->all();
    }

    public function existsBySlug(string $slug, string $locale, ?string $excludeId = null): bool
    {
        $query = SlugModel::query()
            ->where('slug', $slug)
            ->where('locale', $locale);

        if ($excludeId !== null && $excludeId !== '') {
            $query->where('id', '!=', $excludeId);
        }

        return $query->exists();
    }

    public function existsBySuffix(
        string $slugSuffix,
        string $modelType,
        string $locale,
        ?string $excludeModelId = null,
    ): bool {
        $escapedSuffix = addcslashes($slugSuffix, '%_\\');

        $query = SlugModel::query()
            ->where('locale', $locale)
            ->where('model_type', $modelType)
            ->where(function ($q) use ($slugSuffix, $escapedSuffix): void {
                $q->where('slug', $slugSuffix)
                    ->orWhere('slug', 'like', "%/{$escapedSuffix}");
            });

        if ($excludeModelId !== null && $excludeModelId !== '') {
            $query->where('model_id', '!=', $excludeModelId);
        }

        return $query->exists();
    }

    public function delete(string $id): void
    {
        SlugModel::destroy($id);
    }

    private function toDomain(SlugModel $model): Slug
    {
        return Slug::reconstitute(
            id: (string) $model->id,
            modelType: (string) $model->model_type,
            modelId: (string) $model->model_id,
            value: new SlugValue((string) $model->slug),
            locale: new SlugLocale((string) $model->locale),
            status: SlugStatus::from((string) $model->status),
            createdAt: $model->created_at instanceof \DateTimeInterface
                ? \DateTimeImmutable::createFromInterface($model->created_at)
                : new \DateTimeImmutable((string) $model->created_at),
            updatedAt: $model->updated_at instanceof \DateTimeInterface
                ? \DateTimeImmutable::createFromInterface($model->updated_at)
                : new \DateTimeImmutable((string) $model->updated_at),
        );
    }
}
