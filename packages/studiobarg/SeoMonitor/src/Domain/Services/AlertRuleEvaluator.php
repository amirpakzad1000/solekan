<?php

declare(strict_types=1);

namespace Studiobarg\SeoMonitor\Domain\Services;

use Studiobarg\SeoMonitor\Application\DTOs\SeoHealthSnapshot;
use Studiobarg\SeoMonitor\Domain\Entities\Alert;
use Studiobarg\SeoMonitor\Domain\ValueObjects\AlertSeverity;
use Studiobarg\SeoMonitor\Domain\ValueObjects\AlertType;

final class AlertRuleEvaluator
{
    public function __construct(
        private readonly float $canonicalDriftThreshold = 30.0
    ) {
    }

    /**
     * @return array<Alert>
     */
    public function evaluate(SeoHealthSnapshot $snapshot): array
    {
        $alerts = [];

        // Rule 1: Sitemap Integrity Leak
        $thinTotal = $snapshot->sitemapIntegrity->thinUrlsInSitemap;
        if ($thinTotal > 0) {
            $leakMetadata = [];
            foreach ($snapshot->sitemapIntegrity->contexts as $context => $stats) {
                $leakMetadata[$context] = (int) ($stats['thin'] ?? 0);
            }

            $alerts[] = Alert::create(
                id: $this->generateAlertId(AlertType::SITEMAP_INTEGRITY_LEAK),
                type: AlertType::SITEMAP_INTEGRITY_LEAK,
                severity: AlertSeverity::CRITICAL,
                message: sprintf('Found %d noindex pages leaking into the sitemap.', $thinTotal),
                metadata: $leakMetadata !== [] ? $leakMetadata : ['thin_total' => $thinTotal]
            );
        }

        // Rule 2: Invalid JSON-LD Structure
        if ($snapshot->jsonLdHealth->invalidJsonLd > 0) {
            $alerts[] = Alert::create(
                id: $this->generateAlertId(AlertType::INVALID_JSONLD),
                type: AlertType::INVALID_JSONLD,
                severity: AlertSeverity::HIGH,
                message: sprintf(
                    'Found %d pages with invalid JSON-LD structure.',
                    $snapshot->jsonLdHealth->invalidJsonLd
                ),
                metadata: [
                    'count' => $snapshot->jsonLdHealth->invalidJsonLd,
                    'issues' => $snapshot->jsonLdHealth->issueDetails,
                ]
            );
        }

        // Rule 3: Canonical Drift Spike
        if ($snapshot->canonicalDrift->fallbackPercentage > $this->canonicalDriftThreshold) {
            $alerts[] = Alert::create(
                id: $this->generateAlertId(AlertType::CANONICAL_DRIFT_SPIKE),
                type: AlertType::CANONICAL_DRIFT_SPIKE,
                severity: AlertSeverity::MEDIUM,
                message: sprintf(
                    'Canonical drift at %.2f%% (threshold: %.2f%%). %d pages using fallback canonicals.',
                    $snapshot->canonicalDrift->fallbackPercentage,
                    $this->canonicalDriftThreshold,
                    $snapshot->canonicalDrift->fallbackCanonicalCount
                ),
                metadata: [
                    'percentage' => $snapshot->canonicalDrift->fallbackPercentage,
                    'threshold' => $this->canonicalDriftThreshold,
                    'fallback_count' => $snapshot->canonicalDrift->fallbackCanonicalCount,
                    'top_pages' => $snapshot->canonicalDrift->topFallbackPages,
                ]
            );
        }

        // Rule 4: Internal Links Missing
        if ($snapshot->internalLinksHealth->pagesWithoutParents > 10 ||
            $snapshot->internalLinksHealth->pagesWithoutSiblings > 10) {
            $severity = ($snapshot->internalLinksHealth->pagesWithoutParents > 50)
                ? AlertSeverity::MEDIUM
                : AlertSeverity::LOW;

            $alerts[] = Alert::create(
                id: $this->generateAlertId(AlertType::INTERNAL_LINKS_MISSING),
                type: AlertType::INTERNAL_LINKS_MISSING,
                severity: $severity,
                message: sprintf(
                    'Internal links health: %d pages without parents, %d without siblings.',
                    $snapshot->internalLinksHealth->pagesWithoutParents,
                    $snapshot->internalLinksHealth->pagesWithoutSiblings
                ),
                metadata: [
                    'without_parents' => $snapshot->internalLinksHealth->pagesWithoutParents,
                    'without_siblings' => $snapshot->internalLinksHealth->pagesWithoutSiblings,
                    'broken_links' => $snapshot->internalLinksHealth->brokenLinkCandidates,
                ]
            );
        }

        return $alerts;
    }

    private function generateAlertId(AlertType $type): string
    {
        return uniqid($type->value . '_', true);
    }
}
