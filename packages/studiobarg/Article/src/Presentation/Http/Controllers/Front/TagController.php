<?php

declare(strict_types=1);

namespace Studiobarg\Article\Presentation\Http\Controllers\Front;

use Studiobarg\Article\Domain\Contracts\ArticleCategoryQueryInterface;
use Studiobarg\Article\Presentation\Http\Controllers\BaseController;
use Illuminate\Http\Request;
use Studiobarg\Article\Presentation\Http\Support\ArticleListFilters;
use Illuminate\View\View;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Route;
use Studiobarg\Article\Application\DTO\ArticleDTO;
use Studiobarg\Article\Application\Services\ArticleApplicationService;
use Studiobarg\Article\Domain\Entities\Article;
use Studiobarg\Article\Infrastructure\Models\ArticleModel;
use Studiobarg\Article\Presentation\Adapters\PaginatorAdapter;
use Studiobarg\Article\Presentation\ViewModels\FrontArticleViewModel;
use Studiobarg\Article\Presentation\Support\ArticlePageSeo;

class TagController extends BaseController
{
    public function __construct(
        private ArticleApplicationService $applicationService,
        private ?ArticleCategoryQueryInterface $categoryQuery = null,
        private ?\Studiobarg\Article\Domain\Contracts\ArticleTagProviderInterface $tagProvider = null,
    ) {
    }

    private function getTagProvider(): \Studiobarg\Article\Domain\Contracts\ArticleTagProviderInterface
    {
        return $this->tagProvider ?? app(\Studiobarg\Article\Domain\Contracts\ArticleTagProviderInterface::class);
    }

    public function show(mixed $localeOrRequest = null, mixed $tag = null, ?Request $request = null): View
    {
        if ($localeOrRequest instanceof Request) {
            $request = $localeOrRequest;
            $locale = (string) ($request->route('locale') ?? app()->getLocale() ?: config('locale.default', 'fa'));
        } elseif (is_string($localeOrRequest) && in_array($localeOrRequest, (array) config('locale.supported', ['fa', 'en']), true)) {
            $locale = $localeOrRequest;
            $request = $request ?? request();
        } else {
            if ($tag === null) {
                $tag = $localeOrRequest;
            }
            $request = $request ?? request();
            $locale = (string) ($request->route('locale') ?? app()->getLocale() ?: config('locale.default', 'fa'));
        }

        if (!is_object($tag)) {
            $tag = $this->getTagProvider()->resolveRouteBinding($tag, $locale);
            if ($tag === null) {
                abort(404, 'Tag not found');
            }
        }

        // EN strict: do not show tag page when no EN translation
        if ($locale === 'en') {
            $enTitle = method_exists($tag, 'getTitleForLocale') ? $tag->getTitleForLocale('en') : ($tag->name ?? null);
            if ($enTitle === null || $enTitle === '') {
                abort(404, 'Tag not available in this language');
            }
        }

        $perPage = ArticleListFilters::perPage($request);
        $slugValue = (string) (method_exists($tag, 'getSlugForLocale') ? ($tag->getSlugForLocale($locale) ?? $tag->slug ?? '') : ($tag->slug ?? ''));
        $result = $this->applicationService->getArticlesByTagSlug($slugValue, $perPage);
        $articles = PaginatorAdapter::toLaravelPaginator($result);

        $items = $articles->items();
        $articleIds = array_map(function ($item) {
            if ($item instanceof Article) {
                return (string) $item->getId();
            }
            if ($item instanceof ArticleDTO) {
                return (string) $item->id;
            }
            return (string) (is_object($item) ? ($item->id ?? '') : $item);
        }, $items);

        $models = !empty($articleIds)
            ? ArticleModel::with(['media', 'category', 'author', 'translations'])
                ->whereIn('id', $articleIds)
                ->get()
                ->keyBy('id')
            : collect();

        $articles->setCollection(
            Collection::make($items)->map(function ($item) use ($models, $locale) {
                $id = $item instanceof Article
                    ? (string) $item->getId()
                    : ($item instanceof ArticleDTO ? (string) $item->id : (string) (is_object($item) ? ($item->id ?? '') : $item));

                /** @var ArticleModel|null $model */
                $model = $models->get($id);

                if ($model !== null) {
                    $dto = ArticleDTO::fromModel($model, $locale);
                    return FrontArticleViewModel::fromDto($dto, $model, renderBody: false);
                }

                if ($item instanceof ArticleDTO) {
                    return FrontArticleViewModel::fromDto($item, renderBody: false);
                }

                if ($item instanceof Article) {
                    $dto = ArticleDTO::fromEntity($item, locale: $locale);
                    return FrontArticleViewModel::fromDto($dto, renderBody: false);
                }

                return $item;
            })->values()
        );

        $categories = $this->getCategories();
        $popularArticles = $this->mapToViewModels($this->applicationService->getPopularArticles(5), $locale);
        $recentArticles = $this->mapToViewModels($this->applicationService->getLatestArticles(5), $locale);

        $tagTitle = $tag->getTitleForLocale($locale) ?? $tag->name ?? '';
        $tagSlug = $tag->getSlugForLocale($locale) ?? $tag->slug;
        $canonicalRoute = Route::has('articles.tag.show') ? 'articles.tag.show' : (Route::has('front.tag.show') ? 'front.tag.show' : null);
        $pageSeo = app(ArticlePageSeo::class)->listing('tag', $locale, $articles, $canonicalRoute ?? 'articles.tag.show',
            ['tag' => $tagSlug ?: $slugValue] + ($perPage !== 12 ? ['per_page' => $perPage] : []), (string) $tagTitle);
        $seoViewData = ['pageSeo' => $pageSeo] + $pageSeo->toViewArray();

        return view('article::front.article.tag', array_merge(
            [
                'tag' => $tag,
                'articles' => $articles,
                'categories' => $categories,
                'popularArticles' => $popularArticles,
                'recentArticles' => $recentArticles,
            ],
            $seoViewData
        ));
    }

