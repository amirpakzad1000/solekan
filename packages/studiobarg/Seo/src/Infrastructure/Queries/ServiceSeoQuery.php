<?php

declare(strict_types=1);

namespace Studiobarg\Seo\Infrastructure\Queries;

use Illuminate\Support\Facades\DB;

/**
 * Read-only queries for service data needed by the SEO module.
 *
 * Schema reality:
 *   services             — id, icon, status, category_id, created_at, updated_at, deleted_at
 *   service_translations — service_id, locale, title, slug, short_description, description
 */
final class ServiceSeoQuery
{
    /**
     * Returns the minimal data needed to evaluate SEO signals for a service.
     * Joins the default (fa) translation for slug and description.
     */
    public function findForSeoSignals(string $serviceId): ?object
    {
        if (!DB::getSchemaBuilder()->hasTable('services') || !DB::getSchemaBuilder()->hasTable('service_translations')) { return null; }
        return DB::table('services as s')
            ->leftJoin('service_translations as st', function ($join) {
                $join->on('st.service_id', '=', 's.id')
                     ->where('st.locale', '=', 'fa');
            })
            ->where('s.id', $serviceId)
            ->whereNull('s.deleted_at')
            ->first([
                's.id',
                's.status',
                's.category_id',
                'st.slug',
                'st.title',
                'st.description',
                'st.short_description',
            ]);
    }

    /**
     * Returns data for JSON-LD schema generation.
     */
    public function findForSchemaData(string $serviceId): ?object
    {
        if (!DB::getSchemaBuilder()->hasTable('services') || !DB::getSchemaBuilder()->hasTable('service_translations')) { return null; }
        return DB::table('services as s')
            ->leftJoin('service_translations as st', function ($join) {
                $join->on('st.service_id', '=', 's.id')
                     ->where('st.locale', '=', 'fa');
            })
            ->where('s.id', $serviceId)
            ->whereNull('s.deleted_at')
            ->first([
                's.id',
                's.status',
                's.category_id',
                'st.slug',
                'st.title',
                'st.description',
            ]);
    }

    /**
     * Returns minimal data for breadcrumb generation.
     */
    public function findForBreadcrumbData(string $serviceId): ?object
    {
        if (!DB::getSchemaBuilder()->hasTable('services') || !DB::getSchemaBuilder()->hasTable('service_translations')) { return null; }
        return DB::table('services as s')
            ->leftJoin('service_translations as st', function ($join) {
                $join->on('st.service_id', '=', 's.id')
                     ->where('st.locale', '=', 'fa');
            })
            ->where('s.id', $serviceId)
            ->whereNull('s.deleted_at')
            ->first([
                's.id',
                's.category_id',
                'st.slug',
                'st.title',
            ]);
    }

    /**
     * Returns data for internal link building.
     */
    public function findForInternalLinkData(string $serviceId): ?object
    {
        if (!DB::getSchemaBuilder()->hasTable('services') || !DB::getSchemaBuilder()->hasTable('service_translations')) { return null; }
        return DB::table('services as s')
            ->leftJoin('service_translations as st', function ($join) {
                $join->on('st.service_id', '=', 's.id')
                     ->where('st.locale', '=', 'fa');
            })
            ->where('s.id', $serviceId)
            ->whereNull('s.deleted_at')
            ->first([
                's.id',
                's.category_id',
                'st.slug',
                'st.title',
            ]);
    }

    /**
     * Count media images attached to this service.
     */
    public function countMediaImages(string $serviceId): int
    {
        if (!DB::getSchemaBuilder()->hasTable('media')) { return 0; }
        return (int) DB::table('media')
            ->where('model_type', \Studiobarg\Service\Infrastructure\Models\ServiceModel::class)
            ->where('model_id', $serviceId)->where('mime_type', 'like', 'image/%')
            ->count();
    }

    /**
     * @return array<int, string>
     */
    public function getMediaImages(string $serviceId, int $limit = 10): array
    {
        if (!DB::getSchemaBuilder()->hasTable('media')) { return []; }
        return DB::table('media')
            ->where('model_type', \Studiobarg\Service\Infrastructure\Models\ServiceModel::class)
            ->where('model_id', $serviceId)
            ->orderBy('order_column')
            ->limit($limit)
            ->pluck('file_name')
            ->map(fn ($name) => config('app.url') . '/storage/' . $name)
            ->toArray();
    }

    /**
     * Find similar services (same category, published, excluding self).
     *
     * @return array<int, array<string, mixed>>
     */
    public function findSimilarProperties(
        string  $serviceId,
        ?string $categoryId,
        ?string $transactionType,
        ?float  $price,
        int     $limit = 6,
    ): array {
        if (!DB::getSchemaBuilder()->hasTable('services') || !DB::getSchemaBuilder()->hasTable('service_translations')) { return []; }
        return DB::table('services as s')
            ->leftJoin('service_translations as st', function ($join) {
                $join->on('st.service_id', '=', 's.id')
                     ->where('st.locale', '=', 'fa');
            })
            ->where('s.id', '!=', $serviceId)
            ->where('s.status', 'published')
            ->whereNull('s.deleted_at')
            ->when($categoryId, fn ($q) => $q->where('s.category_id', $categoryId))
            ->orderByDesc('s.created_at')
            ->limit($limit)
            ->get(['s.id', 'st.slug', 'st.title'])
            ->map(fn ($row) => (array) $row)
            ->toArray();
    }
}
