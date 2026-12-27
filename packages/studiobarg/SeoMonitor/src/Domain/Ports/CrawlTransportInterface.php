<?php

declare(strict_types=1);

namespace Studiobarg\SeoMonitor\Domain\Ports;

use Studiobarg\SeoMonitor\Application\DTOs\CrawlResponse;

interface CrawlTransportInterface
{
    /** Validate and pin the configured origin before any HTTP request. */
    public function initialize(): void;

    /** One GET only. Redirect handling belongs to the bounded crawler. */
    public function fetch(string $url, int $timeoutMs): CrawlResponse;
}
