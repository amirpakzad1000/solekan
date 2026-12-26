<?php

declare(strict_types=1);

namespace Studiobarg\Article\Application\Handlers;

use Studiobarg\Article\Application\Commands\ToggleArticleStatusCommand;
use Studiobarg\Article\Application\Services\ArticleApplicationService;

final class ToggleArticleStatusHandler
{
    public function __construct(
        private ArticleApplicationService $applicationService
    ) {
    }

    public function handle(ToggleArticleStatusCommand $command): bool
    {
        return $this->applicationService->toggleArticleStatus($command->id);
    }
}

