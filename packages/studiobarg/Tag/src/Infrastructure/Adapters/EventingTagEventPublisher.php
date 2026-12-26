<?php

declare(strict_types=1);

namespace Studiobarg\Tag\Infrastructure\Adapters;

use Eventing\Contracts\EventBusInterface;
use Studiobarg\Tag\Application\IntegrationEvents\TagCreatedIntegration;
use Studiobarg\Tag\Application\IntegrationEvents\TagDeletedIntegration;
use Studiobarg\Tag\Application\IntegrationEvents\TagUpdatedIntegration;
use Studiobarg\Tag\Domain\Ports\TagEventPublisherInterface;

final readonly class EventingTagEventPublisher implements TagEventPublisherInterface
{
    public function __construct(
        private EventBusInterface $eventBus,
    ) {}

    public function publishCreated(string $tagId, array $translations): void
    {
        $this->eventBus->publish(new TagCreatedIntegration($tagId, $translations));
    }

    public function publishUpdated(string $tagId, array $translations): void
    {
        $this->eventBus->publish(new TagUpdatedIntegration($tagId, $translations));
    }

    public function publishDeleted(string $tagId): void
    {
        $this->eventBus->publish(new TagDeletedIntegration($tagId));
    }
}
