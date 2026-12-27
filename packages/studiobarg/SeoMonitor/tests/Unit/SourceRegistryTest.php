<?php

declare(strict_types=1);

namespace Studiobarg\SeoMonitor\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Studiobarg\SeoMonitor\Application\DTOs\AuditableContentSource;
use Studiobarg\SeoMonitor\Application\DTOs\AuditableSeoRecord;
use Studiobarg\SeoMonitor\Application\Services\IndexHealthService;
use Studiobarg\SeoMonitor\Application\Services\JsonLdHealthService;
use Studiobarg\SeoMonitor\Domain\Ports\SeoMonitorSeoPortInterface;
use Studiobarg\SeoMonitor\Domain\Services\JsonLdValidator;
use Studiobarg\SeoMonitor\Infrastructure\Adapters\InMemorySeoMonitorSourceRegistry;

final class SourceRegistryTest extends TestCase
{
    public function test_audits_dynamically_registered_content_sources(): void
    {
        $registry = new InMemorySeoMonitorSourceRegistry();
        $registry->register(new AuditableContentSource('product', 'Products', validateServiceOffers: true));
        $registry->register(new AuditableContentSource('landing', 'Landing Pages', validateServiceOffers: false));

        $seoPort = $this->createMock(SeoMonitorSeoPortInterface::class);
        $seoPort->method('findForAudit')->willReturnCallback(static fn (string $context): array => match ($context) {
            'product' => [
                new AuditableSeoRecord('prod-1', 'product', null, true, true, ['@type' => 'Product']),
            ],
            'landing' => [
                new AuditableSeoRecord('lp-1', 'landing', null, true, true, ['@type' => 'WebPage']),
                new AuditableSeoRecord('lp-2', 'landing', null, false, false, null),
            ],
            default => [],
        });

        $indexHealth = (new IndexHealthService($seoPort, $registry))->compute();
        $this->assertSame(2, $indexHealth->totalIndexable);
        $this->assertSame(1, $indexHealth->totalNoindex);
        $this->assertSame(1, $indexHealth->contexts['product']['indexable']);
        $this->assertSame(1, $indexHealth->contexts['landing']['indexable']);
        $this->assertSame(1, $indexHealth->contexts['landing']['noindex']);

        $jsonLdHealth = (new JsonLdHealthService($seoPort, $registry, new JsonLdValidator()))->compute();
        $this->assertSame(3, $jsonLdHealth->totalChecked);
        $this->assertSame(1, $jsonLdHealth->incorrectAvailability);
        $this->assertSame(1, $jsonLdHealth->missingJsonLd);
    }
}
