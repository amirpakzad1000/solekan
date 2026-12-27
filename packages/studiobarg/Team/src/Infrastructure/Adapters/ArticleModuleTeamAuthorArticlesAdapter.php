<?php

declare(strict_types=1);

namespace Studiobarg\Team\Infrastructure\Adapters;

use Carbon\Carbon;
use Illuminate\Support\Facades\Route;
use Morilog\Jalali\Jalalian;
use Studiobarg\Article\Infrastructure\Models\ArticleModel;
use Studiobarg\Team\Application\DTO\TeamAuthorArticleDTO;
use Studiobarg\Team\Domain\Ports\TeamAuthorArticlesPortInterface;

final class ArticleModuleTeamAuthorArticlesAdapter implements TeamAuthorArticlesPortInterface
{
    public function getRecentByAuthor(?string $userId, string $locale, int $limit = 3): array
    {
        if ($userId === null || trim($userId) === '' || ! class_exists(ArticleModel::class)) {
            return [];
        }

        $limit = max(1, min(10, $limit));

        $articles = ArticleModel::published()
            ->where('author_id', $userId)
            ->with(['translations', 'slugs'])
            ->orderByDesc('published_at')
            ->limit($limit)
            ->get();

        $items = [];
        foreach ($articles as $article) {
            $trans = $article->translations->firstWhere('locale', $locale)
                ?? $article->translations->first();

            if ($trans === null || trim((string) $trans->title) === '') {
                continue;
            }

            $slugRecord = $article->slugs
                ->where('locale', $locale)
                ->where('status', 'active')
                ->first();

            $rawSlug = (string) ($slugRecord?->slug ?? $trans->slug ?? $article->id);
            $routeSlug = ArticleModel::toRouteSlug($rawSlug, $locale) ?? $rawSlug;

            $url = Route::has('articles.show')
                ? route('articles.show', ['locale' => $locale, 'article' => $routeSlug])
                : '/' . $locale . '/articles/' . $routeSlug;

            $publishedAtLabel = '';
            if ($article->published_at !== null) {
                $dt = Carbon::parse($article->published_at);
                $publishedAtLabel = $locale === 'fa' && class_exists(Jalalian::class)
                    ? Jalalian::forge($dt)->format('Y/m/d')
                    : $dt->format('M d, Y');
            }

            $items[] = new TeamAuthorArticleDTO(
                id: (string) $article->id,
                title: (string) $trans->title,
                slug: $routeSlug,
                url: $url,
                publishedAtLabel: $publishedAtLabel,
            );
        }

        return $items;
    }
}
