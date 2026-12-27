<?php

declare(strict_types=1);

namespace Studiobarg\Portfolio\Infrastructure\Adapters;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Route;
use Studiobarg\Portfolio\Infrastructure\Models\PortfolioModel;
use Studiobarg\Service\Application\Contracts\RelatedPortfolioCardsQueryInterface;

/** Read the existing portfolio_service relation; never copy portfolio content into Service. */
final class ServiceRelatedPortfolioCardsQuery implements RelatedPortfolioCardsQueryInterface
{
    public function forService(string $serviceId, string $locale, int $limit = 3): array
    {
        if (!Route::has('front.portfolios.show')) {
            return [];
        }

        return $this->publicForService($serviceId, $locale)
            ->with(['translations' => $this->localizedTitle($locale), 'slugs' => $this->localizedSlug($locale), 'media'])
            ->orderByDesc('created_at')->orderBy('id')
            ->limit(max(1, min(9, $limit)))
            ->get()
            ->map(function (PortfolioModel $portfolio) use ($locale): ?array {
                $title = trim((string) $portfolio->translations->first()?->title);
                // The existing model generates the same URL as the public Portfolio route.
                // Because the slug relation is eager-loaded only for the active locale,
                // its historical cross-locale fallback cannot leak another language.
                $url = $portfolio->url($locale);
                if ($title === '' || !$url) {
                    return null;
                }

                return [
                    'id' => (string) $portfolio->id,
                    'title' => $title,
                    'url' => $url,
                    'image' => $portfolio->featured_image_webp_url ?: $portfolio->featured_image_url ?: null,
                ];
            })
            ->filter()->values()->all();
    }


    public function countForService(string $serviceId, string $locale): ?int
    {
        return Route::has('front.portfolios.show')
            ? $this->publicForService($serviceId, $locale)->count()
            : null;
    }

    private function publicForService(string $serviceId, string $locale): Builder
    {
        $translation = $this->localizedTitle($locale);
        $slug = $this->localizedSlug($locale);

        return PortfolioModel::query()
            ->where('status', true)
            ->whereExists(function ($query) use ($serviceId) {
                $query->selectRaw('1')->from('portfolio_service')
                    ->whereColumn('portfolio_service.portfolio_id', 'portfolios.id')
                    ->where('portfolio_service.service_id', $serviceId);
            })
            ->whereHas('translations', $translation)
            ->whereHas('slugs', $slug);
    }

    private function localizedTitle(string $locale): \Closure
    {
        return static fn ($query) => $query->where('locale', $locale)
            ->whereNotNull('title')->whereRaw("TRIM(title) <> ''");
    }

    private function localizedSlug(string $locale): \Closure
    {
        return static fn ($query) => $query->where('locale', $locale)
            ->where('status', 'active')->whereNotNull('slug')->whereRaw("TRIM(slug) <> ''");
    }
}
