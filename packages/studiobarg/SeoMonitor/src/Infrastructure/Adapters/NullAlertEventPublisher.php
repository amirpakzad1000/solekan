<?php

declare(strict_types=1);

namespace Studiobarg\SeoMonitor\Infrastructure\Adapters;

use Studiobarg\SeoMonitor\Domain\Entities\Alert;
use Studiobarg\SeoMonitor\Domain\Ports\SeoMonitorEventPublisherInterface;

final class NullAlertEventPublisher implements SeoMonitorEventPublisherInterface
{
    public function publishAlertCreated(Alert $alert): void
    {
        // No-op fallback for standalone/unit execution without an event dispatcher
    }
}
