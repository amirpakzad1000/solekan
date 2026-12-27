<?php

declare(strict_types=1);

namespace Studiobarg\Portfolio\Application\Handlers;

use Studiobarg\Common\Application\Bus\CommandHandlerInterface;
use Studiobarg\Common\Application\Bus\CommandInterface;
use Studiobarg\Portfolio\Application\Commands\TogglePortfolioStatusCommand;
use Studiobarg\Portfolio\Application\IntegrationEvents\PortfolioStatusChangedIntegrationEvent;
use Studiobarg\Portfolio\Application\Services\EventDispatcherInterface;
use Studiobarg\Portfolio\Domain\Exceptions\PortfolioNotFoundException;
use Studiobarg\Portfolio\Domain\Interfaces\PortfolioRepositoryInterface;
use Studiobarg\Portfolio\Domain\Services\LoggerInterface;
use Eventing\Contracts\EventBusInterface;

final class TogglePortfolioStatusHandler implements CommandHandlerInterface
{
    public function __construct(
        private readonly PortfolioRepositoryInterface $repository,
        private readonly EventDispatcherInterface $eventDispatcher,
        private readonly EventBusInterface $eventBus,
        private readonly LoggerInterface $logger,
    ) {}

    public function handle(CommandInterface $command): mixed
    {
        /** @var TogglePortfolioStatusCommand $command */
        $portfolio = $this->repository->findById($command->portfolioId);

        if ($portfolio === null) {
            throw new PortfolioNotFoundException($command->portfolioId);
        }

        $previousStatus = $portfolio->getStatus()->getValue();
        $slug = $portfolio->getSlug()?->getValue() ?? '';

        // Toggle status and record domain event on the aggregate
        $portfolio->toggleStatus();

        // Persist the updated portfolio
        $portfolio = $this->repository->save($portfolio);

        $newStatus = $portfolio->getStatus()->getValue();

        // Dispatch domain events
        foreach ($portfolio->getRecordedEvents() as $event) {
            $this->eventDispatcher->dispatch($event);
        }
        $portfolio->clearRecordedEvents();

        // Publish integration event for cross-module communication
        try {
            $this->eventBus->publish(
                new PortfolioStatusChangedIntegrationEvent(
                    portfolioId: $command->portfolioId,
                    slug: $slug,
                    previousStatus: $previousStatus,
                    newStatus: $newStatus,
                )
            );
        } catch (\Throwable $e) {
            $this->logger->error('Failed to publish PortfolioStatusChangedIntegrationEvent', [
                'portfolioId' => $command->portfolioId,
                'slug' => $slug,
                'previousStatus' => $previousStatus,
                'newStatus' => $newStatus,
                'error' => $e->getMessage(),
            ]);
        }

        return $portfolio;
    }
}
