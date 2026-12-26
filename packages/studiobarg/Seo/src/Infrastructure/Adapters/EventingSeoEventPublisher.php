<?php

declare(strict_types=1);

namespace Studiobarg\Seo\Infrastructure\Adapters;

use Eventing\Contracts\DomainEvent;
use Eventing\Contracts\EventBusInterface;
use Illuminate\Contracts\Events\Dispatcher;
use Studiobarg\Seo\Domain\Ports\SeoEventPublisherInterface;

final readonly class EventingSeoEventPublisher implements SeoEventPublisherInterface
{
    public function __construct(
        private Dispatcher $dispatcher,
        private EventBusInterface $eventBus,
    ) {}

    public function publish(object $event): void
    {
        $this->dispatcher->dispatch($event);

        if ($event instanceof DomainEvent) {
            $this->eventBus->publish($event);
        }
    }
}
