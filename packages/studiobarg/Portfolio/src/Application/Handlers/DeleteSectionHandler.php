<?php

declare(strict_types=1);

namespace Studiobarg\Portfolio\Application\Handlers;

use Studiobarg\Common\Application\Bus\CommandHandlerInterface;
use Studiobarg\Common\Application\Bus\CommandInterface;
use Studiobarg\Portfolio\Application\Commands\DeleteSectionCommand;
use Studiobarg\Portfolio\Domain\Exceptions\PortfolioNotFoundException;
use Studiobarg\Portfolio\Domain\Interfaces\PortfolioRepositoryInterface;

final class DeleteSectionHandler implements CommandHandlerInterface
{
    public function __construct(
        private readonly PortfolioRepositoryInterface $repository,
    ) {}

    public function handle(CommandInterface $command): mixed
    {
        /** @var DeleteSectionCommand $command */
        $portfolio = $this->repository->findById($command->portfolioId);

        if ($portfolio === null) {
            throw new PortfolioNotFoundException($command->portfolioId);
        }

        $portfolio->removeSection($command->sectionId);

        $this->repository->save($portfolio);

        return true;
    }
}
