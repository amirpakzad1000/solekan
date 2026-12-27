<?php

declare(strict_types=1);

namespace Studiobarg\SeoMonitor\Infrastructure\Adapters;

use Studiobarg\SeoMonitor\Application\DTOs\AuditableContentSource;
use Studiobarg\SeoMonitor\Domain\Ports\SeoMonitorSourceRegistryInterface;

final class InMemorySeoMonitorSourceRegistry implements SeoMonitorSourceRegistryInterface
{
    /** @var array<string, AuditableContentSource> */
    private array $sources = [];

    public function register(AuditableContentSource $source): void
    {
        $this->sources[$source->context] = $source;
    }

    public function all(): array
    {
        return $this->sources;
    }

    public function get(string $context): ?AuditableContentSource
    {
        return $this->sources[$context] ?? null;
    }
}
