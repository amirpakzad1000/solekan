<?php

declare(strict_types=1);

namespace Studiobarg\SeoMonitor\Domain\Ports;

use Studiobarg\SeoMonitor\Domain\Entities\Alert;

interface SeoMonitorEventPublisherInterface
{
    public function publishAlertCreated(Alert $alert): void;
}
