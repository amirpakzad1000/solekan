<?php

declare(strict_types=1);

namespace Studiobarg\SeoMonitor\Application\Services;

use Studiobarg\SeoMonitor\Application\DTOs\InternalLinksHealthMetrics;
use Studiobarg\SeoMonitor\Domain\Ports\SeoMonitorSeoPortInterface;
use Studiobarg\SeoMonitor\Domain\Ports\SeoMonitorSourceRegistryInterface;
use Studiobarg\SeoMonitor\Domain\Services\InternalLinksAnalyzer;

final class InternalLinksHealthService
{
    public function __construct(
        private readonly SeoMonitorSeoPortInterface $seoPort,
        private readonly SeoMonitorSourceRegistryInterface $sourceRegistry,
        private readonly InternalLinksAnalyzer $analyzer
    ) {
    }

    public function compute(): InternalLinksHealthMetrics
    {
        $totalWithLinks = 0;
        $pagesWithoutParents = 0;
        $pagesWithoutSiblings = 0;
        $contexts = [];
        $allBrokenDetails = [];

        foreach ($this->sourceRegistry->all() as $source) {
            $metrics = $this->computeContextLinksMetrics($source->context);
            $totalWithLinks += $metrics['with_links'];

            if ($source->trackInternalLinkHierarchy) {
                $pagesWithoutParents += $metrics['without_parents'];
                $pagesWithoutSiblings += $metrics['without_siblings'];
            }

            $contexts[$source->context] = [
                'label' => $source->label,
                'with_links' => $metrics['with_links'],
                'without_parents' => $metrics['without_parents'],
                'without_siblings' => $metrics['without_siblings'],
                'broken' => count($metrics['broken']),
            ];

            if ($metrics['broken'] !== []) {
                $allBrokenDetails = array_merge($allBrokenDetails, $metrics['broken']);
            }
        }

        return new InternalLinksHealthMetrics(
            totalWithLinks: $totalWithLinks,
            pagesWithoutParents: $pagesWithoutParents,
            pagesWithoutSiblings: $pagesWithoutSiblings,
            brokenLinkCandidates: count($allBrokenDetails),
            brokenLinkDetails: array_slice($allBrokenDetails, 0, 50),
            contexts: $contexts,
        );
    }

    /**
     * @return array{with_links: int, without_parents: int, without_siblings: int, broken: array<int, array<string, mixed>>}
     */
    private function computeContextLinksMetrics(string $context): array
    {
        $records = $this->seoPort->findForAudit($context);

        $withLinks = 0;
        $withoutParents = 0;
        $withoutSiblings = 0;
        $broken = [];

        foreach ($records as $record) {
            if (! $record->shouldIndex) {
                continue;
            }

            if ($record->internalLinks === null) {
                $withoutParents++;
                $withoutSiblings++;
                continue;
            }

            $brokenInLinks = $this->analyzer->findBrokenLinks($record->internalLinks, $record->slug);
            if ($brokenInLinks !== []) {
                $broken = array_merge($broken, $brokenInLinks);
            }

            $parents = $record->internalLinks['parents'] ?? [];
            $siblings = $record->internalLinks['siblings'] ?? [];
            $related = $record->internalLinks['related'] ?? [];

            if (empty($parents)) {
                $withoutParents++;
            }
            if (empty($siblings)) {
                $withoutSiblings++;
            }
            if (! empty($parents) || ! empty($siblings) || ! empty($related)) {
                $withLinks++;
            }
        }

        return [
            'with_links' => $withLinks,
            'without_parents' => $withoutParents,
            'without_siblings' => $withoutSiblings,
            'broken' => $broken,
        ];
    }
}
