<?php

declare(strict_types=1);

namespace Studiobarg\Form\Infrastructure\Adapters;

use Eventing\Contracts\EventBusInterface;
use Illuminate\Contracts\Events\Dispatcher;
use Studiobarg\Form\Application\IntegrationEvents\FormCreatedIntegration;
use Studiobarg\Form\Application\IntegrationEvents\FormSubmittedIntegration;
use Studiobarg\Form\Application\IntegrationEvents\FormUpdatedIntegration;
use Studiobarg\Form\Domain\Events\FormCreated;
use Studiobarg\Form\Domain\Events\FormSubmitted;
use Studiobarg\Form\Domain\Events\FormUpdated;
use Studiobarg\Form\Domain\Ports\FormEventPublisherInterface;

final readonly class EventingFormEventPublisher implements FormEventPublisherInterface
{
    public function __construct(
        private EventBusInterface $eventBus,
        private Dispatcher $dispatcher,
    ) {
    }

    public function publish(object $event): void
    {
        // Keep in-process Laravel listeners (e.g. cache invalidation, queued notifications) working.
        $this->dispatcher->dispatch($event);

        $integrationEvent = match (true) {
            $event instanceof FormCreated => new FormCreatedIntegration($event->formId, $event->formSlug, $event->name),
            $event instanceof FormUpdated => new FormUpdatedIntegration($event->formId, $event->formSlug),
            $event instanceof FormSubmitted => new FormSubmittedIntegration($event->submissionId, $event->formId),
            default => null,
        };

        if ($integrationEvent !== null) {
            $this->eventBus->publish($integrationEvent);
        }
    }
}
