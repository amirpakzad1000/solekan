<?php

declare(strict_types=1);

namespace Studiobarg\SeoMonitor\Domain\Services;

final class JsonLdValidator
{
    public function isValidStructure(?array $jsonLd): bool
    {
        if (empty($jsonLd)) {
            return false;
        }

        if (isset($jsonLd['@graph'])) {
            return is_array($jsonLd['@graph']) && !empty($jsonLd['@graph']);
        }

        return isset($jsonLd['@type']) || isset($jsonLd[0]['@type']);
    }

    public function validateServiceOffers(array $jsonLd): ?string
    {
        $availability = $this->extractAvailability($jsonLd);
        if ($availability === null) {
            return 'missing_availability';
        }

        return null;
    }

    private function extractAvailability(array $jsonLd): ?string
    {
        if (isset($jsonLd['@graph'])) {
            foreach ($jsonLd['@graph'] as $item) {
                if (isset($item['offers']['availability'])) {
                    return $this->normalizeAvailability((string) $item['offers']['availability']);
                }
            }
        }

        if (isset($jsonLd['offers']['availability'])) {
            return $this->normalizeAvailability((string) $jsonLd['offers']['availability']);
        }

        return null;
    }

    private function normalizeAvailability(string $availability): string
    {
        if (str_contains($availability, '/')) {
            $parts = explode('/', $availability);
            return end($parts);
        }

        return $availability;
    }
}

