<?php

declare(strict_types=1);

namespace Studiobarg\Portfolio\Infrastructure\Repositories;

use Illuminate\Support\Facades\Cache;
use Studiobarg\Portfolio\Application\Services\FrontPortfolioRepositoryInterface;
use Studiobarg\Portfolio\Infrastructure\Models\PortfolioModel;

class EloquentFrontPortfolioRepository implements FrontPortfolioRepositoryInterface
{
    private const CACHE_TTL = 3600;
    private const CACHE_PREFIX = 'portfolio';

    /**
     * Paginate active portfolios — locale-aware via translations.
     */
    public function paginateActive(int $page, int $perPage): object
    {
        $locale   = app()->getLocale();
        $cacheKey = self::CACHE_PREFIX . '.active.list.' . $locale . '.page.' . $page;

        return Cache::remember($cacheKey, self::CACHE_TTL, function () use ($page, $perPage) {
            return PortfolioModel::query()
                ->where('status', true)
                ->with(PortfolioModel::withServiceRelations(['translations', 'media', 'category.translations', 'slugs'], 'services.translations'))
                ->latest('created_at')
                ->paginate($perPage, ['*'], 'page', $page);
        });
    }

    /**
     * Find portfolio by slug (resolves model_id via centralized SlugRepository).
     */
    public function findBySlug(string $slug): ?object
    {
        $locale   = app()->getLocale();
        $cacheKey = self::CACHE_PREFIX . '.detail.' . $locale . '.' . $slug;

        return Cache::remember($cacheKey, self::CACHE_TTL, function () use ($slug, $locale) {
            $slugRepo = app()->bound(\Studiobarg\Slug\Domain\Repositories\SlugRepositoryInterface::class)
                ? app(\Studiobarg\Slug\Domain\Repositories\SlugRepositoryInterface::class)
                : null;

            $portfolioId = null;
            if ($slugRepo) {
                $slugEntity = $slugRepo->findBySlug($slug, $locale);
                if (!$slugEntity) {
                    $supportedLocales = config('locale.supported', ['fa', 'en']);
                    foreach ($supportedLocales as $loc) {
                        if ($loc !== $locale && ($slugEntity = $slugRepo->findBySlug($slug, $loc))) {
                            break;
                        }
                    }
                }

                if ($slugEntity && $slugEntity->getModelType() === 'portfolio') {
                    $portfolioId = $slugEntity->getModelId();
                }
            }

            if (!$portfolioId) {
                return null;
            }

            return PortfolioModel::query()
                ->where('status', true)
                ->where('id', $portfolioId)
                ->with(PortfolioModel::withServiceRelations([
                    'translations',
                    'category.translations',
                    'sections' => fn ($q) => $q->where('status', 1)->orderBy('order'),
                    'sections.translations',
                    'sections.media',
                    'slugs',
                    'media',
                ], 'services.translations'))
                ->first();
        });
    }

    /**
     * Get related portfolios based on shared services.
     */
    public function getRelated(string $portfolioId, int $limit): array
    {
        if (!PortfolioModel::serviceLinksEnabled()) {
            return [];
        }
        $locale   = app()->getLocale();
        $cacheKey = self::CACHE_PREFIX . '.related.' . $locale . '.' . $portfolioId;

        return Cache::remember($cacheKey, self::CACHE_TTL, function () use ($portfolioId, $limit) {
            // Load service IDs via Eloquent relationship (respects model-defined pivot table)
            $portfolio = PortfolioModel::with('services:id')->find($portfolioId);

            if (!$portfolio || $portfolio->services->isEmpty()) {
                return [];
            }

            $serviceIds = $portfolio->services->pluck('id')->toArray();

            return PortfolioModel::query()
                ->where('status', true)
                ->where('id', '!=', $portfolioId)
                ->whereHas('services', fn ($q) => $q->whereIn('portfolio_service.service_id', $serviceIds))
                ->with(PortfolioModel::withServiceRelations(['translations', 'media', 'category.translations', 'slugs'], 'services.translations'))
                ->limit($limit)
                ->latest('created_at')
                ->get()
                ->all();
        });
    }

    /**
     * Paginate trashed portfolios for admin trash management.
     */
    public function paginateTrashed(int $page, int $perPage): object
    {
        return PortfolioModel::query()
            ->onlyTrashed()
            ->with(['translations'])
            ->latest('deleted_at')
            ->paginate($perPage, ['*'], 'page', $page);
    }

    /**
     * Paginate all portfolios for admin list — translation-aware search.
     */
    public function paginateAll(int $page, int $perPage, ?string $search, ?string $serviceId): object
    {
        $query = PortfolioModel::query()
            ->with(['translations', 'media']);

        if ($search !== null && $search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'LIKE', '%' . $search . '%')
                  ->orWhereHas('translations', fn ($tq) => $tq->where('title', 'LIKE', '%' . $search . '%'));
            });
        }

        if ($serviceId !== null && PortfolioModel::serviceLinksEnabled()) {
            $query->whereHas('services', fn ($q) => $q->where('service_id', $serviceId));
        }

        return $query
            ->latest('created_at')
            ->paginate($perPage, ['*'], 'page', $page);
    }
}
