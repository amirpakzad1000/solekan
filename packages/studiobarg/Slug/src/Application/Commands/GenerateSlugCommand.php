<?php
// Modules/Slug/Application/Commands/GenerateSlugCommand.php

declare(strict_types=1);

namespace Studiobarg\Slug\Application\Commands;

use Studiobarg\Slug\Application\DTOs\SlugDTO;

final readonly class GenerateSlugCommand
{
    public function __construct(
        public readonly SlugDTO $dto,
    ) {}
}
