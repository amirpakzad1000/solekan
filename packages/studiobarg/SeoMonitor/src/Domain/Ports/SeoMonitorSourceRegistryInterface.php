<?php

declare(strict_types=1);

namespace Studiobarg\SeoMonitor\Domain\Ports;

use Studiobarg\SeoMonitor\Application\DTOs\AuditableContentSource;

interface SeoMonitorSourceRegistryInterface
{
    public function register(AuditableContentSource $source): void;

    /**
     * @return array<string, AuditableContentSource>
     */
    public function all(): array;

    public function get(string $context): ?AuditableContentSource;
}
