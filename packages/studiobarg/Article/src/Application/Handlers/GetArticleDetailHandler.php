<?php

declare(strict_types=1);

namespace Studiobarg\Article\Application\Handlers;

use Studiobarg\Article\Application\DTO\ArticleDetailDTO;
use Studiobarg\Article\Application\Queries\GetArticleDetailQuery;
use Studiobarg\Article\Application\Services\ArticleApplicationService;

final class GetArticleDetailHandler
{
    public function __construct(
        private ArticleApplicationService $applicationService
    ) {
    }

    public function handle(GetArticleDetailQuery $query): ?ArticleDetailDTO
    {
        if ($query->bySlug) {
            return $this->applicationService->getArticleBySlug(
                (string) $query->identifier,
                $query->publishedOnly
            );
        }

        return $this->applicationService->getArticleById((string) $query->identifier);
    }
}

