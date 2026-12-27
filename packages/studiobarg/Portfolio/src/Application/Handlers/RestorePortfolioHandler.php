<?php

declare(strict_types=1);

namespace Studiobarg\Portfolio\Application\Handlers;

use Studiobarg\Common\Application\Bus\CommandHandlerInterface;
use Studiobarg\Common\Application\Bus\CommandInterface;
use Studiobarg\Portfolio\Application\Commands\RestorePortfolioCommand;
use Studiobarg\Portfolio\Application\IntegrationEvents\PortfolioRestoredIntegrationEvent;
use Studiobarg\Portfolio\Application\Services\EventDispatcherInterface;
use Studiobarg\Portfolio\Domain\Exceptions\PortfolioNotFoundException;
use Studiobarg\Portfolio\Domain\Interfaces\PortfolioRepositoryInterface;
use Studiobarg\Portfolio\Domain\Services\LoggerInterface;
use Eventing\Contracts\EventBusInterface;

final class RestorePortfolioHandler implements CommandHandlerInterface
{
    public function __construct(
        private readonly PortfolioRepositoryInterface $repository,
        private readonly EventDispatcherInterface $eventDispatcher,
        private readonly EventBusInterface $eventBus,
        private readonly LoggerInterface $logger,
    ) {}

    public function handle(CommandInterface $command): mixed
    {
        /** @var RestorePortfolioCommand $command */
        $portfolio = $this->repository->findById($command->portfolioId);

        if ($portfolio === null) {
            throw new PortfolioNotFoundException($command->portfolioId);
        }

        $slug = $portfolio->getSlug()?->getValue() ?? '';
        $status = $portfolio->getStatus()->getValue();

        // Record domain event on the aggregate
        $portfolio->restore();

        // Persist the restore
        $this->repository->restore($command->portfolioId);

        // Dispatch domain events
        foreach ($portfolio->getRecordedEvents() as $event) {
            $this->eventDispatcher->dispatch($event);
        }
        $portfolio->clearRecordedEvents();

        // Publish integration event for cross-module communication
        try {
            $this->eventBus->publish(
                new PortfolioRestoredIntegrationEvent(
                    portfolioId: $command->portfolioId,
                    slug: $slug,
                    status: $status,
                    translations: [],
                )
            );
        } catch (\Throwable $e) {
            $this->logger->error('Failed to publish PortfolioRestoredIntegrationEvent', [
                'portfolioId' => $command->portfolioId,
                'slug' => $slug,
                'error' => $e->getMessage(),
            ]);
        }

        return true;
    }
}
