<?php

declare(strict_types=1);

namespace Studiobarg\SeoMonitor\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Studiobarg\SeoMonitor\Application\DTOs\CanonicalDriftMetrics;
use Studiobarg\SeoMonitor\Application\DTOs\IndexHealthMetrics;
use Studiobarg\SeoMonitor\Application\DTOs\InternalLinksHealthMetrics;
use Studiobarg\SeoMonitor\Application\DTOs\JsonLdHealthMetrics;
use Studiobarg\SeoMonitor\Application\DTOs\SeoHealthSnapshot;
use Studiobarg\SeoMonitor\Application\DTOs\SitemapIntegrityMetrics;
use Studiobarg\SeoMonitor\Application\Services\AlertService;
use Studiobarg\SeoMonitor\Domain\Contracts\AlertRepositoryInterface;
use Studiobarg\SeoMonitor\Domain\Services\AlertRuleEvaluator;
use Studiobarg\SeoMonitor\Domain\ValueObjects\AlertSeverity;
use Studiobarg\SeoMonitor\Domain\ValueObjects\AlertType;

final class AlertServiceTest extends TestCase
{
    public function test_generates_critical_alert_for_sitemap_integrity_leak(): void
    {
        $repository = $this->createMock(AlertRepositoryInterface::class);
        $repository->expects($this->atLeastOnce())
            ->method('save')
            ->with($this->callback(function ($alert) {
                return $alert->type() === AlertType::SITEMAP_INTEGRITY_LEAK
                    && $alert->severity() === AlertSeverity::CRITICAL;
            }));

        $evaluator = new AlertRuleEvaluator(30.0);
        $service = new AlertService($repository, $evaluator);

        $snapshot = $this->createSnapshotWithSitemapLeaks(5);
        $alerts = $service->evaluateAndGenerateAlerts($snapshot);

        $this->assertNotEmpty($alerts);
        $this->assertEquals(AlertType::SITEMAP_INTEGRITY_LEAK, $alerts[0]->type());
        $this->assertEquals(AlertSeverity::CRITICAL, $alerts[0]->severity());
    }

    public function test_generates_high_alert_for_invalid_jsonld(): void
    {
        $repository = $this->createMock(AlertRepositoryInterface::class);
        $repository->expects($this->atLeastOnce())
            ->method('save');

        $evaluator = new AlertRuleEvaluator(30.0);
        $service = new AlertService($repository, $evaluator);

        $snapshot = $this->createSnapshotWithInvalidJsonLd(10);
        $alerts = $service->evaluateAndGenerateAlerts($snapshot);

        $this->assertNotEmpty($alerts);
        $invalidJsonLdAlerts = array_filter($alerts, fn($a) => $a->type() === AlertType::INVALID_JSONLD);
        $this->assertNotEmpty($invalidJsonLdAlerts);
    }

    public function test_generates_medium_alert_for_canonical_drift_above_threshold(): void
    {
        $repository = $this->createMock(AlertRepositoryInterface::class);
        $repository->expects($this->atLeastOnce())
            ->method('save');

        $evaluator = new AlertRuleEvaluator(30.0);
        $service = new AlertService($repository, $evaluator);

        $snapshot = $this->createSnapshotWithCanonicalDrift(40.0);
        $alerts = $service->evaluateAndGenerateAlerts($snapshot);

        $this->assertNotEmpty($alerts);
        $driftAlerts = array_filter($alerts, fn($a) => $a->type() === AlertType::CANONICAL_DRIFT_SPIKE);
        $this->assertNotEmpty($driftAlerts);
        $this->assertEquals(AlertSeverity::MEDIUM, array_values($driftAlerts)[0]->severity());
    }

