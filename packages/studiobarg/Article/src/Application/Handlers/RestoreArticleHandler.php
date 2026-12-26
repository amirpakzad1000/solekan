<?php

declare(strict_types=1);

namespace Studiobarg\Article\Application\Handlers;

use Studiobarg\Article\Application\Commands\RestoreArticleCommand;
use Studiobarg\Article\Application\Services\ArticleApplicationService;

final class RestoreArticleHandler
{
    public function __construct(
        private ArticleApplicationService $applicationService
    ) {
    }

    public function handle(RestoreArticleCommand $command): bool
    {
        return $this->applicationService->restoreArticle($command->id);
    }
}

