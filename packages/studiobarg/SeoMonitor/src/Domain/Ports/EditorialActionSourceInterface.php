<?php

declare(strict_types=1);

namespace Studiobarg\SeoMonitor\Domain\Ports;

use Studiobarg\SeoMonitor\Application\DTOs\SeoActionCandidate;

interface EditorialActionSourceInterface
{
    /** @return iterable<SeoActionCandidate> */
    public function candidates(int $sampleSize): iterable;
}
