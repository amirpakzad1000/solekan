<?php

declare(strict_types=1);

namespace Studiobarg\Media\Infrastructure\Services;

use Illuminate\Support\Facades\Log;
use Studiobarg\Media\Application\Services\MediaCollectionCleanupInterface;

final class SpatieCollectionCleanupService implements MediaCollectionCleanupInterface
{
    public function clearCollections(object $model, array $collections): int
    {
        if (!method_exists($model, 'clearMediaCollection')) {
            return 0;
        }

        $totalMedia = method_exists($model, 'media') ? (int) $model->media()->count() : 0;
        if (method_exists($model, 'media') && $totalMedia === 0) {
            return 0;
        }

        foreach ($collections as $collection) {
            try {
                $model->clearMediaCollection((string) $collection);
            } catch (\Throwable $e) {
                Log::error('[SpatieCollectionCleanupService] Failed to clear collection', [
                    'model_type' => get_class($model),
                    'model_id'   => method_exists($model, 'getKey') ? $model->getKey() : null,
                    'collection' => $collection,
                    'error'      => $e->getMessage(),
                ]);
            }
        }

        return $totalMedia;
    }
}
