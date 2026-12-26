<?php

declare(strict_types=1);

namespace Studiobarg\Category\Application\UseCases;

use Studiobarg\Category\Application\Commands\CreateCategoryCommand;
use Studiobarg\Category\Application\DTOs\CreateCategoryDTO;
use Studiobarg\Category\Application\Handlers\CreateCategoryHandler;

final class CreateCategoryUseCase
{
    public function __construct(
        private readonly CreateCategoryHandler $handler
    ) {}

    public function execute(CreateCategoryDTO $dto): string
    {
        return $this->handler->handle(
            new CreateCategoryCommand(
                context: $dto->context,
                parentId: $dto->parentId,
                isActive: $dto->isActive,
                translations: $dto->translations,
            )
        );
    }
}
