<?php

declare(strict_types=1);

namespace Studiobarg\Settings\Infrastructure\Adapters;

use Eventing\Contracts\EventBusInterface;
use Illuminate\Contracts\Events\Dispatcher;
use Studiobarg\Settings\Application\IntegrationEvents\SettingUpdatedIntegration;
use Studiobarg\Settings\Domain\Events\SettingsUpdated;
use Studiobarg\Settings\Domain\Ports\SettingsEventPublisherInterface;

final class EventingSettingsEventPublisher implements SettingsEventPublisherInterface
{
    public function __construct(
        private readonly EventBusInterface $eventBus,
        private readonly Dispatcher $dispatcher,
    ) {}

    public function publishUpdated(
        string $key,
        string $group,
        mixed $payload = null,
        ?string $updatedBy = null,
    ): void {
        $integrationEvent = new SettingUpdatedIntegration(
            key: $key,
            group: $group,
            payload: $payload,
        );

        try {
            $this->eventBus->publish($integrationEvent);
        } catch (\Throwable $e) {
            report($e);
        }

        $this->dispatcher->dispatch($integrationEvent);
        $this->dispatcher->dispatch(new SettingsUpdated(
            key: $key,
            group: $group,
            payload: $payload,
            updatedBy: $updatedBy,
        ));
    }
}
