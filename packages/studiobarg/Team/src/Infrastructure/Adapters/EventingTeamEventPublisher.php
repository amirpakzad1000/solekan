<?php

declare(strict_types=1);

namespace Studiobarg\Team\Infrastructure\Adapters;

use Eventing\Contracts\EventBusInterface;
use Illuminate\Contracts\Events\Dispatcher;
use Studiobarg\Team\Domain\Ports\TeamEventPublisherInterface;

final class EventingTeamEventPublisher implements TeamEventPublisherInterface
{
    public function __construct(
        private readonly EventBusInterface $eventBus,
        private readonly Dispatcher $dispatcher,
    ) {}

    public function publish(object $event): void
    {
        $this->dispatcher->dispatch($event);

        try {
            if ($event instanceof \Eventing\Contracts\IntegrationEvent) {
                $this->eventBus->publish($event);
            }
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
