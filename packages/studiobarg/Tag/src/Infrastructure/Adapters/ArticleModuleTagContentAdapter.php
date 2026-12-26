<?php

declare(strict_types=1);

namespace Studiobarg\Tag\Infrastructure\Adapters;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\LengthAwarePaginator as ConcretePaginator;
use Illuminate\Support\Facades\Route;
use Studiobarg\Tag\Application\DTOs\TaggedContentItemDTO;
use Studiobarg\Tag\Domain\Ports\TagContentPortInterface;

final class ArticleModuleTagContentAdapter implements TagContentPortInterface
{
    public function getItemsByTagSlug(string $slug, string $locale, int $perPage = 12): LengthAwarePaginator
    {
        if (!class_exists(\Studiobarg\Article\Infrastructure\Models\ArticleModel::class)) {
            return new ConcretePaginator([], 0, $perPage, 1);
        }

        /** @var \Studiobarg\Article\Application\Services\ArticleApplicationService|null $appService */
        $appService = app()->bound(\Studiobarg\Article\Application\Services\ArticleApplicationService::class)
            ? app(\Studiobarg\Article\Application\Services\ArticleApplicationService::class)
            : null;

        if ($appService !== null) {
            $paginated = $appService->getArticlesByTagSlug($slug, $perPage);
            $items = $paginated->getItems();
            $total = $paginated->getTotal();
            $currentPage = $paginated->getCurrentPage();

            $articleIds = [];
            foreach ($items as $item) {
                if ($item instanceof \Studiobarg\Article\Domain\Entities\Article) {
                    $articleIds[] = (string) $item->getId();
                } elseif (is_object($item) && isset($item->id)) {
                    $articleIds[] = (string) $item->id;
                }
            }

            $models = !empty($articleIds)
                ? \Studiobarg\Article\Infrastructure\Models\ArticleModel::with(['media', 'category.translations', 'author', 'translations'])
                    ->whereIn('id', $articleIds)
                    ->get()
                    ->keyBy('id')
                : collect();

            $dtos = [];
            foreach ($items as $item) {
                $id = $item instanceof \Studiobarg\Article\Domain\Entities\Article
                    ? (string) $item->getId()
                    : (string) ($item->id ?? '');

                $model = $models->get($id);
                if ($model !== null) {
                    $articleDto = \Studiobarg\Article\Application\DTO\ArticleDTO::fromModel($model, $locale);
                    $viewModel = \Studiobarg\Article\Presentation\ViewModels\FrontArticleViewModel::fromDto($articleDto, $model);
                } elseif ($item instanceof \Studiobarg\Article\Domain\Entities\Article) {
                    $articleDto = \Studiobarg\Article\Application\DTO\ArticleDTO::fromEntity($item, locale: $locale);
                    $viewModel = \Studiobarg\Article\Presentation\ViewModels\FrontArticleViewModel::fromDto($articleDto);
                } elseif ($item instanceof \Studiobarg\Article\Application\DTO\ArticleDTO) {
                    $viewModel = \Studiobarg\Article\Presentation\ViewModels\FrontArticleViewModel::fromDto($item);
                } else {
                    continue;
                }

                $catUrl = !empty($viewModel->categoryRouteParam) && Route::has('articles.category')
                    ? route('articles.category', ['locale' => $locale, 'category' => $viewModel->categoryRouteParam])
                    : null;

                $publishedAtFormatted = $locale === 'fa'
                    ? $viewModel->publishedAtJalali
                    : $viewModel->publishedAtLabel;

                $dtos[] = new TaggedContentItemDTO(
                    id: $viewModel->id,
                    title: $viewModel->title,
                    url: $viewModel->url($locale),
                    thumbnailUrl: asset($viewModel->cardImagePath),
                    publishedAtFormatted: $publishedAtFormatted,
                    categoryName: $viewModel->categoryName,
                    categoryUrl: $catUrl,
                    authorName: $viewModel->authorName,
                    readingTime: $viewModel->readingTime,
                    type: 'article',
                );
            }

            return new ConcretePaginator(
                $dtos,
                $total,
                $perPage,
                $currentPage,
                ['path' => ConcretePaginator::resolveCurrentPath()]
            );
        }

        return new ConcretePaginator([], 0, $perPage, 1);
    }
}
