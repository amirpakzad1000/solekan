<?php

declare(strict_types=1);

namespace Studiobarg\Seo\Infrastructure\Adapters;

use Illuminate\Contracts\Events\Dispatcher;
use Studiobarg\Seo\Domain\Ports\SeoEventPublisherInterface;

final readonly class LaravelSeoEventPublisher implements SeoEventPublisherInterface
{
    public function __construct(
        private Dispatcher $dispatcher,
    ) {}

    public function publish(object $event): void
    {
        $this->dispatcher->dispatch($event);
    }
}
