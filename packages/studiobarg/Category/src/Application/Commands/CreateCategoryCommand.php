<?php


declare(strict_types=1);

namespace Studiobarg\Category\Application\Commands;


use Studiobarg\Category\Domain\ValueObjects\Context;

final class CreateCategoryCommand
{
    public function __construct(
        public Context $context,
        public ?string $parentId,
        public bool $isActive,
        public array $translations
    )
    {
    }
}
