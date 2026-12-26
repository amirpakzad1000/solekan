<?php

declare(strict_types=1);

namespace Studiobarg\Article\Application\Handlers;

use Studiobarg\Article\Application\Commands\DeleteArticleCommand;
use Studiobarg\Article\Application\Services\ArticleApplicationService;

final class DeleteArticleHandler
{
    public function __construct(
        private ArticleApplicationService $applicationService
    ) {
    }

    public function handle(DeleteArticleCommand $command): bool
    {
        return $this->applicationService->deleteArticle($command->id);
    }
}

