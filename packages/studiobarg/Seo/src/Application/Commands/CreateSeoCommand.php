<?php

declare(strict_types=1);

namespace Studiobarg\Seo\Application\Commands;

use Studiobarg\Seo\Application\DTOs\CreateSeoDto;

final readonly class CreateSeoCommand
{
    public function __construct(
        public CreateSeoDto $dto
    ) {
    }
}

