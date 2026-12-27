<?php

declare(strict_types=1);

namespace Studiobarg\SeoMonitor\Application\Services;

use Studiobarg\SeoMonitor\Application\DTOs\CanonicalDriftMetrics;
use Studiobarg\SeoMonitor\Domain\Ports\SeoMonitorSeoPortInterface;
use Studiobarg\SeoMonitor\Domain\Ports\SeoMonitorSlugPortInterface;
use Studiobarg\SeoMonitor\Domain\Ports\SeoMonitorSourceRegistryInterface;
use Studiobarg\SeoMonitor\Domain\Services\CanonicalDriftAnalyzer;

final class CanonicalDriftService
{
    public function __construct(
        private readonly SeoMonitorSeoPortInterface $seoPort,
        private readonly SeoMonitorSourceRegistryInterface $sourceRegistry,
        private readonly SeoMonitorSlugPortInterface $slugPort,
        private readonly CanonicalDriftAnalyzer $analyzer,
        private readonly int $sampleSize = 500
    ) {
    }

    public function compute(): CanonicalDriftMetrics
    {
        $selfCanonical = 0;
        $fallbackCanonical = 0;
        $fallbackPages = [];
        $totalSampled = 0;
        $contexts = [];
        $baseUrl = rtrim($this->slugPort->getBaseUrl(), '/');

        foreach ($this->sourceRegistry->all() as $source) {
            $records = $this->seoPort->findForAudit($source->context, $this->sampleSize);
            $ctxSampled = 0;
            $ctxSelf = 0;
            $ctxFallback = 0;

            foreach ($records as $record) {
                $totalSampled++;
                $ctxSampled++;

                if ($record->canonical === null) {
                    continue;
                }

                $normalizedSlug = $this->slugPort->normalizePath($record->slug);
                $expectedSelfCanonical = $baseUrl . '/' . $normalizedSlug;

                $selfCanonicalMatches = $record->expectedCanonical !== null
                    ? $this->analyzer->sameUrl($record->canonical, $record->expectedCanonical)
                    : $this->analyzer->isSelfCanonical($record->canonical, $expectedSelfCanonical, $normalizedSlug);
                if ($selfCanonicalMatches) {
                    $selfCanonical++;
                    $ctxSelf++;
                } else {
                    $fallbackCanonical++;
                    $ctxFallback++;
                    $fallbackPages[] = [
                        'slug' => $record->slug,
                        'context' => $source->context,
                        'canonical' => $record->canonical,
                    ];
                }
            }

            $contexts[$source->context] = [
                'label' => $source->label,
                'sampled' => $ctxSampled,
                'self' => $ctxSelf,
                'fallback' => $ctxFallback,
            ];
        }

        $fallbackPercentage = $this->analyzer->calculateFallbackPercentage($fallbackCanonical, $totalSampled);

        usort($fallbackPages, static fn (array $a, array $b): int => strcmp((string) $a['context'], (string) $b['context']));
        $topFallbackPages = array_slice($fallbackPages, 0, 20);

        return new CanonicalDriftMetrics(
            totalSampled: $totalSampled,
            selfCanonicalCount: $selfCanonical,
            fallbackCanonicalCount: $fallbackCanonical,
            fallbackPercentage: $fallbackPercentage,
            topFallbackPages: $topFallbackPages,
            contexts: $contexts,
        );
    }
}
