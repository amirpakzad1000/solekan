<?php

declare(strict_types=1);

namespace Studiobarg\Article\Presentation\Http\ViewComposers;

use Illuminate\View\View;
use Studiobarg\Article\Application\DTO\ArticleDTO;
use Studiobarg\Article\Application\Services\ArticleApplicationService;
use Studiobarg\Article\Presentation\ViewModels\FrontArticleViewModel;
use Studiobarg\Category\Application\Queries\ContextCategoryQueryInterface;

/**
 * Provides sidebar data (popular articles, recent articles, categories) to front views.
 *
 * SRP : only assembles view-data; no query logic.
 * DIP : depends on ContextCategoryQueryInterface, never on EloquentCategory.
 * OCP : adding a new locale requires zero changes to this class.
 */
final class ArticleSidebarComposer
{
    public function __construct(
        private readonly ArticleApplicationService     $articleService,
        private readonly ContextCategoryQueryInterface $categoryQuery,
    ) {}

    public function compose(View $view): void
    {
        $locale = app()->getLocale();

        $categories = [];
        try {
            $categories = $this->categoryQuery->getByContext('Blog', $locale, 10);
        } catch (\Throwable) {
            $categories = [];
        }

        $view->with([
            'popularArticles' => $this->mapToViewModels($this->articleService->getPopularArticles(5)),
            'recentArticles'  => $this->mapToViewModels($this->articleService->getLatestArticles(5)),
            'categories'      => $categories,
        ]);
    }

    /** @return list<FrontArticleViewModel> */
    private function mapToViewModels(iterable $articles): array
    {
        $out = [];
        foreach ($articles as $article) {
            $out[] = FrontArticleViewModel::fromDto(ArticleDTO::fromEntity($article));
        }
        return $out;
    }
}
