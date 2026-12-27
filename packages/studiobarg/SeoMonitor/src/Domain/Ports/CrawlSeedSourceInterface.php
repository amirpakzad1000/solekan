<?php

declare(strict_types=1);

namespace Studiobarg\SeoMonitor\Domain\Ports;

interface CrawlSeedSourceInterface
{
    /** @return array{roots:list<string>,expected:list<string>,inventory_at:?string,warnings:list<string>} */
    public function seeds(): array;
}
