<?php

declare(strict_types=1);

namespace Studiobarg\Seo\Application\Commands;

use Studiobarg\Seo\Application\DTOs\UpdateSeoDto;

final readonly class UpdateSeoCommand
{
    public function __construct(
        public string $id,
        public UpdateSeoDto $dto
    ) {
    }
}

