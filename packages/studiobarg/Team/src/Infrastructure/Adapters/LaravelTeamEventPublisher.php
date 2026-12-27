<?php

declare(strict_types=1);

namespace Studiobarg\Team\Infrastructure\Adapters;

use Illuminate\Contracts\Events\Dispatcher;
use Studiobarg\Team\Domain\Ports\TeamEventPublisherInterface;

final class LaravelTeamEventPublisher implements TeamEventPublisherInterface
{
    public function __construct(
        private readonly Dispatcher $dispatcher,
    ) {}

    public function publish(object $event): void
    {
        $this->dispatcher->dispatch($event);
    }
}
