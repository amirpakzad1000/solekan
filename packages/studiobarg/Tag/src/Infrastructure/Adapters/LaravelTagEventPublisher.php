<?php

declare(strict_types=1);

namespace Studiobarg\Tag\Infrastructure\Adapters;

use Illuminate\Contracts\Events\Dispatcher;
use Studiobarg\Tag\Domain\Events\TagCreated;
use Studiobarg\Tag\Domain\Events\TagDeleted;
use Studiobarg\Tag\Domain\Events\TagUpdated;
use Studiobarg\Tag\Domain\Ports\TagEventPublisherInterface;

final readonly class LaravelTagEventPublisher implements TagEventPublisherInterface
{
    public function __construct(
        private Dispatcher $dispatcher,
    ) {}

    public function publishCreated(string $tagId, array $translations): void
    {
        $this->dispatcher->dispatch(new TagCreated($tagId, $translations));
    }

    public function publishUpdated(string $tagId, array $translations): void
    {
        $this->dispatcher->dispatch(new TagUpdated($tagId, $translations));
    }

    public function publishDeleted(string $tagId): void
    {
        $this->dispatcher->dispatch(new TagDeleted($tagId));
    }
}
