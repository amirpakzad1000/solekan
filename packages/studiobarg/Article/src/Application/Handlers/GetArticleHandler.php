<?php

declare(strict_types=1);

namespace Studiobarg\Article\Application\Handlers;

use Studiobarg\Article\Application\DTO\ArticleDTO;
use Studiobarg\Article\Application\Queries\GetArticleQuery;
use Studiobarg\Article\Application\Services\ArticleApplicationService;

final class GetArticleHandler
{
    public function __construct(
        private ArticleApplicationService $applicationService
    ) {
    }

    public function handle(GetArticleQuery $query): ?ArticleDTO
    {
        if ($query->bySlug) {
            $articleDetail = $this->applicationService->getArticleBySlug((string) $query->identifier);
            return $articleDetail?->article;
        }

        $articleDetail = $this->applicationService->getArticleById((int) $query->identifier);
        return $articleDetail?->article;
    }
}

