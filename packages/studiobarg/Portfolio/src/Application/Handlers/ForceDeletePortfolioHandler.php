<?php

declare(strict_types=1);

namespace Studiobarg\Portfolio\Application\Handlers;

use Eventing\Contracts\EventBusInterface;
use Studiobarg\Common\Application\Bus\CommandHandlerInterface;
use Studiobarg\Common\Application\Bus\CommandInterface;
use Studiobarg\Portfolio\Application\IntegrationEvents\PortfolioDeletedIntegrationEvent;
use Studiobarg\Portfolio\Domain\Exceptions\PortfolioNotFoundException;
use Studiobarg\Portfolio\Domain\Interfaces\PortfolioRepositoryInterface;
use Studiobarg\Portfolio\Domain\Services\LoggerInterface;

final class ForceDeletePortfolioHandler implements CommandHandlerInterface
{
    public function __construct(
        private readonly PortfolioRepositoryInterface $repository,
        private readonly EventBusInterface $eventBus,
        private readonly LoggerInterface $logger,
    ) {
    }

    public function handle(CommandInterface $command): mixed
    {
        $portfolio = $this->repository->findById($command->portfolioId);

        if ($portfolio === null) {
            throw new PortfolioNotFoundException($command->portfolioId);
        }

        $slug = (string) $portfolio->getSlug();

        $this->repository->forceDelete($command->portfolioId);

        try {
            $this->eventBus->publish(new PortfolioDeletedIntegrationEvent(
                portfolioId: $command->portfolioId,
                slug: $slug,
                forceDelete: true,
            ));
        } catch (\Throwable $e) {
            $this->logger->error('Failed to publish PortfolioDeletedIntegrationEvent after force delete', [
                'portfolioId' => $command->portfolioId,
                'slug' => $slug,
                'error' => $e->getMessage(),
            ]);
        }

        return true;
    }
}
