<?php

declare(strict_types=1);

namespace Studiobarg\SeoMonitor\Domain\Ports;

use Studiobarg\SeoMonitor\Application\DTOs\AuditableSeoRecord;

interface SeoMonitorSeoPortInterface
{
    /**
     * @return array<AuditableSeoRecord>
     */
    public function findForAudit(string $context, int $sampleSize = -1): array;
}
