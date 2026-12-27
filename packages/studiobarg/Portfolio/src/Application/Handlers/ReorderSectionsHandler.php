<?php

declare(strict_types=1);

namespace Studiobarg\Portfolio\Application\Handlers;

use Studiobarg\Common\Application\Bus\CommandHandlerInterface;
use Studiobarg\Common\Application\Bus\CommandInterface;
use Studiobarg\Portfolio\Application\Commands\ReorderSectionsCommand;
use Studiobarg\Portfolio\Domain\Exceptions\PortfolioNotFoundException;
use Studiobarg\Portfolio\Domain\Interfaces\PortfolioRepositoryInterface;

final class ReorderSectionsHandler implements CommandHandlerInterface
{
    public function __construct(
        private readonly PortfolioRepositoryInterface $repository,
    ) {}

    public function handle(CommandInterface $command): mixed
    {
        /** @var ReorderSectionsCommand $command */
        $portfolio = $this->repository->findById($command->portfolioId);

        if ($portfolio === null) {
            throw new PortfolioNotFoundException($command->portfolioId);
        }

        $portfolio->reorderSections($command->orderedSectionIds);

        return $this->repository->save($portfolio);
    }
}
