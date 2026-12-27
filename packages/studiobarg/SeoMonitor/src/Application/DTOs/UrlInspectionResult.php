<?php

declare(strict_types=1);

namespace Studiobarg\SeoMonitor\Application\DTOs;

use Studiobarg\SeoMonitor\Application\Services\SearchConsoleException;

final readonly class UrlInspectionResult
{
    public function __construct(
        public string $verdict,
        public ?string $coverageState,
        public ?string $indexingState,
        public ?string $robotsTxtState,
        public ?string $pageFetchState,
        public ?string $lastCrawlTime,
        public ?string $googleCanonical,
        public ?string $userCanonical,
        public ?string $crawledAs,
    ) {}

    public static function fromGoogle(array $response): self
    {
        $state = $response['inspectionResult']['indexStatusResult'] ?? null;
        if (! is_array($state) || ! is_string($state['verdict'] ?? null) || $state['verdict'] === '') {
            throw new SearchConsoleException('Google returned no usable index inspection result.');
        }

        $string = static function (string $key, int $max = 128) use ($state): ?string {
            $value = $state[$key] ?? null;
            if ($value === null || $value === '') {
                return null;
            }
            if (! is_string($value) || strlen($value) > $max) {
                throw new SearchConsoleException('Google returned an invalid inspection field.');
            }
            return $value;
        };

        return new self(
            verdict: $string('verdict') ?? 'VERDICT_UNSPECIFIED',
            coverageState: $string('coverageState', 1024),
            indexingState: $string('indexingState'),
            robotsTxtState: $string('robotsTxtState'),
            pageFetchState: $string('pageFetchState'),
            lastCrawlTime: $string('lastCrawlTime'),
            googleCanonical: $string('googleCanonical', 8192),
            userCanonical: $string('userCanonical', 8192),
            crawledAs: $string('crawledAs'),
        );
    }

    public function status(): string
    {
        return match ($this->verdict) {
            'PASS' => 'indexed',
            'FAIL', 'NEUTRAL' => 'not_indexed',
            default => 'unknown',
        };
    }

    public function canonicalMismatch(string $url, bool $expectedIndex): bool
    {
        // Exact comparison is a review signal; never rewrite or normalize page paths.
        return $this->googleCanonical !== null && (
            ($this->userCanonical !== null && $this->googleCanonical !== $this->userCanonical)
            || ($expectedIndex && $this->googleCanonical !== $url)
        );
    }

    public function fields(): array
    {
        return [
            'verdict' => $this->verdict,
            'status' => $this->status(),
            'coverage_state' => $this->coverageState,
            'indexing_state' => $this->indexingState,
            'robots_txt_state' => $this->robotsTxtState,
            'page_fetch_state' => $this->pageFetchState,
            'last_crawl_time' => $this->lastCrawlTime,
            'google_canonical' => $this->googleCanonical,
            'user_canonical' => $this->userCanonical,
            'crawled_as' => $this->crawledAs,
        ];
    }
}
