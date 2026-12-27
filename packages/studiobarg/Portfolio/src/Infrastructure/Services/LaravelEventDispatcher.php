<?php

namespace Studiobarg\Portfolio\Infrastructure\Services;

use Illuminate\Contracts\Events\Dispatcher;
use Studiobarg\Portfolio\Application\Services\EventDispatcherInterface;

class LaravelEventDispatcher implements EventDispatcherInterface
{
    public function __construct(
        private readonly Dispatcher $dispatcher,
    ) {}

    public function dispatch(object $event): void
    {
        $this->dispatcher->dispatch($event);
    }
}
