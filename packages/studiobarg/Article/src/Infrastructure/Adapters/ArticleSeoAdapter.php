<?php

declare(strict_types=1);

namespace Studiobarg\Article\Infrastructure\Adapters;

use Illuminate\Support\Facades\Route;
use Studiobarg\Article\Domain\Contracts\ArticleSeoServiceInterface;

final class ArticleSeoAdapter implements ArticleSeoServiceInterface
{
    public function renderMeta(object $model): string
    {
        if (class_exists(\Studiobarg\Seo\Presentation\Support\SeoMetaFactory::class)) {
            try {
                return (string) \Studiobarg\Seo\Presentation\Support\SeoMetaFactory::make($model)->render();
            } catch (\Throwable) {}
        }

        return '';
    }

    public function buildHreflangUrls(string $routeName, array $routeParams = []): array
    {
        if (class_exists(\Studiobarg\Seo\Presentation\Support\HreflangForListPages::class)) {
            try {
                return \Studiobarg\Seo\Presentation\Support\HreflangForListPages::build($routeName, $routeParams);
            } catch (\Throwable) {}
        }

        $supportedLocales = (array) config('locale.supported', ['fa', 'en']);
        $urls = [];

        foreach ($supportedLocales as $loc) {
            try {
                $params = array_merge($routeParams, ['locale' => $loc]);
                if (Route::has($routeName)) {
                    $urls[$loc] = route($routeName, $params);
                }
            } catch (\Throwable) {}
        }

        return $urls;
    }
}
