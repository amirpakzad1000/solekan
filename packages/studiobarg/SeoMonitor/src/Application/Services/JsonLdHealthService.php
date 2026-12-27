<?php

declare(strict_types=1);

namespace Studiobarg\SeoMonitor\Application\Services;

use Studiobarg\SeoMonitor\Application\DTOs\JsonLdHealthMetrics;
use Studiobarg\SeoMonitor\Domain\Ports\SeoMonitorSeoPortInterface;
use Studiobarg\SeoMonitor\Domain\Ports\SeoMonitorSourceRegistryInterface;
use Studiobarg\SeoMonitor\Domain\Services\JsonLdValidator;

final class JsonLdHealthService
{
    public function __construct(
        private readonly SeoMonitorSeoPortInterface $seoPort,
        private readonly SeoMonitorSourceRegistryInterface $sourceRegistry,
        private readonly JsonLdValidator $validator,
        private readonly int $sampleSize = 500
    ) {
    }

    public function compute(): JsonLdHealthMetrics
    {
        $totalChecked = 0;
        $validJsonLd = 0;
        $invalidJsonLd = 0;
        $missingJsonLd = 0;
        $incorrectAvailability = 0;
        $issueDetails = [];
        $contexts = [];

        foreach ($this->sourceRegistry->all() as $source) {
            $records = $this->seoPort->findForAudit($source->context, $this->sampleSize);
            $ctxChecked = 0;
            $ctxValid = 0;
            $ctxInvalid = 0;
            $ctxMissing = 0;
            $ctxOfferIssues = 0;

            foreach ($records as $record) {
                if (!$record->schemaExpected) {
                    continue;
                }
                $totalChecked++;
                $ctxChecked++;

                if ($record->jsonLd === null) {
                    $missingJsonLd++;
                    $ctxMissing++;
                    continue;
                }

                if (! $this->validator->isValidStructure($record->jsonLd)) {
                    $invalidJsonLd++;
                    $ctxInvalid++;
                    $issueDetails[] = [
                        'slug' => $record->slug,
                        'context' => $source->context,
                        'issue' => 'invalid_structure',
                    ];
                    continue;
                }

                if ($source->validateServiceOffers) {
                    $availabilityIssue = $this->validator->validateServiceOffers($record->jsonLd);
                    if ($availabilityIssue !== null) {
                        $incorrectAvailability++;
                        $ctxOfferIssues++;
                        $issueDetails[] = [
                            'slug' => $record->slug,
                            'context' => $source->context,
                            'issue' => $availabilityIssue,
                        ];
                    }
                }

                $validJsonLd++;
                $ctxValid++;
            }

            $contexts[$source->context] = [
                'label' => $source->label,
                'checked' => $ctxChecked,
                'valid' => $ctxValid,
                'invalid' => $ctxInvalid,
                'missing' => $ctxMissing,
                'offer_issues' => $ctxOfferIssues,
            ];
        }

        return new JsonLdHealthMetrics(
            totalChecked: $totalChecked,
            validJsonLd: $validJsonLd,
            invalidJsonLd: $invalidJsonLd,
            missingJsonLd: $missingJsonLd,
            incorrectAvailability: $incorrectAvailability,
            issueDetails: array_slice($issueDetails, 0, 50),
            contexts: $contexts,
        );
    }
}
