<?php

declare(strict_types=1);

namespace Studiobarg\Article\Application\Handlers;

use Studiobarg\Article\Application\Commands\UpdateArticleStatusCommand;
use Studiobarg\Article\Application\Services\ArticleApplicationService;

final class UpdateArticleStatusHandler
{
    public function __construct(
        private ArticleApplicationService $applicationService
    ) {
    }

    public function handle(UpdateArticleStatusCommand $command): bool
    {
        return $this->applicationService->updateArticleStatus($command->id, $command->status);
    }
}

