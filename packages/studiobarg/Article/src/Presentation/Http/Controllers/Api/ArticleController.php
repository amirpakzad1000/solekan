<?php

declare(strict_types=1);

namespace Studiobarg\Article\Presentation\Http\Controllers\Api;

use Studiobarg\Article\Presentation\Http\Controllers\BaseController;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Studiobarg\Article\Application\Commands\CreateArticleCommand;
use Studiobarg\Article\Application\Handlers\GetArticleDetailHandler;
use Studiobarg\Article\Application\Handlers\ListArticlesHandler;
use Studiobarg\Article\Application\Queries\GetArticleDetailQuery;
use Studiobarg\Article\Application\Queries\ListArticlesQuery;
use Studiobarg\Article\Application\Repositories\ArticleReadModelInterface;
use Studiobarg\Article\Domain\Collections\PaginatedResult;
use Studiobarg\Article\Application\Services\ArticleApplicationService;
use Studiobarg\Article\Application\Services\EditorJsSanitizer;
use Studiobarg\Article\Application\DTO\ArticleDTO;
use Studiobarg\Article\Infrastructure\Models\ArticleModel;
use Studiobarg\Article\Infrastructure\Models\Tag;
use Studiobarg\Article\Presentation\Http\Requests\ApiStoreArticleRequest;
use Studiobarg\Article\Presentation\Http\Resources\ArticleDetailResource;
use Studiobarg\Article\Presentation\Http\Resources\ArticleListResource;
use Studiobarg\Common\Application\Bus\CommandBusInterface;

/**
 * API Controller for Article Module
 * 
 * Provides RESTful API endpoints for article management.
 * Follows DDD + CQRS principles by using Handlers.
 */
class ArticleController extends BaseController
{
    public function __construct(
        private ListArticlesHandler $listHandler,
        private GetArticleDetailHandler $getDetailHandler,
        private ArticleApplicationService $applicationService,
        private ArticleReadModelInterface $readModel,
    ) {
    }

    public function index(Request $request): JsonResponse
    {
        $perPage = (int) $request->input('per_page', 20);
        // Public API must never expose drafts or scheduled content.
        $query = ListArticlesQuery::published($perPage);

        $articles = $this->listHandler->handle($query);

        return $this->paginatedResponse($articles);
    }

    public function show(string $slug): JsonResponse
    {
        $query = GetArticleDetailQuery::bySlug($slug, publishedOnly: true);
        $articleDetail = $this->getDetailHandler->handle($query);

        if ($articleDetail === null || !ArticleModel::published()->withPublicTranslation(app()->getLocale() ?: 'fa')
            ->whereKey($articleDetail->article->id)->exists()) {
            return response()->json([
                'message' => 'Article not found',
            ], 404);
        }

        // Increment views
        $this->applicationService->incrementArticleViews($articleDetail->article->id);

        return response()->json([
            'data' => new ArticleDetailResource($articleDetail),
        ]);
    }

    public function search(Request $request): JsonResponse
    {
        $query = $request->input('q');
        $perPage = (int) $request->input('per_page', 20);

        if (empty($query)) {
            return response()->json([
                'message' => 'Search query is required',
            ], 400);
        }

        $searchQuery = ListArticlesQuery::publishedSearch((string) $query, $perPage);
        $articles = $this->listHandler->handle($searchQuery);

        return $this->paginatedResponse($articles);
    }

    public function popular(): JsonResponse
    {
        $articles = $this->readModel->getPopular(app()->getLocale() ?: 'fa', 10);

        return response()->json([
            'data' => ArticleListResource::collection($articles),
        ]);
    }

    public function latest(): JsonResponse
    {
        $articles = $this->readModel->getLatest(app()->getLocale() ?: 'fa', 10);

        return response()->json([
            'data' => ArticleListResource::collection($articles),
        ]);
    }

    public function byCategory(string $categoryId, Request $request): JsonResponse
    {
        $perPage = (int) $request->input('per_page', 20);
        $articles = $this->listHandler->handle(new ListArticlesQuery(
            categoryIds: [$categoryId],
            perPage: $perPage,
            publishedOnly: true,
        ));

        return $this->paginatedResponse($articles);
    }

    private function paginatedResponse(PaginatedResult $articles): JsonResponse
    {
        return response()->json([
            'data' => ArticleListResource::collection(collect($articles->getItems())),
            'meta' => [
                'current_page' => $articles->getCurrentPage(),
                'last_page' => $articles->getLastPage(),
                'per_page' => $articles->getPerPage(),
                'total' => $articles->getTotal(),
            ],
        ]);
    }

    public function related(ArticleModel $article): JsonResponse
    {
        $dtos = [];
        foreach ($this->applicationService->getRelatedArticles($article->id, 5) as $related) {
            $dtos[] = ArticleDTO::fromEntity($related);
        }

        return response()->json([
            'data' => ArticleListResource::collection($dtos),
        ]);
    }

    /**
     * Store a newly created article via secure automation API.
     */
    public function store(ApiStoreArticleRequest $request, CommandBusInterface $commandBus): JsonResponse
    {
        $validated = $request->validated();

        $authorId = $validated['author_id'] ?? null;
        if ($authorId === null) {
            try {
                $authorId = auth('sanctum')->check() ? auth('sanctum')->id() : (auth()->id() ?? null);
            } catch (\Throwable) {
                $authorId = auth()->id() ?? null;
            }
        }

        $sanitizer = app(EditorJsSanitizer::class);

        $bodyDelta = $validated['body_delta'] ?? null;
        if (is_string($bodyDelta)) {
            $bodyDelta = json_decode($bodyDelta, true);
        }
        if (is_array($bodyDelta) && isset($bodyDelta['blocks'])) {
            $bodyDelta = $sanitizer->sanitize($bodyDelta);
        }

        $bodyDeltaEn = $validated['body_delta_en'] ?? null;
        if (is_string($bodyDeltaEn)) {
            $bodyDeltaEn = json_decode($bodyDeltaEn, true);
        }
        if (is_array($bodyDeltaEn) && isset($bodyDeltaEn['blocks'])) {
            $bodyDeltaEn = $sanitizer->sanitize($bodyDeltaEn);
        }

        $bodyHtml = $validated['body_html'] ?? $validated['body'] ?? '';

        $command = new CreateArticleCommand(
            title: $validated['title'],
            body: $bodyHtml,
            bodyDelta: $bodyDelta,
            slug: $validated['slug'] ?? null,
            excerpt: $validated['excerpt'] ?? null,
            titleEn: $validated['title_en'] ?? null,
            slugEn: $validated['slug_en'] ?? null,
            excerptEn: $validated['excerpt_en'] ?? null,
            bodyDeltaEn: $bodyDeltaEn,
            bodyHtmlEn: $validated['body_html_en'] ?? null,
            status: $validated['status'] ?? 'draft',
            categoryId: $validated['category_id'] ?? null,
            publishedAt: $validated['published_at'] ?? null,
            scheduledAt: $validated['scheduled_at'] ?? null,
            isFeatured: (bool) ($validated['is_featured'] ?? false),
            authorId: $authorId ? (string) $authorId : null,
            tags: $validated['tags'] ?? [],
            translations: $validated['translations'] ?? null,
        );

        $created = $commandBus->dispatch($command);

        return response()->json([
            'success' => true,
            'message' => 'Article created successfully.',
            'data'    => $created,
        ], 201);
    }
}
