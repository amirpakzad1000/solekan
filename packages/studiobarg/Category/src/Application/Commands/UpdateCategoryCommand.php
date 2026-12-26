<?php

declare(strict_types=1);

namespace Studiobarg\Category\Application\Commands;

use Studiobarg\Category\Domain\ValueObjects\Context;

final class UpdateCategoryCommand
{
    /**
     * @param array<string, array<string, mixed>> $translations
     */
    public function __construct(
        public readonly string $id,
        public readonly Context $context,
        public readonly ?string $parentId,
        public readonly ?bool $isActive,
        public readonly array $translations,
        public readonly bool $hasParentId = true,
    ) {}
}
