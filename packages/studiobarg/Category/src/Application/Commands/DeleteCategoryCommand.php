<?php


declare(strict_types=1);

namespace Studiobarg\Category\Application\Commands;


final class DeleteCategoryCommand
{
    public function __construct(
        public readonly string $id
    ) {}
}

