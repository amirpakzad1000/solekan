<?php

declare(strict_types=1);

namespace Studiobarg\Portfolio\Application\Handlers;

use Studiobarg\Common\Application\Bus\CommandHandlerInterface;
use Studiobarg\Common\Application\Bus\CommandInterface;
use Studiobarg\Portfolio\Application\Commands\DeletePortfolioCommand;
use Studiobarg\Portfolio\Application\IntegrationEvents\PortfolioDeletedIntegrationEvent;
use Studiobarg\Portfolio\Application\Services\EventDispatcherInterface;
use Studiobarg\Portfolio\Domain\Exceptions\PortfolioNotFoundException;
use Studiobarg\Portfolio\Domain\Interfaces\PortfolioRepositoryInterface;
use Studiobarg\Portfolio\Domain\Services\LoggerInterface;
use Eventing\Contracts\EventBusInterface;

final class DeletePortfolioHandler implements CommandHandlerInterface
{
    public function __construct(
        private readonly PortfolioRepositoryInterface $repository,
        private readonly EventDispatcherInterface $eventDispatcher,
        private readonly EventBusInterface $eventBus,
        private readonly LoggerInterface $logger,
    ) {}

    public function handle(CommandInterface $command): mixed
    {
        /** @var DeletePortfolioCommand $command */
        $portfolio = $this->repository->findById($command->portfolioId);

        if ($portfolio === null) {
            throw new PortfolioNotFoundException($command->portfolioId);
        }

        $slug = $portfolio->getSlug()?->getValue() ?? '';

        // Record domain event on the aggregate
        $portfolio->delete();

        // Persist the soft-delete
        $this->repository->delete($command->portfolioId);

        // Dispatch domain events
        foreach ($portfolio->getRecordedEvents() as $event) {
            $this->eventDispatcher->dispatch($event);
        }
        $portfolio->clearRecordedEvents();

        // Publish integration event for cross-module communication
        try {
            $this->eventBus->publish(
                new PortfolioDeletedIntegrationEvent(
                    portfolioId: $command->portfolioId,
                    slug: $slug,
                    forceDelete: false,
                )
            );
        } catch (\Throwable $e) {
            $this->logger->error('Failed to publish PortfolioDeletedIntegrationEvent', [
                'portfolioId' => $command->portfolioId,
                'slug' => $slug,
                'error' => $e->getMessage(),
            ]);
        }

        return true;
    }
}
