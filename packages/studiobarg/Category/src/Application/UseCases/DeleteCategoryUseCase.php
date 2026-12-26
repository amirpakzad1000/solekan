<?php

declare(strict_types=1);

namespace Studiobarg\Category\Application\UseCases;

use Studiobarg\Category\Application\Commands\DeleteCategoryCommand;
use Studiobarg\Category\Application\Handlers\DeleteCategoryHandler;

final class DeleteCategoryUseCase
{
    public function __construct(
        private readonly DeleteCategoryHandler $handler
    ) {}

    public function execute(string $id): void
    {
        $this->handler->handle(
            new DeleteCategoryCommand($id)
        );
    }
}



