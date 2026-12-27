<?php

declare(strict_types=1);

namespace Studiobarg\Portfolio\Application\Commands;

use Studiobarg\Common\Application\Bus\CommandInterface;

final class DeleteSectionCommand implements CommandInterface
{
    public function __construct(
        public readonly string $portfolioId,
        public readonly string $sectionId,
    ) {}
}
