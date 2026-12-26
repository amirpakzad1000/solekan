<?php

declare(strict_types=1);

namespace Studiobarg\Media\Infrastructure\Persistence\Repositories;

use Illuminate\Support\Collection;
use Studiobarg\Media\Domain\Contracts\MediaRepositoryInterface;
use Studiobarg\Media\Domain\Exceptions\MediaNotFoundException;
use Studiobarg\Media\Domain\ValueObjects\MediaDTO;
use Studiobarg\Media\Infrastructure\Adapters\SpatieMediaAdapter;
use Studiobarg\Media\Infrastructure\Persistence\Models\MediaModel;

/**
 * Eloquent implementation of MediaRepositoryInterface.
 *
 * Responsibilities: CRUD persistence only.
 * Gallery filter queries live in EloquentMediaQueryService (read model).
 * No Spatie namespace imports except through the adapter's toDTO() method.
 */
final class EloquentMediaRepository implements MediaRepositoryInterface
{
    public function __construct(
        private readonly SpatieMediaAdapter $adapter,
    ) {}

    public function findById(string $id): ?MediaDTO
    {
        $model = MediaModel::find($id);

        return $model !== null ? $this->adapter->toDTO($model) : null;
    }

    public function findByModel(string $modelType, int $modelId, string $collection): Collection
    {
        return MediaModel::query()
            ->where('model_type', $modelType)
            ->where('model_id', (string) $modelId)
            ->where('collection_name', $collection)
            ->orderBy('order_column')
            ->get()
            ->map(fn (MediaModel $m) => $this->adapter->toDTO($m));
    }

    public function save(MediaDTO $dto): void
    {
        MediaModel::query()->updateOrInsert(
            ['id' => $dto->id],
            [
                'name'                  => $dto->name,
                'file_name'             => $dto->fileName,
                'mime_type'             => $dto->mimeType,
                'disk'                  => $dto->disk,
                'collection_name'       => $dto->collection,
                'size'                  => $dto->size,
                'model_type'            => $dto->modelType,
                'model_id'              => $dto->modelId,
                'status'                => $dto->status,
                'content_hash'          => $dto->contentHash,
                'cdn_url'               => $dto->cdnUrl,
                'custom_properties'     => json_encode($dto->customProperties),
                'generated_conversions' => json_encode($dto->generatedConversions),
                'order_column'          => $dto->orderColumn,
                'updated_at'            => now(),
            ]
        );
    }

    public function delete(string $id): void
    {
        $deleted = MediaModel::destroy($id);

        if ($deleted === 0) {
            throw new MediaNotFoundException("Media not found: {$id}");
        }
    }

    public function updateStatus(string $id, string $status): void
    {
        MediaModel::where('id', $id)->update(['status' => $status, 'updated_at' => now()]);
    }

    public function updateContentHash(string $id, string $hash): void
    {
        MediaModel::where('id', $id)->update(['content_hash' => $hash, 'updated_at' => now()]);
    }

    public function findByContentHash(string $hash): ?MediaDTO
    {
        $model = MediaModel::query()
            ->where('content_hash', $hash)
            ->where('status', '!=', 'failed')
            ->oldest('created_at')
            ->first();

        return $model !== null ? $this->adapter->toDTO($model) : null;
    }

    public function bulkDelete(array $ids): int
    {
        return MediaModel::whereIn('id', $ids)->delete();
    }

    public function detachBulk(array $ids): int
    {
        return MediaModel::whereIn('id', $ids)->update([
            'model_type' => null,
            'model_id'   => null,
            'updated_at' => now(),
        ]);
    }

    public function updateOrder(string $id, int $order): void
    {
        MediaModel::where('id', $id)->update(['order_column' => $order]);
    }

    public function updateMetadata(string $id, array $alt, array $description, ?string $name = null): ?MediaDTO
    {
        $model = MediaModel::find($id);
        if (!$model) {
            return null;
        }

        $altArray = [
            'fa' => $alt['fa'] ?? (is_string($alt) ? $alt : null),
            'en' => $alt['en'] ?? null,
        ];
        $descArray = [
            'fa' => $description['fa'] ?? (is_string($description) ? $description : null),
            'en' => $description['en'] ?? null,
        ];

        // Store multilingual SEO data using Spatie's native setCustomProperty
        $model->setCustomProperty('alt', $altArray);
        $model->setCustomProperty('alt_text', $altArray);
        $model->setCustomProperty('description', $descArray);
        $model->setCustomProperty('caption', $descArray);
        $model->setCustomProperty('seo', [
            'alt_text' => $altArray,
            'caption'  => $descArray,
        ]);

        if ($name !== null && trim($name) !== '') {
            $model->name = $name;
        }

        $model->save();

        return $this->adapter->toDTO($model);
    }
}
