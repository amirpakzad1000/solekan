<?php

declare(strict_types=1);

namespace Studiobarg\Form\Infrastructure\Adapters;

use Illuminate\Contracts\Events\Dispatcher;
use Studiobarg\Form\Domain\Ports\FormEventPublisherInterface;

final readonly class LaravelFormEventPublisher implements FormEventPublisherInterface
{
    public function __construct(
        private Dispatcher $dispatcher,
    ) {
    }

    public function publish(object $event): void
    {
        $this->dispatcher->dispatch($event);
    }
}
