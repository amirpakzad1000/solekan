<?php

declare(strict_types=1);

namespace Studiobarg\Media\Infrastructure\Persistence\Queries;

use Illuminate\Support\Facades\DB;
use Studiobarg\Media\Application\Queries\ListMediaQuery;
use Studiobarg\Media\Infrastructure\Persistence\Models\MediaModel;

/**
 * Read-model query service: all gallery/filter queries live here.
 * Completely separate from the domain repository; returns raw arrays
 * suitable for JSON API and Blade views — no domain entity hydration needed.
 */
final class EloquentMediaQueryService
{
    /**
     * @return array{data: array, pagination: array}
     */
    public function listForGallery(ListMediaQuery $query): array
    {
        $q = MediaModel::query();

        if ($query->modelType !== null && $query->modelType !== '') {
            $q->where('model_type', $query->modelType);
        }

        if ($query->collectionName !== null && $query->collectionName !== '') {
            $q->where('collection_name', $query->collectionName);
        }

        if ($query->dateFrom !== null && $query->dateFrom !== '') {
            $q->whereDate('created_at', '>=', $query->dateFrom);
        }

        if ($query->dateTo !== null && $query->dateTo !== '') {
            $q->whereDate('created_at', '<=', $query->dateTo);
        }

        if ($query->orphanOnly) {
            $q->where(function ($sub) {
                $sub->whereNull('model_id')->orWhereNull('model_type');
            });
        }

        if ($query->mimeType !== null && $query->mimeType !== '') {
            $q->where('mime_type', 'like', $query->mimeType . '%');
        }

        if ($query->search !== null && $query->search !== '') {
            $term = '%' . addcslashes($query->search, '%_\\') . '%';
            $q->where(function ($sub) use ($term) {
                $sub->where('file_name', 'like', $term)
                    ->orWhere('name', 'like', $term);

                if (DB::getDriverName() !== 'sqlite') {
                    $sub->orWhereRaw(
                        "JSON_UNQUOTE(JSON_EXTRACT(custom_properties, '$.alt')) LIKE ?",
                        [$term]
                    )->orWhereRaw(
                        "JSON_UNQUOTE(JSON_EXTRACT(custom_properties, '$.description')) LIKE ?",
                        [$term]
                    );
                } else {
                    $sub->orWhereRaw("json_extract(custom_properties, '$.alt') LIKE ?", [$term])
                        ->orWhereRaw("json_extract(custom_properties, '$.description') LIKE ?", [$term]);
                }
            });
        }

        $maxPerPage = max(1, (int) config('media.gallery_max_per_page', 100));
        $perPage = max(1, min($query->perPage, $maxPerPage));
        $paginator = $q->orderBy('created_at', 'desc')->paginate($perPage, ['*'], 'page', max(1, $query->page));

        return [
            'data' => $paginator->items(),
            'pagination' => [
                'current_page' => $paginator->currentPage(),
                'per_page'     => $paginator->perPage(),
                'total'        => $paginator->total(),
                'last_page'    => $paginator->lastPage(),
            ],
        ];
    }
}
