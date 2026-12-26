<?php

declare(strict_types=1);

namespace Studiobarg\Article\Application\Handlers;

use Studiobarg\Article\Application\Commands\ForceDeleteArticleCommand;
use Studiobarg\Article\Application\Services\ArticleApplicationService;

final class ForceDeleteArticleHandler
{
    public function __construct(
        private ArticleApplicationService $applicationService
    ) {
    }

    public function handle(ForceDeleteArticleCommand $command): bool
    {
        return $this->applicationService->forceDeleteArticle($command->id);
    }
}

