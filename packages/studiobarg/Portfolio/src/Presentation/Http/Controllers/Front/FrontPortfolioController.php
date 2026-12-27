<?php

declare(strict_types=1);

namespace Studiobarg\Portfolio\Presentation\Http\Controllers\Front;

use Illuminate\Routing\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Studiobarg\Common\Application\Bus\QueryBusInterface;
use Studiobarg\Common\Application\Contracts\RelatedContentQueryInterface;
use Studiobarg\Portfolio\Application\Queries\GetActivePortfoliosQuery;
use Studiobarg\Portfolio\Application\Queries\GetRelatedPortfoliosQuery;
use Studiobarg\Portfolio\Infrastructure\Models\PortfolioModel;

class FrontPortfolioController extends Controller
{
    public function __construct(
        private readonly QueryBusInterface $queryBus,
    ) {}

    /**
     * Display paginated active portfolios (12 per page).
     */
    public function index(Request $request): View
    {
        $page = (int) $request->input('page', 1);

        $portfolios = $this->queryBus->dispatch(
            new GetActivePortfoliosQuery(page: $page)
        );

        return view('FrontPortfolio::index', compact('portfolios'));
    }

    /**
     * Display a single portfolio by route-model binding with published sections and related portfolios.
     */
    public function show(string $locale, PortfolioModel $portfolio): View
    {
        if (!$portfolio->status) {
            abort(404);
        }

        $portfolio->loadMissing([
            'translations',
            'category.translations',
            'sections' => fn ($q) => $q->where('status', 1)->orderBy('order'),
            'sections.translations',
            'sections.media',
            'services.translations',
            'media',
            'slugs',
        ]);

        $sections = $portfolio->sections;

        // Get related portfolios — pass string ID explicitly
        $relatedPortfolios = $this->queryBus->dispatch(
            new GetRelatedPortfoliosQuery(portfolioId: (string) $portfolio->id)
        );

        $relatedArticleLinks = [];
        try {
            if (app()->bound(RelatedContentQueryInterface::class)) {
                $relatedArticleLinks = app(RelatedContentQueryInterface::class)->forPortfolio((string) $portfolio->id, $locale);
            }
        } catch (\Throwable $exception) {
            report($exception);
        }

        return view('FrontPortfolio::show', compact(
            'portfolio',
            'sections',
            'relatedPortfolios',
            'relatedArticleLinks',
        ) + ['seoEntity' => $portfolio]);
    }
}
