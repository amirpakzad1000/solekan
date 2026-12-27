<?php

declare(strict_types=1);

namespace Studiobarg\Service\Infrastructure\Queries;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Route;
use Studiobarg\Service\Infrastructure\Models\ServiceModel;

/** Public, localized read model for compact service cards outside the Service module. */
final class PublicServiceCardsQuery
{
    /** @return list<array{title:string,description:string,url:string,image:?string,icon:?string}> */
    public function forLocale(string $locale, int $limit = 5): array
    {
        if (!Route::has('services.category.show') || !Route::has('services.category.service.show')) {
            return [];
        }

        return ServiceModel::query()
            ->published()
            ->whereHas('translations', fn (Builder $query) => $query
                ->where('locale', $locale)->whereNotNull('title')->where('title', '<>', ''))
            ->whereHas('slugs', fn (Builder $query) => $query
                ->where('locale', $locale)->where('status', 'active'))
            ->with(['translations', 'category', 'slugs', 'media'])
            ->orderByDesc('is_featured')->orderBy('order')->orderBy('id')
            ->limit(max(1, min(5, $limit)))
            ->get()
            ->map(function (ServiceModel $service) use ($locale): array {
                $translation = $service->translations->firstWhere('locale', $locale);

                return [
                    'title' => (string) $translation->title,
                    'description' => trim(strip_tags((string) $translation->short_description)),
                    'url' => $service->path(),
                    'image' => $service->featured_image_webp_url ?: $service->featured_image_url
                        ?: $service->banner_webp_url ?: $service->banner_url,
                    'icon' => $service->icon_webp_url ?: $service->icon_url,
                ];
            })
            ->all();
    }
}
