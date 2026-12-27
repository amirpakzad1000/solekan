<?php

declare(strict_types=1);

namespace Studiobarg\Notification\Application\Contracts;

/**
 * TrackingBurstProtectorInterface
 *
 * Contract for mitigating enterprise email scanner bot link pre-fetching
 * and rapid burst clicks/opens.
 */
interface TrackingBurstProtectorInterface
{
    /**
     * Determines whether the given tracking hit is an automated scanner bot burst
     * or rapid duplicate request.
     *
     * @param string $eventType 'click' or 'open'
     * @param string $trackingCode The message tracking identifier
     * @param string|null $ipAddress Client IP address
     * @return bool True if burst limit is reached and DB logging should be skipped; False otherwise.
     */
    public function isBurst(string $eventType, string $trackingCode, ?string $ipAddress): bool;
}

