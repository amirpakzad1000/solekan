<?php

declare(strict_types=1);

namespace Studiobarg\SeoMonitor\Infrastructure\Adapters;

use Studiobarg\SeoMonitor\Application\Services\SeoActionException;
use Studiobarg\SeoMonitor\Domain\Ports\EditorialActionSourceInterface;

final class NullEditorialActionSource implements EditorialActionSourceInterface
{
    public function __construct(private readonly bool $unavailable = false) {}

    public function candidates(int $sampleSize): iterable
    {
        if ($this->unavailable) {
            throw new SeoActionException('The optional article review source is unavailable.');
        }
        return [];
    }
}
