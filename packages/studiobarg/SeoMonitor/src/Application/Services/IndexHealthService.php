<?php

declare(strict_types=1);

namespace Studiobarg\SeoMonitor\Application\Services;

use Studiobarg\SeoMonitor\Application\DTOs\IndexHealthMetrics;
use Studiobarg\SeoMonitor\Domain\Ports\SeoMonitorSeoPortInterface;
use Studiobarg\SeoMonitor\Domain\Ports\SeoMonitorSourceRegistryInterface;

final class IndexHealthService
{
    public function __construct(
        private readonly SeoMonitorSeoPortInterface $seoPort,
        private readonly SeoMonitorSourceRegistryInterface $sourceRegistry,
    ) {
    }

    public function compute(): IndexHealthMetrics
    {
        $totalIndexable = 0;
        $totalNoindex = 0;
        $contexts = [];

        foreach ($this->sourceRegistry->all() as $source) {
            $records = $this->seoPort->findForAudit($source->context);
            $indexable = 0;
            $noindex = 0;

            foreach ($records as $record) {
                if ($record->shouldIndex) {
                    $indexable++;
                } else {
                    $noindex++;
                }
            }

            $totalIndexable += $indexable;
            $totalNoindex += $noindex;

            $contexts[$source->context] = [
                'label' => $source->label,
                'indexable' => $indexable,
                'noindex' => $noindex,
            ];
        }

        return new IndexHealthMetrics(
            totalIndexable: $totalIndexable,
            totalNoindex: $totalNoindex,
            contexts: $contexts,
        );
    }
}