    private function getCategories(): \Illuminate\Support\Collection
    {
        $query = $this->categoryQuery ?? app(ArticleCategoryQueryInterface::class);
        $categories = $query->getCategoriesWithArticleCount();
        return $categories instanceof \Illuminate\Support\Collection ? $categories : collect($categories);
    }

    /** @param iterable<int, Article|ArticleDTO> $articles */
    private function mapToViewModels(iterable $articles, string $locale): array
    {
        $items = is_array($articles) ? $articles : iterator_to_array($articles);
        if (empty($items)) {
            return [];
        }

        $ids = [];
        foreach ($items as $item) {
            if ($item instanceof Article) {
                $ids[] = (string) $item->getId();
            } elseif ($item instanceof ArticleDTO) {
                $ids[] = (string) $item->id;
            } elseif (is_object($item) && isset($item->id)) {
                $ids[] = (string) $item->id;
            }
        }

        $models = !empty($ids)
            ? ArticleModel::with(['media', 'category', 'author', 'translations'])
                ->whereIn('id', $ids)
                ->get()
                ->keyBy('id')
            : collect();

        $out = [];
        foreach ($items as $item) {
            $id = $item instanceof Article
                ? (string) $item->getId()
                : ($item instanceof ArticleDTO ? (string) $item->id : (string) (is_object($item) ? ($item->id ?? '') : $item));
            $model = $models->get($id);
            if ($model) {
                $dto = ArticleDTO::fromModel($model, $locale);
                $out[] = FrontArticleViewModel::fromDto($dto, $model, renderBody: false);
            } elseif ($item instanceof ArticleDTO) {
                $out[] = FrontArticleViewModel::fromDto($item, renderBody: false);
            } elseif ($item instanceof Article) {
                $out[] = FrontArticleViewModel::fromDto(ArticleDTO::fromEntity($item, locale: $locale), renderBody: false);
            }
        }
        return $out;
    }
}
