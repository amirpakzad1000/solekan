<?php

declare(strict_types=1);

namespace Studiobarg\SeoMonitor\Infrastructure\Adapters;

use Studiobarg\SeoMonitor\Domain\Ports\SeoMonitorSeoPortInterface;

final class NullSeoMonitorSeoAdapter implements SeoMonitorSeoPortInterface
{
    public function findForAudit(string $context, int $sampleSize = -1): array
    {
        return [];
    }
}
