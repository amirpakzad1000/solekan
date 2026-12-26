<?php

namespace Studiobarg\Article\Infrastructure\Services;

use Studiobarg\Article\Application\Services\EventDispatcherInterface;
use Illuminate\Contracts\Events\Dispatcher;

class LaravelEventDispatcher implements EventDispatcherInterface
{
    public function __construct(
        private Dispatcher $laravelDispatcher
    ) {
    }

    public function dispatch(object $event): void
    {
        $this->laravelDispatcher->dispatch($event);
    }
}
