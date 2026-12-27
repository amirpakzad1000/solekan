<?php

declare(strict_types=1);

namespace Studiobarg\Settings\Infrastructure\Adapters;

use Illuminate\Contracts\Events\Dispatcher;
use Studiobarg\Settings\Domain\Events\SettingsUpdated;
use Studiobarg\Settings\Domain\Ports\SettingsEventPublisherInterface;

final class LaravelSettingsEventPublisher implements SettingsEventPublisherInterface
{
    public function __construct(
        private readonly Dispatcher $dispatcher,
    ) {}

    public function publishUpdated(
        string $key,
        string $group,
        mixed $payload = null,
        ?string $updatedBy = null,
    ): void {
        $this->dispatcher->dispatch(new SettingsUpdated(
            key: $key,
            group: $group,
            payload: $payload,
            updatedBy: $updatedBy,
        ));
    }
}