    public function test_does_not_generate_drift_alert_below_threshold(): void
    {
        $repository = $this->createMock(AlertRepositoryInterface::class);
        $evaluator = new AlertRuleEvaluator(30.0);
        $service = new AlertService($repository, $evaluator);

        $snapshot = $this->createSnapshotWithCanonicalDrift(25.0);
        $alerts = $service->evaluateAndGenerateAlerts($snapshot);

        $driftAlerts = array_filter($alerts, fn($a) => $a->type() === AlertType::CANONICAL_DRIFT_SPIKE);
        $this->assertEmpty($driftAlerts);
    }

    public function test_generates_alert_for_missing_internal_links(): void
    {
        $repository = $this->createMock(AlertRepositoryInterface::class);
        $repository->expects($this->atLeastOnce())
            ->method('save');

        $evaluator = new AlertRuleEvaluator(30.0);
        $service = new AlertService($repository, $evaluator);

        $snapshot = $this->createSnapshotWithMissingLinks(60, 40);
        $alerts = $service->evaluateAndGenerateAlerts($snapshot);

        $this->assertNotEmpty($alerts);
        $linksAlerts = array_filter($alerts, fn($a) => $a->type() === AlertType::INTERNAL_LINKS_MISSING);
        $this->assertNotEmpty($linksAlerts);
    }

    private function createSnapshotWithSitemapLeaks(int $count): SeoHealthSnapshot
    {
        return new SeoHealthSnapshot(
            indexHealth: new IndexHealthMetrics(230, 23),
            sitemapIntegrity: new SitemapIntegrityMetrics(230, $count, [
                'catalog' => ['label' => 'Catalog', 'total' => 230, 'thin' => $count],
            ]),
            canonicalDrift: new CanonicalDriftMetrics(500, 450, 50, 10.0, []),
            jsonLdHealth: new JsonLdHealthMetrics(500, 490, 0, 10, 0, []),
            internalLinksHealth: new InternalLinksHealthMetrics(130, 5, 10, 0, []),
            scannedAt: new \DateTimeImmutable()
        );
    }

    private function createSnapshotWithInvalidJsonLd(int $count): SeoHealthSnapshot
    {
        return new SeoHealthSnapshot(
            indexHealth: new IndexHealthMetrics(230, 23),
            sitemapIntegrity: new SitemapIntegrityMetrics(230, 0),
            canonicalDrift: new CanonicalDriftMetrics(500, 450, 50, 10.0, []),
            jsonLdHealth: new JsonLdHealthMetrics(500, 490 - $count, $count, 10, 0, []),
            internalLinksHealth: new InternalLinksHealthMetrics(130, 5, 10, 0, []),
            scannedAt: new \DateTimeImmutable()
        );
    }

    private function createSnapshotWithCanonicalDrift(float $percentage): SeoHealthSnapshot
    {
        $total = 1000;
        $fallback = (int) ($total * ($percentage / 100));
        $self = $total - $fallback;

        return new SeoHealthSnapshot(
            indexHealth: new IndexHealthMetrics(230, 23),
            sitemapIntegrity: new SitemapIntegrityMetrics(230, 0),
            canonicalDrift: new CanonicalDriftMetrics($total, $self, $fallback, $percentage, []),
            jsonLdHealth: new JsonLdHealthMetrics(500, 490, 0, 10, 0, []),
            internalLinksHealth: new InternalLinksHealthMetrics(130, 5, 10, 0, []),
            scannedAt: new \DateTimeImmutable()
        );
    }

    private function createSnapshotWithMissingLinks(int $withoutParents, int $withoutSiblings): SeoHealthSnapshot
    {
        return new SeoHealthSnapshot(
            indexHealth: new IndexHealthMetrics(230, 23),
            sitemapIntegrity: new SitemapIntegrityMetrics(230, 0),
            canonicalDrift: new CanonicalDriftMetrics(500, 450, 50, 10.0, []),
            jsonLdHealth: new JsonLdHealthMetrics(500, 490, 0, 10, 0, []),
            internalLinksHealth: new InternalLinksHealthMetrics(130, $withoutParents, $withoutSiblings, 0, []),
            scannedAt: new \DateTimeImmutable()
        );
    }
}
