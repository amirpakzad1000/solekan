<?php

declare(strict_types=1);

namespace Studiobarg\User\Infrastructure\Services;

use Illuminate\Contracts\Events\Dispatcher;
use Studiobarg\User\Application\Contracts\EventDispatcherInterface;

final class LaravelEventDispatcher implements EventDispatcherInterface
{
    public function __construct(
        private readonly Dispatcher $dispatcher
    ) {
    }

    public function dispatch(object $event): void
    {
        $this->dispatcher->dispatch($event);
    }
}
