<?php
// Studiobarg/Slug/Application/Commands/UpdateSlugCommand.php

declare(strict_types=1);

namespace Studiobarg\Slug\Application\Commands;

use Studiobarg\Slug\Application\DTOs\SlugDTO;

final readonly class UpdateSlugCommand
{
    public function __construct(
        public readonly SlugDTO $dto,
    ) {}
}
