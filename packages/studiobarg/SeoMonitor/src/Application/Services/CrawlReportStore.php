<?php

declare(strict_types=1);

namespace Studiobarg\SeoMonitor\Application\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Studiobarg\SeoMonitor\Application\DTOs\SeoActionCandidate;

final class CrawlReportStore
{
    public function __construct(private readonly CrawlSnapshotStore $history) {}

    public function enabled(): bool
    {
        return (bool) config('seo-monitor.crawler.enabled', false);
    }

    public function ready(): bool
    {
        return Schema::hasTable('seo_technical_crawl_reports');
    }

    public function assertReady(): void
    {
        if (!$this->enabled() || !$this->ready()) {
            throw new \RuntimeException('Crawler is disabled or its migration is missing.');
        }
    }

    public function requestLimit(): int
    {
        return max(5, min(120, (int) config('seo-monitor.crawler.request_limit', 60)));
    }

    public function seconds(): int
    {
        return max(10, min(300, (int) config('seo-monitor.crawler.max_seconds', 120)));
    }

    public function delayMs(): int
    {
        return max(app()->environment('testing') ? 0 : 100, min(2000, (int) config('seo-monitor.crawler.delay_ms', 200)));
    }

    private function scope(): string
    {
        return $this->history->scopeKey();
    }

    /** Atomic DB lease, independent of Redis or the configured cache store. */
    public function claim(): string
    {
        $scope = $this->scope();
        DB::table('seo_technical_crawl_reports')->insertOrIgnore(['scope_key' => $scope]);
        $token = (string) Str::uuid();
        $updated = DB::table('seo_technical_crawl_reports')->where('scope_key', $scope)
            ->where(fn ($query) => $query->whereNull('lease_until')->orWhere('lease_until', '<=', now()))
            ->update(['run_token' => $token, 'lease_until' => now()->addMinutes(10)]);
        if ($updated !== 1) {
            throw new \RuntimeException('Another crawl is already running for this site.');
        }
        return $token;
    }

    public function release(string $token): void
    {
        DB::table('seo_technical_crawl_reports')->where('scope_key', $this->scope())->where('run_token', $token)
            ->update(['run_token' => null, 'lease_until' => null]);
    }

    public function save(array $report, string $token): void
    {
        DB::transaction(function () use ($report, $token): void {
            $query = DB::table('seo_technical_crawl_reports')->where('scope_key', $this->scope())->where('run_token', $token);
            $previous = (clone $query)->lockForUpdate()->first();
            if ($previous === null) {
                throw new \RuntimeException('Crawler lease was superseded; report was not replaced.');
            }
            $scannedAt = now()->toDateTimeString();
            $query->update([
                'report' => json_encode($report, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE),
                'scanned_at' => $scannedAt,
            ]);
            if ($this->history->enabled() && $this->history->ready()) {
                $this->history->record($report, $scannedAt, $previous);
            }
        });
    }

    public function latest(): ?array
    {
        if (!$this->enabled() || !$this->ready()) {
            return null;
        }
        $row = DB::table('seo_technical_crawl_reports')->where('scope_key', $this->scope())->first();
        return $row && $row->report !== null && $row->scanned_at !== null ? ['scanned_at' => $row->scanned_at, ...json_decode($row->report, true, 512, JSON_THROW_ON_ERROR)] : null;
    }

    /** @return iterable<SeoActionCandidate> */
    public function candidates(): iterable
    {
        $report = $this->latest();
        if (!$report || \Carbon\CarbonImmutable::parse($report['scanned_at'])->lt(now()->subDays(7))) {
            return;
        }

        foreach ($report['issues'] as $issue) {
            yield new SeoActionCandidate(
                'local', $issue['kind'], $issue['url'], Str::limit($issue['url'], 200), $issue['url'], $issue['priority'],
                [...$issue['evidence'], 'scanned_at' => $report['scanned_at'], 'inventory_at' => $report['inventory_at']],
            );
        }
    }
}
