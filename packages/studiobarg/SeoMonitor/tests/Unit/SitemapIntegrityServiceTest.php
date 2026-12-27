<?php

declare(strict_types=1);

namespace Studiobarg\SeoMonitor\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Studiobarg\SeoMonitor\Application\DTOs\AuditableContentSource;
use Studiobarg\SeoMonitor\Application\DTOs\AuditableSeoRecord;
use Studiobarg\SeoMonitor\Application\Services\SitemapIntegrityService;
use Studiobarg\SeoMonitor\Domain\Ports\SeoMonitorSeoPortInterface;
use Studiobarg\SeoMonitor\Domain\Services\SitemapIntegrityAnalyzer;
use Studiobarg\SeoMonitor\Infrastructure\Adapters\InMemorySeoMonitorSourceRegistry;

final class SitemapIntegrityServiceTest extends TestCase
{
    public function test_detects_thin_pages_in_sitemap(): void
    {
        $seoPort = $this->createMock(SeoMonitorSeoPortInterface::class);
        $registry = new InMemorySeoMonitorSourceRegistry();
        $registry->register(new AuditableContentSource('listing', 'Listings', true, true));

        $record = new AuditableSeoRecord(
            slug: 'thin-listing',
            context: 'listing',
            canonical: null,
            shouldIndex: false,
            shouldIncludeInSitemap: true,
        );

        $seoPort->method('findForAudit')->with('listing', -1)->willReturn([$record]);

        $analyzer = new SitemapIntegrityAnalyzer();
        $service = new SitemapIntegrityService($seoPort, $registry, $analyzer);
        $metrics = $service->compute();

        $this->assertEquals(1, $metrics->thinUrlsInSitemap);
        $this->assertEquals(1, $metrics->totalUrls);
        $this->assertEquals(1, $metrics->contexts['listing']['thin']);
    }

    public function test_counts_valid_sitemap_urls(): void
    {
        $seoPort = $this->createMock(SeoMonitorSeoPortInterface::class);
        $registry = new InMemorySeoMonitorSourceRegistry();
        $registry->register(new AuditableContentSource('listing', 'Listings', true, true));

        $records = array_fill(
            0,
            10,
            new AuditableSeoRecord(
                slug: 'valid-listing',
                context: 'listing',
                canonical: null,
                shouldIndex: true,
                shouldIncludeInSitemap: true,
            )
        );

        $seoPort->method('findForAudit')->with('listing', -1)->willReturn($records);

        $analyzer = new SitemapIntegrityAnalyzer();
        $service = new SitemapIntegrityService($seoPort, $registry, $analyzer);
        $metrics = $service->compute();

        $this->assertEquals(10, $metrics->totalUrls);
        $this->assertEquals(0, $metrics->thinUrlsInSitemap);
        $this->assertEquals(10, $metrics->contexts['listing']['total']);
    }
}
