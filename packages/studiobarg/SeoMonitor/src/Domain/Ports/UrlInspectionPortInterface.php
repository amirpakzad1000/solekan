<?php

declare(strict_types=1);

namespace Studiobarg\SeoMonitor\Domain\Ports;

use Studiobarg\SeoMonitor\Application\DTOs\UrlInspectionResult;

interface UrlInspectionPortInterface
{
    public function inspect(string $property, string $url): UrlInspectionResult;
}
