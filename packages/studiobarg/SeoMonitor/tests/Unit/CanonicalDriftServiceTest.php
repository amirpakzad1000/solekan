<?php

declare(strict_types=1);

namespace Studiobarg\SeoMonitor\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Studiobarg\SeoMonitor\Application\DTOs\AuditableContentSource;
use Studiobarg\SeoMonitor\Application\DTOs\AuditableSeoRecord;
use Studiobarg\SeoMonitor\Application\Services\CanonicalDriftService;
use Studiobarg\SeoMonitor\Domain\Ports\SeoMonitorSeoPortInterface;
use Studiobarg\SeoMonitor\Domain\Ports\SeoMonitorSlugPortInterface;
use Studiobarg\SeoMonitor\Domain\Services\CanonicalDriftAnalyzer;
use Studiobarg\SeoMonitor\Infrastructure\Adapters\InMemorySeoMonitorSourceRegistry;

final class CanonicalDriftServiceTest extends TestCase
{
    public function test_computes_canonical_drift_metrics(): void
    {
        $seoPort = $this->createMock(SeoMonitorSeoPortInterface::class);
        $slugPort = $this->createMock(SeoMonitorSlugPortInterface::class);
        $registry = new InMemorySeoMonitorSourceRegistry();
        $registry->register(new AuditableContentSource('service', 'Services', true, true));

        $slugPort->method('getBaseUrl')->willReturn('https://example.com');
        $slugPort->method('normalizePath')->willReturnCallback(static fn (string $slug): string => ltrim($slug, '/'));

        $record1 = new AuditableSeoRecord(
            slug: 'service-1',
            context: 'service',
            canonical: 'https://example.com/service-1',
            shouldIndex: true,
            shouldIncludeInSitemap: true,
        );

        $record2 = new AuditableSeoRecord(
            slug: 'service-2',
            context: 'service',
            canonical: 'https://example.com/services', // Fallback
            shouldIndex: true,
            shouldIncludeInSitemap: true,
        );

        $seoPort->method('findForAudit')
            ->with('service', 500)
            ->willReturn([$record1, $record2]);

        $analyzer = new CanonicalDriftAnalyzer();
        $service = new CanonicalDriftService($seoPort, $registry, $slugPort, $analyzer, 500);

        $metrics = $service->compute();

        $this->assertSame(2, $metrics->totalSampled);
        $this->assertSame(1, $metrics->selfCanonicalCount);
        $this->assertSame(1, $metrics->fallbackCanonicalCount);
        $this->assertSame(50.0, $metrics->fallbackPercentage);
    }
}
