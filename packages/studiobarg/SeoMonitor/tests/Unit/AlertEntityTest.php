<?php

declare(strict_types=1);

namespace Studiobarg\SeoMonitor\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Studiobarg\SeoMonitor\Domain\Entities\Alert;
use Studiobarg\SeoMonitor\Domain\ValueObjects\AlertSeverity;
use Studiobarg\SeoMonitor\Domain\ValueObjects\AlertType;

final class AlertEntityTest extends TestCase
{
    public function test_creates_alert_with_correct_properties(): void
    {
        $alert = Alert::create(
            id: 'test-123',
            type: AlertType::SITEMAP_INTEGRITY_LEAK,
            severity: AlertSeverity::CRITICAL,
            message: 'Test alert message',
            metadata: ['count' => 5],
            seoableType: 'Article',
            seoableId: 'article-uuid'
        );

        $this->assertEquals('test-123', $alert->id());
        $this->assertEquals(AlertType::SITEMAP_INTEGRITY_LEAK, $alert->type());
        $this->assertEquals(AlertSeverity::CRITICAL, $alert->severity());
        $this->assertEquals('Test alert message', $alert->message());
        $this->assertEquals(['count' => 5], $alert->metadata());
        $this->assertEquals('Article', $alert->seoableType());
        $this->assertEquals('article-uuid', $alert->seoableId());
        $this->assertInstanceOf(\DateTimeImmutable::class, $alert->detectedAt());
    }

    public function test_alert_severity_priority(): void
    {
        $this->assertEquals(1, AlertSeverity::CRITICAL->priority());
        $this->assertEquals(2, AlertSeverity::HIGH->priority());
        $this->assertEquals(3, AlertSeverity::MEDIUM->priority());
        $this->assertEquals(4, AlertSeverity::LOW->priority());
    }

    public function test_alert_types_are_valid(): void
    {
        $this->assertEquals('sitemap_integrity_leak', AlertType::SITEMAP_INTEGRITY_LEAK->value);
        $this->assertEquals('invalid_jsonld', AlertType::INVALID_JSONLD->value);
        $this->assertEquals('thin_content_indexed', AlertType::THIN_CONTENT_INDEXED->value);
        $this->assertEquals('canonical_drift_spike', AlertType::CANONICAL_DRIFT_SPIKE->value);
        $this->assertEquals('internal_links_missing', AlertType::INTERNAL_LINKS_MISSING->value);
    }
}
