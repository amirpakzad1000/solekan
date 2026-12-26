<?php

declare(strict_types=1);

namespace Studiobarg\Category\Application\UseCases;

use Studiobarg\Category\Application\Commands\UpdateCategoryCommand;
use Studiobarg\Category\Application\DTOs\UpdateCategoryDTO;
use Studiobarg\Category\Application\Handlers\UpdateCategoryHandler;
use Studiobarg\Category\Domain\ValueObjects\Context;

final class UpdateCategoryUseCase
{
    public function __construct(
        private readonly UpdateCategoryHandler $handler
    ) {}

    private function mapToCommand(
        string $id,
        Context $context,
        UpdateCategoryDTO $dto
    ): UpdateCategoryCommand {
        return new UpdateCategoryCommand(
            id: $id,
            context: $context,
            parentId: $dto->parentId,
            isActive: $dto->isActive,
            translations: $dto->translations,
            hasParentId: $dto->hasParentId,
        );
    }

    public function execute(
        string $id,
        Context $context,
        UpdateCategoryDTO $dto
    ): string {
        $command = $this->mapToCommand($id, $context, $dto);

        $this->handler->handle($command);

        return $id;
    }
}
