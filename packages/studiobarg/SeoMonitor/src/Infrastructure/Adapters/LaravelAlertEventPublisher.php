<?php

declare(strict_types=1);

namespace Studiobarg\SeoMonitor\Infrastructure\Adapters;

use Illuminate\Contracts\Events\Dispatcher;
use Studiobarg\SeoMonitor\Domain\Entities\Alert;
use Studiobarg\SeoMonitor\Domain\Events\SeoAlertRaised;
use Studiobarg\SeoMonitor\Domain\Ports\SeoMonitorEventPublisherInterface;

final class LaravelAlertEventPublisher implements SeoMonitorEventPublisherInterface
{
    public function __construct(
        private readonly Dispatcher $dispatcher
    ) {
    }

    public function publishAlertCreated(Alert $alert): void
    {
        $this->dispatcher->dispatch(new SeoAlertRaised(
            alertId: $alert->id(),
            type: $alert->type()->value,
            severity: $alert->severity()->value,
            message: $alert->message(),
            metadata: $alert->metadata(),
            seoableType: $alert->seoableType(),
            seoableId: $alert->seoableId(),
            detectedAt: $alert->detectedAt(),
        ));
    }
}
